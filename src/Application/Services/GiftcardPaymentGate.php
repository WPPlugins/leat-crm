<?php
/**
 * Decides whether a gift card order is paid enough to issue its cards.
 *
 * Purchased gift cards are money: they must not be created, funded or emailed before
 * the order is paid, whatever status the order reaches (#156, policy from #109):
 *
 *  - a positive-total order is paid once WooCommerce's payment_complete() has run for it
 *    and the paid date is stored. The order status alone proves nothing: WooCommerce
 *    sets a paid date on any move to processing or completed, so cash on delivery
 *    (processing at checkout) and bank transfer (completed by an admin) look paid too;
 *  - offline methods (bank transfer, cash on delivery, cheque) never issue on their own,
 *    since WooCommerce has no way of knowing the money arrived. A merchant confirms the
 *    payment from the order's Gift Card Delivery panel instead;
 *  - a zero-total order issues on its own only when Leat gift card tender paid it: every
 *    gift card on the order holds a live debit at Leat for its full amount (the tender
 *    hold ledger, see GiftcardTenderHold), and together those debits cover what the order
 *    costs after coupons and discounts. The tender hold *is* the debit, there is no later
 *    capture; a hold that was never placed, failed, or was released (reversed) is no
 *    payment. Any other zero-total order, typically one a 100% coupon made free, waits
 *    for a merchant to confirm it.
 *
 * Orders placed before the gate existed carry no payment record, so for those the old
 * paid date is trusted, except for offline methods.
 *
 * No WordPress or WooCommerce dependencies: the service reads the order and passes the
 * facts in, so every branch is unit-testable.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Class GiftcardPaymentGate
 *
 * @package Leat\Application\Services
 */
class GiftcardPaymentGate {

	/**
	 * Version stamped on orders created while the gate exists.
	 */
	public const VERSION = 1;

	/**
	 * The order may issue its gift cards.
	 */
	public const PAID = 'paid';

	/**
	 * WooCommerce has not completed a payment for the order.
	 */
	public const AWAITING_PAYMENT = 'awaiting_payment';

	/**
	 * The order is paid with an offline method and no merchant has confirmed the money.
	 */
	public const OFFLINE_UNCONFIRMED = 'offline_unconfirmed';

	/**
	 * The order total is zero and no merchant has confirmed issuing the cards.
	 */
	public const ZERO_TOTAL = 'zero_total';

	/**
	 * Confirmation source: WooCommerce's payment_complete().
	 */
	public const SOURCE_PAYMENT_COMPLETE = 'payment_complete';

	/**
	 * Confirmation source: a merchant, through the Gift Card Delivery panel.
	 */
	public const SOURCE_MERCHANT = 'merchant';

	/**
	 * Confirmation source: Leat gift card tender paid the whole order.
	 */
	public const SOURCE_GIFTCARD_TENDER = 'giftcard_tender';

	/**
	 * How many cents the gift card tender may fall short of the payable amount and still pay it.
	 *
	 * The amount taken from each card is worked out from a float total in cents and stored
	 * as an integer, which can drop the last cent.
	 */
	public const TENDER_ROUNDING_TOLERANCE_CENTS = 1;

	/**
	 * WooCommerce core's offline payment gateways.
	 */
	public const DEFAULT_OFFLINE_METHODS = array( 'bacs', 'cheque', 'cod' );

	/**
	 * Decide the gate state for an order.
	 *
	 * @param int        $total_cents     Order total in cents.
	 * @param string     $payment_method  Payment gateway id ('' when none).
	 * @param bool       $has_date_paid   Whether WooCommerce stored a paid date.
	 * @param array|null $confirmation    The stored confirmation record, if any.
	 * @param bool       $gate_stamped    Whether the order was created while the gate existed.
	 * @param string[]   $offline_methods Gateway ids that need a merchant confirmation.
	 * @param bool       $tender_paid     Whether Leat gift card tender paid the whole order, see tender_pays().
	 * @param bool       $short_paid      Whether a gift card the order paid with could not be charged after all, so part of the total was never collected.
	 * @return string One of the state constants.
	 */
	public static function decide( int $total_cents, string $payment_method, bool $has_date_paid, ?array $confirmation, bool $gate_stamped, array $offline_methods, bool $tender_paid = false, bool $short_paid = false ): string {
		$source = is_array( $confirmation ) ? (string) ( $confirmation['source'] ?? '' ) : '';

		// A merchant's explicit confirmation is the one thing that unlocks every case.
		if ( self::SOURCE_MERCHANT === $source ) {
			return self::PAID;
		}

		// The gateway paid a total the order no longer owed in full: whatever it confirmed, only
		// a merchant can say the rest arrived.
		if ( $short_paid ) {
			return self::AWAITING_PAYMENT;
		}

		// A stored confirmation never unlocks a zero-total order by itself: the tender is
		// checked again on every pass, since a hold can be released after it was recorded.
		if ( $total_cents <= 0 ) {
			return $tender_paid ? self::PAID : self::ZERO_TOTAL;
		}

		if ( in_array( $payment_method, $offline_methods, true ) ) {
			return self::OFFLINE_UNCONFIRMED;
		}

		if ( ! $has_date_paid ) {
			return self::AWAITING_PAYMENT;
		}

		if ( self::SOURCE_PAYMENT_COMPLETE === $source ) {
			return self::PAID;
		}

		// Placed before the gate: nothing recorded payment_complete(), so keep trusting
		// the paid date, as before. Only for a real gateway; an order with no payment
		// method was created by hand and has no payment to trust.
		if ( ! $gate_stamped && '' !== $payment_method ) {
			return self::PAID;
		}

		return self::AWAITING_PAYMENT;
	}

	/**
	 * The gift card tender debited for an order, in cents.
	 *
	 * Counts only when every card the order pays with holds a live debit at Leat (a
	 * transaction that was not reversed) for exactly the card's amount on the order.
	 *
	 * @param array $pending_cards The cards the order pays with: card_uuid and amount in cents.
	 * @param array $ledger_cards  The tender hold ledger entries, keyed by card UUID.
	 * @return int The debited amount, or 0 when any card is not fully debited.
	 */
	public static function debited_tender_cents( array $pending_cards, array $ledger_cards ): int {
		$debited = 0;
		foreach ( $pending_cards as $card ) {
			$entry = $ledger_cards[ $card['card_uuid'] ?? '' ] ?? null;
			if (
				! is_array( $entry )
				|| ! empty( $entry['released'] )
				|| empty( $entry['transaction_uuid'] )
				|| (int) ( $entry['amount'] ?? 0 ) !== (int) ( $card['amount'] ?? 0 )
			) {
				return 0;
			}
			$debited += (int) $entry['amount'];
		}

		return $debited;
	}

	/**
	 * Whether gift card tender paid what the order costs after coupons and discounts.
	 *
	 * @param int $payable_cents The order's amount due before gift card tender, in cents.
	 * @param int $debited_cents The debited gift card tender, see debited_tender_cents().
	 * @return bool False when coupons alone made the order free: there was nothing to pay.
	 */
	public static function tender_pays( int $payable_cents, int $debited_cents ): bool {
		return $payable_cents > 0
			&& $debited_cents > 0
			&& $debited_cents + self::TENDER_ROUNDING_TOLERANCE_CENTS >= $payable_cents;
	}
}
