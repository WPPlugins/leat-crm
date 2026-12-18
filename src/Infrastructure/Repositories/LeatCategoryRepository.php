<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatCategoryRepositoryInterface;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatCategoryRepository
 *
 * Leat-specific implementation for category data access.
 *
 * Return shapes are the raw-API-payload alias declared on
 * LeatCategoryRepositoryInterface (no dedicated formatter).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatCategory from LeatCategoryRepositoryInterface
 */
class LeatCategoryRepository implements LeatCategoryRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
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
	 * @param Client $client The API client.
	 */
	public function __construct( Logger $logger, Client $client ) {
		$this->logger = $logger;
		$this->client = $client;
	}

	/**
	 * Create a category in Leat.
	 *
	 * @param array $category_data The category data to send to the API.
	 * @return LeatCategory|null The created category, or null on failure.
	 */
	public function create( array $category_data ): ?array {
		try {
			$response = $this->client->post( '/api/v3/oauth/clients/product-categories', $category_data );

			/** The raw API category payload. @var LeatCategory|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating category', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Update a category in Leat.
	 *
	 * @param string $category_uuid The UUID of the category to update.
	 * @param array  $category_data The category data to update.
	 * @return LeatCategory|null The updated category, or null on failure.
	 */
	public function update( string $category_uuid, array $category_data ): ?array {
		try {
			$response = $this->client->put( "/api/v3/oauth/clients/product-categories/{$category_uuid}", $category_data );

			/** The raw API category payload. @var LeatCategory|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error updating category', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Get a category by UUID.
	 *
	 * @param string $category_uuid The UUID of the category.
	 * @return LeatCategory|null The category data, or null if not found.
	 *   No callers in this codebase yet. The docs page documents this route
	 *   WITHOUT the `/v3/oauth/clients` prefix, but that unprefixed route
	 *   404s against the live API (docs bug); the prefixed route used here
	 *   is the one that works.
	 */
	public function get( string $category_uuid ): ?array {
		try {
			$response = $this->client->get( "/api/v3/oauth/clients/product-categories/{$category_uuid}" );

			/** The raw API category payload. @var LeatCategory|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error getting category', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Delete a category.
	 *
	 * @param string $category_uuid The UUID of the category to delete.
	 * @return bool True on success, false on failure. No callers in this
	 *   codebase yet; uses the working prefixed route (the docs page omits
	 *   the `/v3/oauth/clients` prefix for delete — docs bug, that route 404s).
	 */
	public function delete( string $category_uuid ): bool {
		try {
			$this->client->delete( "/api/v3/oauth/clients/product-categories/{$category_uuid}" );
			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error deleting category', $this->exception_context( $e ) );

			return false;
		}
	}
}
