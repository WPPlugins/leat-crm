<?php
/**
 * WordPress spend rule meta key constants.
 *
 * @package Leat\Infrastructure\Constants
 */

namespace Leat\Infrastructure\Constants;

/**
 * Class WPSpendRuleMetaKeys
 *
 * Constants for WordPress spend rule meta keys.
 *
 * @package Leat\Infrastructure\Constants
 */
class WPSpendRuleMetaKeys {

	public const LABEL                   = '_leat_spend_rule_label';
	public const TYPE                    = '_leat_spend_rule_type';
	public const UUID                    = '_leat_reward_uuid';
	public const IMAGE                   = '_leat_spend_rule_image';
	public const STARTS_AT               = '_leat_spend_rule_starts_at';
	public const EXPIRES_AT              = '_leat_spend_rule_expires_at';
	public const COMPLETED               = '_leat_spend_rule_completed';
	public const CREDIT_COST             = '_leat_spend_rule_credit_cost';
	public const SELECTED_REWARD         = '_leat_spend_rule_selected_reward';
	public const DESCRIPTION             = '_leat_spend_rule_description';
	public const REWARD_TERMS            = '_leat_spend_rule_reward_terms';
	public const SELECTED_PRODUCTS       = '_leat_spend_rule_selected_products';
	public const DISCOUNT_VALUE          = '_leat_spend_rule_discount_value';
	public const DISCOUNT_TYPE           = '_leat_spend_rule_discount_type';
	public const MINIMUM_PURCHASE_AMOUNT = '_leat_spend_rule_minimum_purchase_amount';
	public const SELECTED_CATEGORIES     = '_leat_spend_rule_selected_categories';
	public const LIMIT_USAGE_TO_X_ITEMS  = '_leat_spend_rule_limit_usage_to_x_items';
	public const OFFLINE_ONLY            = '_leat_spend_rule_offline_only';

	// Options for the coupon a redeemed reward generates, and its redeem button.
	public const DISCOUNT_EXPIRY_UNIT   = '_leat_spend_rule_discount_expiry_unit';
	public const DISCOUNT_EXPIRY_AMOUNT = '_leat_spend_rule_discount_expiry_amount';
	public const COMBINES_WITH          = '_leat_spend_rule_combines_with';
	public const MINIMUM_QUANTITY       = '_leat_spend_rule_minimum_quantity';
	public const BUTTON_TEXT            = '_leat_spend_rule_button_text';

	// Store credit and gift card rewards: the Leat gift card program to issue from, and the card's value.
	public const GIFTCARD_PROGRAM_UUID = '_leat_spend_rule_giftcard_program_uuid';
	public const GIFTCARD_VALUE        = '_leat_spend_rule_giftcard_value';
}
