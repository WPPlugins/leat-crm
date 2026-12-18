<?php
/**
 * Gift Card tender hold.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\ValueObjects\OperationLockHandle;
use Leat\Logger;
use Leat\Utils\OrderNotes;

/**
 * Places, keeps and releases the Gift Card tender hold of an Order.
 *
 * When a customer pays (part of) an Order with a Gift Card, the value is debited
 * from the card at order creation so it cannot be spent twice while the customer
 * is at the payment provider. That debit is a *hold*: it is evidenced by the Leat
 * transaction it created, it is placed at most once per card and order, and it is
 * released (the transaction reversed) when the Order is never paid.
 *
 * The ledger lives in one order meta value (`_leat_gift_cards_hold`). The legacy
 * per-transaction meta (`_leat_gift_card_transaction`) and the processed-cards
 * meta are still written for older readers, and orders that only carry the legacy
 * meta are read through a derived ledger, so nothing double-processes.
 */
class GiftcardTenderHold {

	public const META_LEDGER              = '_leat_gift_cards_hold';
	public const META_PENDING             = '_leat_gift_cards_pending';
	public const META_PROCESSED           = '_leat_gift_cards_processed';
	public const META_TRANSACTION         = '_leat_gift_card_transaction';
	public const META_IMMEDIATE_COMPLETE  = '_leat_gift_cards_immediate_processing_complete';
	public const META_PROCESSING_COMPLETE = '_leat_gift_cards_processing_complete';
	public const META_TOTAL_APPLIED       = '_leat_gift_cards_total_applied';
	public const META_ORIGINAL_TOTAL      = '_leat_original_order_total';

	/**
	 * What was taken off the Order's total for its gift cards (#309): the total it was taken
	 * from (`base`), the amount per card and in total, and the total that left (`result`), all
	 * in cents, plus the order it belongs to. Cards are debited from this record, never from
	 * the session, and only while the Order's total still shows the subtraction.
	 */
	public const META_SUBTRACTION = '_leat_gift_cards_subtraction';

	/**
	 * A classic checkout Order whose cards were kept without a record (#309), because its total no
	 * longer matched the cart total it was copied from: that cart total and the Order's total, in
	 * cents. The copied total may already have had the cards taken off, so the Order is not paid
	 * for those cards silently.
	 */
	public const META_UNRECORDED_COPY = '_leat_gift_cards_unrecorded_copy';

	/**
	 * When an Order's gift cards were dropped on the order-pay page or route because they were
	 * never taken off its total (#312). The cards are not added to that Order again there.
	 */
	public const META_DROPPED_ON_ORDER_PAY = '_leat_gift_cards_dropped_on_order_pay';

	/**
	 * Identifies this request on a record written before its Order had an ID (#309).
	 *
	 * @var string|null
	 */
	private static $request_token = null;

	public const RELEASE_REASON_CANCELLED  = 'cancelled';
	public const RELEASE_REASON_FAILED     = 'failed';
	public const RELEASE_REASON_SUPERSEDED = 'superseded';
	public const RELEASE_REASON_REFUND     = 'refund';
	public const RELEASE_REASON_AMOUNT     = 'amount_changed';
	public const RELEASE_REASON_REMOVED    = 'removed';

	/**
	 * The ensure() contexts in which the customer has not paid yet (#309).
	 *
	 * @var string[]
	 */
	public const BEFORE_PAYMENT_CONTEXTS = array( 'checkout', 'store-api', 'order-pay' );

	/**
	 * How many times the per-order hold lock is attempted before giving up.
	 */
	private const LOCK_ATTEMPTS = 10;

	/**
	 * How long to wait between lock attempts, in microseconds.
	 */
	private const LOCK_RETRY_INTERVAL = 200000;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Gift card repository.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $giftcard_repository;

	/**
	 * Cross-request lock serialising the hold of one order.
	 *
	 * @var OperationLockInterface
	 */
	private $operation_lock;

	/**
	 * Constructor.
	 *
	 * @param Logger                          $logger              Logger instance.
	 * @param LeatGiftcardRepositoryInterface $giftcard_repository Gift card repository.
	 * @param OperationLockInterface          $operation_lock      Shared operation lock.
	 */
	public function __construct( Logger $logger, LeatGiftcardRepositoryInterface $giftcard_repository, OperationLockInterface $operation_lock ) {
		$this->logger              = $logger;
		$this->giftcard_repository = $giftcard_repository;
		$this->operation_lock      = $operation_lock;
	}

	/**
	 * The cards the Order intends to pay with (from `_leat_gift_cards_pending`).
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{card_uuid: string, card_code: string, amount: int, balance?: int}>
	 */
	public function get_pending_cards( $order ): array {
		return self::pending_cards_of( $order );
	}

	/**
	 * The cards the Order intends to pay with, read without a service instance.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{card_uuid: string, card_code: string, amount: int, balance?: int}>
	 */
	public static function pending_cards_of( $order ): array {
		$pending = $order->get_meta( self::META_PENDING );
		if ( ! is_array( $pending ) ) {
			return array();
		}

		$cards = array();
		foreach ( $pending as $card ) {
			if ( is_array( $card ) && isset( $card['card_uuid'], $card['card_code'], $card['amount'] ) ) {
				$card['amount'] = (int) $card['amount'];
				$cards[]        = $card;
			}
		}

		return $cards;
	}

	/**
	 * An amount in cents.
	 *
	 * @param mixed $amount Amount in the store currency.
	 * @return int
	 */
	public static function cents( $amount ): int {
		return (int) round( (float) $amount * 100 );
	}

