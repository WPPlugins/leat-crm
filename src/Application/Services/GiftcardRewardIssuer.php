<?php
/**
 * Issues the Leat gift card a customer gets for a store credit or gift card reward.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\ValueObjects\GiftcardReward;
use Leat\Logger;

/**
 * Issues, records and reconciles reward gift cards.
 *
 * A reward reception has already spent the customer's credits when issue() runs. Issuing is two
 * Leat calls: creating the card (it starts with no balance) and funding it with a transaction.
 * Only funding gives the card value, so a failed create is always safe to undo by reversing the
 * reception. A funding call that fails without a definite refusal may still have landed, so it is
 * reconciled from the card's transaction history, and when that cannot prove the outcome the
 * reception is left alone and reported as unconfirmed.
 *
 * Every step is recorded in the customer's user meta, keyed by the reward reception, before the
 * Leat call it guards. A reception that already has a record is never issued again.
 *
 * @package Leat\Application\Services
 */
class GiftcardRewardIssuer {

	/**
	 * User meta key prefix; the reward reception UUID completes the key.
	 */
	public const META_PREFIX = '_leat_reward_giftcard_';

	public const STATE_ISSUING     = 'issuing';
	public const STATE_FUNDING     = 'funding';
	public const STATE_FUNDED      = 'funded';
	public const STATE_UNCONFIRMED = 'unconfirmed';
	public const STATE_FAILED      = 'failed';

	public const OUTCOME_ISSUED      = 'issued';
	public const OUTCOME_NOT_ISSUED  = 'not_issued';
	public const OUTCOME_UNCONFIRMED = 'unconfirmed';

	public const RECONCILED_NONE     = 'none';
	public const RECONCILED_FUNDED   = 'funded';
	public const RECONCILED_UNFUNDED = 'unfunded';
	public const RECONCILED_UNKNOWN  = 'unknown';
	// The card has history that matches no funding: it may hold value, so check it in Leat.
	public const RECONCILED_UNMATCHED = 'unmatched';

	/**
	 * How long after a funding attempt an empty card history proves the funding never happened.
	 *
	 * The API client gives up after 10 seconds, so a transaction Leat committed shows in the
	 * card's history long before this.
	 */
	public const FUNDING_SETTLE_SECONDS = 900;

	/**
	 * The most transactions one history page returns; a full page may hide the funding.
	 */
	private const HISTORY_PAGE_SIZE = 100;

	/**
	 * The most cards the customer's dashboard lists, newest first.
	 */
	public const DASHBOARD_LIMIT = 20;

	/**
	 * How long a card's balance is cached for the dashboard, in seconds.
	 */
	private const BALANCE_CACHE_SECONDS = 60;

	/**
	 * Gift card repository.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $giftcards;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatGiftcardRepositoryInterface $giftcards Gift card repository.
	 * @param Logger                          $logger    Logger.
	 */
	public function __construct( LeatGiftcardRepositoryInterface $giftcards, Logger $logger ) {
		$this->giftcards = $giftcards;
		$this->logger    = $logger;
	}

	/**
	 * Why a store credit or gift card reward cannot be redeemed now, checked before credits are spent.
	 *
	 * @param array $rule The formatted spend rule.
	 * @return string|null The reason, for the log, or null when it can be redeemed.
	 */
	public function get_unredeemable_reason( array $rule ): ?string {
		$cents   = GiftcardReward::to_cents( $rule['giftcardValue']['value'] ?? null );
		$program = $rule['giftcardProgramUuid']['value'] ?? null;

		if ( null === $cents ) {
			return 'The reward has no gift card value.';
		}

		if ( ! is_string( $program ) || '' === $program ) {
			return 'The reward has no gift card program.';
		}

		if ( '' === $this->get_shop_uuid() ) {
			return 'The store has no Leat shop to fund the gift card from.';
		}

		$limits = $this->giftcards->get_limits_for_program( $program );

		return GiftcardReward::limit_error( $cents, $limits['min'] ?? null, $limits['max'] ?? null );
	}

	/**
	 * The Leat gift card programs, for validating a reward's settings.
	 *
	 * @return array|null The programs, or null when they could not be loaded.
	 */
	public function get_programs(): ?array {
		return $this->giftcards->list_giftcard_programs();
	}

