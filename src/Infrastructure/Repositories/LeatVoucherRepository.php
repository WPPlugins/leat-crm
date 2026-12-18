<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatVoucherRepositoryInterface;
use Leat\Infrastructure\Formatters\PromotionFormatter;
use Leat\Infrastructure\Formatters\VoucherFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatVoucherRepository
 *
 * Leat-specific implementation for voucher data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatVoucherRepositoryInterface; raw-API input shapes are declared on
 * VoucherFormatter (vouchers) and PromotionFormatter (promotions).
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatVoucher from LeatVoucherRepositoryInterface
 * @phpstan-import-type LeatVoucherPromotionSummary from LeatVoucherRepositoryInterface
 * @phpstan-import-type LeatVoucherRaw from VoucherFormatter
 * @phpstan-import-type LeatPromotionRaw from PromotionFormatter
 */
class LeatVoucherRepository implements LeatVoucherRepositoryInterface {
	use LogsExceptions;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Voucher formatter instance.
	 *
	 * @var VoucherFormatter
	 */
	private VoucherFormatter $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger           $logger    The logger instance.
	 * @param VoucherFormatter $formatter The voucher formatter instance.
	 * @param Client           $client    API client.
	 */
	public function __construct( Logger $logger, VoucherFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * Create a new voucher in Leat.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param string|null $contact_uuid   Optional contact UUID.
	 * @return LeatVoucher|null The formatted created voucher (VoucherFormatter
	 *   output), or null on failure.
	 */
	public function create_voucher( string $promotion_uuid, ?string $contact_uuid = null ): ?array {
		return $this->attempt_create_voucher( $promotion_uuid, $contact_uuid )['voucher'];
	}

	/**
	 * Create a new voucher in Leat and say whether a failure was definite.
	 *
	 * Only a refused request (a decoded 4xx answer) is definite. Anything else after the request
	 * left, such as a timeout, a 5xx or an unreadable answer, may still have created the voucher.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param string|null $contact_uuid   Optional contact UUID.
	 * @return array{voucher: LeatVoucher|null, definite_failure: bool}
	 */
	public function attempt_create_voucher( string $promotion_uuid, ?string $contact_uuid = null ): array {
		try {
			$body = array(
				'promotion_uuid' => $promotion_uuid,
			);

			if ( $contact_uuid ) {
				$body['contact_uuid'] = $contact_uuid;
			}

			/** The raw API voucher payload. @var LeatVoucherRaw|null $response */
			$response = $this->client->post( '/api/v3/oauth/clients/vouchers', $body )->get_array_data();

			if ( null === $response ) {
				$this->logger->error( 'Unexpected payload creating voucher', array( 'promotion_uuid' => $promotion_uuid ) );

				return array(
					'voucher'          => null,
					'definite_failure' => false,
				);
			}

			return array(
				'voucher'          => $this->formatter->format( $response ),
				'definite_failure' => false,
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error creating voucher', $this->exception_context( $e ) );

			return array(
				'voucher'          => null,
				'definite_failure' => $e instanceof ApiException && $e->was_rejected(),
			);
		}
	}

	/**
	 * Find a voucher by its code.
	 *
	 * @param string $code The voucher code.
	 * @return LeatVoucher|null The formatted voucher (VoucherFormatter output),
	 *   or null if not found / on error.
	 */
	public function find_by_code( string $code ): ?array {
		try {
			/** The raw API voucher payload. @var LeatVoucherRaw|null $response */
			$response = $this->client->get(
				'/api/v3/oauth/clients/vouchers/find',
				array( 'code' => strtoupper( $code ) )
			)->get_array_data();

			if ( ! $response ) {
				return null;
			}

			return $this->formatter->format( $response );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error finding voucher by code.', $this->exception_context( $e, array( 'voucher_code' => $code ) ) );

			return null;
		}
	}

	/**
	 * List all promotions.
	 *
	 * Builds promotion summaries straight from the raw payload (no formatter).
	 * Note: the live `GET /promotions` endpoint ignores `status` and `limit`
	 * query params server-side and returns every promotion with `meta: []`
	 * (no pagination object).
	 *
	 * @return list<LeatVoucherPromotionSummary>|null The promotion summaries
	 *   (raw items also carry `redemptions_per_voucher` and `attributes` — see
	 *   LeatPromotionRaw), or null on failure.
	 */
	public function list_promotions(): ?array {
		try {
			/** The raw API promotion list. @var list<LeatPromotionRaw> $response */
			$response = $this->client->get( '/api/v3/oauth/clients/promotions' )->get_list_data();

			$promotions = array();

			foreach ( $response as $promotion ) {
				if ( ! is_array( $promotion ) || empty( $promotion['uuid'] ) ) {
					continue;
				}

				$promotions[] = array(
					'uuid'                => $promotion['uuid'],
					'name'                => $promotion['name'] ?? null,
					'description'         => $promotion['description'] ?? null,
					'type'                => $promotion['type'] ?? null,
					'voucher_limit'       => $promotion['voucher_limit'] ?? null,
					'limit_per_contact'   => $promotion['limit_per_contact'] ?? null,
					'expiration_duration' => $promotion['expiration_duration'] ?? null,
				);
			}

			return $promotions;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error listing promotions', $this->exception_context( $e ) );

			return null;
		}
	}

	/**
	 * Deactivate a voucher.
	 *
	 * @param string $voucher_uuid The voucher UUID.
	 * @return bool Whether the voucher was deactivated successfully.
	 */
	public function deactivate_voucher( string $voucher_uuid ): bool {
		try {
			$response = $this->client->put(
				"/api/v3/oauth/clients/vouchers/{$voucher_uuid}",
				array(
					'status' => 'DEACTIVATED',
				)
			)->get_data();

			return is_array( $response ) && 'DEACTIVATED' === strtoupper( $response['status'] ?? '' );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error deactivating voucher', $this->exception_context( $e ) );

			return false;
		}
	}

	/**
	 * Read one page of a promotion's vouchers.
	 *
	 * Rows are built from the raw payload and carry only what the stats show. The code is returned
	 * to the caller but never written to a log.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param int         $page           Page, from 1.
	 * @param int         $per_page       Vouchers per page.
	 * @param string|null $status         Leat voucher status to filter on, or null for all.
	 * @return array{items: list<array<string, mixed>>, total: int, last_page: int}|null Null on failure.
	 */
	public function get_promotion_voucher_page( string $promotion_uuid, int $page, int $per_page, ?string $status = null ): ?array {
		try {
			$query = array(
				'promotion_uuid' => $promotion_uuid,
				'page'           => max( 1, $page ),
				'limit'          => max( 1, min( 250, $per_page ) ),
			);

			if ( null !== $status && '' !== $status ) {
				$query['status'] = $status;
			}

			$response = $this->client->get( '/api/v3/oauth/clients/vouchers', $query );
			$raw      = $response->get_array_data();
			$meta     = $response->get_meta();

			if ( null === $raw || ! is_array( $meta ) || ! isset( $meta['total'] ) ) {
				$this->logger->error( 'Unexpected payload listing promotion vouchers', array( 'promotion_uuid' => $promotion_uuid ) );

				return null;
			}

			$items = array();

			foreach ( $raw as $voucher ) {
				if ( ! is_array( $voucher ) || empty( $voucher['uuid'] ) ) {
					continue;
				}

				$contact = isset( $voucher['contact'] ) && is_array( $voucher['contact'] ) ? $voucher['contact'] : array();

				$items[] = array(
					'uuid'            => (string) $voucher['uuid'],
					'code'            => isset( $voucher['code'] ) ? (string) $voucher['code'] : '',
					'status'          => isset( $voucher['status'] ) ? strtoupper( (string) $voucher['status'] ) : '',
					'contact_uuid'    => isset( $contact['uuid'] ) ? (string) $contact['uuid'] : null,
					'contact_email'   => isset( $contact['email'] ) ? (string) $contact['email'] : null,
					'redeemed_at'     => isset( $voucher['redeemed_at'] ) ? (string) $voucher['redeemed_at'] : null,
					'expiration_date' => isset( $voucher['expiration_date'] ) ? (string) $voucher['expiration_date'] : null,
					'times_redeemed'  => isset( $voucher['times_redeemed'] ) ? (int) $voucher['times_redeemed'] : 0,
				);
			}

			return array(
				'items'     => $items,
				'total'     => (int) $meta['total'],
				'last_page' => max( 1, (int) ( $meta['last_page'] ?? 1 ) ),
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error listing promotion vouchers', $this->exception_context( $e, array( 'promotion_uuid' => $promotion_uuid ) ) );

			return null;
		}
	}
}
