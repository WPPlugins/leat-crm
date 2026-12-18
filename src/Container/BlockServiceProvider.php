<?php
/**
 * Block services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Infrastructure\Blocks\BlockRegistry;
use Leat\Infrastructure\Blocks\BlocksManager;
use Leat\Infrastructure\Blocks\GiftcardCouponIntegration;
use Leat\Infrastructure\Blocks\PointsDisplayIntegration;
use Leat\Infrastructure\Blocks\SpendRulesCheckoutIntegration;
use Leat\Infrastructure\Blocks\JoinProgramButton;
use Leat\Infrastructure\Blocks\AddToWalletButton;
use Leat\Infrastructure\Blocks\LoyaltyHeading;
use Leat\Infrastructure\Blocks\LoyaltyParagraph;
use Leat\Infrastructure\Blocks\LoyaltyPreviewSidebar;
use Leat\Infrastructure\Blocks\EarnRulesListBlock;
use Leat\Infrastructure\Blocks\SpendRulesListBlock;
use Leat\Infrastructure\Blocks\CouponsListBlock;
use Leat\Infrastructure\Blocks\GiftcardBalanceBlock;
use Leat\Infrastructure\Blocks\ReferralRewardsBlock;
use Leat\Infrastructure\Blocks\TiersListBlock;
use Leat\Infrastructure\Blocks\ProductPointsBlock;
use Leat\Infrastructure\Blocks\Patterns\PatternRegistry;
use Leat\Infrastructure\Blocks\Patterns\LoyaltyHeroWithImage;
use Leat\Infrastructure\Blocks\Patterns\EarnRulesSection;
use Leat\Infrastructure\Blocks\Patterns\SpendRulesSection;
use Leat\Infrastructure\Blocks\Patterns\ReferralSection;
use Leat\Infrastructure\Blocks\Patterns\CouponsListSection;
use Leat\Infrastructure\Blocks\Patterns\TiersSection;
use Leat\Infrastructure\Blocks\Patterns\CompleteDashboard;

/**
 * Provides block-related services.
 *
 * This service provider handles registration of all blocks and block integrations.
 *
 * @package Leat\Container
 * @since 1.5.3
 */
class BlockServiceProvider extends AbstractServiceProvider {

	/**
	 * Register block services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// Block Manager and Registry.
			BlocksManager::class                 => \Leat\Vendor\DI\autowire(),
			BlockRegistry::class                 => \Leat\Vendor\DI\autowire(),

			// Individual blocks - managed by BlockRegistry.
			GiftcardCouponIntegration::class     => \Leat\Vendor\DI\autowire(),
			PointsDisplayIntegration::class      => \Leat\Vendor\DI\autowire(),
			SpendRulesCheckoutIntegration::class => \Leat\Vendor\DI\autowire(),
			JoinProgramButton::class             => \Leat\Vendor\DI\autowire(),
			AddToWalletButton::class             => \Leat\Vendor\DI\autowire(),
			LoyaltyHeading::class                => \Leat\Vendor\DI\autowire(),
			LoyaltyParagraph::class              => \Leat\Vendor\DI\autowire(),
			LoyaltyPreviewSidebar::class         => \Leat\Vendor\DI\autowire(),
			EarnRulesListBlock::class            => \Leat\Vendor\DI\autowire(),
			SpendRulesListBlock::class           => \Leat\Vendor\DI\autowire(),
			CouponsListBlock::class              => \Leat\Vendor\DI\autowire(),
			GiftcardBalanceBlock::class          => \Leat\Vendor\DI\autowire(),
			ReferralRewardsBlock::class          => \Leat\Vendor\DI\autowire(),
			TiersListBlock::class                => \Leat\Vendor\DI\autowire(),
			ProductPointsBlock::class            => \Leat\Vendor\DI\autowire(),

			// Patterns.
			PatternRegistry::class               => \Leat\Vendor\DI\autowire(),
			LoyaltyHeroWithImage::class          => \Leat\Vendor\DI\autowire(),
			EarnRulesSection::class              => \Leat\Vendor\DI\autowire(),
			SpendRulesSection::class             => \Leat\Vendor\DI\autowire(),
			ReferralSection::class               => \Leat\Vendor\DI\autowire(),
			CouponsListSection::class            => \Leat\Vendor\DI\autowire(),
			TiersSection::class                  => \Leat\Vendor\DI\autowire(),
			CompleteDashboard::class             => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Get services that should be bootstrapped.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			BlocksManager::class,
			BlockRegistry::class,
			PatternRegistry::class,
		);
	}
}
