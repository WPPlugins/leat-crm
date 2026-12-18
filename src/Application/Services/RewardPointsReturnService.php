<?php
/**
 * Returns the points a customer spent on a reward when its order is refunded.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Domain\Services\RewardReturnCalculator;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Logger;
use Leat\Settings;
use Leat\Utils\OrderNotes;

/**
 * Gives back the credits a customer spent on a reward when its order is refunded.
 *
 * A reward redemption is a Leat reward reception: it spends the customer's
 * credits and gives them a WooCommerce coupon. When an order that used such a
 * coupon is fully refunded, every store gives back what is left of those
 * credits (docs/shopify-parity-decisions.md, decision 6). A partial refund
 * gives back a share, worked out by {@see RewardReturnCalculator}, only when
 * the "Refund reward points on partial returns" setting is on and the order
 * was placed after it was last switched on.
 *
 * What was returned is kept per reward reception on the order
 * (`_leat_reward_point_returns`), so repeated refund events return nothing
 * twice. Every request to Leat is recorded as pending on the order before it
 * is sent. When Leat's answer is lost the entry stays pending, and nothing
 * more is returned automatically for that reward on that order: sending
 * another credit reception could give the credits twice.
 *
 * Nothing is returned for a reward the customer can still use, or whose points
 * were already given back another way: one refunded from the customer page, one
 * whose points another order returned, or one removed from the order before
 * any points were returned for it. Every return runs under the order's lock
 * ({@see OrderLock}), and work that finds the order busy is retried later.
 */
class RewardPointsReturnService {

	/**
	 * The setting that turns this on.
	 */
	public const SETTING_ID = 'refund_reward_points_on_partial_returns';

	/**
	 * Option holding the time the setting was last switched on.
	 */
	public const ENABLED_AT_OPTION = 'leat_refund_reward_points_on_partial_returns_enabled_at';

	/**
	 * Order meta: reward reception UUID => what was returned for it.
	 */
	public const LEDGER_META = '_leat_reward_point_returns';

	/**
	 * Action Scheduler hook that retries work which found its order busy.
	 */
	public const RETRY_HOOK = 'leat_reward_points_return_retry';

	/**
	 * Action Scheduler group for the retries.
	 */
	public const RETRY_GROUP = 'leat-reward-returns';

	/**
	 * Return method: reverse the reward reception in Leat.
	 */
	private const METHOD_REVERSE = 'reverse';

	/**
	 * Return method: give the credits back with a credit reception.
	 */
	private const METHOD_CREDIT = 'credit';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Leat reward repository.
	 *
	 * @var LeatRewardRepositoryInterface
	 */
	private $reward_repository;

	/**
	 * Leat credit reception repository.
	 *
	 * @var LeatCreditReceptionRepositoryInterface
	 */
	private $credit_reception_repository;

	/**
	 * Share calculator.
	 *
	 * @var RewardReturnCalculator
	 */
	private $calculator;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Per-order lock, shared with the order-return path.
	 *
	 * @var OrderLock
	 */
	private $order_lock;

	/**
	 * Orders whose retry this request already scheduled.
	 *
	 * @var array<int, bool>
	 */
	private $deferred = array();

	/**
	 * Constructor.
	 *
	 * @param Settings                               $settings                    Settings.
	 * @param LeatRewardRepositoryInterface          $reward_repository           Leat reward repository.
	 * @param LeatCreditReceptionRepositoryInterface $credit_reception_repository Leat credit reception repository.
	 * @param RewardReturnCalculator                 $calculator                  Share calculator.
	 * @param Logger                                 $logger                      Logger.
	 * @param OrderLock|null                         $order_lock                  Per-order lock; one on ExpiringOptionLock when omitted.
	 */
	public function __construct(
		Settings $settings,
		LeatRewardRepositoryInterface $reward_repository,
		LeatCreditReceptionRepositoryInterface $credit_reception_repository,
		RewardReturnCalculator $calculator,
		Logger $logger,
		?OrderLock $order_lock = null
	) {
		$this->settings                    = $settings;
		$this->reward_repository           = $reward_repository;
		$this->credit_reception_repository = $credit_reception_repository;
		$this->calculator                  = $calculator;
		$this->logger                      = $logger;
		$this->order_lock                  = $order_lock ?? new OrderLock( new ExpiringOptionLock() );
	}

