<?php
/**
 * Referral tracking service.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Logger;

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
		// Track referral code immediately since we're already in the `init` hook.
		$this->track_referral_code();

		// Clean up referral code after successful contact creation.
		add_action( 'leat_contact_created', array( $this, 'clear_referral_code' ), 10, 2 );
	}

	/**
	 * Track referral code from URL parameter and store in cookie.
	 */
	public function track_referral_code(): void {
		// Check if we have a referral code in the URL.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Referral codes from URL don't require nonce.
		if ( ! isset( $_GET[ self::REFERRAL_PARAM_NAME ] ) || empty( $_GET[ self::REFERRAL_PARAM_NAME ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Referral codes from URL don't require nonce.
		$referral_code = sanitize_text_field( wp_unslash( $_GET[ self::REFERRAL_PARAM_NAME ] ) );

		if ( empty( $referral_code ) ) {
			return;
		}

		// Store in cookie.
		$this->set_referral_cookie( $referral_code );

		// Also store in session if available.
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'leat_referral_code', $referral_code );
		}

		// Anonymous visitors trigger this on every request, so it stays at debug level and
		// is never forced past the configured minimum level.
		$this->logger->debug(
			'Referral code tracked',
			array(
				'referral_code' => $referral_code,
				'source'        => 'url_parameter',
			)
		);
	}

	/**
	 * Get the stored referral code.
	 *
	 * @return string|null The referral code or null if not found.
	 */
	public function get_referral_code(): ?string {
		// Try session first (most recent).
		if ( function_exists( 'WC' ) && WC()->session ) {
			$session_code = WC()->session->get( 'leat_referral_code' );
			if ( ! empty( $session_code ) ) {
				return $session_code;
			}
		}

		// Try cookie.
		if ( isset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) ) {
			return sanitize_text_field( wp_unslash( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) );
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
			true // Httponly.
		);
	}

	/**
	 * Clear the stored referral code.
	 *
	 * @param mixed  $contact The contact that was just created, when hooked on leat_contact_created.
	 * @param string $origin  Why the contact was created. A contact made for a gift card
	 *                        recipient or for another plugin does not use the visitor's code,
	 *                        so it does not spend it either.
	 */
	public function clear_referral_code( $contact = null, string $origin = '' ): void {
		if ( in_array( $origin, LeatContactRepositoryInterface::ORIGINS_WITHOUT_JOINING, true ) ) {
			return;
		}

		// Clear cookie.
		if ( isset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] ) ) {
			// The expiring Set-Cookie only reaches the browser's next request; drop
			// it from this one too, or later contacts created in this request
			// still pick the code up.
			unset( $_COOKIE[ self::REFERRAL_COOKIE_NAME ] );

			setcookie(
				self::REFERRAL_COOKIE_NAME,
				'',
				time() - 3600,
				COOKIEPATH,
				COOKIE_DOMAIN
			);
		}

		// Clear session.
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'leat_referral_code', null );
		}

		$this->logger->info( 'Referral code cleared', array(), true );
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
