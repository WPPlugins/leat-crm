<?php
/**
 * Pure date/cap/arm logic for scheduled gift card sending.
 *
 * No WordPress dependencies — unit-testable in isolation.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Class ScheduledGiftcardCalculator
 *
 * @package Leat\Application\Services
 */
class ScheduledGiftcardCalculator {

	/**
	 * Canonical stored/parsed datetime format (store-local wall clock).
	 */
	public const CANONICAL_FORMAT = 'Y-m-d H:i';

	/**
	 * Sanity cap (days) applied when the program has no expiry.
	 */
	public const NO_EXPIRY_CAP_DAYS = 365;

	/**
	 * Minimum lead time (minutes) a checkout send-date must be ahead of "now".
	 *
	 * A bare "must be in the future" check fails by seconds when a minute slips
	 * by between picking the time and submitting the order; requiring a small
	 * buffer makes the rule predictable instead of knife-edge.
	 */
	public const MIN_LEAD_MINUTES = 5;

	public const ARM_SCHEDULE           = 'schedule';
	public const ARM_SEND_NOW_NO_DATE   = 'send_now_no_date';
	public const ARM_SEND_NOW_PAST      = 'send_now_past';
	public const ARM_SEND_NOW_TOO_CLOSE = 'send_now_too_close';

	/**
	 * Validation error codes returned by validate_checkout().
	 *
	 * The calculator stays WordPress-free, so it returns a stable code (plus any
	 * params) rather than a translated string; the WP layer maps these to
	 * __()-translated, buyer-facing messages.
	 */
	public const ERROR_UNPARSEABLE = 'unparseable';
	public const ERROR_LEAD_WINDOW = 'lead_window';
	public const ERROR_BEYOND_CAP  = 'beyond_cap';

	/**
	 * Send time used for date-only delivery when the setting is empty or malformed.
	 */
	public const DEFAULT_SEND_TIME = '09:00';

	/**
	 * Date-only delivery value, as a date input submits it.
	 */
	private const DATE_ONLY_FORMAT = 'Y-m-d';

	/**
	 * Parse a user-entered datetime string in the given timezone.
	 *
	 * Accepts the canonical "Y-m-d H:i" and the HTML datetime-local "Y-m-d\TH:i".
	 *
	 * @param string       $value The raw value.
	 * @param DateTimeZone $tz    The timezone to interpret it in.
	 * @return DateTimeImmutable|null Parsed value, or null if invalid.
	 */
	public static function parse( string $value, DateTimeZone $tz ): ?DateTimeImmutable {
		$value = trim( $value );
		if ( '' === $value ) {
			return null;
		}

		$normalized = str_replace( 'T', ' ', $value );

		$dt = DateTimeImmutable::createFromFormat( self::CANONICAL_FORMAT, $normalized, $tz );
		if ( false === $dt ) {
			return null;
		}

		// Reject inputs the parser "fixed" (e.g. 2026-13-40) by round-tripping.
		if ( $dt->format( self::CANONICAL_FORMAT ) !== $normalized ) {
			return null;
		}

		return $dt;
	}

	/**
	 * A send time as "H:i", or the default when the value is empty or malformed.
	 *
	 * @param mixed $value The stored setting.
	 * @return string
	 */
	public static function send_time_or_default( $value ): string {
		if ( ! is_string( $value ) ) {
			return self::DEFAULT_SEND_TIME;
		}

		$value = trim( $value );

		return 1 === preg_match( '/^([01]\d|2[0-3]):[0-5]\d\z/', $value ) ? $value : self::DEFAULT_SEND_TIME;
	}

