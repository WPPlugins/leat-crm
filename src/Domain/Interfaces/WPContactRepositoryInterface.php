<?php
/**
 * WordPress contact repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface WPContactRepositoryInterface
 *
 * Interface for WordPress contact repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPContactRepositoryInterface {

	/**
	 * Get user reward logs
	 *
	 * @param  int $wp_user_id The WordPress user ID.
	 * @return array
	 */
	public function get_user_reward_logs( $wp_user_id );

	/**
	 * Add an entry to the user's reward logs
	 *
	 * @param  int $wp_user_id   The WordPress user ID.
	 * @param  int $earn_rule_id The earn rule ID.
	 * @param  int $credits      The number of credits to add.
	 * @return bool
	 */
	public function add_reward_log( $wp_user_id, $earn_rule_id, $credits );

	/**
	 * Remove the newest entry for a user and earn rule
	 *
	 * @param  int $wp_user_id   The WordPress user ID.
	 * @param  int $earn_rule_id The earn rule ID.
	 * @return bool Whether a row was removed.
	 */
	public function remove_reward_log( $wp_user_id, $earn_rule_id );
}
