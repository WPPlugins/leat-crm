<?php
/**
 * Birthday collection and synchronization.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Logger;
use WP_Error;

/**
 * Owns the WordPress birthday field and its WooCommerce integrations.
 */
class BirthdayService {

	public const META_KEY          = 'leat_birthdate';
	public const PENDING_META_KEY  = 'leat_birthdate_reward_pending';
	public const MAX_AGE_YEARS     = 125;
	public const CHECKOUT_FIELD_ID = 'leat/birthdate';

	private const ACCOUNT_FIELD_KEY = '_wc_other/leat/birthdate';

	/**
	 * Contact repository.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepositoryInterface $contact_repository Contact repository.
	 * @param Logger                         $logger Logger.
	 * @param ContactIdentityStore           $identity_store Contact identity store.
	 */
	public function __construct( LeatContactRepositoryInterface $contact_repository, Logger $logger, ContactIdentityStore $identity_store ) {
		$this->contact_repository = $contact_repository;
		$this->logger             = $logger;
		$this->identity_store     = $identity_store;
	}

	/**
	 * Register WooCommerce field hooks.
	 */
	public function init(): void {
		// init:20, not woocommerce_init (= init:0): the label is translated once at
		// registration, and this plugin's textdomain only loads at init:10 (an early
		// __() at plugins_loaded pins the domain to NOOP translations until then), so
		// registering any earlier ships an untranslated label to the Blocks checkout.
		// See GiftcardProductService::init() for the full rationale.
		add_action( 'init', array( $this, 'register_blocks_checkout_field' ), 20 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'add_classic_checkout_field' ) );
		add_action( 'woocommerce_register_form', array( $this, 'render_registration_field' ) );
		add_filter( 'woocommerce_registration_errors', array( $this, 'validate_registration_field' ), 10, 3 );
		add_action( 'woocommerce_created_customer', array( $this, 'save_registration_field' ), 5 );
		add_filter( 'woocommerce_get_default_value_for_' . self::CHECKOUT_FIELD_ID, array( $this, 'get_account_field_default_value' ), 10, 3 );
		add_action( 'woocommerce_edit_account_form_fields', array( $this, 'reconcile_account_field' ), 5 );
		add_action( 'woocommerce_save_account_details_errors', array( $this, 'validate_account_field' ), 10, 2 );
		add_filter( 'woocommerce_form_field_args', array( $this, 'add_account_field_attributes' ), 10, 2 );
		add_action( 'woocommerce_set_additional_field_value', array( $this, 'save_blocks_checkout_field' ), 10, 4 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_blocks_checkout_script' ) );
	}

	/**
	 * Add the birthday to the classic checkout's account-only fields.
	 *
	 * WooCommerce renders this field group inside its create-account container,
	 * so the field follows the native checkbox visibility behavior.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function add_classic_checkout_field( array $fields ): array {
		if ( ! self::is_enabled() ) {
			return $fields;
		}

		$fields['account'][ self::META_KEY ] = array(
			'type'              => 'date',
			'label'             => __( 'Birthday', 'leat-crm' ),
			'required'          => false,
			'autocomplete'      => 'bday',
			'class'             => array( 'form-row-wide' ),
			'input_class'       => array( 'woocommerce-Input', 'woocommerce-Input--text', 'input-text' ),
			'custom_attributes' => array(
				'min' => self::oldest_allowed_date(),
				'max' => gmdate( 'Y-m-d' ),
			),
		);

		return $fields;
	}

	/**
	 * Register the birthday field in the Checkout Block's contact section.
	 *
	 * WooCommerce's Additional Checkout Fields API currently supports text,
	 * select, and checkbox inputs. The frontend script progressively upgrades
	 * this text field to a date input while this registration keeps validation
	 * and persistence inside WooCommerce's supported API.
	 */
	public function register_blocks_checkout_field(): void {
		if ( ! self::is_enabled() || ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		$guest_checkout_enabled = 'yes' === get_option( 'woocommerce_enable_guest_checkout', 'yes' );

		$field = array(
			'id'                => self::CHECKOUT_FIELD_ID,
			'label'             => __( 'Birthday', 'leat-crm' ),
			'optionalLabel'     => __( 'Birthday', 'leat-crm' ),
			'location'          => 'contact',
			'type'              => 'text',
			'required'          => false,
			'attributes'        => array(
				'autocomplete'             => 'bday',
				'pattern'                  => '[0-9]{4}-[0-9]{2}-[0-9]{2}',
				'title'                    => __( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' ),
				'data-leat-birthday-field' => 'true',
				'data-leat-birthday-min'   => self::oldest_allowed_date(),
				'data-leat-birthday-max'   => gmdate( 'Y-m-d' ),
				'data-leat-birthday-force' => $guest_checkout_enabled ? 'false' : 'true',
			),
			'sanitize_callback' => 'sanitize_text_field',
			'validate_callback' => array( $this, 'validate_blocks_checkout_field' ),
		);

		$logged_in_condition = array(
			'type'       => 'object',
			'properties' => array(
				'customer' => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array(
							'minimum' => 1,
						),
					),
					'required'   => array( 'id' ),
				),
			),
			'required'   => array( 'customer' ),
		);

		// When guest checkout is enabled, only show the field after the shopper
		// opts to create an account. With forced account creation there is no
		// checkbox, so the field stays visible for guests.
		if ( $guest_checkout_enabled ) {
			$field['hidden'] = array(
				'type'       => 'object',
				'properties' => array(
					'checkout' => array(
						'type'       => 'object',
						'properties' => array(
							'create_account' => array(
								'const' => false,
							),
						),
						'required'   => array( 'create_account' ),
					),
				),
				'required'   => array( 'checkout' ),
			);
		} else {
			$field['hidden'] = $logged_in_condition;
		}

		woocommerce_register_additional_checkout_field( $field );
	}

