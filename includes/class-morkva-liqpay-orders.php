<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if (!class_exists('MRKV_LIQPAY_ORDERS'))
{
	class MRKV_LIQPAY_ORDERS
	{
		/**
	     * "LiqPay" box on the order screen (HPOS and posts), for orders paid with LiqPay
	     *
	     * @param string $post_type Screen id
	     * @param WP_Post|WC_Order $post Order or its post
	     */
	    public function mrkv_liqpay_add_meta_boxes($post_type, $post)
	    {
			if ( ! function_exists( 'wc_get_order' ) ) {
				return;
			}

			$order_screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
			if ( $post_type !== $order_screen && 'shop_order' !== $post_type ) {
				return;
			}

			$order = $post instanceof \WC_Order ? $post : ( $post instanceof \WP_Post ? wc_get_order( $post->ID ) : false );
			if ( ! MRKV_LIQPAY_ORDER_BOX::applies( $order ) ) {
				return;
			}

			# Second in the side column, under WooCommerce's "Order actions". WooCommerce registers its own
			# "high" side boxes (actions, attribution, customer history) before this hook, so the box is
			# moved right after "Order actions"; an admin who has dragged boxes has a saved order without
			# this box, and WordPress would put it above (high) or below (default) all of it — placed there
			# on the fly as well.
			add_meta_box( MRKV_LIQPAY_ORDER_BOX::BOX_ID, 'LiqPay', array( 'MRKV_LIQPAY_ORDER_BOX', 'render' ), $post_type, 'side', 'high' );
			add_filter( 'get_user_option_meta-box-order_' . $post_type, array( 'MRKV_LIQPAY_ORDER_BOX', 'place_in_saved_order' ) );
			MRKV_LIQPAY_ORDER_BOX::place_after_order_actions( $post_type );

			# Meta boxes are added before the admin header prints the styles, so this still lands in <head>
			wp_enqueue_style( 'mrkv-liqpay-order', LIQPAY_PLUGIN_URL . 'css/morkva-liqpay-order.css', array(), LIQPAY_VERSION );
			wp_enqueue_script( 'mrkv-liqpay-order', LIQPAY_PLUGIN_URL . 'js/admin/mrkv-liqpay-order-box.js', array(), LIQPAY_VERSION, true );
			wp_localize_script(
				'mrkv-liqpay-order',
				'MrkvLiqpayOrder',
				array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'statusAction' => MRKV_LIQPAY_ORDER_BOX::STATUS_ACTION,
					'checking'     => __( 'Checking…', 'mrkv-liqpay-extended' ),
				)
			);
	    }

	    public function mrkv_liqpay_cancel_payment_hold_func()
		{
			if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field( wp_unslash($_POST['nonce'])), 'mrkv_liqpay_hold_action')) {
		        wp_send_json_error(__('Invalid nonce.', 'mrkv-liqpay-extended'), 403);
		        wp_die();
		    }
			
			if (!current_user_can('edit_shop_orders')) {
				wp_send_json_error(__('You do not have permission to edit orders.', 'mrkv-liqpay-extended'), 403);
			}

			$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;

			if (!$order_id) {
	            return;
	        }

	        $order = wc_get_order($order_id);
	        if ($order) 
	        {
	            $order_status = $order->get_status();
		        if ($order_status == 'on-hold') 
		        {
		        	# All registered methods, not only the available ones: the order stays even if its method is turned off
                    $wc_gateways      = WC()->payment_gateways();
		    		$payment_gateways = $wc_gateways->payment_gateways();
		    		$liqpay_payment_gateway = $payment_gateways['morkva-liqpay'];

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

	        wp_die();
		}

		public function mrkv_liqpay_final_payment_hold_func()
		{
			if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field( wp_unslash($_POST['nonce'])), 'mrkv_liqpay_hold_action')) {
		        wp_send_json_error(__('Invalid nonce.', 'mrkv-liqpay-extended'), 403);
		        wp_die();
		    }
			
			if (!current_user_can('edit_shop_orders')) {
				wp_send_json_error(__('You do not have permission to edit orders.', 'mrkv-liqpay-extended'), 403);
			}

			$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;

			if (!$order_id) {
	            return;
	        }

	        $order = wc_get_order($order_id);
	        if ($order) 
	        {
	            $order_status = $order->get_status();
		        if ($order_status == 'on-hold') 
		        {
		        	# The amount field of the hold block: LiqPay charges it and releases the rest
		        	$amount = isset($_POST['finalization_amount']) ? str_replace(',', '.', preg_replace('/\s+/u', '', sanitize_text_field(wp_unslash($_POST['finalization_amount'])))) : (string) $order->get_total();

		        	if((float) $amount <= 0 || ($amount !== (string) $order->get_total() && !preg_match('/^\d+(\.\d{1,2})?$/', $amount)))
		        	{
		        		$order->add_order_note('Error: ' . __('Enter amount', 'mrkv-liqpay-extended') . ' (' . esc_html($amount) . ')');
		        		return;
		        	}

		        	# All registered methods, not only the available ones: the order stays even if its method is turned off
                    $wc_gateways      = WC()->payment_gateways();
		    		$payment_gateways = $wc_gateways->payment_gateways();
		    		$liqpay_payment_gateway = $payment_gateways['morkva-liqpay'];
		    		$mrkv_liqpay_token = $liqpay_payment_gateway->get_keys_access();

        			require_once(__DIR__ . '/classes/MorkvaLiqPay.php');
        			$mrkv_liqpay_payment = new MorkvaLiqPay($mrkv_liqpay_token['public_key'], $mrkv_liqpay_token['private_key']);

        			$result = $mrkv_liqpay_payment->mrkv_liqpay_hold_final($order_id, (float) $amount);

        			if(isset($result['error']))
        			{
        				$order->add_order_note('Error: ' . wp_json_encode($result['error'], JSON_UNESCAPED_UNICODE));
        			}
        			else
        			{
        				$order->update_meta_data('mrkv_liqpay_hold_final_date', current_time('mysql'));
        				$order->update_meta_data('_mrkv_liqpay_hold_charged', number_format((float) $amount, 2, '.', ''));
        				$order->add_order_note(__('Hold finalized', 'mrkv-liqpay-extended') . ': ' . $amount . ' ' . $order->get_currency());
		            	$order->payment_complete();
		            	$order->save();
        			}
		        }
	        }

	        wp_die();
		}
	}
}