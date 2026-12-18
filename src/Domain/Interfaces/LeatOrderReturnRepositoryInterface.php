<?php
/**
 * Leat order return repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Infrastructure\Formatters\ReturnFormatter;

/**
 * Interface LeatOrderReturnRepositoryInterface
 *
 * Interface for Leat order return repository implementations.
 *
 * Like LeatOrderRepositoryInterface, these methods return the raw Leat API
 * payload verbatim — no repository-level formatting happens here. Formatting
 * into LeatOrderReturn / LeatOrderResult happens downstream, in
 * Leat\Application\Services\OrderReturnService, via ReturnFormatter /
 * OrderResultFormatter. The raw shapes are declared on those formatter classes
 * and imported here.
 *
 * create_and_process() is the actively-used entry point (both
 * OrderReturnService::process_return() and process_partial_return() call it
 * directly on a WooCommerce refund); its result side is double-nested
 * (`result: {type: "points_transaction", data: {points, new_balance}}`).
 * The `return` key's shape is code-derived from
 * ReturnFormatter's own key usage, not independently re-verified this session.
 * create() and process() have no callers anywhere in this codebase.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-import-type LeatOrderReturnRaw from ReturnFormatter
 * @phpstan-import-type LeatOrderResultRaw from OrderResultFormatter
 *
 * @phpstan-type LeatOrderReturnCreatePayload array{
 *   order: array{uuid: string},
 *   external_identifier: string,
 *   status: string,
 *   line_items: list<array{uuid: string, quantity: int, reason: string}>
 * }
 */
interface LeatOrderReturnRepositoryInterface {

	/**
	 * Create and process an order return in one API call.
	 *
	 * @param array $return_data The return data to send to the API.
	 * @return array{return?: LeatOrderReturnRaw, result?: LeatOrderResultRaw}|\WP_Error|null
	 *   The raw API response, a WP_Error on failure, or null if there was no data.
	 *
	 * @phpstan-param LeatOrderReturnCreatePayload $return_data
	 */
	public function create_and_process( array $return_data );

	/**
	 * Create an order return without processing it.
	 *
	 * @param array $return_data The return data to create.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   No callers anywhere in this codebase; shape intentionally left loose.
	 */
	public function create( array $return_data ): ?array;

	/**
	 * Process an existing order return.
	 *
	 * @param string $return_uuid The UUID of the return to process.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   No callers anywhere in this codebase; shape intentionally left loose.
	 */
	public function process( string $return_uuid ): ?array;
}
