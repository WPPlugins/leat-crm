<?php
/**
 * Abstract class for syncing data from Leat to WordPress.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services\Syncing;

use Leat\Logger;

/**
 * Abstract class for syncing data from Leat to WordPress.
 * This is a simple sync for items that are not related to each other and don't have
 * complex relationships or dependencies. Best suited for straightforward, independent
 * data structures where items can be processed individually.
 */
abstract class AbstractSync {

	/**
	 * The logger instance.
	 *
	 * @var Logger
	 */
	protected Logger $logger;

	/**
	 * The prefix for the sync.
	 *
	 * @var string
	 */
	protected string $prefix = 'leat';

	/**
	 * The batch size for the sync.
	 *
	 * @var int
	 */
	protected int $batch_size = 20;

	/**
	 * The stats of the sync.
	 *
	 * @var array
	 */
	protected array $stats = array(
		'total_items'     => 0,
		'items_processed' => 0,
		'items_updated'   => 0,
		'items_created'   => 0,
		'items_deleted'   => 0,
		'is_processing'   => false,
		'last_sync'       => null,
	);

	/**
	 * Constructor.
	 *
	 * @param Logger $logger The Logger instance.
	 */
	public function __construct( Logger $logger ) {
		$this->logger = $logger;
	}

	/**
	 * Initialize the sync. Also add any hooks here.
	 *
	 * @return void
	 */
	abstract public function init(): void;

	/**
	 * Get the post type for this sync.
	 *
	 * @return string
	 */
	abstract protected function get_post_type(): string;

	/**
	 * Get the action name for this sync.
	 *
	 * @return string
	 */
	abstract protected function get_action_name(): string;

	/**
	 * Format the data from API for storage.
	 *
	 * @param  array $item The item data from the API.
	 * @return array
	 */
	abstract protected function format_data( array $item ): array;

	/**
	 * Get the UUID meta key.
	 *
	 * @return string
	 */
	abstract protected function get_uuid_meta_key(): string;

	/**
	 * Create or update an item.
	 *
	 * @param  array    $data        The item data to upsert.
	 * @param  int|null $existing_id The existing post ID, or null if creating.
	 * @return void
	 */
	abstract protected function upsert_item( array $data, ?int $existing_id = null ): void;

	/**
	 * Get information about the current sync process
	 *
	 * @return array{
	 *     is_processing: bool,
	 *     total_items: int,
	 *     items_processed: int,
	 *     items_updated: int,
	 *     items_created: int,
	 *     items_deleted: int,
	 *     last_sync: ?array
	 * }
	 */
	public function get_sync_status(): array {
		return array(
			'type'            => 'sync',
			'is_processing'   => $this->stats['is_processing'],
			'total_items'     => $this->stats['total_items'],
			'items_processed' => $this->stats['items_processed'],
			'items_updated'   => $this->stats['items_updated'],
			'items_created'   => $this->stats['items_created'],
			'items_deleted'   => $this->stats['items_deleted'],
			'last_sync'       => $this->stats['last_sync'],
		);
	}

	/**
	 * Get the items for the sync.
	 *
	 * @return array
	 */
	abstract protected function get_items(): array;

	/**
	 * Start the sync process.
	 *
	 * @return bool
	 * @throws \Throwable If the sync process fails.
	 */
	public function start_sync(): bool {
		try {
			$this->stats['is_processing'] = true;

			$items = $this->get_items();

			if ( ! $items ) {
				$this->logger->info( "No items found for {$this->get_action_name()} sync" );

				// IF that's the case, we'll delete all posts for this sync.
				$this->delete_all_posts();

				$this->update_sync_success();
				return true;
			}

			$this->stats['total_items'] = count( $items );
			$this->logger->info( "Starting {$this->get_action_name()} sync. Total items: " . count( $items ) );

			// Get all UUIDs from the API response.
			$api_uuids = array_column( $items, 'uuid' );

			// Get all existing posts.
			$existing_posts = get_posts(
				array(
					'post_type'      => $this->get_post_type(),
					'posts_per_page' => -1,
					'post_status'    => array( 'publish', 'draft', 'pending' ),
				)
			);

			// Delete posts that don't exist in the API response.
			foreach ( $existing_posts as $post ) {
				$post_uuid = get_post_meta( $post->ID, $this->get_uuid_meta_key(), true );
				if ( ! in_array( $post_uuid, $api_uuids, true ) ) {
					$this->logger->info( "Deleting orphaned post ID: {$post->ID} with UUID: {$post_uuid}" );
					if ( wp_delete_post( $post->ID, true ) ) {
						++$this->stats['items_deleted'];
					}
				}
			}

			// Process items in batches.
			$chunks = array_chunk( $items, $this->batch_size );

			foreach ( $chunks as $batch ) {
				$this->process_batch( $batch );

				// Add a small delay between batches to prevent overwhelming.
				if ( count( $chunks ) > 1 ) {
					usleep( 100000 ); // 100ms delay.
				}
			}

			// Move duplicate handling to after all items are processed.
			$this->handle_duplicates( $api_uuids );

			$this->logger->info( "Sync completed. Updated: {$this->stats['items_updated']}, Created: {$this->stats['items_created']}, Deleted: {$this->stats['items_deleted']}" );
			$this->update_sync_success();
			return true;
		} catch ( \Throwable $th ) {
			$this->update_sync_failure( $th->getMessage() );
			$this->logger->error( "Failed to start {$this->get_action_name()} sync: " . $th->getMessage() );
			throw $th;
		}
	}

