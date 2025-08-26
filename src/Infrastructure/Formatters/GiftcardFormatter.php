<?php

namespace Leat\Infrastructure\Formatters;

use Piggy\Api\Models\Giftcards\Giftcard;

use Piggy\Api\Models\Giftcards\GiftcardProgram;

/**
 * Class GiftcardFormatter
 *
 * Formats giftcard data from API responses.
 *
 * @package Leat\Infrastructure\Formatters
 */
class GiftcardFormatter {
	/**
	 * Format an order from the API response.
	 *
	 * @param Giftcard $giftcard_data The raw giftcard data from the API.
	 * @return array The formatted giftcard data.
	 */
	public function format( Giftcard $giftcard_data ): array {
		return [
			'id'               => $giftcard_data->getId(),
			'uuid'             => $giftcard_data->getUuid(),
			'hash'             => $giftcard_data->getHash(),
			'amount'           => $giftcard_data->getAmountInCents(),
			'expiration_date'  => $giftcard_data->getExpirationDate(),
			'active'           => $giftcard_data->isActive(),
			'upgradeable'      => $giftcard_data->isUpgradeable(),
			'giftcard_program' => $this->format_giftcard_program( $giftcard_data->getGiftcardProgram() ),
		];
	}

	/**
	 * Format a giftcard program.
	 *
	 * @param GiftcardProgram|null $giftcard_program The raw giftcard program data from the API.
	 * @return array|null The formatted giftcard program data.
	 */
	private function format_giftcard_program( ?GiftcardProgram $giftcard_program ) {
		if ( ! $giftcard_program ) {
			return null;
		}

		return [
			'uuid'   => $giftcard_program->getUuid(),
			'name'   => $giftcard_program->getName(),
			'active' => $giftcard_program->isActive(),
		];
	}
}
