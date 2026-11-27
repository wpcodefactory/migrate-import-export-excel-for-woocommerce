<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Import engine.
 *
 * Runs one sheet row through the processor of its data type, with the mode and match key the import screen chose.
 * The same request runs from the screen (AJAX action wpfactory_wc_procm_row) and from a background job
 * (WPFactory_WC_PROCM_Jobs). Request fields: smx_kind, smx_mode (add, update, upsert, overwrite), smx_match,
 * smx_map[field] = column letter, smx_file (upload token), smx_total, start (row number), smx_dry (prepare only),
 * smx_emails (customers: send account emails). The current screens do not send these requests; they keep using their
 * own row handlers until the new screens (T29). Each saved row runs in a database transaction.
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Engine' ) ) :

	class WPFactory_WC_PROCM_Engine {

		/**
		 * Row action.
		 */
		const ACTION = 'wpfactory_wc_procm_row';

		/**
		 * Hooks.
		 */
		public static function init() {
			add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'row' ) );
			add_action( 'wp_ajax_wpfactory_wc_procm_fields', array( __CLASS__, 'ajax_fields' ) );
			WPFactory_WC_PROCM_Jobs::register( self::ACTION, array( __CLASS__, 'row' ), '*', 'smx_total' );
		}

		/**
		 * Processor classes by data type.
		 *
		 * @return array
		 */
		public static function processors() {
			/**
			 * Processor classes by data type (Pro adds reviews and subscriptions).
			 *
			 * @param array $classes Data type => class name.
			 */
			return (array) apply_filters(
				'wpfactory_wc_procm_processors',
				array(
					'products'  => 'WPFactory_WC_PROCM_Processor_Products',
					'customers' => 'WPFactory_WC_PROCM_Processor_Customers',
					'coupons'   => 'WPFactory_WC_PROCM_Processor_Coupons',
				)
			);
		}

		/**
		 * The processor of a data type, or null.
		 *
		 * @param string $kind Data type.
		 * @return WPFactory_WC_PROCM_Processor|null
		 */
		public static function processor( $kind ) {
			$classes = self::processors();
			return isset( $classes[ $kind ] ) && class_exists( $classes[ $kind ] ) ? new $classes[ $kind ]() : null;
		}

		/**
		 * Column mapping from the request: field key => column letter.
		 *
		 * @param mixed $raw smx_map from the request.
		 * @return array
		 */
		public static function map( $raw ) {
			$map = array();
			foreach ( (array) $raw as $field => $col ) {
				$col = strtoupper( sanitize_text_field( wp_unslash( (string) $col ) ) );
				if ( preg_match( '/^[A-Z]{1,3}$/', $col ) ) {
					$map[ sanitize_key( $field ) ] = $col;
				}
			}
			return $map;
		}

		/**
		 * Runs one row. From the screen: answers JSON. From a background job: hands the result to the runner.
		 */
		public static function row() {
			global $wpdb;
			$bg = class_exists( 'WPFactory_WC_PROCM_Jobs' ) && WPFactory_WC_PROCM_Jobs::$active;
			if ( ! $bg ) {
				if ( ! WPFactory_WC_PROCM_Jobs::allowed() ) {
					wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to import.', 'store-migration-products-orders-import-export-with-excel' ) ), 403 );
				}
				check_ajax_referer( 'excel_process', 'secNonce' );
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above, or when the background job started.
			$kind = isset( $_POST['smx_kind'] ) ? sanitize_key( wp_unslash( $_POST['smx_kind'] ) ) : '';
			$i    = isset( $_POST['start'] ) ? (int) $_POST['start'] : 0;
			$dry  = ! empty( $_POST['smx_dry'] );
			$proc = self::processor( $kind );
			$out  = array(
				'row'     => $i,
				'result'  => 'failed',
				'id'      => 0,
				'label'   => '',
				'message' => '',
				'changes' => array(),
			);
			$path = $proc ? WPFactory_WC_PROCM_Uploads::path( $kind ) : '';
			if ( ! $proc ) {
				$out['message'] = __( 'This kind of import is not available.', 'store-migration-products-orders-import-export-with-excel' );
			} elseif ( '' === $path ) {
				$out['message'] = wp_strip_all_tags( WPFactory_WC_PROCM_Uploads::missing() );
				$out['missing'] = true;
			} else {
				$rows = WPFactory_WC_PROCM_Uploads::rows( $path );
				$row  = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
				$map  = self::map( isset( $_POST['smx_map'] ) ? $_POST['smx_map'] : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in map().
				$opts = array(
					'mode'  => isset( $_POST['smx_mode'] ) ? sanitize_key( wp_unslash( $_POST['smx_mode'] ) ) : 'upsert',
					'match' => isset( $_POST['smx_match'] ) ? sanitize_key( wp_unslash( $_POST['smx_match'] ) ) : '',
				);
				if ( property_exists( $proc, 'emails' ) ) {
					$proc->emails = ! empty( $_POST['smx_emails'] );
				}
				if ( $dry ) {
					$plan = $proc->prepare( $row, $map, $opts );
					$out  = array_merge(
						$out,
						array(
							'result'  => array(
								'create' => 'created',
								'update' => 'updated',
								'skip'   => 'skipped',
								'fail'   => 'failed',
							)[ $plan['action'] ],
							'id'      => $plan['id'],
							'label'   => $plan['label'],
							'message' => $plan['message'],
							'changes' => $plan['changes'],
							'dry'     => true,
						)
					);
				} else {
					// The background runner opens its own transaction around the row.
					if ( ! $bg ) {
						$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					}
					try {
						$out = array_merge( $out, $proc->run( $row, $map, $opts ) );
						if ( ! $bg ) {
							$wpdb->query( 'failed' === $out['result'] ? 'ROLLBACK' : 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						}
					} catch ( \Throwable $e ) {
						if ( ! $bg ) {
							$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						}
						$out['result']  = 'failed';
						$out['message'] = $e->getMessage();
					}
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$out['row'] = $i;
			if ( $bg ) {
				WPFactory_WC_PROCM_Jobs::$result = $out;
				return;
			}
			wp_send_json_success( $out );
		}

		/**
		 * AJAX: fields and match keys of every data type, for the column matching screen.
		 */
		public static function ajax_fields() {
			if ( ! WPFactory_WC_PROCM_Jobs::allowed() ) {
				wp_send_json_error( array(), 403 );
			}
			check_ajax_referer( 'excel_process', 'secNonce' );
			$out = array();
			foreach ( array_keys( self::processors() ) as $kind ) {
				$p = self::processor( $kind );
				if ( $p ) {
					$out[ $kind ] = array(
						'fields' => $p->fields(),
						'match'  => $p->match_keys(),
					);
				}
			}
			wp_send_json_success( $out );
		}
	}

endif;
