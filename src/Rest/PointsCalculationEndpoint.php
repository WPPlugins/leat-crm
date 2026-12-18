<?php
/**
 * Points Calculation endpoint for WooCommerce Blocks integration.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Infrastructure\Repositories\LeatCreditReceptionRepository;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Logger;
use Leat\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides REST endpoints for calculating points from cart totals.
 *
 * Routes:
 * - POST /wp-json/leat/v1/points/calculate - Calculate points for cart.
 *
 * @since 1.5.7
 */
class PointsCalculationEndpoint {

	/**
	 * Transient prefix for a calculated credit count.
	 */
	private const CREDITS_CACHE_PREFIX = 'leat_pts_ep_';

	/**
	 * How long a calculated credit count stays cached, in seconds.
	 */
	private const CREDITS_CACHE_TTL = 300;

	/**
	 * Transient set after a failed credit calculation, shared with the cart extension. While it
	 * is present, no further calls are made.
	 */
	private const CREDITS_COOLDOWN_KEY = 'leat_pts_cooldown';

	/**
	 * How long to skip credit calculation after a failure, in seconds.
	 */
	private const CREDITS_COOLDOWN_TTL = 300;

	/**
	 * Request timeout for the credit calculation, in seconds. These routes are open to
	 * visitors, so a slow Leat API must not hold a PHP worker for the client default.
	 */
	private const CREDITS_TIMEOUT = 3;

	/**
	 * Credit reception repository instance.
	 *
	 * @var LeatCreditReceptionRepository
	 */
	private $credit_reception_repository;

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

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
	 * Store-wide loyalty exclusions.
	 *
	 * @var LoyaltyExclusions
	 */
	private $exclusions;

	/**
	 * Constructor.
	 *
	 * @param LeatCreditReceptionRepository $credit_reception_repository The credit reception repository.
	 * @param LeatContactRepository         $leat_contact_repository The contact repository.
	 * @param Logger                        $logger The logger instance.
	 * @param Settings                      $settings The settings instance.
	 * @param LoyaltyExclusions|null        $exclusions Store-wide loyalty exclusions; built from the settings when omitted.
	 */
	public function __construct(
		LeatCreditReceptionRepository $credit_reception_repository,
		LeatContactRepository $leat_contact_repository,
		Logger $logger,
		Settings $settings,
		?LoyaltyExclusions $exclusions = null
	) {
		$this->credit_reception_repository = $credit_reception_repository;
		$this->leat_contact_repository     = $leat_contact_repository;
		$this->logger                      = $logger;
		$this->settings                    = $settings;
		$this->exclusions                  = $exclusions ?? new LoyaltyExclusions( $settings );
	}

	/**
	 * Initialize the endpoint.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		// Calculate points for cart total.
		register_rest_route(
			'leat/v1',
			'/points/calculate',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'calculate_points' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'cart_total' => array(
						'required'          => true,
						'type'              => 'number',
						'sanitize_callback' => 'floatval',
					),
				),
			)
		);

		// Calculate points for a specific product.
		register_rest_route(
			'leat/v1',
			'/points/calculate-product',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'calculate_product_points' ),
				'permission_callback' => '__return_true', // Allow public access.
				'args'                => array(
					'product_id'   => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'variation_id' => array(
						'required'          => false,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'quantity'     => array(
						'required'          => false,
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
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
	 * Only an already-initialised WooCommerce session counts. Creating one here would make the
	 * check true for every caller.
	 *
	 * @return bool
	 */
	private function is_store_api_request(): bool {
		return (bool) WC()->session;
	}

	/**
	 * Calculate credits with the same cache, short timeout and failure cooldown as the cart
	 * extension, so open requests do not each cost a slow upstream call.
	 *
	 * @param float       $unit_value   The value to calculate credits for.
	 * @param string|null $contact_uuid The contact UUID, if known.
	 * @param string|null $unit_name    The unit name.
	 * @return int|false The credits, or false when unavailable.
	 */
	private function calculate_credits_throttled( float $unit_value, ?string $contact_uuid, ?string $unit_name ) {
		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid || false !== get_transient( self::CREDITS_COOLDOWN_KEY ) ) {
			return false;
		}

		$cache_key = self::CREDITS_CACHE_PREFIX . md5(
			$shop_uuid . '_' . $unit_name . '_' . number_format( $unit_value, 2, '.', '' ) . '_' . ( $contact_uuid ?? 'guest' )
		);

		$cached_credits = get_transient( $cache_key );
		if ( false !== $cached_credits ) {
			return (int) $cached_credits;
		}

		$credits = $this->credit_reception_repository->calculate_credits( $unit_value, $contact_uuid, $unit_name, self::CREDITS_TIMEOUT );

