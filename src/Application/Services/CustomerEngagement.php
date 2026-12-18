<?php
/**
 * Engagement label of a member on the Customers list.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Turns what Leat knows about a member into one of four engagement labels, or none.
 *
 * Activity is the member's last loyalty transaction in Leat. "Ever earned" is Leat's total of
 * credits received, or a positive balance. Days are whole calendar days in the store's timezone.
 *
 * Recent activity decides first: up to and including 60 days ago is Engaged, then up to and
 * including 120 days ago is Lapsing. After that a member who never earned is Passive. A member
 * inactive for over 120 days is a Dormant earner with points, and Lapsed when they earned before
 * and have no points left. Other members get no label, such as one who has not been inactive
 * for that long because they joined recently.
 *
 * Pure: it touches neither WordPress nor Leat, apart from translating the label.
 */
final class CustomerEngagement {

	public const ENGAGED        = 'engaged';
	public const LAPSING        = 'lapsing';
	public const DORMANT_EARNER = 'dormant_earner';
	public const PASSIVE        = 'passive';
	public const LAPSED         = 'lapsed';

	/**
	 * Last day that still counts as Engaged.
	 */
	public const ENGAGED_DAYS = 60;

	/**
	 * Last day that still counts as Lapsing.
	 */
	public const LAPSING_DAYS = 120;

	/**
	 * The member's engagement.
	 *
	 * @param int|null      $last_activity    Timestamp of the last loyalty transaction, null when there is none.
	 * @param int|null      $credits_received Total credits ever received; null when not read from Leat yet.
	 * @param int|null      $credits          Current points balance.
	 * @param int           $joined           Timestamp the member joined.
	 * @param int           $now              Current timestamp.
	 * @param \DateTimeZone $timezone         Store timezone.
	 * @return string|null One of the constants, or null for no label.
	 */
	public static function classify( ?int $last_activity, ?int $credits_received, ?int $credits, int $joined, int $now, \DateTimeZone $timezone ): ?string {
		if ( null === $credits_received ) {
			return null;
		}

		if ( null !== $last_activity ) {
			$days = self::days_ago( $last_activity, $now, $timezone );
			if ( $days <= self::ENGAGED_DAYS ) {
				return self::ENGAGED;
			}
			if ( $days <= self::LAPSING_DAYS ) {
				return self::LAPSING;
			}
		}

		$points = (int) $credits;
		if ( $credits_received <= 0 && $points <= 0 ) {
			return self::PASSIVE;
		}

		// Without any transaction, a member has been inactive since joining.
		$inactive_since = null !== $last_activity ? $last_activity : $joined;
		if ( self::days_ago( $inactive_since, $now, $timezone ) <= self::LAPSING_DAYS ) {
			return null;
		}

		// Not Passive, so a member without points left has earned before.
		return $points > 0 ? self::DORMANT_EARNER : self::LAPSED;
	}

	/**
	 * The label to show for an engagement.
	 *
	 * @param string|null $engagement One of the constants, or null.
	 * @return string|null Translated label, or null for none.
	 */
	public static function label( ?string $engagement ): ?string {
		switch ( $engagement ) {
			case self::ENGAGED:
				/* translators: Engagement label of a member on the Customers list. */
				return __( 'Engaged', 'leat-crm' );
			case self::LAPSING:
				/* translators: Engagement label of a member on the Customers list. */
				return __( 'Lapsing', 'leat-crm' );
			case self::DORMANT_EARNER:
				/* translators: Engagement label of a member on the Customers list. */
				return __( 'Dormant earner', 'leat-crm' );
			case self::PASSIVE:
				/* translators: Engagement label of a member on the Customers list. */
				return __( 'Passive', 'leat-crm' );
			case self::LAPSED:
				/* translators: Engagement label of a member on the Customers list. */
				return __( 'Lapsed', 'leat-crm' );
			default:
				return null;
		}
	}

	/**
	 * Whole calendar days between a moment and now, in the store's timezone.
	 *
	 * Counts dates rather than elapsed hours, so a daylight saving change can't move a member across a boundary.
	 *
	 * @param int           $timestamp Moment.
	 * @param int           $now       Current timestamp.
	 * @param \DateTimeZone $timezone  Store timezone.
	 * @return int Negative for a moment later than today.
	 */
	private static function days_ago( int $timestamp, int $now, \DateTimeZone $timezone ): int {
		return self::day_number( $now, $timezone ) - self::day_number( $timestamp, $timezone );
	}

	/**
	 * A running number for the calendar day a moment falls on in a timezone.
	 *
	 * @param int           $timestamp Moment.
	 * @param \DateTimeZone $timezone  Timezone.
	 * @return int
	 */
	private static function day_number( int $timestamp, \DateTimeZone $timezone ): int {
		$date = ( new \DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( 'Y-m-d' );

		return (int) floor( ( new \DateTimeImmutable( $date, new \DateTimeZone( 'UTC' ) ) )->getTimestamp() / 86400 );
	}
}
