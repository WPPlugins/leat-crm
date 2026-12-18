<?php
/**
 * Loyalty analytics formulas.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Turns the store's loyalty records into the figures of the Analytics tab.
 *
 * Pure: it is fed plain arrays and returns one, and touches neither WordPress nor the database, so
 * each formula in docs/analytics-metrics.md is tested on fixtures. Records are added one at a time,
 * so a store with many orders never holds them all in memory.
 *
 * Days are whole days in the store's timezone. The calculator covers a window that starts early
 * enough for the 90-day engagement of the first day and for the previous period of the same length.
 */
class LoyaltyAnalyticsCalculator {

	/**
	 * Days before a day that still count towards its Engaged (90d) figure.
	 */
	private const LONG_ENGAGEMENT_DAYS = 90;

	/**
	 * Days that count towards Engaged (30d).
	 */
	private const SHORT_ENGAGEMENT_DAYS = 30;

	/**
	 * Below this redemption rate the program is "too low".
	 */
	public const REDEMPTION_HEALTHY_MIN = 0.15;

	/**
	 * Above this redemption rate the program is "high".
	 */
	public const REDEMPTION_HEALTHY_MAX = 0.35;

	/**
	 * Order statuses whose points are not kept, with or without the WooCommerce prefix.
	 */
	private const POINTS_VOID_STATUSES = array( 'refunded', 'cancelled', 'failed' );

	/**
	 * Timestamp of the start of each window day, ascending.
	 *
	 * @var int[]
	 */
	private array $day_starts = array();

	/**
	 * Y-m-d of each window day.
	 *
	 * @var string[]
	 */
	private array $day_labels = array();

	/**
	 * Timestamp right after the last day of the period.
	 *
	 * @var int
	 */
	private int $window_end;

	/**
	 * Index of the first day of the period in the window.
	 *
	 * @var int
	 */
	private int $period_offset;

	/**
	 * Days in the period.
	 *
	 * @var int
	 */
	private int $period_days;

	/**
	 * Members: user ID => join timestamp.
	 *
	 * @var array<int, int>
	 */
	private array $members;

	/**
	 * Paid order statuses, without the "wc-" prefix.
	 *
	 * @var array<string, bool>
	 */
	private array $paid_statuses;

	/**
	 * Per-day sums over the window, keyed by series name.
	 *
	 * @var array<string, array<int, float>>
	 */
	private array $daily = array();

	/**
	 * Member activity: user ID => window day index => true.
	 *
	 * @var array<int, array<int, bool>>
	 */
	private array $activity = array();

	/**
	 * Paid orders in the period per customer: key => [ is member, order count ].
	 *
	 * @var array<string, array{0: bool, 1: int}>
	 */
	private array $customers = array();

	/**
	 * Paid orders up to the end of the period per user ID.
	 *
	 * @var array<int, int>
	 */
	private array $lifetime_orders = array();

	/**
	 * Constructor.
	 *
	 * @param string        $start          First day of the period, Y-m-d.
	 * @param string        $end            Last day of the period, Y-m-d.
	 * @param \DateTimeZone $timezone       The store's timezone.
	 * @param array         $members        User ID => join timestamp, for every current member.
	 * @param string[]      $paid_statuses  Paid order statuses (with or without "wc-").
	 * @throws \InvalidArgumentException When the dates are not valid or the end is before the start.
	 */
	public function __construct( string $start, string $end, \DateTimeZone $timezone, array $members, array $paid_statuses ) {
		$first = \DateTimeImmutable::createFromFormat( '!Y-m-d', $start, $timezone );
		$last  = \DateTimeImmutable::createFromFormat( '!Y-m-d', $end, $timezone );

		if ( ! $first || ! $last || $first->format( 'Y-m-d' ) !== $start || $last->format( 'Y-m-d' ) !== $end || $last < $first ) {
			throw new \InvalidArgumentException( 'The period must be two Y-m-d dates, the start on or before the end.' );
		}

		$this->period_days   = self::days_between( $first, $last ) + 1;
		$this->period_offset = max( self::LONG_ENGAGEMENT_DAYS - 1, $this->period_days );

		$day = $first->modify( '-' . $this->period_offset . ' days' );
		for ( $i = 0; $i < $this->period_offset + $this->period_days; $i++ ) {
			$this->day_starts[] = $day->getTimestamp();
			$this->day_labels[] = $day->format( 'Y-m-d' );
			$day                = $day->modify( '+1 day' );
		}
		$this->window_end = $day->getTimestamp();

		$this->members = array();
		foreach ( $members as $user_id => $joined ) {
			$this->members[ (int) $user_id ] = (int) $joined;
		}

		$this->paid_statuses = array();
		foreach ( $paid_statuses as $status ) {
			$this->paid_statuses[ self::bare_status( (string) $status ) ] = true;
		}

		foreach ( array( 'revenue', 'orders', 'member_revenue', 'member_orders', 'points_earned', 'points_redeemed', 'rewards_redeemed' ) as $series ) {
			$this->daily[ $series ] = array_fill( 0, count( $this->day_starts ), 0.0 );
		}
	}

