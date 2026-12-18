<?php
/**
 * Whether a product page form shows the buyer's submitted values again.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Remembers which products this request added to the cart.
 *
 * WooCommerce handles a non-AJAX add to cart on wp_loaded and then renders the product page
 * in the same POST request. The Leat amount and personalization fields refill from that POST,
 * so the buyer keeps what they typed when the add was rejected. After a successful add they
 * must not: a filled-in form looks as if it was never sent. WooCommerce fires
 * `woocommerce_add_to_cart` only once a line is in the cart, so a product it fired for in
 * this request was added, and every other outcome (validation refused it, out of stock, a
 * plugin stopped it) keeps the refill.
 */
final class AddToCartRefill {

	/**
	 * Product IDs added to the cart in this request.
	 *
	 * @var array<int, true>
	 */
	private static array $added = array();

	/**
	 * Hook in. Safe to call from several services: WordPress registers the same callback once.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'woocommerce_add_to_cart', array( self::class, 'remember_added' ), 10, 2 );
	}

	/**
	 * Remember a product WooCommerce just added to the cart.
	 *
	 * @param string $cart_item_key Cart item key (unused).
	 * @param int    $product_id    The product (parent) ID that was added.
	 * @return void
	 */
	public static function remember_added( $cart_item_key, $product_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- WooCommerce's hook signature.
		self::$added[ (int) $product_id ] = true;
	}

	/**
	 * Whether the product's form shows the submitted values again: not once it was added.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public static function should_refill( int $product_id ): bool {
		return ! isset( self::$added[ $product_id ] );
	}

	/**
	 * Forget what was added, for a new request in tests.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$added = array();
	}
}
