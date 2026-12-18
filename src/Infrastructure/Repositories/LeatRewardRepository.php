<?php
/**
 * Repository
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Api\ApiException;
use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Formatters\RewardFormatter;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Class LeatRewardRepository
 *
 * Leat-specific implementation for reward data access.
 *
 * Return shapes are the formatter-output aliases declared on
 * LeatRewardRepositoryInterface; raw-API input shapes are declared on
 * RewardFormatter.
 *
 * @package Leat\Infrastructure\Repositories
 *
 * @phpstan-import-type LeatReward from LeatRewardRepositoryInterface
 * @phpstan-import-type LeatRewardRaw from RewardFormatter
 */
class LeatRewardRepository implements LeatRewardRepositoryInterface {
	use LogsExceptions;

	/**
	 * Leat error code for a reward reception that cannot be reversed again.
	 */
	private const ALREADY_REVERSED_CODE = 80210;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Reward formatter instance.
	 *
	 * @var RewardFormatter
	 */
	private RewardFormatter $formatter;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger          $logger The logger instance.
	 * @param RewardFormatter $formatter The reward formatter instance.
	 * @param Client          $client API client.
	 */
	public function __construct( Logger $logger, RewardFormatter $formatter, Client $client ) {
		$this->logger    = $logger;
		$this->formatter = $formatter;
		$this->client    = $client;
	}

	/**
	 * Get all rewards.
	 *
	 * Results are cached in a 5-minute transient.
	 *
	 * @return list<LeatReward> The formatted rewards (RewardFormatter output).
	 * @throws \Exception If rewards cannot be fetched from Leat.
	 */
	public function get_rewards(): array {
		$cached = get_transient( 'leat_reward_list' );
		if ( false !== $cached ) {
			return $cached;
		}

		try {
			/** The raw API reward list. @var list<LeatRewardRaw> $results */
			$results = $this->client->get( '/api/v3/oauth/clients/rewards' )->get_list_data();

			$rewards = array();

			foreach ( $results as $result ) {
				$rewards[] = $this->formatter->format( $result );
			}

			set_transient( 'leat_reward_list', $rewards, 5 * MINUTE_IN_SECONDS );
			return $rewards;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Error getting rewards' );

			throw $e;
		}
	}

	/**
	 * Option holding the reward cache generation; bumping it retires every cached
	 * per-contact reward list at once.
	 */
	public const CACHE_GENERATION_OPTION = 'leat_reward_cache_generation';

	/**
	 * How long a contact's reward list is reused.
	 */
	private const CONTACT_REWARDS_TTL = 300; // Five minutes.

	/**
	 * Drop the cached reward lists (all rewards and every contact's list).
	 *
	 * Called when Leat reports a reward change (`reward_updated` webhook) and before a
	 * scheduled rewards sync.
	 *
	 * @return void
	 */
	public static function invalidate_cache(): void {
		delete_transient( 'leat_reward_list' );
		update_option( self::CACHE_GENERATION_OPTION, (int) get_option( self::CACHE_GENERATION_OPTION, 0 ) + 1, false );
	}

	/**
	 * Transient key for a contact's reward list, scoped to the connected shop and the
	 * current cache generation.
	 *
	 * @param string $contact_uuid The UUID of the contact.
	 * @return string
	 */
	public static function contact_rewards_cache_key( string $contact_uuid ): string {
		$shop_uuid  = (string) get_option( 'leat_shop_uuid', '' );
		$generation = (int) get_option( self::CACHE_GENERATION_OPTION, 0 );

		return 'leat_contact_rewards_' . md5( $shop_uuid . '|' . $contact_uuid . '|' . $generation );
	}

	/**
	 * Get rewards for a contact.
	 *
	 * Storefront reads (the spend-rules list behind the blocks and the Pulse widget)
	 * reuse a successful answer for five minutes, per shop and contact. A claim gate
	 * passes `$fresh` to always check the live list. Failures are never cached.
	 *
	 * @param string $contact_uuid The UUID of the contact.
	 * @param bool   $fresh        Skip the cache.
	 * @return list<LeatReward> The formatted rewards (RewardFormatter output),
	 *   or an empty list on failure.
	 */
	public function get_rewards_for_contact( string $contact_uuid, bool $fresh = false ): array {
		$cache_key = self::contact_rewards_cache_key( $contact_uuid );

		if ( ! $fresh ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		try {
			/** The raw API reward list. @var list<LeatRewardRaw>|null $results */
			$results = $this->client->get(
				'/api/v3/oauth/clients/rewards',
				array( 'contact_uuid' => $contact_uuid )
			)->get_data();

			if ( ! $results ) {
				return array();
			}

			$rewards = array();

			foreach ( $results as $reward ) {
				$rewards[] = $this->formatter->format( $reward );
			}

			set_transient( $cache_key, $rewards, self::CONTACT_REWARDS_TTL );

			return $rewards;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, "Error getting rewards for contact {$contact_uuid}" );

			return array();
		}
	}

