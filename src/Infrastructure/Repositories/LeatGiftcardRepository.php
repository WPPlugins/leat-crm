<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Infrastructure\Formatters\GiftcardFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatGiftcardRepository
 *
 * Leat-specific implementation for gift card data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatGiftcardRepositoryInterface; raw-API input shapes are declared on
 * GiftcardFormatter.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatGiftcard from LeatGiftcardRepositoryInterface
 * @phpstan-import-type LeatGiftcardProgram from LeatGiftcardRepositoryInterface
 * @phpstan-import-type LeatGiftcardTransaction from LeatGiftcardRepositoryInterface
 * @phpstan-import-type LeatGiftcardRaw from GiftcardFormatter
 * @phpstan-import-type LeatGiftcardProgramRaw from GiftcardFormatter
 */
class LeatGiftcardRepository implements LeatGiftcardRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Giftcard formatter instance.
	 *
	 * @var GiftcardFormatter
	 */
	private GiftcardFormatter $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Human-readable detail of the most recent create_giftcard() failure.
	 *
	 * Set on every create_giftcard() call (null on success) so callers can surface
	 * the real reason a card could not be created — the exact HTTP status/message
	 * would otherwise only reach the .htaccess-protected debug log.
	 *
	 * @var string|null
	 */
	private ?string $last_create_error = null;

	/**
	 * Human-readable detail of the most recent create_transaction() failure.
	 *
	 * Set on every create_transaction() call (null on success) so the funding
	 * failure notes can carry the real reason (e.g. "HTTP 404: Shop not found")
	 * instead of only an ambiguity marker.
	 *
	 * @var string|null
	 */
	private ?string $last_transaction_error = null;

	/**
	 * Whether Leat certainly did not apply the most recent create_transaction() call.
	 *
	 * @var bool
	 */
	private bool $last_transaction_not_processed = false;

	/**
	 * Constructor.
	 *
	 * @param Logger            $logger The logger instance.
	 * @param GiftcardFormatter $formatter The giftcard formatter instance.
	 * @param Client            $client API client.
	 */
	public function __construct( Logger $logger, GiftcardFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * Find a gift card by its hash.
	 *
	 * @param  string $hash The gift card hash.
	 * @return LeatGiftcard|null The formatted gift card (GiftcardFormatter output;
	 *   `amount` is the current balance in cents), or null if not found / on error.
	 */
	public function find_by_hash( string $hash ): ?array {
		try {
			/** The raw API gift card payload. @var LeatGiftcardRaw|null $giftcard */
			$giftcard = $this->client->get(
				'/api/v3/oauth/clients/giftcards/find-one-by',
				array( 'hash' => strtoupper( $hash ) )
			)->get_array_data();

			if ( ! $giftcard ) {
				return null;
			}

			return $this->formatter->format( $giftcard );
		} catch ( \Throwable $e ) {
			// The hash is caller-supplied: keep it in the JSON-encoded context, never in the log line's text.
			$this->logger->error( 'Error finding gift card by hash', $this->exception_context( $e, array( 'hash' => $hash ) ) );

			return null;
		}
	}

	/**
	 * Get the transactions for a gift card.
	 *
	 * @param  string $uuid The gift card UUID.
	 * @return list<LeatGiftcardTransaction>|null The transactions (`amount_in_cents`
	 *   positive for credit, negative for debit; `created_at` normalized to DateTime),
	 *   or null if not found.
	 */
	public function get_transactions( string $uuid ): ?array {
		try {
			// Get the gift card to retrieve its hash.
			/** The raw API gift card payload. @var LeatGiftcardRaw|null $giftcard */
			$giftcard = $this->client->get( "/api/v3/oauth/clients/giftcards/{$uuid}" )->get_array_data();

			if ( ! $giftcard ) {
				$this->logger->error( 'Gift card not found', array( 'uuid' => $uuid ) );
				return null;
			}

			$hash = $giftcard['hash'] ?? null;

			if ( ! $hash ) {
				$this->logger->error( 'Gift card has no hash', array( 'uuid' => $uuid ) );
				return null;
			}

			// Use the direct API call with giftcard_hash filter.
			// Note: The SDK's giftcard_uuid filter parameter doesn't work correctly.
			$response = $this->client->get(
				'/api/v3/oauth/clients/giftcard-transactions',
				array(
					'giftcard_hash' => $hash,
					'perPage'       => 100,
				)
			);

			$transactions_data = $response->get_array_data();

			if ( null === $transactions_data ) {
				$this->logger->error(
					'Unexpected API response structure',
					array(
						'uuid'          => $uuid,
						'response_type' => gettype( $response->get_data() ),
					)
				);
				return null;
			}

			if ( empty( $transactions_data ) ) {
				return array();
			}

			$transactions = array();
			foreach ( $transactions_data as $transaction ) {
				if ( ! is_array( $transaction ) ) {
					continue;
				}

				$transactions[] = $this->normalize_transaction( $transaction );
			}

			return $transactions;
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Error getting gift card transactions',
				$this->exception_context( $e, array( 'uuid' => $uuid ) )
			);
			return null;
		}
	}

	/**
	 * Create giftcard transaction.
	 *
	 * @param  string $uuid   The gift card UUID.
	 * @param  int    $amount_in_cents The amount to create the transaction for (in cents, negative for debit).
	 * @param  string $shop_uuid The shop UUID.
	 * @return LeatGiftcardTransaction|null The created transaction (type "STANDARD",
	 *   `created_at` normalized to DateTime), or null on failure.
	 */
	public function create_transaction( string $uuid, int $amount_in_cents, string $shop_uuid ): ?array {
		return $this->attempt_create_transaction( $uuid, $amount_in_cents, $shop_uuid )['transaction'];
	}

	/**
	 * Create a gift card transaction and say whether a failure was definite.
	 *
	 * Only a refused request (a decoded 4xx answer) is definite. Anything else after the request
	 * left, such as a timeout, a 5xx or an unreadable answer, may still have moved the balance.
	 *
	 * @param  string $uuid            The gift card UUID.
	 * @param  int    $amount_in_cents The amount in cents, negative for a debit.
	 * @param  string $shop_uuid       The shop UUID.
	 * @return array{transaction: LeatGiftcardTransaction|null, definite_failure: bool, not_processed: bool}
	 */
	public function attempt_create_transaction( string $uuid, int $amount_in_cents, string $shop_uuid ): array {
		$this->last_transaction_error         = null;
		$this->last_transaction_not_processed = false;

		try {
			$giftcard_transaction = $this->client->post(
				'/api/v3/oauth/clients/giftcard-transactions',
				array(
					'giftcard_uuid'   => $uuid,
					'amount_in_cents' => $amount_in_cents,
					'shop_uuid'       => $shop_uuid,
					'type'            => 1,
				)
			);

			$data = $giftcard_transaction->get_array_data();

			if ( null === $data ) {
				$this->logger->error( 'Unexpected payload creating gift card transaction', array( 'uuid' => $uuid ) );
				$this->last_transaction_error = 'Leat returned an unexpected (empty) response when creating the gift card transaction.';

				return array(
					'transaction'      => null,
					'definite_failure' => false,
					'not_processed'    => false,
				);
			}

			return array(
				'transaction'      => $this->normalize_transaction( $data ),
				'definite_failure' => false,
				'not_processed'    => false,
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating gift card transaction', $this->exception_context( $e ) );
			$this->last_transaction_error = $this->describe_api_error( $e );

			$definite = $e instanceof \Leat\Api\ApiException && $e->was_rejected();

			$this->last_transaction_not_processed = $definite || $e instanceof \Leat\Api\MaintenanceModeException;

			return array(
				'transaction'      => null,
				'definite_failure' => $definite,
				'not_processed'    => $this->last_transaction_not_processed,
			);
		}
	}

	/**
	 * Human-readable detail of the most recent create_transaction() failure.
	 *
	 * @return string|null Null when the last create_transaction() call succeeded.
	 */
	public function get_last_transaction_error(): ?string {
		return $this->last_transaction_error;
	}

	/**
	 * Whether Leat certainly did not apply the most recent create_transaction() call.
	 *
	 * True for a refused request (a decoded 4xx answer) and for Leat's maintenance-mode answer
	 * (HTTP 503), which it gives before handling the request. False after a success and after any
	 * failure that may still have moved the balance.
	 *
	 * @return bool
	 */
	public function last_transaction_not_processed(): bool {
		return $this->last_transaction_not_processed;
	}

	/**
	 * Reverse a gift card transaction.
	 *
	 * @param  string $tx_uuid The gift card transaction UUID.
	 * @return LeatGiftcardTransaction|null The reversed transaction (type "REVERSAL",
	 *   `amount_in_cents` has the opposite sign of the original), or null on failure.
	 */
	public function reverse_transaction( string $tx_uuid ): ?array {
		return $this->attempt_reverse_transaction( $tx_uuid )['transaction'];
	}

	/**
	 * Reverse a gift card transaction and say how a failure ended.
	 *
	 * Only a refused request (a decoded 4xx answer) is definite. Anything else after the request
	 * left, such as a timeout, a 5xx or an unreadable answer, may still have reversed it.
	 *
	 * @param  string $tx_uuid The gift card transaction UUID.
	 * @return array{transaction: LeatGiftcardTransaction|null, definite_failure: bool, leat_code: int, error: string|null}
	 */
	public function attempt_reverse_transaction( string $tx_uuid ): array {
		try {
			$giftcard_transaction = $this->client->post(
				"/api/v3/oauth/clients/giftcard-transactions/{$tx_uuid}/reverse",
				array()
			);

			$data = $giftcard_transaction->get_array_data();

			if ( null === $data ) {
				$this->logger->error( 'Unexpected payload reversing gift card transaction', array( 'tx_uuid' => $tx_uuid ) );

				return array(
					'transaction'      => null,
					'definite_failure' => false,
					'leat_code'        => 0,
					'error'            => 'Leat returned an unexpected (empty) response when reversing the gift card transaction.',
				);
			}

			return array(
				'transaction'      => $this->normalize_transaction( $data ),
				'definite_failure' => false,
				'leat_code'        => 0,
				'error'            => null,
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error reversing gift card transaction', $this->exception_context( $e ) );

			$api_error = $e instanceof \Leat\Api\ApiException ? $e : null;

			return array(
				'transaction'      => null,
				'definite_failure' => null !== $api_error && $api_error->was_rejected(),
				'leat_code'        => null !== $api_error ? $api_error->get_leat_code() : 0,
				'error'            => $this->describe_api_error( $e ),
			);
		}
	}

	/**
	 * Get a gift card's current balance, in cents, by its UUID.
	 *
	 * Reads the authoritative live balance from the Leat API (the card's
	 * `amount_in_cents`, which reflects the current spendable value after every
	 * funding and redemption — NOT the original load). Returns null on any lookup
	 * failure so callers can distinguish "unknown" from "zero" and refuse to guess.
	 *
	 * @param  string $uuid The gift card UUID.
	 * @return int|null The current balance in cents, or null if the card could not be read.
	 */
	public function get_balance_in_cents( string $uuid ): ?int {
		try {
			$giftcard = $this->client->get( "/api/v3/oauth/clients/giftcards/{$uuid}" )->get_data();

			if ( ! is_array( $giftcard ) || ! isset( $giftcard['amount_in_cents'] ) ) {
				$this->logger->error( 'Gift card not found for balance lookup', array( 'uuid' => $uuid ) );
				return null;
			}

			return (int) $giftcard['amount_in_cents'];
		} catch ( \Throwable $e ) {
			$this->logger->error( "Error getting gift card balance for {$uuid}", $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Create a new gift card in Leat.
	 *
	 * @see This creates a gift card, but it's not funded. A transaction must be created to add value.
	 * @param string $giftcard_program_uuid The gift card program UUID.
	 * @return LeatGiftcard|null The formatted created gift card, or null on failure.
	 */
	public function create_giftcard( string $giftcard_program_uuid ): ?array {
		$this->last_create_error = null;

		try {
			$response = $this->client->post(
				'/api/v3/oauth/clients/giftcards',
				array(
					// 0: Physical, 1: Digital. Only the creation of Digital Giftcards is supported at this time.
					'type'                  => 1,
					'giftcard_program_uuid' => $giftcard_program_uuid,
				)
			);

			/** The raw API gift card payload. @var LeatGiftcardRaw|null $data */
			$data = $response->get_array_data();

			if ( null === $data ) {
				$this->logger->error( 'Unexpected payload creating gift card', array( 'program' => $giftcard_program_uuid ) );
				$this->last_create_error = 'Leat returned an unexpected (empty) response when creating the gift card.';

				return null;
			}

			$giftcard = $this->formatter->format( $data );

			if ( empty( $giftcard['uuid'] ) ) {
				$this->logger->error( 'Gift card created without a uuid in the response', array( 'program' => $giftcard_program_uuid ) );
				$this->last_create_error = 'Leat returned a success response without a gift card uuid.';

				return null;
			}

			return $giftcard;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating gift card', $this->exception_context( $e ) );
			$this->last_create_error = $this->describe_api_error( $e );

			return null;
		}
	}

	/**
	 * Human-readable detail of the most recent create_giftcard() failure.
	 *
	 * @return string|null Null when the last create_giftcard() call succeeded.
	 */
	public function get_last_create_error(): ?string {
		return $this->last_create_error;
	}

	/**
	 * Build a short, admin-facing description of a failed API call.
	 *
	 * For an ApiException this includes the HTTP status so an intermittent timeout
	 * (status 0, transport error) reads differently from a rejection (e.g. 422).
	 *
	 * @param \Throwable $e The caught error.
	 * @return string
	 */
	private function describe_api_error( \Throwable $e ): string {
		if ( $e instanceof \Leat\Api\NotConnectedException ) {
			return $e->getMessage();
		}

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
	 * Build the payload for the gift card send-by-email API call.
	 *
	 * Public + static so it can be unit-tested in isolation from the HTTP layer.
	 *
	 * @param string      $contact_uuid   The Leat contact UUID receiving the gift card.
	 * @param string|null $message        Optional custom message included with the gift card.
	 * @param string|null $recipient_name Optional recipient name (rendered via {{custom.recipient_name}}).
	 * @return array{contact_uuid: string, merge_tags?: array<string,string>}
	 */
	public static function build_send_email_payload( string $contact_uuid, ?string $message, ?string $recipient_name ): array {
		$payload = array( 'contact_uuid' => $contact_uuid );

		$merge_tags = array();
		if ( ! empty( $message ) ) {
			$merge_tags['custom.message'] = $message;
		}
		if ( ! empty( $recipient_name ) ) {
			$merge_tags['custom.recipient_name'] = $recipient_name;
		}

		if ( ! empty( $merge_tags ) ) {
			$payload['merge_tags'] = $merge_tags;
		}

		return $payload;
	}

	/**
	 * Send a gift card email.
	 *
	 * @param string      $giftcard_uuid  The gift card UUID.
	 * @param string      $contact_uuid   The contact UUID.
	 * @param string|null $message        The message to include with the gift card.
	 * @param string|null $recipient_name The recipient name, sent as {{custom.recipient_name}}.
	 *
	 * @return array<string, mixed>|null The API response payload, or null on failure.
	 *   Endpoint never live-verified; shape intentionally left loose.
	 * @throws \Throwable When the API request fails.
	 */
	public function send_giftcard_email(
		string $giftcard_uuid,
		string $contact_uuid,
		?string $message = null,
		?string $recipient_name = null
	): ?array {
		try {
			$payload = self::build_send_email_payload( $contact_uuid, $message, $recipient_name );

			// @note: This endpoint is not in the SDK yet.
			$response = $this->client->post( "/api/v3/oauth/clients/giftcards/{$giftcard_uuid}/send-by-email", $payload );

			if ( $response->get_data() ) {
				$data = $response->get_data();

				// Ensure we always return an array or null, never a string.
				if ( is_array( $data ) ) {
					return $data;
				}

				// If the response is a string (success message), wrap it in an array.
				return array( 'message' => $data );
			}

			$this->logger->error(
				'Error response from send gift card email API',
				array( 'response' => json_decode( wp_json_encode( $response ), true ) )
			);
			return null;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error sending gift card email', $this->exception_context( $e ) );

			throw $e;
		}
	}

	/**
	 * List all gift card programs.
	 *
	 * @return list<LeatGiftcardProgram>|null The formatted programs (raw items also
	 *   carry `id`, `card_count`, `settles` — see LeatGiftcardProgramRaw), or null on
	 *   failure.
	 */
	public function list_giftcard_programs(): ?array {
		try {
			/** The raw API program list. @var list<LeatGiftcardProgramRaw> $response */
			$response = $this->client->get( '/api/v3/oauth/clients/giftcard-programs' )->get_list_data();

			$programs = array();

			foreach ( $response as $program ) {
				if ( ! is_array( $program ) ) {
					continue;
				}

				$programs[] = $this->formatter->format_giftcard_program( $program );
			}

			return $programs;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error listing gift card programs', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Get the expiry-in-days for a gift card program.
	 *
	 * Builds and caches a uuid => expiration_days map so checkout render / Store
	 * API cart polls don't hit the remote program list on every request.
	 *
	 * @param string $program_uuid The program UUID.
	 * @return int Expiration days, or 0 when the program has no expiry / is unknown.
	 */
	public function get_expiration_days_for_program( string $program_uuid ): int {
		$map = $this->get_program_expiration_map();
		return isset( $map[ $program_uuid ] ) ? (int) $map[ $program_uuid ] : 0;
	}

	/**
	 * Build (and cache) a uuid => expiration_days map for all programs.
	 *
	 * @return array<string,int>
	 */
	private function get_program_expiration_map(): array {
		// In-request memo first (covers multiple line items in one request).
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}

		$cache_key = 'leat_giftcard_program_expiry_map';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			$memo = $cached;
			return $memo;
		}

		// Not remembered, so the programs load as soon as the site has a key.
		if ( ! $this->client->has_key() ) {
			return array();
		}

		$map      = array();
		$programs = $this->list_giftcard_programs();
		if ( $programs ) {
			foreach ( $programs as $program ) {
				if ( ! empty( $program['uuid'] ) ) {
					$map[ $program['uuid'] ] = (int) ( $program['expiration_days'] ?? 0 );
				}
			}
		}

		set_transient( $cache_key, $map, HOUR_IN_SECONDS );
		$memo = $map;
		return $memo;
	}

	/**
	 * Get the min/max amount limits (in cents) for a gift card program.
	 *
	 * Either side may be null when the program has no limit configured on that side.
	 *
	 * @param string $program_uuid The program UUID.
	 * @return array{min: ?int, max: ?int}
	 */
	public function get_limits_for_program( string $program_uuid ): array {
		$map = $this->get_program_limits_map();
		return $map[ $program_uuid ] ?? array(
			'min' => null,
			'max' => null,
		);
	}

	/**
	 * Build (and cache) a uuid => [min, max] map for all programs.
	 *
	 * Bypasses the SDK's GiftcardProgram model and reads the raw API response, because
	 * the upstream piggy/piggy-php-sdk model doesn't expose `min_amount_in_cents` (only `max`),
	 * and that SDK is regenerated from upstream by Strauss on every install — we cannot
	 * patch it locally and have the change persist.
	 *
	 * @return array<string,array{min: ?int, max: ?int}>
	 */
	private function get_program_limits_map(): array {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}

		$cache_key = 'leat_giftcard_program_limits_map';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			$memo = $cached;
			return $memo;
		}

		// Not remembered, so the programs load as soon as the site has a key.
		if ( ! $this->client->has_key() ) {
			return array();
		}

		$map = array();
		try {
			$data = $this->client->get( '/api/v3/oauth/clients/giftcard-programs' )->get_data();
			if ( is_array( $data ) ) {
				foreach ( $data as $program ) {
					if ( ! is_array( $program ) || empty( $program['uuid'] ) ) {
						continue;
					}
					$map[ $program['uuid'] ] = array(
						'min' => isset( $program['min_amount_in_cents'] ) ? (int) $program['min_amount_in_cents'] : null,
						'max' => isset( $program['max_amount_in_cents'] ) ? (int) $program['max_amount_in_cents'] : null,
					);
				}
			}
		} catch ( \Throwable $e ) {
			$this->logger->warning(
				'Could not refresh gift card program limits map; pre-checkout validation will allow this request through.',
				$this->exception_context( $e )
			);
			// Cache the empty result briefly so a dead API doesn't get hammered every cart fetch.
			set_transient( $cache_key, array(), MINUTE_IN_SECONDS * 5 );
			$memo = array();
			return $memo;
		}

		set_transient( $cache_key, $map, HOUR_IN_SECONDS );
		$memo = $map;
		return $memo;
	}

	/**
	 * Preserve the existing transaction shape, including DateTime conversion.
	 *
	 * This is the trust boundary where the raw API transaction payload
	 *  is blessed as LeatGiftcardTransaction.
	 *
	 * @param array $transaction Transaction response.
	 * @return LeatGiftcardTransaction
	 */
	private function normalize_transaction( array $transaction ): array {
		if ( ! empty( $transaction['created_at'] ) && ! ( $transaction['created_at'] instanceof \DateTime ) ) {
			$transaction['created_at'] = new \DateTime( $transaction['created_at'] );
		}

		/** The blessed transaction shape. @var LeatGiftcardTransaction $normalized */
		$normalized = $transaction;

		return $normalized;
	}
}
