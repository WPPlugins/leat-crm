<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatOrderRepositoryInterface
 *
 * Interface for Leat order repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface LeatOrderRepositoryInterface {

	/**
	 * Create and process an order in one API call.
	 *
	 * @param array $order_data The order data to send to the API.
	 * @return array|null The API response or null on failure.
	 */
	public function create_and_process( array $order_data ): ?array;

	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return array|null The API response or null on failure.
	 */
	public function process( string $order_uuid ): ?array;

	/**
	 * Calculate the result of an order without creating it.
	 *
	 * @param array $order_data The order data to calculate.
	 * @return array|null The API response or null on failure.
	 */
	public function calculate( array $order_data ): ?array;

	/**
	 * Create an order without processing it.
	 *
	 * @param array $order_data The order data to create.
	 * @return array|null The API response or null on failure.
	 */
	public function create( array $order_data ): ?array;
}
