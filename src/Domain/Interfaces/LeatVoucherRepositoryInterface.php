<?php
/**
 * Leat voucher repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatVoucherRepositoryInterface
 *
 * Interface for Leat voucher repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (VoucherFormatter
 * output, or the repository's own promotion summaries), not the raw API
 * payloads; raw-API shapes live on the formatters.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatVoucher array{
 *   uuid: string,
 *   code: string|null,
 *   status: string,
 *   contact_uuid: string|null,
 *   name: string|null,
 *   description: string|null,
 *   expiration_date: \DateTime|null,
 *   activation_date: \DateTime|null,
 *   redeemed_at: \DateTime|null,
 *   is_redeemed: bool|null,
 *   promotion: array{uuid: string|null, name: string|null},
 *   custom_attributes: array<string, mixed>
 * }
 * @phpstan-type LeatVoucherPromotionSummary array{
 *   uuid: string,
 *   name: string|null,
 *   description: string|null,
 *   type: string|null,
 *   voucher_limit: int|null,
 *   limit_per_contact: int|null,
 *   expiration_duration: int|null
 * }
 */
interface LeatVoucherRepositoryInterface {

	/**
	 * Create a new voucher in Leat.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param string|null $contact_uuid   Optional contact UUID.
	 * @return LeatVoucher|null The formatted created voucher or null on failure.
	 */
	public function create_voucher( string $promotion_uuid, ?string $contact_uuid = null ): ?array;

	/**
	 * Create a new voucher in Leat and say whether a failure was definite.
	 *
	 * A definite failure means Leat refused the request, so no voucher exists. Any other failure
	 * (a timeout, a 5xx, an unreadable answer) is ambiguous: Leat may have created the voucher.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param string|null $contact_uuid   Optional contact UUID.
	 * @return array{voucher: LeatVoucher|null, definite_failure: bool}
	 */
	public function attempt_create_voucher( string $promotion_uuid, ?string $contact_uuid = null ): array;

	/**
	 * Find a voucher by its code.
	 *
	 * @param string $code The voucher code.
	 * @return LeatVoucher|null The formatted voucher or null if not found.
	 */
	public function find_by_code( string $code ): ?array;

	/**
	 * List all promotions.
	 *
	 * Note: the live `GET /promotions` endpoint ignores `status` and `limit`
	 * query params server-side , so this returns
	 * every promotion — no active-only filtering happens.
	 *
	 * @return list<LeatVoucherPromotionSummary>|null The promotion summaries, or null on failure.
	 */
	public function list_promotions(): ?array;

	/**
	 * Deactivate a voucher.
	 *
	 * @param string $voucher_uuid The voucher UUID.
	 * @return bool Whether the voucher was deactivated successfully.
	 */
	public function deactivate_voucher( string $voucher_uuid ): bool;

	/**
	 * Read one page of a promotion's vouchers, for the promotion stats.
	 *
	 * The vouchers endpoint filters on `promotion_uuid` and `status` and honours `limit` up to 250;
	 * its meta carries `total` and `last_page`. A page of one voucher is therefore a cheap count.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param int         $page           Page, from 1.
	 * @param int         $per_page       Vouchers per page.
	 * @param string|null $status         Leat voucher status to filter on, or null for all.
	 * @return array{items: list<array<string, mixed>>, total: int, last_page: int}|null Null when Leat could not be read.
	 */
	public function get_promotion_voucher_page( string $promotion_uuid, int $page, int $per_page, ?string $status = null ): ?array;
}
