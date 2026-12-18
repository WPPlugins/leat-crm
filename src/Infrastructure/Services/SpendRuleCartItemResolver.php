<?php
/**
 * Resolves a cart-ready item payload for a Free / Discounted Product spend rule.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

/**
 * SpendRuleCartItemResolver class.
 *
 * Shared between endpoints that need to resolve a Store API `cart/add-item`
 * payload for a FREE_PRODUCT spend rule (e.g. the redeem endpoint and the
 * coupons listing endpoint).
 *
 * @package Leat\Infrastructure\Services
 */
class SpendRuleCartItemResolver {

	/**
	 * Resolve a cart-ready item payload for a Free / Discounted Product spend rule.
	 *
	 * The reward coupon issued for a FREE_PRODUCT rule is restricted to the
	 * rule's selected products, so the frontend needs to add a qualifying
	 * product to the cart before the coupon can apply. This resolves the first
	 * addable (purchasable, in-stock, published) choice to a payload the
	 * WooCommerce Store API `cart/add-item` endpoint understands.
	 *
	 * Variable parents expand to all addable variations because the Store API
	 * cannot add a variable parent without a variation. This backwards-compatible
	 * single-item wrapper returns the first of those choices. Returns null for
	 * non-product rules or when nothing addable can be found — in which case the
	 * frontend falls back to showing the copyable coupon code.
	 *
	 * This is a convenience wrapper around resolve_choices() for callers that
	 * only ever want a single item (kept for backwards compatibility — its
	 * return shape must not change).
	 *
	 * @param array $rule Formatted spend rule.
	 * @return array{id:int,quantity:int,variation?:array}|null
	 */
	public function resolve( array $rule ) {
		return $this->resolve_selected( $rule );
	}

	/**
	 * Resolve a specific product choice, or the first addable choice when no ID is supplied.
	 *
	 * @param array    $rule       Formatted spend rule.
	 * @param int|null $product_id Resolved product or variation ID requested by the customer.
	 * @return array{id:int,quantity:int,variation?:array}|null
	 */
	public function resolve_selected( array $rule, $product_id = null ) {
		$choices = $this->resolve_choices( $rule );

		foreach ( $choices as $choice ) {
			if ( null !== $product_id && (int) $choice['id'] !== (int) $product_id ) {
				continue;
			}

			unset( $choice['name'], $choice['image'] );

			return $choice;
		}

		return null;
	}

	/**
	 * Resolve every addable candidate for a Free / Discounted Product spend rule.
	 *
	 * Unlike resolve(), which stops at the first addable product, this returns
	 * one entry per addable product or variation (skipping unaddable ones) so
	 * the frontend can let the customer choose which reward item to add to the
	 * cart. A configured variable parent expands to all of its addable children.
	 *
	 * @param array $rule Formatted spend rule.
	 * @return array<int, array{id:int,quantity:int,variation?:array,name:string,image:?string}>
	 */
	public function resolve_choices( array $rule ): array {
		if ( 'FREE_PRODUCT' !== ( $rule['type']['value'] ?? null ) ) {
			return array();
		}

		$selected_products = $rule['selectedProducts']['value'] ?? array();

		if ( empty( $selected_products ) || ! is_array( $selected_products ) ) {
			return array();
		}

		return $this->resolve_choices_from_product_ids( $selected_products );
	}

	/**
	 * Resolve every addable candidate from a plain list of product IDs.
	 *
	 * Used where only a coupon's snapshotted eligible product IDs are known,
	 * rather than a fully formatted spend rule. Variable parents expand to all
	 * of their addable variations.
	 *
	 * @param array $product_ids Product (or variation) IDs.
	 * @return array<int, array{id:int,quantity:int,variation?:array,name:string,image:?string}>
	 */
	public function resolve_choices_from_product_ids( array $product_ids ): array {
		if ( ! $this->woocommerce_available() ) {
			return array();
		}

		$choices      = array();
		$resolved_ids = array();

		foreach ( $product_ids as $raw_id ) {
			foreach ( $this->resolve_choices_for_id( (int) $raw_id ) as $choice ) {
				if ( isset( $resolved_ids[ $choice['id'] ] ) ) {
					continue;
				}

				$resolved_ids[ $choice['id'] ] = true;
				$choices[]                     = $choice;
			}
		}

		return $choices;
	}

	/**
	 * Resolve a product ID to its addable cart-item choices.
	 *
	 * @param int $product_id Product (or variation) ID.
	 * @return array<int, array{id:int,quantity:int,variation?:array,name:string,image:?string}>
	 */
	private function resolve_choices_for_id( int $product_id ): array {
		if ( $product_id <= 0 ) {
			return array();
		}

		$product = $this->get_product( $product_id );

		if ( ! $product ) {
			return array();
		}

		// A variation selected directly.
		if ( $product->is_type( 'variation' ) ) {
			if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				return array();
			}

			return array(
				$this->format_variation_choice( $product, $this->get_parent_product( $product ) ),
			);
		}

