<?php
/**
 * Leat category repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatCategoryRepositoryInterface
 *
 * Interface for Leat category repository implementations.
 *
 * There is no dedicated formatter for categories: the repository returns
 * the raw API payload as-is, so this alias IS the raw shape. Only keys the
 * plugin's code relies on are listed (`uuid`); CategoryService's own
 * hand-built fallback array (the stored-UUID short-circuit path) also
 * carries `external_identifier`, confirming the API echoes it back too.
 * Live /product-categories reads return `{uuid, external_identifier, name}`.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatCategory array{
 *   uuid: string,
 *   external_identifier?: string,
 *   name?: string
 * }
 */
interface LeatCategoryRepositoryInterface {

	/**
	 * Create a category in Leat.
	 *
	 * @param array $category_data The category data to send to the API.
	 * @return LeatCategory|null The created category, or null on failure.
	 */
	public function create( array $category_data ): ?array;

	/**
	 * Update a category in Leat.
	 *
	 * @param string $category_uuid The UUID of the category to update.
	 * @param array  $category_data The category data to update.
	 * @return LeatCategory|null The updated category, or null on failure.
	 */
	public function update( string $category_uuid, array $category_data ): ?array;

	/**
	 * Get a category by UUID.
	 *
	 * @param string $category_uuid The UUID of the category.
	 * @return LeatCategory|null The category data, or null if not found.
	 *   No callers in this codebase yet; live reads return
	 *   `{uuid, external_identifier, name}`.
	 */
	public function get( string $category_uuid ): ?array;

	/**
	 * Delete a category.
	 *
	 * @param string $category_uuid The UUID of the category to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $category_uuid ): bool;
}
