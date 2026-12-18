<?php
/**
 * Formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\ValueObjects\GiftcardReward;
use Leat\Domain\ValueObjects\RewardCouponOptions;
use Leat\Utils\Post;
use Leat\Infrastructure\Constants\WPSpendRuleMetaKeys;

/**
 * WPSpendRuleFormatter class.
 *
 * Shape derived from plugin code (WordPress CPT settings), not a Leat API response.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type WPSpendRuleFieldOption array{label: string}
 * @phpstan-type WPSpendRuleField array{
 *   id: string,
 *   label: string,
 *   default: mixed,
 *   value: mixed,
 *   type: string,
 *   description: string,
 *   options?: array<string, WPSpendRuleFieldOption>
 * }
 * @phpstan-type WPSpendRule array{
 *   id: int,
 *   createdAt: string,
 *   updatedAt: string,
 *   status: WPSpendRuleField,
 *   title: WPSpendRuleField,
 *   type: WPSpendRuleField,
 *   startsAt: WPSpendRuleField,
 *   expiresAt: WPSpendRuleField,
 *   completed: mixed,
 *   creditCost: WPSpendRuleField,
 *   selectedReward: WPSpendRuleField,
 *   image: WPSpendRuleField,
 *   description: WPSpendRuleField,
 *   rewardTerms: WPSpendRuleField,
 *   leatRewardUuid: WPSpendRuleField,
 *   selectedCategories: WPSpendRuleField,
 *   limitUsageToXItems: WPSpendRuleField,
 *   label: WPSpendRuleField,
 *   selectedProducts: WPSpendRuleField,
 *   discountValue: WPSpendRuleField,
 *   discountType: WPSpendRuleField,
 *   minimumPurchaseAmount: WPSpendRuleField,
 *   offlineOnly: WPSpendRuleField,
 *   productImage: WPSpendRuleField,
 *   discountExpiryUnit: WPSpendRuleField,
 *   discountExpiryAmount: WPSpendRuleField,
 *   combinesWith: WPSpendRuleField,
 *   minimumQuantity: WPSpendRuleField,
 *   buttonText: WPSpendRuleField,
 *   giftcardValue: WPSpendRuleField,
 *   giftcardProgramUuid: WPSpendRuleField
 * }
 */
class WPSpendRuleFormatter {

	/**
	 * Formats a spend rule post for API response.
	 *
	 * Converts a WordPress post object into a structured array containing
	 * all spend rule settings and metadata.
	 *
	 * @param  \WP_Post $post The spend rule post object to format.
	 * @return WPSpendRule Formatted spend rule data.
	 */
	public function format( $post ) {
		$type = Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::TYPE, null );

