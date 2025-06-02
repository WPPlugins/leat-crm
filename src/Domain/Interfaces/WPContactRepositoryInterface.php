<?php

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
	 * @param  int $wp_user_id
	 * @return array
	 */
	public function get_user_reward_logs( $wp_user_id );

	/**
	 * Add an entry to the user's reward logs
	 *
	 * @param  int $wp_user_id
	 * @param  int $earn_rule_id
	 * @param  int $credits
	 * @return bool
	 */
	public function add_reward_log( $wp_user_id, $earn_rule_id, $credits );
}