	/**
	 * Turn a delivery value into the canonical stored form when date-only delivery is on, before validation and storage.
	 *
	 * A bare "Y-m-d" gets the send time. A full date and time keeps its time, unless that moment
	 * is too close to act on: the buyer can't pick another time on a date-only field, so it means
	 * "as soon as possible". Anything else (garbage, a moment before today) comes back as it was,
	 * so validation treats it as always.
	 *
	 * @param string            $value                The raw submitted value.
	 * @param DateTimeZone      $tz                   Store timezone.
	 * @param string|null       $date_only_send_time  The send time ("H:i"), or null when date-only delivery is off.
	 * @param DateTimeImmutable $now                  Current instant.
	 * @param string            $existing             The line's current canonical value, whose time an unchanged date keeps.
	 * @return string The value to validate and store; '' means send right after purchase.
	 */
	public static function normalize_send_date( string $value, DateTimeZone $tz, ?string $date_only_send_time, DateTimeImmutable $now, string $existing = '' ): string {
		$value = trim( $value );
		if ( null === $date_only_send_time ) {
			return $value;
		}

		$bare = self::is_bare_date( $value );
		if ( $bare ) {
			$kept    = self::parse( $existing, $tz );
			$send_at = null !== $kept && $kept->format( self::DATE_ONLY_FORMAT ) === $value
				? $kept
				: self::at_time( $value, $date_only_send_time, $tz );
		} else {
			$send_at = self::parse( $value, $tz );
		}
		if ( null === $send_at ) {
			return $value;
		}

		// A date before today isn't one the buyer could have meant as "as soon as possible": validation refuses it.
		$today    = $now->setTimezone( $tz )->format( self::DATE_ONLY_FORMAT );
		$earliest = $now->modify( '+' . self::MIN_LEAD_MINUTES . ' minutes' );
		if ( $send_at->format( self::DATE_ONLY_FORMAT ) >= $today && $send_at < $earliest ) {
			return '';
		}

		// Formatted from the instant, not concatenated: a send time inside a daylight saving
		// gap doesn't exist that day, and parse() would refuse the literal string.
		return $bare ? $send_at->format( self::CANONICAL_FORMAT ) : $value;
	}

	/**
	 * The min and max of the delivery field.
	 *
	 * @param DateTimeImmutable $now                 Current instant, in the store's timezone.
	 * @param int               $expiration_days     Tightest program expiry (0 = no expiry).
	 * @param int               $min_remaining_days  Guaranteed remaining lifetime at delivery.
	 * @param string|null       $date_only_send_time The send time ("H:i"), or null when date-only delivery is off.
	 * @return array{min: string, max: string} "Y-m-d" when date-only, otherwise "Y-m-d\TH:i".
	 */
	public static function picker_bounds( DateTimeImmutable $now, int $expiration_days, int $min_remaining_days, ?string $date_only_send_time ): array {
		$max = self::checkout_max( $now, $expiration_days, $min_remaining_days );

		if ( null === $date_only_send_time ) {
			return array(
				'min' => $now->modify( '+' . self::MIN_LEAD_MINUTES . ' minutes' )->format( 'Y-m-d\TH:i' ),
				'max' => $max->format( 'Y-m-d\TH:i' ),
			);
		}

		$last_date = $max->format( self::DATE_ONLY_FORMAT );
		$send_at   = self::at_time( $last_date, $date_only_send_time, $max->getTimezone() );
		if ( null === $send_at || $send_at > $max ) {
			$last_date = $max->modify( '-1 day' )->format( self::DATE_ONLY_FORMAT );
		}

		return array(
			'min' => $now->format( self::DATE_ONLY_FORMAT ),
			'max' => $last_date,
		);
	}

