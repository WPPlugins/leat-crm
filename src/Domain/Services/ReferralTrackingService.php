<?php

namespace Leat\Domain\Services;

use Leat\Utils\Logger;

/**
 * Service for tracking and managing referral codes.
 *
 * This service handles the tracking of referral codes from URL parameters
 * and stores them for later use when creating contacts.
 */
class ReferralTrackingService {

	/**
	 * Cookie name for storing referral code.
	 */
	const REFERRAL_COOKIE_NAME = 'leat_referral_code';

	/**
	 * Cookie expiration time in days.
	 */
	const COOKIE_EXPIRATION_DAYS = 30;

	/**
	 * Query parameter name for referral code.
	 */
	const REFERRAL_PARAM_NAME = 'ref';

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param Logger $logger Logger instance.
	 */
	public function __construct( Logger $logger ) {
		$this->logger = $logger;
	}

	/**
	 * Initialize the service and register hooks.
	 */
	public function init(): void {
		// Track referral codes on init (before headers are sent)
		add_action( 'init', [ $this, 'track_referral_code' ], 1 );

		// Clean up referral code after successful contact creation
		add_action( 'leat_contact_created', [ $this, 'clear_referral_code' ] );
	}

	/**
	 * Track referral code from URL parameter and store in cookie.
	 */
	public function track_referral_code(): void {
		// Check if we have a referral code in the URL
		if ( ! isset( $_GET[ self::REFERRAL_PARAM_NAME ] ) || empty( $_GET[ self::REFERRAL_PARAM_NAME ] ) ) {
			return;
		}

		$referral_code = sanitize_text_field( $_GET[ self::REFERRAL_PARAM_NAME ] );

		if ( empty( $referral_code ) ) {
			return;
		}

		// Store in cookie
		$this->set_referral_cookie( $referral_code );

		// Also store in session if available
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'leat_referral_code', $referral_code );
		}

		$this->logger->info(
			'Referral code tracked',
			[
				'referral_code' => $referral_code,
				'source'        => 'url_parameter',
			],
			true
		);
	}

	/**
	 * Get the stored referral code.
	 *
	 * @return string|null The referral code or null if not found.
	 */
	public function get_referral_code(): ?string {
		// Try session first (most recent)
		if ( function_exists( 'WC' ) && WC()->session ) {
			$session_code = WC()->session->get( 'leat_referral_code' );
			if ( ! empty( $session_code ) ) {
				return $session_code;
			}
		}

		// Try cookie
		if ( isset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) ) {
			return sanitize_text_field( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] );
		}

		return null;
	}

	/**
	 * Set referral code cookie.
	 *
	 * @param string $referral_code The referral code to store.
	 */
	private function set_referral_cookie( string $referral_code ): void {
		$expiration = time() + ( self::COOKIE_EXPIRATION_DAYS * DAY_IN_SECONDS );
		$secure     = is_ssl();

		setcookie(
			self::REFERRAL_COOKIE_NAME,
			$referral_code,
			$expiration,
			COOKIEPATH,
			COOKIE_DOMAIN,
			$secure,
			true // httponly
		);
	}

	/**
	 * Clear the stored referral code.
	 */
	public function clear_referral_code(): void {
		// Clear cookie
		if ( isset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) ) {
			setcookie(
				self::REFERRAL_COOKIE_NAME,
				'',
				time() - 3600,
				COOKIEPATH,
				COOKIE_DOMAIN
			);
		}

		// Clear session
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'leat_referral_code', null );
		}

		$this->logger->info( 'Referral code cleared', [], true );
	}

	/**
	 * Check if a referral code is currently stored.
	 *
	 * @return bool True if a referral code exists, false otherwise.
	 */
	public function has_referral_code(): bool {
		return ! empty( $this->get_referral_code() );
	}
}
