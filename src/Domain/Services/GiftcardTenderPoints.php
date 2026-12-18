<?php
/**
 * Gift Card tender and the points an Order earns, when gift cards earn points when they're bought.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Application\Services\GiftcardTenderHold;

/**
 * Takes an Order's Gift Card tender off what Leat scores (#320).
 *
 * Only used while "Gift cards earn points" is "When they're bought". The euro paid with a
 * gift card earned when the card was bought, so it earns nothing when the card is spent.
 *
 * Leat scores a Loyalty Order on its lines' `total_amount` plus its charges' `total_amount`
 * (verified on the TEST tenant 2026-11-27: `price`, `discount_amount`, `order_amount` and
 * `total_order_amount` do not change the points; a shipping or fee charge does). It values a
 * returned unit at the line's `price`. So the tender is taken off every scored part, lines and
 * charges, in proportion to its share of the Order's total before tender, and a line's unit
 * price follows its lowered total: a refund then takes back at most what the line earned.
 * An `applied_discounts` entry lowers the award too, but a return then takes back the line's
 * full price, more than was awarded, so it is not used.
 *
 * Lines that earn nothing (excluded products, prepaid top-ups, vouchers) are part of the
 * total before tender, so they absorb their share and the scored parts lose only theirs.
 */
final class GiftcardTenderPoints {

	/**
	 * Part key of an order line: this prefix and the order item ID.
	 */
	public const LINE = 'line:';

	/**
	 * Part key of the shipping charge.
	 */
	public const SHIPPING = 'shipping';

	/**
	 * Part key of a fee charge: this prefix and the fee item ID.
	 */
	public const FEE = 'fee:';

	/**
	 * The Order's Gift Card tender and the total it was taken from, in cents.
	 *
	 * From the subtraction record (#309) while the Order's total shows it. An Order from before
	 * that record has the cards taken off its original total; that difference is used, at most
	 * what its cards were applied for, and only for an Order a checkout placed (a renewal or a
	 * duplicate carries its parent's gift card metas). Anything else has no tender.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{tender: int, base: int} Tender 0 when the Order was not paid with a gift card.
	 */
	public static function tender_of( \WC_Order $order ): array {
		$none = array(
			'tender' => 0,
			'base'   => 0,
		);

		// The pending cards mirror the record (GiftcardTenderHold::record_subtraction()): none, no tender.
		if ( empty( GiftcardTenderHold::pending_cards_of( $order ) ) ) {
			return $none;
		}

		$record = GiftcardTenderHold::subtraction_in_effect( $order );

		if ( null !== $record ) {
			$base = max( 0, (int) $record['base'] );

			return array(
				'tender' => min( max( 0, (int) $record['total'] ), $base ),
				'base'   => $base,
			);
		}

		if ( GiftcardTenderHold::is_legacy_order( $order ) ) {
			$base    = GiftcardTenderHold::cents( $order->get_meta( GiftcardTenderHold::META_ORIGINAL_TOTAL ) );
			$shown   = $base - GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
			$applied = array_sum( array_column( GiftcardTenderHold::pending_cards_of( $order ), 'amount' ) );
			$tender  = min( $shown, (int) $applied, $base );

			if ( $tender > 0 ) {
				return array(
					'tender' => $tender,
					'base'   => $base,
				);
			}
		}

		return $none;
	}

	/**
	 * What each part of the Loyalty Order is scored on, in cents, before tender.
	 *
	 * The same amounts OrderService sends: each line left in (incl. tax, after coupons), the
	 * shipping when there is any, and each fee.
	 *
	 * @param \WC_Order $order             The order.
	 * @param int[]     $excluded_item_ids Order item IDs left out of the Loyalty Order.
	 * @return array<string, int> Part key => cents.
	 */
	public static function scored_parts( \WC_Order $order, array $excluded_item_ids ): array {
		$parts    = array();
		$excluded = array_flip( array_map( 'intval', $excluded_item_ids ) );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( isset( $excluded[ (int) $item_id ] ) || ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$parts[ self::LINE . (int) $item_id ] = (int) round( ( (float) $item->get_total() + (float) $item->get_total_tax() ) * 100 );
		}

		if ( (float) $order->get_shipping_total() > 0 ) {
			$parts[ self::SHIPPING ] = (int) round( ( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() ) * 100 );
		}

		foreach ( $order->get_fees() as $fee_id => $fee ) {
			$parts[ self::FEE . $fee_id ] = (int) round( ( (float) $fee->get_total() + (float) $fee->get_total_tax() ) * 100 );
		}

		return $parts;
	}

	/**
	 * The cents to take off each part for the tender, in proportion to its share of the base.
	 *
	 * The parts lose `tender × their sum / base` between them, rounded to the cent, split by
	 * largest remainder so the reductions add up exactly. A part never goes below zero, and a
	 * part of zero or less (a negative fee) is left as it is.
	 *
	 * @param array<string, int> $parts  Part key => cents.
	 * @param int                $tender The Gift Card tender, in cents.
	 * @param int                $base   The total the tender was taken from, in cents.
	 * @return array<string, int> Part key => cents taken off; every key of $parts.
	 */
	public static function allocate( array $parts, int $tender, int $base ): array {
		$reductions = array_fill_keys( array_keys( $parts ), 0 );
		$positive   = array_filter(
			$parts,
			static function ( $cents ) {
				return $cents > 0;
			}
		);
		$sum        = array_sum( $positive );

		if ( $tender <= 0 || $base <= 0 || $sum <= 0 ) {
			return $reductions;
		}

		$tender = min( $tender, $base );
		$total  = min( $sum, self::share( $sum, $tender, $base ) );

		// Whole cents first, in integers so nothing drifts; then the cents rounding left over,
		// largest remainder first (ties in the parts' order, so the split is always the same).
		$order = array();
		foreach ( array_keys( $positive ) as $index => $key ) {
			$product            = $total * $positive[ $key ];
			$reductions[ $key ] = intdiv( $product, $sum );
			$order[]            = array( $key, $product % $sum, $index );
		}

		usort(
			$order,
			static function ( $a, $b ) {
				$by_remainder = $b[1] <=> $a[1];

				return 0 !== $by_remainder ? $by_remainder : $a[2] <=> $b[2];
			}
		);

		$left = $total - array_sum( $reductions );
		foreach ( $order as $entry ) {
			if ( $left <= 0 ) {
				break;
			}
			if ( $reductions[ $entry[0] ] < $positive[ $entry[0] ] ) {
				++$reductions[ $entry[0] ];
				--$left;
			}
		}

		return $reductions;
	}

	/**
	 * An amount with the tender's share taken off, in cents.
	 *
	 * @param int $cents  The amount before tender.
	 * @param int $tender The Gift Card tender.
	 * @param int $base   The total the tender was taken from.
	 * @return int Never below zero.
	 */
	public static function after_tender( int $cents, int $tender, int $base ): int {
		if ( $tender <= 0 || $base <= 0 || $cents <= 0 ) {
			return max( 0, $cents );
		}

		return max( 0, $cents - min( $cents, self::share( $cents, min( $tender, $base ), $base ) ) );
	}

	/**
	 * `$cents × $tender / $base`, rounded half up to the cent, in integers.
	 *
	 * @param int $cents  The amount.
	 * @param int $tender The tender.
	 * @param int $base   The total before tender; above zero.
	 * @return int
	 */
	private static function share( int $cents, int $tender, int $base ): int {
		return intdiv( 2 * $cents * $tender + $base, 2 * $base );
	}
}