	/**
	 * UTC timestamp where the window starts: the earliest record that can change the figures.
	 *
	 * @return int
	 */
	public function window_start(): int {
		return $this->day_starts[0];
	}

	/**
	 * UTC timestamp right after the last day of the period.
	 *
	 * @return int
	 */
	public function window_end(): int {
		return $this->window_end;
	}

	/**
	 * Add one order (not a refund).
	 *
	 * Keys: customer_id (WordPress user ID, 0 for guests), email (billing email), status, created
	 * (UTC timestamp the order was placed), total, refunded (sum of its refunds), points (recorded as
	 * awarded) and points_withdrawn (whether they were taken back).
	 *
	 * @param array $order Order row.
	 * @return void
	 */
	public function add_order( array $order ): void {
		$day = $this->day_index( (int) ( $order['created'] ?? 0 ) );
		if ( null === $day ) {
			return;
		}

		$status      = self::bare_status( (string) ( $order['status'] ?? '' ) );
		$customer_id = (int) ( $order['customer_id'] ?? 0 );

		$points = (int) ( $order['points'] ?? 0 );
		if ( $points > 0 && empty( $order['points_withdrawn'] ) && ! in_array( $status, self::POINTS_VOID_STATUSES, true ) ) {
			$this->daily['points_earned'][ $day ] += $points;
		}

		if ( ! isset( $this->paid_statuses[ $status ] ) ) {
			return;
		}

		$net       = max( 0.0, (float) ( $order['total'] ?? 0 ) - abs( (float) ( $order['refunded'] ?? 0 ) ) );
		$is_member = $customer_id > 0 && isset( $this->members[ $customer_id ] );
		// A member's order counts as a member order from the moment they joined.
		$member_order = $is_member && (int) $order['created'] >= $this->members[ $customer_id ];

		$this->daily['revenue'][ $day ] += $net;
		++$this->daily['orders'][ $day ];

		if ( $member_order ) {
			$this->daily['member_revenue'][ $day ] += $net;
			++$this->daily['member_orders'][ $day ];
			$this->activity[ $customer_id ][ $day ] = true;
		}

		if ( $day < $this->period_offset ) {
			return;
		}

		$key = $this->customer_key( $customer_id, (string) ( $order['email'] ?? '' ) );
		if ( null === $key ) {
			return;
		}

		if ( ! isset( $this->customers[ $key ] ) ) {
			$this->customers[ $key ] = array( $is_member, 0 );
		}
		++$this->customers[ $key ][1];
	}

	/**
	 * Add one reward log row: points for an order (earn rule 0) or a claimed earn rule.
	 *
	 * Keys: user_id, earn_rule_id (0 for an order's points), credits and created (UTC timestamp).
	 *
	 * @param array $log Reward log row.
	 * @return void
	 */
	public function add_reward_log( array $log ): void {
		$day = $this->day_index( (int) ( $log['created'] ?? 0 ) );
		if ( null === $day ) {
			return;
		}

		// Order points are counted from the order, where guests' points are recorded too.
		if ( (int) ( $log['earn_rule_id'] ?? 0 ) > 0 ) {
			$this->daily['points_earned'][ $day ] += max( 0, (int) ( $log['credits'] ?? 0 ) );
		}

		$this->add_member_activity( (int) ( $log['user_id'] ?? 0 ), (int) $log['created'], $day );
	}

	/**
	 * Add one redeemed reward (a reward coupon).
	 *
	 * Keys: user_id (0 when unknown), credits (what the reward cost) and created (UTC timestamp).
	 *
	 * @param array $redemption Redemption row.
	 * @return void
	 */
	public function add_redemption( array $redemption ): void {
		$day = $this->day_index( (int) ( $redemption['created'] ?? 0 ) );
		if ( null === $day ) {
			return;
		}

		$this->daily['points_redeemed'][ $day ] += max( 0, (int) ( $redemption['credits'] ?? 0 ) );
		++$this->daily['rewards_redeemed'][ $day ];

		$this->add_member_activity( (int) ( $redemption['user_id'] ?? 0 ), (int) $redemption['created'], $day );
	}

