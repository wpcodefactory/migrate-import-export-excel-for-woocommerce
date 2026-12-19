<?php
/**
 * Store Migration for WooCommerce - StoreMigrationWooCommerce_Coupons Class
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

class StoreMigrationWooCommerce_Coupons {

	public $numberOfRows   = 1;
	public $posts_per_page = '';
	public $offset         = '';
	public $keyword        = '';

	public function importCouponsDisplay() {
		?>
		<h2>
		<?php esc_html_e( 'IMPORT / UPDATE Coupons', 'store-migration-products-orders-import-export-with-excel' ); ?>
		</h2>

		<p>
			<?php
			esc_html_e( 'Download the sample excel file, save it and add your Product Reviews. Upload it using the form below.', 'store-migration-products-orders-import-export-with-excel' );
			?>
						<a href='<?php echo esc_url( plugins_url( '../example_excel/import_coupons.xlsx', __FILE__ ) ); ?>'>
				<?php esc_html_e( 'Coupons Excel Sample', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</a>
		</p>

		<div>
			<form method="post" id='coupons_import' enctype="multipart/form-data" action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=coupons' ) ); ?>">

				<table class="form-table">
						<tr valign="top">
							<td>
								<?php wp_nonce_field( 'excel_upload' ); ?>
								<input type="hidden"   name="importCoupons" id="importCoupons" value="1" />
								<div class="uploader">
									<img src="" class='userSelected'/>
									<input type="file"  required name="file" class="couponsImportFile"  accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" />
								</div>
							</td>
						</tr>
				</table>
				<?php submit_button( esc_html__( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'upload' ); ?>
			</form>
			<div class='result'>
				<?php $this->importCoupons(); ?>
			</div>
		</div>
		<?php
	}

	public function importCoupons() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && isset( $_POST['importCoupons'] ) ) {

			check_admin_referer( 'excel_upload' );
			check_ajax_referer( 'excel_upload' );

			$smx_file = WPFactory_WC_PROCM_Uploads::uploaded();
			$filename = $smx_file ? $smx_file['tmp_name'] : '';

			if ( $smx_file && $smx_file['size'] > 0 ) {
				$smx_ext = WPFactory_WC_PROCM_Uploads::accepted( $smx_file );
				if ( '' !== $smx_ext ) {

					$smx_token = WPFactory_WC_PROCM_Uploads::token();
					$filename  = WPFactory_WC_PROCM_Uploads::store( $smx_file['tmp_name'], 'coupons', $smx_token, $smx_ext );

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

					?>
					<span class='thisNum'></span>
					<div class='ajaxResponse'></div>

					<div class='woo-form-wrapper'>
						<form method='POST' id ='coupons_process' action= "<?php echo esc_url( admin_url( 'admin.php??page=store-migration-woocommerce-pro&tab=reviews' ) ); ?>">

							<p>
								<?php esc_html_e( 'DATA MAPPING: Drag and drop excel columns on the right to reviews properties on the left.', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</p>

							<div class='columns3 border'>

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

								<input type='hidden' name='couponsfinalupload' value='<?php print esc_attr( $total ); ?>' />
								<?php WPFactory_WC_PROCM_Uploads::field( $smx_token ); ?>
								<input type='hidden' name='start' value='2' />
								<input type='hidden' name='action' value='wpfactory_wc_procm_import_coupons' />
								<?php
									wp_nonce_field( 'excel_process', 'secNonce' );
									submit_button( __( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'check' );
								?>

							</div>

							<div class='columns2'>

								<h2>
									<?php esc_html_e( 'COUPONS FIELDS', 'store-migration-products-orders-import-export-with-excel' ); ?>
								</h2>

								<?php

								$post_meta = array( 'coupon_code', 'coupon_amount', 'coupon_description', 'status', 'author', 'discount_type', 'individual_use', 'product_ids', 'exclude_product_ids', 'usage_limit', 'expiry_date', 'apply_before_tax', 'free_shipping' );

								foreach ( $post_meta as $meta ) {
									if ( $meta === 'coupon_code' ) {
										echo '<p>
											<b>' . esc_html( 'COUPON TITLE', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='coupon_code' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'coupon_description' ) {
										echo '<p>
											<b>' . esc_html( 'COUPON DESCRIPTION', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='coupon_description' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'post_author' ) {
										echo '<p>
											<b>' . esc_html( 'COUPON AUTHOR', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='author' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'status' ) {
										echo '<p>
											<b>' . esc_html( 'COUPON STATUS', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='status' required readonly class='droppable' placeholder='Drop here column' />
										</p>";

									} else {
										echo '<p>
												<b>' . esc_html( strtoupper( str_replace( 'comment', '', str_replace( '_', ' ', esc_attr( $meta ) ) ) ) ) . "</b> <input type='text'  name='" . esc_attr( $meta ) . "' required readonly class='droppable' placeholder='Drop here column'  />
										</p>";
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

	public function importCoupons_process() {

		if ( isset( $_POST['couponsfinalupload'] ) && WPFactory_WC_PROCM_Jobs::allowed() ) {

			$time_start = microtime( true );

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

			$filename = WPFactory_WC_PROCM_Uploads::path( 'coupons' );
			if ( '' === $filename ) {
				print WPFactory_WC_PROCM_Uploads::missing(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in missing().
				if ( $smx_bg ) {
					return;
				}
				die;
			}

			// The rows were read once when the sheet was uploaded.
			$allDataInSheet = WPFactory_WC_PROCM_Uploads::rows( $filename );
			$data           = count( $allDataInSheet );  // Here get total count of row in that Excel sheet

			// parameters for running with ajax - no php timeouts
			$i     = sanitize_text_field( $smx_post['start'] );
			$start = $i - 1;

			$description = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['coupon_description'] ] );

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['status'] ] ) ) {
				$status = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['status'] ] );
			} else {
				$status = 'publish';
			}

			if ( ! empty( $allDataInSheet[ $i ][ $smx_post['author'] ] ) ) {
				$post_author = (int) $allDataInSheet[ $i ][ $smx_post['author'] ];
			} else {
				$post_author = 1;
			}

			$coupon_code         = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['coupon_code'] ] );
			$coupon_amount_cell  = isset( $allDataInSheet[ $i ][ $smx_post['coupon_amount'] ] ) ? trim( (string) $allDataInSheet[ $i ][ $smx_post['coupon_amount'] ] ) : '';
			$coupon_amount       = '' === $coupon_amount_cell ? '' : wc_format_decimal( str_replace( ',', '.', $coupon_amount_cell ) );
			$discount_type       = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['discount_type'] ] );
			$individual_use      = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['individual_use'] ] );
			$product_ids         = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['product_ids'] ] );
			$exclude_product_ids = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['exclude_product_ids'] ] );
			$usage_limit         = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['usage_limit'] ] );
			$apply_before_tax    = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['apply_before_tax'] ] );
			$free_shipping       = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['free_shipping'] ] );
			// $expiry_date = gmdate('Y-m-d H:i:s',strtotime(sanitize_text_field($allDataInSheet[$i][$smx_post['expiry_date']])) );
			$expiry_cell = isset( $allDataInSheet[ $i ][ $smx_post['expiry_date'] ] ) ? trim( sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['expiry_date'] ] ) ) : '';
			$expiry_date = '' !== $expiry_cell && false !== strtotime( $expiry_cell ) ? gmdate( 'Y-m-d', strtotime( $expiry_cell ) ) : '';

			if ( ! empty( $coupon_code ) && '' !== $coupon_amount ) {

				$coupon = array(
					'post_title'   => $coupon_code,
					'post_status'  => $status,
					'post_excerpt' => $description,
					'post_author'  => $post_author,
					'post_type'    => 'shop_coupon',
				);

				$new_coupon_id = wp_insert_post( $coupon );

				// Add meta
				if ( ! empty( $discount_type ) ) {
					update_post_meta( $new_coupon_id, 'discount_type', $discount_type );
				}
				update_post_meta( $new_coupon_id, 'coupon_amount', $coupon_amount );
				if ( ! empty( $individual_use ) ) {
					update_post_meta( $new_coupon_id, 'individual_use', $individual_use );
				}
				if ( ! empty( $product_ids ) ) {
					update_post_meta( $new_coupon_id, 'product_ids', $product_ids );
				}
				if ( ! empty( $exclude_product_ids ) ) {
					update_post_meta( $new_coupon_id, 'exclude_product_ids', $exclude_product_ids );
				}
				if ( ! empty( $usage_limit ) ) {
					update_post_meta( $new_coupon_id, 'usage_limit', $usage_limit );
				}
				if ( ! empty( $expiry_date ) ) {
					$smx_coupon = new WC_Coupon( $new_coupon_id );
					$smx_coupon->set_date_expires( $expiry_date );
					$smx_coupon->save();
				}
				if ( ! empty( $apply_before_tax ) ) {
					update_post_meta( $new_coupon_id, 'apply_before_tax', $apply_before_tax );
				}
				if ( ! empty( $free_shipping ) ) {
					update_post_meta( $new_coupon_id, 'free_shipping', $free_shipping );
				}
			}

			if ( $i === $smx_request['couponsfinalupload'] ) {
				$tota = $smx_request['couponsfinalupload'] - 1;
				print "<div class='importMessageSussess'><h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['couponsfinalupload'] ) . ' ' . esc_html__( '- JOB DONE!', 'store-migration-products-orders-import-export-with-excel' ) . " <a href='" . esc_url( admin_url( 'edit.php?post_type=shop_coupon' ) ) . "' target='_blank'><i class='fa fa-eye'></i> " . esc_html__( 'View Coupons', 'store-migration-products-orders-import-export-with-excel' ) . '</a></h2></div>';

				WPFactory_WC_PROCM_Uploads::delete( $filename );
			} else {

				print "<div class='importMessage'>
							<h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['couponsfinalupload'] ) . ' ' . esc_html__( 'Please dont close this page... Loading...', 'store-migration-products-orders-import-export-with-excel' ) . "</h2>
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

	public function exportCouponsForm() {
		?>
				<p class='exportToggler button button-secondary warning   btn btn-danger'><i class='fa fa-eye '></i>
					<?php esc_html_e( 'Filter & Fields to Show', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</p>

				<form name='exportCouponsForm' id='exportCouponsForm' method='post' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=exportCoupons' ) ); ?>" >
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
							<td>
							<?php esc_html_e( 'Limit Results', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
								<input type='number' min="1" max="100000" style='width:100%;'  name='posts_per_page' id='posts_per_page' placeholder='<?php esc_attr_e( 'Number to display..', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							</td>

							<td>
							<?php esc_html_e( 'To Creation Date', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
							<input type='date' style='width:100%;'  name='toDate' id='toDate' placeholder='<?php esc_html_e( 'registration date', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							</td>

							<input type='hidden' name='offset' style='width:100%;' id='offset' placeholder='<?php esc_html_e( 'Start from..', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							<input type='hidden' name='start' /><input type='hidden' name='total' />

							<td></td><td></td>
						</tr>

					</table>

					<table class='wp-list-table widefat fixed table table-bordered tax_checks'>
						<legend>
							<h2>
								<?php esc_html_e( 'FIELDS TO SHOW', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</h2>
						</legend>
						<tr>
							<td>
								<input type="checkbox" name="check_all1" id="check_all1" ><label for="check_all1"><?php esc_html_e( 'Check All', 'store-migration-products-orders-import-export-with-excel' ); ?></label>
							</td>
						</tr>
						<tr>
							<?php
							$cols = array();

							$checked = 'checked';

							$cols = array( 'coupon_code', 'coupon_amount', 'coupon_description', 'status', 'author', 'discount_type', 'individual_use', 'product_ids', 'exclude_product_ids', 'usage_limit', 'expiry_date', 'apply_before_tax', 'free_shipping' );

							print '<tr>';
							$checked = 'checked';
							foreach ( $cols as $col ) {
								print "<td style='float:left'><input type='checkbox' class='fieldsToShow'  name='toShow" . esc_attr( $col ) . "' value='1'/><label for='" . esc_html( $col ) . "'>" . esc_html( $col ) . '</label></td>';
							}
							?>
						</tr>
					</table>

					<input type='hidden' name='columnsToShow' value='1'  />
					<input type='hidden' id='action' name='action' value='wpfactory_wc_procm_export_coupons' />
					<?php wp_nonce_field( 'columnsToShow' ); ?>

					<?php submit_button( esc_html__( 'Search', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'Search' ); ?>

				</form>

			<div class='resultExport'>
				<?php $this->exportCoupons(); ?>
			</div>
		<?php
	}

	public function exportCoupons() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && ! empty( $_REQUEST['columnsToShow'] ) ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			$date_query = 1;
			if ( ! empty( $smx_post['fromDate'] ) ) {
				$date_query = array(
					'date_query' => array(
						array(
							'after'     => gmdate( sanitize_text_field( $smx_post['fromDate'] ) ),
							'before'    => gmdate( sanitize_text_field( $smx_post['toDate'] ) ),
							'inclusive' => true,
						),
					),
				);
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

			if ( ! empty( $smx_post['keyword'] ) ) {
				$this->keyword = sanitize_text_field( $smx_post['keyword'] );
			}

			$query = new WP_Query(
				array(
					'post_type'      => 'shop_coupon',
					's'              => $this->keyword,
					'date_query'     => $date_query,
					'posts_per_page' => (int) $this->posts_per_page,
					'offset'         => (int) $this->offset,
				)
			);

			// Check for coupons
			if ( $query->have_posts() ) {

				$query->the_post();

				$i = 0;
				?>
				<p class='message error'>
					<?php esc_html_e( 'Wait... Download is loading...', 'store-migration-products-orders-import-export-with-excel' ); ?>
					<b class='totalPosts'  >
						<?php print esc_html( $query->post_count ); ?>
					</b>
				</p>

				<?php
				if ( $query->post_count <= 500 ) {
					$start = 0;
				} else {
					$start = 500;
				}
				print " <b class='startPosts'>" . esc_html( $start ) . '</b>';

				$column_name = array( 'coupon_code', 'coupon_description', 'status', 'author', 'coupon_amount', 'discount_type', 'individual_use', 'product_ids', 'exclude_product_ids', 'usage_limit', 'expiry_date', 'apply_before_tax', 'free_shipping' );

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
			} else {
				?>
				<p class='message error'>
					<?php esc_html_e( 'No Users found.', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</p>
					<?php
			}
		}//check request
	}

	public function exportCoupons_process() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			$date_query = 1;
			if ( ! empty( $smx_post['fromDate'] ) ) {
				$date_query = array(
					'date_query' => array(
						array(
							'after'     => gmdate( sanitize_text_field( $smx_post['fromDate'] ) ),
							'before'    => gmdate( sanitize_text_field( $smx_post['toDate'] ) ),
							'inclusive' => true,
						),
					),
				);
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

			if ( ! empty( $smx_post['keyword'] ) ) {
				$this->keyword = sanitize_text_field( $smx_post['keyword'] );
			}

			$query = new WP_Query(
				array(
					'post_type'      => 'shop_coupon',
					's'              => $this->keyword,
					'date_query'     => $date_query,
					'posts_per_page' => (int) $this->posts_per_page,
					'offset'         => (int) $this->offset,
				)
			);

			if ( $query->have_posts() ) {

				$cols = array( 'coupon_amount', 'discount_type', 'individual_use', 'product_ids', 'exclude_product_ids', 'usage_limit', 'expiry_date', 'apply_before_tax', 'free_shipping' );

				while ( $query->have_posts() ) {

					$query->the_post();
					?>
											<tr>
							<td><?php print esc_attr( get_the_ID() ); ?></td>

							<?php if ( $smx_request['toShowcoupon_code'] ) { ?>
								<td><?php esc_html( the_title() ); ?></td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowcoupon_description'] ) ) { ?>
								<td>
									<?php print esc_html( get_post_field( 'post_excerpt', get_the_ID() ) ); ?>
								</td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowstatus'] ) ) { ?>
								<td>
									<?php print esc_html( get_post_field( 'post_status', get_the_ID() ) ); ?>
								</td>
							<?php } ?>
							<?php if ( isset( $smx_request['toShowauthor'] ) ) { ?>
								<td>
									<?php print esc_html( get_post_field( 'post_author', get_the_ID() ) ); ?>
								</td>
							<?php } ?>
							<?php
							foreach ( $cols as $meta ) {
								if ( isset( $smx_request[ 'toShow' . $meta ] ) && $smx_request[ 'toShow' . $meta ] !== 'toShowcoupon_description' && $smx_request[ 'toShow' . $meta ] !== 'toShowstatus' && $smx_request[ 'toShow' . $meta ] !== 'toShowauthor' && $smx_request[ 'toShow' . $meta ] !== 'toShowcoupon_code' ) {
									?>

										<td>
										<?php
										print esc_html( get_post_meta( get_the_ID(), $meta, true ) );
										?>
										</td>
									<?php

								}
							}

							print '</tr>';
				}
			} else {
				print "<p class='warning' >" . esc_html__( 'No Coupons Found', 'store-migration-products-orders-import-export-with-excel' ) . '</p>';// end if
			}

			die;

		}//check request
	}
}
