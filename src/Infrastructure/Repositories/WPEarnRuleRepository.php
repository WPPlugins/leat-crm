<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;
use Leat\Infrastructure\Constants\EarnRuleTypes;
use Leat\Infrastructure\Constants\WPPostTypes;
use Leat\Infrastructure\Constants\WPEarnRuleMetaKeys;
use Leat\Infrastructure\Formatters\WPEarnRuleFormatter;
use Leat\Logger;

/**
 * WPPEarnRuleRepository class.
 *
 * @package Leat\Infrastructure\Repositories
 */
class WPEarnRuleRepository implements WPEarnRuleRepositoryInterface {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Formatter instance.
	 *
	 * @var WPEarnRuleFormatter
	 */
	private $formatter;

	/**
	 * Constructor.
	 *
	 * @param Logger              $logger    The logger instance.
	 * @param WPEarnRuleFormatter $formatter The formatter instance.
	 */
	public function __construct( Logger $logger, WPEarnRuleFormatter $formatter ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
	}

	/**
	 * Get a earn rule by ID.
	 *
	 * @param  int $id The earn rule ID.
	 * @return array|null The earn rule or null if not found.
	 */
	public function get_by_id( $id ): ?array {
		$post = get_post( $id );

		if ( empty( $post ) || WPPostTypes::EARN_RULE !== $post->post_type ) {
			return null;
		}

		return $this->formatter->format( $post );
	}

	/**
	 * Get all earn rules.
	 *
	 * @param  array $status The status of the earn rules.
	 * @return array The earn rules.
	 */
	public function get_rules( array $status = array( 'publish' ) ): array {
		$args = array(
			'post_type'      => WPPostTypes::EARN_RULE,
			'post_status'    => $status,
			'posts_per_page' => -1,
		);

		$formatted_posts = array();
		$posts           = get_posts( $args );

		foreach ( $posts as $post ) {
			$formatted_posts[] = $this->formatter->format( $post );
		}

		return $formatted_posts;
	}

	/**
	 * Retrieves earn rules by their type.
	 *
	 * @param  string       $type        The earn rule type to filter by.
	 * @param  string|array $post_status Optional. Post status(es) to include. Default ['publish'].
	 * @return array|null Array of formatted earn rules or null if none found.
	 */
	public function get_earn_rules_by_type( $type, $post_status = array( 'publish' ) ) {
		$args = array(
			'post_type'   => WPPostTypes::EARN_RULE,
			'post_status' => $post_status,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'  => array(
				array(
					'key'   => '_leat_earn_rule_type',
					'value' => $type,
				),
			),
		);

		$posts = get_posts( $args );

		if ( empty( $posts ) ) {
			return null;
		}

		$formatted_posts = array();

		foreach ( $posts as $post ) {
			$formatted_posts[] = $this->formatter->format( $post );
		}

