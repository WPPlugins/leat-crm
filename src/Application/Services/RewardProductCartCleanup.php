<?php
/**
 * Takes a reward's product out of the cart when its coupon is removed.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Rest\CouponsEndpoint;

/**
 * Applying a free-product reward from the popup adds the product as its own cart line,
 * tagged with the reward's coupon code (CouponsEndpoint::REWARD_CART_ITEM_KEY). When that
 * coupon leaves the cart, for whatever reason (the customer removes it, cart validation
 * refuses it, another coupon replaces it), the line would stay at full price without the
 * customer asking for it. This removes that line and says so.
 *
 * Only lines carrying the removed coupon's tag are touched: a product the customer added
 * themselves stays.
 *
 * Runs whether or not the store is connected to Leat.
 */
class RewardProductCartCleanup {

	/**
	 * Register the hook.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_removed_coupon', array( $this, 'remove_reward_lines' ), 10, 1 );
	}

	/**
	 * Remove the cart lines the removed coupon's reward added.
	 *
	 * @param string $coupon_code The removed coupon.
	 * @return void
	 */
	public function remove_reward_lines( $coupon_code ): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof \WC_Cart ) {
			return;
		}

		$code  = wc_strtolower( wc_format_coupon_code( (string) $coupon_code ) );
		$names = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$tag = $cart_item[ CouponsEndpoint::REWARD_CART_ITEM_KEY ] ?? null;
			if ( ! is_string( $tag ) || wc_strtolower( $tag ) !== $code ) {
				continue;
			}

			$product = $cart_item['data'] ?? null;
			if ( WC()->cart->remove_cart_item( $cart_item_key ) && $product instanceof \WC_Product ) {
				$names[] = $product->get_name();
			}
		}

		foreach ( $names as $name ) {
			wc_add_notice(
				sprintf(
					/* translators: %s: product name. */
					__( '“%s” was removed from your cart because the reward it came with is no longer applied.', 'leat-crm' ),
					$name
				),
				'notice'
			);
		}
	}
}