	/**
	 * Register hooks.
	 *
	 * WooCommerce decides whether a refund is partial or full and fires one of
	 * these two hooks for every refund, including the one it creates when an
	 * order is set to Refunded by hand.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_order_partially_refunded', array( $this, 'handle_partial_refund' ), 20, 2 );
		add_action( 'woocommerce_order_fully_refunded', array( $this, 'handle_full_refund' ), 20, 2 );
		add_action( self::RETRY_HOOK, array( $this, 'handle_retry' ), 10, 3 );

		add_action( 'add_option_leat_' . self::SETTING_ID, array( $this, 'handle_setting_added' ), 10, 2 );
		add_action( 'update_option_leat_' . self::SETTING_ID, array( $this, 'handle_setting_updated' ), 10, 2 );
	}

	/**
	 * Record when the setting is saved for the first time.
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The new value.
	 * @return void
	 */
	public function handle_setting_added( $option, $value ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		if ( 'on' === $value ) {
			update_option( self::ENABLED_AT_OPTION, time() );
		}
	}

	/**
	 * Record when the setting is switched from off to on.
	 *
	 * @param mixed $old_value The old value.
	 * @param mixed $value     The new value.
	 * @return void
	 */
	public function handle_setting_updated( $old_value, $value ): void {
		if ( 'on' === $value && 'on' !== $old_value ) {
			update_option( self::ENABLED_AT_OPTION, time() );
		}
	}

	/**
	 * Handle a partial refund.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_partial_refund( $order_id, $refund_id ): void {
		$this->handle_refund( (int) $order_id, (int) $refund_id, false );
	}

	/**
	 * Handle a refund that leaves nothing to refund.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_full_refund( $order_id, $refund_id ): void {
		$this->handle_refund( (int) $order_id, (int) $refund_id, true );
	}

	/**
	 * Return the credits due for every reward the order used, under the order's lock.
	 *
	 * @param int  $order_id    The order ID.
	 * @param int  $refund_id   The refund ID, for logging.
	 * @param bool $full_refund Whether the order is now fully refunded.
	 * @return void
	 */
	public function handle_refund( int $order_id, int $refund_id, bool $full_refund ): void {
		// Full refunds always return the rest; partial ones only behind the setting.
		if ( ! $full_refund && ! $this->is_enabled() ) {
			return;
		}

		$this->locked( $order_id, $refund_id, $full_refund, 0, null );
	}

	/**
	 * Retry work that found its order busy.
	 *
	 * Whether the order is fully refunded is read from the order's refunds now,
	 * not from its status: a later refund may have completed it meanwhile, and a
	 * status changed by hand after a full refund still leaves it fully refunded.
	 *
	 * @param int       $order_id     The order ID.
	 * @param int       $attempt      Which retry this is, from 1.
	 * @param bool|null $use_recorded Whether WooCommerce still counted the order's coupon use when the
	 *                                refund came in; null for retries scheduled before this was kept.
	 * @return void
	 */
	public function handle_retry( $order_id, $attempt = 1, $use_recorded = null ): void {
		$order_id = (int) $order_id;

		// Each retry is its own piece of work: a queue runner runs many in one long-lived request,
		// and a retry deferred earlier in that request must not stop this one being rescheduled.
		$this->deferred = array();

		$order = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$full_refund = $this->is_fully_refunded( $order );

		if ( ! $full_refund && ! $this->is_enabled() ) {
			return;
		}

		$this->locked( $order_id, 0, $full_refund, (int) $attempt, null === $use_recorded ? null : (bool) $use_recorded );
	}

	/**
	 * Whether the order's refunds leave nothing to refund, as WooCommerce decides it.
	 *
	 * Mirrors wc_create_refund(): nothing left to refund in money, and no unrefunded
	 * free item (a free product reward line is one). A free item left unrefunded
	 * still counts as fully refunded when the order is set to Refunded: WooCommerce
	 * refunds the whole amount then without listing the lines.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function is_fully_refunded( \WC_Order $order ): bool {
		if ( (float) $order->get_remaining_refund_amount() > 0 ) {
			return false;
		}

		if ( 'refunded' === $order->get_status() ) {
			return true;
		}

		return ! ( $order->has_free_item() && (int) $order->get_remaining_refund_items() > 0 );
	}

	/**
	 * Run the return for an order under its lock, or retry it later when another request holds it.
	 *
	 * Every step is safe to run again: what was returned and what is pending are kept per
	 * reward on the order.
	 *
	 * @param int       $order_id    The order ID.
	 * @param int       $refund_id   The refund ID, for logging; 0 on a retry.
	 * @param bool      $full_refund Whether the order is now fully refunded.
	 * @param int       $attempt      How many times it has been retried already.
	 * @param bool|null $use_recorded On a retry, whether the coupon use was counted when the refund came in.
	 * @return void
	 */
	private function locked( int $order_id, int $refund_id, bool $full_refund, int $attempt, ?bool $use_recorded ): void {
		try {
			$ran = $this->order_lock->run(
				$order_id,
				function () use ( $order_id, $refund_id, $full_refund, $use_recorded ) {
					$this->return_for_order( $order_id, $refund_id, $full_refund, $use_recorded );
				}
			);

			if ( $ran ) {
				return;
			}
		} catch ( OrderLockLost $e ) {
			$this->logger->warning( 'Lost the order\'s lock while returning reward points; retrying later', array( 'order_id' => $order_id ) );
		}

		$this->defer( $order_id, $attempt + 1, $use_recorded );
	}

