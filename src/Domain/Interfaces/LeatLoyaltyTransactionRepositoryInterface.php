<?php
/**
 * Repository interface for Leat loyalty transactions (activity feed).
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatLoyaltyTransactionRepositoryInterface
 *
 * Interface for Leat loyalty-transaction (activity feed) repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (LoyaltyActivityFormatter
 * output and the repository's own pagination block), not the raw API payloads;
 * raw-API shapes live on LoyaltyActivityFormatter (reception rows) and on
 * LeatLoyaltyTransactionRepository (pagination `meta`).
 * The `reward_reception`/`digital_reward_reception` activity types were never
 * live-verified (the test tenant has no reward history); their shape is
 * docs-derived and kept to the keys the formatter actually reads.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatLoyaltyActivity array{
 *   uuid: string|null,
 *   type: 'credit_reception'|'reward_reception'|'digital_reward_reception',
 *   credits: int|float|null,
 *   created_at: string,
 *   title: string|null,
 *   shop: string|null
 * }
 * @phpstan-type LeatLoyaltyPagination array{
 *   page: int,
 *   limit: int,
 *   total: int,
 *   last_page: int,
 *   has_more: bool
 * }
 */
interface LeatLoyaltyTransactionRepositoryInterface {

	/**
	 * Get a page of a contact's loyalty transactions as UI rows.
	 *
	 * @param string $uuid  Contact UUID.
	 * @param int    $page  1-based page number.
	 * @param int    $limit Page size.
	 * @return array{activities: list<LeatLoyaltyActivity>, pagination: LeatLoyaltyPagination}
	 */
	public function get_for_contact( string $uuid, int $page, int $limit ): array;
}
