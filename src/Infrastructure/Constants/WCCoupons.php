<?php
/**
 * WooCommerce coupon constants.
 *
 * @package Leat\Infrastructure\Constants
 */

namespace Leat\Infrastructure\Constants;

/**
 * Class WCCoupons
 *
 * Constants for WooCommerce coupons.
 *
 * @package Leat\Infrastructure\Constants
 */
class WCCoupons {

	public const PROMOTION_RULE_ID     = '_leat_promotion_rule_id';
	public const SPEND_RULE_ID         = '_leat_spend_rule_id';
	public const ELIGIBLE_PRODUCT_IDS  = '_leat_eligible_product_ids';
	public const SELECTED_PRODUCT_ID   = '_leat_selected_product_id';
	public const REWARD_RECEPTION_UUID = '_leat_reward_reception_uuid';

	// Restrictions a reward put on its coupon; only stored when the reward sets them.
	public const COMBINES_WITH    = '_leat_combines_with';
	public const MINIMUM_QUANTITY = '_leat_minimum_quantity';

	// Credits the reward reception cost and the contact that paid them, so a refund can return a share.
	public const REWARD_RECEPTION_CREDITS      = '_leat_reward_reception_credits';
	public const REWARD_RECEPTION_CONTACT_UUID = '_leat_reward_reception_contact_uuid';

	// One row per order a refund returned (or tried to return) this reward's points for; such a reward can't be refunded again from the customer page.
	public const REWARD_POINTS_RETURNED = '_leat_reward_points_returned';

	// The customer-page refund of this reward: its checkpoint while pending, then its outcome.
	public const REWARD_REFUND = '_leat_reward_refund';

	// Gift card coupons.
	public const GIFTCARD_COUPON_ID       = '_leat_giftcard_coupon_id';
	public const GIFTCARD_UUID            = '_leat_giftcard_uuid';
	public const GIFTCARD_HASH            = '_leat_giftcard_hash';
	public const GIFTCARD_PROGRAM_UUID    = '_leat_giftcard_program_uuid';
	public const GIFTCARD_INITIAL_BALANCE = '_leat_giftcard_initial_balance';
	public const GIFTCARD_CURRENT_BALANCE = '_leat_giftcard_current_balance';
	public const GIFTCARD_LAST_CHECKED    = '_leat_giftcard_last_checked';
	public const GIFTCARD_TYPE            = '_leat_giftcard_type';

	// Voucher coupons.
	public const VOUCHER_UUID   = '_leat_voucher_uuid';
	public const PROMOTION_UUID = '_leat_promotion_uuid';
}