	/**
	 * Hand work that found its order busy to Action Scheduler.
	 *
	 * Keeps whether WooCommerce counted the order's coupon use at the refund, so a retry that finds the
	 * order cancelled since still knows the refund came first.
	 *
	 * @param int       $order_id     The order ID.
	 * @param int       $attempt      Which retry this is, from 1.
	 * @param bool|null $use_recorded Known from an earlier retry; read from the order when null.
	 * @return void
	 */
	private function defer( int $order_id, int $attempt, ?bool $use_recorded ): void {
		if ( isset( $this->deferred[ $order_id ] ) ) {
			return;
		}
		$this->deferred[ $order_id ] = true;

		$this->logger->info(
			'Another request is working on this order; returning reward points later',
			array(
				'order_id' => $order_id,
				'attempt'  => $attempt,
			)
		);

		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			$this->logger->error( 'Could not retry returning reward points for a busy order: Action Scheduler is not available', array( 'order_id' => $order_id ) );

			$order = wc_get_order( $order_id );
			if ( $order instanceof \WC_Order ) {
				OrderNotes::add_error(
					$order,
					__( 'The reward points for this refund were not returned: the order was busy and nothing could retry it later. Return the points by hand in Leat.', 'leat-crm' )
				);
			}

			return;
		}

		if ( null === $use_recorded ) {
			$order        = wc_get_order( $order_id );
			$use_recorded = $order instanceof \WC_Order && $this->coupon_use_is_recorded( $order );
		}

		$args = array( $order_id, $attempt, $use_recorded );

