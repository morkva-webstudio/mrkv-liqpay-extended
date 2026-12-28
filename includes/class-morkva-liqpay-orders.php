<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

if (!class_exists('MRKV_LIQPAY_ORDERS'))
{
	class MRKV_LIQPAY_ORDERS
	{
		/**
	     * Generating meta boxes
	     *
	     * @since 1.0.0
	     */
	    public function mrkv_liqpay_add_meta_boxes($post_type, $post)
	    {
			if ( ! class_exists( 'WooCommerce' ) ) {
				return;
			}

	        if(class_exists( CustomOrdersTableController::class )){
	            $screen = wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
	            ? wc_get_page_screen_id( 'shop-order' )
	            : 'shop_order';
	        }
	        else{
	            $screen = 'shop_order';
	        }

	        if ( $post instanceof \WP_Post ) {
                $order_id = $post->ID;
            } elseif ( $post instanceof \WC_Order ) {
                $order_id = $post->get_id();
            } else {
                $order_id = false;
            }

	    	if ($order_id) 
	    	{
	            $order = wc_get_order($order_id);

            	if($order)
            	{
		            $payment_method = $order->get_payment_method();

		            if('morkva-liqpay' == $payment_method && $order->get_meta('mrkv_liqpay_accuiring_action') == 'hold')
		            {
		         		add_meta_box('mrkv_liqpay_hold', __('Liqpay Hold', 'mrkv-liqpay-extended'), array( $this, 'mrkv_liqpay_add_plugin_meta_box' ), $screen, 'side', 'core');   
		            }
            	}
	    	}
	    }

	    public function mrkv_liqpay_add_plugin_meta_box($post)
	    {
	    	if ( $post instanceof \WP_Post ) {
                $order_id = $post->ID;
            } elseif ( $post instanceof \WC_Order ) {
                $order_id = $post->get_id();
            } else {
                $order_id = false;
            }

	    	if ($order_id) 
	    	{
	            $order = wc_get_order($order_id);

	            if($order)
	            {
            		$order_status = $order->get_status();
			        if ($order_status == 'on-hold') 
			        {
			            $finalize_text = __('Finalize', 'mrkv-liqpay-extended');
				        $cancel_hold_text = __('Cancel hold', 'mrkv-liqpay-extended');
				        $enter_amount_text = __('Enter amount', 'mrkv-liqpay-extended');
				        $cancel_text = __('Cancel', 'mrkv-liqpay-extended');
				        $payment_amount = $order->get_total();
						$hold_nonce = wp_create_nonce( 'mrkv_liqpay_hold_action' );
		        		?>
				            <div id="hold_form_container">
				                <label for="liqpay_amount" class="label-on-top">
				                    <?php echo esc_attr($enter_amount_text); ?>
				                </label>
				                <div class="col-sm">
				                    <div class="input-group">
				                        <input type="text" id="liqpay_amount" name="finalization_amount" required="required"
				                               value="<?php echo esc_attr($payment_amount); ?>"/>
				                    </div>
				                </div>
				                <br/>
				                <div class="text-left">
				                    <a class="button button-danger" onclick="jQuery.ajax({
				                            url: '<?php echo esc_url(admin_url( "admin-ajax.php" )); ?>',
				                            type: 'POST',
				                            data: {
				                            	'action' : 'mrkv_liqpay_cancel_payment_hold',
				                                'order_id': '<?php echo esc_attr($order_id); ?>',
												'nonce': '<?php echo esc_js( $hold_nonce ); ?>'
				                            },
				                            success: function (response) {
				                                window.location.reload();
				                            },
				                        })"><?php echo esc_attr($cancel_hold_text); ?></a>                                     
				                
				                    <a class="button button-primary" onclick="jQuery.ajax({
				                            url: '<?php echo esc_url(admin_url( "admin-ajax.php" )); ?>',
				                            type: 'POST',
				                            data: {
				                            	'action' : 'mrkv_liqpay_final_payment_hold',
				                                'order_id': '<?php echo esc_attr($order_id); ?>',
				                                'finalization_amount': document.getElementById('liqpay_amount').value,
												'nonce': '<?php echo esc_js( $hold_nonce ); ?>'
				                            },
				                            success: function (response) {
				                                window.location.reload();
				                            },
				                        })"><?php echo esc_attr($finalize_text); ?></a>
				                </div>
				                <div>
				                	<?php echo esc_html__('Holding period is 30 days','mrkv-liqpay-extended'); ?></div>
				            </div>
		        		<?php
			        }
			        else
			        {
			        	echo esc_html__('Hold is not applied to the order.','mrkv-liqpay-extended');
			        }
	            }
	        }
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