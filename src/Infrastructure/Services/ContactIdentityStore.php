<?php
/**
 * Contact identity storage.
 *
 * @package Leat
 */

namespace Leat\Infrastructure\Services;

use Leat\Settings;

/**
 * Stores Leat contact identity for a WordPress user on the current subsite.
 */
class ContactIdentityStore {

	/**
	 * User meta holding a hash of the address nobody has proven yet.
	 */
	public const UNPROVEN_META = 'leat_email_unproven';

	/**
	 * User meta asking for the account to be linked to its contact once the address is proven.
	 */
	public const JOIN_ON_PROOF_META = 'leat_join_on_email_proof';

	/**
	 * User option (per subsite): unix time the user last became a member here. Recorded from 5.7.0 on;
	 * analytics fall back to the registration date for members who joined before it was.
	 */
	public const JOINED_AT_OPTION = 'leat_joined_at';

	/**
	 * Site option controlling whether legacy global UUIDs may be inherited.
	 */
	private const LEGACY_ELIGIBILITY_OPTION = 'leat_contact_identity_legacy_eligible';

	/**
	 * API key option.
	 */
	private const API_KEY_OPTION = 'leat_api_key';

	/**
	 * API key option from before the rename to Leat.
	 */
	private const LEGACY_API_KEY_OPTION = 'piggy_api_key';

	/**
	 * Plugin settings, used to read the configured API key.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Store a cached contact UUID for the current subsite.
	 *
	 * @param int    $user_id User ID.
	 * @param string $uuid    Leat contact UUID.
	 * @return bool
	 */
	public function set_cached_uuid( int $user_id, string $uuid ): bool {
		$was_member = null !== $this->get_cached_uuid( $user_id );
		$result     = update_user_option( $user_id, 'leat_uuid', $uuid, false );

		if ( false !== $result ) {
			if ( ! $was_member && '' !== trim( $uuid ) ) {
				// Loyalty analytics date new members and member orders from this moment.
				update_user_option( $user_id, self::JOINED_AT_OPTION, (string) time(), false );
			}

			return true;
		}

		return metadata_exists( 'user', $user_id, $this->get_meta_key() )
			&& (string) get_user_option( 'leat_uuid', $user_id ) === $uuid;
	}

	/**
	 * Get the cached contact UUID for the current subsite.
	 *
	 * @param int $user_id User ID.
	 * @return string|null
	 */
	public function get_cached_uuid( int $user_id ): ?string {
		if ( metadata_exists( 'user', $user_id, $this->get_meta_key() ) ) {
			$uuid = trim( (string) get_user_option( 'leat_uuid', $user_id ) );

			return '' === $uuid ? null : $uuid;
		}

		if ( ! $this->is_legacy_eligible() ) {
			return null;
		}

		// Read through to the legacy key without copying it. Copying here made a
		// plain read mutate the database — a write on every admin list row and on
		// front-end block renders. The repository writes the scoped key once Leat
		// has verified the UUID.
		$legacy_uuid = trim( (string) get_user_meta( $user_id, 'leat_uuid', true ) );

		return '' === $legacy_uuid ? null : $legacy_uuid;
	}

	/**
	 * Whether a WordPress user is enrolled on the current subsite.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function is_user_enrolled( int $user_id ): bool {
		return 0 < $user_id && null !== $this->get_cached_uuid( $user_id );
	}

	/**
	 * User meta that marks an address as not yet proven.
	 *
	 * Meant for the `meta_input` of `wp_insert_user()`, which writes it before
	 * `user_register` fires, so the sign-up hooks already see the marker.
	 *
	 * @param string $email         The address that is not proven.
	 * @param bool   $join_on_proof Whether to link the account to its contact once the address is proven.
	 * @return array<string,string>
	 */
	public static function unproven_meta( string $email, bool $join_on_proof = false ): array {
		$meta = array( self::UNPROVEN_META => hash( 'sha256', strtolower( trim( $email ) ) ) );

		if ( $join_on_proof ) {
			$meta[ self::JOIN_ON_PROOF_META ] = '1';
		}

		return $meta;
	}

