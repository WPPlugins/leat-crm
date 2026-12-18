<?php
/**
 * Sync endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Api\ApiException;
use Leat\Application\Services\Syncing\VouchersSync;
use Leat\Application\Services\Syncing\RewardsSync;
use Leat\Application\Services\Syncing\PromotionsSync;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Infrastructure\Services\WebhookManager;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for sync operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/sync - Get sync status for all services
 * - POST /wp-json/leat/v1/sync - Start sync operations
 *
 * @since 0.1.0
 */
class SyncEndpoint {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Vouchers sync instance.
	 *
	 * @var VouchersSync
	 */
	private $vouchers_sync;

	/**
	 * Rewards sync instance.
	 *
	 * @var RewardsSync
	 */
	private $rewards_sync;

	/**
	 * Promotions sync instance.
	 *
	 * @var PromotionsSync
	 */
	private $promotions_sync;

	/**
	 * Webhook manager instance.
	 *
	 * @var WebhookManager
	 */
	private $webhook_manager;

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection_status;

	/**
	 * Initializes a new instance of the SyncEndpoint class.
	 *
	 * @param Logger           $logger            The logger instance.
	 * @param VouchersSync     $vouchers_sync     The vouchers sync instance.
	 * @param RewardsSync      $rewards_sync      The rewards sync instance.
	 * @param PromotionsSync   $promotions_sync   The promotions sync instance.
	 * @param WebhookManager   $webhook_manager   The webhook manager instance.
	 * @param ConnectionStatus $connection_status The connection status service.
	 */
	public function __construct(
		Logger $logger,
		VouchersSync $vouchers_sync,
		RewardsSync $rewards_sync,
		PromotionsSync $promotions_sync,
		WebhookManager $webhook_manager,
		ConnectionStatus $connection_status
	) {
		$this->logger            = $logger;
		$this->vouchers_sync     = $vouchers_sync;
		$this->rewards_sync      = $rewards_sync;
		$this->promotions_sync   = $promotions_sync;
		$this->webhook_manager   = $webhook_manager;
		$this->connection_status = $connection_status;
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
		// GET: Get sync status for all services.
		register_rest_route(
			'leat/v1',
			'/admin/sync',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_sync_status' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'service' => array(
						'description'       => esc_html__( 'Specific service to get status for', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'enum'              => array( 'vouchers', 'rewards', 'promotions', 'webhooks' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST: Start sync operations.
		register_rest_route(
			'leat/v1',
			'/admin/sync',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'start_sync' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'service' => array(
						'description'       => esc_html__( 'Service to sync', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'enum'              => array( 'vouchers', 'rewards', 'promotions', 'webhooks' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'action'  => array(
						'description'       => esc_html__( 'Action to perform (for webhooks)', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'enum'              => array( 'sync', 'cleanup_duplicates' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Get sync status for all services or a specific service.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_sync_status( WP_REST_Request $request ) {
		try {
			$this->require_connection();

			$service = $request->get_param( 'service' );

			if ( $service ) {
				// Return status for specific service.
				$status = $this->get_service_status( $service );
				return new WP_REST_Response( $status );
			}

			// Return status for all services.
			$response_data = array(
				'vouchers'   => $this->get_service_status( 'vouchers' ),
				'rewards'    => $this->get_service_status( 'rewards' ),
				'promotions' => $this->get_service_status( 'promotions' ),
				'webhooks'   => $this->get_service_status( 'webhooks' ),
			);

			return new WP_REST_Response( $response_data );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get sync status: ' . $e->getMessage() );
			return new WP_Error(
				'get_sync_status_failed',
				esc_html__( 'Failed to get sync status', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Start sync operations.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function start_sync( WP_REST_Request $request ) {
		try {
			$this->require_connection();

			$service = $request->get_param( 'service' );
			$action  = $request->get_param( 'action' );

			if ( $service ) {
				// Start sync for specific service.
				$result = $this->start_service_sync( $service, $action ?? '' );
				return new WP_REST_Response( $result );
			}

			// Start sync for all services.
			$response_data = array(
				'success' => true,
				'results' => array(
					'vouchers'   => $this->start_service_sync( 'vouchers' ),
					'rewards'    => $this->start_service_sync( 'rewards' ),
					'promotions' => $this->start_service_sync( 'promotions' ),
					'webhooks'   => $this->start_service_sync( 'webhooks' ),
				),
			);

			return new WP_REST_Response( $response_data );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( ApiException $e ) {
			// The list could not be read, so the sync stopped before changing anything (#338).
			$this->logger->error( 'Failed to start sync: ' . $e->getMessage() );
			return new WP_Error(
				'leat_unreachable',
				esc_html__( 'Leat could not be reached, so nothing was synced. Your stored items were kept.', 'leat-crm' ),
				array( 'status' => 502 )
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to start sync: ' . $e->getMessage() );
			return new WP_Error(
				'start_sync_failed',
				esc_html__( 'Failed to start sync', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Guards manual sync operations behind a complete Leat connection.
	 *
	 * The row/bulk actions and routes that reach these operations are never
	 * hidden while disconnected; this only stops the operation itself and
	 * points the administrator back to onboarding.
	 *
	 * @throws RouteException When the Leat connection is incomplete.
	 * @return void
	 */
	private function require_connection(): void {
		if ( $this->connection_status->is_connected() ) {
			return;
		}

		throw new RouteException(
			'leat_connection_incomplete',
			esc_html__( 'Finish connecting Leat first.', 'leat-crm' ),
			409
		);
	}

	/**
	 * Get status for a specific service.
	 *
	 * @param string $service The service name.
	 * @return array The service status.
	 */
	private function get_service_status( string $service ): array {
		switch ( $service ) {
			case 'vouchers':
				return $this->vouchers_sync->get_process_status();

			case 'rewards':
				return $this->rewards_sync->get_sync_status();

			case 'promotions':
				return $this->promotions_sync->get_sync_status();

			case 'webhooks':
				return array(
					'webhooks'                  => $this->webhook_manager->get_webhooks(),
					'required_webhooks'         => $this->webhook_manager->get_required_webhooks(),
					'previous_address_webhooks' => \Leat\Infrastructure\Services\WebhookManager::recorded_previous_address_subscriptions(),
					'webhook_conflicts'         => \Leat\Infrastructure\Services\WebhookManager::recorded_conflicts(),
				);

			default:
				return array(
					'error' => 'Unknown service: ' . $service,
				);
		}
	}

	/**
	 * Start sync for a specific service.
	 *
	 * @param string $service The service name.
	 * @param string $action  The action (for webhooks).
	 * @return array The sync result.
	 * @throws RouteException When sync fails.
	 */
	private function start_service_sync( string $service, string $action = '' ): array {
		switch ( $service ) {
			case 'vouchers':
				$has_started = $this->vouchers_sync->start_sync();
				if ( ! $has_started ) {
					throw new RouteException(
						'sync_vouchers_failed',
						esc_html__( 'Vouchers sync process is already running. Skipping new sync request.', 'leat-crm' ),
						400
					);
				}
				return array( 'success' => true );

			case 'rewards':
				$has_started = $this->rewards_sync->start_sync();
				if ( ! $has_started ) {
					throw new RouteException(
						'sync_rewards_failed',
						esc_html__( 'Rewards sync process is already running. Skipping new sync request.', 'leat-crm' ),
						400
					);
				}
				return array( 'success' => true );

			case 'promotions':
				$has_started = $this->promotions_sync->start_sync();
				if ( ! $has_started ) {
					throw new RouteException(
						'sync_promotions_failed',
						esc_html__( 'Promotions sync process is already running. Skipping new sync request.', 'leat-crm' ),
						400
					);
				}
				return array( 'success' => true );

			case 'webhooks':
				if ( 'cleanup_duplicates' === $action ) {
					$result = $this->webhook_manager->cleanup_duplicate_webhooks();
					return array(
						'success'  => $result,
						'message'  => $result ? 'Duplicate webhooks cleaned up successfully' : 'Failed to clean up duplicate webhooks',
						'webhooks' => $this->webhook_manager->get_webhooks(),
					);
				}

				$this->webhook_manager->sync_webhooks();
				return array(
					'success'  => true,
					'webhooks' => $this->webhook_manager->get_webhooks(),
				);

			default:
				return array(
					'error' => 'Unknown service: ' . $service,
				);
		}
	}
}
