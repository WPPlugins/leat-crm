<?php
/**
 * Leat contact repository interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatContactRepositoryInterface
 *
 * Interface for Leat contact repository implementations.
 *
 * Shapes describe the formatted arrays callers receive (ContactFormatter
 * output), not the raw API payloads; raw-API shapes live on the formatter.
 * `/contacts/find-one-by?email=` returns a
 * shape byte-identical to `/contacts/{uuid}`, so both are covered by the
 * same raw alias upstream. Leat reports every error as HTTP 400 (docs), so
 * `get_by_uuid_status()` discriminates via the Leat error code
 * (`ApiException::get_leat_code()`), not the HTTP status.
 *
 * @package Leat\Domain\Interfaces
 *
 * @phpstan-type LeatContactSubscriptionType array{
 *   uuid: string|null,
 *   name: string,
 *   description: string,
 *   active: bool,
 *   strategy: string|null
 * }
 * @phpstan-type LeatContactSubscription array{
 *   is_subscribed: bool,
 *   status: string,
 *   type: LeatContactSubscriptionType
 * }
 * @phpstan-type LeatContactBalance array{
 *   prepaid: int,
 *   credits: int
 * }
 * @phpstan-type LeatContact array{
 *   uuid: string|null,
 *   email: string,
 *   first_name: string|null,
 *   last_name: string|null,
 *   subscriptions: list<LeatContactSubscription>,
 *   attributes: array<string, mixed>,
 *   balance: LeatContactBalance
 * }
 * @phpstan-type LeatContactUpdateResult array{
 *   status: 'updated'|'contact_not_found'|'refused'|'unavailable',
 *   retryable: bool,
 *   contact_uuid?: string,
 *   created?: bool,
 *   error?: array{code: int, message: string, http_status: int, fields?: array<string, list<string>>}
 * }
 */
interface LeatContactRepositoryInterface {

	/**
	 * Origin passed to find_or_create() for a contact made for a gift card
	 * recipient, a third party who has not joined or opted in to anything.
	 */
	public const ORIGIN_GIFTCARD_RECIPIENT = 'giftcard_recipient';

	/**
	 * Origin of a contact created because another plugin called leat_update_contact()
	 * with `create_if_missing`.
	 */
	public const ORIGIN_PUBLIC_API = 'public_api';

	/**
	 * Origins of contacts that say nothing about the person behind the current request:
	 * the contact's owner did not join or opt in, so it is not subscribed to marketing
	 * and neither uses nor spends the visitor's referral code.
	 */
	public const ORIGINS_WITHOUT_JOINING = array( self::ORIGIN_GIFTCARD_RECIPIENT, self::ORIGIN_PUBLIC_API );

	/**
	 * Get a contact by WordPress user ID.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact if not found.
	 * @return LeatContact|null The formatted contact or null if not found / on failure.
	 */
	public function get_by_wp_id( string $wp_user_id, bool $create = true ): ?array;

	/**
	 * Resolve a WordPress user to a Leat contact with an explicit API status.
	 *
	 * Cache-first: a UUID cached for the current subsite is authoritative until
	 * Leat authoritatively reports it missing, in which case resolution falls
	 * through to an email lookup so a merged contact resolves to its new
	 * canonical UUID.
	 *
	 * `was_cached` reports whether a UUID was cached for this subsite *before*
	 * the call. It is captured before any mutation, so callers can still tell
	 * "never enrolled here" from "was enrolled, contact has gone missing" even
	 * though an authoritative not-found clears the cache entry.
	 *
	 * With `$create`, an authoritative not-found creates the contact and the
	 * result reports `created: true`. A failed creation keeps the not-found
	 * status; an outage never creates anything.
	 *
	 * `email_unproven` marks a not-found that is not an absence: Leat holds a contact for the
	 * account's address, but nobody has shown the account's owner can read that mailbox, so it
	 * is neither linked nor created over.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact on a definitive not-found.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact, was_cached: bool, created?: true, email_unproven?: true}
	 */
	public function get_by_wp_id_status( string $wp_user_id, bool $create = false ): array;

	/**
	 * Get a contact by email.
	 *
	 * @param  string $email The contact's email address.
	 * @return LeatContact|null The formatted contact or null if not found.
	 */
	public function get_by_email( string $email ): ?array;

	/**
	 * Get a contact by UUID.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return LeatContact|null The formatted contact or null if not found.
	 */
	public function get_by_uuid( string $uuid ): ?array;

