<?php
/**
 * Apply coupon endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Automattic\WooCommerce\StoreApi\Utilities\CartController;
use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\SchemaController;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Leat\Application\Services\GiftcardRewardIssuer;
use Leat\Domain\Interfaces\WPPromotionRuleRepositoryInterface;
use Leat\Domain\Interfaces\WPSpendRuleRepositoryInterface;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Services\SpendRuleCartItemResolver;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for coupon application operations.
 *
 * Routes:
 * - POST /wp-json/leat/v1/apply-coupon - Apply a coupon to the cart.
 *   Args: `couponCode` (required), `productId` (optional — which of the
 *   coupon's restricted products to add when there's a choice).
 * - GET /wp-json/leat/v1/coupons - Get coupons by user ID
 *
 * @since 0.1.0
 */
class CouponsEndpoint {

	/**
	 * Cart item data key marking a line added by a reward coupon, holding the
	 * coupon code. Lets a later apply with a different product choice remove
	 * only the line this endpoint added — never one the customer added.
	 */
	public const REWARD_CART_ITEM_KEY = 'leat_reward_coupon';

	/**
	 * Cart controller instance.
	 *
	 * @var CartController
	 */
	private $cart_controller;

	/**
	 * Spend rule repository instance.
	 *
	 * @var WPSpendRuleRepositoryInterface
	 */
	private $spend_rule_repository;

	/**
	 * Promotion rule repository instance.
	 *
	 * @var WPPromotionRuleRepositoryInterface
	 */
	private $promotion_rule_repository;

	/**
	 * Cart schema
	 *
	 * @var CartSchema
	 */
	private $cart_schema;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Spend rule cart item resolver instance.
	 *
	 * @var SpendRuleCartItemResolver
	 */
	private $cart_item_resolver;

	/**
	 * Lists the customer's store credit and gift card rewards.
	 *
	 * @var GiftcardRewardIssuer
	 */
	private $giftcard_reward_issuer;

	/**
	 * Initializes a new instance of the ApplyCouponEndpoint class.
	 *
	 * @param Logger                             $logger The logger instance.
	 * @param WPSpendRuleRepositoryInterface     $spend_rule_repository The spend rule repository instance.
	 * @param WPPromotionRuleRepositoryInterface $promotion_rule_repository The promotion rule repository instance.
	 * @param SpendRuleCartItemResolver          $cart_item_resolver The spend rule cart item resolver instance.
	 * @param GiftcardRewardIssuer               $giftcard_reward_issuer Lists the customer's store credit and gift card rewards.
	 */
	public function __construct(
		Logger $logger,
		WPSpendRuleRepositoryInterface $spend_rule_repository,
		WPPromotionRuleRepositoryInterface $promotion_rule_repository,
		SpendRuleCartItemResolver $cart_item_resolver,
		GiftcardRewardIssuer $giftcard_reward_issuer
	) {
		$this->logger                    = $logger;
		$this->spend_rule_repository     = $spend_rule_repository;
		$this->promotion_rule_repository = $promotion_rule_repository;
		$this->cart_item_resolver        = $cart_item_resolver;
		$this->giftcard_reward_issuer    = $giftcard_reward_issuer;

		$schema_controller = StoreApi::container()->get( SchemaController::class );
		$this->cart_schema = $schema_controller->get( CartSchema::IDENTIFIER );
	}

