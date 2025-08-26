<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Interfaces\LeatCategoryRepositoryInterface;
use Piggy\Api\ApiClient;

/**
 * Class LeatCategoryRepository
 *
 * Leat-specific implementation for category data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class LeatCategoryRepository implements LeatCategoryRepositoryInterface {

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
	 * Create a category in Leat.
	 *
	 * @param array $category_data The category data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $category_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			// Using the v3 endpoint for categories.
			$response = ApiClient::post( '/api/v3/oauth/clients/product-categories', $category_data );

			if ( $response && $response->getData() ) {
				$data = json_decode( wp_json_encode( $response->getData() ), true );

				return isset( $data['data'] ) ? $data['data'] : $data;
			}

			return null;
		} catch ( \GuzzleHttp\Exception\RequestException $e ) {
			$response = $e->getResponse();

			if ( $response ) {
				$body = $response->getBody();

				if ( $body ) {
					$body->rewind();
				}
			}

			$this->api_service->log_exception( $e, 'Error creating category' );
			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error creating category' );

			return null;
		}
	}

	/**
	 * Update a category in Leat.
	 *
	 * @param string $category_uuid The UUID of the category to update.
	 * @param array  $category_data The category data to update.
	 * @return array|null The API response or null on failure.
	 */
	public function update( string $category_uuid, array $category_data ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::put( "/api/v3/oauth/clients/product-categories/{$category_uuid}", $category_data );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				$data = json_decode( wp_json_encode( $response->getData() ), true );

				// Return the data directly if it's not wrapped.
				return isset( $data['data'] ) ? $data['data'] : $data;
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error updating category' );
			return null;
		}
	}

	/**
	 * Get a category by UUID.
	 *
	 * @param string $category_uuid The UUID of the category.
	 * @return array|null The category data or null if not found.
	 */
	public function get( string $category_uuid ): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$response = ApiClient::get( "/api/product-categories/{$category_uuid}" );

			if ( $response && $response->getData() ) {
				// Convert the response data to array format.
				$data = json_decode( wp_json_encode( $response->getData() ), true );

				// Return the data directly if it's not wrapped.
				return isset( $data['data'] ) ? $data['data'] : $data;
			}

			return null;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error getting category' );
			return null;
		}
	}

	/**
	 * Get a category by external identifier.
	 *
	 * @param string $external_identifier The external identifier.
	 * @return array|null The category data or null if not found.
	 */
	public function get_by_external_identifier( string $external_identifier ): ?array {
		// Note: The API doesn't provide a direct endpoint to get by external identifier.
		// This would need to be implemented with a search/list endpoint if available.
		// For now, we'll return null and rely on creating categories.
		return null;
	}

	/**
	 * Delete a category.
	 *
	 * @param string $category_uuid The UUID of the category to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $category_uuid ): bool {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return false;
			}

			ApiClient::delete( "/api/product-categories/{$category_uuid}" );
			return true;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error deleting category' );
			return false;
		}
	}
}
