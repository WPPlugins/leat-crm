<?php
/**
 * Interface for the WooCommerce coupons that reward redemptions issue.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Reads and changes the coupon a reward reception issued, for refunding it.
 *
 * Each reward redemption that pays out as a WooCommerce coupon stores its
 * Leat reward reception UUID on that coupon, so the two are one to one. The
 * coupon also carries the refund checkpoint for its reception.
 *
 * @phpstan-type RewardCoupon array{
 *   id: int,
 *   code: string,
 *   user_id: int,
 *   credits: int,
 *   expires_at: int|null,
 *   refund: array<string, mixed>|null
 * }
 * @phpstan-type RewardCouponUse array{
 *   order_id: int|null,
 *   order_number: string|null,
 *   order_url: string|null,
 *   order_status: string|null,
 *   order_status_label: string|null,
 *   paid: bool,
 *   returned: bool
 * }
 */
interface RewardCouponRepositoryInterface {

	/**
	 * Find the reward coupons issued for these reward receptions.
	 *
	 * @param string[] $reception_uuids Reward reception UUIDs.
	 * @return array<string, array> Reception UUID => coupon, only for receptions that have one.
	 * @phpstan-return array<string, RewardCoupon>
	 */
	public function find_by_receptions( array $reception_uuids ): array;

	/**
	 * Find the reward coupon for one reward reception, read past any cache.
	 *
	 * @param string $reception_uuid Reward reception UUID.
	 * @return array|null The coupon, or null when there is none.
	 * @phpstan-return RewardCoupon|null
	 */
	public function find_by_reception( string $reception_uuid ): ?array;

	/**
	 * How the coupon was used, if at all.
	 *
	 * A coupon counts as used when an order refund already returned (or tried
	 * to return) its points, WooCommerce counted a use, a checkout in progress
	 * holds it, or any order (whatever its status, drafts and trash included)
	 * lists it.
	 *
	 * @param int    $coupon_id The coupon ID.
	 * @param string $code      The coupon code.
	 * @param string $own_hold  A hold key this request placed, which does not count as a use.
	 * @return array|null The use, or null when the coupon was never used.
	 * @phpstan-return RewardCouponUse|null
	 */
	public function find_use( int $coupon_id, string $code, string $own_hold = '' ): ?array;

	/**
	 * Reserve the coupon's one use, the way a WooCommerce checkout does.
	 *
	 * A checkout that validated the coupon a moment earlier then fails to
	 * reserve it, and so does every later one.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return string|null The hold key, or null when it could not be reserved (in use, no usage limit, or a database error).
	 */
	public function hold( int $coupon_id ): ?string;

	/**
	 * Remove a hold this request placed.
	 *
	 * @param int    $coupon_id The coupon ID.
	 * @param string $hold_key  The key hold() returned.
	 * @return void
	 */
	public function release_hold( int $coupon_id, string $hold_key ): void;

	/**
	 * Make the coupon unusable by giving it an expiry date in the past.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return bool Whether the coupon now reads back as expired.
	 */
	public function disable( int $coupon_id ): bool;

	/**
	 * Put the coupon's expiry date back.
	 *
	 * @param int      $coupon_id  The coupon ID.
	 * @param int|null $expires_at The expiry it had before disable(), or null for none.
	 * @return bool Whether it was saved.
	 */
	public function restore( int $coupon_id, ?int $expires_at ): bool;

	/**
	 * Save the refund checkpoint on the coupon.
	 *
	 * @param int                  $coupon_id The coupon ID.
	 * @param array<string, mixed> $state     The checkpoint.
	 * @return bool Whether it reads back as saved.
	 */
	public function save_refund_state( int $coupon_id, array $state ): bool;

	/**
	 * Remove the refund checkpoint from the coupon.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return bool Whether it is gone.
	 */
	public function clear_refund_state( int $coupon_id ): bool;
}
