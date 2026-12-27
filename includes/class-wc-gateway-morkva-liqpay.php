<?php
/**
 * Class WC_Gateway_Morkva_Liqpay file.
 *
 * @package WooCommerce\Gateways
 * 
 */

# This prevents a public user from directly accessing your .php files
if (!defined('ABSPATH')) 
{
    # Exit if accessed directly
    exit; 
}

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * WC_Gateway_Morkva_Liqpay Class
 * 
 */
class WC_Gateway_Morkva_Liqpay extends WC_Payment_Gateway
{
    public string $lang;
    public array $enable_for_methods;
    public bool $enable_for_virtual;
    
    /**
     * Constructor for the gateway
     */
    public function __construct()
    {
        # Setup general properties
        $this->setup_properties();

        # Load the settings
        $this->init_form_fields();
        $this->init_settings();

        # Get settings
        # Save Gateway title
        $this->title = $this->get_option('title');

        # Save Gateway description
        $this->description = $this->get_option('description');

        # Save Gateway default language
        $this->lang = $this->get_option('lang', 'uk');

        # Save Gateway enabled method switcher
        $this->enable_for_methods = $this->get_option('enable_for_methods', array());

        # Save Gateway enabled virtual
        $this->enable_for_virtual = $this->get_option('enable_for_virtual', 'yes') === 'yes';

        # Save type taxonomies support
        $this->supports = array(
                'products',
                'refunds',
        );

        # Check woo plugin version
        if (version_compare(WOOCOMMERCE_VERSION, '2.0.0', '>=')) 
        {
            # Version Woocommerce 2.0.0 
            add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'check_response'));
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        } 
        else 
        {
            # Version Woocommerce 1.6.6
            add_action('init', array(&$this, 'check_response'));
            add_action('woocommerce_update_options_payment_gateways', array(&$this, 'process_admin_options'));
        }

        # Add payment image
        add_filter( 'woocommerce_gateway_icon', array( $this, 'morkva_liqpay_gateway_icon' ), 100, 2 );
        add_filter('woocommerce_available_payment_gateways', array($this, 'mrkv_filter_gateway_by_admin_test_mode'), 10, 1);
    }

    /**
     * Setup general properties for the gateway
     * 
     */
    protected function setup_properties()
    {
        # Save slug of Morkva Liqpay
        $this->id = 'morkva-liqpay';
        $this->icon = $this->get_admin_icon_url();
        $this->method_title = __('morkva LiqPay ', 'mrkv-liqpay-extended');
        $this->method_description = __('A payment service that allows you to make instant payments on the Internet and with Visa and MasterCard payment cards worldwide.', 'mrkv-liqpay-extended');
        $this->has_fields = false;
    }

    public function get_admin_icon_url()
    {
        return plugins_url( '../img/morkva-liqpay-logo.svg', __FILE__ );
    }

    public function admin_options() {
        # The method description is a marketing line kept for the payments list, not repeated here
        MRKV_LIQPAY_SIDEBAR::header( $this->get_method_title() );
        ?>
        <div class="mrkv-liqpay-settings">
            <div class="mrkv-liqpay-settings__main">
                <table class="form-table">
                    <?php $this->generate_settings_html(); ?>
                </table>
                <?php $this->help_box(); ?>
            </div>

            <?php do_action('mrkv_liqpay_settings_sidebar'); ?>
        </div>
        <?php
    }

    /**
     * Under the settings: return to the site, callback URL, log — what the shop may need to know or ask for
     */
    private function help_box() {
        ?>
        <div class="mrkv-liqpay-help">
            <h3><?php esc_html_e( 'Return to the site after payment', 'mrkv-liqpay-extended' ); ?></h3>
            <p class="description"><?php esc_html_e( 'After payment, LiqPay shows its result page with a button back to your site. To send buyers to your Thank you page automatically, ask PrivatBank (LiqPay) support to turn on auto redirect for your shop. The plugin already sends the return address — the Thank you page of the order — with every payment.', 'mrkv-liqpay-extended' ); ?></p>

            <h3><?php esc_html_e( 'Callback URL', 'mrkv-liqpay-extended' ); ?></h3>
            <p><code class="mrkv-liqpay-callback-url"><?php echo esc_html( WC()->api_request_url( 'wc_gateway_morkva_liqpay' ) ); ?></code></p>
            <p class="description"><?php esc_html_e( 'For information: the plugin sends this address with every payment, so nothing needs to be set in the LiqPay cabinet. LiqPay reports payment results to it; it must stay reachable (not blocked by a firewall or a maintenance mode).', 'mrkv-liqpay-extended' ); ?></p>

            <h3><?php esc_html_e( 'Log', 'mrkv-liqpay-extended' ); ?></h3>
            <p class="description"><?php
                /* translators: %s: log source name */
                echo esc_html( sprintf( __( 'Requests to LiqPay and its callbacks are always written to WooCommerce → Status → Logs, source "%s": there is nothing to turn on. Private keys are never written.', 'mrkv-liqpay-extended' ), 'mrkv-liqpay-extended' ) );
            ?></p>
        </div>
        <?php
    }

    /**
     * Buyer's personal data LiqPay sends back (name, phone, email, IP…): in the log as *** and the last 4 characters
     */
    const LOG_MASKED_KEYS = array( 'sender_first_name', 'sender_last_name', 'sender_phone', 'sender_email', 'customer', 'customer_user_id', 'ip', 'sender_card_bin' );

    /**
     * A copy of a LiqPay answer for the log, personal data masked (LOG_MASKED_KEYS), nested arrays and objects included
     *
     * @param mixed $data LiqPay data
     * @return mixed
     */
    public static function mask_for_log( $data )
    {
        if ( is_object( $data ) )
        {
            $data = get_object_vars( $data );
        }

        if ( ! is_array( $data ) )
        {
            return $data;
        }

        foreach ( $data as $key => $value )
        {
            if ( is_array( $value ) || is_object( $value ) )
            {
                $data[ $key ] = self::mask_for_log( $value );
            }
            elseif ( in_array( (string) $key, self::LOG_MASKED_KEYS, true ) )
            {
                $data[ $key ] = self::mask_value( $value );
            }
        }

        return $data;
    }

    /**
     * One personal value for the log: *** and its last 4 characters (shorter ones: *** only)
     *
     * @param mixed $value Value
     * @return mixed
     */
    public static function mask_value( $value )
    {
        if ( ! is_scalar( $value ) || '' === (string) $value )
        {
            return $value;
        }

        $value = (string) $value;

        return '***' . ( mb_strlen( $value ) > 4 ? mb_substr( $value, -4 ) : '' );
    }

    /**
     * The payment request for the log: the buyer's name a description template put into the description, masked
     *
     * @param array    $request Payment request
     * @param WC_Order $order   Order
     * @return array
     */
    public static function request_for_log( $request, $order )
    {
        $request = self::mask_for_log( $request );

        if ( isset( $request['description'] ) && is_string( $request['description'] ) )
        {
            foreach ( array( $order->get_billing_first_name(), $order->get_billing_last_name() ) as $name )
            {
                if ( is_string( $name ) && '' !== $name )
                {
                    $request['description'] = str_replace( $name, self::mask_value( $name ), $request['description'] );
                }
            }
        }

        return $request;
    }

    /**
     * The payment link for the log: its data is the request in base64 (logged masked next to it)
     *
     * @param string $url LiqPay checkout link
     * @return string
     */
    public static function link_for_log( $url )
    {
        return (string) preg_replace_callback( '/([?&]data=)([^&]*)/', function ( $m ) {
            return $m[1] . '[base64, ' . strlen( rawurldecode( $m[2] ) ) . ' chars]';
        }, (string) $url );
    }

    /**
     * Initialise Gateway Settings Form Fields
     * 
     */
    public function init_form_fields()
    {
        $all_order_statuses = wc_get_order_statuses();
        $correct_order_statuses = array();

        foreach($all_order_statuses as $k => $v)
        {
            $k = str_replace('wc-', '', $k);
            $correct_order_statuses[$k] = $v;
        }

        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/disable', 'mrkv-liqpay-extended'),
                'label' => __('Enable', 'mrkv-liqpay-extended'),
                'type' => 'checkbox',
                'description' => '',
                'default' => 'no',
            ),
            'title' => array(
                'title' => __('Title', 'mrkv-liqpay-extended'),
                'type' => 'text',
                'description' => __('morkva LiqPay - Instant payments around the world', 'mrkv-liqpay-extended'),
                'default' => '',
                'desc_tip' => true,
            ),
            'description' => array(
                'title' => __('Description', 'mrkv-liqpay-extended'),
                'type' => 'textarea',
                'description' => __('The text that will be visible on the checkout page if you choose the payment method Liqpay', 'mrkv-liqpay-extended'),
                'default' => '',
                'desc_tip' => false,
            ),
            'payment_description_template' => array(
                'title'       => __( 'Payment destination', 'mrkv-liqpay-extended' ),
                'type'        => 'text',
                'description' => __( 'Template for the "description" field sent to LiqPay (shown to customer as payment purpose). Available shortcodes: {order_id}, {billing_first_name}, {billing_last_name}. Leave empty to keep default behavior.', 'mrkv-liqpay-extended' ) . '<br>' . __( 'Shortcodes:', 'mrkv-liqpay-extended' ) . '<br>' . __( '{billing_first_name} - The buyer\'s name as listed in the order\'s payment details,', 'mrkv-liqpay-extended' ) . '<br>' . __( '{billing_last_name} - the buyer\'s last name as listed in the order\'s billing information,', 'mrkv-liqpay-extended' ) . '<br>' . __( '{order_id} - Order ID.', 'mrkv-liqpay-extended' ),
                'placeholder' => __( 'Оплата за замовлення №{order_id} від {billing_last_name} {billing_first_name}', 'mrkv-liqpay-extended' ),
                'default'     => '',
                'desc_tip'    => false,
            ),
            'page_lang' => array(
                'title'       => __( 'Payment page language', 'mrkv-liqpay-extended' ),
                'type'        => 'select',
                'options'     => array(
                    'auto' => __( 'Auto (site language)', 'mrkv-liqpay-extended' ),
                    'uk'   => __( 'Ukrainian', 'mrkv-liqpay-extended' ),
                    'en'   => __( 'English', 'mrkv-liqpay-extended' ),
                ),
                'description' => __( 'Auto: Ukrainian for a Ukrainian site (or the Ukrainian version of a multilingual site), English for any other language.', 'mrkv-liqpay-extended' ),
                'default'     => 'auto',
                'desc_tip'    => true,
            ),
            'public_key' => array(
                'title' => __('API public_key', 'mrkv-liqpay-extended'),
                'type' => 'text',
                'description' => '',
                'default' => '',
                'desc_tip' => true,
                'placeholder' => '',
            ),
            'private_key' => array(
                'title' => __('API private_key', 'mrkv-liqpay-extended'),
                'type' => 'text',
                'description' => '',
                'default' => '',
                'desc_tip' => true,
                'placeholder' => '',
            ),
            'liqpay_order_status' => array(
                'title' => __( 'Status of completed payment', 'mrkv-liqpay-extended' ),
                'type' => 'select',
                'description' => __( 'Select the status to which the order status will change after successful payment', 'mrkv-liqpay-extended' ),
                'label' => '',
                'options' => $correct_order_statuses,
                'default' => 'processing',
            ),
            'title_test_mode' => array(
                'title' => __( 'Test mode Settings', 'mrkv-liqpay-extended' ),
                'type' => 'title',
                'description' => __( 'To test the method\'s functionality, use test mode', 'mrkv-liqpay-extended' ),
            ),
            'test_enabled' => array(
                'title' => __('Test mode', 'mrkv-liqpay-extended'),
                'label' => __('Enable', 'mrkv-liqpay-extended'),
                'type' => 'checkbox',
                'description' => '',
                'default' => 'no',
            ),
            'test_enabled_admin' => array(
                'title' => __('Test mode for the administrator', 'mrkv-liqpay-extended'),
                'label' => __('Enable', 'mrkv-liqpay-extended'),
                'type' => 'checkbox',
                'description' => '',
                'default' => 'no',
            ),
            'test_public_key' => array(
                'title' => __('Test API public_key', 'mrkv-liqpay-extended'),
                'type' => 'text',
                'description' => '',
                'default' => '',
                'desc_tip' => true,
                'placeholder' => '',
            ),
            'test_private_key' => array(
                'title' => __('Test API private_key', 'mrkv-liqpay-extended'),
                'type' => 'text',
                'description' => '',
                'default' => '',
                'desc_tip' => true,
                'placeholder' => '',
            ),
            'title_holds' => array(
                'title' => __( 'Holds', 'mrkv-liqpay-extended' ),
                'type'  => 'title',
            ),
            'use_holds' => array(
                'title' => __('Use holds', 'mrkv-liqpay-extended'),
                'label' => '<span>' . __( 'Enable', 'mrkv-liqpay-extended' )  . '</span>',
                'type' => 'checkbox',
                'default' => 'no',
                'description' => __( 'The payment is held for 30 days; after that LiqPay finalizes it automatically. You can finalize or cancel the hold manually from the order page. It is also cancelled automatically when the order gets the status chosen below.', 'mrkv-liqpay-extended' ),
            ),
            'hold_cancel_status' => array(
                'title' => __( 'Automatic cancellation of holding when the order status changes', 'mrkv-liqpay-extended' ),
                'type' => 'select',
                'description' => '<br>',
                'label' => '',
                'options' => $correct_order_statuses,
                'default' => 'cancelled',
            ),
            'title_method_image' => array(
                'title' => __( 'Logo Settings', 'mrkv-liqpay-extended' ),
                'type' => 'title',
                'description' => __( 'Configure the display of the payment method logo on the checkout page', 'mrkv-liqpay-extended' ),
            ),
            'logo' => array(
                'title'       => __( 'Logo at checkout', 'mrkv-liqpay-extended' ),
                'type'        => 'select',
                'options'     => array(
                    ''      => __( 'No logo', 'mrkv-liqpay-extended' ),
                    'light' => __( 'For a light background', 'mrkv-liqpay-extended' ),
                    'dark'  => __( 'For a dark background', 'mrkv-liqpay-extended' ),
                    'icon'  => __( 'Icon only', 'mrkv-liqpay-extended' ),
                ),
                'description' => __( 'Shown next to the payment method name.', 'mrkv-liqpay-extended' ),
                # Until the shop saves this field, the choice it made with the old logo fields
                'default'     => $this->legacy_logo_variant(),
                'desc_tip'    => true,
            ),
            'logo_height' => array(
                'title'             => __( 'Logo height, px', 'mrkv-liqpay-extended' ),
                'type'              => 'number',
                # One standard height for the payment logos of all morkva plugins (Ihor, 2026-12-23)
                'default'           => '24',
                'custom_attributes' => array(
                    'min'  => '12',
                    'max'  => '80',
                    'step' => '1',
                ),
            ),
            'url_liqpay_img' => array(
                'title'       => __( 'Custom logo url', 'mrkv-liqpay-extended' ),
                'type'        => 'text',
                'desc_tip'    => true,
                'description' => __( 'Full URL of your own image: shown instead of the LiqPay logo chosen above.', 'mrkv-liqpay-extended' ),
                'default'     => '',
            ),
            'liqpay_national_cashback' => array(
                'title' => __( 'National cashback', 'mrkv-liqpay-extended' ),
                'type' => 'title',
                'description' => __( 'Request Merchant ID and Terminal ID from LiqPay support', 'mrkv-liqpay-extended' ),
            ),
            'national_cashback_merchant_id' => array(
                'title'       => __( 'Merchant ID', 'mrkv-liqpay-extended' ),
                'type'        => 'text',
                'desc_tip'    => true,
                'description' => __( 'Enter Merchant ID', 'mrkv-liqpay-extended' ),
                'default'     => '',
            ),
            'national_cashback_terminal_id' => array(
                'title'       => __( 'Terminal ID', 'mrkv-liqpay-extended' ),
                'type'        => 'text',
                'desc_tip'    => true,
                'description' => __( 'Enter Terminal ID', 'mrkv-liqpay-extended' ),
                'default'     => '',
            ),
        );
    }

    /**
     * Logo next to the method name on the classic checkout (the block checkout takes get_icon_url())
     *
     * @var string Icon
     * @var string Payment id
     * */
    function morkva_liqpay_gateway_icon( $icon, $id ) 
    {
        if ( $id !== 'morkva-liqpay' ) 
        {
            return $icon;
        }

        if ( is_admin() )
        {
            $admin_url = $this->get_admin_icon_url();
            return '<img src="' . esc_url( $admin_url ) . '" alt="' . esc_attr( $this->title ) . '" style="max-width: 100px; height: auto;" />';
        }

        $url = $this->get_icon_url();

        if ( '' === $url )
        {
            return '';
        }

        return '<img class="mrkv-liqpay-logo-checkout" style="' . esc_attr( $this->logo_style() ) . '" src="' . esc_url( $url ) . '" alt="LiqPay" /> ';
    }

    /**
     * Checkout logo URL, or an empty string when the shop shows none
     *
     * @return string
     */
    public function get_icon_url()
    {
        $variant = $this->logo_variant();

        if ( '' === $variant )
        {
            return '';
        }

        if ( $this->get_option( 'url_liqpay_img' ) )
        {
            return (string) $this->get_option( 'url_liqpay_img' );
        }

        return self::logo_urls()[ $variant ];
    }

    /**
     * The LiqPay logos to choose from: variant => URL
     *
     * @return array<string,string>
     */
    public static function logo_urls()
    {
        return array(
            'light' => LIQPAY_PLUGIN_URL . 'img/logo_liqpay_for_white.svg',
            'dark'  => LIQPAY_PLUGIN_URL . 'img/logo_liqpay_for_black.svg',
            'icon'  => LIQPAY_PLUGIN_URL . 'img/morkva-liqpay-logo.svg',
        );
    }

    /**
     * Chosen logo: "light", "dark", "icon" or "" (none)
     *
     * @return string
     */
    public function logo_variant()
    {
        if ( ! isset( $this->settings['logo'] ) )
        {
            return $this->legacy_logo_variant();
        }

        $variant = (string) $this->settings['logo'];

        return isset( self::logo_urls()[ $variant ] ) ? $variant : '';
    }

    /**
     * The logo the old fields (before 1.1.0) chose: "Hide logo", then the first checked style
     *
     * @return string
     */
    public function legacy_logo_variant()
    {
        $old = (array) get_option( 'woocommerce_morkva-liqpay_settings', array() );

        if ( isset( $old['hide_image'] ) && 'yes' === $old['hide_image'] )
        {
            return '';
        }

        if ( ! isset( $old['liqpay_image_type_black'] ) || 'no' !== $old['liqpay_image_type_black'] )
        {
            return 'light';
        }

        if ( isset( $old['liqpay_image_type_mini'] ) && 'no' !== $old['liqpay_image_type_mini'] )
        {
            return 'icon';
        }

        return 'dark';
    }

    /**
     * Inline size of the checkout logo: the height chosen, or the old height / 100 px wide until the shop saves
     *
     * @return string
     */
    public function logo_style()
    {
        if ( isset( $this->settings['logo'] ) )
        {
            return 'height:' . $this->logo_height() . 'px;width:auto;max-width:100%;display:inline-block;vertical-align:middle;';
        }

        $height = (string) $this->get_option( 'liqpay_image_height' );

        if ( '' !== $height && 'no' !== $height )
        {
            return 'width:auto;height:' . absint( $height ) . 'px;padding-top:0.6%;';
        }

        return 'width:100%;max-width:100px;padding-top:0;';
    }

    /**
     * Checkout logo height in pixels, 12–80 (24 by default)
     *
     * @return int
     */
    public function logo_height()
    {
        $height = (int) $this->get_option( 'logo_height', 24 );

        return $height ? max( 12, min( 80, $height ) ) : 24;
    }

    /**
     * Return description of order
     * 
     * @param integer $order_id Order id in Woo
     * @return string
     */
    private function getDescription($order_id)
    {
        $default = __( 'Payment for order № ', 'mrkv-liqpay-extended' ) . $order_id;
        $template = (string) $this->get_option( 'payment_description_template', '' );
        $template = trim( $template );
        if ( $template === '' ) {
            return $default;
        }
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return $default;
        }
        $replacements = array(
            '{order_id}'           => (string) $order->get_id(),
            '{billing_first_name}' => (string) $order->get_billing_first_name(),
            '{billing_last_name}'  => (string) $order->get_billing_last_name(),
        );
        return strtr( $template, $replacements );
    }

    /**
     * Language of the LiqPay payment page: the one chosen in the settings, or the visitor's (Auto)
     *
     * @param WC_Order $order Order being paid
     * @return string "uk" or "en"
     */
    public function get_page_language($order)
    {
        $lang = (string) $this->get_option('page_lang', 'auto');

        if ('uk' === $lang || 'en' === $lang)
        {
            return $lang;
        }

        return MorkvaLiqPay::mrkv_liqpay_get_language($order);
    }

    /**
     * Process the payment and return the result.
     *
     * @param int $order_id Order ID
     * @return array
     */
    public function process_payment($order_id)
    {
        # Get order data by id
        $order = wc_get_order($order_id);

        # Check order total 
        if ($order->get_total() > 0) 
        {
            # Send email notification
            $this->pending_new_order_notification($order->get_id());
        } 

        # Include Api Morkva liqpay
        require_once(__DIR__ . '/classes/MorkvaLiqPay.php');

        # Check test mode
        if($this->get_option( 'test_enabled_admin' ) == 'yes' && ( current_user_can('editor') || current_user_can('administrator') ))
        {
            # Use test keys
            $morkva_liqPay = new MorkvaLiqPay($this->get_option('test_public_key'), $this->get_option('test_private_key'));
        }
        elseif($this->get_option( 'test_enabled' ) == 'yes'  && $this->get_option( 'test_enabled_admin' ) != 'yes')
        {
            # Use test keys
            $morkva_liqPay = new MorkvaLiqPay($this->get_option('test_public_key'), $this->get_option('test_private_key'));
        }
        else
        {   
            # Use main keys
            $morkva_liqPay = new MorkvaLiqPay($this->get_option('public_key'), $this->get_option('private_key'));
        }

        $action_pay = ($this->get_option( 'use_holds' ) == 'yes') ? 'hold' : 'pay';
        
        # Create argument of query
        $arrayData = array(
            'version' => '3',
            'action' => $action_pay,
            'amount' => $order->get_total(),
            'currency' => $order->get_currency(),
            'description' => $this->getDescription($order->get_id()),
            'order_id' => $order->get_id(),
            'result_url' => $this->get_return_url($order),
            'language' => $this->get_page_language($order),
            'server_url' => WC()->api_request_url( 'wc_gateway_morkva_liqpay' )
        );

        update_post_meta($order->get_id(), 'mrkv_liqpay_accuiring_action', $action_pay);
        $order->update_meta_data( 'mrkv_liqpay_accuiring_action',  $action_pay);
        $order->save();

        # Create result link
        $url = $morkva_liqPay->cnb_link($arrayData);
        
        $logger = wc_get_logger();
        $context = array( 'source' => 'mrkv-liqpay-extended' );

        $log_message = "--- Liqpay Request ---\n";
        $log_message .= "Body: " . wp_json_encode(self::request_for_log($arrayData, $order), JSON_UNESCAPED_UNICODE) . "\n";
        
        $log_message .= "Answer: " . wp_json_encode(self::link_for_log($url), JSON_UNESCAPED_UNICODE) . "\n";
        $log_message .= "------------------------";

        $logger->debug( $log_message, $context );
        

        # Return result 
        return array( 
            'result' => 'success',
            'redirect' => $url,
        );
    }

    /**
     * Output for the order received page
     */
    public function thankyou_page()
    {
        # Stop job to five seconds
        sleep(5);

        # Get order data 
        $order = wc_get_order($order_id);

        # Check order status
        if (!$order->has_status($this->status) && $this->cancel_pay) 
        {
            # Show info by payment
            echo wp_kses_post(wpautop(wptexturize($this->cancel_pay)));
        }
    }

    /**
     * Add content to the WC emails.
     *
     * @access public
     * @param WC_Order $order Order object.
     * @param bool $sent_to_admin Sent to admin.
     * @param bool $plain_text Email format: plain text or HTML.
     */
    public function email_instructions($order, $sent_to_admin, $plain_text = false)
    {
        
    }

    /**
     * New order notification function
     * 
     * @param $order_id Order id
     */
    private function pending_new_order_notification($order_id)
    {
        # Get order data 
        $order = wc_get_order($order_id);

        # Only for "pending" order status
        if (!$order->has_status('pending')) return;

        # Get an instance of the WC_Email_New_Order object
        $wc_email = WC()->mailer()->get_emails()['WC_Email_New_Order'];

        # Create email data
        $wc_email->settings['subject'] = '{site_title} - ' . __('New order', 'mrkv-liqpay-extended') . ' ({order_number}) - {order_date}';
        $wc_email->settings['heading'] = __('New order', 'mrkv-liqpay-extended');

        # Send email
        $wc_email->trigger($order_id);
    }

    public function get_keys_access()
    {
        $keys_access = array();

        # Check test mode
        if($this->get_option( 'test_enabled_admin' ) == 'yes' && ( current_user_can('editor') || current_user_can('administrator') ))
        {
            $keys_access['public_key'] = $this->get_option('test_public_key');
            $keys_access['private_key'] = $this->get_option('test_private_key');
        }
        
        elseif($this->get_option( 'test_enabled' ) == 'yes' && $this->get_option( 'test_enabled_admin' ) != 'yes')
        {
            $keys_access['public_key'] = $this->get_option('test_public_key');
            $keys_access['private_key'] = $this->get_option('test_private_key');
        }
        else
        {   
            $keys_access['public_key'] = $this->get_option('public_key');
            $keys_access['private_key'] = $this->get_option('private_key');
        }

        return $keys_access;
    }

    /**
     * Refund through LiqPay (WooCommerce calls it from the order refund form)
     *
     * @param int $order_id Order ID
     * @param float|null $amount Refund amount
     * @param string $reason Refund reason
     * @return bool|WP_Error
     */
    public function process_refund($order_id, $amount = null, $reason = '')
    {
        $amount = (float) $amount;

        if($amount <= 0)
        {
            return new WP_Error('mrkv_liqpay_refund', __('Refund amount must be greater than zero.', 'mrkv-liqpay-extended'));
        }

        # Include Api Morkva liqpay
        require_once(__DIR__ . '/classes/MorkvaLiqPay.php');

        $keys_access = $this->get_keys_access();

        try
        {
            $morkva_liqPay = new MorkvaLiqPay($keys_access['public_key'], $keys_access['private_key']);
        }
        catch(InvalidArgumentException $e)
        {
            return new WP_Error('mrkv_liqpay_refund', $e->getMessage());
        }

        $result = $morkva_liqPay->refund($order_id, $amount);

        wc_get_logger()->debug(
            "--- Liqpay Refund ---\nOrder: " . $order_id . "\nAmount: " . $amount . "\nAnswer: " . wp_json_encode(self::mask_for_log($result), JSON_UNESCAPED_UNICODE),
            array( 'source' => 'mrkv-liqpay-extended' )
        );

        if(isset($result['error']))
        {
            $error = is_scalar($result['error']) ? (string) $result['error'] : wp_json_encode($result['error'], JSON_UNESCAPED_UNICODE);

            return new WP_Error('mrkv_liqpay_refund', $error);
        }

        return true;
    }

    /**
     * Verify LiqPay callback signature
     *
     * @param string $data Raw base64 payload as received
     * @param string $received_signature Signature from the request
     * @param string $received_public_key Public key from the decoded payload
     * @return bool
     */
    protected function mrkv_liqpay_verify_signature($data, $received_signature, $received_public_key)
    {
        if (!is_scalar($received_public_key))
        {
            return false;
        }

        $data                = (string) $data;
        $received_signature  = (string) $received_signature;
        $received_public_key = (string) $received_public_key;

        if ($data === '' || $received_signature === '' || $received_public_key === '')
        {
            return false;
        }

        $pairs = array(
            $this->get_option('public_key')      => $this->get_option('private_key'),
            $this->get_option('test_public_key') => $this->get_option('test_private_key'),
        );

        $private_key = '';

        foreach ($pairs as $public => $private) 
        {
            if ($public !== '' && $private !== '' && hash_equals((string) $public, $received_public_key)) {
                $private_key = (string) $private;
                break;
            }
        }

        if ($private_key === '') 
        {
            return false;
        }

        $expected = base64_encode(sha1($private_key . $data . $private_key, true));
        return hash_equals($expected, $received_signature);
    }

    /**
     * Check response from LiqPay
     * 
     * @param $inputData All data
     * @return mixed|string|void
     */
    public function check_response($inputData)
    {
        # Get Woo global data
        global $woocommerce;

        // phpcs:disable WordPress.Security.NonceVerification.Missing 
        $success = isset($_POST['data']) && isset($_POST['signature']);
        
        $logger = wc_get_logger();
        $context = array( 'source' => 'mrkv-liqpay-extended' );

        # data is the base64 of the parsed body logged below (masked there); the raw copy would carry the buyer's data
        $log_post = self::mask_for_log(wp_unslash($_POST));
        if(isset($log_post['data']) && is_string($log_post['data']))
        {
            $log_post['data'] = '[base64, ' . strlen($log_post['data']) . ' chars]';
        }

        $log_message = "--- Liqpay Callback ---\n";
        $log_message .= "Body: " . wp_json_encode($log_post, JSON_UNESCAPED_UNICODE) . "\n";
        $log_message .= "------------------------";

        $logger->debug( $log_message, $context );
        

        # If payment success
        if ($success) 
        {
            $data = '';
            $received_signature = '';

            // phpcs:disable WordPress.Security.NonceVerification.Missing 
            if(isset($_POST['data'])){
                // phpcs:disable WordPress.Security.NonceVerification.Missing 
                $data = sanitize_text_field(wp_unslash($_POST['data']));
            }

            // phpcs:disable WordPress.Security.NonceVerification.Missing 
            if(isset($_POST['signature'])){
                // phpcs:disable WordPress.Security.NonceVerification.Missing 
                $received_signature = sanitize_text_field(wp_unslash($_POST['signature'])); 
            }

            # Parse JSON data
            $parsed_data = json_decode(base64_decode($data)); 

            $log_message = "--- Liqpay Callback Parsed ---\n";
            $log_message .= "Body: " . wp_json_encode(self::mask_for_log($parsed_data), JSON_UNESCAPED_UNICODE) . "\n";
            $log_message .= "------------------------";

            $logger->debug( $log_message, $context );
            
            # Save main data response
            $received_public_key = $parsed_data->public_key ?? '';
            $order_id     = $parsed_data->order_id ?? '';
            $status              = $parsed_data->status ?? ''; 

            if(!$this->mrkv_liqpay_verify_signature($data, $received_signature, $received_public_key))
            {
                $logger->error(
                    'Liqpay callback rejected: invalid signature (order_id: ' . $order_id . ')',
                    $context
                );

                status_header(400);
                exit;
            }

            if(false === $this->mrkv_liqpay_apply_payment($parsed_data))
            {
                return;
            }

            # LiqPay waits for an answer only to a completed payment; anything else ends here
            if(!in_array($status, array('success', 'sandbox', 'hold_wait', 'wait_secure'), true))
            {
                exit;
            }
        } 
        else 
        {
            # Stop Wordpress job
            wp_die('IPN Request Failure');
        }
    }

    /**
     * Applies a LiqPay payment state to its order: what the callback does once the signature is checked,
     * and what "Check payment status" does with the answer of the status API
     *
     * @param object $parsed_data LiqPay payment data (status, order_id, card mask, RRN…)
     * @return bool False when there is no such order
     */
    public function mrkv_liqpay_apply_payment($parsed_data)
    {
        $order_id = $parsed_data->order_id ?? '';
        $status   = $parsed_data->status ?? '';

        # Get order data
        $order = wc_get_order($order_id);

        if(!$order_id)
        {
            return false;
        }

        if(!$order)
        {
            return false;
        }

        if($order && $status)
        {
            $order->update_meta_data( 'mrkv_liqpay_payment_status', $status );
            update_post_meta( $order_id, 'mrkv_liqpay_payment_status', $status );
            $order->save();
        }

        # Check status response 
        if ($status == 'success' || $status == 'sandbox' || $status == 'hold_wait' || $status == 'wait_secure') 
        {
            # LiqPay repeats callbacks: a paid order, or a held order told about the same hold again, is already handled
            if(!$order->is_paid() && !($status == 'hold_wait' && $order->has_status('on-hold')))
            {
                $message = '';

                if(isset($parsed_data) && isset($parsed_data->sender_card_mask2) && !$order->get_meta('_mrkv_liqpay_sender_card_mask2'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_sender_card_mask2', $parsed_data->sender_card_mask2 );
                    update_post_meta( $order_id, '_mrkv_liqpay_sender_card_mask2', $parsed_data->sender_card_mask2 );


                    $message .= ' ' . __('sender_card_mask2:  ', 'mrkv-liqpay-extended') . $parsed_data->sender_card_mask2 . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->sender_card_type) && !$order->get_meta('_mrkv_liqpay_sender_card_type'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_sender_card_type', $parsed_data->sender_card_type );
                    update_post_meta( $order_id, '_mrkv_liqpay_sender_card_type', $parsed_data->sender_card_type );

                    $message .= ' ' . __('sender_card_type:  ', 'mrkv-liqpay-extended') . $parsed_data->sender_card_type . '<br>';
                }

                if($this->get_option('national_cashback_merchant_id'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_acq_id', $this->get_option('national_cashback_merchant_id') );
                    update_post_meta( $order_id, '_mrkv_liqpay_acq_id', $this->get_option('national_cashback_merchant_id') );

                    $message .= ' ' . __('acq_id:  ', 'mrkv-liqpay-extended') . $this->get_option('national_cashback_merchant_id') . '<br>';
                }
                elseif(isset($parsed_data) && isset($parsed_data->acq_id)  && !$order->get_meta('_mrkv_liqpay_acq_id'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_acq_id', $parsed_data->acq_id );
                    update_post_meta( $order_id, '_mrkv_liqpay_acq_id', $parsed_data->acq_id );

                    $message .= ' ' . __('acq_id:  ', 'mrkv-liqpay-extended') . $parsed_data->acq_id . '<br>';
                }

                if($this->get_option('national_cashback_terminal_id'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_terminal_id', $this->get_option('national_cashback_terminal_id') );
                    update_post_meta( $order_id, '_mrkv_liqpay_terminal_id', $this->get_option('national_cashback_terminal_id') );

                    $message .= ' ' . __('terminal_id:  ', 'mrkv-liqpay-extended') . $this->get_option('national_cashback_terminal_id') . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->agent_commission) && !$order->get_meta('_mrkv_liqpay_agent_commission'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_agent_commission', $parsed_data->agent_commission );
                    update_post_meta( $order_id, '_mrkv_liqpay_agent_commission', $parsed_data->agent_commission );

                    $message .= ' ' . __('agent_commission:  ', 'mrkv-liqpay-extended') . $parsed_data->agent_commission . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->liqpay_order_id) && !$order->get_meta('_mrkv_liqpay_liqpay_order_id'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_liqpay_order_id', $parsed_data->liqpay_order_id );
                    update_post_meta( $order_id, '_mrkv_liqpay_liqpay_order_id', $parsed_data->liqpay_order_id );

                    $message .= ' ' . __('liqpay_order_id:  ', 'mrkv-liqpay-extended') . $parsed_data->liqpay_order_id . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->receiver_commission) && !$order->get_meta('_mrkv_liqpay_receiver_commission'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_receiver_commission', $parsed_data->receiver_commission );
                    update_post_meta( $order_id, '_mrkv_liqpay_receiver_commission', $parsed_data->receiver_commission );

                    $message .= ' ' . __('receiver_commission:  ', 'mrkv-liqpay-extended') . $parsed_data->receiver_commission . '<br>';
                }
                
                if(isset($parsed_data) && isset($parsed_data->commission_credit) && !$order->get_meta('_mrkv_liqpay_commission_credit'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_commission_credit', $parsed_data->commission_credit );
                    update_post_meta( $order_id, '_mrkv_liqpay_commission_credit', $parsed_data->commission_credit );

                    $message .= ' ' . __('commission_credit:  ', 'mrkv-liqpay-extended') . $parsed_data->commission_credit . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->rrn_debit) && !$order->get_meta('_mrkv_liqpay_rrn_debit'))
                {
                   $order->update_meta_data( '_mrkv_liqpay_rrn_debit', $parsed_data->rrn_debit );
                   update_post_meta( $order_id, '_mrkv_liqpay_rrn_debit', $parsed_data->rrn_debit );

                   $message .= ' ' . __('rrn_debit:  ', 'mrkv-liqpay-extended') . $parsed_data->rrn_debit . '<br>';
                }

                if(isset($parsed_data) && isset($parsed_data->authcode_debit) && !$order->get_meta('_mrkv_liqpay_authcode_debit'))
                {
                   $order->update_meta_data( '_mrkv_liqpay_authcode_debit', $parsed_data->authcode_debit );
                   update_post_meta( $order_id, '_mrkv_liqpay_authcode_debit', $parsed_data->authcode_debit );

                   $message .= ' ' . __('authcode_debit:  ', 'mrkv-liqpay-extended') . $parsed_data->authcode_debit . '<br>';
                }

                # LiqPay payment ID — the order's transaction ID: the payment is found by it in the LiqPay cabinet
                if(isset($parsed_data->payment_id) && is_scalar($parsed_data->payment_id) && '' !== (string) $parsed_data->payment_id && !$order->get_transaction_id())
                {
                    $order->set_transaction_id( (string) $parsed_data->payment_id );
                }

                # How the buyer paid: card, privat24, apay, gpay, …
                if(isset($parsed_data->paytype) && is_scalar($parsed_data->paytype) && '' !== (string) $parsed_data->paytype && !$order->get_meta('_mrkv_liqpay_paytype'))
                {
                    $order->update_meta_data( '_mrkv_liqpay_paytype', sanitize_key( (string) $parsed_data->paytype ) );
                }

                // Save the order.
                $order->save();

                if($status == 'hold_wait')
                {
                    # Add to order note payment status
                    $order->add_order_note(__('LiqPay payment hold has been completed successfully.<br/>LiqPay payment identifier:  ', 'mrkv-liqpay-extended') . $parsed_data->liqpay_order_id );
                }
                elseif($status == 'wait_secure')
                {
                    # Add to order note payment status
                    $order->add_order_note(__('LiqPay payment has been completed, but requires additional approval by LiqPay. Transaction status: wait_secure.<br/>LiqPay payment identifier:  ', 'mrkv-liqpay-extended') . $parsed_data->liqpay_order_id );
                }
                else
                {
                    # Add to order note payment status
                    $order->add_order_note(__('LiqPay payment has been completed successfully.<br/>LiqPay payment identifier:  ', 'mrkv-liqpay-extended') . $parsed_data->liqpay_order_id );
                } 

                if(isset($parsed_data) && isset($parsed_data->amount_debit) && isset($order_id)){                 
                    $order->update_meta_data( '_mrkv_liqpay_total_amount', $parsed_data->amount_debit );
                    // Save amount uah
                    update_post_meta( $order_id, '_mrkv_liqpay_total_amount', $parsed_data->amount_debit );

                    // Save the order.
                    $order->save();
                }

                $new_order_status = ($this->get_option( 'liqpay_order_status' ) && $this->get_option( 'liqpay_order_status' ) != '') ? $this->get_option( 'liqpay_order_status' ) : 'processing';

                if($status == 'hold_wait')
                {
                    # Update order status
                    $order->update_status('on-hold');
                }
                else
                {
                    # Update order status
                    $order->update_status($new_order_status);
                    # Switch payment to complete
                    $order->payment_complete();
                } 

                $order->save();
            }
        } 
        else 
        {
            # A cancelled hold or a refund also ends in a failure status: an order the shop already closed stays as it is
            $failure_statuses = array('failure', 'error', 'reversed', 'expired');

            if(in_array($status, $failure_statuses, true) && !$order->is_paid() && !$order->has_status(array('cancelled', 'refunded', 'failed')))
            {
                $order->update_status(
                    'failed',
                    // translators: %s: LiqPay transaction status
                    sprintf(__('LiqPay: payment failed (status: %s)', 'mrkv-liqpay-extended'), $status)
                );
            }
            else
            {
                $order->add_order_note(
                    // translators: %s: LiqPay transaction status
                    sprintf(__('LiqPay intermediate status: %s', 'mrkv-liqpay-extended'), $status)
                );
            }
        }

        return true;
    }

    /**
     * Hide payment method if "Test mode for administrator" is enabled and user is not an admin.
     * 
     * @param array $available_gateways
     * @return array
     */
    public function mrkv_filter_gateway_by_admin_test_mode($available_gateways)
    {
        if (is_admin() || !isset($available_gateways[$this->id])) {
            return $available_gateways;
        }

        $test_admin_only = $this->get_option('test_enabled_admin');

        if ($test_admin_only === 'yes') {
            if (!current_user_can('manage_options') && !current_user_can('administrator')) {
                unset($available_gateways[$this->id]);
            }
        }

        return $available_gateways;
    }

    /**
     * Return hold status cancel
     * @return string hold status cancel
     * */
    public function get_mrkv_liqpay_hold_cancel_status()
    {
        if($this->get_option( 'hold_cancel_status' ))
        {
            return $this->get_option( 'hold_cancel_status' );
        }
        else
        {
            return '';
        }
    }

    /**
     * Return hold enabled
     * @return string hold enabled
     * */
    public function get_mrkv_liqpay_hold_enabled()
    {
        if($this->get_option( 'use_holds' ) && $this->get_option( 'use_holds' ) == 'yes')
        {
            return true;
        }
        else
        {
            return false;
        }
    }
}
