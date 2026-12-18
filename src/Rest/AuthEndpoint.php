<?php
/**
 * Auth endpoint for the Leat plugin.
 *
 * Provides REST routes used by the unified auth modal:
 * - POST /leat/v1/auth/check-email — lookup whether an email is a registered user.
 * - POST /leat/v1/auth/login        — sign in a returning user via wp_signon.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Logger;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Rest\Middleware;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * AuthEndpoint class.
 *
 * @since 4.3.0
 */
class AuthEndpoint {

	private const CHECK_EMAIL_LIMIT       = 60;
	private const LOGIN_PER_ACCOUNT_LIMIT = 10;
	private const LOGIN_PER_IP_LIMIT      = 30;
	private const WINDOW_SECONDS          = 3600;
	private const MAX_PASSWORD_LENGTH     = 4096;
	private const LOGIN_ACCOUNT_KEY       = 'leat_login_acct_';

	/**
	 * Leat logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Leat contact repository.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $leat_contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Logger                         $logger                  Logger.
	 * @param LeatContactRepositoryInterface $leat_contact_repository Contact repository.
	 */
	public function __construct(
		Logger $logger,
		LeatContactRepositoryInterface $leat_contact_repository
	) {
		$this->logger                  = $logger;
		$this->leat_contact_repository = $leat_contact_repository;
	}

	/**
	 * Hooks the REST routes and the password reset lockout clearing.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		// The lockout message tells the owner to reset their password, so a
		// completed reset (WordPress or WooCommerce) has to lift it.
		add_action( 'after_password_reset', array( $this, 'clear_account_lockout' ) );
		add_action( 'woocommerce_customer_reset_password', array( $this, 'clear_account_lockout' ) );
	}

	/**
	 * Lift the sign-in lockout of an account whose password was just reset.
	 *
	 * A reset needs the mailbox, which an attacker spending the failed-attempt
	 * budget does not have, so it is proof enough that the owner is back.
	 *
	 * @param \WP_User|mixed $user The user whose password was reset.
	 */
	public function clear_account_lockout( $user ): void {
		if ( ! is_object( $user ) || empty( $user->user_email ) ) {
			return;
		}

		delete_transient( $this->account_lockout_key( (string) $user->user_email ) );
	}

	/**
	 * Transient key holding the failed sign-in count of an account.
	 *
	 * @param string $email The account email, matched case-insensitively.
	 * @return string
	 */
	private function account_lockout_key( string $email ): string {
		return self::LOGIN_ACCOUNT_KEY . md5( strtolower( $email ) );
	}

	/**
	 * Registers the check-email and login routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			'leat/v1',
			'/auth/check-email',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'check_email' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'email' => array(
						'description'       => esc_html__( 'Email address', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
						'validate_callback' => function ( $param ) {
							return is_email( $param ); },
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/auth/login',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'login' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'email'    => array(
						'description'       => esc_html__( 'Email address', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
					),
					'password' => array(
						'description' => esc_html__( 'Password', 'leat-crm' ),
						'type'        => 'string',
						'required'    => true,
					),
				),
			)
		);
	}

	/**
	 * Tells the storefront whether an email already has an account.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function check_email( WP_REST_Request $request ) {
		$ip_hash   = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$transient = 'leat_check_' . $ip_hash;
		$attempts  = (int) get_transient( $transient );

		if ( $attempts >= self::CHECK_EMAIL_LIMIT ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Please slow down and try again in a moment.', 'leat-crm' ),
				array( 'status' => 429 )
			);
		}

		set_transient( $transient, $attempts + 1, self::WINDOW_SECONDS );

		$email = sanitize_email( (string) $request->get_param( 'email' ) );
		if ( empty( $email ) || ! is_email( $email ) ) {
			return new WP_Error(
				'invalid_email',
				esc_html__( 'Please enter a valid email address.', 'leat-crm' ),
				array( 'status' => 400 )
			);
		}

		return new WP_REST_Response(
			array( 'exists' => email_exists( $email ) !== false ),
			200
		);
	}

	/**
	 * Signs a customer in with an email and password.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function login( WP_REST_Request $request ) {
		$email = sanitize_email( (string) $request->get_param( 'email' ) );
		$pass  = (string) $request->get_param( 'password' );

		if ( empty( $email ) || ! is_email( $email ) || empty( $pass ) ) {
			return new WP_Error(
				'invalid_credentials',
				esc_html__( 'Email or password is incorrect.', 'leat-crm' ),
				array( 'status' => 401 )
			);
		}
		if ( strlen( $pass ) > self::MAX_PASSWORD_LENGTH ) {
			return new WP_Error(
				'invalid_credentials',
				esc_html__( 'Email or password is incorrect.', 'leat-crm' ),
				array( 'status' => 401 )
			);
		}

		$ip_hash  = md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$acct_key = $this->account_lockout_key( $email );
		$ip_key   = 'leat_login_ip_' . $ip_hash;

		if ( (int) get_transient( $acct_key ) >= self::LOGIN_PER_ACCOUNT_LIMIT ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Too many failed attempts on this account. Please try again in an hour or reset your password.', 'leat-crm' ),
				array(
					'status' => 429,
					'scope'  => 'account',
				)
			);
		}
		if ( (int) get_transient( $ip_key ) >= self::LOGIN_PER_IP_LIMIT ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Too many sign-in attempts. Please wait a minute and try again.', 'leat-crm' ),
				array(
					'status' => 429,
					'scope'  => 'ip',
				)
			);
		}

		$user = wp_signon(
			array(
				'user_login'    => $email,
				'user_password' => $pass,
				'remember'      => true,
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			set_transient( $acct_key, (int) get_transient( $acct_key ) + 1, self::WINDOW_SECONDS );
			set_transient( $ip_key, (int) get_transient( $ip_key ) + 1, self::WINDOW_SECONDS );

			return new WP_Error(
				'invalid_credentials',
				esc_html__( 'Email or password is incorrect.', 'leat-crm' ),
				array( 'status' => 401 )
			);
		}

		// Success: clear the per-account transient (per-IP stays — it bounds attacks across many accounts).
		delete_transient( $acct_key );

		// wp_signon sets cookies but does not update the current user for this request.
		// Bind it explicitly so wp_create_nonce() below keys to the new user, not user_id=0.
		wp_set_current_user( $user->ID );

		$contact     = $this->leat_contact_repository->get_by_wp_id( (string) $user->ID, false );
		$is_enrolled = is_array( $contact ) && ! empty( $contact['uuid'] );

		$first_name = (string) get_user_meta( $user->ID, 'first_name', true );
		$last_name  = (string) get_user_meta( $user->ID, 'last_name', true );

		return new WP_REST_Response(
			array(
				'success'    => true,
				'userId'     => (int) $user->ID,
				'isEnrolled' => $is_enrolled,
				'firstName'  => $first_name,
				'lastName'   => $last_name,
				'nonce'      => wp_create_nonce( 'wp_rest' ),
			),
			200
		);
	}
}
