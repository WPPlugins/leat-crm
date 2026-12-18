<?php
/**
 * WordPress/WooCommerce repository for reward coupons.
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\RewardCouponRepositoryInterface;
use Leat\Infrastructure\Constants\WCCoupons;

/**
 * Reads and changes the WooCommerce coupons that reward redemptions issue.
 *
 * Coupon meta is written directly instead of through WC_Coupon::save(), so a
 * save can never write back a stale usage count that a checkout changed in
 * the meantime.
 *
 * @phpstan-import-type RewardCoupon from RewardCouponRepositoryInterface
 * @phpstan-import-type RewardCouponUse from RewardCouponRepositoryInterface
 */
class WPRewardCouponRepository implements RewardCouponRepositoryInterface {

	/**
	 * Coupon meta holding the refund checkpoint.
	 */
	public const REFUND_META = WCCoupons::REWARD_REFUND;

	/**
	 * The most receptions looked up at once.
	 */
	private const MAX_LOOKUP = 100;

	/**
	 * Find the reward coupons issued for these reward receptions.
	 *
	 * @param string[] $reception_uuids Reward reception UUIDs.
	 * @return array<string, array> Reception UUID => coupon.
	 * @phpstan-return array<string, RewardCoupon>
	 */
	public function find_by_receptions( array $reception_uuids ): array {
		$uuids = array_slice( array_values( array_unique( array_filter( array_map( 'strval', $reception_uuids ) ) ) ), 0, self::MAX_LOOKUP );

		if ( array() === $uuids ) {
			return array();
		}

		$coupon_ids = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => 'any',
				'posts_per_page' => count( $uuids ) * 2,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One batched lookup per page of activity rows.
				'meta_query'     => array(
					array(
						'key'     => WCCoupons::REWARD_RECEPTION_UUID,
						'value'   => $uuids,
						'compare' => 'IN',
					),
					// Only coupons a spend rule issued.
					array(
						'key'   => '_leat_spend_rule_coupon',
						'value' => 'true',
					),
				),
			)
		);

		$coupons = array();

		foreach ( (array) $coupon_ids as $coupon_id ) {
			$coupon = $this->read( (int) $coupon_id );

			// The first coupon saved for a reception is the one it issued.
			if ( null !== $coupon && ! isset( $coupons[ $coupon['reception_uuid'] ] ) ) {
				$coupons[ $coupon['reception_uuid'] ] = $coupon['coupon'];
			}
		}

		return $coupons;
	}

	/**
	 * Find the reward coupon for one reward reception, read past any cache.
	 *
	 * @param string $reception_uuid Reward reception UUID.
	 * @return array|null
	 * @phpstan-return RewardCoupon|null
	 */
	public function find_by_reception( string $reception_uuid ): ?array {
		if ( '' === $reception_uuid ) {
			return null;
		}

		$found = $this->find_by_receptions( array( $reception_uuid ) );

		if ( ! isset( $found[ $reception_uuid ] ) ) {
			return null;
		}

		$coupon_id = $found[ $reception_uuid ]['id'];
		wp_cache_delete( $coupon_id, 'post_meta' );

		$coupon = $this->read( $coupon_id );

		return null !== $coupon ? $coupon['coupon'] : null;
	}

	/**
	 * How the coupon was used, if at all.
	 *
	 * @param int    $coupon_id The coupon ID.
	 * @param string $code      The coupon code.
	 * @param string $own_hold  A hold key this request placed, which does not count as a use.
	 * @return array|null
	 * @phpstan-return RewardCouponUse|null
	 */
	public function find_use( int $coupon_id, string $code, string $own_hold = '' ): ?array {
		global $wpdb;

		// An order refund already returned, or tried to return, this reward's points (#211).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must be read past the meta cache.
		$returned_for = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id DESC LIMIT 1", $coupon_id, WCCoupons::REWARD_POINTS_RETURNED ) );

		if ( null !== $returned_for ) {
			$use             = $this->describe_order( (int) $returned_for );
			$use['returned'] = true;

			return $use;
		}

		$order_id = $this->find_order_with_code( $code );

		if ( null !== $order_id ) {
			return $this->describe_order( $order_id );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The count must be read past the meta cache.
		$usage_count = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = 'usage_count' LIMIT 1", $coupon_id ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live holds and recorded uses must be read past the meta cache.
		$holds = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(meta_id) FROM {$wpdb->postmeta} WHERE post_id = %d AND ( meta_key = '_used_by' OR ( meta_key LIKE %s AND meta_key > %s AND meta_key <> %s ) )",
				$coupon_id,
				$wpdb->esc_like( '_coupon_held_' ) . '%',
				'_coupon_held_' . time(),
				$own_hold
			)
		);

		if ( (int) $usage_count > 0 || (int) $holds > 0 ) {
			return array(
				'order_id'           => null,
				'order_number'       => null,
				'order_url'          => null,
				'order_status'       => null,
				'order_status_label' => null,
				'paid'               => false,
				'returned'           => false,
			);
		}

		return null;
	}

	/**
	 * Reserve the coupon's one use, the way a WooCommerce checkout does.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return string|null
	 */
	public function hold( int $coupon_id ): ?string {
		try {
			$coupon     = new \WC_Coupon( $coupon_id );
			$data_store = $coupon->get_data_store();

			if ( ! $coupon->get_id() || ! is_object( $data_store ) || ! is_callable( array( $data_store, 'check_and_hold_coupon' ) ) ) {
				return null;
			}

			$key = $data_store->check_and_hold_coupon( $coupon );
		} catch ( \Throwable $e ) {
			return null;
		}

		return is_string( $key ) && '' !== $key ? $key : null;
	}

	/**
	 * Remove a hold this request placed.
	 *
	 * @param int    $coupon_id The coupon ID.
	 * @param string $hold_key  The key hold() returned.
	 * @return void
	 */
	public function release_hold( int $coupon_id, string $hold_key ): void {
		if ( '' !== $hold_key ) {
			delete_post_meta( $coupon_id, $hold_key );
		}
	}

	/**
	 * Make the coupon unusable by giving it an expiry date in the past.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return bool
	 */
	public function disable( int $coupon_id ): bool {
		$expired = time() - 86400;

		update_post_meta( $coupon_id, 'date_expires', (string) $expired );
		clean_post_cache( $coupon_id );

		$stored = $this->read_meta_uncached( $coupon_id, 'date_expires' );

		return is_numeric( $stored ) && (int) $stored > 0 && (int) $stored <= time();
	}

	/**
	 * Put the coupon's expiry date back.
	 *
	 * @param int      $coupon_id  The coupon ID.
	 * @param int|null $expires_at The expiry it had before disable(), or null for none.
	 * @return bool
	 */
	public function restore( int $coupon_id, ?int $expires_at ): bool {
		if ( null === $expires_at || $expires_at <= 0 ) {
			delete_post_meta( $coupon_id, 'date_expires' );
		} else {
			update_post_meta( $coupon_id, 'date_expires', (string) $expires_at );
		}

		clean_post_cache( $coupon_id );

		$stored = $this->read_meta_uncached( $coupon_id, 'date_expires' );

		return null === $expires_at || $expires_at <= 0 ? ( null === $stored || '' === $stored ) : (string) $expires_at === $stored;
	}

	/**
	 * Save the refund checkpoint on the coupon.
	 *
	 * @param int                  $coupon_id The coupon ID.
	 * @param array<string, mixed> $state     The checkpoint.
	 * @return bool
	 */
	public function save_refund_state( int $coupon_id, array $state ): bool {
		update_post_meta( $coupon_id, self::REFUND_META, $state );
		wp_cache_delete( $coupon_id, 'post_meta' );

		$stored = get_post_meta( $coupon_id, self::REFUND_META, true );

		return is_array( $stored ) && ( $stored['state'] ?? null ) === ( $state['state'] ?? null );
	}

	/**
	 * Remove the refund checkpoint from the coupon.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return bool
	 */
	public function clear_refund_state( int $coupon_id ): bool {
		delete_post_meta( $coupon_id, self::REFUND_META );
		wp_cache_delete( $coupon_id, 'post_meta' );

		return '' === get_post_meta( $coupon_id, self::REFUND_META, true );
	}

	/**
	 * Read one reward coupon.
	 *
	 * @param int $coupon_id The coupon ID.
	 * @return array{reception_uuid: string, coupon: array}|null
	 * @phpstan-return array{reception_uuid: string, coupon: RewardCoupon}|null
	 */
	private function read( int $coupon_id ): ?array {
		$reception_uuid = (string) get_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_UUID, true );
		$code           = (string) wc_get_coupon_code_by_id( $coupon_id );

		if ( '' === $reception_uuid || '' === $code ) {
			return null;
		}

		$credits = get_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_CREDITS, true );
		$expires = get_post_meta( $coupon_id, 'date_expires', true );
		$refund  = get_post_meta( $coupon_id, self::REFUND_META, true );

		return array(
			'reception_uuid' => $reception_uuid,
			'coupon'         => array(
				'id'         => $coupon_id,
				'code'       => $code,
				'user_id'    => (int) get_post_meta( $coupon_id, '_leat_user_id', true ),
				'credits'    => is_numeric( $credits ) ? max( 0, (int) $credits ) : 0,
				'expires_at' => is_numeric( $expires ) && (int) $expires > 0 ? (int) $expires : null,
				'refund'     => is_array( $refund ) ? $refund : null,
			),
		);
	}

	/**
	 * The most recent order of any status, including drafts and trashed ones, that lists the coupon code.
	 *
	 * The order items table is the same for HPOS and posts order storage.
	 *
	 * @param string $code The coupon code.
	 * @return int|null
	 */
	private function find_order_with_code( string $code ): ?int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- There is no WooCommerce API for "orders that list this coupon".
		$order_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT order_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_type = 'coupon' AND LOWER(order_item_name) = LOWER(%s) ORDER BY order_id DESC LIMIT 1",
				$code
			)
		);

		return is_numeric( $order_id ) && (int) $order_id > 0 ? (int) $order_id : null;
	}

	/**
	 * The order number and edit link for an order.
	 *
	 * @param int $order_id The order ID.
	 * @return array
	 * @phpstan-return RewardCouponUse
	 */
	private function describe_order( int $order_id ): array {
		$order = $order_id > 0 && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof \WC_Order ) {
			// Deleted for good, or not readable: nothing tells whether it was paid.
			return array(
				'order_id'           => $order_id > 0 ? $order_id : null,
				'order_number'       => $order_id > 0 ? (string) $order_id : null,
				'order_url'          => null,
				'order_status'       => null,
				'order_status_label' => null,
				'paid'               => false,
				'returned'           => false,
			);
		}

		$status = (string) $order->get_status();
		$label  = 'trash' === $status ? __( 'Trash', 'leat-crm' ) : ( function_exists( 'wc_get_order_status_name' ) ? (string) wc_get_order_status_name( $status ) : $status );

		return array(
			'order_id'           => $order_id,
			'order_number'       => (string) $order->get_order_number(),
			'order_url'          => $order->get_edit_order_url(),
			'order_status'       => $status,
			'order_status_label' => $label,
			'paid'               => $order->is_paid(),
			'returned'           => false,
		);
	}

	/**
	 * Read one meta value past the meta cache.
	 *
	 * @param int    $coupon_id The coupon ID.
	 * @param string $key       The meta key.
	 * @return string|null
	 */
	private function read_meta_uncached( int $coupon_id, string $key ): ?string {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies a write, so it must bypass the cache.
		$value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1", $coupon_id, $key ) );

		return is_string( $value ) ? $value : null;
	}
}
