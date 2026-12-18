<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Api\MaintenanceModeException;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Infrastructure\Formatters\OrderFormatter;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatOrderRepository
 *
 * Leat-specific implementation for order data access.
 *
 * Unlike LeatGiftcardRepository, these methods return the raw Leat API payload
 * verbatim — no formatter is called here; formatting into LeatOrder /
 * LeatOrderResult happens downstream in Leat\Domain\Services\OrderService.
 * Raw shapes are declared on OrderFormatter / OrderResultFormatter (the
 * classes that actually consume/format them) and imported here.
 * See the per-method docblocks below and on LeatOrderRepositoryInterface for the
 * provenance of the other shapes (some are code-derived, some docs-historical
 * / unverified, and create_and_process() has no callers anywhere).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatOrderCreatePayload from LeatOrderRepositoryInterface
 * @phpstan-import-type LeatOrderRaw from OrderFormatter
 * @phpstan-import-type LeatOrderResultRaw from OrderResultFormatter
 */
class LeatOrderRepository implements LeatOrderRepositoryInterface {
	use LogsExceptions;

	/**
	 * HTTP timeout in seconds for the points-award call.
	 *
	 * POST /orders/{uuid}/process runs the points engine on the Leat side and
	 * has been observed in the field to exceed the client's default timeout,
	 * which made orders fail with a bare transport error even though Leat may
	 * have finished awarding the points after we hung up. Waiting longer is
	 * strictly better here: the call is idempotent-sensitive (a blind retry
	 * risks a double award), so we would rather hold the connection than abort.
	 *
	 * @var int
	 */
	private const PROCESS_TIMEOUT = 60;

	/**
	 * Whether Leat's 503 maintenance answer to the award means it did not process the order.
	 *
	 * The one place this is decided (Chris's call, #254 review). True treats it like the
	 * gift card transactions do (LeatGiftcardRepository::create_transaction()): nothing
	 * was awarded, so the award may be sent again. False makes it ambiguous, like any
	 * other 5xx, so it is never resent.
	 *
	 * @var bool
	 */
	private const MAINTENANCE_MEANS_NOT_PROCESSED = true;

	/**
	 * Leat API service instance.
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
	 * Human-readable description of the last process()/create() failure.
	 *
	 * Captured so callers can surface the underlying API error (e.g. on an
	 * order note) instead of losing it to log rotation.
	 *
	 * @var string|null
	 */
	private ?string $last_error = null;

	/**
	 * Get a description of why the last process()/create() call failed.
	 *
	 * @return string|null Null when the last call succeeded.
	 */
	public function get_last_error(): ?string {
		return $this->last_error;
	}

	/**
	 * Build a short, admin-facing description of a caught API error.
	 *
	 * For an ApiException this includes the HTTP status so an intermittent
	 * timeout (no status, transport error) reads differently from a rejection
	 * (e.g. 422).
	 *
	 * @param \Throwable $e The caught error.
	 * @return string
	 */
	private function describe_error( \Throwable $e ): string {
		if ( $e instanceof \Leat\Api\ApiException ) {
			$status = $e->get_status_code();
			$prefix = $status > 0
				? sprintf( 'HTTP %d', $status )
				: 'transport error (no HTTP status — e.g. timeout or connection failure)';

			return trim( $prefix . ': ' . $e->getMessage() );
		}

		return $e->getMessage();
	}

