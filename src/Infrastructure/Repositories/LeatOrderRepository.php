<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Piggy\Api\ApiClient;

/**
 * Class LeatOrderRepository
 *
 * Leat-specific implementation for order data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class LeatOrderRepository implements LeatOrderRepositoryInterface {

	/**
	 * Leat API service instance.
	 *
	 * @var ApiService
	 */
	private $api_service;

	/**
	 * Constructor.
	 *
	 * @param ApiService $api_service The Leat API service instance.
	 */
	public function __construct( ApiService $api_service ) {
		$this->api_service = $api_service;
	}

	/**
	 * Create and process an order in one API call.
	 *
	 * @param array $order_data The order data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create_and_process( array $order_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( '/api/v3/oauth/clients/orders/create-and-process', $order_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			if ( $e instanceof \GuzzleHttp\Exception\RequestException ) {
				$response = $e->getResponse();
				if ( $response ) {
					$body = $response->getBody();
					if ( $body ) {
						$body->rewind(); // Reset the stream position.
					}
				}
			}

			$this->api_service->log_exception( $e, 'Error creating and processing order' );
			return null;
		}
	}

	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return array|null The API response or null on failure.
	 */
	public function process( string $order_uuid ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( "/api/v3/oauth/clients/orders/{$order_uuid}/process", [] );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error processing order' );
			return null;
		}
	}

	/**
	 * Calculate the result of an order without creating it.
	 *
	 * @param array $order_data The order data to calculate.
	 * @return array|null The API response or null on failure.
	 */
	public function calculate( array $order_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( '/api/v3/oauth/clients/orders/calculate', $order_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error calculating order' );
			return null;
		}
	}

	/**
	 * Create an order without processing it.
	 *
	 * @param array $order_data The order data to create.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $order_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( '/api/v3/oauth/clients/orders', $order_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error creating order' );
			return null;
		}
	}
}
