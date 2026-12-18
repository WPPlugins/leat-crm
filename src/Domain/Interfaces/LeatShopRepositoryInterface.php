<?php
/**
 * Leat Shop Repository Interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatShopRepositoryInterface
 *
 * Interface for Leat shop repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (ShopFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatShop array{
 *   uuid: string,
 *   name: string
 * }
 */
interface LeatShopRepositoryInterface {

	/**
	 * Get all shops.
	 *
	 * @return list<LeatShop>|null
	 */
	public function list(): ?array;

	/**
	 * Get a shop by ID.
	 *
	 * @param  string $shop_id The shop ID.
	 * @return LeatShop|null The formatted shop object or null if not found.
	 */
	public function get_by_id( string $shop_id ): ?array;
}
