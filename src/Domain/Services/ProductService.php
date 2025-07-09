<?php

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Leat\Utils\Logger;

/**
 * Class ProductService
 *
 * Service for handling product synchronization between WooCommerce and Leat.
 *
 * @package Leat\Domain\Services
 */
class ProductService {

	/**
	 * Product repository instance.
	 *
	 * @var LeatProductRepositoryInterface
	 */
	private $product_repository;

	/**
	 * Category service instance.
	 *
	 * @var CategoryService
	 */
	private $category_service;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatProductRepositoryInterface $product_repository The product repository.
	 * @param CategoryService                $category_service   The category service.
	 */
	public function __construct( LeatProductRepositoryInterface $product_repository, CategoryService $category_service ) {
		$this->product_repository = $product_repository;
		$this->category_service   = $category_service;
		$this->logger             = new Logger();
	}

	/**
	 * Ensure a WooCommerce product exists in Leat.
	 *
	 * @param \WC_Product $product The WooCommerce product.
	 * @return array|null The product data from Leat or null on failure.
	 */
	public function ensure_product_exists( \WC_Product $product ): ?array {
		$external_identifier = 'WC_' . (string) $product->get_id();

		// Check if we have a stored UUID in WooCommerce meta.
		$stored_uuid = $product->get_meta( '_leat_product_uuid' );
		if ( ! empty( $stored_uuid ) ) {
			// We have a stored UUID, so the product should exist in Leat.
			// Return a minimal product array with the UUID.
			$this->logger->info(
				'Product has stored Leat UUID',
				[
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $stored_uuid,
				]
			);
			return [
				'uuid'                => $stored_uuid,
				'external_identifier' => $external_identifier,
				'name'                => $product->get_name(),
			];
		}

		// Since we can't check if the product exists in Leat via API,
		// we'll create it if we don't have a stored UUID.
		$this->logger->info(
			'No stored Leat UUID found, creating product in Leat',
			[
				'product_id'   => $product->get_id(),
				'product_name' => $product->get_name(),
			]
		);

		// Product doesn't have a UUID, create it in Leat.
		return $this->create_product( $product );
	}

	/**
	 * Create a product in Leat from a WooCommerce product.
	 *
	 * @param \WC_Product $product The WooCommerce product.
	 * @return array|null The created product data or null on failure.
	 */
	public function create_product( \WC_Product $product ): ?array {
		try {
			$product_data = $this->transform_product( $product );

			// Log the product data being sent for debugging.
			$this->logger->info(
				'Sending product data to Leat API',
				[
					'product_id'   => $product->get_id(),
					'product_data' => [
                        'external_identifier' => 'WC_' . $product->get_id(),
                        'name' => $product->get_name(),
                        'categories' => $this->category_service->sync_product_categories( $product ),
                    ]
                    ],
                    true
			);

			$result = $this->product_repository->create( $product_data );

			if ( ! $result ) {
				$this->logger->error(
					'Failed to create product in Leat',
					[
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
					]
				);
				return null;
			}

			// Store the Leat product UUID in WooCommerce meta.
			if ( isset( $result['uuid'] ) ) {
				$product->update_meta_data( '_leat_product_uuid', $result['uuid'] );
				$product->save();
			}

			$this->logger->info(
				'Successfully created product in Leat',
				[
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $result['uuid'] ?? '',
				]
			);

			return $result;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while creating product: ' . $e->getMessage(),
				[
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
				]
			);
			return null;
		}
	}

	/**
	 * Update a product in Leat from a WooCommerce product.
	 *
	 * @param \WC_Product $product      The WooCommerce product.
	 * @param string      $product_uuid The Leat product UUID.
	 * @return array|null The updated product data or null on failure.
	 */
	public function update_product( \WC_Product $product, string $product_uuid ): ?array {
		try {
			$product_data = $this->transform_product( $product );

			$result = $this->product_repository->update( $product_uuid, $product_data );

			if ( ! $result ) {
				$this->logger->error(
					'Failed to update product in Leat',
					[
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
						'leat_uuid'    => $product_uuid,
					]
				);
				return null;
			}

			$this->logger->info(
				'Successfully updated product in Leat',
				[
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $product_uuid,
				]
			);

			return $result;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while updating product: ' . $e->getMessage(),
				[
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $product_uuid,
				]
			);
			return null;
		}
	}

	/**
	 * Transform WooCommerce product to Leat API format.
	 *
	 * @param \WC_Product $product The WooCommerce product.
	 * @return array The transformed product data.
	 */
	private function transform_product( \WC_Product $product ): array {
		$data = [
			'external_identifier' => 'WC_' . (string) $product->get_id(),
			'name'                => $product->get_name(),
		];

				// Add description if available.
		$description = $product->get_short_description() ?: $product->get_description();
		if ( ! empty( $description ) ) {
			// Strip HTML tags and decode entities.
			$clean_description = wp_strip_all_tags( $description );
			$clean_description = html_entity_decode( $clean_description, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			// Trim whitespace.
			$clean_description = trim( $clean_description );

			// Remove any potential problematic characters.
			$clean_description = preg_replace( '/[\x00-\x1F\x7F]/u', '', $clean_description );

			// Only add if we have meaningful content after cleaning.
			if ( ! empty( $clean_description ) ) {
				$data['description'] = $clean_description;
			}
		}

		// Sync and add categories if available.
		$synced_categories = $this->category_service->sync_product_categories( $product );
		if ( ! empty( $synced_categories ) ) {
			$data['categories'] = $synced_categories;
		}

		return $data;
	}

	/**
	 * Sync all products from an order to Leat.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return bool True if all products were synced successfully, false otherwise.
	 */
	public function sync_order_products( \WC_Order $order ): bool {
		$all_synced = true;

		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product = $item->get_product();

			if ( ! $product ) {
				$this->logger->warning(
					'Product not found for order item',
					[
						'order_id' => $order->get_id(),
						'item_id'  => $item->get_id(),
					]
				);
				continue;
			}

			$result = $this->ensure_product_exists( $product );
			if ( ! $result ) {
				$all_synced = false;
				$this->logger->error(
					'Failed to sync product for order',
					[
						'order_id'     => $order->get_id(),
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
					]
				);
			}
		}

		return $all_synced;
	}
}