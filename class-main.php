<?php
/**
 * Store Migration for WooCommerce - StoreMigrationWooCommerceInit Class
 *
 * @version 3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

class StoreMigrationWooCommerceInit {

	public $tab;
	public $activeTab;
	public $importUrl           = 'importUrl';
	public $importFrequency     = 'importFrequency';
	public $autoimport          = 'autoimport';
	public $importTime          = 'importTime';
	public $numberOfRows        = 1;
	public $keyword             = '';
	public $posts_per_page      = '';
	public $sale_price          = '';
	public $regular_price       = '';
	public $price_selector      = '';
	public $sale_price_selector = '';
	public $sku                 = '';
	public $offset              = '';
	public $productCustomFields = 'productCustomFields';

	/**
	 * Whether the address names a tab of the earlier screens.
	 *
	 * @return bool
	 */
	protected function smx_has_tab() {
		return isset( $_GET['tab'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen to show; no action is taken.
	}

	/**
	 * The tab of the earlier screens asked for in the address, when it is one of them, else ''.
	 *
	 * @return string
	 */
	protected function smx_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen to show; no action is taken.
		return in_array( $tab, array( 'intro', 'faq', 'importProducts', 'exportProducts', 'customers', 'exportCustomers', 'coupons', 'exportCoupons', 'orders', 'exportOrders' ), true ) ? $tab : '';
	}

	/**
	 * adminHeader.
	 *
	 * @version 3.0.0
	 */
	public function adminHeader() {
		echo '<h1>';
		if ( ! $this->smx_has_tab() || $this->activeTab == 'intro' ) {
		} else {
			echo "<a class='arrows' href='?page=" . esc_html( $this->slug ) . "'><i class='arrows fa fa-arrow-left'></i></a>";
		}
		esc_html_e( 'Store Migration Products Orders Import Export with Excel for WooCommerce', 'store-migration-products-orders-import-export-with-excel' );
		echo '</h1>';
	}

	public function adminTabs() {

			$this->tab = array(
				'importProducts'      => 'Products',
				'customers'           => 'Customers',
				'coupons'             => 'Coupons',
				'orders'              => 'Orders',
				'faq'                 => 'Faq',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = '';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';

				{
					echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
				}
			}?>
			<?php
			echo '</h2>';
	}

	public function adminFaq() {
		?>
					<div id="accordion">

						<h3><?php esc_html_e( 'Migration Process Sequence', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>

						<div>
							<p><?php esc_html_e( 'Prerequisite for creating an order is products import.', 'store-migration-products-orders-import-export-with-excel' ); ?></p>
							<p><?php esc_html_e( 'Example:', 'store-migration-products-orders-import-export-with-excel' ); ?></p>
							<ol>
								<li><?php esc_html_e( 'Import Products', 'store-migration-products-orders-import-export-with-excel' ); ?></li>
								<li><?php esc_html_e( 'Import Coupons - optional', 'store-migration-products-orders-import-export-with-excel' ); ?></li>
								<li><?php esc_html_e( 'Import Customers  - optional', 'store-migration-products-orders-import-export-with-excel' ); ?></li>
								<li><?php esc_html_e( 'Import Orders - assign to already created customer or guest', 'store-migration-products-orders-import-export-with-excel' ); ?></li>
							</ol>

						</div>

						<h3><?php esc_html_e( 'Should customers be added before orders?', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>
						<div>
								<p><?php esc_html_e( 'This is optional. You either:', 'store-migration-products-orders-import-export-with-excel' ); ?></p>
								<ol>
									<li><?php esc_html_e( 'Import Customers  first, then the order', 'store-migration-products-orders-import-export-with-excel' ); ?></li>
								</ol>

						</div>
						<h3><?php esc_html_e( 'Am I required to first import products?', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>
						<div>
								<p><?php esc_html_e( 'You need to import products before trying to add any orders - during order import, product will not be created if not exist', 'store-migration-products-orders-import-export-with-excel' ); ?></p>

						</div>
						<h3><?php esc_html_e( 'How is Tax calculated in Orders?', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>
						<div>
								<p><?php esc_html_e( 'You can create the tax class, the edit existing products defining the Tax Class and Status, or while importing products from the excel file, define tax status and class for each imported product', 'store-migration-products-orders-import-export-with-excel' ); ?></p>
								<p><?php esc_html_e( 'Then, while importing Order tax will be calculated automatically', 'store-migration-products-orders-import-export-with-excel' ); ?></p>

						</div>
						<h3><?php esc_html_e( 'How is Shipping added in Orders?', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>
						<div>
								<p><?php esc_html_e( 'You will add a shipping method ', 'store-migration-products-orders-import-export-with-excel' ); ?></p>
								<p><?php esc_html_e( 'Moreover you will define in the excel file the total shipping cost', 'store-migration-products-orders-import-export-with-excel' ); ?></p>

						</div>
					</div>
		<?php
	}

	public function adminSettings() {

			$products = new StoreMigrationWooCommerce_Products();
			$users    = new StoreMigrationWooCommerce_Customers();
			$orders   = new StoreMigrationWooCommerce_Orders();
			$coupons  = new StoreMigrationWooCommerce_Coupons();

			$this->adminTabs();
		if ( $this->smx_has_tab() ) {
			$this->activeTab = $this->smx_tab();
		} else {
			$this->activeTab = 'intro';
		}

		if ( ! $this->smx_has_tab() || $this->activeTab == 'intro' ) {
			?>
				<div class='procsmeIntro'>
				<h2><?php print esc_html( 'migration process', 'store-migration-products-orders-import-export-with-excel' ); ?></h2>

					<div class='flex'>
						<div><span class='sequence'>A)</span></div>
						<div><span class='sequence'>B)</span></div>
						<div><span class='sequence'>C)</span></div>
					</div>

					<div class='flex'>
						<div class=''>

							<div class='flex'>

								<a class='circular' href='?page=<?php print esc_html( $this->slug ) . '&tab=' . esc_html( 'importProducts', 'store-migration-products-orders-import-export-with-excel' ); ?>'><?php print esc_html( 'products', 'store-migration-products-orders-import-export-with-excel' ); ?></a> <i class='arrows fa fa-arrow-right'></i>
							</div>

							<a class='circular customers' href='?page=<?php print esc_html( $this->slug ) . '&tab=' . esc_html( 'customers', 'store-migration-products-orders-import-export-with-excel' ); ?>'><?php print esc_html( 'customers', 'store-migration-products-orders-import-export-with-excel' ); ?></a>

						</div>

						<div>

							<a class='circular coupons' href='?page=<?php print esc_html( $this->slug ) . '&tab=' . esc_html( 'coupons', 'store-migration-products-orders-import-export-with-excel' ); ?>'><?php print esc_html( 'coupons', 'store-migration-products-orders-import-export-with-excel' ); ?></a>
						</div>
						<div class=''>
							<i class='arrows fa fa-arrow-right' ></i>
						</div>
						<div>

							<a class='circular orders' href='?page=<?php print esc_html( $this->slug ) . '&tab=' . esc_html( 'orders', 'store-migration-products-orders-import-export-with-excel' ); ?>'><?php print esc_html( 'orders', 'store-migration-products-orders-import-export-with-excel' ); ?></a>
						</div>
						<div>

							<a class='circular subscriptions' target='_blank' href='<?php print esc_url( $this->proUrl ); ?>' ><?php print esc_html( 'subscriptions', 'store-migration-products-orders-import-export-with-excel' ); ?></a>
						</div>
					</div>
				</div>
				<?php

		} elseif ( $this->activeTab == 'faq' ) {
			?>
				<div class='result'><?php $this->adminFaq(); ?> </div>
				<?php
		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'importProducts' ) {

			$this->tab = array(
				'importProducts' => 'Import Products',
				'exportProducts' => 'Export Products',
			);
			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'importProducts';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$products->importProductsDisplay();

		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'exportProducts' ) {

			$this->tab = array(
				'importProducts' => 'Import Products',
				'exportProducts' => 'Export Products',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'exportProducts';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$products->exportProductsDisplay();
		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'customers' ) {

			$this->tab = array(
				'customers'       => 'Import Customers',
				'exportCustomers' => 'Export Customers',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'customers';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$users->importUsersDisplay();
		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'exportCustomers' ) {

			$this->tab = array(
				'customers'       => 'Import Customers',
				'exportCustomers' => 'Export Customers',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'exportCustomers';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$users->exportUsersForm();
		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'exportCoupons' ) {

			$this->tab = array(
				'coupons'       => 'Import Coupons',
				'exportCoupons' => 'Export Coupons',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'exportCoupons';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$coupons->exportCouponsForm();

		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'orders' ) {

			$this->tab = array(
				'orders'       => 'Import Orders',
				'exportOrders' => 'Export Orders',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'orders';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$orders->importOrdersDisplay();
		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'exportOrders' ) {

			$this->tab = array(
				'orders'       => 'Import Orders',
				'exportOrders' => 'Export Orders',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'exportOrders';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$orders->exportOrdersForm();

		} elseif ( ! $this->smx_has_tab() || $this->activeTab == 'coupons' ) {

			$this->tab = array(
				'coupons'       => 'Import Coupons',
				'exportCoupons' => 'Export Coupons',
			);

			if ( $this->smx_has_tab() ) {
				$this->activeTab = $this->smx_tab();
			} else {
				$this->activeTab = 'coupons';
			}
			echo '<h2 class="nav-tab-wrapper" >';
			foreach ( $this->tab as $tab => $name ) {
				$class = ( $tab == $this->activeTab ) ? ' nav-tab-active' : '';
				echo "<a class='nav-tab" . esc_html( $class ) . " contant' href='?page=" . esc_html( $this->slug ) . '&tab=' . esc_html( $tab ) . "'>" . esc_html( $name ) . '</a>';
			}
			?>
				<?php
				echo '</h2>';

				$coupons->importCouponsDisplay();

		}
	}

	public function adminFooter() {
		?>
				<hr>
		<?php
	}

	public function adminPanels() {
		add_settings_section( $this->plugin . 'general', '', null, $this->plugin . 'general-options' );
	}

	public function adminProcessSettings() {
	}
}
