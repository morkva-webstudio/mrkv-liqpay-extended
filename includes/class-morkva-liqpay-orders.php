<?php
if ( ! defined( 'ABSPATH' ) ) exit;
use Automattic\WooCommerce\Utilities\OrderUtil;

# Check if class exist
if (!class_exists('MRKV_LIQPAY_ORDERS'))
{
	/**
	 * Class for setup woo settings
	 */
	class MRKV_LIQPAY_ORDERS
	{
		/**
		 * Constructor for woo settings
		 * */
		function __construct()
		{
			# Add metabox to order edit
			add_action('add_meta_boxes', array( $this, 'mrkv_liqpay_add_meta_boxes' ), 10, 2);

			add_action( 'wp_ajax_mrkv_liqpay_cancel_payment_hold', array( $this, 'mrkv_liqpay_cancel_payment_hold_func' ) );

			add_action( 'wp_ajax_mrkv_liqpay_final_payment_hold', array( $this, 'mrkv_liqpay_final_payment_hold_func' ) );

			# "Check payment status" in the LiqPay order box (admin only, no nopriv)
			add_action( 'wp_ajax_' . MRKV_LIQPAY_ORDER_BOX::STATUS_ACTION, array( 'MRKV_LIQPAY_ORDER_BOX', 'admin_status' ) );

			add_action('mrkv_liqpay_settings_sidebar', [$this, 'mrkv_liqpay_settings_sidebar_func']);
			add_action('woocommerce_order_status_changed', [$this, 'mrkv_liqpay_finalize_hold'], 10, 4);
			add_action( 'init', [$this, 'mrkv_liqpay_schedule_log_cleanup'] );
			add_action( 'mrkv_liqpay_delete_old_logs_event', [$this, 'mrkv_liqpay_clean_logs'] );
		}

		public function mrkv_liqpay_schedule_log_cleanup() {
			if ( ! wp_next_scheduled( 'mrkv_liqpay_delete_old_logs_event' ) ) {
				wp_schedule_event( time(), 'twicedaily', 'mrkv_liqpay_delete_old_logs_event' );
			}
		}

		public function mrkv_liqpay_clean_logs() {
			$log_dir = defined( 'WC_LOG_DIR' ) ? WC_LOG_DIR : WP_CONTENT_DIR . '/uploads/wc-logs/';
			$source  = 'mrkv-liqpay-extended';
			$files   = glob( $log_dir . $source . '*.log' );

			if ( ! empty( $files ) && is_array( $files ) ) {
				$three_days_ago = time() - ( 3 * DAY_IN_SECONDS ); 

				foreach ( $files as $file ) {
					if ( file_exists( $file ) ) {
						$file_modified_time = filemtime( $file );

						if ( $file_modified_time < $three_days_ago ) {
							wp_delete_file( $file );
						}
					}
				}
			}
		}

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

		public function mrkv_liqpay_settings_sidebar_func()
		{
			?>
				<div class="morkva-settings-sidebar" style="flex: 1; min-width: 250px;">
					<div class="morkva-settings-sidebar_inner" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;margin-bottom:15px;">
						<h3 style="margin-top: 0;"><?php echo esc_html__( 'Like this plugin?', 'mrkv-liqpay-extended' ); ?></h3>
						<p>
							<?php echo esc_html__( 'Support our efforts with a', 'mrkv-liqpay-extended' ); ?>
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<?php echo esc_html__( 'review at', 'mrkv-liqpay-extended' ); ?> <a href="https://wordpress.org/plugins/mrkv-liqpay-extended/" target="_blank">WordPress.org</a>
						</p>
						<a class="button button-primary" href="https://wordpress.org/plugins/mrkv-liqpay-extended/" target="_blank">
							<?php echo esc_html__( 'Leave', 'mrkv-liqpay-extended' ) . ' '; ?>
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">
						</a>
						<p>
							<?php echo esc_html__( 'Isn’t good enough for a 5', 'mrkv-liqpay-extended' ); ?> 
							<img src="<?php echo esc_url(plugins_url( '../img/star.svg', __FILE__ )); ?>" alt="Star" alt="Star">? 
							<?php echo esc_html__( 'Contact us via the widget on our website, or check out', 'mrkv-liqpay-extended' ); ?> <a href="https://docs.morkva.co.ua/uk?utm_source=plugin&utm_medium=sidebar&utm_campaign=liqpay_free" target="_blank"> <?php echo esc_html__( 'documantation', 'mrkv-liqpay-extended' ); ?></a>
						</p>
						<div class="mrkv-btns-line-sidebar" style="display: flex;gap: 4px;">
							<a class="button button-primary" href="https://morkva.co.ua/?utm_source=plugin&utm_medium=sidebar&utm_campaign=liqpay_free" target="_blank">
								<?php echo esc_html__( 'Go to the website', 'mrkv-liqpay-extended' ); ?>
							</a>
							<a class="button" href="https://docs.morkva.co.ua/uk?utm_source=plugin&utm_medium=sidebar&utm_campaign=liqpay_free" target="_blank">
								<?php echo esc_html__( 'Documantation', 'mrkv-liqpay-extended' ); ?>
							</a>
						</div>
					</div>
					<div class="morkva-settings-sidebar_inner" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;margin-bottom:15px;">
						<h3 style="margin-top: 0;"><?php echo esc_html__( 'Check out pro-version', 'mrkv-liqpay-extended' ); ?></h3>
						<ul>
							<li>
								<img src="<?php echo esc_url(plugins_url( '../img/check.svg', __FILE__ )); ?>" alt="Check" alt="Check">
								<?php echo esc_html__( 'Pay by Parts', 'mrkv-liqpay-extended' ); ?>
							</li>
							<li>
								<img src="<?php echo esc_url(plugins_url( '../img/check.svg', __FILE__ )); ?>" alt="Check" alt="Check">
								<?php echo esc_html__( 'Payment status validation', 'mrkv-liqpay-extended' ); ?>
							</li>
							<li>
								<img src="<?php echo esc_url(plugins_url( '../img/check.svg', __FILE__ )); ?>" alt="Check" alt="Check">
								<?php echo esc_html__( 'Prepay', 'mrkv-liqpay-extended' ); ?>
							</li>
							<li><?php echo esc_html__( 'and more', 'mrkv-liqpay-extended' ); ?></li>
						</ul>
						<a class="button button-primary" href="https://morkva.co.ua/shop/woocommerce-liqpay-extended-pro/?utm_source=plugin&utm_medium=sidebar&utm_campaign=liqpay_free" target="_blank">
							<?php echo esc_html__( 'Buy Pro-version', 'mrkv-liqpay-extended' ); ?>
						</a>
					</div>
					<div class="morkva-settings-sidebar_inner" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;margin-bottom:15px;">
						<h3 style="margin-top: 0;"><?php echo esc_html__( 'Other free plugins', 'mrkv-liqpay-extended' ); ?></h3>
						<p><?php echo esc_html__( 'All our plugins are cross-compatible', 'mrkv-liqpay-extended' ); ?></p>
						<?php
							$mrkv_liqpay_transient_key = 'morkva_plugin_management_data';
							$mrkv_liqpay_cached_data = get_transient( $mrkv_liqpay_transient_key );
							if ( false !== $mrkv_liqpay_cached_data ) {
								$mrkv_liqpay_data = ( 'error' === $mrkv_liqpay_cached_data ) ? false : $mrkv_liqpay_cached_data;
							} else {
								
								$mrkv_liqpay_response = wp_remote_get( 'https://morkva.co.ua/wp-json/pluginManagementPro/v2', array(
									'headers'     => array(),
									'timeout'     => 6,
									'redirection' => 5,
									'httpversion' => '1.1',
									'sslverify'   => true,
								) );

								if ( is_wp_error( $mrkv_liqpay_response ) || 200 !== wp_remote_retrieve_response_code( $mrkv_liqpay_response ) ) {
									set_transient( $mrkv_liqpay_transient_key, 'error', HOUR_IN_SECONDS );
									$mrkv_liqpay_data = false;
								} else {
									$mrkv_liqpay_body = wp_remote_retrieve_body( $mrkv_liqpay_response );
									$mrkv_liqpay_data = json_decode( $mrkv_liqpay_body, true );

									if ( empty( $mrkv_liqpay_data ) || ! is_array( $mrkv_liqpay_data ) ) {
										set_transient( $mrkv_liqpay_transient_key, 'error', HOUR_IN_SECONDS );
										$mrkv_liqpay_data = false;
									} else {
										set_transient( $mrkv_liqpay_transient_key, $mrkv_liqpay_data, 12 * HOUR_IN_SECONDS );
									}
								}
							}

							$mrkv_liqpay_plugins = ( is_array( $mrkv_liqpay_data ) && isset( $mrkv_liqpay_data['plugins'] ) ) ? $mrkv_liqpay_data['plugins'] : [];

							if ( ! empty( $mrkv_liqpay_plugins ) ) {
								?>
									<ul style="list-style: disc;padding-left: 17px;">
										<?php
											foreach($mrkv_liqpay_plugins as $plugin_slug => $plugin_data)
											{
												if($plugin_slug == 'mrkv-liqpay-extended'){ continue; }
												?>
													<li>
														<a style="margin-bottom:5px;" href="<?php echo esc_attr($plugin_data['url'] ?? ''); ?>?utm_source=plugin&utm_medium=sidebar&utm_campaign=liqpay_free" target="_blank" class="plugin_line"><?php echo esc_attr($plugin_data['label'] ?? ''); ?></a>
														<span>- 
														<?php 
															$current_desc = (strpos(get_user_locale(), 'uk') === 0) 
																? ($plugin_data['description'] ?? '') 
																: ($plugin_data['description_en'] ?? '');
																
															echo esc_attr($current_desc); 
														?>
														</span>
													</li>
												<?php
											}
										?>
									</ul>
								<?php
							}
						?>
					</div>
				</div>
			<?php
		}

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
		        	# Get token by mono gateway
		        	# All registered methods, not only the available ones: the order stays even if its method is turned off
		    		$wc_gateways      = new WC_Payment_Gateways();
		    		$payment_gateways = $wc_gateways->payment_gateways();
		    		$liqpay_payment_gateway = $payment_gateways['morkva-liqpay'];

		    		# Include Api morkva liqpay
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

		        	# Get token by mono gateway
		        	# All registered methods, not only the available ones: the order stays even if its method is turned off
		    		$wc_gateways      = new WC_Payment_Gateways();
		    		$payment_gateways = $wc_gateways->payment_gateways();
		    		$liqpay_payment_gateway = $payment_gateways['morkva-liqpay'];
		    		$mrkv_liqpay_token = $liqpay_payment_gateway->get_keys_access();

		    		# Include Api Morkva liqpay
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