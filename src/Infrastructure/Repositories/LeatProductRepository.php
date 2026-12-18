<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatProductRepository
 *
 * Leat-specific implementation for product data access.
 *
 * Return shapes are the raw-API-payload alias declared on
 * LeatProductRepositoryInterface (no dedicated formatter).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatProduct from LeatProductRepositoryInterface
 */
class LeatProductRepository implements LeatProductRepositoryInterface {
	use LogsExceptions;

	/**
	 * Leat API service instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param Logger $logger The logger instance.
	 * @param Client $client API client.
	 */
	public function __construct( Logger $logger, Client $client ) {
		$this->logger = $logger;
		$this->client = $client;
	}

	/**
	 * Create a product in Leat.
	 *
	 * @param array $product_data The product data to send to the API.
	 * @return LeatProduct|null The created product, or null on failure.
	 */
	public function create( array $product_data ): ?array {
		try {
			$response = $this->client->post( '/api/v3/oauth/clients/products', $product_data );

			/** The raw API product payload. @var LeatProduct|null $data */
			$data = $response->get_array_data();
			return empty( $data ) ? null : $data;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in create', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Update a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to update.
	 * @param array  $product_data The product data to update.
	 * @return LeatProduct|null The updated product, or null on failure.
	 */
	public function update( string $product_uuid, array $product_data ): ?array {
		try {
			$response = $this->client->put( "/api/v3/oauth/clients/products/{$product_uuid}", $product_data );

			/** The raw API product payload. @var LeatProduct|null $data */
			$data = $response->get_array_data();
			return empty( $data ) ? null : $data;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in update', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Delete a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $product_uuid ): bool {
		try {
			$this->client->delete( "/api/v3/oauth/clients/products/{$product_uuid}" );
			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in delete', $this->exception_context( $e ) );
			return false;
		}
	}

	/**
	 * Batch create products in Leat.
	 *
	 * @param array $products_data Array of product data to send to the API.
	 * @return array<string, mixed>|null The API response, or null on failure.
	 *   Shape intentionally left loose: never fully live-verified beyond the
	 *   `status`/`data` branches ProductService already handles at runtime.
	 */
	public function batch_create( array $products_data ): ?array {
		try {
			$response = $this->client->post(
				'/api/v3/oauth/clients/products/batch',
				array( 'products' => $products_data )
			);

			if ( $response->get_data() ) {
				return $response->get_data();
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in batch_create', $this->exception_context( $e ) );
			return null;
		}
	}
}
