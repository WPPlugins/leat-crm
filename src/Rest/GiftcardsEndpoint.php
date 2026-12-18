<?php
/**
 * Giftcards endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\GiftcardLookupLimiter;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Settings;
use Leat\Utils\TranslatedText;
use WP_REST_Request;
use WP_Error;

/**
 * Provides endpoints for giftcard operations.
 *
 * Routes:
 * - POST /wp-json/leat/v1/giftcards/balance - Check a gift card's balance by its code
 * - POST /wp-json/leat/v1/giftcards - Legacy alias of the balance check (takes `couponCode`)
 *
 * Both routes are public and answer anyone holding a code, so they share one
 * per-IP lookup limit (GiftcardLookupLimiter, which the checkout lookups use too) and return only what the code holder needs to see: never
 * the card's UUID, code or program.
 *
 * @since 0.1.0
 *
 * @phpstan-import-type LeatGiftcard from LeatGiftcardRepositoryInterface
 * @phpstan-type GiftcardBalance array{
 *   status: 'active'|'expired'|'inactive',
 *   balance_cents: int,
 *   balance_formatted: string,
 *   expires_at: string|null,
 *   expires_at_formatted: string|null
 * }
 */
class GiftcardsEndpoint {

	/**
	 * Leat giftcard repository instance.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $leat_giftcard_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Initializes a new instance of the GiftcardsEndpoint class.
	 *
	 * @param Logger                          $logger The logger instance.
	 * @param LeatGiftcardRepositoryInterface $leat_giftcard_repository The Leat giftcard repository instance.
	 * @param Settings                        $settings The settings instance.
	 */
	public function __construct(
		Logger $logger,
		LeatGiftcardRepositoryInterface $leat_giftcard_repository,
		Settings $settings
	) {
		$this->logger                   = $logger;
		$this->leat_giftcard_repository = $leat_giftcard_repository;
		$this->settings                 = $settings;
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
		register_rest_route(
			'leat/v1',
			'/giftcards/balance',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'get_balance' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'code' => $this->code_arg(),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/giftcards',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'get_legacy_balance' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'couponCode' => $this->code_arg(),
				),
			)
		);
	}

	/**
	 * Check a gift card's balance.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return GiftcardBalance|WP_Error The balance, or an error.
	 */
	public function get_balance( WP_REST_Request $request ) {
		return $this->check_balance( (string) $request->get_param( 'code' ) );
	}

	/**
	 * Legacy route: check a gift card's balance by `couponCode`.
	 *
	 * Before 5.5.0 this returned the whole gift card, including its UUID, code
	 * and program; it now returns the same balance as /giftcards/balance.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return GiftcardBalance|WP_Error The balance, or an error.
	 */
	public function get_legacy_balance( WP_REST_Request $request ) {
		return $this->check_balance( (string) $request->get_param( 'couponCode' ) );
	}

	/**
	 * Look a gift card up by code and describe its balance.
	 *
	 * An unknown code and a failed lookup get the same answer, so a response
	 * never tells a guesser more than "not found".
	 *
	 * @param string $code The gift card code.
	 * @return GiftcardBalance|WP_Error The balance, or an error.
	 */
	private function check_balance( string $code ) {
		$code = trim( $code );

		if ( '' === $code ) {
			return new WP_Error( 'missing_giftcard_code', esc_html__( 'Enter a gift card code.', 'leat-crm' ), array( 'status' => 400 ) );
		}

		if ( ! $this->settings->has_api_key() ) {
			return new WP_Error(
				'giftcard_balance_unavailable',
				TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_check_error_message' ) ),
				array( 'status' => 503 )
			);
		}

		if ( ! GiftcardLookupLimiter::consume() ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Too many attempts. Please try again in a few minutes.', 'leat-crm' ),
				array( 'status' => 429 )
			);
		}

		try {
			$giftcard = $this->leat_giftcard_repository->find_by_hash( $code );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error checking gift card balance: ' . $th->getMessage() );
			$giftcard = null;
		}

		if ( ! $giftcard ) {
			return new WP_Error(
				'giftcard_not_found',
				TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_not_found_message' ) ),
				array( 'status' => 404 )
			);
		}

		return $this->format_balance( $giftcard );
	}

	/**
	 * Describe a gift card's balance for the person holding its code.
	 *
	 * @param array $giftcard The gift card.
	 * @return GiftcardBalance The balance.
	 *
	 * @phpstan-param LeatGiftcard $giftcard
	 */
	private function format_balance( array $giftcard ): array {
		$balance_cents = (int) $giftcard['amount'];
		$expires       = $giftcard['expiration_date'];

		if ( ! $giftcard['active'] ) {
			$status = 'inactive';
		} elseif ( $expires instanceof \DateTimeInterface && $expires->getTimestamp() < time() ) {
			$status = 'expired';
		} else {
			$status = 'active';
		}

		return array(
			'status'               => $status,
			'balance_cents'        => $balance_cents,
			'balance_formatted'    => html_entity_decode( wp_strip_all_tags( wc_price( $balance_cents / 100 ) ), ENT_QUOTES, 'UTF-8' ),
			'expires_at'           => $expires instanceof \DateTimeInterface ? $expires->format( DATE_ATOM ) : null,
			'expires_at_formatted' => $expires instanceof \DateTimeInterface ? wp_date( (string) get_option( 'date_format' ), $expires->getTimestamp() ) : null,
		);
	}

	/**
	 * Schema for a gift card code argument.
	 *
	 * @return array<string, mixed> The argument definition.
	 */
	private function code_arg(): array {
		return array(
			'description'       => esc_html__( 'The gift card code', 'leat-crm' ),
			'type'              => 'string',
			'required'          => true,
			'maxLength'         => GiftcardLookupLimiter::CODE_MAX_LENGTH,
			'sanitize_callback' => 'sanitize_text_field',
			// A custom validate_callback replaces the schema validator, so maxLength is checked here.
			'validate_callback' => function ( $param ) {
				if ( ! is_string( $param ) ) {
					return false;
				}

				$code = trim( $param );

				return '' !== $code && strlen( $code ) <= GiftcardLookupLimiter::CODE_MAX_LENGTH;
			},
		);
	}
}