	/**
	 * Mark an account's address as not proven.
	 *
	 * Until it is proven, the address is not used to find a Leat contact for the
	 * account, because anyone can type an address they do not own. The marker is
	 * bound to the address, so a later change to another address does not inherit it.
	 *
	 * @param int    $user_id       User ID.
	 * @param string $email         The address that is not proven.
	 * @param bool   $join_on_proof Whether to link the account to its contact once the address is proven.
	 * @return void
	 */
	public function mark_email_unproven( int $user_id, string $email, bool $join_on_proof = false ): void {
		delete_user_meta( $user_id, self::JOIN_ON_PROOF_META );

		foreach ( self::unproven_meta( $email, $join_on_proof ) as $key => $value ) {
			update_user_meta( $user_id, $key, $value );
		}
	}

	/**
	 * Whether the account's current address is marked as not proven.
	 *
	 * Accounts that predate the marker have none, so they keep resolving as before.
	 *
	 * @param int    $user_id User ID.
	 * @param string $email   The account's current address.
	 * @return bool
	 */
	public function is_email_unproven( int $user_id, string $email ): bool {
		if ( $user_id <= 0 || '' === trim( $email ) ) {
			return false;
		}

		$marked = (string) get_user_meta( $user_id, self::UNPROVEN_META, true );

		return '' !== $marked && hash_equals( $marked, hash( 'sha256', strtolower( trim( $email ) ) ) );
	}

