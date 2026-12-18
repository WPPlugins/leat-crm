<?php
/**
 * Dependency injection container for the Leat plugin.
 *
 * @package Leat
 */

namespace Leat;

use Leat\Vendor\DI\Container as DIContainer;
use Leat\Vendor\DI\ContainerBuilder;
use Leat\Container\AdminServiceProvider;
use Leat\Container\ApiServiceProvider;
use Leat\Container\ApplicationServiceProvider;
use Leat\Container\BlockServiceProvider;
use Leat\Container\CliServiceProvider;
use Leat\Container\CoreServiceProvider;
use Leat\Container\DomainServiceProvider;
use Leat\Container\InfrastructureServiceProvider;
use Leat\Container\RepositoryServiceProvider;
use Leat\Container\RestServiceProvider;
use Leat\Infrastructure\Services\ConnectionStatus;

/**
 * Handles dependency injection for the plugin.
 *
 * @package Leat
 * @since 0.1.0
 */
class Container {

	/**
	 * The DI container instance.
	 *
	 * @var DIContainer
	 */
	private static ?DIContainer $container = null;

	/**
	 * Service providers.
	 *
	 * @var array
	 */
	private static array $service_providers = array();

	/**
	 * Get the container instance.
	 *
	 * @return DIContainer
	 */
	public static function get(): DIContainer {
		if ( null === self::$container ) {
			self::$container = self::build();
		}

		return self::$container;
	}

	/**
	 * Build and configure the container.
	 *
	 * @return DIContainer
	 */
	private static function build(): DIContainer {
		$builder = new ContainerBuilder();

		// Register service providers and collect definitions.
		self::register_service_providers();
		$definitions = self::collect_definitions();
		$builder->addDefinitions( $definitions );

		$container = $builder->build();

		// Boot service providers.
		self::boot_service_providers( $container );

		return $container;
	}

	/**
	 * Register all service providers.
	 *
	 * @return void
	 */
	private static function register_service_providers(): void {
		self::$service_providers = array(
			new CoreServiceProvider(),
			new ApiServiceProvider(),
			new AdminServiceProvider(),
			new BlockServiceProvider(),
			new CliServiceProvider(),
			new InfrastructureServiceProvider(),
			new RepositoryServiceProvider(),
			new ApplicationServiceProvider(),
			new DomainServiceProvider(),
			new RestServiceProvider(),
		);
	}

	/**
	 * Collect definitions from all service providers.
	 *
	 * @return array
	 */
	private static function collect_definitions(): array {
		$definitions = array();

		foreach ( self::$service_providers as $provider ) {
			$definitions = array_merge( $definitions, $provider->get_definitions() );
		}

		return $definitions;
	}

	/**
	 * Boot all service providers.
	 *
	 * @param DIContainer $container The container instance.
	 * @return void
	 */
	private static function boot_service_providers( DIContainer $container ): void {
		foreach ( self::$service_providers as $provider ) {
			$provider->boot( $container );
		}
	}

	/**
	 * Initialize services that need to be bootstrapped.
	 *
	 * Services a provider declares via {@see AbstractServiceProvider::get_connection_dependent_services()}
	 * are skipped entirely while the Leat connection is incomplete (see
	 * {@see ConnectionStatus}), so they never get instantiated or hooked in
	 * that state.
	 *
	 * @return void
	 */
	public static function bootstrap_services(): void {
		$container    = self::get();
		$is_connected = $container->get( ConnectionStatus::class )->is_connected();

		foreach ( self::$service_providers as $provider ) {
			$bootstrap_services   = $provider->get_bootstrap_services();
			$connection_dependent = $provider->get_connection_dependent_services();

			foreach ( $bootstrap_services as $service_class ) {
				if ( ! $is_connected && in_array( $service_class, $connection_dependent, true ) ) {
					continue;
				}

				$service = $container->get( $service_class );
				if ( method_exists( $service, 'init' ) ) {
					$service->init();
				}
			}
		}
	}

	/**
	 * Reset the container (useful for testing).
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$container = null;
	}
}
