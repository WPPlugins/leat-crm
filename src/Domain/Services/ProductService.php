<?php
/**
 * Product service.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Leat\Logger;
use WC_Product;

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
	 * @param Logger                         $logger             Logger instance.
	 * @param LeatProductRepositoryInterface $product_repository The product repository.
	 * @param CategoryService                $category_service   The category service.
	 */
	public function __construct( Logger $logger, LeatProductRepositoryInterface $product_repository, CategoryService $category_service ) {
		$this->logger             = $logger;
		$this->product_repository = $product_repository;
		$this->category_service   = $category_service;
	}

	/**
	 * Ensure a WooCommerce product exists in Leat.
	 *
	 * @param \WC_Product $product The WooCommerce product.
	 * @return array|null The product data from Leat or null on failure.
	 */
	public function ensure_product_exists( WC_Product $product ): ?array {
		$external_identifier = 'WC_' . (string) $product->get_id();

		// Check if we have a stored UUID in WooCommerce meta.
		$stored_uuid = $product->get_meta( '_leat_product_uuid' );
		if ( ! empty( $stored_uuid ) ) {
			// We have a stored UUID, so the product should exist in Leat.
			// Return a minimal product array with the UUID.
			$this->logger->info(
				'Product has stored Leat UUID',
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $stored_uuid,
				)
			);
			return array(
				'uuid'                => $stored_uuid,
				'external_identifier' => $external_identifier,
				'name'                => $product->get_name(),
			);
		}

		// Since we can't check if the product exists in Leat via API,.
		// we'll create it if we don't have a stored UUID.
		$this->logger->info(
			'No stored Leat UUID found, creating product in Leat',
			array(
				'product_id'   => $product->get_id(),
				'product_name' => $product->get_name(),
			)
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
				array(
					'product_id'   => $product->get_id(),
					'product_data' => array(
						'external_identifier' => 'WC_' . $product->get_id(),
						'name'                => $product->get_name(),
						'categories'          => $this->category_service->sync_product_categories( $product ),
					),
				),
				true
			);

			$result = $this->product_repository->create( $product_data );

			if ( ! $result ) {
				$this->logger->error(
					'Failed to create product in Leat',
					array(
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
					)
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
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $result['uuid'] ?? '',
				)
			);

			return $result;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while creating product: ' . $e->getMessage(),
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
				)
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
					array(
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
						'leat_uuid'    => $product_uuid,
					)
				);
				return null;
			}

			$this->logger->info(
				'Successfully updated product in Leat',
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $product_uuid,
				)
			);

			return $result;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while updating product: ' . $e->getMessage(),
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'leat_uuid'    => $product_uuid,
				)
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
		$data = array(
			'external_identifier' => 'WC_' . (string) $product->get_id(),
			'name'                => $product->get_name(),
		);

				// Add description if available.
		$description = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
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
			/** The order item product. @var \WC_Order_Item_Product $item */
			$product = $item->get_product();

			if ( ! $product ) {
				$this->logger->warning(
					'Product not found for order item',
					array(
						'order_id' => $order->get_id(),
						'item_id'  => $item->get_id(),
					)
				);
				continue;
			}

			$result = $this->ensure_product_exists( $product );
			if ( ! $result ) {
				$all_synced = false;
				$this->logger->error(
					'Failed to sync product for order',
					array(
						'order_id'     => $order->get_id(),
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
					)
				);
			}
		}

		return $all_synced;
	}

	/**
	 * Fallback method to sync products individually when batch fails or is async.
	 *
	 * @param array<\WC_Product> $products       Array of WooCommerce products to sync.
	 * @param int                $already_synced Count of products already synced.
	 * @return array{synced: int, failed: int, results: array} Sync results with counts and product details.
	 */
	private function fallback_to_individual_sync( array $products, int $already_synced = 0 ): array {
		$synced_count = 0;
		$failed_count = 0;
		$results      = array();

		$this->logger->info(
			'Syncing products individually',
			array( 'count' => count( $products ) )
		);

		foreach ( $products as $product ) {
			$result = $this->create_product( $product );

			if ( $result ) {
				++$synced_count;
				$results[] = array(
					'product_id' => $product->get_id(),
					'success'    => true,
					'uuid'       => $result['uuid'] ?? '',
				);
			} else {
				++$failed_count;
				$results[] = array(
					'product_id' => $product->get_id(),
					'success'    => false,
				);
			}
		}

		return array(
			'synced'  => $already_synced + $synced_count,
			'failed'  => $failed_count,
			'results' => $results,
		);
	}

	/**
	 * Batch sync multiple products to Leat.
	 *
	 * Attempts to use the batch API endpoint for efficiency. If the batch endpoint
	 * returns an asynchronous "processing" status or fails, automatically falls back
	 * to individual API calls to ensure immediate results.
	 *
	 * @param array<\WC_Product> $products Array of WooCommerce products to sync.
	 * @return array{synced: int, failed: int, results: array} Sync results with counts and product details.
	 */
	public function batch_sync_products( array $products ): array {
		$products_to_create = array();
		$products_map       = array(); // Map external_identifier to WC_Product for post-processing.
		$already_synced     = 0;

		// First pass: filter out products that already have UUIDs.
		foreach ( $products as $product ) {
			if ( ! $product instanceof \WC_Product ) {
				$this->logger->warning( 'Invalid product object in batch sync', array( 'product' => $product ) );
				continue;
			}

			$stored_uuid = $product->get_meta( '_leat_product_uuid' );
			if ( ! empty( $stored_uuid ) ) {
				// Product already synced, skip it.
				++$already_synced;
				$this->logger->info(
					'Product already has Leat UUID, skipping batch sync',
					array(
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
						'leat_uuid'    => $stored_uuid,
					)
				);
				continue;
			}

			// Transform the product and add to batch.
			$product_data                         = $this->transform_product( $product );
			$external_identifier                  = $product_data['external_identifier'];
			$products_to_create[]                 = $product_data;
			$products_map[ $external_identifier ] = $product;
		}

		// If nothing to create, return early.
		if ( empty( $products_to_create ) ) {
			$this->logger->info( 'No products to batch create', array( 'already_synced' => $already_synced ) );
			return array(
				'synced'  => $already_synced,
				'failed'  => 0,
				'results' => array(),
			);
		}

		$this->logger->info(
			'Batch creating products in Leat',
			array(
				'count'          => count( $products_to_create ),
				'already_synced' => $already_synced,
			)
		);

		// Make batch API call.
		$result = $this->product_repository->batch_create( $products_to_create );

		if ( ! $result ) {
			$this->logger->error(
				'Failed to batch create products in Leat',
				array( 'count' => count( $products_to_create ) )
			);
			return array(
				'synced'  => $already_synced,
				'failed'  => count( $products_to_create ),
				'results' => array(),
			);
		}

		// Log the full response for debugging.
		$this->logger->info(
			'Batch create API response received',
			array(
				'response'      => $result,
				'response_type' => gettype( $result ),
			),
			true
		);

		// Check if the batch endpoint returned an async "processing" status.
		// If so, fall back to individual API calls.
		if ( isset( $result['status'] ) && 'processing' === $result['status'] ) {
			$this->logger->warning(
				'Batch endpoint returned async processing status, falling back to individual API calls',
				array( 'response' => $result )
			);

			// Fall back to individual sync.
			return $this->fallback_to_individual_sync( array_values( $products_map ), $already_synced );
		}

		// Process the results and store UUIDs.
		$synced_count = 0;
		$failed_count = 0;
		$results      = array();

		// The API response should contain a 'data' key with the created products.
		$created_products = $result['data'] ?? $result;

		// Check if this is an array of products.
		if ( ! is_array( $created_products ) ) {
			$this->logger->error(
				'Invalid batch create response format - not an array',
				array(
					'response'          => $result,
					'created_products'  => $created_products,
					'created_prod_type' => gettype( $created_products ),
				)
			);
			// Fall back to individual sync.
			return $this->fallback_to_individual_sync( array_values( $products_map ), $already_synced );
		}

		// Additional check: ensure we have product objects, not status strings.
		if ( empty( $created_products ) ) {
			$this->logger->warning(
				'Batch create returned empty products array',
				array( 'response' => $result )
			);
			// Fall back to individual sync.
			return $this->fallback_to_individual_sync( array_values( $products_map ), $already_synced );
		}

		foreach ( $created_products as $created_product ) {
			// Ensure the item is an array (product object).
			if ( ! is_array( $created_product ) ) {
				$this->logger->warning(
					'Batch response item is not an array',
					array(
						'item'      => $created_product,
						'item_type' => gettype( $created_product ),
					)
				);
				++$failed_count;
				continue;
			}

			$external_identifier = $created_product['external_identifier'] ?? '';

			if ( empty( $external_identifier ) || ! isset( $products_map[ $external_identifier ] ) ) {
				++$failed_count;
				$this->logger->warning(
					'Could not map batch response to WC product',
					array(
						'created_product'     => $created_product,
						'external_identifier' => $external_identifier,
						'available_ids'       => array_keys( $products_map ),
					)
				);
				continue;
			}

			$product = $products_map[ $external_identifier ];
			$uuid    = $created_product['uuid'] ?? '';

			if ( ! empty( $uuid ) ) {
				// Store the UUID in WooCommerce meta.
				$product->update_meta_data( '_leat_product_uuid', $uuid );
				$product->save();

				++$synced_count;

				$this->logger->info(
					'Successfully batch synced product',
					array(
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
						'leat_uuid'    => $uuid,
					)
				);

				$results[] = array(
					'product_id' => $product->get_id(),
					'success'    => true,
					'uuid'       => $uuid,
				);
			} else {
				++$failed_count;
				$this->logger->error(
					'Batch response missing UUID',
					array(
						'product_id'   => $product->get_id(),
						'product_name' => $product->get_name(),
					)
				);

				$results[] = array(
					'product_id' => $product->get_id(),
					'success'    => false,
				);
			}
		}

		return array(
			'synced'  => $already_synced + $synced_count,
			'failed'  => $failed_count,
			'results' => $results,
		);
	}
}
