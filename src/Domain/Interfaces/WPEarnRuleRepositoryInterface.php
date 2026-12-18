<?php
/**
 * Repository interface
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface WPEarnRuleRepositoryInterface
 *
 * Interface for WordPress earn rule repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPEarnRuleRepositoryInterface {

	/**
	 * Get a earn rule by ID.
	 *
	 * @param int $id The ID of the earn rule.
	 * @return array|null The earn rule data, or null if not found.
	 */
	public function get_by_id( $id ): ?array;

	/**
	 * Get all earn rules.
	 *
	 * @param array $status The status of the earn rules.
	 * @return array The earn rules.
	 */
	public function get_rules( array $status = array( 'publish' ) ): array;

	/**
	 * Retrieves earn rules by their type.
	 *
	 * @param string       $type        The earn rule type to filter by.
	 * @param string|array $post_status Optional. Post status(es) to include. Default ['publish'].
	 * @return array|null Array of formatted earn rules or null if none found.
	 */
	public function get_earn_rules_by_type( $type, $post_status = array( 'publish' ) );

	/**
	 * Get the applicable PLACE_ORDER earn rule for a given order amount.
	 *
	 * @param float $order_amount The order amount in the store's currency.
	 * @return array|null The applicable earn rule, or null if none found.
	 */
	public function get_applicable_place_order_rule( $order_amount );

	/**
	 * Check if a user has already claimed a specific earn rule.
	 *
	 * @param int $user_id      The user ID.
	 * @param int $earn_rule_id The earn rule ID.
	 * @return bool
	 */
	public function has_user_claimed_rule( $user_id, $earn_rule_id ): bool;

	/**
	 * Check if an earn rule is claimable only once.
	 *
	 * @param int $earn_rule_id The earn rule ID.
	 * @return bool
	 */
	public function is_rule_claimable_once( $earn_rule_id ): bool;

	/**
	 * Check whether an earn rule type may be claimed through the client-facing
	 * /leat/v1/earn-reward endpoint.
	 *
	 * @param string $type The earn rule type (e.g. 'PLACE_ORDER').
	 * @return bool True when the type is a manual "click to claim" rule.
	 */
	public function is_type_manually_claimable( string $type ): bool;

	/**
	 * Find the custom event earn rules that listen for an event key.
	 *
	 * @param string       $event_key   The event key, as stored by the admin form.
	 * @param string|array $post_status Optional. Post status(es) to include. Default ['publish'].
	 * @return array Formatted earn rules; empty when none match.
	 */
	public function get_custom_event_rules( string $event_key, $post_status = array( 'publish' ) ): array;

	/**
	 * Create or update a earn rule.
	 *
	 * @param array    $earn_rule The earn rule data.
	 * @param int|null $existing_post_id The existing post ID.
	 * @return int The post ID.
	 */
	public function create_or_update( array $earn_rule, ?int $existing_post_id = null ): int;
}
