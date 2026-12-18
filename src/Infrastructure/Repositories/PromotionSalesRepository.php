<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\PromotionSalesRepositoryInterface;
use Leat\Infrastructure\Constants\WPPromotionRuleMetaKeys;

/**
 * Class PromotionSalesRepository
 *
 * Matches orders to a promotion through the voucher codes the store knows. A Leat voucher whose
 * code is used at checkout is a WooCommerce coupon with that code, tagged with the promotion UUID,
 * and the order keeps a coupon line with the same code. Both HPOS and post storage keep order items
 * in the same table, so the match works on either. Vouchers that never became a local coupon
 * cannot be matched.
 *
 * @package Leat\Infrastructure\Repositories
 */
class PromotionSalesRepository implements PromotionSalesRepositoryInterface {

	/**
	 * Most orders summed. Past this the figure is flagged as partial.
	 */
	public const ORDER_CAP = 1000;

	/**
	 * Codes per query.
	 */
	private const CODE_CHUNK = 500;

	/**
	 * Orders that paid with a voucher code of a promotion.
	 *
	 * @param string $promotion_uuid The Leat promotion UUID.
	 * @return array{orders: int, totals: array<string, float>, truncated: bool}
	 */
	public function get_sales( string $promotion_uuid ): array {
		global $wpdb;

		$empty = array(
			'orders'    => 0,
			'totals'    => array(),
			'truncated' => false,
		);

		if ( '' === $promotion_uuid ) {
			return $empty;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Read-only lookup through the shared order items table; placeholders are generated below.
		$codes = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.post_title FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = 'shop_coupon' AND m.meta_key = %s AND m.meta_value = %s",
				WPPromotionRuleMetaKeys::UUID,
				$promotion_uuid
			)
		);

		if ( empty( $codes ) ) {
			return $empty;
		}

		$codes     = array_values( array_unique( array_map( 'strtolower', array_map( 'strval', $codes ) ) ) );
		$order_ids = array();

		foreach ( array_chunk( $codes, self::CODE_CHUNK ) as $chunk ) {
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
			$found        = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT order_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_type = 'coupon' AND LOWER(order_item_name) IN ($placeholders)",
					$chunk
				)
			);
			foreach ( (array) $found as $id ) {
				$order_ids[ (int) $id ] = true;
			}
		}
		// phpcs:enable

		$order_ids = array_keys( $order_ids );
		sort( $order_ids );

		$truncated = count( $order_ids ) > self::ORDER_CAP;
		$order_ids = array_slice( $order_ids, 0, self::ORDER_CAP );
		$paid      = wc_get_is_paid_statuses();
		$orders    = 0;
		$totals    = array();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order || ! in_array( $order->get_status(), $paid, true ) ) {
				continue;
			}

			$currency            = (string) $order->get_currency();
			$net                 = (float) $order->get_total() - (float) $order->get_total_refunded();
			$totals[ $currency ] = ( $totals[ $currency ] ?? 0.0 ) + $net;
			++$orders;
		}

		return array(
			'orders'    => $orders,
			'totals'    => $totals,
			'truncated' => $truncated,
		);
	}
}
