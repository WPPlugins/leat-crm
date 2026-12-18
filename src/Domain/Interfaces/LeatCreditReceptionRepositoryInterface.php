<?php
/**
 * Repository interface
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;

/**
 * Interface LeatCreditReceptionRepositoryInterface
 *
 * Interface for Leat credit reception repository implementations.
 *
 * LeatCreditReceptionRepository has no formatter: `apply_credits()` returns
 * the raw `POST /credit-receptions` API payload verbatim (`calculate_credits()`
 * only extracts a scalar `credits` count and never exposes an array to
 * callers). No caller reads a key off the `apply_credits()` result today
 * (call sites only check `false === $result`), so this shape documents only
 * the two keys observed on a live response: `type` (constant
 * `"credit_reception"`) and the signed `credits` count; both keys are
 * marked optional.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatCreditReception array{
 *   type?: string,
 *   credits?: int
 * }
 */
interface LeatCreditReceptionRepositoryInterface {

	/**
	 * Calculate credits without creating a Credit Reception.
	 *
	 * @param float       $unit_value   The unit value to calculate credits for.
	 * @param string|null $contact_uuid The contact UUID (optional).
	 * @param string|null $unit_name    The unit name (optional).
	 * @param int|null    $timeout      Request timeout in seconds, or null for the
	 *                                  client default. Callers on a customer-facing
	 *                                  request path should pass a short one.
	 * @return int|false The number of credits that would be issued, or false on failure.
	 */
	public function calculate_credits( float $unit_value, ?string $contact_uuid = null, ?string $unit_name = null, ?int $timeout = null );

	/**
	 * Apply credits to a contact.
	 *
	 * @param string      $contact_uuid The contact UUID.
	 * @param int|null    $credits      The number of credits to apply.
	 * @param float|null  $unit_value   The unit value.
	 * @param string|null $unit_name    The unit name.
	 * @return LeatCreditReception|false The raw credit reception payload, or false on failure.
	 */
	public function apply_credits( string $contact_uuid, ?int $credits = null, ?float $unit_value = null, ?string $unit_name = null );

	/**
	 * Give a contact a number of credits and classify the answer.
	 *
	 * Unlike apply_credits(), a lost or unreadable answer is reported as
	 * ambiguous instead of as a failure, because the credits may have landed.
	 * Never retry an ambiguous outcome automatically.
	 *
	 * @param string $contact_uuid The contact UUID.
	 * @param int    $credits      The number of credits; negative takes credits away.
	 * @return LoyaltyMutationOutcome
	 */
	public function apply_credits_with_outcome( string $contact_uuid, int $credits ): LoyaltyMutationOutcome;
}
