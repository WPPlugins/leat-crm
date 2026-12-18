<?php
/**
 * Thrown when a request finds it no longer holds an order's lock.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * The request lost its order's lock (its lease expired and another request took it).
 *
 * Thrown before a call to Leat and before saving what came of one, so a request
 * that lost the order stops without sending or saving anything more. It extends
 * \Error so the `catch ( \Exception )` blocks on the way up cannot turn it into a
 * failed return; every `catch ( \Throwable )` in locked work rethrows it, and
 * ReturnHandler hands the work to the scheduled check.
 */
final class OrderLockLost extends \Error {

	/**
	 * Constructor.
	 *
	 * @param int $order_id The order ID.
	 */
	public function __construct( int $order_id ) {
		parent::__construct( sprintf( 'This request no longer holds the lock for order %d.', $order_id ) );
	}
}
