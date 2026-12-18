<?php
/**
 * Gift Card Session endpoint for WooCommerce Blocks integration.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\GiftcardManager;
use Leat\Application\Services\GiftcardTenderHold;
use Leat\Logger;
use Leat\Settings;
use Leat\Utils\TranslatedText;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides REST endpoints for gift card session management.
 *
 * Routes:
 * - POST /wp-json/leat/v1/giftcards/session/add - Add gift card to session.
 * - POST /wp-json/leat/v1/giftcards/session/remove - Remove gift card from session.
 * - GET /wp-json/leat/v1/giftcards/session - Get applied gift cards.
 *
 * @since 1.5.6
 */
class GiftcardSessionEndpoint {

	/**
	 * Gift card manager instance.
	 *
	 * @var GiftcardManager
	 */
	private $giftcard_manager;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Whether this request is placing a Store API (Blocks checkout) order.
	 *
	 * @var bool
	 */
	private $placing_store_api_order = false;

	/**
	 * Constructor.
	 *
	 * @param GiftcardManager $giftcard_manager The gift card manager instance.
	 * @param Logger          $logger The logger instance.
	 * @param Settings        $settings The settings instance.
	 */
	public function __construct(
		GiftcardManager $giftcard_manager,
		Logger $logger,
		Settings $settings
	) {
		$this->giftcard_manager = $giftcard_manager;
		$this->logger           = $logger;
		$this->settings         = $settings;
	}

	/**
	 * Initialize the endpoint.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		// Also register Store API extension data.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'update_order_from_request' ), 10, 2 );

		// Placing a Blocks order: apply the cards before WooCommerce decides whether it needs payment (#307).
		add_action( 'woocommerce_store_api_checkout_update_customer_from_request', array( $this, 'mark_store_api_order_placement' ), 10, 0 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'apply_gift_cards_to_placed_order' ), 10, 1 );
	}

	/**
	 * Remember that this request places a Store API order.
	 *
	 * WooCommerce fires this hook only from the checkout POST that places the order, before it
	 * creates or updates the order from the cart. Checkout page loads and field updates (which
	 * update the draft order too) never fire it, so their drafts are left alone.
	 *
	 * @return void
	 */
	public function mark_store_api_order_placement(): void {
		$this->placing_store_api_order = true;
	}

