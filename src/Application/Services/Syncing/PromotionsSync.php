<?php
/**
 * Promotions sync service.
 *
 * @package Leat\Application\Services\Syncing
 */

namespace Leat\Application\Services\Syncing;

use Leat\Application\Services\Syncing\AbstractSync;
use Leat\Domain\Interfaces\LeatPromotionRepositoryInterface;
use Leat\Domain\Interfaces\WPPromotionRuleRepositoryInterface;
use Leat\Logger;

/**
 * Promotions sync service.
 *
 * @package Leat\Application\Services\Syncing
 */
class PromotionsSync extends AbstractSync {

	/**
	 * The promotion rules repository.
	 *
	 * @var WPPromotionRuleRepositoryInterface
	 */
	private WPPromotionRuleRepositoryInterface $repository;

	/**
	 * The Leat promotion repository.
	 *
	 * @var LeatPromotionRepositoryInterface
	 */
	private LeatPromotionRepositoryInterface $leat_repository;

	/**
	 * Batch size.
	 *
	 * @var int
	 */
	protected int $batch_size = 50;

	/**
	 * Constructor.
	 *
	 * @param Logger                             $logger The logger instance.
	 * @param WPPromotionRuleRepositoryInterface $repository The promotion rule repository instance.
	 * @param LeatPromotionRepositoryInterface   $leat_repository The Leat promotion repository instance.
	 */
	public function __construct(
		Logger $logger,
		WPPromotionRuleRepositoryInterface $repository,
		LeatPromotionRepositoryInterface $leat_repository
	) {
		parent::__construct( $logger );

		$this->repository      = $repository;
		$this->leat_repository = $leat_repository;
	}

	/**
	 * Initialize the sync.
	 */
	public function init(): void {
		add_action( 'leat_run_promotions_sync', array( $this, 'start_sync' ) );
	}

	/**
	 * Get the post type.
	 *
	 * @return string
	 */
	protected function get_post_type(): string {
		return 'leat_promotion_rule';
	}

	/**
	 * Get the action name.
	 *
	 * @return string
	 */
	protected function get_action_name(): string {
		return 'sync_promotions';
	}

	/**
	 * Get the UUID meta key.
	 *
	 * @return string
	 */
	protected function get_uuid_meta_key(): string {
		return '_leat_promotion_uuid';
	}

	/**
	 * Format the data.
	 *
	 * @param  array $item The promotion item data from the API.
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
		return $this->leat_repository->get_promotions();
	}

	/**
	 * Upsert the item.
	 *
	 * @param array    $data The data to upsert.
	 * @param int|null $existing_id The existing ID.
	 */
	protected function upsert_item( array $data, ?int $existing_id = null ): void {
		$this->repository->create_or_update( $data, $existing_id );
	}
}
