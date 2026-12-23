<?php
/**
 * morkva logo and right sidebar on the LiqPay settings screen: review, Pro, other morkva plugins.
 *
 * @package MrkvLiqpayExtended
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MRKV_LIQPAY_SIDEBAR' ) ) {

	/**
	 * Same sidebar as the other free morkva payment plugins (UAPAY, IBAN).
	 */
	class MRKV_LIQPAY_SIDEBAR {

		const WPORG_URL = 'https://wordpress.org/plugins/mrkv-liqpay-extended/';
		const PRO_URL   = 'https://morkva.co.ua/shop/woocommerce-liqpay-extended-pro/';
		const SITE_URL  = 'https://morkva.co.ua/';
		const DOCS_URL  = 'https://docs.morkva.co.ua/uk';

		/**
		 * List of the free morkva plugins (links to wordpress.org) and its own transient: the Pro list
		 * (pluginManagementPro/v2) shares morkva_plugin_management_data, and whichever plugin fills a
		 * shared transient first decides what every other one shows.
		 */
		const PLUGINS_API = 'https://morkva.co.ua/wp-json/pluginManagement/v2';
		const PLUGINS_KEY = 'morkva_plugin_management_free_data';

		/**
		 * Settings title with the morkva logo at its right.
		 *
		 * @param string $title Method title.
		 */
		public static function header( $title ) {
			?>
			<div class="mrkv-liqpay-header">
				<h2>
					<small class="wc-admin-breadcrumb"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>" aria-label="<?php esc_attr_e( 'Return to payments', 'mrkv-liqpay-extended' ); ?>">&#x2934;&#xfe0e;</a></small>
					<?php echo esc_html( $title ); ?>
				</h2>
				<a class="mrkv-liqpay-logo" href="<?php echo esc_url( self::utm( self::SITE_URL ) ); ?>" target="_blank" rel="noopener noreferrer">
					<img src="<?php echo esc_url( LIQPAY_PLUGIN_URL . 'img/morkva-logo.svg' ); ?>" alt="morkva" width="114" height="35">
				</a>
			</div>
			<?php
		}

		/**
		 * Prints the sidebar.
		 */
		public static function render() {
			?>
			<div class="mrkv-liqpay-sidebar">
				<div class="mrkv-liqpay-sidebar__card">
					<h3><?php esc_html_e( 'Like this plugin?', 'mrkv-liqpay-extended' ); ?></h3>
					<p>
						<?php esc_html_e( 'Support our efforts with a 5-star review at', 'mrkv-liqpay-extended' ); ?>
						<a href="<?php echo esc_url( self::WPORG_URL . '#reviews' ); ?>" target="_blank" rel="noopener">WordPress.org</a>
					</p>
					<a class="button button-primary" href="<?php echo esc_url( self::WPORG_URL . '#reviews' ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Leave a review', 'mrkv-liqpay-extended' ); ?>
						<?php self::stars(); ?>
					</a>
					<p><?php esc_html_e( 'Not good enough for 5 stars? Contact us via the widget on our website, or check the documentation.', 'mrkv-liqpay-extended' ); ?></p>
					<div class="mrkv-liqpay-sidebar__buttons">
						<a class="button button-primary" href="<?php echo esc_url( self::utm( self::SITE_URL ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visit site', 'mrkv-liqpay-extended' ); ?></a>
						<a class="button" href="<?php echo esc_url( self::utm( self::DOCS_URL ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'mrkv-liqpay-extended' ); ?></a>
					</div>
				</div>

				<div class="mrkv-liqpay-sidebar__card">
					<h3><?php esc_html_e( 'Check out the Pro version', 'mrkv-liqpay-extended' ); ?></h3>
					<ul class="mrkv-liqpay-sidebar__features">
						<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Built-in LiqPay fiscal receipts (PRRO)', 'mrkv-liqpay-extended' ); ?></li>
						<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'PrivatBank payment by installments', 'mrkv-liqpay-extended' ); ?></li>
						<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Prepayment by card, the rest on delivery', 'mrkv-liqpay-extended' ); ?></li>
						<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Prepayment receipts in Checkbox', 'mrkv-liqpay-extended' ); ?></li>
						<li><?php esc_html_e( 'and more', 'mrkv-liqpay-extended' ); ?></li>
					</ul>
					<a class="button button-primary" href="<?php echo esc_url( self::utm( self::PRO_URL ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Buy the Pro version', 'mrkv-liqpay-extended' ); ?></a>
				</div>

				<?php self::other_plugins(); ?>
			</div>
			<?php
		}

		/**
		 * "Other free plugins" card, from the morkva plugin list (cached for 12 hours, 1 hour after a failure).
		 */
		private static function other_plugins() {
			$plugins = array_filter(
				self::fetch_plugins(),
				function ( $plugin, $key ) {
					return is_array( $plugin ) && ! self::is_this_plugin( $key, (string) ( $plugin['url'] ?? '' ) );
				},
				ARRAY_FILTER_USE_BOTH
			);

			if ( empty( $plugins ) ) {
				return;
			}

			$ukrainian = 0 === strpos( get_user_locale(), 'uk' );
			?>
			<div class="mrkv-liqpay-sidebar__card">
				<h3><?php esc_html_e( 'Other free plugins', 'mrkv-liqpay-extended' ); ?></h3>
				<p><?php esc_html_e( 'All our plugins are cross-compatible', 'mrkv-liqpay-extended' ); ?></p>
				<ul class="mrkv-liqpay-sidebar__plugins">
					<?php foreach ( $plugins as $plugin ) : ?>
						<?php
						if ( empty( $plugin['url'] ) || empty( $plugin['label'] ) ) {
							continue;
						}
						$description = $ukrainian ? ( $plugin['description'] ?? '' ) : ( $plugin['description_en'] ?? '' );
						?>
						<li>
							<a href="<?php echo esc_url( self::utm( $plugin['url'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $plugin['label'] ); ?></a>
							<?php if ( '' !== $description ) : ?>
								<span>&ndash; <?php echo esc_html( $description ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php
		}

		/**
		 * Whether a plugin list entry is this plugin, free or Pro: by its key or by a link to either version.
		 *
		 * @param string|int $key Plugin list key.
		 * @param string     $url Link from the plugin list.
		 * @return bool
		 */
		public static function is_this_plugin( $key, $url ) {
			if ( in_array( (string) $key, array( 'mrkv-liqpay-extended', 'mrkv-liqpay-extended-pro' ), true ) ) {
				return true;
			}

			return false !== strpos( $url, '/woocommerce-liqpay-extended' ) || false !== strpos( $url, '/mrkv-liqpay-extended' );
		}

		/**
		 * Plugin list keyed by slug, or an empty array.
		 *
		 * @return array
		 */
		private static function fetch_plugins() {
			$cached = get_transient( self::PLUGINS_KEY );

			if ( false === $cached ) {
				$response = wp_remote_get( self::PLUGINS_API, array( 'timeout' => 6 ) );
				$data     = is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response )
					? null
					: json_decode( wp_remote_retrieve_body( $response ), true );

				if ( empty( $data ) || ! is_array( $data ) ) {
					set_transient( self::PLUGINS_KEY, 'error', HOUR_IN_SECONDS );
					return array();
				}

				set_transient( self::PLUGINS_KEY, $data, 12 * HOUR_IN_SECONDS );
				$cached = $data;
			}

			return ( is_array( $cached ) && isset( $cached['plugins'] ) && is_array( $cached['plugins'] ) ) ? $cached['plugins'] : array();
		}

		/**
		 * Five stars from WordPress itself (wp_star_rating(), as on Plugins → Add New; styled by core admin CSS).
		 */
		private static function stars() {
			if ( ! function_exists( 'wp_star_rating' ) ) {
				require_once ABSPATH . 'wp-admin/includes/template.php';
			}
			echo '<span class="mrkv-liqpay-stars">' . wp_kses_post( wp_star_rating( array( 'rating' => 5, 'echo' => false ) ) ) . '</span>';
		}

		/**
		 * Adds this plugin's UTM tags to a link.
		 *
		 * @param string $url Link.
		 * @return string
		 */
		private static function utm( $url ) {
			return add_query_arg(
				array(
					'utm_source'   => 'plugin',
					'utm_medium'   => 'sidebar',
					'utm_campaign' => 'liqpay_free',
				),
				$url
			);
		}
	}
}
