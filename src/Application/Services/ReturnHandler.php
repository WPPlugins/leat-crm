<?php
/**
 * Return handler.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Application\Services\OrderReturnService;
use Leat\Domain\ValueObjects\OrderReturnNoOp;
use Leat\Domain\ValueObjects\UnconfirmedOrderReturn;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Settings;
use Leat\Logger;
use Leat\Traits\RunsOnInit;
use Leat\Utils\OrderNotes;

/**
 * Handles order return/refund operations for the loyalty system.
 *
 * This class manages refund-related operations including processing
 * full and partial refunds through the Leat API.
 *
 * @package Leat\Application\Services
 */
class ReturnHandler {

	use RunsOnInit;

	/**
	 * Order meta set once the order has the "no points were awarded" note, so it gets it only once.
	 */
	public const NOT_AWARDED_NOTED_META = '_leat_return_not_awarded_noted';

	/**
	 * Action OrderProcessor fires, with the order ID, once Leat confirmed the order's points award.
	 */
	public const POINTS_AWARDED_HOOK = 'leat_order_points_awarded';

	/**
	 * Action OrderProcessor fires, with the order ID, once an award was recorded as unconfirmed.
	 */
	public const AWARD_UNCONFIRMED_HOOK = 'leat_order_points_award_unconfirmed';

	/**
	 * Internal action OrderProcessor fires, with the order ID, once Leat answered the award
	 * with `nothing` and the outcome is saved. Not an extension point.
	 */
	public const AWARD_SETTLED_HOOK = 'leat_internal_order_award_settled';

	/**
	 * Action Scheduler hook that checks an order's unconfirmed returns against Leat.
	 */
	public const CHECK_HOOK = 'leat_check_unconfirmed_order_returns';

	/**
	 * Action Scheduler group for CHECK_HOOK.
	 */
	public const CHECK_GROUP = 'leat-order-returns';

	/**
	 * Seconds until the scheduled check: just past the age at which a return may be sent again.
	 */
	public const CHECK_DELAY = OrderReturnService::RESEND_MIN_AGE + 60;

	/**
	 * Order meta: checkpoint key => state, for returns waiting for an unconfirmed one.
	 */
	public const HELD_META = '_leat_held_order_returns';

	/**
	 * Held, and sent once the unconfirmed return is settled.
	 */
	private const HELD_WAITING = 'waiting';

	/**
	 * Held behind a return the plugin cannot settle; the merchant was told to act.
	 */
	private const HELD_MANUAL = 'manual';

	/**
	 * The handle_return_result() reason for the return of items refunded before the award.
	 */
	private const CATCH_UP_REASON = 'catch_up';

	/**
	 * Order meta: order item ID => refunded quantity already noted as impossible to take back.
	 */
	public const UNRETURNABLE_NOTED_META = '_leat_unreturnable_refunds_noted';

	/**
	 * Seconds before the first retry of work that found the order busy; doubled for each retry after.
	 */
	public const LOCK_RETRY_DELAY = 60;

	/**
	 * How many times a catch-up that could not read Leat's order is tried again before the merchant is told.
	 */
	public const CATCH_UP_READ_RETRIES = 3;

	/**
	 * How many times in a row a check that throws is scheduled again before the merchant is told.
	 */
	public const CHECK_ERROR_RETRIES = 6;

	/**
	 * Order meta: how many times in a row the catch-up after the award could not read Leat's order.
	 *
	 * Counted apart from the scheduled check's attempt, which counts waits for the order's lock.
	 */
	public const CATCH_UP_READ_FAILURES_META = '_leat_catch_up_read_failures';

	/**
	 * Order meta: the points the merchant was told to take back by hand after Leat refused a whole return.
	 */
	public const POINTS_KEPT_NOTED_META = '_leat_points_kept_noted';

	/**
	 * Whether the scheduled check is running, so it can schedule the next one.
	 *
	 * @var bool
	 */
	private $in_scheduled_check = false;

	/**
	 * Orders this request already scheduled (or found) a check for.
	 *
	 * @var array<int, bool>
	 */
	private $scheduled_checks = array();

	/**
	 * Work this request already deferred because its order was busy: "<order ID>|<work>" => true.
	 *
	 * @var array<string, bool>
	 */
	private $deferred = array();

	/**
	 * Per-Order lock, so only one request works on an order's returns at a time.
	 *
	 * @var OrderLock
	 */
	private $order_lock;

	/**
	 * Order return service instance.
	 *
	 * @var OrderReturnService
	 */
	private $order_return_service;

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
	 * Constructor.
	 *
	 * @param OrderReturnService $order_return_service Order return service instance.
	 * @param Settings           $settings             Settings instance.
	 * @param Logger|null        $logger               Logger; a new one when omitted.
	 * @param OrderLock|null     $order_lock           Per-Order lock; one on ExpiringOptionLock when omitted.
	 */
	public function __construct( OrderReturnService $order_return_service, Settings $settings, ?Logger $logger = null, ?OrderLock $order_lock = null ) {
		$this->order_return_service = $order_return_service;
		$this->settings             = $settings;
		$this->logger               = $logger ?? new Logger();
		$this->order_lock           = $order_lock ?? new OrderLock( new ExpiringOptionLock() );
	}

	/**
	 * Initialize hooks for handling refunds.
	 */
	public function init(): void {
		// Hook into WooCommerce refund events.
		add_action( 'woocommerce_order_refunded', array( $this, 'handle_order_refunded' ), 10, 2 );
		add_action( 'woocommerce_order_partially_refunded', array( $this, 'handle_order_partially_refunded' ), 10, 2 );

		// Items refunded before the points were awarded are returned right after the award.
		add_action( self::POINTS_AWARDED_HOOK, array( $this, 'catch_up_after_award' ), 10, 1 );
		// Leat may have awarded: if it did, those units come back; if not, the return moves no points.
		add_action( self::AWARD_UNCONFIRMED_HOOK, array( $this, 'catch_up_after_award' ), 10, 1 );
		// Leat booked nothing on the award: the points may have been booked earlier, and if there are none Leat moves nothing.
		add_action( self::AWARD_SETTLED_HOOK, array( $this, 'catch_up_after_award' ), 10, 1 );
		add_action( self::CHECK_HOOK, array( $this, 'handle_scheduled_check' ), 10, 4 );

		// Withdrawal hooks depend on settings, which must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_withdrawal_status_hooks' ) );
	}

	/**
	 * Register the order status hooks that withdraw credits.
	 *
	 * @return void
	 */
	public function register_withdrawal_status_hooks(): void {
		// Register withdrawal hooks based on configured statuses.
		$withdraw_statuses = $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? array( 'refunded' => 'on' );
		foreach ( $withdraw_statuses as $status => $enabled ) {
			if ( 'on' === $enabled ) {
				if ( 'refunded' === $status ) {
					// Already handled by woocommerce_order_refunded above.
					continue;
				} else {
					add_action( 'woocommerce_order_status_' . $status, array( $this, 'handle_order_status_change' ), 10, 1 );
				}
			}
		}
	}

	/**
	 * Handle full order refund.
	 *
	 * WooCommerce fires this for every refund, after woocommerce_order_partially_refunded
	 * for a partial one, so a refund already handled by that hook is skipped.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 */
	public function handle_order_refunded( int $order_id, int $refund_id ): void {
		$this->logger->info(
			'=== REFUND HANDLER CALLED (handle_order_refunded) ===',
			array(
				'order_id'  => $order_id,
				'refund_id' => $refund_id,
				'hook'      => 'woocommerce_order_refunded',
			)
		);

		$this->locked(
			$order_id,
			OrderReturnService::refund_checkpoint_key( $refund_id ),
			0,
			function () use ( $order_id, $refund_id ) {
				$this->handle_refund( $order_id, $refund_id, false );
			}
		);
	}

