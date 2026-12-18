<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Application\Services\BirthdayService;
use Leat\Api\ApiException;
use Leat\Api\NotConnectedException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\ReferralCodeProviderInterface;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Infrastructure\Formatters\ContactFormatter;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Utils\Common;
use Leat\Utils\Users;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Repository for handling Leat contact operations.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatContactRepositoryInterface; raw-API input shapes are declared on
 * ContactFormatter.  `/contacts/find-one-by?email=`
 * and `/contacts/{uuid}` return byte-identical shapes, so LeatContactRaw
 * serves both. This repository reads `Response::get_data()` (not
 * `get_array_data()`), so raw payloads are blessed with an inline `@var`
 * immediately above each `get_data()` assignment.
 *
 * @phpstan-import-type LeatContact from LeatContactRepositoryInterface
 * @phpstan-import-type LeatContactUpdateResult from LeatContactRepositoryInterface
 * @phpstan-import-type LeatContactRaw from ContactFormatter
 */
class LeatContactRepository implements LeatContactRepositoryInterface {
	use LogsExceptions;

	/**
	 * Filter other plugins use to register custom contact attributes.
	 */
	private const ATTRIBUTES_FILTER = 'leat_contact_custom_attributes';

	/**
	 * The attribute types Leat's Create Custom Attribute endpoint documents.
	 */
	private const ATTRIBUTE_TYPES = array(
		'url',
		'text',
		'date',
		'phone',
		'float',
		'color',
		'email',
		'number',
		'select',
		'boolean',
		'rich_text',
		'date_time',
		'long_text',
		'date_range',
		'time_range',
		'identifier',
		'birth_date',
		'file_upload',
		'media_upload',
		'multi_select',
		'license_plate',
	);

	/**
	 * Leat error codes: no such contact, the contact already exists, the attribute already exists.
	 */
	private const CODE_CONTACT_NOT_FOUND = 55031;
	private const CODE_CONTACT_EXISTS    = 60005;
	private const CODE_ATTRIBUTE_EXISTS  = 60009;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Referral code provider instance.
	 *
	 * @var ReferralCodeProviderInterface
	 */
	private ReferralCodeProviderInterface $referral_provider;

	/**
	 * Contact formatter instance.
	 *
	 * @var ContactFormatter
	 */
	private ContactFormatter $contact_formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Subsite-scoped contact identity cache.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Constructor.
	 *
	 * @param Logger                        $logger            Logger instance.
	 * @param ReferralCodeProviderInterface $referral_provider Referral code provider instance.
	 * @param ContactFormatter              $contact_formatter Contact formatter instance.
	 * @param Client                        $client            API client.
	 * @param ContactIdentityStore          $identity_store    Contact identity cache.
	 */
	public function __construct(
		Logger $logger,
		ReferralCodeProviderInterface $referral_provider,
		ContactFormatter $contact_formatter,
		Client $client,
		ContactIdentityStore $identity_store
	) {
		$this->logger            = $logger;
		$this->referral_provider = $referral_provider;
		$this->contact_formatter = $contact_formatter;
		$this->client            = $client;
		$this->identity_store    = $identity_store;
	}

	/**
	 * Resolve a WordPress user to a Leat contact with an explicit API status.
	 *
	 * Resolution is cache-first: a UUID already cached for this subsite is
	 * authoritative until Leat says otherwise, and only an authoritative
	 * "not found" falls through to an email lookup. That keeps identity stable
	 * when a user changes their WordPress email (the Leat contact still holds
	 * the old address, so an email-only lookup would 55031 and mint a duplicate
	 * contact), and keeps block renders off an uncached API call.
	 *
	 * A cached UUID that does not belong to the connected tenant — e.g. one
	 * inherited from network-global legacy meta — resolves as "not found" and
	 * therefore self-corrects through the email lookup.
	 *
	 * `was_cached` reports whether a UUID was cached for this subsite *before*
	 * this call, so callers can distinguish "never enrolled here" from "was
	 * enrolled, contact has since gone missing". It is captured before any
	 * mutation, because an authoritative not-found clears the cache entry.
	 *
	 * With `$create`, an authoritative not-found creates the contact and the
	 * result reports `created: true`. A failed creation keeps the not-found
	 * status; an outage never creates anything.
	 *
	 * @param string $wp_user_id The WordPress user ID.
	 * @param bool   $create     Whether to create the contact on a definitive not-found.
	 * `email_unproven` marks a not-found that is not an absence: Leat holds a contact for the
	 * account's address, but nobody has shown the account's owner can read that mailbox, so it
	 * is neither linked nor overwritten. See ContactIdentityStore::is_email_unproven().
	 *
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact, was_cached: bool, created?: true, email_unproven?: true}
	 */
	public function get_by_wp_id_status( string $wp_user_id, bool $create = false ): array {
		$result = $this->resolve_by_wp_id( $wp_user_id );

		if ( ! $create ) {
			return $result;
		}

		if ( 'ok' === $result['status'] ) {
			$referral_code = $this->referral_provider->get_referral_code();
			if ( $referral_code ) {
				$this->logger->warning(
					'Contact already exists - cannot apply referral code retroactively',
					array(
						'wp_user_id'    => $wp_user_id,
						'uuid'          => $result['contact']['uuid'] ?? '',
						'referral_code' => $referral_code->get_value(),
					)
				);
			}

			return $result;
		}

		if ( 'not_found' !== $result['status'] ) {
			return $result;
		}

		// Leat holds a contact for an address its owner has not proven. Creating one
		// would collide with it, and linking it would hand it to whoever typed the address.
		if ( ! empty( $result['email_unproven'] ) ) {
			return $result;
		}

		$wp_user = get_user_by( 'id', $wp_user_id );
		if ( ! $wp_user || empty( $wp_user->user_email ) ) {
			return $result;
		}

		$contact = $this->create( $wp_user->user_email );
		if ( ! $contact || empty( $contact['uuid'] ) ) {
			return $result;
		}

		$this->cache_uuid( (int) $wp_user_id, (string) $contact['uuid'] );
		$this->logger->info(
			'Contact created',
			array(
				'wp_user_id' => $wp_user_id,
				'uuid'       => $contact['uuid'],
			)
		);

		return array(
			'status'     => 'ok',
			'contact'    => $contact,
			'was_cached' => $result['was_cached'],
			'created'    => true,
		);
	}