	/**
	 * Issue the gift card for a reward reception whose credits are already spent.
	 *
	 * @param array  $rule           The formatted spend rule.
	 * @param int    $user_id        The customer who redeemed the reward.
	 * @param string $contact_uuid   The customer's Loyalty Contact.
	 * @param string $reception_uuid The reward reception that spent the credits.
	 * @return array{status: string, record: array|null, error: string|null} The outcome:
	 *   issued (the card holds its value), not_issued (no card holds value, so the reception can
	 *   be reversed) or unconfirmed (the card may hold value; do not reverse the reception).
	 */
	public function issue( array $rule, int $user_id, string $contact_uuid, string $reception_uuid ): array {
		$existing = $this->find( $user_id, $reception_uuid );

		if ( null !== $existing ) {
			// Never issue twice for one reception.
			return self::STATE_FUNDED === $existing['state']
				? $this->outcome( self::OUTCOME_ISSUED, $existing )
				: $this->outcome( self::OUTCOME_UNCONFIRMED, $existing, 'A gift card was already being issued for this reward reception.' );
		}

		$type    = (string) ( $rule['type']['value'] ?? '' );
		$program = (string) ( $rule['giftcardProgramUuid']['value'] ?? '' );
		$cents   = GiftcardReward::to_cents( $rule['giftcardValue']['value'] ?? null );
		$shop    = $this->get_shop_uuid();

		if ( ! GiftcardReward::is_giftcard_type( $type ) || '' === $program || null === $cents || '' === $shop ) {
			return $this->outcome( self::OUTCOME_NOT_ISSUED, null, 'The reward is not set up to issue a gift card.' );
		}

		$now    = time();
		$record = array(
			'reception_uuid'   => $reception_uuid,
			'spend_rule_id'    => (int) ( $rule['id'] ?? 0 ),
			'type'             => $type,
			'program_uuid'     => $program,
			'value_cents'      => $cents,
			'currency'         => function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '',
			'shop_uuid'        => $shop,
			'contact_uuid'     => $contact_uuid,
			'state'            => self::STATE_ISSUING,
			'card_uuid'        => null,
			'card_hash'        => null,
			'expires_at'       => null,
			'transaction_uuid' => null,
			'attempted_at'     => null,
			'created_at'       => $now,
			'updated_at'       => $now,
			'error'            => null,
		);

		if ( ! $this->save( $user_id, $record ) ) {
			return $this->outcome( self::OUTCOME_NOT_ISSUED, null, 'Could not record the gift card before creating it.' );
		}

		try {
			$card = $this->giftcards->create_giftcard( $program );
		} catch ( \Throwable $e ) {
			$card = null;
		}

		if ( ! is_array( $card ) || empty( $card['uuid'] ) ) {
			// A card that was created without the answer reaching us has no balance: nothing to undo.
			$error = $this->giftcards->get_last_create_error() ?? 'Leat did not create the gift card.';

			return $this->fail( $user_id, $record, $error );
		}

		$expiry = $card['expiration_date'] ?? null;
		$record = $this->with(
			$record,
			array(
				'state'        => self::STATE_FUNDING,
				'card_uuid'    => (string) $card['uuid'],
				'card_hash'    => isset( $card['hash'] ) ? (string) $card['hash'] : '',
				'expires_at'   => $expiry instanceof \DateTimeInterface ? $expiry->format( DATE_ATOM ) : null,
				'attempted_at' => time(),
			)
		);

		if ( ! $this->save( $user_id, $record ) ) {
			// Without a durable funding record a lost answer could not be reconciled, so don't fund.
			return $this->outcome( self::OUTCOME_NOT_ISSUED, $record, 'Could not record the gift card before funding it.' );
		}

		try {
			$attempt = $this->giftcards->attempt_create_transaction( $record['card_uuid'], $cents, $shop );
		} catch ( \Throwable $e ) {
			$attempt = array(
				'transaction'      => null,
				'definite_failure' => false,
			);
		}

		$transaction_uuid = $attempt['transaction']['uuid'] ?? null;

		if ( is_string( $transaction_uuid ) && '' !== $transaction_uuid ) {
			return $this->fund( $user_id, $record, $transaction_uuid );
		}

		$error = $this->giftcards->get_last_transaction_error() ?? 'Leat did not confirm the gift card funding.';

		if ( ! empty( $attempt['definite_failure'] ) ) {
			return $this->fail( $user_id, $record, $error );
		}

		$matched = $this->find_funding_transaction( $record );

		if ( null !== $matched ) {
			return $this->fund( $user_id, $record, $matched );
		}

		$record = $this->with(
			$record,
			array(
				'state' => self::STATE_UNCONFIRMED,
				'error' => $error,
			)
		);
		$this->save( $user_id, $record );

		return $this->outcome( self::OUTCOME_UNCONFIRMED, $record, $error );
	}

