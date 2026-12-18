<?php
/**
 * Onboarding endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\GiftcardAmountCalculator;
use Leat\Application\Services\GiftcardProductType;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Blocks\Patterns\CompleteDashboard;
use Leat\Infrastructure\WooCommerce\GiftcardProduct;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use Leat\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for onboarding operations.
 *
 * Routes:
 * - POST /wp-json/leat/v1/onboarding/create-loyalty-page - Create a loyalty dashboard page
 * - GET /wp-json/leat/v1/onboarding/giftcard-programs - Get all gift card programs
 * - POST /wp-json/leat/v1/onboarding/create-giftcard-product - Create a gift card product
 *
 * @since 0.1.0
 */
class OnboardingEndpoint {

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Leat giftcard repository instance.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $giftcard_repository;

	/**
	 * CompleteDashboard pattern instance.
	 *
	 * @var CompleteDashboard
	 */
	private $complete_dashboard;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Initializes a new instance of the OnboardingEndpoint class.
	 *
	 * @param Settings                        $settings The settings instance.
	 * @param LeatGiftcardRepositoryInterface $giftcard_repository The Leat giftcard repository instance.
	 * @param CompleteDashboard               $complete_dashboard The CompleteDashboard pattern instance.
	 * @param Logger                          $logger The logger instance.
	 */
	public function __construct(
		Settings $settings,
		LeatGiftcardRepositoryInterface $giftcard_repository,
		CompleteDashboard $complete_dashboard,
		Logger $logger
	) {
		$this->settings            = $settings;
		$this->giftcard_repository = $giftcard_repository;
		$this->complete_dashboard  = $complete_dashboard;
		$this->logger              = $logger;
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
		// POST: Create loyalty page.
		register_rest_route(
			'leat/v1',
			'/onboarding/create-loyalty-page',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'create_loyalty_page' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
			)
		);

