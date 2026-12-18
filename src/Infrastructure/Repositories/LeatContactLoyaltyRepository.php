<?php
/**
 * Contacts' balance and tier, a page of the tenant at a time.
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\Client;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Reads Leat's contact list (`GET /contacts`) for the points balance, tier and loyalty activity of each contact.
 *
 * The list returns 100 contacts per call at most, each with `credit_balance` and `tier`, and
 * takes no filter by UUID or email (verified live: such parameters are ignored). It is the only
 * call that returns many contacts' balance and tier at once, so the background refresh walks it.
 * It is sorted by creation date, oldest first, so contacts created during a walk land at the end.
 *
 * @phpstan-type ContactEngagement array{last_activity: int|null, credits_received: int|null}
 * @phpstan-type ContactLoyaltyRow array{uuid: string, credits: int, tier: array{uuid: string, name: string}|null, engagement: ContactEngagement}
 */
class LeatContactLoyaltyRepository {
	use LogsExceptions;

	/**
	 * Most contacts Leat returns per call.
	 */
	public const MAX_LIMIT = 100;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param Client $client API client.
	 * @param Logger $logger Logger.
	 */
	public function __construct( Client $client, Logger $logger ) {
		$this->client = $client;
		$this->logger = $logger;
	}

	/**
	 * One page of the tenant's contacts.
	 *
	 * @param int $page  Page number, from 1.
	 * @param int $limit Contacts per page, at most 100.
	 * @return array{status: 'ok', contacts: list<ContactLoyaltyRow>, last_page: int, total: int}|array{status: 'unavailable'}
	 */
	public function list_page( int $page, int $limit = self::MAX_LIMIT ): array {
		try {
			$response = $this->client->get(
				'/api/v3/oauth/clients/contacts',
				array(
					'page'  => max( 1, $page ),
					'limit' => max( 1, min( self::MAX_LIMIT, $limit ) ),
					'sort'  => 'created_at',
				)
			);

			$rows = $response->get_data();
			$meta = $response->get_meta();
			if ( ! is_array( $rows ) ) {
				$this->logger->error( 'Contact list returned an unexpected response', array( 'page' => $page ) );
				return array( 'status' => 'unavailable' );
			}

			$contacts = array();
			foreach ( $rows as $row ) {
				$contact = self::parse_row( $row );
				if ( null !== $contact ) {
					$contacts[] = $contact;
				}
			}

			$meta = is_array( $meta ) ? $meta : array();

			return array(
				'status'    => 'ok',
				'contacts'  => $contacts,
				'last_page' => isset( $meta['last_page'] ) ? max( 1, (int) $meta['last_page'] ) : max( 1, $page ),
				'total'     => isset( $meta['total'] ) ? max( 0, (int) $meta['total'] ) : count( $contacts ),
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Could not read the contact list from Leat', $this->exception_context( $e, array( 'page' => $page ) ) );
			return array( 'status' => 'unavailable' );
		}
	}

	/**
	 * The UUID, balance and tier of one raw contact, or null when it has no UUID.
	 *
	 * @param mixed $row Raw contact.
	 * @return ContactLoyaltyRow|null
	 */
	public static function parse_row( $row ): ?array {
		if ( ! is_array( $row ) || empty( $row['uuid'] ) || ! is_string( $row['uuid'] ) ) {
			return null;
		}

		$credits = 0;
		if ( isset( $row['credit_balance']['balance'] ) && is_numeric( $row['credit_balance']['balance'] ) ) {
			$credits = (int) $row['credit_balance']['balance'];
		}

		$tier = null;
		if ( isset( $row['tier'] ) && is_array( $row['tier'] ) && ! empty( $row['tier']['uuid'] ) ) {
			$tier = array(
				'uuid' => (string) $row['tier']['uuid'],
				'name' => isset( $row['tier']['name'] ) ? (string) $row['tier']['name'] : '',
			);
		}

		return array(
			'uuid'       => $row['uuid'],
			'credits'    => $credits,
			'tier'       => $tier,
			'engagement' => self::engagement_from_values( isset( $row['current_values'] ) && is_array( $row['current_values'] ) ? $row['current_values'] : array() ),
		);
	}

	/**
	 * A contact's last loyalty transaction and total credits ever received, from its attribute values.
	 *
	 * Leat keeps both on every contact, across all channels, and returns them with the contact, so
	 * they cost no call of their own. Leat sends the date in UTC (the list without a marker, a single contact read with one).
	 *
	 * @param array<string, mixed> $values The contact's `current_values`.
	 * @return array{last_activity: int|null, credits_received: int|null} `credits_received` is null when Leat did not send it.
	 */
	public static function engagement_from_values( array $values ): array {
		$received = $values['loyalty_total_credits_received'] ?? null;

		return array(
			'last_activity'    => self::utc_timestamp( $values['loyalty_last_transaction_date'] ?? null ),
			'credits_received' => is_numeric( $received ) ? (int) $received : null,
		);
	}

	/**
	 * A date from Leat as a timestamp.
	 *
	 * @param mixed $value Date string, UTC unless it says otherwise.
	 * @return int|null Null when empty or unreadable.
	 */
	private static function utc_timestamp( $value ): ?int {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return null;
		}

		try {
			return ( new \DateTimeImmutable( $value, new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
		} catch ( \Exception $e ) {
			return null;
		}
	}
}
