<?php
/**
 * Pure money logic for gift card purchasing.
 *
 * Decides how many cents a purchased gift card should be funded with, and whether
 * a computed amount is within a program's configured limits. No WordPress or
 * WooCommerce dependencies — unit-testable in isolation. The WC-coupled callers
 * (GiftcardProductService) resolve product/order primitives and delegate the
 * branch selection and arithmetic here, so the order-time and cart-time paths
 * stay in lockstep and the risky money decisions are covered by unit tests.
 *
 * All amounts are in cents (integer minor units), matching the Leat API.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Class GiftcardAmountCalculator
 *
 * @package Leat\Application\Services
 */
class GiftcardAmountCalculator {

	/**
	 * Limit-violation codes returned by limit_violation().
	 *
	 * Stable codes (not translated strings) so the WP layer can map them to
	 * __()-translated, buyer-facing messages.
	 */
	public const ERROR_BELOW_MIN   = 'leat_giftcard_amount_below_min';
	public const ERROR_EXCEEDS_MAX = 'leat_giftcard_amount_exceeds_max';

	/**
	 * Compute the per-card gift card amount, in cents, from resolved primitives.
	 *
	 * Mirrors the three branches of the purchase flow, in precedence order:
	 *
	 *  1. Customer-entered amount: when the customer entered the amount (or the
	 *     line is valued the way Leat did while WPC Name Your Price was active),
	 *     always honour what the customer actually paid, regardless of the
	 *     promotional setting.
	 *  2. Promotional regular-price mode: when enabled AND a valid regular price
	 *     is available, fund the card with the full regular price (incl. tax) so a
	 *     discounted sale still issues full face value (e.g. a 50 EUR card sold at
	 *     25 EUR issues 50 EUR).
	 *  3. Default: fund the card with exactly what was paid (incl. tax), per card,
	 *     so revenue equals liability (e.g. a 50 EUR card sold at 25 EUR issues 25 EUR).
	 *
	 * When promotional mode is on but no valid regular price exists (e.g. a
	 * variation with no regular price set), it falls through to the paid amount.
	 *
	 * @param bool       $customer_entered       Whether the line is valued as a customer-entered amount.
	 * @param bool       $use_regular_price      Whether promotional regular-price mode is enabled.
	 * @param float|null $regular_price_incl_tax Regular price (incl. tax) for ONE card, or null when unavailable/invalid.
	 * @param float      $paid_total_incl_tax    Line total + line tax actually charged for the whole line.
	 * @param int        $quantity               Number of cards on the line; values below 1 are treated as 1.
	 * @return int Amount in cents (never negative; rounded half-up).
	 */
	public static function per_card_cents(
		bool $customer_entered,
		bool $use_regular_price,
		?float $regular_price_incl_tax,
		float $paid_total_incl_tax,
		int $quantity
	): int {
		$quantity = max( 1, $quantity );

		// 1. A customer-entered amount always reflects the customer's chosen value.
		if ( ! $customer_entered ) {
			// 2. Promotional regular-price mode, when a valid regular price exists.
			if ( $use_regular_price && null !== $regular_price_incl_tax && $regular_price_incl_tax > 0.0 ) {
				return self::to_cents( $regular_price_incl_tax );
			}
		}

		// 1 & 3. Otherwise fund with the per-card amount actually paid.
		return self::to_cents( $paid_total_incl_tax / $quantity );
	}

	/**
	 * Check a computed amount against a program's optional min/max limits.
	 *
	 * Open-by-default: a null or zero maximum means "no limit on that side".
	 * Boundaries are inclusive — an amount exactly equal to min or max is allowed.
	 *
	 * @param int      $amount_in_cents The per-card amount in cents.
	 * @param int|null $min_in_cents    Minimum allowed amount in cents, or null for no minimum.
	 * @param int|null $max_in_cents    Maximum allowed amount in cents, or null for no maximum.
	 * @return string|null A self::ERROR_* code when violated, or null when within limits.
	 */
	public static function limit_violation( int $amount_in_cents, ?int $min_in_cents, ?int $max_in_cents ): ?string {
		if ( null !== $max_in_cents && $max_in_cents > 0 && $amount_in_cents > $max_in_cents ) {
			return self::ERROR_EXCEEDS_MAX;
		}

		if ( null !== $min_in_cents && $amount_in_cents < $min_in_cents ) {
			return self::ERROR_BELOW_MIN;
		}

		return null;
	}

	/**
	 * The price to give a line so the customer pays exactly a gross amount.
	 *
	 * Follows WooCommerce's cart tax math: a taxed customer pays the net price plus
	 * their own rates, a VAT-exempt one the net price only, and with prices entered
	 * including tax WooCommerce first strips tax from the price (the store's base
	 * rates, or the customer's when non-base prices are not adjusted). So the net
	 * price is worked back from the gross amount, then that stripped tax added back.
	 *
	 * @param float    $gross              Amount the customer should pay, in major units.
	 * @param bool     $prices_include_tax Whether the store enters prices including tax.
	 * @param bool     $vat_exempt         Whether the customer is VAT exempt.
	 * @param callable $tax_in             Tax the customer's rates include in an amount: fn( float ): float.
	 * @param callable $stripped_tax_on    Tax WooCommerce strips from a price, as added to a net amount: fn( float ): float.
	 * @return float Line price, in major units.
	 */
	public static function price_for_gross( float $gross, bool $prices_include_tax, bool $vat_exempt, callable $tax_in, callable $stripped_tax_on ): float {
		$net = $vat_exempt ? $gross : $gross - $tax_in( $gross );

		return $prices_include_tax ? $net + $stripped_tax_on( $net ) : $net;
	}

	/**
	 * What to fund each card on a Leat gift card product line with.
	 *
	 * The line carries the face value and price chosen in the cart. When what was
	 * paid for the line falls short of that price (anything that lowered the charged
	 * price after it was chosen), each card is funded with the paid share of its face
	 * value instead, rounded down, so a card is never worth more than was paid for it.
	 * A cent per card is allowed for rounding.
	 *
	 * @param int $face_cents      Face value of one card.
	 * @param int $price_cents     Price chosen for one card.
	 * @param int $paid_line_cents Line total plus tax actually charged.
	 * @param int $quantity        Cards on the line; values below 1 are treated as 1.
	 * @return array{amount:int,short:bool} Per-card amount, and whether the line was paid short.
	 */
	public static function face_value_funding( int $face_cents, int $price_cents, int $paid_line_cents, int $quantity ): array {
		$quantity = max( 1, $quantity );
		$expected = $price_cents * $quantity;

		if ( $price_cents <= 0 || $paid_line_cents + $quantity >= $expected ) {
			return array(
				'amount' => $face_cents,
				'short'  => false,
			);
		}

		return array(
			'amount' => intdiv( max( 0, $paid_line_cents ) * $face_cents, $expected ),
			'short'  => true,
		);
	}

	/**
	 * Convert a currency float to cents, rounding half-up.
	 *
	 * The one place a price or order total in major units becomes cents. No
	 * clamping; callers already skip non-positive amounts downstream.
	 *
	 * @param float $amount Amount in major currency units.
	 * @return int Amount in cents.
	 */
	public static function to_cents( float $amount ): int {
		return (int) round( $amount * 100 );
	}
}
