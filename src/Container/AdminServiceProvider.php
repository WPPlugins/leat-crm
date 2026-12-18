<?php
/**
 * Admin services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Admin\Admin;
use Leat\Admin\ConnectionNotice;
use Leat\Admin\ShortcodeRemovalNotice;
use Leat\Admin\OrderActions;
use Leat\Admin\ProductActions;
use Leat\Admin\GlobalAdminScript;
use Leat\Admin\DebugToolbar;
use Leat\Admin\GiftcardOrderFilter;
use Leat\Admin\GiftcardSchedulePanel;
use Leat\Admin\LogsPage;
use Leat\Admin\UnreturnedRewardReceptions;
use Leat\Admin\WebhookOwnershipNotice;
use Leat\Admin\RewardStatusOverlapNotice;
use Leat\Admin\GiftcardRefusalNotice;
use Leat\Utils\LocalizationHelper;

/**
 * Provides admin-related services.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class AdminServiceProvider extends AbstractServiceProvider {

	/**
	 * Register admin services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			Admin::class                      => \Leat\Vendor\DI\autowire(),
			ConnectionNotice::class           => \Leat\Vendor\DI\autowire(),
			ShortcodeRemovalNotice::class     => \Leat\Vendor\DI\autowire(),
			ProductActions::class             => \Leat\Vendor\DI\autowire(),
			OrderActions::class               => \Leat\Vendor\DI\autowire(),
			GlobalAdminScript::class          => \Leat\Vendor\DI\autowire(),
			DebugToolbar::class               => \Leat\Vendor\DI\autowire(),
			GiftcardOrderFilter::class        => \Leat\Vendor\DI\autowire(),
			GiftcardSchedulePanel::class      => \Leat\Vendor\DI\autowire(),
			LogsPage::class                   => \Leat\Vendor\DI\autowire(),
			UnreturnedRewardReceptions::class => \Leat\Vendor\DI\autowire(),
			WebhookOwnershipNotice::class     => \Leat\Vendor\DI\autowire(),
			RewardStatusOverlapNotice::class  => \Leat\Vendor\DI\autowire(),
			GiftcardRefusalNotice::class      => \Leat\Vendor\DI\autowire(),
		);
	}

	/**
	 * Services that need to be initialized during bootstrap.
	 *
	 * @return array
	 */
	public function get_bootstrap_services(): array {
		return array(
			Admin::class,
			LocalizationHelper::class,
			ConnectionNotice::class,
			ShortcodeRemovalNotice::class,
			ProductActions::class,
			OrderActions::class,
			GlobalAdminScript::class,
			DebugToolbar::class,
			GiftcardOrderFilter::class,
			GiftcardSchedulePanel::class,
			LogsPage::class,
			UnreturnedRewardReceptions::class,
			WebhookOwnershipNotice::class,
			RewardStatusOverlapNotice::class,
			GiftcardRefusalNotice::class,
		);
	}
}
