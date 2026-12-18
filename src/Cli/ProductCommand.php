<?php
/**
 * Product CLI command.
 *
 * @package Leat\Cli
 */

namespace Leat\Cli;

use WP_CLI;
use WP_CLI_Command;

/**
 * Manage Leat product data.
 *
 * @package Leat\Cli
 */
class ProductCommand extends WP_CLI_Command {

	/**
	 * Delete Leat UUID meta data from products.
	 *
	 * ## OPTIONS
	 *
	 * [--all]
	 * : Delete Leat UUID from all products.
	 *
	 * [--product-id=<product-id>]
	 * : Delete Leat UUID from a specific product.
	 *
	 * [--dry-run]
	 * : Show what would be deleted without actually deleting.
	 *
	 * ## EXAMPLES
	 *
	 *     # Delete Leat UUID from all products
	 *     wp leat product delete_uuid --all
	 *
	 *     # Delete Leat UUID from a specific product
	 *     wp leat product delete_uuid --product-id=123
	 *
	 *     # Preview what would be deleted
	 *     wp leat product delete_uuid --all --dry-run
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function delete_uuid( $args, $assoc_args ) {
		$all        = WP_CLI\Utils\get_flag_value( $assoc_args, 'all', false );
		$product_id = WP_CLI\Utils\get_flag_value( $assoc_args, 'product-id', false );
		$dry_run    = WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		if ( ! $all && ! $product_id ) {
			WP_CLI::error( 'Please specify either --all or --product-id' );
		}

		if ( $all && $product_id ) {
			WP_CLI::error( 'Cannot use both --all and --product-id at the same time' );
		}

		if ( $dry_run ) {
			WP_CLI::log( 'Running in dry-run mode. No data will be deleted.' );
		}

		if ( $product_id ) {
			// Handle single product.
			$this->delete_single_product_uuid( $product_id, $dry_run );
		} else {
			// Handle all products.
			$this->delete_all_product_uuids( $dry_run );
		}
	}

	/**
	 * Delete UUID from a single product.
	 *
	 * @param int  $product_id The product ID.
	 * @param bool $dry_run    Whether to run in dry-run mode.
	 */
	private function delete_single_product_uuid( $product_id, $dry_run ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			WP_CLI::error( sprintf( 'Product with ID %d not found.', $product_id ) );
		}

		$uuid = $product->get_meta( '_leat_product_uuid' );

		if ( empty( $uuid ) ) {
			WP_CLI::warning( sprintf( 'Product %d does not have a Leat UUID.', $product_id ) );
			return;
		}

		WP_CLI::log( sprintf( 'Product %d has Leat UUID: %s', $product_id, $uuid ) );

		if ( ! $dry_run ) {
			$product->delete_meta_data( '_leat_product_uuid' );
			$product->save();
			WP_CLI::success( sprintf( 'Deleted Leat UUID from product %d', $product_id ) );
		} else {
			WP_CLI::log( sprintf( 'Would delete Leat UUID from product %d', $product_id ) );
		}
	}

	/**
	 * Delete UUID from all products.
	 *
	 * @param bool $dry_run Whether to run in dry-run mode.
	 */
	private function delete_all_product_uuids( $dry_run ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id)
				FROM {$wpdb->postmeta}
				WHERE meta_key = %s",
				'_leat_product_uuid'
			)
		);

		if ( ! $count ) {
			WP_CLI::success( 'No products found with Leat UUID.' );
			return;
		}

		WP_CLI::log( sprintf( 'Found %d products with Leat UUID.', $count ) );

		if ( ! $dry_run ) {
			WP_CLI::confirm( sprintf( 'Are you sure you want to delete Leat UUID from %d products?', $count ) );
		}

		// Get products with Leat UUID in batches.
		$batch_size = 100;
		$offset     = 0;
		$deleted    = 0;

		$progress = \WP_CLI\Utils\make_progress_bar( 'Deleting Leat UUIDs', $count );

		while ( $offset < $count ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$product_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT post_id
					FROM {$wpdb->postmeta}
					WHERE meta_key = %s
					LIMIT %d OFFSET %d",
					'_leat_product_uuid',
					$batch_size,
					$offset
				)
			);

			foreach ( $product_ids as $product_id ) {
				$product = wc_get_product( $product_id );

				if ( $product ) {
					$uuid = $product->get_meta( '_leat_product_uuid' );

					if ( ! $dry_run ) {
						$product->delete_meta_data( '_leat_product_uuid' );
						$product->save();
					}

					++$deleted;

					WP_CLI::debug( sprintf( 'Deleted UUID %s from product %d', $uuid, $product_id ) );
				}

				$progress->tick();
			}

			$offset += $batch_size;
		}

		$progress->finish();

		if ( $dry_run ) {
			WP_CLI::success( sprintf( 'Would delete Leat UUID from %d products.', $deleted ) );
		} else {
			WP_CLI::success( sprintf( 'Deleted Leat UUID from %d products.', $deleted ) );
		}
	}

	/**
	 * List products with Leat UUID.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format. Accepts table, csv, json, yaml. Default: table
	 *
	 * ## EXAMPLES
	 *
	 *     # List all products with Leat UUID
	 *     wp leat product list_with_uuid
	 *
	 *     # List in JSON format
	 *     wp leat product list_with_uuid --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function list_with_uuid( $args, $assoc_args ) {
		global $wpdb;

		$format = WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID as product_id, p.post_title as product_name, pm.meta_value as leat_uuid
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND p.post_type IN ('product', 'product_variation')
				ORDER BY p.ID",
				'_leat_product_uuid'
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			WP_CLI::log( 'No products found with Leat UUID.' );
			return;
		}

		WP_CLI\Utils\format_items( $format, $results, array( 'product_id', 'product_name', 'leat_uuid' ) );
	}
}
