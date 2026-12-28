<?php
/**
 * Store Migration for WooCommerce - Customers processor.
 *
 * Customers through WC_Customer: account, billing and shipping fields (always offered). Existing customers are found by
 * email, ID or username. A password cell that holds a WordPress password hash (exported from another WordPress store) is
 * stored as it is, so the customer keeps the old password; plain text is hashed. New accounts get the role customer; a
 * role cell may list several roles, only roles the importing user may give. Only accounts the importing user may edit
 * are changed. No account email (new account, password or email changed) is sent unless the import asks for it (option
 * emails). The export writes the same columns; password hashes only when asked (moving to another store).
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_PROCM_Processor_Customers' ) ) :

	class WPFactory_WC_PROCM_Processor_Customers extends WPFactory_WC_PROCM_Processor {

		/**
		 * Data type key.
		 *
		 * @var string
		 */
		public $kind = 'customers';

		/**
		 * Send account emails (set by the engine from the import options).
		 *
		 * @var bool
		 */
		public $emails = false;

		/**
		 * Export password hashes (records() option passwords).
		 *
		 * @var bool
		 */
		private $with_passwords = false;

		/**
		 * Address fields, without the billing_ or shipping_ prefix.
		 */
		const ADDRESS = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' );

		/**
		 * Fields.
		 */
		public function fields() {
			$f = array(
				'id'           => array( 'label' => __( 'ID', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'int' ),
				'email'        => array( 'label' => __( 'Email', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'email' ),
				'username'     => array( 'label' => __( 'Username', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'password'     => array( 'label' => __( 'Password or password hash', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'password' ),
				'first_name'   => array( 'label' => __( 'First name', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'last_name'    => array( 'label' => __( 'Last name', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'display_name' => array( 'label' => __( 'Display name', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'text' ),
				'role'         => array( 'label' => __( 'Role', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'list' ),
				'date_created' => array( 'label' => __( 'Registered', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'date' ),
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
			}
			$f['billing_email'] = array( 'label' => __( 'Billing email', 'store-migration-products-orders-import-export-with-excel' ), 'type' => 'email' );
			return $this->extend( $f );
		}

		/**
		 * Match keys.
		 */
		public function match_keys() {
			return array(
				'email'    => __( 'Email', 'store-migration-products-orders-import-export-with-excel' ),
				'id'       => __( 'ID', 'store-migration-products-orders-import-export-with-excel' ),
				'username' => __( 'Username', 'store-migration-products-orders-import-export-with-excel' ),
			);
		}

		/**
		 * A new customer needs an email address.
		 */
		public function required_for_new( $values = array() ) {
			return array( 'email' => __( 'Email', 'store-migration-products-orders-import-export-with-excel' ) );
		}

		/**
		 * Other column names: our exports (3.0 and earlier), WordPress user exports and other shops.
		 *
		 * @return array
		 */
		public function synonyms() {
			return array(
				'id'           => array( 'user id' ),
				'email'        => array( 'e mail', 'email address', 'user email', 'mail', 'customer email' ),
				'username'     => array( 'user name', 'login', 'user login', 'login name' ),
				'password'     => array( 'user pass', 'pass', 'password hash', 'user password' ),
				'first_name'   => array( 'firstname', 'given name', 'forename' ),
				'last_name'    => array( 'lastname', 'surname', 'family name' ),
				'display_name' => array( 'full name', 'public name' ),
				'role'         => array( 'roles', 'user role', 'user roles' ),
				'date_created' => array( 'date registered', 'user registered', 'registration date', 'created', 'created at', 'customer since' ),
			);
		}

		/**
		 * Columns of our earlier customer exports that this import does not take.
		 *
		 * @return array
		 */
		public function not_imported() {
			return array( 'user url', 'nickname', 'description', 'infinite scrolling', 'woocommerce load saved cart after login' );
		}

		/**
		 * Existing user.
		 *
		 * @param string $key   Match key.
		 * @param mixed  $value Value.
		 */
		protected function find_by( $key, $value ) {
			if ( 'id' === $key ) {
				return get_userdata( (int) $value ) ? (int) $value : 0;
			}
			$u = get_user_by( 'username' === $key ? 'login' : 'email', (string) $value );
			return $u ? (int) $u->ID : 0;
		}

		/**
		 * Customer object.
		 *
		 * @param int $id Id.
		 */
		protected function load( $id ) {
			try {
				return new WC_Customer( $id );
			} catch ( \Exception $e ) {
				return null;
			}
		}

		/**
		 * New customer.
		 *
		 * @param array $values Values.
		 */
		protected function blank( $values ) {
			$c = new WC_Customer();
			$c->set_role( 'customer' );
			return $c;
		}

		/**
		 * Customer name for messages.
		 *
		 * @param WC_Customer $c Customer.
		 */
		protected function label( $c ) {
			return $c->get_email();
		}

		/**
		 * Current value.
		 *
		 * @param WC_Customer $c     Customer.
		 * @param string      $field Field.
		 */
		protected function current( $c, $field ) {
			if ( 'password' === $field ) {
				$u = $c->get_id() ? get_userdata( $c->get_id() ) : null;
				return $u ? (string) $u->user_pass : null; // Compared only, never shown (mask()).
			}
			if ( 'id' === $field ) {
				return $c->get_id();
			}
			if ( 'date_created' === $field ) {
				$dt = $c->get_date_created( 'edit' );
				return $dt ? $dt->date( 'Y-m-d H:i:s' ) : '';
			}
			if ( 'role' === $field ) {
				$u = $c->get_id() ? get_userdata( $c->get_id() ) : null;
				return $u ? array_values( (array) $u->roles ) : array();
			}
			$getter = 'get_' . $field;
			return is_callable( array( $c, $getter ) ) ? $c->$getter( 'edit' ) : '';
		}

		/**
		 * A password is unchanged when the cell is the stored hash, or the password that hash checks.
		 *
		 * @param mixed $old   Current value (the stored hash for a password).
		 * @param mixed $new   New value.
		 * @param array $field Field definition.
		 */
		protected function same( $old, $new, $field ) {
			if ( 'password' !== $field['type'] ) {
				return parent::same( $old, $new, $field );
			}
			if ( null === $new ) {
				return true; // An empty password cell never clears a password.
			}
			if ( ! is_string( $old ) || '' === $old ) {
				return false;
			}
			return self::is_hash( (string) $new ) ? hash_equals( $old, (string) $new ) : wp_check_password( (string) $new, $old );
		}

		/**
		 * Reads a cell; the role must exist.
		 *
		 * @param string $key   Field key.
		 * @param mixed  $raw   Cell.
		 * @param array  $field Field definition.
		 */
		protected function parse( $key, $raw, $field ) {
			if ( 'role' === $key ) {
				$allowed = self::assignable_roles();
				$out     = array();
				foreach ( self::split( is_scalar( $raw ) ? (string) $raw : '' ) as $name ) {
					$role = self::role_key( $name );
					if ( '' === $role ) {
						/* translators: %s: role */
						return new WP_Error( 'smx_role', sprintf( __( 'no role "%s" on this site', 'store-migration-products-orders-import-export-with-excel' ), $name ) );
					}
					if ( ! isset( $allowed[ $role ] ) ) {
						/* translators: %s: role */
						return new WP_Error( 'smx_role', sprintf( __( 'you cannot give the role "%s"', 'store-migration-products-orders-import-export-with-excel' ), $name ) );
					}
					$out[] = $role;
				}
				return array_values( array_unique( $out ) );
			}
			if ( 'username' === $key ) {
				return sanitize_user( (string) $raw, true );
			}
			return parent::parse( $key, $raw, $field );
		}

		/**
		 * Sets a field.
		 *
		 * @param WC_Customer $c     Customer.
		 * @param string      $field Field.
		 * @param mixed       $value Value or null to clear.
		 */
		protected function assign( $c, $field, $value ) {
			if ( in_array( $field, array( 'id', 'password' ), true ) ) {
				return; // The id finds the customer; the password is written when saving.
			}
			if ( 'username' === $field ) {
				if ( ! $c->get_id() && null !== $value ) {
					$c->set_username( $value ); // A username cannot change once the account exists.
				}
				return;
			}
			if ( 'role' === $field ) {
				$c->set_role( null === $value || ! $value ? 'customer' : reset( $value ) ); // All roles are set after saving.
				return;
			}
			$setter = 'set_' . $field;
			if ( is_callable( array( $c, $setter ) ) ) {
				$c->$setter( null === $value ? '' : $value );
			}
		}

		/**
		 * Saves the customer; a WordPress password hash is stored as it is.
		 *
		 * @param WC_Customer $c      Customer.
		 * @param array       $values Values.
		 */
		protected function save( $c, $values ) {
			global $wpdb;
			$password = isset( $values['password'] ) ? (string) $values['password'] : '';
			$hash     = self::is_hash( $password );
			if ( '' !== $password && ! $hash ) {
				$c->set_password( $password );
			}
			if ( ! $c->get_id() && '' === $c->get_username( 'edit' ) ) {
				$c->set_username( function_exists( 'wc_create_new_customer_username' ) ? wc_create_new_customer_username( $c->get_email() ) : sanitize_user( current( explode( '@', $c->get_email() ) ), true ) );
			}
			// Asked again right before anything is saved: the account, and every role it would get.
			if ( $c->get_id() && ! current_user_can( 'edit_user', $c->get_id() ) ) {
				/* translators: %s: email address */
				return new WP_Error( 'smx_customer', sprintf( __( 'You are not allowed to change the account %s.', 'store-migration-products-orders-import-export-with-excel' ), $c->get_email() ) );
			}
			foreach ( isset( $values['role'] ) ? (array) $values['role'] : array() as $role ) {
				if ( ! self::may_give( $role ) ) {
					/* translators: %s: role */
					return new WP_Error( 'smx_role', sprintf( __( 'you cannot give the role "%s"', 'store-migration-products-orders-import-export-with-excel' ), $role ) );
				}
			}
			$quiet = array( 'woocommerce_email_enabled_customer_new_account', 'send_password_change_email', 'send_email_change_email' );
			if ( ! $this->emails ) {
				foreach ( $quiet as $hook ) {
					add_filter( $hook, '__return_false', 999 );
				}
			}
			try {
				$id = $c->save();
				if ( $id ) {
					// WooCommerce saves the role and the registration date of a new account only: set them here.
					$roles = isset( $values['role'] ) ? $values['role'] : ( array_key_exists( 'role', $values ) ? array( 'customer' ) : null );
					if ( is_array( $roles ) && $roles ) {
						$u = new WP_User( $id );
						$u->set_role( reset( $roles ) );
						foreach ( array_slice( $roles, 1 ) as $role ) {
							$u->add_role( $role );
						}
					}
					if ( ! empty( $values['date_created'] ) ) {
						$local = is_numeric( $values['date_created'] ) ? gmdate( 'Y-m-d H:i:s', (int) $values['date_created'] ) : gmdate( 'Y-m-d H:i:s', strtotime( (string) $values['date_created'] ) );
						wp_update_user(
							array(
								'ID'              => $id,
								'user_registered' => get_gmt_from_date( $local ),
							)
						);
					}
				}
			} finally {
				foreach ( $quiet as $hook ) {
					remove_filter( $hook, '__return_false', 999 );
				}
			}
			if ( ! $id ) {
				return new WP_Error( 'smx_customer', __( 'The customer could not be saved.', 'store-migration-products-orders-import-export-with-excel' ) );
			}
			if ( $hash ) {
				$wpdb->update( $wpdb->users, array( 'user_pass' => $password ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_user_cache( $id );
			}
			return $id;
		}

		/**
		 * Rules: a new account's username and email are free; an email change does not take another account's email.
		 *
		 * @param array            $values Values that will be written.
		 * @param WC_Customer|null $c      Existing customer or null.
		 */
		protected function check( $values, $c ) {
			$out = array(
				'errors'   => array(),
				'warnings' => array(),
			);
			if ( $c && ! current_user_can( 'edit_user', $c->get_id() ) ) {
				/* translators: %s: email address */
				$out['errors'][] = sprintf( __( 'You are not allowed to change the account %s.', 'store-migration-products-orders-import-export-with-excel' ), $c->get_email() );
			}
			if ( ! $c && ! empty( $values['username'] ) && username_exists( $values['username'] ) ) {
				/* translators: %s: username */
				$out['errors'][] = sprintf( __( 'The username %s is taken by another account.', 'store-migration-products-orders-import-export-with-excel' ), $values['username'] );
			}
			if ( ! empty( $values['email'] ) ) {
				$owner = email_exists( $values['email'] );
				if ( $owner && ( ! $c || (int) $owner !== $c->get_id() ) ) {
					/* translators: %s: email address */
					$out['errors'][] = sprintf( __( 'The email %s belongs to another account.', 'store-migration-products-orders-import-export-with-excel' ), $values['email'] );
				}
			}
			return $out;
		}

		/**
		 * Roles the importing user may give (the roles they could pick on a user's profile).
		 *
		 * @return array Role key => details.
		 */
		private static function assignable_roles() {
			if ( ! function_exists( 'get_editable_roles' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}
			$roles = (array) get_editable_roles();
			foreach ( array_keys( $roles ) as $role ) {
				if ( ! self::may_give( $role ) ) {
					unset( $roles[ $role ] );
				}
			}
			return $roles;
		}

		/**
		 * Whether the importing user may give a role. Only an administrator who may promote users can give a role that can
		 * do more than read; everyone else can give plain roles such as customer and subscriber, whatever other plugins
		 * add to the list of editable roles.
		 *
		 * @param string $role Role key.
		 * @return bool
		 */
		private static function may_give( $role ) {
			$object = get_role( $role );
			if ( ! $object ) {
				return false;
			}
			if ( current_user_can( 'manage_options' ) && current_user_can( 'promote_users' ) ) {
				return true;
			}
			return ! array_diff( array_keys( array_filter( $object->capabilities ) ), array( 'read', 'level_0' ) );
		}

		/**
		 * A role key from a cell: the key ("shop_manager") or the name ("Shop manager"); '' when unknown.
		 *
		 * @param string $name Cell part.
		 * @return string
		 */
		private static function role_key( $name ) {
			$key = sanitize_key( $name );
			if ( '' !== $key && get_role( $key ) ) {
				return $key;
			}
			foreach ( wp_roles()->get_names() as $role => $label ) {
				if ( strtolower( trim( $name ) ) === strtolower( translate_user_role( $label ) ) || strtolower( trim( $name ) ) === strtolower( $label ) ) {
					return $role;
				}
			}
			return '';
		}

		/**
		 * Customers to export: accounts with the role customer or subscriber (the role our 3.0 import gave), oldest
		 * first. Option passwords: also the password hashes, for moving the accounts to another store.
		 *
		 * @param array $args roles, passwords.
		 * @return int[]
		 */
		public function record_ids( $args = array() ) {
			$this->export_options( $args );
			return array_map(
				'intval',
				get_users(
					array(
						'role__in' => ! empty( $args['roles'] ) ? (array) $args['roles'] : array( 'customer', 'subscriber' ),
						'orderby'  => 'ID',
						'order'    => 'ASC',
						'fields'   => 'ID',
					)
				)
			);
		}

		/**
		 * Export option: password hashes.
		 *
		 * @param array $args passwords.
		 */
		public function export_options( $args ) {
			$this->with_passwords = ! empty( $args['passwords'] );
		}

		/**
		 * The password column only with the hashes.
		 *
		 * @return array
		 */
		public function export_skip() {
			return $this->with_passwords ? array() : array( 'password' );
		}

		/**
		 * A field as the export writes it; the password as its hash.
		 *
		 * @param WC_Customer $c     Customer.
		 * @param string      $field Field.
		 * @return string
		 */
		public function export_value( $c, $field ) {
			if ( 'password' === $field ) {
				$u = $this->with_passwords ? get_userdata( $c->get_id() ) : null;
				return $u ? (string) $u->user_pass : '';
			}
			return parent::export_value( $c, $field );
		}

		/**
		 * Whether a cell holds a WordPress or phpass password hash (stored as it is).
		 *
		 * @param string $s Cell.
		 */
		public static function is_hash( $s ) {
			return (bool) preg_match( '/^(\$P\$|\$H\$|\$wp\$2y\$|\$2[aby]\$\d\d\$|\$argon2(id|i)\$)[\.\/A-Za-z0-9$=,+-]{20,}$/', (string) $s );
		}
	}

endif;
