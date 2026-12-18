<?php
/**
 * Handles legacy and HPOS bulk order actions for syncing orders to Leat.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Application\Services\OrderSyncReplayService;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Logger;

/**
 * Handles legacy and HPOS bulk order actions for syncing orders to Leat.
 *
 * Registers a single "Sync to Leat" bulk action on both the classic
 * (`edit-shop_order`) and HPOS (`woocommerce_page_wc-orders`) order list
 * screens. Selected orders are queued as individual Action Scheduler jobs
 * rather than replayed inline, so a large bulk selection cannot time out the
 * request; the scheduled callback replays each order through the shared
 * {@see OrderSyncReplayService}.
 *
 * @package Leat\Admin
 * @since 0.1.0
 */
class OrderActions {

	/**
	 * Bulk action identifier for syncing orders.
	 */
	const BULK_ACTION_SYNC = 'leat_sync_orders';

	/**
	 * Opt-group label for Leat actions.
	 */
	const BULK_ACTION_GROUP_LABEL = 'leat_group_label';

	/**
	 * Classic (legacy post-type) order list screen id.
	 */
	const SCREEN_LEGACY = 'edit-shop_order';

	/**
	 * HPOS order list screen id.
	 */
	const SCREEN_HPOS = 'woocommerce_page_wc-orders';

	/**
	 * Action Scheduler hook used to replay an order's Leat sync.
	 */
	const SCHEDULED_HOOK = 'leat_replay_order_sync';

	/**
	 * Action Scheduler group used for queued order sync replays.
	 */
	const SCHEDULED_GROUP = 'leat-order-sync';

	/**
	 * How long bulk-sync progress remains available to the initiating admin.
	 */
	private const BATCH_TTL = 86400;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection_status;

	/**
	 * Order sync replay service.
	 *
	 * @var OrderSyncReplayService
	 */
	private OrderSyncReplayService $order_sync_replay_service;

	/**
	 * Constructor.
	 *
	 * @param Logger                 $logger                    Logger instance.
	 * @param ConnectionStatus       $connection_status         Connection status service.
	 * @param OrderSyncReplayService $order_sync_replay_service Order sync replay service.
	 */
	public function __construct( Logger $logger, ConnectionStatus $connection_status, OrderSyncReplayService $order_sync_replay_service ) {
		$this->logger                    = $logger;
		$this->connection_status         = $connection_status;
		$this->order_sync_replay_service = $order_sync_replay_service;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Add bulk actions to both the legacy and HPOS order list screens.
		add_filter( 'bulk_actions-' . self::SCREEN_LEGACY, array( $this, 'add_bulk_actions' ) );
		add_filter( 'bulk_actions-' . self::SCREEN_HPOS, array( $this, 'add_bulk_actions' ) );

		// Handle bulk action processing on both screens.
		add_filter( 'handle_bulk_actions-' . self::SCREEN_LEGACY, array( $this, 'handle_bulk_action' ), 10, 3 );
		add_filter( 'handle_bulk_actions-' . self::SCREEN_HPOS, array( $this, 'handle_bulk_action' ), 10, 3 );

		// Enqueue admin scripts.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Display admin notices for bulk actions.
		add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );

		// Poll the outcome of a background bulk-sync batch.
		add_action( 'wp_ajax_leat_order_sync_batch_status', array( $this, 'handle_batch_status_request' ) );