	/**
	 * Handle partial order refund.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 */
	public function handle_order_partially_refunded( int $order_id, int $refund_id ): void {
		$this->logger->info(
			'=== REFUND HANDLER CALLED (handle_order_partially_refunded) ===',
			array(
				'order_id'  => $order_id,
				'refund_id' => $refund_id,
				'hook'      => 'woocommerce_order_partially_refunded',
			)
		);

		$this->locked(
			$order_id,
			OrderReturnService::refund_checkpoint_key( $refund_id ),
			0,
			function () use ( $order_id, $refund_id ) {
				$this->handle_refund( $order_id, $refund_id, true );
			}
		);
	}

	/**
	 * Ask Leat to take back the points for one refund's items.
	 *
	 * A refund is sent at most once until Leat's answer settles it. When the answer
	 * is lost, the refund's checkpoint stays and later calls only check Leat's
	 * records ({@see OrderReturnService::resolve_unconfirmed_return()}). Other
	 * refunds on the order wait until it is settled.
	 *
	 * @param int  $order_id  The order ID.
	 * @param int  $refund_id The refund ID.
	 * @param bool $partial   Whether WooCommerce reported a partial refund (for the note wording).
	 * @return void
	 */
	private function handle_refund( int $order_id, int $refund_id, bool $partial ): void {
		$order = $this->load_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			$this->logger->error( "Order not found: {$order_id}" );
			return;
		}

