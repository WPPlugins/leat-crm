<?php
/**
 * Shop formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatShopRepositoryInterface;

/**
 * Shop formatter.
 *
 * Raw shape confirmed against live /shops items, which carry exactly
 * `uuid`, `name`, `type` and `reference`; the formatter reads only
 * `uuid`/`name`, the other two are listed for completeness.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatShopRaw array{
 *   uuid: string,
 *   name: string,
 *   type?: string,
 *   reference?: string|null
 * }
 * @phpstan-import-type LeatShop from LeatShopRepositoryInterface
 */
class ShopFormatter {
	/**
	 * Format a shop.
	 *
	 * @param array $shop The shop.
	 * @phpstan-param LeatShopRaw $shop
	 * @return LeatShop The formatted shop.
	 */
	public function format( array $shop ): array {
		return array(
			'uuid' => $shop['uuid'],
			'name' => $shop['name'],
		);
	}
}
