<?php
defined( 'ABSPATH' ) || exit;

final class MRKV_LIQPAY_ORDER_STATUS {
    public function mrkv_liqpay_finalize_hold($order_id, $old_status, $new_status, $order)
    {
        $payment_method = $order->get_payment_method();

        # Only the money that is still on hold: for a charged payment the same LiqPay request is a full refund
        if('morkva-liqpay' == $payment_method && $order->get_meta('mrkv_liqpay_accuiring_action') == 'hold' && !$order->get_meta('mrkv_liqpay_hold_final_date') && $order->get_meta('mrkv_liqpay_payment_status') != 'success')
        {
            $wc_gateways      = WC()->payment_gateways();
            $payment_gateways = $wc_gateways->get_available_payment_gateways();

            if ( !isset( $payment_gateways['morkva-liqpay'] ) ) {
                return;
            }

            $liqpay_payment_gateway = $payment_gateways['morkva-liqpay'];

            if($liqpay_payment_gateway && $liqpay_payment_gateway->get_mrkv_liqpay_hold_enabled())
            {
                $hold_cancel_status = $liqpay_payment_gateway->get_mrkv_liqpay_hold_cancel_status();
                $is_cancelled_hold = false;

                if($hold_cancel_status)
                {
                    if ($new_status == $hold_cancel_status)
                    {
                        $is_cancelled_hold = true;
                    }
                }
                elseif($new_status == 'cancelled')
                {
                    $is_cancelled_hold = true;
                }

                if($is_cancelled_hold)
                {
                    require_once(__DIR__ . '/classes/MorkvaLiqPay.php');
                    $mrkv_liqpay_token = $liqpay_payment_gateway->get_keys_access();

                    $mrkv_liqpay_payment = new MorkvaLiqPay($mrkv_liqpay_token['public_key'], $mrkv_liqpay_token['private_key']);

                    $result = $mrkv_liqpay_payment->mrkv_liqpay_hold_cancel($order_id, $order->get_total());

                    if(isset($result['error']))
                    {
                        $order->add_order_note('Error: ' . wp_json_encode($result['error'], JSON_UNESCAPED_UNICODE));
                    }
                    else
                    {
                        $order->add_order_note(__('Hold canceled', 'mrkv-liqpay-extended'));
                    }
                }
            }
        }
    }
}