		$this->return_refund( $order, $refund_id, $partial );
	}

	/**
	 * Ask Leat to take back the points for one refund's items, on a loaded order.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $refund_id The refund ID.
	 * @param bool      $partial   Whether to word failures as a partial refund.
	 * @return void
	 */
	private function return_refund( \WC_Order $order, int $refund_id, bool $partial ): void {
		$order_id = $order->get_id();

		try {
			// WooCommerce fires BOTH 'woocommerce_order_partially_refunded' and 'woocommerce_order_refunded'
			// for partial refunds, so we need to prevent duplicate processing.
			if ( $this->is_refund_already_processed( $order, $refund_id ) ) {
				$this->logger->info( "Refund {$refund_id} already processed for order {$order_id}, skipping duplicate" );
				return;
			}

			$order_uuid = $order->get_meta( '_leat_order_uuid' );
			if ( ! $order_uuid ) {
				$this->logger->info( "No Leat order UUID found for order {$order_id}, skipping refund processing" );
				return;
			}

			$key = OrderReturnService::refund_checkpoint_key( $refund_id );

			if ( ! $this->may_send( $order, $key ) ) {
				return;
			}

			$refund = wc_get_order( $refund_id );
			if ( ! $refund ) {
				$this->logger->error( "Refund not found: {$refund_id}" );
				return;
			}

			list( $line_items, $amounts ) = $this->refund_line_items( $order, $refund );

			$this->logger->info(
				'Extracted line items for refund',
				array(
					'refund_id'        => $refund_id,
					'line_items'       => $line_items,
					'amounts'          => $amounts,
					'total_line_items' => count( $line_items ),
				)
			);

			// If no line items found, this might be a fee-only refund or shipping refund.
			if ( empty( $line_items ) ) {
				$this->logger->info( "No line items found in refund {$refund_id} for order {$order_id}, skipping" );
				return;
			}

			// Use process_partial_return which correctly handles the actual refunded quantities.
			$result = $this->order_return_service->process_partial_return( $order, $line_items, $amounts, $key );

			$this->record_refund_result( $order, $refund_id, $result, $partial );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error processing order refund: ' . $e->getMessage() );
			OrderNotes::add_error(
				$order,
				( $partial ? 'Error processing partial loyalty points refund: ' : 'Error processing loyalty points refund: ' ) . $e->getMessage()
			);
		}
	}

	/**
	 * Whether a return under this key may be sent now.
	 *
	 * While any return on the order is unconfirmed, nothing else is sent for it: a
	 * second return would muddle the line quantities the unconfirmed one is checked
	 * against, and a return of "all that is left" could take back points the
	 * merchant already took back by hand. The key is held instead, the
	 * unconfirmed returns are checked, and held keys are sent once all of them are
	 * settled. A key whose own return is unconfirmed is only checked, never sent.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key that wants to send.
	 * @return bool
	 */
	private function may_send( \WC_Order $order, string $key ): bool {
		$unconfirmed = $this->order_return_service->get_unconfirmed_returns( $order );

		if ( empty( $unconfirmed ) ) {
			return true;
		}

		if ( isset( $unconfirmed[ $key ] ) ) {
			$this->settle_unconfirmed_returns( $order );

			return false;
		}

		$held = $this->get_held( $order );

		if ( isset( $held[ $key ] ) ) {
			// Already waiting; the scheduled check or another refund sends it.
			return false;
		}

		$this->set_held( $order, $key, self::HELD_WAITING );
		$this->settle_unconfirmed_returns( $order );

		$held = $this->get_held( $order );

		if ( ! isset( $held[ $key ] ) ) {
			// Everything was settled and the held keys, this one included, were sent.
			return false;
		}

		$checkable = false;
		foreach ( array_keys( $this->order_return_service->get_unconfirmed_returns( $order ) ) as $other ) {
			$checkable = $checkable || $this->order_return_service->can_check_later( $order, (string) $other );
		}

		if ( $checkable ) {
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: what the points are for, such as "refund #123" */
					__( 'The loyalty points for %s were not taken back yet: an earlier return to Leat is not confirmed. They are taken back once it is.', 'leat-crm' ),
					$this->describe_key( $key )
				)
			);

			return false;
		}

		$this->set_held( $order, $key, self::HELD_MANUAL );
		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: %s: what the points are for, such as "refund #123" */
				__( 'The loyalty points for %s were not taken back: an earlier return to Leat could not be confirmed. Check the customer\'s balance in Leat and take back any points owed by hand.', 'leat-crm' ),
				$this->describe_key( $key )
			)
		);

		return false;
	}

	/**
	 * Check the order's unconfirmed returns against Leat, then send what waited for them.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return void
	 */
	public function settle_unconfirmed_returns( \WC_Order $order ): void {
		foreach ( $this->order_return_service->get_unconfirmed_returns( $order ) as $key => $entry ) {
			// Read before resolving: a settled checkpoint is gone afterwards.
			$covers = isset( $entry['covers'] ) && is_array( $entry['covers'] ) ? $entry['covers'] : array();

			$this->record_key_result( $order, (string) $key, $this->order_return_service->resolve_unconfirmed_return( $order, (string) $key ), $covers );
		}

		$left = $this->order_return_service->get_unconfirmed_returns( $order );

		if ( empty( $left ) ) {
			$this->release_held( $order );

			return;
		}

		foreach ( array_keys( $left ) as $key ) {
			if ( $this->order_return_service->can_check_later( $order, (string) $key ) ) {
				$this->schedule_check( $order );

				return;
			}
		}
	}

	/**
	 * Send the returns that waited for an unconfirmed one, now that none is left.
	 *
	 * The return of items refunded before the award goes first: it covers every
	 * refund made so far and marks them handled, so they are not sent twice.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return void
	 */
	private function release_held( \WC_Order $order ): void {
		$held = $this->get_held( $order );

		if ( empty( $held ) ) {
			return;
		}

		$order->delete_meta_data( self::HELD_META );
		$order->save();

		$keys = array_keys( $held );
		usort(
			$keys,
			static function ( $a, $b ) {
				return (int) ( OrderReturnService::CATCH_UP_KEY === (string) $b ) - (int) ( OrderReturnService::CATCH_UP_KEY === (string) $a );
			}
		);

		foreach ( $keys as $key ) {
			$this->run_work( $order, (string) $key );
		}
	}

	/**
	 * Run one piece of order-return work, on an order whose lock this request holds.
	 *
	 * @param \WC_Order $order The order, read after taking its lock.
	 * @param string    $work  A checkpoint key, or '' to check the unconfirmed returns.
	 * @return void
	 */
	private function run_work( \WC_Order $order, string $work ): void {
		if ( '' === $work ) {
			$this->settle_unconfirmed_returns( $order );
		} elseif ( OrderReturnService::CATCH_UP_KEY === $work ) {
			$this->catch_up( $order );
		} elseif ( OrderReturnService::WITHDRAWAL_KEY === $work ) {
			if ( $this->is_withdrawal_status( $order->get_status() ) ) {
				$this->withdraw( $order );
			}
		} elseif ( 0 === strpos( $work, 'refund_' ) ) {
			// Worded like the hook that would have fired last: partial unless the order is fully refunded.
			$this->return_refund( $order, (int) substr( $work, strlen( 'refund_' ) ), 'refunded' !== $order->get_status() );
		}
	}

	/**
	 * Run work for an order under its lock, or retry it later when another request holds it.
	 *
	 * Nothing waits for the lock: the work is handed to the scheduled check, which
	 * takes the lock itself, and every piece of work is safe to run again (refunds
	 * are marked processed, returns have checkpoints, withdrawals are marked). Work
	 * that lost the lock part-way (OrderLockLost) is handed over the same way.
	 *
	 * @param int      $order_id The order ID.
	 * @param string   $work     What the work is, for the retry: a checkpoint key, or '' for the check.
	 * @param int      $attempt  How many times it has been retried already.
	 * @param callable $task     The work.
	 * @return void
	 */
	private function locked( int $order_id, string $work, int $attempt, callable $task ): void {
		try {
			if ( $this->order_lock->run( $order_id, $task ) ) {
				return;
			}
		} catch ( OrderLockLost $e ) {
			$this->logger->warning(
				'This request lost the order\'s lock part-way; retrying later',
				array(
					'order_id' => $order_id,
					'work'     => '' === $work ? 'check' : $work,
				)
			);
		}

		$this->logger->info(
			'Another request is working on this order\'s loyalty points; retrying later',
			array(
				'order_id' => $order_id,
				'work'     => '' === $work ? 'check' : $work,
				'attempt'  => $attempt + 1,
			)
		);

		$this->defer( $order_id, $work, $attempt + 1 );
	}

	/**
	 * Hand work that found its order busy to the scheduled check.
	 *
	 * Never given up on while the order is busy: a lock left by a request that
	 * crashed expires within ExpiringOptionLock::DEFAULT_TTL, so an order busy for
	 * longer has live work on it, and whether this work is still owed can only be
	 * told under the lock. The retries back off to CHECK_DELAY and keep coming.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $work     A checkpoint key, or '' for the check.
	 * @param int    $attempt  Which retry this is, from 1.
	 * @return void
	 */
	private function defer( int $order_id, string $work, int $attempt ): void {
		// Both refund hooks fire for one partial refund: retry it once.
		$deferred_key = $order_id . '|' . $work;
		if ( isset( $this->deferred[ $deferred_key ] ) ) {
			return;
		}
		$this->deferred[ $deferred_key ] = true;

		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			// Action Scheduler ships with WooCommerce; without it there is nothing to retry with.
			$this->logger->error(
				'Could not retry order-return work that found the order busy: Action Scheduler is not available',
				array(
					'order_id' => $order_id,
					'work'     => '' === $work ? 'check' : $work,
				)
			);

			return;
		}

		$args = array( $order_id, $work, $attempt );

		if ( ! $this->has_pending_check( $args ) ) {
			as_schedule_single_action( time() + self::lock_retry_delay( $attempt ), self::CHECK_HOOK, $args, self::CHECK_GROUP );
		}

		OrderBusyNotice::maybe_note( $order_id, $attempt );
	}

	/**
	 * Seconds until a retry of work that found its order busy.
	 *
	 * Doubles from LOCK_RETRY_DELAY up to CHECK_DELAY, which is longer than the
	 * lock's expiry, so a lock left by a request that crashed has always expired by
	 * the later retries.
	 *
	 * @param int $attempt Which retry this is, from 1.
	 * @return int
	 */
	public static function lock_retry_delay( int $attempt ): int {
		$delay = self::LOCK_RETRY_DELAY;

		for ( $i = 1; $i < $attempt && $delay < self::CHECK_DELAY; $i++ ) {
			$delay *= 2;
		}

		return min( $delay, self::CHECK_DELAY );
	}

	/**
	 * Read the order fresh, after taking its lock.
	 *
	 * Another request may have saved the order since this one first read it (the
	 * meta cache lives for the whole request), and the lock only helps if the
	 * checkpoints and processed marks it guards are read after taking it.
	 *
	 * @param int $order_id The order ID.
	 * @return \WC_Order|null
	 */
	private function load_order( int $order_id ): ?\WC_Order {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return null;
		}

		$order->read_meta_data( true );

		return $order;
	}

	/**
	 * The keys waiting for an unconfirmed return, with their state.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array<string, string> Key => HELD_WAITING or HELD_MANUAL.
	 */
	private function get_held( \WC_Order $order ): array {
		$held = $order->get_meta( self::HELD_META );

		return is_array( $held ) ? $held : array();
	}

	/**
	 * Record a key as waiting for an unconfirmed return.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @param string    $state HELD_WAITING or HELD_MANUAL.
	 * @return void
	 */
	private function set_held( \WC_Order $order, string $key, string $state ): void {
		$held         = $this->get_held( $order );
		$held[ $key ] = $state;

		$order->update_meta_data( self::HELD_META, $held );
		$order->save();
	}

	/**
	 * Schedule a check of the order's unconfirmed returns, unless one is scheduled.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return void
	 */
	private function schedule_check( \WC_Order $order ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$order_id = (int) $order->get_id();

		// One request schedules at most one check per order, however many returns it notes.
		if ( isset( $this->scheduled_checks[ $order_id ] ) ) {
			return;
		}

		$this->scheduled_checks[ $order_id ] = true;
		$args                                = array( $order_id );

		if ( $this->has_pending_check( $args ) ) {
			return;
		}

		as_schedule_single_action( time() + self::CHECK_DELAY, self::CHECK_HOOK, $args, self::CHECK_GROUP );
	}

	/**
	 * Schedule the next check after one that threw, counting the errors in its arguments.
	 *
	 * @param int $order_id The order ID.
	 * @param int $errors   How many checks in a row have thrown.
	 * @return void
	 */
	private function schedule_check_after_error( int $order_id, int $errors ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$args = array( $order_id, '', 0, $errors );

		// A plain check already waiting does the same work.
		if ( $this->has_pending_check( array( $order_id ) ) || $this->has_pending_check( $args ) ) {
			return;
		}

		as_schedule_single_action( time() + self::CHECK_DELAY, self::CHECK_HOOK, $args, self::CHECK_GROUP );
	}

	/**
	 * Whether a check for the order is waiting to run.
	 *
	 * Only a pending one counts: as_has_scheduled_action() also counts the check
	 * that is running, which must still be able to schedule the next.
	 *
	 * @param array<int, int> $args The action's arguments.
	 * @return bool
	 */
	private function has_pending_check( array $args ): bool {
		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$pending = as_get_scheduled_actions(
				array(
					'hook'     => self::CHECK_HOOK,
					'args'     => $args,
					'group'    => self::CHECK_GROUP,
					'status'   => 'pending',
					'per_page' => 1,
				),
				'ids'
			);

			return ! empty( $pending );
		}

		return ! $this->in_scheduled_check && function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::CHECK_HOOK, $args, self::CHECK_GROUP );
	}

	/**
	 * Whether the status is one that withdraws points (withdraw_order_statuses).
	 *
	 * @param string $status The order status, without "wc-".
	 * @return bool
	 */
	private function is_withdrawal_status( string $status ): bool {
		$statuses = $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? array( 'refunded' => 'on' );

		return is_array( $statuses ) && 'refunded' !== $status && isset( $statuses[ $status ] ) && 'on' === $statuses[ $status ];
	}

	/**
	 * What a checkpoint key's points are for, for order notes.
	 *
	 * @param string $key The checkpoint key.
	 * @return string
	 */
	private function describe_key( string $key ): string {
		if ( OrderReturnService::CATCH_UP_KEY === $key ) {
			return __( 'the items refunded before the points were awarded', 'leat-crm' );
		}

		if ( OrderReturnService::WITHDRAWAL_KEY === $key ) {
			return __( 'the order status change', 'leat-crm' );
		}

		/* translators: %d: WooCommerce refund ID */
		return sprintf( __( 'refund #%d', 'leat-crm' ), (int) substr( $key, strlen( 'refund_' ) ) );
	}

	/**
	 * Tell the merchant, once per checkpoint and reason, that a return is not confirmed.
	 *
	 * @param \WC_Order              $order       The WooCommerce order.
	 * @param string                 $key         The checkpoint key.
	 * @param UnconfirmedOrderReturn $unconfirmed Why it is not confirmed.
	 * @return void
	 */
	private function note_unconfirmed( \WC_Order $order, string $key, UnconfirmedOrderReturn $unconfirmed ): void {
		$what = $this->describe_key( $key );

		if ( $unconfirmed->can_be_checked_later() ) {
			$this->schedule_check( $order );

			if ( UnconfirmedOrderReturn::TOO_SOON === $unconfirmed->get_reason() ) {
				return;
			}

			if ( UnconfirmedOrderReturn::READ_FAILED === $unconfirmed->get_reason() ) {
				if ( $this->order_return_service->claim_note( $order, $key, 'read_failed' ) ) {
					OrderNotes::add_warning(
						$order,
						sprintf(
							/* translators: %s: what the points are for, such as "refund #123" */
							__( 'Could not check with Leat whether the loyalty points for %s were taken back. This is tried again later; nothing is sent to Leat again until then.', 'leat-crm' ),
							$what
						)
					);
				}

				return;
			}

			if ( $this->order_return_service->claim_note( $order, $key, 'answer_lost' ) ) {
				OrderNotes::add_error(
					$order,
					sprintf(
						/* translators: %s: what the points are for, such as "refund #123" */
						__( 'Could not confirm whether Leat took back the loyalty points for %s. Nothing is sent again until Leat\'s records show whether it went through; this is checked again automatically.', 'leat-crm' ),
						$what
					),
					'' !== $unconfirmed->get_detail() ? $unconfirmed->get_detail() : null
				);
			}

			return;
		}

		if ( $this->order_return_service->claim_note( $order, $key, 'manual' ) ) {
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: what the points are for, such as "refund #123" */
					__( 'Could not confirm whether Leat took back the loyalty points for %s, and Leat\'s records cannot settle it. Check the customer\'s balance in Leat and take back any points owed by hand. No more points are taken back automatically for this order.', 'leat-crm' ),
					$what
				),
				'' !== $unconfirmed->get_detail() ? $unconfirmed->get_detail() : null
			);
		}
	}

	/**
	 * Check the order's unconfirmed returns from the scheduled action, or retry work that found it busy.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $work     The work to retry, a checkpoint key; '' to check the unconfirmed returns.
	 * @param int    $attempt  Which retry this is; 0 for a plain check.
	 * @param int    $errors   How many checks in a row have thrown.
	 * @return void
	 */
	public function handle_scheduled_check( $order_id, $work = '', $attempt = 0, $errors = 0 ): void {
		$order_id = (int) $order_id;
		$work     = (string) $work;

		$this->deferred           = array();
		$this->in_scheduled_check = true;
		$this->scheduled_checks   = array();

		try {
			$this->locked(
				$order_id,
				$work,
				(int) $attempt,
				function () use ( $order_id, $work, $errors ) {
					try {
						$order = $this->load_order( $order_id );

						if ( ! $order instanceof \WC_Order ) {
							return;
						}

						$this->run_work( $order, $work );
					} catch ( OrderLockLost $e ) {
						throw $e;
					} catch ( \Throwable $e ) {
						$this->logger->error(
							'Error checking unconfirmed order returns: ' . $e->getMessage(),
							array(
								'order_id' => $order_id,
								'work'     => $work,
							)
						);

						$this->check_again_after_error( $order_id, (int) $errors + 1 );
					}
				}
			);
		} finally {
			$this->in_scheduled_check = false;
			$this->scheduled_checks   = array();
		}
	}

	/**
	 * After the scheduled check threw, make sure what it left unconfirmed is checked again.
	 *
	 * A return the check confirmed (or resent) whose save then threw keeps its
	 * checkpoint stored. Nothing else comes back to it on its own, so the next
	 * check is scheduled from what is stored. A check that keeps throwing (a hook
	 * failing on every order save) stops after CHECK_ERROR_RETRIES and tells the
	 * merchant. The checkpoint stays, so nothing is sent again, and a later refund
	 * starts a new check.
	 *
	 * @param int $order_id The order ID.
	 * @param int $errors   How many checks in a row have thrown, this one included.
	 * @return void
	 */
	private function check_again_after_error( int $order_id, int $errors ): void {
		try {
			$stored = $this->load_order( $order_id );

			if ( ! $stored instanceof \WC_Order ) {
				return;
			}

			foreach ( array_keys( $this->order_return_service->get_unconfirmed_returns( $stored ) ) as $key ) {
				if ( $this->order_return_service->can_check_later( $stored, (string) $key ) ) {
					if ( $errors > self::CHECK_ERROR_RETRIES ) {
						OrderNotes::add_error( $stored, __( 'The automatic check of this order\'s unconfirmed loyalty point returns kept failing, so it has stopped. Check the customer\'s balance in Leat.', 'leat-crm' ) );

						return;
					}

					$this->schedule_check_after_error( $order_id, $errors );

					return;
				}
			}
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Could not schedule another check of unconfirmed order returns: ' . $e->getMessage(),
				array( 'order_id' => $order_id )
			);
		}
	}

	/**
	 * Return the items refunded before the order's points were awarded.
	 *
	 * Runs on {@see self::POINTS_AWARDED_HOOK}, which OrderProcessor fires only
	 * after Leat confirmed the award, and on {@see self::AWARD_SETTLED_HOOK} and
	 * {@see self::AWARD_UNCONFIRMED_HOOK}. Leat awards points on the order as first
	 * sent, so without this the customer keeps points for items refunded while
	 * the order was still processing.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function catch_up_after_award( $order_id ): void {
		$order_id = (int) $order_id;

		$this->locked(
			$order_id,
			OrderReturnService::CATCH_UP_KEY,
			0,
			function () use ( $order_id ) {
				$order = $this->load_order( $order_id );

				if ( $order instanceof \WC_Order ) {
					$this->catch_up( $order );
				}
			}
		);
	}

	/**
	 * Return the items refunded before the order's points were awarded, on a loaded order.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 * @throws OrderLockLost When this request lost the order's lock; locked() retries it.
	 */
	private function catch_up( \WC_Order $order ): void {
		$result = null;

		try {
			if ( ! OrderProcessor::is_award_settled( $order ) && ! OrderProcessor::is_award_unconfirmed( $order ) ) {
				return;
			}

			if ( ! $this->may_send( $order, OrderReturnService::CATCH_UP_KEY ) ) {
				return;
			}

			// The refunds that exist now are the ones this return covers.
			$covers = array();
			foreach ( $order->get_refunds() as $refund ) {
				$covers[] = (int) $refund->get_id();
			}

			$result = $this->order_return_service->process_catch_up_return( $order, $covers );

			// A read that worked ends the count of failed ones.
			if ( ! ( $result instanceof OrderReturnNoOp && $result->is_not_read() ) && '' !== (string) $order->get_meta( self::CATCH_UP_READ_FAILURES_META ) ) {
				$order->delete_meta_data( self::CATCH_UP_READ_FAILURES_META );
				$order->save();
			}

			$this->note_unreturnable_items( $order, $result );
			$this->record_catch_up_result( $order, $result, $covers );
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Error returning items refunded before the points were awarded: ' . $e->getMessage(),
				array( 'order_id' => $order->get_id() )
			);

			$this->note_catch_up_exception( $order, $e->getMessage(), $result );
		}
	}

	/**
	 * Tell the merchant what came of a catch-up that threw, from what is stored.
	 *
	 * The order object may hold changes its failed save never wrote, so the order
	 * is read again. While the catch-up's checkpoint is stored, the next check reads
	 * Leat and settles it (as landed when Leat took the points back): the note says
	 * so, and must not send the merchant to take the points back by hand as well.
	 * When Leat confirmed the return and its checkpoint is gone, the points were
	 * taken back. Only when neither is true is nothing known to be taken back.
	 *
	 * @param \WC_Order                                                   $order  The order.
	 * @param string                                                      $detail Technical detail.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result What Leat answered, when the throw came after.
	 * @return void
	 * @throws OrderLockLost When this request lost the order's lock; locked() retries it.
	 */
	private function note_catch_up_exception( \WC_Order $order, string $detail, $result ): void {
		try {
			$stored      = $this->load_order( (int) $order->get_id() );
			$unconfirmed = $stored instanceof \WC_Order ? $this->order_return_service->get_unconfirmed_returns( $stored ) : array();

			if ( $stored instanceof \WC_Order && isset( $unconfirmed[ OrderReturnService::CATCH_UP_KEY ] ) ) {
				$final = (string) ( $unconfirmed[ OrderReturnService::CATCH_UP_KEY ]['final'] ?? '' );

				$this->note_unconfirmed(
					$stored,
					OrderReturnService::CATCH_UP_KEY,
					new UnconfirmedOrderReturn( '' !== $final ? $final : UnconfirmedOrderReturn::ANSWER_LOST, $detail )
				);

				return;
			}

			if ( is_array( $result ) ) {
				$this->note_return_result( $order, $result, self::CATCH_UP_REASON );

				return;
			}

			if ( ! empty( $order->get_refunds() ) ) {
				$this->note_catch_up_failed( $order, $detail );
			}
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Could not note what came of returning items refunded before the points were awarded: ' . $e->getMessage(),
				array( 'order_id' => $order->get_id() )
			);
		}
	}

	/**
	 * Tell the merchant, once per item, about refunded items a catch-up could not take back.
	 *
	 * These are refunded items with no Loyalty Order line that were not left out
	 * for not earning points. Leat can't be asked to take their points back, whatever
	 * becomes of the rest of the return. The note names only them, so the merchant
	 * never takes back points the catch-up took. Refusals and "not processed" have
	 * notes of their own that cover every item.
	 *
	 * @param \WC_Order                                                   $order  The order.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result What the catch-up gave.
	 * @return void
	 */
	private function note_unreturnable_items( \WC_Order $order, $result ): void {
		if ( null === $result || is_wp_error( $result ) || ( $result instanceof OrderReturnNoOp && $result->is_not_awarded() ) ) {
			return;
		}

		$noted = $order->get_meta( self::UNRETURNABLE_NOTED_META );
		$noted = is_array( $noted ) ? $noted : array();
		$items = $order->get_items();
		$parts = array();

		foreach ( $this->order_return_service->unreturnable_refunded_items( $order ) as $item_id => $quantity ) {
			$new = $quantity - (int) ( $noted[ $item_id ] ?? 0 );

			if ( $new <= 0 ) {
				continue;
			}

			$noted[ $item_id ] = $quantity;
			$parts[]           = sprintf(
				/* translators: 1: product name, 2: quantity */
				__( '%1$s × %2$d', 'leat-crm' ),
				isset( $items[ $item_id ] ) ? $items[ $item_id ]->get_name() : '#' . $item_id,
				$new
			);
		}

		if ( empty( $parts ) ) {
			return;
		}

		$order->update_meta_data( self::UNRETURNABLE_NOTED_META, $noted );

		if ( ! is_array( $result ) ) {
			// A confirmed return is saved once, with its processed marks; this rides along.
			$order->save();
		}

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: %s: refunded items and quantities, such as "T-shirt × 1, Mug × 2" */
				__( 'The loyalty points for these refunded items could not be taken back because they are not in the Loyalty Order in Leat: %s. Check the customer\'s balance in Leat and take back any points owed for them by hand.', 'leat-crm' ),
				implode( ', ', $parts )
			)
		);
	}

	/**
	 * The refund's line items as order item ID => quantity, and their amounts.
	 *
	 * @param \WC_Order                                     $order  The order.
	 * @param \WC_Order_Refund|\WC_Order|\WC_Abstract_Order $refund The refund.
	 * @return array{0: array<int|string, int|float>, 1: array<int|string, float>}
	 */
	private function refund_line_items( \WC_Order $order, $refund ): array {
		$line_items = array();
		$amounts    = array();

		foreach ( $refund->get_items() as $item_id => $item ) {
			/** The refund line item product. @var \WC_Order_Item_Product $item */
			$original_item_id = $item->get_meta( '_refunded_item_id' );

			$this->logger->info(
				'Processing refund line item',
				array(
					'refund_item_id'   => $item_id,
					'original_item_id' => $original_item_id,
					'product_name'     => $item->get_name(),
					'product_id'       => $item->get_product_id(),
					'variation_id'     => $item->get_variation_id(),
					'quantity'         => $item->get_quantity(),
					'total'            => $item->get_total(),
				)
			);

			if ( $original_item_id ) {
				$line_items[ $original_item_id ] = abs( $item->get_quantity() );
				$amounts[ $original_item_id ]    = abs( $item->get_total() );
				continue;
			}

			// Fallback: Try to match by product ID and variation ID.
			// This handles cases where WooCommerce doesn't set _refunded_item_id properly.
			$matched_item_id = $this->find_matching_order_item( $order, $item );
			if ( $matched_item_id ) {
				$line_items[ $matched_item_id ] = abs( $item->get_quantity() );
				$amounts[ $matched_item_id ]    = abs( $item->get_total() );
			} else {
				$this->logger->error(
					'Could not match refund item to original order item',
					array(
						'refund_item_id' => $item_id,
						'product_name'   => $item->get_name(),
						'product_id'     => $item->get_product_id(),
					)
				);
			}
		}

		return array( $line_items, $amounts );
	}

	/**
	 * Record what came of a refund's return and tell the merchant.
	 *
	 * @param \WC_Order                                                   $order     The order.
	 * @param int                                                         $refund_id The refund ID.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result    The return's result.
	 * @param bool                                                        $partial   Whether to word failures as a partial refund.
	 * @return void
	 */
	private function record_refund_result( \WC_Order $order, int $refund_id, $result, bool $partial ): void {
		$key = OrderReturnService::refund_checkpoint_key( $refund_id );

		if ( $result instanceof OrderReturnNoOp ) {
			// Confirmed: nothing to take back. Marked so the other refund hook doesn't ask again.
			$this->mark_refund_as_processed( $order, $refund_id );
			$this->note_no_op( $order, $result );

			return;
		}

		if ( $result instanceof UnconfirmedOrderReturn ) {
			$this->note_unconfirmed( $order, $key, $result );

			return;
		}

		if ( is_wp_error( $result ) ) {
			$this->logger->error(
				'Order return failed',
				array(
					'order_id'  => $order->get_id(),
					'refund_id' => $refund_id,
					'error'     => $result->get_error_message(),
				)
			);
			OrderNotes::add_error(
				$order,
				( $partial ? 'Failed to process partial loyalty points refund: ' : 'Failed to process loyalty points refund: ' ) . $result->get_error_message() . $this->points_kept_note( $order, $result )
			);

			return;
		}

		if ( ! $result ) {
			OrderNotes::add_error( $order, $partial ? 'Failed to process partial loyalty points refund' : 'Failed to process loyalty points refund' );

			return;
		}

		// Mark refund as processed to prevent duplicate processing; handle_return_result() saves it.
		$this->mark_refund_as_processed( $order, $refund_id, false );

		// Handle the result.
		$this->handle_return_result( $order, $result );
	}

	/**
	 * Record what came of the return of items refunded before the points were awarded.
	 *
	 * @param \WC_Order                                                   $order  The order.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result The return's result.
	 * @param int[]                                                       $covers The refunds the return covers.
	 * @return void
	 */
	private function record_catch_up_result( \WC_Order $order, $result, array $covers ): void {
		if ( null === $result ) {
			return;
		}

		if ( $result instanceof OrderReturnNoOp && $result->is_not_read() ) {
			// Nothing was sent, and its refunds stay unhandled until a catch-up can read Leat's order.
			$this->retry_unread_catch_up( $order );

			return;
		}

		if ( $result instanceof UnconfirmedOrderReturn ) {
			$this->note_unconfirmed( $order, OrderReturnService::CATCH_UP_KEY, $result );

			return;
		}

		if ( is_wp_error( $result ) ) {
			$this->note_catch_up_failed( $order, $result->get_error_message() );

			return;
		}

		if ( $result instanceof OrderReturnNoOp && $result->is_not_awarded() ) {
			if ( OrderProcessor::is_award_unconfirmed( $order ) ) {
				// The award's answer was lost and Leat says it has not processed the order. Leat
				// applies a return it answers this way, so an award still landing leaves these
				// units out (#245): nothing is owed for them, and they are never sent again.
				foreach ( $covers as $refund_id ) {
					$this->mark_refund_as_processed( $order, (int) $refund_id, false );
				}
				$order->save();
				OrderNotes::add_note( $order, __( 'Leat had not processed this order when the items refunded before the award were returned, so any points it awards leave them out and none need taking back.', 'leat-crm' ) );

				return;
			}

			// The refunds carry the promise that their points are taken back after the award.
			$this->note_catch_up_failed( $order, 'Leat answered that it has not processed this order, so it took nothing back.' );

			return;
		}

		// Only the refunds this return covered: one made after it was sent is still to be sent.
		foreach ( $covers as $refund_id ) {
			$this->mark_refund_as_processed( $order, (int) $refund_id, false );
		}

		if ( is_array( $result ) ) {
			$this->handle_return_result( $order, $result, self::CATCH_UP_REASON );

			return;
		}

		$order->save();

		if ( $result instanceof OrderReturnNoOp && $result->is_returned_earlier() ) {
			$this->note_no_op( $order, $result );
		}

		if ( $result instanceof OrderReturnNoOp && $result->is_already_returned() ) {
			// A refund that raced the award: Leat took its items off the order before awarding,
			// so the points awarded are already net of them.
			OrderNotes::add_note( $order, __( 'Leat had already taken the items refunded before the award off this order, so the points awarded leave them out and none needed taking back.', 'leat-crm' ) );
		}
	}

	/**
	 * Try a catch-up that could not read Leat's order again later, or tell the merchant when nothing will.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function retry_unread_catch_up( \WC_Order $order ): void {
		// Counted on the order, apart from lock waits: an order that waited for its lock still gets
		// its read retries, and a read retry starts with no lock back-off.
		$failures = (int) $order->get_meta( self::CATCH_UP_READ_FAILURES_META ) + 1;
		$order->update_meta_data( self::CATCH_UP_READ_FAILURES_META, (string) $failures );
		$order->save();

		if ( $failures <= self::CATCH_UP_READ_RETRIES && function_exists( 'as_schedule_single_action' ) ) {
			$args = array( (int) $order->get_id(), OrderReturnService::CATCH_UP_KEY, 0 );

			if ( ! $this->has_pending_check( $args ) ) {
				as_schedule_single_action( time() + self::CHECK_DELAY, self::CHECK_HOOK, $args, self::CHECK_GROUP );
			}

			$this->logger->warning(
				'Could not read the Loyalty Order for the catch-up after the award; trying again later',
				array(
					'order_id' => $order->get_id(),
					'failures' => $failures,
				)
			);

			return;
		}

		$owed = $this->describe_owed_lines( $order );

		OrderNotes::add_error(
			$order,
			'' !== $owed
				? sprintf(
					/* translators: %s: refunded products and quantities, e.g. "Widget × 1" */
					__( 'Leat\'s order could not be read after the points were awarded, so the points for these items refunded before then were not taken back: %s. The customer keeps those points until you take them back by hand in Leat.', 'leat-crm' ),
					$owed
				)
				: __( 'Leat\'s order could not be read after the points were awarded, so the points for items refunded before then were not taken back. The customer keeps those points until you take them back by hand in Leat.', 'leat-crm' )
		);
	}

	/**
	 * The items the catch-up still owes, for a note: "Widget × 1, Gadget × 2".
	 *
	 * @param \WC_Order $order The order.
	 * @return string '' when nothing can be named.
	 */
	private function describe_owed_lines( \WC_Order $order ): string {
		$owed  = $this->order_return_service->catch_up_owed_lines( $order );
		$uuids = $order->get_meta( '_leat_line_item_uuids' );
		$uuids = is_array( $uuids ) ? $uuids : array();
		$names = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$uuid = isset( $uuids[ $item_id ] ) ? (string) $uuids[ $item_id ] : '';
			if ( '' !== $uuid && ! empty( $owed[ $uuid ] ) ) {
				$names[] = sprintf( '%s × %d', $item->get_name(), (int) $owed[ $uuid ] );
			}
		}

		return implode( ', ', $names );
	}

	/**
	 * For a refused return that asked for the whole order: how many points the customer kept.
	 *
	 * @param \WC_Order $order  The order.
	 * @param \WP_Error $result Leat's refusal.
	 * @return string A sentence to append, or ''.
	 */
	private function points_kept_note( \WC_Order $order, \WP_Error $result ): string {
		$data = $result->get_error_data();
		if ( ! is_array( $data ) || empty( $data[ OrderReturnService::WHOLE_ORDER_REFUSED ] ) ) {
			return '';
		}

		// The number is given once. A take-back by hand isn't recorded here, so repeating it on a
		// later refusal (a cancel after a full refund) could lead to a second take-back.
		if ( '' !== (string) $order->get_meta( self::POINTS_KEPT_NOTED_META ) ) {
			return ' ' . __( 'Leat refused this return. Check the customer\'s balance in Leat before taking any points back by hand.', 'leat-crm' );
		}

		$held = OrderPointsDisplay::points_still_held( $order );
		if ( null === $held || $held <= 0 ) {
			return '';
		}

		$order->update_meta_data( self::POINTS_KEPT_NOTED_META, (string) $held );
		$order->save();

		return ' ' . sprintf(
			/* translators: %d: loyalty points */
			_n(
				'Leat refused this return: the customer still has the %d point this order earned. Take it back by hand in Leat.',
				'Leat refused this return: the customer still has the %d points this order earned. Take them back by hand in Leat.',
				$held,
				'leat-crm'
			),
			$held
		);
	}

	/**
	 * Tell the merchant that the items refunded before the award were not taken back.
	 *
	 * @param \WC_Order $order  The order.
	 * @param string    $detail Technical detail.
	 * @return void
	 */
	private function note_catch_up_failed( \WC_Order $order, string $detail ): void {
		OrderNotes::add_error(
			$order,
			__( 'Could not take back the loyalty points for items refunded before the points were awarded. Take them back by hand in Leat.', 'leat-crm' ),
			$detail
		);
	}


	/**
	 * Record what came of settling one unconfirmed return.
	 *
	 * @param \WC_Order                                                   $order  The order.
	 * @param string                                                      $key    The checkpoint key.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result What the check found or the new send gave.
	 * @param int[]                                                       $covers For a catch-up, the refunds it covers.
	 * @return void
	 */
	private function record_key_result( \WC_Order $order, string $key, $result, array $covers = array() ): void {
		if ( null === $result ) {
			return;
		}

		if ( OrderReturnService::CATCH_UP_KEY === $key ) {
			$this->record_catch_up_result( $order, $result, $covers );

			return;
		}

		if ( OrderReturnService::WITHDRAWAL_KEY === $key ) {
			$this->record_withdrawal_result( $order, $result );

			return;
		}

		if ( 0 === strpos( $key, 'refund_' ) ) {
			$this->record_refund_result( $order, (int) substr( $key, strlen( 'refund_' ) ), $result, true );
		}
	}

	/**
	 * Handle order status changes that should trigger point withdrawals.
	 *
	 * @param int $order_id The order ID.
	 */
	public function handle_order_status_change( int $order_id ): void {
		$this->locked(
			$order_id,
			OrderReturnService::WITHDRAWAL_KEY,
			0,
			function () use ( $order_id ) {
				$order = $this->load_order( $order_id );
				if ( ! $order instanceof \WC_Order ) {
					$this->logger->error( "Order not found: {$order_id}" );
					return;
				}

				$this->withdraw( $order );
			}
		);
	}

	/**
	 * Withdraw the order's points for its status, on a loaded order.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function withdraw( \WC_Order $order ): void {
		$order_id = $order->get_id();

		try {
			// Check if order has Leat order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );
			if ( ! $order_uuid ) {
				$this->logger->info( "No Leat order UUID found for order {$order_id}, skipping status-based refund processing" );
				return;
			}

			// Check if points have already been withdrawn for this order.
			if ( $order->get_meta( '_leat_points_withdrawn' ) ) {
				$this->logger->info( "Points already withdrawn for order {$order_id}" );
				return;
			}

			if ( ! $this->may_send( $order, OrderReturnService::WITHDRAWAL_KEY ) ) {
				return;
			}

			// Create a synthetic refund data for full order value.
			$refund_data = array(
				'amount'    => $order->get_total(),
				'reason'    => sprintf( 'Order status changed to %s', $order->get_status() ),
				'refund_id' => null, // No actual refund object for status changes.
			);

			// Process the return through Leat API.
			$result = $this->order_return_service->process_return( $order, $refund_data, OrderReturnService::WITHDRAWAL_KEY );

			$this->record_withdrawal_result( $order, $result );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error processing order status change: ' . $e->getMessage() );
			OrderNotes::add_error( $order, 'Error withdrawing loyalty points due to status change: ' . $e->getMessage() );
		}
	}

	/**
	 * Record what came of a status withdrawal and tell the merchant.
	 *
	 * @param \WC_Order                                                   $order  The order.
	 * @param array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null $result The return's result.
	 * @return void
	 */
	private function record_withdrawal_result( \WC_Order $order, $result ): void {
		if ( $result instanceof OrderReturnNoOp ) {
			// Points already taken back leave nothing to withdraw. Points not awarded yet may
			// still be awarded, so a later withdrawal status can still take them back.
			if ( ! $result->is_not_awarded() ) {
				$order->update_meta_data( '_leat_points_withdrawn', 'yes' );
				$order->save();
			}

			$this->note_no_op( $order, $result );

			return;
		}

		if ( $result instanceof UnconfirmedOrderReturn ) {
			$this->note_unconfirmed( $order, OrderReturnService::WITHDRAWAL_KEY, $result );

			return;
		}

		if ( is_wp_error( $result ) ) {
			OrderNotes::add_error( $order, sprintf( 'Failed to withdraw loyalty points due to %s status: %s', $order->get_status(), $result->get_error_message() ) . $this->points_kept_note( $order, $result ) );
			return;
		}

		if ( ! $result ) {
			OrderNotes::add_error( $order, sprintf( 'Failed to withdraw loyalty points due to %s status', $order->get_status() ) );
			return;
		}

		// Mark points as withdrawn to prevent duplicate processing; handle_return_result() saves it.
		$order->update_meta_data( '_leat_points_withdrawn', true );

		// Handle the result.
		$this->handle_return_result( $order, $result, $order->get_status() );
	}

	/**
	 * Handle the return result from the API.
	 *
	 * @param \WC_Order $order  The WooCommerce order.
	 * @param array     $result The API response.
	 * @param string    $reason Optional reason for the withdrawal.
	 */
	private function handle_return_result( \WC_Order $order, array $result, string $reason = 'refund' ): void {
		$return_uuid = $result['return']['uuid'] ?? null;
		if ( $return_uuid ) {
			$order->update_meta_data( '_leat_last_return_uuid', $return_uuid );
		}

		OrderPointsDisplay::record_return_result( $order, $result );

		// The one save for a confirmed return: it carries the cleared checkpoint, the returned
		// items and the caller's processed mark together, before any note says it worked. If it
		// fails, the checkpoint is still stored, so the return is checked, not sent again.
		$order->save();

		$this->note_return_result( $order, $result, $reason );
	}

	/**
	 * Tell the merchant how many points a confirmed return took back.
	 *
	 * @param \WC_Order $order  The WooCommerce order.
	 * @param array     $result The API response.
	 * @param string    $reason The reason given to handle_return_result().
	 * @return void
	 */
	private function note_return_result( \WC_Order $order, array $result, string $reason ): void {
		// Extract the result data from the response.
		if ( ! isset( $result['result'] ) ) {
			$this->logger->warning( 'No result data in return response' );
			return;
		}

		$result_data = $result['result'];

		// Handle points transaction result.
		if ( isset( $result_data['type'] ) && 'points_transaction' === $result_data['type'] ) {
			$points      = $result_data['data']['points'] ?? 0;
			$new_balance = $result_data['data']['new_balance'] ?? null;

			// Leat recorded the return but took back no points ("Order return did not result in
			// change in points issued"): say so plainly instead of "Refunded 0 loyalty points".
			if ( ! is_numeric( $points ) || 0 === (int) $points ) {
				OrderNotes::add_note( $order, __( 'Return recorded; no loyalty points changed.', 'leat-crm' ) );

				return;
			}

			// Add order note with appropriate message based on reason.
			if ( self::CATCH_UP_REASON === $reason ) {
				OrderNotes::add_success(
					$order,
					sprintf(
						/* translators: 1: number of points, 2: the customer's new balance */
						__( 'Took back %1$d loyalty points for items refunded before the points were awarded. New balance: %2$d', 'leat-crm' ),
						abs( (int) $points ),
						(int) $new_balance
					)
				);
			} elseif ( 'refund' === $reason ) {
				OrderNotes::add_success(
					$order,
					sprintf( 'Refunded %d loyalty points. New balance: %d', abs( $points ), $new_balance )
				);
			} else {
				OrderNotes::add_success(
					$order,
					sprintf( 'Withdrew %d loyalty points due to %s status. New balance: %d', abs( $points ), $reason, $new_balance )
				);
			}
		}
	}

	/**
	 * Tell the merchant, in a neutral note, that the refund took back no points.
	 *
	 * The "not awarded" note is added once per order, however many refunds follow.
	 *
	 * @param \WC_Order       $order The WooCommerce order.
	 * @param OrderReturnNoOp $no_op Why nothing was taken back.
	 * @return void
	 */
	private function note_no_op( \WC_Order $order, OrderReturnNoOp $no_op ): void {
		if ( $no_op->is_not_awarded() ) {
			if ( $order->get_meta( self::NOT_AWARDED_NOTED_META ) ) {
				return;
			}

			$order->update_meta_data( self::NOT_AWARDED_NOTED_META, 'yes' );
			$order->save();

			OrderNotes::add_note( $order, __( 'No loyalty points had been awarded for this order yet, so none were taken back. If points are awarded later, the points for refunded items are taken back right after.', 'leat-crm' ) );

			return;
		}

		if ( $no_op->is_returned_earlier() ) {
			// Leat's records show the return, but not how many points it took back, so the earned
			// message is hidden. Almost always that is right: a return checked against a checkpoint
			// was nearly always sent after the award (a refund's return is only sent once points were
			// awarded, and the catch-up runs right after the award), so it took back points the award
			// included. One case is wrong: a return racing the award whose answer was lost (rather than
			// a definite 140007) can land before the award, which then already left it out, and still
			// be reported here as landed. Hiding the message then is a needless omission, not a wrong
			// figure, so it fails safe; it is display only, and no points move.
			OrderPointsDisplay::record_taken_back( $order, null );
			$order->save();

			OrderNotes::add_success( $order, __( 'Leat\'s records show the earlier unconfirmed return went through, so the loyalty points were taken back.', 'leat-crm' ) );

			return;
		}

		if ( $no_op->is_not_sent() ) {
			OrderNotes::add_note( $order, __( 'The refunded products do not earn loyalty points, so no points changed.', 'leat-crm' ) );

			return;
		}

		OrderNotes::add_note( $order, __( 'The loyalty points were already taken back, so no points changed.', 'leat-crm' ) );
	}

	/**
	 * Check if a refund has already been processed.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $refund_id The refund ID.
	 * @return bool True if already processed, false otherwise.
	 */
	private function is_refund_already_processed( \WC_Order $order, int $refund_id ): bool {
		$processed_refunds = $order->get_meta( '_leat_processed_refunds' ) ? $order->get_meta( '_leat_processed_refunds' ) : array();
		return in_array( $refund_id, $processed_refunds, true );
	}

	/**
	 * Mark a refund as processed.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $refund_id The refund ID.
	 * @param bool      $save      Whether to save the order now; false when the caller saves once.
	 */
	private function mark_refund_as_processed( \WC_Order $order, int $refund_id, bool $save = true ): void {
		$processed_refunds = $order->get_meta( '_leat_processed_refunds' ) ? $order->get_meta( '_leat_processed_refunds' ) : array();

		// Saved even when the refund was already marked: the save also carries what the return service
		// left unsaved (the cleared checkpoint, the returned items), so all of it lands together.
		if ( in_array( $refund_id, $processed_refunds, true ) ) {
			if ( $save ) {
				$order->save();
			}

			return;
		}

		$processed_refunds[] = $refund_id;
		$order->update_meta_data( '_leat_processed_refunds', $processed_refunds );

		if ( $save ) {
			$order->save();
		}

		$this->logger->info(
			'Marked refund as processed',
			array(
				'order_id'  => $order->get_id(),
				'refund_id' => $refund_id,
			)
		);
	}

	/**
	 * Find a matching order item for a refund item when _refunded_item_id is missing.
	 *
	 * This is a fallback mechanism for cases where WooCommerce doesn't properly
	 * set the _refunded_item_id meta on refund line items.
	 *
	 * @param \WC_Order              $order       The original order.
	 * @param \WC_Order_Item_Product $refund_item The refund line item.
	 * @return int|null The matching order item ID, or null if no match found.
	 */
	private function find_matching_order_item( \WC_Order $order, \WC_Order_Item_Product $refund_item ): ?int {
		$refund_product_id   = $refund_item->get_product_id();
		$refund_variation_id = $refund_item->get_variation_id();
		$refund_quantity     = abs( $refund_item->get_quantity() );

		$this->logger->info(
			'Searching for matching order item',
			array(
				'order_id'         => $order->get_id(),
				'refund_product'   => $refund_product_id,
				'refund_variation' => $refund_variation_id,
				'refund_quantity'  => $refund_quantity,
			)
		);

		// Get already returned items to calculate remaining quantities.
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ? $order->get_meta( '_leat_line_item_uuids' ) : array();
		$returned_items  = $order->get_meta( '_leat_returned_items' ) ? $order->get_meta( '_leat_returned_items' ) : array();

		// Try to find a matching item in the original order.
		foreach ( $order->get_items() as $item_id => $item ) {
			/** The order item product. @var \WC_Order_Item_Product $item */
			$item_product_id   = $item->get_product_id();
			$item_variation_id = $item->get_variation_id();

			// Match by product ID and variation ID.
			if ( $item_product_id === $refund_product_id && $item_variation_id === $refund_variation_id ) {
				// Check if this item has a Leat UUID and if there's remaining quantity to return.
				if ( isset( $line_item_uuids[ $item_id ] ) ) {
					$uuid             = $line_item_uuids[ $item_id ];
					$original_qty     = $item->get_quantity();
					$already_returned = $returned_items[ $uuid ] ?? 0;
					$remaining_qty    = $original_qty - $already_returned;

					$this->logger->info(
						'Checking potential match',
						array(
							'order_id'         => $order->get_id(),
							'item_id'          => $item_id,
							'uuid'             => $uuid,
							'original_qty'     => $original_qty,
							'already_returned' => $already_returned,
							'remaining_qty'    => $remaining_qty,
							'refund_quantity'  => $refund_quantity,
						)
					);

					// Only match if there's enough remaining quantity.
					if ( $remaining_qty >= $refund_quantity ) {
						$this->logger->info(
							'Found matching order item',
							array(
								'order_id' => $order->get_id(),
								'item_id'  => $item_id,
								'uuid'     => $uuid,
							)
						);
						return (int) $item_id;
					}
				}
			}
		}

		$this->logger->warning(
			'No matching order item found',
			array(
				'order_id'         => $order->get_id(),
				'refund_product'   => $refund_product_id,
				'refund_variation' => $refund_variation_id,
			)
		);

		return null;
	}
}
