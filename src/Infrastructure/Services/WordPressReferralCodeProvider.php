<?php
/**
 * WordPress-based referral code provider.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Domain\Interfaces\ReferralCodeProviderInterface;
use Leat\Domain\ValueObjects\ReferralCode;

/**
 * Provides referral codes from WordPress sessions and cookies.
 *
 * This implementation handles the WordPress-specific infrastructure
 * for storing and retrieving referral codes.
 *
 * @package Leat\Infrastructure\Services
 * @since 0.1.0
 */
class WordPressReferralCodeProvider implements ReferralCodeProviderInterface {

	/**
	 * Cookie name for storing referral code.
	 */
	const REFERRAL_COOKIE_NAME = 'leat_referral_code';

	/**
	 * Get the current referral code if available.
	 *
	 * @return ReferralCode|null The referral code or null if none is available.
	 */
	public function get_referral_code(): ?ReferralCode {
		$code = $this->get_referral_code_string();

		if ( empty( $code ) ) {
			return null;
		}

		try {
			return new ReferralCode( $code );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}

	/**
	 * Check if a referral code is currently available.
	 *
	 * @return bool True if a referral code is available, false otherwise.
	 */
	public function has_referral_code(): bool {
		return ! empty( $this->get_referral_code_string() );
	}

	/**
	 * Get the referral code as a string.
	 *
	 * @return string|null The referral code string or null if not found.
	 */
	private function get_referral_code_string(): ?string {
		// Try session first (most recent).
		if ( function_exists( 'WC' ) && WC()->session ) {
			$session_code = WC()->session->get( 'leat_referral_code' );
			if ( ! empty( $session_code ) ) {
				return sanitize_text_field( $session_code );
			}
		}

		// Try cookie.
		if ( isset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) ) {
			return sanitize_text_field( wp_unslash( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) );
		}

		return null;
	}
}
