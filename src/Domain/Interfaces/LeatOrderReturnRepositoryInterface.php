<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatOrderReturnRepositoryInterface
 *
 * Interface for Leat order return repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface LeatOrderReturnRepositoryInterface {

	/**
	 * Create and process an order return in one API call.
	 *
	 * @param array $return_data The return data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create_and_process( array $return_data ): ?array;

	/**
	 * Create an order return without processing it.
	 *
	 * @param array $return_data The return data to create.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $return_data ): ?array;

	/**
	 * Process an existing order return.
	 *
	 * @param string $return_uuid The UUID of the return to process.
	 * @return array|null The API response or null on failure.
	 */
	public function process( string $return_uuid ): ?array;
}
