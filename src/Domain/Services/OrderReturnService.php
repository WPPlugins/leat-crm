<?php

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Leat\Infrastructure\Formatters\ReturnFormatter;
use Leat\Utils\Logger;
use Piggy\Api\Exceptions\PiggyRequestException;

/**
 * Class OrderReturnService
 *
 * Service for handling order return operations.
 *
 * @package Leat\Domain\Services
 */
class OrderReturnService {

	/**
	 * Order return repository instance.
	 *
	 * @var LeatOrderReturnRepositoryInterface
	 */
	private $return_repository;

	/**
	 * Return formatter instance.
	 *
	 * @var ReturnFormatter
	 */
	private $return_formatter;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatOrderReturnRepositoryInterface $return_repository The return repository.
	 * @param ReturnFormatter                    $return_formatter  The return formatter.
	 */
	public function __construct( LeatOrderReturnRepositoryInterface $return_repository, ReturnFormatter $return_formatter ) {
		$this->return_repository = $return_repository;
		$this->return_formatter  = $return_formatter;
		$this->logger            = new Logger();
	}

	/**
	 * Process a full order return.
	 *
	 * @param \WC_Order $order       The WooCommerce order.
	 * @param array     $refund_data The refund data.
	 * @return array|null The formatted response or null on failure.
	 */
	public function process_return( \WC_Order $order, array $refund_data ): ?array {
		try {
			// Get the original order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				$this->logger->error(
					'Cannot process return: Order UUID not found',
					[ 'order_id' => $order->get_id() ]
				);
				return null;
			}

			$return_data = $this->transform_full_return( $order, $order_uuid, $refund_data );

			$response = $this->return_repository->create_and_process( $return_data );

			if ( ! $response || ! isset( $response['return'] ) ) {
				$this->logger->error(
					'Failed to create and process order return',
					[
						'order_id'   => $order->get_id(),
						'order_uuid' => $order_uuid,
						'response'   => $response,
					]
				);
				return null;
			}

			$this->logger->info(
				'Successfully processed order return',
				[
					'order_id'        => $order->get_id(),
					'return_uuid'     => $response['return']['uuid'] ?? null,
					'points_refunded' => $response['result']['points'] ?? 0,
				]
			);