	/**
	 * Set how many paid orders each customer placed up to the end of the period.
	 *
	 * @param array<int, int> $counts User ID => paid orders.
	 * @return void
	 */
	public function set_lifetime_order_counts( array $counts ): void {
		$this->lifetime_orders = array();
		foreach ( $counts as $user_id => $count ) {
			$this->lifetime_orders[ (int) $user_id ] = (int) $count;
		}
	}

	/**
	 * The report.
	 *
	 * @return array
	 */
	public function result(): array {
		$period   = $this->period_range();
		$previous = $this->previous_range();

		$totals        = $this->member_totals();
		$engaged_short = $this->engaged_series( self::SHORT_ENGAGEMENT_DAYS );
		$engaged_long  = $this->engaged_series( self::LONG_ENGAGEMENT_DAYS );

		$last  = $this->period_offset + $this->period_days - 1;
		$start = $this->period_offset;

		$total_members  = $totals[ $last ];
		$before_members = $totals[ $start - 1 ];
		$new_members    = $total_members - $before_members;

		$earned         = $this->sum( 'points_earned', $period );
		$redeemed       = $this->sum( 'points_redeemed', $period );
		$revenue        = $this->sum( 'revenue', $period );
		$member_revenue = $this->sum( 'member_revenue', $period );
		$orders         = (int) $this->sum( 'orders', $period );
		$member_orders  = (int) $this->sum( 'member_orders', $period );

		$prev_earned         = $this->sum( 'points_earned', $previous );
		$prev_redeemed       = $this->sum( 'points_redeemed', $previous );
		$prev_revenue        = $this->sum( 'revenue', $previous );
		$prev_member_revenue = $this->sum( 'member_revenue', $previous );

		$redemption_rate = self::ratio( $redeemed, $earned );
		$revenue_share   = self::ratio( $member_revenue, $revenue );

		$days = array();
		for ( $i = $start; $i <= $last; $i++ ) {
			$days[] = array(
				'date'             => $this->day_labels[ $i ],
				'total_members'    => $totals[ $i ],
				'new_members'      => $totals[ $i ] - $totals[ $i - 1 ],
				'engaged_30d'      => $engaged_short[ $i ],
				'engaged_90d'      => $engaged_long[ $i ],
				'points_earned'    => (int) $this->daily['points_earned'][ $i ],
				'points_redeemed'  => (int) $this->daily['points_redeemed'][ $i ],
				'rewards_redeemed' => (int) $this->daily['rewards_redeemed'][ $i ],
				'revenue'          => round( $this->daily['revenue'][ $i ], 2 ),
				'member_revenue'   => round( $this->daily['member_revenue'][ $i ], 2 ),
				'orders'           => (int) $this->daily['orders'][ $i ],
				'member_orders'    => (int) $this->daily['member_orders'][ $i ],
			);
		}

		return array(
			'period'    => array(
				'start' => $this->day_labels[ $start ],
				'end'   => $this->day_labels[ $last ],
				'days'  => $this->period_days,
			),
			'members'   => array(
				'total'         => $total_members,
				'total_before'  => $before_members,
				'total_change'  => self::change( $total_members, $before_members ),
				'new'           => $new_members,
				'engaged_30d'   => $engaged_short[ $last ],
				'engaged_90d'   => $engaged_long[ $last ],
				'engaged_share' => self::ratio( $engaged_long[ $last ], $total_members ),
				'funnel'        => $this->funnel(),
			),
			'points'    => array(
				'earned'                   => (int) $earned,
				'redeemed'                 => (int) $redeemed,
				'rewards_redeemed'         => (int) $this->sum( 'rewards_redeemed', $period ),
				'redemption_rate'          => $redemption_rate,
				'redemption_status'        => self::redemption_status( $redemption_rate ),
				'earned_change'            => self::change( $earned, $prev_earned ),
				'redeemed_change'          => self::change( $redeemed, $prev_redeemed ),
				'previous_redemption_rate' => self::ratio( $prev_redeemed, $prev_earned ),
			),
			'retention' => $this->retention(),
			'revenue'   => array(
				'member_revenue'        => round( $member_revenue, 2 ),
				'total_revenue'         => round( $revenue, 2 ),
				'share'                 => $revenue_share,
				'member_orders'         => $member_orders,
				'orders'                => $orders,
				'member_aov'            => self::average( $member_revenue, $member_orders ),
				'non_member_aov'        => self::average( $revenue - $member_revenue, $orders - $member_orders ),
				'member_revenue_change' => self::change( $member_revenue, $prev_member_revenue ),
				'total_revenue_change'  => self::change( $revenue, $prev_revenue ),
			),
			'days'      => $days,
		);
	}

