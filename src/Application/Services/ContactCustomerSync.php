<?php
/**
 * WooCommerce customers from Leat contacts.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Services\WebhookManager;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Creates and updates WooCommerce customers from Leat contacts.
 *
 * Behind the "Create WooCommerce customers from Leat contacts" setting, off by
 * default. Leat's `contact_created` webhook creates a customer for the contact's
 * address, or links and updates the account that already has it; its
 * `contact_updated` webhook updates the account already linked to the contact.
 *
 * Only first and last name are copied, and only when Leat has one. Accounts that
 * can do more than shop (any role besides customer or subscriber, or able to edit
 * posts) are never linked or renamed. No password is
 * chosen for anyone, the email address of an existing account never changes, and
 * no account email is sent. Contacts this site created itself, for guest orders or
 * gift card recipients, are not made into customers: the site records the address
 * before it asks Leat for the contact and skips it when the webhook comes back.
 *
 * @package Leat\Application\Services
 */
class ContactCustomerSync {

	use LogsExceptions;

	/**
	 * Option prefix for an address this site asked Leat to create a contact for.
	 */
	private const SITE_CONTACT_PREFIX = 'leat_site_contact_';

	/**
	 * How long an address this site created a contact for is remembered.
	 *
	 * Leat sends contact_created once per contact, soon after it is made; the
	 * margin covers its retries. Older records are dropped by the daily webhook check.
	 */
	private const SITE_CONTACT_TTL = 30 * 24 * 60 * 60;

	/**
	 * Depth of the account changes this service is making.
	 *
	 * @var int
	 */
	private static $applying = 0;

	/**
	 * The logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * The contact repository.
	 *
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * The contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * The webhook manager.
	 *
	 * @var WebhookManager
	 */
	private $webhook_manager;

	/**
	 * Constructor.
	 *
	 * @param Logger                $logger             The logger.
	 * @param LeatContactRepository $contact_repository The contact repository.
	 * @param ContactIdentityStore  $identity_store     The contact identity store.
	 * @param WebhookManager        $webhook_manager    The webhook manager.
	 */
	public function __construct( Logger $logger, LeatContactRepository $contact_repository, ContactIdentityStore $identity_store, WebhookManager $webhook_manager ) {
		$this->logger             = $logger;
		$this->contact_repository = $contact_repository;
		$this->identity_store     = $identity_store;
		$this->webhook_manager    = $webhook_manager;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'leat_webhook_contact_created', array( $this, 'handle_contact_created' ) );
		add_action( 'leat_webhook_contact_updated', array( $this, 'handle_contact_updated' ) );

		add_action( 'leat_before_contact_create', array( $this, 'remember_site_contact' ) );
		add_action( 'leat_contact_create_failed', array( $this, 'forget_site_contact' ) );
		add_action( 'leat_daily_webhook_check', array( $this, 'prune_site_contacts' ) );

