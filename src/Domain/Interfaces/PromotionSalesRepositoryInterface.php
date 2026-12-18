<?php
/**
 * Promotion sales repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Reads, from this store's own orders, what a promotion's vouchers were used on.
 *
 * @package Leat\Domain\Interfaces
 */
interface PromotionSalesRepositoryInterface {

	/**
	 * Orders that paid with a voucher code of a promotion.
	 *
	 * An order counts when it carries a coupon line whose code is the code of a local coupon that
	 * belongs to the promotion (`_leat_promotion_uuid`) and its status is a paid one. Each order's
	 * total is net of what was refunded.
	 *
	 * @param string $promotion_uuid The Leat promotion UUID.
	 * @return array{orders: int, totals: array<string, float>, truncated: bool} Totals by currency; `truncated` when the order cap was hit.
	 */
	public function get_sales( string $promotion_uuid ): array;
}
