<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatCreditReceptionRepository
 *
 * Leat-specific implementation for credit reception data access. There is no
 * formatter for this bundle; `apply_credits()` returns the raw API payload
 * verbatim (see LeatCreditReceptionRepositoryInterface for the LeatCreditReception
 * shape and its provenance caveat). `calculate_credits()` only reads the
 * `credits` key off its own (unexposed) raw response, documented here as
 * LeatCreditReceptionCalculateRaw.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatCreditReception from LeatCreditReceptionRepositoryInterface
 *
 * @phpstan-type LeatCreditReceptionCalculateRaw array{
 *   credits?: int
 * }
 */
class LeatCreditReceptionRepository implements LeatCreditReceptionRepositoryInterface {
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
	 * Calculate credits without creating a Credit Reception.
	 *
	 * @param float       $unit_value   The unit value to calculate credits for.
	 * @param string|null $contact_uuid The contact UUID (optional).
	 * @param string|null $unit_name    The unit name (optional).
	 * @param int|null    $timeout      Request timeout in seconds. Defaults to the
	 *                                  client's own timeout. Callers on a request
	 *                                  path a customer is waiting on should pass a
	 *                                  shorter one — the credit count is an estimate,
	 *                                  not something worth stalling a cart for.
	 * @return int|false The number of credits that would be issued, or false on failure.
	 */
	public function calculate_credits( float $unit_value, ?string $contact_uuid = null, ?string $unit_name = null, ?int $timeout = null ) {
		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			return false;
		}

		$params = array(
			'shop_uuid'  => $shop_uuid,
			'unit_value' => $unit_value,
		);

		if ( null !== $contact_uuid ) {
			$params['contact_uuid'] = $contact_uuid;
		}

		if ( null !== $unit_name ) {
			$params['unit_name'] = $unit_name;
		}

		try {
			/** Raw credit-calculation payload. @var LeatCreditReceptionCalculateRaw $response */
			$options  = null === $timeout ? array() : array( 'timeout' => $timeout );
			$response = $this->client->get( '/api/v3/oauth/clients/credit-receptions/calculate', $params, $options )->get_array_data() ?? array();
			return $response['credits'] ?? false;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error calculating credits' );
			return false;
		}
	}

	/**
	 * Apply credits to a contact.
	 *
	 * @param string      $contact_uuid The contact UUID.
	 * @param int|null    $credits      The number of credits to apply.
	 * @param float|null  $unit_value   The unit value.
	 * @param string|null $unit_name    The unit name.
	 * @return LeatCreditReception|false The raw credit reception payload, or false on failure.
	 */
	public function apply_credits( string $contact_uuid, ?int $credits = null, ?float $unit_value = null, ?string $unit_name = null ) {
		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			return false;
		}

		$params = array(
			'shop_uuid'    => $shop_uuid,
			'contact_uuid' => $contact_uuid,
		);

		if ( null !== $credits ) {
			$params['credits'] = $credits;
		}

		if ( null !== $unit_value ) {
			$params['unit_value'] = $unit_value;
		}

		if ( null !== $unit_name ) {
			$params['unit_name'] = $unit_name;
		}

		// Ensure that either credits or unit_value is set.
		if ( ! isset( $params['credits'] ) && ! isset( $params['unit_value'] ) ) {
			return false;
		}

		try {
			/** Raw credit reception payload. @var LeatCreditReception|null $response */
			$response = $this->client->post( '/api/v3/oauth/clients/credit-receptions', $params )->get_array_data();

			return $response ?? false;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error applying credits' );
			return false;
		}
	}

	/**
	 * Give a contact a number of credits and classify the answer.
	 *
	 * @param string $contact_uuid The contact UUID.
	 * @param int    $credits      The number of credits; negative takes credits away.
	 * @return LoyaltyMutationOutcome
	 */
	public function apply_credits_with_outcome( string $contact_uuid, int $credits ): LoyaltyMutationOutcome {
		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			return LoyaltyMutationOutcome::rejected( 'Shop UUID not set.' );
		}

		try {
			$response = $this->client->post(
				'/api/v3/oauth/clients/credit-receptions',
				array(
					'shop_uuid'    => $shop_uuid,
					'contact_uuid' => $contact_uuid,
					'credits'      => $credits,
				)
			)->get_array_data();

			if ( null === $response ) {
				return LoyaltyMutationOutcome::ambiguous( 'Leat returned no credit reception.' );
			}

			return LoyaltyMutationOutcome::confirmed( $response );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error applying credits' );

			return $th instanceof ApiException && $th->was_rejected()
				? LoyaltyMutationOutcome::rejected( $th->getMessage() )
				: LoyaltyMutationOutcome::ambiguous( $th->getMessage() );
		}
	}
}
