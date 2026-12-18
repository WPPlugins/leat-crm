<?php
/**
 * Abstract base class for WooCommerce block integrations.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;
use Leat\Settings;

/**
 * Abstract base class for WooCommerce block integrations.
 *
 * Provides common functionality for WooCommerce Blocks integrations
 * while implementing the required IntegrationInterface.
 *
 * @package Leat\Infrastructure\Blocks
 * @since 1.5.3
 */
abstract class AbstractWooCommerceBlockIntegration extends AbstractBlock implements IntegrationInterface {

	/**
	 * Initialize the integration.
	 *
	 * Sets up the necessary hooks for WooCommerce Blocks integration.
	 *
	 * @return void
	 */
	public function initialize(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 10 );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_block_assets' ) );
	}

	/**
	 * Enqueue assets when blocks are present.
	 *
	 * Override this method to define when your integration assets should be loaded.
	 *
	 * @return void
	 */
	public function enqueue_block_assets(): void {
		// Default implementation - child classes should override.
	}

	/**
	 * Returns an array of script handles to enqueue in the admin context.
	 *
	 * Default implementation returns empty array.
	 * Override if your integration needs admin scripts.
	 *
	 * @return string[]
	 */
	public function get_script_handles_for_admin(): array {
		return array();
	}

	/**
	 * Returns an array of script handles to enqueue in the editor context.
	 *
	 * Default implementation returns empty array.
	 * Override if your integration needs editor scripts.
	 *
	 * @return string[]
	 */
	public function get_editor_script_handles(): array {
		return array();
	}

	/**
	 * An array of key, value pairs of data made available to the block on the client side.
	 *
	 * Default implementation returns empty array.
	 * Override to provide data to your integration's frontend scripts.
	 *
	 * @return array
	 */
	public function get_script_data(): array {
		return array();
	}

	/**
	 * Check if we should load assets based on current page context.
	 *
	 * @param array $required_blocks Optional. Array of block names that must be present.
	 * @return bool True if assets should be loaded, false otherwise.
	 */
	protected function should_load_assets( array $required_blocks = array() ): bool {
		// Check if we're on cart or checkout pages.
		$is_cart_checkout = ( function_exists( 'is_cart' ) && is_cart() ) ||
							( function_exists( 'is_checkout' ) && is_checkout() );

		// Check if required blocks are present.
		$has_required_blocks = empty( $required_blocks );
		if ( ! empty( $required_blocks ) ) {
			foreach ( $required_blocks as $block_name ) {
				if ( $this->has_block( $block_name ) ) {
					$has_required_blocks = true;
					break;
				}
			}
		}

		return $is_cart_checkout || $has_required_blocks;
	}

	/**
	 * Create a nonce for AJAX requests.
	 *
	 * @param string $action The action name for the nonce.
	 * @return string The nonce value.
	 */
	protected function create_nonce( string $action ): string {
		return wp_create_nonce( $action );
	}

	/**
	 * Get the admin AJAX URL.
	 *
	 * @return string The admin AJAX URL.
	 */
	protected function get_ajax_url(): string {
		return admin_url( 'admin-ajax.php' );
	}
}
