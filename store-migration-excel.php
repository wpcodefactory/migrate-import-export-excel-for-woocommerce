<?php
/**
 * Plugin Name: Store Migration for WooCommerce
 * Description: Migrate - import and/or export - your Products, Reviews, Customers, Orders to WooCommerce with Excel.
 * Version: 4.0.0
 * Author: WPFactory
 * Author URI: https://wpfactory.com
 *
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 *
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 *
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Created On: 09-09-2020
 * Updated On: 24-05-2026
 *
 * Text Domain: store-migration-products-orders-import-export-with-excel
 * Domain Path: /langs
 */

defined( 'ABSPATH' ) || exit;

// While the Pro plugin is active it does everything this plugin does: this one stands aside (both would answer the same
// requests), and says so on the Plugins screen.
if ( ! function_exists( 'wpfactory_wc_procm_pro_is_active' ) ) {
	/**
	 * Whether Store Migration Pro is active on this site.
	 *
	 * @return bool
	 */
	function wpfactory_wc_procm_pro_is_active() {
		$active = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		foreach ( $active as $plugin ) {
			if ( '/store-migration-excel-pro.php' === substr( (string) $plugin, -30 ) ) {
				return true;
			}
		}
		return false;
	}
}
if ( wpfactory_wc_procm_pro_is_active() ) {
	add_action(
		'admin_notices',
		function () {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && 'plugins' === $screen->id ) {
				echo '<div class="notice notice-info"><p>' . esc_html__( 'Store Migration Pro is active and does everything the free plugin does. You can deactivate the free plugin.', 'store-migration-products-orders-import-export-with-excel' ) . '</p></div>';
			}
		}
	);
	return;
}


defined( 'WPFACTORY_WC_PROCM_VERSION' ) || define( 'WPFACTORY_WC_PROCM_VERSION', '4.0.0' );

defined( 'WPFACTORY_WC_PROCM_FILE' ) || define( 'WPFACTORY_WC_PROCM_FILE', __FILE__ );

// Bundled libraries (one Composer tree). PhpSpreadsheet and its dependencies are bundled under the plugin's own
// namespace prefix (composer-build/prefix.php), so another plugin's copy of them never clashes with this one.
defined( 'WPFACTORY_WC_PROCM_SPREADSHEET_NS' ) || define( 'WPFACTORY_WC_PROCM_SPREADSHEET_NS', 'WPFactory\\PROCM\\Vendor\\PhpOffice\\PhpSpreadsheet\\' );
require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

require_once plugin_dir_path( __FILE__ ) . 'includes/class-wpfactory-wc-procm.php';