		if ( false === $credits ) {
			set_transient( self::CREDITS_COOLDOWN_KEY, 1, self::CREDITS_COOLDOWN_TTL );

			return false;
		}

		set_transient( $cache_key, (int) $credits, self::CREDITS_CACHE_TTL );

		return $credits;
	}

	/**
	 * Whether the caller may see this product's price.
	 *
	 * @param \WC_Product $product The product or variation.
	 * @return bool
	 */
	private function is_product_readable( $product ): bool {
		if ( current_user_can( 'edit_post', $product->get_id() ) ) {
			return true;
		}

		if ( 'publish' !== $product->get_status() ) {
			return false;
		}

		// A variation is only as public as its parent.
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );

			return $parent && 'publish' === $parent->get_status();
		}

		return true;
	}

	/**
	 * Calculate points for cart total.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function calculate_points( WP_REST_Request $request ) {
		try {
			// Get cart total from request (in cents from the JS).
			$cart_total_string = $request->get_param( 'cart_total' );

			// The cart total comes as a string like "5000" (representing cents).
			// Convert to float in the main currency unit.
			$cart_total = floatval( $cart_total_string ) / 100;

			// Get current user.
			$user_id = get_current_user_id();

			// A customer whose role is excluded earns nothing on orders. The total comes
			// from the browser, so excluded products cannot be taken out of it here; the
			// cart's own estimate (the Store API `leat` extension) does that.
			if ( $this->exclusions->is_user_excluded( (int) $user_id ) ) {
				return new WP_REST_Response(
					array(
						'success' => true,
						'points'  => 0,
					),
					200
				);
			}

			// Get contact UUID if user is logged in.
			$contact_uuid = null;
			if ( $user_id ) {
				$contact = $this->leat_contact_repository->get_by_wp_id( $user_id, false );
				if ( $contact && isset( $contact['uuid'] ) ) {
					$contact_uuid = $contact['uuid'];
				}
			}

			// Calculate credits using the credit reception repository.
			$credits = $this->calculate_credits_throttled( $cart_total, $contact_uuid, 'order_total' );

			// If calculation failed, return 0 points.
			if ( false === $credits ) {
				$this->logger->warning(
					'Failed to calculate points for cart',
					array(
						'cart_total'   => $cart_total,
						'contact_uuid' => $contact_uuid,
					)
				);

				return new WP_REST_Response(
					array(
						'success' => true,
						'points'  => 0,
					),
					200
				);
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'points'  => $credits,
				),
				200
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error calculating points',
				array(
					'error' => $e->getMessage(),
				)
			);

			return new WP_Error(
				'calculation_failed',
				__( 'Failed to calculate points', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Calculate points for a product.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function calculate_product_points( WP_REST_Request $request ) {
		try {
			$product_id   = $request->get_param( 'product_id' );
			$variation_id = $request->get_param( 'variation_id' );
			$quantity     = $request->get_param( 'quantity' ) ?? 1;

			// Get the product.
			$product = $variation_id ? wc_get_product( $variation_id ) : wc_get_product( $product_id );

			if ( ! $product || ! $this->is_product_readable( $product ) ) {
				return new WP_Error(
					'product_not_found',
					__( 'Product not found', 'leat-crm' ),
					array( 'status' => 404 )
				);
			}

			// Get product price.
			$price = $this->exclusions->earning_price( $product );

			// Excluded from earning on orders (the product, or the customer's role): it earns nothing.
			if ( $this->exclusions->is_wc_product_excluded( $product ) || $this->exclusions->is_user_excluded( get_current_user_id() ) ) {
				$price = 0;
			}

			if ( empty( $price ) || $price <= 0 ) {
				return new WP_REST_Response(
					array(
						'success' => true,
						'points'  => 0,
					),
					200
				);
			}

			// Calculate total for quantity.
			$total = $price * $quantity;

			// Get current user.
			$user_id = get_current_user_id();

			// Get contact UUID if user is logged in.
			$contact_uuid = null;
			if ( $user_id ) {
				$contact = $this->leat_contact_repository->get_by_wp_id( $user_id, false );
				if ( $contact && isset( $contact['uuid'] ) ) {
					$contact_uuid = $contact['uuid'];
				}
			}

			// Calculate credits.
			$credits = $this->calculate_credits_throttled( (float) $total, $contact_uuid, null );

			// If calculation failed, return 0 points.
			if ( false === $credits ) {
				return new WP_REST_Response(
					array(
						'success' => true,
						'points'  => 0,
					),
					200
				);
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'points'  => $credits,
					'price'   => $price,
					'total'   => $total,
				),
				200
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error calculating product points',
				array(
					'error'      => $e->getMessage(),
					'product_id' => $request->get_param( 'product_id' ),
				)
			);

			return new WP_Error(
				'calculation_failed',
				__( 'Failed to calculate product points', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}
}
