<?php
/**
 * Application services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Application\Services\Syncing\PromotionsSync;
use Leat\Application\Services\Syncing\RewardsSync;
use Leat\Application\Services\Syncing\VouchersSync;
use Leat\Application\Services\CustomerAttributeSync;
use Leat\Application\Services\ContactCustomerSync;
use Leat\Application\Services\CustomerLoyaltyRefresh;
use Leat\Application\Services\CustomerTierCatalog;
use Leat\Application\Services\BirthdayService;
use Leat\Application\Services\NewCustomerService;
use Leat\Application\Services\OrderPointsDisplay;
use Leat\Application\Services\OrderReferralPrompt;
use Leat\Application\Services\PulseWidget;
use Leat\Application\Services\GiftcardOverviewService;
use Leat\Application\Services\PromotionStatsService;
use Leat\Application\Services\LoyaltyAnalyticsService;
use Leat\Application\Services\GiftcardRewardIssuer;
use Leat\Application\Services\OrderProcessor;
use Leat\Application\Services\OrderSyncReplayService;
use Leat\Application\Services\OrderReturnService;
use Leat\Application\Services\ReturnHandler;
use Leat\Application\Services\OrderLock;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Application\Services\RewardPointsReturnService;
use Leat\Application\Services\OrderEditPointsAdjuster;
use Leat\Application\Services\GiftcardManager;
use Leat\Application\Services\PendingLeatActions;
use Leat\Application\Services\RewardStatusRecorder;
use Leat\Application\Services\CheckoutOptInService;
use Leat\Application\Services\MarketingConsentService;
use Leat\Application\Services\EarnRuleAwarder;
use Leat\Application\Services\EarnRuleTierGate;
use Leat\Application\Services\CustomEventService;
use Leat\Application\Services\GiftcardCartLineEditor;
use Leat\Application\Services\GiftcardOutOfStockPrompt;
use Leat\Application\Services\GiftcardPersonalization;
use Leat\Application\Services\CustomAmountService;
use Leat\Application\Services\GiftcardProductConversion;
use Leat\Application\Services\GiftcardProductService;
use Leat\Application\Services\GiftcardProductType;
use Leat\Application\Services\RewardCouponRestrictions;
use Leat\Application\Services\PrepaidProductService;
use Leat\Application\Services\VoucherProductService;
use Leat\Application\Services\WpcMigration;
use Leat\Application\Services\RewardRefundService;
use Leat\Application\Services\RefundedRewardCouponGuard;
use Leat\Application\Services\RewardCouponCheckoutHold;
use Leat\Application\Services\RewardProductCartCleanup;

/**
 * Provides application layer services.
 *
 * This includes application services like syncing services and other
 * business logic components.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class ApplicationServiceProvider extends AbstractServiceProvider {

	/**
	 * Register application services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// Syncing services.
			PromotionsSync::class            => \Leat\Vendor\DI\autowire(),
			RewardsSync::class               => \Leat\Vendor\DI\autowire(),
			VouchersSync::class              => \Leat\Vendor\DI\autowire(),
			// Application services.
			CustomerAttributeSync::class     => \Leat\Vendor\DI\autowire(),
			ContactCustomerSync::class       => \Leat\Vendor\DI\autowire(),
			BirthdayService::class           => \Leat\Vendor\DI\autowire(),
			NewCustomerService::class        => \Leat\Vendor\DI\autowire(),
			// The same per-Order lock as the order-return services, so an award never runs alongside a return.
			OrderProcessor::class            => \Leat\Vendor\DI\autowire()->constructorParameter( 'order_lock', \Leat\Vendor\DI\get( OrderLock::class ) ),
			RewardStatusRecorder::class      => \Leat\Vendor\DI\autowire(),
			OrderPointsDisplay::class        => \Leat\Vendor\DI\autowire(),
			OrderReferralPrompt::class       => \Leat\Vendor\DI\autowire(),
			LoyaltyAnalyticsService::class   => \Leat\Vendor\DI\autowire(),
			GiftcardOverviewService::class   => \Leat\Vendor\DI\autowire(),
			PromotionStatsService::class     => \Leat\Vendor\DI\autowire(),
			GiftcardOutOfStockPrompt::class  => \Leat\Vendor\DI\autowire(),
			PulseWidget::class               => \Leat\Vendor\DI\autowire(),
			OrderSyncReplayService::class    => \Leat\Vendor\DI\autowire(),
			OrderReturnService::class        => \Leat\Vendor\DI\autowire()->constructorParameter( 'order_lock', \Leat\Vendor\DI\get( OrderLock::class ) ),
			// One per-Order lock for every order-return entry point; the service renews it before each Leat call.
			OrderLock::class                 => \Leat\Vendor\DI\autowire()->constructorParameter( 'lock', \Leat\Vendor\DI\get( ExpiringOptionLock::class ) ),
			ReturnHandler::class             => \Leat\Vendor\DI\autowire()->constructorParameter( 'order_lock', \Leat\Vendor\DI\get( OrderLock::class ) ),
			RewardPointsReturnService::class => \Leat\Vendor\DI\autowire()->constructorParameter( 'order_lock', \Leat\Vendor\DI\get( OrderLock::class ) ),
			// Refunds an unused reward from the customer page, under a lock on the reward reception.
			RewardRefundService::class       => \Leat\Vendor\DI\autowire()->constructorParameter( 'lock', \Leat\Vendor\DI\get( ExpiringOptionLock::class ) ),
			OrderEditPointsAdjuster::class   => \Leat\Vendor\DI\autowire()->constructorParameter( 'order_lock', \Leat\Vendor\DI\get( OrderLock::class ) ),
			GiftcardManager::class           => \Leat\Vendor\DI\autowire(),
			PendingLeatActions::class        => \Leat\Vendor\DI\autowire(),
			CheckoutOptInService::class      => \Leat\Vendor\DI\autowire(),
			MarketingConsentService::class   => \Leat\Vendor\DI\autowire(),
			GiftcardProductService::class    => \Leat\Vendor\DI\autowire(),
			GiftcardPersonalization::class   => \Leat\Vendor\DI\autowire(),
			GiftcardCartLineEditor::class    => \Leat\Vendor\DI\autowire(),
			GiftcardProductType::class       => \Leat\Vendor\DI\autowire(),
			GiftcardProductConversion::class => \Leat\Vendor\DI\autowire(),
			CustomAmountService::class       => \Leat\Vendor\DI\autowire(),
			WpcMigration::class              => \Leat\Vendor\DI\autowire(),
			PrepaidProductService::class     => \Leat\Vendor\DI\autowire(),
			VoucherProductService::class     => \Leat\Vendor\DI\autowire(),
			RewardCouponRestrictions::class  => \Leat\Vendor\DI\autowire(),
			RefundedRewardCouponGuard::class => \Leat\Vendor\DI\autowire(),
			RewardCouponCheckoutHold::class  => \Leat\Vendor\DI\autowire(),
			RewardProductCartCleanup::class  => \Leat\Vendor\DI\autowire(),
			EarnRuleAwarder::class           => \Leat\Vendor\DI\autowire(),
			EarnRuleTierGate::class          => \Leat\Vendor\DI\autowire(),
			CustomEventService::class        => \Leat\Vendor\DI\autowire(),
			GiftcardRewardIssuer::class      => \Leat\Vendor\DI\autowire(),
			CustomerLoyaltyRefresh::class    => \Leat\Vendor\DI\autowire(),
			CustomerTierCatalog::class       => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			// Syncing services.
			PromotionsSync::class,
			RewardsSync::class,
			VouchersSync::class,
			// Application services.
			CustomerAttributeSync::class,
			ContactCustomerSync::class,
			BirthdayService::class,
			NewCustomerService::class,
			OrderProcessor::class,
			OrderPointsDisplay::class,
			OrderReferralPrompt::class,
			PulseWidget::class,
			ReturnHandler::class,
			RewardPointsReturnService::class,
			OrderEditPointsAdjuster::class,
			GiftcardManager::class,
			// Not connection-gated: it keeps gift card actions pending while disconnected.
			PendingLeatActions::class,
			// Not connection-gated: it records the reward status an order reaches while disconnected too.
			RewardStatusRecorder::class,
			CheckoutOptInService::class,
			MarketingConsentService::class,
			GiftcardProductService::class,
			GiftcardOutOfStockPrompt::class,
			GiftcardPersonalization::class,
			GiftcardCartLineEditor::class,
			GiftcardProductType::class,
			GiftcardProductConversion::class,
			CustomAmountService::class,
			WpcMigration::class,
			PrepaidProductService::class,
			VoucherProductService::class,
			// Not connection-gated: issued reward coupons keep their restrictions while disconnected.
			RewardCouponRestrictions::class,
			// Not connection-gated: a refunded reward's coupon must stay unusable while disconnected.
			RefundedRewardCouponGuard::class,
			// Not connection-gated: issued reward coupons are used at checkout while disconnected too.
			RewardCouponCheckoutHold::class,
			RewardProductCartCleanup::class,
			CustomEventService::class,
			CustomerLoyaltyRefresh::class,
		);
	}

	/**
	 * Bootstrap services that require a complete Leat connection.
	 *
	 * CheckoutOptInService is deliberately excluded: it must keep recording
	 * the checkout marketing-consent metadata on orders even while
	 * disconnected, so that consent is available for later sync/recovery
	 * once the connection is completed.
	 *
	 * The gift card / prepaid / voucher *product* services are also deliberately
	 * excluded. Their init() registers customer-facing checkout guardrails
	 * (min/max amount validation, required-recipient-email validation and field
	 * rendering) and local order stamping alongside their outbound Leat calls.
	 * Skipping the whole service while the connection is incomplete (two-stage
	 * onboarding, key rotation, a cleared shop_uuid) would silently drop those
	 * guardrails on a live storefront and leave the resulting orders unstamped
	 * and unrecoverable. So these services stay initialized, and nothing they do
	 * reaches Leat without an API key: {@see \Leat\Api\Client} sends no request
	 * and throws {@see \Leat\Api\NotConnectedException}, which they handle as a
	 * call Leat refused. A key without a shop does send requests. Their
	 * loyalty-order sync recovery still runs through OrderProcessor, which
	 * remains connection-gated below.
	 *
	 * @return array
	 */
	public function get_connection_dependent_services(): array {
		return array(
			PromotionsSync::class,
			RewardsSync::class,
			VouchersSync::class,
			CustomerAttributeSync::class,
			ContactCustomerSync::class,
			NewCustomerService::class,
			OrderProcessor::class,
			OrderPointsDisplay::class,
			OrderReferralPrompt::class,
			PulseWidget::class,
			ReturnHandler::class,
			RewardPointsReturnService::class,
			OrderEditPointsAdjuster::class,
			GiftcardManager::class,
			MarketingConsentService::class,
			CustomEventService::class,
			CustomerLoyaltyRefresh::class,
		);
	}
}