	/**
	 * Create a reward reception.
	 *
	 * @param string $contact_uuid The UUID of the contact.
	 * @param string $reward_uuid The UUID of the reward.
	 * @return array<string, mixed>|false The API response payload, or false on
	 *   failure (including a non-array payload). Array payloads are returned
	 *   as-is; response shape never live-verified, so it is intentionally
	 *   left loose.
	 * @throws \Exception If the shop UUID is not set.
	 */
	public function create_reward_reception( string $contact_uuid, string $reward_uuid ) {
		$shop_uuid = get_option( 'leat_shop_uuid', null );

		if ( ! $shop_uuid ) {
			throw new \Exception( 'Shop UUID not set. Unable to create Reward Reception.' );
		}

		try {
			$reception = $this->client->post(
				'/api/v3/oauth/clients/reward-receptions',
				array(
					'contact_uuid' => $contact_uuid,
					'reward_uuid'  => $reward_uuid,
					'shop_uuid'    => $shop_uuid,
				)
			);

			$data = $reception->get_array_data();

			if ( null !== $data ) {
				return $data;
			}

			return false;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Create Reward Reception Error' );

			return false;
		}
	}

	/**
	 * Reverse a reward reception.
	 *
	 * Leat books the reversal as a new credit reception for the credits the
	 * reward cost, so the contact gets them back. Leat refuses to reverse a
	 * reception twice (80210), so that answer means the credits were already
	 * returned and counts as a reversal.
	 *
	 * @param string $reward_reception_uuid The UUID of the reward reception to reverse.
	 * @return bool Whether the reception is reversed.
	 */
	public function reverse_reward_reception( string $reward_reception_uuid ): bool {
		try {
			$this->client->post(
				'/api/v3/oauth/clients/reward-receptions/' . rawurlencode( $reward_reception_uuid ) . '/reverse'
			);

			return true;
		} catch ( ApiException $e ) {
			if ( self::ALREADY_REVERSED_CODE === $e->get_leat_code() ) {
				$this->logger->warning(
					"Reward reception {$reward_reception_uuid} was already reversed; its credits were returned before.",
					$this->exception_context( $e, array( 'reward_reception_uuid' => $reward_reception_uuid ) )
				);

				return true;
			}

			$this->log_exception( $e, "Reverse Reward Reception Error for {$reward_reception_uuid}" );

			return false;
		} catch ( \Throwable $e ) {
			$this->log_exception( $e, "Reverse Reward Reception Error for {$reward_reception_uuid}" );

			return false;
		}
	}

	/**
	 * Reverse a reward reception and classify the answer.
	 *
	 * @param string   $reward_reception_uuid The UUID of the reward reception to reverse.
	 * @param int|null $timeout               Request timeout in seconds; null keeps the client's default.
	 *                                        The staff refund passes a longer one.
	 * @return LoyaltyMutationOutcome
	 */
	public function reverse_reward_reception_with_outcome( string $reward_reception_uuid, ?int $timeout = null ): LoyaltyMutationOutcome {
		try {
			$response = $this->client->post(
				'/api/v3/oauth/clients/reward-receptions/' . rawurlencode( $reward_reception_uuid ) . '/reverse',
				array(),
				null === $timeout ? array() : array( 'timeout' => $timeout )
			);

			return LoyaltyMutationOutcome::confirmed( $response->get_array_data() ?? array() );
		} catch ( ApiException $e ) {
			if ( self::ALREADY_REVERSED_CODE === $e->get_leat_code() ) {
				$this->logger->warning(
					"Reward reception {$reward_reception_uuid} was already reversed; its credits were returned before.",
					$this->exception_context( $e, array( 'reward_reception_uuid' => $reward_reception_uuid ) )
				);

				return LoyaltyMutationOutcome::confirmed( array( 'already_reversed' => true ) );
			}

			$this->log_exception( $e, "Reverse Reward Reception Error for {$reward_reception_uuid}" );

			return $e->was_rejected()
				? LoyaltyMutationOutcome::rejected( $e->getMessage() )
				: LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
		} catch ( \Throwable $e ) {
			$this->log_exception( $e, "Reverse Reward Reception Error for {$reward_reception_uuid}" );

			return LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
		}
	}
}