	/**
	 * Resolve a WordPress user without ever creating a contact.
	 *
	 * @param string $wp_user_id The WordPress user ID.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact, was_cached: bool}
	 */
	private function resolve_by_wp_id( string $wp_user_id ): array {
		$cached_uuid = $this->identity_store->get_cached_uuid( (int) $wp_user_id );
		$was_cached  = null !== $cached_uuid;

		if ( $was_cached ) {
			$cached_result = $this->get_by_uuid_status( $cached_uuid );

			if ( 'ok' === $cached_result['status'] ) {
				// Leat resolves a merged-away UUID to the surviving contact, so
				// the lookup can succeed while the cached UUID is no longer the
				// canonical one. Writing the verified UUID re-points a drifted
				// cache and copies a legacy network-wide UUID into this
				// subsite's key; an unchanged value is not written again.
				$resolved_uuid = isset( $cached_result['contact']['uuid'] )
					? (string) $cached_result['contact']['uuid']
					: '';

				if ( '' !== $resolved_uuid ) {
					$this->cache_uuid( (int) $wp_user_id, $resolved_uuid );
				}

				$cached_result['was_cached'] = true;
				return $cached_result;
			}

			// A transport/API failure is not evidence that the cache is stale,
			// so return here rather than spending a second call on the email
			// lookup and risking a tombstone during an outage.
			if ( 'unavailable' === $cached_result['status'] ) {
				$cached_result['was_cached'] = true;
				return $cached_result;
			}

			// Authoritative not-found: the contact was hard-deleted. Fall
			// through so an email lookup can find a replacement contact.
		}

		$user = get_user_by( 'id', $wp_user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			// Reaching here with a cached UUID means Leat just answered 55031 for
			// it. With no email to fall back on, clear it, or the dead UUID keeps
			// counting as membership on this subsite.
			if ( $was_cached && $user ) {
				$this->identity_store->mark_not_found( (int) $wp_user_id );
			}

			return array(
				'status'     => 'not_found',
				'was_cached' => $was_cached,
			);
		}

		try {
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get(
				'/api/v3/oauth/clients/contacts/find-one-by',
				array( 'email' => $user->user_email )
			)->get_data();

			if ( ! is_array( $contact ) || empty( $contact['uuid'] ) ) {
				$this->logger->error(
					'Contact email lookup returned an unexpected response',
					array(
						'wp_user_id' => $wp_user_id,
						'email'      => $user->user_email,
					)
				);
				return array(
					'status'     => 'unavailable',
					'was_cached' => $was_cached,
				);
			}

			// A contact that holds this address is not this account's contact unless the
			// account's owner has shown they can read the mailbox. Anyone can type an
			// address they do not own, so linking here would hand them that contact.
			if ( $this->identity_store->is_email_unproven( (int) $wp_user_id, (string) $user->user_email ) ) {
				if ( $was_cached ) {
					$this->identity_store->mark_not_found( (int) $wp_user_id );
				}

				return array(
					'status'         => 'not_found',
					'was_cached'     => $was_cached,
					'email_unproven' => true,
				);
			}

			$this->cache_uuid( (int) $wp_user_id, (string) $contact['uuid'] );

			return array(
				'status'     => 'ok',
				'contact'    => $this->contact_formatter->format( $contact ),
				'was_cached' => $was_cached,
			);
		} catch ( ApiException $e ) {
			if ( 55031 === $e->get_leat_code() ) {
				$this->identity_store->mark_not_found( (int) $wp_user_id );
				return array(
					'status'     => 'not_found',
					'was_cached' => $was_cached,
				);
			}

			$this->logger->error(
				'Contact email lookup failed: ' . $e->getMessage(),
				array(
					'wp_user_id' => $wp_user_id,
					'email'      => $user->user_email,
				)
			);
			return array(
				'status'     => 'unavailable',
				'was_cached' => $was_cached,
			);
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Unexpected error resolving contact by WordPress user',
				$this->exception_context(
					$e,
					array(
						'wp_user_id' => $wp_user_id,
						'email'      => $user->user_email,
					)
				)
			);
			return array(
				'status'     => 'unavailable',
				'was_cached' => $was_cached,
			);
		}
	}

	/**
	 * Get a contact by WordPress user ID.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact if not found.
	 * @return LeatContact|null The formatted contact (ContactFormatter output), or null
	 *   if not found, Leat is unavailable, or creation failed.
	 */
	public function get_by_wp_id( string $wp_user_id, bool $create = true ): ?array {
		$result = $this->get_by_wp_id_status( $wp_user_id, $create );

		return 'ok' === $result['status'] ? $result['contact'] : null;
	}

	/**
	 * Cache a verified UUID for this subsite, warning when the write fails.
	 *
	 * @param int    $wp_user_id WordPress user ID.
	 * @param string $uuid       Verified Leat contact UUID.
	 * @return void
	 */
	private function cache_uuid( int $wp_user_id, string $uuid ): void {
		if ( ! $this->identity_store->set_cached_uuid( $wp_user_id, $uuid ) ) {
			$this->logger->warning(
				'Failed to cache Leat UUID for this site',
				array(
					'wp_user_id' => $wp_user_id,
					'uuid'       => $uuid,
				)
			);
		}
	}

	/**
	 * Look a contact up by email, telling "no such contact" apart from "could not ask".
	 *
	 * Unlike get_by_email(), an outage is reported as such instead of looking like an
	 * absence, so a caller that treats "no contact" as permission to proceed fails closed.
	 *
	 * @param  string $email The contact's email address.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact}
	 */
	public function find_by_email_status( string $email ): array {
		try {
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get(
				'/api/v3/oauth/clients/contacts/find-one-by',
				array( 'email' => $email )
			)->get_data();

			if ( ! is_array( $contact ) || empty( $contact['uuid'] ) ) {
				return array( 'status' => 'not_found' );
			}

			return array(
				'status'  => 'ok',
				'contact' => $this->contact_formatter->format( $contact ),
			);
		} catch ( ApiException $e ) {
			if ( 55031 === $e->get_leat_code() ) {
				return array( 'status' => 'not_found' );
			}

			$this->logger->error( 'Contact email lookup failed: ' . $e->getMessage() );
			return array( 'status' => 'unavailable' );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in find_by_email_status', $this->exception_context( $e ) );
			return array( 'status' => 'unavailable' );
		}
	}

	/**
	 * Get a contact by email.
	 *
	 * @param  string $email The contact's email address.
	 * @return LeatContact|null The formatted contact, or null if not found.
	 */
	public function get_by_email( string $email ): ?array {
		try {
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get(
				'/api/v3/oauth/clients/contacts/find-one-by',
				array( 'email' => $email )
			)->get_data();

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found', array( 'email' => $email ) );
				return null;
			}

			return $this->contact_formatter->format( $contact );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in get_by_email', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Get a contact by UUID.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return LeatContact|null The formatted contact, or null if not found.
	 */
	public function get_by_uuid( string $uuid ): ?array {
		try {
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get( "/api/v3/oauth/clients/contacts/{$uuid}" )->get_data();

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found', array( 'uuid' => $uuid ) );
				return null;
			}

			return $this->contact_formatter->format( $contact );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in get_by_uuid', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Get a contact by UUID with an explicit status, distinguishing
	 * "not found" (55031) from transport/API failure. Leat reports every
	 * error as HTTP 400 (docs), so discrimination uses the Leat error code
	 * (`ApiException::get_leat_code()`), not the HTTP status.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return array{status: 'ok'|'not_found'|'unavailable', contact?: LeatContact}
	 */
	public function get_by_uuid_status( string $uuid ): array {
		try {
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get( "/api/v3/oauth/clients/contacts/{$uuid}" )->get_data();

			if ( ! is_array( $contact ) || empty( $contact['uuid'] ) ) {
				$this->logger->error( 'Contact status lookup returned an unexpected response', array( 'uuid' => $uuid ) );
				return array( 'status' => 'unavailable' );
			}

			return array(
				'status'  => 'ok',
				'contact' => $this->contact_formatter->format( $contact ),
			);
		} catch ( ApiException $e ) {
			// 55031 = contact not found; anything else is a transport/API problem.
			if ( 55031 === $e->get_leat_code() ) {
				return array( 'status' => 'not_found' );
			}
			$this->logger->error( 'Contact status lookup failed: ' . $e->getMessage(), array( 'uuid' => $uuid ) );
			return array( 'status' => 'unavailable' );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in get_by_uuid_status: ' . $e->getMessage(), array( 'uuid' => $uuid ) );
			return array( 'status' => 'unavailable' );
		}
	}

	/**
	 * Create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return LeatContact|null The formatted created contact, or null on failure.
	 * @throws \Exception If the contact creation fails.
	 */
	public function create( string $email ): ?array {
		$created = false;

		try {
			$referral_code_obj = $this->referral_provider->get_referral_code();
			$referral_code     = $referral_code_obj ? $referral_code_obj->get_value() : null;
			$params            = array( 'email' => $email );

			if ( $referral_code ) {
				$params['referral_code'] = $referral_code;

				$this->logger->info(
					'Adding referral code to contact creation',
					array(
						'email'         => $email,
						'referral_code' => $referral_code,
					)
				);
			}

			$this->announce_contact_create( $email, '' );

			/** Raw contact-creation payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->post( '/api/v3/oauth/clients/contacts', $params )->get_data();

			if ( ! $contact ) {
				throw new \Exception( 'Contact creation failed - returned null' );
			}

			$created = true;

			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get( '/api/v3/oauth/clients/contacts/' . $contact['uuid'] )->get_data();

			do_action( 'leat_contact_created', $contact );

			return $this->contact_formatter->format( $contact );
		} catch ( \Throwable $e ) {
			// Only Leat refusing the request proves no contact was made. A transport
			// failure may still have created one, so its record is kept.
			if ( ! $created && $e instanceof ApiException ) {
				$this->announce_contact_create_failed( $email, '' );
			}

			$this->logger->error( 'Unexpected error in create', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Find or create a contact by email.
	 *
	 * Note: Referral codes can only be applied during contact CREATION.
	 * If a contact already exists, the referral code cannot be applied retroactively.
	 *
	 * @param  string $email  The contact email.
	 * @param  string $origin Why the contact is wanted; see LeatContactRepositoryInterface::find_or_create().
	 * @return LeatContact|null The formatted contact, or null on failure.
	 * @throws \Exception If the contact creation fails.
	 * @throws \Throwable If any other error occurs during contact operations.
	 */
	public function find_or_create( string $email, string $origin = '' ): ?array {
		$result = $this->find_or_create_status( $email, $origin );

		return $result ? $result['contact'] : null;
	}

	/**
	 * Find or create a contact by email, reporting whether this call created it.
	 *
	 * Callers that write buyer-supplied data onto the contact need to know
	 * the difference: a contact this call just created holds nothing but that
	 * email, while an existing one belongs to whoever owns the address.
	 *
	 * @param  string $email  The contact email.
	 * @param  string $origin Why the contact is wanted; see LeatContactRepositoryInterface::find_or_create().
	 * @return array{contact: LeatContact, created: bool}|null The formatted contact, or null on failure.
	 * @throws \Exception If the contact creation fails.
	 * @throws \Throwable If looking the contact up fails for any reason other than "not found".
	 */
	public function find_or_create_status( string $email, string $origin = '' ): ?array {
		try {
			// First, try to find an existing contact.
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get(
				'/api/v3/oauth/clients/contacts/find-one-by',
				array( 'email' => $email )
			)->get_data();

			if ( $contact ) {
				// Contact exists - check if there was a referral code that couldn't be applied.
				$referral_code_obj = $this->referral_provider->get_referral_code();
				if ( $referral_code_obj ) {
					$this->logger->warning(
						'Contact already exists - cannot apply referral code retroactively',
						array(
							'email'         => $email,
							'uuid'          => $contact['uuid'],
							'referral_code' => $referral_code_obj->get_value(),
						)
					);
				} else {
					$this->logger->info(
						'Found existing contact',
						array(
							'email' => $email,
							'uuid'  => $contact['uuid'],
						)
					);
				}
				return array(
					'contact' => $this->contact_formatter->format( $contact ),
					'created' => false,
				);
			}
		} catch ( \Throwable $th ) {
			// Check if this is a "Contact not found" error (code 55031).
			// This is expected when the contact doesn't exist yet.
			if ( $th->getCode() !== 55031 ) {
				$this->logger->error( 'Contact Find Error: ' . $th->getMessage(), array( 'exception' => $th ) );
				throw $th;
			}

			// If it's a "Contact not found" error, continue to create the contact.
		}

		$created = false;

		try {
			// Contact doesn't exist - create it with referral code if available.
			// The shopper's code belongs to the shopper's own contact, never to
			// someone they are sending a gift card to.
			$referral_code_obj = self::ORIGIN_GIFTCARD_RECIPIENT === $origin ? null : $this->referral_provider->get_referral_code();
			$referral_code     = $referral_code_obj ? $referral_code_obj->get_value() : null;
			$params            = array( 'email' => $email );

			if ( $referral_code ) {
				$params['referral_code'] = $referral_code;

				$this->logger->info(
					'Creating new contact with referral code',
					array(
						'email'         => $email,
						'referral_code' => $referral_code,
					)
				);
			} else {
				$this->logger->info(
					'Creating new contact without referral code',
					array( 'email' => $email )
				);
			}

			$this->announce_contact_create( $email, $origin );

			/** Raw contact-creation payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->post( '/api/v3/oauth/clients/contacts', $params )->get_data();

			if ( ! $contact ) {
				throw new \Exception( 'Contact creation failed - returned null' );
			}

			$created = true;

			// Fetch the full contact object.
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get( '/api/v3/oauth/clients/contacts/' . $contact['uuid'] )->get_data();

			do_action( 'leat_contact_created', $contact, $origin );

			return array(
				'contact' => $this->contact_formatter->format( $contact ),
				'created' => true,
			);
		} catch ( \Throwable $e ) {
			// Only Leat refusing the request proves no contact was made. A transport
			// failure may still have created one, so its record is kept.
			if ( ! $created && $e instanceof ApiException ) {
				$this->announce_contact_create_failed( $email, $origin );
			}

			$this->logger->error( 'Unexpected error in find_or_create', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Announce that this site is about to ask Leat to create a contact.
	 *
	 * Fired before the request, so a listener can record the address before Leat's
	 * `contact_created` webhook for it can arrive.
	 *
	 * @param string $email  The contact email.
	 * @param string $origin Why the contact is wanted; see find_or_create().
	 * @return void
	 */
	private function announce_contact_create( string $email, string $origin ): void {
		/**
		 * Fires before this site asks Leat to create a contact.
		 *
		 * @param string $email  The contact email.
		 * @param string $origin Why the contact is wanted, or '' when not given.
		 */
		do_action( 'leat_before_contact_create', $email, $origin );
	}

	/**
	 * Announce that Leat refused to create a contact this site asked for.
	 *
	 * @param string $email  The contact email.
	 * @param string $origin Why the contact was wanted.
	 * @return void
	 */
	private function announce_contact_create_failed( string $email, string $origin ): void {
		/**
		 * Fires when Leat refused this site's request to create a contact.
		 *
		 * @param string $email  The contact email.
		 * @param string $origin Why the contact was wanted, or '' when not given.
		 */
		do_action( 'leat_contact_create_failed', $email, $origin );
	}

	/**
	 * Update a contact.
	 *
	 * @param  string               $id         The contact ID.
	 * @param  array<string, mixed> $attributes The contact attributes.
	 * @return LeatContact|null The formatted updated contact, or null on failure.
	 * @throws \Exception If the contact update fails.
	 */
	public function update( string $id, array $attributes ): ?array {
		try {
			$this->logger->info( 'Getting contact with ID: ' . $id );
			/** Raw contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->get( "/api/v3/oauth/clients/contacts/{$id}" )->get_data();

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found with ID: ' . $id );
				return null;
			}

			/** Raw updated contact payload. @var LeatContactRaw|null $contact */
			$contact = $this->client->put(
				"/api/v3/oauth/clients/contacts/{$id}",
				array( 'attributes' => $attributes )
			)->get_data();

			if ( ! $contact ) {
				throw new \Exception( 'Contact update failed - returned null' );
			}

			return $this->contact_formatter->format( $contact );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in update', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Update the attributes of the contact with an email address, reporting the outcome.
	 *
	 * Only attribute names are logged: values, and Leat's messages about them, can hold
	 * personal data.
	 *
	 * @param  string                   $email             The contact's email address.
	 * @param  array<int|string, mixed> $attributes        The contact attributes to send.
	 * @param  bool                     $create_if_missing Whether to create the contact when Leat has none.
	 * @return LeatContactUpdateResult `contact_uuid` and `created` come with 'updated', `error` with 'refused'.
	 */
	public function update_by_email_status( string $email, array $attributes, bool $create_if_missing = false ): array {
		$created = false;

		try {
			$uuid = $this->find_uuid_by_email( $email );

			if ( null === $uuid && ! $create_if_missing ) {
				return array(
					'status'    => 'contact_not_found',
					'retryable' => false,
				);
			}

			// Without the registered attributes Leat would refuse the update, which tells the caller not to retry.
			if ( has_filter( self::ATTRIBUTES_FILTER ) && ! $this->verify_custom_attributes() ) {
				return array(
					'status'    => 'unavailable',
					'retryable' => true,
				);
			}

			if ( null === $uuid ) {
				$uuid    = $this->create_for_public_api( $email );
				$created = true;
			}

			$contact = $this->client->put(
				"/api/v3/oauth/clients/contacts/{$uuid}",
				array( 'attributes' => $attributes )
			)->get_data();

			$result = array(
				'status'       => 'updated',
				'retryable'    => false,
				'contact_uuid' => $this->require_uuid( $contact ),
				'created'      => $created,
			);

			$this->logger->info(
				'Contact attributes updated for another plugin',
				array(
					'uuid'       => $result['contact_uuid'],
					'created'    => $created,
					'attributes' => array_keys( $attributes ),
				)
			);

			return $result;
		} catch ( \Throwable $e ) {
			return $this->update_failure( $e, array_keys( $attributes ) );
		}
	}

	/**
	 * Find the UUID of the contact with an email address.
	 *
	 * Unlike find_by_email_status(), the exception reaches the caller, which needs to tell
	 * a refusal (a revoked API key) from an outage.
	 *
	 * @param  string $email The contact's email address.
	 * @return string|null The UUID, or null when Leat has no such contact.
	 * @throws ApiException If the lookup fails for any reason other than "not found".
	 */
	private function find_uuid_by_email( string $email ): ?string {
		try {
			$contact = $this->client->get(
				'/api/v3/oauth/clients/contacts/find-one-by',
				array( 'email' => $email )
			)->get_data();
		} catch ( ApiException $e ) {
			if ( self::CODE_CONTACT_NOT_FOUND === $e->get_leat_code() ) {
				return null;
			}

			throw $e;
		}

		return $this->require_uuid( $contact );
	}

	/**
	 * Create a contact another plugin asked for.
	 *
	 * It carries no referral code, and ORIGIN_PUBLIC_API keeps it out of the automatic
	 * marketing subscription: the call may run in cron or for someone other than the visitor.
	 *
	 * @param  string $email The contact email.
	 * @return string The created contact's UUID.
	 * @throws ApiException If the creation fails.
	 */
	private function create_for_public_api( string $email ): string {
		$this->announce_contact_create( $email, self::ORIGIN_PUBLIC_API );

		try {
			$contact = $this->client->post( '/api/v3/oauth/clients/contacts', array( 'email' => $email ) )->get_data();
		} catch ( ApiException $e ) {
			// Only Leat refusing the request proves no contact was made; after a lost answer the record stays.
			if ( $e->was_rejected() ) {
				$this->announce_contact_create_failed( $email, self::ORIGIN_PUBLIC_API );
			}

			throw $e;
		}

		$uuid = $this->require_uuid( $contact );

		try {
			$contact = $this->client->get( '/api/v3/oauth/clients/contacts/' . $uuid )->get_data();
		} catch ( ApiException $e ) {
			// The contact exists, so its creation is announced with what the first answer held.
			$this->logger->warning(
				'Created contact could not be read back',
				array(
					'uuid'        => $uuid,
					'status_code' => $e->get_status_code(),
					'leat_code'   => $e->get_leat_code(),
				)
			);
		}

		do_action( 'leat_contact_created', $contact, self::ORIGIN_PUBLIC_API );

		return $uuid;
	}

	/**
	 * Read the UUID out of a contact payload.
	 *
	 * @param  mixed $contact Raw contact payload.
	 * @return string
	 * @throws \UnexpectedValueException If the payload is not a contact.
	 */
	private function require_uuid( $contact ): string {
		if ( ! is_array( $contact ) || empty( $contact['uuid'] ) || ! is_string( $contact['uuid'] ) ) {
			throw new \UnexpectedValueException( 'Leat returned a contact without a UUID.' );
		}

		return $contact['uuid'];
	}

	/**
	 * Turn a failed update into the status the caller gets, and log it.
	 *
	 * @param  \Throwable             $e               What went wrong.
	 * @param  array<int, int|string> $attribute_names Names of the attributes the caller sent.
	 * @return LeatContactUpdateResult
	 */
	private function update_failure( \Throwable $e, array $attribute_names ): array {
		$leat_code = $e instanceof ApiException ? $e->get_leat_code() : 0;
		$result    = array(
			'status'    => 'unavailable',
			'retryable' => true,
		);

		if ( $e instanceof NotConnectedException ) {
			// The site has no API key, so nothing was sent and Leat refused nothing.
			$result = array(
				'status'    => 'not_connected',
				'retryable' => false,
			);
		} elseif ( self::CODE_CONTACT_NOT_FOUND === $leat_code ) {
			// The contact was deleted between the lookup and the update.
			$result = array(
				'status'    => 'contact_not_found',
				'retryable' => false,
			);
		} elseif ( $e instanceof ApiException && self::CODE_CONTACT_EXISTS !== $leat_code && $this->is_refusal( $e ) ) {
			// "Contact already exists" is left out: another request created it after the lookup, so a retry finds it.
			$result = array(
				'status'    => 'refused',
				'retryable' => false,
				'error'     => array(
					'code'        => $leat_code,
					'message'     => $e->getMessage(),
					'http_status' => $e->get_status_code(),
				),
			);

			// Leat refuses the whole update when one attribute is wrong, and names it here.
			$fields = self::refused_fields( $e );
			if ( array() !== $fields ) {
				$result['error']['fields'] = $fields;
			}
		}

		$context = array(
			'status'     => $result['status'],
			'attributes' => $attribute_names,
			'exception'  => get_class( $e ),
		);

		if ( $e instanceof ApiException ) {
			$context['leat_code']   = $leat_code;
			$context['status_code'] = $e->get_status_code();

			if ( 0 === $e->get_status_code() ) {
				// No answer from Leat, so this is the transport's own text and cannot repeat a value.
				$context['error'] = $e->getMessage();
			}
		}

		$this->logger->error( 'Contact attributes not updated for another plugin', $context );

		return $result;
	}

	/**
	 * Leat's messages by attribute name, from a refusal's errors map.
	 *
	 * For the caller only: like Leat's message, they can repeat a submitted value.
	 *
	 * @param  ApiException $e The refusal.
	 * @return array<string, list<string>>
	 */
	private static function refused_fields( ApiException $e ): array {
		$fields = array();

		foreach ( $e->get_error_bag() ? $e->get_error_bag()->all() : array() as $name => $error ) {
			$fields[ (string) $name ] = array_values( array_map( 'strval', array_filter( $error->get_errors(), 'is_scalar' ) ) );
		}

		return $fields;
	}

	/**
	 * Whether Leat understood a request and turned it down, so the same request cannot succeed later.
	 *
	 * A rate limit is a 4xx as well, but the request goes through once the limit has passed.
	 *
	 * @param  ApiException $e The exception.
	 * @return bool
	 */
	private function is_refusal( ApiException $e ): bool {
		return $e->was_rejected() && 429 !== $e->get_status_code();
	}

	/**
	 * Find or create WordPress user by contact UUID.
	 *
	 * @param  string $uuid              The contact UUID.
	 * @param  bool   $send_notification Whether to send notification emails.
	 * @return \WP_User|null
	 * @throws \Exception If user creation fails.
	 */
	public function find_or_create_wp_user_by_uuid( string $uuid, bool $send_notification = false ): ?\WP_User {
		try {
			$contact       = $this->get_by_uuid( $uuid );
			$contact_email = $contact['email'] ?? null;

			if ( ! $contact ) {
				throw new \Exception( 'No contact found for uuid ' . $uuid );
			}

			$existing_wp_user = get_user_by( 'email', $contact['email'] );

			if ( $existing_wp_user ) {
				return $existing_wp_user;
			} elseif ( $contact_email ) {
					$new_wp_user = Users::create_woocommerce_user_from_email(
						$contact_email,
						$send_notification,
						array(
							'first_name' => $contact['first_name'],
							'last_name'  => $contact['last_name'],
							'username'   => isset( $contact['first_name'] ) && isset( $contact['last_name'] )
								? $contact['first_name'] . $contact['last_name']
								: Users::create_username_from_email( $contact_email ),
						)
					);

					$this->logger->info(
						'Created new user for email ' . $contact_email,
						array(
							'new_wp_user' => $new_wp_user,
						)
					);

				if ( is_wp_error( $new_wp_user ) ) {
					$err = $new_wp_user->get_error_message();
					throw new \Exception( 'Failed to create user for voucher: ' . $err );
				}

					return $new_wp_user;
			} else {
				throw new \Exception( 'No contact email found for voucher' );
			}
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in find_or_create_wp_user_by_uuid', $this->exception_context( $e ) );
			return null;
		}
	}

	/**
	 * Get contact UUID by WordPress user ID.
	 *
	 * @param  int  $wp_id  WordPress user ID.
	 * @param  bool $create Whether to create the contact if not found.
	 * @return string|null
	 */
	public function get_uuid_by_wp_id( $wp_id, $create = false ): ?string {
		$contact = $this->get_by_wp_id( (string) $wp_id, (bool) $create );
		$uuid    = is_array( $contact ) ? ( $contact['uuid'] ?? null ) : null;

		return is_string( $uuid ) && '' !== $uuid ? $uuid : null;
	}

	/**
	 * Ensure custom attributes exist in Leat.
	 *
	 * Uses a short-lived transient to avoid hitting the Leat API on every
	 * checkout. Handles 400 "already exists" responses gracefully so they
	 * do not pollute error logs or interrupt downstream processing.
	 *
	 * @return void
	 */
	public function ensure_custom_attributes_exist(): void {
		$this->verify_custom_attributes();
	}

	/**
	 * Create the custom attributes Leat does not have yet, unless that was checked recently.
	 *
	 * @return bool False when Leat could not be asked, or could not create an attribute another
	 *              plugin registered, for a reason that may pass. True otherwise, also when Leat
	 *              refused an attribute: asking again would not change that.
	 */
	private function verify_custom_attributes(): bool {
		$transient_key = 'leat_contact_attributes_verified';
		$verified      = get_transient( $transient_key );

		// Skip the API round-trip when we already verified recently.
		if ( $verified && ! has_filter( self::ATTRIBUTES_FILTER ) ) {
			return true;
		}

		try {
			// Define required attributes with proper format.
			$currency            = strtolower( get_woocommerce_currency() );
			$required_attributes = $this->get_required_attributes( $currency );
			$registered          = $this->get_registered_attributes( $required_attributes );

			// The recent check only counts when it covered the attributes registered now.
			$fingerprint = array() === $registered ? true : md5( (string) wp_json_encode( $registered ) );
			if ( $verified && ( true === $fingerprint || $verified === $fingerprint ) ) {
				return true;
			}

			$attributes_list = $this->client->get(
				'/api/v3/oauth/clients/custom-attributes',
				array( 'entity' => 'contact' )
			)->get_array_data() ?? array();

			// Another plugin can call this before `init`, when the product categories aren't registered
			// yet. Leat would keep the empty options, so the plugin's own attributes wait for a later call.
			$has_categories = taxonomy_exists( 'product_cat' );

			foreach ( $has_categories ? $required_attributes : array() as $attr ) {
				if ( ! $this->attribute_exists( $attributes_list, $attr['name'] ) ) {
					try {
						$this->client->post( '/api/v3/oauth/clients/custom-attributes', $attr );
					} catch ( ApiException $e ) {
						if ( 400 === $e->get_status_code() ) {
							// The attribute already exists on the Leat side (e.g. race condition
							// or a prior request succeeded but returned a 5xx). This is harmless.
							$this->logger->info(
								'Custom attribute already exists on Leat (skipping)',
								array( 'name' => $attr['name'] )
							);
						} else {
							$this->logger->error(
								'Attribute "' . $attr['name'] . '" Create Error: ' . $e->getMessage(),
								array( 'status_code' => $e->get_status_code() )
							);
						}
					} catch ( \Exception $e ) {
						$this->logger->error( 'Attribute "' . $attr['name'] . '" Create Error: ' . $e->getMessage() );
					}
				}
			}

			foreach ( $registered as $attr ) {
				if ( ! $this->attribute_exists( $attributes_list, $attr['name'] ) && ! $this->create_registered_attribute( $attr ) ) {
					// Not cached, so the next call tries again.
					return false;
				}
			}

			// Cache success so subsequent checkouts skip this API call entirely.
			if ( $has_categories ) {
				set_transient( $transient_key, $fingerprint, HOUR_IN_SECONDS );
			}

			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in ensure_custom_attributes_exist', $this->exception_context( $e ) );
			return $e instanceof ApiException && $this->is_refusal( $e );
		}
	}

	/**
	 * Create an attribute another plugin registered.
	 *
	 * @param  array<string, mixed> $attr The attribute definition.
	 * @return bool False when Leat could not be reached, true when it answered, even with a refusal.
	 */
	private function create_registered_attribute( array $attr ): bool {
		try {
			$this->client->post( '/api/v3/oauth/clients/custom-attributes', $attr );
			return true;
		} catch ( ApiException $e ) {
			if ( self::CODE_ATTRIBUTE_EXISTS === $e->get_leat_code() ) {
				return true;
			}

			$this->logger->error(
				'Registered contact attribute not created: ' . $e->getMessage(),
				array(
					'name'        => $attr['name'],
					'status_code' => $e->get_status_code(),
					'leat_code'   => $e->get_leat_code(),
				)
			);

			return $this->is_refusal( $e );
		}
	}

	/**
	 * The custom attributes other plugins registered, without any that could break the plugin's own.
	 *
	 * @param  array<int, array<string, mixed>> $own The plugin's own attributes.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_registered_attributes( array $own ): array {
		try {
			/**
			 * Filters the custom contact attributes the plugin creates in Leat.
			 *
			 * Add an entry to have the plugin create your attribute. The plugin's own entries can't
			 * be changed or removed. An entry without the expected shape is skipped and logged.
			 *
			 * @since 5.14.0
			 *
			 * @param array $attributes List of attributes, each an array with `name`, `label` and `type`
			 *                          (a type from Leat's Create Custom Attribute endpoint), and
			 *                          optionally `entity` ('contact'), `description`, and `options`:
			 *                          a list of arrays with `value` and `label`.
			 */
			$filtered = apply_filters( self::ATTRIBUTES_FILTER, $own );
		} catch ( \Throwable $e ) {
			$this->logger->error( self::ATTRIBUTES_FILTER . ' threw, registered attributes skipped: ' . $e->getMessage() );
			return array();
		}

		if ( ! is_array( $filtered ) ) {
			$this->logger->warning( self::ATTRIBUTES_FILTER . ' must return an array, registered attributes skipped' );
			return array();
		}

		$taken      = array_column( $own, 'name' );
		$registered = array();

		foreach ( $filtered as $key => $entry ) {
			if ( in_array( $entry, $own, true ) ) {
				continue;
			}

			$attribute = $this->normalize_registered_attribute( $entry );

			if ( null === $attribute || in_array( $attribute['name'], $taken, true ) ) {
				$this->logger->warning(
					null === $attribute ? 'Registered contact attribute skipped: invalid definition' : 'Registered contact attribute skipped: name already in use',
					array(
						'position' => $key,
						'name'     => is_array( $entry ) && is_string( $entry['name'] ?? null ) ? $entry['name'] : null,
					)
				);
				continue;
			}

			$taken[]      = $attribute['name'];
			$registered[] = $attribute;
		}

		return $registered;
	}

	/**
	 * Check one registered attribute and reduce it to the fields Leat accepts.
	 *
	 * @param  mixed $entry An entry another plugin added to the list.
	 * @return array<string, mixed>|null The definition, or null when it doesn't have the expected shape.
	 */
	private function normalize_registered_attribute( $entry ): ?array {
		if ( ! is_array( $entry ) || 'contact' !== ( $entry['entity'] ?? 'contact' ) ) {
			return null;
		}

		$name  = $entry['name'] ?? null;
		$label = $entry['label'] ?? null;
		$type  = $entry['type'] ?? null;

		if (
			! is_string( $name ) || ! preg_match( '/^\S+$/D', $name )
			|| ! is_string( $label ) || '' === trim( $label )
			|| ! in_array( $type, self::ATTRIBUTE_TYPES, true )
		) {
			return null;
		}

		$attribute = array(
			'entity' => 'contact',
			'name'   => $name,
			'label'  => $label,
			'type'   => $type,
		);

		if ( isset( $entry['description'] ) ) {
			if ( ! is_string( $entry['description'] ) ) {
				return null;
			}

			$attribute['description'] = $entry['description'];
		}

		if ( isset( $entry['options'] ) ) {
			if ( ! is_array( $entry['options'] ) ) {
				return null;
			}

			$attribute['options'] = array();
			foreach ( $entry['options'] as $option ) {
				if ( ! is_array( $option ) || ! is_scalar( $option['value'] ?? null ) || ! is_string( $option['label'] ?? null ) ) {
					return null;
				}

				$attribute['options'][] = array(
					'value' => (string) $option['value'],
					'label' => $option['label'],
				);
			}
		}

		return $attribute;
	}

	/**
	 * Check if an attribute exists in the list.
	 *
	 * @param  array  $attributes_list List of attributes.
	 * @param  string $name            Attribute name.
	 * @return bool
	 */
	private function attribute_exists( $attributes_list, $name ): bool {
		foreach ( $attributes_list as $attribute ) {
			if ( isset( $attribute['name'] ) && $attribute['name'] === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Get required attributes configuration.
	 *
	 * @param  string $currency Currency code.
	 * @return array
	 */
	private function get_required_attributes( string $currency ): array {
		return array(
			array(
				'entity' => 'contact',
				'name'   => 'wp_user_id',
				'label'  => 'WordPress User ID',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_user_role',
				'label'  => 'WordPress User Role',
				'type'   => 'text',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_multisite_blogs',
				'label'  => 'WordPress Multisite Blogs',
				'type'   => 'text',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_account_age_days',
				'label'  => 'WordPress Account Age (Days)',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_last_login',
				'label'  => 'WordPress Last Login',
				'type'   => 'date_time',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_post_count',
				'label'  => 'WordPress Post Count',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_total_spent_' . $currency,
				'label'  => 'WooCommerce Total Spent (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_orders_count',
				'label'  => 'WooCommerce Orders Count',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_create_date',
				'label'  => 'WordPress Create Date',
				'type'   => 'date_time',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_amount_' . $currency,
				'label'  => 'WooCommerce Last Order Amount (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_date',
				'label'  => 'WooCommerce Last Order Date',
				'type'   => 'date_time',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_id',
				'label'  => 'WooCommerce Last Order ID',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_average_order_value_' . $currency,
				'label'  => 'WooCommerce Average Order Value (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_first_order_date',
				'label'  => 'WooCommerce First Order Date',
				'type'   => 'date_time',
			),
			array(
				'entity'  => 'contact',
				'name'    => 'wp_wc_product_categories_purchased',
				'label'   => 'WooCommerce Product Categories Purchased',
				'type'    => 'multi_select',
				'options' => array_map(
					function ( $option ) {
						return array(
							'value' => (string) $option['value'],
							'label' => $option['label'],
						);
					},
					$this->get_product_categories_options()
				),
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_wc_total_products_purchased',
				'label'  => 'WooCommerce Total Products Purchased',
				'type'   => 'number',
			),
			array(
				'entity' => 'contact',
				'name'   => 'wp_current_language',
				'label'  => 'WordPress Current Language',
				'type'   => 'text',
			),
		);
	}

	/**
	 * Get product categories options.
	 *
	 * @return array
	 */
	private function get_product_categories_options(): array {
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		$options    = array();

		if ( is_wp_error( $categories ) ) {
			return $options;
		}

		foreach ( $categories as $category ) {
			$options[] = array(
				'label' => $category->name,
				'value' => $category->term_id,
			);
		}

		return $options;
	}

	/**
	 * Update contact with user attributes.
	 *
	 * @param  string $uuid    Contact UUID.
	 * @param  int    $user_id WordPress user ID.
	 * @return bool
	 * @throws \Exception If user data retrieval or contact update fails.
	 */
	public function update_with_user_attributes( string $uuid, int $user_id ): bool {
		try {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				throw new \Exception( 'User not found' );
			}

			$attributes = $this->get_user_attributes( $user_id );
			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in update_with_user_attributes', $this->exception_context( $e ) );
			return false;
		}
	}

	/**
	 * Update contact with guest attributes from order.
	 *
	 * @param  string    $uuid  Contact UUID.
	 * @param  \WC_Order $order Order object.
	 * @return bool
	 * @throws \Exception If order data retrieval or contact update fails.
	 */
	public function update_with_guest_attributes( string $uuid, \WC_Order $order ): bool {
		try {
			$email = $order->get_billing_email();
			if ( ! $email ) {
				throw new \Exception( 'No email provided for guest order' );
			}

			$attributes = $this->get_wc_guest_data( $email, $order );
			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in update_with_guest_attributes', $this->exception_context( $e ) );
			return false;
		}
	}

	/**
	 * Update contact with basic attributes from order.
	 *
	 * @param  string    $uuid     Contact UUID.
	 * @param  \WC_Order $order    Order object.
	 * @param  bool      $is_guest Whether this is a guest order.
	 * @return bool
	 */
	public function update_with_basic_attributes_from_order( string $uuid, \WC_Order $order, bool $is_guest ): bool {
		try {
			if ( $is_guest ) {
				$attributes = array(
					'firstname'           => $order->get_billing_first_name(),
					'lastname'            => $order->get_billing_last_name(),
					'wp_user_role'        => 'guest',
					'wp_current_language' => Common::get_current_language(),
				);
			} else {
				$user_id = $order->get_user_id();
				$user    = get_userdata( $user_id );

				$attributes = array(
					'wp_user_id'          => $user_id,
					'firstname'           => $user->first_name,
					'lastname'            => $user->last_name,
					'wp_user_role'        => implode( ', ', $user->roles ),
					'wp_account_age_days' => floor( ( time() - strtotime( $user->user_registered ) ) / ( 60 * 60 * 24 ) ),
					'wp_post_count'       => count_user_posts( $user_id ),
					'wp_current_language' => Common::get_current_language(),
				);

				// Only include wp_last_login if it has a valid value (date_time field).
				$last_login = get_user_meta( $user_id, 'leat_last_login', true );
				if ( $last_login ) {
					$attributes['wp_last_login'] = $last_login;
				}
			}

			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Unexpected error in update_with_basic_attributes_from_order', $this->exception_context( $e ) );
			return false;
		}
	}

	/**
	 * Get user attributes for Leat.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return array
	 */
	private function get_user_attributes( int $user_id ): array {
		$user = get_userdata( $user_id );

		$attributes = array(
			'wp_user_id'          => $user_id,
			'wp_user_role'        => implode( ', ', $user->roles ),
			'wp_account_age_days' => floor( ( time() - strtotime( $user->user_registered ) ) / ( 60 * 60 * 24 ) ),
			'wp_post_count'       => count_user_posts( $user_id ),
			'wp_multisite_blogs'  => is_multisite() ? $this->get_multisite_blogs( $user_id ) : '',
			'wp_current_language' => Common::get_current_language(),
		);

		// Only push name fields when non-empty. Enrolling without a name (e.g. the
		// passwordless modal) must not overwrite an existing Leat contact's name
		// with blanks - Leat stores empty strings verbatim and clobbers the name.
		if ( '' !== (string) $user->first_name ) {
			$attributes['firstname'] = $user->first_name;
		}
		if ( '' !== (string) $user->last_name ) {
			$attributes['lastname'] = $user->last_name;
		}

		$birthdate = BirthdayService::normalize( get_user_meta( $user_id, BirthdayService::META_KEY, true ) );
		if ( $birthdate ) {
			$attributes['birthdate'] = $birthdate;
		}

		// Only include wp_last_login if it has a valid value (date_time field).
		$last_login = get_user_meta( $user_id, 'leat_last_login', true );
		if ( $last_login ) {
			$attributes['wp_last_login'] = $last_login;
		}

		$wc_attributes = $this->get_wc_order_data( $user_id );
		return array_merge( $attributes, $wc_attributes );
	}

	/**
	 * Get WooCommerce user data.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return array
	 */
	private function get_wc_order_data( int $user_id ): array {
		if ( ! function_exists( 'wc_get_customer_total_spent' ) || ! function_exists( 'wc_get_customer_order_count' ) ) {
			return $this->get_default_wc_attributes();
		}

		$user = get_user_by( 'id', $user_id );

		if ( ! $user ) {
			return $this->get_default_wc_attributes();
		}

		$total_spent  = wc_get_customer_total_spent( $user_id );
		$orders_count = wc_get_customer_order_count( $user_id );
		$create_date  = $user->user_registered;

		$customer_orders = wc_get_orders(
			array(
				'customer' => $user_id,
				'limit'    => 1,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		);

		$last_order_amount = 0;
		$last_order_date   = null;
		$last_order_id     = null;

		if ( ! empty( $customer_orders ) ) {
			$last_order        = $customer_orders[0];
			$last_order_amount = $last_order->get_total();
			$last_order_date   = $last_order->get_date_created()->format( 'Y-m-d H:i:s' );
			$last_order_id     = $last_order->get_id();
		}

		$currency         = strtolower( get_woocommerce_currency() );
		$first_order_date = $this->get_first_order_data( $user_id );

		$attributes = array(
			'wp_wc_total_spent_' . $currency         => (float) $total_spent,
			'wp_wc_orders_count'                     => (int) $orders_count,
			'wp_create_date'                         => $create_date,
			'wp_wc_last_order_amount_' . $currency   => (float) $last_order_amount,
			'wp_wc_average_order_value_' . $currency => $orders_count > 0 ? round( (float) $total_spent / $orders_count, 2 ) : 0,
			'wp_wc_product_categories_purchased'     => $this->get_purchased_categories( $user_id ),
			'wp_wc_total_products_purchased'         => $this->get_total_products_purchased( $user_id ),
		);

		// Only include date_time fields if they have valid values.
		if ( $last_order_date ) {
			$attributes['wp_wc_last_order_date'] = $last_order_date;
		}
		if ( $last_order_id ) {
			$attributes['wp_wc_last_order_id'] = $last_order_id;
		}
		if ( $first_order_date ) {
			$attributes['wp_wc_first_order_date'] = $first_order_date;
		}

		return $attributes;
	}

	/**
	 * Get default WooCommerce attributes.
	 *
	 * @return array
	 */
	private function get_default_wc_attributes(): array {
		$currency = strtolower( get_woocommerce_currency() );
		return array(
			'wp_wc_total_spent_' . $currency         => 0,
			'wp_wc_orders_count'                     => 0,
			'wp_wc_last_order_amount_' . $currency   => 0,
			'wp_wc_average_order_value_' . $currency => 0,
			'wp_wc_product_categories_purchased'     => array(),
			'wp_wc_total_products_purchased'         => 0,
		);
		// Note: date_time fields (wp_create_date, wp_wc_last_order_date, wp_wc_first_order_date)
		// are intentionally omitted when empty to avoid validation errors.
	}

	/**
	 * Get first order date for a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return string
	 */
	private function get_first_order_data( int $user_id ): string {
		$customer_orders = wc_get_orders(
			array(
				'customer' => $user_id,
				'limit'    => 1,
				'orderby'  => 'date',
				'order'    => 'ASC',
			)
		);

		if ( ! empty( $customer_orders ) ) {
			$first_order = $customer_orders[0];
			return $first_order->get_date_created()->format( 'Y-m-d H:i:s' );
		}

		return '';
	}

	/**
	 * Get purchased categories for a user.
	 *
	 * @param  int|null       $user_id       WordPress user ID.
	 * @param  \WC_Order|null $current_order Current order (for guests).
	 * @return array
	 */
	private function get_purchased_categories( ?int $user_id, ?\WC_Order $current_order = null ): array {
		$categories = array();

		// Handle current order if provided (for guests).
		if ( $current_order ) {
			foreach ( $current_order->get_items() as $item ) {
				/**
				 * Order item product.
				 *
				 * @var \WC_Order_Item_Product $item
				 */
				$product = $item->get_product();
				if ( $product ) {
					$categories = array_merge( $categories, $product->get_category_ids() );
				}
			}

			$customer_orders = wc_get_orders(
				array(
					'customer' => $current_order->get_billing_email(),
					'status'   => array( 'completed', 'processing', 'on-hold' ),
					'limit'    => -1,
					'exclude'  => array( $current_order->get_id() ),
				)
			);
		} else {
			$customer_orders = wc_get_orders( array( 'customer' => $user_id ) );
		}

		// Process historical orders.
		foreach ( $customer_orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				/**
				 * Order item product.
				 *
				 * @var \WC_Order_Item_Product $item
				 */
				$product = $item->get_product();
				if ( $product ) {
					$categories = array_merge( $categories, $product->get_category_ids() );
				}
			}
		}

		return array_map( 'strval', array_unique( $categories ) );
	}

	/**
	 * Get total products purchased by a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return int
	 */
	private function get_total_products_purchased( int $user_id ): int {
		$total_products  = 0;
		$customer_orders = wc_get_orders( array( 'customer' => $user_id ) );

		foreach ( $customer_orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$total_products += $item->get_quantity();
			}
		}

		return $total_products;
	}

	/**
	 * Get multisite blogs for a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return string
	 */
	private function get_multisite_blogs( int $user_id ): string {
		$blogs    = get_blogs_of_user( $user_id );
		$blog_ids = array_map(
			function ( $blog ) {
				return $blog->userblog_id;
			},
			$blogs
		);

		return implode( ',', $blog_ids );
	}

	/**
	 * Get WooCommerce guest data from order history.
	 *
	 * @param  string    $email         Customer email.
	 * @param  \WC_Order $current_order Current order being processed.
	 * @return array
	 */
	private function get_wc_guest_data( string $email, \WC_Order $current_order ): array {
		$currency = strtolower( get_woocommerce_currency() );

		// Get guest's order history - exclude current order.
		$customer_orders = wc_get_orders(
			array(
				'customer' => $email,
				'status'   => array( 'completed', 'processing', 'on-hold' ),
				'limit'    => -1,
				'exclude'  => array( $current_order->get_id() ),
			)
		);

		$this->logger->info( 'Found ' . count( $customer_orders ) . ' previous orders for guest email: ' . $email );

		$total_spent    = $current_order->get_total(); // Start with current order.
		$total_products = 0;
		$orders_count   = 1; // Start with 1 for current order.

		// Set initial dates from current order.
		$current_order_date = $current_order->get_date_created()->format( 'Y-m-d H:i:s' );
		$first_order_date   = $current_order_date;
		$last_order_date    = $current_order_date;
		$last_order_amount  = $current_order->get_total();

		// Process current order products.
		foreach ( $current_order->get_items() as $item ) {
			$total_products += $item->get_quantity();
		}

		// Process historical orders.
		foreach ( $customer_orders as $order ) {
			$total_spent += $order->get_total();
			++$orders_count;

			foreach ( $order->get_items() as $item ) {
				$total_products += $item->get_quantity();
			}

			$order_date = $order->get_date_created()->format( 'Y-m-d H:i:s' );
			if ( $order_date < $first_order_date ) {
				$first_order_date = $order_date;
			}
		}

		$average_order_value = (float) $total_spent / $orders_count;

		return array(
			'wp_wc_total_spent_' . $currency         => (float) $total_spent,
			'wp_wc_orders_count'                     => (int) $orders_count,
			'wp_wc_last_order_amount_' . $currency   => (float) $last_order_amount,
			'wp_wc_last_order_date'                  => $last_order_date,
			'wp_wc_last_order_id'                    => $current_order->get_id(),
			'wp_wc_average_order_value_' . $currency => (float) $average_order_value,
			'wp_wc_first_order_date'                 => $first_order_date,
			'wp_wc_product_categories_purchased'     => $this->get_purchased_categories( null, $current_order ),
			'wp_wc_total_products_purchased'         => (int) $total_products,
			'wp_user_id'                             => $current_order->get_user_id(),
			'firstname'                              => $current_order->get_billing_first_name(),
			'lastname'                               => $current_order->get_billing_last_name(),
			'wp_user_role'                           => 'guest',
			'wp_current_language'                    => Common::get_current_language(),
		);
	}
}
