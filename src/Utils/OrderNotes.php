<?php
/**
 * Order notes.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

/**
 * Order notes.
 *
 * @package Leat\Utils
 */
class OrderNotes {

	/**
	 * The prefix for the order notes.
	 *
	 * @var string
	 */
	private const PREFIX = 'Leat: ';

	/**
	 * Add an order note.
	 *
	 * @param \WC_Order   $order    The order.
	 * @param string      $message  The message.
	 * @param string      $type     The type of note.
	 * @param string|null $detail   Optional technical detail (e.g. the underlying API
	 *                              error), rendered in a collapsed <details> block so
	 *                              it survives log rotation without cluttering the note.
	 * @return void
	 * @throws \InvalidArgumentException If the order is null.
	 */
	public static function add( $order, $message, $type = 'info', $detail = null ) {
		if ( ! $order ) {
			throw new \InvalidArgumentException( 'Order cannot be null' );
		}

		$formatted_message = self::PREFIX . $message;

		switch ( $type ) {
			case 'error':
				$formatted_message = '❌ ' . $formatted_message;
				break;
			case 'success':
				$formatted_message = '✅ ' . $formatted_message;
				break;
			case 'warning':
				$formatted_message = '⚠️ ' . $formatted_message;
				break;
		}

		if ( is_string( $detail ) && '' !== trim( $detail ) ) {
			// WooCommerce renders admin notes through wp_kses_post(), which allows
			// <details>/<summary>/<code> (WP 6.3+; the plugin requires 6.6).
			$formatted_message .= sprintf(
				'<details><summary>%s</summary><code>%s</code></details>',
				esc_html__( 'Technical details', 'leat-crm' ),
				esc_html( trim( $detail ) )
			);
		}

		$order->add_order_note( $formatted_message );
	}

	/**
	 * Add an error order note.
	 *
	 * @param \WC_Order   $order    The order.
	 * @param string      $message  The message.
	 * @param string|null $detail   Optional technical detail, shown collapsed.
	 * @return void
	 */
	public static function add_error( $order, $message, $detail = null ) {
		self::add( $order, $message, 'error', $detail );
	}

	/**
	 * Add a success order note.
	 *
	 * @param \WC_Order $order    The order.
	 * @param string    $message  The message.
	 * @return void
	 */
	public static function add_success( $order, $message ) {
		self::add( $order, $message, 'success' );
	}

	/**
	 * Add a warning order note.
	 *
	 * @param \WC_Order $order    The order.
	 * @param string    $message  The message.
	 * @return void
	 */
	public static function add_warning( $order, $message ) {
		self::add( $order, $message, 'warning' );
	}

	/**
	 * Add a customer facing note.
	 *
	 * @param \WC_Order $order    The order.
	 * @param string    $message  The message.
	 * @return void
	 * @throws \InvalidArgumentException If the order is null.
	 */
	public static function add_customer_note( $order, $message ) {
		if ( ! $order ) {
			throw new \InvalidArgumentException( 'Order cannot be null' );
		}

		$order->add_order_note( $message, true );
	}

	/**
	 * Add a general info order note.
	 *
	 * @param \WC_Order $order    The order.
	 * @param string    $message  The message.
	 * @return void
	 */
	public static function add_note( $order, $message ) {
		self::add( $order, $message, 'info' );
	}
}
