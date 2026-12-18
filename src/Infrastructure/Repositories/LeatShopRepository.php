<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\LeatShopRepositoryInterface;
use Leat\Infrastructure\Formatters\ShopFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;
use Leat\Api\Client;

/**
 * Class LeatShopRepository
 *
 * Leat-specific implementation for shop data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatShopRepositoryInterface; raw-API input shapes are declared on
 * ShopFormatter.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatShop from LeatShopRepositoryInterface
 * @phpstan-import-type LeatShopRaw from ShopFormatter
 */
class LeatShopRepository implements LeatShopRepositoryInterface {
	use LogsExceptions;

	/**
	 * Transient caching the formatted shop list. Bust it whenever the
	 * connection (API key) may have changed, or a stale account's shops
	 * would be served for up to five minutes.
	 */
	public const LIST_TRANSIENT = 'leat_shop_list';

	/**
	 * Leat connection instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Shop formatter instance.
	 *
	 * @var ShopFormatter
	 */
	private ShopFormatter $formatter;

	/**
	 * API Client instance.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger        $logger The Leat API service instance.
	 * @param ShopFormatter $formatter The shop formatter instance.
	 * @param Client        $client The API client instance.
	 */
	public function __construct( Logger $logger, ShopFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * List all shops.
	 *
	 * @return list<LeatShop>|null The formatted shops or null on failure.
	 */
	public function list(): ?array {
		$cached = get_transient( self::LIST_TRANSIENT );
		if ( false !== $cached ) {
			return $cached;
		}

		try {
			$shops = $this->client->get( '/api/v3/oauth/clients/shops' )->get_data();

			if ( ! $shops ) {
				return array();
			}

			/** The raw API shop list. @var list<LeatShopRaw> $shops */
			$result = array_map( array( $this->formatter, 'format' ), $shops );
			set_transient( self::LIST_TRANSIENT, $result, 5 * MINUTE_IN_SECONDS );
			return $result;
		} catch ( \Throwable $e ) {
			$this->log_exception( $e, 'Unexpected error listing shops' );
			return null;
		}
	}

	/**
	 * Get a shop by ID.
	 *
	 * @param string $shop_id The shop ID.
	 * @return LeatShop|null The formatted shop or null on failure.
	 */
	public function get_by_id( string $shop_id ): ?array {
		$shops = $this->list();

		if ( ! $shops ) {
			return null;
		}

		foreach ( $shops as $shop ) {
			if ( isset( $shop['uuid'] ) && $shop['uuid'] === $shop_id ) {
				return $shop;
			}
		}

		return null;
	}
}
