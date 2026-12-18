<?php
/**
 * WooCommerce product constants.
 *
 * @package Leat\Infrastructure\Constants
 */

namespace Leat\Infrastructure\Constants;

/**
 * Class WCProducts
 *
 * Kept apart from the product class itself, which extends WC_Product and so can
 * only be loaded once WooCommerce is.
 *
 * @package Leat\Infrastructure\Constants
 */
class WCProducts {

	// The Leat gift card product type (see Leat\Infrastructure\WooCommerce\GiftcardProduct).
	public const GIFTCARD_TYPE = 'leat_giftcard';
}
