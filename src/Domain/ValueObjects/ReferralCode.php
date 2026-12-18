<?php
/**
 * Referral code value object.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * Represents a referral code in the domain.
 *
 * @package Leat\Domain\ValueObjects
 * @since 0.1.0
 */
class ReferralCode {

	/**
	 * The referral code value.
	 *
	 * @var string
	 */
	private string $code;

	/**
	 * Constructor.
	 *
	 * @param string $code The referral code.
	 * @throws \InvalidArgumentException If the code is empty.
	 */
	public function __construct( string $code ) {
		$code = trim( $code );

		if ( empty( $code ) ) {
			throw new \InvalidArgumentException( 'Referral code cannot be empty' );
		}

		$this->code = $code;
	}

	/**
	 * Get the referral code value.
	 *
	 * @return string
	 */
	public function get_value(): string {
		return $this->code;
	}

	/**
	 * Convert to string.
	 *
	 * @return string
	 */
	public function __toString(): string {
		return $this->code;
	}

	/**
	 * Check if two referral codes are equal.
	 *
	 * @param ReferralCode $other The other referral code.
	 * @return bool
	 */
	public function equals( ReferralCode $other ): bool {
		return $this->code === $other->code;
	}
}