	/**
	 * Redemption status for a rate.
	 *
	 * @param float|null $rate Redemption rate, null when no points were earned.
	 * @return string|null "low", "healthy" or "high"; null without a rate.
	 */
	public static function redemption_status( ?float $rate ): ?string {
		if ( null === $rate ) {
			return null;
		}

		if ( $rate < self::REDEMPTION_HEALTHY_MIN ) {
			return 'low';
		}

		return $rate > self::REDEMPTION_HEALTHY_MAX ? 'high' : 'healthy';
	}

	/**
	 * Record that a member did something on a day.
	 *
	 * @param int $user_id WordPress user ID.
	 * @param int $created UTC timestamp.
	 * @param int $day     Window day index.
	 * @return void
	 */
	private function add_member_activity( int $user_id, int $created, int $day ): void {
		if ( $user_id > 0 && isset( $this->members[ $user_id ] ) && $created >= $this->members[ $user_id ] ) {
			$this->activity[ $user_id ][ $day ] = true;
		}
	}

	/**
	 * Members at the end of each window day, with index -1 for the day before the window.
	 *
	 * @return array<int, int>
	 */
	private function member_totals(): array {
		$count = count( $this->day_starts );
		$joins = array_fill( 0, $count, 0 );
		$base  = 0;

		foreach ( $this->members as $joined ) {
			if ( $joined < $this->day_starts[0] ) {
				++$base;
				continue;
			}

			$day = $this->day_index( $joined );
			if ( null !== $day ) {
				++$joins[ $day ];
			}
		}

		$totals = array( -1 => $base );
		$total  = $base;
		for ( $i = 0; $i < $count; $i++ ) {
			$total       += $joins[ $i ];
			$totals[ $i ] = $total;
		}

		return $totals;
	}

	/**
	 * Members with activity in the trailing window ending on each day.
	 *
	 * Each activity keeps its member engaged for the length of the window. Overlapping stretches of
	 * one member are merged, then a running sum counts the members engaged on each day.
	 *
	 * @param int $length Window length in days.
	 * @return array<int, int>
	 */
	private function engaged_series( int $length ): array {
		$count = count( $this->day_starts );
		$delta = array_fill( 0, $count + 1, 0 );

		foreach ( $this->activity as $days ) {
			$days = array_keys( $days );
			sort( $days );

			$from = null;
			$to   = null;
			foreach ( $days as $day ) {
				if ( null !== $to && $day <= $to + 1 ) {
					$to = max( $to, $day + $length - 1 );
					continue;
				}

				if ( null !== $from ) {
					++$delta[ $from ];
					--$delta[ min( $count, $to + 1 ) ];
				}

				$from = $day;
				$to   = $day + $length - 1;
			}

			if ( null !== $from ) {
				++$delta[ $from ];
				--$delta[ min( $count, $to + 1 ) ];
			}
		}

		$series  = array();
		$running = 0;
		for ( $i = 0; $i < $count; $i++ ) {
			$running     += $delta[ $i ];
			$series[ $i ] = $running;
		}

		return $series;
	}

	/**
	 * Activation funnel over the members at the end of the period.
	 *
	 * @return array
	 */
	private function funnel(): array {
		$members = 0;
		$steps   = array(
			1 => 0,
			2 => 0,
			3 => 0,
		);

		foreach ( $this->members as $user_id => $joined ) {
			if ( $joined >= $this->window_end ) {
				continue;
			}

			++$members;
			$orders = $this->lifetime_orders[ $user_id ] ?? 0;
			foreach ( array_keys( $steps ) as $step ) {
				if ( $orders >= $step ) {
					++$steps[ $step ];
				}
			}
		}

		return array(
			array(
				'step'  => 'members',
				'count' => $members,
				'share' => $members > 0 ? 1.0 : null,
			),
			array(
				'step'  => 'ordered',
				'count' => $steps[1],
				'share' => self::ratio( $steps[1], $members ),
			),
			array(
				'step'  => 'ordered_2',
				'count' => $steps[2],
				'share' => self::ratio( $steps[2], $members ),
			),
			array(
				'step'  => 'ordered_3',
				'count' => $steps[3],
				'share' => self::ratio( $steps[3], $members ),
			),
		);
	}

