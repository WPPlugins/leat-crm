<?php
/**
 * Reward return calculator.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

/**
 * Works out how many of the credits spent on a reward a refund gives back.
 *
 * The rule: a reward's discount sits on the order lines it reduced. Each line
 * carries a share of the reward equal to its discount (subtotal minus total)
 * divided by the discount on all lines. Refunding part of a line's quantity
 * returns that part of the line's share. So:
 *
 * - a refunded free product returns the whole reward, and refunding any other
 *   line returns nothing;
 * - an order-wide discount is returned line by line, in proportion to the
 *   discount each line received;
 * - a reward with no line discount (free shipping) returns nothing on a
 *   partial refund.
 *
 * Partial returns round down, so a customer never gets more than their share.
 * A full refund returns everything that has not been returned yet. The amount
 * due is cumulative: it is worked out from everything refunded so far, minus
 * what was already returned, so handling the same refund twice returns
 * nothing the second time.
 *
 * Pure arithmetic, no WordPress or WooCommerce calls.
 */
final class RewardReturnCalculator {

	/**
	 * Share of the reward that the refunds so far cover, between 0 and 1.
	 *
	 * Each line gives its quantity, the quantity refunded so far and the
	 * discount it received (subtotal minus total).
	 *
	 * @param array<int, array{quantity: int|float, refunded_quantity: int|float, discount: int|float}> $lines The product lines.
	 * @return float
	 */
	public function refunded_share( array $lines ): float {
		$total_discount    = 0.0;
		$refunded_discount = 0.0;

		foreach ( $lines as $line ) {
			$quantity = (float) $line['quantity'];
			$discount = max( 0.0, (float) $line['discount'] );

			if ( $quantity <= 0 || $discount <= 0 ) {
				continue;
			}

			$fraction = min( 1.0, max( 0.0, abs( (float) $line['refunded_quantity'] ) / $quantity ) );

			$total_discount    += $discount;
			$refunded_discount += $discount * $fraction;
		}

		if ( $total_discount <= 0 ) {
			return 0.0;
		}

		return min( 1.0, $refunded_discount / $total_discount );
	}

	/**
	 * Credits to return now.
	 *
	 * @param int   $cost             Credits the reward cost.
	 * @param int   $already_returned Credits already returned for this reward on this order.
	 * @param float $share            Share covered by the refunds so far, see refunded_share().
	 * @param bool  $full_refund      Whether the order is now fully refunded.
	 * @return int Credits to return, never negative.
	 */
	public function credits_due( int $cost, int $already_returned, float $share, bool $full_refund ): int {
		if ( $cost <= 0 ) {
			return 0;
		}

		if ( $full_refund ) {
			$target = $cost;
		} else {
			// The epsilon keeps 0.3 * 10 from flooring to 2.
			$target = (int) floor( $cost * min( 1.0, max( 0.0, $share ) ) + 1e-9 );
		}

		return max( 0, min( $cost, $target ) - max( 0, $already_returned ) );
	}
}
