<?php
/**
 * Voucher formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatVoucherRepositoryInterface;

/**
 * Class VoucherFormatter
 *
 * Formats voucher data from API responses.
 *
 * Only keys the plugin relies on are listed.
 * `uuid` and `status` are required: live items always carry both and the
 * formatter reads them without a default.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatVoucherRaw array{
 *   uuid: string,
 *   code?: string|null,
 *   status: string,
 *   name?: string|null,
 *   description?: string|null,
 *   expiration_date?: string|null,
 *   activation_date?: string|null,
 *   redeemed_at?: string|null,
 *   is_redeemed?: bool|null,
 *   contact?: array{uuid?: string|null}|null,
 *   promotion?: array{uuid?: string|null, name?: string|null}|null,
 *   attributes?: array<string, mixed>
 * }
 * @phpstan-import-type LeatVoucher from LeatVoucherRepositoryInterface
 */
class VoucherFormatter {

	/**
	 * Format a voucher from the API response.
	 *
	 * @param  array $voucher The raw voucher data from the API.
	 * @return LeatVoucher The formatted voucher data.
	 *
	 * @phpstan-param LeatVoucherRaw $voucher
	 */
	public function format( array $voucher ): array {
		$contact   = $voucher['contact'] ?? null;
		$promotion = $voucher['promotion'] ?? null;

		return array(
			'uuid'              => $voucher['uuid'],
			'code'              => $voucher['code'] ?? null,
			'status'            => $voucher['status'],
			'contact_uuid'      => $contact['uuid'] ?? null,
			'name'              => $voucher['name'] ?? null,
			'description'       => $voucher['description'] ?? null,
			'expiration_date'   => $this->parse_date( $voucher['expiration_date'] ?? null ),
			'activation_date'   => $this->parse_date( $voucher['activation_date'] ?? null ),
			'redeemed_at'       => $this->parse_date( $voucher['redeemed_at'] ?? null ),
			'is_redeemed'       => $voucher['is_redeemed'] ?? null,
			'promotion'         => array(
				'uuid' => $promotion['uuid'] ?? null,
				'name' => $promotion['name'] ?? null,
			),
			'custom_attributes' => $voucher['attributes'] ?? array(),
		);
	}

	/**
	 * Parse an optional API date.
	 *
	 * @param string|null $date Date string.
	 * @return \DateTime|null
	 */
	private function parse_date( ?string $date ): ?\DateTime {
		return $date ? new \DateTime( $date ) : null;
	}
}
