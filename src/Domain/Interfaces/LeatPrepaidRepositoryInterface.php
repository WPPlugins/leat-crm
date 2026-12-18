<?php
/**
 * Leat prepaid repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatPrepaidRepositoryInterface
 *
 * Interface for Leat prepaid repository implementations.
 *
 * There is no dedicated formatter for prepaid transactions: the repository
 * returns the raw API payload as-is, so this alias IS the raw shape. Only
 * keys the plugin's code relies on are listed (`uuid`, `created_at`); the
 * live payload is likely richer (e.g. mirroring giftcard-transactions'
 * `id`/`type`/`settled`/`shop`), but those fields are not read anywhere in
 * this codebase, so they are intentionally omitted rather than guessed.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatPrepaidTransaction array{
 *   uuid: string,
 *   amount_in_cents: int,
 *   created_at: \DateTime
 * }
 */
interface LeatPrepaidRepositoryInterface {

	/**
	 * Create prepaid transaction for a contact.
	 *
	 * @param  string $contact_uuid    The contact's UUID.
	 * @param  int    $amount_in_cents The amount in cents.
	 * @param  string $shop_uuid       The shop UUID.
	 * @return LeatPrepaidTransaction|null The created transaction (`created_at`
	 *   normalized to DateTime), or null on failure.
	 */
	public function create_transaction( string $contact_uuid, int $amount_in_cents, string $shop_uuid ): ?array;

	/**
	 * Create prepaid transaction for a contact and say whether a failure was definite.
	 *
	 * A definite failure means Leat refused the request, so nothing was credited. Any other failure
	 * (a timeout, a 5xx, an unreadable answer) is ambiguous: Leat may have credited the contact.
	 *
	 * @param  string $contact_uuid    The contact's UUID.
	 * @param  int    $amount_in_cents The amount in cents.
	 * @param  string $shop_uuid       The shop UUID.
	 * @return array{transaction: LeatPrepaidTransaction|null, definite_failure: bool}
	 */
	public function attempt_create_transaction( string $contact_uuid, int $amount_in_cents, string $shop_uuid ): array;

	/**
	 * Reverse a prepaid transaction.
	 *
	 * @param  string $transaction_uuid The UUID of the transaction to reverse.
	 * @return LeatPrepaidTransaction|null The new reversal transaction (`created_at`
	 *   normalized to DateTime), or null on failure.
	 */
	public function reverse_transaction( string $transaction_uuid ): ?array;
}
