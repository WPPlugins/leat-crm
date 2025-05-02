<?php

namespace Leat\Api\Schemas\V1;

use Leat\Api\Schemas\V1\AbstractSchema;

/**
 * CartCouponSchema class.
 */
class ApplyCouponSchema extends AbstractSchema
{
    /**
     * The schema item name.
     *
     * @var string
     */
    protected $title = 'apply-coupon';

    /**
     * The schema item identifier.
     *
     * @var string
     */
    const IDENTIFIER = 'apply-coupon';

    /**
     * Cart schema properties.
     *
     * @return array
     */
    public function get_properties()
    {
        return [
            'code'          => [
                'description' => __('The coupon\'s unique code.', 'woocommerce'),
                'type'        => 'string',
                'context'     => ['view', 'edit'],
                'arg_options' => [
                    'sanitize_callback' => 'wc_format_coupon_code',
                    'validate_callback' => [$this, 'coupon_exists'],
                ],
            ],
            'discount_type' => [
                'description' => __('The discount type for the coupon (e.g. percentage or fixed amount)', 'woocommerce'),
                'type'        => 'string',
                'context'     => ['view', 'edit'],
                'arg_options' => [
                    'validate_callback' => [$this, 'coupon_exists'],
                ],
            ],
            'totals'        => [
                'description' => __('Total amounts provided using the smallest unit of the currency.', 'woocommerce'),
                'type'        => 'object',
                'context'     => ['view', 'edit'],
                'readonly'    => true,
                'properties'  => array_merge(
                    $this->get_store_currency_properties(),
                    [
                        'total_discount'     => [
                            'description' => __('Total discount applied by this coupon.', 'woocommerce'),
                            'type'        => 'string',
                            'context'     => ['view', 'edit'],
                            'readonly'    => true,
                        ],
                        'total_discount_tax' => [
                            'description' => __('Total tax removed due to discount applied by this coupon.', 'woocommerce'),
                            'type'        => 'string',
                            'context'     => ['view', 'edit'],
                            'readonly'    => true,
                        ],
                    ]
                ),
            ],
        ];
    }

    /**
     * Check given coupon exists.
     *
     * @param string $coupon_code Coupon code.
     * @return bool
     */
    public function coupon_exists($coupon_code)
    {
        $coupon = new \WC_Coupon($coupon_code);

        return (bool) $coupon->get_id() || $coupon->get_virtual();
    }
}