if ( ! function_exists( 'wpfactory_wc_procm' ) ) {
	/**
	 * Returns the main instance of WPFactory_WC_PROCM to prevent the need to use globals.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function wpfactory_wc_procm() {
		return WPFactory_WC_PROCM::instance();
	}
}

add_action( 'plugins_loaded', 'wpfactory_wc_procm' );

/**
 * includes.
 */
require_once plugin_dir_path( __FILE__ ) . '/class-main.php';
require_once plugin_dir_path( __FILE__ ) . '/includes/products.php';
require_once plugin_dir_path( __FILE__ ) . '/includes/customers.php';
require_once plugin_dir_path( __FILE__ ) . '/includes/orders.php';
require_once plugin_dir_path( __FILE__ ) . '/includes/coupons.php';
require_once plugin_dir_path( __FILE__ ) . '/includes/class-wpfactory-wc-procm-uploads.php';
WPFactory_WC_PROCM_Uploads::init();
require_once plugin_dir_path( __FILE__ ) . '/includes/class-wpfactory-wc-procm-jobs.php';
WPFactory_WC_PROCM_Jobs::init();
// WPFactory AI (credits for the AI helpers; nothing is sent until an administrator connects the site): loaded by the
// Composer autoloader above; the newest copy of the library among the active plugins loads, once.
foreach ( array( 'processor', 'processor-products', 'processor-customers', 'processor-coupons', 'processor-orders', 'report', 'matcher', 'export', 'history', 'ai', 'admin', 'engine' ) as $wpfactory_wc_procm_part ) {
	require_once plugin_dir_path( __FILE__ ) . '/includes/engine/class-wpfactory-wc-procm-' . $wpfactory_wc_procm_part . '.php';
}
WPFactory_WC_PROCM_Engine::init();
WPFactory_WC_PROCM_Admin::init( __FILE__ );
register_deactivation_hook( __FILE__, array( 'WPFactory_WC_PROCM_Uploads', 'unschedule' ) );

/**
 * StoreMigrationWooCommerce class.
 *
 * @version 3.0.0
 *
 * @todo    (v3.0.0) remove all `extend-wp` mentions
 * @todo    (v3.0.0) rename plugin to "... for WooCommerce"
 */
class StoreMigrationWooCommerce extends StoreMigrationWooCommerceInit {

	public $plugin = 'eshopMigrationWooCommerce';
	public $slug   = 'store-migration-woocommerce';
	public $proUrl = 'https://wpfactory.com/item/all-in-one-woocommerce-migration-import-export-to-excel/';

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 */
	public function __construct() {

		add_action( 'admin_init', array( $this, 'adminPanels' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'BackEndScripts' ) );

		add_action( 'wpfactory_wc_procm_output_settings', array( $this, 'init' ) );


		$products = new StoreMigrationWooCommerce_Products();
		$users    = new StoreMigrationWooCommerce_Customers();
		$orders   = new StoreMigrationWooCommerce_Orders();
		$coupons  = new StoreMigrationWooCommerce_Coupons();

		add_action( 'wp_ajax_import_process',        array( $products, 'import_process' ) );

		add_action( 'wp_ajax_export_process',        array( $products, 'export_process' ) );

		add_action( 'wp_ajax_exportUsers_process',        array( $users, 'exportUsers_process' ) );

		add_action( 'wp_ajax_exportCoupons_process',        array( $coupons, 'exportCoupons_process' ) );

		add_action( 'wp_ajax_exportOrders_process',        array( $orders, 'exportOrders_process' ) );

		add_action( 'wp_ajax_importCustomers_process',        array( $users, 'importCustomers_process' ) );

		add_action( 'wp_ajax_importCoupons_process',        array( $coupons, 'importCoupons_process' ) );

		add_action( 'wp_ajax_importOrders_process',        array( $orders, 'importOrders_process' ) );

		// The same row handlers run imports in the background (WPFactory_WC_PROCM_Jobs).
		WPFactory_WC_PROCM_Jobs::register( 'import_process', array( $products, 'import_process' ), 'products', 'importfinalupload' );
		WPFactory_WC_PROCM_Jobs::register( 'importCustomers_process', array( $users, 'importCustomers_process' ), 'customers', 'customersfinalupload' );
		WPFactory_WC_PROCM_Jobs::register( 'importOrders_process', array( $orders, 'importOrders_process' ), 'orders', 'ordersfinalupload' );
		WPFactory_WC_PROCM_Jobs::register( 'importCoupons_process', array( $coupons, 'importCoupons_process' ), 'coupons', 'couponsfinalupload' );

		add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', array( $this, 'handle_custom_query_var' ), 10, 2 );

		add_action( 'wp_ajax_push_not',        array( $this, 'push_not' ) );

	}

	/**
	 * notification.
	 *
	 * @version 3.0.0
	 */
	public function notification() {
		// The 3.0 email signup for a Pro discount is gone (it sent the email to another site).
	}

	/**
	 * push_not.
	 */
	public function push_not() {
		delete_transient( $this->plugin . '_notification' );
	}

	/**
	 * notification_hook.
	 */
	public function notification_hook() {
		set_transient( $this->plugin . '_notification', true );
	}

	/**
	 * handle_custom_query_var.
	 */
	public function handle_custom_query_var( $query, $query_vars ) {
		if ( isset( $query_vars['s'] ) && ! empty( $query_vars['s'] ) ) {
			$query['s'] = esc_attr( $query_vars['s'] );
		}
		return $query;
	}

	/**
	 * BackEndScripts.
	 *
	 * @version 3.0.0
	 */
	public function BackEndScripts( $hook ) {

		if ( ! class_exists( 'WPFactory_WC_PROCM_Admin' ) || ! WPFactory_WC_PROCM_Admin::classic_page() ) {
			return; // Only on the earlier screens of this plugin's page.
		}

		wp_enqueue_style(
			$this->plugin . 'adminCss',
			plugins_url( '/css/backend.css?v=olu', __FILE__ )
		);

		wp_enqueue_script( 'jquery' );

		wp_enqueue_media();

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_script( 'jquery-ui-tabs' );

		wp_enqueue_style(
			$this->plugin . 'ui_style',
			plugins_url( '/css/jquery-ui.css', __FILE__ )
		);




		if ( ! wp_script_is( $this->plugin . '_fa', 'enqueued' ) ) {
			wp_enqueue_style(
				$this->plugin . '_fa',
				plugins_url( '/css/font-awesome.min.css', __FILE__ )
			);
		}

		wp_enqueue_script(
			$this->plugin . 'adminJs',
			plugins_url( '/js/backend.js?v=olu', __FILE__ ),
			array(
				'jquery',
				'wp-color-picker',
				'jquery-ui-tabs',
				'jquery-ui-draggable',
				'jquery-ui-droppable',
				'jquery-ui-accordion'
			),
			null,
			true
		);

		wp_localize_script(
			$this->plugin . 'adminJs',
			$this->plugin,
			array(
				'RestRoot'       => esc_url_raw( rest_url() ),
				'plugin_url'     => plugins_url( '', __FILE__ ),
				'siteUrl'        => site_url(),
				'ajax_url'       => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'plugin_wrapper' => $this->plugin,
				'exportCsv'      => __( 'Export to csv', 'store-migration-products-orders-import-export-with-excel' ),
				/* translators: %s: HTTP status code */
				'stopped'        => __( 'Stopped: the server returned an error (HTTP %s). Rows before this point were saved; nothing after it was processed.', 'store-migration-products-orders-import-export-with-excel' ),
			)
		);

	}

	/**
	 * init.
	 */
	public function init() {
		print "<div class='" . esc_attr( $this->plugin ) . "'>";
			$this->adminHeader();
			$this->adminSettings();
			$this->adminFooter();
		print '</div>';
	}

	/**
	 * proModal.
	 */
	public function proModal() {
		// No Pro popup in free.
	}

}

$instantiate = new StoreMigrationWooCommerce();