	/**
	 * Settle whether a reward reception's gift card holds value, before staff return its credits.
	 *
	 * @param int    $user_id        The customer.
	 * @param string $reception_uuid The reward reception.
	 * Only a card whose history is empty well after the funding attempt counts as unfunded: the
	 * card was created for this reward alone, so any transaction on it may be the funding even when
	 * it doesn't match exactly (another amount or shop, a missing card UUID, a clock difference).
	 *
	 * @return string none (no gift card for this reception), funded (the card holds the value; keep
	 *   the credits spent), unfunded (no card holds value; the credits can be returned), unmatched
	 *   (the card has history that matches no funding; check it in Leat) or unknown.
	 */
	public function reconcile( int $user_id, string $reception_uuid ): string {
		$record = $this->find( $user_id, $reception_uuid );

		if ( null === $record ) {
			return self::RECONCILED_NONE;
		}

		switch ( $record['state'] ) {
			case self::STATE_FUNDED:
				return self::RECONCILED_FUNDED;
			case self::STATE_ISSUING:
			case self::STATE_FAILED:
				// Cards are only funded after a funding record is saved.
				return self::RECONCILED_UNFUNDED;
		}

		if ( empty( $record['card_uuid'] ) || empty( $record['attempted_at'] ) ) {
			return self::RECONCILED_UNKNOWN;
		}

		$transactions = $this->giftcards->get_transactions( (string) $record['card_uuid'] );

		if ( ! is_array( $transactions ) || count( $transactions ) >= self::HISTORY_PAGE_SIZE ) {
			return self::RECONCILED_UNKNOWN;
		}

		$matched = $this->match_funding( $record, $transactions );

		if ( null !== $matched ) {
			$this->fund( $user_id, $record, $matched );

			return self::RECONCILED_FUNDED;
		}

		if ( array() !== $transactions ) {
			// Kept on the record so the admin list can show the card for staff to check, without calling Leat.
			if ( empty( $record['unmatched_at'] ) ) {
				$this->save( $user_id, $this->with( $record, array( 'unmatched_at' => time() ) ) );
			}

			return self::RECONCILED_UNMATCHED;
		}

		if ( time() - (int) $record['attempted_at'] < self::FUNDING_SETTLE_SECONDS ) {
			return self::RECONCILED_UNKNOWN;
		}

		$this->fail( $user_id, $record, 'The card has no transactions; the funding never happened.' );

		return self::RECONCILED_UNFUNDED;
	}

	/**
	 * The record of a reward reception whose card reconcile() last found unmatched and that is still unsettled.
	 *
	 * @param int    $user_id        The customer.
	 * @param string $reception_uuid The reward reception.
	 * @return array|null Null when there is no such card, or it was settled since.
	 */
	public function find_unmatched( int $user_id, string $reception_uuid ): ?array {
		$record = $this->find( $user_id, $reception_uuid );

		if ( null === $record
			|| empty( $record['unmatched_at'] )
			|| empty( $record['card_uuid'] )
			|| '' === (string) ( $record['card_hash'] ?? '' )
			|| ! in_array( $record['state'], array( self::STATE_FUNDING, self::STATE_UNCONFIRMED ), true )
		) {
			return null;
		}

		return $record;
	}

	/**
	 * Record that staff checked an unmatched card in Leat and found it holds the reward's value.
	 *
	 * No Leat call: the card then counts as funded, so the reward's credits stay spent and the
	 * customer's dashboard lists it.
	 *
	 * @param int    $user_id        The customer.
	 * @param string $reception_uuid The reward reception.
	 * @param int    $staff_id       The staff member who checked the card.
	 * @return bool Whether the card is now recorded funded.
	 */
	public function confirm_funded_by_staff( int $user_id, string $reception_uuid, int $staff_id ): bool {
		$record = $this->find_unmatched( $user_id, $reception_uuid );

		if ( null === $record ) {
			return false;
		}

		return $this->save(
			$user_id,
			$this->with(
				$record,
				array(
					'state'           => self::STATE_FUNDED,
					'error'           => null,
					'staff_funded_by' => $staff_id,
					'staff_funded_at' => time(),
				)
			)
		);
	}