	/**
	 * Repeat-purchase comparison of members and non-members in the period.
	 *
	 * @return array
	 */
	private function retention(): array {
		$groups = array(
			'members'     => array( 0, 0, 0 ),
			'non_members' => array( 0, 0, 0 ),
		);

		foreach ( $this->customers as $customer ) {
			$group = $customer[0] ? 'members' : 'non_members';
			++$groups[ $group ][0];
			$groups[ $group ][1] += $customer[1];
			if ( $customer[1] >= 2 ) {
				++$groups[ $group ][2];
			}
		}

		$result = array();
		foreach ( $groups as $group => $values ) {
			$result[ $group ] = array(
				'customers'           => $values[0],
				'orders'              => $values[1],
				'repeat_customers'    => $values[2],
				'repeat_rate'         => self::ratio( $values[2], $values[0] ),
				'orders_per_customer' => self::ratio( $values[1], $values[0] ),
			);
		}

		$member_rate = $result['members']['repeat_rate'];
		$other_rate  = $result['non_members']['repeat_rate'];

		$result['lift'] = ( null !== $member_rate && null !== $other_rate ) ? round( $member_rate - $other_rate, 4 ) : null;

		return $result;
	}

	/**
	 * Index of the window day a timestamp falls on.
	 *
	 * @param int $timestamp UTC timestamp.
	 * @return int|null Null outside the window.
	 */
	private function day_index( int $timestamp ): ?int {
		if ( $timestamp < $this->day_starts[0] || $timestamp >= $this->window_end ) {
			return null;
		}

		$low  = 0;
		$high = count( $this->day_starts ) - 1;
		while ( $low < $high ) {
			$mid = intdiv( $low + $high + 1, 2 );
			if ( $this->day_starts[ $mid ] <= $timestamp ) {
				$low = $mid;
			} else {
				$high = $mid - 1;
			}
		}

		return $low;
	}

	/**
	 * Window day indexes of the period.
	 *
	 * @return array{0: int, 1: int}
	 */
	private function period_range(): array {
		return array( $this->period_offset, $this->period_offset + $this->period_days - 1 );
	}

	/**
	 * Window day indexes of the period before it, of the same length.
	 *
	 * @return array{0: int, 1: int}
	 */
	private function previous_range(): array {
		return array( $this->period_offset - $this->period_days, $this->period_offset - 1 );
	}

	/**
	 * Sum of a daily series over a range of day indexes.
	 *
	 * @param string             $series Series name.
	 * @param array{0:int,1:int} $range  First and last index.
	 * @return float
	 */
	private function sum( string $series, array $range ): float {
		$total = 0.0;
		for ( $i = $range[0]; $i <= $range[1]; $i++ ) {
			$total += $this->daily[ $series ][ $i ];
		}

		return $total;
	}

	/**
	 * Key that tells customers apart: the user ID, or the email for guests.
	 *
	 * @param int    $customer_id WordPress user ID.
	 * @param string $email       Billing email.
	 * @return string|null Null for a guest without an email.
	 */
	private function customer_key( int $customer_id, string $email ): ?string {
		if ( $customer_id > 0 ) {
			return 'u' . $customer_id;
		}

		$email = strtolower( trim( $email ) );

		return '' === $email ? null : 'e' . $email;
	}

	/**
	 * Whole days from one midnight to another, safe across DST changes.
	 *
	 * @param \DateTimeImmutable $from Earlier day.
	 * @param \DateTimeImmutable $to   Later day.
	 * @return int
	 */
	private static function days_between( \DateTimeImmutable $from, \DateTimeImmutable $to ): int {
		$utc_from = new \DateTimeImmutable( $from->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$utc_to   = new \DateTimeImmutable( $to->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );

		return (int) round( ( $utc_to->getTimestamp() - $utc_from->getTimestamp() ) / 86400 );
	}

	/**
	 * Status without the "wc-" prefix.
	 *
	 * @param string $status Order status.
	 * @return string
	 */
	private static function bare_status( string $status ): string {
		return 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
	}

	/**
	 * A share, rounded to four decimals.
	 *
	 * @param float|int $part  Part.
	 * @param float|int $whole Whole.
	 * @return float|null Null when the whole is zero.
	 */
	private static function ratio( $part, $whole ): ?float {
		return $whole > 0 ? round( $part / $whole, 4 ) : null;
	}

	/**
	 * Relative change from the previous figure.
	 *
	 * @param float|int $current  Current figure.
	 * @param float|int $previous Previous figure.
	 * @return float|null Null when there is nothing to compare with.
	 */
	private static function change( $current, $previous ): ?float {
		return $previous > 0 ? round( ( $current - $previous ) / $previous, 4 ) : null;
	}

	/**
	 * Average, rounded to cents.
	 *
	 * @param float $amount Amount.
	 * @param int   $count  Count.
	 * @return float|null Null without anything to average.
	 */
	private static function average( float $amount, int $count ): ?float {
		return $count > 0 ? round( $amount / $count, 2 ) : null;
	}
}
