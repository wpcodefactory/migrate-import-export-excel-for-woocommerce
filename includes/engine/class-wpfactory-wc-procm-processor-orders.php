<?php
/**
 * Migrate Import Export WooCommerce Store with Excel - Orders processor.
 *
 * Historical orders through WooCommerce order objects, so they are right with both order storages (HPOS and posts).
 * A sheet has one row per order, or one row per order line: rows with the same order number (or ID) are one order,
 * read from its first row, and each row can carry one product line, one shipping line, one fee, one coupon, one refund
 * and one note. Lines keep the prices of the sheet. Importing an order sends no email, changes no stock, does not count
 * coupon uses and fires no order status events: it is a record of the past. An order keeps its original ID when that
 * ID is free in this store, and always shows its original number. The customer account is found by email, and can be
 * created when missing (option create_customers). The export writes the same columns.
 * The same files ship in the Pro plugin (qa/sync-engine.py).
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Processor_Orders' ) ) :

	class WPFactory_WC_PROCM_Processor_Orders extends WPFactory_WC_PROCM_Processor {

		/**
		 * Order meta: the order number it had in the store it came from, when it differs from its ID here.
		 */
		const NUMBER_META = '_wpfactory_wc_procm_number';

		/**
		 * Order meta: the ID it had in the store it came from, when that ID was taken here (WooCommerce importer key).
		 */
		const ID_META = '_original_id';

		/**
		 * An original ID further than this above the highest ID in the store is not kept (it would push every later ID).
		 */
		const ID_REACH = 100000;

		/**
		 * Address fields, without the billing_ or shipping_ prefix.
		 */
		const ADDRESS = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' );

		/**
		 * Line kinds: the field that carries the lines after reading => the fields of one line (field => part).
		 */
		const LINES = array(
			'item_product'    => array(
				'item_product'  => 'ref',
				'item_name'     => 'name',
				'item_quantity' => 'qty',
				'item_price'    => 'price',
				'item_subtotal' => 'subtotal',
				'item_total'    => 'total',
				'item_tax'      => 'tax',
			),
			'shipping_method' => array(
				'shipping_method' => 'method',
				'shipping_cost'   => 'cost',
				'shipping_tax'    => 'tax',
			),
			'fee_name'        => array(
				'fee_name'  => 'name',
				'fee_total' => 'total',
				'fee_tax'   => 'tax',
			),
			'coupon_code'     => array(
				'coupon_code'     => 'code',
				'coupon_discount' => 'discount',
			),
			'refund_amount'   => array(
				'refund_amount' => 'amount',
				'refund_reason' => 'reason',
				'refund_date'   => 'date',
			),
			'note'            => array(
				'note'          => 'content',
				'note_date'     => 'date',
				'note_customer' => 'customer',
			),
		);

		/**
		 * Line kinds that are only added to (money and history are never removed by an import).
		 */
		const ADD_ONLY = array( 'refund_amount', 'note' );

		/**
		 * Data type key.
		 *
		 * @var string
		 */
		public $kind = 'orders';

		/**
		 * Rows with the same order number are one order (the engine does not report them as duplicates).
		 *
		 * @var bool
		 */
		public $grouped = true;

		/**
		 * Create a customer account when the customer email has none (set by the engine from the import options).
		 *
		 * @var bool
		 */
		public $create_customers = false;

		/**
		 * Lines and links to write while saving the current row.
		 *
		 * @var array
		 */
		private $pending = array();

		/**
		 * The original ID to give the order being created, for the wp_insert_post_data filter.
		 *
		 * @var int
		 */
		private $want_id = 0;

		/**
		 * The customer email of the current row when no account has it (and none is created): the order is a guest
		 * order with that billing email, or keeps its customer.
		 *
		 * @var string
		 */
		private $no_account = '';

		/**
		 * Hooks that work for every order this import saved: the original number is shown and can be searched for.
		 */
		public static function init() {
			add_filter( 'woocommerce_order_number', array( __CLASS__, 'order_number' ), 10, 2 );
			add_filter( 'woocommerce_shop_order_search_fields', array( __CLASS__, 'search_fields' ) );
			add_filter( 'woocommerce_order_table_search_query_meta_keys', array( __CLASS__, 'search_fields' ) );
		}

		/**
		 * The original number of an imported order.
		 *
		 * @param string   $number Number.
		 * @param WC_Order $order  Order.
		 * @return string
		 */
		public static function order_number( $number, $order ) {
			if ( $order instanceof WC_Order ) {
				$original = (string) $order->get_meta( self::NUMBER_META, true, 'edit' );
				if ( '' !== $original ) {
					return $original;
				}
			}
			return $number;
		}

		/**
		 * The original number is searchable in the orders list.
		 *
		 * @param array $fields Meta keys.
		 * @return array
		 */
		public static function search_fields( $fields ) {
			$fields   = (array) $fields;
			$fields[] = self::NUMBER_META;
			return $fields;
		}

		/**
		 * Order statuses: key without "wc-" => names a cell may use.
		 *
		 * @return array
		 */
		protected static function statuses() {
			$out = array();
			foreach ( wc_get_order_statuses() as $key => $label ) {
				if ( 'wc-checkout-draft' === $key ) {
					continue;
				}
				$out[ substr( $key, 3 ) ] = array( $label, $key );
			}
			$out['pending'][]    = 'pending payment';
			$out['on-hold'][]    = 'on hold';
			$out['processing'][] = 'paid';
			$out['completed'][]  = 'complete';
			return $out;
		}

		/**
		 * Fields.
		 */
		public function fields() {
			$f = array(
				'number'               => array( 'label' => __( 'Order number', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'id'                   => array( 'label' => __( 'Order ID', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int', 'fixed' => true ),
				'status'               => array( 'label' => __( 'Status', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'enum', 'options' => static::statuses() ),
				'date_created'         => array( 'label' => __( 'Order date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'date_paid'            => array( 'label' => __( 'Paid date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'date_completed'       => array( 'label' => __( 'Completed date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'customer_email'       => array( 'label' => __( 'Customer account email', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'email' ),
			);
			$labels = array(
				'first_name' => __( 'first name', 'store-migration-products-orders-import-export-with-excel' ),
				'last_name'  => __( 'last name', 'store-migration-products-orders-import-export-with-excel' ),
				'company'    => __( 'company', 'store-migration-products-orders-import-export-with-excel' ),
				'address_1'  => __( 'address line 1', 'store-migration-products-orders-import-export-with-excel' ),
				'address_2'  => __( 'address line 2', 'store-migration-products-orders-import-export-with-excel' ),
				'city'       => __( 'city', 'store-migration-products-orders-import-export-with-excel' ),
				'state'      => __( 'state or county', 'store-migration-products-orders-import-export-with-excel' ),
				'postcode'   => __( 'postcode', 'store-migration-products-orders-import-export-with-excel' ),
				'country'    => __( 'country', 'store-migration-products-orders-import-export-with-excel' ),
				'phone'      => __( 'phone', 'store-migration-products-orders-import-export-with-excel' ),
			);
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				foreach ( self::ADDRESS as $part ) {
					$f[ $type . '_' . $part ] = array(
						/* translators: %s: address part, for example city */
						'label' => sprintf( 'billing' === $type ? __( 'Billing %s', 'store-migration-products-orders-import-export-with-excel' ) : __( 'Shipping %s', 'store-migration-products-orders-import-export-with-excel' ), $labels[ $part ] ),
						'type'  => 'country' === $part ? 'country' : 'text',
					);
				}
				if ( 'billing' === $type ) {
					$f['billing_email'] = array( 'label' => __( 'Billing email', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'email' );
				}
			}
			$f += array(
				'payment_method'       => array( 'label' => __( 'Payment method', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'payment_method_id'    => array( 'label' => __( 'Payment method ID', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'key' ),
				'transaction_id'       => array( 'label' => __( 'Transaction ID', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'currency'             => array( 'label' => __( 'Currency', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'currency' ),
				'customer_note'        => array( 'label' => __( 'Customer note', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'note' ),
				'total'                => array( 'label' => __( 'Order total', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'item_product'         => array( 'label' => __( 'Product', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text', 'lines' => 'item_product' ),
				'item_name'            => array( 'label' => __( 'Item name', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'title' ),
				'item_quantity'        => array( 'label' => __( 'Quantity', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'item_price'           => array( 'label' => __( 'Unit price', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'item_subtotal'        => array( 'label' => __( 'Line subtotal (before discounts)', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'item_total'           => array( 'label' => __( 'Line total', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'item_tax'             => array( 'label' => __( 'Line tax', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'shipping_method'      => array( 'label' => __( 'Shipping method', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'title', 'lines' => 'shipping_method' ),
				'shipping_cost'        => array( 'label' => __( 'Shipping cost', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'shipping_tax'         => array( 'label' => __( 'Shipping tax', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'fee_name'             => array( 'label' => __( 'Fee', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'title', 'lines' => 'fee_name' ),
				'fee_total'            => array( 'label' => __( 'Fee amount', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'fee_tax'              => array( 'label' => __( 'Fee tax', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'decimal' ),
				'coupon_code'          => array( 'label' => __( 'Coupon', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text', 'lines' => 'coupon_code' ),
				'coupon_discount'      => array( 'label' => __( 'Coupon discount', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price' ),
				'refund_amount'        => array( 'label' => __( 'Refund amount', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'price', 'lines' => 'refund_amount' ),
				'refund_reason'        => array( 'label' => __( 'Refund reason', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'refund_date'          => array( 'label' => __( 'Refund date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'note'                 => array( 'label' => __( 'Order note', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'html', 'lines' => 'note' ),
				'note_date'            => array( 'label' => __( 'Note date', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
				'note_customer'        => array( 'label' => __( 'Note to customer', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'bool' ),
			);
			return $this->extend( $f );
		}

		/**
		 * Match keys.
		 */
		public function match_keys() {
			return array(
				'number' => __( 'Order number', 'store-migration-products-orders-import-export-with-excel' ),
				'id'     => __( 'Order ID', 'store-migration-products-orders-import-export-with-excel' ),
			);
		}

		/**
		 * A new order needs a product line.
		 *
		 * @param array $values Parsed values.
		 */
		public function required_for_new( $values = array() ) {
			return array( 'item_product' => __( 'Product', 'store-migration-products-orders-import-export-with-excel' ) );
		}

		/**
		 * Other column names: our 3.0 order export and import, WooCommerce order exports and Shopify.
		 *
		 * @return array
		 */
		public function synonyms() {
			return array(
				'number'               => array( 'order no', 'order', 'order name' ),
				'id'                   => array( 'order id' ),
				'status'               => array( 'order status' ),
				'date_created'         => array( 'order date', 'date', 'created at', 'created', 'order created', 'purchase date' ),
				'date_paid'            => array( 'order pay date', 'pay date', 'paid at', 'paid', 'payment date' ),
				'date_completed'       => array( 'fulfilled at', 'completed at', 'completion date' ),
				'customer_email'       => array( 'email', 'customer email', 'e mail', 'user email', 'customer' ),
				'billing_first_name'   => array( 'first name', 'firstname' ),
				'billing_last_name'    => array( 'last name', 'lastname', 'surname' ),
				'billing_company'      => array( 'company' ),
				'billing_phone'        => array( 'phone', 'telephone', 'phone number' ),
				'billing_address_1'    => array( 'address 1', 'address', 'address line 1', 'street', 'billing street' ),
				'billing_address_2'    => array( 'address 2', 'address line 2' ),
				'billing_city'         => array( 'city' ),
				'billing_state'        => array( 'state', 'county', 'province', 'billing province' ),
				'billing_postcode'     => array( 'postcode', 'zip', 'zip code', 'postal code', 'billing zip' ),
				'billing_country'      => array( 'country' ),
				'shipping_state'       => array( 'shipping province' ),
				'shipping_postcode'    => array( 'shipping zip' ),
				'shipping_address_1'   => array( 'shipping street' ),
				'payment_method'       => array( 'payment method title', 'payment' ),
				'payment_method_id'    => array( 'payment gateway' ),
				'transaction_id'       => array( 'payment reference', 'transaction', 'payment id' ),
				'customer_note'        => array( 'notes', 'customer notes', 'order comments' ),
				'total'                => array( 'grand total', 'order amount' ),
				'item_product'         => array( 'product ids', 'product id', 'products', 'sku', 'product sku', 'lineitem sku', 'item sku' ),
				'item_name'            => array( 'lineitem name', 'product name', 'item' ),
				'item_quantity'        => array( 'quantities', 'qty', 'lineitem quantity', 'item quantity' ),
				'item_price'           => array( 'lineitem price', 'price', 'item price', 'unit cost' ),
				'item_subtotal'        => array( 'line subtotal', 'item subtotal' ),
				'item_total'           => array( 'line item total', 'item total' ),
				'shipping_method'      => array( 'shipping method title', 'shipping name', 'carrier' ),
				'shipping_cost'        => array( 'shipping amount', 'shipping', 'shipping total', 'shipping price' ),
				'coupon_code'          => array( 'coupon code', 'discount code', 'coupons', 'coupon codes' ),
				'coupon_discount'      => array( 'discount amount', 'discount' ),
				'refund_amount'        => array( 'total refunded', 'refunded amount', 'refund', 'refunded' ),
				'note'                 => array( 'order notes', 'private note' ),
			);
		}

		/**
		 * Columns of our earlier order exports that this import does not take (totals come from the lines).
		 *
		 * @return array
		 */
		public function not_imported() {
			return array( 'customer id', 'subtotal', 'total tax', 'total discount' );
		}

		/**
		 * Reads a cell: currency codes, payment method IDs and notes with line breaks.
		 *
		 * @param string $key   Field key.
		 * @param mixed  $raw   Cell.
		 * @param array  $field Field definition.
		 * @return mixed|WP_Error
		 */
		protected function parse( $key, $raw, $field ) {
			$s = is_scalar( $raw ) ? trim( (string) $raw ) : '';
			switch ( $field['type'] ) {
				case 'currency':
					$c = strtoupper( $s );
					if ( ! array_key_exists( $c, get_woocommerce_currencies() ) ) {
						return new WP_Error( 'smx_currency', __( 'needs a currency code such as USD or EUR', 'store-migration-products-orders-import-export-with-excel' ) );
					}
					return $c;
				case 'key':
					return sanitize_key( $s );
				case 'note':
					return sanitize_textarea_field( $s );
			}
			if ( 'number' === $key ) {
				return ltrim( sanitize_text_field( $s ), '#' );
			}
			return parent::parse( $key, $raw, $field );
		}

		/**
		 * A row that belongs to the order of an earlier row is read with that row.
		 *
		 * @param array $row  Row.
		 * @param array $map  Field key => column letter.
		 * @param array $opts Options.
		 * @return array
		 */
		public function prepare( array $row, array $map, array $opts ) {
			if ( ! isset( $opts['map'] ) ) {
				$opts['map'] = $map;
			}
			$this->opts = $opts;
			$owner      = $this->owner( (int) ( isset( $opts['row'] ) ? $opts['row'] : 0 ) );
			if ( $owner && $owner < (int) $opts['row'] ) {
				return array(
					'action'   => 'skip',
					'id'       => 0,
					'label'    => '',
					'values'   => array(),
					'changes'  => array(),
					'errors'   => array(),
					'warnings' => array(),
					/* translators: %d: row number */
					'message'  => sprintf( __( 'A line of the order in row %d.', 'store-migration-products-orders-import-export-with-excel' ), $owner ),
					'mode'     => isset( $opts['mode'] ) ? $opts['mode'] : 'upsert',
				);
			}
			$own = $map;
			foreach ( self::LINES as $parts ) {
				$own = array_diff_key( $own, $parts ); // Line cells are read in adjust(), with the rows of the order.
			}
			return parent::prepare( $row, $own, $opts );
		}

		/**
		 * Column that groups rows into orders: the match key's column, else the other key's.
		 *
		 * @return string
		 */
		private function group_column() {
			$map   = isset( $this->opts['map'] ) ? (array) $this->opts['map'] : array();
			$match = isset( $this->opts['match'] ) && in_array( $this->opts['match'], array( 'number', 'id' ), true ) ? $this->opts['match'] : 'number';
			$other = 'number' === $match ? 'id' : 'number';
			return isset( $map[ $match ] ) ? $map[ $match ] : ( isset( $map[ $other ] ) ? $map[ $other ] : '' );
		}

		/**
		 * Rows of each order in the sheet: key => row numbers (built once per sheet and column).
		 *
		 * @return array { by_row: row => key, rows: key => row numbers }
		 */
		private function groups() {
			static $cache = array();
			$col  = $this->group_column();
			$rows = isset( $this->opts['rows'] ) ? (array) $this->opts['rows'] : array();
			$key  = ( isset( $this->opts['token'] ) ? $this->opts['token'] : '' ) . '|' . $col . '|' . count( $rows );
			if ( isset( $cache[ $key ] ) ) {
				return $cache[ $key ];
			}
			$out = array(
				'by_row' => array(),
				'rows'   => array(),
			);
			if ( '' !== $col ) {
				foreach ( $rows as $n => $r ) {
					$v = isset( $r[ $col ] ) && is_scalar( $r[ $col ] ) ? strtolower( ltrim( trim( (string) $r[ $col ] ), '#' ) ) : '';
					if ( '' === $v || (int) $n < 2 ) {
						continue;
					}
					$out['by_row'][ (int) $n ] = $v;
					$out['rows'][ $v ][]       = (int) $n;
				}
			}
			$cache = array( $key => $out ); // One sheet at a time.
			return $out;
		}

		/**
		 * The first row of the order a row belongs to (the row itself when it is alone or first).
		 *
		 * @param int $row Row number.
		 * @return int
		 */
		private function owner( $row ) {
			$g = $this->groups();
			if ( ! isset( $g['by_row'][ $row ] ) ) {
				return $row;
			}
			return (int) $g['rows'][ $g['by_row'][ $row ] ][0];
		}

		/**
		 * Rows of the order a row starts.
		 *
		 * @param int $row Row number.
		 * @return array
		 */
		private function group_rows( $row ) {
			$g = $this->groups();
			return isset( $g['by_row'][ $row ] ) ? $g['rows'][ $g['by_row'][ $row ] ] : array( $row );
		}

		/**
		 * Gathers the lines of the order from all of its rows. Each line kind whose columns are mapped is carried by
		 * its first field (item_product, shipping_method, fee_name, coupon_code, refund_amount, note) as a list of
		 * lines; the other line fields leave the values.
		 *
		 * @param array $values Parsed values of the first row.
		 * @return array|WP_Error
		 */
		protected function adjust( $values ) {
			$fields = $this->fields();
			$map    = isset( $this->opts['map'] ) ? (array) $this->opts['map'] : array();
			$rows   = isset( $this->opts['rows'] ) ? (array) $this->opts['rows'] : array();
			$me     = isset( $this->opts['row'] ) ? (int) $this->opts['row'] : 0;
			$errors = array();
			foreach ( self::LINES as $carrier => $parts ) {
				foreach ( $parts as $field => $part ) {
					unset( $values[ $field ] );
				}
				if ( ! array_intersect_key( $parts, $map ) ) {
					continue;
				}
				$lines = array();
				foreach ( $this->group_rows( $me ) as $n ) {
					$cells = array();
					foreach ( $parts as $field => $part ) {
						if ( isset( $map[ $field ], $rows[ $n ][ $map[ $field ] ] ) && is_scalar( $rows[ $n ][ $map[ $field ] ] ) && '' !== trim( (string) $rows[ $n ][ $map[ $field ] ] ) ) {
							$cells[ $field ] = trim( (string) $rows[ $n ][ $map[ $field ] ] );
						}
					}
					if ( ! $cells ) {
						continue;
					}
					foreach ( $this->split_cells( $carrier, $cells ) as $one ) {
						$line = array(
							'row'   => $n,
							'given' => array(),
						);
						foreach ( $one as $field => $raw ) {
							$parsed = $this->parse( $field, $raw, $fields[ $field ] );
							if ( is_wp_error( $parsed ) ) {
								/* translators: 1: row number, 2: column name, 3: problem */
								$errors[] = sprintf( __( 'Row %1$d, %2$s: %3$s', 'store-migration-products-orders-import-export-with-excel' ), $n, $fields[ $field ]['label'], $parsed->get_error_message() );
								continue;
							}
							$line[ $parts[ $field ] ] = $parsed;
							$line['given'][]          = $parts[ $field ];
						}
						$line = $this->complete( $carrier, $line );
						if ( is_wp_error( $line ) ) {
							/* translators: 1: row number, 2: problem */
							$errors[] = sprintf( __( 'Row %1$d: %2$s', 'store-migration-products-orders-import-export-with-excel' ), $n, $line->get_error_message() );
						} elseif ( $line ) {
							$lines[] = $line;
						}
					}
				}
				if ( $lines ) {
					$values[ $carrier ] = $lines;
				} elseif ( 'overwrite' === ( isset( $this->opts['mode'] ) ? $this->opts['mode'] : '' ) && in_array( $carrier, array( 'shipping_method', 'fee_name', 'coupon_code' ), true ) ) {
					$values[ $carrier ] = null; // Overwrite: no line of this kind in the file clears them (products, refunds and notes stay).
				}
			}
			if ( $errors ) {
				return new WP_Error( 'smx_lines', implode( '; ', $errors ) );
			}
			$this->no_account = '';
			if ( ! empty( $values['customer_email'] ) && ! $this->create_customers && ! get_user_by( 'email', $values['customer_email'] ) ) {
				$this->no_account = $values['customer_email'];
				unset( $values['customer_email'] );
			}
			if ( isset( $values['number'] ) && ! isset( $values['id'] ) && ctype_digit( (string) $values['number'] ) && ! isset( $map['id'] ) ) {
				$values['id'] = (int) $values['number']; // A number-only sheet: the number is the original ID too.
			}
			return $values;
		}

		/**
		 * One row's cells of a line kind as one or more lines. Our 3.0 export and import put several products in one
		 * row ("12,15" with quantities "2,1"): they are split when the quantities are a list of the same length.
		 *
		 * @param string $carrier Line kind.
		 * @param array  $cells   Field => cell.
		 * @return array
		 */
		private function split_cells( $carrier, $cells ) {
			if ( 'item_product' !== $carrier || empty( $cells['item_quantity'] ) || empty( $cells['item_product'] ) ) {
				return array( $cells );
			}
			$qty  = self::split( $cells['item_quantity'] );
			$refs = self::split( $cells['item_product'] );
			if ( count( $qty ) < 2 || count( $qty ) !== count( $refs ) ) {
				return array( $cells );
			}
			$out = array();
			foreach ( $refs as $i => $ref ) {
				$one = array();
				foreach ( $cells as $field => $cell ) {
					$list = self::split( $cell );
					if ( count( $list ) === count( $refs ) ) {
						$one[ $field ] = $list[ $i ];
					}
				}
				$out[] = $one;
			}
			return $out;
		}

		/**
		 * Fills a line read from the sheet: the product it names, its name, quantity and prices.
		 *
		 * @param string $carrier Line kind.
		 * @param array  $line    Parts read.
		 * @return array|null|WP_Error The line, null when it is empty, or a problem.
		 */
		private function complete( $carrier, $line ) {
			switch ( $carrier ) {
				case 'item_product':
					if ( ! isset( $line['ref'] ) && ! isset( $line['name'] ) ) {
						return null; // A row with prices but no product: nothing to add.
					}
					$line['qty'] = isset( $line['qty'] ) ? (int) $line['qty'] : 1;
					if ( $line['qty'] < 1 ) {
						return new WP_Error( 'smx_qty', __( 'the quantity must be 1 or more', 'store-migration-products-orders-import-export-with-excel' ) );
					}
					$found           = isset( $line['ref'] ) ? self::product_of( (string) $line['ref'] ) : self::product_of( (string) $line['name'], true );
					$line['product'] = $found[0];
					$line['how']     = $found[1];
					$p               = $line['product'] ? wc_get_product( $line['product'] ) : null;
					if ( ! isset( $line['name'] ) ) {
						$line['name'] = $p ? $p->get_name() : (string) $line['ref'];
					}
					$price = isset( $line['price'] ) ? (float) $line['price'] * $line['qty'] : null;
					if ( ! isset( $line['total'] ) ) {
						$line['total'] = isset( $line['subtotal'] ) ? $line['subtotal'] : ( null !== $price ? wc_format_decimal( $price ) : null );
					}
					if ( ! isset( $line['subtotal'] ) ) {
						$line['subtotal'] = null !== $price ? wc_format_decimal( $price ) : $line['total'];
					}
					if ( null === $line['total'] ) {
						$line['today']    = true; // No price in the file: today's price, unless the order already has this line.
						$line['total']    = $p ? wc_format_decimal( (float) $p->get_price( 'edit' ) * $line['qty'] ) : '0';
						$line['subtotal'] = $line['total'];
					}
					if ( ! isset( $line['tax'] ) ) {
						$line['tax'] = '0';
					}
					return $line;
				case 'shipping_method':
					if ( ! isset( $line['method'] ) ) {
						$line['method'] = __( 'Shipping', 'store-migration-products-orders-import-export-with-excel' );
					}
					$line += array(
						'cost' => '0',
						'tax'  => '0',
					);
					return $line;
				case 'fee_name':
					if ( ! isset( $line['total'] ) ) {
						return new WP_Error( 'smx_fee', __( 'a fee needs an amount', 'store-migration-products-orders-import-export-with-excel' ) );
					}
					$line += array(
						'name' => __( 'Fee', 'store-migration-products-orders-import-export-with-excel' ),
						'tax'  => '0',
					);
					return $line;
				case 'coupon_code':
					if ( ! isset( $line['code'] ) ) {
						return new WP_Error( 'smx_coupon', __( 'a coupon discount needs the coupon code', 'store-migration-products-orders-import-export-with-excel' ) );
					}
					$line['code'] = wc_format_coupon_code( $line['code'] );
					$line        += array( 'discount' => '0' );
					return $line;
				case 'refund_amount':
					if ( ! isset( $line['amount'] ) ) {
						return new WP_Error( 'smx_refund', __( 'a refund needs an amount', 'store-migration-products-orders-import-export-with-excel' ) );
					}
					$line += array(
						'reason' => '',
						'date'   => '',
					);
					return $line;
				case 'note':
					if ( ! isset( $line['content'] ) || '' === trim( wp_strip_all_tags( (string) $line['content'] ) ) ) {
						return null;
					}
					$line += array(
						'date'     => '',
						'customer' => false,
					);
					return $line;
			}
			return $line;
		}

		/**
		 * The product or variation a cell names: "id:123", a SKU, an exact product name, or an ID.
		 *
		 * @param string $ref        Cell.
		 * @param bool   $names_only Only an exact product name (the cell is an item name).
		 * @return array { id, how: id|sku|name|number|'' }
		 */
		private static function product_of( $ref, $names_only = false ) {
			static $cache = array();
			$ref = trim( $ref );
			$key = ( $names_only ? 'n|' : 'r|' ) . $ref;
			if ( isset( $cache[ $key ] ) ) {
				return $cache[ $key ];
			}
			$usable = function ( $id ) {
				$p = $id ? wc_get_product( $id ) : null;
				return $p && 'trash' !== $p->get_status() && in_array( $p->get_type(), array( 'simple', 'variable', 'variation', 'grouped', 'external' ), true ) ? (int) $id : 0;
			};
			$out = array( 0, '' );
			if ( ! $names_only && preg_match( '/^id:\s*(\d+)$/i', $ref, $m ) ) {
				$out = array( $usable( (int) $m[1] ), 'id' );
			} elseif ( ! $names_only && $usable( wc_get_product_id_by_sku( $ref ) ) ) {
				$out = array( (int) wc_get_product_id_by_sku( $ref ), 'sku' );
			} else {
				$ids = get_posts(
					array(
						'post_type'        => array( 'product', 'product_variation' ),
						'title'            => $ref,
						'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
						'fields'           => 'ids',
						'numberposts'      => 2,
						'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- an exact lookup by key; translation and query filters must not change it.
					)
				);
				if ( 1 === count( $ids ) ) {
					$out = array( $usable( (int) $ids[0] ), 'name' );
				} elseif ( ! $ids && ! $names_only && ctype_digit( $ref ) ) {
					$out = array( $usable( (int) $ref ), 'number' );
				}
			}
			if ( ! $out[0] ) {
				$out = array( 0, '' );
			}
			if ( count( $cache ) > 2000 ) {
				$cache = array();
			}
			$cache[ $key ] = $out;
			return $out;
		}

		/**
		 * The existing order by number or ID; when the row has no value for the chosen key, by the other one.
		 *
		 * @param string $match  Match key.
		 * @param array  $values Parsed values.
		 * @return int|WP_Error
		 */
		protected function find( $match, $values ) {
			$other = 'number' === $match ? 'id' : 'number';
			if ( isset( $values[ $match ] ) && '' !== $values[ $match ] ) {
				return $this->find_by( $match, $values[ $match ] );
			}
			return ( isset( $values[ $other ] ) && '' !== $values[ $other ] ) ? $this->find_by( $other, $values[ $other ] ) : 0;
		}

		/**
		 * Existing order: by the number it shows (original numbers included), or by its ID or original ID. An order
		 * that came with a taken ID is found only by its original ID, so it is never mistaken for another order.
		 *
		 * @param string $key   Match key.
		 * @param mixed  $value Value.
		 * @return int|WP_Error
		 */
		protected function find_by( $key, $value ) {
			$value = trim( (string) $value );
			$found = array();
			if ( 'number' === $key ) {
				foreach ( array( self::NUMBER_META, '_order_number' ) as $meta ) {
					foreach ( self::orders_with( $meta, $value ) as $id ) {
						$found[ $id ] = true;
					}
				}
				if ( ctype_digit( $value ) ) {
					$found[ (int) $value ] = true;
				}
				$ids = array();
				foreach ( array_keys( $found ) as $id ) {
					$o = static::order( $id );
					if ( $o && (string) $o->get_order_number() === $value ) {
						$ids[] = $id;
					}
				}
			} else {
				$ids = self::orders_with( self::ID_META, $value );
				if ( ctype_digit( $value ) ) {
					$o        = static::order( (int) $value );
					$original = $o ? (string) $o->get_meta( self::ID_META, true, 'edit' ) : '';
					if ( $o && ( '' === $original || $original === $value ) ) {
						$ids[] = (int) $value;
					}
				}
				$ids = array_values( array_unique( $ids ) );
			}
			if ( count( $ids ) > 1 ) {
				/* translators: 1: Order number or Order ID, 2: value */
				return new WP_Error( 'smx_ambiguous', sprintf( __( 'More than one order has the %1$s %2$s; check those orders in WooCommerce.', 'store-migration-products-orders-import-export-with-excel' ), 'number' === $key ? __( 'order number', 'store-migration-products-orders-import-export-with-excel' ) : __( 'order ID', 'store-migration-products-orders-import-export-with-excel' ), $value ) );
			}
			return $ids ? (int) $ids[0] : 0;
		}

		/**
		 * IDs of the orders (not in the trash) with a meta value.
		 *
		 * @param string $meta  Meta key.
		 * @param string $value Value.
		 * @return int[]
		 */
		private static function orders_with( $meta, $value ) {
			global $wpdb;
			// Read from the order meta table of the storage in use (the posts storage has no meta query for orders).
			if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
				$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT order_id FROM %i WHERE meta_key = %s AND meta_value = %s LIMIT 5', \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_order_meta(), $meta, $value ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 5", $meta, $value ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			return array_values(
				array_filter(
					array_map( 'intval', $ids ),
					function ( $id ) {
						return (bool) static::order( $id );
					}
				)
			);
		}

		/**
		 * An order (not a refund, not in the trash), or null.
		 *
		 * @param int $id Id.
		 * @return WC_Order|null
		 */
		protected static function order( $id ) {
			$o = $id ? wc_get_order( $id ) : null;
			return ( $o instanceof WC_Order && static::order_type() === $o->get_type() && 'trash' !== $o->get_status() ) ? $o : null;
		}

		/**
		 * The order type this processor imports (Pro subscriptions: shop_subscription).
		 *
		 * @return string
		 */
		protected static function order_type() {
			return 'shop_order';
		}

		/**
		 * Order object.
		 *
		 * @param int $id Id.
		 */
		protected function load( $id ) {
			return static::order( $id );
		}

		/**
		 * New order.
		 *
		 * @param array $values Values.
		 */
		protected function blank( $values ) {
			$o = new WC_Order();
			$o->set_created_via( 'import' );
			return $o;
		}

		/**
		 * Order name for messages.
		 *
		 * @param WC_Order $o Order.
		 */
		protected function label( $o ) {
			/* translators: %s: order number */
			return sprintf( __( 'Order %s', 'store-migration-products-orders-import-export-with-excel' ), $o->get_order_number() );
		}

		/**
		 * Name of an order that does not exist yet.
		 *
		 * @param array $values Parsed values.
		 */
		protected function label_for_new( $values ) {
			$n = isset( $values['number'] ) ? $values['number'] : ( isset( $values['id'] ) ? $values['id'] : '' );
			/* translators: %s: order number */
			return '' !== (string) $n ? sprintf( __( 'Order %s', 'store-migration-products-orders-import-export-with-excel' ), $n ) : __( 'New order', 'store-migration-products-orders-import-export-with-excel' );
		}

		/**
		 * Current value of a field; for line kinds, the lines of the order.
		 *
		 * @param WC_Order $o     Order.
		 * @param string   $field Field.
		 */
		protected function current( $o, $field ) {
			switch ( $field ) {
				case 'number':
					return (string) $o->get_order_number();
				case 'id':
					$original = (string) $o->get_meta( self::ID_META, true, 'edit' );
					return '' !== $original ? (int) $original : $o->get_id();
				case 'date_created':
				case 'date_paid':
				case 'date_completed':
					$getter = 'get_' . $field;
					$dt     = $o->$getter( 'edit' );
					return $dt ? $dt->date( 'Y-m-d H:i:s' ) : '';
				case 'customer_email':
					$u = $o->get_customer_id() ? get_userdata( $o->get_customer_id() ) : null;
					return $u ? $u->user_email : '';
				case 'payment_method':
					return $o->get_payment_method_title( 'edit' );
				case 'payment_method_id':
					return $o->get_payment_method( 'edit' );
			}
			if ( isset( self::LINES[ $field ] ) ) {
				return $this->lines_of( $o, $field );
			}
			$getter = 'get_' . $field;
			return is_callable( array( $o, $getter ) ) ? $o->$getter( 'edit' ) : '';
		}

		/**
		 * The lines of a kind of an order, in the form the sheet gives them.
		 *
		 * @param WC_Order $o    Order.
		 * @param string   $kind Line kind.
		 * @return array
		 */
		private function lines_of( $o, $kind ) {
			$out = array();
			switch ( $kind ) {
				case 'item_product':
					foreach ( $o->get_items( 'line_item' ) as $item ) {
						$pid   = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
						$p     = $pid ? wc_get_product( $pid ) : null;
						$out[] = array(
							'ref'      => $p ? self::ref_of( $p ) : '',
							'product'  => $p ? (int) $pid : 0,
							'name'     => $item->get_name( 'edit' ),
							'qty'      => (int) $item->get_quantity( 'edit' ),
							'subtotal' => wc_format_decimal( $item->get_subtotal( 'edit' ) ),
							'total'    => wc_format_decimal( $item->get_total( 'edit' ) ),
							'tax'      => wc_format_decimal( $item->get_total_tax( 'edit' ) ),
						);
					}
					break;
				case 'shipping_method':
					foreach ( $o->get_items( 'shipping' ) as $item ) {
						$out[] = array(
							'method' => $item->get_method_title( 'edit' ),
							'cost'   => wc_format_decimal( $item->get_total( 'edit' ) ),
							'tax'    => wc_format_decimal( $item->get_total_tax( 'edit' ) ),
						);
					}
					break;
				case 'fee_name':
					foreach ( $o->get_items( 'fee' ) as $item ) {
						$out[] = array(
							'name'  => $item->get_name( 'edit' ),
							'total' => wc_format_decimal( $item->get_total( 'edit' ) ),
							'tax'   => wc_format_decimal( $item->get_total_tax( 'edit' ) ),
						);
					}
					break;
				case 'coupon_code':
					foreach ( $o->get_items( 'coupon' ) as $item ) {
						$out[] = array(
							'code'     => $item->get_code( 'edit' ),
							'discount' => wc_format_decimal( $item->get_discount( 'edit' ) ),
						);
					}
					break;
				case 'refund_amount':
					foreach ( array_reverse( $o->get_refunds() ) as $r ) {
						$dt    = $r->get_date_created( 'edit' );
						$out[] = array(
							'amount' => wc_format_decimal( $r->get_amount( 'edit' ) ),
							'reason' => $r->get_reason( 'edit' ),
							'date'   => $dt ? $dt->date( 'Y-m-d H:i:s' ) : '',
						);
					}
					break;
				case 'note':
					foreach ( array_reverse( wc_get_order_notes( array( 'order_id' => $o->get_id() ) ) ) as $n ) {
						$out[] = array(
							'content'  => $n->content,
							'date'     => $n->date_created ? $n->date_created->date( 'Y-m-d H:i:s' ) : '',
							'customer' => (bool) $n->customer_note,
						);
					}
					break;
			}
			return $out;
		}

		/**
		 * A product as the export names it: its SKU, else "id:123".
		 *
		 * @param WC_Product $p Product.
		 * @return string
		 */
		private static function ref_of( $p ) {
			$sku = (string) $p->get_sku( 'edit' );
			return '' !== $sku ? $sku : 'id:' . $p->get_id();
		}

		/**
		 * Whether a field is unchanged. The ID never changes; lines compare by the parts the sheet gives; refunds and
		 * notes are unchanged when the order already has every one of them.
		 *
		 * @param mixed $old   Current value.
		 * @param mixed $new   New value.
		 * @param array $field Field definition.
		 */
		protected function same( $old, $new, $field ) {
			if ( ! empty( $field['fixed'] ) ) {
				return true;
			}
			if ( empty( $field['lines'] ) ) {
				return parent::same( $old, $new, $field );
			}
			$kind = $field['lines'];
			if ( null === $new ) {
				return ! $old;
			}
			if ( in_array( $kind, self::ADD_ONLY, true ) ) {
				return ! $this->missing( $kind, (array) $old, (array) $new );
			}
			if ( count( (array) $old ) !== count( (array) $new ) ) {
				return false;
			}
			foreach ( array_values( (array) $new ) as $i => $line ) {
				if ( ! $this->same_line( $kind, $old[ $i ], $line ) ) {
					return false;
				}
			}
			return true;
		}

		/**
		 * Whether an order line matches a sheet line in the parts the sheet gives.
		 *
		 * @param string $kind Line kind.
		 * @param array  $old  Order line.
		 * @param array  $new  Sheet line.
		 * @return bool
		 */
		private function same_line( $kind, $old, $new ) {
			$money  = array( 'subtotal', 'total', 'tax', 'cost', 'discount', 'amount' );
			$given  = isset( $new['given'] ) ? $new['given'] : array_keys( $new );
			$fields = $this->fields();
			$field  = array_flip( self::LINES[ $kind ] );
			foreach ( $given as $part ) {
				if ( 'ref' === $part ) {
					if ( (int) $old['product'] !== (int) $new['product'] || ( ! $new['product'] && ! $this->same_line( $kind, $old, array( 'name' => $new['name'], 'given' => array( 'name' ) ) ) ) ) {
						return false;
					}
					continue;
				}
				if ( 'price' === $part ) {
					if ( abs( (float) $old['subtotal'] - (float) $new['price'] * (int) $new['qty'] ) > 0.005 ) {
						return false;
					}
					continue;
				}
				if ( ! array_key_exists( $part, $old ) ) {
					continue;
				}
				if ( in_array( $part, $money, true ) ) {
					if ( abs( (float) $old[ $part ] - (float) $new[ $part ] ) > 0.005 ) {
						return false;
					}
				} elseif ( 'date' === $part ) {
					if ( '' !== (string) $new['date'] && ( '' === (string) $old['date'] || strtotime( (string) $old['date'] ) !== strtotime( (string) $new['date'] ) ) ) {
						return false;
					}
				} elseif ( 'customer' === $part ) {
					if ( (bool) $old['customer'] !== (bool) $new['customer'] ) {
						return false;
					}
				} elseif ( 'content' === $part ) {
					if ( self::plain( $old['content'] ) !== self::plain( $new['content'] ) ) {
						return false;
					}
				} else {
					// Read the order's text the way a cell is read, so what the import cleans is not a change.
					$read = isset( $field[ $part ] ) && '' !== (string) $old[ $part ] ? $this->parse( $field[ $part ], $old[ $part ], $fields[ $field[ $part ] ] ) : $old[ $part ];
					if ( (string) ( is_wp_error( $read ) ? $old[ $part ] : $read ) !== (string) $new[ $part ] ) {
						return false;
					}
				}
			}
			return true;
		}

		/**
		 * Text compared without markup and spacing differences (notes).
		 *
		 * @param string $s Text.
		 * @return string
		 */
		private static function plain( $s ) {
			return trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) );
		}

		/**
		 * Sheet lines of an add-only kind (refunds, notes) that the order does not have yet.
		 *
		 * @param string $kind Line kind.
		 * @param array  $old  Order lines.
		 * @param array  $new  Sheet lines.
		 * @return array
		 */
		private function missing( $kind, $old, $new ) {
			$out = array();
			foreach ( $new as $line ) {
				$hit = false;
				foreach ( $old as $i => $have ) {
					if ( $this->same_line( $kind, $have, $line ) ) {
						$hit = true;
						unset( $old[ $i ] ); // Two equal refunds in the file are two refunds.
						break;
					}
				}
				if ( ! $hit ) {
					$out[] = $line;
				}
			}
			return $out;
		}

		/**
		 * Change list in plain words: lines as text, the customer account to be created.
		 *
		 * @param array $changes Field => array( old, new ).
		 */
		protected function mask( $changes ) {
			foreach ( $changes as $field => $pair ) {
				if ( isset( self::LINES[ $field ] ) ) {
					$old = (array) $pair[0];
					$new = null === $pair[1] ? array() : (array) $pair[1];
					if ( in_array( $field, self::ADD_ONLY, true ) ) {
						$new = array_merge( $old, $this->missing( $field, $old, $new ) );
					}
					$changes[ $field ] = array( $this->lines_text( $field, $old ), $this->lines_text( $field, $new ) );
				} elseif ( 'customer_email' === $field && $pair[1] && ! get_user_by( 'email', $pair[1] ) ) {
					/* translators: %s: email address */
					$changes[ $field ] = array( $pair[0], sprintf( __( '%s (new customer account)', 'store-migration-products-orders-import-export-with-excel' ), $pair[1] ) );
				}
			}
			return parent::mask( $changes );
		}

		/**
		 * Lines as text for the change list.
		 *
		 * @param string $kind  Line kind.
		 * @param array  $lines Lines.
		 * @return array
		 */
		private function lines_text( $kind, $lines ) {
			$out = array();
			foreach ( $lines as $l ) {
				switch ( $kind ) {
					case 'item_product':
						/* translators: 1: quantity, 2: product name, 3: line total */
						$t = sprintf( __( '%1$d x %2$s, %3$s', 'store-migration-products-orders-import-export-with-excel' ), $l['qty'], $l['name'], self::money( $l['total'] ) );
						break;
					case 'shipping_method':
						$t = $l['method'] . ' ' . self::money( $l['cost'] );
						break;
					case 'fee_name':
						$t = $l['name'] . ' ' . self::money( $l['total'] );
						break;
					case 'coupon_code':
						$t = $l['code'] . ' -' . self::money( $l['discount'] );
						break;
					case 'refund_amount':
						$t = self::money( $l['amount'] ) . ( '' !== (string) $l['reason'] ? ' (' . $l['reason'] . ')' : '' );
						break;
					default:
						$t = wp_html_excerpt( self::plain( $l['content'] ), 40, '...' );
				}
				if ( ! empty( $l['tax'] ) && (float) $l['tax'] > 0 && 'item_product' === $kind ) {
					/* translators: %s: tax amount */
					$t .= ' ' . sprintf( __( '(tax %s)', 'store-migration-products-orders-import-export-with-excel' ), self::money( $l['tax'] ) );
				}
				$out[] = $t;
			}
			return $out;
		}

		/**
		 * An amount with the store's decimals.
		 *
		 * @param mixed $n Amount.
		 * @return string
		 */
		private static function money( $n ) {
			return wc_format_decimal( (float) $n, wc_get_price_decimals() );
		}

		/**
		 * Rules before saving: refunds within the order total, lines priced, products found, the original ID, the
		 * customer account, an order total that matches its lines.
		 *
		 * @param array         $values Values that will be written.
		 * @param WC_Order|null $o      Existing order or null.
		 */
		protected function check( $values, $o ) {
			$out = array(
				'errors'   => array(),
				'warnings' => array(),
			);
			$all = $this->values;
			if ( ! empty( $all['item_product'] ) ) {
				$have = $o ? $this->lines_of( $o, 'item_product' ) : array();
				foreach ( $all['item_product'] as $line ) {
					if ( isset( $line['ref'] ) && ! $line['product'] ) {
						/* translators: 1: row number, 2: product SKU, ID or name */
						$out['warnings'][] = sprintf( __( 'Row %1$d: no product "%2$s" in your store; the line keeps its name only.', 'store-migration-products-orders-import-export-with-excel' ), $line['row'], $line['ref'] );
					} elseif ( 'number' === $line['how'] && in_array( 'name', $line['given'], true ) && 0 !== stripos( (string) $line['name'], wc_get_product( $line['product'] )->get_name() ) ) {
						/* translators: 1: row number, 2: product ID, 3: product name in the store, 4: name in the file */
						$out['warnings'][] = sprintf( __( 'Row %1$d: product %2$s is "%3$s" in your store, the file says "%4$s".', 'store-migration-products-orders-import-export-with-excel' ), $line['row'], $line['ref'], wc_get_product( $line['product'] )->get_name(), $line['name'] );
					}
					if ( ! empty( $line['today'] ) && ! $this->earlier_line( $have, $line ) ) {
						/* translators: 1: row number, 2: product name */
						$out['warnings'][] = sprintf( __( 'Row %1$d: no price for %2$s in the file; today\'s price is used.', 'store-migration-products-orders-import-export-with-excel' ), $line['row'], $line['name'] );
					}
				}
			}
			if ( ! $o && ! empty( $all['id'] ) && ! self::id_free( (int) $all['id'] ) ) {
				/* translators: 1: order ID, 2: order number */
				$out['warnings'][] = sprintf( __( 'The ID %1$d is used by something else in your store: the order gets a new ID and keeps %2$s as its order number.', 'store-migration-products-orders-import-export-with-excel' ), (int) $all['id'], isset( $all['number'] ) ? $all['number'] : (int) $all['id'] );
			}
			if ( '' !== $this->no_account ) {
				/* translators: %s: email address */
				$out['warnings'][] = sprintf( $o ? __( 'No customer account with %s; the order keeps its customer.', 'store-migration-products-orders-import-export-with-excel' ) : __( 'No customer account with %s; the order is saved as a guest order.', 'store-migration-products-orders-import-export-with-excel' ), $this->no_account );
			}
			$given    = isset( $all['total'] ) && null !== $all['total'];
			$computed = ( ! $o || array_intersect_key( array_flip( array( 'item_product', 'shipping_method', 'fee_name', 'coupon_code' ) ), $all ) ) ? $this->totals_for( $all, $o ) : null;
			if ( $computed && $given && abs( (float) $all['total'] - $computed['total'] ) > 0.01 ) {
				/* translators: 1: total in the file, 2: total of the lines */
				$out['warnings'][] = sprintf( __( 'The order total in the file (%1$s) is not the sum of its lines (%2$s); the file\'s total is kept.', 'store-migration-products-orders-import-export-with-excel' ), self::money( $all['total'] ), self::money( $computed['total'] ) );
			}
			if ( ! empty( $all['refund_amount'] ) ) {
				$total    = $given ? (float) $all['total'] : ( $computed ? $computed['total'] : (float) $o->get_total( 'edit' ) );
				$have     = $o ? $this->lines_of( $o, 'refund_amount' ) : array();
				$refunded = 0.0;
				foreach ( array_merge( $have, $this->missing( 'refund_amount', $have, (array) $all['refund_amount'] ) ) as $r ) {
					$refunded += (float) $r['amount'];
				}
				if ( $refunded - $total > 0.005 ) {
					/* translators: 1: refunded amount, 2: order total */
					$out['errors'][] = sprintf( __( 'The refunds (%1$s) are more than the order total (%2$s).', 'store-migration-products-orders-import-export-with-excel' ), self::money( $refunded ), self::money( $total ) );
				}
			}
			return $out;
		}

		/**
		 * The order's line with the same product, whose prices a line without prices keeps.
		 *
		 * @param array $have Order lines.
		 * @param array $line Sheet line.
		 * @return array|null
		 */
		private function earlier_line( $have, $line ) {
			foreach ( $have as $h ) {
				if ( ( $line['product'] && (int) $h['product'] === (int) $line['product'] ) || ( ! $line['product'] && $h['name'] === $line['name'] ) ) {
					return $h;
				}
			}
			return null;
		}

		/**
		 * Totals the order will have, from its lines as they will be.
		 *
		 * @param array         $values Parsed values.
		 * @param WC_Order|null $o      Existing order or null.
		 * @return array { total, cart_tax, shipping, shipping_tax, discount }
		 */
		private function totals_for( $values, $o ) {
			$kinds = array( 'item_product', 'shipping_method', 'fee_name', 'coupon_code' );
			$lines = array();
			foreach ( $kinds as $kind ) {
				$lines[ $kind ] = array_key_exists( $kind, $values ) ? (array) $values[ $kind ] : ( $o ? $this->lines_of( $o, $kind ) : array() );
			}
			$t = array(
				'items'        => 0.0,
				'cart_tax'     => 0.0,
				'shipping'     => 0.0,
				'shipping_tax' => 0.0,
				'discount'     => 0.0,
			);
			$have = $o ? $this->lines_of( $o, 'item_product' ) : array();
			foreach ( $lines['item_product'] as $l ) {
				$e = ! empty( $l['today'] ) ? $this->earlier_line( $have, $l ) : null;
				$l = $e ? array_merge( $l, array_intersect_key( $e, array_flip( array( 'subtotal', 'total', 'tax' ) ) ) ) : $l;
				$t['items']    += (float) $l['total'];
				$t['cart_tax'] += (float) $l['tax'];
				$t['discount'] += max( 0, (float) $l['subtotal'] - (float) $l['total'] );
			}
			foreach ( $lines['fee_name'] as $l ) {
				$t['items']    += (float) $l['total'];
				$t['cart_tax'] += (float) $l['tax'];
			}
			foreach ( $lines['shipping_method'] as $l ) {
				$t['shipping']     += (float) $l['cost'];
				$t['shipping_tax'] += (float) $l['tax'];
			}
			if ( $lines['coupon_code'] ) {
				$t['discount'] = 0.0;
				foreach ( $lines['coupon_code'] as $l ) {
					$t['discount'] += (float) $l['discount'];
				}
			}
			$t['total'] = round( $t['items'] + $t['cart_tax'] + $t['shipping'] + $t['shipping_tax'], wc_get_price_decimals() );
			return $t;
		}

		/**
		 * Whether an order can be created with this ID: nothing in the store uses it, and it is not far above the
		 * highest ID (an ID from another system, such as a 13-digit Shopify ID, would push every later ID).
		 *
		 * @param int $id Id.
		 * @return bool
		 */
		private static function id_free( $id ) {
			global $wpdb;
			if ( $id < 1 ) {
				return false;
			}
			$max = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $id > $max + self::ID_REACH || $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d", $id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				return false;
			}
			if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
				$table = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_orders();
				if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE id = %d', $table, $id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					return false;
				}
			}
			return true;
		}

		/**
		 * Sets a field; line kinds, the customer and the status are written while saving.
		 *
		 * @param WC_Order $o     Order.
		 * @param string   $field Field.
		 * @param mixed    $value Value or null to clear.
		 */
		protected function assign( $o, $field, $value ) {
			if ( isset( self::LINES[ $field ] ) || in_array( $field, array( 'customer_email', 'status', 'number', 'id', 'total' ), true ) ) {
				$this->pending[ $field ] = $value;
				return;
			}
			switch ( $field ) {
				case 'payment_method':
					$o->set_payment_method_title( null === $value ? '' : $value );
					return;
				case 'payment_method_id':
					$o->set_payment_method( null === $value ? '' : $value );
					return;
				case 'date_created':
					if ( null !== $value ) {
						$o->set_date_created( $value );
					}
					return;
			}
			$setter = 'set_' . $field;
			if ( is_callable( array( $o, $setter ) ) ) {
				$o->$setter( null === $value ? '' : $value );
			}
		}

		/**
		 * Saves a prepared row (keeps the lines and links to write while saving).
		 *
		 * @param array $plan From prepare().
		 * @return array
		 */
		public function apply( array $plan ) {
			$this->pending = array();
			$out           = parent::apply( $plan );
			$this->pending = array();
			return $out;
		}

		/**
		 * Saves the order with no email, stock change, coupon count or status event: lines, totals, customer, status
		 * and dates, the original ID when free, the original number, refunds and notes.
		 *
		 * @param WC_Order $o      Order.
		 * @param array    $values Values.
		 */
		protected function save( $o, $values ) {
			$new   = ! $o->get_id();
			$p     = $this->pending;
			$quiet = self::quiet( true );
			try {
				// Payment method title from a gateway ID, and the other way round.
				if ( isset( $values['payment_method'] ) && ! isset( $values['payment_method_id'] ) && '' === $o->get_payment_method( 'edit' ) ) {
					foreach ( WC()->payment_gateways()->payment_gateways() as $gid => $gw ) {
						if ( strtolower( $gid ) === strtolower( (string) $values['payment_method'] ) || strtolower( wp_strip_all_tags( $gw->get_title() ) ) === strtolower( (string) $values['payment_method'] ) ) {
							$o->set_payment_method( $gid );
							break;
						}
					}
				}
				if ( isset( $values['payment_method_id'] ) && ! isset( $values['payment_method'] ) && '' === $o->get_payment_method_title( 'edit' ) ) {
					$gateways = WC()->payment_gateways()->payment_gateways();
					if ( isset( $gateways[ $values['payment_method_id'] ] ) ) {
						$o->set_payment_method_title( wp_strip_all_tags( $gateways[ $values['payment_method_id'] ]->get_title() ) );
					}
				}
				if ( array_key_exists( 'customer_email', $p ) ) {
					$this->link_customer( $o, $p['customer_email'], $values );
				}
				$guest = ! empty( $values['customer_email'] ) ? $values['customer_email'] : $this->no_account;
				if ( $new && '' === $o->get_billing_email( 'edit' ) && '' !== $guest ) {
					$o->set_billing_email( $guest );
				}
				if ( $new && ! isset( $values['currency'] ) ) {
					$o->set_currency( get_woocommerce_currency() );
				}
				$changed = false;
				foreach ( array( 'item_product', 'shipping_method', 'fee_name', 'coupon_code' ) as $kind ) {
					if ( array_key_exists( $kind, $p ) ) {
						$this->write_lines( $o, $kind, (array) $p[ $kind ] );
						$changed = true;
					}
				}
				if ( $changed ) {
					$this->write_totals( $o );
				}
				if ( array_key_exists( 'total', $p ) && null !== $p['total'] ) {
					$o->set_total( $p['total'] );
				}
				if ( array_key_exists( 'status', $p ) && null !== $p['status'] ) {
					$paid      = $o->get_date_paid( 'edit' );
					$completed = $o->get_date_completed( 'edit' );
					$o->set_status( $p['status'] );
					self::forget_transition( $o );
					$o->set_date_paid( $paid ); // set_status() would stamp today's date.
					$o->set_date_completed( $completed );
				}
				if ( $new ) {
					$when = $o->get_date_created( 'edit' ) ? $o->get_date_created( 'edit' )->getTimestamp() : time();
					if ( ! $o->get_date_paid( 'edit' ) && $o->has_status( array_merge( wc_get_is_paid_statuses(), array( 'refunded' ) ) ) ) {
						$o->set_date_paid( $when );
					}
					if ( ! $o->get_date_completed( 'edit' ) && $o->has_status( 'completed' ) ) {
						$o->set_date_completed( $when );
					}
				}
				// The original ID when nothing uses it.
				$want = ( $new && ! empty( $values['id'] ) && self::id_free( (int) $values['id'] ) ) ? (int) $values['id'] : 0;
				if ( $want ) {
					$this->want_id = $want;
					add_filter( 'wp_insert_post_data', array( $this, 'use_id' ), 99, 4 );
				}
				try {
					$id = $o->save();
				} finally {
					remove_filter( 'wp_insert_post_data', array( $this, 'use_id' ), 99 );
					$this->want_id = 0;
				}
				if ( ! $id ) {
					return new WP_Error( 'smx_order', __( 'The order could not be saved.', 'store-migration-products-orders-import-export-with-excel' ) );
				}
				// The original number and ID.
				$meta = false;
				if ( $new && ! empty( $values['id'] ) && (int) $values['id'] !== (int) $id ) {
					$o->update_meta_data( self::ID_META, (string) (int) $values['id'] );
					$meta = true;
				}
				$number = array_key_exists( 'number', $p ) ? $p['number'] : ( $new && ! empty( $values['id'] ) ? (string) (int) $values['id'] : null );
				if ( null !== $number || array_key_exists( 'number', $p ) ) {
					if ( null === $number || (string) $number === (string) $id ) {
						if ( '' !== (string) $o->get_meta( self::NUMBER_META, true, 'edit' ) ) {
							$o->delete_meta_data( self::NUMBER_META );
							$meta = true;
						}
					} else {
						$o->update_meta_data( self::NUMBER_META, (string) $number );
						$meta = true;
					}
				}
				if ( $meta ) {
					$o->save_meta_data();
				}
				if ( ! empty( $p['refund_amount'] ) ) {
					$this->add_refunds( $o, $this->missing( 'refund_amount', $this->lines_of( $o, 'refund_amount' ), (array) $p['refund_amount'] ) );
				}
				if ( ! empty( $p['note'] ) ) {
					$this->add_notes( $o, $this->missing( 'note', $this->lines_of( $o, 'note' ), (array) $p['note'] ) );
				}
				wc_delete_shop_order_transients( $o );
				return $id;
			} finally {
				self::quiet( false, $quiet );
			}
		}

		/**
		 * The wanted ID for the order's row in the posts table (both storages create one); once.
		 *
		 * @param array $data    Post data.
		 * @param array $postarr Post array.
		 * @param array $raw     Unsanitized post array.
		 * @param bool  $update  Whether it is an update.
		 * @return array
		 */
		public function use_id( $data, $postarr, $raw = array(), $update = false ) {
			if ( $this->want_id && ! $update && empty( $postarr['ID'] ) && isset( $data['post_type'] ) && in_array( $data['post_type'], array( static::order_type(), 'shop_order_placehold' ), true ) ) {
				$data['ID']    = $this->want_id;
				$this->want_id = 0;
			}
			return $data;
		}

		/**
		 * Turns off (true) or restores (false) WooCommerce emails and stock changes around a saved order.
		 *
		 * @param bool  $on    Turn off.
		 * @param array $added Filters added by the call that turned them off.
		 * @return array Filters added.
		 */
		private static function quiet( $on, $added = array() ) {
			if ( ! $on ) {
				foreach ( $added as $hook ) {
					remove_filter( $hook, '__return_false', 999 );
				}
				return array();
			}
			$hooks = array( 'woocommerce_can_reduce_order_stock', 'woocommerce_payment_complete_reduce_order_stock', 'woocommerce_can_restore_order_stock' );
			foreach ( WC()->mailer()->get_emails() as $email ) {
				$hooks[] = 'woocommerce_email_enabled_' . $email->id;
			}
			foreach ( $hooks as $hook ) {
				add_filter( $hook, '__return_false', 999 );
			}
			return $hooks;
		}

		/**
		 * Drops the status change WooCommerce would announce when the order is saved (emails, stock, coupon counts and
		 * other plugins' order events): an imported status is history, not a new event.
		 *
		 * @param WC_Order $o Order.
		 */
		private static function forget_transition( $o ) {
			if ( property_exists( $o, 'status_transition' ) ) {
				$prop = new ReflectionProperty( $o, 'status_transition' );
				if ( PHP_VERSION_ID < 80100 ) {
					$prop->setAccessible( true );
				}
				$prop->setValue( $o, false );
			}
		}

		/**
		 * Links the order to the customer account with an email; creates the account when that is chosen.
		 *
		 * @param WC_Order    $o      Order.
		 * @param string|null $email  Email or null (guest).
		 * @param array       $values Values.
		 */
		private function link_customer( $o, $email, $values ) {
			if ( null === $email || '' === $email ) {
				$o->set_customer_id( 0 );
				return;
			}
			$u = get_user_by( 'email', $email );
			if ( $u ) {
				$o->set_customer_id( $u->ID );
				return;
			}
			if ( ! $this->create_customers ) {
				return; // No account: a new order is a guest order, an existing one keeps its customer.
			}
			$c = new WC_Customer();
			$c->set_email( $email );
			$c->set_username( function_exists( 'wc_create_new_customer_username' ) ? wc_create_new_customer_username( $email ) : sanitize_user( current( explode( '@', $email ) ), true ) );
			$c->set_role( 'customer' );
			$c->set_first_name( isset( $values['billing_first_name'] ) ? (string) $values['billing_first_name'] : '' );
			$c->set_last_name( isset( $values['billing_last_name'] ) ? (string) $values['billing_last_name'] : '' );
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				foreach ( array_merge( self::ADDRESS, 'billing' === $type ? array( 'email' ) : array() ) as $part ) {
					$setter = 'set_' . $type . '_' . $part;
					if ( isset( $values[ $type . '_' . $part ] ) && is_callable( array( $c, $setter ) ) ) {
						$c->$setter( (string) $values[ $type . '_' . $part ] );
					}
				}
			}
			$id = $c->save();
			if ( $id ) {
				$o->set_customer_id( $id );
			}
		}

		/**
		 * Replaces the lines of a kind with the sheet's. A product line with no price in the file keeps the prices of
		 * the order's line with the same product.
		 *
		 * @param WC_Order $o     Order.
		 * @param string   $kind  Line kind.
		 * @param array    $lines Sheet lines.
		 */
		private function write_lines( $o, $kind, $lines ) {
			$type = array(
				'item_product'    => 'line_item',
				'shipping_method' => 'shipping',
				'fee_name'        => 'fee',
				'coupon_code'     => 'coupon',
			)[ $kind ];
			$have = 'item_product' === $kind ? $this->lines_of( $o, 'item_product' ) : array();
			foreach ( array_keys( $o->get_items( $type ) ) as $item_id ) {
				$o->remove_item( $item_id );
			}
			$rate = $this->rate_id( $o );
			foreach ( $lines as $l ) {
				switch ( $kind ) {
					case 'item_product':
						$e = ! empty( $l['today'] ) ? $this->earlier_line( $have, $l ) : null;
						if ( $e ) {
							$l = array_merge( $l, array_intersect_key( $e, array_flip( array( 'subtotal', 'total', 'tax' ) ) ) );
						}
						$item = new WC_Order_Item_Product();
						$p    = $l['product'] ? wc_get_product( $l['product'] ) : null;
						if ( $p ) {
							$item->set_product( $p );
							if ( $p->is_type( 'variation' ) ) {
								$item->set_variation( $p->get_variation_attributes() );
							}
						}
						$item->set_name( $l['name'] );
						$item->set_quantity( $l['qty'] );
						$item->set_subtotal( $l['subtotal'] );
						$item->set_total( $l['total'] );
						$item->set_taxes(
							(float) $l['tax'] ? array(
								'total'    => array( $rate => $l['tax'] ),
								'subtotal' => array( $rate => $l['tax'] ),
							) : array()
						);
						break;
					case 'shipping_method':
						$item = new WC_Order_Item_Shipping();
						$item->set_method_title( $l['method'] );
						$item->set_method_id( self::shipping_method_id( $l['method'] ) );
						$item->set_total( $l['cost'] );
						$item->set_taxes( (float) $l['tax'] ? array( 'total' => array( $rate => $l['tax'] ) ) : array() );
						break;
					case 'fee_name':
						$item = new WC_Order_Item_Fee();
						$item->set_name( $l['name'] );
						$item->set_amount( $l['total'] );
						$item->set_total( $l['total'] );
						$item->set_tax_status( (float) $l['tax'] ? 'taxable' : 'none' );
						$item->set_taxes( (float) $l['tax'] ? array( 'total' => array( $rate => $l['tax'] ) ) : array() );
						break;
					default:
						$item = new WC_Order_Item_Coupon();
						$item->set_code( $l['code'] );
						$item->set_discount( $l['discount'] );
						$item->set_discount_tax( 0 );
				}
				$o->add_item( $item );
			}
		}

		/**
		 * The tax rate the order's lines are taxed under: the order's own tax line, a store rate for the order's
		 * country, else 0 (the amounts of the file, under the store's word for tax).
		 *
		 * @param WC_Order $o Order.
		 * @return int
		 */
		private function rate_id( $o ) {
			foreach ( $o->get_items( 'tax' ) as $t ) {
				return (int) $t->get_rate_id();
			}
			return 0;
		}

		/**
		 * The shipping method ID for a method name ("Flat rate" is flat_rate); empty when the store has no such method.
		 *
		 * @param string $title Method name.
		 * @return string
		 */
		private static function shipping_method_id( $title ) {
			$n = strtolower( trim( (string) $title ) );
			foreach ( WC()->shipping()->get_shipping_methods() as $id => $method ) {
				if ( strtolower( (string) $id ) === $n || strtolower( wp_strip_all_tags( (string) $method->get_method_title() ) ) === $n ) {
					return (string) $id;
				}
			}
			return '';
		}

		/**
		 * Totals from the order's lines as they are: discount, shipping, taxes and the total; one tax line holds the
		 * taxes of the file.
		 *
		 * @param WC_Order $o Order.
		 */
		private function write_totals( $o ) {
			$rate     = $this->rate_id( $o );
			$label    = '';
			$code     = '';
			$compound = false;
			foreach ( $o->get_items( 'tax' ) as $item_id => $t ) {
				$label    = $t->get_label( 'edit' );
				$code     = $t->get_rate_code( 'edit' );
				$compound = $t->get_compound( 'edit' );
				$o->remove_item( $item_id );
			}
			$items    = 0.0;
			$cart_tax = 0.0;
			$discount = 0.0;
			foreach ( $o->get_items( array( 'line_item', 'fee' ) ) as $item ) {
				$items    += (float) $item->get_total();
				$cart_tax += (float) $item->get_total_tax();
				if ( $item->is_type( 'line_item' ) ) {
					$discount += max( 0, (float) $item->get_subtotal() - (float) $item->get_total() );
				}
			}
			$shipping     = 0.0;
			$shipping_tax = 0.0;
			foreach ( $o->get_items( 'shipping' ) as $item ) {
				$shipping     += (float) $item->get_total();
				$shipping_tax += (float) $item->get_total_tax();
			}
			$coupons = $o->get_items( 'coupon' );
			if ( $coupons ) {
				$discount = 0.0;
				foreach ( $coupons as $item ) {
					$discount += (float) $item->get_discount();
				}
			}
			if ( $cart_tax || $shipping_tax ) {
				$t = new WC_Order_Item_Tax();
				$t->set_rate_id( $rate );
				$t->set_label( '' !== $label ? $label : WC()->countries->tax_or_vat() );
				$t->set_rate_code( '' !== $code ? $code : strtoupper( sanitize_title( WC()->countries->tax_or_vat() ) ) . '-1' );
				$t->set_compound( $compound );
				$t->set_tax_total( $cart_tax );
				$t->set_shipping_tax_total( $shipping_tax );
				$o->add_item( $t );
			}
			$o->set_discount_total( $discount );
			$o->set_discount_tax( 0 );
			$o->set_shipping_total( $shipping );
			$o->set_shipping_tax( $shipping_tax );
			$o->set_cart_tax( $cart_tax );
			$o->set_total( round( $items + $cart_tax + $shipping + $shipping_tax, wc_get_price_decimals() ) );
		}

		/**
		 * Adds refunds as records only: no payment refund, no restock, no email, no status change.
		 *
		 * @param WC_Order $o     Order.
		 * @param array    $lines Refund lines.
		 */
		private function add_refunds( $o, $lines ) {
			foreach ( $lines as $l ) {
				$r = new WC_Order_Refund();
				$r->set_parent_id( $o->get_id() );
				$r->set_currency( $o->get_currency() );
				$r->set_prices_include_tax( $o->get_prices_include_tax() );
				$r->set_amount( $l['amount'] );
				$r->set_total( -1 * (float) $l['amount'] );
				$r->set_reason( (string) $l['reason'] );
				$r->set_refunded_by( get_current_user_id() );
				$r->set_refunded_payment( false );
				$date = '' !== (string) $l['date'] ? $l['date'] : $o->get_date_created( 'edit' );
				if ( $date ) {
					$r->set_date_created( $date );
				}
				$r->save();
			}
		}

		/**
		 * Adds notes with their dates, without the email a note to the customer sends.
		 *
		 * @param WC_Order $o     Order.
		 * @param array    $lines Note lines.
		 */
		private function add_notes( $o, $lines ) {
			$host = wp_parse_url( home_url(), PHP_URL_HOST );
			foreach ( $lines as $l ) {
				$local = '' !== (string) $l['date'] ? gmdate( 'Y-m-d H:i:s', strtotime( (string) $l['date'] ) ) : current_time( 'mysql' );
				$data  = array(
					'comment_post_ID'      => $o->get_id(),
					'comment_author'       => 'WooCommerce',
					'comment_author_email' => 'woocommerce@' . ( $host ? str_replace( 'www.', '', $host ) : 'noreply.com' ),
					'comment_author_url'   => '',
					'comment_content'      => (string) $l['content'],
					'comment_agent'        => 'WooCommerce',
					'comment_type'         => 'order_note',
					'comment_parent'       => 0,
					'comment_approved'     => 1,
					'comment_date'         => $local,
					'comment_date_gmt'     => get_gmt_from_date( $local ),
				);
				$cid   = wp_insert_comment( $data );
				if ( $cid && ! empty( $l['customer'] ) ) {
					add_comment_meta( $cid, 'is_customer_note', 1 );
				}
			}
		}

		/**
		 * Orders to export: every order that is not in the trash or a checkout draft, oldest first (filters: status,
		 * order date from and to).
		 *
		 * @param array $args status (without "wc-"), date_from, date_to (Y-m-d).
		 * @return int[]
		 */
		public function record_ids( $args = array() ) {
			$statuses = array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) );
			if ( ! empty( $args['status'] ) ) {
				$want     = array_map(
					function ( $s ) {
						return 'wc-' . preg_replace( '/^wc-/', '', $s );
					},
					(array) $args['status']
				);
				$statuses = array_values( array_intersect( $statuses, $want ) );
			}
			if ( ! $statuses ) {
				return array();
			}
			$query = array(
				'type'    => static::order_type(),
				'status'  => $statuses,
				'limit'   => -1,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'ids',
			);
			if ( ! empty( $args['date_from'] ) || ! empty( $args['date_to'] ) ) {
				$from                  = ! empty( $args['date_from'] ) ? strtotime( get_gmt_from_date( $args['date_from'] . ' 00:00:00' ) . ' UTC' ) : 0;
				$to                    = ! empty( $args['date_to'] ) ? strtotime( get_gmt_from_date( $args['date_to'] . ' 23:59:59' ) . ' UTC' ) : time() + DAY_IN_SECONDS;
				$query['date_created'] = $from . '...' . $to;
			}
			return array_map( 'intval', wc_get_orders( $query ) );
		}

		/**
		 * An order to export, or null.
		 *
		 * @param int $id Id.
		 */
		public function record( $id ) {
			return static::order( (int) $id );
		}

		/**
		 * The unit price is not exported (the line totals are exact).
		 *
		 * @return array
		 */
		public function export_skip() {
			return array( 'item_price' );
		}

		/**
		 * Fee, coupon, refund and note columns are left out when no exported order has one.
		 *
		 * @return array
		 */
		public function export_optional() {
			$out = array();
			foreach ( array( 'fee_name', 'coupon_code', 'refund_amount', 'note' ) as $kind ) {
				$out[] = array_keys( self::LINES[ $kind ] );
			}
			return $out;
		}

		/**
		 * An order as rows: the first row has the order and its first line of each kind, the next rows the order
		 * number and ID and the next lines.
		 *
		 * @param WC_Order $o    Order.
		 * @param array    $keys Columns.
		 * @return array
		 */
		public function export_rows( $o, $keys ) {
			$lines = array();
			$most  = 1;
			foreach ( self::LINES as $kind => $parts ) {
				$lines[ $kind ] = array_intersect( array_keys( $parts ), $keys ) ? $this->lines_of( $o, $kind ) : array();
				$most           = max( $most, count( $lines[ $kind ] ) );
			}
			$part_of = array();
			foreach ( self::LINES as $kind => $parts ) {
				foreach ( $parts as $field => $part ) {
					$part_of[ $field ] = array( $kind, $part );
				}
			}
			$rows = array();
			for ( $i = 0; $i < $most; $i++ ) {
				$row = array();
				foreach ( $keys as $key ) {
					if ( isset( $part_of[ $key ] ) ) {
						list( $kind, $part ) = $part_of[ $key ];
						$l                   = isset( $lines[ $kind ][ $i ] ) ? $lines[ $kind ][ $i ] : null;
						$row[]               = $l && isset( $l[ $part ] ) ? self::format( $l[ $part ] ) : '';
					} elseif ( 0 === $i || in_array( $key, array( 'number', 'id' ), true ) ) {
						$row[] = (string) $this->export_value( $o, $key );
					} else {
						$row[] = '';
					}
				}
				$rows[] = $row;
			}
			return $rows;
		}
	}

endif;