	/**
	 * Bootstraps the REST route registration.
	 *
	 * @since 0.1.0
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes(): void {
		// POST: Apply coupon to cart.
		register_rest_route(
			'leat/v1',
			'/apply-coupon',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'apply_coupon' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'couponCode'     => array(
						'description'       => esc_html__( 'The coupon code to apply', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $param ) {
							return ! empty( trim( $param ) );
						},
					),
					'productId'      => array(
						'description'       => esc_html__( 'Which of the coupon\'s restricted products to add to the cart, when there is a choice.', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
					),
					'replaceCoupons' => array(
						'description' => esc_html__( 'Remove the coupons already in the cart before applying this one.', 'leat-crm' ),
						'type'        => 'boolean',
						'required'    => false,
						'default'     => false,
					),
				),
			)
		);

		// GET: Get coupons by user ID.
		register_rest_route(
			'leat/v1',
			'/coupons',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_coupons' ),
				'permission_callback' => function ( $request ) {
					$user_id = $request->get_param( 'userId' );
					// If no userId provided, allow request (will use current user in callback).
					if ( ! $user_id ) {
						$result = Middleware::is_logged_in();
						if ( true === $result ) {
							return true;
						}
						return false;
					}
					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					'userId' => array(
						'type'              => 'integer',
						'required'          => false,
						'validate_callback' => function ( $param ) {
							// Allow null/empty for optional parameter.
							if ( empty( $param ) ) {
								return true;
							}
							return is_numeric( $param ) && $param > 0;
						},
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * This is a custom endpoint to apply a coupon to the cart along with the products associated with it.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 * @throws \Exception Rethrown once the cart is restored; handled internally and converted to WP_Error.
	 */
	public function apply_coupon( WP_REST_Request $request ) {
		try {
			if ( ! wc_coupons_enabled() ) {
				throw new RouteException( 'woocommerce_rest_cart_coupon_disabled', esc_html__( 'Coupons are disabled.', 'leat-crm' ), 404 );
			}

			$coupon_code = wc_format_coupon_code( wp_unslash( $request['couponCode'] ) );

			// Initialize cart controller if not already done.
			if ( ! $this->cart_controller ) {
				$this->cart_controller = new CartController();
			}

			$this->cart_controller->load_cart();

			// Everything below changes the cart in steps. When a step fails, the cart
			// goes back to how it was, so a refused coupon never leaves its reward
			// product behind at full price and a failed swap removes nothing.
			$cart_snapshot = $this->snapshot_cart( WC()->cart );

			try {
				return $this->apply_coupon_to_cart( $request, $coupon_code );
			} catch ( \Exception $e ) {
				$this->restore_cart( WC()->cart, $cart_snapshot );
				throw $e;
			}
		} catch ( RouteException $e ) {
			$error_message = html_entity_decode( $e->getMessage(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			return new WP_Error(
				$e->get_error_code(),
				$error_message,
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \WC_REST_Exception $e ) {
			// Decode HTML entities from WooCommerce error messages.
			$error_message = html_entity_decode( $e->getMessage(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			return new WP_Error(
				$e->getErrorCode(),
				$error_message,
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) { // Catch potential stock exceptions from add_to_cart.
			$this->logger->error( 'Failed to apply coupon: ' . $e->getMessage() );

			// Provide more specific error message based on the exception type.
			$error_message = html_entity_decode( $e->getMessage(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( strpos( $error_message, 'cart' ) !== false || strpos( $error_message, 'Cart' ) !== false ) {
				$error_message = 'Unable to initialize cart. Please refresh the page and try again.';
			}

			return new WP_Error(
				'leat_rest_add_to_cart_error',
				$error_message,
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Apply the coupon, and add the product its reward is for, to the loaded cart.
	 *
	 * @param WP_REST_Request $request     The REST request object.
	 * @param string          $coupon_code Formatted coupon code.
	 * @return WP_REST_Response
	 * @throws RouteException When the coupon or its product can't be applied.
	 */
	private function apply_coupon_to_cart( WP_REST_Request $request, string $coupon_code ) {
		$coupon_obj = new \WC_Coupon( $coupon_code );
		$cart       = WC()->cart;

		// "Use this discount instead": the coupons already applied make way in this same
		// request, so a swap that fails below leaves them where they were.
		if ( rest_sanitize_boolean( $request->get_param( 'replaceCoupons' ) ) ) {
			foreach ( $cart->get_applied_coupons() as $applied_code ) {
				if ( wc_strtolower( $applied_code ) !== wc_strtolower( $coupon_code ) ) {
					$cart->remove_coupon( $applied_code );
				}
			}
		}

		// Product-restricted coupons need a qualifying cart line. Reward
		// coupons can expose several choices, but only the customer's selected
		// product may be added and discounted.
		$product_ids = $coupon_obj->get_product_ids();

		if ( ! empty( $product_ids ) ) {
			$product_ids          = array_map( 'intval', $product_ids );
			$requested_product_id = (int) $request->get_param( 'productId' );
			$selected_choice      = null;

			if ( $requested_product_id ) {
				$selected_choice = $this->resolve_coupon_product_choice( $coupon_obj, $requested_product_id );

				if ( null === $selected_choice ) {
					throw new RouteException(
						'leat_rest_product_unavailable',
						esc_html__( 'The selected product is not eligible for this coupon or is currently unavailable.', 'leat-crm' ),
						400
					);
				}

				$this->assert_reward_coupon_owner( $coupon_obj );
			} elseif ( ! $this->cart_contains_qualifying_product( $cart->get_cart(), $product_ids ) ) {
				$choices         = $this->cart_item_resolver->resolve_choices_from_product_ids( $product_ids );
				$selected_choice = $choices[0] ?? null;
			}

			if ( $selected_choice ) {
				$this->remove_stale_reward_products( $cart, $coupon_code, (int) $selected_choice['id'] );
			}

			if ( $selected_choice && ! $this->cart_contains_product( $cart->get_cart(), (int) $selected_choice['id'] ) ) {
				$add_to_cart_data = array(
					'id'       => (int) $selected_choice['id'],
					'quantity' => (int) $selected_choice['quantity'],
				);

				if ( isset( $selected_choice['variation'] ) ) {
					$add_to_cart_data['variation'] = $selected_choice['variation'];
				}

				$this->add_reward_product_to_cart( $add_to_cart_data, $coupon_code );
			}

			if ( $requested_product_id ) {
				$this->persist_reward_product_choice( $coupon_obj, (int) $selected_choice['id'] );
			} else {
				$this->normalize_reward_coupon_limit( $coupon_obj );
			}
		}

		// Re-applying an already-applied coupon (e.g. after switching the
		// reward product choice) is a no-op, not an error; recalculate so
		// the discount follows any cart lines changed above.
		if ( $cart->has_discount( $coupon_code ) ) {
			$cart->calculate_totals();
		} else {
			$this->cart_controller->apply_coupon( $coupon_code );
		}

		$response = rest_ensure_response( $this->cart_schema->get_item_response( $this->cart_controller->get_cart_for_response() ) );

		// Send updated Store API nonce in response headers for frontend to consume.
		// This ensures subsequent Store API requests use the fresh nonce.
		if ( class_exists( '\Automattic\WooCommerce\StoreApi\Utilities\NonceManager' ) ) {
			$nonce_manager = \Automattic\WooCommerce\StoreApi\Utilities\NonceManager::instance();
			$response->header( 'Nonce', $nonce_manager->get_nonce() );
			$response->header( 'Nonce-Timestamp', (string) time() );
		}

		return $response;
	}

	/**
	 * What the cart holds before apply_coupon() changes it.
	 *
	 * @param \WC_Cart $cart The cart.
	 * @return array{contents: array, removed: array, coupons: array, notices: array}
	 */
	private function snapshot_cart( $cart ): array {
		return array(
			'contents' => $cart->get_cart_contents(),
			'removed'  => $cart->get_removed_cart_contents(),
			'coupons'  => $cart->get_applied_coupons(),
			'notices'  => function_exists( 'wc_get_notices' ) ? wc_get_notices() : array(),
		);
	}

	/**
	 * Put the cart back as snapshot_cart() found it, and save it to the session.
	 *
	 * @param \WC_Cart $cart     The cart.
	 * @param array    $snapshot What snapshot_cart() returned.
	 * @return void
	 */
	private function restore_cart( $cart, array $snapshot ): void {
		$cart->set_cart_contents( $snapshot['contents'] );
		$cart->set_removed_cart_contents( $snapshot['removed'] );
		$cart->set_applied_coupons( $snapshot['coupons'] );
		// Recalculating also writes the cart to the session.
		$cart->calculate_totals();

		if ( function_exists( 'wc_set_notices' ) ) {
			wc_set_notices( $snapshot['notices'] );
		}
	}

	/**
	 * Resolve a requested product against the coupon's issuance-time snapshot.
	 *
	 * The active coupon product IDs may be narrowed after a customer chooses an
	 * item. The immutable eligible-products metadata preserves every original
	 * choice without allowing later spend-rule edits to change coupon value.
	 *
	 * @param \WC_Coupon $coupon_obj Coupon being applied.
	 * @param int        $product_id Resolved product or variation ID.
	 * @return array{id:int,quantity:int,variation?:array,name:string,image:?string}|null
	 */
	private function resolve_coupon_product_choice( $coupon_obj, int $product_id ) {
		foreach ( $this->resolve_coupon_product_choices( $coupon_obj ) as $choice ) {
			if ( (int) $choice['id'] === $product_id ) {
				return $choice;
			}
		}

		return null;
	}

	/**
	 * Resolve every currently addable choice from a coupon's eligibility snapshot.
	 *
	 * Coupons created before the snapshot metadata existed retain their original
	 * product_ids, so those IDs are the safe backwards-compatible fallback.
	 *
	 * @param \WC_Coupon $coupon_obj Coupon being inspected.
	 * @return array<int, array{id:int,quantity:int,variation?:array,name:string,image:?string}>
	 */
	private function resolve_coupon_product_choices( $coupon_obj ): array {
		$spend_rule_id = (int) $coupon_obj->get_meta( WCCoupons::SPEND_RULE_ID, true );

		if ( ! $spend_rule_id ) {
			return array();
		}

		$eligible_product_ids = $coupon_obj->get_meta( WCCoupons::ELIGIBLE_PRODUCT_IDS, true );

		if ( ! is_array( $eligible_product_ids ) || empty( $eligible_product_ids ) ) {
			$eligible_product_ids = $coupon_obj->get_product_ids();
		}

		$eligible_product_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'intval', (array) $eligible_product_ids ),
					static function ( $product_id ) {
						return $product_id > 0;
					}
				)
			)
		);

		return $this->cart_item_resolver->resolve_choices_from_product_ids( $eligible_product_ids );
	}

	/**
	 * Add a reward product to the cart, tagged with the coupon that caused it.
	 *
	 * The tag keeps the freebie on its own cart line (it never merges with a
	 * line the customer added themselves) and is what allows a later product
	 * switch to remove exactly this line.
	 *
	 * @param array  $add_to_cart_data Store API add-to-cart payload.
	 * @param string $coupon_code      Formatted coupon code.
	 */
	private function add_reward_product_to_cart( array $add_to_cart_data, string $coupon_code ): void {
		$mark_reward_item = static function ( $cart_item_data ) use ( $coupon_code ) {
			$cart_item_data[ self::REWARD_CART_ITEM_KEY ] = $coupon_code;

			return $cart_item_data;
		};

		add_filter( 'woocommerce_add_cart_item_data', $mark_reward_item );

		try {
			$this->cart_controller->add_to_cart( $add_to_cart_data );
		} finally {
			remove_filter( 'woocommerce_add_cart_item_data', $mark_reward_item );
		}
	}

	/**
	 * Remove reward lines this coupon added for a previously selected product.
	 *
	 * When a customer switches their product choice, the line added for the
	 * old choice would otherwise stay in the cart at full price. Only lines
	 * carrying this coupon's reward tag are touched, so products the customer
	 * added on their own are never removed.
	 *
	 * @param \WC_Cart $cart                Cart instance.
	 * @param string   $coupon_code         Formatted coupon code.
	 * @param int      $selected_product_id Newly selected product or variation ID.
	 */
	private function remove_stale_reward_products( $cart, string $coupon_code, int $selected_product_id ): void {
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( ! isset( $cart_item[ self::REWARD_CART_ITEM_KEY ] ) || $cart_item[ self::REWARD_CART_ITEM_KEY ] !== $coupon_code ) {
				continue;
			}

			$product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
			$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

			if ( $product_id === $selected_product_id || $variation_id === $selected_product_id ) {
				continue;
			}

			$cart->remove_cart_item( $cart_item_key );
		}
	}

	/**
	 * Persist the authoritative choice for an owned Leat spend-rule coupon.
	 *
	 * @param \WC_Coupon $coupon_obj Coupon being applied.
	 * @param int        $product_id Selected product or variation ID.
	 * @throws RouteException When the current user does not own the reward coupon.
	 */
	private function persist_reward_product_choice( $coupon_obj, int $product_id ): void {
		$this->assert_reward_coupon_owner( $coupon_obj );

		$coupon_obj->set_product_ids( array( $product_id ) );
		$coupon_obj->set_limit_usage_to_x_items( 1 );
		$coupon_obj->update_meta_data( WCCoupons::SELECTED_PRODUCT_ID, (string) $product_id );
		$coupon_obj->save();
	}

	/**
	 * Normalize a previously issued spend-rule coupon to the one-item cap.
	 *
	 * @param \WC_Coupon $coupon_obj Coupon being applied.
	 */
	private function normalize_reward_coupon_limit( $coupon_obj ): void {
		$spend_rule_id = (int) $coupon_obj->get_meta( WCCoupons::SPEND_RULE_ID, true );

		if ( ! $spend_rule_id || 1 === (int) $coupon_obj->get_limit_usage_to_x_items() ) {
			return;
		}

		$coupon_obj->set_limit_usage_to_x_items( 1 );
		$coupon_obj->save();
	}

	/**
	 * Ensure the current user owns a spend-rule reward coupon.
	 *
	 * @param \WC_Coupon $coupon_obj Coupon being applied.
	 * @throws RouteException When the current user does not own the reward coupon.
	 */
	private function assert_reward_coupon_owner( $coupon_obj ): void {
		$owner_id        = (int) $coupon_obj->get_meta( '_leat_user_id', true );
		$current_user_id = get_current_user_id();

		if ( ! $owner_id || ! $current_user_id || $owner_id !== (int) $current_user_id ) {
			throw new RouteException(
				'leat_rest_coupon_product_forbidden',
				esc_html__( 'You cannot select a product for this reward coupon.', 'leat-crm' ),
				403
			);
		}
	}

	/**
	 * Whether a cart already contains one of a coupon's qualifying products.
	 *
	 * @param array $cart_items  WooCommerce cart items.
	 * @param int[] $product_ids Coupon product restrictions.
	 * @return bool
	 */
	private function cart_contains_qualifying_product( array $cart_items, array $product_ids ): bool {
		foreach ( $cart_items as $cart_item ) {
			$product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
			$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

			if ( in_array( $product_id, $product_ids, true ) || ( $variation_id && in_array( $variation_id, $product_ids, true ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a cart already contains the selected product or variation.
	 *
	 * @param array $cart_items WooCommerce cart items.
	 * @param int   $product_id Selected product or variation ID.
	 * @return bool
	 */
	private function cart_contains_product( array $cart_items, int $product_id ): bool {
		foreach ( $cart_items as $cart_item ) {
			$cart_product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
			$cart_variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

			if ( $cart_product_id === $product_id || $cart_variation_id === $product_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The coupon's expiry date as an ISO 8601 string, or null when it never expires.
	 *
	 * Reward coupons carry the expiry set on their spend rule;
	 * the storefront shows it next to the code.
	 *
	 * @param \WC_Coupon $coupon The coupon.
	 * @return string|null
	 */
	public static function format_coupon_expiry( $coupon ): ?string {
		$expires = $coupon->get_date_expires();

		return $expires instanceof \DateTimeInterface ? $expires->format( DATE_ATOM ) : null;
	}

	/**
	 * The store credit and gift card rewards the customer redeemed that still hold value.
	 *
	 * Each card carries the spend rule it was redeemed for, when that still exists, for its label.
	 * A failure leaves the cards out rather than failing the coupon list.
	 *
	 * @param int $user_id The customer.
	 * @return array
	 */
	private function get_reward_giftcards( int $user_id ): array {
		try {
			$cards = $this->giftcard_reward_issuer->get_customer_cards( $user_id );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Could not load the customer\'s reward gift cards: ' . $e->getMessage() );

			return array();
		}

		foreach ( $cards as &$card ) {
			$card['rule'] = $card['spend_rule_id'] ? $this->spend_rule_repository->get_by_id( $card['spend_rule_id'] ) : null;
		}
		unset( $card );

		return $cards;
	}

	/**
	 * Gets coupons by user ID from both spend rules and promotion rules repositories.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 */
	public function get_coupons( WP_REST_Request $request ) {
		try {
			$user_id = $request->get_param( 'userId' );

			if ( ! $user_id ) {
				$user_id = get_current_user_id();
			}

			if ( ! $user_id ) {
				throw new RouteException( 'no_user_id', 'User ID is required', 400 );
			}

			$spend_rules_coupons     = $this->spend_rule_repository->get_coupons_by_user_id( $user_id );
			$promotion_rules_coupons = $this->promotion_rule_repository->get_coupons_by_user_id( $user_id );

			// Resolve cart choices from each coupon's issuance-time eligibility
			// snapshot. This keeps already-issued rewards stable when an admin
			// later edits the underlying spend rule.
			foreach ( $spend_rules_coupons as &$spend_rule_coupon ) {
				$coupon_obj = new \WC_Coupon( $spend_rule_coupon['code'] );
				$choices    = $this->resolve_coupon_product_choices( $coupon_obj );
				$cart_item  = $choices[0] ?? null;

				if ( $cart_item ) {
					unset( $cart_item['name'], $cart_item['image'] );
				}

				$spend_rule_coupon['cart_item']         = $cart_item;
				$spend_rule_coupon['cart_item_choices'] = $choices;
				$spend_rule_coupon['expires_at']        = self::format_coupon_expiry( $coupon_obj );
			}
			unset( $spend_rule_coupon );

			$response_objects = array(
				'spend_rules_coupons'     => $spend_rules_coupons,
				'promotion_rules_coupons' => $promotion_rules_coupons,
				'reward_giftcards'        => $this->get_reward_giftcards( (int) $user_id ),
			);

			return new WP_REST_Response( $response_objects, 200 );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error getting coupons: ' . $th->getMessage() );
			return new WP_Error(
				'error_getting_coupons',
				'Error getting coupons',
				array( 'status' => 500 )
			);
		}
	}
}
