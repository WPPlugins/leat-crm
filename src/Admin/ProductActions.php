<?php
/**
 * Handles product row and bulk actions for syncing products to Leat.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Domain\Services\ProductService;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Logger;

/**
 * Handles product row and bulk actions for syncing products to Leat.
 *
 * @package Leat\Admin
 */
class ProductActions {

	/**
	 * Bulk action identifier for syncing products.
	 */
	const BULK_ACTION_SYNC = 'leat_sync_products';

	/**
	 * Row action identifier for syncing a product.
	 */
	const ROW_ACTION_SYNC = 'leat_sync_product';

	/**
	 * Opt-group label for Leat actions.
	 */
	const BULK_ACTION_GROUP_LABEL = 'leat_group_label';

	/**
	 * Product service instance.
	 *
	 * @var ProductService
	 */
	private $product_service;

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
	 * Constructor.
	 *
	 * @param Logger           $logger            Logger instance.
	 * @param ProductService   $product_service   Product service instance.
	 * @param ConnectionStatus $connection_status Connection status service.
	 */
	public function __construct( Logger $logger, ProductService $product_service, ConnectionStatus $connection_status ) {
		$this->product_service   = $product_service;
		$this->logger            = $logger;
		$this->connection_status = $connection_status;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Add row actions to product list.
		add_filter( 'post_row_actions', array( $this, 'add_row_actions' ), 10, 2 );

		// Add bulk actions to product list.
		add_filter( 'bulk_actions-edit-product', array( $this, 'add_bulk_actions' ) );

		// Handle bulk action processing.
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk_action' ), 10, 3 );

		// Handle single product sync via AJAX.
		add_action( 'wp_ajax_leat_sync_single_product', array( $this, 'handle_single_product_sync' ) );

		// Enqueue admin scripts.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Display admin notices for bulk actions.
		add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
	}

	/**
	 * Add row actions for syncing products to Leat.
	 *
	 * @param array<string,string> $actions Existing row actions.
	 * @param \WP_Post             $post    The post object.
	 * @return array<string,string> Modified actions.
	 */
	public function add_row_actions( array $actions, \WP_Post $post ): array {
		if ( 'product' === $post->post_type ) {
			$actions[ self::ROW_ACTION_SYNC ] = sprintf(
				'<a href="#" class="leat-sync-single" data-product-id="%d">%s</a>',
				$post->ID,
				'✱ ' . __( 'Sync to Leat', 'leat-crm' )
			);
		}
		return $actions;
	}

	/**
	 * Add bulk actions for syncing products to Leat.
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
	 * Handle bulk action for syncing products.
	 *
	 * @param string $redirect_to The redirect URL.
	 * @param string $action      The action being taken.
	 * @param array  $post_ids    The product IDs to sync.
	 * @return string Modified redirect URL.
	 */
	public function handle_bulk_action( string $redirect_to, string $action, array $post_ids ): string {
		if ( self::BULK_ACTION_SYNC !== $action ) {
			return $redirect_to;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return $redirect_to;
		}

		if ( ! $this->connection_status->is_connected() ) {
			// Do not hide the bulk action; flag the incomplete connection
			// instead so display_admin_notices() can point the admin to onboarding.
			return add_query_arg( array( 'leat_connection_error' => 1 ), $redirect_to );
		}

		$total_selected = count( $post_ids );
		$max_bulk_limit = 50;
		$skipped_count  = 0;

		// Limit to 50 products max to avoid performance issues.
		if ( $total_selected > $max_bulk_limit ) {
			$skipped_count = $total_selected - $max_bulk_limit;
			$post_ids      = array_slice( $post_ids, 0, $max_bulk_limit );

			$this->logger->info(
				"Bulk sync limited to {$max_bulk_limit} products",
				array(
					'total_selected' => $total_selected,
					'skipped'        => $skipped_count,
				)
			);
		}

		// Load all products the user may edit. edit_products is role-global, so
		// each product needs its own edit_post check before it is exported.
		$products     = array();
		$denied_count = 0;
		foreach ( $post_ids as $post_id ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				$this->logger->warning(
					'Skipped bulk sync of a product the user cannot edit',
					array( 'product_id' => $post_id )
				);
				++$denied_count;
				continue;
			}

			$product = wc_get_product( $post_id );

			if ( ! $product ) {
				$this->logger->warning(
					'Product not found for bulk sync',
					array( 'product_id' => $post_id )
				);
				continue;
			}

			$products[] = $product;
		}

		// Use batch sync for better performance.
		$result = $this->product_service->batch_sync_products( $products );

		$synced_count = $result['synced'] ?? 0;
		$failed_count = ( $result['failed'] ?? 0 ) + $denied_count;

		// Add query args to show notices.
		$redirect_to = add_query_arg(
			array(
				'leat_synced'      => $synced_count,
				'leat_sync_failed' => $failed_count,
				'leat_sync_limit'  => $skipped_count,
			),
			$redirect_to
		);

