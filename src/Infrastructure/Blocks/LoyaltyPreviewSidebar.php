<?php
/**
 * Loyalty Preview Sidebar
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;

/**
 * Loyalty Preview Sidebar
 *
 * Registers a plugin sidebar that allows editors to preview how loyalty blocks
 * render for different user types: guest, logged in (not enrolled), and enrolled.
 */
class LoyaltyPreviewSidebar extends AbstractBlock {

	/**
	 * Get the unique identifier for this component.
	 *
	 * @return string The component identifier.
	 */
	public function get_block_name(): string {
		return 'leat/loyalty-preview-sidebar';
	}

	/**
	 * Initialize the sidebar.
	 *
	 * @return void
	 */
	public function init(): void {
		parent::init();
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_sidebar_assets' ) );
	}

	/**
	 * Register scripts and styles for the sidebar.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Assets are registered in enqueue_sidebar_assets.
	}

	/**
	 * Enqueue sidebar assets.
	 *
	 * @return void
	 */
	public function enqueue_sidebar_assets(): void {
		wp_enqueue_script( 'leat-loyalty-preview-sidebar' );
		wp_enqueue_style( 'leat-loyalty-preview-sidebar' );
	}
}
