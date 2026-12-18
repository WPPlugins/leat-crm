<?php
/**
 * Repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatPromotionRepositoryInterface
 *
 * Interface for Leat promotion repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (PromotionFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatPromotion array{
 *   uuid: string,
 *   title: string,
 *   type: string|null,
 *   redemptions_per_voucher: int|null,
 *   voucher_limit: int|null,
 *   limit_per_contact: int|null,
 *   expiration_duration: int|null,
 *   attributes: array<string, mixed>
 * }
 */
interface LeatPromotionRepositoryInterface {

	/**
	 * Get all promotions.
	 *
	 * Note: the live `GET /promotions` endpoint ignores `status` and `limit`
	 * query params server-side , so implementations
	 * receive every promotion regardless of requested filtering.
	 *
	 * @return list<LeatPromotion> The formatted promotions. Empty only when Leat
	 *   answered with no promotions.
	 * @throws \Exception If the promotions cannot be fetched from Leat.
	 */
	public function get_promotions(): array;
}
