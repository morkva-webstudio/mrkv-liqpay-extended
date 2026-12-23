<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/**
 * Morkva Liqpay Payment Module
 *
 *
 * @category        Morkva LiqPay
 * @package         morkva-liqpay/morkva-liqpay
 * @version         3.0
 * @author          Morkva
 *
 */

/**
 * Payment method liqpay process
 *
 */
class MorkvaLiqPay
{
     /**
     * @param string Constant of currency
     * 
     * */
    const CURRENCY_UAH = 'UAH';
    /**
     * @param string Constant of currency
     * 
     * */
    const CURRENCY_USD = 'USD';
    /**
     * @param string Constant of currency
     * 
     * */
    const CURRENCY_EUR = 'EUR';

    /**
     * @param string Main API Liqpay url
     * 
     * */
    private $_api_url = 'https://www.liqpay.ua/api/';

    /**
     * @param string Main API Liqpay Version 3 url
     * 
     * */
    private $_checkout_url = 'https://www.liqpay.ua/api/3/checkout';

    /**
     * @param array All currencies
     * 
     * */
    protected $_supportedCurrencies = array(
        self::CURRENCY_UAH,
        self::CURRENCY_USD,
        self::CURRENCY_EUR
    );

    /**
     * @param string Public Key
     * 
     * */
    private $_public_key;

    /**
     * @param string Private Key
     * 
     * */
    private $_private_key;

    /**
     * @param string Server response
     * 
     * */
    private $_server_response_code = null;

    /**
     * Constructor Liqpay class
     *
     * @param string $public_key
     * @param string $private_key
     * @param string $api_url (optional)
     *
     * @throws InvalidArgumentException
     */
    public function __construct($public_key, $private_key, $api_url = null)
    {
        # Check Public Key
        if (empty($public_key)) 
        {
            # Stop job and show error
            throw new InvalidArgumentException(esc_html__('Public Key is not entered in the settings', 'mrkv-liqpay-extended'));
        }

        # Check Private Key
        if (empty($private_key)) 
        {
            # Stop job and show error
            throw new InvalidArgumentException(esc_html__('Private Key is not entered in the settings', 'mrkv-liqpay-extended'));
        }

        # Save Public Key
        $this->_public_key = $public_key;
        # Save Private Key
        $this->_private_key = $private_key;
        
        # If url not null
        if (null !== $api_url) 
        {
            # Save api url
            $this->_api_url = $api_url;
        }
    }

    /**
     * Return last api response http code
     *
     * @return string|null
     */
    public function get_response_code()
    {
        # Return response code
        return $this->_server_response_code;
    }

    /**
     * Language of the LiqPay payment page for the current visitor
     *
     * @param WC_Order|null $order Order being paid
     * @return string "uk" or "en"
     */
    public static function mrkv_liqpay_get_language($order = null)
    {
        $locale = '';

        if (function_exists('pll_current_language'))
        {
            $locale = pll_current_language('locale');
        }
        else
        {
            $code = apply_filters('wpml_current_language', null);

            if (is_string($code) && '' !== $code)
            {
                $languages = apply_filters('wpml_active_languages', null);
                $locale = isset($languages[$code]['default_locale']) ? $languages[$code]['default_locale'] : $code;
            }
            elseif (!empty($GLOBALS['TRP_LANGUAGE']))
            {
                $locale = $GLOBALS['TRP_LANGUAGE'];
            }
        }

        if (empty($locale) && function_exists('get_locale'))
        {
            $locale = get_locale();
        }

        $language = 'uk';

        if (is_string($locale) && '' !== $locale)
        {
            $language = in_array(strtolower(substr($locale, 0, 2)), array('uk', 'ru'), true) ? 'uk' : 'en';
        }

        return apply_filters('mrkv_liqpay_language', $language, $order);
    }

    /**
     * Create link for request
     *
     * @param array $params
     *
     * @return string
     *
     * @throws InvalidArgumentException
     */
    public function cnb_link($params)
    {
        # Combine all parameters
        $params    = $this->cnb_params($params);
        # Encode all parameters
        $data      = $this->encode_params($params);
        # Create signature
        $signature = $this->cnb_signature($params);

        # Return request url 
        return $this->_checkout_url . '?' . build_query(array('data' => $data, 'signature' => $signature));
    }
    
    /**
     * Return raw data for custom form
     *
     * @param $params All params
     * @return array
     */
    public function cnb_form_raw($params)
    {
        # Get all params
        $params = $this->cnb_params($params);
        
        # Return all data
        return array(
            'url'       => $this->_checkout_url,
            'data'      => $this->encode_params($params),
            'signature' => $this->cnb_signature($params)
        );
    }

    /**
     * Create signature data
     *
     * @param array $params
     *
     * @return string
     */
    public function cnb_signature($params)
    {
        # Get all params
        $params      = $this->cnb_params($params);
        # Get Private key 
        $private_key = $this->_private_key;

        # Encode json params
        $json      = $this->encode_params($params);
        # Create signature
        $signature = $this->str_to_sign($private_key . $json . $private_key);

        # Return signature
        return $signature;
    }

