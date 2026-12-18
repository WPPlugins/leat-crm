<?php
/**
 * Leat order repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Formatters\OrderFormatter;
use Leat\Infrastructure\Formatters\OrderResultFormatter;

/**
 * Interface LeatOrderRepositoryInterface
 *
 * Interface for Leat order repository implementations.
 *
 * Unlike the gift card repository, these methods return the raw Leat API
 * payload verbatim — no repository-level formatting happens here. Formatting
 * into LeatOrder / LeatOrderResult happens downstream, in
 * Leat\Domain\Services\OrderService, via OrderFormatter / OrderResultFormatter.
 * The raw shapes are therefore declared on OrderFormatter / OrderResultFormatter
 * (the classes that actually consume/format them) and imported here.
 *
 * Most raw shapes referenced below are code-derived from OrderFormatter's own
 * key usage (not independently re-verified against the tenant this session).
 * calculate()'s response shape is additionally docs-historical/unverified, and
 * create_and_process() has no callers anywhere in this codebase — see the
 * per-method notes on LeatOrderRepository for details.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-import-type LeatOrderRaw from OrderFormatter
 * @phpstan-import-type LeatOrderResultRaw from OrderResultFormatter
 *
 * @phpstan-type LeatOrderCreatePayload array{
 *   external_identifier: string,
 *   reference: string,
 *   status: string,
 *   payment_status: string,
 *   total_order_amount: int,
 *   order_amount: int,
 *   total_discount_amount: int,
 *   currency: string,
 *   paid_at: string|null,
 *   completed_at: string|null,
 *   contact: array{uuid: string},
 *   business_profile: array{uuid: string},
 *   line_items: list<array{
 *     external_identifier: string,
 *     name: string,
 *     quantity: int,
 *     price: int,
 *     total_amount: int,
 *     discount_amount: int,
 *     product?: array{external_identifier: string, name: string},
 *     sub_line_items: array<mixed>
 *   }>,
 *   applied_discounts: list<array{
 *     external_identifier: string,
 *     name: string,
 *     amount: int,
 *     type: string,
 *     value: int|float,
 *     applied_to: string,
 *     line_items: array<mixed>,
 *     sub_line_items: array<mixed>
 *   }>,
 *   charges: list<array{
 *     external_identifier: string,
 *     type: string,
 *     name: string,
 *     amount: int,
 *     discount_amount: int,
 *     total_amount: int
 *   }>
 * }
 */
interface LeatOrderRepositoryInterface {

	/**
	 * Create and process an order in one API call.
	 *
	 * @param array $order_data The order data to send to the API.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   Never called anywhere in this codebase; shape intentionally left loose
	 *   (assumed analogous to LeatOrderReturnRepositoryInterface::create_and_process()
	 *   by symmetry, but not verified).
	 */
	public function create_and_process( array $order_data ): ?array;

	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return LeatOrderResultRaw|null The raw API response — a points-transaction
	 *   result (`type: "points_transaction"`, `data: {points, new_balance}`) is the
	 *   only variant observed. Null on failure.
	 */
	public function process( string $order_uuid ): ?array;

	/**
	 * Process an existing order and classify Leat's answer.
	 *
	 * Leat's process call is not idempotent: each call awards the order's points
	 * again. So a lost answer is ambiguous (Leat may have awarded), never a failure
	 * that is safe to retry. Only a refusal Leat answered (a 4xx other than 408)
	 * is rejected.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return LoyaltyMutationOutcome Confirmed with the raw result as data, rejected or ambiguous.
	 */
	public function process_with_outcome( string $order_uuid ): LoyaltyMutationOutcome;

	/**
	 * Calculate the result of an order without creating it.
	 *
	 * @param array $order_data The order data to calculate.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   Endpoint is no longer documented upstream (replaced by /orders/simulate);
	 *   shape is docs-historical/unverified — see LeatOrderRepository::calculate().
	 *
	 * @phpstan-param LeatOrderCreatePayload $order_data
	 */
	public function calculate( array $order_data ): ?array;

	/**
	 * Create an order without processing it.
	 *
	 * @param array $order_data The order data to create.
	 * @return LeatOrderRaw|null The raw API response (fed into OrderFormatter by
	 *   Leat\Domain\Services\OrderService::create_order()), or null on failure.
	 *
	 * @phpstan-param LeatOrderCreatePayload $order_data
	 */
	public function create( array $order_data ): ?array;

	/**
	 * Read a Loyalty Order. Read-only: never changes anything in Leat.
	 *
	 * Each line item's `quantity` is what is left after the returns Leat has
	 * processed for it (0 once a line is fully returned; verified on the TEST
	 * tenant 2026-11-03).
	 *
	 * @param string $order_uuid The Loyalty Order UUID.
	 * @return LeatOrderRaw|null The raw API response, or null on failure.
	 */
	public function get( string $order_uuid ): ?array;

	/**
	 * Get a description of why the last process()/create() call failed.
	 *
	 * @return string|null Null when the last call succeeded.
	 */
	public function get_last_error(): ?string;
}