	/**
	 * The Order's subtraction record, if it has one that belongs to it.
	 *
	 * A record belongs to the order it names. One copied onto another order (an order duplicated
	 * or renewed by another plugin) is ignored, and so is one not stamped with the order's ID
	 * (see stamp_owner()), except while the order has no ID yet and, for a classic checkout
	 * order, during the request that wrote the record: WooCommerce saves the order and fires
	 * woocommerce_checkout_update_order_meta, where another plugin may recalculate it, before
	 * the stamp is certain to have run.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{order_id: int, base: int, cards: array<string, int>, total: int, result: int, wanted: array<string, int>}|null
	 */
	public static function subtraction_of( $order ): ?array {
		$record = $order->get_meta( self::META_SUBTRACTION );
		if ( ! is_array( $record ) || ! isset( $record['base'], $record['result'], $record['cards'] ) || ! is_array( $record['cards'] ) ) {
			return null;
		}

		$owner = (int) ( $record['order_id'] ?? 0 );
		$id    = (int) $order->get_id();
		if ( $owner !== $id && ! ( 0 === $owner && self::written_in_this_request( $order, $record ) ) ) {
			return null;
		}

		$cards = array();
		foreach ( $record['cards'] as $uuid => $amount ) {
			$cards[ (string) $uuid ] = (int) $amount;
		}
		$wanted = $cards;
		if ( isset( $record['wanted'] ) && is_array( $record['wanted'] ) ) {
			$wanted = array();
			foreach ( $record['wanted'] as $uuid => $amount ) {
				$wanted[ (string) $uuid ] = (int) $amount;
			}
		}

		return array(
			'order_id' => $owner,
			'base'     => (int) $record['base'],
			'cards'    => $cards,
			'total'    => array_sum( $cards ),
			'result'   => (int) $record['result'],
			'wanted'   => $wanted,
		);
	}

	/**
	 * The Order's subtraction record, only while the Order's total still shows it.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{order_id: int, base: int, cards: array<string, int>, total: int, result: int, wanted: array<string, int>}|null
	 */
	public static function subtraction_in_effect( $order ): ?array {
		$record = self::subtraction_of( $order );

		return ( null !== $record && self::cents( $order->get_total( 'edit' ) ) === $record['result'] ) ? $record : null;
	}

	/**
	 * Whether the Order is from before #309: pending cards, the "applied" flag and the original
	 * total, and no record at all (not even one copied from another order). Read-only.
	 *
	 * @param \WC_Order     $order         The order.
	 * @param callable|null $pending_cards Reads the Order's pending cards; pending_cards_of() when null.
	 * @return bool
	 */
	public static function is_legacy_order( $order, ?callable $pending_cards = null ): bool {
		if ( '' !== $order->get_meta( self::META_SUBTRACTION ) || '' !== $order->get_meta( self::META_UNRECORDED_COPY ) ) {
			return false;
		}

		// Only an order a checkout placed carries its own cards. A copy (a subscription renewal, a
		// duplicated order) carries the parent's metas, and its total says nothing about them.
		$created_via = is_callable( array( $order, 'get_created_via' ) ) ? (string) $order->get_created_via() : '';
		if ( ! in_array( $created_via, array( 'checkout', 'store-api' ), true ) || self::is_renewal_order( $order ) ) {
			return false;
		}

		$original = $order->get_meta( self::META_ORIGINAL_TOTAL );

		return ! empty( null === $pending_cards ? self::pending_cards_of( $order ) : $pending_cards( $order ) )
			&& (bool) $order->get_meta( self::META_TOTAL_APPLIED )
			&& '' !== $original && null !== $original;
	}

	/**
	 * Whether the Order is a subscription renewal (WooCommerce Subscriptions).
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private static function is_renewal_order( $order ): bool {
		if ( '' !== (string) $order->get_meta( '_subscription_renewal' ) ) {
			return true;
		}

		return function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $order );
	}

	/**
	 * Whether an unstamped record was written for this classic checkout Order in this request.
	 *
	 * @param \WC_Order $order  The order.
	 * @param array     $record The raw record.
	 * @return bool
	 */
	private static function written_in_this_request( $order, array $record ): bool {
		$created_via = is_callable( array( $order, 'get_created_via' ) ) ? (string) $order->get_created_via() : '';

		return 'checkout' === $created_via && isset( $record['request'] ) && self::request_token() === $record['request'];
	}

	/**
	 * A random token for this request, the same on every call.
	 *
	 * @return string
	 */
	private static function request_token(): string {
		if ( null === self::$request_token ) {
			self::$request_token = bin2hex( random_bytes( 16 ) );
		}

		return self::$request_token;
	}

	/**
	 * Stamp a record written before the Order had an ID (the classic checkout) with that ID.
	 *
	 * The caller saves the order.
	 *
	 * @param \WC_Order $order The order, now saved.
	 * @return bool Whether the record was stamped.
	 */
	public static function stamp_owner( $order ): bool {
		$record = $order->get_meta( self::META_SUBTRACTION );
		$id     = (int) $order->get_id();
		if ( ! is_array( $record ) || $id <= 0 || 0 !== (int) ( $record['order_id'] ?? 0 ) ) {
			return false;
		}

		$record['order_id'] = $id;
		unset( $record['request'] );
		$order->update_meta_data( self::META_SUBTRACTION, $record );

		return true;
	}

	/**
	 * Cap each card at what is left of `$available` cents, in order.
	 *
	 * @param array<int, array{card_uuid: string, card_code: string, amount: int, balance?: int}> $cards     The cards.
	 * @param int                                                                                 $available Cents the cards may cover.
	 * @return array<int, array{card_uuid: string, card_code: string, amount: int, balance?: int}>
	 */
	public static function allocate( array $cards, int $available ): array {
		$allocated = array();
		$left      = max( 0, $available );
		foreach ( $cards as $card ) {
			$amount         = min( max( 0, (int) $card['amount'] ), $left );
			$left          -= $amount;
			$card['amount'] = $amount;
			if ( $amount > 0 ) {
				$allocated[] = $card;
			}
		}

		return $allocated;
	}