	/**
	 * Delete all posts for the sync.
	 *
	 * @return void
	 */
	protected function delete_all_posts(): void {
		$posts = get_posts(
			array(
				'post_type'      => $this->get_post_type(),
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'draft', 'pending' ),
			)
		);

		foreach ( $posts as $post ) {
			wp_delete_post( $post->ID, true );
		}
	}

	/**
	 * Process a batch of items.
	 *
	 * @param array $batch The batch of items to process.
	 * @return void
	 */
	protected function process_batch( array $batch ): void {
		// Get existing items for this batch.
		$formatted_batch = array_map( array( $this, 'format_data' ), $batch );
		$batch_uuids     = array_column( $formatted_batch, 'uuid' );

		$existing_items = get_posts(
			array(
				'post_type'      => $this->get_post_type(),
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'     => array(
					array(
						'key'     => $this->get_uuid_meta_key(),
						'value'   => $batch_uuids,
						'compare' => 'IN',
					),
				),
			)
		);

		$existing_uuids = array_column( $existing_items, $this->get_uuid_meta_key(), 'ID' );

		foreach ( $formatted_batch as $item ) {
			$existing_post_id = array_search( $item['uuid'], $existing_uuids, true );

			if ( false !== $existing_post_id ) {
				if ( $this->upsert_item( $item, $existing_post_id ) ) {
					++$this->stats['items_updated'];
				}
			} elseif ( $this->upsert_item( $item ) ) {
					++$this->stats['items_created'];
			}
			++$this->stats['items_processed'];
		}
	}

	/**
	 * Handle duplicates.
	 *
	 * @param array $uuids The list of UUIDs to check for duplicates.
	 * @return void
	 */
	protected function handle_duplicates( array $uuids ): void {
		$this->logger->info( 'Starting duplicate handling for ' . count( $uuids ) . ' UUIDs' );

		foreach ( $uuids as $uuid ) {
			// Use get_posts to find all posts with this UUID.
			$posts = get_posts(
				array(
					'post_type'      => $this->get_post_type(),
					'posts_per_page' => -1,
					'post_status'    => array( 'publish', 'draft', 'pending' ),
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'meta_query'     => array(
						array(
							'key'     => $this->get_uuid_meta_key(),
							'value'   => $uuid,
							'compare' => '=',
						),
					),
					'orderby'        => 'ID',
					'order'          => 'DESC',
				)
			);

			if ( count( $posts ) > 1 ) {
				$keep_post = array_shift( $posts ); // Keep the most recent post (highest ID).
				$this->logger->info( "Found duplicate posts for UUID: $uuid. Keeping post ID: {$keep_post->ID}, deleting: " . implode( ', ', array_map( fn( $p ) => $p->ID, $posts ) ) );

				foreach ( $posts as $post ) {
					$result = wp_delete_post( $post->ID, true );
					if ( $result ) {
						++$this->stats['items_deleted'];
					} else {
						$this->logger->error( "Failed to delete duplicate post ID: {$post->ID}" );
					}
				}
			}
		}

		$this->logger->info( "Completed duplicate handling. Total deleted: {$this->stats['items_deleted']}" );
	}

	/**
	 * Update the sync success.
	 *
	 * @return void
	 */
	protected function update_sync_success(): void {
		$this->stats['is_processing'] = false;
		$this->stats['last_sync']     = array(
			'timestamp' => current_time( 'mysql' ),
			'success'   => true,
		);
	}

	/**
	 * Update the sync failure.
	 *
	 * @param string $error The error message.
	 * @return void
	 */
	protected function update_sync_failure( string $error ): void {
		$this->stats['is_processing'] = false;
		$this->stats['last_sync']     = array(
			'timestamp' => current_time( 'mysql' ),
			'success'   => false,
			'error'     => $error,
		);
	}
}