		// A variable parent represents every addable child variation.
		if ( $product->is_type( 'variable' ) ) {
			$choices = array();

			foreach ( $product->get_children() as $variation_id ) {
				$variation = $this->get_product( (int) $variation_id );

				if ( ! $variation || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
					continue;
				}

				$choices[] = $this->format_variation_choice( $variation, $product );
			}

			return $choices;
		}

		// Simple (or otherwise directly addable) product.
		if ( $product->is_purchasable() && $product->is_in_stock() ) {
			return array(
				array(
					'id'       => $product->get_id(),
					'quantity' => 1,
					'name'     => $product->get_name(),
					'image'    => $this->resolve_image_url( $product ),
				),
			);
		}

		return array();
	}

	/**
	 * Format an addable variation as a cart-item choice.
	 *
	 * @param \WC_Product      $variation       Variation product.
	 * @param \WC_Product|null $fallback_parent Parent used for image fallback.
	 * @return array{id:int,quantity:int,variation:array,name:string,image:?string}
	 */
	private function format_variation_choice( $variation, $fallback_parent = null ): array {
		return array(
			'id'        => $variation->get_id(),
			'quantity'  => 1,
			'variation' => $this->format_variation_attributes( $variation ),
			'name'      => $variation->get_name(),
			'image'     => $this->resolve_image_url( $variation, $fallback_parent ),
		);
	}

	/**
	 * Get a variation's parent product, if any.
	 *
	 * @param \WC_Product $variation Variation product.
	 * @return \WC_Product|null
	 */
	private function get_parent_product( $variation ) {
		if ( ! $this->woocommerce_available() ) {
			return null;
		}

		$parent_id = $variation->get_parent_id();

		if ( ! $parent_id ) {
			return null;
		}

		$parent = $this->get_product( $parent_id );

		return $parent ? $parent : null;
	}

	/**
	 * Resolve a product's thumbnail URL, falling back to a parent product's
	 * image when the product itself has none (e.g. a variation without its
	 * own featured image).
	 *
	 * @param \WC_Product      $product          Product to resolve the image for.
	 * @param \WC_Product|null $fallback_product Optional fallback (e.g. the variation's parent).
	 * @return string|null
	 */
	private function resolve_image_url( $product, $fallback_product = null ) {
		if ( ! $this->attachment_images_available() ) {
			return null;
		}

		$image_id = $product->get_image_id();

		if ( ! $image_id && $fallback_product ) {
			$image_id = $fallback_product->get_image_id();
		}

		if ( ! $image_id ) {
			return null;
		}

		$url = $this->get_attachment_image_url( (int) $image_id );

		return $url ? $url : null;
	}

	/**
	 * Whether WooCommerce product lookup is available.
	 *
	 * @return bool
	 */
	protected function woocommerce_available(): bool {
		return function_exists( 'wc_get_product' );
	}

	/**
	 * Look up a WooCommerce product.
	 *
	 * @param int $product_id Product ID.
	 * @return \WC_Product|false|null
	 */
	protected function get_product( int $product_id ) {
		return wc_get_product( $product_id );
	}

	/**
	 * Whether WordPress attachment image lookup is available.
	 *
	 * @return bool
	 */
	protected function attachment_images_available(): bool {
		return function_exists( 'wp_get_attachment_image_url' );
	}

	/**
	 * Resolve an attachment thumbnail URL.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|false
	 */
	protected function get_attachment_image_url( int $attachment_id ) {
		return wp_get_attachment_image_url( $attachment_id, 'woocommerce_thumbnail' );
	}

	/**
	 * Format a variation's attributes for the Store API `cart/add-item` request.
	 *
	 * `get_variation_attributes()` returns keys prefixed with `attribute_`
	 * (e.g. `attribute_pa_color`), but the Store API's `variation` schema
	 * expects the bare attribute name (`pa_color`) — it re-derives the meta key
	 * via `wc_variation_attribute_name()`. Sending the prefixed key would
	 * double-prefix and fail to match, so we strip it here. "Any" attributes
	 * (empty value) are skipped since the Store API cannot resolve them.
	 *
	 * @param \WC_Product $variation Variation product.
	 * @return array<int, array{attribute:string,value:string}>
	 */
	private function format_variation_attributes( $variation ) {
		$attributes = array();

		// @phpstan-ignore method.notFound (This branch only receives WC_Product_Variation objects.)
		foreach ( $variation->get_variation_attributes() as $attribute_key => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}

			$attribute_name = 0 === strpos( $attribute_key, 'attribute_' )
				? substr( $attribute_key, strlen( 'attribute_' ) )
				: $attribute_key;

			$attributes[] = array(
				'attribute' => $attribute_name,
				'value'     => (string) $value,
			);
		}

		return $attributes;
	}
}
