<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Infrastructure\Formatters\ReturnFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatOrderReturnRepository
 *
 * Leat-specific implementation for order return data access.
 *
 * Like LeatOrderRepository, these methods return the raw Leat API payload
 * verbatim — no formatter is called here; formatting into LeatOrderReturn /
 * LeatOrderResult happens downstream in
 * Leat\Application\Services\OrderReturnService. Raw shapes are declared on
 * ReturnFormatter / OrderResultFormatter (the classes that actually
 * consume/format them) and imported here. create_and_process() is the
 * actively-used entry point; its `result` key is double-nested
 * (`type: "points_transaction"`, `data: {points, new_balance}`).
 * create() and process() have no callers
 * anywhere in this codebase.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatOrderReturnCreatePayload from LeatOrderReturnRepositoryInterface
 * @phpstan-import-type LeatOrderReturnRaw from ReturnFormatter
 * @phpstan-import-type LeatOrderResultRaw from OrderResultFormatter
 */
class LeatOrderReturnRepository implements LeatOrderReturnRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param Logger $logger The logger instance.
	 * @param Client $client API client.
	 */
	public function __construct( Logger $logger, Client $client ) {
		$this->logger = $logger;
		$this->client = $client;
	}

	/**
	 * Create and process an order return in one API call.
	 *
	 * @param array $return_data The return data to send to the API.
	 * @return array{return?: LeatOrderReturnRaw, result?: LeatOrderResultRaw}|\WP_Error|null
	 *   The raw API response, a WP_Error on failure, or null if there was no data.
	 *
	 * @phpstan-param LeatOrderReturnCreatePayload $return_data
	 */
	public function create_and_process( array $return_data ) {
		try {
			// Using the new v3 endpoint.
			$response = $this->client->post( '/api/v3/oauth/clients/order-returns/create-and-process', $return_data );

			/** The raw API order-return create-and-process payload. @var array{return?: LeatOrderReturnRaw, result?: LeatOrderResultRaw}|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating and processing order return', $this->exception_context( $e ) );

			// definite_failure tells callers that Leat refused the return, so nothing changed.
			// leat_code lets them tell Leat's "nothing to return" refusals from real ones.
			return new \WP_Error(
				'api_error',
				$e->getMessage(),
				array(
					'definite_failure' => $e instanceof ApiException && $e->was_rejected(),
					'leat_code'        => $e instanceof ApiException ? $e->get_leat_code() : 0,
					'status_code'      => $e instanceof ApiException ? $e->get_status_code() : 0,
				)
			);
		}
	}

	/**
	 * Create an order return without processing it.
	 *
	 * @param array $return_data The return data to create.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   No callers anywhere in this codebase; shape intentionally left loose.
	 */
	public function create( array $return_data ): ?array {
		try {
			$response = $this->client->post( '/api/v3/oauth/clients/order-returns', $return_data );

			/** The raw API response payload; shape unverified (no callers). @var array<string, mixed>|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating order return', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Process an existing order return.
	 *
	 * @param string $return_uuid The UUID of the return to process.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   No callers anywhere in this codebase; shape intentionally left loose.
	 */
	public function process( string $return_uuid ): ?array {
		try {
			$response = $this->client->post( "/api/v3/oauth/clients/order-returns/{$return_uuid}/process", array() );

			/** The raw API response payload; shape unverified (no callers). @var array<string, mixed>|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error processing order return', $this->exception_context( $e ) );

			return null;
		}
	}
}