    /**
     * Return all params function
     *
     * @param array $params All params
     *
     * @return array $params
     */
    private function cnb_params($params)
    {
        # Set Public Key
        $params['public_key'] = $this->_public_key;

        # Check version data
        if (!isset($params['version'])) 
        {
            # Show Error message
            throw new InvalidArgumentException(esc_html__('The version value is not set', 'mrkv-liqpay-extended'));
        }

        # Check Amount of order
        if (!isset($params['amount'])) 
        {
            # Show Error message
            throw new InvalidArgumentException(esc_html__('The value of the request amount is not set', 'mrkv-liqpay-extended'));
        }

        # Check Currency data
        if (!isset($params['currency'])) 
        {
            # Show Error message
            throw new InvalidArgumentException(esc_html__('Currency value is not set', 'mrkv-liqpay-extended'));
        }

        # Check currency support
        if (!in_array($params['currency'], $this->_supportedCurrencies)) 
        {
            # Show Error message
            throw new InvalidArgumentException(esc_html__('Currency is not supported', 'mrkv-liqpay-extended'));
        }

        # Check description data
        if (!isset($params['description'])) 
        {
            # Show Error message
            throw new InvalidArgumentException(esc_html__('Description value is not set', 'mrkv-liqpay-extended'));
        }

        # Return all params
        return $params;
    }

    /**
     * Encode json params data
     *
     * @param array $params All params
     * @return string
     */
    private function encode_params($params)
    {
        # Return params
        return base64_encode(json_encode($params));
    }

    /**
     * Decode json params data
     *
     * @param string $params All params
     * @return array
     */
    public function decode_params($params)
    {
        # Return params
        return json_decode(base64_decode($params), true);
    }

    /**
     * Convert strig to signature
     *
     * @param string $str
     *
     * @return string
     */
    public function str_to_sign($str)
    {
        # Set signature
        $signature = base64_encode(sha1($str, 1));

        # Return signature
        return $signature;
    }

    /**
     * Cancel a hold (LiqPay releases it with the refund action)
     *
     * @param int|string $order_id Order id sent to LiqPay
     * @param float|string $amount Amount
     * @return array LiqPay answer, or array with the key "error" if the request failed
     */
    public function mrkv_liqpay_hold_cancel($order_id, $amount)
    {
        return $this->refund($order_id, $amount);
    }

    /**
     * Refund a payment or a part of it
     *
     * @param int|string $order_id Order id sent to LiqPay
     * @param float|string $amount Amount
     * @return array LiqPay answer, or array with the key "error" if the request failed
     */
    public function refund($order_id, $amount)
    {
        return $this->api_request('refund', $order_id, $amount);
    }

    /**
     * Finalize a hold
     *
     * @param int|string $order_id Order id sent to LiqPay
     * @param float|string $amount Amount
     * @return array LiqPay answer, or array with the key "error" if the request failed
     */
    public function mrkv_liqpay_hold_final($order_id, $amount)
    {
        return $this->api_request('hold_completion', $order_id, $amount);
    }

    /**
     * Payment state of an order (LiqPay "status" action): the same fields as the callback data
     *
     * @param int|string $order_id Order id sent to LiqPay
     * @return array LiqPay answer, or array with the key "error" if the request failed or there is no payment
     */
    public function status($order_id)
    {
        return $this->api_request('status', $order_id, null);
    }

    /**
     * Send a signed request to the LiqPay API
     *
     * @param string $action LiqPay action
     * @param int|string $order_id Order id sent to LiqPay
     * @param float|string|null $amount Amount, null for an action without one
     * @return array LiqPay answer, or array with the key "error" if the request failed
     */
    private function api_request($action, $order_id, $amount)
    {
        $url = 'https://www.liqpay.ua/api/request';

        $data_array = array(
            'action'     => $action,
            'version'    => 3,
            'public_key' => $this->_public_key,
            'order_id'   => $order_id,
            'amount'     => $amount
        );

        if (null === $amount) {
            unset($data_array['amount']);
        }

        $json_data = json_encode($data_array);
        $data = base64_encode($json_data);

        # Create the signature
        $signature_str = $this->_private_key . $data . $this->_private_key;
        $signature = base64_encode(sha1($signature_str, true));

        # Prepare POST fields
        $post_fields = http_build_query(array(
            'data' => $data,
            'signature' => $signature
        ));

        # Make the POST request using WordPress HTTP API
        $response = wp_remote_post($url, array(
            'method'    => 'POST',
            'body'      => $post_fields,
            'headers'   => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
            'timeout'   => 30
        ));

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error'   => $response->get_error_message()
            );
        }

        $decoded = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($decoded)) {
            return array(
                'success' => false,
                'error'   => 'Invalid response from LiqPay'
            );
        }

        # LiqPay answers errors with HTTP 200 and result = error
        if (isset($decoded['result']) && $decoded['result'] === 'error') {
            return array(
                'success'  => false,
                'error'    => !empty($decoded['err_description']) ? $decoded['err_description'] : (isset($decoded['err_code']) ? $decoded['err_code'] : 'LiqPay error'),
                # Kept for callers that tell errors apart, e.g. "payment_not_found" for "Check payment status"
                'err_code' => isset($decoded['err_code']) ? (string) $decoded['err_code'] : ''
            );
        }

        return $decoded;
    }
}
