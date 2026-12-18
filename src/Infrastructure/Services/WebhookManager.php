<?php
/**
 * Webhook Manager
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Api\Client;
use Leat\Domain\Interfaces\RenewableLockInterface;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Logger;
use Leat\Settings;
use Leat\Infrastructure\Services\WooCommerceCouponManager;

/**
 * Webhook Manager
 *
 * @package Leat\Infrastructure\Services
 */
class WebhookManager {

	/**
	 * The name prefix of the subscriptions this plugin creates.
	 *
	 * Not 'WordPress: ': up to 5.7.0 the plugin deleted every subscription with that prefix whose
	 * URL differed from its own, so a store on the account that has not updated yet would delete
	 * these on every sync.
	 *
	 * @var string
	 */
	private const WEBHOOK_PREFIX = 'Leat CRM: ';

	/**
	 * The name prefix of subscriptions made by versions up to 5.7.0, which carry no site marker.
	 *
	 * @var string
	 */
	private const LEGACY_PREFIX = 'WordPress: ';

	/**
	 * This site's webhook identity: a random id, and the address it was made for.
	 *
	 * The id is written into the name of each subscription the site creates, so it can tell its
	 * own from those of another site on the same Leat account. A copy of the database (a staging
	 * site) brings the option along, so the id is only trusted at the address it was made for.
	 *
	 * @var string
	 */
	public const SITE_OPTION = 'leat_webhook_site';

	/**
	 * The subscriptions the last sync found at a previous address of this site.
	 *
	 * @var string
	 */
	public const PREVIOUS_ADDRESS_OPTION = 'leat_webhook_previous_address';

	/**
	 * The subscriptions of another site the last sync found holding event types this site needs.
	 *
	 * @var string
	 */
	public const CONFLICT_OPTION = 'leat_webhook_conflicts';

	/**
	 * A conflict whose holder carries this site's own key fingerprint: another site uses the same API key.
	 *
	 * @var string
	 */
	public const CONFLICT_SHARED_KEY = 'shared_key';

	/**
	 * A conflict whose holder carries no key fingerprint, so its key is unknown.
	 *
	 * @var string
	 */
	public const CONFLICT_UNKNOWN_KEY = 'unknown_key';

	/**
	 * How many previous markers a site keeps.
	 *
	 * @var int
	 */
	private const PREVIOUS_MARKERS_KEPT = 10;

	/**
	 * The last sync option.
	 *
	 * @var string
	 */
	private const LAST_SYNC_OPTION = 'leat_webhooks_last_sync';

	/**
	 * The sync interval.
	 *
	 * @var int
	 */
	private const SYNC_INTERVAL = 24 * 60 * 60;

	/**
	 * The sync lock option of versions up to 5.7.0, removed on deactivation.
	 *
	 * @var string
	 */
	private const SYNC_LOCK_OPTION = 'leat_webhooks_sync_lock';

	/**
	 * The sync lock timeout.
	 *
	 * @var int
	 */
	private const SYNC_LOCK_TIMEOUT = 300; // 5 minutes.

	/**
	 * The resource of the sync lock (ExpiringOptionLock option `leat_lock_webhook_sync`).
	 *
	 * @var string
	 */
	private const SYNC_LOCK_RESOURCE = 'webhook:sync';

	/**
	 * The secret Leat signs webhook deliveries with.
	 *
	 * @var string
	 */
	public const SECRET_OPTION = 'leat_webhook_secret';

	/**
	 * A hash of the secret last sent to every kept webhook subscription, and of the
	 * API key it was sent with.
	 *
	 * Leat does not list a subscription's secret, so this is how a sync knows the
	 * secret, or the account it belongs to, changed since the subscriptions were
	 * last updated.
	 *
	 * @var string
	 */
	public const SECRET_SYNCED_OPTION = 'leat_webhook_secret_synced';

	/**
	 * The secret before the last key change on the same shop, and until when it is
	 * still accepted.
	 *
	 * @var string
	 */
	public const PREVIOUS_SECRET_OPTION = 'leat_webhook_previous_secret';

	/**
	 * Seconds the previous secret is accepted after a key change on the same shop,
	 * for deliveries Leat signed before it had the new one.
	 *
	 * @var int
	 */
	public const PREVIOUS_SECRET_GRACE = 900;

	/**
	 * Action Scheduler action that syncs webhooks in a request of its own.
	 *
	 * @var string
	 */
	public const SYNC_HOOK = 'leat_webhook_sync';

	/**
	 * Action Scheduler group of SYNC_HOOK.
	 *
	 * @var string
	 */
	public const SYNC_GROUP = 'leat-webhooks';

	/**
	 * One-off event that retries a sync until Leat has the current secret.
	 *
	 * @var string
	 */
	public const SECRET_RETRY_HOOK = 'leat_webhook_secret_retry';

	/**
	 * How many secret retries in a row have been scheduled.
	 *
	 * @var string
	 */
	private const SECRET_RETRY_ATTEMPT_OPTION = 'leat_webhook_secret_retry_attempt';

	/**
	 * Seconds before the first secret retry; each next one waits three times longer,
	 * up to SECRET_RETRY_MAX_DELAY.
	 *
	 * @var int
	 */
	private const SECRET_RETRY_DELAY = 300;

	/**
	 * Longest wait between secret retries.
	 *
	 * @var int
	 */
	private const SECRET_RETRY_MAX_DELAY = 3600;

	/**
	 * Option behind the "Create WooCommerce customers from Leat contacts" setting.
	 *
	 * While it is on, Leat is also asked to send `contact_created`.
	 *
	 * @var string
	 */
	public const CONTACT_CUSTOMERS_OPTION = 'leat_create_customers_from_contacts';

	/**
	 * The webhook registered only while CONTACT_CUSTOMERS_OPTION is on.
	 *
	 * @var array{name: string, event_type: string}
	 */
	private const CONTACT_CREATED_WEBHOOK = array(
		'name'       => 'Leat CRM: Contact Created',
		'event_type' => 'contact_created',
	);

