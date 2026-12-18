<?php
/**
 * Background refresh of members' points balance and tier.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Infrastructure\Repositories\LeatContactLoyaltyRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Services\CustomerLoyaltySnapshotStore;
use Leat\Logger;

/**
 * Refreshes the stored balance and tier of members whose copy is older than a day.
 *
 * Runs on Action Scheduler, one small step per action, each step a few seconds after the last,
 * so a refresh never makes a burst of calls to Leat or runs long in one request. A refresh starts
 * when the Customers list is opened while the copy is stale, and from the daily maintenance event
 * only on stores whose Customers list was opened in the last 30 days, so stores that never look at
 * the list make no calls for it.
 *
 * Two ways to read Leat, and each refresh takes the one that needs fewer calls:
 * - **Walk the contact list**, 100 contacts per call, each with balance and tier. Costs one call
 *   per 100 contacts in the tenant, which can hold many more contacts than this store's members
 *   (guest checkouts, other channels).
 * - **Read each stale member**: the contact and its tier, two calls per member.
 * The first list page is always read, as it tells how many contacts the tenant has.
 *
 * An unreachable Leat is retried three times with backoff; after that the refresh stops and the
 * next one starts an hour later at the earliest. The list keeps showing the stored values.
 */
class CustomerLoyaltyRefresh {

	/**
	 * Action Scheduler hook.
	 */
	public const HOOK = 'leat_customer_loyalty_refresh';

	/**
	 * Action Scheduler group.
	 */
	public const GROUP = 'leat-customers';

	/**
	 * Option holding the refresh state.
	 */
	public const STATE_OPTION = 'leat_customer_loyalty_refresh';

	/**
	 * Seconds between steps, to spread the calls to Leat.
	 */
	public const STEP_DELAY = 5;

	/**
	 * Members read per step when reading members one by one (two calls each).
	 */
	public const MEMBER_BATCH = 25;

	/**
	 * Seconds a members step may spend before it hands the rest of its batch to the next step,
	 * so a slow Leat cannot keep one action running past PHP's time limit.
	 */
	public const STEP_TIME_BUDGET = 20;

	/**
	 * Attempts per step while Leat cannot be reached.
	 */
	public const MAX_ATTEMPTS = 3;

	/**
	 * Option: unix time the Customers list was last opened.
	 */
	public const LIST_VIEWED_OPTION = 'leat_customers_list_viewed_at';

	/**
	 * The daily trigger only refreshes stores whose Customers list was opened this recently (30 days).
	 */
	public const DAILY_VIEW_WINDOW = 2592000;

	/**
	 * The list-viewed time is written at most this often, so list loads do not write on every request.
	 */
	private const VIEW_WRITE_INTERVAL = 3600;

	/**
	 * Seconds before a stopped refresh may start again.
	 */
	public const FAILED_COOLDOWN = 3600;

	/**
	 * Default age, in seconds, after which a stored balance and tier is read again (a day).
	 */
	public const DEFAULT_STALE_AFTER = 86400;

	/**
	 * Seconds to wait before each retry.
	 */
	private const RETRY_DELAYS = array( 60, 300, 900 );

	/**
	 * Leat contact list.
	 *
	 * @var LeatContactLoyaltyRepository
	 */
	private LeatContactLoyaltyRepository $contact_list;

	/**
	 * Leat contacts.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private LeatContactRepositoryInterface $contacts;

	/**
	 * Leat tiers.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private LeatTierRepositoryInterface $tiers;

	/**
	 * Stored balances and tiers.
	 *
	 * @var CustomerLoyaltySnapshotStore
	 */
	private CustomerLoyaltySnapshotStore $snapshots;

	/**
	 * Contact identities.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Returns the current unix time.
	 *
	 * @var callable|null
	 */
	private $clock;

	/**
	 * Constructor.
	 *
	 * @param LeatContactLoyaltyRepository   $contact_list   Leat contact list.
	 * @param LeatContactRepositoryInterface $contacts       Leat contacts.
	 * @param LeatTierRepositoryInterface    $tiers          Leat tiers.
	 * @param CustomerLoyaltySnapshotStore   $snapshots      Stored balances and tiers.
	 * @param ContactIdentityStore           $identity_store Contact identities.
	 * @param Logger                         $logger         Logger.
	 * @param callable|null                  $clock          Returns the current unix time; time() when omitted.
	 */
	public function __construct(
		LeatContactLoyaltyRepository $contact_list,
		LeatContactRepositoryInterface $contacts,
		LeatTierRepositoryInterface $tiers,
		CustomerLoyaltySnapshotStore $snapshots,
		ContactIdentityStore $identity_store,
		Logger $logger,
		?callable $clock = null
	) {
		$this->contact_list   = $contact_list;
		$this->contacts       = $contacts;
		$this->tiers          = $tiers;
		$this->snapshots      = $snapshots;
		$this->identity_store = $identity_store;
		$this->logger         = $logger;
		$this->clock          = $clock;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( self::HOOK, array( $this, 'run' ), 10, 1 );
		add_action( 'leat_daily_webhook_check', array( $this, 'maybe_start_daily' ) );
	}

