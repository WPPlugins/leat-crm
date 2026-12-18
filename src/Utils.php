<?php
/**
 * Utility class for various helper functions.
 *
 * @package Leat\Utils
 */

namespace Leat;

/**
 * Utility class for various helper functions.
 *
 * @package Leat\Utils
 */
class Utils {
	/**
	 * Detects whether the site is running locally.
	 *
	 * True when WordPress says the environment is 'local', or when the site address's host is
	 * localhost, 127.0.0.1 or ::1, or ends in .local, .test or .localhost. The whole host is
	 * matched, so a live address that merely contains one of these words (www.localbakery.nl,
	 * shop.local-farm.com) is not local.
	 *
	 * @return bool True if the site is local, false otherwise.
	 */
	public static function is_local_site(): bool {
		if ( function_exists( 'wp_get_environment_type' ) && 'local' === wp_get_environment_type() ) {
			return true;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Same result as wp_parse_url() on PHP 7.4+, and needs no WordPress.
		$host = strtolower( trim( (string) parse_url( (string) home_url(), PHP_URL_HOST ), '[]' ) );

		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
			return true;
		}

		foreach ( array( '.local', '.test', '.localhost' ) as $suffix ) {
			if ( strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the language from the get_locale() function.
	 *
	 * @return string The language code.
	 */
	public static function get_locale_language(): string {
		$locale = get_locale();

		return explode( '_', $locale )[0];
	}
}