	/**
	 * Validate a birthday submitted through the Checkout Block.
	 *
	 * @param mixed $value Submitted field value.
	 * @return true|WP_Error
	 */
	public function validate_blocks_checkout_field( $value ) {
		if ( '' === $value || self::is_valid_input( $value ) ) {
			return true;
		}

		return new WP_Error(
			'invalid_birthdate',
			__( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' )
		);
	}

	/**
	 * Bridge WooCommerce's managed contact field to Leat's canonical user meta.
	 *
	 * During Store API checkout WooCommerce creates the account before copying
	 * contact fields from the order to the new customer. This hook runs during
	 * that copy, after the regular new-customer sync, so explicitly synchronize
	 * an already enrolled customer after saving the birthday locally.
	 *
	 * @param string                 $key Field key.
	 * @param mixed                  $value Field value.
	 * @param string                 $group Field group.
	 * @param \WC_Customer|\WC_Order $wc_object WooCommerce data object.
	 */
	public function save_blocks_checkout_field( $key, $value, $group, $wc_object ): void {
		if (
			self::CHECKOUT_FIELD_ID !== $key
			|| 'other' !== $group
			|| ! $wc_object instanceof \WC_Customer
			|| ! is_string( $value )
			|| ! self::is_valid_input( $value )
		) {
			return;
		}

		$user_id = (int) $wc_object->get_id();
		if ( $user_id <= 0 ) {
			return;
		}

		$saved = $this->save_local( $user_id, $value );
		if ( is_wp_error( $saved ) ) {
			$this->logger->warning( 'Birthday could not be saved during block checkout.', array( 'user_id' => $user_id ) );
			return;
		}

		if ( ! $this->sync_user( $user_id ) ) {
			$this->logger->warning( 'Birthday saved locally but could not be synchronized after block checkout.', array( 'user_id' => $user_id ) );
		}
	}

	/**
	 * Provide the canonical birthday when WooCommerce renders the account field.
	 *
	 * The Additional Checkout Fields API stores its own copy of the value in
	 * `_wc_other/*` metadata. Leat keeps `leat_birthdate` as the canonical
	 * value, so prefer it whenever it is available and only use the WooCommerce
	 * value when no canonical birthday can be found.
	 *
	 * @param mixed                  $value Existing WooCommerce field value.
	 * @param string                 $group Field group.
	 * @param \WC_Customer|\WC_Order $wc_object WooCommerce data object.
	 * @return mixed
	 */
	public function get_account_field_default_value( $value, $group, $wc_object ) {
		if ( 'other' !== $group || ! $wc_object instanceof \WC_Customer ) {
			return $value;
		}

		$user_id = (int) $wc_object->get_id();
		if ( $user_id <= 0 ) {
			return $value;
		}

		return $this->get_birthday( $user_id ) ?? $value;
	}

	/**
	 * Reconcile WooCommerce's duplicate account metadata with the canonical value.
	 */
	public function reconcile_account_field(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$user_id = (int) get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		$birthday = $this->get_birthday( $user_id );
		if ( null !== $birthday ) {
			update_user_meta( $user_id, self::ACCOUNT_FIELD_KEY, $birthday );
		}
	}

	/**
	 * Restore the date input attributes WooCommerce does not copy from the
	 * Additional Checkout Fields API to the My Account form.
	 *
	 * @param array  $args Field arguments.
	 * @param string $key Field key.
	 * @return array
	 */
	public function add_account_field_attributes( array $args, $key ): array {
		if ( self::ACCOUNT_FIELD_KEY !== $key || ! self::is_enabled() ) {
			return $args;
		}

		$min = self::oldest_allowed_date();
		$max = gmdate( 'Y-m-d' );

		$custom_attributes = isset( $args['custom_attributes'] ) && is_array( $args['custom_attributes'] )
			? $args['custom_attributes']
			: array();

		$args['type']              = 'date';
		$args['autocomplete']      = 'bday';
		$args['custom_attributes'] = array_merge(
			$custom_attributes,
			array(
				'min'                    => $min,
				'max'                    => $max,
				'data-leat-birthday-min' => $min,
				'data-leat-birthday-max' => $max,
			)
		);

		return $args;
	}

	/**
	 * Validate My Account input and prevent clearing an existing birthday.
	 *
	 * @param WP_Error        $errors Validation errors.
	 * @param \WP_User|object $user User being updated.
	 */
	public function validate_account_field( $errors, $user ): void {
		if ( ! self::is_enabled() || ! is_object( $user ) || ! isset( $user->ID ) ) {
			return;
		}

		$value    = $this->submitted_value( self::ACCOUNT_FIELD_KEY );
		$existing = $this->get_birthday( (int) $user->ID );

		if ( $existing && '' === $value ) {
			$errors->add( 'birthdate_required', __( 'Your saved birthday cannot be removed, but you can correct the date.', 'leat-crm' ) );
		} elseif ( '' !== $value && ! self::is_valid_input( $value ) ) {
			$errors->add( 'invalid_birthdate', __( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' ) );
		}
	}

	/**
	 * Load the date-input enhancement on Checkout Block and My Account pages.
	 */
	public function enqueue_blocks_checkout_script(): void {
		$is_checkout = function_exists( 'is_checkout' ) && is_checkout();
		$is_account  = function_exists( 'is_account_page' ) && is_account_page();

		if ( ! self::is_enabled() || ( ! $is_checkout && ! $is_account ) ) {
			return;
		}

		$this->enqueue_account_field_script();
	}

	/**
	 * Whether birthday fields are enabled on general customer forms.
	 *
	 * Birthday earn rules intentionally work independently of this setting.
	 */
	public static function is_enabled(): bool {
		return 'on' === get_option( 'leat_enable_birthdate', 'off' );
	}

	/**
	 * Normalize an HTML date or Leat birth_date timestamp to Y-m-d.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function normalize( $value ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$value = trim( $value );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $value, $matches ) ) {
			return null;
		}

		$year  = (int) $matches[1];
		$month = (int) $matches[2];
		$day   = (int) $matches[3];
		if ( ! checkdate( $month, $day, $year ) ) {
			return null;
		}

		return sprintf( '%04d-%02d-%02d', $year, $month, $day );
	}

	/**
	 * Validate a customer-entered birthday.
	 *
	 * @param mixed $value Submitted value.
	 */
	public static function is_valid_input( $value ): bool {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return false;
		}

		$normalized = self::normalize( $value );
		return null !== $normalized
			&& $normalized === $value
			&& $normalized >= self::oldest_allowed_date()
			&& $normalized <= gmdate( 'Y-m-d' );
	}

	/**
	 * Return the earliest birthday accepted from customer input.
	 */
	public static function oldest_allowed_date(): string {
		$today = new \DateTimeImmutable( gmdate( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		return $today->modify( '-' . self::MAX_AGE_YEARS . ' years' )->format( 'Y-m-d' );
	}

	/**
	 * Read a birthday from local meta, falling back to the formatted Leat contact.
	 *
	 * @param int        $user_id User ID.
	 * @param array|null $contact Optional already-fetched contact.
	 */
	public function get_birthday( int $user_id, ?array $contact = null ): ?string {
		$local = self::normalize( get_user_meta( $user_id, self::META_KEY, true ) );
		if ( $local ) {
			return $local;
		}

		if ( null === $contact ) {
			$contact = $this->contact_repository->get_by_wp_id( (string) $user_id, false );
		}

		return self::normalize( $contact['attributes']['birthdate'] ?? null );
	}

	/**
	 * Persist a validated birthday locally.
	 *
	 * @param int    $user_id User ID.
	 * @param string $birthdate Birthday.
	 * @return true|WP_Error
	 */
	public function save_local( int $user_id, string $birthdate ) {
		if ( ! self::is_valid_input( $birthdate ) ) {
			return new WP_Error( 'invalid_birthdate', __( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' ) );
		}

		update_user_meta( $user_id, self::META_KEY, $birthdate );

		// update_user_meta() also returns false when the value is unchanged, so
		// verify the persisted value instead of relying on its return value.
		$stored = self::normalize( get_user_meta( $user_id, self::META_KEY, true ) );
		if ( $birthdate !== $stored ) {
			return new WP_Error(
				'birthdate_save_failed',
				__( 'Your birthday could not be saved. Please try again.', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}

		return true;
	}

	/**
	 * Sync the locally stored birthday through the regular contact payload.
	 *
	 * Without a UUID from the caller this uses the subsite cache, like
	 * CustomerAttributeSync, so a checkout doesn't pay for an extra lookup.
	 *
	 * @param int    $user_id User ID.
	 * @param string $uuid    Contact UUID the caller has already resolved.
	 */
	public function sync_user( int $user_id, string $uuid = '' ): bool {
		if ( '' === $uuid ) {
			$uuid = (string) $this->identity_store->get_cached_uuid( $user_id );
		}
		if ( '' === $uuid ) {
			$contact = $this->contact_repository->get_by_wp_id( (string) $user_id, false );
			$uuid    = (string) ( $contact['uuid'] ?? '' );
		}

		if ( '' === $uuid ) {
			return false;
		}

		return $this->contact_repository->update_with_user_attributes( $uuid, $user_id );
	}

	/**
	 * Render the optional registration field.
	 */
	public function render_registration_field(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$value = $this->submitted_value();
		$this->render_field( $value );
	}

	/**
	 * Validate optional registration input.
	 *
	 * @param WP_Error $errors Registration errors.
	 * @return WP_Error
	 */
	public function validate_registration_field( $errors ): WP_Error {
		if ( ! self::is_enabled() ) {
			return $errors;
		}

		$value = $this->submitted_value();
		if ( '' !== $value && ! self::is_valid_input( $value ) ) {
			$errors->add( 'invalid_birthdate', __( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' ) );
		}

		return $errors;
	}

	/**
	 * Save optional registration input before Leat's WooCommerce customer hook.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_registration_field( $user_id ): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$value = $this->submitted_value();
		if ( '' !== $value && self::is_valid_input( $value ) ) {
			$saved = $this->save_local( (int) $user_id, $value );
			if ( is_wp_error( $saved ) ) {
				$this->logger->warning( 'Birthday could not be saved during registration.', array( 'user_id' => $user_id ) );
			}
		}
	}

	/**
	 * Render a WooCommerce-compatible date field.
	 *
	 * @param string $value Field value.
	 */
	private function render_field( string $value ): void {
		woocommerce_form_field(
			self::META_KEY,
			array(
				'type'              => 'date',
				'label'             => __( 'Birthday', 'leat-crm' ),
				'required'          => false,
				'autocomplete'      => 'bday',
				'class'             => array( 'form-row-wide' ),
				'input_class'       => array( 'woocommerce-Input', 'woocommerce-Input--text', 'input-text' ),
				'custom_attributes' => array(
					'min' => self::oldest_allowed_date(),
					'max' => gmdate( 'Y-m-d' ),
				),
			),
			$value
		);
	}

	/**
	 * Enqueue the shared account/checkout birthday field enhancement.
	 */
	private function enqueue_account_field_script(): void {
		wp_enqueue_style(
			'leat-birthday-account-field',
			LEAT_PLUGIN_URL . 'assets/css/birthday-account-field.css',
			array(),
			LEAT_VERSION
		);

		wp_enqueue_script(
			'leat-birthday-account-field',
			LEAT_PLUGIN_URL . 'assets/js/birthday-account-field.js',
			array( 'wp-data' ),
			LEAT_VERSION,
			true
		);
	}

	/**
	 * Read the birthday field from a WooCommerce form.
	 *
	 * @param string $key Field key.
	 */
	private function submitted_value( string $key = self::META_KEY ): string {
		// WooCommerce validates the parent registration/account form nonce before these hooks run.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST[ $key ] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	}
}
