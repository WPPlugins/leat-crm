<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\WPVoucherRepositoryInterface;

/**
 * Class WPVoucherRepository
 *
 * WordPress-specific implementation for voucher data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class WPVoucherRepository implements WPVoucherRepositoryInterface {

	/**
	 * Get voucher promotion UUID for a product.
	 *
	 * @param int $product_id The product ID.
	 * @return string|null The promotion UUID or null if not found.
	 */
	public function get_promotion_uuid_for_product( $product_id ): ?string {
		$promotion_uuid = get_post_meta( $product_id, '_leat_voucher_promotion_uuid', true );
		return ! empty( $promotion_uuid ) ? $promotion_uuid : null;
	}

	/**
	 * Save voucher promotion UUID for a product.
	 *
	 * @param int    $product_id     The product ID.
	 * @param string $promotion_uuid The promotion UUID.
	 * @return void
	 */
	public function save_promotion_uuid_for_product( $product_id, $promotion_uuid ): void {
		update_post_meta( $product_id, '_leat_voucher_promotion_uuid', sanitize_text_field( $promotion_uuid ) );
	}

	/**
	 * Get order items for an order.
	 *
	 * @param int $order_id The order ID.
	 * @return array The order items.
	 */
	public function get_order_items( $order_id ): array {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array();
		}

		return $order->get_items();
	}

	/**
	 * Get order by ID.
	 *
	 * @param int $order_id The order ID.
	 * @return object|null The order object or null if not found.
	 */
	public function get_order( $order_id ): ?object {
		$order = wc_get_order( $order_id );

		return $order ? $order : null;
	}

	/**
	 * Add order note.
	 *
	 * @param int    $order_id         The order ID.
	 * @param string $note             The note content.
	 * @param bool   $is_customer_note Whether this is a customer note.
	 * @return void
	 */
	public function add_order_note( $order_id, $note, $is_customer_note = false ): void {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->add_order_note( $note, $is_customer_note );
		}
	}
}
