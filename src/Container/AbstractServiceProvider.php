<?php
/**
 * Abstract base class for service providers.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Vendor\DI\Container;

/**
 * Abstract service provider for organizing dependency definitions.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
abstract class AbstractServiceProvider {

	/**
	 * Register services with the container.
	 *
	 * @return array Array of service definitions.
	 */
	abstract public function get_definitions(): array;

	/**
	 * Get services that should be initialized during bootstrap.
	 *
	 * @return array Array of service class names to initialize.
	 */
	public function get_bootstrap_services(): array {
		return array();
	}

	/**
	 * Get bootstrap services that require a complete Leat connection.
	 *
	 * Any class returned here must also appear in {@see get_bootstrap_services()}.
	 * While the site's Leat connection is incomplete (see
	 * {@see \Leat\Infrastructure\Services\ConnectionStatus}),
	 * {@see \Leat\Container::bootstrap_services()} skips initializing these
	 * services entirely.
	 *
	 * @return array Array of service class names that depend on the connection.
	 */
	public function get_connection_dependent_services(): array {
		return array();
	}

	/**
	 * Perform any additional setup after container is built.
	 *
	 * @param Container $container The built container instance.
	 * @return void
	 */
	public function boot( Container $container ): void {
		// Override in subclasses if needed.
	}
}
