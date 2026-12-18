<?php
/**
 * Keeps the coupon of a refunded reward unusable.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCCoupons;

/**
 * Rejects a reward coupon whose redemption was refunded, or is being refunded,
 * from the customer page, and one whose points an order refund returned, or
 * tried to return.
 *
 * {@see RewardRefundService} disables the coupon with an expiry date in the
 * past, but that date is ordinary coupon data: a coupon edit screen opened
 * before the refund and saved after it writes the old date back. The refund
 * checkpoint on the coupon is the lasting fence, so any coupon that carries
 * one is invalid, whatever its expiry says.
 *
 * An order refund that returns a reward's points leaves the coupon untouched,
 * and WooCommerce gives its use back when that order is later cancelled, fails
 * or is trashed, or when the coupon is removed from it. The mark
 * {@see RewardPointsReturnService} writes on the coupon before asking Leat to
 * return the points keeps it unusable through all of these.
 *
 * Runs whether or not the store is connected to Leat.
 */
class RefundedRewardCouponGuard {

	/**
	 * Register the coupon validation filter.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate' ), 10, 2 );
	}

	/**
	 * Reject a coupon whose reward was refunded.
	 *
	 * Throws so WooCommerce shows the reason: WC_Discounts::is_coupon_valid() runs this
	 * filter inside its try block and uses the exception message as the coupon error.
	 *
	 * @param bool       $valid  Whether WooCommerce found the coupon valid so far.
	 * @param \WC_Coupon $coupon The coupon being validated.
	 * @return bool
	 * @throws \Exception When the coupon's reward was refunded or its points returned.
	 */
	public function validate( $valid, $coupon ) {
		if ( ! $valid || ! $coupon instanceof \WC_Coupon || (int) $coupon->get_id() <= 0 ) {
			return $valid;
		}

		// Read the stored meta, not the coupon object, which may predate the refund.
		$coupon_id = (int) $coupon->get_id();
		$refund    = get_post_meta( $coupon_id, WCCoupons::REWARD_REFUND, true );
		$returned  = get_post_meta( $coupon_id, WCCoupons::REWARD_POINTS_RETURNED, true );

		if ( self::is_set( $refund ) || self::is_set( $returned ) ) {
			throw new \Exception( esc_html__( 'This reward was refunded, so its coupon can no longer be used.', 'leat-crm' ) );
		}

		return $valid;
	}

	/**
	 * Whether a single meta value read back as stored.
	 *
	 * @param mixed $value The value get_post_meta() returned.
	 * @return bool
	 */
	private static function is_set( $value ): bool {
		return '' !== $value && null !== $value && false !== $value;
	}
}
