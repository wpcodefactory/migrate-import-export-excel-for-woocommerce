<?php
/**
 * Store Migration for WooCommerce - The Store Migration screens.
 *
 * One page (WPFactory > Store Migration) with the screens of the approved mockup, drawn by assets/js/smx-admin.js on the
 * engine's AJAX actions: Start (the migration order with counts, recent jobs), Export (background files with filters),
 * Import (file, match columns, check, import in the background, result), History, Settings. The brand mark is the
 * plugin's own logo. Pro adds its screens and buttons through its own script (schedules, whole store, delete, undo);
 * free shows one "What Pro adds" card and no locked control. The earlier screens stay reachable at
 * &smx_classic=1 (the test suite drives them); their old tab addresses open the matching new screen.
 * The same files ship in the Pro plugin (qa/sync-engine.py).
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Admin' ) ) :

	class WPFactory_WC_PROCM_Admin {

		/**
		 * Page slug (unchanged since 3.0), and the settings options.
		 */
		const SLUG     = 'store-migration-woocommerce';
		const MANAGERS = 'wpfactory_wc_procm_managers';
		const EMAILS   = 'wpfactory_wc_procm_account_emails';

		/**
		 * The plugin's main file (free or Pro), for asset addresses.
		 *
		 * @var string
		 */
		public static $file = '';

		/**
		 * Hooks.
		 *
		 * @param string $file The plugin's main file.
		 */
		public static function init( $file ) {
			self::$file = $file;
			add_action( 'wpfactory_wc_procm_output_settings', array( __CLASS__, 'render' ), 1 );
			add_action( 'wpfactory_wc_procm_pro_output_settings', array( __CLASS__, 'render' ), 1 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
			add_action( 'admin_init', array( __CLASS__, 'old_tabs' ) );
			add_action( 'wp_ajax_wpfactory_wc_procm_settings', array( __CLASS__, 'ajax_settings' ) );
			add_action( 'wp_ajax_wpfactory_wc_procm_start', array( __CLASS__, 'ajax_start' ) );
			add_filter( 'wpfactory_wc_procm_capability', array( __CLASS__, 'managers' ), 5 );
		}

		/**
		 * The plugin page's address: free and Pro each keep their own (bookmarks and links of 3.0 still work).
		 *
		 * @return string
		 */
		public static function slug() {
			return ( self::$file && '-pro.php' === substr( basename( self::$file ), -8 ) ) ? self::SLUG . '-pro' : self::SLUG;
		}

		/**
		 * Whether this request is for the earlier screens.
		 *
		 * @return bool
		 */
		public static function classic() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- a display switch, no action.
			return isset( $_GET['smx_classic'] ) || isset( $_POST['smx_classic'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] );
		}

		/**
		 * Whether this request draws the earlier screens on our page (their scripts and styles load only then).
		 *
		 * @return bool
		 */
		public static function classic_page() {
			return self::ours() && self::classic();
		}

		/**
		 * Whether the current admin page is ours.
		 *
		 * @return bool
		 */
		private static function ours() {
			return isset( $_GET['page'] ) && self::slug() === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a page check.
		}

		/**
		 * Shop managers can import and export unless the setting says no.
		 *
		 * @param string $cap Capability.
		 * @return string
		 */
		public static function managers( $cap ) {
			return 'no' === get_option( self::MANAGERS, 'yes' ) ? 'manage_options' : $cap;
		}

		/**
		 * Old tab addresses (3.0 bookmarks) open the matching new screen.
		 */
		public static function old_tabs() {
			if ( ! self::ours() || self::classic() || ! isset( $_GET['tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return;
			}
			$tab  = strtolower( sanitize_key( wp_unslash( $_GET['tab'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$kind = 'products';
			foreach ( array( 'customers', 'users', 'coupons', 'orders', 'reviews', 'subscriptions', 'categories' ) as $k ) {
				if ( false !== strpos( $tab, $k ) ) {
					$kind = 'users' === $k ? 'customers' : ( 'categories' === $k ? 'terms' : $k );
				}
			}
			$screen = false !== strpos( $tab, 'export' ) ? 'export/' . $kind : ( 'intro' === $tab || 'settings' === $tab ? ( 'settings' === $tab ? 'settings' : 'start' ) : 'import/' . $kind );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::slug() ) . '#' . $screen );
			exit;
		}

		/**
		 * Draws the app (the earlier screens when asked for).
		 */
		public static function render() {
			if ( self::classic() ) {
				return;
			}
			echo '<div class="wrap smx-wrap"><hr class="wp-header-end" hidden><div id="smx-app" class="smx" aria-live="polite"><p class="smx-loading">' . esc_html__( 'Loading Store Migration...', 'store-migration-products-orders-import-export-with-excel' ) . '</p></div>';
			echo '<noscript><p>' . esc_html__( 'Store Migration needs JavaScript in your browser.', 'store-migration-products-orders-import-export-with-excel' ) . '</p></noscript></div>';
			remove_all_actions( current_action(), 10 ); // The earlier screens are not drawn under the app.
		}

		/**
		 * Data types for the screens: label, record count, match keys, options.
		 *
		 * @return array
		 */
		public static function kinds() {
			$labels = array(
				'products'      => __( 'Products', 'store-migration-products-orders-import-export-with-excel' ),
				'customers'     => __( 'Customers', 'store-migration-products-orders-import-export-with-excel' ),
				'coupons'       => __( 'Coupons', 'store-migration-products-orders-import-export-with-excel' ),
				'orders'        => __( 'Orders', 'store-migration-products-orders-import-export-with-excel' ),
				'reviews'       => __( 'Reviews', 'store-migration-products-orders-import-export-with-excel' ),
				'subscriptions' => __( 'Subscriptions', 'store-migration-products-orders-import-export-with-excel' ),
				'terms'         => __( 'Categories and tags', 'store-migration-products-orders-import-export-with-excel' ),
			);
			$out    = array();
			foreach ( array_keys( WPFactory_WC_PROCM_Engine::processors() ) as $kind ) {
				$p = WPFactory_WC_PROCM_Engine::processor( $kind );
				if ( ! $p ) {
					continue;
				}
				$out[ $kind ] = array(
					'kind'  => $kind,
					'label' => isset( $labels[ $kind ] ) ? $labels[ $kind ] : ucfirst( $kind ),
					'count' => self::count( $kind ),
					'keys'  => $p->match_keys(),
				);
			}
			return $out;
		}

		/**
		 * Records of a data type in the store (cheap queries).
		 *
		 * @param string $kind Data type.
		 * @return int
		 */
		private static function count( $kind ) {
			switch ( $kind ) {
				case 'products':
					$c = wp_count_posts( 'product' );
					return (int) $c->publish + (int) $c->private + (int) $c->draft + (int) $c->pending;
				case 'customers':
					$c = count_users();
					$r = isset( $c['avail_roles'] ) ? $c['avail_roles'] : array();
					// The same roles as the customer export: customers and subscribers.
					return (int) ( isset( $r['customer'] ) ? $r['customer'] : 0 ) + (int) ( isset( $r['subscriber'] ) ? $r['subscriber'] : 0 );
				case 'coupons':
					$c = wp_count_posts( 'shop_coupon' );
					return (int) $c->publish + (int) $c->draft + (int) $c->private;
				case 'orders':
					return (int) array_sum( array_map( 'wc_orders_count', array_map( 'strval', array_keys( wc_get_order_statuses() ) ) ) );
				case 'reviews':
					return (int) get_comments(
						array(
							'type'      => 'review',
							'post_type' => 'product',
							'count'     => true,
						)
					);
				case 'terms':
					return (int) wp_count_terms( array( 'taxonomy' => 'product_cat' ) );
			}
			return 0;
		}

		/**
		 * Loads the app on our page only.
		 *
		 * @param string $hook Admin page hook.
		 */
		public static function enqueue( $hook ) {
			if ( ! self::ours() || self::classic() ) {
				return;
			}
			$url = plugin_dir_url( self::$file );
			$dir = plugin_dir_path( self::$file );
			wp_enqueue_style( 'wpfactory-wc-procm-admin', $url . 'assets/css/smx-admin.css', array(), (string) filemtime( $dir . 'assets/css/smx-admin.css' ) );
			wp_enqueue_script( 'wpfactory-wc-procm-admin', $url . 'assets/js/smx-admin.js', array( 'wp-i18n' ), (string) filemtime( $dir . 'assets/js/smx-admin.js' ), true );
			wp_set_script_translations( 'wpfactory-wc-procm-admin', 'store-migration-products-orders-import-export-with-excel', $dir . 'langs' );
			$ai = class_exists( 'WPFactory_WC_PROCM_AI' ) && function_exists( 'wpfactory_ai' );
			/**
			 * Settings of the Store Migration screens (Pro adds its parts and script).
			 *
			 * @param array $config Settings.
			 */
			$config = apply_filters(
				'wpfactory_wc_procm_admin_config',
				array(
					'ajax'     => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'excel_process' ),
					'edition'  => 'free',
					'name'     => __( 'Store Migration', 'store-migration-products-orders-import-export-with-excel' ),
					'logo'     => $url . 'assets/img/icon.svg',
					'kinds'    => self::kinds(),
					'modes'    => array(
						'add'       => __( 'Add only', 'store-migration-products-orders-import-export-with-excel' ),
						'update'    => __( 'Update existing', 'store-migration-products-orders-import-export-with-excel' ),
						'upsert'    => __( 'Add and update', 'store-migration-products-orders-import-export-with-excel' ),
						'overwrite' => __( 'Overwrite every field', 'store-migration-products-orders-import-export-with-excel' ),
					),
					'formats'  => (array) apply_filters( 'wpfactory_wc_procm_export_formats', array( 'xlsx', 'csv' ) ), // phpcs:ignore WordPress.NamingConventions.ValidHookName -- documented in WPFactory_WC_PROCM_Export::format().
					'types'    => array_keys( WPFactory_WC_PROCM_Uploads::types() ),
					'statuses' => wc_get_order_statuses(),
					'ai'       => array(
						'available' => $ai,
						'ready'     => $ai && WPFactory_WC_PROCM_AI::ready(),
						'connect'   => $ai ? wpfactory_ai()->admin_url() : '',
						'pill'      => $ai && WPFactory_WC_PROCM_AI::ready() ? wp_strip_all_tags( wpfactory_ai()->pill( WPFactory_WC_PROCM_AI::PRODUCT ) ) : '',
					),
					'settings' => array(
						'managers' => 'no' !== get_option( self::MANAGERS, 'yes' ),
						'emails'   => 'yes' === get_option( self::EMAILS, 'no' ),
						'admin'    => current_user_can( 'manage_options' ),
					),
					'urls'     => array(
						'page'     => admin_url( 'admin.php?page=' . self::slug() ),
						'products' => admin_url( 'edit.php?post_type=product' ),
						'orders'   => admin_url( 'admin.php?page=wc-orders' ),
						'users'    => admin_url( 'users.php?role=customer' ),
						'coupons'  => admin_url( 'edit.php?post_type=shop_coupon' ),
						'pro'      => 'https://wpfactory.com/item/all-in-one-woocommerce-migration-import-export-to-excel/',
						'classic'  => admin_url( 'admin.php?page=' . self::slug() . '&smx_classic=1' ),
					),
				)
			);
			wp_add_inline_script( 'wpfactory-wc-procm-admin', 'window.wpfactoryWcProcmConfig = ' . wp_json_encode( $config ) . ';', 'before' );
		}

		/**
		 * AJAX: data for the Start screen (counts and recent jobs).
		 */
		public static function ajax_start() {
			if ( ! WPFactory_WC_PROCM_Jobs::allowed() ) {
				wp_send_json_error( array(), 403 );
			}
			check_ajax_referer( 'excel_process', 'secNonce' );
			wp_send_json_success(
				array(
					'kinds'  => self::kinds(),
					'recent' => array_slice( WPFactory_WC_PROCM_History::entries(), 0, 5 ),
				)
			);
		}

		/**
		 * AJAX: save the settings (administrators only).
		 */
		public static function ajax_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'Only administrators can change these settings.', 'store-migration-products-orders-import-export-with-excel' ) ), 403 );
			}
			check_ajax_referer( 'excel_process', 'secNonce' );
			if ( isset( $_POST['managers'] ) ) {
				update_option( self::MANAGERS, ! empty( $_POST['managers'] ) && 'false' !== $_POST['managers'] ? 'yes' : 'no' );
			}
			if ( isset( $_POST['emails'] ) ) {
				update_option( self::EMAILS, ! empty( $_POST['emails'] ) && 'false' !== $_POST['emails'] ? 'yes' : 'no' );
			}
			/**
			 * More settings saved from the Settings screen (Pro).
			 */
			do_action( 'wpfactory_wc_procm_settings_saved' );
			wp_send_json_success();
		}
	}

endif;