		// GET: Get giftcard programs.
		register_rest_route(
			'leat/v1',
			'/onboarding/giftcard-programs',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_giftcard_programs' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
			)
		);

		// POST: Create giftcard product.
		register_rest_route(
			'leat/v1',
			'/onboarding/create-giftcard-product',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'create_giftcard_product' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'type'         => array(
						'description'       => __( 'Product type: simple, variable, or nyp.', 'leat-crm' ),
						'type'              => 'string',
						'enum'              => array( 'simple', 'variable', 'nyp' ),
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'prices'       => array(
						'description' => __( 'Array of price values.', 'leat-crm' ),
						'type'        => 'array',
						'required'    => true,
						'items'       => array(
							'type' => 'number',
						),
					),
					'program_uuid' => array(
						'description'       => __( 'The gift card program UUID.', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'min_price'    => array(
						'description' => __( 'Minimum price for NYP products.', 'leat-crm' ),
						'type'        => 'number',
						'required'    => false,
					),
					'max_price'    => array(
						'description' => __( 'Maximum price for NYP products.', 'leat-crm' ),
						'type'        => 'number',
						'required'    => false,
					),
					'step'         => array(
						'description' => __( 'Price step increment for NYP products.', 'leat-crm' ),
						'type'        => 'number',
						'required'    => false,
					),
				),
			)
		);
	}

	/**
	 * Create a loyalty dashboard page with the CompleteDashboard pattern.
	 *
	 * Idempotent: if dashboard_page_id is already set and the page exists,
	 * returns the existing page info without creating a new one.
	 *
	 * @throws RouteException Never escapes: caught and returned as a WP_Error.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_loyalty_page() {
		try {
			// Check if a dashboard page already exists.
			$existing_page_id = $this->settings->get_setting_value_by_id( 'dashboard_page_id' );

			if ( $existing_page_id ) {
				$existing_page = get_post( (int) $existing_page_id );

				if ( $existing_page && 'publish' === $existing_page->post_status ) {
					return new WP_REST_Response(
						array(
							'page_id'  => (int) $existing_page_id,
							'edit_url' => get_edit_post_link( (int) $existing_page_id, 'raw' ),
							'view_url' => get_permalink( (int) $existing_page_id ),
						)
					);
				}
			}

			// Create the page with the CompleteDashboard pattern content.
			$page_id = wp_insert_post(
				array(
					'post_title'   => __( 'Loyalty Dashboard', 'leat-crm' ),
					'post_content' => $this->complete_dashboard->get_pattern_content(),
					'post_status'  => 'publish',
					'post_type'    => 'page',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				throw new RouteException(
					'create_loyalty_page_failed',
					esc_html__( 'Failed to create loyalty dashboard page.', 'leat-crm' ),
					500
				);
			}

			// Update the dashboard_page_id setting.
			$setting = $this->settings->get_setting_by_id( 'dashboard_page_id' );

			if ( $setting ) {
				$setting['value'] = (string) $page_id;
				$this->settings->update_settings( array( 'dashboard_page_id' => $setting ) );
			}

			return new WP_REST_Response(
				array(
					'page_id'  => $page_id,
					'edit_url' => get_edit_post_link( $page_id, 'raw' ),
					'view_url' => get_permalink( $page_id ),
				)
			);
		} catch ( RouteException $e ) {
			$this->logger->error( 'Failed to create loyalty page: ' . $e->getMessage() );

			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) {
			$error_message = $e->getMessage();
			$this->logger->error( 'Failed to create loyalty page: ' . $error_message );

			$user_message = esc_html__( 'Failed to create loyalty dashboard page', 'leat-crm' );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				$user_message .= ': ' . esc_html( $error_message );
			}

			return new WP_Error(
				'create_loyalty_page_failed',
				$user_message,
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get all gift card programs from Leat.
	 *
	 * @throws RouteException Never escapes: caught and returned as a WP_Error.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_giftcard_programs() {
		try {
			$programs = $this->giftcard_repository->list_giftcard_programs();

			if ( null === $programs ) {
				throw new RouteException(
					'get_giftcard_programs_failed',
					esc_html__( 'Failed to retrieve gift card programs. Check error logs for details.', 'leat-crm' ),
					500
				);
			}

			return new WP_REST_Response( $programs );
		} catch ( RouteException $e ) {
			$this->logger->error( 'Failed to get giftcard programs: ' . $e->getMessage() );

			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) {
			$error_message = $e->getMessage();
			$this->logger->error( 'Failed to get giftcard programs: ' . $error_message );

			$user_message = esc_html__( 'Failed to get gift card programs', 'leat-crm' );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				$user_message .= ': ' . esc_html( $error_message );
			}

			return new WP_Error(
				'get_giftcard_programs_failed',
				esc_html( $user_message ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Create a gift card WooCommerce product.
	 *
	 * @param WP_REST_Request $request The request object.
	 * @throws RouteException Never escapes: caught and returned as a WP_Error.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_giftcard_product( WP_REST_Request $request ) {
		try {
			$type         = $request->get_param( 'type' );
			$prices       = $request->get_param( 'prices' );
			$program_uuid = $request->get_param( 'program_uuid' );
			$min_price    = $request->get_param( 'min_price' );
			$max_price    = $request->get_param( 'max_price' );
			$step         = $request->get_param( 'step' );

			if ( ! class_exists( 'WC_Product' ) ) {
				throw new RouteException(
					'woocommerce_not_active',
					esc_html__( 'WooCommerce is required to create gift card products.', 'leat-crm' ),
					400
				);
			}

			$cents = static fn( $price ): int => GiftcardAmountCalculator::to_cents( (float) $price );

			switch ( $type ) {
				case 'simple':
					$amounts = GiftcardAmounts::fixed( $cents( $prices[0] ?? 0 ) );
					break;

				case 'nyp':
					if ( null === $min_price || '' === $min_price || null === $max_price || '' === $max_price ) {
						throw new RouteException(
							'invalid_giftcard_amounts',
							esc_html__( 'Enter both a minimum and a maximum price.', 'leat-crm' ),
							400
						);
					}
					// The wizard sells a closed range; an open one is set up on the product itself.
					if ( $cents( $min_price ) <= 0 || $cents( $max_price ) < $cents( $min_price ) ) {
						throw new RouteException(
							'invalid_giftcard_amounts',
							esc_html__( 'The minimum price must be above 0 and the maximum price at least the minimum.', 'leat-crm' ),
							400
						);
					}
					$amounts = GiftcardAmounts::custom(
						$cents( $min_price ),
						$cents( $max_price ),
						null !== $step ? max( 1, $cents( $step ) ) : 1
					);
					break;

				case 'variable':
					$amounts = GiftcardAmounts::presets( array_map( $cents, (array) $prices ) );
					break;

				default:
					throw new RouteException(
						'invalid_product_type',
						esc_html__( 'Invalid product type. Must be simple, variable, or nyp.', 'leat-crm' ),
						400
					);
			}

			// A product with amounts it can't sell would look created but never be buyable.
			if ( null !== $amounts->problem() ) {
				throw new RouteException(
					'invalid_giftcard_amounts',
					'nyp' === $type
						? esc_html__( 'The minimum price must be above 0 and the maximum price at least the minimum.', 'leat-crm' )
						: esc_html__( 'Every price must be above 0.', 'leat-crm' ),
					400
				);
			}

			$product_id = $this->create_leat_giftcard_product( $amounts, (string) $program_uuid );

			if ( ! $product_id ) {
				throw new RouteException(
					'create_giftcard_product_failed',
					esc_html__( 'Failed to create gift card product.', 'leat-crm' ),
					500
				);
			}

			return new WP_REST_Response(
				array(
					'product_id' => $product_id,
					'edit_url'   => get_edit_post_link( $product_id, 'raw' ),
					'view_url'   => get_permalink( $product_id ),
				)
			);
		} catch ( RouteException $e ) {
			$this->logger->error( 'Failed to create giftcard product: ' . $e->getMessage() );

			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) {
			$error_message = $e->getMessage();
			$this->logger->error( 'Failed to create giftcard product: ' . $error_message );

			$user_message = esc_html__( 'Failed to create gift card product', 'leat-crm' );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				$user_message .= ': ' . esc_html( $error_message );
			}

			return new WP_Error(
				'create_giftcard_product_failed',
				$user_message,
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Create a Leat gift card product.
	 *
	 * @param  GiftcardAmounts $amounts      The amounts on sale.
	 * @param  string          $program_uuid The gift card program UUID.
	 * @return int The product ID (0 on failure).
	 */
	private function create_leat_giftcard_product( GiftcardAmounts $amounts, string $program_uuid ): int {
		$product = new GiftcardProduct();
		$product->set_name( __( 'Gift Card', 'leat-crm' ) );
		$product->update_meta_data( '_leat_giftcard_program_uuid', $program_uuid );
		GiftcardProductType::apply_amounts( $product, $amounts );

		return (int) $product->save();
	}
}
