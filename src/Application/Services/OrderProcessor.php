<?php
/**
 * Order processor.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Services\RewardOrderStatuses;
use WC_Order;
use Leat\Settings;
use Leat\Logger;
use Leat\Utils\OrderNotes;
use Leat\Traits\LogsExceptions;
use Leat\Traits\RunsOnInit;
use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Domain\Services\OrderService;
use Leat\Application\Services\OrderReturnService;
use Leat\Domain\Interfaces\WPContactRepositoryInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Automattic\WooCommerce\StoreApi\Payments\PaymentContext;
use Automattic\WooCommerce\StoreApi\Payments\PaymentResult;

/**
 * Handles order processing operations for the loyalty system.
 *
 * This class manages order-related operations including attribute synchronization,
 * credit processing, and checkout handling for both registered users and guest customers.
 *
 * @package Leat\Application\Services
 */
class OrderProcessor {

	use LogsExceptions;
	use RunsOnInit;

	/**
	 * Order meta recording that a guest checkout matched a contact that already existed.
	 */
	private const CONTACT_PRE_EXISTING_META = '_leat_contact_preexisting';

	/**
	 * Order meta saved just before the points award is sent to Leat, and removed once
	 * Leat's answer settles it: array{sent_at: int, state: string, detail?: string}.
	 *
	 * Leat's process call is not idempotent, so while this is stored without award
	 * evidence the award is never sent again: Leat may have awarded the points.
	 */
	public const AWARD_CHECKPOINT_META = '_leat_award_checkpoint';

	/**
	 * Checkpoint state while the award is on its way to Leat.
	 */
	private const AWARD_SENDING = 'sending';

	/**
	 * Checkpoint state once the merchant was told the award is unconfirmed.
	 */
	private const AWARD_UNCONFIRMED = 'unconfirmed';

	/**
	 * Order meta saved when Leat answered the award with `nothing` / `skipped`:
	 * array{type: 'nothing', reason: string, at: int}.
	 *
	 * Leat processed the order and booked nothing on that call, either because the order
	 * earns no points or because its points were booked by an earlier call; only Leat's
	 * English reason tells the two apart, so the plugin does not. Either way the award is
	 * settled and is never sent again.
	 */
	public const AWARD_OUTCOME_META = '_leat_award_outcome';

	/**
	 * How the unconfirmed checkpoint's detail starts when Leat's answer was read but is not
	 * one this plugin records; the rest is that answer as JSON. From 5.7.0 until 5.14.2 a
	 * `nothing` answer was recorded this way too.
	 */
	private const UNRECORDED_ANSWER_PREFIX = 'Leat answered with a result this plugin does not record: ';

	/**
	 * Action Scheduler hook that retries an award that found its order busy.
	 */
	public const AWARD_RETRY_HOOK = 'leat_retry_order_award';

	/**
	 * Action Scheduler group for AWARD_RETRY_HOOK.
	 */
	public const AWARD_RETRY_GROUP = 'leat-order-awards';

	/**
	 * Order meta: how many award sends in a row provably never reached Leat (or met its maintenance answer).
	 */
	public const AWARD_SEND_FAILURES_META = '_leat_award_send_failures';

	/**
	 * Order meta: the first reward status the order reached, without "wc-".
	 *
	 * Written by RewardStatusRecorder as the status is saved, before the award is attempted,
	 * so a replay can tell a status the order really reached from one it skipped. Orders from
	 * before 5.10.0 have none.
	 */
	public const REWARD_STATUS_REACHED_META = '_leat_reward_status_reached';

	/**
	 * Prefix of the WooCommerce hook that fires when an order reaches a status.
	 */
	private const ORDER_STATUS_HOOK_PREFIX = 'woocommerce_order_status_';

	/**
	 * How many times an award that never reached Leat is retried automatically, CHECK_DELAY further apart each time.
	 */
	public const AWARD_SEND_RETRIES = 3;

	/**
	 * Per-Order lock, shared with the order-return services, so one request at a time awards an order.
	 *
	 * @var OrderLock
	 */
	private $order_lock;

	/**
	 * Orders whose award this request already handed to a retry.
	 *
	 * @var array<int, bool>
	 */
	private $deferred_awards = array();

	/**
	 * Orders whose award or Loyalty Order creation this request left because another request held them.
	 *
	 * @var array<int, bool>
	 */
	private $busy_orders = array();

	/**
	 * Orders whose award this request recorded as unconfirmed.
	 *
	 * @var array<int, bool>
	 */
	private $newly_unconfirmed = array();

	/**
	 * Orders whose award this request settled with Leat's `nothing` answer.
	 *
	 * @var array<int, bool>
	 */
	private $newly_settled = array();

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Earn Rules service instance.
	 *
	 * @var WPContactRepositoryInterface
	 */
	private $wp_contact_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Order service instance.
	 *
	 * @var OrderService
	 */
	private $order_service;

	/**
	 * Order return service instance.
	 *
	 * @var OrderReturnService
	 */
	private $order_return_service;

	/**
	 * Store-wide loyalty exclusions.
	 *
	 * @var LoyaltyExclusions
	 */
	private $exclusions;

	/**
	 * Constructor.
	 *
	 * @param Logger                       $logger                  Logger instance.
	 * @param LeatContactRepository        $leat_contact_repository Contact repository instance.
	 * @param WPContactRepositoryInterface $wp_contact_repository   WP contact repository instance.
	 * @param Settings                     $settings                Settings instance.
	 * @param OrderService                 $order_service           Order service instance.
	 * @param OrderReturnService           $order_return_service    Order return service instance.
	 * @param LoyaltyExclusions|null       $exclusions              Store-wide loyalty exclusions; built from the settings when omitted.
	 * @param OrderLock|null               $order_lock              Per-Order lock; one on ExpiringOptionLock when omitted.
	 */
	public function __construct(
		Logger $logger,
		LeatContactRepository $leat_contact_repository,
		WPContactRepositoryInterface $wp_contact_repository,
		Settings $settings,
		OrderService $order_service,
		OrderReturnService $order_return_service,
		?LoyaltyExclusions $exclusions = null,
		?OrderLock $order_lock = null
	) {
		$this->logger                  = $logger;
		$this->leat_contact_repository = $leat_contact_repository;
		$this->wp_contact_repository   = $wp_contact_repository;
		$this->settings                = $settings;
		$this->order_service           = $order_service;
		$this->order_return_service    = $order_return_service;
		$this->exclusions              = $exclusions ?? new LoyaltyExclusions( $settings );
		$this->order_lock              = $order_lock ?? new OrderLock( new ExpiringOptionLock() );
	}

