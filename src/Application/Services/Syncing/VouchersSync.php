<?php
/**
 * Sync Vouchers
 *
 * @package Leat\Application\Services\Syncing
 */

namespace Leat\Application\Services\Syncing;

use Leat\Api\Client;
use Leat\Infrastructure\Formatters\VoucherFormatter;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Infrastructure\Services\WooCommerceCouponManager;
use Leat\Utils\BackgroundProcess;
use Leat\Logger;

/**
 * Sync Vouchers
 *
 * @package Leat\Application\Services\Syncing
 */
class VouchersSync extends BackgroundProcess {

	/**
	 * The prefix for the background process.
	 *
	 * @var string
	 */
	protected $prefix = 'leat';

	/**
	 * The action name.
	 *
	 * @var string
	 */
	protected $action = 'sync_vouchers';

	/**
	 * The batch size.
	 *
	 * @var int
	 */
	private const BATCH_SIZE = 100;

	/**
	 * The promotion rule repository.
	 *
	 * @var WPPromotionRuleRepository
	 */
	private $repository;

	/**
	 * The voucher formatter.
	 *
	 * @var VoucherFormatter
	 */
	private $formatter;

	/**
	 * The Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * The WooCommerce coupon manager.
	 *
	 * @var WooCommerceCouponManager
	 */
	private $coupon_manager;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param Logger                    $logger             The logger instance.
	 * @param WPPromotionRuleRepository $repository         The promotion rule repository instance.
	 * @param VoucherFormatter          $formatter          The voucher formatter instance.
	 * @param WooCommerceCouponManager  $coupon_manager     The WooCommerce coupon manager instance.
	 * @param Client                    $client             The API client.
	 */
	public function __construct(
		Logger $logger,
		WPPromotionRuleRepository $repository,
		VoucherFormatter $formatter,
		WooCommerceCouponManager $coupon_manager,
		Client $client
	) {
		parent::__construct();
		$this->repository     = $repository;
		$this->logger         = $logger;
		$this->formatter      = $formatter;
		$this->coupon_manager = $coupon_manager;
		$this->client         = $client;
	}

	/**
	 * Initialize the sync.
	 */
	public function init() {
		add_action( 'leat_run_vouchers_sync', array( $this, 'start_sync' ) );
	}

	/**
	 * Start the sync process.
	 *
	 * @return bool
	 *
	 * @throws \Throwable If the sync process fails.
	 */
	public function start_sync() {
		// Check if a sync process is already running.
		if ( $this->is_active() ) {
			$this->logger->warning( "Sync process is already running for {$this->action}. Skipping new sync request." );
			return false;
		}

		try {
			// Set a transient to indicate voucher syncing is in progress - expires in 1 hour.
			// Include a timestamp to allow for stuck transient detection.
			set_transient(
				'leat_syncing_vouchers',
				array(
					'timestamp'  => time(),
					'process_id' => $this->get_chain_id(),
				),
				HOUR_IN_SECONDS
			);

			$this->logger->info( 'Starting voucher sync' );

			$active_promotions = $this->repository->get_active_rules();

			$this->logger->info( 'Found ' . count( $active_promotions ) . ' active promotions' );

			foreach ( $active_promotions as $promotion ) {
				$this->queue_vouchers_for_promotion( $promotion );
			}

			$this->save()->dispatch();

			return true;
		} catch ( \Throwable $th ) {
			// Clean up the transient on error.
			delete_transient( 'leat_syncing_vouchers' );
			$this->logger->error( 'Failed to start voucher sync: ' . $th->getMessage() );
			throw $th;
		}
	}

	/**
	 * Called when background process has completed.
	 */
	protected function completed() {
		delete_transient( 'leat_syncing_vouchers' );

		parent::completed();
	}

