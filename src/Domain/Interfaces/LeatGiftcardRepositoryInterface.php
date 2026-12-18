<?php
/**
 * Leat giftcard repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatGiftcardRepositoryInterface
 *
 * Interface for Leat gift card repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (GiftcardFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatGiftcardProgram array{
 *   active: bool,
 *   uuid: string,
 *   name: string,
 *   min_amount_in_cents: int|null,
 *   max_amount_in_cents: int|null,
 *   calculator_flow: string|null,
 *   expiration_days: int|null
 * }
 * @phpstan-type LeatGiftcard array{
 *   id: int|null,
 *   uuid: string|null,
 *   hash: string|null,
 *   amount: int,
 *   expiration_date: \DateTime|null,
 *   active: bool,
 *   upgradeable: bool,
 *   giftcard_program: LeatGiftcardProgram|null
 * }
 * @phpstan-type LeatGiftcardTransaction array{
 *   id: int,
 *   uuid: string|null,
 *   amount_in_cents: int,
 *   type: 'STANDARD'|'REVERSAL',
 *   settled: bool,
 *   card: array{id: int, uuid: string|null},
 *   shop: array{id: int, uuid: string, name: string},
 *   settlements: array<mixed>,
 *   created_at: \DateTime
 * }
 */
interface LeatGiftcardRepositoryInterface {

	/**
	 * Leat's application code for reversing a transaction that is not the card's latest.
	 */
	public const REVERSAL_NOT_LATEST_CODE = 55025;

	/**
	 * Leat's application code for a reversal that would take a card's balance below zero.
	 *
	 * Reversing the funding of a card that has been spent since gives this, not 55025 (seen live
	 * on the TEST tenant, HTTP 400 "Giftcard balance cannot be negative"). Like 55025 it says the
	 * reversal changed nothing because the card was used after it was funded.
	 */
	public const REVERSAL_CARD_SPENT_CODE = 1113;

	/**
	 * Codes that refuse a funding reversal because the card was used after it was funded.
	 *
	 * Either one means nothing was reversed and the card's remaining balance is reclaimed instead.
	 */
	public const REVERSAL_SUPERSEDED_CODES = array( self::REVERSAL_NOT_LATEST_CODE, self::REVERSAL_CARD_SPENT_CODE );

	/**
	 * Leat's application code for reversing a transaction that was already reversed.
	 *
	 * Seen live on the TEST tenant: a second reversal of a card's funding gets HTTP 400 "Cannot be
	 * reversed" with this code. The card's value went back to the store, so it delivered nothing.
	 */
	public const REVERSAL_ALREADY_REVERSED_CODE = 80210;

	/**
	 * Find a gift card by its hash.
	 *
	 * @param  string $hash The gift card hash.
	 * @return LeatGiftcard|null The formatted gift card or null if not found.
	 */
	public function find_by_hash( string $hash ): ?array;

	/**
	 * Get the transactions for a gift card.
	 *
	 * @param  string $uuid The gift card UUID.
	 * @return list<LeatGiftcardTransaction>|null The transactions or null if not found.
	 */
	public function get_transactions( string $uuid ): ?array;

	/**
	 * Create giftcard transaction.
	 *
	 * @param  string $uuid   The gift card UUID.
	 * @param  int    $amount_in_cents The amount in cents to create the transaction for.
	 * @param  string $shop_uuid The shop UUID.
	 * @return LeatGiftcardTransaction|null The created transaction (type "STANDARD") or null on failure.
	 */
	public function create_transaction( string $uuid, int $amount_in_cents, string $shop_uuid ): ?array;

	/**
	 * Reverse a gift card transaction.
	 *
	 * @param  string $tx_uuid The gift card transaction UUID.
	 * @return LeatGiftcardTransaction|null The reversed transaction (type "REVERSAL") or null on failure.
	 */
	public function reverse_transaction( string $tx_uuid ): ?array;

	/**
	 * Reverse a gift card transaction and say how a failure ended.
	 *
	 * Only a refused request (a decoded 4xx answer) is a definite failure. A timeout, a 5xx or an
	 * unreadable answer may still have reversed the transaction. `leat_code` is the application
	 * code from Leat's answer, or 0 without one: REVERSAL_NOT_LATEST_CODE proves the transaction
	 * was left as it was because a newer one exists on the card.
	 *
	 * @param  string $tx_uuid The gift card transaction UUID.
	 * @return array{transaction: LeatGiftcardTransaction|null, definite_failure: bool, leat_code: int, error: string|null}
	 */
	public function attempt_reverse_transaction( string $tx_uuid ): array;