	/**
	 * How old a stored balance and tier may be before a refresh reads it again.
	 *
	 * @return int Seconds.
	 */
	public function stale_after(): int {
		/**
		 * Filters how old a member's stored points balance and tier may get before the
		 * background refresh reads it again from Leat.
		 *
		 * @param int $seconds Seconds; a day by default.
		 */
		return max( self::FAILED_COOLDOWN, (int) apply_filters( 'leat_customer_loyalty_stale_after', self::DEFAULT_STALE_AFTER ) );
	}

	/**
	 * Start a refresh unless one is running or the stored copy is fresh enough.
	 *
	 * Cheap enough for a list request: one option read, and one Action Scheduler lookup at most.
	 *
	 * @return bool Whether a refresh is now running.
	 */
	public function maybe_start(): bool {
		if ( ! function_exists( 'as_enqueue_async_action' ) || ! function_exists( 'as_has_scheduled_action' ) ) {
			return false;
		}

		// Not hooked while the Leat connection is incomplete: nothing would run the steps.
		if ( false === has_action( self::HOOK, array( $this, 'run' ) ) ) {
			return false;
		}

		$state = $this->get_state();
		$now   = $this->now();

		if ( 'running' !== $state['status'] ) {
			if ( null !== $state['finished_at'] && $now - $state['finished_at'] < $this->stale_after() ) {
				return false;
			}
			if ( 'failed' === $state['status'] && null !== $state['failed_at'] && $now - $state['failed_at'] < self::FAILED_COOLDOWN ) {
				return false;
			}
		}

		if ( as_has_scheduled_action( self::HOOK, null, self::GROUP ) ) {
			return true;
		}

		$this->save_state(
			array(
				'status'      => 'running',
				'started_at'  => $now,
				'finished_at' => $state['finished_at'],
				'failed_at'   => null,
			)
		);
		// Unique, so two list loads at the same moment cannot start two refreshes.
		as_enqueue_async_action( self::HOOK, array( array( 'step' => 'start' ) ), self::GROUP, true );

		return true;
	}

	/**
	 * Record that the Customers list was opened. Called from the list request.
	 *
	 * @return void
	 */
	public function note_list_viewed(): void {
		$now  = $this->now();
		$last = (int) get_option( self::LIST_VIEWED_OPTION, 0 );
		if ( $now - $last >= self::VIEW_WRITE_INTERVAL ) {
			update_option( self::LIST_VIEWED_OPTION, $now, false );
		}
	}

	/**
	 * Daily trigger: start a refresh only for stores that use the Customers list.
	 *
	 * Without this, every connected store would read all its members from Leat each day,
	 * even when nobody looks at the list. Opening the list starts a refresh by itself.
	 *
	 * @return bool Whether a refresh is now running.
	 */
	public function maybe_start_daily(): bool {
		$viewed = (int) get_option( self::LIST_VIEWED_OPTION, 0 );
		if ( $viewed <= 0 || $this->now() - $viewed > self::DAILY_VIEW_WINDOW ) {
			return false;
		}

		return $this->maybe_start();
	}

	/**
	 * Whether a refresh is running and when the last one finished, for the list.
	 *
	 * @return array{refreshing: bool, refreshed_at: int|null, failed_at: int|null}
	 */
	public function status(): array {
		$state      = $this->get_state();
		$refreshing = 'running' === $state['status']
			&& function_exists( 'as_has_scheduled_action' )
			&& as_has_scheduled_action( self::HOOK, null, self::GROUP );

		return array(
			'refreshing'   => $refreshing,
			'refreshed_at' => $state['finished_at'],
			'failed_at'    => 'failed' === $state['status'] ? $state['failed_at'] : null,
		);
	}

	/**
	 * Run one step. Action Scheduler callback.
	 *
	 * @param mixed $args Step arguments: step ('start'|'sweep'|'members'), page, after, attempt.
	 * @return void
	 */
	public function run( $args = array() ): void {
		$args = is_array( $args ) ? $args : array();
		$step = isset( $args['step'] ) ? (string) $args['step'] : 'start';

		try {
			if ( 'sweep' === $step ) {
				$this->run_sweep( $args );
			} elseif ( 'members' === $step ) {
				$this->run_members( $args );
			} else {
				$this->run_start( $args );
			}
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Customer points and tier refresh failed: ' . $e->getMessage() );
			$this->fail();
		}
	}

