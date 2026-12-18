<?php
/**
 * Store credit and gift card rewards.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * The reward types that issue a Leat gift card instead of a WooCommerce coupon.
 *
 * Redeeming either type spends the customer's credits on a Leat gift card of a fixed value,
 * issued from a Leat gift card program the merchant picks. The customer uses it through the
 * gift card field at checkout. The types differ only in how the card is shown to the customer:
 * store credit is for their own use, a gift card is a code they can also give to someone else.
 *
 * Pure: no WordPress or WooCommerce calls, so the REST validation and the redeem guard share
 * one definition of a valid setup.
 *
 * @package Leat\Domain\ValueObjects
 */
final class GiftcardReward {

	public const STORE_CREDIT = 'STORE_CREDIT';
	public const GIFT_CARD    = 'GIFT_CARD';

	/**
	 * The spend rule types that issue a gift card.
	 */
	public const TYPES = array( self::STORE_CREDIT, self::GIFT_CARD );

	/**
	 * Whether a spend rule type issues a gift card.
	 *
	 * @param mixed $type The spend rule type.
	 * @return bool
	 */
	public static function is_giftcard_type( $type ): bool {
		return is_string( $type ) && in_array( $type, self::TYPES, true );
	}

	/**
	 * A positive value in the store currency, in cents.
	 *
	 * @param mixed $value The value as stored or requested.
	 * @return int|null The value in cents, or null when it is missing, not a number or not above zero.
	 */
	public static function to_cents( $value ): ?int {
		if ( is_bool( $value ) || ! is_numeric( $value ) ) {
			return null;
		}

		$cents = (int) round( (float) $value * 100 );

		return $cents > 0 ? $cents : null;
	}

	/**
	 * Validate the gift card settings of a store credit or gift card reward.
	 *
	 * @param mixed      $program_uuid The chosen Leat gift card program.
	 * @param mixed      $value        The card's value in the store currency.
	 * @param array|null $programs     The Leat gift card programs (uuid, name, active, min and max
	 *                                 amount in cents), or null when they could not be loaded.
	 * @return array<string, string> Error message per request parameter; empty when valid.
	 */
	public static function validate( $program_uuid, $value, ?array $programs ): array {
		$errors = array();
		$cents  = self::to_cents( $value );

		if ( null === $cents ) {
			$errors['giftcardValue'] = __( 'Enter a value greater than zero.', 'leat-crm' );
		}

		if ( ! is_string( $program_uuid ) || '' === $program_uuid ) {
			$errors['giftcardProgramUuid'] = __( 'Choose the Leat gift card program to issue the card from.', 'leat-crm' );

			return $errors;
		}

		if ( null === $programs ) {
			$errors['giftcardProgramUuid'] = __( 'The gift card programs could not be loaded from Leat. Please try again.', 'leat-crm' );

			return $errors;
		}

		$program = self::find_program( $programs, $program_uuid );

		if ( null === $program ) {
			$errors['giftcardProgramUuid'] = __( 'This gift card program does not exist in Leat.', 'leat-crm' );

			return $errors;
		}

		if ( isset( $program['active'] ) && false === $program['active'] ) {
			$errors['giftcardProgramUuid'] = __( 'This gift card program is not active in Leat.', 'leat-crm' );
		}

		if ( null === $cents ) {
			return $errors;
		}

		$limit_error = self::limit_error(
			$cents,
			isset( $program['min_amount_in_cents'] ) ? (int) $program['min_amount_in_cents'] : null,
			isset( $program['max_amount_in_cents'] ) ? (int) $program['max_amount_in_cents'] : null
		);

		if ( null !== $limit_error ) {
			$errors['giftcardValue'] = $limit_error;
		}

		return $errors;
	}

	/**
	 * Why a value falls outside a gift card program's amount limits.
	 *
	 * @param int      $cents     The value in cents.
	 * @param int|null $min_cents The program's smallest card value in cents, if it has one.
	 * @param int|null $max_cents The program's largest card value in cents, if it has one.
	 * @return string|null The error, or null when the value is within the limits.
	 */
	public static function limit_error( int $cents, ?int $min_cents, ?int $max_cents ): ?string {
		if ( null !== $min_cents && $min_cents > 0 && $cents < $min_cents ) {
			return sprintf(
				/* translators: %s: smallest card value the gift card program allows, e.g. 5.00. */
				__( 'The value must be at least %s, the smallest card this gift card program allows.', 'leat-crm' ),
				number_format( $min_cents / 100, 2, '.', '' )
			);
		}

		if ( null !== $max_cents && $max_cents > 0 && $cents > $max_cents ) {
			return sprintf(
				/* translators: %s: largest card value the gift card program allows, e.g. 500.00. */
				__( 'The value can be at most %s, the largest card this gift card program allows.', 'leat-crm' ),
				number_format( $max_cents / 100, 2, '.', '' )
			);
		}

		return null;
	}

	/**
	 * Find a program by its uuid.
	 *
	 * @param array  $programs     The Leat gift card programs.
	 * @param string $program_uuid The program uuid.
	 * @return array|null
	 */
	private static function find_program( array $programs, string $program_uuid ): ?array {
		foreach ( $programs as $program ) {
			if ( is_array( $program ) && ( $program['uuid'] ?? null ) === $program_uuid ) {
				return $program;
			}
		}

		return null;
	}
}
