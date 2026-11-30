<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Coupons processor.
 *
 * Coupons through WC_Coupon with every setting: amount (0 for free shipping), expiry, spend limits, usage limits,
 * products, categories, allowed emails, per-customer limit, sale items, free shipping. Existing coupons are found by
 * code, so a second import updates instead of creating the same code again. Usage counts are never written. The export
 * writes the same columns, products by SKU (or "id:123") and categories by name, so it moves to another store.
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Processor_Coupons' ) ) :

	class WPFactory_WC_PROCM_Processor_Coupons extends WPFactory_WC_PROCM_Processor {

		/**
		 * Data type key.
		 *
		 * @var string
		 */
		public $kind = 'coupons';

		/**
		 * Fields.
		 */
		public function fields() {
			return $this->extend(
				array(
				'code'                        => array( 'label' => __( 'Code', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'description'                 => array( 'label' => __( 'Description', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'discount_type'               => array(
					'label'   => __( 'Discount type', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'percent'       => array( 'percentage', 'percentage discount', '%' ),
						'fixed_cart'    => array( 'fixed cart', 'fixed cart discount', 'cart' ),
						'fixed_product' => array( 'fixed product', 'fixed product discount', 'product' ),
					),
				),
				'amount'                      => array( 'label' => __( 'Amount', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'date_expires'                => array( 'label' => __( 'Expiry date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'free_shipping'               => array( 'label' => __( 'Free shipping', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'individual_use'              => array( 'label' => __( 'Individual use only', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'exclude_sale_items'          => array( 'label' => __( 'Exclude sale items', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'minimum_amount'              => array( 'label' => __( 'Minimum spend', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'maximum_amount'              => array( 'label' => __( 'Maximum spend', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'product_ids'                 => array( 'label' => __( 'Products', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'products' ),
				'excluded_product_ids'        => array( 'label' => __( 'Exclude products', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'products' ),
				'product_categories'          => array( 'label' => __( 'Product categories', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'terms', 'taxonomy' => 'product_cat' ),
				'excluded_product_categories' => array( 'label' => __( 'Exclude categories', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'terms', 'taxonomy' => 'product_cat' ),
				'email_restrictions'          => array( 'label' => __( 'Allowed emails', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'list' ),
				'usage_limit'                 => array( 'label' => __( 'Usage limit per coupon', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'usage_limit_per_user'        => array( 'label' => __( 'Usage limit per customer', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'limit_usage_to_x_items'      => array( 'label' => __( 'Limit to X items', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'status'                      => array(
					'label'   => __( 'Status', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'publish' => array( 'published', 'active' ),
						'draft'   => array(),
						'pending' => array(),
						'private' => array(),
					),
				),
				)
			);
		}

		/**
		 * Match keys.
		 */
		public function match_keys() {
			return array( 'code' => __( 'Code', 'store-migration-products-orders-import-export-with-excel' ) );
		}

		/**
		 * A new coupon needs a code.
		 */
		public function required_for_new( $values = array() ) {
			return array( 'code' => __( 'Code', 'store-migration-products-orders-import-export-with-excel' ) );
		}

		/**
		 * Other column names: our exports (3.0 and earlier), WooCommerce and other shops.
		 *
		 * @return array
		 */
		public function synonyms() {
			return array(
				'code'                        => array( 'coupon code', 'coupon', 'discount code', 'promo code', 'voucher code', 'post title' ),
				'description'                 => array( 'coupon description', 'post excerpt', 'excerpt' ),
				'discount_type'               => array( 'coupon type', 'value type' ),
				'amount'                      => array( 'coupon amount', 'value', 'discount amount', 'discount value' ),
				'date_expires'                => array( 'expires', 'expiration date', 'expiry', 'expires at', 'ends at', 'end date', 'valid until' ),
				'individual_use'              => array( 'individual use' ),
				'minimum_amount'              => array( 'minimum amount', 'min spend', 'minimum order', 'minimum purchase' ),
				'maximum_amount'              => array( 'maximum amount', 'max spend' ),
				'product_ids'                 => array( 'product ids' ),
				'excluded_product_ids'        => array( 'exclude product ids', 'excluded products', 'excluded product ids' ),
				'product_categories'          => array( 'categories' ),
				'excluded_product_categories' => array( 'exclude product categories', 'excluded categories', 'excluded product categories' ),
				'email_restrictions'          => array( 'email restrictions', 'customer email', 'customer emails' ),
				'usage_limit'                 => array( 'usage limit' ),
				'usage_limit_per_user'        => array( 'usage limit per user', 'limit per user' ),
				'limit_usage_to_x_items'      => array( 'limit usage to x items' ),
				'status'                      => array( 'post status' ),
			);
		}

		/**
		 * Columns of our earlier coupon exports that this import does not take (coupons are found by code).
		 *
		 * @return array
		 */
		public function not_imported() {
			return array( 'id', 'author', 'apply before tax' );
		}

		/**
		 * Existing coupon by code, in any status but the trash (WooCommerce's own lookup sees published coupons only, so
		 * a draft would be added again). Codes ignore case; a published coupon comes first.
		 *
		 * @param string $key   Match key.
		 * @param mixed  $value Value.
		 */
		protected function find_by( $key, $value ) {
			global $wpdb;
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'shop_coupon' AND post_title = %s AND post_status NOT IN ( 'trash', 'auto-draft' ) ORDER BY ( post_status = 'publish' ) DESC, ID ASC LIMIT 1", wc_format_coupon_code( (string) $value ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		/**
		 * Coupon object.
		 *
		 * @param int $id Id.
		 */
		protected function load( $id ) {
			$c = new WC_Coupon( $id );
			return $c->get_id() ? $c : null;
		}

		/**
		 * New coupon.
		 *
		 * @param array $values Values.
		 */
		protected function blank( $values ) {
			return new WC_Coupon();
		}

		/**
		 * Coupon code.
		 *
		 * @param WC_Coupon $c Coupon.
		 */
		protected function label( $c ) {
			return $c->get_code();
		}

		/**
		 * Current value.
		 *
		 * @param WC_Coupon $c     Coupon.
		 * @param string    $field Field.
		 */
		protected function current( $c, $field ) {
			switch ( $field ) {
				case 'date_expires':
					$dt = $c->get_date_expires( 'edit' );
					return $dt ? $dt->date( 'Y-m-d' ) : '';
				case 'product_categories':
				case 'excluded_product_categories':
					$ids = call_user_func( array( $c, 'get_' . $field ), 'edit' );
					return array_map(
						function ( $id ) {
							$t = get_term( $id );
							return $t && ! is_wp_error( $t ) ? strtolower( $t->name ) : (string) $id;
						},
						$ids
					);
				case 'product_ids':
				case 'excluded_product_ids':
					return array_map( 'strval', call_user_func( array( $c, 'get_' . $field ), 'edit' ) );
				case 'status':
					return get_post_status( $c->get_id() );
				default:
					$getter = 'get_' . $field;
					return is_callable( array( $c, $getter ) ) ? $c->$getter( 'edit' ) : '';
			}
		}

		/**
		 * Categories compare by name, products by product.
		 *
		 * @param mixed $old   Current value.
		 * @param mixed $new   New value.
		 * @param array $field Field definition.
		 */
		protected function same( $old, $new, $field ) {
			if ( 'terms' === $field['type'] && is_array( $new ) ) {
				$new = array_map( 'strtolower', $new );
			}
			if ( 'products' === $field['type'] && is_array( $new ) ) {
				$new = array_map( 'strval', $this->product_ids( $new ) );
			}
			if ( 'date' === $field['type'] && null !== $new && '' !== (string) $old ) {
				return gmdate( 'Y-m-d', strtotime( (string) $new ) ) === (string) $old;
			}
			return parent::same( $old, $new, $field );
		}

		/**
		 * Sets a field.
		 *
		 * @param WC_Coupon $c     Coupon.
		 * @param string    $field Field.
		 * @param mixed     $value Value or null to clear.
		 */
		protected function assign( $c, $field, $value ) {
			switch ( $field ) {
				case 'status':
					return; // Written after saving.
				case 'product_ids':
				case 'excluded_product_ids':
					$setter = 'set_' . $field;
					$c->$setter( null === $value ? array() : $this->product_ids( $value ) );
					return;
				case 'product_categories':
				case 'excluded_product_categories':
					$ids = array();
					foreach ( null === $value ? array() : $value as $name ) {
						$t = get_term_by( 'name', $name, 'product_cat' );
						$t = $t ? $t : get_term_by( 'slug', sanitize_title( $name ), 'product_cat' );
						if ( $t ) {
							$ids[] = (int) $t->term_id;
						}
					}
					$setter = 'set_' . $field;
					$c->$setter( $ids );
					return;
				case 'date_expires':
					$c->set_date_expires( null === $value ? null : $value );
					return;
				case 'discount_type':
					if ( null !== $value ) {
						$c->set_discount_type( $value );
					}
					return;
				case 'amount':
					$c->set_amount( null === $value ? 0 : $value );
					return;
				case 'email_restrictions':
					$c->set_email_restrictions( null === $value ? array() : array_map( 'sanitize_email', $value ) );
					return;
				default:
					$setter = 'set_' . $field;
					if ( is_callable( array( $c, $setter ) ) ) {
						$c->$setter( null === $value ? '' : $value );
					}
			}
		}

		/**
		 * Saves the coupon, then its status.
		 *
		 * @param WC_Coupon $c      Coupon.
		 * @param array     $values Values.
		 */
		protected function save( $c, $values ) {
			$id = $c->save();
			if ( ! $id ) {
				return new WP_Error( 'smx_coupon', __( 'The coupon could not be saved.', 'store-migration-products-orders-import-export-with-excel' ) );
			}
			if ( ! empty( $values['status'] ) && get_post_status( $id ) !== $values['status'] ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => $values['status'],
					)
				);
			}
			return $id;
		}

		/**
		 * Rules: a percentage at most 100, a minimum spend below the maximum; products and categories that are not in
		 * the store are reported.
		 *
		 * @param array          $values Values that will be written.
		 * @param WC_Coupon|null $c      Existing coupon or null.
		 */
		protected function check( $values, $c ) {
			$out    = array(
				'errors'   => array(),
				'warnings' => array(),
			);
			$type   = array_key_exists( 'discount_type', $values ) && null !== $values['discount_type'] ? $values['discount_type'] : ( $c ? $c->get_discount_type( 'edit' ) : 'fixed_cart' );
			$amount = array_key_exists( 'amount', $values ) ? (float) $values['amount'] : ( $c ? (float) $c->get_amount( 'edit' ) : 0 );
			if ( 'percent' === $type && $amount > 100 ) {
				$out['errors'][] = __( 'A percentage discount cannot be above 100.', 'store-migration-products-orders-import-export-with-excel' );
			}
			$min = array_key_exists( 'minimum_amount', $values ) ? $values['minimum_amount'] : ( $c ? $c->get_minimum_amount( 'edit' ) : '' );
			$max = array_key_exists( 'maximum_amount', $values ) ? $values['maximum_amount'] : ( $c ? $c->get_maximum_amount( 'edit' ) : '' );
			if ( '' !== (string) $min && '' !== (string) $max && (float) $max > 0 && (float) $min > (float) $max ) {
				$out['errors'][] = __( 'The minimum spend is above the maximum spend.', 'store-migration-products-orders-import-export-with-excel' );
			}
			if ( ! empty( $values['date_expires'] ) && strtotime( (string) $values['date_expires'] ) < strtotime( 'today' ) ) {
				$out['warnings'][] = __( 'The expiry date has passed: the coupon is saved but cannot be used.', 'store-migration-products-orders-import-export-with-excel' );
			}
			$fields = $this->fields();
			foreach ( array( 'product_ids', 'excluded_product_ids' ) as $field ) {
				if ( ! empty( $values[ $field ] ) ) {
					$missing = array();
					foreach ( $values[ $field ] as $ref ) {
						if ( ! $this->product_ids( array( $ref ) ) ) {
							$missing[] = $ref;
						}
					}
					if ( $missing ) {
						/* translators: 1: column name, 2: list of SKUs or ids */
						$out['warnings'][] = sprintf( __( '%1$s not in the store, left out: %2$s.', 'store-migration-products-orders-import-export-with-excel' ), $fields[ $field ]['label'], implode( ', ', $missing ) );
					}
				}
			}
			foreach ( array( 'product_categories', 'excluded_product_categories' ) as $field ) {
				if ( ! empty( $values[ $field ] ) ) {
					$missing = array();
					foreach ( $values[ $field ] as $name ) {
						if ( ! get_term_by( 'name', $name, 'product_cat' ) && ! get_term_by( 'slug', sanitize_title( $name ), 'product_cat' ) ) {
							$missing[] = $name;
						}
					}
					if ( $missing ) {
						/* translators: 1: column name, 2: list of categories */
						$out['warnings'][] = sprintf( __( '%1$s not in the store, left out: %2$s.', 'store-migration-products-orders-import-export-with-excel' ), $fields[ $field ]['label'], implode( ', ', $missing ) );
					}
				}
			}
			return $out;
		}

		/**
		 * Product ids for SKUs or ids.
		 *
		 * @param array $refs SKUs or ids.
		 */
		protected function product_ids( $refs ) {
			$ids = array();
			foreach ( (array) $refs as $ref ) {
				if ( preg_match( '/^id:\s*(\d+)$/i', trim( (string) $ref ), $m ) ) {
					$ref = $m[1];
				}
				$id = wc_get_product_id_by_sku( $ref );
				if ( ! $id && ctype_digit( (string) $ref ) && wc_get_product( (int) $ref ) ) {
					$id = (int) $ref;
				}
				if ( $id ) {
					$ids[] = (int) $id;
				}
			}
			return array_values( array_unique( $ids ) );
		}

		/**
		 * Coupons to export: every coupon that is not in the trash, oldest first (filter: status).
		 *
		 * @param array $args status.
		 * @return int[]
		 */
		public function record_ids( $args = array() ) {
			$all      = array( 'publish', 'draft', 'pending', 'private', 'future' );
			$statuses = ! empty( $args['status'] ) ? array_values( array_intersect( (array) $args['status'], $all ) ) : $all;
			return $statuses ? array_map(
				'intval',
				get_posts(
					array(
						'post_type'        => 'shop_coupon',
						'post_status'      => $statuses,
						'numberposts'      => -1,
						'orderby'          => 'ID',
						'order'            => 'ASC',
						'fields'           => 'ids',
						'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- an exact lookup by key; translation and query filters must not change it.
					)
				)
			) : array();
		}

		/**
		 * A field as the export writes it: products by SKU (or "id:123"), categories by name.
		 *
		 * @param WC_Coupon $c     Coupon.
		 * @param string    $field Field.
		 * @return string
		 */
		public function export_value( $c, $field ) {
			switch ( $field ) {
				case 'product_ids':
				case 'excluded_product_ids':
					$refs = array();
					foreach ( call_user_func( array( $c, 'get_' . $field ), 'edit' ) as $id ) {
						$p = wc_get_product( $id );
						if ( $p ) {
							$refs[] = '' !== (string) $p->get_sku( 'edit' ) ? $p->get_sku( 'edit' ) : 'id:' . $p->get_id();
						}
					}
					return self::join( $refs );
				case 'product_categories':
				case 'excluded_product_categories':
					$names = array();
					foreach ( call_user_func( array( $c, 'get_' . $field ), 'edit' ) as $id ) {
						$term = get_term( $id, 'product_cat' );
						if ( $term && ! is_wp_error( $term ) ) {
							$names[] = $term->name;
						}
					}
					return self::join( $names );
			}
			return parent::export_value( $c, $field );
		}
	}

endif;
