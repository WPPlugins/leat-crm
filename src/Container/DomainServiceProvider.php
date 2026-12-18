<?php
/**
 * Domain services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Domain\Interfaces\ReferralCodeProviderInterface;
use Leat\Infrastructure\Services\WordPressReferralCodeProvider;
use Leat\Domain\Services\OrderService;
use Leat\Domain\Services\ProductService;
use Leat\Domain\Services\CategoryService;
use Leat\Domain\Services\OrderAmountCalculator;
use Leat\Domain\Services\RewardReturnCalculator;

/**
 * Provides domain layer services.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class DomainServiceProvider extends AbstractServiceProvider {

	/**
	 * Register domain services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			ReferralCodeProviderInterface::class => \Leat\Vendor\DI\autowire( WordPressReferralCodeProvider::class ),
			CategoryService::class               => \Leat\Vendor\DI\autowire(),
			ProductService::class                => \Leat\Vendor\DI\autowire(),
			OrderAmountCalculator::class         => \Leat\Vendor\DI\autowire(),
			RewardReturnCalculator::class        => \Leat\Vendor\DI\autowire(),
			OrderService::class                  => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array();
	}
}
