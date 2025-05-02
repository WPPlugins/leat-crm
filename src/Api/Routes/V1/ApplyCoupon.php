<?php

namespace Leat\Api\Routes\V1;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Leat\Api\Routes\V1\AbstractRoute;

/**
 * CartApplyCoupon class.
 */
class ApplyCoupon extends AbstractRoute
{
    /**
     * The route identifier.
     *
     * @var string
     */
    const IDENTIFIER = 'apply-coupon';

    /**
     * The schema item identifier.
     *
     * @var string
     */
    const SCHEMA_TYPE = 'apply-coupon';

    /**
     * Get the path of this REST route.
     *
     * @return string
     */
    public function get_path()
    {
        return '/apply-coupon';
    }

    /**
     * Get method arguments for this REST route.
     *
     * @return array An array of endpoints.
     */
    public function get_args()
    {
        return [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'get_response'],
                'permission_callback' => '__return_true',
                'args'                => [
                    'code' => [
                        'description' => __('Unique identifier for the coupon within the cart.', 'woocommerce'),
                        'type'        => 'string',
                    ]
                ],
            ],
            'schema'      => [$this->schema, 'get_public_item_schema']
        ];
    }

    /**
     * Handle the request and return a valid response for this endpoint.
     *
     * @throws RouteException On error.
     * @param \WP_REST_Request $request Request object.
     * @return \WP_REST_Response
     */
    protected function get_route_post_response(\WP_REST_Request $request)
    {
        if (! wc_coupons_enabled()) {
            throw new RouteException('woocommerce_rest_cart_coupon_disabled', esc_html__('Coupons are disabled.', 'woocommerce'), 404);
        }

        $coupon_code = wc_format_coupon_code(wp_unslash($request['couponCode']));

        try {
            $coupon_obj = new \WC_Coupon($coupon_code);

            $cart = WC()->cart;

            // If the coupon has any products associated with it, we'll add those to the cart
            $product_ids = $coupon_obj->get_product_ids();
            if (!empty($product_ids)) {
                foreach ($product_ids as $product_id) {
                    $found_in_cart = false;

                    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
                        // Check against product ID and variation ID if applicable
                        if ($cart_item['product_id'] === $product_id || ($cart_item['variation_id'] && $cart_item['variation_id'] === $product_id)) {
                            $found_in_cart = true;
                            break;
                        }
                    }

                    if ($found_in_cart) {
                        continue;
                    }

                    $product = wc_get_product($product_id);

                    if (!$product) {
                        continue;
                    }

                    // Skip variable parent products, only add simple or variations.
                    if ($product->is_type('variable')) {
                        continue;
                    }

                    // Prepare data for adding to cart.
                    $add_to_cart_data = [
                        'id'       => $product_id,
                        'quantity' => 1,
                    ];

                    // This handles both simple products and variations if $product_id is a variation ID.
                    $this->cart_controller->add_to_cart($add_to_cart_data);
                }
            }

            $this->cart_controller->apply_coupon($coupon_code);
        } catch (\WC_REST_Exception $e) {
            throw new RouteException($e->getErrorCode(), $e->getMessage(), $e->getCode()); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        } catch (\Exception $e) { // Catch potential stock exceptions from add_to_cart
            throw new RouteException('leat_rest_add_to_cart_error', $e->getMessage(), 500);
        }

        return rest_ensure_response($this->schema->get_item_response($this->cart_controller->get_cart_for_response()));
    }
}
