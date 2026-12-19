<?php
/**
 * Store Migration for WooCommerce - StoreMigrationWooCommerce_Orders Class
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

class StoreMigrationWooCommerce_Orders {

	public $numberOfRows   = 1;
	public $posts_per_page = '';
	public $offset         = '';
	public $keyword        = '';
	public $status         = 'wc-completed';
	public $proUrl         = 'https://wpfactory.com/item/all-in-one-woocommerce-migration-import-export-to-excel/';
	public $countrycodes   = array(
		'Afghanistan'                                  => 'AF',
		'Åland Islands'                                => 'AX',
		'Albania'                                      => 'AL',
		'Algeria'                                      => 'DZ',
		'American Samoa'                               => 'AS',
		'Andorra'                                      => 'AD',
		'Angola'                                       => 'AO',
		'Anguilla'                                     => 'AI',
		'Antarctica'                                   => 'AQ',
		'Antigua and Barbuda'                          => 'AG',
		'Argentina'                                    => 'AR',
		'Armenia'                                      => 'AM',
		'Aruba'                                        => 'AW',
		'Australia'                                    => 'AU',
		'Austria'                                      => 'AT',
		'Azerbaijan'                                   => 'AZ',
		'Bahrain'                                      => 'BH',
		'Bahamas'                                      => 'BS',
		'Bangladesh'                                   => 'BD',
		'Barbados'                                     => 'BB',
		'Belarus'                                      => 'BY',
		'Belgium'                                      => 'BE',
		'Belize'                                       => 'BZ',
		'Benin'                                        => 'BJ',
		'Bermuda'                                      => 'BM',
		'Bhutan'                                       => 'BT',
		'Bolivia, Plurinational State of'              => 'BO',
		'Bonaire, Sint Eustatius and Saba'             => 'BQ',
		'Bosnia and Herzegovina'                       => 'BA',
		'Botswana'                                     => 'BW',
		'Bouvet Island'                                => 'BV',
		'Brazil'                                       => 'BR',
		'British Indian Ocean Territory'               => 'IO',
		'Brunei Darussalam'                            => 'BN',
		'Bulgaria'                                     => 'BG',
		'Burkina Faso'                                 => 'BF',
		'Burundi'                                      => 'BI',
		'Cambodia'                                     => 'KH',
		'Cameroon'                                     => 'CM',
		'Canada'                                       => 'CA',
		'Cape Verde'                                   => 'CV',
		'Cayman Islands'                               => 'KY',
		'Central African Republic'                     => 'CF',
		'Chad'                                         => 'TD',
		'Chile'                                        => 'CL',
		'China'                                        => 'CN',
		'Christmas Island'                             => 'CX',
		'Cocos (Keeling) Islands'                      => 'CC',
		'Colombia'                                     => 'CO',
		'Comoros'                                      => 'KM',
		'Congo'                                        => 'CG',
		'Congo, the Democratic Republic of the'        => 'CD',
		'Cook Islands'                                 => 'CK',
		'Costa Rica'                                   => 'CR',
		"Côte d'Ivoire"                                => 'CI',
		'Croatia'                                      => 'HR',
		'Cuba'                                         => 'CU',
		'Curaçao'                                      => 'CW',
		'Cyprus'                                       => 'CY',
		'Czech Republic'                               => 'CZ',
		'Denmark'                                      => 'DK',
		'Djibouti'                                     => 'DJ',
		'Dominica'                                     => 'DM',
		'Dominican Republic'                           => 'DO',
		'Ecuador'                                      => 'EC',
		'Egypt'                                        => 'EG',
		'El Salvador'                                  => 'SV',
		'Equatorial Guinea'                            => 'GQ',
		'Eritrea'                                      => 'ER',
		'Estonia'                                      => 'EE',
		'Ethiopia'                                     => 'ET',
		'Falkland Islands (Malvinas)'                  => 'FK',
		'Faroe Islands'                                => 'FO',
		'Fiji'                                         => 'FJ',
		'Finland'                                      => 'FI',
		'France'                                       => 'FR',
		'French Guiana'                                => 'GF',
		'French Polynesia'                             => 'PF',
		'French Southern Territories'                  => 'TF',
		'Gabon'                                        => 'GA',
		'Gambia'                                       => 'GM',
		'Georgia'                                      => 'GE',
		'Germany'                                      => 'DE',
		'Ghana'                                        => 'GH',
		'Gibraltar'                                    => 'GI',
		'Greece'                                       => 'GR',
		'Greenland'                                    => 'GL',
		'Grenada'                                      => 'GD',
		'Guadeloupe'                                   => 'GP',
		'Guam'                                         => 'GU',
		'Guatemala'                                    => 'GT',
		'Guernsey'                                     => 'GG',
		'Guinea'                                       => 'GN',
		'Guinea-Bissau'                                => 'GW',
		'Guyana'                                       => 'GY',
		'Haiti'                                        => 'HT',
		'Heard Island and McDonald Islands'            => 'HM',
		'Holy See (Vatican City State)'                => 'VA',
		'Honduras'                                     => 'HN',
		'Hong Kong'                                    => 'HK',
		'Hungary'                                      => 'HU',
		'Iceland'                                      => 'IS',
		'India'                                        => 'IN',
		'Indonesia'                                    => 'ID',
		'Iran, Islamic Republic of'                    => 'IR',
		'Iraq'                                         => 'IQ',
		'Ireland'                                      => 'IE',
		'Isle of Man'                                  => 'IM',
		'Israel'                                       => 'IL',
		'Italy'                                        => 'IT',
		'Jamaica'                                      => 'JM',
		'Japan'                                        => 'JP',
		'Jersey'                                       => 'JE',
		'Jordan'                                       => 'JO',
		'Kazakhstan'                                   => 'KZ',
		'Kenya'                                        => 'KE',
		'Kiribati'                                     => 'KI',
		"Korea, Democratic People's Republic of"       => 'KP',
		'Korea, Republic of'                           => 'KR',
		'Kuwait'                                       => 'KW',
		'Kyrgyzstan'                                   => 'KG',
		"Lao People's Democratic Republic"             => 'LA',
		'Latvia'                                       => 'LV',
		'Lebanon'                                      => 'LB',
		'Lesotho'                                      => 'LS',
		'Liberia'                                      => 'LR',
		'Libya'                                        => 'LY',
		'Liechtenstein'                                => 'LI',
		'Lithuania'                                    => 'LT',
		'Luxembourg'                                   => 'LU',
		'Macao'                                        => 'MO',
		'Macedonia, the Former Yugoslav Republic of'   => 'MK',
		'Madagascar'                                   => 'MG',
		'Malawi'                                       => 'MW',
		'Malaysia'                                     => 'MY',
		'Maldives'                                     => 'MV',
		'Mali'                                         => 'ML',
		'Malta'                                        => 'MT',
		'Marshall Islands'                             => 'MH',
		'Martinique'                                   => 'MQ',
		'Mauritania'                                   => 'MR',
		'Mauritius'                                    => 'MU',
		'Mayotte'                                      => 'YT',
		'Mexico'                                       => 'MX',
		'Micronesia, Federated States of'              => 'FM',
		'Moldova, Republic of'                         => 'MD',
		'Monaco'                                       => 'MC',
		'Mongolia'                                     => 'MN',
		'Montenegro'                                   => 'ME',
		'Montserrat'                                   => 'MS',
		'Morocco'                                      => 'MA',
		'Mozambique'                                   => 'MZ',
		'Myanmar'                                      => 'MM',
		'Namibia'                                      => 'NA',
		'Nauru'                                        => 'NR',
		'Nepal'                                        => 'NP',
		'Netherlands'                                  => 'NL',
		'New Caledonia'                                => 'NC',
		'New Zealand'                                  => 'NZ',
		'Nicaragua'                                    => 'NI',
		'Niger'                                        => 'NE',
		'Nigeria'                                      => 'NG',
		'Niue'                                         => 'NU',
		'Norfolk Island'                               => 'NF',
		'Northern Mariana Islands'                     => 'MP',
		'Norway'                                       => 'NO',
		'Oman'                                         => 'OM',
		'Pakistan'                                     => 'PK',
		'Palau'                                        => 'PW',
		'Palestine, State of'                          => 'PS',
		'Panama'                                       => 'PA',
		'Papua New Guinea'                             => 'PG',
		'Paraguay'                                     => 'PY',
		'Peru'                                         => 'PE',
		'Philippines'                                  => 'PH',
		'Pitcairn'                                     => 'PN',
		'Poland'                                       => 'PL',
		'Portugal'                                     => 'PT',
		'Puerto Rico'                                  => 'PR',
		'Qatar'                                        => 'QA',
		'Réunion'                                      => 'RE',
		'Romania'                                      => 'RO',
		'Russian Federation'                           => 'RU',
		'Rwanda'                                       => 'RW',
		'Saint Barthélemy'                             => 'BL',
		'Saint Helena, Ascension and Tristan da Cunha' => 'SH',
		'Saint Kitts and Nevis'                        => 'KN',
		'Saint Lucia'                                  => 'LC',
		'Saint Martin (French part)'                   => 'MF',
		'Saint Pierre and Miquelon'                    => 'PM',
		'Saint Vincent and the Grenadines'             => 'VC',
		'Samoa'                                        => 'WS',
		'San Marino'                                   => 'SM',
		'Sao Tome and Principe'                        => 'ST',
		'Saudi Arabia'                                 => 'SA',
		'Senegal'                                      => 'SN',
		'Serbia'                                       => 'RS',
		'Seychelles'                                   => 'SC',
		'Sierra Leone'                                 => 'SL',
		'Singapore'                                    => 'SG',
		'Sint Maarten (Dutch part)'                    => 'SX',
		'Slovakia'                                     => 'SK',
		'Slovenia'                                     => 'SI',
		'Solomon Islands'                              => 'SB',
		'Somalia'                                      => 'SO',
		'South Africa'                                 => 'ZA',
		'South Georgia and the South Sandwich Islands' => 'GS',
		'South Sudan'                                  => 'SS',
		'Spain'                                        => 'ES',
		'Sri Lanka'                                    => 'LK',
		'Sudan'                                        => 'SD',
		'Suriname'                                     => 'SR',
		'Svalbard and Jan Mayen'                       => 'SJ',
		'Swaziland'                                    => 'SZ',
		'Sweden'                                       => 'SE',
		'Switzerland'                                  => 'CH',
		'Syrian Arab Republic'                         => 'SY',
		'Taiwan, Province of China'                    => 'TW',
		'Tajikistan'                                   => 'TJ',
		'Tanzania, United Republic of'                 => 'TZ',
		'Thailand'                                     => 'TH',
		'Timor-Leste'                                  => 'TL',
		'Togo'                                         => 'TG',
		'Tokelau'                                      => 'TK',
		'Tonga'                                        => 'TO',
		'Trinidad and Tobago'                          => 'TT',
		'Tunisia'                                      => 'TN',
		'Turkey'                                       => 'TR',
		'Turkmenistan'                                 => 'TM',
		'Turks and Caicos Islands'                     => 'TC',
		'Tuvalu'                                       => 'TV',
		'Uganda'                                       => 'UG',
		'Ukraine'                                      => 'UA',
		'United Arab Emirates'                         => 'AE',
		'United Kingdom'                               => 'GB',
		'United States'                                => 'US',
		'United States Minor Outlying Islands'         => 'UM',
		'Uruguay'                                      => 'UY',
		'Uzbekistan'                                   => 'UZ',
		'Vanuatu'                                      => 'VU',
		'Venezuela, Bolivarian Republic of'            => 'VE',
		'Viet Nam'                                     => 'VN',
		'Virgin Islands, British'                      => 'VG',
		'Virgin Islands, U.S.'                         => 'VI',
		'Wallis and Futuna'                            => 'WF',
		'Western Sahara'                               => 'EH',
		'Yemen'                                        => 'YE',
		'Zambia'                                       => 'ZM',
		'Zimbabwe'                                     => 'ZW',
	);

	public function get_product_by_sku( $sku ) {
		global $wpdb;

		$product_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_sku' AND meta_value=%s LIMIT 1", $sku ) );

		if ( $product_id ) {
			return $product_id;
		}

		return null;
	}

	public function importOrdersDisplay() {
		?>
		<h2>
		<?php esc_html_e( 'IMPORT / UPDATE Orders', 'store-migration-products-orders-import-export-with-excel' ); ?>
		</h2>

		<h3><?php print esc_html( 'You can import Orders for Simple Products.', 'store-migration-products-orders-import-export-with-excel' ); ?></h3>
		<p>
			<?php
			esc_html_e( 'Download the sample excel file, save it and add your Orders. Upload it using the form below.', 'store-migration-products-orders-import-export-with-excel' );
			?>
						<a href='<?php echo esc_url( plugins_url( '../example_excel/import_orders.xlsx', __FILE__ ) ); ?>'>
				<?php esc_html_e( 'Orders Excel Sample', 'store-migration-products-orders-import-export-with-excel' ); ?>
			</a>
		</p>

		<div>
			<form method="post" id='orders_import' enctype="multipart/form-data" action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=orders' ) ); ?>">

				<table class="form-table">
						<tr valign="top">
							<td>
								<?php wp_nonce_field( 'excel_upload' ); ?>
								<input type="hidden"   name="importOrders" id="importOrders" value="1" />
								<div class="uploader">
									<img src="" class='userSelected'/>
									<input type="file"  required name="file" class="ordersImportFile"  accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" />
								</div>
							</td>
						</tr>
				</table>
				<?php submit_button( __( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'upload' ); ?>
			</form>
			<div class='result'>
				<?php $this->importOrders(); ?>
			</div>
		</div>
		<?php
	}

	public function importOrders() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && isset( $_POST['importOrders'] ) ) {

			check_admin_referer( 'excel_upload' );
			check_ajax_referer( 'excel_upload' );

			$smx_file = WPFactory_WC_PROCM_Uploads::uploaded();
			$filename = $smx_file ? $smx_file['tmp_name'] : '';

			if ( $smx_file && $smx_file['size'] > 0 ) {
				$smx_ext = WPFactory_WC_PROCM_Uploads::accepted( $smx_file );
				if ( '' !== $smx_ext ) {

					$smx_token = WPFactory_WC_PROCM_Uploads::token();
					$filename  = WPFactory_WC_PROCM_Uploads::store( $smx_file['tmp_name'], 'orders', $smx_token, $smx_ext );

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
						<form method='POST' id ='orders_process' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=orders' ) ); ?>">

							<p>
								<?php esc_html_e( 'DATA MAPPING: Drag and drop excel columns on the right to orders properties on the left.', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</p>

							<div class='columns3 border'>

								<p class=''>
									<input type='checkbox' name='same_address' id='same_address' value='yes'  /> <b> <?php esc_html_e( 'Shipping same as Billing address', 'store-migration-products-orders-import-export-with-excel' ); ?> </b>
								</p>
								<p class=''>
									<b> <?php esc_html_e( 'Product to Orders by', 'store-migration-products-orders-import-export-with-excel' ); ?> </b>
									<select name='product_by' id='productBy' required >
										<option value=''><?php esc_html_e( 'select by...', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
										<option value='id'><?php esc_html_e( 'ID', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
										<option value='sku'><?php esc_html_e( 'SKU', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
										<option value='title'><?php esc_html_e( 'TITLE', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									</select>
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

								<input type='hidden' name='ordersfinalupload' value='<?php print esc_attr( $total ); ?>' />
								<?php WPFactory_WC_PROCM_Uploads::field( $smx_token ); ?>
								<input type='hidden' name='start' value='2' />
								<input type='hidden' name='action' value='wpfactory_wc_procm_import_orders' />
								<?php
									wp_nonce_field( 'excel_process', 'secNonce' );
									submit_button( __( 'Upload', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'check' );
								?>

							</div>

							<div class='columns2'>

								<h2>
									<?php esc_html_e( 'ORDERS FIELDS', 'store-migration-products-orders-import-export-with-excel' ); ?>
								</h2>

								<?php

								$post_meta = array( 'order_date', 'order_pay_date', 'order_status', 'product_ids', 'quantities', 'first_name', 'last_name', 'company', 'email', 'phone', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'shipping_method', 'shipping_amount', 'payment_method', 'coupon_code' );

								foreach ( $post_meta as $meta ) {
									if ( $meta === 'product_ids' ) {
										echo '<p>
											<b>' . esc_html( 'PRODUCT ID, TITLE OR SKU', 'store-migration-products-orders-import-export-with-excel' ) . " </b> <input type='text' name='product_ids' required readonly class='droppable' placeholder='Drop here column' />
										</p>";
									} elseif ( $meta === 'coupon_code' ) {
										// Coupons on orders: the new import screens.
									} else {
										echo '<p>
												<b>' . esc_html( strtoupper( str_replace( '_', ' ', esc_attr( $meta ) ) ) ) . "</b> <input type='text'  name='" . esc_attr( $meta ) . "' required readonly class='droppable' placeholder='Drop here column'  />
										</p>";
									}
								}

								?>

							</div>

						</form>
					</div>

					<?php

				} else {
					esc_html_e( 'Invalid File:Please Upload Excel File', 'store-migration-products-orders-import-export-with-excel' );
				}
			}
		}
	}

	public function importOrders_process() {

		if ( isset( $_POST['ordersfinalupload'] ) && WPFactory_WC_PROCM_Jobs::allowed() ) {

			$time_start = microtime( true );

			// Imported orders are history: no emails to customers or the store, and no stock change.
			foreach ( WC()->mailer()->get_emails() as $smx_email ) {
				add_filter( 'woocommerce_email_enabled_' . $smx_email->id, '__return_false', 999 );
			}
			add_filter( 'woocommerce_can_reduce_order_stock', '__return_false', 999 );
			add_filter( 'woocommerce_payment_complete_reduce_order_stock', '__return_false', 999 );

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

			$filename = WPFactory_WC_PROCM_Uploads::path( 'orders' );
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

			$email = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['email'] ] );

			$default_password = wp_generate_password();
			if ( ! $user = get_user_by( 'email', $email ) ) {

			} else {
				$user    = get_user_by( 'email', $email );
				$userID  = (int) $user->ID;
				$user_id = (int) $user->ID; // FOR ADDRESS USE ONLY
			}

			$date           = gmdate( 'Y-m-d H:i:s', strtotime( sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['order_date'] ] ) ) );
			$order_pay_date = gmdate( 'Y-m-d H:i:s', strtotime( sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['order_pay_date'] ] ) ) );

			$first_name = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['first_name'] ] );
			$last_name  = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['last_name'] ] );
			$company    = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['company'] ] );
			$phone      = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['phone'] ] );
			$address_1  = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['address_1'] ] );
			$address_2  = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['address_2'] ] );
			$city       = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['city'] ] );
			$state      = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['state'] ] );
			$postcode   = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['postcode'] ] );

			if ( strlen( $allDataInSheet[ $i ][ $smx_post['country'] ] ) == 2 ) {
				$country = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['country'] ] );
			} else {
				$country = $this->countrycodes[ sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['country'] ] ) ];
			}

			if ( isset( $allDataInSheet[ $i ][ $smx_post['order_status'] ] ) && $allDataInSheet[ $i ][ $smx_post['order_status'] ] !== '' ) {
				$status = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['order_status'] ] );
			} else {
				$status = '';
			}

			$payment_method = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['payment_method'] ] );

			global $woocommerce;

			if ( isset( $user_id ) ) { // we found user preexisting

				if ( ! empty( get_user_meta( $user_id, 'first_name', true ) ) ) {
					$ufirst = get_user_meta( $user_id, 'first_name', true );
				} else {
					$ufirst = $first_name;
				}

				if ( ! empty( get_user_meta( $user_id, 'last_name', true ) ) ) {
					$ulast = get_user_meta( $user_id, 'last_name', true );
				} else {
					$ulast = $last_name;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_company', true ) ) ) {
					$ubilling_company = get_user_meta( $user_id, 'billing_company', true );
				} else {
					$ubilling_company = $company;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_email', true ) ) ) {
					$ubilling_email = get_user_meta( $user_id, 'billing_email', true );
				} else {
					$ubilling_email = $email;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_phone', true ) ) ) {
					$ubilling_phone = get_user_meta( $user_id, 'billing_phone', true );
				} else {
					$ubilling_phone = $phone;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_address_1', true ) ) ) {
					$ubilling_address_1 = get_user_meta( $user_id, 'billing_address_1', true );
				} else {
					$ubilling_address_1 = $address_1;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_address_2', true ) ) ) {
					$ubilling_address_2 = get_user_meta( $user_id, 'billing_address_2', true );
				} else {
					$ubilling_address_2 = $address_2;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_city', true ) ) ) {
					$ubilling_city = get_user_meta( $user_id, 'billing_city', true );
				} else {
					$ubilling_city = $city;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_state', true ) ) ) {
					$ubilling_state = get_user_meta( $user_id, 'billing_state', true );
				} else {
					$ubilling_state = $state;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_postcode', true ) ) ) {
					$ubilling_postcode = get_user_meta( $user_id, 'billing_postcode', true );
				} else {
					$ubilling_postcode = $postcode;
				}

				if ( ! empty( get_user_meta( $user_id, 'billing_country', true ) ) ) {
					$ubilling_country = get_user_meta( $user_id, 'billing_country', true );
				} else {
					$ubilling_country = $country;
				}

				$address = array(
					'first_name' => $ufirst,
					'last_name'  => $ulast,
					'company'    => $ubilling_company,
					'email'      => $ubilling_email,
					'phone'      => $ubilling_phone,
					'address_1'  => $ubilling_address_1,
					'address_2'  => $ubilling_address_2,
					'city'       => $ubilling_city,
					'state'      => $ubilling_state,
					'postcode'   => $ubilling_postcode,
					'country'    => $ubilling_country,
				);
			} else {
				$address = array(
					'first_name' => $first_name,
					'last_name'  => $last_name,
					'company'    => $company,
					'email'      => $email,
					'phone'      => $phone,
					'address_1'  => $address_1,
					'address_2'  => $address_2,
					'city'       => $city,
					'state'      => $state,
					'postcode'   => $postcode,
					'country'    => $country,
				);
			}

			if ( ! empty( $userID ) ) {
				$order = wc_create_order( array( 'customer_id' => $userID ) );
			} else {
				$order = wc_create_order();
			}

			$products   = explode( ',', sanitize_text_field( str_replace( '.', ',', $allDataInSheet[ $i ][ $smx_post['product_ids'] ] ) ) );
			$quantities = explode( ',', sanitize_text_field( str_replace( '.', ',', $allDataInSheet[ $i ][ $smx_post['quantities'] ] ) ) );

			$numberProducts = count( $products );

			$productss = '';
			for ( $x = 0; $x < $numberProducts; $x++ ) {

				if ( $smx_post['product_by'] == 'sku' ) {
					$products[ $x ] = $this->get_product_by_sku( $products[ $x ] );
				} elseif ( $smx_post['product_by'] == 'title' ) {
					$found          = get_posts( array( 'post_type' => 'product', 'title' => sanitize_text_field( $products[ $x ] ), 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ), 'fields' => 'ids', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC' ) );
					$products[ $x ] = $found ? (int) $found[0] : 0;
				} elseif ( $smx_post['product_by'] == 'id' ) {
					$products[ $x ] = (int) $products[ $x ];
				}

				if ( ! empty( $products[ $x ] ) || $products[ $x ] != 0 ) {

					global $woocommerce;
					$products[ $x ] = wc_get_product( $products[ $x ] );

					if ( $products[ $x ] instanceof WC_Product && $products[ $x ]->is_type( 'simple' ) ) {
						$productss = 'yes';
						$order->add_product( $products[ $x ], (int) $quantities[ $x ] );

					}
				}
			}

			if ( $productss != '' ) {

				$order->set_address( $address, 'billing' );

				if ( ! empty( $smx_post['same_address'] ) ) {
					$order->set_address( $address, 'shipping' );
				}

				// SET SHIPPING

				// Get the customer country code
				$country_code = $order->get_shipping_country();
				// Set the array for tax calculations
				$calculate_tax_for = array(
					'country'  => $this->countrycodes[ $country_code ],
					'state'    => '', // Can be set (optional)
					'postcode' => '', // Can be set (optional)
					'city'     => '', // Can be set (optional)
				);
				// set a total shipping amount
				$shipping_amount = sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['shipping_amount'] ] );
				// Get a new instance of the WC_Order_Item_Shipping Object
				$item = new WC_Order_Item_Shipping();
				$item->set_method_title( sanitize_text_field( $allDataInSheet[ $i ][ $smx_post['shipping_method'] ] ) );
				// $item->set_method_id( "flat_rate:14" ); // set an existing Shipping method rate ID
				$item->set_total( $shipping_amount ); // (optional)
				$item->calculate_taxes( $calculate_tax_for );

				$order->add_item( $item );

				$order->calculate_totals();
				// Set payment gateway
				$payment_gateways = WC()->payment_gateways->payment_gateways();
				$order->set_payment_method( $payment_gateways[ $payment_method ] );

				$order->update_status( $status, 'Imported order', true );

				// The order keeps the date from the sheet (also with HPOS order storage).
				if ( '' !== trim( (string) ( isset( $allDataInSheet[ $i ][ $smx_post['order_date'] ] ) ? $allDataInSheet[ $i ][ $smx_post['order_date'] ] : '' ) ) ) {
					$order->set_date_created( $date );
				}
				if ( '' !== trim( (string) ( isset( $allDataInSheet[ $i ][ $smx_post['order_pay_date'] ] ) ? $allDataInSheet[ $i ][ $smx_post['order_pay_date'] ] : '' ) ) ) {
					$order->set_date_paid( $order_pay_date );
				}

				$order->calculate_totals();

			}

			if ( $productss == '' ) {
				print "<p class='warning'>" . esc_html__( 'No Simple product found for creating an order - add your products first', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';
				if ( $order ) {
					$order->delete( true );
				}
			} else {
				print "<p class='success'>
				<a href='" . esc_url( $order->get_edit_order_url() ) . "' target='_blank'>Order " . esc_html( $order->get_order_number() ) . ' </a> ' . esc_html__( 'created', 'store-migration-products-orders-import-export-with-excel' ) . '.</p>';
			}

			if ( $i === $smx_request['ordersfinalupload'] ) {
				$tota = $smx_request['ordersfinalupload'] - 1;
				print "<div class='importMessageSussess'><h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['ordersfinalupload'] ) . ' ' . esc_html__( '- JOB DONE!', 'store-migration-products-orders-import-export-with-excel' ) . " <a href='" . esc_url( admin_url( '/admin.php?page=wc-orders' ) ) . "' target='_blank'><i class='fa fa-eye'></i> " . esc_html__( 'View Orders', 'store-migration-products-orders-import-export-with-excel' ) . '</a></h2></div>';

				WPFactory_WC_PROCM_Uploads::delete( $filename );
			} else {

				print "<div class='importMessage'>
							<h2>" . esc_html( $i ) . ' / ' . esc_html( $smx_request['ordersfinalupload'] ) . ' ' . esc_html__( 'Please dont close this page... Loading...', 'store-migration-products-orders-import-export-with-excel' ) . "</h2>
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

	public function exportOrdersForm() {

		?>
				<p class='exportToggler button button-secondary warning   btn btn-danger'><i class='fa fa-eye '></i>
					<?php esc_html_e( 'Filter & Fields to Show', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</p>

				<form name='exportOrdersForm' id='exportOrdersForm' method='post' action= "<?php echo esc_url( admin_url( 'admin.php?page=store-migration-woocommerce&tab=exportOrders' ) ); ?>" >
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
								<?php esc_html_e( 'Status', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
								<select name='status' id='status' >
									<option value=''><?php esc_html_e( 'All', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									<option value='wc-completed' selected><?php esc_html_e( 'Completed', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									<option value='wc-hold'><?php esc_html_e( 'Hold', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									<option value='wc-refunded'><?php esc_html_e( 'Refunded', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
									<option value='wc-trash'><?php esc_html_e( 'Trash', 'store-migration-products-orders-import-export-with-excel' ); ?></option>
								</select>
							</td>
							<td></td><td></td>
						</tr>

						<tr>
							<td>
							<?php esc_html_e( 'From Creation Date', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
							<input type='date' style='width:100%;'  name='fromDate' id='fromDate' placeholder='<?php esc_html_e( 'FROM date', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							</td>
							<td>
							<?php esc_html_e( 'To Creation Date', 'store-migration-products-orders-import-export-with-excel' ); ?>
							</td>
							<td>
							<input type='date' style='width:100%;'  name='toDate' id='toDate' placeholder='<?php esc_html_e( 'TO date', 'store-migration-products-orders-import-export-with-excel' ); ?>' />
							</td>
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

							$cols = array( 'get_id()', 'get_status()', 'get_date_created()', 'get_date_completed()', 'get_date_paid()', 'get_product_id()', 'get_name()', 'get_quantity()', 'get_customer_id()', 'get_billing_first_name()', 'get_billing_last_name()', 'get_billing_email()', 'get_billing_phone()', 'get_billing_country()', 'get_billing_state()', 'get_billing_city()', 'get_billing_address1()', 'get_billing_address2()', 'get_billing_postcode()', 'get_shipping_first_name()', 'get_shipping_last_name()', 'get_shipping_country()', 'get_shipping_state()', 'get_shipping_city()', 'get_shipping_address1()', 'get_shipping_address2()', 'get_shipping_postcode()', 'get_subtotal()', 'get_total_refunded()', 'get_total()', 'get_total_tax()', 'get_total_discount()', 'get_shipping_total()', 'get_payment_method_title()' );

							print '<tr>';
							$checked = 'checked';
							foreach ( $cols as $col ) {
								$colname = str_replace( '()', '', $col );
								$colname = str_replace( 'get', '', $colname );
								$colname = str_replace( '_', ' ', $colname );

								print "<td style='float:left'><input type='checkbox' class='fieldsToShow'  name='toShow" . esc_attr( $col ) . "' value='1'/><label for='" . esc_attr( $col ) . "'>" . esc_html( $colname ) . '</label></td>';

							}
							?>
						</tr>
					</table>

					<input type='hidden' name='columnsToShow' value='1'  />
					<input type='hidden' id='action' name='action' value='wpfactory_wc_procm_export_orders' />
					<?php wp_nonce_field( 'columnsToShow' ); ?>

					<?php submit_button( esc_html__( 'Search', 'store-migration-products-orders-import-export-with-excel' ), 'primary', 'Search' ); ?>

				</form>

			<div class='resultExport'>
				<?php $this->exportOrders(); ?>
			</div>
		<?php
	}

	public function exportOrders() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() && ! empty( $_REQUEST['columnsToShow'] ) ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			if ( ! empty( $smx_post['posts_per_page'] ) ) {
				$this->posts_per_page = (int) $smx_post['posts_per_page'];
			} else {
				$this->posts_per_page = '-1';
			}

			$args = array(
				'limit'   => $this->posts_per_page,
				'type'    => 'shop_order',
				'orderby' => 'date', // has no effect as its a meta field
				'order'   => 'DESC',
			);

			if ( ! empty( $smx_post['fromDate'] ) ) {

				$from                 = sanitize_text_field( $smx_post['fromDate'] );
				$to                   = sanitize_text_field( $smx_post['toDate'] );
				$args['date_created'] = $from . '...' . $to;
			}

			if ( ! empty( $smx_post['offset'] ) ) {
				$this->offset = (int) $smx_post['offset'];
			} else {
				$this->offset = '-1';
			}

			if ( ! empty( $smx_post['keyword'] ) ) {
				$this->keyword = sanitize_text_field( $smx_post['keyword'] );
				$args['s']     = $this->keyword;
			}
			if ( ! empty( $smx_post['status'] ) ) {
				$this->status   = sanitize_text_field( $smx_post['status'] );
				$args['status'] = $this->status;
			}

			$getorders = wc_get_orders( $args );

			// Check for orders
			if ( $getorders ) {

				$i = 0;
				?>
				<p class='message error'>
					<?php esc_html_e( 'Wait... Download is loading...', 'store-migration-products-orders-import-export-with-excel' ); ?>
					<b class='totalPosts'  >
						<?php print esc_html( count( $getorders ) ); ?>
					</b>
				</p>

				<?php
				if ( count( $getorders ) <= 500 ) {
					$start = 0;
				} else {
					$start = 500;
				}
				print " <b class='startPosts'>" . esc_html( $start ) . '</b>';

				$column_name = array( 'get_id()', 'get_status()', 'get_date_created()', 'get_date_completed()', 'get_date_paid()', 'get_product_id()', 'get_name()', 'get_quantity()', 'get_customer_id()', 'get_billing_first_name()', 'get_billing_last_name()', 'get_billing_email()', 'get_billing_phone()', 'get_billing_country()', 'get_billing_state()', 'get_billing_city()', 'get_billing_address1()', 'get_billing_address2()', 'get_billing_postcode()', 'get_shipping_first_name()', 'get_shipping_last_name()', 'get_shipping_country()', 'get_shipping_state()', 'get_shipping_city()', 'get_shipping_address1()', 'get_shipping_address2()', 'get_shipping_postcode()', 'get_subtotal()', 'get_total_refunded()', 'get_total()', 'get_total_tax()', 'get_total_discount()', 'get_shipping_total()', 'get_payment_method_title()' );

				?>

				<div id="myProgress">
					<div id="myBar"></div>
				</div>
				<div class='exportTableWrapper'>
					<table id='toExport'>
						<thead>
							<tr>
								<?php
								foreach ( $column_name as $d ) {

									if ( isset( $smx_request[ 'toShow' . strtolower( str_replace( ' ', '_', $d ) ) ] ) ) {
										$d = strtoupper( str_replace( '_', ' ', $d ) );
										$d = str_replace( '()', '', $d );
										$d = str_replace( 'GET', '', $d );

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
					<?php esc_html_e( 'No Orders found.', 'store-migration-products-orders-import-export-with-excel' ); ?>
				</p>
					<?php
			}
		}//check request
	}

	public function exportOrders_process() {

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && WPFactory_WC_PROCM_Jobs::allowed() ) {

			check_admin_referer( 'columnsToShow' );
			check_ajax_referer( 'columnsToShow' );
			// The fields of this request (column letters and options), unslashed and sanitized once.
			$smx_post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
			$smx_request = map_deep( wp_unslash( $_REQUEST ), 'sanitize_text_field' );

			if ( ! empty( $smx_post['posts_per_page'] ) ) {
				$this->posts_per_page = (int) $smx_post['posts_per_page'];
			} else {
				$this->posts_per_page = '-1';
			}

			$args = array(
				'limit'   => $this->posts_per_page,
				'type'    => 'shop_order',
				'orderby' => 'date', // has no effect as its a meta field
				'order'   => 'DESC',
			);

			if ( ! empty( $smx_post['fromDate'] ) ) {

				$from                 = sanitize_text_field( $smx_post['fromDate'] );
				$to                   = sanitize_text_field( $smx_post['toDate'] );
				$args['date_created'] = $from . '...' . $to;
			}

			if ( ! empty( $smx_post['offset'] ) ) {
				$this->offset = (int) $smx_post['offset'];
			} else {
				$this->offset = '-1';
			}

			if ( ! empty( $smx_post['keyword'] ) ) {
				$this->keyword = sanitize_text_field( $smx_post['keyword'] );
				$args['s']     = $this->keyword;
			}
			if ( ! empty( $smx_post['status'] ) ) {
				$this->status   = sanitize_text_field( $smx_post['status'] );
				$args['status'] = $this->status;
			}

			$getorders = wc_get_orders( $args );

			// Check for orders
			if ( $getorders ) {

				$cols = array( 'get_id()', 'get_status()', 'get_date_created()', 'get_date_completed()', 'get_date_paid()', 'get_product_id()', 'get_name()', 'get_quantity()', 'get_customer_id()', 'get_billing_first_name()', 'get_billing_last_name()', 'get_billing_email()', 'get_billing_phone()', 'get_billing_country()', 'get_billing_state()', 'get_billing_city()', 'get_billing_address1()', 'get_billing_address2()', 'get_billing_postcode()', 'get_shipping_first_name()', 'get_shipping_last_name()', 'get_shipping_country()', 'get_shipping_state()', 'get_shipping_city()', 'get_shipping_address1()', 'get_shipping_address2()', 'get_shipping_postcode()', 'get_subtotal()', 'get_total_refunded()', 'get_total()', 'get_total_tax()', 'get_total_discount()', 'get_shipping_total()', 'get_payment_method_title()' );

				foreach ( $getorders as $order ) {

					?>
											<tr>
							<?php
							foreach ( $cols as $meta ) {
								if ( isset( $smx_request[ 'toShow' . $meta ] ) ) {
									?>

									<?php if ( $meta === 'get_id()' ) { ?>
									<td><?php print esc_html( $order->get_id() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_transaction_id()' ) { ?>
									<td><?php print esc_html( $order->get_transaction_id() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_status()' ) { ?>
									<td><?php print esc_html( $order->get_status() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_date_created()' ) { ?>
									<td><?php print esc_html( gmdate( 'd M Y h:i:s', strtotime( $order->get_date_created() ) ) ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_date_completed()' ) { ?>
									<td><?php print esc_html( gmdate( 'd M Y h:i:s', strtotime( $order->get_date_completed() ) ) ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_date_paid()' ) { ?>
									<td><?php print esc_html( gmdate( 'd M Y h:i:s', strtotime( $order->get_date_paid() ) ) ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_customer_id()' ) { ?>
									<td><?php print esc_html( $order->get_customer_id() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_billing_first_name()' ) { ?>
									<td><?php print esc_html( $order->get_billing_first_name() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_last_name()' ) { ?>
									<td><?php print esc_html( $order->get_billing_last_name() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_country()' ) { ?>
									<td><?php print esc_html( $order->get_billing_country() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_email()' ) { ?>
									<td><?php print esc_html( $order->get_billing_email() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_city()' ) { ?>
									<td><?php print esc_html( $order->get_billing_city() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_state()' ) { ?>
									<td><?php print esc_html( $order->get_billing_state() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_postcode()' ) { ?>
									<td><?php print esc_html( $order->get_billing_postcode() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_phone()' ) { ?>
									<td><?php print esc_html( $order->get_billing_phone() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_address1()' ) { ?>
									<td><?php print esc_html( $order->get_billing_address_1() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_billing_address2()' ) { ?>
									<td><?php print esc_html( $order->get_billing_address_2() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_shipping_first_name()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_first_name() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_address()' ) { ?>
									<td><?php print esc_html( $order->get_address() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_last_name()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_last_name() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_country()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_country() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_shipping_city()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_city() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_state()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_state() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_postcode()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_postcode() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_shipping_address1()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_address_1() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_address2()' ) { ?>
									<td><?php print esc_html( $order->get_shipping_address_2() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_total_tax()' ) { ?>
									<td><?php echo esc_html( $order->get_total_tax() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_total_discount()' ) { ?>
									<td><?php echo esc_html( $order->get_total_discount() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_shipping_total()' ) { ?>
									<td><?php echo esc_html( $order->get_shipping_total() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_total_refunded()' ) { ?>
									<td><?php echo esc_html( $order->get_total_refunded() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_subtotal()' ) { ?>
									<td><?php echo esc_html( $order->get_subtotal() ); ?></td>
								<?php } ?>
									<?php if ( $meta === 'get_total()' ) { ?>
									<td><?php echo esc_html( $order->get_total() ); ?></td>
								<?php } ?>

									<?php if ( $meta === 'get_payment_method_title()' ) { ?>
									<td><?php echo esc_html( $order->get_payment_method_title() ); ?></td>
								<?php } ?>

									<?php
									if ( $meta === 'get_product_id()' ) {
										$productIds = array();
										foreach ( $order->get_items() as $item_id => $item ) {

											$product    = wc_get_product( $item->get_product_id() );
											$product_id = $item->get_product_id();
											array_push( $productIds, $item->get_product_id() );

										}

										?>
									<td><?php echo esc_html( implode( ',', $productIds ) ); ?></td>
									<?php } ?>

									<?php
									if ( $meta === 'get_name()' ) {
										$productnames = array();
										foreach ( $order->get_items() as $item_id => $item ) {

											array_push( $productnames, $item->get_name() );
										}

										?>
									<td><?php echo esc_html( implode( ',', $productnames ) ); ?></td>
									<?php } ?>

									<?php
									if ( $meta === 'get_quantity()' ) {
										$productQuantities = array();
										foreach ( $order->get_items() as $item_id => $item ) {

											array_push( $productQuantities, $item->get_quantity() );

										}

										?>
									<td><?php echo esc_html( implode( ',', $productQuantities ) ); ?></td>
									<?php } ?>

									<?php

								}
							}

							print '</tr>';

				}

				die;

			} else {
				print "<p class='warning' >" . esc_html__( 'No Orders Found', 'store-migration-products-orders-import-export-with-excel' ) . '</p>';// end if
			}
		}//check request
	}
}