	/**
	 * Get a gift card's current balance, in cents, by its UUID.
	 *
	 * @param  string $uuid The gift card UUID.
	 * @return int|null The current balance in cents, or null if the card could not be read.
	 */
	public function get_balance_in_cents( string $uuid ): ?int;

	/**
	 * Create a new gift card in Leat.
	 *
	 * @param string $giftcard_program_uuid The gift card program UUID.
	 * @return LeatGiftcard|null The formatted created gift card or null on failure.
	 */
	public function create_giftcard( string $giftcard_program_uuid ): ?array;

	/**
	 * Human-readable detail of the most recent create_giftcard() failure.
	 *
	 * Contract: reset at the start of every create_giftcard() call and set when
	 * that call fails, so the value is only meaningful when read immediately
	 * after a failed create on the same instance — callers must not interleave
	 * other create calls before reading it.
	 *
	 * @return string|null Null when the last create_giftcard() call succeeded.
	 */
	public function get_last_create_error(): ?string;

	/**
	 * Create a gift card transaction and say whether a failure was definite.
	 *
	 * Only a refused request (a decoded 4xx answer) is a definite failure. A timeout, a 5xx or an
	 * unreadable answer may still have moved the balance, so callers must reconcile those from the
	 * card's transaction history before they treat the transaction as missing.
	 *
	 * @param  string $uuid            The gift card UUID.
	 * @param  int    $amount_in_cents The amount in cents, negative for a debit.
	 * @param  string $shop_uuid       The shop UUID.
	 * `not_processed` is true when Leat certainly did not apply the request: a definite failure, or
	 * Leat answering that it is in maintenance mode (HTTP 503), which it sends before doing anything.
	 *
	 * @return array{transaction: LeatGiftcardTransaction|null, definite_failure: bool, not_processed: bool}
	 */
	public function attempt_create_transaction( string $uuid, int $amount_in_cents, string $shop_uuid ): array;

	/**
	 * Human-readable detail of the most recent create_transaction() failure.
	 *
	 * Same contract as {@see get_last_create_error()}: reset at the start of
	 * every create_transaction() call, only meaningful immediately after a
	 * failed call on the same instance.
	 *
	 * @return string|null Null when the last create_transaction() call succeeded.
	 */
	public function get_last_transaction_error(): ?string;

	/**
	 * Whether Leat certainly did not apply the most recent create_transaction() call.
	 *
	 * True for a refused request (a decoded 4xx answer) and for Leat's maintenance-mode answer
	 * (HTTP 503). Same lifetime as {@see get_last_transaction_error()}.
	 *
	 * @return bool
	 */
	public function last_transaction_not_processed(): bool;

	/**
	 * Send a gift card email.
	 *
	 * @param string      $giftcard_uuid The gift card UUID.
	 * @param string      $contact_uuid  The contact UUID.
	 * @param string|null $message       The message to include with the gift card.
	 *
	 * @return array<string, mixed>|null The API response payload, or null on failure.
	 *   Endpoint never live-verified; shape intentionally left loose.
	 */
	public function send_giftcard_email( string $giftcard_uuid, string $contact_uuid, ?string $message = null ): ?array;

	/**
	 * List all gift card programs.
	 *
	 * @return list<LeatGiftcardProgram>|null The formatted programs, or null on failure.
	 */
	public function list_giftcard_programs(): ?array;

	/**
	 * Get the expiry-in-days for a gift card program.
	 *
	 * @param string $program_uuid The program UUID.
	 * @return int Expiration days, or 0 when the program has no expiry / is unknown.
	 */
	public function get_expiration_days_for_program( string $program_uuid ): int;

	/**
	 * Get the smallest and largest card value a gift card program allows, in cents.
	 *
	 * @param string $program_uuid The program UUID.
	 * @return array{min: ?int, max: ?int} Null for a limit the program does not set or that is unknown.
	 */
	public function get_limits_for_program( string $program_uuid ): array;
}