	/**
	 * The logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * The coupon manager instance.
	 *
	 * @var WooCommerceCouponManager
	 */
	private $coupon_manager;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * The lock a sync holds, so two syncs (a cron check and a merchant's action) never run at once.
	 *
	 * @var RenewableLockInterface
	 */
	private $sync_lock;

	/**
	 * Whether the last ensure_webhooks_installed() left something it should do undone.
	 *
	 * @var bool
	 */
	private $sync_incomplete = false;

	private const REQUIRED_WEBHOOKS = array(
		'voucher_updated'              => array(
			'name'       => 'Leat CRM: Voucher Updated',
			'event_type' => 'voucher_updated',
		),
		'voucher_created'              => array(
			'name'       => 'Leat CRM: Voucher Created',
			'event_type' => 'voucher_created',
		),
		'voucher_redeemed'             => array(
			'name'       => 'Leat CRM: Voucher Redeemed',
			'event_type' => 'voucher_redeemed',
		),
		'reward_updated'               => array(
			'name'       => 'Leat CRM: Reward Updated',
			'event_type' => 'reward_updated',
		),
		'contact_updated'              => array(
			'name'       => 'Leat CRM: Contact Updated',
			'event_type' => 'contact_updated',
			'attributes' => array( 'email', 'firstname', 'lastname' ),
		),
		'giftcard_transaction_created' => array(
			'name'       => 'Leat CRM: Giftcard Transaction Created',
			'event_type' => 'giftcard_transaction_created',
		),
	);

	/**
	 * Constructor.
	 *
	 * @param Logger                   $logger         The logger instance.
	 * @param WooCommerceCouponManager $coupon_manager The coupon manager instance.
	 * @param Client                   $client         The API client.
	 * @param RenewableLockInterface   $sync_lock      The lock one sync at a time holds; an atomic option lock unless given.
	 */
	public function __construct( Logger $logger, WooCommerceCouponManager $coupon_manager, Client $client, ?RenewableLockInterface $sync_lock = null ) {
		$this->logger         = $logger;
		$this->coupon_manager = $coupon_manager;
		$this->client         = $client;
		$this->sync_lock      = $sync_lock ?? new ExpiringOptionLock( self::SYNC_LOCK_TIMEOUT );
	}

	/**
	 * Initialize the webhook manager.
	 */
	public function init(): void {
		// Register activation hook.
		register_activation_hook( LEAT_URL, array( $this, 'install_webhooks' ) );

		// Register daily cron event for periodic checks.
		add_action( 'leat_daily_webhook_check', array( $this, 'check_webhooks' ) );
		add_action( self::SECRET_RETRY_HOOK, array( $this, 'check_webhooks' ) );
		add_action( self::SYNC_HOOK, array( $this, 'sync_webhooks' ), 10, 0 );

		// Schedule the cron event if not already scheduled.
		if ( ! wp_next_scheduled( 'leat_daily_webhook_check' ) ) {
			wp_schedule_event( time(), 'daily', 'leat_daily_webhook_check' );
		}
	}

	/**
	 * Install webhooks on plugin activation
	 */
	public function install_webhooks(): void {
		$this->sync_webhooks();
	}

	/**
	 * Periodic check of webhooks
	 *
	 * Syncs once a day, and sooner while Leat may not have the current secret: until
	 * it does, every delivery fails the signature check.
	 */
	public function check_webhooks(): void {
		$last_sync = get_option( self::LAST_SYNC_OPTION, 0 );
		$now       = time();

		// Only sync if enough time has passed since last sync.
		if ( ( $now - $last_sync ) >= self::SYNC_INTERVAL || ! $this->is_secret_synced() ) {
			$this->sync_webhooks();
		}
	}

	/**
	 * Whether every kept subscription was sent the current secret.
	 *
	 * @return bool
	 */
	public function is_secret_synced(): bool {
		$secret = get_option( self::SECRET_OPTION );

		return is_string( $secret ) && '' !== $secret && get_option( self::SECRET_SYNCED_OPTION ) === self::synced_marker( $secret, self::current_api_key() );
	}

	/**
	 * What SECRET_SYNCED_OPTION holds once a secret was sent with an API key.
	 *
	 * @param string $secret  The webhook secret.
	 * @param string $api_key The API key the subscriptions were updated with.
	 * @return string
	 */
	private static function synced_marker( string $secret, string $api_key ): string {
		return hash( 'sha256', $secret . "\0" . hash( 'sha256', $api_key ) );
	}

	/**
	 * The API key stored now, which may differ from the one the client was built with.
	 *
	 * @return string
	 */
	private static function current_api_key(): string {
		return trim( (string) Settings::resolve_api_key() );
	}

	/**
	 * Whether this request's API client still sends the stored key.
	 *
	 * The client is built once per request, so on the request that changes the key
	 * it still talks to the old account. A sync from there would send the new secret
	 * to the old account's subscriptions and record it as sent.
	 *
	 * @return bool
	 */
	private function client_uses_current_key(): bool {
		return $this->client->uses_key( self::current_api_key() );
	}

	/**
	 * Sync webhooks in a request of its own, where the client has the stored key.
	 *
	 * @return void
	 */
	public function schedule_sync(): void {
		self::enqueue_sync();
	}

	/**
	 * Sync webhooks in a request of its own, for callers without a WebhookManager.
	 *
	 * @return void
	 */
	public static function enqueue_sync(): void {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			// Unique: one waiting sync covers every change before it runs.
			as_enqueue_async_action( self::SYNC_HOOK, array(), self::SYNC_GROUP, true );
			return;
		}

		if ( function_exists( 'wp_schedule_single_event' ) && false === wp_next_scheduled( self::SECRET_RETRY_HOOK ) ) {
			wp_schedule_single_event( time(), self::SECRET_RETRY_HOOK );
		}
	}

	/**
	 * After a sync, try again soon if Leat still lacks the current secret.
	 *
	 * Forgetting the secret (on Disconnect or a new key) is only safe if the new
	 * one reaches Leat: a sync skipped for the lock or failed against the API would
	 * otherwise leave every delivery rejected until the daily check. Retries back
	 * off from 5 minutes to at most an hour.
	 *
	 * @return void
	 */
	private function schedule_secret_retry_if_needed(): void {
		if ( $this->is_secret_synced() ) {
			delete_option( self::SECRET_RETRY_ATTEMPT_OPTION );
			return;
		}

		if ( ! function_exists( 'wp_schedule_single_event' ) || false !== wp_next_scheduled( self::SECRET_RETRY_HOOK ) ) {
			return;
		}

		$attempt = (int) get_option( self::SECRET_RETRY_ATTEMPT_OPTION, 0 );
		$delay   = (int) min( self::SECRET_RETRY_MAX_DELAY, self::SECRET_RETRY_DELAY * ( 3 ** min( $attempt, 5 ) ) );

		wp_schedule_single_event( time() + $delay, self::SECRET_RETRY_HOOK );
		update_option( self::SECRET_RETRY_ATTEMPT_OPTION, $attempt + 1, false );
	}

	/**
	 * Sync webhooks with Leat API
	 */
	public function sync_webhooks(): void {
		$this->run_sync();
	}

	/**
	 * Sync under the sync lock.
	 *
	 * The daily check waits a day after a complete sync only: one that left a subscription
	 * uncreated or un-updated records neither the sync time nor the secret as sent, so the check
	 * and the secret retry try again soon.
	 *
	 * @return bool|null Null when another sync holds the lock; otherwise whether the sync worked.
	 */
	private function run_sync(): ?bool {
		if ( ! $this->client_uses_current_key() ) {
			$this->logger->debug( 'The API key changed during this request; syncing webhooks in a new request' );
			$this->schedule_sync();
			return false;
		}

		// One sync at a time: the lock is an atomic insert, so a cron check and a merchant's
		// action can't both get it.
		$handle = $this->sync_lock->acquire( self::SYNC_LOCK_RESOURCE );
		if ( null === $handle ) {
			$this->logger->debug( 'Webhook sync already in progress, skipping' );
			$this->schedule_secret_retry_if_needed();
			return null;
		}

		$result = false;
		try {
			// Only this site's own subscriptions are changed; see owns_subscription().
			$result = (bool) $this->ensure_webhooks_installed();

			if ( $result && ! $this->sync_incomplete ) {
				update_option( self::LAST_SYNC_OPTION, time() );
				$this->logger->debug( 'Webhook sync completed successfully' );
			} elseif ( $result ) {
				$this->logger->warning( 'Webhook sync left subscriptions to create or update; it is tried again soon' );
			} else {
				$this->logger->error( 'Webhook sync failed' );
			}
		} catch ( \Exception $e ) {
			$this->logger->error( 'Leat webhook sync failed: ' . $e->getMessage() );
		} finally {
			$this->sync_lock->release( $handle );
		}

		$this->schedule_secret_retry_if_needed();

		return $result;
	}