		if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::RETRY_HOOK, $args, self::RETRY_GROUP ) ) {
			return;
		}

		as_schedule_single_action( time() + ReturnHandler::lock_retry_delay( $attempt ), self::RETRY_HOOK, $args, self::RETRY_GROUP );

		OrderBusyNotice::maybe_note( $order_id, $attempt );
	}

	/**
	 * Return the credits due for every reward the order used. Runs under the order's lock.
	 *
	 * @param int       $order_id    The order ID.
	 * @param int       $refund_id   The refund ID, for logging.
	 * @param bool      $full_refund  Whether the order is now fully refunded.
	 * @param bool|null $use_recorded On a retry, whether the coupon use was counted when the refund came in.
	 * @return void
	 * @throws OrderLockLost When another request took the order over.
	 */
	private function return_for_order( int $order_id, int $refund_id, bool $full_refund, ?bool $use_recorded = null ): void {
		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order ) {
				return;
			}

			// Read past the meta cache: another request may have saved the ledger since this one read it.
			$order->read_meta_data( true );

			if ( ! $full_refund && ! $this->was_placed_after_enabling( $order ) ) {
				return;
			}

			$ledger = $this->load_ledger( $order );

			if ( empty( $ledger ) ) {
				return;
			}

			// A cancelled, failed or unpaid order has its coupon use released, so the customer can
			// use the reward again. Returning the points too would give the reward's value twice.
			// A coupon this order already returned points for stays unusable (RefundedRewardCouponGuard),
			// so the rest of its points can still be returned.
			if ( ! $this->coupon_use_is_recorded( $order ) ) {
				$released = array();

				// A full refund that came in while the use was still counted, and found the order busy, returns
				// the points on its retry even when the order was cancelled meanwhile, as it would have without
				// the wait: the mark written before the return keeps the coupon unusable. Unless the coupon was
				// used again since.
				$refund_came_first = $full_refund && true === $use_recorded;
				$reused            = array();

				foreach ( $ledger as $reception_uuid => $entry ) {
					$coupon = (string) ( $entry['coupon'] ?? '' );

					if ( $this->is_marked_for( $coupon, (int) $order->get_id() ) ) {
						continue;
					}

					if ( ! $refund_came_first ) {
						$released[ $reception_uuid ] = $entry;
					} elseif ( $this->coupon_is_in_use( $coupon ) ) {
						$reused[ $reception_uuid ] = $entry;
					}
				}

				$this->note_released_coupons( $order, $released );
				$this->note_reused_coupons( $order, $reused );
				$ledger = array_diff_key( $ledger, $released, $reused );
			}

			if ( empty( $ledger ) ) {
				return;
			}

			$share    = $this->calculator->refunded_share( $this->refund_lines( $order ) );
			$on_order = $this->coupon_discounts( $order );

			foreach ( array_keys( $ledger ) as $reception_uuid ) {
				$this->return_for_reward( $order, (string) $reception_uuid, $share, $full_refund, $on_order );
			}
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Error returning reward points for a refund: ' . $e->getMessage(),
				array(
					'order_id'  => $order_id,
					'refund_id' => $refund_id,
				)
			);
		}
	}

	/**
	 * Whether the setting is on.
	 *
	 * @return bool
	 */
	private function is_enabled(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( self::SETTING_ID );
	}

	/**
	 * Whether the order was placed after the setting was last switched on.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function was_placed_after_enabling( \WC_Order $order ): bool {
		$enabled_at = (int) get_option( self::ENABLED_AT_OPTION, 0 );

		// Switched on while these hooks were not loaded (e.g. while disconnected): count from now,
		// so no order placed before this moment is treated as covered.
		if ( $enabled_at <= 0 ) {
			update_option( self::ENABLED_AT_OPTION, time() );
			return false;
		}

		$created = $order->get_date_created();

		return null !== $created && $created->getTimestamp() >= $enabled_at;
	}

	/**
	 * Whether WooCommerce still counts the order's use of its coupons.
	 *
	 * WooCommerce releases a coupon's use when its order is cancelled, fails or
	 * is trashed, and only records it once the order is placed (pending,
	 * on-hold, processing, completed). A refund does not release it.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function coupon_use_is_recorded( \WC_Order $order ): bool {
		$data_store = $order->get_data_store();

		if ( ! is_object( $data_store ) || ! is_callable( array( $data_store, 'get_recorded_coupon_usage_counts' ) ) ) {
			return true;
		}

		return (bool) $data_store->get_recorded_coupon_usage_counts( $order );
	}

	/**
	 * Tell the merchant, once per reward, why no points were returned for a released coupon.
	 *
	 * @param \WC_Order                           $order  The order.
	 * @param array<string, array<string, mixed>> $ledger Reception UUID => entry.
	 * @return void
	 */
	private function note_released_coupons( \WC_Order $order, array $ledger ): void {
		foreach ( $ledger as $reception_uuid => $entry ) {
			if ( ! empty( $entry['released_noted'] ) || ! empty( $entry['reversed'] ) ) {
				continue;
			}

			$this->update_entry( $order, (string) $reception_uuid, array( 'released_noted' => true ) );
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: coupon code */
					__( 'Reward points for coupon %s were not returned: WooCommerce released the coupon when the order was cancelled or not paid, so the customer can use it again.', 'leat-crm' ),
					(string) ( $entry['coupon'] ?? '' )
				)
			);
		}
	}

	/**
	 * Whether WooCommerce counts a use of the coupon now, on any order, or a checkout in progress holds it.
	 *
	 * @param string $coupon_code The coupon code.
	 * @return bool True when unknown.
	 */
	private function coupon_is_in_use( string $coupon_code ): bool {
		global $wpdb;

		$coupon_id = '' !== $coupon_code ? (int) wc_get_coupon_id_by_code( $coupon_code ) : 0;

		if ( $coupon_id <= 0 || ! is_object( $wpdb ) ) {
			return true;
		}

		if ( (int) get_post_meta( $coupon_id, 'usage_count', true ) > 0 ) {
			return true;
		}

		// WooCommerce holds a coupon for a checkout being placed with a `_coupon_held_<expiry>_<key>` row.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live holds must be read past the meta cache.
		$holds = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(meta_id) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s AND meta_key > %s",
				$coupon_id,
				$wpdb->esc_like( '_coupon_held_' ) . '%',
				'_coupon_held_' . time()
			)
		);

		return ! is_numeric( $holds ) || (int) $holds > 0;
	}

	/**
	 * Tell the merchant, once per reward, why no points were returned for a coupon used again since.
	 *
	 * @param \WC_Order                           $order  The order.
	 * @param array<string, array<string, mixed>> $ledger Reception UUID => entry.
	 * @return void
	 */
	private function note_reused_coupons( \WC_Order $order, array $ledger ): void {
		foreach ( $ledger as $reception_uuid => $entry ) {
			if ( ! empty( $entry['reused_noted'] ) ) {
				continue;
			}

			$this->update_entry( $order, (string) $reception_uuid, array( 'reused_noted' => true ) );
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: coupon code */
					__( 'Reward points for coupon %s were not returned: the order was cancelled before they could be, and the customer has used the coupon again since.', 'leat-crm' ),
					(string) ( $entry['coupon'] ?? '' )
				)
			);
		}
	}

	/**
	 * Read the ledger, adding any reward coupon on the order it does not list yet.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<string, array<string, mixed>> Reception UUID => entry.
	 */
	private function load_ledger( \WC_Order $order ): array {
		$ledger = $order->get_meta( self::LEDGER_META );
		$ledger = is_array( $ledger ) ? $ledger : array();
		$added  = false;

		foreach ( $order->get_items( 'coupon' ) as $coupon_item ) {
			if ( ! $coupon_item instanceof \WC_Order_Item_Coupon ) {
				continue;
			}

			$code      = (string) $coupon_item->get_code();
			$coupon_id = (int) wc_get_coupon_id_by_code( $code );

			if ( $coupon_id <= 0 ) {
				continue;
			}

			$reception_uuid = (string) get_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_UUID, true );

			if ( '' === $reception_uuid || isset( $ledger[ $reception_uuid ] ) ) {
				continue;
			}

			$ledger[ $reception_uuid ] = array(
				'coupon'       => $code,
				'cost'         => $this->reward_cost( $coupon_id ),
				'contact_uuid' => $this->contact_uuid( $order, $coupon_id ),
				'returned'     => 0,
				'reversed'     => false,
				'pending'      => null,
			);
			$added                     = true;
		}

		if ( $added ) {
			$order->update_meta_data( self::LEDGER_META, $ledger );
			$order->save();
		}

		return $ledger;
	}

	/**
	 * Credits the reward cost.
	 *
	 * Taken from the coupon, which records what the reward reception cost. Coupons
	 * made before it did have no known cost: the spend rule's credit cost may have
	 * changed since, so it is not used. Such a reward gets no share back on a
	 * partial refund, and a full refund reverses the reception, which returns
	 * what it cost without needing the number.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return int 0 when unknown.
	 */
	private function reward_cost( int $coupon_id ): int {
		$credits = get_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_CREDITS, true );

		return is_numeric( $credits ) && (int) $credits > 0 ? (int) $credits : 0;
	}

	/**
	 * The Leat contact whose credits paid for the reward.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $coupon_id The coupon ID.
	 * @return string Empty when unknown.
	 */
	private function contact_uuid( \WC_Order $order, int $coupon_id ): string {
		$uuid = (string) get_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_CONTACT_UUID, true );

		if ( '' === $uuid ) {
			$uuid = (string) $order->get_meta( '_leat_contact_uuid' );
		}

		if ( '' === $uuid && $order->get_user_id() ) {
			$uuid = (string) get_user_meta( $order->get_user_id(), 'leat_contact_uuid', true );
		}

		return $uuid;
	}

	/**
	 * The product lines with their discount and refunded quantity.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{quantity: int|float, refunded_quantity: int|float, discount: float}>
	 */
	private function refund_lines( \WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$lines[] = array(
				'quantity'          => $item->get_quantity(),
				'refunded_quantity' => abs( (float) $order->get_qty_refunded_for_item( $item_id ) ),
				'discount'          => (float) $item->get_subtotal() - (float) $item->get_total(),
			);
		}

		return $lines;
	}

	/**
	 * The coupons on the order, with the discount each gave.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<string, float> Formatted coupon code => discount.
	 */
	private function coupon_discounts( \WC_Order $order ): array {
		$discounts = array();

		foreach ( $order->get_items( 'coupon' ) as $coupon_item ) {
			if ( $coupon_item instanceof \WC_Order_Item_Coupon ) {
				$code               = wc_format_coupon_code( (string) $coupon_item->get_code() );
				$discounts[ $code ] = ( $discounts[ $code ] ?? 0.0 ) + (float) $coupon_item->get_discount();
			}
		}

		return $discounts;
	}

	/**
	 * Return what is due for one reward.
	 *
	 * @param \WC_Order $order          The order.
	 * @param string    $reception_uuid The reward reception UUID.
	 * @param float     $share          Share covered by the refunds so far.
	 * @param bool      $full_refund    Whether the order is now fully refunded.
	 * @param array     $on_order       Formatted code => discount of each coupon on the order now.
	 * @return void
	 * @throws OrderLockLost When another request took the order over.
	 */
	private function return_for_reward( \WC_Order $order, string $reception_uuid, float $share, bool $full_refund, array $on_order ): void {
		$ledger = $order->get_meta( self::LEDGER_META );
		$entry  = is_array( $ledger ) && isset( $ledger[ $reception_uuid ] ) && is_array( $ledger[ $reception_uuid ] ) ? $ledger[ $reception_uuid ] : null;

		if ( null === $entry || ! empty( $entry['reversed'] ) ) {
			return;
		}

		$coupon = (string) ( $entry['coupon'] ?? '' );

		if ( $this->returned_elsewhere( $order, $reception_uuid, $entry, $coupon, $on_order ) ) {
			return;
		}

		// An unconfirmed request blocks further automatic returns, even a reversal: the merchant may
		// return the points by hand after reading the note, and a resent request would add to that.
		if ( ! empty( $entry['pending'] ) ) {
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: coupon code */
					__( 'Reward points for coupon %s were not returned for this refund: an earlier return could not be confirmed. Check the customer\'s balance in Leat and return any points they are owed by hand.', 'leat-crm' ),
					$coupon
				)
			);
			return;
		}

		// WooCommerce keeps each line's discount only as the sum over all coupons, so with another
		// coupon discounting the order the reward's part of the refunded lines is unknown.
		if ( ! $full_refund && $share > 0 && $this->other_coupons_discount( $on_order, $coupon ) ) {
			if ( empty( $entry['shared_discount_noted'] ) ) {
				$this->update_entry( $order, $reception_uuid, array( 'shared_discount_noted' => true ) );
				OrderNotes::add_note(
					$order,
					sprintf(
						/* translators: %s: coupon code */
						__( 'Reward points for coupon %s were not returned for this partial refund: other coupons also discounted this order, so the reward\'s share of the refunded items is unknown. A full refund of the order returns them, or return a share from the customer\'s page in Leat.', 'leat-crm' ),
						$coupon
					)
				);
			}
			return;
		}

		$cost     = (int) ( $entry['cost'] ?? 0 );
		$returned = (int) ( $entry['returned'] ?? 0 );
		$contact  = (string) ( $entry['contact_uuid'] ?? '' );

		// Reversing gives back the whole cost, so only use it when nothing was returned yet. It needs
		// neither the cost nor the contact, so a full refund also works for coupons that lack them.
		if ( 0 === $returned && ( $full_refund || ( $cost > 0 && $this->calculator->credits_due( $cost, 0, $share, false ) >= $cost ) ) ) {
			$method = self::METHOD_REVERSE;
			$due    = max( 0, $cost );
		} else {
			$method = self::METHOD_CREDIT;
			$due    = $this->calculator->credits_due( $cost, $returned, $share, $full_refund );

			if ( $due <= 0 ) {
				if ( $cost <= 0 && $share > 0 && empty( $entry['unknown_cost_noted'] ) ) {
					$this->update_entry( $order, $reception_uuid, array( 'unknown_cost_noted' => true ) );
					OrderNotes::add_warning(
						$order,
						sprintf(
							/* translators: %s: coupon code */
							__( 'Reward points for coupon %s were not returned: the number of points the reward cost is unknown. Return them from the customer\'s page in Leat if they are owed.', 'leat-crm' ),
							$coupon
						)
					);
				}
				return;
			}

			if ( '' === $contact ) {
				OrderNotes::add_warning(
					$order,
					sprintf(
						/* translators: 1: number of points, 2: coupon code */
						__( '%1$d reward points for coupon %2$s were not returned: the customer\'s Leat contact is unknown.', 'leat-crm' ),
						$due,
						$coupon
					)
				);
				return;
			}
		}

		// The reward can no longer be refunded from the customer page: a reversal there after
		// this return (a share by credit reception, or a lost answer) could return the points twice.
		self::mark_coupon_returned( $coupon, (int) $order->get_id() );

		// Checkpoint before the request: if the answer is lost, this stays and blocks a second attempt.
		$this->update_entry(
			$order,
			$reception_uuid,
			array(
				'pending' => array(
					'credits'    => $due,
					'method'     => $method,
					'started_at' => time(),
				),
			)
		);

		// WC_Order::save() swallows failures: without the stored entry, a lost answer could return the points twice.
		$order->read_meta_data( true );
		$stored = $order->get_meta( self::LEDGER_META );
		if ( ! is_array( $stored ) || empty( $stored[ $reception_uuid ]['pending'] ) ) {
			$this->logger->error(
				'Could not store the checkpoint for a reward points return; nothing was sent to Leat',
				array(
					'order_id'  => $order->get_id(),
					'reception' => $reception_uuid,
				)
			);
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: coupon code */
					__( 'The reward points for coupon %s were not returned: this order could not be saved, so nothing was sent to Leat. Return the points by hand in Leat.', 'leat-crm' ),
					$coupon
				)
			);

			return;
		}

		// Stop when another request took the order over: it reads this pending entry and sends nothing.
		$this->order_lock->assert_held( (int) $order->get_id() );

		$outcome = self::METHOD_REVERSE === $method
			? $this->reward_repository->reverse_reward_reception_with_outcome( $reception_uuid )
			: $this->credit_reception_repository->apply_credits_with_outcome( $contact, $due );

		// Whatever Leat answered is saved only by the request that holds the order; the pending entry stays otherwise.
		$this->order_lock->assert_held( (int) $order->get_id() );

		$this->record_outcome( $order, $reception_uuid, $coupon, $due, $returned, $method, $outcome );
	}

	/**
	 * Whether the reward's points were given back another way, or the customer can still use it.
	 *
	 * Tells the merchant once per reward why nothing was returned.
	 *
	 * @param \WC_Order            $order          The order.
	 * @param string               $reception_uuid The reward reception UUID.
	 * @param array<string, mixed> $entry          The ledger entry.
	 * @param string               $coupon         The coupon code.
	 * @param array<string, float> $on_order       Formatted code => discount of each coupon on the order now.
	 * @return bool True when nothing may be returned for it.
	 */
	private function returned_elsewhere( \WC_Order $order, string $reception_uuid, array $entry, string $coupon, array $on_order ): bool {
		$coupon_id = '' !== $coupon ? (int) wc_get_coupon_id_by_code( $coupon ) : 0;
		$order_id  = (string) $order->get_id();
		$marks     = $coupon_id > 0 ? get_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, false ) : array();
		$marks     = is_array( $marks ) ? array_map( 'strval', $marks ) : array();
		$refund    = $coupon_id > 0 ? get_post_meta( $coupon_id, WCCoupons::REWARD_REFUND, true ) : '';

		if ( '' !== $refund && null !== $refund && false !== $refund ) {
			// Refunded (or being refunded) from the customer page, which returns the points itself.
			$reason = 'refunded_noted';
			/* translators: %s: coupon code */
			$note = __( 'Reward points for coupon %s were not returned for this refund: the reward was refunded from the customer\'s page, which returns its points.', 'leat-crm' );
		} elseif ( array() !== array_diff( $marks, array( $order_id ) ) ) {
			$reason = 'other_order_noted';
			/* translators: %s: coupon code */
			$note = __( 'Reward points for coupon %s were not returned for this refund: another order\'s refund already returned them.', 'leat-crm' );
		} elseif ( ! isset( $on_order[ wc_format_coupon_code( $coupon ) ] ) && ! in_array( $order_id, $marks, true ) ) {
			// Removed from the order before any points were returned: WooCommerce gave its use back.
			$reason = 'removed_noted';
			/* translators: %s: coupon code */
			$note = __( 'Reward points for coupon %s were not returned: the coupon was removed from the order, so the customer can use it again.', 'leat-crm' );
		} else {
			return false;
		}

		if ( empty( $entry[ $reason ] ) ) {
			$this->update_entry( $order, $reception_uuid, array( $reason => true ) );
			OrderNotes::add_warning( $order, sprintf( $note, $coupon ) );
		}

		return true;
	}

	/**
	 * Whether the reward coupon carries the mark of a points return by this order.
	 *
	 * @param string $coupon_code The coupon code.
	 * @param int    $order_id    The order ID.
	 * @return bool
	 */
	private function is_marked_for( string $coupon_code, int $order_id ): bool {
		$coupon_id = '' !== $coupon_code ? (int) wc_get_coupon_id_by_code( $coupon_code ) : 0;
		$marks     = $coupon_id > 0 ? get_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, false ) : array();

		return is_array( $marks ) && in_array( (string) $order_id, array_map( 'strval', $marks ), true );
	}

	/**
	 * Whether a coupon other than this reward's discounts the order.
	 *
	 * @param array<string, float> $on_order Formatted code => discount of each coupon on the order now.
	 * @param string               $coupon   The reward's coupon code.
	 * @return bool
	 */
	private function other_coupons_discount( array $on_order, string $coupon ): bool {
		$own = wc_format_coupon_code( $coupon );

		foreach ( $on_order as $code => $discount ) {
			if ( (string) $code !== $own && $discount > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Record on the reward coupon that this order returns (or tries to return) its points.
	 *
	 * Written before the request, so a lost answer still counts; a definite refusal
	 * before anything was returned for the reward removes it again. Idempotent.
	 * {@see RefundedRewardCouponGuard} keeps a coupon with this mark unusable.
	 *
	 * @param string $coupon_code The coupon code.
	 * @param int    $order_id    The order ID.
	 * @return bool Whether the coupon carries the mark for this order now.
	 */
	public static function mark_coupon_returned( string $coupon_code, int $order_id ): bool {
		$coupon_id = '' !== $coupon_code && $order_id > 0 ? (int) wc_get_coupon_id_by_code( $coupon_code ) : 0;

		if ( $coupon_id <= 0 ) {
			return false;
		}

		$marked = get_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, false );

		if ( is_array( $marked ) && in_array( (string) $order_id, array_map( 'strval', $marked ), true ) ) {
			return true;
		}

		return false !== add_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, (string) $order_id );
	}

	/**
	 * Remove this order's points-returned mark from the reward coupon.
	 *
	 * Only for an order that returned nothing for the reward: Leat refused the request, so
	 * nothing needs fencing. Marks of other orders stay.
	 *
	 * @param string $coupon_code The coupon code.
	 * @param int    $order_id    The order ID.
	 * @return void
	 */
	private static function unmark_coupon_returned( string $coupon_code, int $order_id ): void {
		$coupon_id = '' !== $coupon_code && $order_id > 0 ? (int) wc_get_coupon_id_by_code( $coupon_code ) : 0;

		if ( $coupon_id > 0 ) {
			delete_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, (string) $order_id );
		}
	}

	/**
	 * Record what Leat answered and tell the merchant.
	 *
	 * @param \WC_Order              $order          The order.
	 * @param string                 $reception_uuid The reward reception UUID.
	 * @param string                 $coupon         The coupon code.
	 * @param int                    $due            Credits that were sent.
	 * @param int                    $returned       Credits returned before this request.
	 * @param string                 $method         The return method.
	 * @param LoyaltyMutationOutcome $outcome        Leat's answer.
	 * @return void
	 */
	private function record_outcome( \WC_Order $order, string $reception_uuid, string $coupon, int $due, int $returned, string $method, LoyaltyMutationOutcome $outcome ): void {
		if ( $outcome->is_confirmed() ) {
			$this->update_entry(
				$order,
				$reception_uuid,
				array(
					'returned' => $returned + $due,
					'reversed' => self::METHOD_REVERSE === $method,
					'pending'  => null,
				)
			);

			OrderNotes::add_success(
				$order,
				sprintf(
					/* translators: 1: "40 reward points" or "the reward points", 2: coupon code */
					__( 'Returned %1$s spent on coupon %2$s.', 'leat-crm' ),
					$this->points_phrase( $due ),
					$coupon
				)
			);
			return;
		}

		if ( $outcome->is_rejected() ) {
			$this->update_entry( $order, $reception_uuid, array( 'pending' => null ) );

			// Nothing was returned for this reward yet, so the coupon need not stay unusable: without
			// this, a later cancel would leave the customer with neither the coupon nor the points.
			if ( 0 === $returned ) {
				self::unmark_coupon_returned( $coupon, (int) $order->get_id() );
			}

			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: "40 reward points" or "the reward points", 2: coupon code */
					__( 'Leat refused to return %1$s spent on coupon %2$s, so nothing was returned. The next refund on this order tries again, or return them from the customer\'s page in Leat.', 'leat-crm' ),
					$this->points_phrase( $due ),
					$coupon
				),
				$outcome->get_message()
			);
			return;
		}

		$this->logger->error(
			'Could not confirm a reward point return; automatic returns for this reward on this order are stopped.',
			array(
				'order_id'              => $order->get_id(),
				'reward_reception_uuid' => $reception_uuid,
				'credits'               => $due,
				'method'                => $method,
				'error'                 => $outcome->get_message(),
			)
		);

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: "40 reward points" or "the reward points", 2: coupon code */
				__( 'Could not confirm whether Leat returned %1$s spent on coupon %2$s. Check the customer\'s balance in Leat before returning anything by hand. No more points are returned automatically for this reward on this order.', 'leat-crm' ),
				$this->points_phrase( $due ),
				$coupon
			),
			$outcome->get_message()
		);
	}

	/**
	 * "40 reward points", or "the reward points" when the number is unknown.
	 *
	 * @param int $credits The number of credits.
	 * @return string
	 */
	private function points_phrase( int $credits ): string {
		if ( $credits <= 0 ) {
			return __( 'the reward points', 'leat-crm' );
		}

		/* translators: %d: number of points */
		return sprintf( __( '%d reward points', 'leat-crm' ), $credits );
	}

	/**
	 * Merge changes into one ledger entry and save the order.
	 *
	 * @param \WC_Order            $order          The order.
	 * @param string               $reception_uuid The reward reception UUID.
	 * @param array<string, mixed> $changes        The fields to change.
	 * @return void
	 */
	private function update_entry( \WC_Order $order, string $reception_uuid, array $changes ): void {
		$ledger = $order->get_meta( self::LEDGER_META );
		$ledger = is_array( $ledger ) ? $ledger : array();
		$entry  = isset( $ledger[ $reception_uuid ] ) && is_array( $ledger[ $reception_uuid ] ) ? $ledger[ $reception_uuid ] : array();

		$ledger[ $reception_uuid ] = array_merge( $entry, $changes );

		$order->update_meta_data( self::LEDGER_META, $ledger );
		$order->save();
	}
}