		// Leat only sends contact_created while the setting is on, so a change of it
		// re-registers the webhooks. Bound to the option, so every route that saves it is covered.
		add_action( 'add_option_' . WebhookManager::CONTACT_CUSTOMERS_OPTION, array( $this, 'on_setting_added' ), 10, 2 );
		add_action( 'update_option_' . WebhookManager::CONTACT_CUSTOMERS_OPTION, array( $this, 'on_setting_updated' ), 10, 2 );
	}

	/**
	 * Whether "Create WooCommerce customers from Leat contacts" is on.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		return WebhookManager::creates_customers_from_contacts();
	}

	/**
	 * Whether this service is creating or updating an account right now.
	 *
	 * The account change came from Leat, so the hooks that push account changes to
	 * Leat skip it instead of sending it straight back.
	 *
	 * @return bool
	 */
	public static function is_applying(): bool {
		return self::$applying > 0;
	}

	/**
	 * Handle Leat's `contact_created` webhook.
	 *
	 * @param mixed $payload The contact from the webhook payload.
	 * @return void
	 */
	public function handle_contact_created( $payload ): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		try {
			$contact = $this->fetch_contact( $payload );
			if ( null === $contact ) {
				return;
			}

			$uuid  = (string) $contact['uuid'];
			$email = $this->contact_email( $contact );
			if ( '' === $email ) {
				$this->logger->info( 'Skipped customer creation: the Leat contact has no valid email address', array( 'contact_uuid' => $uuid ) );
				return;
			}

			$user = get_user_by( 'email', $email );
			if ( $user instanceof \WP_User ) {
				$this->forget_site_contact( $email );
				$this->update_existing_customer( $user, $contact );
				return;
			}

			// The record stays, so a redelivery of this webhook is skipped as well.
			if ( $this->is_site_contact( $email ) ) {
				$this->logger->info( 'Skipped customer creation: this site created the Leat contact itself', array( 'contact_uuid' => $uuid ) );
				return;
			}

			$this->create_customer( $contact, $email );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error creating a WooCommerce customer from a Leat contact' );
		}
	}

	/**
	 * Handle Leat's `contact_updated` webhook for a contact already linked to an account.
	 *
	 * @param mixed $payload The contact from the webhook payload.
	 * @return void
	 */
	public function handle_contact_updated( $payload ): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		try {
			$uuid = $this->payload_uuid( $payload );
			if ( '' === $uuid ) {
				return;
			}

			$user = $this->find_linked_user( $uuid );
			if ( null === $user ) {
				return;
			}

			$contact = $this->fetch_contact( $payload );
			if ( null === $contact ) {
				return;
			}

			$this->update_existing_customer( $user, $contact );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error updating a WooCommerce customer from a Leat contact' );
		}
	}

	/**
	 * Record an address this site is about to create a Leat contact for.
	 *
	 * Only while the setting is on: Leat sends no contact_created otherwise, and a
	 * contact that already exists when the setting is turned on is never "created" again.
	 *
	 * @param mixed $email The contact email.
	 * @return void
	 */
	public function remember_site_contact( $email ): void {
		if ( ! self::is_enabled() || ! is_string( $email ) || '' === trim( $email ) ) {
			return;
		}

		update_option( $this->site_contact_option( $email ), time(), false );
	}

	/**
	 * Drop the record of an address this site created a Leat contact for.
	 *
	 * @param mixed $email The contact email.
	 * @return void
	 */
	public function forget_site_contact( $email ): void {
		if ( ! is_string( $email ) || '' === trim( $email ) ) {
			return;
		}

		delete_option( $this->site_contact_option( $email ) );
	}

	/**
	 * Re-register webhooks when the setting is first saved as on.
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The saved value.
	 * @return void
	 */
	public function on_setting_added( $option, $value ): void {
		if ( 'on' === $value ) {
			$this->webhook_manager->sync_webhooks();
		}
	}

	/**
	 * Re-register webhooks when the setting changes.
	 *
	 * @param mixed $old_value The previous value.
	 * @param mixed $value     The new value.
	 * @return void
	 */
	public function on_setting_updated( $old_value, $value ): void {
		if ( ( 'on' === $old_value ) === ( 'on' === $value ) ) {
			return;
		}

		if ( 'on' !== $value ) {
			$this->prune_site_contacts( 0 );
		}

		$this->webhook_manager->sync_webhooks();
	}

	/**
	 * Read the contact uuid from a webhook payload.
	 *
	 * @param mixed $payload The contact from the webhook payload.
	 * @return string
	 */
	private function payload_uuid( $payload ): string {
		if ( ! is_array( $payload ) || ! isset( $payload['uuid'] ) || ! is_string( $payload['uuid'] ) ) {
			return '';
		}

		return trim( $payload['uuid'] );
	}

	/**
	 * Fetch the contact a webhook is about from Leat.
	 *
	 * Only the uuid is taken from the payload; the address and names come from Leat itself.
	 *
	 * @param mixed $payload The contact from the webhook payload.
	 * @return array|null The formatted contact, or null when it cannot be read.
	 */
	private function fetch_contact( $payload ): ?array {
		$uuid = $this->payload_uuid( $payload );
		if ( '' === $uuid ) {
			$this->logger->error( 'Contact uuid missing from webhook payload' );
			return null;
		}

		$result = $this->contact_repository->get_by_uuid_status( $uuid );
		if ( 'ok' !== $result['status'] || empty( $result['contact']['uuid'] ) ) {
			$this->logger->warning(
				'Could not read the Leat contact from a webhook',
				array(
					'contact_uuid' => $uuid,
					'status'       => $result['status'],
				)
			);
			return null;
		}

		return $result['contact'];
	}

	/**
	 * The contact's address, or '' when it has no valid one.
	 *
	 * @param array $contact The formatted contact.
	 * @return string
	 */
	private function contact_email( array $contact ): string {
		$email = isset( $contact['email'] ) && is_string( $contact['email'] ) ? sanitize_email( $contact['email'] ) : '';

		return '' !== $email && is_email( $email ) ? $email : '';
	}

	/**
	 * A non-empty name field from the contact, or ''.
	 *
	 * @param array  $contact The formatted contact.
	 * @param string $key     'first_name' or 'last_name'.
	 * @return string
	 */
	private function contact_name( array $contact, string $key ): string {
		if ( ! isset( $contact[ $key ] ) || ! is_scalar( $contact[ $key ] ) ) {
			return '';
		}

		return trim( sanitize_text_field( (string) $contact[ $key ] ) );
	}

	/**
	 * Find the account linked to a Leat contact on this site.
	 *
	 * @param string $uuid The contact uuid.
	 * @return \WP_User|null
	 */
	private function find_linked_user( string $uuid ): ?\WP_User {
		// The subsite-scoped key first, then the network-wide key older versions wrote,
		// which only counts while the identity store still reads it for that account.
		foreach ( array( $this->identity_store->get_meta_key(), 'leat_uuid' ) as $meta_key ) {
			$user_ids = get_users(
				array(
					'meta_key'   => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup per contact webhook.
					'meta_value' => $uuid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one lookup per contact webhook.
					'number'     => 2,
					'fields'     => 'ID',
				)
			);

			foreach ( $user_ids as $user_id ) {
				if ( $this->identity_store->get_cached_uuid( (int) $user_id ) === $uuid ) {
					$user = get_userdata( (int) $user_id );

					return $user instanceof \WP_User ? $user : null;
				}
			}
		}

		return null;
	}

	/**
	 * Link an existing account to the contact and copy its names.
	 *
	 * @param \WP_User $user    The account.
	 * @param array    $contact The formatted contact.
	 * @return void
	 */
	private function update_existing_customer( \WP_User $user, array $contact ): void {
		$user_id = (int) $user->ID;
		$uuid    = (string) $contact['uuid'];

		// Leat contact data is unverified outside input; it never touches an account
		// that can do more than shop.
		if ( ! $this->is_plain_customer( $user ) ) {
			$this->logger->info(
				'Skipped customer update: the account is not a plain customer',
				array(
					'user_id'      => $user_id,
					'contact_uuid' => $uuid,
				)
			);
			return;
		}

		// Nobody has shown this account's owner can read the address, so the contact
		// that holds it is not theirs to be linked to or updated from.
		if ( $this->identity_store->is_email_unproven( $user_id, (string) $user->user_email ) ) {
			$this->logger->info(
				'Skipped customer update: the account email is not proven yet',
				array(
					'user_id'      => $user_id,
					'contact_uuid' => $uuid,
				)
			);
			return;
		}

		$linked_uuid = $this->identity_store->get_cached_uuid( $user_id );
		if ( null !== $linked_uuid && $linked_uuid !== $uuid ) {
			$this->logger->warning(
				'Skipped customer update: the account is linked to another Leat contact',
				array(
					'user_id'      => $user_id,
					'contact_uuid' => $uuid,
					'linked_uuid'  => $linked_uuid,
				)
			);
			return;
		}

		++self::$applying;

		try {
			if ( null === $linked_uuid ) {
				$this->identity_store->set_cached_uuid( $user_id, $uuid );
			}

			$changes = array();
			foreach ( array( 'first_name', 'last_name' ) as $key ) {
				$value = $this->contact_name( $contact, $key );
				if ( '' !== $value && (string) $user->get( $key ) !== $value ) {
					$changes[ $key ] = $value;
				}
			}

			if ( empty( $changes ) ) {
				return;
			}

			// Only the names: a password or email change would make WordPress send a notification.
			$result = wp_update_user( array_merge( array( 'ID' => $user_id ), $changes ) );

			if ( is_wp_error( $result ) ) {
				$this->logger->error(
					'Failed to update a WooCommerce customer from a Leat contact: ' . $result->get_error_message(),
					array(
						'user_id'      => $user_id,
						'contact_uuid' => $uuid,
					)
				);
				return;
			}

			$this->logger->info(
				'Updated a WooCommerce customer from a Leat contact',
				array(
					'user_id'      => $user_id,
					'contact_uuid' => $uuid,
					'fields'       => array_keys( $changes ),
				)
			);
		} finally {
			--self::$applying;
		}
	}

	/**
	 * Whether an account is only a shopper on this site: it is a member of this
	 * site, it has at least one role here, every role it has is customer or
	 * subscriber, and it cannot edit posts. Administrators, shop managers, editors,
	 * accounts with an extra role and accounts with no role here are never linked or
	 * renamed from Leat.
	 *
	 * On multisite get_user_by( 'email' ) finds network users, so an administrator of
	 * another subsite has no role on this one; on a single site an account whose role
	 * was removed has none either. Neither is a customer of this store, and names are
	 * network-wide, so renaming them would reach past this site.
	 *
	 * @param \WP_User $user The account.
	 * @return bool
	 */
	private function is_plain_customer( \WP_User $user ): bool {
		if ( user_can( $user, 'edit_posts' ) ) {
			return false;
		}

		$roles = is_array( $user->roles ) ? $user->roles : array();
		if ( array() === $roles || array() !== array_diff( $roles, array( 'customer', 'subscriber' ) ) ) {
			return false;
		}

		return is_user_member_of_blog( (int) $user->ID );
	}

	/**
	 * Create a WooCommerce customer for a contact.
	 *
	 * @param array  $contact The formatted contact.
	 * @param string $email   The contact's address.
	 * @return void
	 */
	private function create_customer( array $contact, string $email ): void {
		$uuid       = (string) $contact['uuid'];
		$first_name = $this->contact_name( $contact, 'first_name' );
		$last_name  = $this->contact_name( $contact, 'last_name' );

		$userdata = array(
			'user_login' => $this->new_username( $email, $first_name, $last_name ),
			'user_email' => $email,
			// Nobody is told this password; the customer sets their own through "Lost password".
			'user_pass'  => wp_generate_password( 32, true, true ),
			'role'       => 'customer',
			// Written before user_register fires, so the account is linked from the start.
			'meta_input' => array( $this->identity_store->get_meta_key() => $uuid ),
		);

		if ( '' !== $first_name ) {
			$userdata['first_name'] = $first_name;
		}
		if ( '' !== $last_name ) {
			$userdata['last_name'] = $last_name;
		}

		// wp_insert_user() sends nothing itself; this keeps a plugin that calls
		// wp_new_user_notification() on user_register from mailing anyone either.
		add_filter( 'wp_send_new_user_notification_to_user', '__return_false', 99 );
		add_filter( 'wp_send_new_user_notification_to_admin', '__return_false', 99 );
		++self::$applying;

		try {
			$user_id = wp_insert_user( $userdata );
		} finally {
			--self::$applying;
			remove_filter( 'wp_send_new_user_notification_to_user', '__return_false', 99 );
			remove_filter( 'wp_send_new_user_notification_to_admin', '__return_false', 99 );
		}

		if ( is_wp_error( $user_id ) ) {
			$this->logger->error(
				'Failed to create a WooCommerce customer from a Leat contact: ' . $user_id->get_error_message(),
				array( 'contact_uuid' => $uuid )
			);
			return;
		}

		$this->logger->info(
			'Created a WooCommerce customer from a Leat contact',
			array(
				'user_id'      => $user_id,
				'contact_uuid' => $uuid,
			)
		);
	}

	/**
	 * A username for a new customer, made the way WooCommerce makes one.
	 *
	 * @param string $email      The address.
	 * @param string $first_name The first name, or ''.
	 * @param string $last_name  The last name, or ''.
	 * @return string
	 */
	private function new_username( string $email, string $first_name, string $last_name ): string {
		if ( function_exists( 'wc_create_new_customer_username' ) ) {
			$username = wc_create_new_customer_username(
				$email,
				array(
					'first_name' => $first_name,
					'last_name'  => $last_name,
				)
			);

			if ( is_string( $username ) && '' !== $username ) {
				return $username;
			}
		}

		$base     = sanitize_user( (string) strstr( $email, '@', true ), true );
		$base     = '' !== $base ? $base : 'customer';
		$username = $base;
		$suffix   = 1;

		while ( username_exists( $username ) ) {
			$username = $base . $suffix;
			++$suffix;
		}

		return $username;
	}

	/**
	 * Whether this site created the Leat contact for an address.
	 *
	 * @param string $email The address.
	 * @return bool
	 */
	private function is_site_contact( string $email ): bool {
		return false !== get_option( $this->site_contact_option( $email ), false );
	}

	/**
	 * Option holding the record of an address this site created a contact for.
	 *
	 * @param string $email The address.
	 * @return string
	 */
	private function site_contact_option( string $email ): string {
		return self::SITE_CONTACT_PREFIX . hash( 'sha256', strtolower( trim( $email ) ) );
	}

	/**
	 * Drop records of addresses this site created contacts for.
	 *
	 * Runs daily with the webhook check, and with a max age of 0 when the setting is turned off.
	 *
	 * @param mixed $max_age Drop records older than this many seconds; defaults to SITE_CONTACT_TTL.
	 * @return void
	 */
	public function prune_site_contacts( $max_age = null ): void {
		global $wpdb;

		$max_age = is_numeric( $max_age ) ? (int) $max_age : self::SITE_CONTACT_TTL;
		$cutoff  = time() - $max_age;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no API lists options by prefix; runs daily and when the setting is turned off.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::SITE_CONTACT_PREFIX ) . '%'
			)
		);

		// delete_option() also clears each record from the object cache.
		foreach ( (array) $rows as $row ) {
			if ( 0 === $max_age || (int) $row->option_value <= $cutoff ) {
				delete_option( (string) $row->option_name );
			}
		}
	}
}
