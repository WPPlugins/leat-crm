<?php
/**
 * Pure expiry-date normalization for gift cards.
 *
 * Turns whatever shape the Leat API hands back for a gift card's
 * `expiration_date` — a DateTimeInterface, a `{date, timezone}` array, or
 * nothing — into a single UTC timestamp. The timestamp is what the
 * authoritative arm-time expiry check compares against, so a parsing slip here
 * silently arms a card with the wrong (or no) expiry. No WordPress or
 * WooCommerce dependencies — unit-testable in isolation; GiftcardProductService
 * delegates here and keeps only the warning-logging policy.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Class GiftcardExpiryNormalizer
 *
 * @package Leat\Application\Services
 */
class GiftcardExpiryNormalizer {

	/**
	 * Normalize a Leat expiration_date value to a UTC timestamp.
	 *
	 * Total function: never throws. Returns null for empty input, an
	 * unrecognized shape (e.g. a bare string), or a `{date, timezone}` array
	 * whose date or timezone fails to parse. An embedded offset in the date
	 * string overrides the `timezone` key — that's standard DateTimeImmutable
	 * behaviour, and an easy expiry-correctness trap.
	 *
	 * @param mixed $expiration_date DateTimeInterface, array{date:string,timezone?:string}, or null.
	 * @return int|null UTC timestamp, or null when absent/unparseable.
	 */
	public static function to_timestamp( $expiration_date ): ?int {
		if ( empty( $expiration_date ) ) {
			return null;
		}

		if ( $expiration_date instanceof \DateTimeInterface ) {
			return $expiration_date->getTimestamp();
		}

		if ( is_array( $expiration_date ) && ! empty( $expiration_date['date'] ) ) {
			try {
				$tz = ! empty( $expiration_date['timezone'] ) ? new \DateTimeZone( $expiration_date['timezone'] ) : null;
				return ( new \DateTimeImmutable( $expiration_date['date'], $tz ) )->getTimestamp();
			} catch ( \Exception $e ) {
				return null;
			}
		}

		return null;
	}
}
