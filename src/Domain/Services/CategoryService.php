<?php
/**
 * Category service.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatCategoryRepositoryInterface;
use Leat\Logger;

/**
 * Class CategoryService
 *
 * Service for handling category synchronization between WooCommerce and Leat.
 *
 * @package Leat\Domain\Services
 */
class CategoryService {

	/**
	 * Category repository instance.
	 *
	 * @var LeatCategoryRepositoryInterface
	 */
	private $category_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatCategoryRepositoryInterface $category_repository The category repository.
	 */
	public function __construct( LeatCategoryRepositoryInterface $category_repository ) {
		$this->category_repository = $category_repository;
		$this->logger              = new Logger();
	}

	/**
	 * Ensure a WooCommerce category exists in Leat.
	 *
	 * @param int $category_id The WooCommerce category ID.
	 * @return array|null The category data from Leat or null on failure.
	 */
	public function ensure_category_exists( int $category_id ): ?array {
		$external_identifier = 'WC_' . (string) $category_id;

		// First check if we have a stored UUID in WordPress meta.
		$stored_uuid = get_term_meta( $category_id, '_leat_category_uuid', true );
		if ( ! empty( $stored_uuid ) ) {
			// We have a stored UUID, so the category should exist in Leat.
			$this->logger->info(
				'Category has stored Leat UUID',
				array(
					'category_id' => $category_id,
					'leat_uuid'   => $stored_uuid,
				)
			);
			return array(
				'uuid'                => $stored_uuid,
				'external_identifier' => $external_identifier,
			);
		}

		// Category doesn't exist, create it.
		return $this->create_category( $category_id );
	}

	/**
	 * Create a category in Leat from a WooCommerce category.
	 *
	 * @param int $category_id The WooCommerce category ID.
	 * @return array|null The created category data or null on failure.
	 */
	public function create_category( int $category_id ): ?array {
		try {
			$term = get_term( $category_id, 'product_cat' );
			if ( ! $term || is_wp_error( $term ) ) {
				$this->logger->error(
					'Category not found in WooCommerce',
					array( 'category_id' => $category_id )
				);
				return null;
			}

			$category_data = $this->transform_category( $term );

			// Log the category data being sent for debugging.
			$this->logger->info(
				'Sending category data to Leat API',
				array(
					'category_id'   => $category_id,
					'category_data' => $category_data,
				)
			);

			$result = $this->category_repository->create( $category_data );

			if ( ! $result ) {
				$this->logger->error(
					'Failed to create category in Leat',
					array(
						'category_id'   => $category_id,
						'category_name' => $term->name,
					)
				);
				return null;
			}

			// Store the Leat category UUID in WordPress meta.
			if ( isset( $result['uuid'] ) ) {
				update_term_meta( $category_id, '_leat_category_uuid', $result['uuid'] );
			}

			$this->logger->info(
				'Successfully created category in Leat',
				array(
					'category_id'   => $category_id,
					'category_name' => $term->name,
					'leat_uuid'     => $result['uuid'] ?? '',
				)
			);

			return $result;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while creating category: ' . $e->getMessage(),
				array(
					'category_id' => $category_id,
				)
			);
			return null;
		}
	}

	/**
	 * Transform WooCommerce category to Leat API format.
	 *
	 * @param \WP_Term $term The WooCommerce category term.
	 * @return array The transformed category data.
	 */
	private function transform_category( \WP_Term $term ): array {
		return array(
			'external_identifier' => 'WC_' . (string) $term->term_id,
			'name'                => $term->name,
		);
	}

	/**
	 * Sync all categories for a product.
	 *
	 * @param \WC_Product $product The WooCommerce product.
	 * @return array Array of category data with UUIDs.
	 */
	public function sync_product_categories( \WC_Product $product ): array {
		$category_ids      = $product->get_category_ids();
		$synced_categories = array();

		foreach ( $category_ids as $category_id ) {
			$result = $this->ensure_category_exists( $category_id );
			if ( $result && isset( $result['uuid'] ) ) {
				$synced_categories[] = array(
					'uuid' => $result['uuid'],
				);
			}
		}

		return $synced_categories;
	}
}
