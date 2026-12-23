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

		/**
		 * Rows shown, in order: meta key => label.
		 *
		 * @return array<string,string>
		 */
		public static function rows() {
			return array(
				'mrkv_liqpay_payment_status'       => __( 'LiqPay status', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_sender_card_mask2'   => __( 'Card', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_sender_card_type'    => __( 'Payment system', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_authcode_debit'      => __( 'Approval code', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_rrn_debit'           => 'RRN',
				'_mrkv_liqpay_acq_id'              => __( 'Merchant ID', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_terminal_id'         => __( 'Terminal ID', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_total_amount'        => __( 'Amount charged', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_receiver_commission' => __( 'Commission', 'mrkv-liqpay-extended' ),
				'_mrkv_liqpay_liqpay_order_id'     => __( 'LiqPay payment ID', 'mrkv-liqpay-extended' ),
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
				$value = $order->get_meta( $key );
				if ( ! is_scalar( $value ) || '' === (string) $value ) {
					continue;
				}
				$value = (string) $value;
				if ( isset( $money[ $key ] ) && is_numeric( $value ) ) {
					$value = number_format( (float) $value, 2, '.', '' ) . ' ' . $money[ $key ];
				}
				$values[ $label ] = $value;
			}

			return $values;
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
