<?php

namespace Leat\Infrastructure\Blocks;

/**
 * Manages global block functionality for Leat CRM.
 */
class BlocksManager {

	/**
	 * Initialize the blocks manager.
	 */
	public function init() {
		add_filter( 'block_categories_all', [ $this, 'add_block_category' ], 10, 2 );
	}

	/**
	 * Add custom block category for Leat blocks.
	 *
	 * @param array   $categories Array of block categories.
	 * @param WP_Post $post       Post being edited.
	 * @return array Modified categories.
	 */
	public function add_block_category( $categories, $post ) {
		// Check if our category already exists
		$found = false;
		foreach ( $categories as $category ) {
			if ( $category['slug'] === 'leat' ) {
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			// Add our category at the beginning
			array_unshift(
				$categories,
				[
					'slug'  => 'leat',
					'title' => __( 'Leat CRM', 'leat-crm' ),
					'icon'  => 'dashicons-groups',
				]
			);
		}

		return $categories;
	}
}
