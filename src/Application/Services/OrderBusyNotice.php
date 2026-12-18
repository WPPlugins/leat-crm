<?php
/**
 * Telling the merchant that an order's points work is still being retried.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Utils\OrderNotes;

/**
 * Work that finds its order busy is retried without end. After enough tries the
 * merchant gets one neutral note, once per order, so a long wait is not silent.
 */
final class OrderBusyNotice {

	/**
	 * The retry on which the note is added.
	 */
	public const AFTER_ATTEMPTS = 10;

	/**
	 * Order meta: the note was added.
	 */
	public const NOTED_META = '_leat_busy_retry_noted';

	/**
	 * Add the note when a retry has reached the limit, once per order.
	 *
	 * Only this marker is saved. Saving it while another request holds the order is safe:
	 * WooCommerce writes only the meta that changed on this object.
	 *
	 * @param int $order_id The order ID.
	 * @param int $attempt  Which retry this is.
	 * @return void
	 */
	public static function maybe_note( int $order_id, int $attempt ): void {
		if ( $attempt < self::AFTER_ATTEMPTS ) {
			return;
		}

		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order || '' !== (string) $order->get_meta( self::NOTED_META ) ) {
				return;
			}

			$order->update_meta_data( self::NOTED_META, 'yes' );
			$order->save();

			OrderNotes::add_note( $order, __( 'This order\'s loyalty points are still waiting for other work on the order to finish. This is retried automatically, so no action is needed.', 'leat-crm' ) );
		} catch ( \Throwable $e ) {
			// A courtesy note: the retry is already scheduled, and must not fail because of it.
			return;
		}
	}
}
