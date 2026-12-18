<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\DatabaseSetup;
use Leat\Domain\Interfaces\WPContactRepositoryInterface;

/**
 * Repository for handling WordPress contact operations.
 */
class WPContactRepository implements WPContactRepositoryInterface {

	/**
	 * Get user reward logs
	 *
	 * @param  int $wp_user_id The WordPress user ID.
	 * @return array The reward logs.
	 */
	public function get_user_reward_logs( $wp_user_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'leat_reward_logs';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal and uses wpdb->prefix which is safe
		$query = $wpdb->prepare( "SELECT * FROM {$table_name} WHERE wp_user_id = %d", $wp_user_id );

		$cache_key   = 'leat_reward_logs_' . $wp_user_id;
		$reward_logs = wp_cache_get( $cache_key );

		if ( false === $reward_logs ) {
			$reward_logs = $wpdb->get_results( $query, ARRAY_A );
			wp_cache_set( $cache_key, $reward_logs, '', 3600 );
		}

		return $reward_logs;
	}

	/**
	 * Add an entry to the user's reward logs
	 *
	 * Once the schema has the claim key, a second row for the same user and earn rule is refused
	 * by the database and this returns false. Rule id 0 (PLACE_ORDER) is exempt and may repeat.
	 *
	 * @param  int $wp_user_id The WordPress user ID.
	 * @param  int $earn_rule_id The earn rule ID.
	 * @param  int $credits The credits.
	 * @return bool
	 */
	public function add_reward_log( $wp_user_id, $earn_rule_id, $credits ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'leat_reward_logs';

		$data = array(
			'wp_user_id'   => $wp_user_id,
			'earn_rule_id' => $earn_rule_id,
			'credits'      => $credits,
			'timestamp'    => current_time( 'mysql', 1 ),
		);

		$format = array(
			'%d',
			'%d',
			'%d',
			'%s',
		);

		// The claim column only exists after the migration; before it the lock is the only guard.
		if ( (int) $earn_rule_id > 0 && DatabaseSetup::has_claim_key() ) {
			$data['claim_rule_id'] = $earn_rule_id;
			$format[]              = '%d';
		}

		// A refused duplicate is an expected answer here, so keep wpdb from printing it into a REST response.
		$previous = $wpdb->suppress_errors( true );
		$inserted = $wpdb->insert( $table_name, $data, $format );
		$wpdb->suppress_errors( $previous );

		// Clear cache after inserting new log.
		wp_cache_delete( 'leat_reward_logs_' . $wp_user_id );
		wp_cache_delete( "leat_user_claimed_rule_{$wp_user_id}_{$earn_rule_id}", 'leat-crm' );

		return false !== $inserted;
	}

	/**
	 * Remove the newest entry for a user and earn rule.
	 *
	 * Undoes an add_reward_log() made before the credits were issued, when issuing them failed.
	 *
	 * @param  int $wp_user_id   The WordPress user ID.
	 * @param  int $earn_rule_id The earn rule ID.
	 * @return bool Whether a row was removed.
	 */
	public function remove_reward_log( $wp_user_id, $earn_rule_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'leat_reward_logs';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal and uses wpdb->prefix which is safe.
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table_name} WHERE wp_user_id = %d AND earn_rule_id = %d ORDER BY id DESC LIMIT 1", $wp_user_id, $earn_rule_id ) );

		wp_cache_delete( 'leat_reward_logs_' . $wp_user_id );
		wp_cache_delete( "leat_user_claimed_rule_{$wp_user_id}_{$earn_rule_id}", 'leat-crm' );

		return false !== $deleted && 0 < $deleted;
	}
}
