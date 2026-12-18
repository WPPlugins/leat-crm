<?php
/**
 * OrderAmountCalculator.php
 *
 * Service for calculating order amounts based on configurable parts.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Settings;

/**
 * Class OrderAmountCalculator
 *
 * Calculates the order amount for points calculation based on
 * the configured reward_order_parts setting.
 *
 * @package Leat\Domain\Services
 */
class OrderAmountCalculator {

	/**
	 * Default parts to include if setting is not configured.
	 *
	 * @var array
	 */
	private const DEFAULT_PARTS = array(
		'subtotal' => 'on',
		'tax'      => 'on',
	);

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Store-wide loyalty exclusions.
	 *
	 * @var LoyaltyExclusions
	 */
	private LoyaltyExclusions $exclusions;

	/**
	 * Constructor.
	 *
	 * @param Settings               $settings   Settings instance.
	 * @param LoyaltyExclusions|null $exclusions Store-wide loyalty exclusions; built from the settings when omitted.
	 */
	public function __construct( Settings $settings, ?LoyaltyExclusions $exclusions = null ) {
		$this->settings   = $settings;
		$this->exclusions = $exclusions ?? new LoyaltyExclusions( $settings );
	}

	/**
	 * The store-wide loyalty exclusions this calculator leaves out.
	 *
	 * @return LoyaltyExclusions
	 */
	public function get_exclusions(): LoyaltyExclusions {
		return $this->exclusions;
	}

	/**
	 * Calculate the amount for a WooCommerce cart.
	 *
	 * @param \WC_Cart $cart The WooCommerce cart.
	 * @return float The calculated amount.
	 */
	public function calculate_for_cart( \WC_Cart $cart ): float {
		$parts = $this->get_enabled_parts();
		$total = 0.0;

		if ( $this->is_part_enabled( $parts, 'subtotal' ) ) {
			$total += (float) $cart->get_subtotal();
		}

		if ( $this->is_part_enabled( $parts, 'tax' ) ) {
			// Product tax only (not shipping tax).
			$total += (float) $cart->get_subtotal_tax();
		}

		if ( $this->is_part_enabled( $parts, 'shipping' ) ) {
			// Shipping total includes shipping tax.
			$total += (float) $cart->get_shipping_total();
			$total += (float) $cart->get_shipping_tax();
		}

		if ( $this->is_part_enabled( $parts, 'fees' ) ) {
			$total += (float) $cart->get_fee_total();
			$total += (float) $cart->get_fee_tax();
		}

		return $total - $this->excluded_cart_amount( $cart, $parts );
	}

	/**
	 * Calculate the amount for a WooCommerce order.
	 *
	 * Lines that do not earn points (LoyaltyExclusions) are left out.
	 *
	 * @param \WC_Order  $order             The WooCommerce order.
	 * @param int[]|null $excluded_item_ids Order item IDs to leave out; null asks LoyaltyExclusions.
	 * @return float The calculated amount.
	 */
	public function calculate_for_order( \WC_Order $order, ?array $excluded_item_ids = null ): float {
		$parts = $this->get_enabled_parts();
		$total = 0.0;

		if ( $this->is_part_enabled( $parts, 'subtotal' ) ) {
			$total += (float) $order->get_subtotal();
		}

		if ( $this->is_part_enabled( $parts, 'tax' ) ) {
			// Product tax only (cart_tax excludes shipping tax).
			$total += (float) $order->get_cart_tax();
		}

		if ( $this->is_part_enabled( $parts, 'shipping' ) ) {
			$total += (float) $order->get_shipping_total();
			$total += (float) $order->get_shipping_tax();
		}

		if ( $this->is_part_enabled( $parts, 'fees' ) ) {
			$total += (float) $order->get_total_fees();
			// Fee tax is included in the total tax, we need to calculate it separately.
			$fee_tax = 0.0;
			foreach ( $order->get_fees() as $fee ) {
				$fee_tax += (float) $fee->get_total_tax();
			}
			$total += $fee_tax;
		}

		return $total - $this->excluded_order_amount( $order, $parts, $excluded_item_ids );
	}

	/**
	 * What the excluded lines of an order add to the amount.
	 *
	 * Mirrors the sources above: the order subtotal is before discounts, so a line
	 * adds its subtotal; the order's cart tax is after discounts, so a line adds its
	 * total tax.
	 *
	 * @param \WC_Order  $order             The WooCommerce order.
	 * @param array      $parts             The enabled parts.
	 * @param int[]|null $excluded_item_ids Order item IDs to leave out; null asks LoyaltyExclusions.
	 * @return float
	 */
	private function excluded_order_amount( \WC_Order $order, array $parts, ?array $excluded_item_ids ): float {
		$excluded_item_ids = null === $excluded_item_ids ? $this->exclusions->excluded_item_ids( $order ) : $excluded_item_ids;

		if ( empty( $excluded_item_ids ) ) {
			return 0.0;
		}

		$excluded = array_flip( array_map( 'intval', $excluded_item_ids ) );
		$amount   = 0.0;

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! isset( $excluded[ (int) $item_id ] ) || ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			if ( $this->is_part_enabled( $parts, 'subtotal' ) ) {
				$amount += (float) $item->get_subtotal();
			}

			if ( $this->is_part_enabled( $parts, 'tax' ) ) {
				$amount += (float) $item->get_total_tax();
			}
		}

		return $amount;
	}

	/**
	 * What the excluded products in a cart add to the amount.
	 *
	 * The cart subtotal and subtotal tax are sums of the lines' `line_subtotal` and
	 * `line_subtotal_tax`, so those are what an excluded line takes off.
	 *
	 * @param \WC_Cart $cart  The WooCommerce cart.
	 * @param array    $parts The enabled parts.
	 * @return float
	 */
	private function excluded_cart_amount( \WC_Cart $cart, array $parts ): float {
		$amount = 0.0;

		foreach ( (array) $cart->get_cart() as $cart_item ) {
			if ( ! is_array( $cart_item ) || ! $this->exclusions->is_product_excluded( (int) ( $cart_item['product_id'] ?? 0 ), (int) ( $cart_item['variation_id'] ?? 0 ) ) ) {
				continue;
			}

			if ( $this->is_part_enabled( $parts, 'subtotal' ) ) {
				$amount += (float) ( $cart_item['line_subtotal'] ?? 0 );
			}

			if ( $this->is_part_enabled( $parts, 'tax' ) ) {
				$amount += (float) ( $cart_item['line_subtotal_tax'] ?? 0 );
			}
		}

		return $amount;
	}

	/**
	 * Get the enabled order parts from settings.
	 *
	 * @return array The enabled parts array.
	 */
	private function get_enabled_parts(): array {
		$parts = $this->settings->get_setting_value_by_id( 'reward_order_parts' );

		if ( ! is_array( $parts ) ) {
			return self::DEFAULT_PARTS;
		}

		return $parts;
	}

	/**
	 * Check if a specific part is enabled.
	 *
	 * @param array  $parts The parts configuration array.
	 * @param string $part  The part to check.
	 * @return bool Whether the part is enabled.
	 */
	private function is_part_enabled( array $parts, string $part ): bool {
		return isset( $parts[ $part ] ) && 'on' === $parts[ $part ];
	}
}
