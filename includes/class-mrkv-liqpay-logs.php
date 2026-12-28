<?php
defined( 'ABSPATH' ) || exit;

final class MRKV_LIQPAY_LOGS {
	public function clean() {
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
}
