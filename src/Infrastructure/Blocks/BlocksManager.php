<?php
/**
 * Manages global block functionality for Leat CRM.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

/**
 * Manages global block functionality for Leat CRM.
 *
 * @package Leat\Infrastructure\Blocks
 */
class BlocksManager {

	/**
	 * Initialize the blocks manager.
	 */
	public function init() {
		add_filter( 'block_categories_all', array( $this, 'add_block_category' ), 30, 2 );
	}

	/**
	 * Add custom block category for Leat blocks.
	 *
	 * @param array $categories Array of block categories.
	 * @return array Modified categories.
	 */
	public function add_block_category( $categories ) {
		$found = false;

		foreach ( $categories as $category ) {
			if ( 'leat' === $category['slug'] ) {
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			array_unshift(
				$categories,
				array(
					'slug'  => 'leat',
					'title' => __( 'Leat', 'leat-crm' ),
					'icon'  => 'dashicons-groups',
				)
			);
		}

		return $categories;
	}
}
