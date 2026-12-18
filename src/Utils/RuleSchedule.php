<?php
/**
 * Start and expiry windows of earn and spend rules.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

/**
 * Decides whether a rule is inside its optional start/expiry window.
 *
 * The dates are free-form strings saved with the rule (startsAt / expiresAt), read in the
 * site timezone. An empty or unparseable date means "no limit" on that side, so a malformed
 * value never hides a rule that has no usable window.
 */
class RuleSchedule {

	/**
	 * Formats with no timezone information, read in the site timezone.
	 *
	 * @var string[]
	 */
	private const LOCAL_FORMATS = array( '!Y-m-d', '!Y-m-d\TH:i', '!Y-m-d\TH:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s' );

	/**
	 * Formats that carry their own UTC offset. A trailing "Z" is rewritten to "+00:00" first.
	 *
	 * @var string[]
	 */
	private const OFFSET_FORMATS = array( '!Y-m-d\TH:iP', '!Y-m-d\TH:i:sP', '!Y-m-d\TH:i:s.uP', '!Y-m-d H:iP', '!Y-m-d H:i:sP' );

	/**
	 * Parse a stored rule date.
	 *
	 * A date without a time is a whole day in the site timezone: it starts at 00:00:00, and as an
	 * expiry it lasts until 23:59:59, so a rule that "expires on" a day is still usable that day.
	 *
	 * @param  mixed $value       The stored value.
	 * @param  bool  $end_of_day  Whether a date without a time means the end of that day.
	 * @return \DateTimeImmutable|null Null when empty or unparseable.
	 */
	public static function parse( $value, bool $end_of_day = false ): ?\DateTimeImmutable {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$value = trim( $value );
		if ( '' === $value ) {
			return null;
		}

		// The formats below take a year of up to four digits; insist on exactly four.
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}(?!\d)/', $value ) ) {
			return null;
		}

		$value = preg_replace( '/Z$/i', '+00:00', $value );
		$zone  = wp_timezone();

		foreach ( array_merge( self::LOCAL_FORMATS, self::OFFSET_FORMATS ) as $format ) {
			$date   = \DateTimeImmutable::createFromFormat( $format, $value, $zone );
			$errors = \DateTimeImmutable::getLastErrors();

			// getLastErrors() is an array on PHP < 8.2 and false when there was nothing to report.
			if ( false === $date || ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) ) {
				continue;
			}

			if ( $end_of_day && '!Y-m-d' === $format ) {
				return $date->setTime( 23, 59, 59 );
			}

			return $date;
		}

		return null;
	}

	/**
	 * Whether the moment lies inside the window. Either side may be empty.
	 *
	 * @param  mixed    $starts_at  The stored start date.
	 * @param  mixed    $expires_at The stored expiry date.
	 * @param  int|null $now        Unix timestamp to check. Defaults to the current time.
	 * @return bool
	 */
	public static function is_active( $starts_at, $expires_at, ?int $now = null ): bool {
		$now    = $now ?? time();
		$starts = self::parse( $starts_at );
		$ends   = self::parse( $expires_at, true );

		if ( $starts && $now < $starts->getTimestamp() ) {
			return false;
		}

		if ( $ends && $now > $ends->getTimestamp() ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether a formatted earn or spend rule is inside its window.
	 *
	 * @param  array    $rule A rule as returned by the repositories (startsAt / expiresAt fields).
	 * @param  int|null $now  Unix timestamp to check. Defaults to the current time.
	 * @return bool
	 */
	public static function is_rule_active( array $rule, ?int $now = null ): bool {
		return self::is_active( $rule['startsAt']['value'] ?? null, $rule['expiresAt']['value'] ?? null, $now );
	}

	/**
	 * Keep only the formatted rules that are inside their window.
	 *
	 * @param  array    $rules Formatted rules.
	 * @param  int|null $now   Unix timestamp to check. Defaults to the current time.
	 * @return array Re-indexed list.
	 */
	public static function filter_active( array $rules, ?int $now = null ): array {
		return array_values(
			array_filter(
				$rules,
				static function ( $rule ) use ( $now ) {
					return is_array( $rule ) && self::is_rule_active( $rule, $now );
				}
			)
		);
	}
}
