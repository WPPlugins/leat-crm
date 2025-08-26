<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface for WordPress Spend Rule Repository operations.
 *
 * This interface defines the contract for managing spend rules in WordPress,
 * including CRUD operations and specialized queries for spend rule functionality.
 */
interface WPSpendRuleRepositoryInterface {

	/**
	 * Retrieves a spend rule by its WordPress post ID.
	 *
	 * @param int $id The WordPress post ID of the spend rule.
	 * @return array|null Formatted spend rule data or null if not found.
	 */
	public function get_by_id( $id ): ?array;

	/**
	 * Retrieves a spend rule by its Leat UUID.
	 *
	 * @param string $uuid The Leat reward UUID to search for.
	 * @return array|null Formatted spend rule data or null if not found.
	 */
	public function get_by_uuid( $uuid ): ?array;

	/**
	 * Retrieves all spend rules with specified status.
	 *
	 * @param array $status Array of post statuses to filter by. Default ['publish'].
	 * @return array Array of formatted spend rules.
	 */
	public function get_rules( array $status = [ 'publish' ] ): array;

	/**
	 * Retrieves spend rules filtered by type and status.
	 *
	 * @param string|null $type Optional. The type of spend rule to filter by.
	 * @param array       $status Optional. Array of post statuses to include. Default ['publish'].
	 * @return array|null Array of formatted spend rules or null if none found.
	 */
	public function get_rules_by_type( $type, array $status = [ 'publish' ] ): ?array;

	/**
	 * Retrieves all active spend rules.
	 *
	 * @return array|null Array of formatted active spend rules.
	 */
	public function get_active_rules(): ?array;

	/**
	 * Creates or updates a spend rule in WordPress.
	 *
	 * @param array    $spend_rule The spend rule data to create or update.
	 * @param int|null $existing_post_id Optional. Existing post ID to update. If null, creates new post.
	 * @return void
	 */
	public function create_or_update( array $spend_rule, ?int $existing_post_id = null ): void;

	/**
	 * Creates or updates a spend rule based on a Leat reward.
	 *
	 * @param array    $reward The Leat reward data to convert to a spend rule.
	 * @param int|null $existing_post_id Optional. Existing post ID to update. If null, creates new post.
	 * @return void
	 */
	public function create_or_update_from_reward( array $reward, ?int $existing_post_id = null ): void;

	/**
	 * Deletes a spend rule by its Leat UUID.
	 *
	 * @param string $uuid The Leat reward UUID to find and delete.
	 * @return void
	 */
	public function delete_by_uuid( $uuid ): void;

	/**
	 * Gets the applicable spend rule for a given credit amount.
	 *
	 * Finds the spend rule with the highest credit cost that is still within
	 * the user's available credit amount.
	 *
	 * @param int $credit_amount The available credit amount.
	 * @return array|null The applicable spend rule, or null if none found.
	 */
	public function get_applicable_rule( $credit_amount ): ?array;
}
