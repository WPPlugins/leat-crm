<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Application\Services\ScheduledGiftcardCalculator;
use Leat\Domain\Interfaces\WPGiftcardRepositoryInterface;
use Leat\Infrastructure\Constants\WCOrders;

/**
 * Class WPGiftcardRepository
 *
 * WordPress-specific implementation for gift card data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class WPGiftcardRepository implements WPGiftcardRepositoryInterface {

	/**
	 * Get gift card program UUID for a product.
	 *
	 * @param  int $product_id The product ID.
	 * @return string|null The program UUID or null if not found.
	 */
	public function get_program_uuid_for_product( $product_id ): ?string {
		$program_uuid = get_post_meta( $product_id, '_leat_giftcard_program_uuid', true );
		return ! empty( $program_uuid ) ? $program_uuid : null;
	}

	/**
	 * Read a recipient field, falling back to the Blocks additional-field copy.
	 *
	 * The plugin mirrors WooCommerce's additional checkout fields into its own meta keys
	 * during the Store API checkout request. That mirror is not guaranteed: orders exist
	 * that carry WooCommerce's value while the plugin's own key was never written, and a
	 * read that only knew the plugin's key concluded there was no recipient at all — the
	 * gift card was then created but never delivered. Preferring our own key keeps a value
	 * an admin edited or a later checkout wrote authoritative; the Blocks key is the safety
	 * net, not the source of truth.
	 *
	 * @param  int    $order_id   The order ID.
	 * @param  string $own_key    The plugin's own meta key.
	 * @param  string $blocks_key The WooCommerce Blocks additional-field meta key.
	 * @return string|null The value, or null when neither key holds one.
	 */
	private function get_recipient_field_for_order( $order_id, $own_key, $blocks_key ): ?string {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return null;
		}

		$value = $order->get_meta( $own_key, true );
		if ( empty( $value ) ) {
			$value = $order->get_meta( $blocks_key, true );
		}

		return ! empty( $value ) ? $value : null;
	}

	/**
	 * Get gift card recipient email for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient email or null if not found.
	 */
	public function get_recipient_email_for_order( $order_id ): ?string {
		return $this->get_recipient_field_for_order(
			$order_id,
			WCOrders::GIFT_CARD_RECIPIENT_EMAIL,
			WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL
		);
	}

	/**
	 * Save gift card recipient email for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $email         The recipient email.
	 * @param  bool   $mirror_blocks Also overwrite WooCommerce's own Blocks additional-field
	 *                               copy. Off for checkout writes, where that copy is already
	 *                               the source of the value (and writing it on a classic-checkout
	 *                               order would invent an additional field the order never had).
	 *                               On for an admin correction: our key wins on read, so leaving
	 *                               the Blocks copy behind would leave WooCommerce's own UI
	 *                               displaying the address we no longer deliver to.
	 * @return void
	 */
	public function save_recipient_email_for_order( $order_id, $email, $mirror_blocks = false ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$sanitized = sanitize_email( wp_unslash( $email ) );

		$order->update_meta_data( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, $sanitized );

		// Only overwrite an existing Blocks copy; never create one where checkout wrote none.
		if ( $mirror_blocks && ! empty( $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL, true ) ) ) {
			$order->update_meta_data( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL, $sanitized );
		}

		$order->save();
	}

	/**
	 * Get gift card recipient message for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient message or null if not found.
	 */
	public function get_recipient_message_for_order( $order_id ): ?string {
		return $this->get_recipient_field_for_order(
			$order_id,
			WCOrders::GIFT_CARD_RECIPIENT_MESSAGE,
			WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE
		);
	}

	/**
	 * Save gift card recipient message for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $message       The recipient message.
	 * @param  bool   $mirror_blocks Also overwrite an existing Blocks additional-field copy; see
	 *                               save_recipient_email_for_order(). An admin edit needs it: the
	 *                               read falls back to that copy when ours is empty, so a removed
	 *                               message would otherwise come back.
	 * @return void
	 */
	public function save_recipient_message_for_order( $order_id, $message, $mirror_blocks = false ): void {
		$this->save_recipient_details_for_order( $order_id, null, $message, $mirror_blocks );
	}

	/**
	 * Get gift card recipient name for an order.
	 *
	 * @param  int $order_id The order ID.
	 * @return string|null The recipient name or null if not found.
	 */
	public function get_recipient_name_for_order( $order_id ): ?string {
		return $this->get_recipient_field_for_order(
			$order_id,
			WCOrders::GIFT_CARD_RECIPIENT_NAME,
			WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME
		);
	}

	/**
	 * Save gift card recipient name for an order.
	 *
	 * @param  int    $order_id      The order ID.
	 * @param  string $name          The recipient name.
	 * @param  bool   $mirror_blocks Also overwrite an existing Blocks additional-field copy; see
	 *                               save_recipient_message_for_order().
	 * @return void
	 */
	public function save_recipient_name_for_order( $order_id, $name, $mirror_blocks = false ): void {
		$this->save_recipient_details_for_order( $order_id, $name, null, $mirror_blocks );
	}

	/**
	 * Save the recipient name and/or message for an order in one order save.
	 *
	 * Like the single-field savers, each value is unslashed and sanitized here, so callers
	 * that already unslashed it must pass it through wp_slash().
	 *
	 * @param  int         $order_id      The order ID.
	 * @param  string|null $name          The recipient name, or null to leave it as is.
	 * @param  string|null $message       The recipient message, or null to leave it as is.
	 * @param  bool        $mirror_blocks Also overwrite an existing Blocks additional-field copy.
	 * @return void
	 */
	public function save_recipient_details_for_order( $order_id, ?string $name, ?string $message, $mirror_blocks = false ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$fields = array();
		if ( null !== $name ) {
			$fields[] = array( WCOrders::GIFT_CARD_RECIPIENT_NAME, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME, sanitize_text_field( wp_unslash( $name ) ) );
		}
		if ( null !== $message ) {
			$fields[] = array( WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE, sanitize_textarea_field( wp_unslash( $message ) ) );
		}
		if ( empty( $fields ) ) {
			return;
		}

		foreach ( $fields as list( $own_key, $blocks_key, $value ) ) {
			$order->update_meta_data( $own_key, $value );
			// Only overwrite an existing Blocks copy; never create one where checkout wrote none.
			if ( $mirror_blocks && ! empty( $order->get_meta( $blocks_key, true ) ) ) {
				$order->update_meta_data( $blocks_key, $value );
			}
		}

		$order->save();
	}

	/**
	 * Get the scheduled send datetime (local wall clock) for an order.
	 *
	 * Falls back to the raw Blocks additional-field value when the plugin's own key was
	 * never written (see get_recipient_field_for_order()). The Blocks copy is unparsed
	 * buyer input, so it is normalised through the same parser the checkout mirror uses
	 * and returned in the canonical format — callers cannot tell the two sources apart.
	 *
	 * @param int $order_id The order ID.
	 * @return string|null
	 */
	public function get_send_date_for_order( $order_id ): ?string {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return null;
		}

		$value = $order->get_meta( WCOrders::GIFT_CARD_SEND_DATE, true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		$parsed = $this->parse_blocks_send_date( $order );

		return null !== $parsed ? $parsed->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) : null;
	}

	/**
	 * Get the timezone id the scheduled send datetime is expressed in.
	 *
	 * When only the Blocks copy of the send date exists, the timezone is the site
	 * timezone — exactly what the checkout mirror would have recorded alongside it.
	 *
	 * @param int $order_id The order ID.
	 * @return string|null
	 */
	public function get_send_tz_for_order( $order_id ): ?string {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return null;
		}

		$value = $order->get_meta( WCOrders::GIFT_CARD_SEND_TZ, true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		return null !== $this->parse_blocks_send_date( $order ) ? wp_timezone()->getName() : null;
	}

	/**
	 * Parse the Blocks additional-field send date off an order, in the site timezone.
	 *
	 * @param object $order The order.
	 * @return \DateTimeImmutable|null
	 */
	private function parse_blocks_send_date( $order ): ?\DateTimeImmutable {
		$raw = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_SEND_DATE, true );
		if ( empty( $raw ) || ! is_string( $raw ) ) {
			return null;
		}

		return ScheduledGiftcardCalculator::parse( $raw, wp_timezone() );
	}

	/**
	 * Save the scheduled send datetime + timezone for an order.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $datetime The local "Y-m-d H:i" value.
	 * @param string $tz_id    The timezone id.
	 * @return void
	 */
	public function save_send_date_for_order( $order_id, $datetime, $tz_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$order->update_meta_data( WCOrders::GIFT_CARD_SEND_DATE, sanitize_text_field( $datetime ) );
		$order->update_meta_data( WCOrders::GIFT_CARD_SEND_TZ, sanitize_text_field( $tz_id ) );
		$order->save();
	}

	/**
	 * Save gift card program UUID for a product.
	 *
	 * @param  int    $product_id   The product ID.
	 * @param  string $program_uuid The program UUID.
	 * @return void
	 */
	public function save_program_uuid_for_product( $product_id, $program_uuid ): void {
		update_post_meta( $product_id, '_leat_giftcard_program_uuid', sanitize_text_field( $program_uuid ) );
	}

	/**
	 * Get order items for an order.
	 *
	 * @param  int $order_id The order ID.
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
	 * @param  int $order_id The order ID.
	 * @return object|null The order object or null if not found.
	 */
	public function get_order( $order_id ): ?object {
		$order = wc_get_order( $order_id );

		return $order ? $order : null;
	}

	/**
	 * Add order note.
	 *
	 * @param  int    $order_id         The order ID.
	 * @param  string $note             The note content.
	 * @param  bool   $is_customer_note Whether this is a customer note.
	 * @return void
	 */
	public function add_order_note( $order_id, $note, $is_customer_note = false ): void {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->add_order_note( $note, $is_customer_note );
		}
	}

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
	public function get_committed_item_meta( int $item_id, string $key ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The object cache is what cannot be trusted here.
		$raw = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE order_item_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1",
				$item_id,
				$key
			)
		);

		return null === $raw ? false : maybe_unserialize( $raw );
	}

	/**
	 * Read one order meta value from the database, past any object cache.
	 *
	 * A cached order object can lack meta another request has since saved (a payment
	 * completing in another request while this one was holding the order). Reads the HPOS
	 * orders meta table when it is in use, the post meta table otherwise. Mirrors a
	 * single-value get_meta(): the first row by meta id, unserialized.
	 *
	 * @param int    $order_id The order ID.
	 * @param string $key      The meta key.
	 * @return mixed The stored value, or false when the database has no such row.
	 */
	public function get_committed_order_meta( int $order_id, string $key ) {
		global $wpdb;

		$hpos = class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $hpos ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The object cache is what cannot be trusted here.
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->prefix}wc_orders_meta WHERE order_id = %d AND meta_key = %s ORDER BY id ASC LIMIT 1", $order_id, $key ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The object cache is what cannot be trusted here.
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1", $order_id, $key ) );
		}

		return null === $raw ? false : maybe_unserialize( $raw );
	}

	/**
	 * How many units of an order line its refunds hold, read from the database.
	 *
	 * Sums the quantity of every refund line pointing at the item, past the order and refund
	 * caches. WooCommerce stores a refunded quantity as a negative number; this returns it positive.
	 *
	 * @param int $item_id The order item ID.
	 * @return int
	 */
	public function get_committed_refunded_quantity( int $item_id ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'woocommerce_order_itemmeta';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The object cache is what cannot be trusted here; the table name is provided by wpdb.
		$quantities = $wpdb->get_col( $wpdb->prepare( "SELECT qty.meta_value FROM {$table} ref INNER JOIN {$table} qty ON qty.order_item_id = ref.order_item_id AND qty.meta_key = '_qty' WHERE ref.meta_key = '_refunded_item_id' AND ref.meta_value = %s", (string) $item_id ) );

		$total = 0.0;
		foreach ( (array) $quantities as $quantity ) {
			$total += abs( (float) $quantity );
		}

		return (int) round( $total );
	}

	/**
	 * The order's status as stored, read past the object cache, without the `wc-` prefix.
	 *
	 * A cached order object can hold a status another request has since changed (a cancel that
	 * lands while gift cards are being issued). Reads the HPOS orders table when it is in use,
	 * the posts table otherwise.
	 *
	 * @param int $order_id The order ID.
	 * @return string|null The status; null when it could not be read.
	 */
	public function get_committed_order_status( int $order_id ): ?string {
		global $wpdb;

		$hpos = class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $hpos ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The object cache is what cannot be trusted here.
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}wc_orders WHERE id = %d", $order_id ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The object cache is what cannot be trusted here.
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT post_status FROM {$wpdb->posts} WHERE ID = %d", $order_id ) );
		}

		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}

		return 0 === strpos( $raw, 'wc-' ) ? substr( $raw, 3 ) : $raw;
	}
}
