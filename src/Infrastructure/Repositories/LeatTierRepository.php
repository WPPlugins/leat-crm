<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Infrastructure\Formatters\TierFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatTierRepository
 *
 * Leat-specific implementation for tier data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatTierRepositoryInterface; raw-API input shapes are declared on
 * TierFormatter.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatTier from LeatTierRepositoryInterface
 * @phpstan-import-type LeatTierRaw from TierFormatter
 */
class LeatTierRepository implements LeatTierRepositoryInterface {
	use LogsExceptions;

	/**
	 * Leat connection instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Tier formatter instance.
	 *
	 * @var TierFormatter
	 */
	private TierFormatter $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger        $logger The Leat API service instance.
	 * @param TierFormatter $formatter The tier formatter instance.
	 * @param Client        $client API client.
	 */
	public function __construct( Logger $logger, TierFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * List all tiers with their perks.
	 *
	 * @return list<LeatTier>|null The formatted tiers or null on failure.
	 */
	public function list(): ?array {
		$cached = get_transient( 'leat_tier_list_v2' );
		if ( false !== $cached ) {
			return $cached;
		}

		try {
			$rows = $this->client->get( '/api/v3/oauth/clients/tiers' )->get_data();
			if ( ! is_array( $rows ) ) {
				$rows = array();
			}

			$result = array();
			/** The raw API tier list. @var list<LeatTierRaw> $rows */
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				// Skip rows without a uuid — they'd become React-key collisions.
				if ( empty( $row['uuid'] ) ) {
					continue;
				}
				$result[] = $this->formatter->format( $row );
			}

			// Cache even when empty — avoids hammering the API for accounts
			// that genuinely have no tiers configured.
			set_transient( 'leat_tier_list_v2', $result, 5 * MINUTE_IN_SECONDS );
			return $result;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in list', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Get a tier by contact UUID.
	 *
	 * @param string $contact_uuid The contact UUID.
	 * @return LeatTier|null The formatted tier or null on failure.
	 */
	public function get_by_contact_uuid( string $contact_uuid ): ?array {
		$result = $this->get_by_contact_uuid_status( $contact_uuid );

		return 'ok' === $result['status'] ? $result['tier'] : null;
	}

	/**
	 * Read a contact's current tier, telling "no tier" apart from a failed read.
	 *
	 * @param string $contact_uuid The contact UUID.
	 * @return array{status: 'ok', tier: LeatTier|null}|array{status: 'unavailable'}
	 */
	public function get_by_contact_uuid_status( string $contact_uuid ): array {
		try {
			$tier = $this->client->get( "/api/v3/oauth/clients/contacts/{$contact_uuid}/tier" )->get_data();

			if ( ! is_array( $tier ) || ! $tier ) {
				return array(
					'status' => 'ok',
					'tier'   => null,
				);
			}

			/** The raw API tier payload. @var LeatTierRaw $tier */
			return array(
				'status' => 'ok',
				'tier'   => $this->formatter->format( $tier ),
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in get_by_contact_uuid', $this->exception_context( $e ) );
			return array( 'status' => 'unavailable' );
		}
	}
}
