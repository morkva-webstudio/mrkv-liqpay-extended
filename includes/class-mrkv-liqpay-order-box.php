<?php
/**
 * "LiqPay" box on the order screen: the payment details LiqPay sent (for fiscal receipts) and the
 * hold controls. The LiqPay logo is in the order header (mrkv_liqpay_order_header_logo()), the morkva
 * mark in the box title (css/morkva-liqpay-order.css).
 *
 * @package MrkvLiqpayExtended
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MRKV_LIQPAY_ORDER_BOX' ) ) {

	/**
	 * The details live in hidden meta (_mrkv_liqpay_*), which WordPress leaves out of "Custom fields".
	 */
	class MRKV_LIQPAY_ORDER_BOX {

		const BOX_ID = 'mrkv-liqpay-payment';

		/** AJAX action and nonce of "Check payment status". */
		const STATUS_ACTION = 'mrkv_liqpay_admin_status';

		/** LiqPay states the callback treats as paid or held. */
		const PAID_STATES = array( 'success', 'sandbox', 'hold_wait', 'wait_secure' );

		/** LiqPay states the callback treats as a failed payment. */
		const FAILED_STATES = array( 'failure', 'error', 'reversed', 'expired' );

		/**
		 * Rows shown, in order: meta key => label.
		 *
		 * @return array<string,string>
		 */
		public static function rows() {
			return array(
				'mrkv_liqpay_payment_status'       => __( 'LiqPay status', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_paytype'             => __( 'Paid with', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_sender_card_mask2'   => __( 'Card', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_sender_card_type'    => __( 'Payment system', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_authcode_debit'      => __( 'Approval code', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_rrn_debit'           => 'RRN',
				'_mrkv_liqpay_acq_id'              => __( 'Merchant ID', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_terminal_id'         => __( 'Terminal ID', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_total_amount'        => __( 'Amount charged', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_receiver_commission' => __( 'Commission', 'mrkv-liqpay-extended' ),
				'_transaction_id'                  => __( 'Payment ID', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_liqpay_order_id'     => __( 'LiqPay order ID', 'mrkv-liqpay-extended' ),
				'mrkv_liqpay_hold_final_date'      => __( 'Hold finalized', 'mrkv-liqpay-extended' ),
			);
		}

		/**
		 * Whether the box belongs on this order.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function applies( $order ) {
			return $order instanceof WC_Order && 'morkva-liqpay' === $order->get_payment_method();
		}

		/**
		 * Rows with a value: label => value.
		 *
		 * @param WC_Order $order Order.
		 * @return array<string,string>
		 */
		public static function values( $order ) {
			// amount_debit is in the card's currency, hryvnias for Ukrainian cards; the commission is in the payment currency.
			$money  = array(
				'_mrkv_liqpay_total_amount'        => 'UAH',
				'_mrkv_liqpay_receiver_commission' => $order->get_currency(),
			);
			$values = array();

			foreach ( self::rows() as $key => $label ) {
				$value = '_transaction_id' === $key ? $order->get_transaction_id() : $order->get_meta( $key );
				if ( ! is_scalar( $value ) || '' === (string) $value ) {
					continue;
				}
				$value = (string) $value;
				if ( '_mrkv_liqpay_paytype' === $key ) {
					$value = self::paytype_label( $value );
				}
				if ( isset( $money[ $key ] ) && is_numeric( $value ) ) {
					$value = number_format( (float) $value, 2, '.', '' ) . ' ' . $money[ $key ];
				}
				// amount_debit is the whole hold: less may be charged, or nothing if the hold is cancelled
				if ( '_mrkv_liqpay_total_amount' === $key && 'hold' === $order->get_meta( 'mrkv_liqpay_accuiring_action' ) ) {
					$charged = $order->get_meta( '_mrkv_liqpay_hold_charged' );
					if ( is_numeric( $charged ) ) {
						$value = number_format( (float) $charged, 2, '.', '' ) . ' ' . $order->get_currency();
					} elseif ( ! self::is_charged( $order ) ) {
						$released = in_array( $order->get_meta( 'mrkv_liqpay_payment_status' ), self::FAILED_STATES, true );
						$label    = $released ? __( 'Amount released', 'mrkv-liqpay-extended' ) : __( 'Amount on hold', 'mrkv-liqpay-extended' );
					}
				}
				$values[ $label ] = $value;
			}

			return $values;
		}

		/**
		 * LiqPay paytype as people say it; an unknown one as LiqPay sent it.
		 *
		 * @param string $paytype LiqPay paytype.
		 * @return string
		 */
		public static function paytype_label( $paytype ) {
			$labels = array(
				'card'        => __( 'Card', 'mrkv-liqpay-extended' ),
				'privat24'    => 'Privat24',
				'apay'        => 'Apple Pay',
				'gpay'        => 'Google Pay',
				'qr'          => __( 'QR code', 'mrkv-liqpay-extended' ),
				'moment_part' => __( 'Instant installments', 'mrkv-liqpay-extended' ),
				'paypart'     => __( 'Pay in parts', 'mrkv-liqpay-extended' ),
				'invoice'     => __( 'Invoice', 'mrkv-liqpay-extended' ),
				'cash'        => __( 'Cash', 'mrkv-liqpay-extended' ),
				'liqpay'      => 'LiqPay',
			);

			return isset( $labels[ $paytype ] ) ? $labels[ $paytype ] : $paytype;
		}

		/**
		 * Whether the money of a hold was charged: on the order page, in the LiqPay cabinet or automatically.
		 *
		 * @param WC_Order $order Order paid with a hold.
		 * @return bool
		 */
		private static function is_charged( $order ) {
			return $order->get_meta( 'mrkv_liqpay_hold_final_date' ) || $order->get_date_paid()
				|| in_array( $order->get_meta( 'mrkv_liqpay_payment_status' ), array( 'success', 'sandbox', 'wait_secure' ), true );
		}

		/**
		 * Whether the order waits for the shop to finalize or cancel its hold.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function is_held( $order ) {
			return 'hold' === $order->get_meta( 'mrkv_liqpay_accuiring_action' ) && $order->has_status( 'on-hold' );
		}

		/**
		 * Prints the box.
		 *
		 * @param WP_Post|WC_Order $object Order or its post.
		 */
		public static function render( $object ) {
			$order = $object instanceof WC_Order ? $object : wc_get_order( $object->ID );
			if ( ! $order ) {
				return;
			}

			$values = self::values( $order );

			if ( $values ) {
				echo '<table class="widefat striped mrkv-liqpay-box__details"><tbody>';
				foreach ( $values as $label => $value ) {
					echo '<tr><th>' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
				}
				echo '</tbody></table>';
			} elseif ( ! self::is_held( $order ) ) {
				echo '<p>' . esc_html__( 'Payment details appear here once LiqPay confirms the payment.', 'mrkv-liqpay-extended' ) . '</p>';
			}

			if ( self::is_held( $order ) ) {
				self::hold_controls( $order );
			} else {
				self::status_button( $order );
			}
		}

		/**
		 * Moves this box right after "Order actions" among the "high" side boxes of the screen.
		 *
		 * @param string $screen_id Order edit screen id.
		 */
		public static function place_after_order_actions( $screen_id ) {
			global $wp_meta_boxes;

			$high = $wp_meta_boxes[ $screen_id ]['side']['high'] ?? null;
			if ( ! is_array( $high ) || ! isset( $high[ self::BOX_ID ], $high['woocommerce-order-actions'] ) ) {
				return;
			}

			$box = $high[ self::BOX_ID ];
			unset( $high[ self::BOX_ID ] );

			$sorted = array();
			foreach ( $high as $id => $other ) {
				$sorted[ $id ] = $other;
				if ( 'woocommerce-order-actions' === $id ) {
					$sorted[ self::BOX_ID ] = $box;
				}
			}

			$wp_meta_boxes[ $screen_id ]['side']['high'] = $sorted; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		/**
		 * A saved box order (the admin dragged boxes) that does not know this box yet gets it right under
		 * "Order actions". Nothing is written: once the admin
		 * moves the box, WordPress saves it and that order is kept as it is.
		 *
		 * @param mixed $order Saved order: context => comma-separated box ids, or false.
		 * @return mixed
		 */
		public static function place_in_saved_order( $order ) {
			if ( ! is_array( $order ) ) {
				return $order;
			}

			foreach ( $order as $ids ) {
				if ( in_array( self::BOX_ID, explode( ',', (string) $ids ), true ) ) {
					return $order;
				}
			}

			$side = isset( $order['side'] ) && '' !== $order['side'] ? explode( ',', (string) $order['side'] ) : array();
			$at   = array_search( 'woocommerce-order-actions', $side, true );

			# "Order actions" is not in the saved side order: it stays "high", and so does this box after it
			if ( false === $at ) {
				return $order;
			}

			array_splice( $side, $at + 1, 0, self::BOX_ID );
			$order['side'] = implode( ',', $side );

			return $order;
		}

		/**
		 * "Check payment status" for an unpaid order the buyer was sent to LiqPay with (mrkv-liqpay-order-box.js).
		 *
		 * @param WC_Order $order Order.
		 */
		public static function status_button( $order ) {
			if ( $order->is_paid() || '' === (string) $order->get_meta( 'mrkv_liqpay_accuiring_action' ) ) {
				return;
			}

			printf(
				'<div class="mrkv-liqpay-status"><button type="button" class="button" data-mrkv-order="%1$s" data-mrkv-nonce="%2$s">%3$s</button><p class="mrkv-liqpay-status__result" aria-live="polite"></p></div>',
				esc_attr( (string) $order->get_id() ),
				esc_attr( wp_create_nonce( self::STATUS_ACTION ) ),
				esc_html__( 'Check payment status', 'mrkv-liqpay-extended' )
			);
		}

		/**
		 * AJAX: asks LiqPay for the payment state of the order and applies it the way the callback does
		 * (WC_Gateway_Morkva_Liqpay::mrkv_liqpay_apply_payment()). Answer: message, tone, reload.
		 */
		public static function admin_status() {
			check_ajax_referer( self::STATUS_ACTION, 'nonce' );

			if ( ! current_user_can( 'edit_shop_orders' ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to edit orders.', 'mrkv-liqpay-extended' ) ), 403 );
			}

			$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
			$order    = $order_id ? wc_get_order( $order_id ) : false;

			if ( ! self::applies( $order ) ) {
				wp_send_json_error( array( 'message' => __( 'This order is not paid with LiqPay.', 'mrkv-liqpay-extended' ) ), 404 );
			}

			if ( $order->is_paid() ) {
				wp_send_json_success( array( 'message' => __( 'The order is already paid.', 'mrkv-liqpay-extended' ), 'tone' => 'ok', 'reload' => false ) );
			}

			# All registered methods, not only the available ones: the order stays even if its method is turned off
			$gateways = WC()->payment_gateways()->payment_gateways();
			$gateway  = $gateways['morkva-liqpay'] ?? null;

			if ( ! $gateway ) {
				wp_send_json_error( array( 'message' => __( 'LiqPay is not set up.', 'mrkv-liqpay-extended' ) ) );
			}

			require_once LIQPAY_PLUGIN_PATH . 'includes/classes/MorkvaLiqPay.php';
			$keys = $gateway->get_keys_access();

			try {
				$liqpay = new MorkvaLiqPay( $keys['public_key'], $keys['private_key'] );
			} catch ( InvalidArgumentException $e ) {
				wp_send_json_error( array( 'message' => $e->getMessage() ) );
			}

			$answer = $liqpay->status( $order->get_id() );
			$state  = isset( $answer['status'] ) && is_string( $answer['status'] ) ? $answer['status'] : '';

			wc_get_logger()->debug(
				'--- Liqpay Status (admin) ---' . "\nOrder: " . $order->get_id() . "\nAnswer: " . wp_json_encode( array_intersect_key( (array) $answer, array_flip( array( 'result', 'status', 'err_code', 'err_description', 'error', 'action', 'payment_id', 'liqpay_order_id', 'paytype', 'amount', 'currency' ) ) ), JSON_UNESCAPED_UNICODE ), // no buyer data in the log
				array( 'source' => 'mrkv-liqpay-extended' )
			);

			# No payment for this order at LiqPay: the buyer left the payment page; nothing to change.
			# Real answer (sandbox, 2026-12-23): result/status "error", err_code "payment_not_found";
			# MorkvaLiqPay::api_request() turns it into success false + error + err_code.
			$not_found = isset( $answer['err_code'] ) && 'payment_not_found' === $answer['err_code'];
			if ( '' === $state ) {
				$reason = isset( $answer['error'] ) && is_scalar( $answer['error'] ) ? (string) $answer['error'] : (string) ( $answer['err_code'] ?? '' );
				$silent = $not_found || '' === $reason;
				wp_send_json_success(
					array(
						/* translators: %s: LiqPay error description */
						'message' => $silent ? __( 'LiqPay: the buyer has not paid yet.', 'mrkv-liqpay-extended' ) : sprintf( __( 'LiqPay did not answer: %s', 'mrkv-liqpay-extended' ), $reason ),
						'tone'    => $silent ? '' : 'error',
						'reload'  => false,
					)
				);
			}

			$before        = (string) $order->get_meta( 'mrkv_liqpay_payment_status' );
			$order_status  = $order->get_status();

			# The same state again: the callback already applied it, nothing new to note
			if ( $state !== $before ) {
				$answer['order_id'] = $order->get_id();
				$gateway->mrkv_liqpay_apply_payment( json_decode( wp_json_encode( $answer ) ) );
			}

			# Reload only when the order itself changed: otherwise the answer under the button would be lost
			$after  = wc_get_order( $order->get_id() );
			$reload = $after && $after->get_status() !== $order_status;

			if ( in_array( $state, self::PAID_STATES, true ) ) {
				$message = 'hold_wait' === $state ? __( 'LiqPay: the payment is on hold.', 'mrkv-liqpay-extended' ) : __( 'LiqPay: paid.', 'mrkv-liqpay-extended' );
				$tone    = 'ok';
			} elseif ( in_array( $state, self::FAILED_STATES, true ) ) {
				/* translators: %s: LiqPay payment status */
				$message = sprintf( __( 'LiqPay: the payment was not completed (%s).', 'mrkv-liqpay-extended' ), $state );
				$tone    = 'error';
			} elseif ( 'try_again' === $state ) {
				# A declined card (sandbox 4000…0002: err_code "limit"): no callback comes, the order waits for another try
				$reason  = isset( $answer['err_description'] ) && is_scalar( $answer['err_description'] ) ? (string) $answer['err_description'] : (string) ( $answer['err_code'] ?? '' );
				/* translators: %s: LiqPay error description */
				$message = sprintf( __( 'LiqPay: the payment did not go through (%s); the buyer can try again.', 'mrkv-liqpay-extended' ), $reason );
				$tone    = 'error';
			} else {
				/* translators: %s: LiqPay payment status */
				$message = sprintf( __( 'LiqPay: payment in progress (%s).', 'mrkv-liqpay-extended' ), $state );
				$tone    = '';
			}

			wp_send_json_success( array( 'message' => $message, 'tone' => $tone, 'reload' => $reload ) );
		}

		/**
		 * Finalize (the whole amount or less) or cancel the hold: actions mrkv_liqpay_final_payment_hold /
		 * mrkv_liqpay_cancel_payment_hold, js/admin/mrkv-liqpay-order-box.js.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function hold_controls( $order ) {
			?>
			<div class="mrkv-liqpay-hold" data-mrkv-order="<?php echo esc_attr( (string) $order->get_id() ); ?>" data-mrkv-nonce="<?php echo esc_attr( wp_create_nonce( 'mrkv_liqpay_hold_action' ) ); ?>">
				<p><label for="liqpay_amount"><?php esc_html_e( 'Enter amount', 'mrkv-liqpay-extended' ); ?></label><br>
					<input type="text" id="liqpay_amount" name="finalization_amount" value="<?php echo esc_attr( $order->get_total() ); ?>" required></p>
				<p class="mrkv-liqpay-hold__buttons">
					<button type="button" class="button" data-mrkv-hold="cancel"><?php esc_html_e( 'Cancel hold', 'mrkv-liqpay-extended' ); ?></button>
					<button type="button" class="button button-primary" data-mrkv-hold="final"><?php esc_html_e( 'Finalize', 'mrkv-liqpay-extended' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Holding period is 30 days', 'mrkv-liqpay-extended' ); ?></p>
			</div>
			<?php
		}
	}
}
