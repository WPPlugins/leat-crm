<?php
/**
 * Promotion formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatPromotionRepositoryInterface;

/**
 * Class PromotionFormatter
 *
 * Formats promotion data from API responses.
 *
 * Only keys the plugin relies on are listed
 * (`description` is read by LeatVoucherRepository::list_promotions(), not by
 * this formatter). `uuid` and `name` are required: live items always carry
 * both and the formatter reads them without a default.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatPromotionRaw array{
 *   uuid: string,
 *   name: string,
 *   description?: string|null,
 *   type?: string|null,
 *   redemptions_per_voucher?: int|null,
 *   voucher_limit?: int|null,
 *   limit_per_contact?: int|null,
 *   expiration_duration?: int|null,
 *   attributes?: array<string, mixed>
 * }
 * @phpstan-import-type LeatPromotion from LeatPromotionRepositoryInterface
 */
class PromotionFormatter {

	/**
	 * Format a promotion from the API response.
	 *
	 * @param  array $promotion The raw promotion data from the API.
	 * @return LeatPromotion The formatted promotion data.
	 *
	 * @phpstan-param LeatPromotionRaw $promotion
	 */
	public function format( array $promotion ): array {
		return array(
			'uuid'                    => $promotion['uuid'],
			'title'                   => $promotion['name'],
			'type'                    => $promotion['type'] ?? null,
			'redemptions_per_voucher' => $promotion['redemptions_per_voucher'] ?? null,
			'voucher_limit'           => $promotion['voucher_limit'] ?? null,
			'limit_per_contact'       => $promotion['limit_per_contact'] ?? null,
			'expiration_duration'     => $promotion['expiration_duration'] ?? null,
			'attributes'              => $promotion['attributes'] ?? array(),
		);
	}
}
