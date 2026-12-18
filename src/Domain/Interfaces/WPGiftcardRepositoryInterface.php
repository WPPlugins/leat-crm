<?php
/**
 * WordPress giftcard repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface WPGiftcardRepositoryInterface
 *
 * Interface for WordPress gift card repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface WPGiftcardRepositoryInterface {

	/**
	 * Get gift card program UUID for a product.
	 *
	 * @param  int $product_id The product ID.
	 * @return string|null The program UUID or null if not found.
	 */
	public function get_program_uuid_for_product( $product_id ): ?string;

	/**
	 * Get gift card recipient email for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient email or null if not found.
	 */
	public function get_recipient_email_for_order( $order_id ): ?string;

	/**
	 * Save gift card recipient email for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $email         The recipient email.
	 * @param  bool   $mirror_blocks Also overwrite WooCommerce's Blocks additional-field copy
	 *                               when the order carries one (admin corrections).
	 * @return void
	 */
	public function save_recipient_email_for_order( $order_id, $email, $mirror_blocks = false ): void;

	/**
	 * Get gift card recipient message for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient message or null if not found.
	 */
	public function get_recipient_message_for_order( $order_id ): ?string;

	/**
	 * Save gift card recipient message for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $message       The recipient message.
	 * @param  bool   $mirror_blocks Also overwrite WooCommerce's Blocks additional-field copy
	 *                               when the order carries one (admin edits).
	 * @return void
	 */
	public function save_recipient_message_for_order( $order_id, $message, $mirror_blocks = false ): void;

	/**
	 * Get gift card recipient name for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient name or null if not found.
	 */
	public function get_recipient_name_for_order( $order_id ): ?string;

	/**
	 * Save gift card recipient name for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $name          The recipient name.
	 * @param  bool   $mirror_blocks Also overwrite WooCommerce's Blocks additional-field copy
	 *                               when the order carries one (admin edits).
	 * @return void
	 */
	public function save_recipient_name_for_order( $order_id, $name, $mirror_blocks = false ): void;

	/**
	 * Save the recipient name and/or message for an order in one order save.
	 *
	 * @param  int         $order_id      The order ID.
	 * @param  string|null $name          The recipient name (slashed), or null to leave it as is.
	 * @param  string|null $message       The recipient message (slashed), or null to leave it as is.
	 * @param  bool        $mirror_blocks Also overwrite an existing Blocks additional-field copy.
	 * @return void
	 */
	public function save_recipient_details_for_order( $order_id, ?string $name, ?string $message, $mirror_blocks = false ): void;

	/**
	 * Get the scheduled send datetime (local wall clock) for an order.
	 *
	 * @param int $order_id The order ID.
	 * @return string|null The stored "Y-m-d H:i" value, or null.
	 */
	public function get_send_date_for_order( $order_id ): ?string;

	/**
	 * Get the timezone id the scheduled send datetime is expressed in.
	 *
	 * @param int $order_id The order ID.
	 * @return string|null The stored timezone id, or null.
	 */
	public function get_send_tz_for_order( $order_id ): ?string;

	/**
	 * Save the scheduled send datetime + timezone for an order.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $datetime The local "Y-m-d H:i" value.
	 * @param string $tz_id    The timezone id it is expressed in.
	 * @return void
	 */
	public function save_send_date_for_order( $order_id, $datetime, $tz_id ): void;

	/**
	 * Save gift card program UUID for a product.
	 *
	 * @param  int    $product_id   The product ID.
	 * @param  string $program_uuid The program UUID.
	 * @return void
	 */
	public function save_program_uuid_for_product( $product_id, $program_uuid ): void;

	/**
	 * Get order items for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return array The order items.
	 */
	public function get_order_items( $order_id ): array;

	/**
	 * Get order by ID.
	 *
	 * @param  int $order_id The order ID.
	 * @return object|null The order object or null if not found.
	 */
	public function get_order( $order_id ): ?object;

	/**
	 * Add order note.
	 *
	 * @param  int    $order_id         The order ID.
	 * @param  string $note             The note content.
	 * @param  bool   $is_customer_note Whether this is a customer note.
	 * @return void
	 */
	public function add_order_note( $order_id, $note, $is_customer_note = false ): void;

	/**
	 * Read one order item meta value from the database, past any object cache.
	 *
	 * For checkpoints a concurrent request may have left stale in a persistent object cache.
	 * Mirrors a single-value get_metadata(): the first row by meta_id, unserialized.
	 *
	 * @param  int    $item_id The order item ID.
	 * @param  string $key     The meta key.
	 * @return mixed The stored value, or false when the database has no such row.
	 */
	public function get_committed_item_meta( int $item_id, string $key );
}
