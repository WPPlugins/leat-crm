<?php
/**
 * Loyalty analytics report.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\AnalyticsDataRepositoryInterface;

/**
 * Builds the loyalty analytics report for a period and caches it.
 *
 * The figures are defined in docs/analytics-metrics.md. A report is cached for an hour per period,
 * site and timezone; refreshing recomputes it.
 */
class LoyaltyAnalyticsService {

	/**
	 * Preset periods, in days, ending today.
	 */
	public const PRESETS = array( 7, 30, 90 );

	/**
	 * Longest custom period, in days.
	 */
	public const MAX_DAYS = 366;

	/**
	 * Cache lifetime, in seconds.
	 */
	public const CACHE_TTL = 3600;

	/**
	 * Bump to invalidate every cached report when the report changes shape.
	 */
	private const CACHE_VERSION = '1';

	/**
	 * Transient prefix.
	 */
	private const CACHE_PREFIX = 'leat_analytics_';

	/**
	 * Analytics read model.
	 *
	 * @var AnalyticsDataRepositoryInterface
	 */
	private AnalyticsDataRepositoryInterface $data;

	/**
	 * Constructor.
	 *
	 * @param AnalyticsDataRepositoryInterface $data Analytics read model.
	 */
	public function __construct( AnalyticsDataRepositoryInterface $data ) {
		$this->data = $data;
	}

	/**
	 * Work out the period asked for.
	 *
	 * @param int|null           $preset   Days ending today (7, 30 or 90), or null for a custom period.
	 * @param string|null        $start    Custom first day, Y-m-d.
	 * @param string|null        $end      Custom last day, Y-m-d.
	 * @param \DateTimeImmutable $today    Today in the store's timezone.
	 * @return array{start: string, end: string}
	 * @throws \InvalidArgumentException When the period isn't valid.
	 */
	public static function resolve_period( ?int $preset, ?string $start, ?string $end, \DateTimeImmutable $today ): array {
		$timezone = $today->getTimezone();
		$today    = $today->setTime( 0, 0 );

		if ( null !== $preset ) {
			if ( ! in_array( $preset, self::PRESETS, true ) ) {
				throw new \InvalidArgumentException( 'The period must be 7, 30 or 90 days.' );
			}

			return array(
				'start' => $today->modify( '-' . ( $preset - 1 ) . ' days' )->format( 'Y-m-d' ),
				'end'   => $today->format( 'Y-m-d' ),
			);
		}

		$first = self::parse_day( (string) $start, $timezone );
		$last  = self::parse_day( (string) $end, $timezone );

		if ( null === $first || null === $last ) {
			throw new \InvalidArgumentException( 'Choose a start and an end date.' );
		}

		if ( $last < $first ) {
			throw new \InvalidArgumentException( 'The end date must be on or after the start date.' );
		}

		if ( $last > $today ) {
			throw new \InvalidArgumentException( 'The end date cannot be in the future.' );
		}

		$days = (int) $first->diff( $last )->days + 1;
		if ( $days > self::MAX_DAYS ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- an integer constant; the REST layer returns the message as JSON.
			throw new \InvalidArgumentException( sprintf( 'Choose a period of at most %d days.', self::MAX_DAYS ) );
		}

		return array(
			'start' => $first->format( 'Y-m-d' ),
			'end'   => $last->format( 'Y-m-d' ),
		);
	}

	/**
	 * The report for a period, from the cache when it is there.
	 *
	 * @param string $start   First day, Y-m-d.
	 * @param string $end     Last day, Y-m-d.
	 * @param bool   $refresh Recompute even when cached.
	 * @return array
	 */
	public function get_report( string $start, string $end, bool $refresh = false ): array {
		$timezone = wp_timezone();
		$key      = $this->cache_key( $start, $end, $timezone );

		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				$cached['cached'] = true;
				return $cached;
			}
		}

		$report = $this->compute( $start, $end, $timezone );
		set_transient( $key, $report, self::CACHE_TTL );

		$report['cached'] = false;

		return $report;
	}

	/**
	 * Compute the report.
	 *
	 * @param string        $start    First day, Y-m-d.
	 * @param string        $end      Last day, Y-m-d.
	 * @param \DateTimeZone $timezone The store's timezone.
	 * @return array
	 */
	public function compute( string $start, string $end, \DateTimeZone $timezone ): array {
		$paid = array_map( 'strval', (array) wc_get_is_paid_statuses() );

		$calculator = new LoyaltyAnalyticsCalculator( $start, $end, $timezone, $this->data->get_member_join_times(), $paid );

		$from = $calculator->window_start();
		$to   = $calculator->window_end();

		$this->data->each_order( $from, $to, array( $calculator, 'add_order' ) );
		$this->data->each_reward_log( $from, $to, array( $calculator, 'add_reward_log' ) );
		$this->data->each_redemption( $from, $to, array( $calculator, 'add_redemption' ) );
		$calculator->set_lifetime_order_counts( $this->data->get_lifetime_order_counts( $to, $paid ) );

		$report                 = $calculator->result();
		$report['generated_at'] = gmdate( 'c' );
		$report['currency']     = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
		$report['timezone']     = $timezone->getName();

		return $report;
	}

	/**
	 * Transient key for a period on this site and timezone.
	 *
	 * @param string        $start    First day.
	 * @param string        $end      Last day.
	 * @param \DateTimeZone $timezone Timezone.
	 * @return string
	 */
	public function cache_key( string $start, string $end, \DateTimeZone $timezone ): string {
		$blog_id = function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 1;

		return self::CACHE_PREFIX . md5( implode( '|', array( self::CACHE_VERSION, $blog_id, $timezone->getName(), $start, $end ) ) );
	}

	/**
	 * Parse a Y-m-d day.
	 *
	 * @param string        $day      Day.
	 * @param \DateTimeZone $timezone Timezone.
	 * @return \DateTimeImmutable|null Null when it isn't a real Y-m-d date.
	 */
	private static function parse_day( string $day, \DateTimeZone $timezone ): ?\DateTimeImmutable {
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $day, $timezone );

		return ( $date && $date->format( 'Y-m-d' ) === $day ) ? $date : null;
	}
}
