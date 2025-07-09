<?php

namespace Leat\Domain\Services;

use Leat\Domain\Services\OrderReturnService;
use Leat\Settings;
use Leat\Utils\Logger;
use Leat\Utils\OrderNotes;

/**
 * Handles order return/refund operations for the loyalty system.
 *
 * This class manages refund-related operations including processing
 * full and partial refunds through the Leat API.
 */
class ReturnHandler {

	/**
	 * Order return service instance.
	 *
	 * @var OrderReturnService
	 */
	private $order_return_service;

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
	 * Constructor.
	 *
	 * @param OrderReturnService $order_return_service Order return service instance.
	 * @param Settings           $settings           Settings instance.
	 */
	public function __construct( OrderReturnService $order_return_service, Settings $settings ) {
		$this->order_return_service = $order_return_service;
		$this->settings             = $settings;
		$this->logger               = new Logger();
	}

	/**
	 * Initialize hooks for handling refunds.
	 */
	public function init(): void {
		// Hook into WooCommerce refund events.
		add_action( 'woocommerce_order_refunded', [ $this, 'handle_order_refunded' ], 10, 2 );
		add_action( 'woocommerce_order_partially_refunded', [ $this, 'handle_order_partially_refunded' ], 10, 2 );

		// Register withdrawal hooks based on configured statuses.
		$withdraw_statuses = $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? [ 'refunded' => 'on' ];
		foreach ( $withdraw_statuses as $status => $enabled ) {
			if ( 'on' === $enabled ) {
				if ( 'refunded' === $status ) {
					// Already handled by woocommerce_order_refunded above
					continue;
				} else {
					add_action( 'woocommerce_order_status_' . $status, [ $this, 'handle_order_status_change' ], 10, 1 );
				}
			}
		}
	}

	/**
	 * Handle full order refund.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 */
	public function handle_order_refunded( int $order_id, int $refund_id ): void {
		try {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				$this->logger->error( "Order not found: {$order_id}" );
				return;
			}

			// Check if order has Leat order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );
			if ( ! $order_uuid ) {
				$this->logger->info( "No Leat order UUID found for order {$order_id}, skipping refund processing" );
				return;
			}

			// Get refund details.
			$refund = wc_get_order( $refund_id );
			if ( ! $refund ) {
				$this->logger->error( "Refund not found: {$refund_id}" );
				return;
			}

			$refund_data = [
				'amount'     => abs( $refund->get_total() ),
				'reason'     => $refund->get_reason(),
				'refund_id'  => $refund_id,
			];

			$result = $this->order_return_service->process_return( $order, $refund_data );

			if ( ! $result ) {
				OrderNotes::add_error( $order, 'Failed to process loyalty points refund' );

				return;
			}

			// Handle the result.
			$this->handle_return_result( $order, $result );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error processing order refund: ' . $e->getMessage() );
			if ( isset( $order ) ) {
				OrderNotes::add_error( $order, 'Error processing loyalty points refund: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Handle partial order refund.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 */
	public function handle_order_partially_refunded( int $order_id, int $refund_id ): void {
		try {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				$this->logger->error( "Order not found: {$order_id}" );
				return;
			}

			// Check if order has Leat order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );
			if ( ! $order_uuid ) {
				$this->logger->info( "No Leat order UUID found for order {$order_id}, skipping partial refund processing" );
				return;
			}

			// Get refund details.
			$refund = wc_get_order( $refund_id );
			if ( ! $refund ) {
				$this->logger->error( "Refund not found: {$refund_id}" );
				return;
			}

			// Get refunded line items.
			$line_items = [];
			$amounts    = [];

			foreach ( $refund->get_items() as $item_id => $item ) {
				/** @var \WC_Order_Item_Product $item */
				$original_item_id = $item->get_meta( '_refunded_item_id' );
				if ( $original_item_id ) {
					$line_items[ $original_item_id ] = abs( $item->get_quantity() );
					$amounts[ $original_item_id ]    = abs( $item->get_total() );
				}
			}

			if ( empty( $line_items ) ) {
				$this->logger->warning( "No line items found in partial refund for order {$order_id}" );
				return;
			}

			// Process the partial return through Leat API.
			$result = $this->order_return_service->process_partial_return( $order, $line_items, $amounts );

			if ( ! $result ) {
				OrderNotes::add_error( $order, 'Failed to process partial loyalty points refund' );
				return;
			}

			// Handle the result.
			$this->handle_return_result( $order, $result );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error processing partial order refund: ' . $e->getMessage() );
			if ( isset( $order ) ) {
				OrderNotes::add_error( $order, 'Error processing partial loyalty points refund: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Handle order status changes that should trigger point withdrawals.
	 *
	 * @param int $order_id The order ID.
	 */
	public function handle_order_status_change( int $order_id ): void {
		try {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				$this->logger->error( "Order not found: {$order_id}" );
				return;
			}

			// Check if order has Leat order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );
			if ( ! $order_uuid ) {
				$this->logger->info( "No Leat order UUID found for order {$order_id}, skipping status-based refund processing" );
				return;
			}

			// Check if points have already been withdrawn for this order.
			if ( $order->get_meta( '_leat_points_withdrawn' ) ) {
				$this->logger->info( "Points already withdrawn for order {$order_id}" );
				return;
			}

			// Create a synthetic refund data for full order value.
			$refund_data = [
				'amount'     => $order->get_total(),
				'reason'     => sprintf( 'Order status changed to %s', $order->get_status() ),
				'refund_id'  => null, // No actual refund object for status changes
			];

			// Process the return through Leat API.
			$result = $this->order_return_service->process_return( $order, $refund_data );

			if ( ! $result ) {
				OrderNotes::add_error( $order, sprintf( 'Failed to withdraw loyalty points due to %s status', $order->get_status() ) );
				return;
			}

			// Mark points as withdrawn to prevent duplicate processing.
			$order->update_meta_data( '_leat_points_withdrawn', true );
			$order->save();

			// Handle the result.
			$this->handle_return_result( $order, $result, $order->get_status() );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error processing order status change: ' . $e->getMessage() );
			if ( isset( $order ) ) {
				OrderNotes::add_error( $order, 'Error withdrawing loyalty points due to status change: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Handle the return result from the API.
	 *
	 * @param \WC_Order $order  The WooCommerce order.
	 * @param array     $result The API response.
	 * @param string    $reason Optional reason for the withdrawal.
	 */
	private function handle_return_result( \WC_Order $order, array $result, string $reason = 'refund' ): void {
		// Extract the result data from the response.
		if ( ! isset( $result['result'] ) ) {
			$this->logger->warning( 'No result data in return response' );
			return;
		}

		$result_data = $result['result'];

		// Handle points transaction result.
		if ( isset( $result_data['type'] ) && 'POINTS_TRANSACTION' === $result_data['type'] ) {
			$points      = $result_data['data']['points'] ?? 0;
			$new_balance = $result_data['data']['new_balance'] ?? null;

			// Store return UUID.
			$return_uuid = $result['return']['uuid'] ?? null;
			if ( $return_uuid ) {
				$order->update_meta_data( '_leat_last_return_uuid', $return_uuid );
			}

			// Add order note with appropriate message based on reason.
			if ( 'refund' === $reason ) {
				OrderNotes::add_success(
					$order,
					sprintf( 'Refunded %d loyalty points. New balance: %d', abs( $points ), $new_balance )
				);
			} else {
				OrderNotes::add_success(
					$order,
					sprintf( 'Withdrew %d loyalty points due to %s status. New balance: %d', abs( $points ), $reason, $new_balance )
				);
			}

			$order->save();
		}
	}
}