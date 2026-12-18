<?php
/**
 * Read model for loyalty analytics.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Reads the local records the loyalty analytics are computed from.
 *
 * Every timestamp is a UTC unix timestamp. Ranges include the start and exclude the end.
 */
interface AnalyticsDataRepositoryInterface {

	/**
	 * Current members and when each joined.
	 *
	 * @return array<int, int> User ID => join timestamp.
	 */
	public function get_member_join_times(): array;

	/**
	 * Call back once per order (not refund) placed in a range, refunds included in the row.
	 *
	 * @param int      $from     Start timestamp.
	 * @param int      $to       End timestamp.
	 * @param callable $callback Receives one order row (see LoyaltyAnalyticsCalculator::add_order()).
	 * @return void
	 */
	public function each_order( int $from, int $to, callable $callback ): void;

	/**
	 * Paid orders per registered customer placed before a moment.
	 *
	 * @param int      $before        End timestamp.
	 * @param string[] $paid_statuses Paid statuses, without "wc-".
	 * @return array<int, int> User ID => paid orders.
	 */
	public function get_lifetime_order_counts( int $before, array $paid_statuses ): array;

	/**
	 * Call back once per reward log row written in a range.
	 *
	 * @param int      $from     Start timestamp.
	 * @param int      $to       End timestamp.
	 * @param callable $callback Receives one row (see LoyaltyAnalyticsCalculator::add_reward_log()).
	 * @return void
	 */
	public function each_reward_log( int $from, int $to, callable $callback ): void;

	/**
	 * Call back once per reward coupon created in a range.
	 *
	 * @param int      $from     Start timestamp.
	 * @param int      $to       End timestamp.
	 * @param callable $callback Receives one row (see LoyaltyAnalyticsCalculator::add_redemption()).
	 * @return void
	 */
	public function each_redemption( int $from, int $to, callable $callback ): void;
}
