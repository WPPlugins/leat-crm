<?php
/**
 * Earn rule awards Leat did not confirm.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Remembers earn rule awards whose credit reception Leat did not confirm.
 *
 * When Leat's answer to a credit reception is lost (a timeout, a 5xx, an unreadable answer),
 * the credits may have been issued. The claim then stands, so the member can't claim and be
 * paid a second time, and the award is kept here, per customer and rule, for the merchant to
 * check in Leat. Only a definite refusal removes a claim.
 *
 * @package Leat\Application\Services
 */
class UnconfirmedEarnAwards {

	/**
	 * User meta key: earn rule ID => {credits, at, detail}.
	 */
	public const META_KEY = '_leat_unconfirmed_earn_awards';

	/**
	 * Record an award whose credits Leat did not confirm.
	 *
	 * @param int    $user_id The customer.
	 * @param int    $rule_id The earn rule.
	 * @param int    $credits The credits that may have been issued.
	 * @param string $detail  What Leat answered, or why there was no answer.
	 * @return void
	 */
	public static function record( int $user_id, int $rule_id, int $credits, string $detail ): void {
		$awards = self::all( $user_id );

		$awards[ $rule_id ] = array(
			'credits' => $credits,
			'at'      => time(),
			'detail'  => $detail,
		);

		update_user_meta( $user_id, self::META_KEY, $awards );
	}

	/**
	 * The customer's unconfirmed awards.
	 *
	 * @param int $user_id The customer.
	 * @return array<int, array{credits: int, at: int, detail: string}>
	 */
	public static function all( int $user_id ): array {
		$awards = get_user_meta( $user_id, self::META_KEY, true );

		return is_array( $awards ) ? $awards : array();
	}

	/**
	 * Forget an award once the merchant checked it in Leat.
	 *
	 * The claim itself stays, so the customer still can't claim the rule again.
	 *
	 * @param int $user_id The customer.
	 * @param int $rule_id The earn rule.
	 * @return bool Whether there was such an award.
	 */
	public static function clear( int $user_id, int $rule_id ): bool {
		$awards = self::all( $user_id );
		if ( ! isset( $awards[ $rule_id ] ) ) {
			return false;
		}

		unset( $awards[ $rule_id ] );

		if ( array() === $awards ) {
			delete_user_meta( $user_id, self::META_KEY );
		} else {
			update_user_meta( $user_id, self::META_KEY, $awards );
		}

		return true;
	}

	/**
	 * The customer's unconfirmed awards for the Customers view, oldest first.
	 *
	 * The amount and time are ready to show: the amount in the store's name for credits, the time
	 * in the site's date and time format and time zone.
	 *
	 * @param int    $user_id      The customer.
	 * @param string $credits_name The store's name for credits, e.g. "points".
	 * @return array<int, array{rule_id: int, rule_name: string, credits: int, amount: string, at: string, at_timestamp: int}>
	 */
	public static function for_display( int $user_id, string $credits_name ): array {
		$list = array();

		foreach ( self::all( $user_id ) as $rule_id => $award ) {
			if ( ! is_array( $award ) ) {
				continue;
			}

			$at      = (int) ( $award['at'] ?? 0 );
			$credits = (int) ( $award['credits'] ?? 0 );
			$name    = (string) get_the_title( (int) $rule_id );

			$list[] = array(
				'rule_id'      => (int) $rule_id,
				'rule_name'    => '' !== $name ? wp_strip_all_tags( $name ) : '#' . (int) $rule_id,
				'credits'      => $credits,
				'amount'       => sprintf(
					/* translators: 1: number of credits, 2: the store's name for credits, e.g. "points" */
					_x( '%1$s %2$s', 'unconfirmed earn award amount', 'leat-crm' ),
					number_format_i18n( $credits ),
					$credits_name
				),
				'at'           => $at > 0 ? (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at ) : '',
				'at_timestamp' => $at,
			);
		}

		usort(
			$list,
			static function ( $a, $b ) {
				return $a['at_timestamp'] <=> $b['at_timestamp'];
			}
		);

		return $list;
	}
}