	/**
	 * Record what was taken off the Order's total, and make the pending cards say the same.
	 *
	 * The pending cards always mirror the record, so displays, holds and refunds use what
	 * was actually subtracted. The caller sets the Order's total to `$result` (or has already).
	 *
	 * @param \WC_Order  $order  The order.
	 * @param int        $base   The total the cards were taken from, in cents.
	 * @param array      $cards  The cards, each with the amount taken off for it (see allocate()).
	 * @param int|null   $result The total that is left, in cents; defaults to $base minus the cards.
	 * @param array|null $wanted What the cart applied per card UUID, in cents (#312: caps the rounding
	 *                          cent); null keeps what the record already says, or the amounts.
	 * @return array{order_id: int, base: int, cards: array<string, int>, total: int, result: int, wanted: array<string, int>}
	 */
	public static function record_subtraction( $order, int $base, array $cards, ?int $result = null, ?array $wanted = null ): array {
		$amounts = array();
		$pending = array();
		foreach ( $cards as $card ) {
			if ( (int) $card['amount'] > 0 ) {
				$amounts[ (string) $card['card_uuid'] ] = (int) $card['amount'];
				$pending[]                              = $card;
			}
		}

		if ( null === $wanted ) {
			// Keep what the record says the cart applied. A record from before #312 has no `wanted`:
			// its card amounts are what the cart applied (they never include a rounding cent), so
			// those are kept, never the amounts about to be saved, which may.
			$previous = $order->get_meta( self::META_SUBTRACTION );
			if ( is_array( $previous ) && isset( $previous['wanted'] ) && is_array( $previous['wanted'] ) ) {
				$wanted = $previous['wanted'];
			} elseif ( is_array( $previous ) && isset( $previous['cards'] ) && is_array( $previous['cards'] ) ) {
				$wanted = $previous['cards'];
			} else {
				$wanted = $amounts;
			}
		}

		$record = array(
			'order_id' => (int) $order->get_id(),
			'base'     => $base,
			'cards'    => $amounts,
			'total'    => array_sum( $amounts ),
			'result'   => null === $result ? max( 0, $base - array_sum( $amounts ) ) : $result,
			'wanted'   => array_map( 'intval', $wanted ),
		);
		if ( 0 === $record['order_id'] ) {
			// Lets this request keep using the record after WooCommerce saves the Order and
			// before it is stamped (see subtraction_of()).
			$record['request'] = self::request_token();
		}

		$order->update_meta_data( self::META_SUBTRACTION, $record );
		$order->delete_meta_data( self::META_UNRECORDED_COPY );
		if ( empty( $pending ) ) {
			$order->delete_meta_data( self::META_PENDING );
		} else {
			$order->update_meta_data( self::META_PENDING, $pending );
		}
		$order->update_meta_data( self::META_ORIGINAL_TOTAL, (string) ( $base / 100 ) );
		$order->update_meta_data( self::META_TOTAL_APPLIED, '1' );

		return $record;
	}

	/**
	 * Read the hold ledger of an Order.
	 *
	 * Orders written before the ledger existed only carry the legacy transaction
	 * meta; for those the ledger is derived: a transaction entry is a live hold
	 * unless the processed-cards meta says the amount was refunded.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{cards: array<string, array>, history: array<int, array>}
	 */
	public function read_ledger( $order ): array {
		return self::ledger_of( $order );
	}

	/**
	 * Read the hold ledger of an Order without a service instance (see read_ledger()).
	 *
	 * @param \WC_Order $order The order.
	 * @return array{cards: array<string, array>, history: array<int, array>}
	 */
	public static function ledger_of( $order ): array {
		$ledger = $order->get_meta( self::META_LEDGER );
		if ( is_array( $ledger ) && isset( $ledger['cards'] ) && is_array( $ledger['cards'] ) ) {
			$ledger['history'] = isset( $ledger['history'] ) && is_array( $ledger['history'] ) ? $ledger['history'] : array();
			return $ledger;
		}

		$refunded  = array();
		$processed = $order->get_meta( self::META_PROCESSED );
		if ( is_array( $processed ) ) {
			foreach ( $processed as $card ) {
				if ( is_array( $card ) && isset( $card['card_uuid'] ) ) {
					$refunded[ $card['card_uuid'] ] = (int) ( $card['amount_refunded'] ?? 0 );
				}
			}
		}

		$cards = array();
		foreach ( self::get_legacy_transactions( $order ) as $transaction ) {
			$uuid   = $transaction['card_uuid'];
			$amount = (int) $transaction['amount'];
			$live   = $amount - ( $refunded[ $uuid ] ?? 0 ) > 0;

			$cards[ $uuid ] = array(
				'card_uuid'        => $uuid,
				'card_code'        => $transaction['card_code'] ?? '',
				'amount'           => $amount,
				'transaction_uuid' => $transaction['transaction_uuid'],
				'released'         => ! $live,
				'release_reason'   => $live ? null : self::RELEASE_REASON_REFUND,
				'reversal_uuid'    => null,
			);
		}

		return array(
			'cards'   => $cards,
			'history' => array(),
		);
	}

	/**
	 * Whether any card on the Order still holds value for it.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function has_live_hold( $order ): bool {
		foreach ( $this->read_ledger( $order )['cards'] as $card ) {
			if ( empty( $card['released'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether every pending card of the Order has a live hold for its pending amount.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function is_fully_held( $order ): bool {
		$ledger = $this->read_ledger( $order )['cards'];
		foreach ( $this->get_pending_cards( $order ) as $card ) {
			$entry = $ledger[ $card['card_uuid'] ] ?? null;
			if ( ! $entry || ! empty( $entry['released'] ) || (int) $entry['amount'] !== (int) $card['amount'] ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * The amount (in cents) a card currently holds for this Order.
	 *
	 * @param \WC_Order $order     The order.
	 * @param string    $card_uuid The card UUID.
	 * @return int
	 */
	public function held_amount_for_card( $order, string $card_uuid ): int {
		$entry = $this->read_ledger( $order )['cards'][ $card_uuid ] ?? null;
		if ( ! $entry || ! empty( $entry['released'] ) ) {
			return 0;
		}

		return (int) $entry['amount'];
	}

