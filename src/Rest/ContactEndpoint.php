<?php
/**
 * Contact endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\BirthdayService;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\ValueObjects\OperationLockHandle;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RestUtils;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for contact operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/contact - Get contact information for a user
 * - POST /wp-json/leat/v1/join-program - Join the loyalty program
 * - POST /wp-json/leat/v1/register-and-join - Register a new user and join the loyalty program
 *
 * @since 0.1.0
 */
class ContactEndpoint {

	/**
	 * Signups one IP address may attempt per hour.
	 */
	private const REGISTER_IP_LIMIT = 10;

	/**
	 * Signups the whole site accepts per hour, whatever the addresses.
	 */
	private const REGISTER_SITE_LIMIT = 200;

	/**
	 * Attempts at the signup counter lock before the request is refused.
	 */
	private const REGISTER_LOCK_ATTEMPTS = 10;

	/**
	 * Microseconds to wait between attempts at the signup counter lock.
	 */
	private const REGISTER_LOCK_RETRY_INTERVAL = 25000;

	/**
	 * WP contact repository instance.
	 *
	 * @var WPContactRepository
	 */
	private $wp_contact_repository;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $leat_contact_repository;

	/**
	 * Leat tier repository instance.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private $leat_tier_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Birthday service.
	 *
	 * @var BirthdayService
	 */
	private $birthday_service;

	/**
	 * Operation lock that serialises the signup counters.
	 *
	 * @var OperationLockInterface
	 */
	private $operation_lock;

	/**
	 * Initializes a new instance of the ContactEndpoint class.
	 *
	 * @param Logger                         $logger The logger instance.
	 * @param WPContactRepository            $wp_contact_repository The WP contact repository instance.
	 * @param LeatContactRepositoryInterface $leat_contact_repository The Leat contact repository instance.
	 * @param LeatTierRepositoryInterface    $leat_tier_repository The Leat tier repository instance.
	 * @param BirthdayService                $birthday_service Birthday service.
	 * @param OperationLockInterface         $operation_lock Operation lock for the signup counters.
	 */
	public function __construct(
		Logger $logger,
		WPContactRepository $wp_contact_repository,
		LeatContactRepositoryInterface $leat_contact_repository,
		LeatTierRepositoryInterface $leat_tier_repository,
		BirthdayService $birthday_service,
		OperationLockInterface $operation_lock
	) {
		$this->logger                  = $logger;
		$this->wp_contact_repository   = $wp_contact_repository;
		$this->leat_contact_repository = $leat_contact_repository;
		$this->leat_tier_repository    = $leat_tier_repository;
		$this->birthday_service        = $birthday_service;
		$this->operation_lock          = $operation_lock;
	}

