<?php
/**
 * Leat loyalty transaction repository (activity feed).
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatLoyaltyTransactionRepositoryInterface;
use Leat\Infrastructure\Formatters\LoyaltyActivityFormatter;
use Leat\Logger;

/**
 * Wraps the Leat loyalty-transactions endpoint and formats rows.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatLoyaltyTransactionRepositoryInterface; raw-API `meta` input shape is
 * declared here (no formatter consumes it).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatLoyaltyActivity from LeatLoyaltyTransactionRepositoryInterface
 * @phpstan-import-type LeatLoyaltyPagination from LeatLoyaltyTransactionRepositoryInterface
 * @phpstan-import-type LeatLoyaltyTransactionReceptionRaw from LoyaltyActivityFormatter
 *
 * @phpstan-type LeatLoyaltyTransactionsMetaRaw array{
 *   page?: int,
 *   limit?: int,
 *   current_page?: int,
 *   per_page?: int,
 *   last_page?: int,
 *   total?: int
 * }
 */
class LeatLoyaltyTransactionRepository implements LeatLoyaltyTransactionRepositoryInterface {

	const RESOURCE_URI = '/api/v3/oauth/clients/loyalty-transactions';

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Activity row formatter.
	 *
	 * @var LoyaltyActivityFormatter
	 */
	private $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param Logger                   $logger    Logger.
	 * @param LoyaltyActivityFormatter $formatter Activity row formatter.
	 * @param Client                   $client    API client.
	 */
	public function __construct( Logger $logger, LoyaltyActivityFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * Get a page of a contact's loyalty transactions as UI rows.
	 *
	 * @param string $uuid  Contact UUID.
	 * @param int    $page  1-based page number.
	 * @param int    $limit Page size.
	 * @return array{activities: list<LeatLoyaltyActivity>, pagination: LeatLoyaltyPagination}
	 */
	public function get_for_contact( string $uuid, int $page, int $limit ): array {
		try {
			$response = $this->client->get(
				self::RESOURCE_URI,
				array(
					'contact_uuid' => $uuid,
					'page'         => $page,
					'limit'        => $limit,
				)
			);

			$receptions = $response->get_data();
			$meta       = $response->get_meta();
			$receptions = is_array( $receptions ) ? $receptions : array();
			$meta       = is_array( $meta ) ? $meta : array();

			/** The raw API reception list. @var list<LeatLoyaltyTransactionReceptionRaw> $receptions */
			$activities = array();
			foreach ( $receptions as $reception ) {
				$row = $this->formatter->format( $reception );
				if ( null !== $row ) {
					$activities[] = $row;
				}
			}

			/** The raw API pagination meta. @var LeatLoyaltyTransactionsMetaRaw $meta */
			return array(
				'activities' => $activities,
				'pagination' => self::build_pagination( $meta ),
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Failed to load loyalty transactions: ' . $e->getMessage(), array( 'uuid' => $uuid ) );
			return array(
				'activities' => array(),
				'pagination' => self::build_pagination( array() ),
			);
		}
	}

	/**
	 * Derive the pagination block from raw API meta.
	 *
	 * The live API paginates with `page`/`limit` plus `viewing_from`/`viewing_to`
	 * (unread, not modeled below); `current_page`/`per_page` are read as fallbacks
	 * for older envelope variants but are not sent by the live API. Only `total`
	 * and `last_page` are safe to assume present across both variants.
	 *
	 * @param array $meta Raw `meta` from the loyalty-transactions response.
	 * @phpstan-param LeatLoyaltyTransactionsMetaRaw $meta
	 * @return LeatLoyaltyPagination
	 */
	public static function build_pagination( array $meta ): array {
		// The live API paginates with `page`/`limit`; `current_page`/`per_page`
		// are kept as fallbacks for older envelope variants.
		$page      = (int) ( $meta['page'] ?? $meta['current_page'] ?? 1 );
		$limit     = (int) ( $meta['limit'] ?? $meta['per_page'] ?? 0 );
		$total     = isset( $meta['total'] ) ? (int) $meta['total'] : 0;
		$last_page = isset( $meta['last_page'] ) ? (int) $meta['last_page'] : $page;

		return array(
			'page'      => $page,
			'limit'     => $limit,
			'total'     => $total,
			'last_page' => $last_page,
			'has_more'  => $page < $last_page,
		);
	}
}
