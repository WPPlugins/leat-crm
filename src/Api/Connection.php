<?php

namespace Leat\Api;

use Piggy\Api\RegisterClient;
use Piggy\Api\ApiClient;
use Piggy\Api\Models\Loyalty\Rewards\Reward;
use Piggy\Api\Models\Shops\Shop;
use Piggy\Api\Models\Loyalty\Receptions\CreditReception;
use Piggy\Api\Models\Loyalty\Receptions\RewardReception;
use Piggy\Api\Exceptions\PiggyRequestException;
use Leat\Utils\Logger;
use Piggy\Api\Models\Giftcards\Giftcard;
use Piggy\Api\Models\Giftcards\GiftcardProgram;
use Piggy\Api\Models\Giftcards\GiftcardTransaction;
use Piggy\Api\Models\Vouchers\Promotion;
use Piggy\Api\Models\Vouchers\Voucher;

class Connection {


	/**
	 * Register Client instance.
	 *
	 * @var RegisterClient
	 */
	protected $client;


	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	protected $logger;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$api_key = $this->get_api_key();

		if ( $api_key ) {
			$this->client = new RegisterClient( $api_key );
		} else {
			$this->client = null;
		}

		$this->logger = new Logger();
	}


	/**
	 * Log API errors.
	 *
	 * @param \Exception $e       The exception to log.
	 * @param string     $context Additional context for the error.
	 */
	private function log_exception( \Exception $e, string $context = '' ) {
		if ( $e instanceof PiggyRequestException ) {
			$error_bag = $e->getErrorBag();
			$this->logger->error(
				'API Error Details: ' .
				wp_json_encode(
					[
						'message'     => $e->getMessage(),
						'code'        => $e->getCode(),
						'error_bag'   => $error_bag ? wp_json_encode( $error_bag->all() ) : null,
						'first_error' => $error_bag ? wp_json_encode( $error_bag->first() ) : null,
						'context'     => $context,
					],
					JSON_PRETTY_PRINT,
				),
			);
		} else {
			$this->logger->error(
				$context . ': ' .
				wp_json_encode(
					[
						'error' => $e->getMessage(),
						'trace' => defined( 'WP_DEBUG' ) && WP_DEBUG ? $e->getTraceAsString() : null,
					]
				),
			);
		}
	}

	/**
	 * Get the Leat API key.
	 *
	 * @return string|null The Leat API key.
	 */
	public function get_api_key() {
		$api_key = get_option( 'leat_api_key', null );

		if ( ! $api_key ) {
			$api_key = get_option( 'piggy_api_key', null );
		}

		return $api_key;
	}

	public function has_api_key() {
		$api_key = $this->get_api_key();

		return null !== $api_key && '' !== $api_key;
	}

	/**
	 * Get the  Register Client instance.
	 *
	 * @return null|true
	 */
	public function init_client() {
		$api_key = $this->get_api_key();

		if ( $api_key && strlen( $api_key ) === 53 ) {
			ApiClient::configure( $api_key, 'https://api.piggy.eu' );
			ApiClient::setPartnerId( 'P01-267-loyal_minds' );

			$this->client = true;
			return $this->client;
		} else {
			$this->client = null;
			return $this->client;
		}
	}

	/**
	 * Get the Shops response.
	 *
	 * @param Shop $shop The shop object.
	 *
	 * @return array
	 */
	private function format_shop( Shop $shop ) {
		return [
			'uuid' => $shop->getUuid(),
			'name' => $shop->getName(),
		];
	}

	/**
	 * Get the shops.
	 *
	 * @return array|null
	 */
	public function get_shops() {
		$client = $this->init_client();

		if ( ! $client ) {
			return null;
		}

		try {
			$results = Shop::list();

			if ( ! $results ) {
				return null;
			}

			$shops = [];

			foreach ( $results as $shop ) {
				$shops[] = $this->format_shop( $shop );
			}

			return $shops;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Get Shops Error' );

			// Check for both PiggyRequestException and GuzzleHttp RequestException
			if ( ( $th instanceof PiggyRequestException && $th->getCode() === 401 )
				|| ( $th instanceof \GuzzleHttp\Exception\RequestException && $th->getResponse() && $th->getResponse()->getStatusCode() === 401 )
			) {
				return [
					'error'   => true,
					'code'    => 'invalid_api_key',
					'message' => __( 'The API key is invalid or has expired.', 'leat-crm' ),
				];
			}

			return [
				'error'   => true,
				'code'    => 'unknown_error',
				'message' => __( 'An unexpected error occurred while fetching shops.', 'leat-crm' ),
			];
		}
	}

	/**
	 * Get the shop.
	 *
	 * @param string $id The shop ID.
	 *
	 * @return array|null
	 */
	public function get_shop( string $id ) {
		$client = $this->init_client();

		if ( ! $client ) {
			return null;
		}

		try {
			$shop = Shop::get( $id );

			if ( ! $shop ) {
				return null;
			}

			return $this->format_shop( $shop );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Get Shop Error' );
			return null;
		}
	}

	/**
	 * Get the Rewards response.
	 *
	 * @param Reward $reward The reward object.
	 *
	 * @return array
	 */
	public function format_reward( Reward $reward ) {
		$media_obj = $reward->getMedia();
		$media     = $media_obj ? [
			'type'  => $media_obj->getType(),
			'value' => $media_obj->getValue(),
		] : null;

		return [
			'uuid'             => $reward->getUuid(),
			'title'            => $reward->getTitle(),
			'required_credits' => $reward->getRequiredCredits(),
			'type'             => $reward->getRewardType(),
			'active'           => $reward->isActive(),
			'attributes'       => $reward->getAttributes(),
			'media'            => $media,
		];
	}

	/**
	 * Format the promotion.
	 *
	 * @param Promotion $promotion The promotion object.
	 *
	 * @return array
	 */
	public function format_promotion( Promotion $promotion ) {
		// TODO: Missing getMedia() in SDK.
		// $media_obj = $promotion->getMedia();
		// $media     = $media_obj ? [
		// 'type'  => $media_obj->getType(),
		// 'value' => $media_obj->getValue(),
		// ] : null;

		return [
			'uuid'                    => $promotion->getUuid(),
			'title'                   => $promotion->getName(),
			'type'                    => $promotion->getType(),
			'redemptions_per_voucher' => $promotion->getRedemptionsPerVoucher(),
			'voucher_limit'           => $promotion->getVoucherLimit(),
			'limit_per_contact'       => $promotion->getLimitPerContact(),
			'expiration_duration'     => $promotion->getExpirationDuration(),
			'attributes'              => $promotion->getAttributes(),
		];
	}

	/**
	 * Format the voucher.
	 *
	 * @param Voucher $voucher The voucher object.
	 *
	 * @return array{
	 *   uuid: string,
	 *   code: string,
	 *   status: string,
	 *   contact_uuid: string,
	 *   name: string,
	 *   description: string,
	 *   expiration_date: string,
	 *   activation_date: string,
	 *   redeemed_at: null|\DateTime,
	 *   is_redeemed: boolean,
	 *   promotion: array{uuid: string, name: string},
	 *   custom_attributes: array
	 * }
	 */
	public function format_voucher( Voucher $voucher ): array {
		return [
			'uuid'              => $voucher->getUuid(),
			'code'              => $voucher->getCode(),
			'status'            => $voucher->getStatus(),
			'contact_uuid'      => $voucher->getContact()?->getUuid(),
			'name'              => $voucher->getName(),
			'description'       => $voucher->getDescription(),
			'expiration_date'   => $voucher->getExpirationDate(),
			'activation_date'   => $voucher->getActivationDate(),
			'redeemed_at'       => $voucher->getRedeemedAt(),
			'is_redeemed'       => $voucher->isRedeemed(),
			'promotion'         => [
				'uuid' => $voucher->getPromotion()?->getUuid(),
				'name' => $voucher->getPromotion()?->getName(),
			],
			'custom_attributes' => $voucher->getAttributes(),
		];
	}

	/**
	 * Get the rewards.
	 *
	 * @return array|null
	 */
	public function get_rewards() {
		$client = $this->init_client();

		if ( ! $client ) {
			return null;
		}

		try {
			$results = Reward::list();

			if ( ! $results ) {
				return null;
			}

			$rewards = [];

			foreach ( $results as $reward ) {
				$rewards[] = $this->format_reward( $reward );
			}

			return $rewards;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Get Rewards Error' );
			return null;
		}
	}

	/**
	 * Get the rewards for contact
	 *
	 * @param string $contact_uuid The contact UUID.
	 *
	 * @return array|null
	 */
	public function get_rewards_for_contact( string $contact_uuid ) {
		$client = $this->init_client();

		if ( ! $client ) {
			return null;
		}

		try {
			$results = Reward::list(
				[
					'contact_uuid' => $contact_uuid,
				]
			);

			if ( ! $results ) {
				return null;
			}

			$rewards = [];

			foreach ( $results as $reward ) {
				$rewards[] = $this->format_reward( $reward );
			}

			return $rewards;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Get Rewards Error' );
			return null;
		}
	}

	public function get_promotions() {
		$client = $this->init_client();

		if ( ! $client ) {
			return null;
		}

		try {
			$results = Promotion::list();

			$promotions = array();

			foreach ( $results as $promotion ) {
				$promotions[] = $this->format_promotion( $promotion );
			}

			return $promotions;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Get Promotions Error' );
			return null;
		}
	}

	public function apply_credits( string $contact_uuid, ?int $credits = null, ?float $unit_value = null, ?string $unit_name = null ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return false;
		}

		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			return false;
		}

		$params = [
			'shop_uuid'    => $shop_uuid,
			'contact_uuid' => $contact_uuid,
		];

		if ( null !== $credits ) {
			$params['credits'] = $credits;
		}

		if ( null !== $unit_value ) {
			$params['unit_value'] = $unit_value;
		}

		if ( null !== $unit_name ) {
			$params['unit_name'] = $unit_name;
		}

		// Ensure that either credits or unit_value is set.
		if ( ! isset( $params['credits'] ) && ! isset( $params['unit_value'] ) ) {
			return false;
		}

		try {
			$reception = CreditReception::create( $params );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Apply Credits Error' );
			return false;
		}

		return $reception ?: false;
	}

	public function create_reward_reception( $contact_uuid, $reward_uuid ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return false;
		}

		$shop_uuid = get_option( 'leat_shop_uuid', null );

		if ( ! $shop_uuid ) {
			$this->logger->error( 'Shop UUID not set. Unable to create Reward Reception.' );

			return;
		}

		try {
			$reception = RewardReception::create(
				[
					'contact_uuid' => $contact_uuid,
					'reward_uuid'  => $reward_uuid,
					'shop_uuid'    => $shop_uuid,
				]
			);

			return $reception ?: false;
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Create Reward Reception Error' );
			return false;
		}
	}

	public function refund_credits_full( $credit_reception_uuid ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return false;
		}

		try {
			$refund_result = CreditReception::reverse( $credit_reception_uuid );

			if ( ! $refund_result ) {
				$this->logger->error( "Failed to process full refund for credit reception: $credit_reception_uuid" );
				return false;
			}

			return $refund_result;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Error Processing Full Refund' );
			return false;
		}
	}

	public function refund_credits_partial( $credit_reception_uuid, $refund_percentage, $original_credits ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return false;
		}

		try {
			$credits_to_refund = round( $original_credits * $refund_percentage );

			$refund_result = CreditReception::create(
				[
					'credits' => -$credits_to_refund,
				]
			);

			if ( ! $refund_result ) {
				$this->logger->error( "Failed to process partial refund for credit reception: $credit_reception_uuid" );
				return false;
			}

			return $refund_result;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Error Processing Partial Refund' );
			return false;
		}
	}

	/**
	 * List all gift card programs.
	 *
	 * @return array|null
	 * @throws \Exception If the client is not initialized.
	 */
	public function list_giftcard_programs() {
		$client = $this->init_client();
		if ( ! $client ) {
			return null;
		}

		try {
			$response = GiftcardProgram::list();

			$programs = [];

			foreach ( $response as $program ) {
				$programs[] = $this->format_giftcard_program( $program );
			}

			return $programs;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'List Giftcard Programs Error' );

			throw $e;
		}
	}

	private function format_giftcard_program( GiftcardProgram $program ): array {
		return [
			'uuid'                => $program->getUuid(),
			'name'                => $program->getName(),
			'active'              => $program->isActive(),
			'max_amount_in_cents' => $program->getMaxAmountInCents(),
			'calculator_flow'     => $program->getCalculatorFlow(),
			'expiration_days'     => $program->getExpirationDays(),
		];
	}

	public function create_giftcard( $giftcard_program_uuid ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return null;
		}

		try {
			$response = Giftcard::create(
				[
					'type'                  => 1,
					'giftcard_program_uuid' => $giftcard_program_uuid,
				]
			);

			return $this->format_giftcard( $response );
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Create Giftcard Error' );
			throw $e;
		}
	}

	public function create_giftcard_transaction( $giftcard_uuid, $amount_in_cents ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return null;
		}

		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			return false;
		}

		$response = GiftcardTransaction::create(
			[
				'shop_uuid'       => $shop_uuid,
				'giftcard_uuid'   => $giftcard_uuid,
				'amount_in_cents' => $amount_in_cents,
				'type'            => 1,
			]
		);

		return $this->format_giftcard_transaction( $response );
	}

	private function format_giftcard( Giftcard $giftcard ) {
		return [
			'id'   => $giftcard->getId(),
			'uuid' => $giftcard->getUuid(),
			'hash' => $giftcard->getHash(),
		];
	}

	private function format_giftcard_transaction( GiftcardTransaction $giftcard_transaction ) {
		return [
			'id'              => $giftcard_transaction->getId(),
			'uuid'            => $giftcard_transaction->getUuid(),
			'amount_in_cents' => $giftcard_transaction->getAmountInCents(),
		];
	}

	/**
	 * Send a gift card email.
	 *
	 * @param string      $giftcard_uuid The gift card UUID.
	 * @param string      $contact_uuid  The contact UUID.
	 * @param string|null $message       The message to include with the gift card.
	 *
	 * @return bool|array The response from the API or false on failure.
	 */
	public function send_giftcard_email( $giftcard_uuid, $contact_uuid, $message = null ) {
		$client = $this->init_client();

		if ( ! $client ) {
			return false;
		}

		try {
			$merge_tags = [];

			if ( $message ) {
				$merge_tags['custom.message'] = $message;
			}

			$payload = [
				'contact_uuid' => $contact_uuid,
			];

			if ( ! empty( $merge_tags ) ) {
				// Ensure merge tags are prefixed with 'custom.'.
				$formatted_tags = [];

				foreach ( $merge_tags as $key => $value ) {
					$key                    = strpos( $key, 'custom.' ) === 0 ? $key : 'custom.' . $key;
					$formatted_tags[ $key ] = $value;
				}

				$payload['merge_tags'] = $formatted_tags;
			}

			// TODO: this endpoint is not in the SDK yet.
			$response = ApiClient::post( "/api/v3/oauth/clients/giftcards/{$giftcard_uuid}/send-by-email", $payload );

			$this->logger->info(
				'Giftcard email sent successfully',
				[
					'giftcard_uuid' => $giftcard_uuid,
					'contact_uuid'  => $contact_uuid,
					'response'      => $response,
				]
			);

			return $response;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Send Giftcard Email Error' );
			return false;
		}
	}

	/**
	 * Reverse a giftcard transaction (full refund)
	 *
	 * @param  string $transaction_uuid UUID of the transaction to reverse.
	 * @return array|false The reversed transaction data or false on failure.
	 */
	public function reverse_giftcard_transaction( $transaction_uuid ) {
		$client = $this->init_client();
		if ( ! $client ) {
			return false;
		}

		try {
			$response = GiftcardTransaction::reverse( $transaction_uuid );

			return $this->format_giftcard_transaction( $response );
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Reverse Giftcard Transaction Error' );
			return false;
		}
	}

	/**
	 * Create a partial refund transaction for a giftcard
	 *
	 * @param  string $giftcard_uuid   UUID of the giftcard.
	 * @param  int    $amount_in_cents Amount to refund in cents (should be negative).
	 * @return array|false The transaction data or false on failure
	 */
	public function create_giftcard_refund_transaction( $giftcard_uuid, $amount_in_cents ) {
		if ( $amount_in_cents >= 0 ) {
			// Ensure amount is negative for refunds.
			$amount_in_cents = -$amount_in_cents;
		}

		try {
			return $this->create_giftcard_transaction( $giftcard_uuid, $amount_in_cents );
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Create Giftcard Refund Transaction Error' );
			return false;
		}
	}

	/**
	 * Get items for sync
	 *
	 * @param  string $action_name The action name.
	 * @return array|false The items or false on failure.
	 * @throws \Exception If the action name is invalid.
	 */
	public function get_items_for_sync( $action_name ) {
		switch ( $action_name ) {
			case 'sync_promotions':
				return $this->get_promotions();
			case 'sync_spend_rules':
				return $this->get_rewards();
			default:
				throw new \Exception( "Invalid action name: {$action_name}" );
		}
	}
}
