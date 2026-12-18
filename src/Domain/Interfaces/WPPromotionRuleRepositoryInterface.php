<?php
/**
 * Repository interface
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface WPPromotionRuleRepositoryInterface
 *
 * Interface for WordPress promotion rule repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPPromotionRuleRepositoryInterface {

	/**
	 * Get a promotion rule by ID.
	 *
	 * @param int $id The ID of the promotion rule.
	 * @return array|null The promotion rule data, or null if not found.
	 */
	public function get_by_id( $id ): ?array;

	/**
	 * Get a promotion rule by UUID.
	 *
	 * @param string $uuid The UUID of the promotion rule.
	 * @return array|null The promotion rule data, or null if not found.
	 */
	public function get_by_uuid( $uuid ): ?array;

	/**
	 * Get all promotion rules.
	 *
	 * @param array $status The status of the promotion rules.
	 * @return array The promotion rules data.
	 */
	public function get_rules( array $status = array( 'publish' ) ): array;

	/**
	 * Get all active promotion rules.
	 *
	 * @return array The active promotion rules data.
	 */
	public function get_active_rules(): array;

	/**
	 * Create or update a promotion rule.
	 *
	 * @param array    $promotion The promotion rule data.
	 * @param int|null $existing_post_id The existing post ID.
	 * @return void
	 */
	public function create_or_update( array $promotion, ?int $existing_post_id = null ): void;

	/**
	 * Delete a promotion rule by UUID.
	 *
	 * @param string $uuid The UUID of the promotion rule.
	 * @return void
	 */
	public function delete( $uuid ): void;

	/**
	 * Delete a promotion rule with an empty UUID.
	 *
	 * @return int The number of deleted promotion rules.
	 */
	public function delete_with_empty_uuid(): int;

	/**
	 * Retrieves valid coupons for a specific user.
	 *
	 * @param  int $user_id The WordPress user ID.
	 * @return array Array of valid coupon data with associated promotion rules.
	 */
	public function get_coupons_by_user_id( $user_id ): array;
}
