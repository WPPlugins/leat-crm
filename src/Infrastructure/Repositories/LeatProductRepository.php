<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Piggy\Api\ApiClient;

/**
 * Class LeatProductRepository
 *
 * Leat-specific implementation for product data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class LeatProductRepository implements LeatProductRepositoryInterface {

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
	 * Create a product in Leat.
	 *
	 * @param array $product_data The product data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $product_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::post( '/api/v3/oauth/clients/products', $product_data );

			if ( $response && $response->getData() ) {
				$response_data = $response->getData();

				return json_decode( wp_json_encode( $response_data ), true );
			}

			return null;
		} catch ( \Piggy\Api\Exceptions\PiggyRequestException $e ) {
			$this->api_service->log_exception( $e, 'Error creating product' );

			return null;
		} catch ( \Exception $e ) {
			// Try to get more details from GuzzleHttp exceptions.
			if ( $e instanceof \GuzzleHttp\Exception\RequestException ) {
				$response = $e->getResponse();
				if ( $response ) {
					$body = $response->getBody();
					if ( $body ) {
						$body->rewind(); // Reset the stream position.
					}
				}
			}

			$this->api_service->log_exception( $e, 'Error creating product' );
			return null;
		}
	}

	/**
	 * Update a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to update.
	 * @param array  $product_data The product data to update.
	 * @return array|null The API response or null on failure.
	 */
	public function update( string $product_uuid, array $product_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::put( "/api/v3/oauth/clients/products/{$product_uuid}", $product_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				return json_decode( wp_json_encode( $response->getData() ), true );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error updating product' );
			return null;
		}
	}

	/**
	 * Get a product by its external identifier.
	 *
	 * @deprecated This endpoint does not exist in the Leat API.
	 * @param string $external_identifier The external identifier.
	 * @return array|null The product data or null if not found.
	 */
	public function get_by_external_identifier( string $external_identifier ): ?array {
		// This endpoint doesn't exist in the Leat API.
		// Products can only be created, not retrieved.
		return null;
	}

	/**
	 * Delete a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $product_uuid ): bool {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return false;
			}

			ApiClient::delete( "/api/v3/oauth/clients/products/{$product_uuid}" );
			return true;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error deleting product' );
			return false;
		}
	}
}
