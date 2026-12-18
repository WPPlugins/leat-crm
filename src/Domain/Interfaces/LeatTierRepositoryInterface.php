<?php
/**
 * Leat Tier Repository Interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatTierRepositoryInterface
 *
 * Interface for Leat tier repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (TierFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatTierMedia array{
 *   type: string|null,
 *   value: string|null
 * }
 * @phpstan-type LeatTierPerk array{
 *   id: string,
 *   label: string
 * }
 * @phpstan-type LeatTier array{
 *   id: string|null,
 *   name: string,
 *   position: int,
 *   media: LeatTierMedia|null,
 *   description: string|null,
 *   perks: list<LeatTierPerk>
 * }
 */
interface LeatTierRepositoryInterface {

	/**
	 * Get all tiers.
	 *
	 * @return list<LeatTier>|null
	 */
	public function list(): ?array;

	/**
	 * Get a tier by contact UUID.
	 *
	 * @param  string $contact_uuid The contact UUID.
	 * @return LeatTier|null The formatted tier object or null if not found.
	 */
	public function get_by_contact_uuid( string $contact_uuid ): ?array;

	/**
	 * Read a contact's current tier, telling "no tier" apart from a failed read.
	 *
	 * @param  string $contact_uuid The contact UUID.
	 * @return array{status: 'ok', tier: LeatTier|null}|array{status: 'unavailable'}
	 *         'ok' with tier null when Leat answered that the contact has no tier;
	 *         'unavailable' when the tier could not be read.
	 */
	public function get_by_contact_uuid_status( string $contact_uuid ): array;
}
