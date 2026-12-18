<?php
/**
 * WPPromotionRuleUtils
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

/**
 * Utils for WPPromotionRule.
 *
 * @package Leat\Utils
 */
class WPPromotionRuleUtils {

	/**
	 * Converts internal discount type to WooCommerce discount type.
	 *
	 * @param  string $value The internal discount type ('percentage', 'fixed').
	 * @return string|null The WooCommerce discount type or null if invalid.
	 */
	public static function get_discount_type( $value ): ?string {
		if ( 'percentage' === $value ) {
			return 'percent';
		} elseif ( 'fixed' === $value ) {
			return 'fixed_cart';
		}

		return null;
	}
}
