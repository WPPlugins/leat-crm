<?php
/**
 * Earn rule field normalization.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

/**
 * Normalizes the optional fields of an earn rule: the URL its button opens,
 * the key a custom event rule listens for, the tiers it is limited to, and
 * its button text and instructions.
 *
 * Each normalize method returns the stored form of a valid value, an empty
 * value for an empty one, and null for a value that must be refused.
 *
 * @package Leat\Utils
 */
class EarnRuleFields {

	/**
	 * Longest accepted event key.
	 */
	public const EVENT_KEY_MAX_LENGTH = 100;

	/**
	 * Most tiers one earn rule can be limited to.
	 */
	public const TIER_UUIDS_MAX_COUNT = 50;

	/**
	 * Longest accepted tier UUID.
	 */
	public const TIER_UUID_MAX_LENGTH = 64;

	/**
	 * Longest accepted button text, per language.
	 */
	public const BUTTON_TEXT_MAX_LENGTH = 60;

	/**
	 * Longest accepted instructions, per language.
	 */
	public const INSTRUCTIONS_MAX_LENGTH = 500;

	/**
	 * Normalize a link URL. Only absolute http and https URLs are accepted, so
	 * a rule can never open a javascript:, data: or relative link.
	 *
	 * @param mixed $value Submitted URL.
	 * @return string|null The URL to store, '' when empty, null when invalid.
	 */
	public static function normalize_link_url( $value ): ?string {
		if ( null === $value ) {
			return '';
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		$url = trim( $value );
		if ( '' === $url ) {
			return '';
		}

		// Whitespace or control characters inside a URL are never legitimate here.
		if ( preg_match( '/[\s\x00-\x1F\x7F]/', $url ) ) {
			return null;
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return null;
		}

		if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return null;
		}

		$clean = esc_url_raw( $url, array( 'http', 'https' ) );

		return '' === $clean ? null : $clean;
	}

	/**
	 * Normalize a list of Leat tier UUIDs an earn rule is limited to.
	 *
	 * Each entry must be a tier id as Leat (or the dev fixtures) hands it out:
	 * letters, digits, dashes and underscores. Duplicates are dropped and the
	 * list is re-indexed. An empty list means every member.
	 *
	 * @param mixed $value Submitted tier UUIDs.
	 * @return string[]|null The UUIDs to store, [] when empty, null when invalid.
	 */
	public static function normalize_tier_uuids( $value ): ?array {
		if ( null === $value || '' === $value ) {
			return array();
		}

		if ( ! is_array( $value ) || count( $value ) > self::TIER_UUIDS_MAX_COUNT ) {
			return null;
		}

		$uuids = array();
		foreach ( $value as $uuid ) {
			if ( ! is_string( $uuid ) ) {
				return null;
			}

			$uuid = trim( $uuid );
			if ( '' === $uuid || strlen( $uuid ) > self::TIER_UUID_MAX_LENGTH || ! preg_match( '/^[A-Za-z0-9_-]+$/', $uuid ) ) {
				return null;
			}

			$uuids[ $uuid ] = $uuid;
		}

		return array_values( $uuids );
	}

	/**
	 * The tier UUIDs stored on an earn rule, read leniently: anything that is
	 * not a non-empty string is skipped.
	 *
	 * @param mixed $value Stored meta value.
	 * @return string[] The tier UUIDs; [] when the rule is open to every member.
	 */
	public static function stored_tier_uuids( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$uuids = array();
		foreach ( $value as $uuid ) {
			if ( is_string( $uuid ) && '' !== trim( $uuid ) ) {
				$uuids[ trim( $uuid ) ] = trim( $uuid );
			}
		}

		return array_values( $uuids );
	}

	/**
	 * Normalize a short, optionally translated, plain-text field (button text,
	 * instructions): a string, or a map of locale to string. HTML is stripped.
	 *
	 * @param mixed $value     Submitted value.
	 * @param int   $max_length Longest accepted text per locale, in characters.
	 * @param bool  $multiline  Keep line breaks (instructions) or not (button text).
	 * @return array<string, string>|string|null The value to store ('' when empty), null when invalid.
	 */
	public static function normalize_plain_text( $value, int $max_length, bool $multiline = false ) {
		if ( null === $value ) {
			return '';
		}

		if ( is_string( $value ) ) {
			return self::clean_plain_text( $value, $max_length, $multiline );
		}

		if ( ! is_array( $value ) ) {
			return null;
		}

		$clean = array();
		foreach ( $value as $locale => $text ) {
			if ( ! is_string( $locale ) || ( null !== $text && ! is_string( $text ) ) ) {
				return null;
			}

			// Same locale handling as the rule label: keep case (en_US), drop anything else.
			// "value" is refused: the repository unwraps an array with a "value" key as a field object.
			$clean_locale = (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale );
			if ( '' === $clean_locale || 'value' === strtolower( $clean_locale ) ) {
				return null;
			}

			$clean_text = self::clean_plain_text( (string) $text, $max_length, $multiline );
			if ( null === $clean_text ) {
				return null;
			}

			// A blank language is left out, so it falls back to the default text
			// (or the block's) instead of to another language.
			if ( '' !== $clean_text ) {
				$clean[ $clean_locale ] = $clean_text;
			}
		}

		// Blank in every language is the same as not set.
		return array() === $clean ? '' : $clean;
	}

	/**
	 * Strip one text down to plain text and check its length.
	 *
	 * @param string $text       Text.
	 * @param int    $max_length Longest accepted text, in characters.
	 * @param bool   $multiline  Keep line breaks.
	 * @return string|null The clean text, or null when it is too long.
	 */
	private static function clean_plain_text( string $text, int $max_length, bool $multiline ): ?string {
		$clean = $multiline ? sanitize_textarea_field( $text ) : sanitize_text_field( $text );

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $clean ) : strlen( $clean );

		return $length > $max_length ? null : $clean;
	}

	/**
	 * Normalize a custom event key: lowercase letters, digits, dashes and
	 * underscores. A key with anything else is refused rather than silently
	 * rewritten, so the key a developer types is the key that matches.
	 *
	 * @param mixed $value Submitted event key.
	 * @return string|null The key to store, '' when empty, null when invalid.
	 */
	public static function normalize_event_key( $value ): ?string {
		if ( null === $value ) {
			return '';
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		$key = strtolower( trim( $value ) );
		if ( '' === $key ) {
			return '';
		}

		if ( strlen( $key ) > self::EVENT_KEY_MAX_LENGTH || ! preg_match( '/^[a-z0-9_-]+$/', $key ) ) {
			return null;
		}

		return $key;
	}
}
