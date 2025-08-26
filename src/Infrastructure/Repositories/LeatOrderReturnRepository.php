<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Piggy\Api\ApiClient;
use Piggy\Api\Exceptions\PiggyRequestException;

/**
 * Class LeatOrderReturnRepository
 *
 * Leat-specific implementation for order return data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class LeatOrderReturnRepository implements LeatOrderReturnRepositoryInterface {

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
	 * Create and process an order return in one API call.
	 *
	 * @param array $return_data The return data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create_and_process( array $return_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			// Using the new v3 endpoint.
			$response = ApiClient::post( '/api/v3/oauth/clients/order-returns/create-and-process', $return_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				$response_data = json_decode( wp_json_encode( $response->getData() ), true );

				return $response_data;
			}

			return null;
		} catch ( \Exception $e ) {

			$message = '';
			if ( $e instanceof PiggyRequestException ) {
				$message = $e->getMessage();

				/**
				 * In some cases there is no order run in Leat yet, and the order is refunded before the order run is created.
				 * In this case we can just return null.
				 */
				if( $message === 'No previous order action run found.' ) {
					return null;
				}
			}

			$this->api_service->log_exception( $e, 'Error creating and processing order return' );

			return null;
		}
	}

	/**
	 * Create an order return without processing it.
	 *
	 * @param array $return_data The return data to create.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $return_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( '/api/v3/oauth/clients/order-returns', $return_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error creating order return' );
			return null;
		}
	}

	/**
	 * Process an existing order return.
	 *
	 * @param string $return_uuid The UUID of the return to process.
	 * @return array|null The API response or null on failure.
	 */
	public function process( string $return_uuid ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( "/api/v3/oauth/clients/order-returns/{$return_uuid}/process", [] );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error processing order return' );
			return null;
		}
	}
}
