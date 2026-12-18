<?php
/**
 * Repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;

/**
 * Interface LeatRewardRepositoryInterface
 *
 * Interface for Leat reward repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (RewardFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatReward array{
 *   uuid: string,
 *   title: string,
 *   required_credits: int|null,
 *   type: string|null,
 *   active: bool,
 *   attributes: array<string, mixed>,
 *   media: array{type: string|null, value: string|null}|null
 * }
 */
interface LeatRewardRepositoryInterface {

	/**
	 * Get all rewards.
	 *
	 * @return list<LeatReward> The formatted rewards. Empty only when Leat answered
	 *   with no rewards.
	 * @throws \Exception If the rewards cannot be fetched from Leat.
	 */
	public function get_rewards(): array;

	/**
	 * Get rewards for a contact.
	 *
	 * Read for a few minutes from a per-shop cache unless `$fresh` is set; a claim
	 * gate passes `$fresh` so it always checks the live list.
	 *
	 * @param string $contact_uuid The UUID of the contact.
	 * @param bool   $fresh        Skip the cache.
	 * @return list<LeatReward> The formatted rewards, or an empty list on failure.
	 */
	public function get_rewards_for_contact( string $contact_uuid, bool $fresh = false ): array;

	/**
	 * Create a reward reception.
	 *
	 * @param string $contact_uuid The UUID of the contact.
	 * @param string $reward_uuid The UUID of the reward.
	 * @return array<string, mixed>|false The API response payload, or false on failure.
	 *   Payload is returned as-is; response shape never live-verified, so it is
	 *   intentionally left loose.
	 */
	public function create_reward_reception( string $contact_uuid, string $reward_uuid );

	/**
	 * Reverse a reward reception, returning its credits to the contact.
	 *
	 * A reception Leat reports as already reversed counts as reversed.
	 *
	 * @param string $reward_reception_uuid The UUID of the reward reception to reverse.
	 * @return bool Whether the reception is reversed. Never throws.
	 */
	public function reverse_reward_reception( string $reward_reception_uuid ): bool;

	/**
	 * Reverse a reward reception and classify the answer.
	 *
	 * Unlike reverse_reward_reception(), a lost or unreadable answer is reported
	 * as ambiguous instead of as a failure. Leat refuses a second reversal of the
	 * same reception, so an earlier reversal counts as confirmed.
	 *
	 * @param string   $reward_reception_uuid The UUID of the reward reception to reverse.
	 * @param int|null $timeout               Request timeout in seconds; null keeps the client's default.
	 * @return LoyaltyMutationOutcome
	 */
	public function reverse_reward_reception_with_outcome( string $reward_reception_uuid, ?int $timeout = null ): LoyaltyMutationOutcome;
}