			// Format the response - pass the response directly since it's not wrapped in 'data'.
			return $this->return_formatter->format_create_and_process_response( $response );
		} catch ( \Exception $e ) {

			// No previous order action run found.
			if ( $e instanceof PiggyRequestException ) {
				$message = $e->getMessage();
				if ( $message === 'No previous order action run found.' ) {
					$this->logger->info(
						'No previous order action run found, skipping order return',
						[
							'order_id' => $order->get_id(),
						]
					);

					return null;
				}
			}

			$this->logger->error(
				'Exception while processing order return: ' . $e->getMessage(),
				[
					'order_id' => $order->get_id(),
					'trace'    => $e->getTraceAsString(),
				]
			);
			return null;
		}
	}

	/**
	 * Process a partial order return.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param array     $line_items The line items to return.
	 * @param array     $amounts    The amounts to return.
	 * @return array|null The formatted response or null on failure.
	 */
	public function process_partial_return( \WC_Order $order, array $line_items, array $amounts ): ?array {
		try {
			// Get the original order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				$this->logger->error(
					'Cannot process partial return: Order UUID not found',
					[ 'order_id' => $order->get_id() ]
				);
				return null;
			}

			// Transform the return data.
			$return_data = $this->transform_partial_return( $order, $order_uuid, $line_items, $amounts );

			// Send to API.
			$response = $this->return_repository->create_and_process( $return_data );

			if ( ! $response || ! isset( $response['data'] ) ) {
				$this->logger->error(
					'Failed to create and process partial order return',
					[
						'order_id'   => $order->get_id(),
						'order_uuid' => $order_uuid,
					]
				);
				return null;
			}

			// Format the response.
			return $this->return_formatter->format_create_and_process_response( $response['data'] );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while processing partial order return: ' . $e->getMessage(),
				[ 'order_id' => $order->get_id() ]
			);
			return null;
		}
	}

	/**
	 * Transform full return data to Leat API format.
	 *
	 * @param \WC_Order $order       The WooCommerce order.
	 * @param string    $order_uuid  The original order UUID.
	 * @param array     $refund_data The refund data.
	 * @return array The transformed return data.
	 */
	private function transform_full_return( \WC_Order $order, string $order_uuid, array $refund_data ): array {
		$line_items = [];

		// Get stored line item UUIDs from order meta.
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ?: [];

		// Return all line items with their full quantities.
		foreach ( $order->get_items() as $item_id => $item ) {
			/** @var \WC_Order_Item_Product $item */
			if ( isset( $line_item_uuids[ $item_id ] ) ) {
				$line_items[] = [
					'uuid'     => $line_item_uuids[ $item_id ],
					'quantity' => $item->get_quantity(),
					'reason'   => $refund_data['reason'] ?? 'Full order refund',
				];
			} else {
				$this->logger->warning(
					'Line item UUID not found for return',
					[
						'order_id'  => $order->get_id(),
						'item_id'   => $item_id,
						'item_name' => $item->get_name(),
					]
				);
			}
		}

		// If no line items with UUIDs are found, we can still create a return
		// without line items - this will handle the points transaction reversal.
		if ( empty( $line_items ) ) {
			$this->logger->warning(
				'No line item UUIDs found for return - creating return without line items',
				[
					'order_id'   => $order->get_id(),
					'order_uuid' => $order_uuid,
				]
			);
		}

		// Generate external identifier for this return.
		$external_identifier = 'WC_RETURN_' . $order->get_id() . '_' . time();

		$return_data = [
			'order'               => [
				'uuid' => $order_uuid,
			],
			'external_identifier' => $external_identifier,
			'status'              => 'COMPLETED',
			'line_items'          => $line_items,
		];

		return $return_data;
	}

	/**
	 * Transform partial return data to Leat API format.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param string    $order_uuid The original order UUID.
	 * @param array     $line_items The line items to return.
	 * @param array     $amounts    The amounts to return.
	 * @return array The transformed return data.
	 */
	private function transform_partial_return( \WC_Order $order, string $order_uuid, array $line_items, array $amounts ): array {
		$api_line_items = [];

		// Get stored line item UUIDs from order meta.
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ?: [];

		// Process each line item to return.
		foreach ( $line_items as $item_id => $quantity ) {
			if ( isset( $line_item_uuids[ $item_id ] ) && $quantity > 0 ) {
				$api_line_items[] = [
					'uuid'     => $line_item_uuids[ $item_id ],
					'quantity' => (int) $quantity,
					'reason'   => 'Partial order refund',
				];
			}
		}

		// Generate external identifier for this return.
		$external_identifier = 'WC_RETURN_' . $order->get_id() . '_' . time();

		return [
			'order'               => [
				'uuid' => $order_uuid,
			],
			'external_identifier' => $external_identifier,
			'status'              => 'COMPLETED',
			'line_items'          => $api_line_items,
		];
	}

	/**
	 * Store line item UUIDs from order response.
	 *
	 * @param \WC_Order $order         The WooCommerce order.
	 * @param array     $order_response The order response from API.
	 */
	public function store_line_item_uuids( \WC_Order $order, array $order_response ): void {
		if ( ! isset( $order_response['line_items'] ) ) {
			$this->logger->warning(
				'No line_items found in order response',
				[
					'order_id' => $order->get_id(),
				]
			);
			return;
		}

		$line_item_uuids = [];

		foreach ( $order_response['line_items'] as $api_line_item ) {
			if ( ! isset( $api_line_item['external_identifier'], $api_line_item['uuid'] ) ) {
				$this->logger->warning(
					'API line item missing required fields',
					[
						'order_id'      => $order->get_id(),
						'api_line_item' => $api_line_item,
					]
				);
				continue;
			}

			// Extract the item ID from the external identifier (format: WC_LI_{order_id}_{item_id}).
			$parts = explode( '_', $api_line_item['external_identifier'] );
			if ( count( $parts ) === 4 && $parts[0] === 'WC' && $parts[1] === 'LI' ) {
				$item_id                     = $parts[3];
				$line_item_uuids[ $item_id ] = $api_line_item['uuid'];
			} else {
				$this->logger->warning(
					'Invalid external identifier format',
					[
						'order_id'            => $order->get_id(),
						'external_identifier' => $api_line_item['external_identifier'],
						'expected_format'     => 'WC_LI_{order_id}_{item_id}',
					]
				);
			}
		}

		if ( ! empty( $line_item_uuids ) ) {
			$order->update_meta_data( '_leat_line_item_uuids', $line_item_uuids );
			$order->save();

			$this->logger->info(
				'Successfully stored line item UUIDs',
				[
					'order_id' => $order->get_id(),
					'count'    => count( $line_item_uuids ),
				]
			);
		} else {
			$this->logger->warning(
				'No line item UUIDs to store',
				[
					'order_id' => $order->get_id(),
				]
			);
		}
	}
}
