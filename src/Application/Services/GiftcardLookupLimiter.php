<?php
/**
 * Per-IP limit on gift card code lookups.
 *
 * A gift card code lookup tells whoever makes it whether a guessed code is real, so every
 * anonymous way to make one shares this single limit: the public balance routes and the
 * check and add-to-session lookups behind GiftcardManager::check_gift_card_balance().
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Class GiftcardLookupLimiter
 *
 * @package Leat\Application\Services
 */
class GiftcardLookupLimiter {

	/**
	 * Lookups one IP address may make per window.
	 */
	private const LOOKUP_LIMIT = 10;

	/**
	 * Length of the lookup window, in seconds.
	 */
	private const LOOKUP_WINDOW_SECONDS = 600;

	/**
	 * Longest gift card code accepted.
	 */
	public const CODE_MAX_LENGTH = 64;

	/**
	 * Count a lookup against the caller's IP address.
	 *
	 * Uses REMOTE_ADDR only: a forwarded-for header is set by the client and
	 * would let it pick a fresh identity for every guess. The window is fixed
	 * from the first lookup, so it does not stretch with every attempt. The
	 * read-then-write is not atomic, so parallel requests can slip a few
	 * lookups past the limit; it bounds guessing, it is not a hard quota.
	 *
	 * @return bool False when the caller has used up the window's lookups.
	 */
	public static function consume(): bool {
		/**
		 * Filters how many gift card balance lookups one IP address may make per window.
		 *
		 * @since 5.5.0
		 *
		 * @param int $limit Lookups per window. Default 10.
		 */
		$limit = (int) apply_filters( 'leat_giftcard_balance_lookup_limit', self::LOOKUP_LIMIT );

		/**
		 * Filters the length of the gift card balance lookup window, in seconds.
		 *
		 * @since 5.5.0
		 *
		 * @param int $window Window length in seconds. Default 600.
		 */
		$window = (int) apply_filters( 'leat_giftcard_balance_lookup_window', self::LOOKUP_WINDOW_SECONDS );

		$transient = 'leat_gc_balance_' . md5( self::client_key() );
		$now       = time();
		$state     = get_transient( $transient );

		if ( ! is_array( $state ) || ! isset( $state['count'], $state['reset'] ) || (int) $state['reset'] <= $now ) {
			$state = array(
				'count' => 0,
				'reset' => $now + $window,
			);
		}

		if ( (int) $state['count'] >= $limit ) {
			return false;
		}

		++$state['count'];
		set_transient( $transient, $state, max( 1, (int) $state['reset'] - $now ) );

		return true;
	}

	/**
	 * The identity a lookup is counted against.
	 *
	 * IPv6 addresses are grouped by their /64 prefix, which is what one
	 * subscriber is usually handed, so rotating through it does not reset
	 * the count.
	 *
	 * @return string The client key.
	 */
	private static function client_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filters the client IP address gift card balance lookups are counted against.
		 *
		 * Defaults to REMOTE_ADDR. Behind a proxy or CDN that does not restore the
		 * visitor's address, every visitor shares the proxy's address; return the
		 * visitor's address from a header only your proxy can set.
		 *
		 * @since 5.5.0
		 *
		 * @param string $ip The client IP address.
		 */
		$ip = (string) apply_filters( 'leat_giftcard_balance_lookup_client_ip', $ip );

		if ( false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = (string) inet_pton( $ip );

			// An IPv4-mapped address (::ffff:a.b.c.d) is one IPv4 client, not a /64.
			if ( 0 === strpos( $packed, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
				return (string) inet_ntop( substr( $packed, 12 ) );
			}

			return bin2hex( substr( $packed, 0, 8 ) ) . '::/64';
		}

		return $ip;
	}
}
