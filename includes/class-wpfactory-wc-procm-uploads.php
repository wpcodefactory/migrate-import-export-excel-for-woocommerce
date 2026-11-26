<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Uploaded sheets.
 *
 * Uploaded sheets are kept in a private folder under uploads, one random name per upload, and removed after the
 * import (or by a daily clean-up when an import is left unfinished). The same class ships in the Pro plugin.
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Uploads' ) ) :

	class WPFactory_WC_PROCM_Uploads {

		/**
		 * Form field that carries the upload token from the mapping screen to every row request.
		 */
		const FIELD = 'smx_file';

		/**
		 * Daily clean-up event.
		 */
		const CRON = 'wpfactory_wc_procm_clean_uploads';

		/**
		 * File names earlier versions left inside the plugin folders.
		 */
		const LEGACY = array( 'importProducts.xlsx', 'import_customers.xlsx', 'import_orders.xlsx', 'import_coupons.xlsx', 'import_reviews.xlsx', 'import_subscriptions.xlsx', 'import_categories.xlsx', 'export.xlsx' );

		/**
		 * Hooks: clean-up event and removal of files earlier versions left in the plugin folders.
		 */
		public static function init() {
			add_action( self::CRON, array( __CLASS__, 'clean' ) );
			add_action( 'admin_init', array( __CLASS__, 'maintain' ) );
		}

		/**
		 * The private folder, created with an index file and a deny-all rule on first use.
		 */
		public static function dir() {
			$up  = wp_upload_dir( null, false );
			$dir = trailingslashit( $up['basedir'] ) . 'store-migration-excel';
			if ( ! is_dir( $dir ) ) {
				wp_mkdir_p( $dir );
			}
			if ( ! file_exists( $dir . '/index.php' ) ) {
				file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			if ( ! file_exists( $dir . '/.htaccess' ) ) {
				file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			return $dir;
		}

		/**
		 * A new random token for one upload.
		 */
		public static function token() {
			return strtolower( wp_generate_password( 32, false, false ) );
		}

		/**
		 * Moves the uploaded sheet into the private folder under its token.
		 *
		 * @param string $tmp_name Uploaded temp file.
		 * @param string $kind     products, customers, orders, coupons...
		 * @param string $token    From token().
		 */
		public static function save( $tmp_name, $kind, $token ) {
			return move_uploaded_file( $tmp_name, self::file( $kind, $token ) );
		}

		/**
		 * Hidden field for the mapping form.
		 *
		 * @param string $token From token().
		 */
		public static function field( $token ) {
			echo "<input type='hidden' name='" . esc_attr( self::FIELD ) . "' value='" . esc_attr( $token ) . "' />";
		}

		/**
		 * Path of the sheet a row request belongs to, or '' when the token is missing or the file is gone.
		 *
		 * @param string $kind products, customers, orders, coupons...
		 */
		public static function path( $kind ) {
			$token = isset( $_POST[ self::FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
			if ( ! preg_match( '/^[a-z0-9]{32}$/', $token ) ) {
				return '';
			}
			$path = self::file( $kind, $token );
			return file_exists( $path ) ? $path : '';
		}

		/**
		 * Message for a row request whose sheet is gone.
		 */
		public static function missing() {
			return "<p class='error'>" . esc_html__( 'The uploaded file for this import is no longer on the server. Upload it again to continue.', 'store-migration-products-orders-import-export-with-excel' ) . '</p>';
		}

		/**
		 * Full path for a kind and token.
		 *
		 * @param string $kind  products, customers, orders, coupons...
		 * @param string $token From token().
		 */
		private static function file( $kind, $token ) {
			return self::dir() . '/' . sanitize_key( $kind ) . '-' . $token . '.xlsx';
		}

		/**
		 * Schedules the daily clean-up and removes sheets earlier versions left in the plugin folders.
		 */
		public static function maintain() {
			if ( ! wp_next_scheduled( self::CRON ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
			}
			foreach ( array( 'store-migration-products-orders-import-export-with-excel', 'store-migration-excel-pro' ) as $slug ) {
				foreach ( self::LEGACY as $name ) {
					$legacy = WP_PLUGIN_DIR . '/' . $slug . '/includes/' . $name;
					if ( file_exists( $legacy ) ) {
						wp_delete_file( $legacy );
					}
				}
			}
		}

		/**
		 * Deletes sheets of imports left unfinished for more than a day.
		 */
		public static function clean() {
			$up  = wp_upload_dir( null, false );
			$dir = trailingslashit( $up['basedir'] ) . 'store-migration-excel';
			foreach ( (array) glob( $dir . '/*.xlsx' ) as $f ) {
				if ( is_file( $f ) && filemtime( $f ) < time() - DAY_IN_SECONDS ) {
					wp_delete_file( $f );
				}
			}
		}

		/**
		 * Removes the clean-up event (plugin deactivation).
		 */
		public static function unschedule() {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

endif;
