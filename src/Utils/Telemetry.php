<?php
/**
 * Telemetry utility for the Leat plugin.
 *
 * @package Leat
 */

namespace Leat\Utils;

use Leat\Settings;
use Leat\Traits\ToolsConfig;

/**
 * Telemetry data collection utility.
 *
 * Collects anonymous usage data to help improve the plugin.
 * Sensitive data collection can be opted out via settings.
 *
 * @since 1.3.0
 */
class Telemetry {
	use ToolsConfig;

	/**
	 * Get all telemetry data.
	 *
	 * @since 1.3.0
	 * @return array<string,mixed> Telemetry data array.
	 */
	public static function get_telemetry_data(): array {
		$telemetry = array(
			'metadata' => self::get_non_sensitive_data(),
		);

		// Only include sensitive data if user hasn't opted out.
		$settings = null;
		if ( ! isset( $settings['telemetry_opt_out'] ) || ! $settings['telemetry_opt_out'] ) {
			$telemetry['metadata'] = array_merge(
				$telemetry['metadata'],
				self::get_sensitive_data()
			);
		}

		return $telemetry;
	}

	/**
	 * Get non-sensitive telemetry data.
	 * This data is always collected and cannot be opted out.
	 *
	 * @since 1.3.0
	 * @return array<string,mixed> Non-sensitive telemetry data.
	 */
	private static function get_non_sensitive_data(): array {
		global $wp_version;

		$data = array(
			'plugin_version'    => LEAT_VERSION,
			'wordpress_version' => $wp_version,
			'site_url'          => home_url(),
			'php_version'       => PHP_VERSION,
			'is_multisite'      => is_multisite(),
			'site_language'     => get_locale(),
			'timezone'          => wp_timezone_string(),
			'environment_type'  => wp_get_environment_type(),
		);

		// Add WooCommerce version if available.
		if ( defined( 'WC_VERSION' ) ) {
			$data['woocommerce_version'] = WC_VERSION;
		}

		// Add site domain (without path).
		$parsed_url = wp_parse_url( home_url() );
		if ( isset( $parsed_url['host'] ) ) {
			$data['site_domain'] = $parsed_url['host'];
		}

		return $data;
	}

	/**
	 * Get sensitive telemetry data.
	 * This data can be opted out via settings.
	 *
	 * @since 1.3.0
	 * @return array<string,mixed> Sensitive telemetry data.
	 */
	private static function get_sensitive_data(): array {
		$data = array();

		// Product statistics.
		$product_counts = wp_count_posts( 'product' );
		if ( $product_counts ) {
			$data['total_products']     = intval( $product_counts->publish ) + intval( $product_counts->draft );
			$data['published_products'] = intval( $product_counts->publish );
			$data['draft_products']     = intval( $product_counts->draft );
		}

		// Product categories count.
		$product_categories = wp_count_terms( 'product_cat' );
		if ( ! is_wp_error( $product_categories ) ) {
			$data['product_categories_count'] = intval( $product_categories );
		}

		// Products with descriptions.
		$cache_key = 'leat_products_with_description';

		$products_with_description = get_transient( $cache_key );

		if ( false === $products_with_description ) {
			$products_with_description = count(
				get_posts(
					array(
						'post_type'      => 'product',
						'post_status'    => array( 'publish', 'draft' ),
						'posts_per_page' => -1,
						'fields'         => 'ids',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						'meta_query'     => array(
							array(
								'key'     => 'post_content',
								'value'   => '',
								'compare' => '!=',
							),
						),
					)
				)
			);

			set_transient( $cache_key, $products_with_description, 12 * HOUR_IN_SECONDS );
		}

		$data['products_with_description'] = intval( $products_with_description );

		// Site information.
		$data['site_name']      = get_bloginfo( 'name' );
		$data['active_theme']   = wp_get_theme()->get( 'Name' );
		$data['active_plugins'] = count( get_option( 'active_plugins', array() ) );

		// Memory limits.
		$data['memory_limit']        = ini_get( 'memory_limit' );
		$data['wp_memory_limit']     = WP_MEMORY_LIMIT;
		$data['wp_max_memory_limit'] = WP_MAX_MEMORY_LIMIT;

		// Plugin usage statistics.
		$usage_stats = self::get_usage_statistics();
		if ( ! empty( $usage_stats ) ) {
			$data['usage_stats'] = $usage_stats;
		}

		return $data;
	}

	/**
	 * Get plugin usage statistics.
	 *
	 * @since 1.3.0
	 * @return array<string,mixed> Usage statistics.
	 */
	private static function get_usage_statistics(): array {
		$cache_key = 'leat_usage_stats';

		$stats = wp_cache_get( $cache_key );

		if ( false === $stats ) {
			$stats = array();

			$telemetry = new self();

			$products_with_pb_descriptions = count(
				get_posts(
					array(
						'post_type'      => 'product',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						'meta_query'     => array(
							array(
								'key'     => $telemetry->get_magic_descriptions_meta_key_delivered(),
								'compare' => 'EXISTS',
							),
						),
					)
				)
			);

			$stats['descriptions_generated'] = intval( $products_with_pb_descriptions );

			// Get last generation date.
			$last_generation = get_posts(
				array(
					'post_type'      => 'product',
					'posts_per_page' => 1,
					'orderby'        => 'meta_value',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_key'       => $telemetry->get_shared_meta_key_last_updated(),
					'order'          => 'DESC',
					'fields'         => 'ids',
				)
			);

			if ( ! empty( $last_generation ) ) {
				$last_date = get_post_meta( $last_generation[0], $telemetry->get_shared_meta_key_last_updated(), true );
				if ( $last_date ) {
					$stats['last_generation_date'] = $last_date;
				}
			}

			wp_cache_set( $cache_key, $stats, '', 12 * HOUR_IN_SECONDS );
		}

		return $stats;
	}
}
