<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Products processor.
 *
 * Simple products through WC_Product, so WooCommerce's own rules apply (shop price, sale dates, stock status, lookup
 * table). Existing products are found by SKU, ID or name, only among products that are not in the trash. Variable,
 * grouped and external products, images and attributes come with T11.
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Processor_Products' ) ) :

	class WPFactory_WC_PROCM_Processor_Products extends WPFactory_WC_PROCM_Processor {

		/**
		 * Data type key.
		 *
		 * @var string
		 */
		public $kind = 'products';

		/**
		 * Statuses a product can be found in.
		 */
		const STATUSES = array( 'publish', 'private', 'draft', 'pending', 'future' );

		/**
		 * Fields.
		 */
		public function fields() {
			return array(
				'id'                 => array( 'label' => __( 'ID', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'sku'                => array( 'label' => __( 'SKU', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'name'               => array( 'label' => __( 'Name', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'slug'               => array( 'label' => __( 'URL slug', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'status'             => array(
					'label'   => __( 'Status', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'publish' => array( 'published', 'public', 'active' ),
						'draft'   => array(),
						'pending' => array( 'pending review' ),
						'private' => array(),
					),
				),
				'description'        => array( 'label' => __( 'Description', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'html' ),
				'short_description'  => array( 'label' => __( 'Short description', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'html' ),
				'regular_price'      => array( 'label' => __( 'Regular price', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'sale_price'         => array( 'label' => __( 'Sale price', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'date_on_sale_from'  => array( 'label' => __( 'Sale starts', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'date_on_sale_to'    => array( 'label' => __( 'Sale ends', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'tax_status'         => array(
					'label'   => __( 'Tax status', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'taxable'  => array(),
						'shipping' => array( 'shipping only' ),
						'none'     => array( 'not taxable' ),
					),
				),
				'tax_class'          => array( 'label' => __( 'Tax class', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'manage_stock'       => array( 'label' => __( 'Manage stock', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'stock_quantity'     => array( 'label' => __( 'Stock quantity', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'stock_status'       => array(
					'label'   => __( 'Stock status', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'instock'     => array( 'in stock', 'available', 'yes', '1' ),
						'outofstock'  => array( 'out of stock', 'sold out', 'no', '0' ),
						'onbackorder' => array( 'on backorder', 'backorder' ),
					),
				),
				'backorders'         => array(
					'label'   => __( 'Backorders', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'no'     => array( 'do not allow', '0' ),
						'notify' => array( 'allow but notify' ),
						'yes'    => array( 'allow', '1' ),
					),
				),
				'low_stock_amount'   => array( 'label' => __( 'Low stock threshold', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'sold_individually'  => array( 'label' => __( 'Sold individually', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'weight'             => array( 'label' => __( 'Weight', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'length'             => array( 'label' => __( 'Length', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'width'              => array( 'label' => __( 'Width', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'height'             => array( 'label' => __( 'Height', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'shipping_class'     => array( 'label' => __( 'Shipping class', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'purchase_note'      => array( 'label' => __( 'Purchase note', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'html' ),
				'menu_order'         => array( 'label' => __( 'Catalog order', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'featured'           => array( 'label' => __( 'Featured', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'catalog_visibility' => array(
					'label'   => __( 'Visibility', 'store-migration-products-orders-import-export-with-excel' ),
					'type'    => 'enum',
					'options' => array(
						'visible' => array( 'shop and search results' ),
						'catalog' => array( 'shop only' ),
						'search'  => array( 'search results only' ),
						'hidden'  => array(),
					),
				),
				'reviews_allowed'    => array( 'label' => __( 'Reviews allowed', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'virtual'            => array( 'label' => __( 'Virtual', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'downloadable'       => array( 'label' => __( 'Downloadable', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
				'download_limit'     => array( 'label' => __( 'Download limit', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'download_expiry'    => array( 'label' => __( 'Download expiry (days)', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'categories'         => array( 'label' => __( 'Categories', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'terms', 'taxonomy' => 'product_cat' ),
				'tags'               => array( 'label' => __( 'Tags', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'terms', 'taxonomy' => 'product_tag' ),
				'upsell_ids'         => array( 'label' => __( 'Upsells', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'products' ),
				'cross_sell_ids'     => array( 'label' => __( 'Cross-sells', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'products' ),
				'date_created'       => array( 'label' => __( 'Date created', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
			);
		}

		/**
		 * Match keys.
		 */
		public function match_keys() {
			return array(
				'sku'  => __( 'SKU', 'store-migration-products-orders-import-export-with-excel' ),
				'id'   => __( 'ID', 'store-migration-products-orders-import-export-with-excel' ),
				'name' => __( 'Name', 'store-migration-products-orders-import-export-with-excel' ),
			);
		}

		/**
		 * A new product needs a name.
		 */
		public function required_for_new() {
			return array( 'name' => __( 'Name', 'store-migration-products-orders-import-export-with-excel' ) );
		}

		/**
		 * Other column names: our exports (3.0 and earlier), WooCommerce's CSV export, Shopify and other shops.
		 *
		 * @return array
		 */
		public function synonyms() {
			return array(
				'id'                 => array( 'post id' ),
				'sku'                => array( 'product sku', 'variant sku', 'item sku', 'article number', 'item number', 'part number', 'product code', 'item code', 'reference' ),
				'name'               => array( 'title', 'product name', 'product title', 'post title', 'item name' ),
				'slug'               => array( 'post name', 'handle', 'permalink' ),
				'status'             => array( 'post status', 'product status' ),
				'description'        => array( 'content', 'post content', 'long description', 'body', 'body html', 'product description', 'full description' ),
				'short_description'  => array( 'excerpt', 'post excerpt', 'summary', 'short desc' ),
				'regular_price'      => array( 'price', 'list price', 'retail price', 'normal price', 'variant price' ),
				'sale_price'         => array( 'special price', 'discount price', 'discounted price', 'offer price', 'promo price' ),
				'date_on_sale_from'  => array( 'sale starts', 'date sale price starts', 'sale price dates from', 'sale start', 'sale from', 'special price from', 'special from date' ),
				'date_on_sale_to'    => array( 'sale ends', 'date sale price ends', 'sale price dates to', 'sale end', 'sale to', 'special price to', 'special to date' ),
				'manage_stock'       => array( 'track stock', 'track inventory', 'manage inventory' ),
				'stock_quantity'     => array( 'stock', 'stock qty', 'quantity', 'qty', 'inventory', 'inventory quantity', 'variant inventory qty', 'quantity in stock', 'stock level', 'on hand' ),
				'stock_status'       => array( 'in stock', 'is in stock', 'availability' ),
				'backorders'         => array( 'backorders allowed', 'allow backorders' ),
				'low_stock_amount'   => array( 'low stock threshold', 'low stock amount', 'low stock' ),
				'weight'             => array( 'product weight', 'shipping weight' ),
				'purchase_note'      => array( 'purchase notes' ),
				'menu_order'         => array( 'catalog order', 'position', 'sort order' ),
				'featured'           => array( 'is featured' ),
				'catalog_visibility' => array( 'visibility in catalog', 'catalog visibility' ),
				'reviews_allowed'    => array( 'allow customer reviews', 'allow reviews', 'comment status' ),
				'virtual'            => array( 'is virtual' ),
				'downloadable'       => array( 'is downloadable' ),
				'download_expiry'    => array( 'download expiry days' ),
				'categories'         => array( 'category', 'product cat', 'product categories', 'product category', 'collection', 'collections' ),
				'tags'               => array( 'tag', 'product tag', 'product tags' ),
				'upsell_ids'         => array( 'upsell', 'up sells', 'upsell skus' ),
				'cross_sell_ids'     => array( 'crosssell ids', 'cross sell ids', 'crosssells', 'cross sell', 'cross sell skus' ),
				'date_created'       => array( 'created', 'created at', 'post date', 'date published', 'published at' ),
			);
		}

		/**
		 * Columns of our earlier product exports that this import does not take.
		 *
		 * @return array
		 */
		public function not_imported() {
			return array( 'thumbnail id', 'product image gallery', 'post type', 'parent id' );
		}

		/**
		 * Existing product.
		 *
		 * @param string $key   Match key.
		 * @param mixed  $value Value.
		 */
		protected function find_by( $key, $value ) {
			if ( 'id' === $key ) {
				$p = wc_get_product( (int) $value );
				return ( $p && in_array( $p->get_status(), self::STATUSES, true ) && ! $p->is_type( 'variation' ) ) ? $p->get_id() : 0;
			}
			if ( 'sku' === $key ) {
				$id = wc_get_product_id_by_sku( (string) $value );
				$p  = $id ? wc_get_product( $id ) : null;
				return ( $p && ! $p->is_type( 'variation' ) ) ? (int) $id : 0;
			}
			$ids = get_posts(
				array(
					'post_type'        => 'product',
					'title'            => (string) $value,
					'post_status'      => self::STATUSES,
					'fields'           => 'ids',
					'numberposts'      => 2,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'suppress_filters' => true,
				)
			);
			if ( count( $ids ) > 1 ) {
				/* translators: %s: product name */
				return new WP_Error( 'smx_ambiguous', sprintf( __( 'More than one product is called "%s"; match by SKU or ID instead.', 'store-migration-products-orders-import-export-with-excel' ), $value ) );
			}
			return $ids ? (int) $ids[0] : 0;
		}

		/**
		 * Product object.
		 *
		 * @param int $id Id.
		 */
		protected function load( $id ) {
			$p = wc_get_product( $id );
			return $p ? $p : null;
		}

		/**
		 * New simple product.
		 *
		 * @param array $values Values.
		 */
		protected function blank( $values ) {
			$p = new WC_Product_Simple();
			$p->set_status( 'publish' );
			return $p;
		}

		/**
		 * Product name.
		 *
		 * @param WC_Product $object Product.
		 */
		protected function label( $object ) {
			return $object->get_name();
		}

		/**
		 * Current value.
		 *
		 * @param WC_Product $p     Product.
		 * @param string     $field Field.
		 */
		protected function current( $p, $field ) {
			switch ( $field ) {
				case 'id':
					return $p->get_id();
				case 'categories':
				case 'tags':
					$ids = 'categories' === $field ? $p->get_category_ids( 'edit' ) : $p->get_tag_ids( 'edit' );
					return array_map(
						function ( $id ) {
							$t = get_term( $id );
							return $t && ! is_wp_error( $t ) ? $t->name : (string) $id;
						},
						$ids
					);
				case 'shipping_class':
					$t = $p->get_shipping_class_id( 'edit' ) ? get_term( $p->get_shipping_class_id( 'edit' ) ) : null;
					return $t && ! is_wp_error( $t ) ? $t->name : '';
				case 'upsell_ids':
				case 'cross_sell_ids':
					return array_map( 'strval', 'upsell_ids' === $field ? $p->get_upsell_ids( 'edit' ) : $p->get_cross_sell_ids( 'edit' ) );
				case 'date_on_sale_from':
				case 'date_on_sale_to':
				case 'date_created':
					$dt = call_user_func( array( $p, 'get_' . $field ), 'edit' );
					return $dt ? $dt->date( 'Y-m-d H:i:s' ) : '';
				default:
					$getter = 'get_' . $field;
					return is_callable( array( $p, $getter ) ) ? $p->$getter( 'edit' ) : '';
			}
		}

		/**
		 * Sets a field.
		 *
		 * @param WC_Product $p     Product.
		 * @param string     $field Field.
		 * @param mixed      $value Value or null to clear.
		 */
		protected function assign( $p, $field, $value ) {
			switch ( $field ) {
				case 'id':
					return; // The id finds the product; it is never written.
				case 'categories':
				case 'tags':
					$ids = $this->term_ids( null === $value ? array() : $value, 'categories' === $field ? 'product_cat' : 'product_tag' );
					if ( 'categories' === $field ) {
						$p->set_category_ids( $ids );
					} else {
						$p->set_tag_ids( $ids );
					}
					return;
				case 'shipping_class':
					$id = 0;
					if ( null !== $value ) {
						$t  = get_term_by( 'slug', sanitize_title( $value ), 'product_shipping_class' );
						$t  = $t ? $t : get_term_by( 'name', $value, 'product_shipping_class' );
						$id = $t ? $t->term_id : 0;
					}
					$p->set_shipping_class_id( $id );
					return;
				case 'upsell_ids':
				case 'cross_sell_ids':
					$ids = null === $value ? array() : $this->product_ids( $value );
					if ( 'upsell_ids' === $field ) {
						$p->set_upsell_ids( $ids );
					} else {
						$p->set_cross_sell_ids( $ids );
					}
					return;
				case 'stock_quantity':
					if ( null !== $value ) {
						$p->set_manage_stock( true );
					}
					$p->set_stock_quantity( null === $value ? null : $value );
					return;
				case 'status':
					$p->set_status( null === $value ? 'draft' : $value );
					return;
				case 'tax_status':
				case 'stock_status':
				case 'backorders':
				case 'catalog_visibility':
					if ( null !== $value ) {
						$setter = 'set_' . $field;
						$p->$setter( $value );
					}
					return;
				default:
					$setter = 'set_' . $field;
					if ( is_callable( array( $p, $setter ) ) ) {
						$p->$setter( null === $value ? '' : $value );
					}
			}
		}

		/**
		 * Saves the product.
		 *
		 * @param WC_Product $p      Product.
		 * @param array      $values Values.
		 */
		protected function save( $p, $values ) {
			if ( '' === $p->get_name( 'edit' ) ) {
				return new WP_Error( 'smx_name', __( 'A product needs a name.', 'store-migration-products-orders-import-export-with-excel' ) );
			}
			$sku = $p->get_sku( 'edit' );
			if ( '' !== $sku ) {
				$other = wc_get_product_id_by_sku( $sku );
				if ( $other && $other !== $p->get_id() ) {
					/* translators: %s: SKU */
					return new WP_Error( 'smx_sku', sprintf( __( 'Another product already has the SKU %s.', 'store-migration-products-orders-import-export-with-excel' ), $sku ) );
				}
			}
			return $p->save();
		}

		/**
		 * Rules: a sale price below the regular price, sale dates in order, a SKU no other product has; upsells and
		 * cross-sells that are not in the store are reported.
		 *
		 * @param array           $values Values that will be written.
		 * @param WC_Product|null $p      Existing product or null.
		 */
		protected function check( $values, $p ) {
			$out     = array(
				'errors'   => array(),
				'warnings' => array(),
			);
			$regular = array_key_exists( 'regular_price', $values ) ? $values['regular_price'] : ( $p ? $p->get_regular_price( 'edit' ) : '' );
			$sale    = array_key_exists( 'sale_price', $values ) ? $values['sale_price'] : ( $p ? $p->get_sale_price( 'edit' ) : '' );
			if ( null !== $sale && '' !== (string) $sale && null !== $regular && '' !== (string) $regular && (float) $sale >= (float) $regular ) {
				/* translators: 1: sale price, 2: regular price */
				$out['errors'][] = sprintf( __( 'The sale price %1$s is not below the regular price %2$s.', 'store-migration-products-orders-import-export-with-excel' ), $sale, $regular );
			}
			$from = array_key_exists( 'date_on_sale_from', $values ) ? $values['date_on_sale_from'] : ( $p && $p->get_date_on_sale_from( 'edit' ) ? $p->get_date_on_sale_from( 'edit' )->date( 'Y-m-d H:i:s' ) : '' );
			$to   = array_key_exists( 'date_on_sale_to', $values ) ? $values['date_on_sale_to'] : ( $p && $p->get_date_on_sale_to( 'edit' ) ? $p->get_date_on_sale_to( 'edit' )->date( 'Y-m-d H:i:s' ) : '' );
			if ( $from && $to && strtotime( (string) $to ) < strtotime( (string) $from ) ) {
				$out['errors'][] = __( 'The sale ends before it starts.', 'store-migration-products-orders-import-export-with-excel' );
			}
			if ( ! empty( $values['sku'] ) ) {
				$other = wc_get_product_id_by_sku( $values['sku'] );
				if ( $other && ( ! $p || $other !== $p->get_id() ) ) {
					/* translators: %s: SKU */
					$out['errors'][] = sprintf( __( 'Another product already has the SKU %s.', 'store-migration-products-orders-import-export-with-excel' ), $values['sku'] );
				}
			}
			$fields = $this->fields();
			foreach ( array( 'upsell_ids', 'cross_sell_ids' ) as $field ) {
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
			return $out;
		}

		/**
		 * Categories and tags compare by name (the last part of a "Parent > Child" path); upsells and cross-sells
		 * compare by product.
		 *
		 * @param mixed $old   Current value.
		 * @param mixed $new   New value.
		 * @param array $field Field definition.
		 */
		protected function same( $old, $new, $field ) {
			if ( 'terms' === $field['type'] && is_array( $new ) ) {
				$new = array_map(
					function ( $path ) {
						$parts = array_map( 'trim', explode( '>', $path ) );
						return strtolower( end( $parts ) );
					},
					$new
				);
				$old = array_map( 'strtolower', (array) $old );
			}
			if ( 'products' === $field['type'] && is_array( $new ) ) {
				$new = array_map( 'strval', $this->product_ids( $new ) );
			}
			return parent::same( $old, $new, $field );
		}

		/**
		 * Term ids for names; "Parent > Child" paths create the parents; missing terms are created.
		 *
		 * @param array  $names    Names or paths.
		 * @param string $taxonomy Taxonomy.
		 */
		protected function term_ids( $names, $taxonomy ) {
			$ids = array();
			foreach ( $names as $path ) {
				$parent = 0;
				foreach ( array_map( 'trim', explode( '>', $path ) ) as $name ) {
					if ( '' === $name ) {
						continue;
					}
					$found = term_exists( $name, $taxonomy, $parent );
					if ( ! $found ) {
						$found = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );
					}
					if ( is_wp_error( $found ) ) {
						break;
					}
					$parent = (int) $found['term_id'];
				}
				if ( $parent ) {
					$ids[] = $parent;
				}
			}
			return array_values( array_unique( $ids ) );
		}

		/**
		 * Product ids for SKUs or ids.
		 *
		 * @param array $refs SKUs or ids.
		 */
		protected function product_ids( $refs ) {
			$ids = array();
			foreach ( $refs as $ref ) {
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
	}

endif;