	/**
	 * The customer's reward gift cards that still hold value, newest first, for their dashboard.
	 *
	 * @param int $user_id The customer.
	 * @return list<array<string, mixed>> Cards in the shape of format_card().
	 */
	public function get_customer_cards( int $user_id ): array {
		$records = array_filter(
			$this->get_records( $user_id ),
			function ( $record ) {
				return self::STATE_FUNDED === $record['state'] && ! empty( $record['card_uuid'] );
			}
		);

		usort(
			$records,
			function ( $a, $b ) {
				return (int) $b['created_at'] <=> (int) $a['created_at'];
			}
		);

		$cards = array();

		foreach ( array_slice( $records, 0, self::DASHBOARD_LIMIT ) as $record ) {
			$balance = $this->get_cached_balance( (string) $record['card_uuid'] );

			if ( 0 === $balance ) {
				continue;
			}

			$cards[] = $this->format_card( $record, $balance );
		}

		return $cards;
	}

	/**
	 * The customer-facing view of a reward gift card.
	 *
	 * @param array    $record        The gift card record.
	 * @param int|null $balance_cents The current balance in cents, or null when unknown.
	 * @return array<string, mixed>
	 */
	public function format_card( array $record, ?int $balance_cents ): array {
		return array(
			'type'              => $record['type'],
			'code'              => (string) $record['card_hash'],
			'value_cents'       => (int) $record['value_cents'],
			'balance_cents'     => $balance_cents,
			'currency'          => (string) $record['currency'],
			'formatted_value'   => self::format_money( (int) $record['value_cents'], (string) $record['currency'] ),
			'formatted_balance' => null === $balance_cents ? null : self::format_money( $balance_cents, (string) $record['currency'] ),
			'expires_at'        => $record['expires_at'],
			'redeemed_at'       => gmdate( DATE_ATOM, (int) ( $record['created_at'] ?? time() ) ),
			'spend_rule_id'     => (int) ( $record['spend_rule_id'] ?? 0 ),
		);
	}

	/**
	 * An amount as the store shows prices, as plain text.
	 *
	 * @param int    $cents    The amount in cents.
	 * @param string $currency The currency code.
	 * @return string
	 */
	private static function format_money( int $cents, string $currency ): string {
		if ( function_exists( 'wc_price' ) ) {
			$args = '' !== $currency ? array( 'currency' => $currency ) : array();

			return trim( html_entity_decode( wp_strip_all_tags( wc_price( $cents / 100, $args ) ), ENT_QUOTES, 'UTF-8' ) );
		}

		return trim( $currency . ' ' . number_format( $cents / 100, 2, '.', '' ) );
	}

	/**
	 * The record for a reward reception.
	 *
	 * @param int    $user_id        The customer.
	 * @param string $reception_uuid The reward reception.
	 * @return array|null
	 */
	public function find( int $user_id, string $reception_uuid ): ?array {
		$record = get_user_meta( $user_id, self::META_PREFIX . $reception_uuid, true );

		return is_array( $record ) && isset( $record['state'] ) ? $record : null;
	}

	/**
	 * All of a customer's reward gift card records.
	 *
	 * @param int $user_id The customer.
	 * @return list<array>
	 */
	private function get_records( int $user_id ): array {
		$meta = get_user_meta( $user_id );

		if ( ! is_array( $meta ) ) {
			return array();
		}

		$records = array();

		foreach ( $meta as $key => $values ) {
			if ( 0 !== strpos( (string) $key, self::META_PREFIX ) || ! is_array( $values ) || array() === $values ) {
				continue;
			}

			$record = maybe_unserialize( reset( $values ) );

			if ( is_array( $record ) && isset( $record['state'] ) ) {
				$records[] = $record;
			}
		}

		return $records;
	}

	/**
	 * Mark a record funded and report the card issued.
	 *
	 * The card holds its value whether or not the record could be saved, so it is reported issued
	 * either way; an unsaved record stays in funding, which reconcile() settles later.
	 *
	 * @param int    $user_id          The customer.
	 * @param array  $record           The record.
	 * @param string $transaction_uuid The funding transaction.
	 * @return array The outcome.
	 */
	private function fund( int $user_id, array $record, string $transaction_uuid ): array {
		$record = $this->with(
			$record,
			array(
				'state'            => self::STATE_FUNDED,
				'transaction_uuid' => $transaction_uuid,
				'error'            => null,
			)
		);

		if ( ! $this->save( $user_id, $record ) ) {
			$this->logger->error(
				'A reward gift card was funded but its record could not be saved.',
				array(
					'user_id'        => $user_id,
					'reception_uuid' => $record['reception_uuid'],
					'card_uuid'      => $record['card_uuid'],
				)
			);
		}

		return $this->outcome( self::OUTCOME_ISSUED, $record );
	}

