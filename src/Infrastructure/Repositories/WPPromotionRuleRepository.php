<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\WPPromotionRuleRepositoryInterface;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Constants\WPPostTypes;
use Leat\Infrastructure\Formatters\WPPromotionRuleFormatter;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Constants\WPPromotionRuleMetaKeys;
use Leat\Logger;
use Leat\Utils\Coupons;
use Leat\Utils\Post;

/**
 * WPPromotionRuleRepository class.
 *
 * @package Leat\Infrastructure\Repositories
 */
class WPPromotionRuleRepository implements WPPromotionRuleRepositoryInterface {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Formatter instance.
	 *
	 * @var WPPromotionRuleFormatter
	 */
	private $formatter;

	/**
	 * Contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * Constructor.
	 *
	 * @param Logger                   $logger         The logger instance.
	 * @param WPPromotionRuleFormatter $formatter      The formatter instance.
	 * @param ContactIdentityStore     $identity_store The contact identity store.
	 */
	public function __construct( Logger $logger, WPPromotionRuleFormatter $formatter, ContactIdentityStore $identity_store ) {
		$this->logger         = $logger;
		$this->formatter      = $formatter;
		$this->identity_store = $identity_store;
	}

	/**
	 * Get a promotion rule by ID.
	 *
	 * @param  int $id The promotion rule ID.
	 * @return array|null The promotion rule or null if not found.
	 */
	public function get_by_id( $id ): ?array {
		$post = get_post( $id );

		if ( empty( $post ) || WPPostTypes::PROMOTION_RULE !== $post->post_type ) {
			return null;
		}

		return $this->formatter->format( $post );
	}

	/**
	 * Get a promotion rule by UUID.
	 *
	 * @param  string $uuid The promotion rule UUID.
	 * @return array|null The promotion rule or null if not found.
	 */
	public function get_by_uuid( $uuid ): ?array {
		$args = array(
			'post_type'      => WPPostTypes::PROMOTION_RULE,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				array(
					'key'     => '_leat_promotion_uuid',
					'value'   => $uuid,
					'compare' => '=',
				),
			),
		);

		$posts = get_posts( $args );

		if ( ! empty( $posts ) ) {
			return $this->formatter->format( $posts[0] );
		}

