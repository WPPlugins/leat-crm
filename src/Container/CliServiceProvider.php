<?php
/**
 * CLI services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Cli\CliRegistry;

/**
 * Provides CLI command services.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class CliServiceProvider extends AbstractServiceProvider {

	/**
	 * Register CLI services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// CLI command registry.
			CliRegistry::class => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Get services that should be initialized during bootstrap.
	 *
	 * @return array Array of service class names to initialize.
	 */
	public function get_bootstrap_services(): array {
		return array(
			CliRegistry::class,
		);
	}
}
