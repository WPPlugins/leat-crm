<?php
/**
 * REST services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Rest\AuthEndpoint;
use Leat\Rest\SettingsEndpoint;
use Leat\Rest\PromotionRulesEndpoint;
use Leat\Rest\EarnRulesEndpoint;
use Leat\Rest\CustomersEndpoint;
use Leat\Rest\CouponsEndpoint;
use Leat\Rest\ContactEndpoint;
use Leat\Rest\EnrollmentEndpoint;
use Leat\Rest\GiftcardsEndpoint;
use Leat\Rest\GiftcardSessionEndpoint;
use Leat\Rest\PointsCalculationEndpoint;
use Leat\Rest\SpendRulesEndpoint;
use Leat\Rest\TiersEndpoint;
use Leat\Rest\WCCategoriesSearchEndpoint;
use Leat\Rest\WCProductsSearchEndpoint;
use Leat\Rest\WebhooksEndpoint;
use Leat\Rest\ShopsEndpoint;
use Leat\Rest\SyncEndpoint;
use Leat\Rest\OnboardingEndpoint;
use Leat\Rest\CustomIconsEndpoint;
use Leat\Rest\AnalyticsEndpoint;
use Leat\Rest\GiftcardOverviewEndpoint;
use Leat\Rest\TouchpointsEndpoint;
use Leat\Rest\PromotionStatsEndpoint;
use Leat\Rest\RewardRefundEndpoint;

/**
 * Provides REST API endpoint services.
 *
 * This provider handles all REST API endpoints for the plugin,
 * ensuring they are properly registered and initialized.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class RestServiceProvider extends AbstractServiceProvider {

	/**
	 * Register REST endpoint services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// REST API Endpoints.
			AuthEndpoint::class               => \Leat\Vendor\DI\autowire(),
			SettingsEndpoint::class           => \Leat\Vendor\DI\autowire(),
			PromotionRulesEndpoint::class     => \Leat\Vendor\DI\autowire(),
			EarnRulesEndpoint::class          => \Leat\Vendor\DI\autowire(),
			CustomersEndpoint::class          => \Leat\Vendor\DI\autowire(),
			CouponsEndpoint::class            => \Leat\Vendor\DI\autowire(),
			ContactEndpoint::class            => \Leat\Vendor\DI\autowire(),
			EnrollmentEndpoint::class         => \Leat\Vendor\DI\autowire(),
			GiftcardsEndpoint::class          => \Leat\Vendor\DI\autowire(),
			GiftcardSessionEndpoint::class    => \Leat\Vendor\DI\autowire(),
			PointsCalculationEndpoint::class  => \Leat\Vendor\DI\autowire(),
			SpendRulesEndpoint::class         => \Leat\Vendor\DI\autowire(),
			TiersEndpoint::class              => \Leat\Vendor\DI\autowire(),
			WCCategoriesSearchEndpoint::class => \Leat\Vendor\DI\autowire(),
			WCProductsSearchEndpoint::class   => \Leat\Vendor\DI\autowire(),
			WebhooksEndpoint::class           => \Leat\Vendor\DI\autowire(),
			ShopsEndpoint::class              => \Leat\Vendor\DI\autowire(),
			SyncEndpoint::class               => \Leat\Vendor\DI\autowire(),
			OnboardingEndpoint::class         => \Leat\Vendor\DI\autowire(),
			CustomIconsEndpoint::class        => \Leat\Vendor\DI\autowire(),
			AnalyticsEndpoint::class          => \Leat\Vendor\DI\autowire(),
			GiftcardOverviewEndpoint::class   => \Leat\Vendor\DI\autowire(),
			TouchpointsEndpoint::class        => \Leat\Vendor\DI\autowire(),
			PromotionStatsEndpoint::class     => \Leat\Vendor\DI\autowire(),
			RewardRefundEndpoint::class       => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * All REST endpoints need to be initialized to register their routes.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			AuthEndpoint::class,
			SettingsEndpoint::class,
			PromotionRulesEndpoint::class,
			EarnRulesEndpoint::class,
			CustomersEndpoint::class,
			CouponsEndpoint::class,
			ContactEndpoint::class,
			EnrollmentEndpoint::class,
			GiftcardsEndpoint::class,
			GiftcardSessionEndpoint::class,
			PointsCalculationEndpoint::class,
			SpendRulesEndpoint::class,
			TiersEndpoint::class,
			WCCategoriesSearchEndpoint::class,
			WCProductsSearchEndpoint::class,
			WebhooksEndpoint::class,
			ShopsEndpoint::class,
			SyncEndpoint::class,
			OnboardingEndpoint::class,
			CustomIconsEndpoint::class,
			AnalyticsEndpoint::class,
			GiftcardOverviewEndpoint::class,
			TouchpointsEndpoint::class,
			PromotionStatsEndpoint::class,
			RewardRefundEndpoint::class,
		);
	}
}