	/**
	 * The live transaction UUID of a card on this Order, if it holds value.
	 *
	 * @param \WC_Order $order     The order.
	 * @param string    $card_uuid The card UUID.
	 * @return string|null
	 */
	public function live_transaction_uuid( $order, string $card_uuid ): ?string {
		$entry = $this->read_ledger( $order )['cards'][ $card_uuid ] ?? null;
		if ( ! $entry || ! empty( $entry['released'] ) || empty( $entry['transaction_uuid'] ) ) {
			return null;
		}

		return (string) $entry['transaction_uuid'];
	}

	/**
	 * Whether a card's hold on this Order was released (for any reason).
	 *
	 * @param \WC_Order $order     The order.
	 * @param string    $card_uuid The card UUID.
	 * @return bool
	 */
	public function is_released( $order, string $card_uuid ): bool {
		$entry = $this->read_ledger( $order )['cards'][ $card_uuid ] ?? null;

		return $entry ? ! empty( $entry['released'] ) : false;
	}

	/**
	 * Record that a card's held value was returned by a refund, so the hold is
	 * not released a second time and not re-placed if the Order is paid later.
	 *
	 * @param \WC_Order $order         The order.
	 * @param string    $card_uuid     The card UUID.
	 * @param string    $reversal_uuid The reversal transaction UUID.
	 * @return void
	 */
	public function record_refund_release( $order, string $card_uuid, string $reversal_uuid ): void {
		$ledger = $this->read_ledger( $order );
		if ( ! isset( $ledger['cards'][ $card_uuid ] ) ) {
			return;
		}

		$ledger['cards'][ $card_uuid ]['released']       = true;
		$ledger['cards'][ $card_uuid ]['release_reason'] = self::RELEASE_REASON_REFUND;
		$ledger['cards'][ $card_uuid ]['reversal_uuid']  = $reversal_uuid;
		$ledger['cards'][ $card_uuid ]['released_at']    = time();
		$ledger['history'][]                             = $this->event( 'released', $ledger['cards'][ $card_uuid ], self::RELEASE_REASON_REFUND );

		$order->update_meta_data( self::META_LEDGER, $ledger );

		// The refunded card is no longer taken off the total (#309): a later recalculation then
		// leaves its amount on the order instead of taking it off again.
		$record = self::subtraction_of( $order );
		if ( null !== $record && isset( $record['cards'][ $card_uuid ] ) ) {
			$remaining = array();
			foreach ( $this->get_pending_cards( $order ) as $card ) {
				if ( $card_uuid !== $card['card_uuid'] && isset( $record['cards'][ $card['card_uuid'] ] ) ) {
					$card['amount'] = $record['cards'][ $card['card_uuid'] ];
					$remaining[]    = $card;
				}
			}
			// A refund leaves the total as it is (the refund handler restores any total it raised).
			self::record_subtraction( $order, $record['base'], $remaining, $record['result'] );
		}
	}

