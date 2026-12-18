<?php
/**
 * Repository services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Domain\Interfaces\AnalyticsDataRepositoryInterface;
use Leat\Infrastructure\Repositories\AnalyticsDataRepository;
use Leat\Domain\Interfaces\GiftcardOverviewRepositoryInterface;
use Leat\Infrastructure\Repositories\GiftcardOverviewRepository;
use Leat\Domain\Interfaces\PromotionSalesRepositoryInterface;
use Leat\Infrastructure\Repositories\PromotionSalesRepository;
use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Leat\Domain\Interfaces\LeatPrepaidRepositoryInterface;
use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatShopRepositoryInterface;
use Leat\Domain\Interfaces\LeatCategoryRepositoryInterface;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\Interfaces\LeatPromotionRepositoryInterface;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Domain\Interfaces\LeatVoucherRepositoryInterface;
use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\Interfaces\LeatLoyaltyTransactionRepositoryInterface;
use Leat\Domain\Interfaces\WPSpendRuleRepositoryInterface;
use Leat\Domain\Interfaces\RewardCouponRepositoryInterface;
use Leat\Infrastructure\Repositories\WPRewardCouponRepository;
use Leat\Domain\Interfaces\WPPromotionRuleRepositoryInterface;
use Leat\Domain\Interfaces\WPContactRepositoryInterface;
use Leat\Domain\Interfaces\WPPrepaidRepositoryInterface;
use Leat\Domain\Interfaces\WPGiftcardRepositoryInterface;
use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;

use Leat\Infrastructure\Repositories\LeatTierRepository;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Repositories\LeatShopRepository;
use Leat\Infrastructure\Repositories\LeatCategoryRepository;
use Leat\Infrastructure\Repositories\LeatGiftcardRepository;
use Leat\Infrastructure\Repositories\LeatOrderRepository;
use Leat\Infrastructure\Repositories\LeatOrderReturnRepository;
use Leat\Infrastructure\Repositories\LeatPrepaidRepository;
use Leat\Infrastructure\Repositories\LeatProductRepository;
use Leat\Infrastructure\Repositories\LeatPromotionRepository;
use Leat\Infrastructure\Repositories\LeatVoucherRepository;
use Leat\Infrastructure\Repositories\LeatRewardRepository;
use Leat\Infrastructure\Repositories\LeatCreditReceptionRepository;
use Leat\Infrastructure\Repositories\LeatLoyaltyTransactionRepository;
use Leat\Infrastructure\Repositories\WPSpendRuleRepository;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Infrastructure\Repositories\WPPrepaidRepository;
use Leat\Infrastructure\Repositories\WPGiftcardRepository;
use Leat\Infrastructure\Repositories\WPEarnRuleRepository;

/**
 * Provides repository services and their interfaces.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class RepositoryServiceProvider extends AbstractServiceProvider {

	/**
	 * Register repository services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// Leat API Repositories.
			LeatTierRepositoryInterface::class            => \Leat\Vendor\DI\autowire( LeatTierRepository::class ),
			LeatContactRepositoryInterface::class         => \Leat\Vendor\DI\autowire( LeatContactRepository::class ),
			LeatShopRepositoryInterface::class            => \Leat\Vendor\DI\autowire( LeatShopRepository::class ),
			LeatCategoryRepositoryInterface::class        => \Leat\Vendor\DI\autowire( LeatCategoryRepository::class ),
			LeatGiftcardRepositoryInterface::class        => \Leat\Vendor\DI\autowire( LeatGiftcardRepository::class ),
			LeatOrderRepositoryInterface::class           => \Leat\Vendor\DI\autowire( LeatOrderRepository::class ),
			LeatOrderReturnRepositoryInterface::class     => \Leat\Vendor\DI\autowire( LeatOrderReturnRepository::class ),
			RewardCouponRepositoryInterface::class        => \Leat\Vendor\DI\autowire( WPRewardCouponRepository::class ),
			LeatPrepaidRepositoryInterface::class         => \Leat\Vendor\DI\autowire( LeatPrepaidRepository::class ),
			LeatProductRepositoryInterface::class         => \Leat\Vendor\DI\autowire( LeatProductRepository::class ),
			LeatPromotionRepositoryInterface::class       => \Leat\Vendor\DI\autowire( LeatPromotionRepository::class ),
			LeatRewardRepositoryInterface::class          => \Leat\Vendor\DI\autowire( LeatRewardRepository::class ),
			LeatVoucherRepositoryInterface::class         => \Leat\Vendor\DI\autowire( LeatVoucherRepository::class ),
			LeatCreditReceptionRepositoryInterface::class => \Leat\Vendor\DI\autowire( LeatCreditReceptionRepository::class ),
			LeatLoyaltyTransactionRepositoryInterface::class => \Leat\Vendor\DI\autowire( LeatLoyaltyTransactionRepository::class ),

			// WordPress Repositories.
			AnalyticsDataRepositoryInterface::class       => \Leat\Vendor\DI\autowire( AnalyticsDataRepository::class ),
			GiftcardOverviewRepositoryInterface::class    => \Leat\Vendor\DI\autowire( GiftcardOverviewRepository::class ),
			PromotionSalesRepositoryInterface::class      => \Leat\Vendor\DI\autowire( PromotionSalesRepository::class ),
			WPSpendRuleRepositoryInterface::class         => \Leat\Vendor\DI\autowire( WPSpendRuleRepository::class ),
			WPPromotionRuleRepositoryInterface::class     => \Leat\Vendor\DI\autowire( WPPromotionRuleRepository::class ),
			WPContactRepositoryInterface::class           => \Leat\Vendor\DI\autowire( WPContactRepository::class ),
			WPPrepaidRepositoryInterface::class           => \Leat\Vendor\DI\autowire( WPPrepaidRepository::class ),
			WPGiftcardRepositoryInterface::class          => \Leat\Vendor\DI\autowire( WPGiftcardRepository::class ),
			WPEarnRuleRepositoryInterface::class          => \Leat\Vendor\DI\autowire( WPEarnRuleRepository::class ),

			// Customers list: order totals per page and the contact list's balance and tier.
			\Leat\Infrastructure\Repositories\CustomerOrderTotalsRepository::class => \Leat\Vendor\DI\autowire(),
			\Leat\Infrastructure\Repositories\LeatContactLoyaltyRepository::class => \Leat\Vendor\DI\autowire(),
		);
	}
}