	/**
	 * First step: read page 1 of the contact list, then choose how to go on.
	 *
	 * @param array $args Step arguments.
	 * @return void
	 */
	private function run_start( array $args ): void {
		$page = $this->contact_list->list_page( 1 );
		if ( 'ok' !== $page['status'] ) {
			$this->retry( $args );
			return;
		}

		$this->record_contacts( $page['contacts'] );

		if ( $page['last_page'] <= 1 ) {
			$this->finish();
			return;
		}

		// The choice below only needs to know whether there are at least half as many
		// stale members as pages left, so read no more than that.
		$stale = count( $this->stale_member_ids( 0, (int) ceil( ( $page['last_page'] - 1 ) / 2 ) ) );
		if ( 0 === $stale ) {
			$this->finish();
			return;
		}

		// Calls left: one per remaining list page, or two per stale member.
		if ( $page['last_page'] - 1 <= 2 * $stale ) {
			$this->schedule(
				array(
					'step' => 'sweep',
					'page' => 2,
				)
			);
		} else {
			$this->schedule(
				array(
					'step'  => 'members',
					'after' => 0,
				)
			);
		}
	}

	/**
	 * Walk step: read one page of the contact list.
	 *
	 * @param array $args Step arguments.
	 * @return void
	 */
	private function run_sweep( array $args ): void {
		$number = max( 2, (int) ( $args['page'] ?? 2 ) );
		$page   = $this->contact_list->list_page( $number );
		if ( 'ok' !== $page['status'] ) {
			$this->retry( $args );
			return;
		}

		$this->record_contacts( $page['contacts'] );

		if ( $number < $page['last_page'] && array() !== $page['contacts'] ) {
			$this->schedule(
				array(
					'step' => 'sweep',
					'page' => $number + 1,
				)
			);
			return;
		}

		$this->finish();
	}

	/**
	 * Member step: read the next batch of stale members one by one.
	 *
	 * @param array $args Step arguments.
	 * @return void
	 */
	private function run_members( array $args ): void {
		$after = max( 0, (int) ( $args['after'] ?? 0 ) );
		$batch = array_slice(
			array_values(
				array_filter(
					$this->stale_member_ids( $after, self::MEMBER_BATCH ),
					static function ( int $id ) use ( $after ): bool {
						return $id > $after;
					}
				)
			),
			0,
			self::MEMBER_BATCH
		);

		if ( array() === $batch ) {
			$this->finish();
			return;
		}

		$started = $this->now();
		foreach ( $batch as $user_id ) {
			if ( $after > (int) ( $args['after'] ?? 0 ) && $this->now() - $started >= self::STEP_TIME_BUDGET ) {
				break;
			}

			$uuid = $this->identity_store->get_cached_uuid( $user_id );
			if ( null !== $uuid ) {
				$contact = $this->contacts->get_by_uuid_status( $uuid );
				if ( 'unavailable' === $contact['status'] ) {
					// Members read so far are fresh now, so a retry picks up where this stopped.
					$this->retry( array_merge( $args, array( 'after' => $after ) ) );
					return;
				}

				if ( 'ok' === $contact['status'] ) {
					$tier = $this->tiers->get_by_contact_uuid_status( $uuid );
					if ( 'ok' !== $tier['status'] ) {
						$this->retry( array_merge( $args, array( 'after' => $after ) ) );
						return;
					}

					$this->snapshots->record(
						$user_id,
						(int) ( $contact['contact']['balance']['credits'] ?? 0 ),
						self::tier_from_formatted( $tier['tier'] ),
						$this->now(),
						LeatContactLoyaltyRepository::engagement_from_values( (array) ( $contact['contact']['attributes'] ?? array() ) )
					);
				}
			}

			$after = $user_id;
		}

		$this->schedule(
			array(
				'step'  => 'members',
				'after' => $after,
			)
		);
	}

