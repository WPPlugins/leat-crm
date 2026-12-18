<?php
/**
 * Abstract base class for all Leat blocks.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Interfaces\BlockInterface;
use Leat\Settings;

/**
 * Abstract base class for blocks.
 *
 * Provides common functionality and utilities that all blocks can use,
 * while enforcing the BlockInterface contract.
 *
 * @package Leat\Infrastructure\Blocks
 * @since 1.5.3
 */
abstract class AbstractBlock implements BlockInterface {

	/**
	 * Settings instance for accessing plugin settings.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings The settings instance.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Initialize the block.
	 *
	 * Default implementation that calls register_assets and sets up common hooks.
	 * Child classes can override this method to add additional initialization.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_assets' ) );
	}

	/**
	 * Get the plugin directory path.
	 *
	 * @param string $path Optional path to append.
	 * @return string The full path.
	 */
	protected function get_plugin_path( string $path = '' ): string {
		return LEAT_PLUGIN_DIR . ltrim( $path, '/' );
	}

	/**
	 * Add localized data to a script.
	 *
	 * @param string $handle The script handle.
	 * @param string $name   The object name.
	 * @param array  $data   The data to localize.
	 * @return void
	 */
	protected function localize_script( string $handle, string $name, array $data ): void {
		wp_localize_script( $handle, $name, $data );
	}

	/**
	 * Check if a block exists on the current page.
	 *
	 * @param string $block_name The block name to check for.
	 * @return bool True if block exists, false otherwise.
	 */
	protected function has_block( string $block_name ): bool {
		return has_block( $block_name );
	}

	/**
	 * Check if we're in the WordPress admin.
	 *
	 * @return bool True if in admin, false otherwise.
	 */
	protected function is_admin(): bool {
		return is_admin();
	}

	/**
	 * Get all plugin settings as an array.
	 *
	 * @param bool $with_defaults Whether to include default values.
	 * @return array The plugin settings.
	 */
	protected function get_plugin_settings( bool $with_defaults = false ): array {
		// Values only: blocks show no select choices.
		$settings = $this->settings->get_all_settings( $with_defaults, false );

		if ( ! $settings ) {
			return array();
		}

		return array_reduce(
			$settings,
			function ( $carry, $item ) {
				$carry[ $item['id'] ] = $item['value'];
				return $carry;
			},
			array()
		);
	}

	/**
	 * Determine enrollment status from contact data.
	 *
	 * Provides a consistent way to determine user enrollment status across all blocks.
	 *
	 * @param array|null $contact Contact data or null.
	 * @return string One of: 'guest', 'loggedInNotEnrolled', 'enrolled'.
	 */
	protected function determine_enrollment_status( ?array $contact ): string {
		if ( ! is_user_logged_in() ) {
			return 'guest';
		}

		if ( $contact && isset( $contact['uuid'] ) ) {
			return 'enrolled';
		}

		return 'loggedInNotEnrolled';
	}
}
