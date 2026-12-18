<?php
/**
 * Enforces the combinations and minimum quantity a reward put on its coupon.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\ValueObjects\RewardCouponOptions;
use Leat\Infrastructure\Constants\WCCoupons;

/**
 * Validates reward coupons against the cart or order they are applied to.
 *
 * WooCommerce only knows individual use, which allows all other coupons or none. A reward
 * coupon that may be combined with some kinds of discount drops individual use, and this
 * filter keeps out the rest, in both directions:
 *
 * - a reward coupon is not valid next to a coupon whose discount class it doesn't allow;
 * - any coupon is not valid next to a reward coupon that doesn't allow its class.
 *
 * Only coupons carrying WCCoupons::COMBINES_WITH or WCCoupons::MINIMUM_QUANTITY meta are
 * affected; reward coupons with the default options stay individual use and WooCommerce
 * handles them as before.
 *
 * Runs whether or not the store is connected to Leat: coupons already issued keep their
 * restrictions while disconnected.
 *
 * @package Leat\Application\Services
 */
class RewardCouponRestrictions {

	/**
	 * Register the coupon validation filter.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate' ), 10, 3 );
	}

	/**
	 * Filter callback for woocommerce_coupon_is_valid.
	 *
	 * Throws so WooCommerce shows the reason: WC_Discounts::is_coupon_valid() runs this
	 * filter inside its try block and uses the exception message as the coupon error.
	 *
	 * @param bool               $valid     Whether WooCommerce found the coupon valid so far.
	 * @param \WC_Coupon         $coupon    The coupon being validated.
	 * @param \WC_Discounts|null $discounts The cart or order the coupon is validated against.
	 * @return bool
	 * @throws \Exception When the coupon may not be used with this cart or order.
	 */
	public function validate( $valid, $coupon, $discounts = null ) {
		if ( ! $valid || ! $coupon instanceof \WC_Coupon || ! $discounts instanceof \WC_Discounts ) {
			return $valid;
		}

		$minimum_quantity = (int) $coupon->get_meta( WCCoupons::MINIMUM_QUANTITY, true );

		if ( $minimum_quantity > 0 && self::item_count( $discounts->get_items() ) < $minimum_quantity ) {
			throw new \Exception(
				esc_html(
					sprintf(
						/* translators: %d: the number of items needed. */
						_n( 'This reward needs at least %d item in your cart.', 'This reward needs at least %d items in your cart.', $minimum_quantity, 'leat-crm' ),
						$minimum_quantity
					)
				)
			);
		}

		$own_code    = wc_format_coupon_code( $coupon->get_code() );
		$own_allowed = self::allowed_classes( $coupon );
		$own_classes = null;

		foreach ( self::applied_coupon_codes( $discounts->get_object() ) as $code ) {
			if ( wc_format_coupon_code( $code ) === $own_code ) {
				continue;
			}

			$other         = new \WC_Coupon( $code );
			$other_allowed = self::allowed_classes( $other );

			if ( null === $own_allowed && null === $other_allowed ) {
				continue;
			}

			if ( null !== $own_allowed && ! RewardCouponOptions::allows( $own_allowed, self::classes( $other ) ) ) {
				throw new \Exception(
					esc_html(
						sprintf(
							/* translators: %s: the coupon code already in the cart. */
							__( 'This reward can\'t be combined with the coupon "%s" in your cart.', 'leat-crm' ),
							$other->get_code()
						)
					)
				);
			}

			if ( null === $own_classes ) {
				$own_classes = self::classes( $coupon );
			}

			if ( null !== $other_allowed && ! RewardCouponOptions::allows( $other_allowed, $own_classes ) ) {
				throw new \Exception(
					esc_html(
						sprintf(
							/* translators: %s: the reward coupon code already in the cart. */
							__( 'This coupon can\'t be combined with the reward "%s" in your cart.', 'leat-crm' ),
							$other->get_code()
						)
					)
				);
			}
		}

		return $valid;
	}

	/**
	 * The discount classes a reward coupon may be combined with, or null when it isn't restricted.
	 *
	 * @param \WC_Coupon $coupon The coupon.
	 * @return array<int, string>|null
	 */
	private static function allowed_classes( \WC_Coupon $coupon ): ?array {
		$allowed = $coupon->get_meta( WCCoupons::COMBINES_WITH, true );

		if ( ! is_array( $allowed ) || array() === $allowed ) {
			return null;
		}

		return array_values( array_intersect( RewardCouponOptions::DISCOUNT_CLASSES, array_map( 'strval', $allowed ) ) );
	}

	/**
	 * The discount classes a coupon belongs to.
	 *
	 * @param \WC_Coupon $coupon The coupon.
	 * @return array<int, string>
	 */
	private static function classes( \WC_Coupon $coupon ): array {
		return RewardCouponOptions::classify(
			(string) $coupon->get_discount_type(),
			(float) $coupon->get_amount(),
			(bool) $coupon->get_free_shipping(),
			array() !== $coupon->get_product_ids() || array() !== $coupon->get_product_categories()
		);
	}

	/**
	 * The coupon codes applied to the cart or order being validated.
	 *
	 * @param mixed $target WC_Discounts::get_object(): a cart, an order or anything else.
	 * @return array<int, string>
	 */
	private static function applied_coupon_codes( $target ): array {
		if ( $target instanceof \WC_Cart ) {
			return array_map( 'strval', $target->get_applied_coupons() );
		}

		if ( $target instanceof \WC_Order ) {
			return array_map( 'strval', $target->get_coupon_codes() );
		}

		return array();
	}

	/**
	 * The number of items, counting quantities, in the cart or order being validated.
	 *
	 * @param array $items WC_Discounts::get_items().
	 * @return int
	 */
	private static function item_count( array $items ): int {
		$count = 0;

		foreach ( $items as $item ) {
			$count += isset( $item->quantity ) ? (int) $item->quantity : 0;
		}

		return $count;
	}
}