	/**
	 * Create and process an order in one API call.
	 *
	 * @param array $order_data The order data to send to the API.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   Never called anywhere in this codebase; shape intentionally left loose.
	 */
	public function create_and_process( array $order_data ): ?array {
		try {
			$response = $this->client->post(
				'/api/v3/oauth/clients/orders/create-and-process',
				$order_data,
				array( 'timeout' => self::PROCESS_TIMEOUT )
			);

			/** The raw API response payload; shape unverified (no callers). @var array<string, mixed>|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating order', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return LeatOrderResultRaw|null The raw API response — a points-transaction
	 *   result (`type: "points_transaction"`, `data: {points, new_balance}`) is
	 *   the only variant observed. Null on failure.
	 */
	public function process( string $order_uuid ): ?array {
		$this->last_error = null;

		try {
			$response = $this->client->post(
				"/api/v3/oauth/clients/orders/{$order_uuid}/process",
				array(),
				array( 'timeout' => self::PROCESS_TIMEOUT )
			);

			/** The raw API order-process result payload. @var LeatOrderResultRaw|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			$this->last_error = 'Leat returned an unexpected (empty) response when processing the order.';

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error processing order', $this->exception_context( $e ) );
			$this->last_error = $this->describe_error( $e );

			return null;
		}
	}

	/**
	 * Process an existing order and classify Leat's answer.
	 *
	 * A refusal Leat answered (ApiException::was_rejected()) is rejected. A timeout,
	 * a 5xx, a 408 or an empty or unreadable body is ambiguous: Leat may have awarded
	 * the points before the answer was lost, and the call is not idempotent.
	 *
	 * @param string $order_uuid The UUID of the order to process.
	 * @return LoyaltyMutationOutcome Confirmed with the raw result (LeatOrderResultRaw) as data.
	 */
	public function process_with_outcome( string $order_uuid ): LoyaltyMutationOutcome {
		$this->last_error = null;

		try {
			$response = $this->client->post(
				"/api/v3/oauth/clients/orders/{$order_uuid}/process",
				array(),
				array( 'timeout' => self::PROCESS_TIMEOUT )
			);

			/** The raw API order-process result payload. @var array<string, mixed>|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return LoyaltyMutationOutcome::confirmed( $data );
			}

			$this->last_error = 'Leat returned an unexpected (empty) response when processing the order.';

			return LoyaltyMutationOutcome::ambiguous( $this->last_error );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error processing order', $this->exception_context( $e ) );
			$this->last_error = $this->describe_error( $e );

			return self::classify_process_failure( $e, $this->last_error );
		}
	}

	/**
	 * Whether Leat's maintenance answer to the award means it did not process the order.
	 *
	 * @return bool MAINTENANCE_MEANS_NOT_PROCESSED.
	 */
	private static function maintenance_means_not_processed(): bool {
		return self::MAINTENANCE_MEANS_NOT_PROCESSED;
	}

	/**
	 * Classify a failed award request.
	 *
	 * Rejected (safe to send again) when Leat answered with a refusal, when the
	 * request provably never reached Leat (ApiException::never_reached_leat()), or
	 * for a maintenance answer while MAINTENANCE_MEANS_NOT_PROCESSED. The last two
	 * pass, so they are retried later. Everything else is ambiguous.
	 *
	 * @param \Throwable $e      The failure.
	 * @param string     $detail Admin-facing detail.
	 * @return LoyaltyMutationOutcome
	 */
	private static function classify_process_failure( \Throwable $e, string $detail ): LoyaltyMutationOutcome {
		if ( $e instanceof MaintenanceModeException ) {
			return self::maintenance_means_not_processed()
				? LoyaltyMutationOutcome::rejected( $detail, true )
				: LoyaltyMutationOutcome::ambiguous( $detail );
		}

		if ( $e instanceof ApiException && $e->was_rejected() ) {
			return LoyaltyMutationOutcome::rejected( $detail );
		}

		if ( $e instanceof ApiException && $e->never_reached_leat() ) {
			return LoyaltyMutationOutcome::rejected( $detail, true );
		}

		return LoyaltyMutationOutcome::ambiguous( $detail );
	}

	/**
	 * Calculate the result of an order without creating it.
	 *
	 * @param array $order_data The order data to calculate.
	 * @return array<string, mixed>|null The raw API response, or null on failure.
	 *   Endpoint is no longer documented upstream (replaced by /orders/simulate).
	 *   Its only consumer, Leat\Domain\Services\OrderService::calculate_order_result(),
	 *   is itself dead code with zero callers; that method's assumed
	 *   `{data: {result: {...}}}` shape also conflicts with tests/unit/Api/ClientTest.php's
	 *   flat `{credits, total_in_cents}` fixture for this same endpoint. Shape is
	 *   docs-historical/unverified; left loose deliberately.
	 *
	 * @phpstan-param LeatOrderCreatePayload $order_data
	 */
	public function calculate( array $order_data ): ?array {
		try {
			$response = $this->client->post( '/api/v3/oauth/clients/orders/calculate', $order_data );

			/** The raw API response payload; shape docs-historical/unverified. @var array<string, mixed>|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error calculating order', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Create an order without processing it.
	 *
	 * @param array $order_data The order data to create.
	 * @return LeatOrderRaw|null The raw API response (fed into OrderFormatter by
	 *   Leat\Domain\Services\OrderService::create_order()), or null on failure.
	 *
	 * @phpstan-param LeatOrderCreatePayload $order_data
	 */
	public function create( array $order_data ): ?array {
		$this->last_error = null;

		try {
			$response = $this->client->post( '/api/v3/oauth/clients/orders', $order_data );

			/** The raw API order payload. @var LeatOrderRaw|null $data */
			$data = $response->get_array_data();

			if ( $data ) {
				return $data;
			}

			$this->last_error = 'Leat returned an unexpected (empty) response when creating the order.';

			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating order', $this->exception_context( $e ) );
			$this->last_error = $this->describe_error( $e );

			return null;
		}
	}

	/**
	 * Read a Loyalty Order. Read-only: never changes anything in Leat.
	 *
	 * Each line item's `quantity` is what is left after the returns Leat has
	 * processed for it. Does not touch get_last_error(), which describes
	 * process() and create() only.
	 *
	 * @param string $order_uuid The Loyalty Order UUID.
	 * @return LeatOrderRaw|null The raw API response, or null on failure.
	 */
	public function get( string $order_uuid ): ?array {
		try {
			$response = $this->client->get( '/api/v3/oauth/clients/orders/' . rawurlencode( $order_uuid ) );

			/** The raw API order payload. @var LeatOrderRaw|null $data */
			$data = $response->get_array_data();

			return $data ? $data : null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error reading order', $this->exception_context( $e ) );

			return null;
		}
	}
}
