<?php
use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

defined( 'ABSPATH' ) || exit;

final class WC_Gateway_Morkva_Liqpay_Blocks extends AbstractPaymentMethodType {
    public function __construct( $name = 'morkva-liqpay' ) {
        $this->name = $name;
    }

    public function initialize() {
        // Blocks initializes on every request. Resolve gateways only when checkout needs them.
    }

    private function gateway() {
        return WC()->payment_gateways()->payment_gateways()[ $this->name ] ?? null;
    }

    public function is_active() {
        $gateway = $this->gateway();
        return $gateway && $gateway->is_available();
    }

    public function get_payment_method_script_handles() {
        $handle = $this->name . '-blocks-integration';
        wp_register_script(
            $handle,
            LIQPAY_PLUGIN_URL . 'js/frontend/' . $this->name . '-blocks.js',
            array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
            LIQPAY_VERSION,
            true
        );
        return array( $handle );
    }

    public function get_payment_method_data() {
        $gateway = $this->gateway();
        if ( ! $gateway ) {
            return array();
        }

        return array(
            'title'       => $gateway->title,
            'description' => $gateway->description,
            'icon'        => $gateway->get_icon_url(),
            # Height chosen in the settings; 0 keeps the old look (natural size) until the shop saves them
            'icon_height' => isset( $gateway->settings['logo'] ) ? $gateway->logo_height() : 0,
        );
    }
}
