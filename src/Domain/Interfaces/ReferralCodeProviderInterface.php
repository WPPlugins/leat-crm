<?php
/**
 * Interface for providing referral codes.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\ReferralCode;

/**
 * Interface for services that can provide referral codes.
 *
 * This interface abstracts the mechanism of obtaining referral codes,
 * allowing different implementations (cookies, sessions, database, etc.)
 * without coupling the domain logic to specific infrastructure.
 *
 * @package Leat\Domain\Interfaces
 * @since 0.1.0
 */
interface ReferralCodeProviderInterface {

	/**
	 * Get the current referral code if available.
	 *
	 * @return ReferralCode|null The referral code or null if none is available.
	 */
	public function get_referral_code(): ?ReferralCode;

	/**
	 * Check if a referral code is currently available.
	 *
	 * @return bool True if a referral code is available, false otherwise.
	 */
	public function has_referral_code(): bool;
}