		return $redirect_to;
	}

	/**
	 * Handle single product sync via AJAX.
	 *
	 * @return void
	 */
	public function handle_single_product_sync(): void {
		// Verify nonce.
		check_ajax_referer( 'leat-sync-product', 'nonce' );

		// Check permissions.
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to sync products.', 'leat-crm' ),
				)
			);
		}

		if ( ! $this->connection_status->is_connected() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Finish connecting Leat first.', 'leat-crm' ),
				),
				409
			);
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

		if ( ! $product_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid product ID.', 'leat-crm' ),
				)
			);
		}

		// Answer "not found" for products the user cannot edit too, so the response
		// neither names nor confirms the existence of another author's product.
		$product = current_user_can( 'edit_post', $product_id ) ? wc_get_product( $product_id ) : false;

		if ( ! $product ) {
			wp_send_json_error(
				array(
					'message' => __( 'Product not found.', 'leat-crm' ),
				)
			);
		}

		$result = $this->product_service->ensure_product_exists( $product );

		if ( $result ) {
			wp_send_json_success(
				array(
					'message' => sprintf(
						/* translators: %s: Product name */
						__( 'Product "%s" synced successfully to Leat.', 'leat-crm' ),
						$product->get_name()
					),
				)
			);
		} else {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: Product name */
						__( 'Failed to sync product "%s" to Leat.', 'leat-crm' ),
						$product->get_name()
					),
				)
			);
		}
	}

	/**
	 * Enqueue admin scripts for product sync functionality.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_scripts( ?string $hook ): void {
		// Only load on product edit page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking post_type for script loading only, no data processing.
		if ( 'edit.php' !== $hook || ! isset( $_GET['post_type'] ) || 'product' !== $_GET['post_type'] ) {
			return;
		}

		// Enqueue inline script for handling product sync.
		wp_add_inline_script(
			'jquery',
			$this->get_inline_script(),
			'after'
		);
	}

	/**
	 * Get inline JavaScript for product sync functionality.
	 *
	 * @return string JavaScript code.
	 */
	private function get_inline_script(): string {
		$nonce = wp_create_nonce( 'leat-sync-product' );

		return "
		jQuery(document).ready(function($) {
			// Disable the opt-group label in the bulk actions dropdown
			$('select[name=\"action\"] option[value=\"" . self::BULK_ACTION_GROUP_LABEL . "\"]').prop('disabled', true);
			$('select[name=\"action2\"] option[value=\"" . self::BULK_ACTION_GROUP_LABEL . "\"]').prop('disabled', true);

			// Handle single product sync
			$(document).on('click', '.leat-sync-single', function(e) {
				e.preventDefault();

				var button = $(this);
				var productId = button.data('product-id');
				var originalText = button.html();

				// Disable button and show loading state
				button.html('✱ ' + '" . esc_js( __( 'Syncing...', 'leat-crm' ) ) . "');
				button.css('pointer-events', 'none');

				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'leat_sync_single_product',
						product_id: productId,
						nonce: '" . $nonce . "'
					},
					success: function(response) {
						if (response.success) {
							button.html('✱ ' + '" . esc_js( __( 'Synced!', 'leat-crm' ) ) . "');
							button.css('color', '#00a32a');

							// Show success notice
							if (response.data && response.data.message) {
								$('.wrap h1').after(
									'<div class=\"notice notice-success is-dismissible\"><p>' +
									response.data.message +
									'</p></div>'
								);
							}

							// Reset after 2 seconds
							setTimeout(function() {
								button.html(originalText);
								button.css('pointer-events', 'auto');
								button.css('color', '');
							}, 2000);
						} else {
							button.html('✱ ' + '" . esc_js( __( 'Failed', 'leat-crm' ) ) . "');
							button.css('color', '#d63638');

							// Show error notice
							if (response.data && response.data.message) {
								$('.wrap h1').after(
									'<div class=\"notice notice-error is-dismissible\"><p>' +
									response.data.message +
									'</p></div>'
								);
							}

							// Reset after 2 seconds
							setTimeout(function() {
								button.html(originalText);
								button.css('pointer-events', 'auto');
								button.css('color', '');
							}, 2000);
						}
					},
					error: function() {
						button.html('✱ ' + '" . esc_js( __( 'Error', 'leat-crm' ) ) . "');
						button.css('color', '#d63638');

						// Reset after 2 seconds
						setTimeout(function() {
							button.html(originalText);
							button.css('pointer-events', 'auto');
							button.css('color', '');
						}, 2000);
					}
				});
			});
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
		if ( ! isset( $_GET['leat_synced'] ) && ! isset( $_GET['leat_sync_failed'] ) && ! isset( $_GET['leat_sync_limit'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$synced_count = isset( $_GET['leat_synced'] ) ? absint( $_GET['leat_synced'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$failed_count = isset( $_GET['leat_sync_failed'] ) ? absint( $_GET['leat_sync_failed'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of query parameters.
		$skipped_count = isset( $_GET['leat_sync_limit'] ) ? absint( $_GET['leat_sync_limit'] ) : 0;

		// Show warning if items were skipped due to limit.
		if ( $skipped_count > 0 ) {
			echo '<div class="notice notice-warning is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: 1: Number of products skipped, 2: Maximum bulk limit */
					_n(
						'Bulk sync limited: Only 50 products can be synced at once. %1$d product was skipped. Please sync products in smaller batches.',
						'Bulk sync limited: Only 50 products can be synced at once. %1$d products were skipped. Please sync products in smaller batches.',
						$skipped_count,
						'leat-crm'
					)
				),
				esc_html( $skipped_count )
			);
			echo '</p></div>';
		}

		if ( $synced_count > 0 ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: %d: Number of products synced */
					_n(
						'%d product synced to Leat successfully.',
						'%d products synced to Leat successfully.',
						$synced_count,
						'leat-crm'
					)
				),
				esc_html( $synced_count )
			);
			echo '</p></div>';
		}

		if ( $failed_count > 0 ) {
			echo '<div class="notice notice-error is-dismissible"><p>';
			printf(
				esc_html(
					/* translators: %d: Number of products that failed to sync */
					_n(
						'%d product failed to sync to Leat.',
						'%d products failed to sync to Leat.',
						$failed_count,
						'leat-crm'
					)
				),
				esc_html( $failed_count )
			);
			echo '</p></div>';
		}
	}
}
