<?php
/**
 * Rewards sync service.
 *
 * @package Leat\Application\Services\Syncing
 */

namespace Leat\Application\Services\Syncing;

use Leat\Application\Services\Syncing\AbstractSync;
use Leat\Domain\Interfaces\WPSpendRuleRepositoryInterface;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Infrastructure\Repositories\LeatRewardRepository;
use Leat\Logger;

/**
 * Syncs Leat Rewards with the Spend Rules custom post type.
 */
class RewardsSync extends AbstractSync {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	protected Logger $logger;

	/**
	 * The spend rules repository.
	 *
	 * @var WPSpendRuleRepositoryInterface
	 */
	private WPSpendRuleRepositoryInterface $repository;

	/**
	 * The Leat reward repository.
	 *
	 * @var LeatRewardRepositoryInterface
	 */
	private LeatRewardRepositoryInterface $leat_repository;

	/**
	 * Batch size.
	 *
	 * @var int
	 */
	protected int $batch_size = 50;

	/**
	 * Constructor.
	 *
	 * @param Logger                         $logger The logger instance.
	 * @param WPSpendRuleRepositoryInterface $repository The spend rules repository instance.
	 * @param LeatRewardRepositoryInterface  $leat_repository The Leat reward repository instance.
	 */
	public function __construct(
		Logger $logger,
		WPSpendRuleRepositoryInterface $repository,
		LeatRewardRepositoryInterface $leat_repository
	) {
		parent::__construct( $logger );

		$this->logger          = $logger;
		$this->repository      = $repository;
		$this->leat_repository = $leat_repository;
	}

	/**
	 * Initialize the sync.
	 */
	public function init(): void {
		add_action( 'leat_run_spend_rules_sync', array( $this, 'run_scheduled_sync' ) );
		add_action( 'leat_webhook_reward_updated', array( $this, 'schedule_webhook_sync' ), 10, 0 );
	}

	/**
	 * Run a fresh scheduled spend-rules reconciliation.
	 */
	public function run_scheduled_sync(): void {
		LeatRewardRepository::invalidate_cache();

		try {
			$this->start_sync();
		} catch ( \Throwable $throwable ) {
			$this->logger->error( 'Failed to run scheduled spend rules sync: ' . $throwable->getMessage() );
		}
	}

	/**
	 * Schedule a fresh spend-rules reconciliation after a reward webhook.
	 */
	public function schedule_webhook_sync(): void {
		LeatRewardRepository::invalidate_cache();

		if ( wp_next_scheduled( 'leat_run_spend_rules_sync' ) ) {
			return;
		}

		if ( ! wp_schedule_single_event( time(), 'leat_run_spend_rules_sync' ) ) {
			$this->logger->error( 'Failed to schedule spend rules sync after reward webhook' );
		}
	}

	/**
	 * Get the post type.
	 *
	 * @return string
	 */
	protected function get_post_type(): string {
		return 'leat_spend_rule';
	}

	/**
	 * Get the action name.
	 *
	 * @return string
	 */
	protected function get_action_name(): string {
		return 'sync_spend_rules';
	}

	/**
	 * Get the UUID meta key.
	 *
	 * @return string
	 */
	protected function get_uuid_meta_key(): string {
		return '_leat_reward_uuid';
	}

	/**
	 * Format the data.
	 *
	 * @param array $item The item.
	 * @return array
	 */
	protected function format_data( array $item ): array {
		return $item;
	}

	/**
	 * Get the items.
	 *
	 * @return array
	 */
	protected function get_items(): array {
		return $this->leat_repository->get_rewards();
	}

	/**
	 * Upsert the item.
	 *
	 * @param array    $data The data to upsert.
	 * @param int|null $existing_id The existing ID.
	 */
	protected function upsert_item( array $data, ?int $existing_id = null ): void {
		$this->repository->create_or_update_from_reward( $data, $existing_id );
	}
}
