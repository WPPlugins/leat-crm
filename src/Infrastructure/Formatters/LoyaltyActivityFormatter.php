<?php
/**
 * Formats Leat loyalty transactions (receptions) into UI rows.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatLoyaltyTransactionRepositoryInterface;

/**
 * Maps a reception to a flat activity row for the Customers detail view.
 *
 * Only keys the plugin relies on are listed
 * (the API sends more, e.g. the nested `shop` object also carries a `uuid`
 * and an `address` object — the latter with duplicate key spellings,
 * `postal_code`/`postalcode` and `house_number`/`housenumber` — none of
 * which are read here). A `reward_reception` row was checked live on the test
 * tenant (2026-11-04): its `uuid` is the reward reception UUID (the one
 * `POST reward-receptions` returns and the reward coupon stores), `credits`
 * is negative, and `title` is the reward's title. `digital_reward_reception`
 * is still docs-derived.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatLoyaltyTransactionReceptionRaw array{
 *   uuid?: string,
 *   type?: string,
 *   credits?: int|float,
 *   created_at?: string|\DateTimeInterface,
 *   title?: string,
 *   shop?: array{name?: string}|null
 * }
 * @phpstan-import-type LeatLoyaltyActivity from LeatLoyaltyTransactionRepositoryInterface
 */
class LoyaltyActivityFormatter {

	/**
	 * Format a single reception into a UI row, or null for unknown types.
	 *
	 * @param array $tx The normalized reception (credit or reward).
	 * @phpstan-param LeatLoyaltyTransactionReceptionRaw $tx
	 * @return LeatLoyaltyActivity|null
	 */
	public function format( array $tx ): ?array {
		$type = $tx['type'] ?? null;
		if ( ! in_array( $type, array( 'credit_reception', 'reward_reception', 'digital_reward_reception' ), true ) ) {
			return null;
		}

		$created_at = $tx['created_at'] ?? null;
		if ( $created_at instanceof \DateTimeInterface ) {
			$created_at = $created_at->format( \DateTimeInterface::ATOM );
		} elseif ( is_string( $created_at ) && '' !== $created_at ) {
			$created_at = ( new \DateTime( $created_at ) )->format( \DateTimeInterface::ATOM );
		} else {
			$created_at = '';
		}

		$shop = $tx['shop'] ?? null;

		return array(
			'uuid'       => $tx['uuid'] ?? null,
			'type'       => $type,
			'credits'    => $tx['credits'] ?? null,
			'created_at' => $created_at,
			'title'      => 'credit_reception' === $type ? null : ( $tx['title'] ?? null ),
			'shop'       => is_array( $shop ) ? ( $shop['name'] ?? null ) : null,
		);
	}
}
