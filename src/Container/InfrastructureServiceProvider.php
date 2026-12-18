<?php
/**
 * Infrastructure services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Infrastructure\Formatters\ContactFormatter;
use Leat\Infrastructure\Formatters\GiftcardFormatter;
use Leat\Infrastructure\Formatters\OrderFormatter;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Infrastructure\Formatters\PromotionFormatter;
use Leat\Infrastructure\Formatters\RewardFormatter;
use Leat\Infrastructure\Formatters\TierFormatter;
use Leat\Infrastructure\Formatters\ReturnFormatter;
use Leat\Infrastructure\Formatters\VoucherFormatter;
use Leat\Infrastructure\Formatters\WPSpendRuleFormatter;
use Leat\Infrastructure\Formatters\WPPromotionRuleFormatter;
use Leat\Infrastructure\Formatters\WPEarnRuleFormatter;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Infrastructure\Lock\WordPressOperationLock;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Infrastructure\Repositories\WPSpendRuleRepository;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Infrastructure\Repositories\WPVoucherRepository;
use Leat\Infrastructure\Repositories\LeatVoucherRepository;
use Leat\Infrastructure\Services\SpendRuleCartItemResolver;
use Leat\Infrastructure\Services\WebhookManager;
use Leat\Infrastructure\Services\WooCommerceCouponManager;
use Leat\Infrastructure\Services\ReferralTrackingService;
use Leat\Infrastructure\Services\TouchpointScanner;
use Leat\Infrastructure\Services\WooCommerceAccountTab;
use Leat\Infrastructure\Services\PostTypeRegistrar;
use Leat\Infrastructure\Services\ShopValidity;
use Leat\Infrastructure\Services\ContentBlockManager;
use Leat\Infrastructure\Services\ContentBlockRenderer;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Services\CustomIconLibrary;
use Leat\Infrastructure\Services\EarnRuleIcons;
use Leat\Infrastructure\StoreApi\LeatCartExtension;

/**
 * Provides infrastructure layer services.
 *
 * This includes formatters, utilities, and other infrastructure components
 * that don't fit into domain or repository categories.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class InfrastructureServiceProvider extends AbstractServiceProvider {

	/**
	 * Register infrastructure services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// Formatters.
			ContactFormatter::class          => \Leat\Vendor\DI\autowire(),
			GiftcardFormatter::class         => \Leat\Vendor\DI\autowire(),
			OrderFormatter::class            => \Leat\Vendor\DI\autowire(),
			OrderResultFormatter::class      => \Leat\Vendor\DI\autowire(),
			PromotionFormatter::class        => \Leat\Vendor\DI\autowire(),
			RewardFormatter::class           => \Leat\Vendor\DI\autowire(),
			TierFormatter::class             => \Leat\Vendor\DI\autowire(),
			VoucherFormatter::class          => \Leat\Vendor\DI\autowire(),
			WPPromotionRuleFormatter::class  => \Leat\Vendor\DI\autowire(),
			WPSpendRuleFormatter::class      => \Leat\Vendor\DI\autowire(),
			WPEarnRuleFormatter::class       => \Leat\Vendor\DI\autowire(),
			ReturnFormatter::class           => \Leat\Vendor\DI\autowire(),
			// Repositories.
			WPPromotionRuleRepository::class => \Leat\Vendor\DI\autowire(),
			WPSpendRuleRepository::class     => \Leat\Vendor\DI\autowire(),
			WPContactRepository::class       => \Leat\Vendor\DI\autowire(),
			WPVoucherRepository::class       => \Leat\Vendor\DI\autowire(),
			LeatVoucherRepository::class     => \Leat\Vendor\DI\autowire(),
			// Services.
			ContactIdentityStore::class      => \Leat\Vendor\DI\autowire(),
			\Leat\Infrastructure\Services\CustomerLoyaltySnapshotStore::class => \Leat\Vendor\DI\autowire(),
			EarnRuleIcons::class             => \Leat\Vendor\DI\autowire(),
			CustomIconLibrary::class         => \Leat\Vendor\DI\autowire(),
			WebhookManager::class            => \Leat\Vendor\DI\autowire(),
			WooCommerceCouponManager::class  => \Leat\Vendor\DI\autowire(),
			SpendRuleCartItemResolver::class => \Leat\Vendor\DI\autowire(),
			ReferralTrackingService::class   => \Leat\Vendor\DI\autowire(),
			WooCommerceAccountTab::class     => \Leat\Vendor\DI\autowire(),
			TouchpointScanner::class         => \Leat\Vendor\DI\autowire(),
			PostTypeRegistrar::class         => \Leat\Vendor\DI\autowire(),
			ShopValidity::class              => \Leat\Vendor\DI\autowire(),
			ContentBlockManager::class       => \Leat\Vendor\DI\autowire(),
			ContentBlockRenderer::class      => \Leat\Vendor\DI\autowire(),
			LeatCartExtension::class         => \Leat\Vendor\DI\autowire(),
			OperationLockInterface::class    => \Leat\Vendor\DI\autowire( WordPressOperationLock::class ),
			ExpiringOptionLock::class        => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			ContactIdentityStore::class,
			// Clears the Customers list's stored points and tiers on a key change, connected or not.
			\Leat\Infrastructure\Services\CustomerLoyaltySnapshotStore::class,
			WebhookManager::class,
			// Deliberately NOT connection-dependent: the validity check must
			// keep running while the connection is degraded, or a repaired
			// shop selection could never clear the invalid verdict.
			ShopValidity::class,
			WooCommerceAccountTab::class,
			ReferralTrackingService::class,
			PostTypeRegistrar::class,
			EarnRuleIcons::class,
			CustomIconLibrary::class,
			ContentBlockManager::class,
			ContentBlockRenderer::class,
			LeatCartExtension::class,
		);
	}

	/**
	 * Bootstrap services that require a complete Leat connection.
	 *
	 * Local post types, content rendering, the account tab, and cart
	 * integration stay bootstrapped regardless of connection state.
	 *
	 * @return array
	 */
	public function get_connection_dependent_services(): array {
		return array(
			WebhookManager::class,
			ReferralTrackingService::class,
		);
	}
}
