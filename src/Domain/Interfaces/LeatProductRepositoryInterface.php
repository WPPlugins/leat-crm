<?php
/**
 * Leat product repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatProductRepositoryInterface
 *
 * Interface for Leat product repository implementations.
 *
 * There is no dedicated formatter for products: the repository returns the
 * raw API payload as-is, so this alias IS the raw shape. Only the `uuid` key
 * is listed: it's the sole key create()/update() consumers read off the
 * response (ProductService reads `$result['uuid']`). Live GET /products
 * items carry `{uuid, external_identifier, name, description, categories}`
 * and no `sku` field. Whether create/update responses echo `external_identifier` is
 * still unverified (writes), so it stays omitted here; batch_create's
 * separate, loosely-typed response is where `external_identifier` is
 * actually read (see LeatProductRepository).
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatProduct array{
 *   uuid: string
 * }
 */
interface LeatProductRepositoryInterface {

	/**
	 * Create a product in Leat.
	 *
	 * @param array $product_data The product data to send to the API.
	 * @return LeatProduct|null The created product, or null on failure.
	 */
	public function create( array $product_data ): ?array;

	/**
	 * Update a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to update.
	 * @param array  $product_data The product data to update.
	 * @return LeatProduct|null The updated product, or null on failure.
	 */
	public function update( string $product_uuid, array $product_data ): ?array;

	/**
	 * Delete a product in Leat.
	 *
	 * @param string $product_uuid The UUID of the product to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $product_uuid ): bool;

	/**
	 * Batch create products in Leat.
	 *
	 * @param array $products_data Array of product data to send to the API.
	 * @return array<string, mixed>|null The API response, or null on failure.
	 *   Shape intentionally left loose: the batch endpoint may return either
	 *   the created products directly or wrapped under a `data` key, and may
	 *   return an async `{status: "processing"}` payload instead — callers
	 *   must branch on structure at runtime (see LeatProductRepository).
	 */
	public function batch_create( array $products_data ): ?array;
}
