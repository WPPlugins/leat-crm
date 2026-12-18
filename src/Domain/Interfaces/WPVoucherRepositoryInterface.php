<?php
/**
 * WordPress voucher repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface WPVoucherRepositoryInterface
 *
 * Interface for WordPress voucher repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPVoucherRepositoryInterface {

	/**
	 * Get voucher promotion UUID for a product.
	 *
	 * @param int $product_id The product ID.
	 * @return string|null The promotion UUID or null if not found.
	 */
	public function get_promotion_uuid_for_product( $product_id ): ?string;

	/**
	 * Save voucher promotion UUID for a product.
	 *
	 * @param int    $product_id     The product ID.
	 * @param string $promotion_uuid The promotion UUID.
	 * @return void
	 */
	public function save_promotion_uuid_for_product( $product_id, $promotion_uuid ): void;

	/**
	 * Get order items for an order.
	 *
	 * @param int $order_id The order ID.
	 * @return array The order items.
	 */
	public function get_order_items( $order_id ): array;

	/**
	 * Get order by ID.
	 *
	 * @param int $order_id The order ID.
	 * @return object|null The order object or null if not found.
	 */
	public function get_order( $order_id ): ?object;

	/**
	 * Add order note.
	 *
	 * @param int    $order_id         The order ID.
	 * @param string $note             The note content.
	 * @param bool   $is_customer_note Whether this is a customer note.
	 * @return void
	 */
	public function add_order_note( $order_id, $note, $is_customer_note = false ): void;
}
