<?php
/**
 * Webhooks endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Infrastructure\Services\WebhookManager;
use Leat\Logger;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for webhook operations.
 *
 * Routes:
 * - POST /wp-json/leat/private/webhooks - Handle incoming webhooks
 *
 * @since 0.1.0
 */
class WebhooksEndpoint {

	/**
	 * Webhook manager instance.
	 *
	 * @var WebhookManager
	 */
	private $webhook_manager;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Connection state.
	 *
	 * @var ConnectionStatus
	 */
	private $connection_status;

	/**
	 * Initializes a new instance of the WebhooksEndpoint class.
	 *
	 * @param Logger           $logger            The logger instance.
	 * @param WebhookManager   $webhook_manager   The webhook manager instance.
	 * @param ConnectionStatus $connection_status Connection state.
	 */
	public function __construct( Logger $logger, WebhookManager $webhook_manager, ConnectionStatus $connection_status ) {
		$this->logger            = $logger;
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
		// POST: Handle incoming webhooks.
		register_rest_route(
			'leat/private',
			'/webhooks',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'handle_webhook' ),
				'permission_callback' => array( $this, 'verify_webhook_signature' ),
			)
		);

		// POST: Handle syncing webhooks.
		register_rest_route(
			'leat/v1',
			'/admin/webhooks',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'sync_webhooks' ),
				'permission_callback' => array( 'Leat\\Rest\\Middleware', 'is_authorized' ),
			)
		);

		// POST: Remove this site's subscriptions at a previous address, at a merchant's request.
		register_rest_route(
			'leat/v1',
			'/admin/webhooks/previous-address/remove',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'remove_previous_address_webhooks' ),
				'permission_callback' => array( 'Leat\\Rest\\Middleware', 'is_authorized' ),
			)
		);

		// POST: Take over the subscriptions another site at an address no longer in use holds.
		register_rest_route(
			'leat/v1',
			'/admin/webhooks/conflicts/take-over',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'take_over_conflict_webhooks' ),
				'permission_callback' => array( 'Leat\\Rest\\Middleware', 'is_authorized' ),
				'args'                => array(
					'url' => array(
						'required' => true,
						'type'     => 'string',
					),
				),
			)
		);

		// GET: Get all webhooks.
		register_rest_route(
			'leat/v1',
			'/admin/webhooks',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'list_webhooks' ),
				'permission_callback' => array( 'Leat\\Rest\\Middleware', 'is_authorized' ),
			)
		);
	}

	/**
	 * Verify webhook signature from Leat.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool
	 */
	public function verify_webhook_signature( WP_REST_Request $request ) {
		// While disconnected nothing is processed (handle_webhook() answers before it
		// reads the payload), and Disconnect forgets the secret, so the signature cannot
		// be checked. Let the delivery through to that answer, a 200, so Leat does not
		// keep retrying deliveries this site will never act on.
		if ( ! $this->connection_status->is_connected() ) {
			return true;
		}

		$signature = $request->get_header( 'signature' );

		if ( ! $signature ) {
			$this->logger->error( 'No webhook signature provided' );
			return false;
		}

		$payload = $request->get_body();

		// The current secret, and for a short while after a new key on the same shop the
		// one before it, which Leat keeps signing with until the sync has sent the new one.
		$secrets = array_filter(
			array(
				get_option( WebhookManager::SECRET_OPTION ),
				WebhookManager::previous_secret(),
			),
			static function ( $secret ): bool {
				return is_string( $secret ) && '' !== $secret;
			}
		);

		if ( array() === $secrets ) {
			$this->logger->error( 'Webhook secret not found' );
			return false;
		}

		foreach ( $secrets as $secret ) {
			if ( hash_equals( hash_hmac( 'sha256', $payload, $secret ), (string) $signature ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Handle incoming webhook.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the event type is missing from the webhook payload.
	 */
	public function handle_webhook( WP_REST_Request $request ) {
		// A disconnected site acts on no delivery: the voucher handlers would otherwise
		// keep creating and changing coupons from a Leat account it no longer uses.
		if ( ! $this->connection_status->is_connected() ) {
			$this->logger->debug( 'Ignored a Leat webhook: this site is not connected to Leat' );

			return new WP_REST_Response(
				array( 'status' => 'ignored' ),
				200
			);
		}

		try {
			$payload = $request->get_json_params();

			// Extract event type from payload.
			$event_type = $payload['type'] ?? null;

			if ( ! $event_type ) {
				throw new RouteException(
					'webhook-event',
					esc_html__( 'Missing event type in webhook payload', 'leat-crm' ),
					400
				);
			}

			// Pass the event type and data to the webhook handler.
			$this->webhook_manager->handle_webhook( $event_type, $payload['data'] ?? array() );

			return new WP_REST_Response(
				array( 'status' => 'success' ),
				200
			);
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
			$this->logger->error( 'Failed to handle webhook: ' . $e->getMessage() );
			return new WP_Error(
				'webhook_handling_failed',
				esc_html__( 'Failed to handle webhook', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Sync webhooks with Leat
	 *
	 * @param  \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function sync_webhooks( \WP_REST_Request $request ) {
		try {
			$action = $request->get_param( 'action' );

			if ( 'cleanup_duplicates' === $action ) {
				$result = $this->webhook_manager->cleanup_duplicate_webhooks();

				return rest_ensure_response(
					array(
						'success'                   => $result,
						'message'                   => $result ? 'Duplicate webhooks cleaned up successfully' : 'Failed to clean up duplicate webhooks',
						'webhooks'                  => $this->webhook_manager->get_webhooks(),
						'previous_address_webhooks' => WebhookManager::recorded_previous_address_subscriptions(),
						'webhook_conflicts'         => WebhookManager::recorded_conflicts(),
					)
				);
			}

			$this->webhook_manager->sync_webhooks();

			return rest_ensure_response(
				array(
					'success'                   => true,
					'webhooks'                  => $this->webhook_manager->get_webhooks(),
					'previous_address_webhooks' => WebhookManager::recorded_previous_address_subscriptions(),
					'webhook_conflicts'         => WebhookManager::recorded_conflicts(),
				)
			);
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
			$this->logger->error( 'Failed to sync webhooks: ' . $e->getMessage() );
			return new WP_Error(
				'webhook_handling_failed',
				esc_html__( 'Failed to sync webhooks', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Remove this site's subscriptions that deliver to a previous address of this site.
	 *
	 * The admin tab asks the merchant to confirm first: a staging copy of a site sees the
	 * original site's subscriptions as "previous", and must not remove them.
	 *
	 * @return \WP_REST_Response|WP_Error
	 */
	public function remove_previous_address_webhooks() {
		$result = $this->webhook_manager->remove_previous_address_subscriptions();

		if ( null === $result ) {
			return new WP_Error(
				'webhook_handling_failed',
				esc_html__( 'Could not read the webhook subscriptions from Leat. Nothing was removed.', 'leat-crm' ),
				array( 'status' => 502 )
			);
		}

		return rest_ensure_response(
			array(
				'success'                   => 0 === $result['failed'],
				'deleted'                   => $result['deleted'],
				'failed'                    => $result['failed'],
				'webhooks'                  => $this->webhook_manager->get_webhooks(),
				'previous_address_webhooks' => WebhookManager::recorded_previous_address_subscriptions(),
				'webhook_conflicts'         => WebhookManager::recorded_conflicts(),
			)
		);
	}

	/**
	 * Delete another site's subscriptions at one webhook URL and subscribe this site, at a merchant's request.
	 *
	 * The admin tab asks the merchant to confirm first: a store that still runs at that address
	 * stops receiving these webhooks.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function take_over_conflict_webhooks( \WP_REST_Request $request ) {
		// Compared exactly with a recorded subscription's URL, so it is not sanitized into another one.
		$url = trim( (string) $request->get_param( 'url' ) );
		if ( '' === $url ) {
			return new WP_Error( 'rest_invalid_param', esc_html__( 'No address was given.', 'leat-crm' ), array( 'status' => 400 ) );
		}

		$result = $this->webhook_manager->take_over_conflicts( $url );

		if ( null === $result ) {
			return new WP_Error(
				'webhook_handling_failed',
				esc_html__( 'Could not read the webhook subscriptions from Leat. Nothing was removed.', 'leat-crm' ),
				array( 'status' => 502 )
			);
		}

		return rest_ensure_response(
			array(
				'success'                   => 0 === $result['failed'],
				'deleted'                   => $result['deleted'],
				'failed'                    => $result['failed'],
				'webhooks'                  => $this->webhook_manager->get_webhooks(),
				'previous_address_webhooks' => WebhookManager::recorded_previous_address_subscriptions(),
				'webhook_conflicts'         => WebhookManager::recorded_conflicts(),
			)
		);
	}

	/**
	 * Gets all registered webhooks.
	 *
	 * @return \WP_REST_Response
	 */
	public function list_webhooks() {
		try {
			$webhooks          = $this->webhook_manager->get_webhooks();
			$required_webhooks = $this->webhook_manager->get_required_webhooks();

			return rest_ensure_response(
				array(
					'webhooks'                  => $webhooks,
					'required_webhooks'         => $required_webhooks,
					'previous_address_webhooks' => WebhookManager::recorded_previous_address_subscriptions(),
					'webhook_conflicts'         => WebhookManager::recorded_conflicts(),
				)
			);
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
			$this->logger->error( 'Failed to get webhooks: ' . $e->getMessage() );
			return new WP_Error(
				'webhook_handling_failed',
				esc_html__( 'Failed to get webhooks', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}
}
