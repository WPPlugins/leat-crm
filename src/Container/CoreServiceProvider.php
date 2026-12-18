<?php
/**
 * Core services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Logger;
use Leat\Settings;
use Leat\Utils\LocalizationHelper;
use Leat\Frontend\Frontend;
use Leat\Infrastructure\Services\ConnectionStatus;

/**
 * Provides core system services.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class CoreServiceProvider extends AbstractServiceProvider {

	/**
	 * Register core services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// Core system services.
			Logger::class             => \Leat\Vendor\DI\autowire(),
			Settings::class           => \Leat\Vendor\DI\autowire(),
			LocalizationHelper::class => \Leat\Vendor\DI\autowire(),
			Frontend::class           => \Leat\Vendor\DI\autowire(),
			ConnectionStatus::class   => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			Frontend::class,
		);
	}
}