	/**
	 * Forget the webhook secret, so the next sync makes a new one and sends it to Leat.
	 *
	 * Called when the connection is removed or changed. Deliveries signed with the
	 * old secret, including those from subscriptions of a Leat account this site was
	 * connected to before, no longer pass the signature check.
	 *
	 * With $keep_previous (a new key on the same shop, so the same Leat account) the
	 * old secret is still accepted for PREVIOUS_SECRET_GRACE seconds: Leat keeps
	 * signing with it until the sync has sent the new one.
	 *
	 * @param bool $keep_previous Whether to accept the old secret for a while.
	 * @return void
	 */
	public static function forget_secret( bool $keep_previous = false ): void {
		$secret = get_option( self::SECRET_OPTION );

		if ( $keep_previous && is_string( $secret ) && '' !== $secret ) {
			update_option(
				self::PREVIOUS_SECRET_OPTION,
				array(
					'secret' => $secret,
					'until'  => time() + self::PREVIOUS_SECRET_GRACE,
				),
				false
			);
		} else {
			delete_option( self::PREVIOUS_SECRET_OPTION );
		}

		delete_option( self::SECRET_OPTION );

		// What the last sync found belongs to the connection that is gone.
		delete_option( self::PREVIOUS_ADDRESS_OPTION );
		delete_option( self::CONFLICT_OPTION );
	}

	/**
	 * The secret from before a key change on the same shop, while it is still accepted.
	 *
	 * @return string|null
	 */
	public static function previous_secret(): ?string {
		$previous = get_option( self::PREVIOUS_SECRET_OPTION );

		if ( ! is_array( $previous ) || empty( $previous['secret'] ) || ! is_string( $previous['secret'] ) || (int) ( $previous['until'] ?? 0 ) <= time() ) {
			return null;
		}

		return $previous['secret'];
	}

	/**
	 * Clean up when plugin is deactivated.
	 */
	public function cleanup(): void {
		// Remove scheduled cron event.
		wp_clear_scheduled_hook( 'leat_daily_webhook_check' );

		wp_clear_scheduled_hook( self::SECRET_RETRY_HOOK );

		// Clean up options.
		delete_option( self::LAST_SYNC_OPTION );
		delete_option( self::SYNC_LOCK_OPTION );
		delete_option( self::SECRET_RETRY_ATTEMPT_OPTION );
		delete_option( self::PREVIOUS_SECRET_OPTION );
		delete_option( self::PREVIOUS_ADDRESS_OPTION );
		delete_option( self::CONFLICT_OPTION );
	}

