<?php
/**
 * Tiers endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for tier operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/tiers - Get all tiers
 *
 * @since 0.1.0
 */
class TiersEndpoint {

	/**
	 * Leat tier repository instance.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private $leat_tier_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Initializes a new instance of the TiersEndpoint class.
	 *
	 * @param Logger                      $logger The logger instance.
	 * @param LeatTierRepositoryInterface $leat_tier_repository The Leat tier repository instance.
	 */
	public function __construct(
		Logger $logger,
		LeatTierRepositoryInterface $leat_tier_repository
	) {
		$this->logger               = $logger;
		$this->leat_tier_repository = $leat_tier_repository;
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
		// GET: Get all tiers.
		register_rest_route(
			'leat/v1',
			'/tiers',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_tiers' ),
				'permission_callback' => array( Middleware::class, 'is_logged_in' ),
			)
		);
	}

	/**
	 * Get all tiers.
	 *
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If tiers retrieval fails.
	 */
	public function get_tiers() {
		try {
			$tiers = $this->leat_tier_repository->list();

			if ( null === $tiers ) {
				throw new RouteException(
					'get_tiers_failed',
					esc_html__( 'Failed to retrieve tiers', 'leat-crm' ),
					500
				);
			}

			$response_data = array(
				'tiers' => $tiers,
			);

			return new WP_REST_Response( $response_data );
		} catch ( RouteException $e ) {
			$this->logger->error( 'Failed to get tiers: ' . $e->getMessage() );

			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array( 'status' => $e->getCode() )
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get tiers: ' . $e->getMessage() );

			return new WP_Error(
				'get_tiers_failed',
				esc_html__( 'Failed to get tiers', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}
}
