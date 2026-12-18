<?php
/**
 * WordPress prepaid repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use WC_Order;
use WC_Product;
use WC_Order_Item;

/**
 * Interface WPPrepaidRepositoryInterface
 *
 * Interface for WordPress prepaid repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPPrepaidRepositoryInterface {

	/**
	 * Check if a product is marked as a prepaid product.
	 *
	 * @param  int $product_id The product ID.
	 * @return bool True if it is a prepaid product, false otherwise.
	 */
	public function is_prepaid_product( int $product_id ): bool;

	/**
	 * Save the prepaid product flag for a product.
	 *
	 * @param  int  $product_id The product ID.
	 * @param  bool $is_prepaid Whether the product is prepaid.
	 * @return void
	 */
	public function save_is_prepaid_product( int $product_id, bool $is_prepaid ): void;

	/**
	 * Get a WooCommerce order by ID.
	 *
	 * @param  int $order_id The order ID.
	 * @return WC_Order|false The order object or false if not found.
	 */
	public function get_order( int $order_id );

	/**
	 * Get the items for a specific order.
	 *
	 * @param  int $order_id The order ID.
	 * @return array<WC_Order_Item> An array of order item objects.
	 */
	public function get_order_items( int $order_id ): array;

	/**
	 * Save the Leat prepaid transaction UUID as order item meta.
	 *
	 * @param  int    $item_id          The order item ID.
	 * @param  string $transaction_uuid The Leat prepaid transaction UUID.
	 * @param  int    $index            The index for items with quantity > 1.
	 * @return void
	 */
	public function save_transaction_uuid_for_item( int $item_id, string $transaction_uuid, int $index = 1 ): void;

	/**
	 * Get a Leat prepaid transaction UUID from order item meta.
	 *
	 * @param  int $item_id The order item ID.
	 * @param  int $index   The index for items with quantity > 1.
	 * @return string|null The UUID or null if not found.
	 */
	public function get_transaction_uuid_for_item( int $item_id, int $index = 1 ): ?string;

	/**
	 * Check if prepaid transactions have already been created for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return bool True if created, false otherwise.
	 */
	public function were_prepaid_transactions_created( int $order_id ): bool;

	/**
	 * Mark an order as having its prepaid transactions created.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function mark_prepaid_transactions_created( int $order_id ): void;

	/**
	 * Add a note to a WooCommerce order.
	 *
	 * @param  int    $order_id         The order ID.
	 * @param  string $note             The note text.
	 * @param  bool   $is_customer_note Whether the note is for the customer.
	 * @param  bool   $added_by_user    Whether the note was added by a user.
	 * @return int|false The comment ID or false on failure.
	 */
	public function add_order_note( int $order_id, string $note, bool $is_customer_note = false, bool $added_by_user = false );

	/**
	 * Get a product object.
	 *
	 * @param  int $product_id The product ID.
	 * @return WC_Product|false The product object or false if not found.
	 */
	public function get_product( int $product_id );

	/**
	 * Get the product ID from an order item.
	 *
	 * @param  WC_Order_Item $item The order item.
	 * @return int|null The product ID or null.
	 */
	public function get_product_id_from_item( WC_Order_Item $item ): ?int;

	/**
	 * Get the buyer's contact UUID from the order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The contact UUID or null if not found or order has no associated user.
	 */
	public function get_buyer_contact_uuid( int $order_id ): ?string;
}