	/**
	 * Store the balance and tier of the listed contacts that are members here.
	 *
	 * @param list<array{uuid: string, credits: int, tier: array{uuid: string, name: string}|null, engagement: array{last_activity: int|null, credits_received: int|null}}> $contacts Contacts.
	 * @return void
	 */
	private function record_contacts( array $contacts ): void {
		if ( array() === $contacts ) {
			return;
		}

		$by_uuid = array();
		foreach ( $contacts as $contact ) {
			$by_uuid[ $contact['uuid'] ] = $contact;
		}

		$now = $this->now();
		foreach ( $this->snapshots->find_user_ids_by_uuids( array_keys( $by_uuid ) ) as $uuid => $user_ids ) {
			$contact = $by_uuid[ $uuid ] ?? null;
			if ( null === $contact ) {
				continue;
			}
			foreach ( $user_ids as $user_id ) {
				$this->snapshots->record( (int) $user_id, $contact['credits'], $contact['tier'], $now, $contact['engagement'] );
			}
		}
	}

	/**
	 * Members whose stored copy predates the running refresh, lowest ID first.
	 *
	 * @param int $after Only members with a higher ID.
	 * @param int $limit At most this many.
	 * @return int[]
	 */
	private function stale_member_ids( int $after, int $limit ): array {
		$state  = $this->get_state();
		$cutoff = null !== $state['started_at'] ? $state['started_at'] : $this->now();

		return $this->snapshots->stale_member_ids( $cutoff, $after, $limit );
	}

	/**
	 * A tier as the snapshot stores it, from the tier repository's format.
	 *
	 * @param mixed $tier Formatted tier (uuid under `id`) or null.
	 * @return array{uuid: string, name: string}|null
	 */
	public static function tier_from_formatted( $tier ): ?array {
		if ( ! is_array( $tier ) || empty( $tier['id'] ) ) {
			return null;
		}

		return array(
			'uuid' => (string) $tier['id'],
			'name' => (string) ( $tier['name'] ?? '' ),
		);
	}

	/**
	 * Run the same step again later, or stop after the last attempt.
	 *
	 * @param array $args Step arguments.
	 * @return void
	 */
	private function retry( array $args ): void {
		$attempt = (int) ( $args['attempt'] ?? 0 ) + 1;
		if ( $attempt >= self::MAX_ATTEMPTS ) {
			$this->logger->warning( 'Leat could not be reached; the customer points and tier refresh stopped', array( 'step' => $args['step'] ?? 'start' ) );
			$this->fail();
			return;
		}

		$args['attempt'] = $attempt;
		$this->schedule( $args, self::RETRY_DELAYS[ min( $attempt, count( self::RETRY_DELAYS ) ) - 1 ] );
	}

	/**
	 * Schedule a step. Next steps are built fresh; only a retry carries an attempt count.
	 *
	 * @param array $args  Step arguments.
	 * @param int   $delay Seconds from now.
	 * @return void
	 */
	private function schedule( array $args, int $delay = self::STEP_DELAY ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			$this->fail();
			return;
		}

		as_schedule_single_action( $this->now() + $delay, self::HOOK, array( $args ), self::GROUP );
	}

	/**
	 * Mark the refresh finished.
	 *
	 * @return void
	 */
	private function finish(): void {
		$state = $this->get_state();
		$this->save_state(
			array(
				'status'      => 'idle',
				'started_at'  => $state['started_at'],
				'finished_at' => $this->now(),
				'failed_at'   => null,
			)
		);
	}

	/**
	 * Mark the refresh stopped.
	 *
	 * @return void
	 */
	private function fail(): void {
		$state = $this->get_state();
		$this->save_state(
			array(
				'status'      => 'failed',
				'started_at'  => $state['started_at'],
				'finished_at' => $state['finished_at'],
				'failed_at'   => $this->now(),
			)
		);
	}

	/**
	 * The stored refresh state.
	 *
	 * @return array{status: string, started_at: int|null, finished_at: int|null, failed_at: int|null}
	 */
	public function get_state(): array {
		$state = get_option( self::STATE_OPTION, array() );
		$state = is_array( $state ) ? $state : array();

		$int = static function ( $value ): ?int {
			return is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
		};

		return array(
			'status'      => isset( $state['status'] ) && in_array( $state['status'], array( 'idle', 'running', 'failed' ), true ) ? $state['status'] : 'idle',
			'started_at'  => $int( $state['started_at'] ?? null ),
			'finished_at' => $int( $state['finished_at'] ?? null ),
			'failed_at'   => $int( $state['failed_at'] ?? null ),
		);
	}

	/**
	 * Store the refresh state.
	 *
	 * @param array $state State.
	 * @return void
	 */
	private function save_state( array $state ): void {
		update_option( self::STATE_OPTION, $state, false );
	}

	/**
	 * Current unix time.
	 *
	 * @return int
	 */
	private function now(): int {
		return null !== $this->clock ? (int) call_user_func( $this->clock ) : time();
	}
}
