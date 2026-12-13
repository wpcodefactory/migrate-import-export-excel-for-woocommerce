<?php
/**
 * Store Migration for WooCommerce - StoreMigrationWooCommerce_Products Class
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

class StoreMigrationWooCommerce_Products {

	public $numberOfRows        = 1;
	public $keyword             = '';
	public $posts_per_page      = '';
	public $sale_price          = '';
	public $regular_price       = '';
	public $price_selector      = '';
	public $sale_price_selector = '';
	public $sku                 = '';
	public $offset              = '';
	public $plugin              = 'eshopMigrationWooCommerce';
	public $proUrl              = 'https://wpfactory.com/item/all-in-one-woocommerce-migration-import-export-to-excel/';

	public function custom_product_fields() {

			global $wpdb;
			$post_type = 'product';
			$query     = "
				SELECT DISTINCT($wpdb->postmeta.meta_key)
				FROM $wpdb->posts
				LEFT JOIN $wpdb->postmeta
				ON $wpdb->posts.ID = $wpdb->postmeta.post_id
				WHERE $wpdb->posts.post_type = '%s'
				AND $wpdb->postmeta.meta_key != ''
				AND $wpdb->postmeta.meta_key NOT RegExp '(^[_0-9].+$)'
				AND $wpdb->postmeta.meta_key NOT RegExp '(^[0-9]+$)'
			";
			$meta_keys = $wpdb->get_col( $wpdb->prepare( $query, $post_type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- the query text above holds only table names and one placeholder.
			set_transient( 'meta_keys', $meta_keys, 60 * 60 * 24 ); // create 1 Day Expiration
		if ( ! empty( $meta_keys ) ) {
			return $meta_keys;
		}
	}

	public function exportProductsDisplay() {
		?>
		<h2>
			<?php esc_html_e( 'EXPORT PRODUCTS', 'store-migration-products-orders-import-export-with-excel' ); ?>
		</h2>
		<p>
			<i><?php esc_html_e( 'Important Note: always save the generated export file in xlsx format to a new excel for import use.', 'store-migration-products-orders-import-export-with-excel' ); ?></i>
		</p>
		<div>
			<?php $this->exportProductsForm();
			echo "<div class='result'></div>"; ?>
		</div>
		<?php
	}

	public function vocabularySelect() {
		$taxonomy_objects = get_object_taxonomies( 'product', 'objects' );
		?>
		<form id='selectTaxonomy' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=exportProducts' ) ); ?>" >
			<select name='vocabularySelect' id='vocabularySelect' disabled readonly>
				<option value='' >
					<?php esc_html_e( 'Select..', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</option>
				<?php
				foreach ( $taxonomy_objects as $voc ) {
					?>
					<option value='<?php print esc_attr( $voc->name ); ?> '>
						<?php print esc_html( $voc->name ); ?>
					</option>
					<?php
				}
				?>
			</select>
		<?php
	}

	public function exportProductsForm() {

		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'posts_per_page' => '-1',
			)
		);
		if ( $query->have_posts() ) {
			?>
				<p class='exportToggler button button-secondary warning   btn btn-danger'><i class='fa fa-eye '></i>
					<?php esc_html_e( 'Filter & Fields to Show', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</p>

				<form name='selectTaxonomy' id='selectTaxonomy' method='post' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=exportProducts' ) ); ?>" >
					<table class='wp-list-table widefat fixed table table-bordered'>
						<tr>
							<td><?php $this->vocabularySelect(); ?></td>
						</tr>
					</table>
				</form>

				<form name='exportProductsForm' id='exportProductsForm' method='post' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=exportProducts' ) ); ?>" >
					<table class='wp-list-table widefat fixed table table-bordered'>

						<tr>
							<td>
								<?php esc_html_e( 'Keywords', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
								<input type='text' name='keyword' id='keyword' placeholder='<?php esc_html_e( 'Search term', 'store-migration-products-orders-import-export-with-excel' ); ?>'/>
							</td>
							<td></td><td></td>
						</tr>
						<tr>
							<td><?php esc_html_e( 'SKU', 'store-migration-products-orders-import-export-with-excel' ); ?></td>
							<td>
								<input type='text' name='sku' id='sku' placeholder='<?php esc_html_e( 'Search by SKU', 'store-migration-products-orders-import-export-with-excel' ); ?>'/>
							</td>
							<td></td><td></td>
						</tr>
						<tr>

						</tr>

						<tr>
							<td>
							<?php esc_html_e( 'Limit Results', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
								<input type='number' min="1" max="100000" style='width:100%;'  name='posts_per_page' id='posts_per_page' placeholder='<?php esc_html_e( 'Number to display..', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							</td>
							<input type='hidden' name='offset' style='width:100%;' id='offset' placeholder='<?php esc_html_e( 'Start from..', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							<input type='hidden' name='start' /><input type='hidden' name='total' />

							<td></td><td></td>
						</tr>

						<?php $taxonomy_objects = get_object_taxonomies( 'product', 'objects' ); ?>
					</table>

					<?php $taxonomy_objects = get_object_taxonomies( 'product', 'objects' ); ?>

					<table class='wp-list-table widefat fixed table table-bordered tax_checks'>
						<legend>
							<h2>
								<?php esc_html_e( 'TAXONOMIES TO SHOW', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</h2>
						</legend>
						<tr>
							<td>
								<input type="checkbox" name="check_all1" id="check_all1" ><label for="check_all1"><?php esc_html_e( 'Check All', 'store-migration-products-orders-import-export-with-excel' ); ?></label>
							</td>
						</tr>
						<tr>
							<?php
							$cols    = array();
							$checked = '';
							foreach ( $taxonomy_objects as $voc ) {

								if ( $voc->name == 'product_cat' || $voc->name == 'product_tag' ) {
									print "<td style='float:left'>
									<input type='checkbox' class='fieldsToShow' " . esc_attr( $checked ) . " name='toShow" . esc_attr( $voc->name ) . "' value='1'/>
								<label for='" . esc_attr( str_replace( '_', ' ', $voc->name ) ) . "'>" . esc_attr( str_replace( '_', ' ', $voc->name ) ) . '</label>
								</td>';
								}

								array_push( $cols, esc_attr( $voc->name ) );
							}
							?>
						</tr>
					</table>

					<table class='wp-list-table widefat fixed table table-bordered fields_checks'>
						<legend>
							<h2>
								<?php esc_html_e( 'FIELDS TO SHOW', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</h2>
						</legend>
						<tr>
							<td>
								<input type="checkbox" name="check_all2" id="check_all2" ><label for="check_all2"><?php esc_html_e( 'Check All', 'store-migration-products-orders-import-export-with-excel' ); ?></label>
							</td>
						</tr>
						<?php
						$cols = array( 'title', 'description', 'excerpt', 'post_name', '_variation_description', '_sku', '_regular_price', '_sale_price', '_weight', '_stock', '_stock_status', '_width', '_length', '_height', '_downloadable', '_download_limit', '_download_expiry', '_virtual', '_purchase_note', '_upsell_ids', '_crosssell_ids', '_thumbnail_id', '_product_image_gallery', '_sold_individually', '_backorders', '_featured', '_tax_status', '_tax_class' );
						?>

						<tr>

						<?php
						$checked = '';
						foreach ( $cols as $col ) {
							print "<td style='float:left'>
								<input type='checkbox' class='fieldsToShow'  name='toShow" . esc_attr( $col ) . "' value='1'/>
								<label for='" . esc_attr( $col ) . "'>" . esc_attr( $col ) . '</label>
								</td>';
						}

						?>

						</tr>
					</table>

					<input type='hidden' name='columnsToShow' value='1'  />
					<input type='hidden' id='action' name='action' value='wpfactory_wc_procm_export_products' />
					<?php wp_nonce_field( 'columnsToShow' ); ?>

					<?php submit_button( esc_html__( 'Search', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'Search' ); ?>

				</form>

			<div class='resultExport'>
				<?php $this->exportProducts(); ?>
			</div>
			<?php
		} else {
			print esc_html__( 'No Products to display...', 'store-migration-products-orders-import-export-with-excel' ); // end of checking for products
		}
	}

	public function exportProducts() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && ! empty( $_REQUEST['columnsToShow'] ) ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			$meta_query = array();

					$cat_query = array(
						array(
							'taxonomy' => 'product_type',
							'field'    => 'name',
							'terms'    => 'simple',
						),
					);

					if ( ! empty( $smx_post['sku'] ) ) {
						$this->sku = sanitize_text_field( $smx_post['sku'] );
						$sku       = array(
							'key'     => '_sku',
							'value'   => $this->sku,
							'compare' => 'LIKE',
						);

						array_push( $meta_query, $sku );
					} else {
						$this->sku = '';
					}

					if ( ! empty( $smx_post['keyword'] ) ) {
						$this->keyword = sanitize_text_field( $smx_post['keyword'] );
					}

					if ( ! empty( $smx_post['posts_per_page'] ) ) {
						$this->posts_per_page = (int) $smx_post['posts_per_page'];
					} else {
						$this->posts_per_page = '-1';
					}

					if ( ! empty( $smx_post['offset'] ) ) {
						$this->offset = (int) $smx_post['offset'];
					} else {
						$this->offset = '-1';
					}

					$query = new WP_Query(
						array(
							'post_type'      => 'product',
							's'              => $this->keyword,
							'meta_and_tax'   => true,
							'tax_query'      => $cat_query,
							'meta_query'     => $meta_query,
							'posts_per_page' => (int) $this->posts_per_page,
							'offset'         => (int) $this->offset,
						)
					);

			if ( $query->have_posts() ) {

				$query->the_post();

				$i = 0;
				?>
				<p class='message error'>
					<?php esc_html_e( 'Wait... Download is loading...', 'store-migration-products-orders-import-export-with-excel' ); ?>
					<b class='totalPosts'  ><?php print esc_html( $query->post_count ); ?></b>
				</p>

				<?php
				if ( $query->post_count <= 500 ) {
					$start = 0;
				} else {
					$start = 500;
				}
				print " <b class='startPosts'>" . esc_html( $start ) . '</b>';

			}
			$arrayIDs = array();

			$column_name = array( esc_html__( 'TITLE', 'store-migration-products-orders-import-export-with-excel' ), esc_html__( 'DESCRIPTION', 'store-migration-products-orders-import-export-with-excel' ), esc_html__( 'EXCERPT', 'store-migration-products-orders-import-export-with-excel' ), esc_html__( 'POST NAME', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'VARIATION DESCRIPTION', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'SKU', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'REGULAR PRICE', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'SALE PRICE', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'WEIGHT', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'STOCK', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'STOCK STATUS', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'WIDTH', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'LENGTH', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'HEIGHT', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'DOWNLOADABLE', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'DOWNLOAD LIMIT', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'DOWNLOAD EXPIRY', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'VIRTUAL', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'PURCHASE NOTE', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'UPSELL IDS', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'CROSSSELL IDS', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'THUMBNAIL ID', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'PRODUCT IMAGE GALLERY', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'SOLD INDIVIDUALLY', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'BACKORDERS', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'FEATURED', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'TAX STATUS', 'store-migration-products-orders-import-export-with-excel' ), ' ' . esc_html__( 'TAX CLASS', 'store-migration-products-orders-import-export-with-excel' ) );

			?>

			<div id="myProgress">
				<div id="myBar"></div>
			</div>

			<div class='exportTableWrapper'>
				<table id='toExport'>
					<thead>
						<tr>
							<th>
								<?php esc_html_e( 'ID', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</th>
							<?php
							$taxonomy_objects = get_object_taxonomies( 'product', 'objects' );

							foreach ( $taxonomy_objects as $tax ) {
								if ( ! strstr( $tax->name, 'pa_' ) ) {
									if ( isset( $smx_request[ 'toShow' . $tax->name ] ) ) { // show columns according to what is checked
										array_push( $column_name, esc_html( $tax->name ) );
									}
								}
							}
							foreach ( $column_name as $d ) {
								if ( isset( $smx_request[ 'toShow' . strtolower( str_replace( ' ', '_', $d ) ) ] ) ) {
									$d = strtoupper( str_replace( '_', ' ', $d ) );
									print '<th>' . esc_html( $d ) . '</th>';
								}
							}

							?>
						</tr>
					</thead>
					<tbody class='tableExportAjax'>
					</tbody>
				</table>
			</div>

			<?php

		}//check request
	}

	public function export_process() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			$meta_query = array();

					$cat_query = array(
						array(
							'taxonomy' => 'product_type',
							'field'    => 'name',
							'terms'    => 'simple',
						),
					);
					if ( ! empty( $smx_post['sku'] ) ) {
						$sku = sanitize_text_field( $smx_post['sku'] );
						$sku = array(
							'key'     => '_sku',
							'value'   => $sku,
							'compare' => '=',
						);

						array_push( $meta_query, $sku );
					} else {
						$sku = '';
					}
					if ( ! empty( $smx_post['keyword'] ) ) {
						$keyword = sanitize_text_field( $smx_post['keyword'] );
					}

					if ( ! empty( $smx_post['posts_per_page'] ) ) {
						$posts_per_page = (int) $smx_post['posts_per_page'];
					} else {
						$posts_per_page = '-1';
					}

					if ( ! empty( $smx_post['offset'] ) ) {
						$offset = (int) $smx_post['offset'];
					} else {
						$offset = '0';
					}

					$query = new WP_Query(
						array(
							'post_type'      => 'product',
							's'              => $keyword,
							'posts_per_page' => (int) $posts_per_page,
							'offset'         => (int) $offset,
							'meta_and_tax'   => true,
							'tax_query'      => $cat_query,
							'meta_query'     => $meta_query,
						)
					);

			if ( $query->have_posts() ) {

				$post_meta = array( '_sku', '_regular_price', '_sale_price', '_weight', '_stock', '_stock_status', '_width', '_length', '_height', '_downloadable', '_download_limit', '_download_expiry', '_virtual', '_purchase_note', '_upsell_ids', '_crosssell_ids', '_thumbnail_id', '_product_image_gallery', '_sold_individually', '_backorders', '_featured', '_tax_status', '_tax_class' );

				while ( $query->have_posts() ) {

					$query->the_post();
					global $product;
					global $woocommerce;

					?>
											<tr>
							<td><?php print esc_attr( get_the_ID() ); ?></td>
							<?php if ( $smx_request['toShowtitle'] ) { ?>
								<td><?php esc_html( the_title() ); ?></td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowdescription'] ) ) { ?>
								<td>
									<?php print esc_html( get_post_field( 'post_content', get_the_ID() ) ); ?>
								</td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowexcerpt'] ) ) { ?>
								<td>
									<?php print esc_html( get_post_field( 'post_excerpt', get_the_ID() ) ); ?>
								</td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowpost_name'] ) ) { ?>
									<td>
										<?php print esc_html( $post->post_name ); ?>
										<?php // print esc_html(get_post_field('post_name', get_the_ID()) )  ; ?>
									</td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShow_variation_description'] ) ) { ?>
								<td></td>
								<?php
							}
							?>

							<?php
							foreach ( $post_meta as $meta ) {
								if ( isset( $smx_request[ 'toShow' . $meta ] ) ) {
									if ( $meta != '_upsell_ids' && $meta != '_crosssell_ids' && $meta != '_thumbnail_id' && $meta != '_product_image_gallery' && $meta !== '_tax_class' ) {
										?>
										<td><?php print esc_html( get_post_meta( get_the_ID(), $meta, true ) ); ?></td>
										<?php
									} elseif ( $meta === '_upsell_ids' || $meta === '_crosssell_ids' ) {
											$ids = get_post_meta( get_the_ID(), $meta, true );
										if ( ! empty( $ids ) ) {
											$ids = implode( ',', (array) $ids );
										}
										?>
											<td><?php print esc_html( $ids ); ?></td>
										<?php
									} elseif ( $meta === '_thumbnail_id' ) {
										$imageUrl = wp_get_attachment_url( get_post_meta( get_the_ID(), $meta, true ) );
										?>
										<td><?php print esc_html( $imageUrl ); ?></td>
										<?php
									} elseif ( $meta === '_product_image_gallery' ) {
											$gallery = array();
											$ids     = get_post_meta( get_the_ID(), $meta, true );
											$ids     = explode( ',', $ids );
										foreach ( $ids as $id ) {
											$id = wp_get_attachment_url( $id );
											array_push( $gallery, $id );
										}
											$gallery = implode( ',', $gallery );
										?>
											<td><?php print esc_html( $gallery ); ?></td>
										<?php
									} elseif ( $meta === '_tax_class' ) {
										?>
										<td><?php print esc_html( str_replace( '-rate', '', get_post_meta( get_the_ID(), $meta, true ) ) ); ?></td>
									<?php } ?>
									<?php
								}
							}

							$terms = get_post_taxonomies( get_the_ID() );
							foreach ( $terms as $tax ) {
								$term = get_the_terms( get_the_ID(), $tax );
								if ( ! is_array( $term ) ) {
									$term = array();
								}
								if ( isset( $smx_request[ 'toShow' . $tax ] ) ) {// show columns according to what is checked
									if ( ! strstr( $tax, 'pa_' ) ) {
										$countTerms = count( $term );
										$i          = 0;
										print '<td>';
										$myterm = array();
										while ( $i < $countTerms ) {
											if ( ! empty( $term[ $i ]->name ) ) {
												array_push( $myterm, $term[ $i ]->name );
											}
											++$i;
										}
										$terms = implode( ',', $myterm );
										print esc_html( $terms );
										print '</td>';
									}
								}
							}

							print '</tr>';

				}//end while

				die;
			} else {
				print "<p class='warning' >" . esc_html__( 'No Product Found', 'store-migration-products-orders-import-export-with-excel' ) . '</p>';// end if
			}
		}//check request
	}

	public function importProductsDisplay() {

		?>
		<h2>
		<?php esc_html_e( 'IMPORT / UPDATE PRODUCTS', 'store-migration-products-orders-import-export-with-excel' ); ?>
		</h2>

		<p>
			<?php esc_html_e( 'Download the sample excel file, save it and add your Simple products. You can add your Custom Columns. Upload it using the form below.', 'store-migration-products-orders-import-export-with-excel' ); ?> <br/>
			<a href='<?php echo esc_url( plugins_url( '../example_excel/import-simple-products.xlsx', __FILE__ ) ); ?>'>
				<?php esc_html_e( 'Simple Products Sample', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</a>
		</p>

		<p>
			<span class='button button-secondary warning imageHandling' >
				<i class='fa fa-exclamation'></i> <?php esc_html_e( 'IMAGE HANDLING', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</span>
			<span class='button button-secondary warning productHandling' >
				<?php esc_html_e( 'SIMPLE vs VARIABLE Products', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</span>
			<span class='button button-secondary warning updateHandling' >
				<?php esc_html_e( 'UPDATE Info', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</span>
		</p>
		<div class='productInfo'>
			<p>
				<?php esc_html_e( 'Simple products: one product (found by its title) per row.', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</p>

			<p>
				1) <?php esc_html_e( 'Simple Products with NO Atrributes  - 1 product (defined by unique title) per Excel row. Only one needed in the excel file.', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</p>
		</div>

		<div class='updateinfo'>
			<p>
				<b>1)<?php esc_html_e( 'UPDATING VIA EXPORT SCREEN EXCEL', 'store-migration-products-orders-import-export-with-excel' ); ?></b>
			</p>
			<p>
				<?php esc_html_e( 'Export from export screen selecting ID, SKU and/or TITLE. ', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</p>
			<p>
				<i>
					<?php esc_html_e( "You need to click 'update only' and select the identifier for update(sku,title or ID).", 'store-migration-products-orders-import-export-with-excel' ); ?>
				</i>
			</p>
		</div>

		<div>
			<form method="post" id='product_import' enctype="multipart/form-data" action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=main' ) ); ?>">

				<table class="form-table">
						<tr valign="top">
							<td>
								<?php wp_nonce_field( 'excel_upload' ); ?>
								<input type="hidden"   name="importProducts" value="1" />
								<div class="uploader">
									<img src="" class='userSelected'/>
									<input type="file"  required name="file" class="productsFile"  accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" />
								</div>
							</td>
						</tr>
				</table>
				<?php submit_button( esc_html__( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'upload' ); ?>
			</form>
			<div class='result'>
				<?php $this->importProducts(); ?>
			</div>
		</div>
		<?php
	}

	public function importProducts() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && isset( $_POST['importProducts'] ) ) {

			check_admin_referer( 'excel_upload' );
			check_ajax_referer( 'excel_upload' );

			$smx_file = WPFactory_WC_PROCM_Uploads::uploaded();
			$filename = $smx_file ? $smx_file['tmp_name'] : '';

			if ( $smx_file && $smx_file['size'] > 0 ) {
				$smx_ext = WPFactory_WC_PROCM_Uploads::accepted( $smx_file );
				if ( '' !== $smx_ext ) {

					$smx_token = WPFactory_WC_PROCM_Uploads::token();
					$filename  = WPFactory_WC_PROCM_Uploads::store( $smx_file['tmp_name'], 'products', $smx_token, $smx_ext );

					try {
						$objPHPExcel = WPFactory_WC_PROCM_Uploads::load( $filename );
					} catch ( \Throwable $e ) {
						print WPFactory_WC_PROCM_Uploads::unreadable(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in unreadable().
						WPFactory_WC_PROCM_Uploads::delete( $filename );
						return;
					}

					$allDataInSheet = $objPHPExcel->getActiveSheet()->toArray( null, true, true, true );
					WPFactory_WC_PROCM_Uploads::cache( $filename, $allDataInSheet );
					$data           = count( $allDataInSheet );  // Here get total count of row in that Excel sheet
					$total          = $data;
					$totals         = $total - 1;

					$rownumber    = 1;
					$row          = $objPHPExcel->getActiveSheet()->getRowIterator( $rownumber )->current();
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells( false );

					$titleArray = array();

					$post_meta = array( 'ID', 'post_title', 'post_author', 'post_name', 'post_status', 'post_content', 'post_excerpt', '_sku', '_weight', '_regular_price', '_sale_price', '_stock', '_length', '_width', '_height', '_variation_description', '_downloadable', 'download_name', 'download_file', '_download_limit', '_download_expiry', '_virtual', '_purchase_note', '_upsell_ids', '_crosssell_ids', '_sold_individually', '_backorders', '_featured', '_tax_status', '_tax_class' );
					?>
					<span class='thisNum'></span>
					<div class='ajaxResponse'></div>

					<div class='woo-form-wrapper'>
						<form method='POST' id ='product_process' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce' ) ); ?>">

							<p>
								<?php esc_html_e( 'DATA MAPPING: Drag and drop excel columns on the right to product properties on the left.', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</p>

							<div class='columns3 border'>

								<p class=' update_onlyField'>
									<input type='checkbox' name='update_only' id='update_only' value='yes'  /> <b><i> <?php esc_html_e( 'UPDATE ONLY', 'store-migration-products-orders-import-export-with-excel' ); ?></i> </b>
									<select name='updateby' id='productupdateBy'>
										<option ><?php esc_html_e( 'update by...', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
										<option value='id'><?php esc_html_e( 'ID', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
										<option value='title'><?php esc_html_e( 'TITLE', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									</select>

								</p>

								<p class='hideOnUpdateById'>
									<input type='checkbox' name='add_always_new' id='add_always_new' value='yes'  /> <b> <?php esc_html_e( 'Always add new Products even if title is the same / will not work for variable products', 'store-migration-products-orders-import-export-with-excel' ); ?> </b>
								</p>

								<p class=''>
									<input type='checkbox' name='selectparent' id='selectparent' value='yes'  /> <b> <?php esc_html_e( 'Select Parent Categories as well ', 'store-migration-products-orders-import-export-with-excel' ); ?></b>
								</p>

								<h2>
									<?php esc_html_e( 'EXCEL COLUMNS', 'store-migration-products-orders-import-export-with-excel' ); ?>
								</h2>

								<p>
									<?php
									foreach ( $cellIterator as $cell ) {
										echo "<input type='button' class='draggable' style='min-width:100px;background:#000;color:#fff' key ='" . esc_attr( $cell->getColumn() ) . "' value='" . esc_attr( $cell->getValue() ) . "' />  <br/>";
									}
									?>
																	</p>

								<input type='hidden' name='importfinalupload' value='<?php print esc_attr( $total ); ?>' />
								<?php WPFactory_WC_PROCM_Uploads::field( $smx_token ); ?>
								<input type='hidden' name='start' value='2' />
								<input type='hidden' name='action' value='wpfactory_wc_procm_import_products' />
								<?php
									wp_nonce_field( 'excel_process', 'secNonce' );
									submit_button( esc_html__( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'check' );
								?>

							</div>

							<div class='columns3'>

								<h2>
									<?php esc_html_e( 'PRODUCT FIELDS', 'store-migration-products-orders-import-export-with-excel' ); ?>
								</h2>

								<?php
								foreach ( $post_meta as $meta ) {
									if ( $meta === 'ID' ) {
										echo '<p>
											<b>' . esc_html__( 'ID (for update purpose only) ', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='ID' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'post_name' ) {
										echo "<p class=''>
											<b>" . esc_html__( 'URL/SLUG ', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='post_name' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'post_title' ) {
										echo "<p class=''>
											<b>" . esc_html( strtoupper( str_replace( '_', ' ', esc_attr( $meta ) ) ) ) . "</b> <input type='text' name='" . esc_attr( $meta ) . "' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} else {
										echo '<p>
										<b>' . esc_html( strtoupper( str_replace( '_', ' ', esc_attr( $meta ) ) ) ) . "</b> <input type='text'  name='" . esc_attr( $meta ) . "' required readonly class='droppable' placeholder='Drop here column'  />
									</p>";
									}
								}
								?>



							</div>

							<div class='columns3'>
									</h2>
									<?php
									if ( ! empty( $this->custom_product_fields() ) ) {
										foreach ( $this->custom_product_fields() as $meta ) {
											echo '<p>
													<b>' . esc_html( strtoupper( str_replace( '_', ' ', esc_html( $meta ) ) ) ) . '</b>
											</p>';
										}
									} else {
										print '<i>' . esc_html__( 'You dont have any custom fields associated to any product. If there are, please Just create a test product from WordPress backend -add just title and press Publish-. After this action, you will be able to view here any custom field, from Plugins like ACF. In the end you can then delete this test product.', 'store-migration-products-orders-import-export-with-excel' ) . '</i>';
									}
									?>

								<h2>
									<?php esc_html_e( 'PRODUCT TAXONOMIES - ATTRIBUTES', 'store-migration-products-orders-import-export-with-excel' ); ?>
								</h2>

								<?php
								$taxonomy_objects = get_object_taxonomies( 'product', 'objects' );
								foreach ( $taxonomy_objects as $voc ) {
									if ( $voc->name !== 'product_type' ) {
										if ( ! strstr( $voc->name, 'pa_' ) ) {
											if ( $voc->name === 'product_cat' || $voc->name === 'product_tag' ) {
												echo '<p><b>' . esc_html( strtoupper( str_replace( '_', ' ', esc_html( $voc->name ) ) ) ) . "</b> <input type='text' style='min-width:200px' name='" . esc_attr( $voc->name ) . "' required readonly class='droppable' placeholder='Drop here column' key /></p>";
											}
										}
									}
								}
								?>

							</div>
						</form>
					</div>

					<?php

				} else {
					'<h3>' . esc_html__( 'Invalid File:Please Upload Excel File', 'store-migration-products-orders-import-export-with-excel' ) . '</h3>';
				}
			}
		}
	}

	/**
	 * Product with this exact title (products only, any status except trash), or 0.
	 *
	 * @param string $title Title from the sheet.
	 */
	public function smx_product_by_title( $title ) {
		if ( '' === (string) $title ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'        => 'product',
				'title'            => $title,
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'fields'           => 'ids',
				'numberposts'      => 1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- an exact title lookup; translation and query filters must not change it.
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Drops post fields whose column is not mapped, so an update does not reset them (status, author, short
	 * description, slug, title).
	 *
	 * @param array $post Post array for wp_update_post().
	 */
	public function smx_only_mapped( $post ) {
		foreach ( array( 'post_status', 'post_author', 'post_excerpt', 'post_name', 'post_title' ) as $field ) {
			if ( empty( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in import_process().
				unset( $post[ $field ] );
			}
		}
		return $post;
	}

	public function greeklish( $Name ) {
			$greek   = array( 'α', 'ά', 'Ά', 'Α', 'β', 'Β', 'γ', 'Γ', 'δ', 'Δ', 'ε', 'έ', 'Ε', 'Έ', 'ζ', 'Ζ', 'η', 'ή', 'Η', 'θ', 'Θ', 'ι', 'ί', 'ϊ', 'ΐ', 'Ι', 'Ί', 'κ', 'Κ', 'λ', 'Λ', 'μ', 'Μ', 'ν', 'Ν', 'ξ', 'Ξ', 'ο', 'ό', 'Ο', 'Ό', 'π', 'Π', 'ρ', 'Ρ', 'σ', 'ς', 'Σ', 'τ', 'Τ', 'υ', 'ύ', 'Υ', 'Ύ', 'φ', 'Φ', 'χ', 'Χ', 'ψ', 'Ψ', 'ω', 'ώ', 'Ω', 'Ώ', ' ', "'", "'", ',', '.' );
			$english = array( 'a', 'a', 'A', 'A', 'b', 'B', 'g', 'G', 'd', 'D', 'e', 'e', 'E', 'E', 'z', 'Z', 'i', 'i', 'I', 'th', 'Th', 'i', 'i', 'i', 'i', 'I', 'I', 'k', 'K', 'l', 'L', 'm', 'M', 'n', 'N', 'x', 'X', 'o', 'o', 'O', 'O', 'p', 'P', 'r', 'R', 's', 's', 'S', 't', 'T', 'u', 'u', 'Y', 'Y', 'f', 'F', 'ch', 'Ch', 'ps', 'Ps', 'o', 'o', 'O', 'O', '-', '-', '-', '-', '-' );
			$string  = str_replace( $greek, $english, $Name );
			return $Name;
	}

	public function import_process() {

		if ( isset( $_POST['importfinalupload'] ) && WPFactory_WC_PROCM_Jobs::allowed() ) {

			$time_start = microtime( true );
			$smx_new    = false;

			// A background import (the job runner) has no browser nonce; it was checked when the import started.
			$smx_bg = class_exists( 'WPFactory_WC_PROCM_Jobs' ) && WPFactory_WC_PROCM_Jobs::$active;
			if ( ! $smx_bg ) {
				check_admin_referer( 'excel_process', 'secNonce' );
				check_ajax_referer( 'excel_process', 'secNonce' );
			}
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$filename = WPFactory_WC_PROCM_Uploads::path( 'products' );
			if ( '' === $filename ) {
				print WPFactory_WC_PROCM_Uploads::missing(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in missing().
				if ( $smx_bg ) {
					return;
				}
				die;
			}

			// The rows were read once when the sheet was uploaded.
			$allDataInSheet   = WPFactory_WC_PROCM_Uploads::rows( $filename );
			$data             = count( $allDataInSheet );  // Here get total count of row in that Excel sheet
			$images           = array();
			$gallery_images   = array();
			$finalIdsArray    = array();
			$finalVarIdsArray = array();
			$multiarray       = array();
			$idsArray         = array();

			// parameters for running with ajax - no php timeouts
			$i     = sanitize_text_field( $smx_post['start'] );
			$start = $i - 1;

			// SANITIZE AND VALIDATE title and description
			$status = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['post_status'] ] );
			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['post_status'] ] ) ) {
				$status = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['post_status'] ] );
			} else {
				$status = 'publish';
			}

			$sku = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_sku'] ] );
			if ( ! $sku && ! empty( $allDataInSheet[ $i ][ $smx_post['_sku'] ] ) ) {
				$sku = '';
			}

			$title = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['post_title'] ] );

			$post_id = (int) $allDataInSheet[ $i ][ $smx_post['ID'] ];

			if ( ! empty( $smx_post['update_only'] ) && ! empty( $smx_post['updateby'] ) ) {
				if ( $smx_post['updateby'] == 'title' ) {
					$post_id = $this->smx_product_by_title( $title );
				} elseif ( $smx_post['updateby'] == 'id' ) {
					$post_id = (int) $allDataInSheet[ $i ][ $smx_post['ID'] ];
				}
			} elseif ( $post_id === 0 && empty( $smx_post['update_only'] ) ) {

				if ( $sku == '' && $title !== '' ) {
					$post_id = $this->smx_product_by_title( $title );
				}
			} else {
				$post_id = (int) $allDataInSheet[ $i ][ $smx_post['ID'] ];
			}

			$excerpt = wp_specialchars_decode( $allDataInSheet[ $i ][ $smx_post['post_excerpt'] ], $quote_style = ENT_QUOTES );
			$excerpt = preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $excerpt );

			$content = wp_specialchars_decode( $allDataInSheet[ $i ][ $smx_post['post_content'] ], $quote_style = ENT_QUOTES );
			$content = preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $content );

			$author = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['post_author'] ] );

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['post_name'] ] ) ) {
				$url = sanitize_title_with_dashes( $allDataInSheet[ $i ][ $smx_post['post_name'] ] );
			}

			// SANITIZE AND VALIDATE meta data
			$sale_price = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_sale_price'] ] );
			if ( ! $sale_price && ! empty( $allDataInSheet[ $i ][ $smx_post['_sale_price'] ] ) ) {
				$sale_price = '';
				if ( ! empty( $sale_price ) ) {
					print esc_html__( 'For Sale price of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}
			$regular_price = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_regular_price'] ] );
			if ( ! $regular_price && ! empty( $allDataInSheet[ $i ][ $smx_post['_regular_price'] ] ) ) {
				$regular_price = '';
				if ( ! empty( $regular_price ) ) {
					print esc_html__( 'For Regular price of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}

			$weight = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_weight'] ] );
			if ( ! $weight && ! empty( $allDataInSheet[ $i ][ $smx_post['_weight'] ] ) ) {
				$weight = '';
				if ( ! empty( $weight ) ) {
					print esc_html__( 'For Weight of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}

			$stock = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_stock'] ] );
			if ( ! $stock && ! empty( $allDataInSheet[ $i ][ $smx_post['_stock'] ] ) ) {
				$stock = '';
				if ( ! empty( $stock ) ) {
					print esc_html__( 'For Stock of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}
			$varDescription = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_variation_description'] ] );
			if ( ! $varDescription && ! empty( $smx_post['_variation_description'] ) ) {
				$varDescription = '';
			}
			$length = (int) $allDataInSheet[ $i ][ $smx_post['_length'] ];
			if ( ! $length && ! empty( $allDataInSheet[ $i ][ $smx_post['_length'] ] ) ) {
				$length = '';
				if ( ! empty( $weight ) ) {
					print esc_html__( 'For Length of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}

			$width = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_width'] ] );
			if ( ! $width && ! empty( $allDataInSheet[ $i ][ $smx_post['_width'] ] ) ) {
				$width = '';
				if ( ! empty( $width ) ) {
					print esc_html__( 'For Width of', 'store-migration-products-orders-import-export-with-excel' ) . ' ' . esc_html( $title ) . ' ' . esc_html__( 'you need numbers entered', 'store-migration-products-orders-import-export-with-excel' ) . '.<br/>';
				}
			}

			$height = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_height'] ] );
			if ( ! $height && ! empty( $smx_post['_height'] ) ) {
				$height = '';
			}

			$downloadable = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_downloadable'] ] );
			if ( ! $downloadable && ! empty( $allDataInSheet[ $i ][ $smx_post['_downloadable'] ] ) ) {
				$downloadable = '';
			}

			$downloadable_files = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_downloadable_files'] ] );
			if ( ! $downloadable_files && ! empty( $allDataInSheet[ $i ][ $smx_post['_downloadable_files'] ] ) ) {
				$downloadable_files = '';
			}

			$downdloadArray            = array(
				'name' => sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['download_name'] ] ),
				'file' => sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['download_file'] ] ),
			);
			$_file_paths[ $file_path ] = $downdloadArray;

			$downloadlimit = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_download_limit'] ] );
			if ( ! $downloadlimit && ! empty( $allDataInSheet[ $i ][ $smx_post['_download_limit'] ] ) ) {
				$downloadlimit = '';
			}

			$downloadexpiry = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_download_expiry'] ] );
			if ( ! $downloadlimit && ! empty( $allDataInSheet[ $i ][ $smx_post['_download_expiry'] ] ) ) {
				$downloadexpiry = '';
			}

			$virtual = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_virtual'] ] );
			if ( ! $virtual && ! empty( $allDataInSheet[ $i ][ $smx_post['_virtual'] ] ) ) {
				$virtual = '';
			}

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['_upsell_ids'] ] ) ) {
				$upsell = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_upsell_ids'] ] );
				$upsell = explode( ',', $upsell );
			}

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['_crosssell_ids'] ] ) ) {
				$crosssell = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_crosssell_ids'] ] );
				$crosssell = explode( ',', $crosssell );
			}

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['_crosssell_ids'] ] ) ) {
				$crosssell = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_crosssell_ids'] ] );
				$crosssell = explode( ',', $crosssell );
			}

			$backorders = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_backorders'] ] );
			if ( ! $backorders && ! empty( $allDataInSheet[ $i ][ $smx_post['_backorders'] ] ) ) {
				$backorders = '';
			}
			$sold_individually = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_sold_individually'] ] );
			if ( ! $sold_individually && ! empty( $allDataInSheet[ $i ][ $smx_post['_sold_individually'] ] ) ) {
				$sold_individually = '';
			}
			$featured = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_featured'] ] );
			if ( ! $featured && ! empty( $allDataInSheet[ $i ][ $smx_post['_featured'] ] ) ) {
				$featured = '';
			}

			$purchaseNote = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_purchase_note'] ] );
			if ( ! $purchaseNote && ! empty( $allDataInSheet[ $i ][ $smx_post['_purchase_note'] ] ) ) {
				$purchaseNote = '';
			}

			$taxstatus = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_tax_status'] ] );
			if ( ! $taxstatus && ! empty( $allDataInSheet[ $i ][ $smx_post['_tax_status'] ] ) ) {
				$taxstatus = '';

			}
			$taxrate = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['_tax_class'] ] );
			if ( ! $taxrate && ! empty( $allDataInSheet[ $i ][ $smx_post['_tax_class'] ] ) ) {
				$taxrate = '';
			}

			$x          = 0;
			$attributes = array();
			$attrVal    = array();
			$concat     = array();

			if ( $post_id === 0 ) { // POST ID NOT USED

				// check if post exists
				if ( ( $this->smx_product_by_title( $title ) === 0 || ! empty( $smx_post['add_always_new'] ) ) && empty( $smx_post['update_only'] ) ) {
					$post = array(
						'post_author'  => $author,
						'post_title'   => $title,
						'post_content' => $content,
						'post_status'  => $status,
						'post_excerpt' => $excerpt,
						'post_name'    => $url,
						'post_type'    => 'product',
					);

					// create
					$id      = wp_insert_post( $post, $wp_error );
					$smx_new = true;
					print "<p class='success'>
								<a href='" . esc_url( get_permalink( $id ) ) . "' target='_blank'>" . esc_html( $title ) . '</a>
								' . esc_html__( 'created', 'store-migration-products-orders-import-export-with-excel' ) . '
							.</p>';
					// add at least zero for price in case prices are not configured so we can later get the product on export based on WooCommerce product class
					update_post_meta( $id, '_regular_price', 0 );
					update_post_meta( $id, '_price', 0 );
					if ( in_array( $id, $idsArray ) ) {
					} else {
						array_push( $idsArray, $id );
					}
				} else {
					$id  = $this->smx_product_by_title( $title );
					$pid = wp_get_post_parent_id( $id );

					if ( in_array( $id, $idsArray ) ) {
						// do nothing
					} else {
						array_push( $idsArray, $id );
					}

					if ( $content !== '' ) {
						if ( get_post_type( $id ) === 'product' ) {
							$post = array(
								'ID'           => $id,
								'post_author'  => $author,
								'post_title'   => $title,
								'post_content' => $content,
								'post_status'  => $status,
								'post_excerpt' => $excerpt,
								'post_name'    => $url,
							);
						} else {
							$post = array(
								'ID'           => $id,
								'post_author'  => $author,
								'post_title'   => $title,
								'post_status'  => $status,
								'post_excerpt' => $excerpt,
							);
						}
						// An update writes only the post fields whose column is mapped.
						$post = $this->smx_only_mapped( $post );
						wp_update_post( $post, $wp_error );
					}

					print "<p class='warning'><a href='" . esc_url( get_permalink( $id ) ) . "' target='_blank'>" . esc_html( $title ) . '</a> ' . esc_html__( 'already exists. Updated', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';
				}
			} elseif ( false === get_post_status( $post_id ) ) {

					print "<p class='warning'>" . esc_html( $post_id ) . '</a> ' . esc_html__( 'Does not exist. You need to import based on titles', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';

			} elseif ( get_post_type( $post_id ) === 'product_variation' ) {

					print "<p class='warning'><a href='" . esc_url( get_permalink( $pid ) ) . "' target='_blank'>" . esc_html( $pid ) . '</a> ' . esc_html__( 'already exists. ', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';

			} else {

				if ( ! empty( $smx_post['update_only'] && $smx_post['updateBy'] !== 'title' && $title !== '' ) ) {
					if ( $content != '' ) {
						$post = array(
							'ID'           => $post_id,
							'post_author'  => $author,
							'post_content' => $content,
							'post_title'   => $title,
							'post_status'  => $status,
							'post_excerpt' => $excerpt,
							'post_name'    => $url,
						);
					} else {
						$post = array(
							'ID'           => $post_id,
							'post_author'  => $author,
							'post_status'  => $status,
							'post_title'   => $title,
							'post_excerpt' => $excerpt,
							'post_name'    => $url,
						);
					}
				} elseif ( $content != '' ) {
						$post = array(
							'ID'           => $post_id,
							'post_author'  => $author,
							'post_content' => $content,
							'post_status'  => $status,
							'post_excerpt' => $excerpt,
							'post_name'    => $url,
						);
				} else {
						$post = array(
							'ID'           => $post_id,
							'post_author'  => $author,
							'post_status'  => $status,
							'post_excerpt' => $excerpt,
							'post_name'    => $url,
						);
				}

						// An update writes only the post fields whose column is mapped.
						$post = $this->smx_only_mapped( $post );
						wp_update_post( $post, $wp_error );
						print "<p class='warning'><a href='" . esc_url( get_permalink( $post_id ) ) . "' target='_blank'>" . esc_html( $post_id ) . '</a> ' . esc_html__( 'already exists. Updated', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';

						$id = $post_id;
			}

				// UPDATE POST META

			if ( get_post_type( $id ) === 'product_variation' ) {

			} else {

				if ( $sku !== '' ) {
					update_post_meta( $id, '_sku', $sku );
				}
				if ( $weight !== '' ) {
					update_post_meta( $id, '_weight', $weight );
				}
				if ( $regular_price !== '' ) {
					update_post_meta( $id, '_regular_price', $regular_price );
				}
				if ( $sale_price !== '' ) {
					update_post_meta( $id, '_sale_price', $sale_price );
				}
				if ( $stock !== '' ) {
					update_post_meta( $id, '_stock', $stock );
				}
				update_post_meta( $id, '_visibility', 'visible' );

				if ( $sale_price !== '' ) {
					update_post_meta( $id, '_price', $sale_price );
				} elseif ( $regular_price !== '' ) {
					update_post_meta( $id, '_price', $regular_price );
				}

				if ( $stock !== '' ) {
					if ( $stock === '0' ) {
						update_post_meta( $id, '_stock_status', 'outofstock' );
					} else {
						update_post_meta( $id, '_stock_status', 'instock' );
					}
					update_post_meta( $id, '_manage_stock', 'yes' );
				} elseif ( $smx_new ) {
					update_post_meta( $id, '_stock_status', 'instock' );
				}
				if ( $length !== '' ) {
					update_post_meta( $id, '_length', $length );
				}
				if ( $width !== '' ) {
					update_post_meta( $id, '_width', $width );
				}
				if ( $height !== '' ) {
					update_post_meta( $id, '_height', $height );
				}
				if ( $downloadable !== '' ) {
					update_post_meta( $id, '_downloadable', $downloadable );
				}
				if ( $downloadlimit !== '' ) {
					update_post_meta( $id, '_download_limit', $downloadlimit );
				}
				if ( $downloadexpiry !== '' ) {
					update_post_meta( $id, '_download_expiry', $downloadexpiry );
				}
				if ( $virtual !== '' ) {
					update_post_meta( $id, '_virtual', $virtual );
				}
				if ( '' !== $downdloadArray['file'] ) {
					update_post_meta( $id, '_downloadable_files', array( md5( $downdloadArray['file'] ) => $downdloadArray ) );
				}
				if ( $taxstatus !== '' ) {
					update_post_meta( $id, '_tax_status', $taxstatus );
				}
				if ( $taxrate !== '' ) {
					update_post_meta( $id, '_tax_class', $taxrate . '-rate' );
				}

				if ( isset( $upsell ) ) {
					delete_post_meta( $id, '_upsell_ids' );
					update_post_meta( $id, '_upsell_ids', $upsell );
				}
				if ( isset( $crosssell ) ) {
					delete_post_meta( $id, '_crosssell_ids' );
					update_post_meta( $id, '_crosssell_ids', $crosssell );
				}
				if ( $purchaseNote !== '' ) {
					update_post_meta( $id, '_purchase_note', $purchaseNote );
				}
				if ( $featured !== '' && $featured === 'yes' ) {
					update_post_meta( $id, '_featured', $featured );
					wp_set_object_terms( $id, 'featured', 'product_visibility' );
				}
				if ( $backorders !== '' ) {
					update_post_meta( $id, '_backorders', $backorders );
				}
				if ( $sold_individually !== '' ) {
					update_post_meta( $id, '_sold_individually', $sold_individually );
				}
			}

				wc_delete_product_transients( $id );
				// AFTER UPDATING POST META CHECK AGAIN FOR THE REST ELEMENTS TO UPDATE WITH CORRECT ID
			if ( $post_id === 0 ) { // POST ID NOT USED
				// do nothing
			} elseif ( false === get_post_status( $post_id ) ) {
			} elseif ( isset( $pid ) ) {
					$id = $pid;
			}

				$taxonomy_objects = get_object_taxonomies( 'product', 'objects' );
			foreach ( $taxonomy_objects as $voc ) {
				if ( isset( $allDataInSheet[ $i ][ $smx_post[ $voc->name ] ] ) ) {

						$taxToImport = explode( ',', sanitize_text_field( $allDataInSheet[ $i ][ $smx_post[ $voc->name ] ] ) );
					foreach ( $taxToImport as $taxonomy ) {
						wp_set_object_terms( $id, $taxonomy, sanitize_text_field( $voc->name ), true ); // true is critical to append the values

						// GET ALL ASSIGNED TERMS AND ADD PARENT FOR PRODUCT_CAT TAXONOMY!!!

						if ( $smx_post['selectparent'] ) {
							$terms = wp_get_post_terms( $id, $voc->name );
							foreach ( $terms as $term ) {
								while ( $term->parent != 0 && ! has_term( $term->parent, sanitize_text_field( $voc->name ), $post ) ) {
									// move upward until we get to 0 level terms
									wp_set_object_terms( $id, array( $term->parent ), sanitize_text_field( $voc->name ), true );
									$term = get_term( $term->parent, esc_attr( $voc->name ) );
								}
							}
						}
					}
				}
			}// end for each taxonomy

			$product = wc_get_product( $id );
			if ( $product ) {
				$product->set_stock_quantity( get_post_meta( $id, '_stock', true ) );
				// The stock status changes only with a stock column, or on a new product.
				if ( $smx_new || $stock !== '' ) {
					$product->set_stock_status( 'instock' );
					if ( get_post_meta( $id, '_stock', true ) == '0' ) {
						$product->set_stock_status( 'outofstock' );
					}
				}
				$product->set_price( get_post_meta( $id, '_price', true ) );
				$product->set_sale_price( get_post_meta( $id, '_sale_price', true ) );
				$product->set_regular_price( get_post_meta( $id, '_regular_price', true ) );
				$product->save();
				if ( ! $smx_new && $stock === '' ) {
					// Prices above were written straight to the database; refresh WooCommerce's price lookup row (3.0.4 did
					// this by forcing "in stock"). Adding 0 sales leaves the sales count as it is.
					WC_Data_Store::load( 'product' )->update_product_sales( $id, 0, 'increase' );
				}
			}

			if ( $i === $smx_request['importfinalupload'] ) {
				$tota = $smx_request['importfinalupload'] - 1;
				print "<div class='importMessageSussess'><h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['importfinalupload'] ) . ' ' . esc_html__( '- JOB DONE!', 'store-migration-products-orders-import-export-with-excel' ) . " <a href='" . esc_url( admin_url( 'edit.php?post_type=product' ) ) . "' target='_blank'><i class='fa fa-eye'></i> " . esc_html__( 'GO VIEW YOUR PRODUCTS!', 'store-migration-products-orders-import-export-with-excel' ) . '</a></h2></div>';

				WPFactory_WC_PROCM_Uploads::delete( $filename );
			} else {

				print "<div class='importMessage'>
							<h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['importfinalupload'] ) . ' ' . esc_html__( 'Please dont close this page... Loading...', 'store-migration-products-orders-import-export-with-excel' ) . "</h2>
								<p>
									<img  src='" . esc_url( plugins_url( '../images/loading.gif', __FILE__ ) ) . "' />
								</p>
						</div>";
			}
			if ( $smx_bg ) {
				return; // The runner imports the next row in the same request.
			}
			die;
		}
	}
}

