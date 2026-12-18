<?php
/**
 * Giftcard formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;

/**
 * Class GiftcardFormatter
 *
 * Formats giftcard data from API responses.
 *
 * Only keys the plugin relies on are listed
 * (the API sends more, e.g. `display_amount`, `type: "DIGITAL"|"PHYSICAL"`).
 * A `giftcard_program` NESTED in a giftcard response omits `active` and
 * `min_amount_in_cents` (top-level /giftcard-programs items include them),
 * so the formatter defaults for those keys are load-bearing. The live API
 * sends `settles` as a 0/1 integer, not a boolean (unread by the plugin).
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatGiftcardProgramRaw array{
 *   id?: int,
 *   uuid: string,
 *   name: string,
 *   active?: bool,
 *   card_count?: int,
 *   settles?: int|bool,
 *   expiration_days?: int|null,
 *   min_amount_in_cents?: int|null,
 *   max_amount_in_cents?: int|null,
 *   calculator_flow?: string|null
 * }
 * @phpstan-type LeatGiftcardRaw array{
 *   id?: int,
 *   uuid?: string,
 *   hash?: string,
 *   amount_in_cents?: int,
 *   expiration_date?: string|null,
 *   active?: bool,
 *   upgradeable?: bool,
 *   giftcard_program?: LeatGiftcardProgramRaw|null
 * }
 * @phpstan-import-type LeatGiftcard from LeatGiftcardRepositoryInterface
 * @phpstan-import-type LeatGiftcardProgram from LeatGiftcardRepositoryInterface
 */
class GiftcardFormatter {
	/**
	 * Format a gift card from the API response.
	 *
	 * @param array $giftcard_data The raw giftcard data from the API.
	 * @return LeatGiftcard The formatted giftcard data.
	 *
	 * @phpstan-param LeatGiftcardRaw $giftcard_data
	 */
	public function format( array $giftcard_data ): array {
		$expiration_date = ! empty( $giftcard_data['expiration_date'] )
			? new \DateTime( $giftcard_data['expiration_date'] )
			: null;

		return array(
			'id'               => $giftcard_data['id'] ?? null,
			'uuid'             => $giftcard_data['uuid'] ?? null,
			'hash'             => $giftcard_data['hash'] ?? null,
			'amount'           => (int) ( $giftcard_data['amount_in_cents'] ?? 0 ),
			'expiration_date'  => $expiration_date,
			// Absent means active: matches the API contract and RewardFormatter.
			'active'           => (bool) ( $giftcard_data['active'] ?? true ),
			'upgradeable'      => (bool) ( $giftcard_data['upgradeable'] ?? false ),
			'giftcard_program' => $this->format_giftcard_program( $giftcard_data['giftcard_program'] ?? null ),
		);
	}

	/**
	 * Format a giftcard program.
	 *
	 * @param LeatGiftcardProgramRaw|null $giftcard_program The raw giftcard program data from the API.
	 * @return LeatGiftcardProgram|null The formatted giftcard program data.
	 */
	public function format_giftcard_program( ?array $giftcard_program ) {
		if ( ! $giftcard_program ) {
			return null;
		}

		return array(
			// Absent means active: matches the API contract and RewardFormatter.
			'active'              => (bool) ( $giftcard_program['active'] ?? true ),
			'uuid'                => $giftcard_program['uuid'],
			'name'                => $giftcard_program['name'],
			'min_amount_in_cents' => isset( $giftcard_program['min_amount_in_cents'] ) ? (int) $giftcard_program['min_amount_in_cents'] : null,
			'max_amount_in_cents' => isset( $giftcard_program['max_amount_in_cents'] ) ? (int) $giftcard_program['max_amount_in_cents'] : null,
			'calculator_flow'     => $giftcard_program['calculator_flow'] ?? null,
			'expiration_days'     => isset( $giftcard_program['expiration_days'] ) ? (int) $giftcard_program['expiration_days'] : null,
		);
	}
}
