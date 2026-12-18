<?php
/**
 * Saving a checkpoint on an order and proving it was stored.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Saves an order and reads a meta value back from the database.
 *
 * WC_Order::save() logs and swallows what goes wrong, and a failed meta write
 * reports nothing at all, so a checkpoint written before a call that moves
 * points can be lost without anyone noticing. Without it, a lost answer could
 * let the same points move twice, so that call must not be made.
 */
final class ConfirmedOrderSave {

	/**
	 * Save the order and say whether the database holds the value.
	 *
	 * Reading back also drops what the failed save left on this object, so the
	 * order in memory matches what is stored.
	 *
	 * @param \WC_Order $order    The order, with the value set on it.
	 * @param string    $meta_key The meta key.
	 * @param mixed     $expected The value that must be stored.
	 * @return bool
	 */
	public static function save( \WC_Order $order, string $meta_key, $expected ): bool {
		$stored = self::read_back( $order, $meta_key );

		return $expected == $stored; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Array key order and scalar types can change in storage.
	}

	/**
	 * Save the order and return what the database holds for the key.
	 *
	 * For a value with floats in it, where the caller compares only the part it depends on.
	 *
	 * @param \WC_Order $order    The order, with the value set on it.
	 * @param string    $meta_key The meta key.
	 * @return mixed
	 */
	public static function read_back( \WC_Order $order, string $meta_key ) {
		$order->save();
		$order->read_meta_data( true );

		return $order->get_meta( $meta_key );
	}
}