	/**
	 * Bootstraps the REST route registration.
	 *
	 * @since 0.1.0
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes(): void {
		// GET: Get contact information for a user.
		register_rest_route(
			'leat/v1',
			'/contact',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_contact' ),
				'permission_callback' => function ( WP_REST_Request $request ) {
					$user_id = $request->get_param( 'userId' ) ?? get_current_user_id();
					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					/**
					 * Do not use 'userId', only kept for backward compatibility.
					 *
					 * @deprecated since 3.0.0 Use 'userId' instead.
					 */
					'userId' => array(
						'description'       => esc_html__( 'The Customer ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);

		// POST: Join the loyalty program (logged-in users only).
		register_rest_route(
			'leat/v1',
			'/join-program',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'join_program' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
				'args'                => array(
					'firstName' => array(
						'description'       => esc_html__( 'First name', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'lastName'  => array(
						'description'       => esc_html__( 'Last name', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'birthdate' => array(
						'description'       => esc_html__( 'Birthday in Y-m-d format', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( BirthdayService::class, 'is_valid_input' ),
					),
				),
			)
		);

		// POST: Register new WP user, auto-login, and create Leat contact.
		register_rest_route(
			'leat/v1',
			'/register-and-join',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'register_and_join' ),
				'permission_callback' => array( self::class, 'require_same_origin' ),
				'args'                => array(
					'email'     => array(
						'description'       => esc_html__( 'Email address', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
						'validate_callback' => function ( $param ) {
							return is_email( $param );
						},
					),
					'firstName' => array(
						'description'       => esc_html__( 'First name', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'lastName'  => array(
						'description'       => esc_html__( 'Last name', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'birthdate' => array(
						'description'       => esc_html__( 'Birthday in Y-m-d format', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => array( BirthdayService::class, 'is_valid_input' ),
					),
				),
			)
		);
	}

	/**
	 * Get contact information for a user.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_contact( WP_REST_Request $request ) {
		$user_id = $request->get_param( 'userId' ) ?? get_current_user_id();

		if ( ! $user_id ) {
			return new WP_Error(
				'no_user_id',
				esc_html__( 'User ID is required', 'leat-crm' ),
				array( 'status' => 400 )
			);
		}

		try {
			$result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id );

			if ( 'unavailable' === $result['status'] ) {
				return RestUtils::leat_unavailable_error();
			}

			$contact = 'ok' === $result['status'] ? $result['contact'] : null;

			if ( ! $contact || ! isset( $contact['uuid'] ) ) {
				// User is logged in but not enrolled - this is expected behavior.
				return new WP_Error(
					'no_contact_uuid',
					esc_html__( 'Contact not found. User has not joined the program yet.', 'leat-crm' ),
					array( 'status' => 404 )
				);
			}

			$birthdate = $this->birthday_service->get_birthday( (int) $user_id, $contact );
			if ( $birthdate ) {
				$contact['attributes']['birthdate'] = $birthdate;
			}

			$contact_uuid = $contact['uuid'];

			$claimed_rewards = $this->wp_contact_repository->get_user_reward_logs( $user_id );
			$tier            = $this->leat_tier_repository->get_by_contact_uuid( $contact_uuid );
			$pending         = get_user_meta( $user_id, BirthdayService::PENDING_META_KEY, true );
			if ( is_array( $pending ) ) {
				$contact['birthdayRewardPendingRuleId'] = (int) ( $pending['rule_id'] ?? 0 );
				$contact['birthdayRewardPendingDate']   = BirthdayService::normalize( $pending['birthdate'] ?? null );
			}

			$response_data = array(
				'contact'        => $contact,
				'claimedRewards' => $claimed_rewards,
				'tier'           => $tier,
			);

			return new WP_REST_Response( $response_data );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get contact information: ' . $e->getMessage() );
			return new WP_Error(
				'get_contact_failed',
				esc_html__( 'Failed to get contact information', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Join the loyalty program.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function join_program( WP_REST_Request $request ) {
		$user_id    = get_current_user_id();
		$first_name = $request->get_param( 'firstName' );
		$last_name  = $request->get_param( 'lastName' );
		$birthdate  = $request->get_param( 'birthdate' );

		if ( ! $user_id ) {
			return new WP_Error(
				'no_user_id',
				esc_html__( 'User ID is required', 'leat-crm' ),
				array( 'status' => 400 )
			);
		}

		// Update name in WP profile if provided (non-fatal if it fails).
		if ( null !== $first_name || null !== $last_name ) {
			$update_data = array( 'ID' => $user_id );
			if ( null !== $first_name ) {
				$update_data['first_name'] = $first_name;
			}
			if ( null !== $last_name ) {
				$update_data['last_name'] = $last_name;
			}
			$result = wp_update_user( $update_data );
			if ( is_wp_error( $result ) ) {
				$this->logger->error(
					'Failed to update user name in join_program',
					array(
						'user_id' => $user_id,
						'error'   => $result->get_error_message(),
					)
				);
			}
		}

		if ( BirthdayService::is_enabled() && null !== $birthdate ) {
			$saved = $this->birthday_service->save_local( $user_id, $birthdate );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		try {
			$user = get_user_by( 'id', $user_id );

			if ( ! $user ) {
				return new WP_Error(
					'user_not_found',
					esc_html__( 'User not found', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			$email = $user->user_email;

			if ( ! $email ) {
				return new WP_Error(
					'user_email_not_found',
					esc_html__( 'User email not found', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			// Creation is explicit: the repository only creates after an
			// authoritative not-found, never during an outage.
			$result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id, true );
			if ( 'unavailable' === $result['status'] ) {
				return RestUtils::leat_unavailable_error();
			}

			$contact = $result['contact'] ?? null;

			if ( ! $contact || ! isset( $contact['uuid'] ) ) {
				$this->logger->error(
					'Contact creation failed in join_program',
					array(
						'user_id' => $user_id,
						'email'   => $email,
					)
				);
				return new WP_Error(
					'contact_creation_failed',
					esc_html__( 'Failed to create contact. Please try again later.', 'leat-crm' ),
					array( 'status' => 500 )
				);
			}

			$this->leat_contact_repository->update_with_user_attributes( $contact['uuid'], $user_id );

			$response_data = array(
				'success' => true,
				'message' => esc_html__( 'Successfully joined the program', 'leat-crm' ),
			);

			return new WP_REST_Response( $response_data, 201 );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Failed to join program: ' . $e->getMessage(),
				array( 'user_id' => $user_id )
			);
			return new WP_Error(
				'join_program_failed',
				esc_html__( 'Failed to join the program', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Refuse a browser request that was triggered from another site.
	 *
	 * The register-and-join route is anonymous and logs the caller in, so a page on another
	 * origin could otherwise auto-submit a form to it and swap a visitor's session
	 * for an account the attacker knows (login CSRF). Browsers always attach an
	 * Origin header to such a cross-site POST, so a host that is not this site's
	 * is rejected, including the opaque "null" origin. A request without an Origin
	 * header does not come from a browser page, so it cannot be driven cross-site
	 * and is let through.
	 *
	 * @return true|WP_Error True when the request may proceed.
	 */
	public static function require_same_origin() {
		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? trim( (string) wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( '' === $origin ) {
			return true;
		}

		$origin_host = wp_parse_url( $origin, PHP_URL_HOST );

		/**
		 * Filters the hosts that may call register-and-join from a browser page.
		 *
		 * Defaults to the host of the home and site URLs. Add a host here when the
		 * storefront is served from another domain, such as a headless front end.
		 *
		 * @param string[] $allowed_hosts Allowed hosts.
		 */
		$allowed_hosts = apply_filters(
			'leat_register_and_join_allowed_hosts',
			array_filter(
				array(
					wp_parse_url( home_url(), PHP_URL_HOST ),
					wp_parse_url( site_url(), PHP_URL_HOST ),
				)
			)
		);

		if ( is_string( $origin_host ) && '' !== $origin_host ) {
			foreach ( (array) $allowed_hosts as $allowed_host ) {
				if ( 0 === strcasecmp( $origin_host, (string) $allowed_host ) ) {
					return true;
				}
			}
		}

		return new WP_Error(
			'cross_origin_request',
			esc_html__( 'This request must be made from this site.', 'leat-crm' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Whether visitors may create an account through the Leat modal.
	 *
	 * Shared by register_and_join(), which enforces it, and the localized frontend
	 * data, which only uses it to skip the sign-up form.
	 *
	 * @return bool
	 */
	public static function is_modal_signup_enabled(): bool {
		/**
		 * Filters whether visitors may create an account through register-and-join.
		 *
		 * Defaults to the "Allow sign-up from the Leat modal" setting, which is on
		 * so existing stores keep working. WooCommerce's own My Account registration
		 * setting is deliberately not consulted: it ships switched off, and the Leat
		 * modal is a sign-up form in its own right.
		 *
		 * @param bool $enabled Whether sign-up through the modal is allowed.
		 */
		return (bool) apply_filters(
			'leat_register_and_join_enabled',
			'off' !== get_option( 'leat_allow_signup_from_modal', 'on' )
		);
	}

	/**
	 * Register a new WP user (passwordless), auto-login, and link a Leat contact.
	 *
	 * An address that already is a Leat contact (e.g. imported from a Leat campaign)
	 * is not linked to the caller: nobody has shown they can read that mailbox. The
	 * account is created without a session and the owner is mailed a set-password
	 * link; see register_unverified_member().
	 *
	 * For any other address the contact is resolved or created through the newly created
	 * WP user, and its canonical UUID is cached for the current subsite.
	 *
	 * Transactional: if the Leat contact cannot be found or created the WP user is
	 * deleted before returning an error so the email remains available for retry.
	 *
	 * Note: The email_exists() check and wp_insert_user() are not atomic. Two
	 * near-simultaneous requests for the same address can both pass the check;
	 * the second wp_insert_user() call will fail with a WP_Error and is handled.
	 *
	 * @param WP_REST_Request $request The REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function register_and_join( WP_REST_Request $request ) {
		$enabled = self::is_modal_signup_enabled();

		if ( ! $enabled ) {
			return new WP_Error(
				'registration_disabled',
				esc_html__( 'Creating an account is not available on this site right now.', 'leat-crm' ),
				array( 'status' => 403 )
			);
		}

		if ( ! $this->consume_signup_budget() ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Too many registration attempts. Please try again later.', 'leat-crm' ),
				array( 'status' => 429 )
			);
		}

		$email      = $request->get_param( 'email' );
		$first_name = $request->get_param( 'firstName' ) ?? '';
		$last_name  = $request->get_param( 'lastName' ) ?? '';
		$birthdate  = $request->get_param( 'birthdate' );

		if ( email_exists( $email ) ) {
			return new WP_Error(
				'email_exists',
				esc_html__( 'An account with this email already exists. Please log in.', 'leat-crm' ),
				array( 'status' => 400 )
			);
		}

		// Ask Leat before the account exists. Creating it fires the sign-up hooks, which
		// resolve the contact by email and would link it to this unverified caller.
		$lookup = $this->leat_contact_repository->find_by_email_status( $email );

		if ( 'unavailable' === $lookup['status'] ) {
			return RestUtils::leat_unavailable_error();
		}

		if ( 'ok' === $lookup['status'] ) {
			return $this->register_unverified_member( $email );
		}

		$user_data = array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 24, true, true ),
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'display_name' => trim( "$first_name $last_name" ) ? trim( "$first_name $last_name" ) : $email,
		);

		$user_id = wp_insert_user( $user_data );

		if ( is_wp_error( $user_id ) ) {
			$this->logger->error(
				'Failed to create user in register_and_join',
				array(
					'email' => $email,
					'error' => $user_id->get_error_message(),
				)
			);
			return new WP_Error(
				'user_creation_failed',
				esc_html__( 'Failed to create account. Please try again.', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}

		if ( BirthdayService::is_enabled() && null !== $birthdate ) {
			$saved = $this->birthday_service->save_local( $user_id, $birthdate );
			if ( is_wp_error( $saved ) ) {
				$this->delete_new_user( $user_id );
				return $saved;
			}
		}

		try {
			$result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id, true );
			if ( 'unavailable' === $result['status'] ) {
				$this->delete_new_user( $user_id );
				return RestUtils::leat_unavailable_error();
			}

			$contact = $result['contact'] ?? null;

			if ( ! $contact || ! isset( $contact['uuid'] ) ) {
				$this->delete_new_user( $user_id );
				return new WP_Error(
					'contact_creation_failed',
					esc_html__( 'Failed to create loyalty contact. Please try again.', 'leat-crm' ),
					array( 'status' => 500 )
				);
			}

			$updated = $this->leat_contact_repository->update_with_user_attributes( $contact['uuid'], $user_id );
			if ( false === $updated ) {
				$this->logger->error(
					'Failed to sync user attributes in register_and_join',
					array(
						'user_id'      => $user_id,
						'contact_uuid' => $contact['uuid'],
					)
				);
			}

			wp_set_auth_cookie( $user_id, false );

			// wp_set_auth_cookie only sends Set-Cookie; bind current user so the
			// nonce below is scoped to the new user, not user_id=0.
			wp_set_current_user( $user_id );

			return new WP_REST_Response(
				array(
					'success'   => true,
					'firstName' => $first_name,
					'nonce'     => wp_create_nonce( 'wp_rest' ),
				),
				201
			);
		} catch ( \Exception $e ) {
			$this->delete_new_user( $user_id );
			$this->logger->error( 'Exception in register_and_join: ' . $e->getMessage() );
			return new WP_Error(
				'registration_failed',
				esc_html__( 'Registration failed. Please try again.', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Create the account for an address that already is a Leat contact, without signing anyone in.
	 *
	 * Nobody has shown the caller can read this mailbox, and the contact holds balances
	 * and personal data that belong to whoever does. So the caller gets no session, the
	 * account is marked so no hook links it to the contact, and nothing they typed except
	 * the address is stored or pushed onto it. WordPress mails the address a link to set
	 * a password; following it proves the mailbox, which lifts the marker and links the
	 * account (see ContactIdentityStore::on_password_reset()).
	 *
	 * The response tells the caller to check their mailbox, which also tells them the
	 * address is a contact. That is accepted: the sign-in modal already reveals whether an
	 * address has an account, and the alternative is signing a stranger in to the contact.
	 *
	 * @param string $email The address that is already a contact.
	 * @return WP_REST_Response|WP_Error
	 */
	private function register_unverified_member( string $email ) {
		$user_id = wp_insert_user(
			array(
				'user_login'   => $email,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 24, true, true ),
				'display_name' => $email,
				// Written before `user_register` fires, so the sign-up hooks already see it.
				'meta_input'   => ContactIdentityStore::unproven_meta( $email, true ),
			)
		);

		if ( is_wp_error( $user_id ) ) {
			$this->logger->error(
				'Failed to create user in register_and_join',
				array(
					'email' => $email,
					'error' => $user_id->get_error_message(),
				)
			);
			return new WP_Error(
				'user_creation_failed',
				esc_html__( 'Failed to create account. Please try again.', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}

		wp_new_user_notification( $user_id, null, 'user' );

		return new WP_REST_Response(
			array(
				'success' => true,
				'status'  => 'check_email',
			),
			202
		);
	}

	/**
	 * Count this signup attempt against the per-address and site-wide hourly budgets.
	 *
	 * Both counters are checked and bumped under one operation lock. Without it a
	 * burst of parallel requests would all read the same count, all pass, and all
	 * write the same incremented value. The windows are fixed to the clock hour: the
	 * hour is part of the key, so each hour starts from zero and a busy store is not
	 * locked out by steady legitimate traffic. A burst straddling the hour boundary
	 * can therefore use up to twice a limit.
	 *
	 * An address over its own limit does not spend the site budget. When the lock
	 * cannot be had after a few short retries the attempt is refused, because
	 * counting without it would reopen the race exactly when it is being exploited.
	 *
	 * @return bool False when the attempt is over a limit or the counters are busy.
	 */
	private function consume_signup_budget(): bool {
		$handle = $this->acquire_signup_lock();

		if ( null === $handle ) {
			return false;
		}

		try {
			$bucket = (int) floor( time() / HOUR_IN_SECONDS );
			$ip_key = 'leat_reg_' . $bucket . '_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$site   = 'leat_reg_site_' . $bucket;

			/**
			 * Filters how many signups one IP address may attempt per hour.
			 *
			 * @param int $limit Attempts per address per hour.
			 */
			$ip_limit = (int) apply_filters( 'leat_register_and_join_ip_limit', self::REGISTER_IP_LIMIT );

			/**
			 * Filters how many signups the whole site accepts per hour.
			 *
			 * This caps the fan-out of one visitor who rotates addresses. Raise it for a
			 * store that genuinely signs up more people than that in an hour.
			 *
			 * @param int $limit Signups per hour across all addresses.
			 */
			$site_limit = (int) apply_filters( 'leat_register_and_join_site_limit', self::REGISTER_SITE_LIMIT );

			$ip_count   = (int) get_transient( $ip_key );
			$site_count = (int) get_transient( $site );

			if ( $ip_count >= $ip_limit || $site_count >= $site_limit ) {
				return false;
			}

			set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );
			set_transient( $site, $site_count + 1, HOUR_IN_SECONDS );

			return true;
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Take the lock that serialises the signup counters.
	 *
	 * @return OperationLockHandle|null Null when the lock stayed busy.
	 */
	private function acquire_signup_lock(): ?OperationLockHandle {
		for ( $attempt = 0; $attempt < self::REGISTER_LOCK_ATTEMPTS; $attempt++ ) {
			$handle = $this->operation_lock->acquire( 'register-and-join-throttle' );
			if ( null !== $handle ) {
				return $handle;
			}

			if ( $attempt < self::REGISTER_LOCK_ATTEMPTS - 1 ) {
				/**
				 * Filters how long to wait between attempts at the signup counter lock.
				 *
				 * @param int $microseconds Wait between attempts. 0 disables waiting.
				 */
				$interval = (int) apply_filters( 'leat_register_and_join_lock_retry_interval', self::REGISTER_LOCK_RETRY_INTERVAL );
				if ( $interval > 0 ) {
					usleep( $interval );
				}
			}
		}

		return null;
	}

	/**
	 * Undo a signup by deleting the account this request just created.
	 *
	 * On multisite, wp_delete_user() only removes the user from the current
	 * subsite and leaves the network account behind, so the email stays taken
	 * and a retry is told the account already exists. The account was created
	 * earlier in this same request, so removing it from the network is safe.
	 *
	 * Neither delete function is loaded during REST requests, so each is
	 * loaded from wp-admin on demand.
	 *
	 * @param int $user_id ID of the user created by this request.
	 * @return void
	 */
	private function delete_new_user( int $user_id ): void {
		if ( is_multisite() ) {
			if ( ! function_exists( 'wpmu_delete_user' ) ) {
				require_once ABSPATH . 'wp-admin/includes/ms.php';
			}

			wpmu_delete_user( $user_id );
			return;
		}

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		wp_delete_user( $user_id );
	}
}