		// Replay a single order's Leat sync from the queue.
		add_action( self::SCHEDULED_HOOK, array( $this, 'handle_scheduled_replay' ), 10, 1 );
	}

	/**
	 * Add bulk actions for syncing orders to Leat.
	 *
	 * @param array<string,string> $actions Existing bulk actions.
	 * @return array<string,string> Modified actions.
	 */
	public function add_bulk_actions( array $actions ): array {
		$new_actions = $actions;

		// Add an opt-group-like label that we later disable in JS.
		$new_actions[ self::BULK_ACTION_GROUP_LABEL ] = '✱ ' . __( 'Leat', 'leat-crm' );

		// The actual actionable item.
		$new_actions[ self::BULK_ACTION_SYNC ] = __( 'Sync to Leat', 'leat-crm' );

		return $new_actions;
	}

	/**
	 * Handle bulk action for queueing order sync replays.
	 *
	 * Selected orders are queued as individual Action Scheduler jobs; nothing
	 * is replayed inline during the request. Registered against both the
	 * legacy and HPOS `handle_bulk_actions-*` filters, which WordPress/
	 * WooCommerce fire after Action Scheduler has already initialized.
	 *
	 * @param string $redirect_to The redirect URL.
	 * @param string $action      The action being taken.
	 * @param array  $order_ids   The order IDs to sync.
	 * @return string Modified redirect URL.
	 */
	public function handle_bulk_action( string $redirect_to, string $action, array $order_ids ): string {
		if ( self::BULK_ACTION_SYNC !== $action ) {
			return $redirect_to;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return $redirect_to;
		}

		if ( ! $this->connection_status->is_connected() ) {
			// Do not hide the bulk action; flag the incomplete connection
			// instead so display_admin_notices() can point the admin to onboarding.
			return add_query_arg( array( 'leat_connection_error' => 1 ), $redirect_to );
		}

		$order_ids = array_values( array_unique( array_filter( array_map( 'absint', $order_ids ) ) ) );

		$queued           = 0;
		$pending          = 0;
		$rejected         = 0;
		$batch_id         = wp_generate_uuid4();
		$queued_order_ids = array();

		foreach ( $order_ids as $order_id ) {
			$args = array( 'order_id' => $order_id );

			if ( $this->has_pending_action( $args ) ) {
				++$pending;
				continue;
			}

			$action_id = as_enqueue_async_action(
				self::SCHEDULED_HOOK,
				$args,
				self::SCHEDULED_GROUP,
				false
			);

			if ( $action_id ) {
				++$queued;
				$queued_order_ids[] = $order_id;
				continue;
			}

			// A concurrent request can create the unique action between our
			// first pending check and the enqueue. Re-check so that case is
			// reported as already queued rather than as a scheduler failure.
			// @phpstan-ignore-next-line The scheduler state can change during enqueue.
			if ( $this->has_pending_action( $args ) ) {
				++$pending;
				continue;
			}

			++$rejected;
			$this->logger->error(
				'Failed to queue Leat order sync replay',
				array(
					'order_id'                     => $order_id,
					'action_scheduler_initialized' => class_exists( '\\ActionScheduler' ) && \ActionScheduler::is_initialized(),
					'database_error'               => $this->get_database_error(),
				)
			);
		}

		if ( $queued_order_ids ) {
			$this->store_batch( $batch_id, $queued_order_ids );
		}

		return add_query_arg(
			array(
				'leat_sync_queued'   => $queued,
				'leat_sync_pending'  => $pending,
				'leat_sync_rejected' => $rejected,
				'leat_sync_batch'    => $queued_order_ids ? $batch_id : '',
			),
			$redirect_to
		);
	}

	/**
	 * Store the orders tracked by one bulk-sync request.
	 *
	 * @param string $batch_id  Batch identifier.
	 * @param int[]  $order_ids Queued order IDs.
	 * @return void
	 */
	private function store_batch( string $batch_id, array $order_ids ): void {
		set_transient(
			$this->batch_key( $batch_id ),
			array(
				'user_id'   => get_current_user_id(),
				'order_ids' => $order_ids,
			),
			self::BATCH_TTL
		);

		foreach ( $order_ids as $order_id ) {
			set_transient( $this->order_batch_key( $order_id ), $batch_id, self::BATCH_TTL );
		}
	}

	/**
	 * Transient key for a bulk-sync batch.
	 *
	 * @param string $batch_id Batch identifier.
	 * @return string
	 */
	private function batch_key( string $batch_id ): string {
		return 'leat_order_sync_batch_' . $batch_id;
	}

	/**
	 * Transient key mapping an order to its active batch.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private function order_batch_key( int $order_id ): string {
		return 'leat_order_sync_order_' . $order_id;
	}

	/**
	 * Transient key for one replay result within a batch.
	 *
	 * @param string $batch_id Batch identifier.
	 * @param int    $order_id Order ID.
	 * @return string
	 */
	private function result_key( string $batch_id, int $order_id ): string {
		return 'leat_order_sync_result_' . $batch_id . '_' . $order_id;
	}

	/**
	 * Read and summarize a tracked bulk-sync batch for its initiating user.
	 *
	 * @param string $batch_id Batch identifier.
	 * @param int    $user_id  Current user ID.
	 * @return array{total:int,pending:int,synced:int,skipped:int,failed:int,results:array<int,array>}|null
	 */
	private function get_batch_status( string $batch_id, int $user_id ): ?array {
		$batch = get_transient( $this->batch_key( $batch_id ) );

		if ( ! is_array( $batch ) || (int) ( $batch['user_id'] ?? 0 ) !== $user_id ) {
			return null;
		}

		$order_ids = isset( $batch['order_ids'] ) && is_array( $batch['order_ids'] ) ? $batch['order_ids'] : array();
		$status    = array(
			'total'   => count( $order_ids ),
			'pending' => 0,
			'synced'  => 0,
			'skipped' => 0,
			'failed'  => 0,
			'results' => array(),
		);

		foreach ( $order_ids as $order_id ) {
			$order_id = absint( $order_id );
			$result   = get_transient( $this->result_key( $batch_id, $order_id ) );

			if ( ! is_array( $result ) ) {
				++$status['pending'];
				continue;
			}

			$status['results'][ $order_id ] = $result;

			if ( ! empty( $result['success'] ) ) {
				++$status['synced'];
			} elseif ( in_array( $result['status'] ?? '', array( 'ineligible', 'in_progress' ), true ) ) {
				++$status['skipped'];
			} else {
				++$status['failed'];
			}
		}

		return $status;
	}

	/**
	 * Sanitize an opaque batch identifier from a request.
	 *
	 * @param mixed $value Request value.
	 * @return string
	 */
	private function sanitize_batch_id( $value ): string {
		return preg_replace( '/[^a-zA-Z0-9-]/', '', (string) $value ) ?? '';
	}

	/**
	 * Render the status summary shown inside the batch notice.
	 *
	 * @param array{total:int,pending:int,synced:int,skipped:int,failed:int,results:array<int,array>} $status Batch status.
	 * @return string
	 */
	private function render_batch_status( array $status ): string {
		$finished = $status['total'] - $status['pending'];

		if ( $status['pending'] > 0 ) {
			return sprintf(
				'<p>%1$d of %2$d orders finished. %3$s</p>',
				$finished,
				$status['total'],
				esc_html__( 'Processing continues in the background.', 'leat-crm' )
			);
		}

		$parts = array();

		if ( $status['synced'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: Number of orders synced to Leat. */
				_n( '%d synced', '%d synced', $status['synced'], 'leat-crm' ),
				$status['synced']
			);
		}

		if ( $status['skipped'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: Number of orders skipped during Leat sync. */
				_n( '%d skipped', '%d skipped', $status['skipped'], 'leat-crm' ),
				$status['skipped']
			);
		}

		if ( $status['failed'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: Number of orders that failed to sync to Leat. */
				_n( '%d failed', '%d failed', $status['failed'], 'leat-crm' ),
				$status['failed']
			);
		}

		$html = '<p><strong>' . esc_html( implode( ' · ', $parts ) ) . '.</strong></p>';

		if ( $status['skipped'] > 0 || $status['failed'] > 0 ) {
			$html .= '<details><summary>' . esc_html__( 'View order details', 'leat-crm' ) . '</summary><ul>';

			foreach ( $status['results'] as $order_id => $result ) {
				if ( ! empty( $result['success'] ) ) {
					continue;
				}

				$outcome = in_array( $result['status'] ?? '', array( 'ineligible', 'in_progress' ), true )
					? esc_html__( 'Skipped', 'leat-crm' )
					: esc_html__( 'Failed', 'leat-crm' );
				$message = isset( $result['message'] ) ? (string) $result['message'] : esc_html__( 'No reason was reported.', 'leat-crm' );

				$html .= sprintf(
					'<li><strong>%1$s</strong> — %2$s: %3$s</li>',
					esc_html(
						sprintf(
							/* translators: %d: WooCommerce order ID. */
							__( 'Order #%d', 'leat-crm' ),
							$order_id
						)
					),
					esc_html( $outcome ),
					esc_html( $message )
				);
			}

			$html .= '</ul></details>';
		}

		return $html;
	}

	/**
	 * Choose the WordPress notice class for a batch state.
	 *
	 * @param array{total:int,pending:int,synced:int,skipped:int,failed:int,results:array<int,array>} $status Batch status.
	 * @return string
	 */
	private function get_batch_notice_class( array $status ): string {
		if ( $status['pending'] > 0 ) {
			return 'notice-info';
		}

		if ( $status['failed'] > 0 ) {
			return 'notice-error';
		}

		if ( $status['skipped'] > 0 ) {
			return 'notice-warning';
		}

		return 'notice-success';
	}

	/**
	 * Return the latest outcome summary for a background bulk-sync batch.
	 *
	 * @return void
	 */
	public function handle_batch_status_request(): void {
		check_ajax_referer( 'leat-order-sync-batch', 'nonce' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You cannot view this order sync.', 'leat-crm' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$batch_id = isset( $_POST['batch_id'] ) ? $this->sanitize_batch_id( sanitize_text_field( wp_unslash( $_POST['batch_id'] ) ) ) : '';
		$status   = '' !== $batch_id ? $this->get_batch_status( $batch_id, get_current_user_id() ) : null;

		if ( null === $status ) {
			wp_send_json_error(
				array( 'message' => __( 'This order sync is no longer available.', 'leat-crm' ) ),
				404
			);
		}

		wp_send_json_success(
			array(
				'done'         => 0 === $status['pending'],
				'notice_class' => $this->get_batch_notice_class( $status ),
				'html'         => $this->render_batch_status( $status ),
			)
		);
	}

	/**
	 * Replay a single order's Leat sync from the Action Scheduler queue.
	 *
	 * The replay service (and Leat's own order metadata) provide retry
	 * idempotency, so this callback does not need to guard against
	 * double-processing. A non-success result is logged as a warning rather
	 * than an error: 'failed' can also mean a legitimate processor decline
	 * (for example a guest/opt-in exclusion), not necessarily a fault.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return void
	 */
	public function handle_scheduled_replay( int $order_id ): void {
		$result = $this->order_sync_replay_service->replay( $order_id );
		$this->record_batch_result( $order_id, $result );

		if ( empty( $result['success'] ) ) {
			$this->logger->warning(
				'Leat scheduled order sync replay did not succeed',
				$result
			);
		}
	}

	/**
	 * Persist one completed replay result for the initiating admin's batch.
	 *
	 * @param int                                                           $order_id Order ID.
	 * @param array{success:bool,status:string,message:string,order_id:int} $result   Replay result.
	 * @return void
	 */
	private function record_batch_result( int $order_id, array $result ): void {
		$batch_id = get_transient( $this->order_batch_key( $order_id ) );

		if ( ! is_string( $batch_id ) || '' === $batch_id ) {
			return;
		}

		set_transient( $this->result_key( $batch_id, $order_id ), $result, self::BATCH_TTL );
		delete_transient( $this->order_batch_key( $order_id ) );
	}

	/**
	 * Whether an equivalent replay action is already pending or in progress.
	 *
	 * Uses `as_has_scheduled_action()` when available (Action Scheduler
	 * 3.3.0+); falls back to `as_next_scheduled_action()` for older bundled
	 * versions.
	 *
	 * @param array<string,int> $args Action Scheduler action args.
	 * @return bool
	 */
	private function has_pending_action( array $args ): bool {
		if ( function_exists( 'as_has_scheduled_action' ) ) {
			return (bool) as_has_scheduled_action( self::SCHEDULED_HOOK, $args, self::SCHEDULED_GROUP );
		}

		return false !== as_next_scheduled_action( self::SCHEDULED_HOOK, $args, self::SCHEDULED_GROUP );
	}

	/**
	 * Return the last WordPress database error, when available.
	 *
	 * @return string
	 */
	private function get_database_error(): string {
		global $wpdb;

		return isset( $wpdb, $wpdb->last_error ) ? (string) $wpdb->last_error : '';
	}

	/**
	 * Enqueue admin scripts for order sync functionality.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_scripts( ?string $hook ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking post_type for script loading only, no data processing.
		$on_legacy_screen = 'edit.php' === $hook && isset( $_GET['post_type'] ) && 'shop_order' === $_GET['post_type'];
		$on_hpos_screen   = self::SCREEN_HPOS === $hook;

		if ( ! $on_legacy_screen && ! $on_hpos_screen ) {
			return;
		}

		// Enqueue inline script for disabling the opt-group label.
		wp_add_inline_script(
			'jquery',
			$this->get_inline_script(),
			'after'
		);
	}

	/**
	 * Get inline JavaScript for order sync functionality.
	 *
	 * @return string JavaScript code.
	 */
	private function get_inline_script(): string {
		$batch_nonce = wp_json_encode( wp_create_nonce( 'leat-order-sync-batch' ) );

		return "
		jQuery(document).ready(function($) {
			// Disable the opt-group label in the bulk actions dropdown
			$('select[name=\"action\"] option[value=\"" . self::BULK_ACTION_GROUP_LABEL . "\"]').prop('disabled', true);
			$('select[name=\"action2\"] option[value=\"" . self::BULK_ACTION_GROUP_LABEL . "\"]').prop('disabled', true);

			var \$batchNotice = $('#leat-order-sync-batch-notice');

			if (!\$batchNotice.length) {
				return;
			}

			var batchId = \$batchNotice.data('batch-id');

			function pollBatchStatus() {
				if (!$.contains(document, \$batchNotice[0])) {
					return;
				}

				$.post(ajaxurl, {
					action: 'leat_order_sync_batch_status',
					nonce: " . $batch_nonce . ",
					batch_id: batchId
				}).done(function(response) {
					if (!response || !response.success) {
						return;
					}

					\$batchNotice
						.removeClass('notice-info notice-success notice-warning notice-error')
						.addClass(response.data.notice_class);
					\$batchNotice
						.find('.leat-order-sync-batch-content')
						.html(response.data.html);

					if (!response.data.done) {
						window.setTimeout(pollBatchStatus, 1500);
					}
				}).fail(function() {
					window.setTimeout(pollBatchStatus, 3000);
				});
			}

			window.setTimeout(pollBatchStatus, 750);
		});
		";
	}

	/**
	 * Display admin notices for bulk sync results.
	 *
	 * @return void
	 */
	public function display_admin_notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		if ( isset( $_GET['leat_connection_error'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>';
			esc_html_e( 'Finish connecting Leat first.', 'leat-crm' );
			echo '</p></div>';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		if ( ! isset( $_GET['leat_sync_queued'] ) && ! isset( $_GET['leat_sync_pending'] ) && ! isset( $_GET['leat_sync_rejected'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$queued_count = isset( $_GET['leat_sync_queued'] ) ? absint( $_GET['leat_sync_queued'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$pending_count = isset( $_GET['leat_sync_pending'] ) ? absint( $_GET['leat_sync_pending'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$rejected_count = isset( $_GET['leat_sync_rejected'] ) ? absint( $_GET['leat_sync_rejected'] ) : 0;

		$batch_notice_shown = false;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only progress lookup, scoped to the initiating user.
		$batch_id = isset( $_GET['leat_sync_batch'] ) ? $this->sanitize_batch_id( sanitize_text_field( wp_unslash( $_GET['leat_sync_batch'] ) ) ) : '';

		if ( '' !== $batch_id ) {
			$batch_status = $this->get_batch_status( $batch_id, get_current_user_id() );

			if ( null !== $batch_status ) {
				echo '<div id="leat-order-sync-batch-notice" class="notice ' . esc_attr( $this->get_batch_notice_class( $batch_status ) ) . ' is-dismissible" data-batch-id="' . esc_attr( $batch_id ) . '">';
				echo '<div class="leat-order-sync-batch-content">';
				echo $this->render_batch_status( $batch_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built entirely from escaped text and integer counts.
				echo '</div>';
				echo '</div>';
				$batch_notice_shown = true;
			}
		}

		if ( $queued_count > 0 && ! $batch_notice_shown ) {
			echo '<div class="notice notice-info is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: %d: Number of orders scheduled for sync */
					_n(
						'%d order scheduled for Leat sync.',
						'%d orders scheduled for Leat sync.',
						$queued_count,
						'leat-crm'
					)
				),
				esc_html( (string) $queued_count )
			);
			echo ' ';
			esc_html_e( 'Processing continues in the background.', 'leat-crm' );
			echo '</p></div>';
		}

		if ( $pending_count > 0 ) {
			echo '<div class="notice notice-warning is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: %d: Number of orders already queued or in progress */
					_n(
						'%d order was already queued or in progress and was skipped.',
						'%d orders were already queued or in progress and were skipped.',
						$pending_count,
						'leat-crm'
					)
				),
				esc_html( (string) $pending_count )
			);
			echo '</p></div>';
		}

		if ( $rejected_count > 0 ) {
			echo '<div class="notice notice-error is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: %d: Number of orders that could not be queued */
					_n(
						'%d order could not be queued for Leat sync.',
						'%d orders could not be queued for Leat sync.',
						$rejected_count,
						'leat-crm'
					)
				),
				esc_html( (string) $rejected_count )
			);
			echo ' ';
			esc_html_e( 'Check the Leat logs for the reason.', 'leat-crm' );
			echo '</p></div>';
		}
	}
}