	/**
	 * Initialize the order processor by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Settings must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_hooks' ) );

		// Priority 10, so leat_reward_order_statuses filters added early on 'init' still apply.
		$this->run_on_init( array( $this, 'maybe_register_reward_status_hooks' ), 10 );

		// Registered whatever the setting, so a retry scheduled before order processing was switched off
		// still finds its callback. While disconnected, PendingLeatActions stands in and re-queues it.
		add_action( self::AWARD_RETRY_HOOK, array( $this, 'handle_award_retry' ), 10, 3 );
	}

	/**
	 * Register the order hooks, unless order processing is switched off.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( 'on' !== $this->settings->get_setting_value_by_id( 'enable_order_processing' ) ) {
			return;
		}

		// Create orders when they reach on-hold status (earlier than processing).
		add_action( 'woocommerce_order_status_on-hold', array( $this, 'create_order_in_leat' ), 10, 1 );

		// Also create orders when they reach processing status (in case they skip on-hold).
		add_action( 'woocommerce_order_status_processing', array( $this, 'create_order_in_leat' ), 10, 1 );

		// Register checkout processing hooks.
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'handle_checkout_order_processed' ), 10, 1 );
		add_action( 'woocommerce_rest_checkout_process_payment_with_context', array( $this, 'handle_blocks_checkout_order_processed' ), 10, 2 );
	}

	/**
	 * Register the reward order status hooks, unless order processing is switched off.
	 *
	 * @return void
	 */
	public function maybe_register_reward_status_hooks(): void {
		if ( 'on' !== $this->settings->get_setting_value_by_id( 'enable_order_processing' ) ) {
			return;
		}

		$this->register_reward_status_hooks();
	}

	/**
	 * Register hooks for reward order statuses.
	 *
	 * Runs on 'init' to ensure theme filters are loaded.
	 *
	 * @return void
	 */
	public function register_reward_status_hooks(): void {
		foreach ( $this->get_reward_statuses() as $status ) {
			add_action( 'woocommerce_order_status_' . $status, array( $this, 'process_order_in_leat' ), 10, 1 );
		}
	}

	/**
	 * Whether orders from guests are sent to Leat.
	 *
	 * @return bool
	 */
	private function include_guests(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( 'include_guests' );
	}

	/**
	 * Whether guest orders only earn credits when the email belongs to a known contact.
	 *
	 * @return bool
	 */
	private function only_reward_known_contacts(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( 'only_reward_known_contacts' );
	}

	/**
	 * Get the (filtered, normalized) order statuses that trigger points/rewards.
	 *
	 * Shared by hook registration and single-order replay so both use the
	 * exact same status list.
	 *
	 * @return string[] Array of order statuses (without 'wc-' prefix).
	 */
	public function get_reward_statuses(): array {
		return self::reward_statuses_for( $this->settings );
	}

	/**
	 * The order statuses that award points under these settings, as get_reward_statuses() gives them.
	 *
	 * Static so services that must not depend on OrderProcessor (RewardStatusRecorder, which runs
	 * while disconnected too) read the same list.
	 *
	 * @param Settings $settings The settings.
	 * @return string[] Array of order statuses (without 'wc-' prefix).
	 */
	public static function reward_statuses_for( Settings $settings ): array {
		$statuses = self::filter_reward_statuses( $settings->get_setting_value_by_id( RewardOrderStatuses::SETTING_ID ) );

		// A status that takes points back never awards them, whatever the order its hooks run in.
		return array_values( array_diff( $statuses, self::withdraw_statuses_for( $settings ) ) );
	}

	/**
	 * The statuses that take points back (withdraw_order_statuses), without "wc-".
	 *
	 * @return string[]
	 */
	private function withdraw_statuses(): array {
		return self::withdraw_statuses_for( $this->settings );
	}

	/**
	 * The statuses that take points back under these settings, without "wc-".
	 *
	 * @param Settings $settings The settings.
	 * @return string[]
	 */
	private static function withdraw_statuses_for( Settings $settings ): array {
		return RewardOrderStatuses::from_setting( $settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? array( 'refunded' => 'on' ) );
	}

	/**
	 * The reward status a replay awards the order under, or null when it is owed nothing.
	 *
	 * The order's current status when that awards points. Otherwise a reward status it reached
	 * earlier ({@see self::reward_status_reached_earlier()}).
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null Status without "wc-".
	 */
	public function replay_reward_status( \WC_Order $order ): ?string {
		$current = (string) $order->get_status();

		if ( in_array( $current, $this->get_reward_statuses(), true ) ) {
			return $current;
		}

		return $this->reward_status_reached_earlier( $order );
	}

	/**
	 * The reward status the order reached earlier, when it has moved on to another paid status.
	 *
	 * The first reward status the order reached is recorded on it ({@see self::REWARD_STATUS_REACHED_META}),
	 * and when it is, only that counts, if it still awards points. An order from before that record
	 * (5.10.0) can only be told to have reached Completed, from WooCommerce's completion date. Its
	 * paid date says nothing about Processing: WooCommerce sets it on an order that goes straight to
	 * Completed too. An order now in a status that takes points back, or no longer paid, has not earned.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null Status without "wc-".
	 */
	public function reward_status_reached_earlier( \WC_Order $order ): ?string {
		if ( in_array( $order->get_status(), $this->withdraw_statuses(), true ) || ! $order->is_paid() ) {
			return null;
		}

		$statuses = $this->get_reward_statuses();
		$reached  = self::recorded_reward_statuses( $order );

		if ( array() !== $reached ) {
			foreach ( $reached as $status ) {
				if ( in_array( $status, $statuses, true ) ) {
					return $status;
				}
			}

			return null;
		}

		return in_array( 'completed', $statuses, true ) && null !== $order->get_date_completed() ? 'completed' : null;
	}

	/**
	 * The reward statuses recorded as reached on the order.
	 *
	 * @param \WC_Order $order The order.
	 * @return string[]
	 */
	private static function recorded_reward_statuses( \WC_Order $order ): array {
		$status = self::status_slug( $order->get_meta( self::REWARD_STATUS_REACHED_META ) );

		return '' === $status ? array() : array( $status );
	}

	/**
	 * One order status, as recorded on an order or carried by a retry: its slug without "wc-".
	 *
	 * Not read as a settings value: a slug such as "2" or "true" is a status here, not JSON.
	 *
	 * @param mixed $value The status.
	 * @return string '' when it is not a status.
	 */
	public static function status_slug( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$status = sanitize_key( $value );

		return 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
	}

	/**
	 * The reward status whose WooCommerce hook is running, or null outside one.
	 *
	 * @return string|null Status without "wc-".
	 */
	private function running_reward_status_hook(): ?string {
		$hook = (string) current_filter();

		if ( 0 !== strpos( $hook, self::ORDER_STATUS_HOOK_PREFIX ) ) {
			return null;
		}

		$status = substr( $hook, strlen( self::ORDER_STATUS_HOOK_PREFIX ) );

		return in_array( $status, $this->get_reward_statuses(), true ) ? $status : null;
	}

