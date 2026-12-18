<?php
/**
 * Pure transaction reconciliation for ambiguous gift card adjustments.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Matches normalized gift card transaction arrays.
 */
class GiftcardTransactionMatcher {

	/**
	 * Find one unambiguous transaction matching the attempted adjustment.
	 *
	 * @param array  $transactions Transaction history candidates.
	 * @param int    $amount       Exact attempted amount in cents.
	 * @param string $shop_uuid    Exact shop identity.
	 * @param string $card_uuid    Exact gift card identity.
	 * @param int    $attempted_at Attempt timestamp.
	 * @param int    $observed_at  Observation timestamp.
	 */
	public static function find_unique(
		array $transactions,
		int $amount,
		string $shop_uuid,
		string $card_uuid,
		int $attempted_at,
		int $observed_at
	): ?array {
		$match = null;
		$from  = $attempted_at - 60;
		$until = $observed_at + 60;

		foreach ( $transactions as $transaction ) {
			if ( ! is_array( $transaction ) ) {
				continue;
			}

			$shop = $transaction['shop'] ?? null;
			$card = $transaction['card'] ?? null;
			if (
				(int) ( $transaction['amount_in_cents'] ?? 0 ) !== $amount
				|| ! is_array( $shop )
				|| ( $shop['uuid'] ?? null ) !== $shop_uuid
				|| ! is_array( $card )
				|| ( $card['uuid'] ?? null ) !== $card_uuid
			) {
				continue;
			}

			$created_at_value = $transaction['created_at'] ?? null;
			if ( ! $created_at_value instanceof \DateTimeInterface ) {
				continue;
			}
			$created_at = $created_at_value->getTimestamp();
			if ( $created_at < $from || $created_at > $until ) {
				continue;
			}

			if ( null !== $match ) {
				return null;
			}

			$match = $transaction;
		}

		return $match;
	}
}