	/**
	 * Apply the session's gift cards to the order being placed, as soon as WooCommerce has built it from the cart.
	 *
	 * WooCommerce decides whether a Store API order needs a payment method (`$order->needs_payment()`
	 * in `update_order_from_request()`) before it fires `woocommerce_store_api_checkout_update_order_from_request`,
	 * where the cards used to be applied. A card that covers the whole order left the order at its
	 * full total for that check, so the order asked for a payment method the checkout had hidden
	 * ("No payment method provided"). Applying the cards here, when the order has just been
	 * built from the cart, makes that check see what the customer still has to pay: nothing when the
	 * cards cover the order, and the remaining amount otherwise. The card is still only debited later,
	 * once the order is placed (`woocommerce_store_api_checkout_order_processed`).
	 *
	 * @param \WC_Order $order The order being placed.
	 * @return void
	 */
	public function apply_gift_cards_to_placed_order( $order ): void {
		if ( ! $this->placing_store_api_order || ! is_object( $order ) ) {
			return;
		}

		// One order per placement: the Store API batch route runs several requests in one PHP
		// request, and a persistent runtime keeps this object, so the mark must not outlive it.
		$this->placing_store_api_order = false;

		// The same call the later hook makes; it reduces the total only while it still equals the
		// cart's total before cards, so the later call cannot subtract the cards a second time.
		$this->giftcard_manager->store_gift_card_info_in_order( $order );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		// Add gift card to session.
		register_rest_route(
			'leat/v1',
			'/giftcards/session/add',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_gift_card' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'code' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Remove gift card from session.
		register_rest_route(
			'leat/v1',
			'/giftcards/session/remove',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'remove_gift_card' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'code' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Get applied gift cards.
		register_rest_route(
			'leat/v1',
			'/giftcards/session',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_applied_gift_cards' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Check gift card balance (enhanced version).
		register_rest_route(
			'leat/v1',
			'/giftcards/check',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'check_balance' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'code' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Check permissions.
	 *
	 * @return bool
	 */
	public function check_permission(): bool {
		// Allow if nonce is valid or if it's a valid Store API request.
		$nonce_valid = isset( $_SERVER['HTTP_X_WP_NONCE'] ) ? wp_verify_nonce( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) ), 'wp_rest' ) : false;

		// Also check for logged in users.
		$is_logged_in = is_user_logged_in();

		// Check if this is a valid store API request.
		$store_api = $this->is_store_api_request();

		return $nonce_valid || $is_logged_in || $store_api;
	}

	/**
	 * Check if this is a Store API request.
	 *
	 * @return bool
	 */
	private function is_store_api_request(): bool {
		// Initialize session to check if it's available.
		$this->maybe_init_session();

		// Check if WooCommerce session exists (indicates a valid customer session).
		if ( ! WC()->session ) {
			return false;
		}

		// Additional Store API checks can be added here.
		return true;
	}

	/**
	 * Initialize WooCommerce session if not already initialized.
	 *
	 * @return void
	 */
	private function maybe_init_session(): void {
		if ( ! WC()->session ) {
			// Initialize session handler.
			WC()->session = new \WC_Session_Handler();
			WC()->session->init();
		}

		// Initialize customer if needed (required for coupon validation).
		if ( ! WC()->customer ) {
			WC()->customer = new \WC_Customer( get_current_user_id(), true );
		}

		// Initialize cart if needed.
		if ( ! WC()->cart ) {
			WC()->cart = new \WC_Cart();
		}
	}

	/**
	 * Add gift card to session.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function add_gift_card( WP_REST_Request $request ) {
		try {
			// Initialize session if needed.
			$this->maybe_init_session();

			$code = $request->get_param( 'code' );

			// Check if gift cards are enabled.
			$allow_acceptance = $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' );
			if ( 'off' === $allow_acceptance ) {
				return new WP_Error(
					'gift_cards_disabled',
					__( 'Gift cards are not currently accepted', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			// Validate the gift card.
			$validation = $this->giftcard_manager->check_gift_card_balance( $code );

			if ( is_wp_error( $validation ) ) {
				return $validation;
			}

			// Use reflection to access the private method (not ideal but maintains orchestration).
			$reflection = new \ReflectionClass( $this->giftcard_manager );
			$method     = $reflection->getMethod( 'add_gift_card_to_session_from_data' );
			$method->setAccessible( true );
			$result = $method->invoke( $this->giftcard_manager, $validation );

			if ( 'already_applied' === $result ) {
				return new WP_Error(
					'already_applied',
					TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_already_applied_message' ) ),
					array( 'status' => 400 )
				);
			} elseif ( 'no_remaining_balance' === $result ) {
				return new WP_Error(
					'no_remaining_balance',
					TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_exceeds_total_message' ) ),
					array( 'status' => 400 )
				);
			} elseif ( 'cart_already_covered' === $result ) {
				return new WP_Error(
					'cart_covered',
					__( 'Your cart is already fully covered by gift cards', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			// Trigger cart recalculation.
			if ( WC()->cart ) {
				WC()->cart->calculate_totals();
			}

			// Get updated session data.
			$applied_cards = WC()->session ? WC()->session->get( 'leat_gift_cards', array() ) : array();
			$last_card     = end( $applied_cards );

			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_success_message' ) ),
					'card'    => $this->format_gift_card( $last_card ),
					'totals'  => $this->get_cart_totals(),
				),
				200
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error adding gift card to session',
				array(
					'card_code' => $code,
					'error'     => $e->getMessage(),
				)
			);

			return new WP_Error(
				'add_failed',
				TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_unable_to_apply_message' ) ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Remove gift card from session.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function remove_gift_card( WP_REST_Request $request ) {
		try {
			// Initialize session if needed.
			$this->maybe_init_session();

			$code = $request->get_param( 'code' );

			// IMPORTANT: Preserve the original cart total from session.
			// Don't let the remove method clear it if this is the last card.
			$stored_original = WC()->session->get( 'leat_original_cart_total' );

			// Use reflection to access the private method.
			$reflection = new \ReflectionClass( $this->giftcard_manager );
			$method     = $reflection->getMethod( 'remove_gift_card_from_session' );
			$method->setAccessible( true );
			$method->invoke( $this->giftcard_manager, $code );

			// Restore the original total if it was cleared.
			// This prevents the "cart already covered" error when re-adding.
			if ( null !== $stored_original ) {
				WC()->session->set( 'leat_original_cart_total', $stored_original );
			}

			// Trigger cart recalculation.
			if ( WC()->cart ) {
				WC()->cart->calculate_totals();
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_removed_message' ) ),
					'totals'  => $this->get_cart_totals(),
				),
				200
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error removing gift card from session',
				array(
					'card_code' => $code,
					'error'     => $e->getMessage(),
				)
			);

			return new WP_Error(
				'remove_failed',
				__( 'Failed to remove gift card', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get applied gift cards.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response
	 */
	public function get_applied_gift_cards( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		// Initialize session if needed.
		$this->maybe_init_session();

		$applied_cards = WC()->session ? WC()->session->get( 'leat_gift_cards', array() ) : array();

		$formatted_cards = array_map( array( $this, 'format_gift_card' ), $applied_cards );

		return new WP_REST_Response(
			array(
				'success' => true,
				'cards'   => $formatted_cards,
				'totals'  => $this->get_cart_totals(),
			),
			200
		);
	}

	/**
	 * Check gift card balance.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function check_balance( WP_REST_Request $request ) {
		$code = $request->get_param( 'code' );

		$result = $this->giftcard_manager->check_gift_card_balance( $code );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response(
			array(
				'success'           => true,
				'balance'           => $result['balance'],
				'balance_formatted' => $result['balance_formatted'],
				'code'              => $result['code'],
				'uuid'              => $result['uuid'],
			),
			200
		);
	}

	/**
	 * Format gift card data for response.
	 *
	 * @param array $card The gift card data.
	 * @return array
	 */
	private function format_gift_card( $card ): array {
		if ( ! $card ) {
			return array();
		}

		// What the card pays now: the cart may have changed (e.g. a coupon) since it was added.
		$amount = $card['amount_used'] ?? $card['amount'] ?? 0;

		return array(
			'code'              => $card['code'] ?? '',
			'amount'            => $amount,
			'amount_formatted'  => wc_price( $amount / 100 ),
			'balance'           => $card['balance'] ?? 0,
			'balance_formatted' => wc_price( ( $card['balance'] ?? 0 ) / 100 ),
			'uuid'              => $card['uuid'] ?? '',
		);
	}

	/**
	 * Get cart totals.
	 *
	 * @return array
	 */
	private function get_cart_totals(): array {
		if ( ! WC()->cart ) {
			return array();
		}

		$cart = WC()->cart;

		return array(
			'subtotal'       => $cart->get_subtotal(),
			'total'          => $cart->get_total( '' ),
			'total_discount' => $cart->get_discount_total(),
			'total_tax'      => $cart->get_total_tax(),
			'total_shipping' => $cart->get_shipping_total(),
		);
	}

	/**
	 * Update order from Store API request.
	 *
	 * @param \WC_Order        $order The order being created.
	 * @param \WP_REST_Request $request The request object.
	 */
	public function update_order_from_request( $order, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		// The order-pay route (/checkout/{id}) marks a placement but never builds an order, so
		// update_order_meta never cleared the mark; this hook ends every placement.
		$this->placing_store_api_order = false;

		if ( $this->is_order_pay_request( $request ) ) {
			// Cards never taken off this order's total are dropped and this attempt stops, so the
			// customer sees the full total first (#312). Session cards are not added to such an
			// order again, or a refused classic order would be refused on every attempt.
			$this->giftcard_manager->drop_unrecorded_cards_for_store_api_order_pay( $order );
			if ( '' !== $order->get_meta( GiftcardTenderHold::META_DROPPED_ON_ORDER_PAY ) ) {
				return;
			}
		}

		// Store the gift card information on the order and reduce its total, exactly as the
		// classic checkout does. The reduction lives in one place on purpose: this hook used
		// to subtract the cards a second time, so Blocks orders were under-charged.
		$this->giftcard_manager->store_gift_card_info_in_order( $order );
	}

	/**
	 * Whether the request pays an existing order: the Store API's `/checkout/{id}` route.
	 *
	 * @param mixed $request The request.
	 * @return bool
	 */
	private function is_order_pay_request( $request ): bool {
		if ( ! is_object( $request ) || ! method_exists( $request, 'get_url_params' ) ) {
			return false;
		}
		$params = $request->get_url_params();

		return is_array( $params ) && ! empty( $params['id'] );
	}
}