	/**
	 * Queue vouchers for a promotion.
	 *
	 * @param array $formatted_promotion_rule The formatted promotion rule.
	 *
	 * @throws \Throwable If the vouchers cannot be queued.
	 */
	private function queue_vouchers_for_promotion( array $formatted_promotion_rule ) {
		try {
			$page          = 1;
			$voucher_count = 0;

			do {
				$uuid = $formatted_promotion_rule['leatPromotionUuid']['value'];

				$response = $this->client->get(
					'/api/v3/oauth/clients/vouchers',
					array(
						'page'           => $page,
						'limit'          => self::BATCH_SIZE,
						'promotion_uuid' => $uuid,
					)
				);

				$vouchers = $response->get_array_data() ?? array();

				$meta = $response->get_meta();
				if ( ! is_array( $meta ) || ! isset( $meta['last_page'] ) ) {
					// Falling back to a single page would silently drop every voucher
					// past the first batch, so make the truncation visible.
					$this->logger->error(
						sprintf(
							'Vouchers response for promotion %s is missing last_page metadata; syncing page %d only.',
							$uuid,
							$page
						)
					);
				}

				$last_page = isset( $meta['last_page'] ) ? (int) $meta['last_page'] : $page;

				if ( empty( $vouchers ) ) {
						break;
				}

				$voucher_count += count( $vouchers );

				$this->update_stats(
					array(
						'total_items'     => $this->stats['total_items'] + count( $vouchers ),
						'remaining_items' => $this->stats['total_items'] + count( $vouchers ) - $this->stats['items_processed'],
					)
				);

				$this->logger->info(
					sprintf(
						'Queueing batch for promotion %s (page %d, current/total pages: %d/%d, status: %s)',
						$uuid,
						$page,
						$page,
						$last_page,
						$this->get_status()
					)
				);

				$this->push_to_queue(
					array(
						'promotion_rule' => $formatted_promotion_rule,
						'vouchers'       => $vouchers,
					)
				);

				++$page;
			} while ( $page <= $last_page );
		} catch ( \Throwable $th ) {
			$this->logger->error(
				sprintf(
					'Failed to queue vouchers for promotion %s: %s',
					$formatted_promotion_rule['leatPromotionUuid']['value'],
					$th->getMessage()
				)
			);
			throw $th;
		}
	}

	/**
	 * Task
	 *
	 * Override this method to perform any actions required on each
	 * queue item. Return the modified item for further processing
	 * in the next pass through. Or, return false to remove the
	 * item from the queue.
	 *
	 * @param mixed $item Queue item to iterate over.
	 *
	 * @return mixed
	 */
	protected function task( $item ) {
		// Refresh the transient to ensure it doesn't expire during long-running tasks.
		// Update the timestamp to prevent it from being considered stuck.
		set_transient(
			'leat_syncing_vouchers',
			array(
				'timestamp'  => time(),
				'process_id' => $this->get_chain_id(),
			),
			HOUR_IN_SECONDS
		);

		try {
			if ( ! empty( $item['vouchers'] ) ) {
				$this->sync_vouchers_to_woocommerce( $item['promotion_rule'], $item['vouchers'] );

				$this->logger->info(
					sprintf(
						'Synced %d vouchers for promotion %s',
						count( $item['vouchers'] ),
						$item['promotion_rule']['leatPromotionUuid']['value']
					)
				);

				$this->update_stats(
					array(
						'items_processed' => $this->stats['items_processed'] + count( $item['vouchers'] ),
						'remaining_items' => $this->stats['total_items'] - ( $this->stats['items_processed'] + count( $item['vouchers'] ) ),
					)
				);
			}
		} catch ( \Throwable $th ) {
			$this->logger->error(
				sprintf(
					'Error processing vouchers for promotion %s: %s',
					$item['promotion_rule']['leatPromotionUuid']['value'],
					$th->getMessage()
				)
			);

			return false;
		}

		return false;
	}

	/**
	 * Format voucher data from webhook payload into standardized structure.
	 *
	 * @param  array $voucher_data Raw voucher data from webhook.
	 * @return array Formatted voucher data
	 */
	private function format_voucher_webhook( $voucher_data ) {
		return array(
			'code'            => $voucher_data['code'],
			'uuid'            => $voucher_data['uuid'],
			'name'            => $voucher_data['name'],
			'status'          => $voucher_data['status'],
			'description'     => $voucher_data['description'],
			'contact_uuid'    => isset( $voucher_data['contact'] ) ? $voucher_data['contact']['uuid'] : null,
			'expiration_date' => isset( $voucher_data['expiration_date'] ) ? new \DateTime( $voucher_data['expiration_date'] ) : null,
			'activation_date' => isset( $voucher_data['activation_date'] ) ? new \DateTime( $voucher_data['activation_date'] ) : null,
			'redeemed_at'     => isset( $voucher_data['redeemed_at'] ) ? new \DateTime( $voucher_data['redeemed_at'] ) : null,
			'is_redeemed'     => $voucher_data['is_redeemed'],
			'promotion'       => $voucher_data['promotion'],
		);
	}

	/**
	 * Syncs vouchers to WooCommerce.
	 *
	 * @param array        $formatted_promotion_rule The formatted promotion rule.
	 * @param array<array> $vouchers                 The vouchers to sync.
	 */
	private function sync_vouchers_to_woocommerce( $formatted_promotion_rule, array $vouchers ) {
		foreach ( $vouchers as $voucher ) {
			$voucher_data = $this->formatter->format( $voucher );

			$this->coupon_manager->upsert_coupon_for_promotion_rule( $formatted_promotion_rule, $voucher_data );
		}
	}
}