		return null;
	}

	/**
	 * Get all promotion rules.
	 *
	 * @param  array $status The status of the promotion rules.
	 * @return array The promotion rules.
	 */
	public function get_rules( array $status = array( 'publish' ) ): array {
		$args = array(
			'post_type'      => WPPostTypes::PROMOTION_RULE,
			'post_status'    => $status,
			'posts_per_page' => -1,
		);

		$formatted_posts = array();
		$posts           = get_posts( $args );

		foreach ( $posts as $post ) {
			$uuid = Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::UUID, null, true );

			if ( $uuid ) {
				$formatted_posts[] = $this->formatter->format( $post );
			}
		}

		return $formatted_posts;
	}

	/**
	 * Get all active promotion rules.
	 *
	 * @return array The active promotion rules.
	 */
	public function get_active_rules(): array {
		$args = array(
			'post_type'      => WPPostTypes::PROMOTION_RULE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		);

		$formatted_posts = array();
		$posts           = get_posts( $args );

		foreach ( $posts as $post ) {
			$uuid = Post::get_post_meta_data( $post->ID, WPPromotionRuleMetaKeys::UUID, null, true );

			if ( $uuid ) {
				$formatted_posts[] = $this->formatter->format( $post );
			}
		}

		return $formatted_posts;
	}

	/**
	 * Create or update a promotion rule.
	 *
	 * @param  array    $promotion The promotion data.
	 * @param  int|null $existing_post_id The existing post ID.
	 * @return void
	 */
	public function create_or_update( array $promotion, ?int $existing_post_id = null ): void {
		$post_data = array(
			'post_type'  => WPPostTypes::PROMOTION_RULE,
			'post_title' => $promotion['title'],
			'meta_input' => array(),
		);

		if ( isset( $promotion['status'] ) ) {
			$post_data['post_status'] = $promotion['status'];
		}

		// Only set UUID for new posts, not for updates.
		if ( ! $existing_post_id ) {
			$post_data['meta_input'][ WPPromotionRuleMetaKeys::UUID ] = $promotion['uuid'];
		}

		$optional_meta_fields = array(
			'label'                   => WPPromotionRuleMetaKeys::LABEL,
			'image'                   => WPPromotionRuleMetaKeys::IMAGE,
			'selected_products'       => WPPromotionRuleMetaKeys::SELECTED_PRODUCTS,
			'discount_value'          => WPPromotionRuleMetaKeys::DISCOUNT_VALUE,
			'discount_type'           => WPPromotionRuleMetaKeys::DISCOUNT_TYPE,
			'minimum_purchase_amount' => WPPromotionRuleMetaKeys::MINIMUM_PURCHASE_AMOUNT,
			'voucher_limit'           => WPPromotionRuleMetaKeys::VOUCHER_LIMIT,
			'individual_use'          => WPPromotionRuleMetaKeys::INDIVIDUAL_USE,
			'limit_per_contact'       => WPPromotionRuleMetaKeys::LIMIT_PER_CONTACT,
			'expiration_duration'     => WPPromotionRuleMetaKeys::EXPIRATION_DURATION,
			'redemptions_per_voucher' => WPPromotionRuleMetaKeys::REDEMPTIONS_PER_VOUCHER,
		);

		foreach ( $optional_meta_fields as $key => $meta_key ) {
			if ( isset( $promotion[ $key ] ) ) {
				$post_data['meta_input'][ $meta_key ] = $promotion[ $key ];
			}
		}

		if ( $existing_post_id ) {
			$post_data['ID'] = $existing_post_id;
			wp_update_post( $post_data );
		} else {
			$post_data['post_status'] = 'draft';
			wp_insert_post( $post_data );
		}
	}

	/**
	 * Delete a promotion rule.
	 *
	 * @param  string $uuid The promotion rule UUID.
	 * @return void
	 */
	public function delete( $uuid ): void {
		$args = array(
			'post_type'      => WPPostTypes::PROMOTION_RULE,
			'posts_per_page' => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				array(
					'key'     => WPPromotionRuleMetaKeys::UUID,
					'value'   => $uuid,
					'compare' => '=',
				),
			),
		);

		$posts = get_posts( $args );

		if ( ! empty( $posts ) ) {
			wp_delete_post( $posts[0]->ID );
		}
	}

	/**
	 * Handle duplicated promotion rules.
	 *
	 * @param  array $uuids The promotion rule UUIDs.
	 * @return void
	 */
	public function handle_duplicates( array $uuids ): void {
		$this->logger->info( 'Handling duplicated promotion rules for UUIDs: ' . implode( ', ', $uuids ) );

		foreach ( $uuids as $uuid ) {
			$args = array(
				'post_type'      => WPPostTypes::PROMOTION_RULE,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'posts_per_page' => -1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'     => array(
					array(
						'key'     => WPPromotionRuleMetaKeys::UUID,
						'value'   => $uuid,
						'compare' => '=',
					),
				),
			);

			$post_ids = get_posts( $args );

			if ( count( $post_ids ) > 1 ) {
				$keep_id = array_shift( $post_ids );
				$this->logger->info( "Keeping promotion rule with post ID: $keep_id for UUID: $uuid" );

				foreach ( $post_ids as $post_id ) {
					$this->logger->info( "Deleting duplicate promotion rule with post ID: $post_id for UUID: $uuid" );
					wp_delete_post( $post_id, true );
				}
			}
		}

		$this->logger->info( 'Finished handling duplicated promotion rules' );
	}

	/**
	 * Delete promotion rules with empty UUID.
	 *
	 * @return int The number of deleted promotion rules.
	 */
	public function delete_with_empty_uuid(): int {
		$args = array(
			'post_type'      => WPPostTypes::PROMOTION_RULE,
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft' ),
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => WPPromotionRuleMetaKeys::UUID,
					'value'   => '',
					'compare' => '=',
				),
				array(
					'key'     => WPPromotionRuleMetaKeys::UUID,
					'compare' => 'NOT EXISTS',
				),
			),
		);

		$posts = get_posts( $args );

		foreach ( $posts as $post ) {
			wp_delete_post( $post->ID, true );
		}

		return count( $posts );
	}


	/**
	 * Retrieves valid coupons for a specific user.
	 * Fetches and validates coupons associated with a user, checking expiration
	 * dates and usage limits.
	 *
	 * @param  int $user_id The WordPress user ID.
	 * @return array Array of valid coupon data with associated promotion rules.
	 */
	public function get_coupons_by_user_id( $user_id ): array {
		$user = get_user_by( 'id', $user_id );

		if ( ! $user || is_wp_error( $user ) ) {
			return array();
		}

		$coupon_codes = array();
		$coupons      = Coupons::get_coupons_for_user( $user, $this->identity_store->get_cached_uuid( (int) $user->ID ) );

		foreach ( $coupons as $coupon ) {
			$post_id = Post::get_post_meta_data( $coupon['id'], WCCoupons::PROMOTION_RULE_ID );

			if ( ! $post_id ) {
				// Fallback for voucher coupons that don't have a promotion rule ID stored.
				// These are created by VoucherProductService::create_basic_woocommerce_coupon.
				$voucher_uuid = Post::get_post_meta_data( $coupon['id'], WCCoupons::VOUCHER_UUID );
				if ( ! $voucher_uuid ) {
					continue;
				}

				$promotion_uuid = Post::get_post_meta_data( $coupon['id'], WCCoupons::PROMOTION_UUID );
				if ( ! $promotion_uuid ) {
					continue;
				}

				$rule = $this->get_by_uuid( $promotion_uuid );
				if ( ! $rule ) {
					continue;
				}

				$coupon_codes[] = array(
					'type' => 'promotion_rule',
					'code' => $coupon['code'],
					'rule' => $rule,
				);
				continue;
			}

			$rule = $this->get_by_id( $post_id );

			if ( ! $rule ) {
				continue;
			}

			$coupon_codes[] = array(
				'type' => 'promotion_rule',
				'code' => $coupon['code'],
				'rule' => $rule,
			);
		}

		return $coupon_codes;
	}
}
