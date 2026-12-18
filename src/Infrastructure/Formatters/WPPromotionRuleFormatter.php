<?php
/**
 * Formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Utils\Post;
use Leat\Infrastructure\Constants\WPPromotionRuleMetaKeys;

/**
 * WPPromotionRuleFormatter class.
 *
 * Shape derived from plugin code (WordPress CPT settings), not a Leat API response.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type WPPromotionRuleFieldOption array{label: string}
 * @phpstan-type WPPromotionRuleField array{
 *   id: string,
 *   label: string,
 *   default: mixed,
 *   value: mixed,
 *   type: string,
 *   description: string,
 *   options?: array<string, WPPromotionRuleFieldOption>,
 *   optional?: bool
 * }
 * @phpstan-type WPPromotionRuleMinimalField array{
 *   id: string,
 *   label: string,
 *   default: mixed,
 *   value: mixed
 * }
 * @phpstan-type WPPromotionRule array{
 *   id: int,
 *   createdAt: string,
 *   updatedAt: string,
 *   status: WPPromotionRuleField,
 *   label: WPPromotionRuleField,
 *   title: WPPromotionRuleField,
 *   leatPromotionUuid: WPPromotionRuleField,
 *   image: WPPromotionRuleField,
 *   selectedProducts: WPPromotionRuleField,
 *   discountValue: WPPromotionRuleField,
 *   discountType: WPPromotionRuleField,
 *   minimumPurchaseAmount: WPPromotionRuleField,
 *   voucherLimit: WPPromotionRuleField,
 *   individualUse: WPPromotionRuleField,
 *   limitPerContact: WPPromotionRuleField,
 *   expirationDuration: WPPromotionRuleField,
 *   redemptionsPerVoucher: WPPromotionRuleMinimalField
 * }
 */
class WPPromotionRuleFormatter {

	/**
	 * Formats a promotion rule post for API response.
	 *
	 * Converts a WordPress post object into a structured array containing
	 * all promotion rule settings and metadata.
	 *
	 * @param  \WP_Post $post The promotion rule post object.
	 * @return WPPromotionRule Formatted promotion rule data.
	 */
	public function format( $post ) {
		$promotion_rule = array(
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
				'description' => __( 'Set the status of the rule. Inactive promotion rules will not be displayed to users.', 'leat-crm' ),
			),
			'label'                 => array(
				'id'          => 'label',
				'label'       => __( 'Label', 'leat-crm' ),
				'default'     => ( function () {
					return array(
						'default' => 'Unlock {{ discount }} for {{ credits }} {{ credits_currency }}',
					);
				} )(),
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::LABEL ),
				'type'        => 'translatable_text',
				'description' => ( function () {
					$placeholders = '{{ credits }}, {{ credits_currency }}, {{ discount }}';

					return sprintf(
						/* translators: %s: List of available placeholders that can be used in the promotion label text */
						__( "The text that's shown to the customer in the account and widgets. You can use the following placeholders: %s", 'leat-crm' ),
						$placeholders
					);
				} )(),
			),
			'title'                 => array(
				'id'          => 'title',
				'label'       => __( 'Title', 'leat-crm' ),
				'default'     => null,
				'value'       => $post->post_title,
				'type'        => 'text',
				'description' => __( 'This is not displayed to the user and is only used for internal reference. You can manage this in the Leat dashboard.', 'leat-crm' ),
			),
			'leatPromotionUuid'     => array(
				'id'          => 'leat_promotion_uuid',
				'label'       => __( 'Leat Promotion UUID', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::UUID, null ),
				'type'        => 'text',
				'description' => __( 'The UUID of the corresponding Leat promotion.', 'leat-crm' ),
			),
			'image'                 => array(
				'id'          => 'image',
				'label'       => __( 'Image', 'leat-crm' ),
				'default'     => null,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::IMAGE, null ),
				'type'        => 'text',
				'description' => __( 'The image that is displayed for the promotion rule.', 'leat-crm' ),
			),
			'selectedProducts'      => array(
				'id'          => 'selected_products',
				'label'       => __( 'Selected products', 'leat-crm' ),
				'optional'    => true,
				'default'     => array(),
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::SELECTED_PRODUCTS, array() ),
				'type'        => 'products_select',
				'description' => __( 'The products that are selected for the promotion rule.', 'leat-crm' ),
			),
			'discountValue'         => array(
				'id'          => 'discount_value',
				'label'       => __( 'Discount value', 'leat-crm' ),
				'default'     => 10,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::DISCOUNT_VALUE, null ),
				'type'        => 'number',
				'description' => __( 'The value of the discount.', 'leat-crm' ),
			),
			'discountType'          => array(
				'id'          => 'discount_type',
				'label'       => __( 'Discount type', 'leat-crm' ),
				'default'     => 'percentage',
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::DISCOUNT_TYPE, 'percentage' ),
				'type'        => 'select',
				'options'     => array(
					'percentage'    => array( 'label' => __( 'Percentage', 'leat-crm' ) ),
					'fixed'         => array( 'label' => __( 'Fixed amount', 'leat-crm' ) ),
					'free_shipping' => array( 'label' => __( 'Free shipping', 'leat-crm' ) ),
				),
				'description' => __( 'The type of discount.', 'leat-crm' ),
			),
			'minimumPurchaseAmount' => array(
				'id'          => 'minimum_purchase_amount',
				'label'       => __( 'Minimum purchase amount', 'leat-crm' ),
				'default'     => 0,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::MINIMUM_PURCHASE_AMOUNT, 0 ),
				'type'        => 'number',
				'description' => __( 'The minimum purchase amount required to redeem the promotion.', 'leat-crm' ),
			),
			'voucherLimit'          => array(
				'id'          => 'voucher_limit',
				'label'       => __( 'Voucher limit', 'leat-crm' ),
				'default'     => 0,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::VOUCHER_LIMIT, 0 ),
				'type'        => 'number',
				'description' => __( 'The maximum number of vouchers that can be issued for this promotion. 0 means unlimited.', 'leat-crm' ),
			),
			'individualUse'         => array(
				'id'          => 'individual_use',
				'label'       => __( 'Individual Use', 'leat-crm' ),
				'default'     => 'off',
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::INDIVIDUAL_USE, 'off' ),
				'type'        => 'switch',
				'description' => __( 'Check this box if the coupon cannot be used in conjunction with other coupons.', 'leat-crm' ),
			),
			'limitPerContact'       => array(
				'id'          => 'limit_per_contact',
				'label'       => __( 'Limit Per Contact', 'leat-crm' ),
				'default'     => 0,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::LIMIT_PER_CONTACT, 1 ),
				'type'        => 'number',
				'description' => __( 'The maximum number of times a single contact can use this promotion. 0 means unlimited.', 'leat-crm' ),
			),
			'expirationDuration'    => array(
				'id'          => 'expiration_duration',
				'label'       => __( 'Expiration Duration', 'leat-crm' ),
				'default'     => 0,
				'value'       => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::EXPIRATION_DURATION, 0 ),
				'type'        => 'number',
				'description' => __( 'The number of days after which the promotion expires. 0 means no expiration.', 'leat-crm' ),
			),
			'redemptionsPerVoucher' => array(
				'id'      => 'redemptions_per_voucher',
				'label'   => __( 'Redemptions Per Voucher', 'leat-crm' ),
				'default' => 0,
				'value'   => Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::REDEMPTIONS_PER_VOUCHER, 0 ),
			),
		);

		return $promotion_rule;
	}
}
