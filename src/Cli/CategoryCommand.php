<?php
/**
 * Category CLI command.
 *
 * @package Leat\Cli
 */

namespace Leat\Cli;

use WP_CLI;
use WP_CLI_Command;

/**
 * Manage Leat category data.
 *
 * @package Leat\Cli
 */
class CategoryCommand extends WP_CLI_Command {

	/**
	 * Delete Leat UUID meta data from categories.
	 *
	 * ## OPTIONS
	 *
	 * [--all]
	 * : Delete Leat UUID from all categories.
	 *
	 * [--category-id=<category-id>]
	 * : Delete Leat UUID from a specific category.
	 *
	 * [--dry-run]
	 * : Show what would be deleted without actually deleting.
	 *
	 * ## EXAMPLES
	 *
	 *     # Delete Leat UUID from all categories
	 *     wp leat category delete_uuid --all
	 *
	 *     # Delete Leat UUID from a specific category
	 *     wp leat category delete_uuid --category-id=123
	 *
	 *     # Preview what would be deleted
	 *     wp leat category delete_uuid --all --dry-run
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function delete_uuid( $args, $assoc_args ) {
		$all         = WP_CLI\Utils\get_flag_value( $assoc_args, 'all', false );
		$category_id = WP_CLI\Utils\get_flag_value( $assoc_args, 'category-id', false );
		$dry_run     = WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		if ( ! $all && ! $category_id ) {
			WP_CLI::error( 'Please specify either --all or --category-id' );
		}

		if ( $all && $category_id ) {
			WP_CLI::error( 'Cannot use both --all and --category-id at the same time' );
		}

		if ( $dry_run ) {
			WP_CLI::log( 'Running in dry-run mode. No data will be deleted.' );
		}

		if ( $category_id ) {
			// Handle single category.
			$this->delete_single_category_uuid( $category_id, $dry_run );
		} else {
			// Handle all categories.
			$this->delete_all_category_uuids( $dry_run );
		}
	}

	/**
	 * Delete UUID from a single category.
	 *
	 * @param int  $category_id The category ID.
	 * @param bool $dry_run     Whether to run in dry-run mode.
	 */
	private function delete_single_category_uuid( $category_id, $dry_run ) {
		$term = get_term( $category_id, 'product_cat' );

		if ( ! $term || is_wp_error( $term ) ) {
			WP_CLI::error( sprintf( 'Category with ID %d not found.', $category_id ) );
		}

		$uuid = get_term_meta( $category_id, '_leat_category_uuid', true );

		if ( empty( $uuid ) ) {
			WP_CLI::warning( sprintf( 'Category %d does not have a Leat UUID.', $category_id ) );
			return;
		}

		WP_CLI::log( sprintf( 'Category "%s" (ID: %d) has Leat UUID: %s', $term->name, $category_id, $uuid ) );

		if ( ! $dry_run ) {
			delete_term_meta( $category_id, '_leat_category_uuid' );
			WP_CLI::success( sprintf( 'Deleted Leat UUID from category %d', $category_id ) );
		} else {
			WP_CLI::log( sprintf( 'Would delete Leat UUID from category %d', $category_id ) );
		}
	}

	/**
	 * Delete UUID from all categories.
	 *
	 * @param bool $dry_run Whether to run in dry-run mode.
	 */
	private function delete_all_category_uuids( $dry_run ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT term_id)
				FROM {$wpdb->termmeta}
				WHERE meta_key = %s",
				'_leat_category_uuid'
			)
		);

		if ( ! $count ) {
			WP_CLI::success( 'No categories found with Leat UUID.' );
			return;
		}

		WP_CLI::log( sprintf( 'Found %d categories with Leat UUID.', $count ) );

		if ( ! $dry_run ) {
			WP_CLI::confirm( sprintf( 'Are you sure you want to delete Leat UUID from %d categories?', $count ) );
		}

		// Get categories with Leat UUID in batches.
		$batch_size = 100;
		$offset     = 0;
		$deleted    = 0;

		$progress = \WP_CLI\Utils\make_progress_bar( 'Deleting Leat UUIDs', $count );

		while ( $offset < $count ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$category_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT term_id
					FROM {$wpdb->termmeta}
					WHERE meta_key = %s
					LIMIT %d OFFSET %d",
					'_leat_category_uuid',
					$batch_size,
					$offset
				)
			);

			foreach ( $category_ids as $category_id ) {
				$term = get_term( $category_id, 'product_cat' );

				if ( $term && ! is_wp_error( $term ) ) {
					$uuid = get_term_meta( $category_id, '_leat_category_uuid', true );

					if ( ! $dry_run ) {
						delete_term_meta( $category_id, '_leat_category_uuid' );
					}

					++$deleted;

					WP_CLI::debug( sprintf( 'Deleted UUID %s from category "%s" (ID: %d)', $uuid, $term->name, $category_id ) );
				}

				$progress->tick();
			}

			$offset += $batch_size;
		}

		$progress->finish();

		if ( $dry_run ) {
			WP_CLI::success( sprintf( 'Would delete Leat UUID from %d categories.', $deleted ) );
		} else {
			WP_CLI::success( sprintf( 'Deleted Leat UUID from %d categories.', $deleted ) );
		}
	}

	/**
	 * List categories with Leat UUID.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format. Accepts table, csv, json, yaml. Default: table
	 *
	 * ## EXAMPLES
	 *
	 *     # List all categories with Leat UUID
	 *     wp leat category list_with_uuid
	 *
	 *     # List in JSON format
	 *     wp leat category list_with_uuid --format=json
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
				"SELECT t.term_id as category_id, t.name as category_name, tm.meta_value as leat_uuid
				FROM {$wpdb->terms} t
				INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
				INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
				WHERE tm.meta_key = %s
				AND tt.taxonomy = 'product_cat'
				ORDER BY t.term_id",
				'_leat_category_uuid'
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			WP_CLI::log( 'No categories found with Leat UUID.' );
			return;
		}

		WP_CLI\Utils\format_items( $format, $results, array( 'category_id', 'category_name', 'leat_uuid' ) );
	}
}
