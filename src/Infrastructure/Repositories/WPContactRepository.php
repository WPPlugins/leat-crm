<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\WPContactRepositoryInterface;

/**
 * Repository for handling WordPress contact operations.
 */
class WPContactRepository implements WPContactRepositoryInterface {

	/**
	 * Get user reward logs
	 *
	 * @param  int $wp_user_id
	 * @return array
	 */
	public function get_user_reward_logs( $wp_user_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'leat_reward_logs';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
		$query = $wpdb->prepare( "SELECT * FROM {$table_name} WHERE wp_user_id = %d", $wp_user_id );

		$cache_key   = 'leat_reward_logs_' . $wp_user_id;
		$reward_logs = wp_cache_get( $cache_key );

		if ( false === $reward_logs ) {
			$reward_logs = $wpdb->get_results( $query, ARRAY_A );
			wp_cache_set( $cache_key, $reward_logs, '', 3600 );
		}
        // phpcs:enable

		return $reward_logs;
	}

	/**
	 * Add an entry to the user's reward logs
	 *
	 * @param  int $wp_user_id
	 * @param  int $earn_rule_id
	 * @param  int $credits
	 * @return bool
	 */
	public function add_reward_log( $wp_user_id, $earn_rule_id, $credits ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'leat_reward_logs';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
		$data = [
			'wp_user_id'   => $wp_user_id,
			'earn_rule_id' => $earn_rule_id,
			'credits'      => $credits,
			'timestamp'    => current_time( 'mysql', 1 ),
		];

		$format = [
			'%d',
			'%d',
			'%d',
			'%s',
		];

		$inserted = $wpdb->insert( $table_name, $data, $format );
        // phpcs:enable

		// Clear cache after inserting new log.
		wp_cache_delete( 'leat_reward_logs_' . $wp_user_id );

		return false !== $inserted;
	}
}
