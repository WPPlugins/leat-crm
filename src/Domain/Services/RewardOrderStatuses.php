<?php
/**
 * The order statuses that award loyalty points, as stored in settings.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

/**
 * Reads the `reward_order_statuses` setting whatever shape it was saved in.
 *
 * It used to be a single select and is a checkboxes map now. Stored values can be:
 * - a checkboxes map, `status => 'on'|'off'`, where only `'on'` counts;
 * - a plain list of statuses;
 * - either of those as a JSON string;
 * - a bare status string, the old select's value;
 * - empty.
 *
 * No WordPress calls apart from status names, so every caller (Settings, the order
 * processor, the settings endpoint) reads the same list.
 */
final class RewardOrderStatuses {

	public const SETTING_ID = 'reward_order_statuses';

	/**
	 * The status that awards points when nothing is selected.
	 */
	public const DEFAULT_STATUS = 'completed';

	/**
	 * The selected statuses, without the "wc-" prefix, in their saved order.
	 *
	 * @param mixed $value Stored or submitted setting value.
	 * @return string[] Empty when nothing is selected.
	 */
	public static function from_setting( $value ): array {
		if ( is_string( $value ) ) {
			$value = trim( $value );
			if ( '' === $value ) {
				return array();
			}

			$decoded = json_decode( $value, true );
			if ( is_array( $decoded ) || is_string( $decoded ) ) {
				return self::from_setting( $decoded );
			}
			// Valid JSON that is no status ("true", "123", "null") is nothing selected.
			if ( JSON_ERROR_NONE === json_last_error() ) {
				return array();
			}

			return self::clean( array( $value ) );
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		if ( self::is_list( $value ) ) {
			return self::clean( $value );
		}

		$selected = array();
		foreach ( $value as $status => $state ) {
			if ( 'on' === $state || true === $state ) {
				$selected[] = (string) $status;
			}
		}

		return self::clean( $selected );
	}

	/**
	 * The checkboxes map for a list of selected statuses.
	 *
	 * @param string[] $statuses Selected statuses.
	 * @return array<string, string> `status => 'on'`.
	 */
	public static function to_map( array $statuses ): array {
		return array_fill_keys( self::clean( $statuses ), 'on' );
	}

	/**
	 * The value to store: one selected status as its bare string, more as the checkboxes map.
	 *
	 * 5.9.0 and earlier read the setting as a single select. They read a bare status correctly,
	 * but turn a map into a status no order ever reaches, so storing one status as a string keeps
	 * a rollback to those versions awarding points. Only two or more need the map.
	 *
	 * @param mixed $value Any shape {@see self::from_setting()} reads.
	 * @return string|array<string, string>
	 */
	public static function to_stored( $value ) {
		$statuses = self::from_setting( $value );

		// A slug that also reads as JSON ("2", "true") would read back as nothing selected.
		return 1 === count( $statuses ) && self::from_setting( $statuses[0] ) === $statuses ? $statuses[0] : self::to_map( $statuses );
	}

	/**
	 * The statuses' WooCommerce names, comma-separated, as plain text.
	 *
	 * @param string[] $statuses Statuses without "wc-".
	 * @return string
	 */
	public static function names( array $statuses ): string {
		$labels = function_exists( 'wc_get_order_statuses' ) ? (array) wc_get_order_statuses() : array();

		return implode(
			', ',
			array_map(
				static function ( string $status ) use ( $labels ): string {
					return (string) ( $labels[ 'wc-' . $status ] ?? $status );
				},
				$statuses
			)
		);
	}

	/**
	 * Trimmed, de-duplicated, non-empty statuses without the "wc-" prefix.
	 *
	 * @param array $statuses Statuses.
	 * @return string[]
	 */
	private static function clean( array $statuses ): array {
		$clean = array();
		foreach ( $statuses as $status ) {
			if ( ! is_string( $status ) ) {
				continue;
			}
			$status = trim( $status );
			if ( 0 === strpos( $status, 'wc-' ) ) {
				$status = substr( $status, 3 );
			}
			if ( '' !== $status && ! in_array( $status, $clean, true ) ) {
				$clean[] = $status;
			}
		}

		return $clean;
	}

	/**
	 * Whether an array is a plain list (keys 0, 1, 2 ...), as array_is_list() does on PHP 8.1.
	 *
	 * @param array $value Array.
	 * @return bool
	 */
	private static function is_list( array $value ): bool {
		return array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 );
	}
}
