<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatProductRepositoryInterface
 *
 * Interface for Leat product repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface LeatProductRepositoryInterface {

	/**
	 * Create a product in Leat.
	 *
	 * @param array $product_data The product data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $product_data ): ?array;

	/**
	 * Update a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to update.
	 * @param array  $product_data The product data to update.
	 * @return array|null The API response or null on failure.
	 */
	public function update( string $product_uuid, array $product_data ): ?array;

	/**
	 * Get a product by external identifier.
	 *
	 * @param string $external_identifier The external identifier (WooCommerce product ID).
	 * @return array|null The product data or null if not found.
	 */
	public function get_by_external_identifier( string $external_identifier ): ?array;

	/**
	 * Delete a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $product_uuid ): bool;
}
