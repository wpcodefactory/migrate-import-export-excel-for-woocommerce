<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Export with the import's columns.
 *
 * Writes every record of a data type with the same columns the import reads (headers are the field names the column
 * matching knows), so an exported file imports back unchanged: products of every type with their variations, image web
 * addresses, category paths, attributes; orders with a row per line. Download: admin-post.php?action=wpfactory_wc_procm_export&kind=products
 * &format=xlsx|csv[&passwords=1] (nonce and the import capability). Built in the request for now; the new export screen runs it in the
 * background (T15). The same files ship in the Pro plugin (qa/sync-engine.py).
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Export' ) ) :

	class WPFactory_WC_PROCM_Export {

		/**
		 * Download action and nonce.
		 */
		const ACTION = 'wpfactory_wc_procm_export';

		/**
		 * Hooks.
		 */
		public static function init() {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'download' ) );
		}

		/**
		 * The export of a data type: column keys, header row and value rows (text).
		 *
		 * @param string $kind Data type.
		 * @param array  $args Filters.
		 * @return array|null keys, head, types, rows; null when the data type has no export.
		 */
		public static function table( $kind, $args = array() ) {
			$proc = WPFactory_WC_PROCM_Engine::processor( $kind );
			if ( ! $proc ) {
				return null;
			}
			$records = $proc->records( $args );
			$fields  = $proc->fields();
			$keys    = $proc->export_fields( $records );
			$head    = array();
			$types   = array();
			foreach ( $keys as $key ) {
				$head[]  = isset( $fields[ $key ]['label'] ) ? $fields[ $key ]['label'] : $key;
				$types[] = isset( $fields[ $key ]['type'] ) ? $fields[ $key ]['type'] : 'text';
			}
			$rows = array();
			foreach ( $records as $record ) {
				foreach ( $proc->export_rows( $record, $keys ) as $line ) {
					$rows[] = array_map( 'strval', $line );
				}
			}
			return array(
				'keys'  => $keys,
				'head'  => $head,
				'types' => $types,
				'rows'  => $rows,
			);
		}

		/**
		 * Download address of an export.
		 *
		 * @param string $kind   Data type.
		 * @param string $format xlsx or csv.
		 * @return string
		 */
		public static function url( $kind, $format = 'xlsx' ) {
			return add_query_arg(
				array(
					'action'   => self::ACTION,
					'kind'     => $kind,
					'format'   => $format,
					'_wpnonce' => wp_create_nonce( self::ACTION ),
				),
				admin_url( 'admin-post.php' )
			);
		}

		/**
		 * Streams the export as .xlsx or .csv. Numbers stay numbers; every other cell is written as text, so a SKU
		 * such as 00123 or a long barcode keeps every digit and a cell that starts with = is not a formula.
		 */
		public static function download() {
			if ( ! WPFactory_WC_PROCM_Jobs::allowed() ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to export.', 'store-migration-products-orders-import-export-with-excel' ), 403 );
			}
			check_admin_referer( self::ACTION );
			$kind   = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
			$format = isset( $_GET['format'] ) && 'csv' === $_GET['format'] ? 'csv' : 'xlsx';
			$table  = self::table( $kind, array( 'passwords' => ! empty( $_GET['passwords'] ) ) ); // Customers: password hashes, for moving to another store.
			if ( ! $table ) {
				wp_die( esc_html__( 'This kind of export is not available.', 'store-migration-products-orders-import-export-with-excel' ) );
			}
			$book  = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
			$sheet = $book->getActiveSheet();
			foreach ( $table['head'] as $c => $label ) {
				$sheet->setCellValueExplicit( \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex( $c + 1 ) . '1', (string) $label, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING );
			}
			foreach ( $table['rows'] as $r => $line ) {
				foreach ( $line as $c => $value ) {
					if ( '' === $value ) {
						continue;
					}
					$cell    = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex( $c + 1 ) . ( $r + 2 );
					$numeric = in_array( $table['types'][ $c ], array( 'int', 'decimal', 'price' ), true ) && is_numeric( $value ) && strlen( $value ) < 15;
					if ( $numeric ) {
						$sheet->setCellValueExplicit( $cell, (float) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC );
					} else {
						$sheet->setCellValueExplicit( $cell, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING );
					}
				}
			}
			$name = sanitize_file_name( sanitize_title( get_bloginfo( 'name' ) ) . '-' . $kind . '-' . wp_date( 'Y-m-d' ) . '.' . $format );
			nocache_headers();
			if ( 'csv' === $format ) {
				header( 'Content-Type: text/csv; charset=utf-8' );
				$writer = new \PhpOffice\PhpSpreadsheet\Writer\Csv( $book );
				$writer->setUseBOM( true );
			} else {
				header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
				$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx( $book );
			}
			header( 'Content-Disposition: attachment; filename="' . $name . '"' );
			$writer->save( 'php://output' );
			exit;
		}
	}

endif;
