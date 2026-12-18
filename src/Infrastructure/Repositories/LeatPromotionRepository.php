<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatPromotionRepositoryInterface;
use Leat\Infrastructure\Formatters\PromotionFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatPromotionRepository
 *
 * Leat-specific implementation for promotion data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatPromotionRepositoryInterface; raw-API input shapes are declared on
 * PromotionFormatter.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatPromotion from LeatPromotionRepositoryInterface
 * @phpstan-import-type LeatPromotionRaw from PromotionFormatter
 */
class LeatPromotionRepository implements LeatPromotionRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Promotion formatter instance.
	 *
	 * @var PromotionFormatter
	 */
	private PromotionFormatter $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger             $logger The logger instance.
	 * @param PromotionFormatter $formatter The promotion formatter instance.
	 * @param Client             $client API client.
	 */
	public function __construct( Logger $logger, PromotionFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * Get all promotions.
	 *
	 * Results are cached in a 5-minute transient. The request sends
	 * `status=active`, but the live API ignores the `status` (and `limit`)
	 * query params server-side and returns every promotion with `meta: []`
	 * (no pagination object). The filtering
	 * silently does not happen; item shapes are unaffected.
	 *
	 * A failed request throws rather than returning an empty list: the promotions
	 * sync deletes every stored promotion rule Leat's list leaves out (#338).
	 *
	 * @return list<LeatPromotion> The formatted promotions (PromotionFormatter
	 *   output). Empty only when Leat answered with no promotions.
	 * @throws \Exception If the promotions cannot be fetched from Leat.
	 */
	public function get_promotions(): array {
		$cached = get_transient( 'leat_promotion_list' );
		if ( false !== $cached ) {
			return $cached;
		}

		try {
			/** The raw API promotion list. @var list<LeatPromotionRaw> $results */
			$results = $this->client->get(
				'/api/v3/oauth/clients/promotions',
				array( 'status' => 'active' )
			)->get_list_data();

			$promotions = array();

			foreach ( $results as $result ) {
				$promotions[] = $this->formatter->format( $result );
			}

			set_transient( 'leat_promotion_list', $promotions, 5 * MINUTE_IN_SECONDS );
			return $promotions;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error getting promotions', $this->exception_context( $e ) );

			throw $e;
		}
	}
}
