<?php
/**
 * Read model of the gift card and prepaid overviews.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Reads issued gift cards and prepaid top-ups from the order-item meta the plugin wrote.
 *
 * A "unit" is one gift card (`giftcard`) or one prepaid top-up (`prepaid`). Every unit is a raw array:
 * `meta_id`, `order_id`, `item_id`, `index` (one-based), `key_type` (`uuid` or `attempt`), `value` (the
 * stored UUID, or the attempt marker), `order_status`, `order_created` (timestamp), `billing_email`,
 * `product_id`, and the `item` and `order` meta maps. None of it calls Leat.
 */
interface GiftcardOverviewRepositoryInterface {

	public const KIND_GIFT_CARD = 'giftcard';
	public const KIND_PREPAID   = 'prepaid';

	/**
	 * How many units match.
	 *
	 * @param string   $kind   KIND_* constant.
	 * @param int|null $from   First moment (included, UTC timestamp), or null for no lower bound.
	 * @param int|null $to     Last moment (excluded, UTC timestamp), or null for no upper bound.
	 * @param string   $search Order number, card or transaction UUID, or an email address; '' for all.
	 * @return int
	 */
	public function count_units( string $kind, ?int $from, ?int $to, string $search ): int;

	/**
	 * One page of units, newest first, with the order's recipient and send-date meta.
	 *
	 * @param string   $kind   KIND_* constant.
	 * @param int|null $from   First moment (included), or null.
	 * @param int|null $to     Last moment (excluded), or null.
	 * @param string   $search See count_units().
	 * @param int      $limit  Page size.
	 * @param int      $offset Rows to skip.
	 * @return list<array<string,mixed>>
	 */
	public function get_units( string $kind, ?int $from, ?int $to, string $search, int $limit, int $offset ): array;

	/**
	 * Call back with every batch of units placed in a period (no order meta; for totals).
	 *
	 * @param string   $kind     KIND_* constant.
	 * @param int      $from     First moment (included).
	 * @param int      $to       Last moment (excluded).
	 * @param callable $callback Receives a list of units.
	 * @return void
	 */
	public function each_unit_batch( string $kind, int $from, int $to, callable $callback ): void;

	/**
	 * Units per product, over all time.
	 *
	 * @param string $kind KIND_* constant.
	 * @return array<int,int> Product ID => units.
	 */
	public function get_product_unit_counts( string $kind ): array;

	/**
	 * Whether this store issued a gift card with that UUID.
	 *
	 * @param string $uuid Card UUID.
	 * @return bool
	 */
	public function gift_card_exists( string $uuid ): bool;
}