	/**
	 * Turn the configured reward status into the filtered, normalized status list.
	 *
	 * Static so services that OrderProcessor itself depends on (such as
	 * OrderReturnService) can read the same list without a circular dependency.
	 *
	 * Every stored shape is read (see RewardOrderStatuses). With nothing selected, orders earn
	 * on Completed, so a store never stops awarding points by accident.
	 *
	 * @param mixed $reward_status The `reward_order_statuses` setting value.
	 * @return string[] Array of order statuses (without 'wc-' prefix).
	 */
	public static function filter_reward_statuses( $reward_status ): array {
		$statuses = RewardOrderStatuses::from_setting( $reward_status );
		if ( array() === $statuses ) {
			$statuses = array( RewardOrderStatuses::DEFAULT_STATUS );
		}

		/**
		 * Filters the order statuses that trigger points/rewards.
		 *
		 * Use this filter to add additional order statuses that should award points.
		 *
		 * @since 3.2.2
		 *
		 * @param string[] $statuses Array of order statuses (without 'wc-' prefix).
		 *
		 * @example Add 'processing' status in addition to the configured statuses:
		 * ```php
		 * add_filter( 'leat_reward_order_statuses', function( $statuses ) {
		 *     $statuses[] = 'processing';
		 *     return $statuses;
		 * } );
		 * ```
		 */
		$reward_statuses = apply_filters( 'leat_reward_order_statuses', $statuses );

		return array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $reward_statuses ) ) ) );
	}

	/**
	 * Creates an order in Leat when it reaches on-hold or processing status.
	 *
	 * Runs under the order's lock and checks for the Loyalty Order inside it, so two
	 * requests never create two. When another request holds the order this one
	 * leaves it: the award creates the Loyalty Order itself if it is still missing.
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return bool True when the order was created in Leat (or already existed there); false when skipped, busy or failed.
	 */
	public function create_order_in_leat( $order_id ): bool {
		$order_id = (int) $order_id;
		$result   = false;

		try {
			$ran = $this->order_lock->run(
				$order_id,
				function () use ( $order_id, &$result ) {
					$result = $this->create_order_locked( $order_id );
				}
			);
		} catch ( OrderLockLost $e ) {
			$this->logger->warning( 'This request lost the order\'s lock while creating its Loyalty Order', array( 'order_id' => $order_id ) );
			$ran = false;
		}

		if ( ! $ran ) {
			$this->busy_orders[ $order_id ] = true;
			$this->logger->info( 'Another request is working on this order; leaving the Loyalty Order to it or to the award', array( 'order_id' => $order_id ) );
			return false;
		}

		return $result;
	}

	/**
	 * Create the Loyalty Order, on an order whose lock this request holds.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return bool
	 * @throws OrderLockLost When this request lost the order's lock.
	 */
	private function create_order_locked( int $order_id ): bool {
		$order = null;

		try {
			$order = \wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order ) {
				return false;
			}

			// Read fresh: another request may have created the Loyalty Order since this one first read the order.
			$order->read_meta_data( true );

			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests() ) {
				return false;
			}

			// Check if customer opted in to loyalty program.
			if ( ! CheckoutOptInService::has_customer_opted_in( $order ) ) {
				$this->logger->info( "Customer did not opt-in to loyalty program for order {$order_id}" );
				return false;
			}

			$uuid = $this->get_order_uuid( $order, $guest_checkout );

			if ( ! $uuid ) {
				// This is expected when "Only reward known contacts" is ON and contact doesn't exist.
				// No need to throw an error, just log and return gracefully.
				// Note: We don't add an order note here because it's already added during checkout processing.
				$this->logger->info( "No contact UUID found for order {$order_id}. Skipping loyalty order creation." );
				return false;
			}

			// Check if order has already been created in Leat.
			if ( $order->get_meta( '_leat_order_uuid' ) ) {
				// Order already exists in Leat.
				return true;
			}

			if ( $guest_checkout ) {
				// A guest's typed name proves nothing about who owns the address, so it is
				// not written onto a contact that existed before this checkout either.
				if ( 'yes' !== $order->get_meta( self::CONTACT_PRE_EXISTING_META ) ) {
					$this->leat_contact_repository->update_with_guest_attributes( $uuid, $order );
				}
			} else {
				$this->leat_contact_repository->update_with_user_attributes( $uuid, $user_id );
			}

			// Contact sync above is unchanged for excluded customers; only the order is not sent.
			if ( $this->skip_if_excluded( $order ) ) {
				return false;
			}

			$this->order_lock->assert_held( $order_id );

			// Create the order in Leat.
			$result = $this->order_service->create_order( $order, $uuid );

			if ( ! $result ) {
				$this->logger->error( "Failed to create order {$order->get_id()} in Leat" );
				OrderNotes::add_error( $order, 'Failed to create loyalty order.' );
				return false;
			}

			// Created: saved whatever happened to the lease, so the award never creates a second one.
			$order_uuid = $result['uuid'] ?? null;
			if ( $order_uuid ) {
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );

				// Store line item UUIDs for potential returns.
				if ( isset( $result['line_items'] ) ) {
					$this->order_return_service->store_line_item_uuids( $order, $result, true );
				}

				$order->save();
				OrderNotes::add_success( $order, __( 'Created loyalty order', 'leat-crm' ) );
				return true;
			}

			return false;
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error creating order in Leat: ' . $th->getMessage() );
			if ( $order instanceof \WC_Order ) {
				OrderNotes::add_error( $order, 'Error creating loyalty order: ' . $th->getMessage() );
			}
			return false;
		}
	}

	/**
	 * Processes an order in Leat to award points when it reaches the configured status.
	 *
	 * Leat's process call is not idempotent: every call awards the order's points
	 * again. So the award runs under the order's lock, decides whether it is owed
	 * only after taking it, and is sent at most once until Leat's answer settles
	 * it ({@see self::AWARD_CHECKPOINT_META}). An order another request is working
	 * on is retried later ({@see self::AWARD_RETRY_HOOK}), never dropped.
	 *
	 * The status that triggered the award, the running hook's or the one a replay passes, is
	 * carried by any retry, so a retry still awards after the order moved on to a status that
	 * doesn't.
	 *
	 * @param  int    $order_id WooCommerce order ID.
	 * @param  string $trigger  The reward status the award is for, without "wc-"; '' for the running hook's status, else the order's status.
	 * @return bool True when points were awarded, Leat answered `nothing`, or the award was already settled; false when skipped, failed, unconfirmed or retried later.
	 */
	public function process_order_in_leat( $order_id, $trigger = '' ): bool {
		$order_id = (int) $order_id;
		$trigger  = is_string( $trigger ) ? $trigger : '';

		if ( '' === $trigger ) {
			$trigger = (string) $this->running_reward_status_hook();
		}

		return $this->award( $order_id, 0, $trigger );
	}

	/**
	 * Retry an award that found its order busy, from Action Scheduler.
	 *
	 * Only while order processing is on and the order is still in a status that
	 * awards points, as when the status hook fired: an order that moved on is
	 * awarded again by the hook when it comes back.
	 *
	 * A retry carries the status that triggered the award. When that status awards points, the
	 * retry awards even though the order has moved on (Processing to Completed with only
	 * Processing ticked, say), unless it is now in a status that takes points back or is no
	 * longer paid. A retry scheduled before the status was carried awards as it did then: only
	 * while the order is still in a status that awards points.
	 *
	 * @param int    $order_id The order ID.
	 * @param int    $attempt  Which retry this is, from 1.
	 * @param string $status   The status that triggered the award, without "wc-"; '' for older retries.
	 * @return void
	 */
	public function handle_award_retry( $order_id, $attempt = 1, $status = '' ): void {
		$order_id = (int) $order_id;

		// A queue runner can run several retries in one request; each must be able to defer again.
		$this->deferred_awards = array();

		if ( 'on' !== $this->settings->get_setting_value_by_id( 'enable_order_processing' ) ) {
			return;
		}

		$order = \wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$rewarding = $this->get_reward_statuses();
		$current   = $order->get_status();
		$trigger   = self::status_slug( $status );

		$owed = in_array( $current, $rewarding, true )
			|| ( '' !== $trigger
				&& in_array( $trigger, $rewarding, true )
				&& ! in_array( $current, $this->withdraw_statuses(), true )
				&& $order->is_paid() );

		if ( ! $owed ) {
			$this->logger->info(
				'Order left the statuses that award points before its award was retried; not awarding',
				array(
					'order_id' => $order_id,
					'status'   => $current,
					'trigger'  => $trigger,
				)
			);

			return;
		}

		$this->award( $order_id, max( 1, (int) $attempt ), '' !== $trigger ? $trigger : $current );
	}

	/**
	 * Award an order's points under its lock, or retry later when another request holds it.
	 *
	 * The points-awarded action and the reward log run after the lock is released,
	 * so ReturnHandler's catch-up, which takes the same lock, runs straight away.
	 *
	 * @param int    $order_id The order ID.
	 * @param int    $attempt  How many times the award was retried already.
	 * @param string $trigger  The status that triggered the award; '' for the order's status when a retry is scheduled.
	 * @return bool
	 */
	private function award( int $order_id, int $attempt, string $trigger = '' ): bool {
		$order = \wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		try {
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests() ) {
				return false;
			}

			// Check if customer opted in to loyalty program.
			if ( ! CheckoutOptInService::has_customer_opted_in( $order ) ) {
				$this->logger->info( "Customer did not opt-in to loyalty program for order {$order_id}" );
				return false;
			}

			// Evidence is only ever added, so this needs no lock. It is checked again under it.
			if ( $this->are_credits_already_issued( $order ) ) {
				return true;
			}
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing order in Leat: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty order: ' . $th->getMessage() );
			return false;
		}

		$result  = false;
		$awarded = null;

		try {
			$ran = $this->order_lock->run(
				$order_id,
				function () use ( $order_id, $trigger, &$result, &$awarded ) {
					$result = $this->award_locked( $order_id, $awarded, $trigger );
				}
			);
		} catch ( OrderLockLost $e ) {
			// Whatever was sent left its checkpoint stored, so the retry never sends it again.
			$this->logger->warning( 'This request lost the order\'s lock while awarding its points; retrying later', array( 'order_id' => $order_id ) );
			$ran = false;
		}

		if ( ! $ran ) {
			$this->busy_orders[ $order_id ] = true;
			$this->defer_award( $order_id, $attempt + 1, $trigger );
			return false;
		}

		if ( isset( $this->newly_unconfirmed[ $order_id ] ) ) {
			unset( $this->newly_unconfirmed[ $order_id ] );

			/**
			 * Fires once an order's points award was recorded as unconfirmed: Leat may have awarded.
			 *
			 * ReturnHandler takes back the points for items refunded before the award, as
			 * after a confirmed one. If Leat did award, those units come back; if it did
			 * not, Leat holds the return on the unprocessed order and moves no points.
			 *
			 * @since 5.7.1
			 *
			 * @param int $order_id The WooCommerce order ID.
			 */
			do_action( ReturnHandler::AWARD_UNCONFIRMED_HOOK, $order_id );
		}

		if ( isset( $this->newly_settled[ $order_id ] ) ) {
			unset( $this->newly_settled[ $order_id ] );

			/**
			 * Internal: fires once Leat answered an order's award with `nothing`, and the outcome is saved.
			 *
			 * Not an extension point. ReturnHandler returns the items refunded before the award:
			 * `nothing` can mean the points were booked by an earlier call, and when there are
			 * none Leat answers the return with `nothing` too.
			 *
			 * @param int $order_id The WooCommerce order ID.
			 */
			do_action( ReturnHandler::AWARD_SETTLED_HOOK, $order_id );
		}

		if ( null !== $awarded ) {
			/**
			 * Fires once Leat confirmed an order's points award and the evidence is saved.
			 *
			 * ReturnHandler uses it to take back the points for items refunded before the
			 * award: Leat awards on the order as first sent, and refused to return them
			 * while it had not processed the order.
			 *
			 * @since 5.7.0
			 *
			 * @param int $order_id The WooCommerce order ID.
			 */
			do_action( ReturnHandler::POINTS_AWARDED_HOOK, $order_id );

			// Log to WordPress user if applicable.
			if ( $awarded['user_id'] && $awarded['points'] > 0 ) {
				// Note: We no longer have earn_rule_id in the new API.
				// This may need to be adjusted based on business requirements.
				$this->wp_contact_repository->add_reward_log( $awarded['user_id'], 0, $awarded['points'] );
			}
		}

		return $result;
	}

	/**
	 * Award an order's points, on an order whose lock this request holds.
	 *
	 * @param int                                   $order_id The order ID.
	 * @param array{user_id: int, points: int}|null $awarded  Set when Leat confirmed the award and its evidence is saved.
	 * @param string                                $trigger  The status that triggered the award, carried by any retry.
	 * @return bool
	 * @throws OrderLockLost When this request lost the order's lock; award() retries it.
	 */
	private function award_locked( int $order_id, ?array &$awarded, string $trigger = '' ): bool {
		$order = null;

		try {
			// Read fresh: another request may have saved the award since this one first read the order.
			$order = \wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order ) {
				return false;
			}

			$order->read_meta_data( true );

			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $this->are_credits_already_issued( $order ) ) {
				return true;
			}

			$checkpoint = $order->get_meta( self::AWARD_CHECKPOINT_META );

			if ( is_array( $checkpoint ) && ! empty( $checkpoint ) ) {
				// Sent before, and Leat's answer never settled it: Leat may have awarded.
				$this->note_award_unconfirmed( $order, $checkpoint );
				return false;
			}

			// Get the order UUID from Leat.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				// Order doesn't exist in Leat yet, we need to create it first.
				$uuid = $this->get_order_uuid( $order, $guest_checkout );

				if ( ! $uuid ) {
					// This is expected when "Only reward known contacts" is ON and contact doesn't exist.
					// No need to throw an error, just log and return gracefully.
					$this->logger->info( "No contact UUID found for order {$order_id}. Skipping loyalty order processing." );
					return false;
				}

				if ( $this->skip_if_excluded( $order ) ) {
					return false;
				}

				$this->order_lock->assert_held( $order_id );

				// Create the order.
				$create_result = $this->order_service->create_order( $order, $uuid );

				if ( ! $create_result || ! isset( $create_result['uuid'] ) ) {
					$this->logger->error( "Failed to create order {$order->get_id()} in Leat" );
					OrderNotes::add_error( $order, 'Failed to create loyalty order.', $this->order_service->get_last_error() );
					return false;
				}

				// Created: saved whatever happened to the lease, so a later attempt never creates a second one.
				$order_uuid = $create_result['uuid'];
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );

				// Store line item UUIDs for potential returns, as create_order_in_leat() does:
				// an order that reaches the reward status without being created earlier lands here,
				// and without them a refund or cancellation can't tell Leat which lines to return.
				if ( isset( $create_result['line_items'] ) ) {
					$this->order_return_service->store_line_item_uuids( $order, $create_result, true );
				}

				$order->save();
			}

			$this->order_lock->assert_held( $order_id );

			// Stored before the call, so an answer lost to a timeout or a crash never lets the award be sent twice.
			$award_checkpoint = array(
				'sent_at' => time(),
				'state'   => self::AWARD_SENDING,
			);
			$order->update_meta_data( self::AWARD_CHECKPOINT_META, $award_checkpoint );

			if ( ! ConfirmedOrderSave::save( $order, self::AWARD_CHECKPOINT_META, $award_checkpoint ) ) {
				$this->logger->error( "Could not store the award checkpoint for order {$order_id}; the award was not sent to Leat." );
				OrderNotes::add_error( $order, 'Failed to process loyalty order: the order could not be saved, so the award was not sent to Leat.' );
				return false;
			}

			// Process the order to award points.
			$outcome = $this->order_service->process_existing_order_with_outcome( (string) $order_uuid );

			// Only a send that never reached Leat continues a run of failures; any other answer ends it,
			// so leftovers never shorten a later outage's retries. Saved with whatever follows.
			if ( ! ( $outcome->is_rejected() && $outcome->should_retry_later() ) ) {
				$order->delete_meta_data( self::AWARD_SEND_FAILURES_META );
			}

			if ( $outcome->is_rejected() ) {
				// Leat refused, or never received it, so nothing was awarded and the next attempt may send it again.
				$this->order_lock->assert_held( $order_id );
				$order->delete_meta_data( self::AWARD_CHECKPOINT_META );

				$failures = $outcome->should_retry_later() ? (int) $order->get_meta( self::AWARD_SEND_FAILURES_META ) + 1 : 0;
				if ( $outcome->should_retry_later() ) {
					$order->update_meta_data( self::AWARD_SEND_FAILURES_META, (string) $failures );
				}
				$order->save();

				$this->logger->error(
					"Failed to process order {$order->get_id()}",
					array(
						'detail'      => $outcome->get_message(),
						'retry_later' => $outcome->should_retry_later(),
						'failures'    => $failures,
					)
				);

				// Leat unreachable: retried automatically a few times, with one note at the start and one at the end.
				$retrying = $outcome->should_retry_later() && $failures <= self::AWARD_SEND_RETRIES && $this->schedule_send_retry( $order_id, $failures, $trigger );
				if ( ! $outcome->should_retry_later() || 1 === $failures || ! $retrying ) {
					OrderNotes::add_error( $order, 'Failed to process loyalty order.', $this->order_service->get_last_error() );
				}
				return false;
			}

			$result = $outcome->get_data();

			if ( $outcome->is_confirmed() && self::is_nothing_result( $result ) ) {
				// Leat processed the order and booked nothing on this call: settled, never sent again.
				$this->settle_without_points( $order, $result );
				return true;
			}

			if ( $outcome->is_ambiguous() || 'points_transaction' !== strtolower( (string) ( $result['type'] ?? '' ) ) ) {
				// Lost, unreadable, or not an award this plugin can record: Leat may have awarded.
				$detail = $outcome->is_ambiguous()
					? $outcome->get_message()
					: self::UNRECORDED_ANSWER_PREFIX . wp_json_encode( $result );

				$this->note_award_unconfirmed( $order, $order->get_meta( self::AWARD_CHECKPOINT_META ), $detail );
				return false;
			}

			// Leat confirmed: the evidence is saved without checking the lease first, even if
			// this request lost it meanwhile. It only ever adds, and it is what stops a
			// second award; the request that took the order over then finds it.

			// The result from process_existing_order is the formatted result object.
			// We need to wrap it in the expected format for handle_order_result.
			$formatted_result = array(
				'order'  => array( 'uuid' => $order_uuid ),
				'result' => $result,
			);

			$points = $this->handle_order_result( $order, $formatted_result );

			if ( null !== $points ) {
				$awarded = array(
					'user_id' => (int) $user_id,
					'points'  => $points,
				);
			}

			return true;
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing order in Leat: ' . $th->getMessage() );
			if ( $order instanceof \WC_Order ) {
				OrderNotes::add_error( $order, 'Error processing loyalty order: ' . $th->getMessage() );
			}
			return false;
		}
	}

	/**
	 * Record that the award's outcome is unknown, and tell the merchant once.
	 *
	 * Used when Leat's answer was lost or unreadable, and when an earlier request
	 * sent the award and never recorded an answer (it crashed or timed out). Leat
	 * may have awarded the points, and nothing Leat offers can tell: a Loyalty
	 * Order looks the same before and after it is processed, and the credit
	 * reception an award creates carries no reference to the order. So the award
	 * is never sent again (docs/order-synchronization-safety-decision.md), and the
	 * merchant checks the customer's points in Leat.
	 *
	 * @param \WC_Order $order      The order.
	 * @param mixed     $checkpoint The stored checkpoint.
	 * @param string    $detail     Technical detail for the note and the log.
	 * @return void
	 */
	private function note_award_unconfirmed( \WC_Order $order, $checkpoint, string $detail = '' ): void {
		$checkpoint = is_array( $checkpoint ) ? $checkpoint : array();

		$this->logger->warning(
			'Could not confirm whether Leat awarded the order\'s points; not sending the award again',
			array(
				'order_id'   => $order->get_id(),
				'checkpoint' => $checkpoint,
				'detail'     => $detail,
			)
		);

		if ( self::AWARD_UNCONFIRMED === ( $checkpoint['state'] ?? '' ) ) {
			return;
		}

		if ( '' === $detail ) {
			$detail = isset( $checkpoint['sent_at'] )
				? sprintf( 'The award was sent at %s UTC, and no answer from Leat was recorded.', gmdate( 'Y-m-d H:i:s', (int) $checkpoint['sent_at'] ) )
				: 'No answer from Leat was recorded.';
		}

		$checkpoint['state']  = self::AWARD_UNCONFIRMED;
		$checkpoint['detail'] = $detail;

		$this->order_lock->assert_held( (int) $order->get_id() );
		$order->update_meta_data( self::AWARD_CHECKPOINT_META, $checkpoint );
		$order->save();

		$this->newly_unconfirmed[ (int) $order->get_id() ] = true;

		OrderNotes::add_error(
			$order,
			__( 'Could not confirm whether Leat awarded the loyalty points for this order, because Leat\'s answer was lost or could not be read. The award is not sent again, so the customer can never get the points twice. Check the customer\'s points in Leat, and add them by hand if they are missing.', 'leat-crm' ),
			$detail
		);
	}

	/**
	 * The status a retry carries: the one that triggered the award, else the order's status now.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $trigger  The status that triggered the award, or ''.
	 * @return string
	 */
	private function retry_trigger( int $order_id, string $trigger ): string {
		if ( '' !== $trigger ) {
			return $trigger;
		}

		$order = \wc_get_order( $order_id );

		return $order instanceof \WC_Order ? (string) $order->get_status() : '';
	}

	/**
	 * Retry an award that never reached Leat, CHECK_DELAY further out each time.
	 *
	 * @param int    $order_id The order ID.
	 * @param int    $failures How many sends in a row never reached Leat, from 1.
	 * @param string $trigger  The status that triggered the award.
	 * @return bool Whether a retry is scheduled.
	 */
	private function schedule_send_retry( int $order_id, int $failures, string $trigger = '' ): bool {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return false;
		}

		$args = array( $order_id, 1, $this->retry_trigger( $order_id, $trigger ) );

		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$pending = as_get_scheduled_actions(
				array(
					'hook'     => self::AWARD_RETRY_HOOK,
					'args'     => $args,
					'group'    => self::AWARD_RETRY_GROUP,
					'status'   => 'pending',
					'per_page' => 1,
				),
				'ids'
			);

			if ( ! empty( $pending ) ) {
				return true;
			}
		}

		as_schedule_single_action( time() + ReturnHandler::CHECK_DELAY * $failures, self::AWARD_RETRY_HOOK, $args, self::AWARD_RETRY_GROUP );

		return true;
	}

	/**
	 * Whether the order's award was sent and recorded as unconfirmed: Leat may have awarded.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public static function is_award_unconfirmed( \WC_Order $order ): bool {
		$checkpoint = $order->get_meta( self::AWARD_CHECKPOINT_META );

		return is_array( $checkpoint )
			&& self::AWARD_UNCONFIRMED === ( $checkpoint['state'] ?? '' )
			&& null === self::nothing_in_checkpoint( $checkpoint );
	}

	/**
	 * Whether the order's award is settled: Leat confirmed an award, or answered `nothing`.
	 *
	 * The one check for "nothing more to send for this order's points". True when the award
	 * evidence is stored, when the `nothing` outcome is stored, and for an order recorded as
	 * unconfirmed before 5.14.2 whose checkpoint holds Leat's `nothing` answer.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public static function is_award_settled( \WC_Order $order ): bool {
		return '' !== (string) $order->get_meta( OrderReturnService::AWARD_EVIDENCE_META )
			|| null !== self::settled_without_points( $order );
	}

	/**
	 * The order's `nothing` outcome, when Leat answered its award with `nothing`.
	 *
	 * Read from AWARD_OUTCOME_META, else from an unconfirmed checkpoint that holds Leat's
	 * `nothing` answer (orders from 5.7.0 until 5.14.2, read as settled without rewriting them).
	 *
	 * @param \WC_Order $order The order.
	 * @return array{type: string, reason: string, at: int}|null Null when the award did not end in `nothing`.
	 */
	public static function settled_without_points( \WC_Order $order ): ?array {
		$outcome = $order->get_meta( self::AWARD_OUTCOME_META );

		if ( is_array( $outcome ) && 'nothing' === ( $outcome['type'] ?? '' ) ) {
			return array(
				'type'   => 'nothing',
				'reason' => (string) ( $outcome['reason'] ?? '' ),
				'at'     => (int) ( $outcome['at'] ?? 0 ),
			);
		}

		return self::nothing_in_checkpoint( $order->get_meta( self::AWARD_CHECKPOINT_META ) );
	}

	/**
	 * Whether Leat's answer to processing an order is `nothing` with status `skipped`.
	 *
	 * Leat documents it as a normal outcome: this call booked nothing, because the order
	 * earns nothing or its points were already booked. Its English reason is not read.
	 *
	 * @param mixed $result The process result, raw or formatted.
	 * @return bool
	 */
	public static function is_nothing_result( $result ): bool {
		return is_array( $result )
			&& 'nothing' === strtolower( (string) ( $result['type'] ?? '' ) )
			&& is_array( $result['data'] ?? null )
			&& 'skipped' === strtolower( (string) ( $result['data']['status'] ?? '' ) );
	}

	/**
	 * The `nothing` outcome an unconfirmed checkpoint proves, if it does.
	 *
	 * From 5.7.0 until 5.14.2 a `nothing` answer was recorded as unconfirmed, with the answer
	 * itself after UNRECORDED_ANSWER_PREFIX in the checkpoint's detail. Only that stored
	 * answer counts; a lost or unreadable answer proves nothing.
	 *
	 * @param mixed $checkpoint The stored checkpoint.
	 * @return array{type: string, reason: string, at: int}|null
	 */
	private static function nothing_in_checkpoint( $checkpoint ): ?array {
		if ( ! is_array( $checkpoint ) || self::AWARD_UNCONFIRMED !== ( $checkpoint['state'] ?? '' ) ) {
			return null;
		}

		$detail = $checkpoint['detail'] ?? '';

		if ( ! is_string( $detail ) || 0 !== strpos( $detail, self::UNRECORDED_ANSWER_PREFIX ) ) {
			return null;
		}

		$answer = json_decode( substr( $detail, strlen( self::UNRECORDED_ANSWER_PREFIX ) ), true );

		if ( ! self::is_nothing_result( $answer ) ) {
			return null;
		}

		return array(
			'type'   => 'nothing',
			'reason' => (string) ( $answer['data']['reason'] ?? '' ),
			'at'     => (int) ( $checkpoint['sent_at'] ?? 0 ),
		);
	}

	/**
	 * Record Leat's `nothing` answer as the settled outcome of the order's award.
	 *
	 * Clears the checkpoint, so nothing reads the award as unconfirmed, and tells the
	 * merchant in words true for both of Leat's reasons.
	 *
	 * @param \WC_Order $order  The order.
	 * @param array     $result Leat's formatted answer.
	 * @return void
	 */
	private function settle_without_points( \WC_Order $order, array $result ): void {
		$reason = is_scalar( $result['data']['reason'] ?? null ) ? (string) $result['data']['reason'] : '';

		$order->update_meta_data(
			self::AWARD_OUTCOME_META,
			array(
				'type'   => 'nothing',
				'reason' => $reason,
				'at'     => time(),
			)
		);
		$order->delete_meta_data( self::AWARD_CHECKPOINT_META );
		$order->delete_meta_data( self::AWARD_SEND_FAILURES_META );
		$order->save();

		$this->newly_settled[ (int) $order->get_id() ] = true;

		$this->logger->info(
			'Leat processed the order and booked no points on this call; the award is settled',
			array(
				'order_id' => $order->get_id(),
				'reason'   => $reason,
			)
		);

		OrderNotes::add(
			$order,
			__( 'Leat processed this order and added no loyalty points for it: either the order doesn\'t earn any, or its points were already added before. Nothing needs to be done.', 'leat-crm' ),
			'info',
			'' !== $reason ? sprintf( 'Leat answered: %s', $reason ) : null
		);
	}

	/**
	 * Whether this request left the order's award or Loyalty Order creation because another request held the order.
	 *
	 * The award was handed to a retry; a creation is left to the award, which creates the Loyalty Order itself.
	 *
	 * @param int $order_id The order ID.
	 * @return bool
	 */
	public function was_busy( int $order_id ): bool {
		return isset( $this->busy_orders[ $order_id ] );
	}

	/**
	 * Retry an award later because another request holds its order.
	 *
	 * Never given up on while the order is busy, as ReturnHandler does for returns:
	 * a lock left by a request that crashed expires, and whether the award is still
	 * owed can only be told under the lock.
	 *
	 * @param int    $order_id The order ID.
	 * @param int    $attempt  Which retry this is, from 1.
	 * @param string $trigger  The status that triggered the award.
	 * @return void
	 */
	private function defer_award( int $order_id, int $attempt, string $trigger = '' ): void {
		if ( isset( $this->deferred_awards[ $order_id ] ) ) {
			return;
		}
		$this->deferred_awards[ $order_id ] = true;

		$this->logger->info(
			'Another request is working on this order\'s loyalty points; retrying the award later',
			array(
				'order_id' => $order_id,
				'attempt'  => $attempt,
			)
		);

		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			// Action Scheduler ships with WooCommerce; without it there is nothing to retry with.
			$this->logger->error( 'Could not retry an award that found its order busy: Action Scheduler is not available', array( 'order_id' => $order_id ) );

			$order = \wc_get_order( $order_id );
			if ( $order instanceof \WC_Order ) {
				OrderNotes::add_error(
					$order,
					__( 'Another request was working on this order\'s loyalty points, and the award could not be retried automatically. If no "Awarded … loyalty points" note follows, set the order to another status and back to award them.', 'leat-crm' )
				);
			}

			return;
		}

		$args = array( $order_id, $attempt, $this->retry_trigger( $order_id, $trigger ) );

		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$pending = as_get_scheduled_actions(
				array(
					'hook'     => self::AWARD_RETRY_HOOK,
					'args'     => $args,
					'group'    => self::AWARD_RETRY_GROUP,
					'status'   => 'pending',
					'per_page' => 1,
				),
				'ids'
			);

			if ( ! empty( $pending ) ) {
				return;
			}
		}

		as_schedule_single_action( time() + ReturnHandler::lock_retry_delay( $attempt ), self::AWARD_RETRY_HOOK, $args, self::AWARD_RETRY_GROUP );

		OrderBusyNotice::maybe_note( $order_id, $attempt );
	}

	/**
	 * Processes an order during checkout.
	 *
	 * Creates or links loyalty accounts and syncs basic attributes during the checkout process.*
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return string|null The linked contact UUID on success; null when skipped or failed.
	 */
	public function handle_checkout_order_processed( $order_id ): ?string {
		try {
			$order          = $this->get_order( $order_id );
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests() ) {
				return null;
			}

			// Check if customer opted in to loyalty program.
			if ( ! CheckoutOptInService::has_customer_opted_in( $order ) ) {
				$this->logger->info( "Customer did not opt-in to loyalty program for order {$order_id}" );
				return null;
			}

			$pre_existing = false;
			$uuid         = $this->process_checkout_contact( $order, $guest_checkout, $pre_existing );

			if ( ! $uuid ) {
				// This is expected when "Only reward known contacts" is ON and contact doesn't exist,.
				// or when customer didn't opt in.
				// Add an informational note so shop owner has context.
				if ( $guest_checkout && $this->only_reward_known_contacts() ) {
					OrderNotes::add_note( $order, __( 'Customer is not enrolled in the loyalty program. No points will be awarded.', 'leat-crm' ) );
				}
				return null;
			}

			OrderNotes::add_success( $order, __( 'Linked to loyalty account', 'leat-crm' ) );
			$this->sync_checkout_attributes( $uuid, $order, $guest_checkout, $pre_existing );

			return $uuid;
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing checkout order: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty account: ' . $th->getMessage() );
			return null;
		}
	}

	/**
	 * Handle checkout payment processing for WooCommerce Blocks
	 *
	 * @param PaymentContext $context Contains order and payment data.
	 * @param PaymentResult  $result  Payment result object.
	 */
	public function handle_blocks_checkout_order_processed( $context, $result ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		try {
			$order          = $context->order;
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests() ) {
				return;
			}

			// Check if customer opted in to loyalty program.
			if ( ! CheckoutOptInService::has_customer_opted_in( $order ) ) {
				$this->logger->info( "Customer did not opt-in to loyalty program for order {$order->get_id()}" );
				return;
			}

			$pre_existing = false;
			$uuid         = $this->process_checkout_contact( $order, $guest_checkout, $pre_existing );

			if ( ! $uuid ) {
				// This is expected when "Only reward known contacts" is ON and contact doesn't exist,.
				// or when customer didn't opt in.
				// Add an informational note so shop owner has context.
				if ( $guest_checkout && $this->only_reward_known_contacts() ) {
					OrderNotes::add_note( $order, 'Customer is not enrolled in the loyalty program. No points will be awarded.' );
				}
				return;
			}

			OrderNotes::add_success( $order, __( 'Linked to loyalty account', 'leat-crm' ) );
			$this->sync_checkout_attributes( $uuid, $order, $guest_checkout, $pre_existing );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing checkout order: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty account: ' . $th->getMessage() );
		}
	}

	/**
	 * Writes the order's basic attributes onto the contact before payment.
	 *
	 * A guest's billing name and email are typed by the buyer and prove nothing
	 * about who owns the address, so they are not written onto a contact that
	 * already existed. When the order reaches on-hold or processing, create_order_in_leat()
	 * skips the guest write for such a contact too. A contact this checkout created
	 * holds nothing else, and a logged-in customer is the owner of their own contact.
	 *
	 * @param  string    $uuid         Contact UUID.
	 * @param  \WC_Order $order        WooCommerce order object.
	 * @param  bool      $guest        Whether this is a guest checkout.
	 * @param  bool      $pre_existing Whether the contact already existed before this checkout.
	 * @return void
	 */
	private function sync_checkout_attributes( string $uuid, $order, bool $guest, bool $pre_existing ): void {
		if ( $guest && $pre_existing ) {
			$this->logger->info(
				'Skipped the pre-payment attribute write for a guest on an existing contact',
				array(
					'order_id' => $order->get_id(),
					'uuid'     => $uuid,
				)
			);
			return;
		}

		$this->leat_contact_repository->update_with_basic_attributes_from_order( $uuid, $order, $guest );
	}

	/**
	 * Why an order not yet sent to Leat must not be sent for points, if it must not.
	 *
	 * Decided when the Loyalty Order would be created; once an order is sent, its
	 * returns and edits follow what was sent, whatever the settings say later.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null A LoyaltyExclusions::REASON_* constant, or null when the order earns points.
	 */
	public function points_exclusion_reason( \WC_Order $order ): ?string {
		if ( LoyaltyExclusions::was_sent( $order ) ) {
			return null;
		}

		return $this->exclusions->order_exclusion_reason( $order );
	}

	/**
	 * Leave an excluded order out of Leat, with one neutral note per reason.
	 *
	 * Nothing is sent, so nothing in Leat has to be reconciled: if the settings
	 * change before the order is sent, the next attempt decides again.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool True when the order is excluded and was skipped.
	 */
	private function skip_if_excluded( \WC_Order $order ): bool {
		$reason = $this->points_exclusion_reason( $order );

		if ( null === $reason ) {
			return false;
		}

		$this->logger->info(
			'Order not sent to Leat: excluded from earning loyalty points',
			array(
				'order_id' => $order->get_id(),
				'reason'   => $reason,
			)
		);

		if ( $reason === $order->get_meta( LoyaltyExclusions::SKIPPED_META ) ) {
			return true;
		}

		$order->update_meta_data( LoyaltyExclusions::SKIPPED_META, $reason );
		$order->save();

		if ( LoyaltyExclusions::REASON_ROLE === $reason ) {
			$note = __( 'This customer\'s role does not earn loyalty points, so the order was not sent to Leat and no points were awarded.', 'leat-crm' );
		} elseif ( LoyaltyExclusions::REASON_GIFTCARD_TENDER === $reason ) {
			$note = __( 'This order was paid in full with gift cards, and gift cards earn loyalty points when they\'re bought, so nothing in it earns points. The order was not sent to Leat and no points were awarded.', 'leat-crm' );
		} else {
			$note = __( 'None of the products in this order earn loyalty points, so the order was not sent to Leat and no points were awarded.', 'leat-crm' );
		}

		OrderNotes::add_note( $order, $note );

		return true;
	}

	/**
	 * Retrieves the UUID associated with an order.
	 *
	 * @param  \WC_Order $order          WooCommerce order object.
	 * @param  bool      $guest_checkout Whether this is a guest checkout.
	 * @return string|null UUID if found, null otherwise.
	 */
	private function get_order_uuid( $order, bool $guest_checkout ): ?string {
		if ( $guest_checkout ) {
			return $order->get_meta( '_leat_contact_uuid' );
		}

		// For order processing, allow auto-creation so users who haven't explicitly joined.
		// can still be enrolled when they place their first order (if settings allow).
		$contact = $this->leat_contact_repository->get_by_wp_id( $order->get_user_id(), true );
		return $contact['uuid'] ?? null;
	}

	/**
	 * Whether the order's award is settled, so nothing is sent for it again.
	 *
	 * @param  \WC_Order $order WooCommerce order object.
	 * @return bool True once Leat confirmed the award or answered `nothing` ({@see self::is_award_settled()}).
	 */
	private function are_credits_already_issued( $order ): bool {
		return self::is_award_settled( $order );
	}



	/**
	 * Handle the order result from the API.
	 *
	 * @param \WC_Order $order  The WooCommerce order.
	 * @param array     $result The API response.
	 * @return int|null The points awarded once the evidence is saved; null when nothing was recorded.
	 */
	private function handle_order_result( \WC_Order $order, array $result ): ?int {
		// Extract the result data from the response.
		if ( ! isset( $result['result'] ) ) {
			$this->logger->warning( 'No result data in order response' );
			return null;
		}

		$result_data = $result['result'];

		// Currently only points_transaction is supported. Compare case-insensitively
		// to match OrderResultFormatter, which accepts both 'points_transaction' and
		// 'POINTS_TRANSACTION'; otherwise an uppercase type would pass through the
		// formatter but skip credit-metadata persistence here, leaving the order
		// looking "processed" (process_order_in_leat() returns true) while no
		// _leat_earn_rule_credit_transaction_uuid is ever written.
		if ( 'points_transaction' === strtolower( (string) ( $result_data['type'] ?? '' ) ) ) {
			$points           = $result_data['data']['points'] ?? 0;
			$new_balance      = $result_data['data']['new_balance'] ?? null;
			$transaction_uuid = $result_data['data']['uuid'] ?? $result_data['uuid'] ?? null;

			// Store the order UUID for future reference (e.g., returns).
			$order_uuid = $result['order']['uuid'] ?? null;
			if ( $order_uuid ) {
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );
			}

			// Store points transaction data.
			$order->update_meta_data( '_leat_points_awarded', $points );
			if ( $new_balance ) {
				$order->update_meta_data( '_leat_points_new_balance', $new_balance );
			}

			// Store transaction UUID to prevent double-awarding (idempotency).
			// If no UUID from API, use order UUID as fallback to mark credits as issued.
			$order->update_meta_data(
				'_leat_earn_rule_credit_transaction_uuid',
				$transaction_uuid ?? $order_uuid ?? 'credits_issued_' . time()
			);

			// Settled: the evidence above now stops a second award.
			$order->delete_meta_data( self::AWARD_CHECKPOINT_META );
			$order->delete_meta_data( self::AWARD_SEND_FAILURES_META );

			// Add order note.
			OrderNotes::add_success(
				$order,
				sprintf( 'Awarded %d loyalty points. New balance: %d', $points, $new_balance )
			);

			// Store line item UUIDs for potential returns.
			if ( isset( $result['order']['line_items'] ) ) {
				$this->order_return_service->store_line_item_uuids( $order, $result['order'] );
			}

			$order->save();

			return (int) $points;
		}

		return null;
	}

	/**
	 * Retrieves a WooCommerce order by ID.
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return \WC_Order
	 * @throws \Exception When order cannot be found.
	 */
	private function get_order( $order_id ): \WC_Order {
		$order = \wc_get_order( $order_id );
		if ( ! $order ) {
			throw new \Exception( 'Could not find order with ID: ' . absint( $order_id ) );
		}
		return $order;
	}

	/**
	 * Processes contact information during checkout.
	 *
	 * Creates a new Leat contact for guest users or retrieves existing contact for registered users.
	 *
	 * @param  \WC_Order $order          WooCommerce order object.
	 * @param  bool      $guest_checkout Whether this is a guest checkout.
	 * @param  bool      $pre_existing   Set to true when a guest's contact already existed.
	 * @return string|null Contact UUID if successful, null otherwise.
	 */
	private function process_checkout_contact( $order, bool $guest_checkout, bool &$pre_existing = false ): ?string {
		if ( $guest_checkout ) {
			$email = $order->get_billing_email();
			if ( ! $email ) {
				$this->logger->error( 'No email provided for guest order: ' . $order->get_id() );
				return null;
			}

			// Check if opt-in checkbox is enabled.
			$opt_in_enabled    = $this->settings->get_setting_value_by_id( 'loyalty_opt_in_enabled' ) === 'on';
			$customer_opted_in = CheckoutOptInService::has_customer_opted_in( $order );

			// If customer explicitly opted in via checkbox, always create contact (explicit consent).
			// This overrides the "only reward known contacts" setting.
			if ( $opt_in_enabled && $customer_opted_in ) {
				$found = $this->leat_contact_repository->find_or_create_status( $email );
				if ( ! $found ) {
					$this->logger->error( 'Failed to create contact for guest order: ' . $order->get_id() );
					return null;
				}

				$contact      = $found['contact'];
				$pre_existing = ! $found['created'];
				$order->update_meta_data( self::CONTACT_PRE_EXISTING_META, $pre_existing ? 'yes' : 'no' );
				$uuid = $contact['uuid'];
				$order->update_meta_data( '_leat_contact_uuid', $uuid );
				if ( isset( $contact['id'] ) ) {
					$order->update_meta_data( '_leat_contact_id', $contact['id'] );
				}
				$order->save();

				$this->logger->info( 'Contact created/found via opt-in consent: ' . $email );
				return $uuid;
			}

			// If opt-in is NOT enabled, respect the "only reward known contacts" setting.
			if ( $this->only_reward_known_contacts() ) {
				$contact = $this->leat_contact_repository->get_by_email( $email );
				if ( ! $contact ) {
					$this->logger->info( 'Skipping credit attribution for unknown guest contact: ' . $email );
					return null;
				}
				$pre_existing = true;
				$order->update_meta_data( self::CONTACT_PRE_EXISTING_META, 'yes' );
				$uuid = $contact['uuid'];
				$order->update_meta_data( '_leat_contact_uuid', $uuid );
				if ( isset( $contact['id'] ) ) {
					$order->update_meta_data( '_leat_contact_id', $contact['id'] );
				}
				$order->save();
				return $uuid;
			}

			$found = $this->leat_contact_repository->find_or_create_status( $email );
			if ( ! $found ) {
				$this->logger->error( 'Failed to create contact for guest order: ' . $order->get_id() );
				return null;
			}

			$pre_existing = ! $found['created'];
			$order->update_meta_data( self::CONTACT_PRE_EXISTING_META, $pre_existing ? 'yes' : 'no' );
			$uuid = $found['contact']['uuid'];
			$order->update_meta_data( '_leat_contact_uuid', $uuid );
			$order->save();
			return $uuid;
		}

		// For authenticated users, resolve through this site's cached UUID,
		// falling back to their current WordPress email.
		// Allow auto-creation for order processing (first order can enroll user).
		$contact = $this->leat_contact_repository->get_by_wp_id( $order->get_user_id(), true );
		$uuid    = $contact['uuid'] ?? null;

		// Save the contact UUID to order meta for authenticated users too.
		if ( $uuid ) {
			$order->update_meta_data( '_leat_contact_uuid', $uuid );
			$order->save();
		}

		return $uuid;
	}
}