	/**
	 * Mark an account's address as unproven when its owner has just typed a new one.
	 *
	 * Hooked to `profile_update`. WooCommerce's account form and the WordPress profile
	 * save a new address without asking the mailbox, so the address says nothing about
	 * who is behind it. Changes made by someone else (an administrator, an import) and
	 * the confirmation link WordPress itself mails to the new address are trusted.
	 *
	 * @param int      $user_id       User ID.
	 * @param \WP_User $old_user_data The user before the update.
	 * @return void
	 */
	public function on_profile_update( $user_id, $old_user_data = null ): void {
		$user_id = (int) $user_id;
		$user    = get_userdata( $user_id );

		if ( ! $user || ! is_object( $old_user_data ) || ! isset( $old_user_data->user_email ) ) {
			return;
		}

		$new_email = strtolower( trim( (string) $user->user_email ) );
		$old_email = strtolower( trim( (string) $old_user_data->user_email ) );

		if ( '' === $new_email || $new_email === $old_email ) {
			return;
		}

		if ( get_current_user_id() !== $user_id || isset( $_GET['newuseremail'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells core's own mailed confirmation link apart; nothing is read from it.
			return;
		}

		$this->mark_email_unproven( $user_id, (string) $user->user_email );
	}

	/**
	 * Lift the marker once the owner has reset the password.
	 *
	 * A reset link goes to the account's address, so completing one shows the
	 * owner can read that mailbox. Announces it so an account that signed up for an
	 * address that already was a contact can now be linked to it.
	 *
	 * Hooked to `after_password_reset` and `woocommerce_customer_reset_password`.
	 *
	 * @param \WP_User|mixed $user The user whose password was reset.
	 * @return void
	 */
	public function on_password_reset( $user ): void {
		if ( ! is_object( $user ) || empty( $user->ID ) ) {
			return;
		}

		$user_id = (int) $user->ID;

		if ( '' === (string) get_user_meta( $user_id, self::UNPROVEN_META, true ) ) {
			return;
		}

		$join = '' !== (string) get_user_meta( $user_id, self::JOIN_ON_PROOF_META, true );

		delete_user_meta( $user_id, self::UNPROVEN_META );
		delete_user_meta( $user_id, self::JOIN_ON_PROOF_META );

		/**
		 * Fires when the owner of an account has shown they can read its mailbox.
		 *
		 * @param int  $user_id User ID.
		 * @param bool $join    Whether the account asked to be linked to its contact.
		 */
		do_action( 'leat_email_proven', $user_id, $join );
	}

	/**
	 * Get the physical user-meta key used by WordPress for this subsite.
	 *
	 * @return string
	 */
	public function get_meta_key(): string {
		global $wpdb;

		return $wpdb->get_blog_prefix( get_current_blog_id() ) . 'leat_uuid';
	}

	/**
	 * Register hooks.
	 *
	 * Bound to the option itself rather than to the settings REST handler, so
	 * that any future route into a connected state (CLI, importer, onboarding)
	 * is covered structurally instead of relying on each caller remembering.
	 *
	 * @return void
	 */
	public function init(): void {
		foreach ( array( self::API_KEY_OPTION, self::LEGACY_API_KEY_OPTION ) as $option ) {
			add_action( 'add_option_' . $option, array( $this, 'on_api_key_added' ), 10, 2 );
			add_action( 'update_option_' . $option, array( $this, 'on_api_key_updated' ), 10, 3 );
		}

		// The generic hook runs before WordPress deletes the row. Dynamic
		// delete_option_{$option} hooks run afterwards, when the old value can no
		// longer prove that this site was previously connected.
		add_action( 'delete_option', array( $this, 'on_api_key_deleted' ) );

		// An address is only trusted to find a contact once its owner has shown they
		// can read the mailbox, so an edit of it by the customer is not, and a
		// completed password reset is.
		add_action( 'profile_update', array( $this, 'on_profile_update' ), 10, 2 );
		add_action( 'after_password_reset', array( $this, 'on_password_reset' ) );
		add_action( 'woocommerce_customer_reset_password', array( $this, 'on_password_reset' ) );
	}

	/**
	 * Handle a first-time API key write.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Stored value.
	 * @return void
	 */
	public function on_api_key_added( $option, $value ): void {
		if ( ! empty( $value ) ) {
			$this->mark_new_connection( (string) $option );
		}
	}

	/**
	 * Handle an API key change, acting only on the disconnected -> connected edge.
	 *
	 * @param mixed  $old_value Previous value.
	 * @param mixed  $value     New value.
	 * @param string $option    Option name.
	 * @return void
	 */
	public function on_api_key_updated( $old_value, $value, $option ): void {
		if ( empty( $old_value ) && ! empty( $value ) ) {
			$this->mark_new_connection( (string) $option );
			return;
		}

		// Seeing a non-empty key become empty proves this is an existing
		// connection, not a brand-new subsite. Preserve that fact before a later
		// reconnect has to decide whether global legacy identities are its own.
		if ( ! empty( $old_value ) && empty( $value ) ) {
			$this->mark_legacy_eligible();
		}
	}

	/**
	 * Preserve existing-site status before an API key option is deleted.
	 *
	 * @param string $option Option name.
	 * @return void
	 */
	public function on_api_key_deleted( $option ): void {
		$option = (string) $option;
		if ( in_array( $option, array( self::API_KEY_OPTION, self::LEGACY_API_KEY_OPTION ), true ) && ! empty( get_option( $option, null ) ) ) {
			$this->mark_legacy_eligible();
		}
	}

	/**
	 * Decide, once, whether a site connecting now may inherit network-global UUIDs.
	 *
	 * @param string $connecting_option API key option currently being connected.
	 * @return void
	 */
	public function mark_new_connection( string $connecting_option = self::API_KEY_OPTION ): void {
		if ( null !== get_option( self::LEGACY_ELIGIBILITY_OPTION, null ) ) {
			return;
		}

		// An established subsite already owns identities under its own scoped
		// key. Freezing an answer for it would be guesswork, so leave it to the
		// live check.
		if ( $this->has_identity_rows( $this->get_meta_key() ) ) {
			return;
		}

		// Existing connections retain a site-local Business Profile/Shop choice.
		// That is durable evidence that an empty -> non-empty key transition is a
		// reconnect, not the first connection of a new subsite. A legacy Piggy key
		// is equivalent evidence when the site is migrating to a Leat key, but the
		// key currently being added must not count as its own history.
		$shop_uuid             = trim( (string) get_option( 'leat_shop_uuid', '' ) );
		$business_profile_uuid = trim( (string) get_option( 'leat_business_profile_uuid', '' ) );
		$legacy_api_key        = self::LEGACY_API_KEY_OPTION !== $connecting_option
			? trim( (string) get_option( self::LEGACY_API_KEY_OPTION, '' ) )
			: '';

		if ( '' !== $shop_uuid || '' !== $business_profile_uuid || '' !== $legacy_api_key ) {
			$this->mark_legacy_eligible();
			return;
		}

		// A single site is the unambiguous owner of the network-global key, so a
		// reconnect (key cleared and re-entered) must not strand its members.
		if ( ! is_multisite() && $this->has_identity_rows( 'leat_uuid' ) ) {
			$this->mark_legacy_eligible();
			return;
		}

		// A genuinely new site — or any new subsite on a network — never inherits.
		update_option( self::LEGACY_ELIGIBILITY_OPTION, 'no' );
	}

	/**
	 * Preserve legacy identity inheritance for a proven existing connection.
	 *
	 * @return void
	 */
	private function mark_legacy_eligible(): void {
		if ( null === get_option( self::LEGACY_ELIGIBILITY_OPTION, null ) ) {
			update_option( self::LEGACY_ELIGIBILITY_OPTION, 'yes' );
		}
	}

	/**
	 * Store an explicit empty value after an authoritative not-found response.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function mark_not_found( int $user_id ): bool {
		return $this->set_cached_uuid( $user_id, '' );
	}

	/**
	 * Build the user-meta query for members enrolled on the current subsite.
	 *
	 * @return array
	 */
	public function get_enrolled_meta_query(): array {
		$scoped_clause = array(
			'key'     => $this->get_meta_key(),
			'value'   => '',
			'compare' => '!=',
		);

		if ( ! $this->is_legacy_eligible() ) {
			return array( $scoped_clause );
		}

		return array(
			'relation' => 'OR',
			$scoped_clause,
			array(
				'relation' => 'AND',
				array(
					'key'     => $this->get_meta_key(),
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => 'leat_uuid',
					'value'   => '',
					'compare' => '!=',
				),
			),
		);
	}

	/**
	 * Determine whether this already-configured site may inherit global UUIDs.
	 *
	 * @return bool
	 */
	private function is_legacy_eligible(): bool {
		$eligibility = get_option( self::LEGACY_ELIGIBILITY_OPTION, null );
		if ( null !== $eligibility ) {
			return 'yes' === $eligibility;
		}

		// Unstamped sites are answered live and this MUST NOT persist. Persisting
		// it froze whatever happened to be true at the first read: a site read
		// while temporarily disconnected (key rotation, staging clone, onboarding)
		// latched "not eligible" permanently, stranding every legacy member with
		// no code path or admin control able to undo it.
		$stored_api_key = trim( (string) get_option( self::API_KEY_OPTION, '' ) );
		if ( '' === $stored_api_key ) {
			$stored_api_key = trim( (string) get_option( self::LEGACY_API_KEY_OPTION, '' ) );
		}

		if ( '' !== $stored_api_key ) {
			return true;
		}

		// A key defined in wp-config.php leaves no option row to stamp a connection
		// from, and on a network it applies to every subsite, including brand-new
		// ones that must not inherit global UUIDs. Only a single site, the
		// unambiguous owner of the global key, counts it as proof of a connection.
		return ! is_multisite() && $this->settings->is_api_key_from_constant();
	}

	/**
	 * Whether any user carries a non-empty value under the given meta key.
	 *
	 * Only used on the rare connect transition, never on a read path.
	 *
	 * @param string $meta_key Physical user-meta key.
	 * @return bool
	 */
	private function has_identity_rows( string $meta_key ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off probe on the connect transition; no cache to invalidate.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT umeta_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value != '' LIMIT 1",
				$meta_key
			)
		);

		return null !== $found;
	}
}