	/**
	 * Ensure this site's webhook subscriptions are installed, and only touch those.
	 *
	 * A subscription is this site's when owns_subscription() says so. Every other subscription on
	 * the Leat account (another store's, a staging copy's, Shopify's) is left as it is: never
	 * updated, re-secreted or deleted, and never taken over by a POST (see foreign_holders()).
	 *
	 * Leat keeps one subscription per event type for an API client: a POST for an event type it
	 * already holds updates that subscription and answers with its uuid. Over this site's own
	 * legacy subscription that renames it in place, and that uuid is never deleted afterwards.
	 *
	 * Runs under the sync lock when sync_webhooks() calls it, which is the only place this site's
	 * marker may change (see site_identity()).
	 *
	 * @return bool True if webhooks are installed, false otherwise.
	 */
	public function ensure_webhooks_installed() {
		// The secret must only reach, and only be recorded for, the account of the stored key.
		$api_key = self::current_api_key();
		if ( ! $this->client->uses_key( $api_key ) ) {
			$this->schedule_sync();
			return false;
		}

		$webhook_url = $this->site_webhook_url();
		$identity    = $this->site_identity( true );
		$marker      = (string) $identity['current'];
		$fingerprint = self::key_fingerprint( $api_key );

		// Generate or get existing webhook secret.
		$webhook_secret = get_option( self::SECRET_OPTION );
		if ( ! $webhook_secret ) {
			$webhook_secret = wp_generate_password( 32, false );
			update_option( self::SECRET_OPTION, $webhook_secret );
		}

		// A secret made since the last sync (after Disconnect or a new key) must reach
		// the subscriptions that are kept, not only the ones created now.
		$secret_hash           = self::synced_marker( (string) $webhook_secret, $api_key );
		$secret_changed        = get_option( self::SECRET_SYNCED_OPTION ) !== $secret_hash;
		$secret_synced         = true;
		$this->sync_incomplete = false;

		try {
			$this->logger->debug( 'Attempting to list existing webhooks', array(), true );

			$existing_webhooks = $this->list_webhooks();
			$required_webhooks = $this->get_required_webhooks();
			$required_types    = array_column( $required_webhooks, 'event_type' );
			$listed            = array();
			foreach ( $existing_webhooks as $existing_webhook ) {
				if ( isset( $existing_webhook['uuid'] ) ) {
					$listed[ (string) $existing_webhook['uuid'] ] = $existing_webhook;
				}
			}

			// This site's own subscriptions by event type: marked ones tagged with this key first (one
			// at this URL first of all), then the rest as legacy ones. A fingerprint must always name
			// the key whose scope holds the subscription, and only a POST under this key proves that:
			// one tagged with another key was made under that key, and an untagged one (5.9.0 or
			// earlier) may have been. A POST either renames it in place (it is in this key's scope)
			// or makes a new one, after which the old one is deleted.
			$own = array();
			foreach ( $existing_webhooks as $existing_webhook ) {
				if ( ! $this->owns_subscription( $existing_webhook, $webhook_url, $identity ) ) {
					continue;
				}
				$event_type = (string) $existing_webhook['event_type'];
				$tag        = self::fingerprint_of( (string) $existing_webhook['name'] );
				$kind       = null !== self::marker_of( (string) $existing_webhook['name'] ) && $tag === $fingerprint ? 'marked' : 'legacy';

				$own[ $event_type ][ $kind ][] = $existing_webhook;
			}
			foreach ( $own as $event_type => $kinds ) {
				if ( isset( $kinds['marked'] ) ) {
					usort(
						$own[ $event_type ]['marked'],
						static function ( $a, $b ) use ( $webhook_url ): int {
							return ( $webhook_url === (string) $a['url'] ? 0 : 1 ) <=> ( $webhook_url === (string) $b['url'] ? 0 : 1 );
						}
					);
				}
			}

			$webhooks_to_delete = array();

			// An own subscription for an event this site no longer needs (contact_created once
			// "Create WooCommerce customers from Leat contacts" is off).
			foreach ( $own as $event_type => $kinds ) {
				if ( ! in_array( $event_type, $required_types, true ) ) {
					foreach ( $kinds as $webhooks ) {
						foreach ( $webhooks as $webhook ) {
							$webhooks_to_delete[] = $webhook;
						}
					}
				}
			}

			$conflicts = array();
			foreach ( $required_webhooks as $webhook_config ) {
				$event_type = $webhook_config['event_type'];
				$marked     = $own[ $event_type ]['marked'] ?? array();
				$legacy     = $own[ $event_type ]['legacy'] ?? array();
				$kept       = null;
				$name       = $this->subscription_name( (string) $webhook_config['name'], $webhook_url, $marker, $fingerprint );
				$rename     = false;

				if ( array() !== $marked ) {
					$kept   = array_shift( $marked );
					$rename = true;
				} else {
					// No POST while another site's subscription may be in this key's scope for this
					// event type: Leat would hand that subscription to this site.
					$holders = $this->foreign_holders( $existing_webhooks, $event_type, $webhook_url, $identity, $fingerprint );
					if ( array() !== $holders ) {
						foreach ( $holders as $holder ) {
							// One this site made at a previous address is shown with those instead.
							if ( ! in_array( self::marker_of( (string) $holder['name'] ), self::marker_ids( $identity['previous'] ), true ) ) {
								$conflicts[] = $holder;
							}
						}
						// Keep a truthfully tagged one first: an untagged one may be tagged below.
						usort(
							$legacy,
							static function ( $a, $b ): int {
								return self::leftover_rank( (string) $a['name'] ) <=> self::leftover_rank( (string) $b['name'] );
							}
						);
						$kept = array_shift( $legacy );
						// Can't POST, so an untagged one of this site (5.9.0's, or a legacy one) is tagged in
						// place. Without this, two stores updating from 5.9.0 would each wait for the other's
						// tag. It assumes this key made it, which a key change under 5.9.0 would make wrong.
						// Only when every holder is untagged: one with this key's fingerprint is in this key's
						// scope, so this one can't be, and the tag would be wrong for certain. One tagged with
						// another key keeps its tag: it is true.
						$rename = null !== $kept
							&& null === self::fingerprint_of( (string) $kept['name'] )
							&& array() === array_filter(
								$holders,
								static function ( $holder ): bool {
									return self::CONFLICT_UNKNOWN_KEY !== $holder['kind'];
								}
							);
					} else {
						$created = $this->create_subscription( $webhook_config, $webhook_url, $name, (string) $webhook_secret );
						if ( null === $created ) {
							// Keep serving from a legacy one until the marked one can be made; without
							// one, try again soon rather than record the secret as sent.
							$kept = array_shift( $legacy );
							if ( null === $kept ) {
								$secret_synced = false;
							}
						} elseif ( '' === $created ) {
							// Created, but Leat did not say which subscription: leave the legacy ones
							// to the next sync, which sees the marked one.
							$legacy = array();
						} else {
							$legacy = array_values(
								array_filter(
									$legacy,
									static function ( $webhook ) use ( $created ): bool {
										return $created !== (string) $webhook['uuid'];
									}
								)
							);
							// Leat updated a subscription it already had: send the secret explicitly too,
							// rather than rely on the update having taken it.
							if ( isset( $listed[ $created ] ) ) {
								$kept        = $listed[ $created ];
								$kept['url'] = $webhook_url;
							}
						}
					}
				}

				foreach ( array_merge( $marked, $legacy ) as $extra ) {
					$webhooks_to_delete[] = $extra;
				}

				if ( null !== $kept && ! $this->update_subscription( $kept, $webhook_config, $webhook_url, (string) $webhook_secret, $secret_changed, $rename ? $name : null ) ) {
					$secret_synced = false;
				}
			}

			foreach ( $webhooks_to_delete as $webhook ) {
				$this->delete_subscription( $webhook );
			}

			$this->record_conflicts( $conflicts );
			$this->record_previous_address_subscriptions( $existing_webhooks, $webhook_url, $identity );

			// Only once every kept subscription has it and every needed one exists. Otherwise the
			// secret no longer counts as sent, so the daily check and the secret retry try again soon.
			if ( $secret_synced ) {
				update_option( self::SECRET_SYNCED_OPTION, $secret_hash, false );
			} else {
				delete_option( self::SECRET_SYNCED_OPTION );
				$this->sync_incomplete = true;
			}

			return true;
		} catch ( \TypeError $e ) {
			$this->logger->error(
				'Type error while mapping Leat webhooks:',
				array(
					'message' => $e->getMessage(),
					'file'    => $e->getFile(),
					'line'    => $e->getLine(),
				)
			);
			return false;
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Unexpected error while listing webhooks:',
				array(
					'message' => $th->getMessage(),
					'type'    => get_class( $th ),
				)
			);
			return false;
		}
	}

	/**
	 * Create one of this site's subscriptions, named with its marker.
	 *
	 * @param array  $webhook_config A REQUIRED_WEBHOOKS entry.
	 * @param string $webhook_url    This site's webhook URL.
	 * @param string $name           Its name (subscription_name()).
	 * @param string $webhook_secret The current secret.
	 * @return string|null The subscription's uuid, '' when Leat did not return one, null on failure.
	 */
	private function create_subscription( array $webhook_config, string $webhook_url, string $name, string $webhook_secret ): ?string {
		$webhook_data = array(
			'name'       => $name,
			'event_type' => $webhook_config['event_type'],
			'url'        => $webhook_url,
			'status'     => 'ACTIVE',
			'secret'     => $webhook_secret,
		);

		if ( isset( $webhook_config['attributes'] ) ) {
			$webhook_data['attributes'] = $webhook_config['attributes'];
		}

		try {
			$data = $this->client->post( '/api/v3/oauth/clients/webhook-subscriptions', $webhook_data )->get_data();
			$this->logger->debug( 'Created webhook ' . $webhook_config['event_type'] . ' with URL ' . $webhook_url, array(), true );

			return is_array( $data ) && isset( $data['uuid'] ) && is_string( $data['uuid'] ) ? $data['uuid'] : '';
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to create webhook ' . $webhook_config['event_type'] . ': ' . $e->getMessage() );
			return null;
		}
	}

	/**
	 * The subscriptions this site can't claim that may hold an event type for this site's API key.
	 *
	 * Leat keeps one subscription per event type for an API key, and a POST for an event type the
	 * key already has updates that subscription (verified live, #260): a POST would take it over.
	 * The list is the whole account's and doesn't say which key made a subscription, so the plugin
	 * tags its subscriptions with a fingerprint of the key that made them (key_fingerprint()):
	 *
	 * - another key's fingerprint: a POST makes this site a subscription of its own; not a holder.
	 * - this site's own fingerprint: another site uses the same API key; a holder.
	 * - no fingerprint (made by 5.9.0 or earlier, or a legacy 'WordPress: ' name): the key is
	 *   unknown, so it is a holder.
	 *
	 * Other integrations' subscriptions (Shopify's) never count. This is the one place that scope
	 * is decided. Each holder carries `kind`, one of the CONFLICT_* constants.
	 *
	 * @param array  $existing_webhooks The account's subscriptions.
	 * @param string $event_type        The event type.
	 * @param string $webhook_url       This site's webhook URL.
	 * @param array  $identity          This site's identity (site_identity()).
	 * @param string $fingerprint       This site's key fingerprint.
	 * @return array<int, array<string, mixed>> Empty when a POST takes nothing over.
	 */
	private function foreign_holders( array $existing_webhooks, string $event_type, string $webhook_url, array $identity, string $fingerprint ): array {
		$holders = array();
		foreach ( $existing_webhooks as $webhook ) {
			if ( ! isset( $webhook['uuid'], $webhook['name'], $webhook['event_type'] ) || $event_type !== (string) $webhook['event_type'] ) {
				continue;
			}
			if ( $this->owns_subscription( $webhook, $webhook_url, $identity ) || ! self::plugin_made( (string) $webhook['name'] ) ) {
				continue;
			}
			$tag = self::fingerprint_of( (string) $webhook['name'] );
			if ( null === $tag ) {
				$holders[] = $webhook + array( 'kind' => self::CONFLICT_UNKNOWN_KEY );
			} elseif ( $tag === $fingerprint ) {
				$holders[] = $webhook + array( 'kind' => self::CONFLICT_SHARED_KEY );
			}
		}

		return $holders;
	}

	/**
	 * Whether this plugin made a subscription, judging by its name.
	 *
	 * @param string $name The subscription name.
	 * @return bool
	 */
	private static function plugin_made( string $name ): bool {
		return 0 === strpos( $name, self::WEBHOOK_PREFIX ) || 0 === strpos( $name, self::LEGACY_PREFIX );
	}

	/**
	 * Remember the event types this site didn't subscribe to because another site's subscription holds them.
	 *
	 * @param array<int, array<string, mixed>> $conflicts The holding subscriptions.
	 * @return void
	 */
	private function record_conflicts( array $conflicts ): void {
		if ( array() === $conflicts ) {
			delete_option( self::CONFLICT_OPTION );
			return;
		}

		$recorded = array();
		foreach ( $conflicts as $webhook ) {
			$recorded[] = array(
				'id'         => (string) $webhook['uuid'],
				'name'       => (string) $webhook['name'],
				'event_type' => (string) $webhook['event_type'],
				'url'        => (string) ( $webhook['url'] ?? '' ),
				'kind'       => (string) ( $webhook['kind'] ?? self::CONFLICT_UNKNOWN_KEY ),
			);
		}

		$this->logger->warning(
			'Leat webhook subscriptions of another site hold event types this site needs; they were left as they are',
			array( 'subscriptions' => $recorded ),
			true
		);
		update_option( self::CONFLICT_OPTION, $recorded, false );
	}

	/**
	 * The subscriptions of another site that hold event types this site needs, as the last sync found them.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function recorded_conflicts(): array {
		$found = get_option( self::CONFLICT_OPTION, array() );

		return is_array( $found ) ? array_values( $found ) : array();
	}

	/**
	 * Delete the subscriptions of another site at one webhook URL, at a merchant's request, and subscribe this site.
	 *
	 * For an address no store uses any more (a staging site that was taken down, an old store
	 * still on 5.7.0 or earlier). Reads the account's subscriptions again and deletes only those
	 * the last sync recorded as conflicts at exactly that URL that are still there, unchanged, and
	 * still not this site's. Then this site subscribes. The whole URL is matched, not the host: two
	 * stores at /nl and /be on one host are different sites.
	 *
	 * @param string $url The webhook URL whose subscriptions are taken over, exactly as recorded.
	 * @return array{deleted: int, failed: int}|null Null when the subscriptions could not be read.
	 */
	public function take_over_conflicts( string $url ): ?array {
		try {
			$existing_webhooks = $this->list_webhooks();
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to list webhooks before taking over another site\'s: ' . $e->getMessage() );
			return null;
		}

		$webhook_url = $this->site_webhook_url();
		$identity    = $this->site_identity( false );
		$listed      = array();
		foreach ( $existing_webhooks as $webhook ) {
			if ( isset( $webhook['uuid'] ) ) {
				$listed[ (string) $webhook['uuid'] ] = $webhook;
			}
		}

		$deleted = 0;
		$failed  = 0;
		foreach ( self::recorded_conflicts() as $conflict ) {
			if ( '' === $url || $url !== (string) $conflict['url'] ) {
				continue;
			}
			$current = $listed[ (string) $conflict['id'] ] ?? null;
			if (
				null === $current
				|| (string) ( $current['url'] ?? '' ) !== (string) $conflict['url']
				|| (string) ( $current['name'] ?? '' ) !== (string) $conflict['name']
				|| ! self::plugin_made( (string) $current['name'] )
				|| $this->owns_subscription( $current, $webhook_url, $identity )
			) {
				continue;
			}
			if ( $this->delete_subscription( $current ) ) {
				++$deleted;
			} else {
				++$failed;
			}
		}

		if ( $deleted > 0 ) {
			$this->logger->info(
				'Took over the webhook subscriptions of another address at a merchant\'s request',
				array(
					'url'     => $url,
					'deleted' => $deleted,
				),
				true
			);
			$this->sync_soon();
		}

		return array(
			'deleted' => $deleted,
			'failed'  => $failed,
		);
	}

	/**
	 * Sync now, or in a request of its own when a sync is already running.
	 *
	 * @return void
	 */
	private function sync_soon(): void {
		if ( null === $this->run_sync() ) {
			$this->schedule_sync();
		}
	}

	/**
	 * Send the current URL and secret, and the attributes Leat must include, to a kept own subscription.
	 *
	 * @param array  $webhook        The subscription, as listed.
	 * @param array  $webhook_config Its REQUIRED_WEBHOOKS entry.
	 * @param string $webhook_url    This site's webhook URL.
	 * @param string $webhook_secret The current secret.
	 * @param bool   $secret_changed Whether the secret changed since it was last sent.
	 * @param string $name           The name it should have, or null to leave the name as it is.
	 * @return bool False when an update was needed and failed.
	 */
	private function update_subscription( array $webhook, array $webhook_config, string $webhook_url, string $webhook_secret, bool $secret_changed, ?string $name = null ): bool {
		$update_data = array(
			'url'    => $webhook_url,
			'status' => 'ACTIVE',
			'secret' => $webhook_secret,
		);

		// A subscription of this site at another URL (the site moved from http to https) follows it.
		$needs_update = $secret_changed || (string) ( $webhook['url'] ?? '' ) !== $webhook_url;

		// Tagged with this site's key fingerprint and current marker: one made by 5.9.0 or earlier
		// has no fingerprint yet. Sent with every update, so it never falls out of date.
		if ( null !== $name ) {
			$update_data['name'] = $name;
			$needs_update        = $needs_update || (string) ( $webhook['name'] ?? '' ) !== $name;
		}
		if ( isset( $webhook_config['attributes'] ) ) {
			// Always sent, so they stay correct.
			$update_data['attributes'] = $webhook_config['attributes'];
			$needs_update              = true;
		}

		if ( ! $needs_update ) {
			return true;
		}

		try {
			$this->client->put( '/api/v3/oauth/clients/webhook-subscriptions/' . $webhook['uuid'], $update_data );
			$this->logger->debug( 'Updated webhook ' . $webhook_config['event_type'] . ' with correct configuration', array(), true );
			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to update webhook ' . $webhook_config['event_type'] . ': ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Delete one subscription.
	 *
	 * @param array $webhook The subscription, as listed.
	 * @return bool Whether Leat deleted it.
	 */
	private function delete_subscription( array $webhook ): bool {
		try {
			$this->client->delete( '/api/v3/oauth/clients/webhook-subscriptions/' . $webhook['uuid'] );
			$this->logger->debug( 'Deleted webhook: ' . $webhook['name'] . ' (UUID: ' . $webhook['uuid'] . ')', array(), true );
			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to delete webhook ' . $webhook['name'] . ': ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * This site's webhook URL.
	 *
	 * @return string
	 */
	protected function site_webhook_url(): string {
		return trailingslashit( LEAT_WEBHOOK_URL ) . 'wp-json/leat/private/webhooks';
	}

	/**
	 * This site's address as stored, normalized: lowercase, no scheme, no trailing slash.
	 *
	 * The raw `home` option, not home_url(): multilingual plugins filter home_url() per
	 * language or request, which would make the marker change between requests.
	 *
	 * @return string
	 */
	protected function site_home(): string {
		$home = strtolower( trim( (string) get_option( 'home', '' ) ) );
		$home = (string) preg_replace( '#^[a-z][a-z0-9+.-]*://#', '', $home );

		return rtrim( $home, '/' );
	}

	/**
	 * The address this site's marker is made for: its normalized `home` and its webhook URL's host.
	 *
	 * Both without a scheme, so an http to https switch keeps the marker. A copy with the same
	 * `home` that receives webhooks elsewhere (a dev tunnel set in LEAT_WEBHOOK_URL) gets a marker
	 * of its own instead of taking the original's subscriptions. Adding or dropping `www.` counts as
	 * a new address.
	 *
	 * @return string
	 */
	private function site_address(): string {
		$host = strtolower( (string) wp_parse_url( $this->site_webhook_url(), PHP_URL_HOST ) );
		$port = wp_parse_url( $this->site_webhook_url(), PHP_URL_PORT );

		return $this->site_home() . ' ' . $host . ( $port ? ':' . (int) $port : '' );
	}

	/**
	 * This site's current marker and the ones it used at previous addresses.
	 *
	 * The marker is made for the site's address (site_address()). When the address changes (a
	 * domain move, a copy of the database on a staging site, or a tunnel), a new one is made and the old one kept as a
	 * previous marker with when it was in use (at most PREVIOUS_MARKERS_KEPT), so a copy never
	 * takes the original's subscriptions for its own.
	 *
	 * Only a sync, under its lock, makes or changes the marker ($may_rotate). Everything else
	 * reads: at a new address that no sync has seen yet there is no current marker, and the
	 * stored one counts as previous.
	 *
	 * @param bool $may_rotate Whether a new marker may be made and stored.
	 * @return array{current: string|null, previous: array<int, array{id: string, home: string, since: int, until: int}>}
	 */
	private function site_identity( bool $may_rotate ): array {
		$home     = $this->site_address();
		$site     = get_option( self::SITE_OPTION );
		$previous = array();
		$stored   = null;

		if ( is_array( $site ) ) {
			foreach ( (array) ( $site['previous'] ?? array() ) as $entry ) {
				if ( is_array( $entry ) && self::is_marker( $entry['id'] ?? null ) ) {
					$previous[] = array(
						'id'    => (string) $entry['id'],
						'home'  => (string) ( $entry['home'] ?? '' ),
						'since' => (int) ( $entry['since'] ?? 0 ),
						'until' => (int) ( $entry['until'] ?? 0 ),
					);
				}
			}
			if ( self::is_marker( $site['id'] ?? null ) ) {
				$stored = array(
					'id'    => (string) $site['id'],
					'home'  => (string) ( $site['home'] ?? '' ),
					'since' => (int) ( $site['since'] ?? 0 ),
				);
			}
		}

		if ( null !== $stored && $stored['home'] === $home ) {
			return array(
				'current'  => $stored['id'],
				'previous' => $previous,
			);
		}

		if ( null !== $stored ) {
			$previous[] = $stored + array( 'until' => time() );
			$previous   = array_slice( $previous, -self::PREVIOUS_MARKERS_KEPT );
		}

		if ( ! $may_rotate ) {
			return array(
				'current'  => null,
				'previous' => $previous,
			);
		}

		$new = array(
			'id'       => bin2hex( random_bytes( 6 ) ),
			'home'     => $home,
			'since'    => time(),
			'previous' => $previous,
		);

		if ( false === $site ) {
			// Two first syncs at once: the one that stored its marker first wins.
			if ( ! add_option( self::SITE_OPTION, $new, '', false ) ) {
				return $this->site_identity( false );
			}
		} else {
			$this->logger->info( 'This site has a new address, so it uses a new webhook marker', array( 'home' => $home ), true );
			update_option( self::SITE_OPTION, $new, false );
		}

		return array(
			'current'  => $new['id'],
			'previous' => $previous,
		);
	}

	/**
	 * The markers this site used at its previous addresses.
	 *
	 * @return string[]
	 */
	public function previous_site_markers(): array {
		return self::marker_ids( $this->site_identity( false )['previous'] );
	}

	/**
	 * The ids of previous marker entries.
	 *
	 * @param array<int, array{id: string}> $previous Previous marker entries.
	 * @return string[]
	 */
	private static function marker_ids( array $previous ): array {
		return array_values( array_column( $previous, 'id' ) );
	}

	/**
	 * Whether a value is a site marker.
	 *
	 * @param mixed $value The value.
	 * @return bool
	 */
	private static function is_marker( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^[0-9a-f]{12}$/', $value );
	}

	/**
	 * The name of one of this site's subscriptions: "Leat CRM: Voucher Updated (shop.example.com, key 1a2b3c4d, site 3f9a1c2b4e5d)".
	 *
	 * The host is for people reading the Leat dashboard. The marker says which site owns it, and
	 * the key fingerprint which API key made it. The marker stays last, where 5.7.1 to 5.9.0 look
	 * for it, so a site not updated yet still recognises its own.
	 *
	 * @param string $base        The REQUIRED_WEBHOOKS name.
	 * @param string $webhook_url This site's webhook URL.
	 * @param string $marker      This site's marker.
	 * @param string $fingerprint This site's key fingerprint ('' for none).
	 * @return string
	 */
	private function subscription_name( string $base, string $webhook_url, string $marker, string $fingerprint ): string {
		$host = (string) wp_parse_url( $webhook_url, PHP_URL_HOST );
		$host = '' !== $host ? $host : 'WordPress';

		return '' !== $fingerprint
			? sprintf( '%s (%s, key %s, site %s)', $base, $host, $fingerprint, $marker )
			: sprintf( '%s (%s, site %s)', $base, $host, $marker );
	}

	/**
	 * A short fingerprint of an API key: 8 hex characters of a SHA-256 hash.
	 *
	 * Tells one key from another in a subscription name that every key on the Leat account can
	 * read. 32 bits of a hash can't be turned back into the key, and the hash is of the key under
	 * a fixed label, so it matches no other hash of the key the plugin stores. Worked out from the
	 * stored key each time, so it follows a key change and nothing about the key is stored.
	 *
	 * @param string $api_key The API key.
	 * @return string '' for no key.
	 */
	public static function key_fingerprint( string $api_key ): string {
		$api_key = trim( $api_key );

		return '' === $api_key ? '' : substr( hash( 'sha256', 'leat-crm webhook key fingerprint ' . $api_key ), 0, 8 );
	}

	/**
	 * The key fingerprint in a subscription name, if it has one. Callers only ask about subscriptions this plugin made.
	 *
	 * @param string $name The subscription name.
	 * @return string|null
	 */
	private static function fingerprint_of( string $name ): ?string {
		if ( 1 !== preg_match( '/, key ([0-9a-f]{8}), site [0-9a-f]{12}\)$/', $name, $matches ) ) {
			return null;
		}

		return $matches[1];
	}

	/**
	 * The site marker in a subscription name, if it is one this plugin made.
	 *
	 * @param string $name The subscription name.
	 * @return string|null
	 */
	private static function marker_of( string $name ): ?string {
		if ( 0 !== strpos( $name, self::WEBHOOK_PREFIX ) || 1 !== preg_match( '/, site ([0-9a-f]{12})\)$/', $name, $matches ) ) {
			return null;
		}

		return $matches[1];
	}

	/**
	 * Whether a subscription is this site's own, so this site may update or delete it.
	 *
	 * - It carries this site's current marker: wherever it delivers. A sync points it at this
	 *   site's URL (the site moved from http to https, or LEAT_WEBHOOK_URL changed).
	 * - It delivers to exactly this site's webhook URL and carries one of this site's previous
	 *   markers, or is a legacy subscription (made by 5.7.0 or earlier, with a 'WordPress: ' name
	 *   and no marker): the URL it delivers to is what proves it is this site's.
	 *
	 * A subscription with another site's marker belongs to that site, at any URL. One with a
	 * previous marker at another URL is listed for the merchant (previous_address_subscriptions()).
	 *
	 * @param array  $webhook     The subscription, as listed.
	 * @param string $webhook_url This site's webhook URL.
	 * @param array  $identity    This site's identity (site_identity()).
	 * @return bool
	 */
	private function owns_subscription( array $webhook, string $webhook_url, array $identity ): bool {
		if ( ! isset( $webhook['uuid'], $webhook['name'], $webhook['url'], $webhook['event_type'] ) ) {
			return false;
		}

		$name   = (string) $webhook['name'];
		$marker = self::marker_of( $name );
		if ( null !== $marker && null !== $identity['current'] && $marker === $identity['current'] ) {
			return true;
		}

		if ( $webhook_url !== (string) $webhook['url'] ) {
			return false;
		}

		if ( null !== $marker ) {
			return in_array( $marker, self::marker_ids( $identity['previous'] ), true );
		}

		return 0 === strpos( $name, self::LEGACY_PREFIX );
	}

	/**
	 * Subscriptions this site made at an address it no longer has.
	 *
	 * They carry one of this site's previous markers but deliver elsewhere: after a domain move
	 * they keep sending signed payloads to the old address. A staging copy of the database sees the
	 * original site's subscriptions here too, which is why they are only ever removed by a
	 * merchant, never by a sync.
	 *
	 * @param array  $existing_webhooks The account's subscriptions.
	 * @param string $webhook_url       This site's webhook URL.
	 * @param array  $identity          This site's identity (site_identity()).
	 * @return array<int, array<string, mixed>>
	 */
	private function previous_address_subscriptions( array $existing_webhooks, string $webhook_url, array $identity ): array {
		$entries = array();
		foreach ( $identity['previous'] as $entry ) {
			$entries[ $entry['id'] ] = $entry;
		}

		$found = array();
		foreach ( $existing_webhooks as $webhook ) {
			if ( ! isset( $webhook['uuid'], $webhook['name'], $webhook['url'] ) || $webhook_url === (string) $webhook['url'] ) {
				continue;
			}
			$marker = self::marker_of( (string) $webhook['name'] );
			if ( null === $marker || ! isset( $entries[ $marker ] ) || $marker === $identity['current'] ) {
				continue;
			}
			$found[] = array(
				'id'         => (string) $webhook['uuid'],
				'name'       => (string) $webhook['name'],
				'event_type' => (string) ( $webhook['event_type'] ?? '' ),
				'url'        => (string) $webhook['url'],
				'until'      => $entries[ $marker ]['until'],
			);
		}

		return $found;
	}

	/**
	 * Remember which subscriptions point at a previous address of this site, for the admin notice.
	 *
	 * @param array  $existing_webhooks The account's subscriptions.
	 * @param string $webhook_url       This site's webhook URL.
	 * @param array  $identity          This site's identity (site_identity()).
	 * @return void
	 */
	private function record_previous_address_subscriptions( array $existing_webhooks, string $webhook_url, array $identity ): void {
		$found = $this->previous_address_subscriptions( $existing_webhooks, $webhook_url, $identity );

		if ( array() === $found ) {
			delete_option( self::PREVIOUS_ADDRESS_OPTION );
			return;
		}

		$this->logger->warning(
			'Leat webhook subscriptions still point at a previous address of this site',
			array( 'subscriptions' => $found ),
			true
		);
		update_option( self::PREVIOUS_ADDRESS_OPTION, $found, false );
	}

	/**
	 * The subscriptions at a previous address of this site, as the last sync found them.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function recorded_previous_address_subscriptions(): array {
		$found = get_option( self::PREVIOUS_ADDRESS_OPTION, array() );

		return is_array( $found ) ? array_values( $found ) : array();
	}

	/**
	 * Delete the subscriptions at a previous address of this site, at a merchant's request, and subscribe this site.
	 *
	 * Reads the account's subscriptions again and deletes only those that still carry one of this
	 * site's previous markers and deliver elsewhere: never one at this site's URL, another site's,
	 * or Shopify's. Until they are gone they hold their event types, so this site then subscribes.
	 *
	 * @return array{deleted: int, failed: int}|null Null when the subscriptions could not be read.
	 */
	public function remove_previous_address_subscriptions(): ?array {
		try {
			$existing_webhooks = $this->list_webhooks();
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to list webhooks before removing old-address ones: ' . $e->getMessage() );
			return null;
		}

		$webhook_url = $this->site_webhook_url();
		$identity    = $this->site_identity( false );
		$deleted     = 0;
		$failed      = 0;

		foreach ( $this->previous_address_subscriptions( $existing_webhooks, $webhook_url, $identity ) as $webhook ) {
			if ( $this->delete_subscription(
				array(
					'uuid' => $webhook['id'],
					'name' => $webhook['name'],
				)
			) ) {
				++$deleted;
			} else {
				++$failed;
			}
		}

		if ( $deleted > 0 ) {
			$this->sync_soon();
		} else {
			try {
				$this->record_previous_address_subscriptions( $this->list_webhooks(), $webhook_url, $identity );
			} catch ( \Exception $e ) {
				$this->logger->error( 'Failed to list webhooks after removing old-address ones: ' . $e->getMessage() );
			}
		}

		return array(
			'deleted' => $deleted,
			'failed'  => $failed,
		);
	}

	/**
	 * Handle a webhook.
	 *
	 * @param string $event_type The event type.
	 * @param array  $data       The data.
	 */
	public function handle_webhook( $event_type, $data ) {
		$this->fire_webhook_action( $event_type, $data );

		switch ( $event_type ) {
			case 'contact_updated':
				$this->handle_contact_updated( $data );
				break;
			case 'voucher_updated':
				$this->handle_voucher_updated( $data );
				break;
			case 'voucher_created':
				$this->handle_voucher_created( $data );
				break;
			case 'voucher_deleted':
				$this->handle_voucher_deleted( $data );
				break;
			case 'voucher_redeemed':
				$this->handle_voucher_redeemed( $data );
				break;
			case 'giftcard_transaction_created':
				$this->handle_giftcard_transaction_created( $data );
				break;
		}
	}

	/**
	 * Fire a dynamic action based on the event type, extracting the appropriate data.
	 *
	 * @param string $event_type The event type.
	 * @param array  $data       The full webhook data payload.
	 */
	private function fire_webhook_action( $event_type, $data ) {
		$action_name = 'leat_webhook_' . $event_type;

		// Extract the appropriate data based on event type.
		$action_data = $this->extract_action_data( $event_type, $data );

		if ( null !== $action_data ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Dynamic hook name with proper prefix
			do_action( $action_name, $action_data );
		}
	}

	/**
	 * Extract the appropriate data for the action based on event type.
	 *
	 * @param string $event_type The event type.
	 * @param array  $data       The full webhook data payload.
	 * @return mixed|null The extracted data for the action, or null if data is missing.
	 */
	private function extract_action_data( $event_type, $data ) {
		switch ( $event_type ) {
			case 'contact_updated':
				return isset( $data['contact'] ) ? $data['contact'] : null;

			case 'contact_created':
				// The contact uuid is all the handler needs; accept it at the top level too.
				if ( isset( $data['contact'] ) ) {
					return $data['contact'];
				}

				return isset( $data['uuid'] ) ? $data : null;

			case 'voucher_updated':
			case 'voucher_created':
			case 'voucher_deleted':
			case 'voucher_redeemed':
				return isset( $data['voucher'] ) ? $data['voucher'] : null;

			case 'giftcard_transaction_created':
				return isset( $data['giftcard_transaction'] ) ? $data['giftcard_transaction'] : null;

			default:
				return $data; // Fallback to full data for unknown types.
		}
	}

	/**
	 * Handle a voucher updated webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_voucher_updated( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				array(
					'data' => $data,
				)
			);
			return;
		}

		$voucher = $data['voucher'];

		$this->coupon_manager->handle_voucher_updated_webhook( $data );

		$this->logger->debug(
			'Voucher updated webhook processed',
			array(
				'voucher' => $voucher,
			)
		);
	}

	/**
	 * Handle a voucher created webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_voucher_created( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				array(
					'data' => $data,
				)
			);
			return;
		}

		$voucher = $data['voucher'];

		$this->coupon_manager->handle_voucher_created_webhook( $voucher );

		$this->logger->debug(
			'Voucher created webhook processed',
			array(
				'voucher' => $voucher,
			)
		);
	}

	/**
	 * Handle a voucher deleted webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_voucher_deleted( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				array(
					'data' => $data,
				)
			);
			return;
		}

		$voucher = $data['voucher'];

		$this->coupon_manager->handle_voucher_deleted_webhook( $voucher );

		$this->logger->debug(
			'Voucher deleted webhook processed',
			array(
				'voucher' => $voucher,
			)
		);
	}


	/**
	 * Handle a voucher redeemed webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_voucher_redeemed( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				array(
					'data' => $data,
				)
			);
			return;
		}

		$voucher = $data['voucher'];

		$this->coupon_manager->handle_voucher_redeemed_webhook( $voucher );

		$this->logger->debug(
			'Voucher redeemed webhook processed',
			array(
				'voucher' => $voucher,
			)
		);
	}


	/**
	 * Handle a contact updated webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_contact_updated( $data ) {
		if ( empty( $data['contact'] ) ) {
			$this->logger->error( 'Contact data missing from webhook payload' );
			return;
		}

		$contact = $data['contact'];

		// The UUID only: an email address is personal data and does not belong in the log.
		$this->logger->debug(
			'Contact updated webhook processed',
			array(
				'contact_uuid' => $contact['uuid'] ?? '',
			)
		);
	}

	/**
	 * Handle a giftcard transaction created webhook.
	 *
	 * @param array $data The webhook data.
	 */
	private function handle_giftcard_transaction_created( $data ) {
		if ( empty( $data['giftcard_transaction'] ) ) {
			$this->logger->error(
				'Giftcard transaction data missing from webhook payload',
				array(
					'data' => $data,
				)
			);
			return;
		}

		$giftcard_transaction = $data['giftcard_transaction'];

		$this->logger->debug(
			'Giftcard transaction created webhook processed',
			array(
				'giftcard_transaction' => $giftcard_transaction,
			)
		);
	}

	/**
	 * Clean up duplicates among this site's own subscriptions.
	 *
	 * Keeps one per event type, a marked one before a legacy one. Never touches a subscription
	 * this site cannot attribute to itself.
	 *
	 * @return bool
	 */
	public function cleanup_duplicate_webhooks(): bool {
		try {
			$existing_webhooks = $this->list_webhooks();
			$webhook_url       = $this->site_webhook_url();
			$identity          = $this->site_identity( false );
			$fingerprint       = self::key_fingerprint( self::current_api_key() );
			$webhook_groups    = array();

			foreach ( $existing_webhooks as $existing_webhook ) {
				if ( $this->owns_subscription( $existing_webhook, $webhook_url, $identity ) ) {
					$webhook_groups[ (string) $existing_webhook['event_type'] ][] = $existing_webhook;
				}
			}

			$deleted_count = 0;
			foreach ( $webhook_groups as $event_type => $webhooks ) {
				if ( count( $webhooks ) < 2 ) {
					continue;
				}

				$this->logger->debug( 'Found ' . count( $webhooks ) . ' duplicate webhooks for event type: ' . $event_type, array(), true );

				// Marked ones under the current key first, then other marked ones, so a legacy one, or
				// one left from before a key change, is what goes.
				usort(
					$webhooks,
					static function ( $a, $b ) use ( $fingerprint ): int {
						return self::keep_rank( (string) $a['name'], $fingerprint ) <=> self::keep_rank( (string) $b['name'], $fingerprint );
					}
				);
				array_shift( $webhooks );

				foreach ( $webhooks as $webhook ) {
					if ( $this->delete_subscription( $webhook ) ) {
						++$deleted_count;
					}
				}
			}

			if ( $deleted_count > 0 ) {
				$this->logger->debug( 'Cleaned up ' . $deleted_count . ' duplicate webhooks', array(), true );
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to cleanup duplicate webhooks: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Which of this site's leftover subscriptions to keep first while it can't POST: 0 for one tagged
	 * with a key (its tag is true), 1 for an untagged one.
	 *
	 * @param string $name The subscription name.
	 * @return int
	 */
	private static function leftover_rank( string $name ): int {
		return null !== self::fingerprint_of( $name ) ? 0 : 1;
	}

	/**
	 * Which of this site's duplicate subscriptions to keep first: 0 for one tagged with the current
	 * key, 1 for another marked one, 2 for a legacy one.
	 *
	 * @param string $name        The subscription name.
	 * @param string $fingerprint This site's key fingerprint.
	 * @return int
	 */
	private static function keep_rank( string $name, string $fingerprint ): int {
		if ( null === self::marker_of( $name ) ) {
			return 2;
		}

		return self::fingerprint_of( $name ) === $fingerprint ? 0 : 1;
	}

	/**
	 * Returns the required webhooks for the plugin
	 *
	 * `contact_created` is only required while "Create WooCommerce customers from
	 * Leat contacts" is on. A sync after it is turned off deletes the subscription,
	 * like any other WordPress webhook that is no longer required.
	 *
	 * @return array List of webhooks with their details
	 */
	public function get_required_webhooks(): array {
		$webhooks = self::REQUIRED_WEBHOOKS;

		if ( self::creates_customers_from_contacts() ) {
			$webhooks['contact_created'] = self::CONTACT_CREATED_WEBHOOK;
		}

		return $webhooks;
	}

	/**
	 * Whether "Create WooCommerce customers from Leat contacts" is on.
	 *
	 * @return bool
	 */
	public static function creates_customers_from_contacts(): bool {
		return 'on' === get_option( self::CONTACT_CUSTOMERS_OPTION, 'off' );
	}

	/**
	 * This site's own webhook subscriptions (see owns_subscription()).
	 *
	 * @return array List of webhooks with their details
	 */
	public function get_webhooks(): array {
		try {
			$existing_webhooks  = $this->list_webhooks();
			$webhook_url        = $this->site_webhook_url();
			$identity           = $this->site_identity( false );
			$wordpress_webhooks = array();

			$this->record_previous_address_subscriptions( $existing_webhooks, $webhook_url, $identity );

			foreach ( $existing_webhooks as $webhook ) {
				if ( $this->owns_subscription( $webhook, $webhook_url, $identity ) ) {
					$wordpress_webhooks[] = array(
						'id'         => $webhook['uuid'],
						'name'       => $webhook['name'],
						'event_type' => $webhook['event_type'],
						'url'        => $webhook['url'],
						'status'     => $webhook['status'],
					);
				}
			}

			return $wordpress_webhooks;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get webhooks: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * The account's webhook subscriptions, as one complete list.
	 *
	 * Fails closed: a sync, a removal or a take-over that works from a partial or malformed
	 * list could mistake a subscription for missing, and act on the rest.
	 *
	 * @return array<int, array<string, mixed>>
	 * @throws \RuntimeException When the answer is not one complete list.
	 */
	private function list_webhooks(): array {
		$response = $this->client->get( '/api/v3/oauth/clients/webhook-subscriptions' );
		$webhooks = $response->get_data();

		// A JSON list; array_is_list() is PHP 8.1.
		if ( ! is_array( $webhooks ) || array_values( $webhooks ) !== $webhooks ) {
			throw new \RuntimeException( 'Leat did not answer with a list of webhook subscriptions.' );
		}

		$meta = $response->get_meta();
		if ( is_array( $meta ) ) {
			$page      = (int) ( $meta['current_page'] ?? $meta['page'] ?? 1 );
			$more_page = isset( $meta['last_page'] ) && (int) $meta['last_page'] > $page;
			$next_link = ! empty( $meta['next'] ) || ! empty( $meta['links']['next'] ) || ! empty( $meta['next_page_url'] );
			if ( $more_page || $next_link ) {
				throw new \RuntimeException( 'Leat answered with one page of webhook subscriptions out of several.' );
			}
		}

		return $webhooks;
	}
}