		return $formatted_posts;
	}

	/**
	 * Create or update a earn rule.
	 *
	 * @param  array    $earn_rule The earn rule data.
	 * @param  int|null $existing_post_id The existing post ID.
	 * @return int The post ID.
	 */
	public function create_or_update( array $earn_rule, ?int $existing_post_id = null ): int {
		$post_data = array(
			'post_type'  => WPPostTypes::EARN_RULE,
			'post_title' => $earn_rule['title'],
			'meta_input' => array(),
		);

		if ( isset( $earn_rule['status'] ) ) {
			$post_data['post_status'] = $earn_rule['status'];
		}

		$optional_meta_fields = array(
			'label'                 => WPEarnRuleMetaKeys::LABEL,
			'type'                  => WPEarnRuleMetaKeys::TYPE,
			'leatTierUuids'         => WPEarnRuleMetaKeys::LEAT_TIER_UUIDS,
			'startsAt'              => WPEarnRuleMetaKeys::STARTS_AT,
			'expiresAt'             => WPEarnRuleMetaKeys::EXPIRES_AT,
			'completed'             => WPEarnRuleMetaKeys::COMPLETED,
			'credits'               => WPEarnRuleMetaKeys::POINTS,
			'socialHandle'          => WPEarnRuleMetaKeys::SOCIAL_HANDLE,
			'excludedCollectionIds' => WPEarnRuleMetaKeys::EXCLUDED_COLLECTION_IDS,
			'excludedProductIds'    => WPEarnRuleMetaKeys::EXCLUDED_PRODUCT_IDS,
			'minimumOrderAmount'    => WPEarnRuleMetaKeys::MIN_ORDER_SUBTOTAL_CENTS,
			'icon'                  => WPEarnRuleMetaKeys::ICON,
			'linkUrl'               => WPEarnRuleMetaKeys::LINK_URL,
			'eventKey'              => WPEarnRuleMetaKeys::EVENT_KEY,
			'buttonText'            => WPEarnRuleMetaKeys::BUTTON_TEXT,
			'instructions'          => WPEarnRuleMetaKeys::INSTRUCTIONS,
		);

		foreach ( $optional_meta_fields as $key => $meta_key ) {
			if ( isset( $earn_rule[ $key ] ) ) {
				// Extract value from structured field objects (e.g., credits).
				$value = $earn_rule[ $key ];
				if ( is_array( $value ) && isset( $value['value'] ) ) {
					$value = $value['value'];
				}
				$post_data['meta_input'][ $meta_key ] = $value;
			}
		}

		if ( $existing_post_id ) {
			$post_data['ID'] = $existing_post_id;
			wp_update_post( $post_data );
			return $existing_post_id;
		} else {
			$post_data['post_status'] = 'draft';
			$post_id                  = wp_insert_post( $post_data );
			return $post_id;
		}
	}


	/**
	 * Get the applicable PLACE_ORDER earn rule for a given order amount.
	 *
	 * @param  float $order_amount The order amount in the store's currency.
	 * @return array|null The applicable earn rule, or null if none found.
	 */
	public function get_applicable_place_order_rule( $order_amount ) {
		$place_order_rules = $this->get_earn_rules_by_type( 'PLACE_ORDER' );

		if ( ! $place_order_rules ) {
			return null;
		}

		$applicable_rule = null;
		$highest_minimum = 0;

		foreach ( $place_order_rules as $rule ) {
			$minimum_order_amount = $rule['minimumOrderAmount']['value'] ?? 0;

			if ( $order_amount >= $minimum_order_amount && $minimum_order_amount > $highest_minimum ) {
				$applicable_rule = $rule;
				$highest_minimum = $minimum_order_amount;
			}
		}

		if ( ! $applicable_rule ) {
			$applicable_rule = $place_order_rules[0];
		}

		return $applicable_rule;
	}

	/**
	 * Check if a user has already claimed a specific earn rule.
	 *
	 * @param  int $user_id      The user ID.
	 * @param  int $earn_rule_id The earn rule ID.
	 * @return bool
	 */
	public function has_user_claimed_rule( $user_id, $earn_rule_id ): bool {
		$cache_key = "leat_user_claimed_rule_{$user_id}_{$earn_rule_id}";

		$cached_result = wp_cache_get( $cache_key, 'leat-crm' );
		if ( false !== $cached_result ) {
			return (bool) $cached_result;
		}

		global $wpdb;

		$table_name = $wpdb->prefix . 'leat_reward_logs';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = (bool) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal and uses wpdb->prefix which is safe
				"SELECT COUNT(*) FROM {$table_name} WHERE wp_user_id = %d AND earn_rule_id = %d",
				$user_id,
				$earn_rule_id
			)
		);

		wp_cache_set( $cache_key, $result, 'leat-crm' );

		return $result;
	}

	/**
	 * Check if an earn rule is claimable only once.
	 *
	 * @param  int $earn_rule_id The earn rule ID.
	 * @return bool
	 */
	public function is_rule_claimable_once( $earn_rule_id ): bool {
		$rule = $this->get_by_id( $earn_rule_id );
		if ( ! $rule ) {
			return false;
		}

		return in_array( $rule['type']['value'], EarnRuleTypes::ONCE_ONLY, true );
	}

	/**
	 * Check whether an earn rule type may be claimed through the client-facing
	 * /leat/v1/earn-reward endpoint.
	 *
	 * Only the "click to claim" types in EarnRuleTypes::MANUAL_CLAIM qualify.
	 * Every other type, e.g. PLACE_ORDER and CUSTOM_EVENT, is awarded
	 * server-side from a verified trigger.
	 *
	 * @param  string $type The earn rule type (e.g. 'PLACE_ORDER').
	 * @return bool True when the type is a manual "click to claim" rule.
	 */
	public function is_type_manually_claimable( string $type ): bool {
		return in_array( $type, EarnRuleTypes::MANUAL_CLAIM, true );
	}

	/**
	 * Find the custom event earn rules that listen for an event key.
	 *
	 * @param  string       $event_key   The event key, as stored by the admin form.
	 * @param  string|array $post_status Optional. Post status(es) to include. Default ['publish'].
	 * @return array Formatted earn rules; empty when none match.
	 */
	public function get_custom_event_rules( string $event_key, $post_status = array( 'publish' ) ): array {
		if ( '' === $event_key ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => WPPostTypes::EARN_RULE,
				'post_status'    => $post_status,
				'posts_per_page' => -1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'     => array(
					array(
						'key'   => WPEarnRuleMetaKeys::TYPE,
						'value' => EarnRuleTypes::CUSTOM_EVENT,
					),
					array(
						'key'   => WPEarnRuleMetaKeys::EVENT_KEY,
						'value' => $event_key,
					),
				),
			)
		);

		$formatted_posts = array();

		foreach ( $posts as $post ) {
			$formatted_posts[] = $this->formatter->format( $post );
		}

		return $formatted_posts;
	}
}