	/**
	 * Make sure every pending card holds its pending amount for this Order.
	 *
	 * Idempotent: cards that already hold the pending amount are left alone, so a
	 * resumed checkout never debits a card twice. A card whose hold was released
	 * because the Order was unpaid is held again; a card released by a refund is
	 * not. A card that cannot be held is dropped from the Order's tender and the
	 * Order total is raised by its amount, so the total is never reduced by value
	 * the Order does not actually hold.
	 *
	 * The caller is responsible for saving the order.
	 *
	 * Debiting a card is not idempotent at Leat: the API has no per-order key, so
	 * two concurrent submits of the same order could both read an empty ledger and
	 * both debit. The check-and-debit therefore runs under a per-order lock, and the
	 * ledger is re-read from the database once the lock is held, because a request
	 * that waited for the lock hydrated its order before the winner wrote to it.
	 *
	 * @param \WC_Order $order   The order.
	 * @param string    $context Where the hold is being ensured (for notes and logs).
	 * @return array{held: array, already_held: array, failed: array, busy: bool, unrecorded: array}
	 */
	public function ensure( $order, string $context ): array {
		$outcome = array(
			'held'         => array(),
			'already_held' => array(),
			'failed'       => array(),
			'busy'         => false,
			// Cards not debited because the Order's total does not show them taken off (#309).
			'unrecorded'   => array(),
		);

		if ( empty( $this->get_pending_cards( $order ) ) ) {
			return $outcome;
		}

		$handle = $this->acquire_hold_lock( $order );

		if ( null === $handle ) {
			return $this->outcome_while_locked_out( $order, $context, $outcome );
		}

		try {
			return $this->ensure_locked( $order, $context, $outcome );
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Place the holds; the caller holds the per-order lock.
	 *
	 * @param \WC_Order $order   The order.
	 * @param string    $context Where the hold is being ensured.
	 * @param array     $outcome The empty outcome to fill.
	 * @return array{held: array, already_held: array, failed: array, busy: bool, unrecorded: array}
	 */
	private function ensure_locked( $order, string $context, array $outcome ): array {
		$pending = $this->get_pending_cards( $order );
		if ( empty( $pending ) ) {
			return $outcome;
		}

		// Read through a freshly loaded order: a concurrent request may have placed
		// the hold while this one waited for the lock, and this order object would
		// still show the ledger as it was before that write.
		$ledger    = $this->read_ledger( $this->reload_order( $order ) );
		$shop_uuid = get_option( 'leat_shop_uuid', null );
		$in_effect = self::subtraction_in_effect( $order );
		// Before payment every card, held or not, must still show in the total the customer is
		// about to pay; after payment a card already held stays held.
		$before_payment = in_array( $context, self::BEFORE_PAYMENT_CONTEXTS, true );

		if ( $before_payment ) {
			// A card the customer removed after an earlier attempt held it (a declined payment
			// leaves a Store API order pending, with its holds) is no longer taken off the total,
			// so its value goes back before the customer pays. If it cannot, the checkout stops.
			$pending_uuids = array_map( 'strval', array_column( $pending, 'card_uuid' ) );
			foreach ( $ledger['cards'] as $uuid => $entry ) {
				if ( ! empty( $entry['released'] ) || in_array( (string) $uuid, $pending_uuids, true ) ) {
					continue;
				}

				$reversal = $this->reverse( $entry, $order, self::RELEASE_REASON_REMOVED );
				if ( null === $reversal ) {
					$outcome['failed'][] = array(
						'card_uuid' => (string) $uuid,
						'card_code' => (string) ( $entry['card_code'] ?? '' ),
						'amount'    => (int) ( $entry['amount'] ?? 0 ),
						'error'     => __( 'The previous hold on this gift card could not be released.', 'leat-crm' ),
					);
					continue;
				}
				$ledger['cards'][ $uuid ] = $reversal;
				$ledger['history'][]      = $this->event( 'released', $reversal, self::RELEASE_REASON_REMOVED );
			}

			if ( ! empty( $outcome['failed'] ) ) {
				// The checkout stops: debit nothing new on an order that is being refused.
				$this->write_ledger( $order, $ledger );
				return $outcome;
			}
		}

		foreach ( $pending as $card ) {
			$uuid  = $card['card_uuid'];
			$entry = $ledger['cards'][ $uuid ] ?? null;

			if ( ! $before_payment && $entry && empty( $entry['released'] ) && (int) $entry['amount'] === (int) $card['amount'] ) {
				$outcome['already_held'][] = $card;
				continue;
			}

			// A card is debited for what was taken off this Order's total, never more (#309).
			// Without a record that the total still shows, nothing is debited, and the total is
			// not raised either: nothing was taken off it.
			$recorded = null === $in_effect ? 0 : (int) ( $in_effect['cards'][ $uuid ] ?? 0 );
			if ( $recorded <= 0 ) {
				if ( $entry && empty( $entry['released'] ) ) {
					// Held by an earlier attempt: give the value back before the checkout stops.
					$reversal = $this->reverse( $entry, $order, self::RELEASE_REASON_AMOUNT );
					if ( null === $reversal ) {
						$card['error']       = __( 'The previous hold on this gift card could not be released.', 'leat-crm' );
						$outcome['failed'][] = $card;
						continue;
					}
					$ledger['cards'][ $uuid ] = $reversal;
					$ledger['history'][]      = $this->event( 'released', $reversal, self::RELEASE_REASON_AMOUNT );
				}
				$outcome['unrecorded'][] = $card;
				$this->logger->error(
					'Gift card not debited: its amount is not taken off the order total',
					array(
						'order_id'    => $order->get_id(),
						'card_code'   => $card['card_code'],
						'amount'      => $card['amount'],
						'order_total' => $order->get_total(),
						'context'     => $context,
					),
					true
				);
				continue;
			}
			$card['amount'] = min( (int) $card['amount'], $recorded );

			if ( $entry && empty( $entry['released'] ) ) {
				if ( (int) $entry['amount'] === (int) $card['amount'] ) {
					$outcome['already_held'][] = $card;
					continue;
				}

				// The Order now intends a different amount: release the old hold first.
				$reversal = $this->reverse( $entry, $order, self::RELEASE_REASON_AMOUNT );
				if ( null === $reversal ) {
					$card['error']       = __( 'The previous hold on this gift card could not be released.', 'leat-crm' );
					$outcome['failed'][] = $card;
					continue;
				}
				$entry                    = $reversal;
				$ledger['cards'][ $uuid ] = $entry;
				$ledger['history'][]      = $this->event( 'released', $entry, self::RELEASE_REASON_AMOUNT );
			}

			if ( $entry && ! empty( $entry['released'] ) && self::RELEASE_REASON_REFUND === ( $entry['release_reason'] ?? null ) ) {
				// Refunded value is never re-held.
				continue;
			}

			if ( ! $shop_uuid ) {
				$card['error']       = 'Shop UUID not configured';
				$outcome['failed'][] = $card;
				$this->logger->error( 'Cannot hold gift card: Shop UUID not configured', array( 'order_id' => $order->get_id() ) );
				continue;
			}

			$transaction = null;
			try {
				$transaction = $this->giftcard_repository->create_transaction( $uuid, -1 * (int) $card['amount'], $shop_uuid );
			} catch ( \Throwable $e ) {
				$card['error'] = $e->getMessage();
			}

			if ( $transaction && empty( $transaction['uuid'] ) ) {
				// Without a transaction UUID the hold can never be released or refunded.
				$card['error'] = 'Leat returned a transaction without a UUID';
				$transaction   = null;
			}

			if ( ! $transaction ) {
				if ( empty( $card['error'] ) ) {
					$card['error'] = $this->last_transaction_error() ?? 'Unknown error';
				}
				$outcome['failed'][] = $card;

				$ledger['cards'][ $uuid ] = array_merge(
					is_array( $entry ) ? $entry : array(),
					array(
						'card_uuid'  => $uuid,
						'card_code'  => $card['card_code'],
						'amount'     => (int) $card['amount'],
						'released'   => true,
						'last_error' => $card['error'],
					)
				);
				$ledger['history'][]      = $this->event( 'place_failed', $ledger['cards'][ $uuid ], $context, $card['error'] );

				$this->logger->error(
					'Failed to hold gift card value for order',
					array(
						'order_id'  => $order->get_id(),
						'card_code' => $card['card_code'],
						'amount'    => $card['amount'],
						'context'   => $context,
						'error'     => $card['error'],
					),
					true
				);
				OrderNotes::add_error(
					$order,
					sprintf(
						/* translators: 1: masked gift card code, 2: amount. */
						__( 'Gift card %1$s could not be charged for %2$s. It has been removed from this order and the order total was raised accordingly.', 'leat-crm' ),
						$card['card_code'],
						wc_price( $card['amount'] / 100 )
					),
					(string) $card['error']
				);
				continue;
			}

			$ledger['cards'][ $uuid ] = array(
				'card_uuid'        => $uuid,
				'card_code'        => $card['card_code'],
				'amount'           => (int) $card['amount'],
				'transaction_uuid' => (string) $transaction['uuid'],
				'placed_at'        => time(),
				'context'          => $context,
				'released'         => false,
				'release_reason'   => null,
				'reversal_uuid'    => null,
			);
			$ledger['history'][]      = $this->event( 'placed', $ledger['cards'][ $uuid ], $context );
			$outcome['held'][]        = $card;

			// Legacy evidence, still read by older code paths and support tooling.
			$order->add_meta_data(
				self::META_TRANSACTION,
				array(
					'card_uuid'        => $uuid,
					'card_code'        => $card['card_code'],
					'amount'           => (int) $card['amount'],
					'transaction_uuid' => (string) $transaction['uuid'],
				)
			);

			$order->add_order_note(
				sprintf(
					// translators: %1$s is the gift card code, %2$s is the amount, %3$s is the transaction ID.
					__( 'Gift card %1$s processed: %2$s. Transaction ID: %3$s', 'leat-crm' ),
					$card['card_code'],
					wc_price( $card['amount'] / 100 ),
					$transaction['uuid']
				)
			);
			$this->logger->info(
				'Gift card transaction created',
				array(
					'order_id'         => $order->get_id(),
					'card_code'        => $card['card_code'],
					'amount'           => $card['amount'],
					'transaction_uuid' => $transaction['uuid'],
					'context'          => $context,
				),
				true
			);
		}

		if ( ! empty( $outcome['failed'] ) ) {
			$this->drop_cards_from_order( $order, $outcome['failed'] );
		}

		$this->write_ledger( $order, $ledger );

		return $outcome;
	}

	/**
	 * Run `$callback` while holding the per-order hold lock (#312: dropping an order's cards on
	 * order-pay must not race a hold or a payment for the same order).
	 *
	 * @param \WC_Order $order    The order.
	 * @param callable  $callback What to run.
	 * @return mixed What `$callback` returns, or null when the lock stayed busy.
	 */
	public function with_hold_lock( $order, callable $callback ) {
		$handle = $this->acquire_hold_lock( $order );
		if ( null === $handle ) {
			return null;
		}

		try {
			return $callback();
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Take the per-order hold lock, waiting briefly for a concurrent request.
	 *
	 * The lock is non-blocking, so it is retried: a duplicate submit arrives while
	 * the first one is still talking to Leat, and bailing immediately would leave
	 * the order with a reduced total and no hold behind it.
	 *
	 * @param \WC_Order $order The order.
	 * @return OperationLockHandle|null Null when the lock stayed busy.
	 */
	private function acquire_hold_lock( $order ): ?OperationLockHandle {
		$resource = 'giftcard-hold:' . (int) $order->get_id();

		for ( $attempt = 0; $attempt < self::LOCK_ATTEMPTS; $attempt++ ) {
			$handle = $this->operation_lock->acquire( $resource );
			if ( null !== $handle ) {
				return $handle;
			}

			if ( $attempt < self::LOCK_ATTEMPTS - 1 ) {
				/**
				 * Filters how long to wait between attempts at the per-order hold lock.
				 *
				 * @param int $microseconds Wait between attempts. 0 disables waiting.
				 */
				$interval = (int) apply_filters( 'leat_giftcard_hold_lock_retry_interval', self::LOCK_RETRY_INTERVAL );
				if ( $interval > 0 ) {
					usleep( $interval );
				}
			}
		}

		return null;
	}

	/**
	 * What to report when the per-order lock never became free.
	 *
	 * If the request that held it placed the hold, this order is funded and the
	 * cards count as already held. Otherwise nothing is dropped and no card is
	 * debited: the outcome is flagged busy so the caller can stop the checkout
	 * rather than proceed on a total it cannot back.
	 *
	 * @param \WC_Order $order   The order.
	 * @param string    $context Where the hold was being ensured.
	 * @param array     $outcome The empty outcome to fill.
	 * @return array{held: array, already_held: array, failed: array, busy: bool, unrecorded: array}
	 */
	private function outcome_while_locked_out( $order, string $context, array $outcome ): array {
		$fresh  = $this->reload_order( $order );
		$ledger = $this->read_ledger( $fresh )['cards'];

		foreach ( $this->get_pending_cards( $order ) as $card ) {
			$entry = $ledger[ $card['card_uuid'] ] ?? null;
			if ( $entry && empty( $entry['released'] ) && (int) $entry['amount'] === (int) $card['amount'] ) {
				$outcome['already_held'][] = $card;
				continue;
			}

			$outcome['busy'] = true;
		}

		$this->logger->warning(
			$outcome['busy']
				? 'Gift card hold lock is busy and the hold is not in place; the caller must not proceed'
				: 'Gift card hold lock is busy but a concurrent request already placed the hold',
			array(
				'order_id' => $order->get_id(),
				'context'  => $context,
			),
			true
		);

		return $outcome;
	}

	/**
	 * Reload the Order from the database, bypassing the object cache.
	 *
	 * Only the hold ledger is taken from the result; the caller keeps writing to
	 * (and saving) its own order object.
	 *
	 * @param \WC_Order $order The order.
	 * @return \WC_Order The fresh order, or the given one when it cannot be reloaded.
	 */
	public function reload_order( $order ) {
		$order_id = (int) $order->get_id();
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return $order;
		}

		if ( function_exists( 'wp_cache_delete' ) ) {
			// Both the HPOS and the posts-table order caches, so the read hits the database.
			wp_cache_delete( $order_id, 'orders' );
			wp_cache_delete( $order_id, 'post_meta' );
		}

		$fresh = wc_get_order( $order_id );

		// Duck-typed rather than instanceof: wc_get_order() also returns false and
		// refund objects, and the ledger only needs a readable order.
		return is_object( $fresh ) && method_exists( $fresh, 'get_meta' ) ? $fresh : $order;
	}

	/**
	 * Release every live hold on the Order (reverse the transactions).
	 *
	 * Idempotent: released cards are skipped; a reversal that fails keeps the
	 * hold live so a later attempt can retry it. The caller saves the order.
	 *
	 * @param \WC_Order $order  The order.
	 * @param string    $reason One of the RELEASE_REASON_* constants.
	 * @param string    $detail Human-readable detail for the order note.
	 * @return array{released: array, failed: array}
	 */
	public function release( $order, string $reason, string $detail = '' ): array {
		$outcome = array(
			'released' => array(),
			'failed'   => array(),
		);

		$ledger = $this->read_ledger( $order );

		foreach ( $ledger['cards'] as $uuid => $entry ) {
			if ( ! empty( $entry['released'] ) ) {
				continue;
			}

			$released = $this->reverse( $entry, $order, $reason, $detail );
			if ( null === $released ) {
				$outcome['failed'][] = $entry;
				continue;
			}

			$ledger['cards'][ $uuid ] = $released;
			$ledger['history'][]      = $this->event( 'released', $released, $reason, $detail );
			$outcome['released'][]    = $released;
		}

		$this->write_ledger( $order, $ledger );

		return $outcome;
	}

	/**
	 * Reverse one live hold transaction.
	 *
	 * @param array     $entry  The ledger entry.
	 * @param \WC_Order $order  The order.
	 * @param string    $reason Release reason.
	 * @param string    $detail Human-readable detail.
	 * @return array|null The released entry, or null when the reversal failed.
	 */
	private function reverse( array $entry, $order, string $reason, string $detail = '' ): ?array {
		$reversal = null;
		$error    = null;

		if ( empty( $entry['transaction_uuid'] ) ) {
			$error = 'No transaction UUID recorded for this hold';
		} else {
			try {
				$reversal = $this->giftcard_repository->reverse_transaction( (string) $entry['transaction_uuid'] );
			} catch ( \Throwable $e ) {
				$error = $e->getMessage();
			}
		}

		// The repository returns null on failure; a successful reversal may carry an empty body.
		if ( null === $reversal ) {
			$error = $error ?? 'Leat did not confirm the reversal';

			$this->logger->error(
				'Failed to release gift card hold',
				array(
					'order_id'         => $order->get_id(),
					'card_code'        => $entry['card_code'] ?? '',
					'transaction_uuid' => $entry['transaction_uuid'] ?? null,
					'reason'           => $reason,
					'error'            => $error,
				),
				true
			);
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: gift card code, 2: amount. */
					__( 'Gift card %1$s: %2$s could not be returned to the card automatically. Please check the card in Leat.', 'leat-crm' ),
					$entry['card_code'] ?? '',
					wc_price( ( (int) ( $entry['amount'] ?? 0 ) ) / 100 )
				),
				(string) $error
			);

			return null;
		}

		$entry['released']       = true;
		$entry['release_reason'] = $reason;
		$entry['release_detail'] = $detail;
		$entry['reversal_uuid']  = isset( $reversal['uuid'] ) ? (string) $reversal['uuid'] : '';
		$entry['released_at']    = time();

		OrderNotes::add_success(
			$order,
			sprintf(
				/* translators: 1: gift card code, 2: amount, 3: reason. */
				__( 'Gift card %1$s: %2$s returned to the card (%3$s).', 'leat-crm' ),
				$entry['card_code'] ?? '',
				wc_price( ( (int) ( $entry['amount'] ?? 0 ) ) / 100 ),
				'' !== $detail ? $detail : $this->describe_reason( $reason )
			)
		);
		$this->logger->info(
			'Gift card hold released',
			array(
				'order_id'         => $order->get_id(),
				'card_code'        => $entry['card_code'] ?? '',
				'amount'           => $entry['amount'] ?? 0,
				'transaction_uuid' => $entry['transaction_uuid'] ?? null,
				'reversal_uuid'    => $entry['reversal_uuid'],
				'reason'           => $reason,
				'detail'           => $detail,
			),
			true
		);

		return $entry;
	}

	/**
	 * Remove cards from the Order's tender and raise the Order total by their amount.
	 *
	 * @param \WC_Order $order The order.
	 * @param array     $cards The cards to drop.
	 * @return void
	 */
	private function drop_cards_from_order( $order, array $cards ): void {
		$dropped = array();
		foreach ( $cards as $card ) {
			$dropped[ $card['card_uuid'] ] = (int) $card['amount'];
		}

		$remaining = array();
		foreach ( $this->get_pending_cards( $order ) as $card ) {
			if ( ! isset( $dropped[ $card['card_uuid'] ] ) ) {
				$remaining[] = $card;
			}
		}

		// Raise the total by what was taken off it for these cards, and only that (#309): a card
		// whose amount the total does not show was never subtracted, so raising for it would
		// make the customer pay it twice.
		$in_effect = self::subtraction_in_effect( $order );
		$restore   = 0;
		if ( null !== $in_effect ) {
			foreach ( array_keys( $dropped ) as $uuid ) {
				$restore += (int) ( $in_effect['cards'][ $uuid ] ?? 0 );
			}
			$order->set_total( (string) ( ( $in_effect['result'] + $restore ) / 100 ) );
		}

		if ( empty( $remaining ) ) {
			$order->delete_meta_data( self::META_PENDING );
			$order->delete_meta_data( self::META_TOTAL_APPLIED );
			$order->delete_meta_data( self::META_SUBTRACTION );
		} elseif ( null !== $in_effect ) {
			self::record_subtraction( $order, $in_effect['base'], $remaining );
		} else {
			$order->update_meta_data( self::META_PENDING, $remaining );
		}

		$this->logger->warning(
			'Gift cards dropped from order tender; order total raised',
			array(
				'order_id'  => $order->get_id(),
				'dropped'   => $dropped,
				'new_total' => $order->get_total(),
			),
			true
		);
	}

	/**
	 * Persist the ledger and the legacy flags derived from it.
	 *
	 * @param \WC_Order $order  The order.
	 * @param array     $ledger The ledger.
	 * @return void
	 */
	private function write_ledger( $order, array $ledger ): void {
		$live      = array();
		$processed = array();
		$existing  = $order->get_meta( self::META_PROCESSED );
		$refunded  = array();
		if ( is_array( $existing ) ) {
			foreach ( $existing as $card ) {
				if ( is_array( $card ) && isset( $card['card_uuid'] ) ) {
					$refunded[ $card['card_uuid'] ] = (int) ( $card['amount_refunded'] ?? 0 );
				}
			}
		}

		foreach ( $ledger['cards'] as $uuid => $entry ) {
			if ( empty( $entry['transaction_uuid'] ) ) {
				continue; // Never held.
			}
			$card = array(
				'card_uuid' => $uuid,
				'card_code' => $entry['card_code'] ?? '',
				'amount'    => (int) $entry['amount'],
			);
			if ( ! empty( $refunded[ $uuid ] ) ) {
				$card['amount_refunded'] = $refunded[ $uuid ];
			}
			if ( ! empty( $entry['released'] ) ) {
				$card['hold_released']  = true;
				$card['release_reason'] = $entry['release_reason'] ?? null;
			} else {
				$live[] = $uuid;
			}
			$processed[] = $card;
		}

		$pending  = $this->get_pending_cards( $order );
		$complete = ! empty( $pending );
		foreach ( $pending as $card ) {
			if ( ! in_array( $card['card_uuid'], $live, true ) ) {
				$complete = false;
			}
		}

		$ledger['status'] = empty( $ledger['cards'] ) ? 'none' : ( empty( $live ) ? 'released' : ( $complete ? 'held' : 'partial' ) );

		$order->update_meta_data( self::META_LEDGER, $ledger );
		$order->update_meta_data( self::META_PROCESSED, $processed );
		$order->update_meta_data( self::META_IMMEDIATE_COMPLETE, '1' );
		if ( $complete ) {
			$order->update_meta_data( self::META_PROCESSING_COMPLETE, '1' );
		}
	}

	/**
	 * Legacy per-transaction meta entries.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{card_uuid: string, card_code?: string, amount: int, transaction_uuid: string}>
	 */
	private static function get_legacy_transactions( $order ): array {
		$entries = array();
		$metas   = $order->get_meta( self::META_TRANSACTION, false );
		if ( ! is_array( $metas ) ) {
			return $entries;
		}

		foreach ( $metas as $meta ) {
			$value = is_object( $meta ) && method_exists( $meta, 'get_data' ) ? ( $meta->get_data()['value'] ?? null ) : $meta;
			if ( is_array( $value ) && isset( $value['card_uuid'], $value['amount'], $value['transaction_uuid'] ) ) {
				$entries[] = $value;
			}
		}

		return $entries;
	}

	/**
	 * Build a history event.
	 *
	 * @param string      $type   Event type.
	 * @param array       $entry  Ledger entry.
	 * @param string      $reason Reason or context.
	 * @param string|null $detail Detail.
	 * @return array
	 */
	private function event( string $type, array $entry, string $reason, ?string $detail = null ): array {
		return array(
			'type'             => $type,
			'card_uuid'        => $entry['card_uuid'] ?? '',
			'card_code'        => $entry['card_code'] ?? '',
			'amount'           => (int) ( $entry['amount'] ?? 0 ),
			'transaction_uuid' => $entry['transaction_uuid'] ?? null,
			'reversal_uuid'    => $entry['reversal_uuid'] ?? null,
			'reason'           => $reason,
			'detail'           => $detail,
			'time'             => time(),
		);
	}

	/**
	 * Human-readable release reason.
	 *
	 * @param string $reason Reason constant.
	 * @return string
	 */
	private function describe_reason( string $reason ): string {
		switch ( $reason ) {
			case self::RELEASE_REASON_CANCELLED:
				return __( 'order cancelled', 'leat-crm' );
			case self::RELEASE_REASON_FAILED:
				return __( 'payment failed', 'leat-crm' );
			case self::RELEASE_REASON_SUPERSEDED:
				return __( 'checkout continued with a new order', 'leat-crm' );
			case self::RELEASE_REASON_AMOUNT:
				return __( 'amount changed', 'leat-crm' );
			case self::RELEASE_REASON_REFUND:
				return __( 'refund', 'leat-crm' );
			case self::RELEASE_REASON_REMOVED:
				return __( 'gift card removed from the order', 'leat-crm' );
		}

		return $reason;
	}

	/**
	 * Last transaction error from the repository, when it exposes one.
	 *
	 * @return string|null
	 */
	private function last_transaction_error(): ?string {
		if ( method_exists( $this->giftcard_repository, 'get_last_transaction_error' ) ) {
			return $this->giftcard_repository->get_last_transaction_error();
		}

		return null;
	}
}
