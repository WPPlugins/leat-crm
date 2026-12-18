<?php
/**
 * Block interface for standardizing block functionality.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

/**
 * Interface BlockInterface
 *
 * Defines the contract that all blocks must implement.
 * This ensures consistent initialization and registration patterns.
 *
 * @package Leat\Domain\Interfaces
 * @since 1.5.3
 */
interface BlockInterface {

	/**
	 * Initialize the block.
	 *
	 * This method should handle all necessary setup including:
	 * - Registering WordPress hooks
	 * - Setting up scripts and styles
	 * - Configuring any block-specific functionality
	 *
	 * @return void
	 */
	public function init(): void;

	/**
	 * Get the unique identifier for this block.
	 *
	 * This should return a unique string that identifies the block,
	 * typically in the format 'namespace/block-name'.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string;

	/**
	 * Register scripts and styles for the block.
	 *
	 * This method should handle the registration of all assets
	 * needed by the block, including editor and frontend assets.
	 *
	 * @return void
	 */
	public function register_assets(): void;
}