	/**
	 * Mark a record failed and report that no card holds value.
	 *
	 * @param int    $user_id The customer.
	 * @param array  $record  The record.
	 * @param string $error   Why it failed.
	 * @return array The outcome.
	 */
	private function fail( int $user_id, array $record, string $error ): array {
		$record = $this->with(
			$record,
			array(
				'state' => self::STATE_FAILED,
				'error' => $error,
			)
		);
		$this->save( $user_id, $record );

		return $this->outcome( self::OUTCOME_NOT_ISSUED, $record, $error );
	}

	/**
	 * Find the transaction that funded a record's card, from the card's history.
	 *
	 * @param array $record The record, with card_uuid and attempted_at.
	 * @return string|null The transaction UUID, or null when no single transaction matches.
	 */
	private function find_funding_transaction( array $record ): ?string {
		$transactions = $this->giftcards->get_transactions( (string) $record['card_uuid'] );

		return is_array( $transactions ) ? $this->match_funding( $record, $transactions ) : null;
	}

	/**
	 * Match a record's funding among a card's transactions.
	 *
	 * @param array $record       The record.
	 * @param array $transactions The card's transactions.
	 * @return string|null The transaction UUID, or null when no single transaction matches.
	 */
	private function match_funding( array $record, array $transactions ): ?string {
		$match = GiftcardTransactionMatcher::find_unique(
			$transactions,
			(int) $record['value_cents'],
			(string) $record['shop_uuid'],
			(string) $record['card_uuid'],
			(int) $record['attempted_at'],
			time()
		);

		$uuid = is_array( $match ) ? ( $match['uuid'] ?? null ) : null;

		return is_string( $uuid ) && '' !== $uuid ? $uuid : null;
	}

	/**
	 * Save a record and read it back.
	 *
	 * @param int   $user_id The customer.
	 * @param array $record  The record.
	 * @return bool Whether the stored record is the one given.
	 */
	private function save( int $user_id, array $record ): bool {
		$key = self::META_PREFIX . $record['reception_uuid'];

		try {
			update_user_meta( $user_id, $key, $record );

			return get_user_meta( $user_id, $key, true ) == $record; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Stored scalars may come back as strings.
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Could not save a reward gift card record.', array( 'error' => $e->getMessage() ) );

			return false;
		}
	}

	/**
	 * A record with changed fields and a fresh updated_at.
	 *
	 * @param array $record  The record.
	 * @param array $changes The fields to change.
	 * @return array
	 */
	private function with( array $record, array $changes ): array {
		return array_merge( $record, $changes, array( 'updated_at' => time() ) );
	}

	/**
	 * Build an outcome.
	 *
	 * @param string      $status The outcome status.
	 * @param array|null  $record The record.
	 * @param string|null $error  Why the card was not issued.
	 * @return array{status: string, record: array|null, error: string|null}
	 */
	private function outcome( string $status, ?array $record, ?string $error = null ): array {
		return array(
			'status' => $status,
			'record' => $record,
			'error'  => $error,
		);
	}

	/**
	 * The Leat shop the store funds gift cards from.
	 *
	 * @return string
	 */
	private function get_shop_uuid(): string {
		$shop = get_option( 'leat_shop_uuid', '' );

		return is_string( $shop ) ? $shop : '';
	}

	/**
	 * A card's balance, cached briefly so the dashboard doesn't call Leat for every card on every load.
	 *
	 * @param string $card_uuid The card.
	 * @return int|null The balance in cents, or null when it could not be read.
	 */
	private function get_cached_balance( string $card_uuid ): ?int {
		$key    = 'leat_reward_card_balance_' . md5( $card_uuid );
		$cached = get_transient( $key );

		if ( is_numeric( $cached ) ) {
			return (int) $cached;
		}

		$balance = $this->giftcards->get_balance_in_cents( $card_uuid );

		if ( null !== $balance ) {
			set_transient( $key, $balance, self::BALANCE_CACHE_SECONDS );
		}

		return $balance;
	}
}