	/**
	 * Whether a value is a real calendar date with no time.
	 *
	 * @param string $value The value.
	 * @return bool
	 */
	private static function is_bare_date( string $value ): bool {
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts ) ) {
			return false;
		}

		return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] );
	}

	/**
	 * A date at a time of day.
	 *
	 * @param string       $date "Y-m-d".
	 * @param string       $time "H:i".
	 * @param DateTimeZone $tz   The timezone.
	 * @return DateTimeImmutable|null
	 */
	private static function at_time( string $date, string $time, DateTimeZone $tz ): ?DateTimeImmutable {
		$instant = DateTimeImmutable::createFromFormat( self::CANONICAL_FORMAT, $date . ' ' . $time, $tz );

		return false === $instant ? null : $instant;
	}

	/**
	 * Whether scheduling can be offered for a program with this expiry config.
	 *
	 * @param int $expiration_days   Program expiry in days (0/negative = no expiry).
	 * @param int $min_remaining_days Guaranteed remaining lifetime at delivery.
	 * @return bool
	 */
	public static function is_scheduling_available( int $expiration_days, int $min_remaining_days ): bool {
		if ( $expiration_days <= 0 ) {
			return true;
		}

		return $expiration_days > $min_remaining_days;
	}

	/**
	 * Latest schedulable instant at checkout.
	 *
	 * Approximation: the card isn't created until trigger status, so "now" stands
	 * in for the real creation moment. The authoritative check happens at arm time
	 * (decide_arm_action) against the card's real expiry.
	 *
	 * @param DateTimeImmutable $now                The current instant.
	 * @param int               $expiration_days    Tightest program expiry in the cart (0 = no expiry).
	 * @param int               $min_remaining_days Guaranteed remaining lifetime at delivery.
	 * @return DateTimeImmutable
	 */
	public static function checkout_max( DateTimeImmutable $now, int $expiration_days, int $min_remaining_days ): DateTimeImmutable {
		$window_days = $expiration_days <= 0
			? self::NO_EXPIRY_CAP_DAYS
			: ( $expiration_days - $min_remaining_days );

		if ( $window_days < 0 ) {
			$window_days = 0;
		}

		return $now->modify( '+' . $window_days . ' days' );
	}

	/**
	 * Validate a checkout submission (advisory UX bound; arm-time is authoritative).
	 *
	 * @param string            $value              The raw submitted value (blank = immediate send).
	 * @param DateTimeZone      $tz                 Store timezone.
	 * @param int               $expiration_days    Tightest program expiry in the cart.
	 * @param int               $min_remaining_days Guaranteed remaining lifetime at delivery.
	 * @param DateTimeImmutable $now                Current instant.
	 * @return array{valid: bool, code: string|null, params: array<string, mixed>}
	 */
	public static function validate_checkout( string $value, DateTimeZone $tz, int $expiration_days, int $min_remaining_days, DateTimeImmutable $now ): array {
		if ( '' === trim( $value ) ) {
			return array(
				'valid'  => true,
				'code'   => null,
				'params' => array(),
			);
		}

		$dt = self::parse( $value, $tz );
		if ( null === $dt ) {
			return array(
				'valid'  => false,
				'code'   => self::ERROR_UNPARSEABLE,
				'params' => array(),
			);
		}

		$earliest = $now->modify( '+' . self::MIN_LEAD_MINUTES . ' minutes' );
		if ( $dt < $earliest ) {
			return array(
				'valid'  => false,
				'code'   => self::ERROR_LEAD_WINDOW,
				'params' => array( 'minutes' => self::MIN_LEAD_MINUTES ),
			);
		}

		$max = self::checkout_max( $now, $expiration_days, $min_remaining_days );
		if ( $dt > $max ) {
			return array(
				'valid'  => false,
				'code'   => self::ERROR_BEYOND_CAP,
				'params' => array( 'max' => $max->format( self::CANONICAL_FORMAT ) ),
			);
		}

		return array(
			'valid'  => true,
			'code'   => null,
			'params' => array(),
		);
	}

	/**
	 * Decide what to do when arming the send job at trigger status.
	 *
	 * Authoritative: uses the card's real expiry, not the checkout-time guess.
	 *
	 * @param DateTimeImmutable|null $send_at            Chosen send instant (null = no schedule).
	 * @param DateTimeImmutable|null $card_expiry        Card's real expiry (null = no expiry).
	 * @param int                    $min_remaining_days Guaranteed remaining lifetime at delivery.
	 * @param DateTimeImmutable      $now                Current instant.
	 * @return string One of the ARM_* constants.
	 */
	public static function decide_arm_action( ?DateTimeImmutable $send_at, ?DateTimeImmutable $card_expiry, int $min_remaining_days, DateTimeImmutable $now ): string {
		if ( null === $send_at ) {
			return self::ARM_SEND_NOW_NO_DATE;
		}

		if ( $send_at <= $now ) {
			return self::ARM_SEND_NOW_PAST;
		}

		if ( null !== $card_expiry ) {
			$latest_safe = $card_expiry->modify( '-' . $min_remaining_days . ' days' );
			if ( $send_at > $latest_safe ) {
				return self::ARM_SEND_NOW_TOO_CLOSE;
			}
		}

		return self::ARM_SCHEDULE;
	}

	/**
	 * Decide which admin-panel delivery actions apply to an order's current state.
	 *
	 * Reschedule / cancel / send-now only make sense while cards are still
	 * pending; re-send only makes sense once cards have been delivered (recovery).
	 * Withdrawn cards are dead and never actionable, so they don't appear here.
	 *
	 * @param int  $pending      Number of cards not yet sent and not withdrawn.
	 * @param int  $sent         Number of cards already emailed.
	 * @param bool $has_schedule Whether a pending scheduled send is currently armed.
	 * @return array{reschedule: bool, cancel: bool, send_now: bool, resend: bool}
	 */
	public static function panel_actions( int $pending, int $sent, bool $has_schedule ): array {
		return array(
			'reschedule' => $pending > 0,
			'cancel'     => $pending > 0 && $has_schedule,
			'send_now'   => $pending > 0,
			'resend'     => $sent > 0,
		);
	}
}
