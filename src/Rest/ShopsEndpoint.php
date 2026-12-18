<?php
/**
 * Shops endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Domain\Interfaces\LeatShopRepositoryInterface;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for shop operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/shops - Get all shops
 * - GET /wp-json/leat/v1/shops/{id} - Get a specific shop by ID
 *
 * @since 0.1.0
 */
class ShopsEndpoint {

	/**
	 * Leat shop repository instance.
	 *
	 * @var LeatShopRepositoryInterface
	 */
	private $leat_shop_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Initializes a new instance of the ShopsEndpoint class.
	 *
	 * @param Logger                      $logger The logger instance.
	 * @param LeatShopRepositoryInterface $leat_shop_repository The Leat shop repository instance.
	 */
	public function __construct(
		Logger $logger,
		LeatShopRepositoryInterface $leat_shop_repository
	) {
		$this->logger               = $logger;
		$this->leat_shop_repository = $leat_shop_repository;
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
		// GET: Get all shops.
		register_rest_route(
			'leat/v1',
			'/shops',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_shops' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
			)
		);
	}

	/**
	 * Get all shops.
	 *
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If shops retrieval fails.
	 */
	public function get_shops() {
		try {
			$shops = $this->leat_shop_repository->list();

			if ( null === $shops ) {
				throw new RouteException(
					'get_shops_failed',
					esc_html__( 'Failed to retrieve shops. Check error logs for details.', 'leat-crm' ),
					500
				);
			}

			return new WP_REST_Response( $shops );
		} catch ( RouteException $e ) {
			$this->logger->error( 'Failed to get shops: ' . $e->getMessage() );

			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) {
			$error_message = $e->getMessage();
			$this->logger->error( 'Failed to get shops: ' . $error_message );

			// Include the actual error message in non-production environments or for debugging.
			$user_message = esc_html__( 'Failed to get shops', 'leat-crm' );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				$user_message .= ': ' . esc_html( $error_message );
			}

			return new WP_Error(
				'get_shops_failed',
				esc_html( $user_message ),
				array( 'status' => 500 )
			);
		}
	}
}