		$spend_rule = array(
			'id'                    => (int) $post->ID,
			'createdAt'             => $post->post_date,
			'updatedAt'             => $post->post_modified,
			'status'                => array(
				'id'          => 'status',
				'label'       => __( 'Status', 'leat-crm' ),
				'default'     => 'publish',
				'value'       => $post->post_status,
				'options'     => array(
					'publish' => array( 'label' => __( 'Active', 'leat-crm' ) ),
					'draft'   => array( 'label' => __( 'Inactive', 'leat-crm' ) ),
				),
				'type'        => 'select',
				'description' => __( 'Set the status of the rule. Inactive rewards will not be displayed to users.', 'leat-crm' ),
			),
			'title'                 => array(
				'id'          => 'title',
				'label'       => __( 'Title', 'leat-crm' ),
				'default'     => null,
				'value'       => $post->post_title,
				'type'        => 'text',
				'description' => __( 'This is not displayed to the user and is only used for internal reference. You can manage this in the Leat dashboard.', 'leat-crm' ),
			),
			'type'                  => array(
				'id'          => 'type',
				'label'       => __( 'Type', 'leat-crm' ),
				'default'     => 'FREE_PRODUCT',
				'value'       => $type,
				'type'        => 'select',
				'options'     => array(
					'FREE_PRODUCT'               => array( 'label' => __( 'Free / Discounted Product', 'leat-crm' ) ),
					'ORDER_DISCOUNT'             => array( 'label' => __( 'Order Discount', 'leat-crm' ) ),
					'FREE_SHIPPING'              => array( 'label' => __( 'Free Shipping', 'leat-crm' ) ),
					'CATEGORY'                   => array( 'label' => __( 'Category Discount', 'leat-crm' ) ),
					GiftcardReward::STORE_CREDIT => array( 'label' => __( 'Store credit', 'leat-crm' ) ),
					GiftcardReward::GIFT_CARD    => array( 'label' => __( 'Gift card', 'leat-crm' ) ),
				),
				'description' => __( 'The type of reward.', 'leat-crm' ),
			),
			'startsAt'              => array(
				'id'          => 'starts_at',
				'label'       => __( 'Starts at', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::STARTS_AT, null ),
				'type'        => 'date',
				'description' => __( 'Optional date for when the rule should start.', 'leat-crm' ),
			),
			'expiresAt'             => array(
				'id'          => 'expires_at',
				'label'       => __( 'Expires at', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::EXPIRES_AT, null ),
				'type'        => 'date',
				'description' => __( 'Optional date for when the rule should expire.', 'leat-crm' ),
			),
			'completed'             => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::COMPLETED, null ),
			'creditCost'            => array(
				'id'          => 'credit_cost',
				'label'       => __( 'Points cost', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::CREDIT_COST, null ),
				'type'        => 'number',
				'description' => __( 'The amount of points it will cost to redeem the reward. This is managed in the Leat dashboard.', 'leat-crm' ),
			),
			'selectedReward'        => array(
				'id'          => 'selected_reward',
				'label'       => __( 'Selected reward', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::SELECTED_REWARD, null ),
				'type'        => 'text',
				'description' => __( 'The Leat reward this reward is linked to.', 'leat-crm' ),
			),
			'image'                 => array(
				'id'          => 'image',
				'label'       => __( 'Image', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::IMAGE, null ),
				'type'        => 'text',
				'description' => __( 'The image that is displayed for the reward.', 'leat-crm' ),
			),
			'description'           => array(
				'id'          => 'description',
				'label'       => __( 'Description', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::DESCRIPTION, null ),
				'type'        => 'translatable_text',
				'description' => $this->get_description_placeholder(),
			),
			'rewardTerms'           => array(
				'id'          => 'reward_terms',
				'label'       => __( 'Reward terms', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::REWARD_TERMS, null ),
				'type'        => 'translatable_text',
				'description' => __( 'Terms shown to customers when they view or redeem this reward.', 'leat-crm' ),
			),
			'leatRewardUuid'        => array(
				'id'          => 'leat_reward_uuid',
				'label'       => __( 'Leat Reward UUID', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::UUID, null ),
				'type'        => 'text',
				'description' => __( 'The UUID of the corresponding Leat reward.', 'leat-crm' ),
			),
			'selectedCategories'    => array(
				'id'          => 'selected_categories',
				'label'       => __( 'Selected category', 'leat-crm' ),
				'default'     => array(),
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::SELECTED_CATEGORIES, array() ),
				'type'        => 'categories_select',
				'description' => __( 'The category the customer can spend their points in.', 'leat-crm' ),
			),
			'limitUsageToXItems'    => array(
				'id'          => 'limit_usage_to_x_items',
				'label'       => __( 'Limit usage to X items', 'leat-crm' ),
				'default'     => 1,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::LIMIT_USAGE_TO_X_ITEMS, 0 ),
				'type'        => 'number',
				'description' => __( 'Limit the discount to a specific number of items. Set to 0 for unlimited. If you set it to 0 be aware that this will allow the customer to use the discount on all items in the cart.', 'leat-crm' ),
			),
			'label'                 => array(
				'id'          => 'label',
				'label'       => __( 'Label', 'leat-crm' ),
				'default'     => $this->get_default_label(),
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::LABEL ),
				'type'        => 'translatable_text',
				'description' => $this->get_label_description(),
			),
			'selectedProducts'      => array(
				'id'          => 'selected_products',
				'label'       => __( 'Selected products', 'leat-crm' ),
				'default'     => array(),
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::SELECTED_PRODUCTS, array() ),
				'type'        => 'products_select',
				'description' => __( 'The products that are selected for the reward. If you select a variable product, the discount will be applied to all variations of that product, however if you select variations, the discount will only be applied to the selected variations.', 'leat-crm' ),
			),
			'discountValue'         => array(
				'id'          => 'discount_value',
				'label'       => __( 'Discount value', 'leat-crm' ),
				'default'     => 10,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::DISCOUNT_VALUE, null ),
				'type'        => 'number',
				'description' => __( 'The value of the discount.', 'leat-crm' ),
			),
			'discountType'          => array(
				'id'          => 'discount_type',
				'label'       => __( 'Discount type', 'leat-crm' ),
				'default'     => 'percentage',
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::DISCOUNT_TYPE, 'percentage' ),
				'type'        => 'select',
				'options'     => array(
					'percentage' => array( 'label' => __( 'Percentage', 'leat-crm' ) ),
					'fixed'      => array( 'label' => __( 'Fixed amount', 'leat-crm' ) ),
				),
				'description' => __( 'The type of discount.', 'leat-crm' ),
			),
			'minimumPurchaseAmount' => array(
				'id'          => 'minimum_purchase_amount',
				'label'       => __( 'Minimum purchase amount', 'leat-crm' ),
				'default'     => 0,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::MINIMUM_PURCHASE_AMOUNT, 0 ),
				'type'        => 'number',
				'description' => __( 'The minimum purchase amount required to redeem the reward.', 'leat-crm' ),
			),
			'offlineOnly'           => array(
				'id'          => 'offline_only',
				'label'       => __( 'Claimable on location only', 'leat-crm' ),
				'default'     => 'off',
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::OFFLINE_ONLY, 'off' ),
				'type'        => 'switch',
				'description' => __( 'When enabled, this reward can only be claimed at a physical location and will not show a claim button in the online dashboard.', 'leat-crm' ),
			),
			'productImage'          => array(
				'id'          => 'product_image',
				'label'       => __( 'Product image', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->resolve_product_image_url(
					$type,
					Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::SELECTED_PRODUCTS, array() )
				),
				'type'        => 'text',
				'description' => __( 'Photo of the first selected product. Only resolved for Free / Discounted Product rules; used as a fallback when no reward image is set.', 'leat-crm' ),
			),
			'discountExpiryUnit'    => array(
				'id'          => 'discount_expiry_unit',
				'label'       => __( 'Discount expiration', 'leat-crm' ),
				'default'     => RewardCouponOptions::EXPIRY_NEVER,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::DISCOUNT_EXPIRY_UNIT, RewardCouponOptions::EXPIRY_NEVER ),
				'type'        => 'select',
				'options'     => array(
					RewardCouponOptions::EXPIRY_NEVER  => array( 'label' => __( 'Never expires', 'leat-crm' ) ),
					RewardCouponOptions::EXPIRY_DAYS   => array( 'label' => __( 'Days after redemption', 'leat-crm' ) ),
					RewardCouponOptions::EXPIRY_MONTHS => array( 'label' => __( 'Months after redemption', 'leat-crm' ) ),
					RewardCouponOptions::EXPIRY_YEARS  => array( 'label' => __( 'Years after redemption', 'leat-crm' ) ),
				),
				'description' => __( 'How long the coupon a customer gets for this reward stays valid after they redeem it.', 'leat-crm' ),
			),
			'discountExpiryAmount'  => array(
				'id'          => 'discount_expiry_amount',
				'label'       => __( 'Expires after', 'leat-crm' ),
				'default'     => 1,
				'value'       => (int) Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::DISCOUNT_EXPIRY_AMOUNT, 1 ),
				'type'        => 'number',
				'description' => __( 'The number of days, months or years after redemption that the coupon expires.', 'leat-crm' ),
			),
			'combinesWith'          => array(
				'id'          => 'combines_with',
				'label'       => __( 'Combinations', 'leat-crm' ),
				'default'     => array(),
				'value'       => RewardCouponOptions::normalize_combines_with(
					Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::COMBINES_WITH, array() ),
					is_string( $type ) ? $type : null
				),
				'type'        => 'checkboxes',
				'options'     => array(
					RewardCouponOptions::CLASS_PRODUCT  => array( 'label' => __( 'Product discounts', 'leat-crm' ) ),
					RewardCouponOptions::CLASS_ORDER    => array( 'label' => __( 'Order discounts', 'leat-crm' ) ),
					RewardCouponOptions::CLASS_SHIPPING => array( 'label' => __( 'Shipping discounts', 'leat-crm' ) ),
				),
				'description' => __( 'The other discounts this reward\'s coupon can be combined with. With none checked, the coupon can only be used on its own.', 'leat-crm' ),
			),
			'minimumQuantity'       => array(
				'id'          => 'minimum_quantity',
				'label'       => __( 'Minimum quantity of items', 'leat-crm' ),
				'default'     => 0,
				'value'       => (int) Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::MINIMUM_QUANTITY, 0 ),
				'type'        => 'number',
				'description' => __( 'The number of items the cart must hold to use the coupon. Set to 0 for no minimum.', 'leat-crm' ),
			),
			'buttonText'            => array(
				'id'          => 'button_text',
				'label'       => __( 'Button text', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::BUTTON_TEXT, null ),
				'type'        => 'translatable_text',
				'description' => __( 'The text on this reward\'s redeem button. Leave empty to use the button text set in the block.', 'leat-crm' ),
			),
			// Store credit and gift card rewards.
			'giftcardValue'         => array(
				'id'          => 'giftcard_value',
				'label'       => __( 'Value', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::GIFTCARD_VALUE, null ),
				'type'        => 'number',
				'description' => __( 'The value of the gift card the customer gets, in the store currency.', 'leat-crm' ),
			),
			'giftcardProgramUuid'   => array(
				'id'          => 'giftcard_program_uuid',
				'label'       => __( 'Gift card program', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPSpendRuleMetaKeys::GIFTCARD_PROGRAM_UUID, null ),
				'type'        => 'giftcard_program_select',
				'description' => __( 'The Leat gift card program the card is issued from. Customers pay with it in the gift card field at checkout.', 'leat-crm' ),
			),
		);

		return $spend_rule;
	}

	/**
	 * Resolve the first selected product's image URL for FREE_PRODUCT rules.
	 *
	 * Returns a high-resolution square thumbnail URL of the first selected
	 * product, or null if the rule isn't a free-product rule, no products
	 * are selected, or the product / image cannot be resolved. Draft, pending,
	 * and private products are intentionally excluded to avoid leaking
	 * unpublished imagery through the public REST endpoint.
	 *
	 * @param string|null $type             Rule type.
	 * @param array       $selected_products List of selected product IDs (as strings).
	 * @return string|null
	 */
	private function resolve_product_image_url( $type, $selected_products ) {
		if ( 'FREE_PRODUCT' !== $type ) {
			return null;
		}
		if ( empty( $selected_products ) || ! is_array( $selected_products ) ) {
			return null;
		}
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$product_id = (int) reset( $selected_products );
		if ( $product_id <= 0 ) {
			return null;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return null;
		}

		// Don't surface draft/pending/private product imagery via the public
		// /leat/v1/spend-rules endpoint.
		if ( 'publish' !== $product->get_status() ) {
			return null;
		}

		$image_id = $product->get_image_id();
		if ( ! $image_id ) {
			return null;
		}

		// `woocommerce_thumbnail` is WooCommerce's configurable catalog
		// thumbnail (square, hard-cropped, defaults to 600x600). Higher
		// quality and square by design — preferred over WP's `medium` which
		// is proportional and capped at 300px in either dimension.
		$image_url = wp_get_attachment_image_url( (int) $image_id, 'woocommerce_thumbnail' );
		return $image_url ? $image_url : null;
	}

	/**
	 * Gets the description text for spend rule labels.
	 *
	 * @return string The formatted description text with placeholder information.
	 */
	private function get_label_description() {
		$placeholders = '{{ credits }}, {{ credits_currency }}, {{ discount }}';

		/* translators: %s: List of available placeholders that can be used in the label text. */
		return sprintf( __( "The text that's shown to the customer in the account and widgets. You can use the following placeholders: %s", 'leat-crm' ), $placeholders );
	}

	/**
	 * Gets the default label template for a spend rule type.
	 *
	 * @return array Default label configuration.
	 */
	private function get_default_label() {
		return array(
			'default' => 'Unlock {{ discount }} for {{ credits }} {{ credits_currency }}',
		);
	}

	/**
	 * Gets the description text for spend rule descriptions.
	 *
	 * @return string The formatted description text with placeholder information.
	 */
	private function get_description_placeholder() {
		$placeholders = '{{ credits }}, {{ credits_currency }}, {{ discount }}';

		/* translators: %s: List of available placeholders that can be used in the description text. */
		return sprintf( __( 'Add a description of the reward. Available placeholders: %s', 'leat-crm' ), $placeholders );
	}
}
