<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatCategoryRepositoryInterface
 *
 * Interface for Leat category repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface LeatCategoryRepositoryInterface {

	/**
	 * Create a category in Leat.
	 *
	 * @param array $category_data The category data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $category_data ): ?array;

	/**
	 * Update a category in Leat.
	 *
	 * @param string $category_uuid The UUID of the category to update.
	 * @param array  $category_data The category data to update.
	 * @return array|null The API response or null on failure.
	 */
	public function update( string $category_uuid, array $category_data ): ?array;

	/**
	 * Get a category by UUID.
	 *
	 * @param string $category_uuid The UUID of the category.
	 * @return array|null The category data or null if not found.
	 */
	public function get( string $category_uuid ): ?array;

	/**
	 * Get a category by external identifier.
	 *
	 * @param string $external_identifier The external identifier.
	 * @return array|null The category data or null if not found.
	 */
	public function get_by_external_identifier( string $external_identifier ): ?array;

	/**
	 * Delete a category.
	 *
	 * @param string $category_uuid The UUID of the category to delete.
	 * @return bool True on success, false on failure.
	 */
	public function delete( string $category_uuid ): bool;
}
