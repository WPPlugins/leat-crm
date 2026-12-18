<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatPrepaidRepositoryInterface;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatPrepaidRepository
 *
 * Leat-specific implementation for prepaid transaction data access.
 *
 * Return shapes are the raw-API-payload alias declared on
 * LeatPrepaidRepositoryInterface (no dedicated formatter).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatPrepaidTransaction from LeatPrepaidRepositoryInterface
 */
class LeatPrepaidRepository implements LeatPrepaidRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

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
	 * Create prepaid transaction for a contact.
	 *
	 * @param  string $contact_uuid    The contact's UUID.
	 * @param  int    $amount_in_cents The amount in cents.
	 * @param  string $shop_uuid       The shop UUID.
	 * @return LeatPrepaidTransaction|null The created transaction (`created_at`
	 *   normalized to DateTime), or null on failure.
	 */
	public function create_transaction( string $contact_uuid, int $amount_in_cents, string $shop_uuid ): ?array {
		return $this->attempt_create_transaction( $contact_uuid, $amount_in_cents, $shop_uuid )['transaction'];
	}

	/**
	 * Create prepaid transaction for a contact and say whether a failure was definite.
	 *
	 * Only a refused request (a decoded 4xx answer) is definite. Anything else after the request
	 * left, such as a timeout, a 5xx or an unreadable answer, may still have credited the contact.
	 *
	 * @param  string $contact_uuid    The contact's UUID.
	 * @param  int    $amount_in_cents The amount in cents.
	 * @param  string $shop_uuid       The shop UUID.
	 * @return array{transaction: LeatPrepaidTransaction|null, definite_failure: bool}
	 */
	public function attempt_create_transaction( string $contact_uuid, int $amount_in_cents, string $shop_uuid ): array {
		try {
			$this->logger->info(
				'Creating prepaid transaction',
				array(
					'contact_uuid'    => $contact_uuid,
					'amount_in_cents' => $amount_in_cents,
					'shop_uuid'       => $shop_uuid,
				)
			);

			$transaction = $this->client->post(
				'/api/v3/oauth/clients/prepaid-transactions',
				array(
					'contact_uuid'    => $contact_uuid,
					'amount_in_cents' => $amount_in_cents,
					'shop_uuid'       => $shop_uuid,
				)
			);

			$transaction_data = $transaction->get_array_data();
			if ( null === $transaction_data ) {
				$this->logger->error( 'Failed to create prepaid transaction. Invalid or empty response.' );
				return array(
					'transaction'      => null,
					'definite_failure' => false,
				);
			}

			$data = $this->normalize_transaction( $transaction_data );
			$this->logger->info( 'Prepaid transaction created successfully', array( 'transaction_uuid' => $data['uuid'] ) );
			return array(
				'transaction'      => $data,
				'definite_failure' => false,
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in create_prepaid_transaction', $this->exception_context( $e ) );
			return array(
				'transaction'      => null,
				'definite_failure' => $e instanceof ApiException && $e->was_rejected(),
			);
		}
	}

	/**
	 * Reverse a prepaid transaction.
	 *
	 * @param  string $transaction_uuid The UUID of the transaction to reverse.
	 * @return LeatPrepaidTransaction|null The new reversal transaction (`created_at`
	 *   normalized to DateTime), or null on failure.
	 *
	 * @throws \Exception If required fields are missing in the API response.
	 */
	public function reverse_transaction( string $transaction_uuid ): ?array {
		try {
			$this->logger->info( 'Reversing prepaid transaction', array( 'transaction_uuid' => $transaction_uuid ) );

			$endpoint      = "/api/v3/oauth/clients/prepaid-transactions/{$transaction_uuid}/reverse";
			$response      = $this->client->post( $endpoint, array() );
			$response_data = $response->get_data();
			if ( ! is_array( $response_data ) || empty( $response_data['uuid'] ) ) {
				$this->logger->error( 'Failed to reverse prepaid transaction via API call. Invalid or empty response.' );
				return null;
			}

			$reversed_transaction = $this->normalize_transaction( $response_data );
			$this->logger->info(
				'Prepaid transaction reversed successfully via API call',
				array(
					'original_transaction_uuid' => $transaction_uuid,
					'reversal_transaction_uuid' => $reversed_transaction['uuid'],
				)
			);
			return $reversed_transaction;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in reverse_transaction', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Preserve DateTime behavior expected by transaction consumers.
	 *
	 * This is the trust boundary where the raw API transaction payload
	 *  is blessed as LeatPrepaidTransaction.
	 *
	 * @param array $transaction Transaction response.
	 * @return LeatPrepaidTransaction
	 */
	private function normalize_transaction( array $transaction ): array {
		if ( ! empty( $transaction['created_at'] ) && ! ( $transaction['created_at'] instanceof \DateTime ) ) {
			$transaction['created_at'] = new \DateTime( $transaction['created_at'] );
		}

		/** The blessed transaction shape. @var LeatPrepaidTransaction $normalized */
		$normalized = $transaction;

		return $normalized;
	}
}