	/**
	 * Get a contact by UUID with an explicit status, distinguishing
	 * "not found" (55031) from transport/API failure.
	 *
	 * @param  string $uuid Contact UUID.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact} One of status
	 *               'ok' (with 'contact'), 'not_found', or 'unavailable'.
	 */
	public function get_by_uuid_status( string $uuid ): array;

	/**
	 * Create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return LeatContact|null The formatted created contact, or null on failure.
	 * @throws \Exception If the contact creation fails.
	 */
	public function create( string $email ): ?array;

	/**
	 * Find or create a contact by email.
	 *
	 * @param  string $email  The contact email.
	 * @param  string $origin Why the contact is wanted; ORIGIN_GIFTCARD_RECIPIENT when the
	 *                        email belongs to someone other than the shopper. Such a contact
	 *                        carries no referral code and is not auto-subscribed to marketing.
	 * @return LeatContact|null The formatted contact, or null on failure.
	 * @throws \Exception If the contact creation fails.
	 */
	public function find_or_create( string $email, string $origin = '' ): ?array;

	/**
	 * Find or create a contact by email, reporting whether this call created it.
	 *
	 * @param  string $email  The contact email.
	 * @param  string $origin Why the contact is wanted; see find_or_create().
	 * @return array{contact: LeatContact, created: bool}|null The formatted contact, or null on failure.
	 * @throws \Throwable If looking the contact up fails for any reason other than "not found".
	 */
	public function find_or_create_status( string $email, string $origin = '' ): ?array;

	/**
	 * Look a contact up by email, telling "no such contact" apart from "could not ask".
	 *
	 * @param  string $email The contact's email address.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact}
	 */
	public function find_by_email_status( string $email ): array;

	/**
	 * Update a contact.
	 *
	 * @param  string               $id         The contact ID.
	 * @param  array<string, mixed> $attributes The contact attributes.
	 * @return LeatContact|null The formatted updated contact, or null on failure.
	 * @throws \Exception If the contact update fails.
	 */
	public function update( string $id, array $attributes ): ?array;

	/**
	 * Update the attributes of the contact with an email address, reporting the outcome.
	 *
	 * Unlike update(), a refusal, a missing contact and an outage are told apart. Never
	 * throws. Attributes other plugins registered are created in Leat first when needed.
	 *
	 * @param  string                   $email             The contact's email address.
	 * @param  array<int|string, mixed> $attributes        The contact attributes to send.
	 * @param  bool                     $create_if_missing Whether to create the contact when Leat has none.
	 * @return LeatContactUpdateResult `contact_uuid` and `created` come with 'updated', `error` with 'refused'.
	 */
	public function update_by_email_status( string $email, array $attributes, bool $create_if_missing = false ): array;

	/**
	 * Find or create WordPress user by contact UUID.
	 *
	 * @param  string $uuid              The contact UUID.
	 * @param  bool   $send_notification Whether to send notification emails.
	 * @return \WP_User|null
	 * @throws \Exception If user creation fails.
	 */
	public function find_or_create_wp_user_by_uuid( string $uuid, bool $send_notification = false ): ?\WP_User;

	/**
	 * Get contact UUID by WordPress user ID.
	 *
	 * @param  int  $wp_id  WordPress user ID.
	 * @param  bool $create Whether to create the contact if not found.
	 * @return string|null
	 */
	public function get_uuid_by_wp_id( $wp_id, $create = false ): ?string;

	/**
	 * Ensure custom attributes exist in Leat.
	 *
	 * @return void
	 */
	public function ensure_custom_attributes_exist(): void;

	/**
	 * Update contact with user attributes.
	 *
	 * @param  string $uuid    Contact UUID.
	 * @param  int    $user_id WordPress user ID.
	 * @return bool
	 */
	public function update_with_user_attributes( string $uuid, int $user_id ): bool;

	/**
	 * Update contact with guest attributes from order.
	 *
	 * @param  string    $uuid  Contact UUID.
	 * @param  \WC_Order $order Order object.
	 * @return bool
	 */
	public function update_with_guest_attributes( string $uuid, \WC_Order $order ): bool;

	/**
	 * Update contact with basic attributes from order.
	 *
	 * @param  string    $uuid     Contact UUID.
	 * @param  \WC_Order $order    Order object.
	 * @param  bool      $is_guest Whether this is a guest order.
	 * @return bool
	 */
	public function update_with_basic_attributes_from_order( string $uuid, \WC_Order $order, bool $is_guest ): bool;
}
