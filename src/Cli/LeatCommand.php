<?php
/**
 * General Leat CLI command.
 *
 * @package Leat\Cli
 */

namespace Leat\Cli;

use WP_CLI;
use WP_CLI_Command;

/**
 * General Leat data management commands.
 *
 * @package Leat\Cli
 */
class LeatCommand extends WP_CLI_Command {

	/**
	 * Delete all Leat UUID meta data from products and categories.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Show what would be deleted without actually deleting.
	 *
	 * ## EXAMPLES
	 *
	 *     # Delete all Leat UUIDs
	 *     wp leat delete-all-uuids
	 *
	 *     # Preview what would be deleted
	 *     wp leat delete-all-uuids --dry-run
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function delete_all_uuids( $args, $assoc_args ) {
		$dry_run = WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		if ( $dry_run ) {
			WP_CLI::log( 'Running in dry-run mode. No data will be deleted.' );
		}

		WP_CLI::log( 'Processing products and categories...' );
		WP_CLI::log( '' );

		// Delete product UUIDs.
		WP_CLI::log( '=== Products ===' );
		WP_CLI::runcommand(
			'leat product delete_uuid --all' . ( $dry_run ? ' --dry-run' : '' ),
			array(
				'return' => false,
				'launch' => false,
			)
		);

		WP_CLI::log( '' );

		// Delete category UUIDs.
		WP_CLI::log( '=== Categories ===' );
		WP_CLI::runcommand(
			'leat category delete_uuid --all' . ( $dry_run ? ' --dry-run' : '' ),
			array(
				'return' => false,
				'launch' => false,
			)
		);

		WP_CLI::log( '' );
		WP_CLI::success( 'Completed processing all Leat UUIDs.' );
	}

	/**
	 * List all Leat UUID meta data from products and categories.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format. Accepts table, csv, json, yaml. Default: table
	 *
	 * ## EXAMPLES
	 *
	 *     # List all Leat UUIDs
	 *     wp leat list-all-uuids
	 *
	 *     # List in JSON format
	 *     wp leat list-all-uuids --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function list_all_uuids( $args, $assoc_args ) {
		global $wpdb;

		$format = WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			"
			SELECT
				'product' as type,
				p.ID as id,
				p.post_title as name,
				pm.meta_value as leat_uuid
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
			WHERE pm.meta_key = '_leat_product_uuid'
			AND p.post_type IN ('product', 'product_variation')

			UNION ALL

			SELECT
				'category' as type,
				t.term_id as id,
				t.name as name,
				tm.meta_value as leat_uuid
			FROM {$wpdb->terms} t
			INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
			INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
			WHERE tm.meta_key = '_leat_category_uuid'
			AND tt.taxonomy = 'product_cat'

			ORDER BY type, id
			",
			ARRAY_A
		);

		if ( empty( $results ) ) {
			WP_CLI::log( 'No Leat UUIDs found.' );
			return;
		}

		// Add summary.
		$product_count  = 0;
		$category_count = 0;

		foreach ( $results as $result ) {
			if ( 'product' === $result['type'] ) {
				++$product_count;
			} else {
				++$category_count;
			}
		}

		WP_CLI::log( sprintf( 'Found %d Leat UUIDs:', count( $results ) ) );
		WP_CLI::log( sprintf( '- Products: %d', $product_count ) );
		WP_CLI::log( sprintf( '- Categories: %d', $category_count ) );
		WP_CLI::log( '' );

		WP_CLI\Utils\format_items( $format, $results, array( 'type', 'id', 'name', 'leat_uuid' ) );
	}
}
