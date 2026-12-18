<?php
/**
 * Feature flags
 *
 * @package Leat
 */

namespace Leat;

/**
 * Feature-flag helper.
 *
 * Flags can be modified by hooking into the `leat_feature_flags` filter or by
 * defining a `LEAT_<FLAG>_ENABLED` constant (boolean).
 *
 * @since 0.1.0
 */
class FeatureFlags {

	/**
	 * Default feature matrix.  Extend as required.
	 *
	 * @since 0.1.0
	 */
	private const DEFAULT_FLAGS = array();

	/**
	 * Check whether a feature is enabled.
	 *
	 * @since 0.1.0
	 * @param string $flag The feature flag name to check.
	 * @return bool True if the feature is enabled, false otherwise.
	 */
	public static function is_enabled( string $flag ): bool {
		$const_name = 'LEAT_' . strtoupper( $flag ) . '_ENABLED';
		if ( defined( $const_name ) ) {
			return (bool) constant( $const_name );
		}

		// Allow external code to filter feature flags.
		$filtered = apply_filters( 'leat_feature_flags', array() );

		if ( isset( $filtered[ $flag ] ) ) {
			return (bool) $filtered[ $flag ];
		}

		return self::DEFAULT_FLAGS[ $flag ] ?? false;
	}

	/**
	 * Return the complete flag map after applying filters / constant overrides.
	 *
	 * @since 0.1.0
	 */
	public static function get_all(): array {
		$flags = self::DEFAULT_FLAGS;

		// Constant overrides.
		foreach ( array_keys( $flags ) as $flag ) {
			$const_name = 'LEAT_' . strtoupper( $flag ) . '_ENABLED';
			if ( defined( $const_name ) ) {
				$flags[ $flag ] = (bool) constant( $const_name );
			}
		}

		// Filter overrides.
		$filtered = apply_filters( 'leat_feature_flags', array() );

		if ( is_array( $filtered ) ) {
			$flags = array_merge( $flags, $filtered );
		}

		return $flags;
	}
}
