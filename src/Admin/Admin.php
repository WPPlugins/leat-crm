<?php
/**
 * Admin functionality for the Leat plugin.
 *
 * @package Leat
 */

namespace Leat\Admin;

use Leat\Application\Services\CustomerEngagement;
use Leat\Application\Services\PendingLeatActions;
use Leat\Infrastructure\Constants\SettingsDefinitions;
use Leat\Infrastructure\Services\CustomIconLibrary;
use Leat\Infrastructure\Services\EarnRuleIcons;
use Leat\Api\Client;
use Leat\FeatureFlags;
use Leat\Settings;
use Leat\Traits\ScriptLocalization;
use Leat\Utils;
use Leat\Utils\Common;
use Leat\Utils\LocalizationHelper;

/**
 * Handles WordPress admin integration.
 *
 * @since 0.1.0
 */
class Admin {

	use ScriptLocalization;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Localization helper instance.
	 *
	 * @var LocalizationHelper
	 */
	private LocalizationHelper $localization_helper;

	/**
	 * Earn rule icon registry bridge.
	 *
	 * @var EarnRuleIcons
	 */
	private EarnRuleIcons $earn_rule_icons;

	/**
	 * Reward receptions whose credits were not returned.
	 *
	 * @var UnreturnedRewardReceptions
	 */
	private UnreturnedRewardReceptions $unreturned_reward_receptions;

	/**
	 * Leat work waiting in Action Scheduler.
	 *
	 * @var PendingLeatActions
	 */
	private PendingLeatActions $pending_leat_actions;

	/**
	 * Section of the documentation site that hosts WordPress plugin guides.
	 *
	 * Concatenated with {@see LEAT_DOCS_URL} to produce absolute links.
	 */
	private const DOCS_PLUGIN_PATH = '/wordpress-plugin';

	/**
	 * The Leat dashboard's earn rules page.
	 */
	private const LEAT_EARN_RULES_URL = 'https://business.leat.com/loyalty/earn-rules';

	/**
	 * Where rewards are created in the Leat dashboard.
	 */
	private const LEAT_REWARDS_URL = 'https://business.leat.com/loyalty/rewards?tab=overview';

	/**
	 * Build an absolute URL to a documentation page.
	 *
	 * @param string $slug Page slug under the WordPress plugin section
	 *                     (e.g. "earn-rules", or "gift-cards#an-anchor"). Empty string returns the section root.
	 * @return string
	 */
	public static function docs_url( string $slug = '' ): string {
		$base = rtrim( LEAT_DOCS_URL, '/' ) . self::DOCS_PLUGIN_PATH;
		return '' === $slug ? $base : $base . '/' . ltrim( $slug, '/' );
	}

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 * @param Settings                   $settings Settings instance.
	 * @param LocalizationHelper         $localization_helper Localization helper instance.
	 * @param EarnRuleIcons              $earn_rule_icons Earn rule icon registry bridge.
	 * @param UnreturnedRewardReceptions $unreturned_reward_receptions Reward receptions whose credits were not returned.
	 * @param PendingLeatActions         $pending_leat_actions Leat work waiting in Action Scheduler.
	 */
	public function __construct( Settings $settings, LocalizationHelper $localization_helper, EarnRuleIcons $earn_rule_icons, UnreturnedRewardReceptions $unreturned_reward_receptions, PendingLeatActions $pending_leat_actions ) {
		$this->settings                     = $settings;
		$this->localization_helper          = $localization_helper;
		$this->earn_rule_icons              = $earn_rule_icons;
		$this->unreturned_reward_receptions = $unreturned_reward_receptions;
		$this->pending_leat_actions         = $pending_leat_actions;
	}

	/**
	 * The question the Disconnect button asks, with a warning when Leat work (gift card
	 * holds and sends, order and reward point returns) is still waiting in Action
	 * Scheduler: it does not run while disconnected.
	 *
	 * @return string
	 */
	public function disconnect_confirmation(): string {
		$message = __( 'Disconnect this site from Leat? Your rewards and settings are kept, but this site stops talking to Leat until you enter an API key again.', 'leat-crm' );

		$pending = $this->pending_leat_actions->count();
		if ( $pending > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of scheduled Leat tasks waiting in the queue. */
				_n(
					'%d scheduled Leat task is still pending; it will not run while disconnected.',
					'%d scheduled Leat tasks are still pending; they will not run while disconnected.',
					$pending,
					'leat-crm'
				),
				$pending
			);
		}

		return $message;
	}

	/**
	 * Bootstraps admin hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_head', array( $this, 'maybe_disable_admin_notices' ), 1 );
		// Use high priority (100) to ensure we run after plugins that disable Gutenberg (like Classic Editor).
		// Also add the legacy filter for older Gutenberg plugin installations.
		add_filter( 'use_block_editor_for_post', array( $this, 'enforce_gutenberg_on_dashboard_page' ), 100, 2 );
		add_filter( 'gutenberg_can_edit_post', array( $this, 'enforce_gutenberg_on_dashboard_page' ), 100, 2 );
	}

	/**
	 * Adds the Leat settings page as a top-level menu item.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function add_settings_page(): void {
        // phpcs:ignore -- this is a base64 encoded SVG icon for the WP admin menu.
		$icon_svg = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(plugin_dir_path(dirname(__FILE__, 2)) . 'assets/images/menu-icon.svg'));

		add_menu_page(
			__( 'Leat', 'leat-crm' ),
			__( 'Leat', 'leat-crm' ),
			'manage_options',
			'leat',
			array( $this, 'render_settings_page' ),
			$icon_svg,
			99.999
		);

		// Shortcuts to the main pages from the WordPress menu (#298). The first one replaces the
		// "Leat" item WordPress repeats under its own menu; the others open a page of the same
		// screen. Logs and Content Blocks add themselves after these.
		add_submenu_page( 'leat', __( 'Home', 'leat-crm' ), __( 'Home', 'leat-crm' ), 'manage_options', 'leat', array( $this, 'render_settings_page' ) );
		foreach ( self::menu_shortcuts() as $route => $label ) {
			add_submenu_page( 'leat', $label, $label, 'manage_options', 'admin.php?page=leat#/' . $route );
		}
	}

	/**
	 * The pages the WordPress menu links to directly, besides Home.
	 *
	 * @return array<string, string> Route => menu label.
	 */
	public static function menu_shortcuts(): array {
		return array(
			'customers' => __( 'Customers', 'leat-crm' ),
			'settings'  => __( 'Settings', 'leat-crm' ),
		);
	}

	/**
	 * Render settings page markup.
	 *
	 * Outputs the Alpine.js-powered settings UI.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function render_settings_page(): void {
		$version         = LEAT_VERSION;
		$update_plugins  = get_site_transient( 'update_plugins' );
		$plugin_basename = plugin_basename( LEAT_PLUGIN_FILE );
		$latest_version  = $update_plugins->response[ $plugin_basename ]->new_version ?? null;
		?>
<div id="leat-settings" x-data="leatSettings" x-init="init()" x-cloak class="ls">

<!-- ── Plugin header bar ──────────────────────────────────────── -->
<header class="ls__hdr">
	<div class="ls__hdr-brand">
		<svg class="ls__hdr-logo" viewBox="326 292 1267 480" fill="none"><path d="M590.634 540.234C586.253 561.976 579.683 572.799 570.922 572.799C564.585 572.799 559.087 568.854 554.473 560.87C549.86 552.932 543.662 540.234 535.88 522.87C526.607 501.849 518.079 484.678 510.297 471.257C502.516 457.885 492.544 446.1 480.382 435.95C468.172 425.85 453.586 420.752 436.531 420.752C396.131 420.752 367.565 448.457 350.744 503.869C338.57 544.043 331.843 592.379 330.555 648.78C330.434 654.078 330.373 656.727 331.399 658.823C332.291 660.645 333.792 662.18 335.594 663.114C337.666 664.188 340.358 664.188 345.742 664.188H379.984C385.16 664.188 387.748 664.188 389.726 663.229C391.5 662.37 392.894 661.065 393.87 659.353C394.958 657.443 395.135 654.786 395.489 649.472C396.86 628.93 399.348 611.708 402.98 597.81C408.805 575.347 416.588 564.14 426.326 564.14C433.13 564.14 439.002 568.132 443.848 576.069C448.693 584.054 455.265 597.426 463.558 616.282C476.234 647.403 489.374 671.838 502.982 689.587C516.634 707.336 535.135 716.187 558.481 716.187C597.949 716.187 625.536 688.673 641.38 633.646C652.875 593.602 659.307 545.116 660.648 488.189C660.774 482.875 660.836 480.217 659.811 478.12C658.918 476.295 657.42 474.76 655.616 473.825C653.543 472.751 650.846 472.751 645.452 472.751H611.752C606.522 472.751 603.907 472.751 601.909 473.733C600.126 474.609 598.712 475.958 597.752 477.696C596.675 479.645 596.548 482.312 596.293 487.647C595.272 509.032 593.388 526.563 590.634 540.234Z" fill="currentColor"/><path d="M1573.68 472.507C1579.04 472.507 1581.72 472.507 1583.77 471.463C1585.57 470.545 1587.04 469.081 1587.96 467.279C1589 465.231 1589 462.551 1589 457.189V396.447C1589 391.085 1589 388.404 1587.96 386.356C1587.04 384.555 1585.57 383.09 1583.77 382.172C1581.72 381.129 1579.04 381.129 1573.68 381.129H1525.72C1520.7 381.129 1518.19 381.129 1517.08 380.29C1516.02 379.495 1515.5 378.546 1515.41 377.226C1515.32 375.832 1516.81 373.535 1519.79 368.942C1530.57 352.338 1534.21 333.618 1535.85 311.959C1536.26 306.58 1536.47 303.891 1535.49 301.685C1534.64 299.787 1533.11 298.129 1531.28 297.144C1529.15 296 1526.36 296 1520.77 296H1455.6C1450.59 296 1448.08 296 1446.13 296.931C1444.38 297.762 1442.98 299.044 1442 300.707C1440.9 302.572 1440.67 305.13 1440.22 310.245C1437.89 336.493 1432.69 367.097 1413.35 377.483C1406.25 381.296 1402.7 383.203 1401.63 384.34C1400.27 385.787 1400.16 385.973 1399.52 387.856C1399.03 389.337 1399.03 391.569 1399.03 396.034V457.189C1399.03 462.551 1399.03 465.231 1400.07 467.279C1400.99 469.081 1402.45 470.545 1404.26 471.463C1406.3 472.507 1408.98 472.507 1414.35 472.507H1417.55C1422.91 472.507 1425.59 472.507 1427.64 473.55C1429.44 474.468 1430.91 475.933 1431.82 477.734C1432.87 479.782 1432.87 482.463 1432.87 487.825V635.615C1432.87 732.233 1451.27 762.498 1536.16 762.498H1562.61C1567.97 762.498 1570.65 762.498 1572.7 761.455C1574.5 760.537 1575.97 759.072 1576.88 757.271C1577.93 755.223 1577.93 752.542 1577.93 747.18V684.386C1577.93 680.951 1577.93 679.233 1577.49 677.838C1576.56 674.84 1574.21 672.493 1571.21 671.556C1569.81 671.12 1568.1 671.12 1564.66 671.12C1546.26 671.12 1531.42 671.12 1531.42 635.615V487.825C1531.42 482.463 1531.42 479.782 1532.46 477.734C1533.38 475.933 1534.84 474.468 1536.64 473.55C1538.69 472.507 1541.37 472.507 1546.73 472.507H1573.68ZM1289.25 664.803C1289.25 666.858 1289.25 667.885 1288.74 669.278C1288.41 670.184 1287.31 671.852 1286.6 672.513C1285.52 673.527 1285.02 673.741 1284.01 674.171C1280.77 675.555 1277.09 676.247 1273.41 676.247C1263.43 676.247 1252.87 670.38 1252.87 649.844C1252.87 627.245 1265.77 616.253 1281.26 598.471C1283.89 595.452 1285.2 593.943 1286.22 593.813C1287.12 593.698 1287.96 594.015 1288.57 594.694C1289.25 595.459 1289.25 597.422 1289.25 601.347V664.803ZM1387.24 500.226C1387.24 411.63 1350.86 375.251 1273.41 375.251C1197.13 375.251 1159.58 411.63 1159.58 498.466C1159.58 501.021 1159.58 502.298 1159.82 503.354C1160.64 506.932 1163.44 509.725 1167.02 510.546C1168.07 510.788 1169.35 510.788 1171.9 510.788H1247.01C1247.92 510.788 1248.38 510.788 1248.77 510.757C1253.44 510.377 1257.16 506.665 1257.54 501.989C1257.57 501.602 1257.57 501.144 1257.57 500.226C1257.57 476.758 1260.5 467.369 1274.58 467.369C1286.32 467.369 1289.25 476.17 1289.25 487.905C1288.66 545.993 1154.89 532.497 1154.89 668.033C1154.89 738.442 1190.09 768.365 1227.64 768.365C1252.66 768.365 1267.82 759.519 1279.32 740.532C1282.99 734.475 1284.83 731.447 1285.9 731.177C1286.89 730.927 1287.76 731.168 1288.47 731.896C1289.25 732.682 1289.25 736.053 1289.25 742.794V747.18C1289.25 752.542 1289.25 755.223 1290.29 757.271C1291.21 759.072 1292.68 760.537 1294.48 761.455C1296.53 762.498 1299.21 762.498 1304.57 762.498H1371.95C1377.31 762.498 1379.99 762.498 1382.04 761.454C1383.84 760.536 1385.31 759.072 1386.22 757.27C1387.27 755.222 1387.27 752.54 1387.27 747.178L1387.24 500.226ZM1043.88 541.364C1043.88 544.045 1043.88 545.385 1043.36 546.409C1042.9 547.31 1042.17 548.042 1041.27 548.501C1040.24 549.023 1038.9 549.023 1036.22 549.023H1021.03C1018.35 549.023 1017 549.023 1015.98 548.501C1015.08 548.042 1014.35 547.31 1013.89 546.409C1013.37 545.385 1013.37 544.045 1013.37 541.364V510.788C1013.37 477.93 1012.19 467.369 1028.62 467.369C1043.88 467.369 1043.88 477.93 1043.88 510.788V541.364ZM1028.62 375.251C957.628 375.251 915.383 413.39 915.383 507.854V635.762C915.383 730.228 957.628 768.365 1028.62 768.365C1099.62 768.365 1141.86 730.228 1141.86 635.762V619.014C1141.86 613.652 1141.86 610.972 1140.82 608.924C1139.9 607.122 1138.44 605.657 1136.64 604.74C1134.59 603.696 1131.91 603.696 1126.55 603.696H1059.2C1053.84 603.696 1051.15 603.696 1049.11 604.74C1047.31 605.657 1045.84 607.122 1044.92 608.924C1043.88 610.972 1043.88 613.652 1043.88 619.014V632.829C1043.88 665.687 1044.46 676.247 1028.62 676.247C1012.19 676.247 1013.37 665.687 1013.37 632.829V602.704C1013.37 598.012 1013.37 595.666 1014.28 593.874C1015.08 592.298 1016.36 591.016 1017.94 590.213C1019.73 589.3 1022.08 589.3 1026.77 589.3H1124.63C1130.66 589.3 1133.68 589.3 1135.98 588.126C1138.01 587.094 1139.66 585.446 1140.69 583.419C1141.86 581.115 1141.86 578.099 1141.86 572.067V507.854C1141.86 413.39 1099.62 375.251 1028.62 375.251ZM724 311.318C724 305.956 724 303.275 725.043 301.227C725.961 299.426 727.426 297.961 729.227 297.043C731.275 296 733.956 296 739.318 296H806.667C812.029 296 814.71 296 816.758 297.043C818.559 297.961 820.024 299.426 820.942 301.227C821.985 303.275 821.985 305.956 821.985 311.318V649.194C821.985 654.556 821.985 657.237 823.029 659.285C823.947 661.087 825.411 662.551 827.213 663.469C829.261 664.513 831.942 664.513 837.304 664.513H890.909C896.271 664.513 898.952 664.513 901 665.556C902.802 666.474 904.266 667.939 905.184 669.74C906.228 671.788 906.228 674.469 906.228 679.831V747.18C906.228 752.542 906.228 755.223 905.184 757.271C904.266 759.072 902.802 760.537 901 761.455C898.952 762.498 896.271 762.498 890.909 762.498H739.318C733.956 762.498 731.275 762.498 729.227 761.455C727.426 760.537 725.961 759.072 725.043 757.271C724 755.223 724 752.542 724 747.18V311.318Z" fill="currentColor"/></svg>
		<span class="ls__hdr-version">v<?php echo esc_html( $version ); ?></span>
		<?php if ( $latest_version ) : ?>
		<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="ls__hdr-update-pill" title="<?php echo esc_attr( "Update to v{$latest_version} available" ); ?>">
			<i data-lucide="arrow-up-circle"></i>
			<?php
			/* translators: %s: latest available plugin version number. */
			printf( esc_html__( 'v%s available', 'leat-crm' ), esc_html( $latest_version ) );
			?>
		</a>
		<?php endif; ?>
	</div>
	<div class="ls__hdr-actions">
		<a href="<?php echo esc_url( self::docs_url() ); ?>" target="_blank" rel="noopener noreferrer" class="ls__btn ls__btn--ghost"><?php esc_html_e( 'Documentation', 'leat-crm' ); ?></a>
		<a href="https://business.leat.com" target="_blank" rel="noopener noreferrer" class="ls__btn ls__btn--primary"><?php esc_html_e( 'Go to Leat Dashboard', 'leat-crm' ); ?> &rarr;</a>
	</div>
</header>

<!-- ── Body (nav + content) ───────────────────────────────────── -->
<div class="ls__body">

	<!-- Sidebar nav -->
	<aside class="ls__nav-sidebar">

		<template x-for="(group, groupIndex) in navGroups" :key="'group-' + group.id">
			<div x-show="groupTabs(group.id).length > 0">
				<div class="ls__nav-divider" x-show="groupIndex > 0"></div>
				<div class="ls__nav-section">
					<p class="ls__nav-label" x-show="group.label" x-text="group.label"></p>
					<template x-for="tab in groupTabs(group.id)" :key="tab.id">
						<button
							type="button"
							class="ls__nav-item"
							:class="{ 'ls__nav-item--active': activeTab === tab.id }"
							@click="setTab(tab.id)"
							:aria-current="activeTab === tab.id ? 'page' : undefined"
						>
							<span class="ls__nav-icon"><i :data-lucide="tab.icon"></i></span>
							<span x-text="tab.label"></span>
						</button>
					</template>
				</div>
			</div>
		</template>

		<!-- Onboarding progress widget -->
		<div class="ls__ob-widget" x-show="showOnboardingWidget()" @click="setTab('onboarding')">
			<div class="ls__ob-widget-hdr">
				<span class="ls__ob-widget-title"><?php esc_html_e( 'Setup', 'leat-crm' ); ?></span>
				<button type="button" class="ls__ob-widget-dismiss" @click.stop="dismissOnboardingWidget()" title="<?php echo esc_attr__( 'Dismiss', 'leat-crm' ); ?>">&times;</button>
			</div>
			<div class="ls__ob-widget-bar">
				<div class="ls__ob-widget-fill" :style="'width:' + Math.round((onboardingCompletedCount() / onboardingSteps().length) * 100) + '%'"></div>
			</div>
			<span class="ls__ob-widget-text" x-text="onboardingProgressText()"></span>
		</div>
	</aside>

	<!-- Content -->
	<main class="ls__content">

		<!-- Loading -->
		<div x-show="loading" class="ls__loading">
			<i data-lucide="loader-2" class="ls__spinner"></i>
		</div>

		<div x-show="!loading">

			<!-- Page header -->
			<div class="ls__page-hdr">
				<div>
					<h1 class="ls__page-title" x-text="currentTabInfo().label"></h1>
					<p class="ls__page-desc" x-text="currentTabInfo().description"></p>
				</div>
				<div class="ls__page-hdr-actions">
					<a
						x-show="currentTabDocsUrl()"
						:href="currentTabDocsUrl()"
						target="_blank"
						rel="noopener noreferrer"
						class="ls__btn ls__btn--ghost ls__docs-link"
						:title='<?php echo wp_json_encode( __( 'Open documentation for this section', 'leat-crm' ) ); ?>'
					>
						<i data-lucide="book-open"></i>
						<span><?php esc_html_e( 'Docs', 'leat-crm' ); ?></span>
					</a>
					<button
						type="button"
						@click="saveSettings()"
						:disabled="saving"
						x-show="viewHasSettings()"
						class="ls__btn ls__btn--primary ls__save-btn"
						:class="{ 'ls__save-btn--saved': saved }"
					>
						<template x-if="saving">
							<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
						</template>
						<template x-if="!saving && saved">
							<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
						</template>
						<template x-if="!saving && !saved">
							<span><?php esc_html_e( 'Save settings', 'leat-crm' ); ?></span>
						</template>
					</button>
				</div>
			</div>

			<!-- Error -->
			<div x-show="error" class="ls__alert ls__alert--error" x-text="error"></div>

			<!-- Tabs of the active page (Gift cards & vouchers, Settings) -->
			<div class="ls__an-seg ls__page-tabs" x-show="pageSubtabs().length > 0" role="tablist">
				<template x-for="view in pageSubtabs()" :key="view.id">
					<button
						type="button"
						role="tab"
						class="ls__an-seg-btn"
						:class="{ 'ls__an-seg-btn--active': activeSub === view.id }"
						:aria-selected="activeSub === view.id ? 'true' : 'false'"
						@click="setTab(activeTab + '/' + view.id)"
						x-text="view.label"
					></button>
				</template>
			</div>

			<?php TouchpointsView::render_tab(); ?>

			<!-- Two-column settings layout: the open view's settings sections -->
			<div class="ls__tab-layout" x-show="viewHasSettings()">

				<!-- Main column -->
				<div class="ls__col-main">
					<template x-for="section in mainSections()" :key="section.id">
						<div class="ls__card">

							<!-- Section header -->
							<div class="ls__card-hdr">
								<div class="ls__card-hdr-text">
									<h2 class="ls__card-title" x-text="section.title"></h2>
									<p class="ls__card-desc" x-show="section.description" x-text="section.description"></p>
								</div>
								<span
									class="ls__badge ls__badge--connected"
									x-show="section.badge === 'connected' && isConnected()"
								><span class="ls__badge-dot"></span> <?php esc_html_e( 'Connected', 'leat-crm' ); ?></span>
								<button
									type="button"
									class="ls__link-btn"
									x-show="section.collapsed"
									@click="toggleSection(section.id)"
									:aria-expanded="isSectionOpen(section) ? 'true' : 'false'"
									x-text="isSectionOpen(section) ? <?php echo esc_attr( wp_json_encode( __( 'Hide', 'leat-crm' ) ) ); ?> : <?php echo esc_attr( wp_json_encode( __( 'Show', 'leat-crm' ) ) ); ?>"
								></button>
							</div>

							<!-- Fields (a collapsed section shows them once opened; they are saved either way) -->
							<template x-for="def in isSectionOpen(section) ? sectionFields(section) : []" :key="def.id">
								<div
									class="ls__field"
									x-show="isFieldVisible(def)"
									:class="{
										'ls__field--switch': def.type === 'switch',
										'ls__field--error': fieldErrors[def.id]
									}"
								>
									<!-- Switch row -->
									<template x-if="def.type === 'switch'">
										<div class="ls__switch-row">
											<div class="ls__switch-text">
												<span class="ls__field-label" x-text="def.label"></span>
												<span x-show="def.description" class="ls__field-desc" x-html="def.description"></span>
											</div>
											<button
												type="button"
												role="switch"
												:aria-checked="String(isSwitchOn(def))"
												class="ls__switch"
												:class="{ 'ls__switch--on': isSwitchOn(def) }"
												@click="toggleSwitch(def)"
											><span class="ls__switch-thumb"></span></button>
										</div>
									</template>

									<!-- Non-switch fields -->
									<template x-if="def.type !== 'switch'">
										<div>
											<div class="ls__field-hdr">
												<label :for="'lf-' + def.id" class="ls__field-label" x-text="def.label"></label>
												<span x-show="def.tooltip" class="ls__tooltip" :data-tip="def.tooltip">
													<i data-lucide="info"></i>
												</span>
											</div>
											<template x-if="def.type === 'text' && def.id === 'api_key'">
												<div class="ls__secret-field">
													<input :type="showApiKey || def.read_only ? 'text' : 'password'" :id="'lf-' + def.id" x-model="fields[def.id]" :readonly="def.read_only" @focus="onApiKeyFocus()" @blur="onApiKeyBlur()" class="ls__input ls__input--secret" :class="{ 'ls__input--error': fieldErrors[def.id] }" autocomplete="off" data-1p-ignore data-lpignore="true" />
													<button type="button" class="ls__secret-toggle" x-show="!def.read_only" @click="showApiKey = !showApiKey" :title="showApiKey ? '<?php echo esc_attr__( 'Hide', 'leat-crm' ); ?>' : '<?php echo esc_attr__( 'Show', 'leat-crm' ); ?>'">
														<svg x-show="!showApiKey" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
														<svg x-show="showApiKey" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
													</button>
												</div>
											</template>
											<p x-show="def.type === 'text' && def.id === 'api_key' && def.read_only" class="ls__field-desc"><?php esc_html_e( 'Defined in wp-config.php (LEAT_API_KEY).', 'leat-crm' ); ?></p>
											<div x-show="def.type === 'text' && def.id === 'api_key' && canDisconnect()" class="ls__field-actions">
												<button type="button" class="ls__btn ls__btn--danger ls__btn--sm" :disabled="disconnecting" @click="confirm('<?php echo esc_js( $this->disconnect_confirmation() ); ?>') && disconnectSite()"><?php esc_html_e( 'Disconnect', 'leat-crm' ); ?></button>
											</div>
											<template x-if="def.type === 'text' && def.id !== 'shop_uuid' && def.id !== 'api_key'">
												<input type="text" :id="'lf-' + def.id" x-model="fields[def.id]" class="ls__input" :class="{ 'ls__input--error': fieldErrors[def.id] }" />
											</template>
											<template x-if="def.id === 'shop_uuid'">
												<div>
													<div x-show="shopsLoading" class="ls__shops-status"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading shops', 'leat-crm' ); ?>&hellip;</div>
													<div x-show="!shopsLoading && shopsError" class="ls__shops-status">
														<span style="color:var(--ls-danger)" x-text="shopsError"></span>
														<button type="button" class="ls__link-btn" @click="loadShops()"><?php esc_html_e( 'Retry', 'leat-crm' ); ?></button>
													</div>
													<select
														x-show="!shopsLoading && !shopsError && shops.length > 0"
														:id="'lf-' + def.id"
														x-model="fields[def.id]"
														x-effect="if (shops.length && fields[def.id]) { $nextTick(() => $el.value = fields[def.id]) }"
														class="ls__select"
														:class="{ 'ls__input--error': fieldErrors[def.id] }"
													>
														<option value=""><?php esc_html_e( 'Select a shop', 'leat-crm' ); ?></option>
														<template x-for="shop in shops" :key="shop.uuid">
															<option :value="shop.uuid" x-text="shop.name"></option>
														</template>
													</select>
													<div x-show="!shopsLoading && !shopsError && shops.length === 0" class="ls__shops-status">
														<span><?php esc_html_e( 'No shops found.', 'leat-crm' ); ?></span>
														<button type="button" class="ls__link-btn" @click="loadShops()"><?php esc_html_e( 'Reload', 'leat-crm' ); ?></button>
													</div>
												</div>
											</template>
											<template x-if="def.type === 'select'">
												<select :id="'lf-' + def.id" x-model="fields[def.id]" x-effect="$nextTick(() => { if ($el.options.length) $el.value = fields[def.id] })" class="ls__select">
													<template x-for="opt in selectOptions(def.id)" :key="opt.value">
														<option :value="opt.value" x-text="opt.label"></option>
													</template>
												</select>
											</template>
											<template x-if="def.type === 'checkboxes'">
												<div class="ls__checkboxes">
													<template x-for="key in checkboxKeys(def.id)" :key="key">
														<label class="ls__checkbox" :title="checkboxOptionTooltip(def.id, key)">
															<input type="checkbox" :checked="checkboxValue(def.id, key)" @change="setCheckboxValue(def.id, key, $event.target.checked)" class="ls__checkbox-input" />
															<span x-text="def.options[key] && def.options[key].label ? def.options[key].label : key"></span>
														</label>
													</template>
												</div>
											</template>
											<template x-if="def.type === 'products_select'">
												<div>
													<div class="ls__tags">
														<template x-for="pid in idListValue(def.id)" :key="pid">
															<span class="ls__tag">
																<span x-text="getProductName(pid)"></span>
																<button type="button" class="ls__tag-remove" :aria-label="'<?php echo esc_attr__( 'Remove', 'leat-crm' ); ?> ' + getProductName(pid)" @click="removeIdFromSetting(def.id, pid)">&times;</button>
															</span>
														</template>
													</div>
													<div class="ls__search-select">
														<input type="text" :id="'lf-' + def.id" class="ls__input" placeholder="<?php esc_attr_e( 'Search products...', 'leat-crm' ); ?>"
															x-model="productSearchTerm"
															@input="searchProducts(productSearchTerm)"
															@focus="if(productSearchTerm) searchProducts(productSearchTerm)"
														/>
														<template x-if="productSearchResults.length > 0 && productSearchTerm">
															<div class="ls__search-results">
																<template x-for="product in productSearchResults" :key="product.id">
																	<button type="button" class="ls__search-result"
																		@click="addIdToSetting(def.id, product.id); productSearchTerm = ''; productSearchResults = []"
																		x-show="!idListValue(def.id).includes(String(product.id))"
																	>
																		<span x-html="product.title"></span>
																		<span class="ls__search-result-id" x-text="'#' + product.id"></span>
																	</button>
																</template>
															</div>
														</template>
														<template x-if="productSearchLoading">
															<div class="ls__search-results">
																<div class="ls__search-loading"><?php esc_html_e( 'Loading...', 'leat-crm' ); ?></div>
															</div>
														</template>
													</div>
												</div>
											</template>
											<template x-if="def.type === 'categories_select'">
												<div>
													<div class="ls__tags">
														<template x-for="cid in idListValue(def.id)" :key="cid">
															<span class="ls__tag">
																<span x-text="getCategoryName(cid)"></span>
																<button type="button" class="ls__tag-remove" :aria-label="'<?php echo esc_attr__( 'Remove', 'leat-crm' ); ?> ' + getCategoryName(cid)" @click="removeIdFromSetting(def.id, cid)">&times;</button>
															</span>
														</template>
													</div>
													<div class="ls__search-select">
														<input type="text" :id="'lf-' + def.id" class="ls__input" placeholder="<?php esc_attr_e( 'Search categories...', 'leat-crm' ); ?>"
															x-model="categorySearchTerm"
															@input="searchCategories(categorySearchTerm)"
															@focus="if(categorySearchTerm) searchCategories(categorySearchTerm)"
														/>
														<template x-if="categorySearchResults.length > 0 && categorySearchTerm">
															<div class="ls__search-results">
																<template x-for="category in categorySearchResults" :key="category.id">
																	<button type="button" class="ls__search-result"
																		@click="addIdToSetting(def.id, category.id); categorySearchTerm = ''; categorySearchResults = []"
																		x-show="!idListValue(def.id).includes(String(category.id))"
																	>
																		<span x-html="category.title"></span>
																		<span class="ls__search-result-id" x-text="'#' + category.id"></span>
																	</button>
																</template>
															</div>
														</template>
														<template x-if="categorySearchLoading">
															<div class="ls__search-results">
																<div class="ls__search-loading"><?php esc_html_e( 'Loading...', 'leat-crm' ); ?></div>
															</div>
														</template>
													</div>
												</div>
											</template>
											<template x-if="def.type === 'translatable_text'">
												<div class="ls__translatable">
													<div class="ls__lang-tabs" x-show="langs.length > 1">
														<template x-for="lang in langs" :key="lang">
															<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
														</template>
													</div>
													<input type="text" :id="'lf-' + def.id" :value="translatableValue(def.id)" @input="setTranslatableValue(def.id, $event.target.value)" class="ls__input" :class="{ 'ls__input--error': fieldErrors[def.id] }" />
												</div>
											</template>
											<p x-show="def.description" class="ls__field-desc" x-html="def.description"></p>
										</div>
									</template>

									<p x-show="fieldErrors[def.id]" class="ls__field-error" x-text="fieldErrors[def.id]"></p>
								</div>
							</template>

						</div>
					</template>
				</div><!-- /.ls__col-main -->

				<!-- Aside column -->
				<aside class="ls__col-aside">

					<!-- Aside setting sections -->
					<template x-for="section in asideSections()" :key="section.id">
						<div class="ls__card">

							<!-- Section header -->
							<div class="ls__card-hdr">
								<div class="ls__card-hdr-text">
									<h2 class="ls__card-title" x-text="section.title"></h2>
									<p class="ls__card-desc" x-show="section.description" x-text="section.description"></p>
								</div>
							</div>

							<!-- Fields (switches only in aside) -->
							<template x-for="def in sectionFields(section)" :key="def.id">
								<div
									class="ls__field"
									x-show="isFieldVisible(def)"
									:class="{
										'ls__field--switch': def.type === 'switch',
										'ls__field--error': fieldErrors[def.id]
									}"
								>
									<!-- Switch row -->
									<template x-if="def.type === 'switch'">
										<div class="ls__switch-row">
											<div class="ls__switch-text">
												<span class="ls__field-label" x-text="def.label"></span>
												<span x-show="def.description" class="ls__field-desc" x-html="def.description"></span>
											</div>
											<button
												type="button"
												role="switch"
												:aria-checked="String(isSwitchOn(def))"
												class="ls__switch"
												:class="{ 'ls__switch--on': isSwitchOn(def) }"
												@click="toggleSwitch(def)"
											><span class="ls__switch-thumb"></span></button>
										</div>
									</template>

									<!-- Non-switch fields (fallback) -->
									<template x-if="def.type !== 'switch'">
										<div>
											<div class="ls__field-hdr">
												<label :for="'lf-aside-' + def.id" class="ls__field-label" x-text="def.label"></label>
												<span x-show="def.tooltip" class="ls__tooltip" :data-tip="def.tooltip">
													<i data-lucide="info"></i>
												</span>
											</div>
											<template x-if="def.type === 'text'">
												<input type="text" :id="'lf-aside-' + def.id" x-model="fields[def.id]" class="ls__input" :class="{ 'ls__input--error': fieldErrors[def.id] }" />
											</template>
											<template x-if="def.type === 'select'">
												<select :id="'lf-aside-' + def.id" x-model="fields[def.id]" x-effect="$nextTick(() => { if ($el.options.length) $el.value = fields[def.id] })" class="ls__select">
													<template x-for="opt in selectOptions(def.id)" :key="opt.value">
														<option :value="opt.value" x-text="opt.label"></option>
													</template>
												</select>
											</template>
											<template x-if="def.type === 'translatable_text'">
												<div class="ls__translatable">
													<div class="ls__lang-tabs" x-show="langs.length > 1">
														<template x-for="lang in langs" :key="lang">
															<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
														</template>
													</div>
													<input type="text" :id="'lf-aside-' + def.id" :value="translatableValue(def.id)" @input="setTranslatableValue(def.id, $event.target.value)" class="ls__input" :class="{ 'ls__input--error': fieldErrors[def.id] }" />
												</div>
											</template>
											<p x-show="def.description" class="ls__field-desc" x-html="def.description"></p>
										</div>
									</template>

									<p x-show="fieldErrors[def.id]" class="ls__field-error" x-text="fieldErrors[def.id]"></p>
								</div>
							</template>

						</div>
					</template>

					<!-- Need help block -->
					<div class="ls__help-block">
						<p class="ls__help-eyebrow"><span class="ls__help-dot"></span> <?php esc_html_e( 'Need help?', 'leat-crm' ); ?></p>
						<p class="ls__help-desc"><?php esc_html_e( 'Visit the Leat documentation for setup guides and API references.', 'leat-crm' ); ?></p>
						<a :href="currentTabDocsUrl() || '<?php echo esc_url( self::docs_url() ); ?>'" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'View documentation', 'leat-crm' ); ?> &rarr;</a>
					</div>

				</aside><!-- /.ls__col-aside -->

			</div><!-- /.ls__tab-layout -->

			<!-- ── Onboarding tab layout ──────────────────────────────── -->
			<div x-show="isView('home')" class="ls__onboarding">

				<!-- Once every step is done the checklist folds away; "Review set-up" opens it again. -->
				<div class="ls__timeline" x-show="!onboardingAllComplete() || onboardingReview">
					<template x-for="(step, stepIndex) in onboardingSteps()" :key="step.id">
						<div class="ls__timeline-step" :class="{ 'ls__timeline-step--complete': step.isComplete, 'ls__timeline-step--expanded': onboardingExpandedStep === step.id }">

							<!-- Timeline indicator -->
							<div class="ls__timeline-indicator">
								<div class="ls__timeline-dot" :class="{ 'ls__timeline-dot--complete': step.isComplete, 'ls__timeline-dot--active': onboardingExpandedStep === step.id && !step.isComplete }">
									<template x-if="step.isComplete"><i data-lucide="check" style="width:14px;height:14px;color:#fff"></i></template>
									<template x-if="!step.isComplete"><span class="ls__timeline-num" x-text="stepIndex + 1"></span></template>
								</div>
								<div class="ls__timeline-line"></div>
							</div>

							<!-- Step content -->
							<div class="ls__timeline-card">
								<!-- Header (always visible, clickable) -->
								<button type="button" class="ls__timeline-header" @click="toggleOnboardingStep(step.id)">
									<div>
										<h3 class="ls__timeline-title" x-text="step.title"></h3>
										<p class="ls__timeline-desc" x-text="step.description" x-show="onboardingExpandedStep !== step.id && !step.isComplete"></p>
									</div>
									<i :data-lucide="onboardingExpandedStep === step.id ? 'chevron-up' : 'chevron-down'" style="width:16px;height:16px;color:var(--ls-label)"></i>
								</button>

								<!-- ── Step 1: Connect ──────────────────────── -->
								<div x-show="onboardingExpandedStep === 'connect' && step.id === 'connect'" class="ls__timeline-body">

									<template x-if="step.isComplete && !onboardingChangingShop">
										<div class="ls__ob-success">
											<i data-lucide="check-circle" style="width:16px;height:16px;color:#22C55E"></i>
											<span><?php esc_html_e( 'Connected to', 'leat-crm' ); ?> <strong x-text="shops.find(s => s.uuid === fields.shop_uuid)?.name || fields.shop_uuid"></strong></span>
											<button type="button" class="ls__link-btn" @click="onboardingChangingShop = true; loadShops()"><?php esc_html_e( 'Change', 'leat-crm' ); ?></button>
										</div>
									</template>

									<template x-if="onboardingChangingShop && step.id === 'connect'">
										<div class="ls__ob-form">
											<label for="ob-shop-change" class="ls__field-label"><?php esc_html_e( 'Select a different shop', 'leat-crm' ); ?></label>
											<template x-if="shopsLoading">
												<div class="ls__shops-status"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading shops', 'leat-crm' ); ?>&hellip;</div>
											</template>
											<template x-if="!shopsLoading && shops.length > 0">
												<div>
													<select id="ob-shop-change" x-model="onboardingSelectedShop" class="ls__select">
														<option value="">&mdash; <?php esc_html_e( 'Select a shop', 'leat-crm' ); ?> &mdash;</option>
														<template x-for="shop in shops" :key="shop.uuid">
															<option :value="shop.uuid" x-text="shop.name"></option>
														</template>
													</select>
													<div style="display:flex;gap:8px;margin-top:12px">
														<button type="button" class="ls__btn ls__btn--primary" :disabled="!onboardingSelectedShop || onboardingConnecting" @click="onboardingSaveShop().then(() => { onboardingChangingShop = false })">
															<template x-if="onboardingConnecting"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span></template>
															<template x-if="!onboardingConnecting"><span><?php esc_html_e( 'Save', 'leat-crm' ); ?></span></template>
														</button>
														<button type="button" class="ls__btn ls__btn--outline" @click="onboardingChangingShop = false"><?php esc_html_e( 'Cancel', 'leat-crm' ); ?></button>
													</div>
												</div>
											</template>
										</div>
									</template>

									<template x-if="!step.isComplete">
										<div>
											<template x-if="onboardingHasAccount === null && !fields.api_key">
												<div class="ls__ob-question">
													<p class="ls__ob-question-text"><?php esc_html_e( 'Do you already have a Leat account?', 'leat-crm' ); ?></p>
													<div class="ls__ob-question-actions">
														<button type="button" class="ls__btn ls__btn--primary" @click="onboardingHasAccount = true"><?php esc_html_e( 'Yes, I have an account', 'leat-crm' ); ?></button>
														<button type="button" class="ls__btn ls__btn--outline" @click="onboardingHasAccount = false"><?php esc_html_e( 'No, I need to create one', 'leat-crm' ); ?></button>
													</div>
												</div>
											</template>

											<template x-if="onboardingHasAccount === false && !fields.api_key">
												<div class="ls__ob-info">
													<p><?php esc_html_e( 'Create your free Leat account, then come back here to connect.', 'leat-crm' ); ?></p>
													<a href="https://leat.com/?utm_source=wordpress&utm_medium=plugin&utm_campaign=onboarding" target="_blank" rel="noopener noreferrer" class="ls__btn ls__btn--primary">
														<?php esc_html_e( 'Create account', 'leat-crm' ); ?> &rarr;
													</a>
													<button type="button" class="ls__link-btn" style="margin-top:12px" @click="onboardingHasAccount = true"><?php esc_html_e( 'I already created my account', 'leat-crm' ); ?></button>
												</div>
											</template>

											<template x-if="onboardingHasAccount === true || fields.api_key">
												<div>
													<template x-if="!fields.api_key">
														<div class="ls__ob-form">
															<label for="ob-api-key" class="ls__field-label"><?php esc_html_e( 'API Key', 'leat-crm' ); ?></label>
															<p class="ls__field-desc">
																<?php
																/* translators: 1: opening anchor tag to the Leat Business Dashboard, 2: closing anchor tag, 3: opening anchor tag to the connection guide. */
																printf( esc_html__( 'You can generate an API key in your %1$sLeat Business Dashboard%2$s. Need a walkthrough? %3$sRead the connection guide%2$s.', 'leat-crm' ), '<a href="https://business.leat.com/apps/integrations/personal-access-tokens" target="_blank" rel="noopener noreferrer">', '</a>', '<a href="' . esc_url( self::docs_url( 'getting-started' ) ) . '" target="_blank" rel="noopener noreferrer">' );
																?>
															</p>
															<input id="ob-api-key" type="text" x-model="onboardingApiKey" class="ls__input" placeholder="<?php echo esc_attr__( 'Enter your API key', 'leat-crm' ); ?>" />
															<div x-show="onboardingConnectError" class="ls__alert ls__alert--error" x-text="onboardingConnectError" style="margin-top:8px"></div>
															<button type="button" class="ls__btn ls__btn--primary" style="margin-top:12px" :disabled="!onboardingApiKey || onboardingConnecting" @click="onboardingConnect()">
																<template x-if="onboardingConnecting"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Connecting', 'leat-crm' ); ?>&hellip;</span></template>
																<template x-if="!onboardingConnecting"><span><?php esc_html_e( 'Connect', 'leat-crm' ); ?></span></template>
															</button>
														</div>
													</template>

													<template x-if="fields.api_key && !fields.shop_uuid">
														<div class="ls__ob-form">
															<label for="ob-shop" class="ls__field-label"><?php esc_html_e( 'Select your shop', 'leat-crm' ); ?></label>
															<template x-if="shopsLoading">
																<div class="ls__shops-status"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading shops', 'leat-crm' ); ?>&hellip;</div>
															</template>
															<template x-if="!shopsLoading && shops.length > 0">
																<div>
																	<select id="ob-shop" x-model="onboardingSelectedShop" class="ls__select">
																		<option value="">&mdash; <?php esc_html_e( 'Select a shop', 'leat-crm' ); ?> &mdash;</option>
																		<template x-for="shop in shops" :key="shop.uuid">
																			<option :value="shop.uuid" x-text="shop.name"></option>
																		</template>
																	</select>
																	<button type="button" class="ls__btn ls__btn--primary" style="margin-top:12px" :disabled="!onboardingSelectedShop || onboardingConnecting" @click="onboardingSaveShop()">
																		<template x-if="onboardingConnecting"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span></template>
																		<template x-if="!onboardingConnecting"><span><?php esc_html_e( 'Save', 'leat-crm' ); ?></span></template>
																	</button>
																</div>
															</template>
															<template x-if="!shopsLoading && shops.length === 0 && !shopsError">
																<div class="ls__shops-status">
																	<span><?php esc_html_e( 'No shops found.', 'leat-crm' ); ?></span>
																	<button type="button" class="ls__link-btn" @click="loadShops()"><?php esc_html_e( 'Reload', 'leat-crm' ); ?></button>
																</div>
															</template>
															<div x-show="shopsError" class="ls__alert ls__alert--error" x-text="shopsError" style="margin-top:8px"></div>
														</div>
													</template>
												</div>
											</template>
										</div>
									</template>
								</div>

								<!-- ── Step 2: Earn Rules ──────────────────── -->
								<div x-show="onboardingExpandedStep === 'earn-rules-setup' && step.id === 'earn-rules-setup'" class="ls__timeline-body">

									<template x-if="step.isComplete">
										<div class="ls__ob-success">
											<i data-lucide="check-circle" style="width:16px;height:16px;color:#22C55E"></i>
											<span x-text="earnRules.length + ' <?php echo esc_attr__( 'earn rule(s) created', 'leat-crm' ); ?>'"></span>
											<button type="button" class="ls__link-btn" @click="setTab('earn-rules')"><?php esc_html_e( 'Manage earn rules', 'leat-crm' ); ?></button>
										</div>
									</template>

									<template x-if="!step.isComplete">
										<div>
											<template x-if="step.requiresConnection && !isConnected()">
												<p class="ls__ob-hint"><?php esc_html_e( 'Connect to Leat first to set up earn rules.', 'leat-crm' ); ?></p>
											</template>
											<template x-if="!step.requiresConnection || isConnected()">
												<div class="ls__ob-form">
													<p class="ls__field-desc"><?php esc_html_e( 'Select the ways customers can earn points. You can always add or change these later.', 'leat-crm' ); ?> <a href="<?php echo esc_url( self::docs_url( 'earn-rules' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__ob-doc-link"><?php esc_html_e( 'Learn more', 'leat-crm' ); ?> &rarr;</a></p>

													<div class="ls__ob-earn-rules">
														<template x-for="t in earnRuleTypes" :key="t.value">
															<label class="ls__ob-earn-rule-option">
																<input type="checkbox" :checked="onboardingEarnRuleSelections[t.value]" @change="onboardingEarnRuleSelections[t.value] = $event.target.checked" class="ls__checkbox-input" />
																<span x-text="t.label"></span>
															</label>
														</template>
													</div>

													<div x-show="onboardingEarnRulesError" class="ls__alert ls__alert--error" style="margin-top:8px;margin-bottom:0" x-text="onboardingEarnRulesError"></div>

													<button type="button" class="ls__btn ls__btn--primary" style="margin-top:12px" :disabled="onboardingCreatingEarnRules" @click="onboardingCreateEarnRules()">
														<template x-if="onboardingCreatingEarnRules"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Creating rules', 'leat-crm' ); ?>&hellip;</span></template>
														<template x-if="!onboardingCreatingEarnRules"><span><?php esc_html_e( 'Create Earn Rules', 'leat-crm' ); ?></span></template>
													</button>
												</div>
											</template>
										</div>
									</template>
								</div>

								<!-- ── Step 3: Loyalty Behavior ────────────── -->
								<div x-show="onboardingExpandedStep === 'loyalty-behavior' && step.id === 'loyalty-behavior'" class="ls__timeline-body">

									<template x-if="step.isComplete">
										<div class="ls__ob-success">
											<i data-lucide="check-circle" style="width:16px;height:16px;color:#22C55E"></i>
											<span><?php esc_html_e( 'Loyalty behavior configured', 'leat-crm' ); ?></span>
											<button type="button" class="ls__link-btn" @click="setTab('joining')"><?php esc_html_e( 'Edit settings', 'leat-crm' ); ?></button>
										</div>
									</template>

									<template x-if="!step.isComplete">
										<div>
											<template x-if="step.requiresConnection && !isConnected()">
												<p class="ls__ob-hint"><?php esc_html_e( 'Connect to Leat first to configure loyalty behavior.', 'leat-crm' ); ?></p>
											</template>
											<template x-if="!step.requiresConnection || isConnected()">
												<div class="ls__ob-form">
													<p class="ls__field-desc"><?php esc_html_e( 'These settings control who participates in your loyalty program and how new customers are enrolled. You can always fine-tune these later on the Points on orders and Joining the program pages.', 'leat-crm' ); ?> <a href="<?php echo esc_url( self::docs_url( 'settings' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__ob-doc-link"><?php esc_html_e( 'Learn more', 'leat-crm' ); ?> &rarr;</a></p>

													<!-- Order Processing -->
													<div class="ls__ob-setting" style="margin-top:16px">
														<div class="ls__switch-row">
															<div class="ls__switch-text">
																<span class="ls__field-label"><?php esc_html_e( 'Send orders to Leat', 'leat-crm' ); ?></span>
																<span class="ls__field-desc"><?php esc_html_e( 'Send completed orders to Leat so customers earn points. This is required for the loyalty program to work.', 'leat-crm' ); ?></span>
															</div>
															<button type="button" role="switch" :aria-checked="String(fields.enable_order_processing === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.enable_order_processing === 'on' }" @click="fields.enable_order_processing = fields.enable_order_processing === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
														</div>
													</div>

													<!-- Include Guests -->
													<div class="ls__ob-setting" style="margin-top:12px">
														<div class="ls__switch-row">
															<div class="ls__switch-text">
																<span class="ls__field-label"><?php esc_html_e( 'Include guest orders', 'leat-crm' ); ?></span>
																<span class="ls__field-desc"><?php esc_html_e( 'Add orders to Leat for customers who check out without creating an account.', 'leat-crm' ); ?></span>
															</div>
															<button type="button" role="switch" :aria-checked="String(fields.include_guests === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.include_guests === 'on' }" @click="fields.include_guests = fields.include_guests === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
														</div>
													</div>

													<!-- Auto-enroll on registration -->
													<div class="ls__ob-setting" style="margin-top:12px">
														<div class="ls__switch-row">
															<div class="ls__switch-text">
																<span class="ls__field-label"><?php esc_html_e( 'Auto-enroll on registration', 'leat-crm' ); ?></span>
																<span class="ls__field-desc"><?php esc_html_e( 'Automatically enroll new customers when they create an account, instead of requiring them to click "Join Program".', 'leat-crm' ); ?></span>
															</div>
															<button type="button" role="switch" :aria-checked="String(fields.auto_enroll_on_registration === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.auto_enroll_on_registration === 'on' }" @click="fields.auto_enroll_on_registration = fields.auto_enroll_on_registration === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
														</div>
													</div>

													<!-- Divider -->
													<div style="border-top:1px solid var(--ls-border);margin:16px 0"></div>

													<p class="ls__field-desc" style="margin-bottom:12px"><?php esc_html_e( 'The checkout opt-in checkbox lets customers who are not yet in your loyalty program choose to join when placing an order.', 'leat-crm' ); ?></p>

													<!-- Opt-in Enabled -->
													<div class="ls__ob-setting">
														<div class="ls__switch-row">
															<div class="ls__switch-text">
																<span class="ls__field-label"><?php esc_html_e( 'Show a loyalty opt-in checkbox at checkout', 'leat-crm' ); ?></span>
																<span class="ls__field-desc"><?php esc_html_e( 'Show a checkbox at checkout so customers can opt-in to the loyalty program. This is especially useful when "Include guest orders" is on.', 'leat-crm' ); ?></span>
															</div>
															<button type="button" role="switch" :aria-checked="String(fields.loyalty_opt_in_enabled === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.loyalty_opt_in_enabled === 'on' }" @click="fields.loyalty_opt_in_enabled = fields.loyalty_opt_in_enabled === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
														</div>
													</div>

													<!-- Opt-in sub-settings (only when enabled) -->
													<div x-show="fields.loyalty_opt_in_enabled === 'on'" style="margin-top:12px;padding-left:16px;border-left:2px solid var(--ls-border)">

														<div class="ls__ob-setting">
															<div class="ls__switch-row">
																<div class="ls__switch-text">
																	<span class="ls__field-label"><?php esc_html_e( 'Also show it to logged-in customers', 'leat-crm' ); ?></span>
																	<span class="ls__field-desc"><?php esc_html_e( 'Also show the opt-in checkbox to logged-in customers. When off, only guests see it.', 'leat-crm' ); ?></span>
																</div>
																<button type="button" role="switch" :aria-checked="String(fields.loyalty_opt_in_show_for_authenticated === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.loyalty_opt_in_show_for_authenticated === 'on' }" @click="fields.loyalty_opt_in_show_for_authenticated = fields.loyalty_opt_in_show_for_authenticated === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
															</div>
														</div>

														<div class="ls__ob-setting" style="margin-top:10px">
															<div class="ls__switch-row">
																<div class="ls__switch-text">
																	<span class="ls__field-label"><?php esc_html_e( 'Tick the checkbox by default', 'leat-crm' ); ?></span>
																	<span class="ls__field-desc"><?php esc_html_e( 'Pre-check the opt-in checkbox so customers participate unless they uncheck it.', 'leat-crm' ); ?></span>
																</div>
																<button type="button" role="switch" :aria-checked="String(fields.loyalty_opt_in_default_checked === 'on')" class="ls__switch" :class="{ 'ls__switch--on': fields.loyalty_opt_in_default_checked === 'on' }" @click="fields.loyalty_opt_in_default_checked = fields.loyalty_opt_in_default_checked === 'on' ? 'off' : 'on'"><span class="ls__switch-thumb"></span></button>
															</div>
														</div>

														<div class="ls__ob-setting" style="margin-top:10px">
															<label class="ls__field-label"><?php esc_html_e( 'Checkbox text', 'leat-crm' ); ?></label>
															<div class="ls__translatable" style="margin-top:4px">
																<div class="ls__lang-tabs" x-show="langs.length > 1">
																	<template x-for="lang in langs" :key="lang">
																		<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
																	</template>
																</div>
																<input type="text" :value="translatableValue('loyalty_opt_in_checkbox_label')" @input="setTranslatableValue('loyalty_opt_in_checkbox_label', $event.target.value)" class="ls__input" />
															</div>
														</div>

													</div>

													<!-- Save button -->
													<button type="button" class="ls__btn ls__btn--primary" style="margin-top:16px" :disabled="onboardingSavingLoyaltyBehavior" @click="onboardingSaveLoyaltyBehavior()">
														<template x-if="onboardingSavingLoyaltyBehavior"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span></template>
														<template x-if="!onboardingSavingLoyaltyBehavior"><span><?php esc_html_e( 'Save & continue', 'leat-crm' ); ?></span></template>
													</button>
												</div>
											</template>
										</div>
									</template>
								</div>

								<!-- ── Step 4: Loyalty Page ─────────────────── -->
								<div x-show="onboardingExpandedStep === 'loyalty-page' && step.id === 'loyalty-page'" class="ls__timeline-body">

									<template x-if="step.isComplete">
										<div class="ls__ob-success">
											<i data-lucide="check-circle" style="width:16px;height:16px;color:#22C55E"></i>
											<span><?php esc_html_e( 'Loyalty Dashboard page created', 'leat-crm' ); ?></span>
											<span class="ls__ob-success-links">
												<a :href="onboardingLoyaltyPage?.edit_url || window.leat_admin?.onboarding_links?.loyalty_page?.edit_url" class="ls__link-btn" target="_blank"><?php esc_html_e( 'Edit page', 'leat-crm' ); ?></a>
												<a :href="onboardingLoyaltyPage?.view_url || window.leat_admin?.onboarding_links?.loyalty_page?.view_url" class="ls__link-btn" target="_blank"><?php esc_html_e( 'View page', 'leat-crm' ); ?></a>
											</span>
										</div>
									</template>

									<template x-if="!step.isComplete">
										<div>
											<template x-if="step.requiresConnection && !isConnected()">
												<p class="ls__ob-hint"><?php esc_html_e( 'Connect to Leat first to create a loyalty page.', 'leat-crm' ); ?></p>
											</template>
											<template x-if="!step.requiresConnection || isConnected()">
												<div class="ls__ob-form">
													<p class="ls__field-desc"><?php esc_html_e( 'Create a loyalty dashboard page where your customers can view their points, rewards, and tier status.', 'leat-crm' ); ?> <a href="<?php echo esc_url( self::docs_url( 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__ob-doc-link"><?php esc_html_e( 'Learn more', 'leat-crm' ); ?> &rarr;</a></p>
													<button type="button" class="ls__btn ls__btn--primary" style="margin-top:12px" :disabled="onboardingCreatingPage" @click="onboardingCreateLoyaltyPage()">
														<template x-if="onboardingCreatingPage"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Creating page', 'leat-crm' ); ?>&hellip;</span></template>
														<template x-if="!onboardingCreatingPage"><span><?php esc_html_e( 'Create Loyalty Page', 'leat-crm' ); ?></span></template>
													</button>
												</div>
											</template>
										</div>
									</template>
								</div>

								<!-- ── Step 5: Gift Cards ───────────────────── -->
								<div x-show="onboardingExpandedStep === 'giftcard' && step.id === 'giftcard'" class="ls__timeline-body">

									<template x-if="step.isComplete">
										<div class="ls__ob-success">
											<i data-lucide="check-circle" style="width:16px;height:16px;color:#22C55E"></i>
											<span><?php esc_html_e( 'Gift Card product created', 'leat-crm' ); ?></span>
											<span class="ls__ob-success-links">
												<a :href="onboardingGiftcardProduct?.edit_url || window.leat_admin?.onboarding_links?.giftcard_product?.edit_url" class="ls__link-btn" target="_blank"><?php esc_html_e( 'Edit product', 'leat-crm' ); ?></a>
												<a :href="onboardingGiftcardProduct?.view_url || window.leat_admin?.onboarding_links?.giftcard_product?.view_url" class="ls__link-btn" target="_blank"><?php esc_html_e( 'View product', 'leat-crm' ); ?></a>
											</span>
										</div>
									</template>

									<template x-if="!step.isComplete">
										<div>
											<template x-if="step.requiresConnection && !isConnected()">
												<p class="ls__ob-hint"><?php esc_html_e( 'Connect to Leat first to set up gift cards.', 'leat-crm' ); ?></p>
											</template>
											<template x-if="!step.requiresConnection || isConnected()">
												<div class="ls__ob-form">

													<p class="ls__field-desc" style="margin-top:0"><?php esc_html_e( 'Sell gift cards customers can redeem online or in store.', 'leat-crm' ); ?> <a href="<?php echo esc_url( self::docs_url( 'gift-cards' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__ob-doc-link"><?php esc_html_e( 'Learn more', 'leat-crm' ); ?> &rarr;</a></p>

													<p class="ls__field-label" style="margin-bottom:8px"><?php esc_html_e( 'Product type', 'leat-crm' ); ?></p>
													<div class="ls__ob-radio-cards">
														<label class="ls__ob-radio-card" :class="{ 'ls__ob-radio-card--active': onboardingGiftcardType === 'simple' }">
															<input type="radio" name="ob-gc-type" value="simple" x-model="onboardingGiftcardType" class="ls__ob-radio-input" />
															<strong><?php esc_html_e( 'Fixed Price', 'leat-crm' ); ?></strong>
															<span><?php esc_html_e( 'Sell gift cards at a single price', 'leat-crm' ); ?></span>
														</label>
														<label class="ls__ob-radio-card" :class="{ 'ls__ob-radio-card--active': onboardingGiftcardType === 'variable' }">
															<input type="radio" name="ob-gc-type" value="variable" x-model="onboardingGiftcardType" class="ls__ob-radio-input" />
															<strong><?php esc_html_e( 'Price Tiers', 'leat-crm' ); ?></strong>
															<span><?php esc_html_e( 'Offer multiple price options', 'leat-crm' ); ?></span>
														</label>
														<label class="ls__ob-radio-card" :class="{ 'ls__ob-radio-card--active': onboardingGiftcardType === 'nyp' }">
															<input type="radio" name="ob-gc-type" value="nyp" x-model="onboardingGiftcardType" class="ls__ob-radio-input" />
															<strong><?php esc_html_e( 'Customer enters an amount', 'leat-crm' ); ?></strong>
															<span><?php esc_html_e( 'Let customers choose their own amount', 'leat-crm' ); ?></span>
														</label>
													</div>

													<template x-if="onboardingGiftcardType === 'simple'">
														<div style="margin-top:16px">
															<label for="ob-gc-price" class="ls__field-label"><?php esc_html_e( 'Price', 'leat-crm' ); ?></label>
															<input id="ob-gc-price" type="number" min="0" step="0.01" x-model.number="onboardingGiftcardPrices[0]" class="ls__input" style="max-width:160px" />
														</div>
													</template>

													<template x-if="onboardingGiftcardType === 'variable'">
														<div style="margin-top:16px">
															<label class="ls__field-label"><?php esc_html_e( 'Price tiers', 'leat-crm' ); ?></label>
															<template x-for="(price, index) in onboardingGiftcardPrices" :key="index">
																<div style="display:flex;align-items:center;gap:8px;margin-top:6px">
																	<input type="number" min="0" step="0.01" x-model.number="onboardingGiftcardPrices[index]" class="ls__input" style="max-width:140px" />
																	<button type="button" class="ls__link-btn" x-show="onboardingGiftcardPrices.length > 1" @click="onboardingRemovePriceTier(index)" style="color:var(--ls-danger)">&times;</button>
																</div>
															</template>
															<button type="button" class="ls__link-btn" style="margin-top:8px" @click="onboardingAddPriceTier()"><?php esc_html_e( '+ Add tier', 'leat-crm' ); ?></button>
														</div>
													</template>

													<template x-if="onboardingGiftcardType === 'nyp'">
														<div style="margin-top:16px;display:flex;gap:16px;flex-wrap:wrap">
															<div>
																<label for="ob-gc-min" class="ls__field-label"><?php esc_html_e( 'Minimum amount', 'leat-crm' ); ?></label>
																<input id="ob-gc-min" type="number" min="0" step="0.01" x-model.number="onboardingGiftcardMinPrice" class="ls__input" style="max-width:140px" />
															</div>
															<div>
																<label for="ob-gc-max" class="ls__field-label"><?php esc_html_e( 'Maximum amount', 'leat-crm' ); ?></label>
																<input id="ob-gc-max" type="number" min="0" step="0.01" x-model.number="onboardingGiftcardMaxPrice" class="ls__input" style="max-width:140px" />
															</div>
															<div>
																<label for="ob-gc-step" class="ls__field-label"><?php esc_html_e( 'Step', 'leat-crm' ); ?></label>
																<input id="ob-gc-step" type="number" min="0" step="0.01" x-model.number="onboardingGiftcardStep" class="ls__input" style="max-width:140px" placeholder="<?php echo esc_attr__( 'e.g. 5', 'leat-crm' ); ?>" />
															</div>
														</div>
													</template>

													<div style="margin-top:16px">
														<label for="ob-gc-program" class="ls__field-label"><?php esc_html_e( 'Gift card program', 'leat-crm' ); ?></label>
														<template x-if="onboardingProgramsLoading">
															<div class="ls__shops-status"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading programs', 'leat-crm' ); ?>&hellip;</div>
														</template>
														<template x-if="!onboardingProgramsLoading && onboardingGiftcardPrograms.length > 0">
															<select id="ob-gc-program" x-model="onboardingGiftcardProgramUuid" class="ls__select">
																<option value="">&mdash; <?php esc_html_e( 'Select a program', 'leat-crm' ); ?> &mdash;</option>
																<template x-for="p in onboardingGiftcardPrograms" :key="p.uuid">
																	<option :value="p.uuid" x-text="p.name"></option>
																</template>
															</select>
														</template>
														<template x-if="!onboardingProgramsLoading && onboardingGiftcardPrograms.length === 0 && !onboardingGiftcardError">
															<p class="ls__field-desc">
																<?php
																/* translators: 1: opening anchor tag to the Leat Dashboard, 2: closing anchor tag, 3: opening anchor tag to the gift card guide. */
																printf( esc_html__( 'No gift card programs found. Create one in your %1$sLeat Dashboard%2$s first. %3$sSee the gift card guide%2$s.', 'leat-crm' ), '<a href="https://business.leat.com" target="_blank" rel="noopener noreferrer">', '</a>', '<a href="' . esc_url( self::docs_url( 'gift-cards' ) ) . '" target="_blank" rel="noopener noreferrer">' );
																?>
															</p>
														</template>
													</div>

													<div x-show="onboardingGiftcardError" class="ls__alert ls__alert--error" x-text="onboardingGiftcardError" style="margin-top:8px"></div>

													<button type="button" class="ls__btn ls__btn--primary" style="margin-top:16px" :disabled="!onboardingGiftcardProgramUuid || onboardingCreatingProduct" @click="onboardingCreateGiftcardProduct()">
														<template x-if="onboardingCreatingProduct"><span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Creating product', 'leat-crm' ); ?>&hellip;</span></template>
														<template x-if="!onboardingCreatingProduct"><span><?php esc_html_e( 'Create Gift Card Product', 'leat-crm' ); ?></span></template>
													</button>
												</div>
											</template>
										</div>
									</template>
								</div>

							</div>
						</div>
					</template>
				</div>

				<!-- All done state -->
				<div x-show="onboardingAllComplete()" class="ls__ob-complete">
					<h3><?php esc_html_e( "You're all set!", 'leat-crm' ); ?></h3>
					<p><?php esc_html_e( 'Your Leat integration is fully configured. You can adjust individual settings from the tabs on the left.', 'leat-crm' ); ?></p>
					<button type="button" class="ls__link-btn" @click="onboardingReview = !onboardingReview" x-text="onboardingReview ? <?php echo esc_attr( wp_json_encode( __( 'Hide set-up', 'leat-crm' ) ) ); ?> : <?php echo esc_attr( wp_json_encode( __( 'Review set-up', 'leat-crm' ) ) ); ?>"></button>
				</div>

			</div>

			<?php $this->render_home_extras(); ?>

			<?php $this->render_advanced_extras(); ?>

			<!-- ── Webhooks tab layout ──────────────────────────────── -->
			<div class="ls__tab-layout" x-show="isView('settings/webhooks')">

				<!-- Main column: webhook list -->
				<div class="ls__col-main">

					<!-- Subscriptions this site left at a previous address (#253) -->
					<template x-if="previousAddressWebhooks.length > 0">
						<div class="ls__card ls__card--warning">
							<div class="ls__card-hdr">
								<div class="ls__card-hdr-text">
									<h2 class="ls__card-title"><i data-lucide="alert-triangle" class="ls__inline-icon"></i> <?php esc_html_e( 'Webhooks at a previous address', 'leat-crm' ); ?></h2>
									<p class="ls__card-desc"><?php esc_html_e( 'Leat still sends these webhooks, with signed customer data, to a previous address of this site, or to a copy of another site (a staging site or a cloned store). This site does not receive these events until they are removed. Remove them if this site moved to a new address. If this site is a staging copy or a clone, leave them: they belong to the other site.', 'leat-crm' ); ?></p>
								</div>
							</div>
							<template x-for="pw in previousAddressWebhooks" :key="pw.id">
								<div class="ls__wh-missing-row">
									<span class="ls__wh-missing-name" x-text="formatWebhookName(pw.name)"></span>
									<span class="ls__wh-url" x-text="pw.url"></span>
									<span class="ls__wh-event-type" x-show="pw.until" x-text="'<?php echo esc_js( __( 'in use until', 'leat-crm' ) ); ?> ' + formatWebhookDate(pw.until)"></span>
								</div>
							</template>
							<div class="ls__field">
								<button
									type="button"
									class="ls__btn ls__btn--danger ls__btn--sm"
									:disabled="previousAddressRemoving"
									@click="confirm('<?php echo esc_js( __( 'Remove these webhook subscriptions from Leat? Only do this if this site moved. A staging copy or a clone of another site must not remove them, or that site stops receiving updates from Leat.', 'leat-crm' ) ); ?>') && removePreviousAddressWebhooks()"
								><?php esc_html_e( 'Remove them', 'leat-crm' ); ?></button>
								<p class="ls__field-desc" x-show="previousAddressRemoveError" x-text="previousAddressRemoveError"></p>
							</div>
						</div>
					</template>

					<!-- Event types another site's subscriptions hold (#253) -->
					<template x-if="webhookConflicts.length > 0">
						<div class="ls__card ls__card--warning">
							<div class="ls__card-hdr">
								<div class="ls__card-hdr-text">
									<h2 class="ls__card-title"><i data-lucide="alert-triangle" class="ls__inline-icon"></i> <?php esc_html_e( 'Webhooks another site receives', 'leat-crm' ); ?></h2>
									<p class="ls__card-desc"><?php esc_html_e( 'Leat delivered these events to another site connected to this Leat account. This site does not take them over, so that site keeps receiving them and this site does not. If an address below is no longer used, take its webhooks over here, or delete those subscriptions in the Leat dashboard.', 'leat-crm' ); ?></p>
								</div>
							</div>
							<template x-for="group in webhookConflictGroups()" :key="group.url">
								<div class="ls__field">
									<p class="ls__wh-missing-row">
										<span class="ls__wh-url" x-text="group.url"></span>
										<span class="ls__wh-event-type" x-text="group.events.join(', ')"></span>
									</p>
									<p class="ls__field-desc" x-show="group.sharedKey"><strong><?php esc_html_e( 'That site uses or used this same Leat API key. If it is a staging copy, take over its webhooks below, or disconnect it there and then delete its subscriptions in the Leat dashboard. If it is a live store, give it its own API key in Leat: then both receive their webhooks, and nothing has to be taken over.', 'leat-crm' ); ?></strong></p>
									<button
										type="button"
										class="ls__btn ls__btn--danger ls__btn--sm"
										:disabled="webhookTakeOverBusy"
										@click="confirm(takeOverConfirm(group, '<?php /* translators: %s: the webhook URL of a site that uses this site's Leat API key, whose subscriptions would be taken over. */ echo esc_js( __( '%s stops receiving updates from Leat as soon as you take over its webhooks. Do this only if it is a staging copy or no longer used. Take over its webhooks?', 'leat-crm' ) ); ?>', '<?php /* translators: %s: the webhook URL whose subscriptions would be taken over. */ echo esc_js( __( 'If a store still runs at %s, it stops receiving updates from Leat as soon as you take over its webhooks. Only do this if no store runs at that address any more. Take over its webhooks?', 'leat-crm' ) ); ?>')) && takeOverConflictWebhooks(group.url)"
										x-text="takeOverLabel(group, '<?php /* translators: Button for a site that uses this site's Leat API key, such as a staging copy. */ echo esc_js( __( 'Take over its webhooks', 'leat-crm' ) ); ?>', '<?php /* translators: Button for an address no store uses any more. */ echo esc_js( __( 'This address is no longer used: take over its webhooks', 'leat-crm' ) ); ?>')"
									><?php esc_html_e( 'This address is no longer used: take over its webhooks', 'leat-crm' ); ?></button>
								</div>
							</template>
							<p class="ls__field-desc" x-show="webhookTakeOverError" x-text="webhookTakeOverError"></p>
						</div>
					</template>

					<!-- Missing webhook warnings -->
					<template x-if="missingWebhooks().length > 0">
						<div class="ls__card ls__card--warning">
							<div class="ls__card-hdr">
								<div class="ls__card-hdr-text">
									<h2 class="ls__card-title"><i data-lucide="alert-triangle" class="ls__inline-icon"></i> <?php esc_html_e( 'Missing Webhooks', 'leat-crm' ); ?></h2>
									<p class="ls__card-desc"><?php esc_html_e( 'The following required webhooks are not registered. Click "Sync Webhooks" to fix this.', 'leat-crm' ); ?></p>
								</div>
							</div>
							<template x-for="mw in missingWebhooks()" :key="mw.event_type">
								<div class="ls__wh-missing-row">
									<span class="ls__wh-missing-name" x-text="formatWebhookName(mw.name)"></span>
									<span class="ls__wh-event-type" x-text="mw.event_type"></span>
								</div>
							</template>
						</div>
					</template>

					<!-- Webhook list -->
					<div class="ls__card">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Active Webhooks', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Webhooks currently registered with Leat for this store.', 'leat-crm' ); ?></p>
							</div>
						</div>

						<!-- Loading state -->
						<div x-show="webhooksLoading" class="ls__wh-empty">
							<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
						</div>

						<!-- Empty state -->
						<div x-show="!webhooksLoading && webhooks.length === 0" class="ls__wh-empty">
							<?php esc_html_e( 'No webhooks registered. Use "Sync Webhooks" to register them.', 'leat-crm' ); ?>
						</div>

						<!-- Webhook rows -->
						<template x-for="webhook in webhooks" :key="webhook.event_type + webhook.name">
							<div class="ls__wh-row">
								<div class="ls__wh-row-main">
									<div class="ls__wh-row-top">
										<span class="ls__wh-name" x-text="formatWebhookName(webhook.name)"></span>
										<span
											class="ls__badge"
											:class="webhook.status === 'active' ? 'ls__badge--active' : 'ls__badge--inactive'"
											x-text="webhook.status"
										></span>
									</div>
									<span class="ls__wh-url" x-text="webhook.url"></span>
									<div class="ls__wh-meta">
										<span class="ls__wh-event-type" x-text="webhook.event_type"></span>
										<span x-show="webhookUrlMismatch(webhook)" class="ls__wh-mismatch">
											<i data-lucide="alert-triangle" class="ls__inline-icon"></i> <?php esc_html_e( "URL doesn't match current site", 'leat-crm' ); ?>
										</span>
									</div>
								</div>
							</div>
						</template>
					</div>

				</div><!-- /.ls__col-main -->

				<!-- Aside column: sync action + help -->
				<aside class="ls__col-aside">

					<!-- Sync card -->
					<div class="ls__card">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Sync Webhooks', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Re-register all required webhooks with Leat', 'leat-crm' ); ?></p>
							</div>
						</div>
						<div class="ls__field">
							<p class="ls__field-desc" style="margin-bottom:12px"><?php esc_html_e( 'When changes are made in your Leat account, webhooks ensure they are instantly reflected on your WordPress site.', 'leat-crm' ); ?></p>
							<button
								type="button"
								class="ls__btn ls__btn--primary ls__wh-sync-btn"
								:class="{ 'ls__save-btn--saved': webhookSyncSuccess }"
								:disabled="webhooksSyncing || webhooksLoading"
								@click="triggerSyncWebhooks()"
								style="width:100%"
							>
								<template x-if="webhooksSyncing">
									<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Syncing', 'leat-crm' ); ?>&hellip;</span>
								</template>
								<template x-if="!webhooksSyncing && webhookSyncSuccess">
									<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Synced!', 'leat-crm' ); ?></span>
								</template>
								<template x-if="!webhooksSyncing && !webhookSyncSuccess">
									<span><?php esc_html_e( 'Sync Webhooks', 'leat-crm' ); ?></span>
								</template>
							</button>
							<div x-show="webhookSyncError" class="ls__field-error" x-text="webhookSyncError" style="margin-top:8px"></div>
						</div>
					</div>

					<!-- Need help block -->
					<div class="ls__help-block">
						<p class="ls__help-eyebrow"><span class="ls__help-dot"></span> <?php esc_html_e( 'Need help?', 'leat-crm' ); ?></p>
						<p class="ls__help-desc"><?php esc_html_e( 'Visit the Leat documentation for setup guides and API references.', 'leat-crm' ); ?></p>
						<a href="<?php echo esc_url( self::docs_url( 'getting-started' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'View documentation', 'leat-crm' ); ?> &rarr;</a>
					</div>

				</aside><!-- /.ls__col-aside -->

			</div><!-- /.ls__tab-layout (webhooks) -->

			<!-- ── Earn Rules tab layout ──────────────────────────────── -->
			<div class="ls__tab-layout" x-show="isView('earn-rules')">

				<!-- Main column: list or form -->
				<div class="ls__col-main">

					<div x-show="earnRulesLoading" class="ls__rule-loading">
						<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
					</div>

					<div x-show="earnRuleError && !earnRulesLoading" class="ls__alert ls__alert--error" x-text="earnRuleError"></div>

					<!-- Rule list (shown when no rule selected) -->
					<div class="ls__card" x-show="!activeEarnRule && !earnRulesLoading">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Earn Rules', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Click a rule to edit its settings.', 'leat-crm' ); ?></p>
							</div>
							<button type="button" class="ls__btn ls__btn--primary ls__btn--sm" @click="openCreateEarnRuleDialog()">
								<?php esc_html_e( 'Add earn rule', 'leat-crm' ); ?>
							</button>
						</div>

						<div x-show="earnRules.length === 0" class="ls__wh-empty">
							<?php esc_html_e( 'No earn rules yet. Add one to get started.', 'leat-crm' ); ?>
						</div>

						<template x-for="rule in earnRules" :key="rule.id">
							<div
								class="ls__rule-row"
								@click="selectEarnRule(rule)"
								role="button"
								tabindex="0"
								@keydown.enter="selectEarnRule(rule)"
							>
								<div class="ls__rule-row-main">
									<span class="ls__rule-name" x-text="rule.title?.value || '&mdash;'"></span>
									<div class="ls__rule-chips">
										<span
											class="ls__badge"
											:class="rule.status?.value === 'publish' ? 'ls__badge--active' : 'ls__badge--inactive'"
											x-text="rule.status?.value === 'publish' ? 'Published' : 'Draft'"
										></span>
										<span class="ls__rule-type-chip" x-text="ruleTypeLabel(rule)"></span>
									</div>
								</div>
								<i data-lucide="chevron-right" class="ls__rule-arrow"></i>
							</div>
						</template>
					</div>

					<!-- Create Earn Rule dialog -->
					<div class="ls__dialog-overlay" x-show="earnRuleDialogOpen" x-cloak @click.self="earnRuleDialogOpen = false" @keydown.escape.window="earnRuleDialogOpen = false">
						<div class="ls__dialog">
							<div class="ls__dialog-hdr">
								<h3 class="ls__dialog-title"><?php esc_html_e( 'Add earn rule', 'leat-crm' ); ?></h3>
								<button type="button" class="ls__dialog-close" @click="earnRuleDialogOpen = false">&times;</button>
							</div>
							<form @submit.prevent="createEarnRule()">
								<div class="ls__dialog-body">
									<div class="ls__field">
										<label for="er-new-title" class="ls__field-label"><?php esc_html_e( 'Title', 'leat-crm' ); ?></label>
										<p class="ls__field-desc"><?php esc_html_e( 'Only visible to you.', 'leat-crm' ); ?></p>
										<input id="er-new-title" type="text" x-model="earnRuleNewTitle" class="ls__input" :class="{ 'ls__input--error': earnRuleCreateError && !earnRuleNewTitle.trim() }" />
									</div>
									<div class="ls__field">
										<label for="er-new-type" class="ls__field-label"><?php esc_html_e( 'Rule type', 'leat-crm' ); ?></label>
										<select id="er-new-type" x-model="earnRuleNewType" class="ls__select">
											<template x-for="t in allowedEarnRuleTypes()" :key="t.value">
												<option :value="t.value" x-text="t.label"></option>
											</template>
										</select>
									</div>
									<div x-show="earnRuleCreateError" class="ls__alert ls__alert--error" style="margin-bottom:0" x-text="earnRuleCreateError"></div>
								</div>
								<div class="ls__dialog-footer">
									<button type="button" class="ls__btn ls__btn--outline" @click="earnRuleDialogOpen = false"><?php esc_html_e( 'Cancel', 'leat-crm' ); ?></button>
									<button type="submit" class="ls__btn ls__btn--primary" :disabled="earnRuleCreating">
										<template x-if="earnRuleCreating">
											<span><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Creating', 'leat-crm' ); ?>&hellip;</span>
										</template>
										<template x-if="!earnRuleCreating">
											<span><?php esc_html_e( 'Create', 'leat-crm' ); ?></span>
										</template>
									</button>
								</div>
							</form>
						</div>
					</div>

					<!-- Edit form (shown when rule selected) -->
					<template x-if="activeEarnRule">
					<div>

						<!-- Back + title bar -->
						<div class="ls__rule-back-bar">
							<button type="button" class="ls__back-btn" @click="selectEarnRule(null)">
								<i data-lucide="arrow-left" style="width:14px;height:14px"></i> <?php esc_html_e( 'Back to list', 'leat-crm' ); ?>
							</button>
							<div class="ls__rule-back-bar-right">
								<h2 class="ls__card-title" x-text="activeEarnRule?.title?.value || '<?php echo esc_attr__( 'Edit Rule', 'leat-crm' ); ?>'"></h2>
								<button
									type="button"
									class="ls__btn--icon ls__btn--icon-danger"
									style="margin-left:auto"
									:disabled="earnRulesSaving"
									@click="confirm('<?php echo esc_attr__( 'Delete this earn rule? This cannot be undone.', 'leat-crm' ); ?>') && deleteEarnRule(activeEarnRule.id)"
									title="<?php echo esc_attr__( 'Delete rule', 'leat-crm' ); ?>"
								><i data-lucide="trash-2"></i></button>
							</div>
						</div>

						<div class="ls__tab-layout">
							<!-- Main column -->
							<div class="ls__col-main">

								<!-- General card -->
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'General', 'leat-crm' ); ?></h2>
										</div>
									</div>

									<!-- PLACE_ORDER info alert -->
									<div x-show="activeEarnRule?.type?.value === 'PLACE_ORDER'" class="ls__alert ls__alert--info" style="margin: 16px 20px">
										<?php
										printf(
											/* translators: %1$s: opening anchor tag, %2$s: closing anchor tag */
											esc_html__( 'These settings control the appearance on your WordPress site. The actual points calculation is configured in the %1$sLeat Dashboard%2$s.', 'leat-crm' ),
											'<a href="' . esc_url( self::LEAT_EARN_RULES_URL ) . '" target="_blank" rel="noopener noreferrer" class="ls__link">',
											'</a>'
										);
										?>
									</div>

									<!-- Title -->
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label" x-text="activeEarnRule?.title?.label || '<?php echo esc_attr__( 'Title', 'leat-crm' ); ?>'"></label>
										</div>
										<input type="text" x-model="activeEarnRule.title.value" class="ls__input" />
										<p x-show="activeEarnRule?.title?.description" class="ls__field-desc" x-text="activeEarnRule.title.description"></p>
									</div>

									<!-- Label (translatable) -->
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label" x-text="activeEarnRule?.label?.label || '<?php echo esc_attr__( 'Label', 'leat-crm' ); ?>'"></label>
										</div>
										<div class="ls__translatable">
											<div class="ls__lang-tabs" x-show="langs.length > 1">
												<template x-for="lang in langs" :key="lang">
													<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
												</template>
											</div>
											<input
												type="text"
												:value="ruleTranslatableValue(activeEarnRule?.label)"
												@input="setRuleTranslatableValue(activeEarnRule.label, $event.target.value)"
												class="ls__input"
											/>
										</div>
										<p x-show="activeEarnRule?.label?.description" class="ls__field-desc" x-html="activeEarnRule.label.description"></p>
									</div>

									<!-- Credits (hidden for PLACE_ORDER) -->
									<div class="ls__field" x-show="activeEarnRule?.type?.value !== 'PLACE_ORDER'">
										<div class="ls__field-hdr">
											<label class="ls__field-label" x-text="activeEarnRule?.credits?.label || '<?php echo esc_attr__( 'Points', 'leat-crm' ); ?>'"></label>
										</div>
										<input type="number" x-model.number="activeEarnRule.credits.value" class="ls__input" min="0" />
										<p x-show="activeEarnRule?.credits?.description" class="ls__field-desc" x-text="activeEarnRule.credits.description"></p>
									</div>
								</div>

								<!-- Display card: optional button text and instructions -->
								<div class="ls__card" x-show="activeEarnRule?.buttonText || activeEarnRule?.instructions">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Display', 'leat-crm' ); ?></h2>
										</div>
									</div>

									<!-- Button text (translatable; empty uses the block's button text) -->
									<div class="ls__field" x-show="activeEarnRule?.buttonText">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-button-text" x-text="activeEarnRule?.buttonText?.label || '<?php echo esc_attr__( 'Button text', 'leat-crm' ); ?>'"></label>
										</div>
										<div class="ls__translatable">
											<div class="ls__lang-tabs" x-show="langs.length > 1">
												<template x-for="lang in langs" :key="lang">
													<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
												</template>
											</div>
											<input
												id="ls-earn-rule-button-text"
												type="text"
												maxlength="60"
												:value="ruleTranslatableValue(activeEarnRule?.buttonText)"
												@input="setRuleTranslatableValue(activeEarnRule.buttonText, $event.target.value)"
												class="ls__input"
											/>
										</div>
										<p class="ls__field-desc" x-text="activeEarnRule?.buttonText?.description"></p>
									</div>

									<!-- Instructions (translatable plain text) -->
									<div class="ls__field" x-show="activeEarnRule?.instructions">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-instructions" x-text="activeEarnRule?.instructions?.label || '<?php echo esc_attr__( 'Instructions', 'leat-crm' ); ?>'"></label>
										</div>
										<div class="ls__translatable">
											<div class="ls__lang-tabs" x-show="langs.length > 1">
												<template x-for="lang in langs" :key="lang">
													<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
												</template>
											</div>
											<textarea
												id="ls-earn-rule-instructions"
												rows="3"
												maxlength="500"
												:value="ruleTranslatableValue(activeEarnRule?.instructions)"
												@input="setRuleTranslatableValue(activeEarnRule.instructions, $event.target.value)"
												class="ls__input"
											></textarea>
										</div>
										<p class="ls__field-desc" x-text="activeEarnRule?.instructions?.description"></p>
									</div>
								</div>

								<!-- Tiers card (not for PLACE_ORDER: Leat computes order points) -->
								<div class="ls__card" x-show="activeEarnRule && activeEarnRule?.type?.value !== 'PLACE_ORDER'">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Tiers', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field">
										<p class="ls__field-desc" style="margin-top:0"><?php esc_html_e( 'Only members in the selected tiers see this rule and can earn it. Leave every tier unselected to offer it to all members.', 'leat-crm' ); ?></p>
										<p class="ls__field-desc" x-show="earnRuleTiersLoading"><?php esc_html_e( 'Loading tiers…', 'leat-crm' ); ?></p>
										<div class="ls__alert ls__alert--error" x-show="earnRuleTiersError" style="margin:8px 0">
											<?php esc_html_e( 'Your Leat tiers could not be loaded.', 'leat-crm' ); ?>
											<button type="button" class="ls__link-btn" @click="loadEarnRuleTiers()"><?php esc_html_e( 'Try again', 'leat-crm' ); ?></button>
										</div>
										<p class="ls__field-desc" x-show="earnRuleTiersLoaded && earnRuleTierOptions().length === 0"><?php esc_html_e( 'Your Leat program has no tiers.', 'leat-crm' ); ?></p>
										<div class="ls__checkboxes" x-show="earnRuleTierOptions().length > 0">
											<template x-for="tier in earnRuleTierOptions()" :key="tier.id">
												<label class="ls__checkbox">
													<input type="checkbox" :value="tier.id" x-model="activeEarnRule.leatTierUuids" class="ls__checkbox-input" />
													<span x-show="!tier.unknown" x-text="tier.name"></span>
													<span x-show="tier.unknown"><?php esc_html_e( 'Unknown tier', 'leat-crm' ); ?> (<code x-text="tier.id"></code>)</span>
												</label>
											</template>
										</div>
									</div>
								</div>

								<!-- Rule settings card (PLACE_ORDER) -->
								<div class="ls__card" x-show="activeEarnRule?.type?.value === 'PLACE_ORDER'">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Rule settings', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label" x-text="activeEarnRule?.minimumOrderAmount?.label || '<?php echo esc_attr__( 'Minimum order amount', 'leat-crm' ); ?>'"></label>
										</div>
										<input type="number" x-model.number="activeEarnRule.minimumOrderAmount.value" class="ls__input" min="0" step="1" />
										<p x-show="activeEarnRule?.minimumOrderAmount?.description" class="ls__field-desc" x-text="activeEarnRule.minimumOrderAmount.description"></p>
									</div>
									<div class="ls__field" x-show="activeEarnRule?.linkUrl">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-order-link" x-text="activeEarnRule?.linkUrl?.label || '<?php echo esc_attr__( 'Link', 'leat-crm' ); ?>'"></label>
										</div>
										<input id="ls-earn-rule-order-link" type="url" x-model="activeEarnRule.linkUrl.value" class="ls__input" placeholder="https://" />
										<p x-show="activeEarnRule?.linkUrl?.description" class="ls__field-desc" x-text="activeEarnRule.linkUrl.description"></p>
									</div>
								</div>

								<!-- Rule settings card (Social types) -->
								<div class="ls__card" x-show="['LIKE_ON_FACEBOOK','FOLLOW_ON_INSTAGRAM','FOLLOW_ON_TIKTOK','FOLLOW_ON_X'].includes(activeEarnRule?.type?.value)">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Rule settings', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label" x-text="activeEarnRule?.socialHandle?.label || '<?php echo esc_attr__( 'Social handle', 'leat-crm' ); ?>'"></label>
										</div>
										<input type="text" x-model="activeEarnRule.socialHandle.value" class="ls__input" />
										<p x-show="activeEarnRule?.socialHandle?.description" class="ls__field-desc" x-text="activeEarnRule.socialHandle.description"></p>
									</div>
								</div>

								<!-- Rule settings card (VISIT_LINK) -->
								<div class="ls__card" x-show="activeEarnRule?.type?.value === 'VISIT_LINK'">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Rule settings', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field" x-show="activeEarnRule?.linkUrl">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-link-url" x-text="activeEarnRule?.linkUrl?.label || '<?php echo esc_attr__( 'Link URL', 'leat-crm' ); ?>'"></label>
										</div>
										<input id="ls-earn-rule-link-url" type="url" x-model="activeEarnRule.linkUrl.value" class="ls__input" placeholder="https://" />
										<p x-show="activeEarnRule?.linkUrl?.description" class="ls__field-desc" x-text="activeEarnRule.linkUrl.description"></p>
									</div>
								</div>

								<!-- Rule settings card (NEWSLETTER_SIGNUP) -->
								<div class="ls__card" x-show="activeEarnRule?.type?.value === 'NEWSLETTER_SIGNUP'">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Rule settings', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__alert ls__alert--info" style="margin: 16px 20px">
										<?php esc_html_e( 'Logged-in members who are not subscribed yet see a Subscribe button. Clicking it subscribes them to your Marketing consent subscription in Leat and awards these points once. Members subscribed automatically when they joined earn nothing. Customers only see this rule while a Marketing consent subscription is selected.', 'leat-crm' ); ?>
									</div>
								</div>

								<!-- Rule settings card (CUSTOM_EVENT) -->
								<div class="ls__card" x-show="activeEarnRule?.type?.value === 'CUSTOM_EVENT'">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Rule settings', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field" x-show="activeEarnRule?.eventKey">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-event-key" x-text="activeEarnRule?.eventKey?.label || '<?php echo esc_attr__( 'Event key', 'leat-crm' ); ?>'"></label>
										</div>
										<input id="ls-earn-rule-event-key" type="text" x-model="activeEarnRule.eventKey.value" class="ls__input" pattern="[a-z0-9_\-]+" maxlength="100" spellcheck="false" />
										<p x-show="activeEarnRule?.eventKey?.description" class="ls__field-desc" x-text="activeEarnRule.eventKey.description"></p>
									</div>
									<div class="ls__field" x-show="activeEarnRule?.linkUrl">
										<div class="ls__field-hdr">
											<label class="ls__field-label" for="ls-earn-rule-event-link" x-text="activeEarnRule?.linkUrl?.label || '<?php echo esc_attr__( 'Link', 'leat-crm' ); ?>'"></label>
										</div>
										<input id="ls-earn-rule-event-link" type="url" x-model="activeEarnRule.linkUrl.value" class="ls__input" placeholder="https://" />
										<p x-show="activeEarnRule?.linkUrl?.description" class="ls__field-desc" x-text="activeEarnRule.linkUrl.description"></p>
									</div>
									<div class="ls__alert ls__alert--info" style="margin: 0 20px 16px">
										<?php esc_html_e( 'Customers cannot claim this rule themselves. Your code awards it, once per customer, by calling:', 'leat-crm' ); ?>
										<code style="display:block;margin-top:6px" x-text="'do_action( \'leat_custom_event\', $user_id, \'' + ( activeEarnRule?.eventKey?.value || 'your-event-key' ) + '\' );'"></code>
									</div>
								</div>

								<!-- Error -->
								<div x-show="earnRuleError" class="ls__alert ls__alert--error" x-text="earnRuleError"></div>

								<!-- Save button -->
								<div class="ls__rule-form-footer" style="padding:0;border:none">

									<!-- Active rule: simple save -->
									<template x-if="activeEarnRule?.status?.value === 'publish'">
										<button
											type="button"
											class="ls__btn ls__btn--primary"
											:class="{ 'ls__save-btn--saved': earnRuleSaved }"
											:disabled="earnRulesSaving"
											@click="saveEarnRule()"
										>
											<template x-if="earnRulesSaving">
												<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
											</template>
											<template x-if="!earnRulesSaving && earnRuleSaved">
												<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
											</template>
											<template x-if="!earnRulesSaving && !earnRuleSaved">
												<span><?php esc_html_e( 'Save rule', 'leat-crm' ); ?></span>
											</template>
										</button>
									</template>

									<!-- Draft rule: split button -->
									<template x-if="activeEarnRule?.status?.value !== 'publish'">
										<div class="ls__split-btn" @click.outside="earnRuleSaveMenuOpen = false">
											<button
												type="button"
												class="ls__split-btn-main ls__btn ls__btn--primary"
												:class="{ 'ls__save-btn--saved': earnRuleSaved }"
												:disabled="earnRulesSaving"
												@click="saveEarnRule(true)"
											>
												<template x-if="earnRulesSaving">
													<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
												</template>
												<template x-if="!earnRulesSaving && earnRuleSaved">
													<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
												</template>
												<template x-if="!earnRulesSaving && !earnRuleSaved">
													<span><?php esc_html_e( 'Save and activate', 'leat-crm' ); ?></span>
												</template>
											</button>
											<button type="button" class="ls__split-btn-toggle ls__btn ls__btn--primary" :disabled="earnRulesSaving" @click="earnRuleSaveMenuOpen = !earnRuleSaveMenuOpen">
												<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
											</button>
											<div class="ls__split-btn-menu" x-show="earnRuleSaveMenuOpen" x-cloak>
												<button type="button" class="ls__split-btn-option" @click="earnRuleSaveMenuOpen = false; saveEarnRule()"><?php esc_html_e( 'Save as draft', 'leat-crm' ); ?></button>
											</div>
										</div>
									</template>

								</div>

							</div><!-- /.ls__col-main -->

							<!-- Aside column -->
							<aside class="ls__col-aside">

								<!-- Details card -->
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Details', 'leat-crm' ); ?></h2>
										</div>
									</div>

									<!-- Status -->
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label"><?php esc_html_e( 'Status', 'leat-crm' ); ?></label>
										</div>
										<select x-model="activeEarnRule.status.value" class="ls__select">
											<template x-for="opt in Object.entries(activeEarnRule?.status?.options || {})" :key="opt[0]">
												<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activeEarnRule?.status?.value"></option>
											</template>
										</select>
										<p x-show="activeEarnRule?.status?.description" class="ls__field-desc" x-text="activeEarnRule.status.description"></p>
									</div>

									<!-- Type (read-only badge) -->
									<div class="ls__field">
										<div class="ls__field-hdr">
											<label class="ls__field-label"><?php esc_html_e( 'Type', 'leat-crm' ); ?></label>
										</div>
										<span class="ls__rule-type-chip" x-text="ruleTypeLabel(activeEarnRule)"></span>
									</div>
								</div>

								<!-- Icon card (WordPress 7.1+ icon registry) -->
								<div class="ls__card" x-show="earnRuleIconsSupported && activeEarnRule?.icon">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Icon', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__field">
										<div class="ls__icon-field">
											<div class="ls__icon-preview" x-html="earnRuleIconPreview()" aria-hidden="true"></div>
											<div class="ls__icon-field-meta">
												<span class="ls__icon-field-name" x-show="activeEarnRule?.icon?.value" x-text="earnRuleIconLabel()"></span>
												<span class="ls__icon-field-name" x-show="!activeEarnRule?.icon?.value"><?php esc_html_e( 'Default for this rule type', 'leat-crm' ); ?></span>
												<div class="ls__icon-field-actions">
													<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="openEarnRuleIconPicker()"><?php esc_html_e( 'Choose icon', 'leat-crm' ); ?></button>
													<button type="button" class="ls__link-btn" x-show="activeEarnRule?.icon?.value" @click="clearEarnRuleIcon()"><?php esc_html_e( 'Use default', 'leat-crm' ); ?></button>
												</div>
											</div>
										</div>
										<p x-show="activeEarnRule?.icon?.description" class="ls__field-desc" x-text="activeEarnRule?.icon?.description"></p>
									</div>
								</div>

								<!-- Icon picker dialog -->
								<div class="ls__dialog-overlay" x-show="earnRuleIconPickerOpen" x-cloak @click.self="earnRuleIconPickerOpen = false" @keydown.escape.window="earnRuleIconPickerOpen = false">
									<div class="ls__dialog ls__dialog--icons" role="dialog" aria-modal="true" aria-labelledby="er-icon-picker-title">
										<div class="ls__dialog-hdr">
											<h3 id="er-icon-picker-title" class="ls__dialog-title"><?php esc_html_e( 'Choose an icon', 'leat-crm' ); ?></h3>
											<button type="button" class="ls__dialog-close" @click="earnRuleIconPickerOpen = false" aria-label="<?php echo esc_attr__( 'Close', 'leat-crm' ); ?>">&times;</button>
										</div>
										<div class="ls__dialog-body">
											<div class="ls__icon-toolbar">
												<input
													type="search"
													x-model="earnRuleIconSearch"
													class="ls__input"
													placeholder="<?php echo esc_attr__( 'Search icons', 'leat-crm' ); ?>"
													aria-label="<?php echo esc_attr__( 'Search icons', 'leat-crm' ); ?>"
												/>
												<label class="ls__btn ls__btn--outline ls__btn--sm ls__icon-upload" :class="{ 'ls__icon-upload--busy': earnRuleIconUploading }">
													<input
														type="file"
														accept=".svg,image/svg+xml"
														class="ls__visually-hidden"
														:disabled="earnRuleIconUploading"
														@change="uploadEarnRuleIcon($event)"
														data-max-bytes="<?php echo esc_attr( (string) CustomIconLibrary::MAX_UPLOAD_BYTES ); ?>"
														data-default-label="<?php echo esc_attr__( 'Icon', 'leat-crm' ); ?>"
														data-error-type="<?php echo esc_attr__( 'Choose an SVG file.', 'leat-crm' ); ?>"
														data-error-size="<?php echo esc_attr( sprintf( /* translators: %d: maximum file size in kilobytes. */ __( 'The file is larger than %d KB.', 'leat-crm' ), (int) ( CustomIconLibrary::MAX_UPLOAD_BYTES / 1024 ) ) ); ?>"
													/>
													<span x-show="!earnRuleIconUploading"><?php esc_html_e( 'Upload SVG', 'leat-crm' ); ?></span>
													<span x-show="earnRuleIconUploading"><?php esc_html_e( 'Uploading', 'leat-crm' ); ?>&hellip;</span>
												</label>
											</div>
											<p class="ls__field-desc ls__icon-upload-help"><?php echo esc_html( sprintf( /* translators: %d: maximum file size in kilobytes. */ __( 'Upload a filled (solid) SVG icon of up to %d KB. Outline icons drawn with strokes are not supported.', 'leat-crm' ), (int) ( CustomIconLibrary::MAX_UPLOAD_BYTES / 1024 ) ) ); ?></p>
											<div x-show="earnRuleIconUploadError" class="ls__alert ls__alert--error" role="alert" x-text="earnRuleIconUploadError"></div>
											<div class="ls__lang-tabs ls__icon-tabs" role="tablist" x-show="earnRuleIconCollections.length > 1">
												<button type="button" role="tab" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': earnRuleIconCollection === '' }" :aria-selected="earnRuleIconCollection === ''" @click="earnRuleIconCollection = ''"><?php esc_html_e( 'All', 'leat-crm' ); ?></button>
												<template x-for="collection in earnRuleIconCollections" :key="collection.slug">
													<button type="button" role="tab" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': earnRuleIconCollection === collection.slug }" :aria-selected="earnRuleIconCollection === collection.slug" @click="earnRuleIconCollection = collection.slug" x-text="collection.label"></button>
												</template>
											</div>
											<div x-show="earnRuleIconsLoading" class="ls__rule-loading">
												<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading icons', 'leat-crm' ); ?>&hellip;
											</div>
											<div x-show="earnRuleIconsError" class="ls__alert ls__alert--error" x-text="earnRuleIconsError"></div>
											<div x-show="earnRuleIconsLoaded && !earnRuleIconsLoading">
												<div class="ls__icon-grid">
													<template x-for="icon in filteredEarnRuleIcons()" :key="icon.name">
														<div class="ls__icon-option-wrap">
															<button
																type="button"
																class="ls__icon-option"
																:class="{ 'ls__icon-option--selected': icon.name === activeEarnRule?.icon?.value }"
																:aria-pressed="icon.name === activeEarnRule?.icon?.value"
																:title="icon.name"
																@click="selectEarnRuleIcon(icon)"
															>
																<span class="ls__icon-option-svg" x-html="icon.content" aria-hidden="true"></span>
																<span class="ls__icon-option-label" x-text="icon.label"></span>
															</button>
															<button
																type="button"
																class="ls__icon-option-delete"
																x-show="icon.collection === '<?php echo esc_js( CustomIconLibrary::COLLECTION ); ?>'"
																:aria-label="'<?php echo esc_js( __( 'Delete icon', 'leat-crm' ) ); ?>: ' + icon.label"
																title="<?php echo esc_attr__( 'Delete icon', 'leat-crm' ); ?>"
																@click="confirm('<?php echo esc_js( __( 'Delete this icon? Earn rules that use it will show their default icon.', 'leat-crm' ) ); ?>') && deleteEarnRuleIcon(icon)"
															>&times;</button>
														</div>
													</template>
												</div>
												<p x-show="filteredEarnRuleIcons().length === 0" class="ls__wh-empty"><?php esc_html_e( 'No icons match your search.', 'leat-crm' ); ?></p>
											</div>
										</div>
									</div>
								</div>

							</aside><!-- /.ls__col-aside -->
						</div><!-- /.ls__tab-layout -->

					</div>
					</template>

				</div><!-- /.ls__col-main -->

				<!-- Aside column (list view) -->
				<aside class="ls__col-aside" x-show="!activeEarnRule">

					<div class="ls__help-block">
						<p class="ls__help-eyebrow"><span class="ls__help-dot"></span> <?php esc_html_e( 'About Earn Rules', 'leat-crm' ); ?></p>
						<p class="ls__help-desc"><?php esc_html_e( 'Earn rules decide how customers collect points. Add a rule with Add earn rule, then set the text customers see for it.', 'leat-crm' ); ?></p>
						<a href="<?php echo esc_url( self::docs_url( 'earn-rules' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Read the docs', 'leat-crm' ); ?> &rarr;</a>
						<a href="<?php echo esc_url( self::LEAT_EARN_RULES_URL ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Open Leat Dashboard', 'leat-crm' ); ?> &rarr;</a>
					</div>

				</aside><!-- /.ls__col-aside -->

			</div><!-- /.ls__tab-layout (earn-rules) -->

			<?php $this->render_customers_tab(); ?>

			<?php AnalyticsView::render_tab(); ?>

			<?php GiftcardOverviewView::render_tab(); ?>

			<!-- ── Spend Rules tab layout ──────────────────────────────── -->
			<div class="ls__tab-layout" x-show="isView('rewards')">

				<!-- Main column: list or form -->
				<div class="ls__col-main">

					<div x-show="spendRulesLoading" class="ls__rule-loading">
						<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
					</div>

					<div x-show="spendRuleError && !spendRulesLoading" class="ls__alert ls__alert--error" x-text="spendRuleError"></div>

					<!-- Rule list (shown when no rule selected) -->
					<div class="ls__card" x-show="!activeSpendRule && !spendRulesLoading">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Rewards', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Click a reward to edit its display settings.', 'leat-crm' ); ?></p>
								<p class="ls__card-desc"><?php esc_html_e( 'Rewards created in Leat appear here after you import them.', 'leat-crm' ); ?></p>
							</div>
							<div class="ls__list-actions">
								<button
									type="button"
									class="ls__btn ls__btn--outline ls__btn--sm"
									:disabled="spendRulesSyncing"
									@click="syncSpendRules()"
								>
									<template x-if="spendRulesSyncing">
										<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Importing', 'leat-crm' ); ?>&hellip;</span>
									</template>
									<template x-if="!spendRulesSyncing && spendRulesSyncSuccess">
										<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Done!', 'leat-crm' ); ?></span>
									</template>
									<template x-if="!spendRulesSyncing && !spendRulesSyncSuccess">
										<span><?php esc_html_e( 'Import from Leat', 'leat-crm' ); ?></span>
									</template>
								</button>
								<a
									href="<?php echo esc_url( self::LEAT_REWARDS_URL ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									class="ls__btn ls__btn--secondary ls__btn--sm"
								><?php esc_html_e( 'Create in Leat', 'leat-crm' ); ?> &nearr;</a>
							</div>
						</div>

						<div x-show="spendRules.length === 0" class="ls__wh-empty">
							<?php
							/* translators: 1: opening anchor tag to the Leat Dashboard, 2: closing anchor tag, 3: opening anchor tag to the rewards guide. */
							printf( esc_html__( 'No rewards found. Create them in the %1$sLeat Dashboard%2$s, then import them with Import from Leat. %3$sLearn how rewards work%2$s.', 'leat-crm' ), '<a href="' . esc_url( self::LEAT_REWARDS_URL ) . '" target="_blank" rel="noopener noreferrer" class="ls__link">', '</a>', '<a href="' . esc_url( self::docs_url( 'rewards' ) ) . '" target="_blank" rel="noopener noreferrer" class="ls__link">' );
							?>
						</div>

						<template x-for="rule in spendRules" :key="rule.id">
							<div
								class="ls__rule-row"
								@click="selectSpendRule(rule)"
								role="button"
								tabindex="0"
								@keydown.enter="selectSpendRule(rule)"
							>
								<div class="ls__rule-row-main">
									<span class="ls__rule-name" x-text="rule.title?.value || '&mdash;'"></span>
									<div class="ls__rule-chips">
										<span
											class="ls__badge"
											:class="rule.status?.value === 'publish' ? 'ls__badge--active' : 'ls__badge--inactive'"
											x-text="rule.status?.value === 'publish' ? 'Published' : 'Draft'"
										></span>
										<span class="ls__rule-type-chip" x-text="ruleTypeLabel(rule)"></span>
									</div>
								</div>
								<i data-lucide="chevron-right" class="ls__rule-arrow"></i>
							</div>
						</template>
					</div>

					<!-- Edit form (shown when rule selected) -->
					<template x-if="activeSpendRule">
					<div class="ls__card">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<button type="button" class="ls__back-btn" @click="selectSpendRule(null)">
									<i data-lucide="arrow-left" style="width:14px;height:14px"></i> <?php esc_html_e( 'Back to list', 'leat-crm' ); ?>
								</button>
								<h2 class="ls__card-title" x-text="activeSpendRule?.title?.value || 'Edit Reward'"></h2>
								<p class="ls__card-desc" x-text="ruleTypeLabel(activeSpendRule)"></p>
							</div>
							<button
								type="button"
								class="ls__btn--icon ls__btn--icon-danger"
								:disabled="spendRulesSaving"
								@click="confirm('Delete this reward? This cannot be undone.') && deleteSpendRule(activeSpendRule.id)"
								title="<?php echo esc_attr__( 'Delete reward', 'leat-crm' ); ?>"
							><i data-lucide="trash-2"></i></button>
						</div>

						<!-- Type (read-only display) -->
						<div class="ls__field">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Type', 'leat-crm' ); ?></label>
							</div>
							<select x-model="activeSpendRule.type.value" class="ls__select">
								<template x-for="opt in Object.entries(activeSpendRule?.type?.options || {})" :key="opt[0]">
									<option :value="opt[0]" x-text="opt[1].label" :selected="opt[0] === activeSpendRule?.type?.value"></option>
								</template>
							</select>
						</div>

						<!-- Internal title (read-only per API, not shown to customers) -->
						<div class="ls__field">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Internal title', 'leat-crm' ); ?></label>
							</div>
							<input type="text" x-model="activeSpendRule.title.value" class="ls__input" readonly />
							<p class="ls__field-desc"><?php esc_html_e( 'Used to identify this reward in the admin. Not shown to customers. They see the Label below.', 'leat-crm' ); ?></p>
						</div>

						<!-- Label (translatable) -->
						<div class="ls__field" x-show="activeSpendRule?.label">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.label?.label || 'Label'"></label>
							</div>
							<div class="ls__translatable">
								<div class="ls__lang-tabs" x-show="langs.length > 1">
									<template x-for="lang in langs" :key="lang">
										<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
									</template>
								</div>
								<input
									type="text"
									:value="ruleTranslatableValue(activeSpendRule?.label)"
									@input="setRuleTranslatableValue(activeSpendRule.label, $event.target.value)"
									class="ls__input"
								/>
							</div>
						</div>

						<!-- Description (translatable) -->
						<div class="ls__field" x-show="activeSpendRule?.description">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.description?.label || 'Description'"></label>
							</div>
							<div class="ls__translatable">
								<div class="ls__lang-tabs" x-show="langs.length > 1">
									<template x-for="lang in langs" :key="lang">
										<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
									</template>
								</div>
								<input
									type="text"
									:value="ruleTranslatableValue(activeSpendRule?.description)"
									@input="setRuleTranslatableValue(activeSpendRule.description, $event.target.value)"
									class="ls__input"
								/>
							</div>
						</div>

						<!-- Reward Terms -->
						<div class="ls__field" x-show="activeSpendRule?.rewardTerms">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.rewardTerms?.label || 'Reward terms'"></label>
							</div>
							<div class="ls__translatable">
								<div class="ls__lang-tabs" x-show="langs.length > 1">
									<template x-for="lang in langs" :key="lang">
										<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
									</template>
								</div>
								<input
									type="text"
									:value="ruleTranslatableValue(activeSpendRule?.rewardTerms)"
									@input="setRuleTranslatableValue(activeSpendRule.rewardTerms, $event.target.value)"
									class="ls__input"
								/>
							</div>
						</div>

						<!-- Button text (translatable; empty uses the block's button text) -->
						<div class="ls__field" x-show="activeSpendRule?.buttonText">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.buttonText?.label || 'Button text'"></label>
							</div>
							<div class="ls__translatable">
								<div class="ls__lang-tabs" x-show="langs.length > 1">
									<template x-for="lang in langs" :key="lang">
										<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
									</template>
								</div>
								<input
									type="text"
									maxlength="100"
									:value="ruleTranslatableValue(activeSpendRule?.buttonText)"
									@input="setRuleTranslatableValue(activeSpendRule.buttonText, $event.target.value)"
									class="ls__input"
								/>
							</div>
							<p class="ls__field-desc" x-text="activeSpendRule?.buttonText?.description"></p>
						</div>

						<!-- Discount Type (ORDER_DISCOUNT, FREE_PRODUCT, CATEGORY) -->
						<div class="ls__field" x-show="activeSpendRule?.discountType && ['ORDER_DISCOUNT','FREE_PRODUCT','CATEGORY'].includes(activeSpendRule?.type?.value)">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.discountType?.label || 'Discount Type'"></label>
							</div>
							<select x-model="activeSpendRule.discountType.value" class="ls__select">
								<template x-for="opt in Object.entries(activeSpendRule?.discountType?.options || {})" :key="opt[0]">
									<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activeSpendRule?.discountType?.value"></option>
								</template>
							</select>
						</div>

						<!-- Discount Value -->
						<div class="ls__field" x-show="activeSpendRule?.discountValue && ['ORDER_DISCOUNT','FREE_PRODUCT','CATEGORY'].includes(activeSpendRule?.type?.value)">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.discountValue?.label || 'Discount Value'"></label>
							</div>
							<input type="number" x-model.number="activeSpendRule.discountValue.value" class="ls__input" min="0" step="0.01" />
						</div>

						<!-- Store credit and gift card rewards: the card's value and the Leat gift card program it is issued from -->
						<template x-if="isGiftcardRewardType(activeSpendRule)">
							<div x-effect="loadSpendRuleGiftcardPrograms()">
								<div class="ls__field">
									<div class="ls__field-hdr">
										<label class="ls__field-label" for="leat-spend-rule-giftcard-value" x-text="activeSpendRule?.giftcardValue?.label || 'Value'"></label>
									</div>
									<input id="leat-spend-rule-giftcard-value" type="number" x-model.number="activeSpendRule.giftcardValue.value" class="ls__input" min="0.01" step="0.01" />
									<p class="ls__field-desc" x-text="activeSpendRule?.giftcardValue?.description"></p>
								</div>

								<div class="ls__field">
									<div class="ls__field-hdr">
										<label class="ls__field-label" for="leat-spend-rule-giftcard-program" x-text="activeSpendRule?.giftcardProgramUuid?.label || 'Gift card program'"></label>
									</div>
									<select id="leat-spend-rule-giftcard-program" x-model="activeSpendRule.giftcardProgramUuid.value" class="ls__select" :disabled="spendRuleGiftcardProgramsLoading">
										<option value=""><?php esc_html_e( 'Choose a gift card program', 'leat-crm' ); ?></option>
										<template x-for="program in spendRuleGiftcardPrograms" :key="program.uuid">
											<option :value="program.uuid" x-text="giftcardProgramOptionLabel(program)" :selected="program.uuid === activeSpendRule?.giftcardProgramUuid?.value"></option>
										</template>
									</select>
									<p class="ls__field-desc" x-show="spendRuleGiftcardProgramsLoading"><?php esc_html_e( 'Loading gift card programs from Leat…', 'leat-crm' ); ?></p>
									<div x-show="spendRuleGiftcardProgramsError" class="ls__alert ls__alert--error" x-text="spendRuleGiftcardProgramsError" style="margin-top:8px"></div>
									<p class="ls__field-desc" x-text="activeSpendRule?.giftcardProgramUuid?.description"></p>
								</div>
							</div>
						</template>

						<!-- Minimum purchase requirements: none, a minimum amount or a minimum quantity of items -->
						<div class="ls__field" x-show="activeSpendRule?.minimumPurchaseAmount && activeSpendRule?.minimumQuantity && !isGiftcardRewardType(activeSpendRule)">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Minimum purchase requirements', 'leat-crm' ); ?></label>
							</div>
							<div class="ls__checkboxes" role="radiogroup">
								<label class="ls__checkbox">
									<input type="radio" name="leat-spend-rule-minimum" value="none" x-model="activeSpendRule.minimumRequirement" class="ls__checkbox-input ls__checkbox-input--radio" />
									<span><?php esc_html_e( 'No minimum requirements', 'leat-crm' ); ?></span>
								</label>
								<label class="ls__checkbox">
									<input type="radio" name="leat-spend-rule-minimum" value="amount" x-model="activeSpendRule.minimumRequirement" class="ls__checkbox-input ls__checkbox-input--radio" />
									<span x-text="activeSpendRule?.minimumPurchaseAmount?.label || 'Minimum purchase amount'"></span>
								</label>
								<label class="ls__checkbox">
									<input type="radio" name="leat-spend-rule-minimum" value="quantity" x-model="activeSpendRule.minimumRequirement" class="ls__checkbox-input ls__checkbox-input--radio" />
									<span x-text="activeSpendRule?.minimumQuantity?.label || 'Minimum quantity of items'"></span>
								</label>
							</div>
							<input type="number" x-show="activeSpendRule?.minimumRequirement === 'amount'" x-model.number="activeSpendRule.minimumPurchaseAmount.value" class="ls__input" min="0" step="0.01" aria-label="<?php esc_attr_e( 'Minimum purchase amount', 'leat-crm' ); ?>" />
							<input type="number" x-show="activeSpendRule?.minimumRequirement === 'quantity'" x-model.number="activeSpendRule.minimumQuantity.value" class="ls__input" min="1" max="10000" step="1" aria-label="<?php esc_attr_e( 'Minimum quantity of items', 'leat-crm' ); ?>" />
						</div>

						<!-- Discount expiration -->
						<div class="ls__field" x-show="activeSpendRule?.discountExpiryUnit && activeSpendRule?.discountExpiryAmount && !isGiftcardRewardType(activeSpendRule)">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.discountExpiryUnit?.label || 'Discount expiration'"></label>
							</div>
							<div style="display:flex;gap:8px">
								<input
									type="number"
									x-show="activeSpendRule?.discountExpiryUnit?.value !== 'never'"
									x-model.number="activeSpendRule.discountExpiryAmount.value"
									class="ls__input"
									style="max-width:120px"
									min="1"
									:max="spendRuleExpiryMax(activeSpendRule)"
									step="1"
									aria-label="<?php esc_attr_e( 'Expires after', 'leat-crm' ); ?>"
								/>
								<select x-model="activeSpendRule.discountExpiryUnit.value" class="ls__select">
									<template x-for="opt in Object.entries(activeSpendRule?.discountExpiryUnit?.options || {})" :key="opt[0]">
										<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activeSpendRule?.discountExpiryUnit?.value"></option>
									</template>
								</select>
							</div>
							<p class="ls__field-desc" x-text="activeSpendRule?.discountExpiryUnit?.description"></p>
						</div>

						<!-- Combinations -->
						<div class="ls__field" x-show="activeSpendRule?.combinesWith && !isGiftcardRewardType(activeSpendRule)">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.combinesWith?.label || 'Combinations'"></label>
							</div>
							<div class="ls__checkboxes">
								<template x-for="opt in spendRuleCombinationOptions(activeSpendRule)" :key="opt[0]">
									<label class="ls__checkbox">
										<input type="checkbox" :value="opt[0]" x-model="activeSpendRule.combinesWith.value" class="ls__checkbox-input" />
										<span x-text="opt[1]?.label || opt[0]"></span>
									</label>
								</template>
							</div>
							<p class="ls__field-desc" x-text="activeSpendRule?.combinesWith?.description"></p>
						</div>

						<!-- Limit Usage To X Items (CATEGORY only) -->
						<div class="ls__field" x-show="activeSpendRule?.limitUsageToXItems && activeSpendRule?.type?.value === 'CATEGORY'">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activeSpendRule?.limitUsageToXItems?.label || 'Limit Usage to X Items'"></label>
							</div>
							<input type="number" x-model.number="activeSpendRule.limitUsageToXItems.value" class="ls__input" min="0" />
						</div>

						<!-- Products (FREE_PRODUCT type) -->
						<div class="ls__field" x-show="activeSpendRule?.selectedProducts && activeSpendRule?.type?.value === 'FREE_PRODUCT'">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Products', 'leat-crm' ); ?></label>
							</div>
							<div class="ls__tags">
								<template x-for="pid in (activeSpendRule?.selectedProducts?.value || [])" :key="pid">
									<span class="ls__tag">
										<span x-text="getProductName(pid)"></span>
										<button type="button" class="ls__tag-remove" @click="removeProductFromRule(activeSpendRule.selectedProducts, pid)">&times;</button>
									</span>
								</template>
							</div>
							<div class="ls__search-select">
								<input type="text" class="ls__input" placeholder="<?php esc_attr_e( 'Search products...', 'leat-crm' ); ?>"
									x-model="productSearchTerm"
									@input="searchSpendRuleProducts(productSearchTerm)"
									@focus="if(productSearchTerm) searchSpendRuleProducts(productSearchTerm)"
								/>
								<div class="ls__search-results" x-show="productSearchResults.length > 0 && productSearchTerm">
									<template x-for="group in productSearchResults" :key="group.product.id">
										<div class="ls__product-group">
											<button type="button" class="ls__search-result ls__search-result--parent"
												@click="selectSpendRuleProduct(activeSpendRule.selectedProducts, group.product, group); productSearchTerm = ''; productSearchResults = []"
												x-show="!(activeSpendRule?.selectedProducts?.value || []).includes(String(group.product.id))"
											>
												<span x-html="group.product.title"></span>
												<span class="ls__search-result-id" x-text="group.product.is_variable ? '<?php echo esc_js( __( 'All variations', 'leat-crm' ) ); ?> · #' + group.product.id : '#' + group.product.id"></span>
											</button>
											<div class="ls__product-variations" x-show="group.variations.length > 0">
												<template x-for="variation in group.variations" :key="variation.id">
													<button type="button" class="ls__search-result ls__search-result--variation"
														@click="selectSpendRuleProduct(activeSpendRule.selectedProducts, variation, group); productSearchTerm = ''; productSearchResults = []"
														x-show="!(activeSpendRule?.selectedProducts?.value || []).includes(String(variation.id))"
													>
														<span x-html="variation.title"></span>
														<span class="ls__search-result-id" x-text="'#' + variation.id"></span>
													</button>
												</template>
											</div>
										</div>
									</template>
								</div>
								<div class="ls__search-results" x-show="productSearchLoading">
									<div class="ls__search-loading"><?php esc_html_e( 'Loading...', 'leat-crm' ); ?></div>
								</div>
							</div>
						</div>

						<!-- Categories (CATEGORY type) -->
						<div class="ls__field" x-show="activeSpendRule?.selectedCategories && activeSpendRule?.type?.value === 'CATEGORY'">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Categories', 'leat-crm' ); ?></label>
							</div>
							<div class="ls__tags">
								<template x-for="cid in (activeSpendRule?.selectedCategories?.value || [])" :key="cid">
									<span class="ls__tag">
										<span x-text="getCategoryName(cid)"></span>
										<button type="button" class="ls__tag-remove" @click="removeCategoryFromRule(activeSpendRule.selectedCategories, cid)">&times;</button>
									</span>
								</template>
							</div>
							<div class="ls__search-select">
								<input type="text" class="ls__input" placeholder="<?php esc_attr_e( 'Search categories...', 'leat-crm' ); ?>"
									x-model="categorySearchTerm"
									@input="searchCategories(categorySearchTerm)"
									@focus="if(categorySearchTerm) searchCategories(categorySearchTerm)"
								/>
								<div class="ls__search-results" x-show="categorySearchResults.length > 0 && categorySearchTerm">
									<template x-for="category in categorySearchResults" :key="category.id">
										<button type="button" class="ls__search-result"
											@click="addCategoryToRule(activeSpendRule.selectedCategories, String(category.id)); categorySearchTerm = ''; categorySearchResults = []"
											x-show="!(activeSpendRule?.selectedCategories?.value || []).includes(String(category.id))"
										>
											<span x-html="category.title"></span>
											<span class="ls__search-result-id" x-text="'#' + category.id"></span>
										</button>
									</template>
								</div>
								<div class="ls__search-results" x-show="categorySearchLoading">
									<div class="ls__search-loading"><?php esc_html_e( 'Loading...', 'leat-crm' ); ?></div>
								</div>
							</div>
						</div>

						<!-- Offline Only (switch, shown if field exists) -->
						<div class="ls__field ls__field--switch" x-show="activeSpendRule?.offlineOnly">
							<div class="ls__switch-row">
								<div class="ls__switch-text">
									<span class="ls__field-label" x-text="activeSpendRule?.offlineOnly?.label || 'Offline Only'"></span>
								</div>
								<button
									type="button"
									role="switch"
									:aria-checked="String(activeSpendRule?.offlineOnly?.value === 'on')"
									class="ls__switch"
									:class="{ 'ls__switch--on': activeSpendRule?.offlineOnly?.value === 'on' }"
									@click="if(activeSpendRule?.offlineOnly) activeSpendRule.offlineOnly.value = activeSpendRule.offlineOnly.value === 'on' ? 'off' : 'on'"
								><span class="ls__switch-thumb"></span></button>
							</div>
						</div>

						<!-- Status -->
						<div class="ls__field">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Status', 'leat-crm' ); ?></label>
							</div>
							<select x-model="activeSpendRule.status.value" class="ls__select">
								<template x-for="opt in Object.entries(activeSpendRule?.status?.options || {})" :key="opt[0]">
									<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activeSpendRule?.status?.value"></option>
								</template>
							</select>
						</div>

						<!-- Error -->
						<div x-show="spendRuleError" class="ls__field-error" style="margin: 0 20px 16px" x-text="spendRuleError"></div>

						<!-- Form actions -->
						<div class="ls__rule-form-footer">

							<!-- Active rule: simple save -->
							<template x-if="activeSpendRule?.status?.value === 'publish'">
								<button
									type="button"
									class="ls__btn ls__btn--primary"
									:class="{ 'ls__save-btn--saved': spendRuleSaved }"
									:disabled="spendRulesSaving"
									@click="saveSpendRule()"
								>
									<template x-if="spendRulesSaving">
										<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
									</template>
									<template x-if="!spendRulesSaving && spendRuleSaved">
										<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
									</template>
									<template x-if="!spendRulesSaving && !spendRuleSaved">
										<span><?php esc_html_e( 'Save', 'leat-crm' ); ?></span>
									</template>
								</button>
							</template>

							<!-- Draft rule: split button -->
							<template x-if="activeSpendRule?.status?.value !== 'publish'">
								<div class="ls__split-btn" @click.outside="spendRuleSaveMenuOpen = false">
									<button
										type="button"
										class="ls__split-btn-main ls__btn ls__btn--primary"
										:class="{ 'ls__save-btn--saved': spendRuleSaved }"
										:disabled="spendRulesSaving"
										@click="saveSpendRule(true)"
									>
										<template x-if="spendRulesSaving">
											<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
										</template>
										<template x-if="!spendRulesSaving && spendRuleSaved">
											<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
										</template>
										<template x-if="!spendRulesSaving && !spendRuleSaved">
											<span><?php esc_html_e( 'Save and activate', 'leat-crm' ); ?></span>
										</template>
									</button>
									<button type="button" class="ls__split-btn-toggle ls__btn ls__btn--primary" :disabled="spendRulesSaving" @click="spendRuleSaveMenuOpen = !spendRuleSaveMenuOpen">
										<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
									</button>
									<div class="ls__split-btn-menu" x-show="spendRuleSaveMenuOpen" x-cloak>
										<button type="button" class="ls__split-btn-option" @click="spendRuleSaveMenuOpen = false; saveSpendRule()"><?php esc_html_e( 'Save as draft', 'leat-crm' ); ?></button>
									</div>
								</div>
							</template>

						</div>

					</div><!-- /.ls__card (spend form) -->
					</template>

				</div><!-- /.ls__col-main -->

				<!-- Aside column -->
				<aside class="ls__col-aside">

					<div class="ls__help-block">
						<p class="ls__help-eyebrow"><span class="ls__help-dot"></span> <?php esc_html_e( 'About Rewards', 'leat-crm' ); ?></p>
						<p class="ls__help-desc"><?php esc_html_e( 'Rewards let customers spend their points. Create rewards in the Leat Dashboard and import them with Import from Leat, then set their display text and discount settings here.', 'leat-crm' ); ?></p>
						<a href="<?php echo esc_url( self::docs_url( 'rewards' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Read the docs', 'leat-crm' ); ?> &rarr;</a>
						<a href="<?php echo esc_url( self::LEAT_REWARDS_URL ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Open Leat Dashboard', 'leat-crm' ); ?> &rarr;</a>
					</div>

					<!-- Reward import status (the import itself is in the list header) -->
					<div class="ls__card ls__card--compact">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h3 class="ls__card-title"><?php esc_html_e( 'Imported from Leat', 'leat-crm' ); ?></h3>
								<p class="ls__card-desc"><?php esc_html_e( 'Import from Leat at the top of the list to fetch the latest rewards.', 'leat-crm' ); ?></p>
							</div>
						</div>

						<div style="padding: 0 16px 16px;">

							<template x-if="!spendRulesLoading && spendRules.length > 0">
								<div class="ls__sync-details">
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Rewards imported', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="spendRules.length"></span>
									</div>
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Published', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="spendRules.filter(r => r.status?.value === 'publish').length"></span>
									</div>
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Draft', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="spendRules.filter(r => r.status?.value !== 'publish').length"></span>
									</div>
								</div>
							</template>
						</div>
					</div>

				</aside><!-- /.ls__col-aside -->

			</div><!-- /.ls__tab-layout (spend-rules) -->

			<!-- ── Promotions tab layout ──────────────────────────────── -->
			<div class="ls__tab-layout" x-show="isView('promotions')">

				<!-- Main column: list or form -->
				<div class="ls__col-main">

					<div x-show="promotionRulesLoading" class="ls__rule-loading">
						<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
					</div>

					<div x-show="promotionRuleError && !promotionRulesLoading" class="ls__alert ls__alert--error" x-text="promotionRuleError"></div>

					<!-- Rule list (shown when no rule selected) -->
					<div class="ls__card" x-show="!activePromotionRule && !promotionRulesLoading">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Promotions', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Click a promotion to edit its display settings.', 'leat-crm' ); ?></p>
							</div>
							<div class="ls__list-actions">
								<button
									type="button"
									class="ls__btn ls__btn--outline ls__btn--sm"
									:disabled="promotionRulesSyncing"
									@click="syncPromotionRules()"
								>
									<template x-if="promotionRulesSyncing">
										<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Importing', 'leat-crm' ); ?>&hellip;</span>
									</template>
									<template x-if="!promotionRulesSyncing && promotionRulesSyncSuccess">
										<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Done!', 'leat-crm' ); ?></span>
									</template>
									<template x-if="!promotionRulesSyncing && !promotionRulesSyncSuccess">
										<span><?php esc_html_e( 'Import from Leat', 'leat-crm' ); ?></span>
									</template>
								</button>
								<a
									href="https://business.leat.com/loyalty/promotion-engine/promotions"
									target="_blank"
									rel="noopener noreferrer"
									class="ls__btn ls__btn--secondary ls__btn--sm"
								><?php esc_html_e( 'Add promotion', 'leat-crm' ); ?> &nearr;</a>
							</div>
						</div>

						<div x-show="promotionRules.length === 0" class="ls__wh-empty">
							<?php
							/* translators: 1: opening anchor tag to the Leat Dashboard, 2: closing anchor tag, 3: opening anchor tag to the promotions guide. */
							printf( esc_html__( 'No promotions found. Create them in the %1$sLeat Dashboard%2$s, then sync them here. %3$sLearn how promotions work%2$s.', 'leat-crm' ), '<a href="https://business.leat.com/loyalty/promotion-engine/promotions" target="_blank" rel="noopener noreferrer" class="ls__link">', '</a>', '<a href="' . esc_url( self::docs_url( 'promotions' ) ) . '" target="_blank" rel="noopener noreferrer" class="ls__link">' );
							?>
						</div>

						<template x-for="rule in promotionRules" :key="rule.id">
							<div
								class="ls__rule-row"
								@click="selectPromotionRule(rule)"
								role="button"
								tabindex="0"
								@keydown.enter="selectPromotionRule(rule)"
							>
								<div class="ls__rule-row-main">
									<span class="ls__rule-name" x-text="rule.title?.value || '&mdash;'"></span>
									<div class="ls__rule-chips">
										<span
											class="ls__badge"
											:class="rule.status?.value === 'publish' ? 'ls__badge--active' : 'ls__badge--inactive'"
											x-text="rule.status?.value === 'publish' ? 'Published' : 'Draft'"
										></span>
									</div>
								</div>
								<i data-lucide="chevron-right" class="ls__rule-arrow"></i>
							</div>
						</template>
					</div>

					<!-- Edit form (shown when rule selected) -->
					<template x-if="activePromotionRule">
					<div class="ls__card">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<button type="button" class="ls__back-btn" @click="selectPromotionRule(null)">
									<i data-lucide="arrow-left" style="width:14px;height:14px"></i> <?php esc_html_e( 'Back to list', 'leat-crm' ); ?>
								</button>
								<h2 class="ls__card-title" x-text="activePromotionRule?.title?.value || 'Edit Promotion'"></h2>
							</div>
						</div>

						<?php PromotionStatsView::render_panel(); ?>

						<!-- Title (read-only) -->
						<div class="ls__field">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.title?.label || 'Title'"></label>
							</div>
							<input type="text" x-model="activePromotionRule.title.value" class="ls__input" readonly />
						</div>

						<!-- Label (translatable) -->
						<div class="ls__field" x-show="activePromotionRule?.label">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.label?.label || 'Label'"></label>
							</div>
							<div class="ls__translatable">
								<div class="ls__lang-tabs" x-show="langs.length > 1">
									<template x-for="lang in langs" :key="lang">
										<button type="button" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': activeLang === lang }" @click="activeLang = lang" x-text="lang"></button>
									</template>
								</div>
								<input
									type="text"
									:value="ruleTranslatableValue(activePromotionRule?.label)"
									@input="setRuleTranslatableValue(activePromotionRule.label, $event.target.value)"
									class="ls__input"
								/>
							</div>
						</div>

						<!-- Voucher Limit (read-only) -->
						<div class="ls__field" x-show="activePromotionRule?.voucherLimit">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.voucherLimit?.label || 'Voucher Limit'"></label>
							</div>
							<input type="number" x-model.number="activePromotionRule.voucherLimit.value" class="ls__input" readonly />
						</div>

						<!-- Redemptions Per Voucher (read-only) -->
						<div class="ls__field" x-show="activePromotionRule?.redemptionsPerVoucher">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.redemptionsPerVoucher?.label || 'Redemptions Per Voucher'"></label>
							</div>
							<input type="number" x-model.number="activePromotionRule.redemptionsPerVoucher.value" class="ls__input" readonly />
						</div>

						<!-- Limit Per Contact (read-only) -->
						<div class="ls__field" x-show="activePromotionRule?.limitPerContact">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.limitPerContact?.label || 'Limit Per Contact'"></label>
							</div>
							<input type="number" x-model.number="activePromotionRule.limitPerContact.value" class="ls__input" readonly />
						</div>

						<!-- Minimum Purchase Amount -->
						<div class="ls__field" x-show="activePromotionRule?.minimumPurchaseAmount">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.minimumPurchaseAmount?.label || 'Minimum Purchase Amount'"></label>
							</div>
							<input type="number" x-model.number="activePromotionRule.minimumPurchaseAmount.value" class="ls__input" min="0" step="0.01" />
						</div>

						<!-- Individual Use (switch) -->
						<div class="ls__field ls__field--switch" x-show="activePromotionRule?.individualUse">
							<div class="ls__switch-row">
								<div class="ls__switch-text">
									<span class="ls__field-label" x-text="activePromotionRule?.individualUse?.label || 'Individual Use'"></span>
								</div>
								<button
									type="button"
									role="switch"
									:aria-checked="String(activePromotionRule?.individualUse?.value === 'on')"
									class="ls__switch"
									:class="{ 'ls__switch--on': activePromotionRule?.individualUse?.value === 'on' }"
									@click="if(activePromotionRule?.individualUse) activePromotionRule.individualUse.value = activePromotionRule.individualUse.value === 'on' ? 'off' : 'on'"
								><span class="ls__switch-thumb"></span></button>
							</div>
						</div>

						<!-- Discount Type -->
						<div class="ls__field" x-show="activePromotionRule?.discountType">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.discountType?.label || 'Discount Type'"></label>
							</div>
							<select x-model="activePromotionRule.discountType.value" class="ls__select">
								<template x-for="opt in Object.entries(activePromotionRule?.discountType?.options || {})" :key="opt[0]">
									<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activePromotionRule?.discountType?.value"></option>
								</template>
							</select>
						</div>

						<!-- Discount Value -->
						<div class="ls__field" x-show="activePromotionRule?.discountValue">
							<div class="ls__field-hdr">
								<label class="ls__field-label" x-text="activePromotionRule?.discountValue?.label || 'Discount Value'"></label>
							</div>
							<input type="number" x-model.number="activePromotionRule.discountValue.value" class="ls__input" min="0" step="0.01" />
						</div>

						<!-- Products -->
						<div class="ls__field" x-show="activePromotionRule?.selectedProducts">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Products', 'leat-crm' ); ?></label>
							</div>
							<div class="ls__tags">
								<template x-for="pid in (activePromotionRule?.selectedProducts?.value || [])" :key="pid">
									<span class="ls__tag">
										<span x-text="getProductName(pid)"></span>
										<button type="button" class="ls__tag-remove" @click="removeProductFromRule(activePromotionRule.selectedProducts, pid)">&times;</button>
									</span>
								</template>
							</div>
							<div class="ls__search-select">
								<input type="text" class="ls__input" placeholder="<?php esc_attr_e( 'Search products...', 'leat-crm' ); ?>"
									x-model="productSearchTerm"
									@input="searchProducts(productSearchTerm)"
									@focus="if(productSearchTerm) searchProducts(productSearchTerm)"
								/>
								<div class="ls__search-results" x-show="productSearchResults.length > 0 && productSearchTerm">
									<template x-for="product in productSearchResults" :key="product.id">
										<button type="button" class="ls__search-result"
											@click="addProductToRule(activePromotionRule.selectedProducts, String(product.id)); productSearchTerm = ''; productSearchResults = []"
											x-show="!(activePromotionRule?.selectedProducts?.value || []).includes(String(product.id))"
										>
											<span x-html="product.title"></span>
											<span class="ls__search-result-id" x-text="'#' + product.id"></span>
										</button>
									</template>
								</div>
								<div class="ls__search-results" x-show="productSearchLoading">
									<div class="ls__search-loading"><?php esc_html_e( 'Loading...', 'leat-crm' ); ?></div>
								</div>
							</div>
						</div>

						<!-- Status -->
						<div class="ls__field">
							<div class="ls__field-hdr">
								<label class="ls__field-label"><?php esc_html_e( 'Status', 'leat-crm' ); ?></label>
							</div>
							<select x-model="activePromotionRule.status.value" class="ls__select">
								<template x-for="opt in Object.entries(activePromotionRule?.status?.options || {})" :key="opt[0]">
									<option :value="opt[0]" x-text="opt[1]?.label || opt[0]" :selected="opt[0] === activePromotionRule?.status?.value"></option>
								</template>
							</select>
						</div>

						<!-- Error -->
						<div x-show="promotionRuleError" class="ls__field-error" style="margin: 0 20px 16px" x-text="promotionRuleError"></div>

						<!-- Form actions -->
						<div class="ls__rule-form-footer">
							<button
								type="button"
								class="ls__btn ls__btn--primary"
								:class="{ 'ls__save-btn--saved': promotionRuleSaved }"
								:disabled="promotionRulesSaving"
								@click="savePromotionRule()"
							>
								<template x-if="promotionRulesSaving">
									<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Saving', 'leat-crm' ); ?>&hellip;</span>
								</template>
								<template x-if="!promotionRulesSaving && promotionRuleSaved">
									<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Saved', 'leat-crm' ); ?></span>
								</template>
								<template x-if="!promotionRulesSaving && !promotionRuleSaved">
									<span><?php esc_html_e( 'Save', 'leat-crm' ); ?></span>
								</template>
							</button>
						</div>

					</div><!-- /.ls__card (promotion form) -->

					<!-- Voucher sync card (only visible when editing a published rule) -->
					<div class="ls__card" x-show="activePromotionRule?.status?.value === 'publish'" style="margin-top: 16px;">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h3 class="ls__card-title"><?php esc_html_e( 'Generate vouchers', 'leat-crm' ); ?></h3>
								<p class="ls__card-desc"><?php esc_html_e( 'Create WooCommerce coupons for this promotion so customers can use them at checkout.', 'leat-crm' ); ?></p>
							</div>
						</div>

						<div style="padding: 0 16px 16px;">
							<button
								type="button"
								class="ls__btn ls__btn--secondary"
								style="width: 100%;"
								:disabled="vouchersSyncing"
								@click="syncVouchers()"
							>
								<template x-if="vouchersSyncing">
									<span class="ls__save-state"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Generating', 'leat-crm' ); ?>&hellip;</span>
								</template>
								<template x-if="!vouchersSyncing && vouchersSyncSuccess">
									<span class="ls__save-state"><i data-lucide="check"></i> <?php esc_html_e( 'Done!', 'leat-crm' ); ?></span>
								</template>
								<template x-if="!vouchersSyncing && !vouchersSyncSuccess">
									<span><i data-lucide="refresh-cw" style="width:14px;height:14px;vertical-align:middle;margin-right:4px"></i> <?php esc_html_e( 'Generate vouchers', 'leat-crm' ); ?></span>
								</template>
							</button>

							<div x-show="voucherSyncError" class="ls__field-error" style="margin-top: 8px;" x-text="voucherSyncError"></div>

							<!-- Voucher sync details -->
							<template x-if="voucherSyncStatus">
								<div class="ls__sync-details">
									<!-- Progress while processing -->
									<template x-if="voucherSyncStatus.is_processing || voucherSyncStatus.is_queued">
										<div>
											<div class="ls__sync-detail-row">
												<span class="ls__sync-detail-label"><?php esc_html_e( 'Status', 'leat-crm' ); ?></span>
												<span class="ls__sync-detail-value" x-text="voucherSyncStatus.status"></span>
											</div>
											<div class="ls__sync-detail-row">
												<span class="ls__sync-detail-label"><?php esc_html_e( 'Progress', 'leat-crm' ); ?></span>
												<span class="ls__sync-detail-value" x-text="(voucherSyncStatus.items_processed ?? 0) + ' / ' + (voucherSyncStatus.total_items ?? 0)"></span>
											</div>
											<div class="ls__progress-bar" style="margin-top: 8px;">
												<div class="ls__progress-fill" :style="'width:' + (voucherSyncStatus.total_items > 0 ? Math.round((voucherSyncStatus.items_processed / voucherSyncStatus.total_items) * 100) : 0) + '%'"></div>
											</div>
										</div>
									</template>

									<!-- Idle / completed state -->
									<template x-if="!voucherSyncStatus.is_processing && !voucherSyncStatus.is_queued">
										<div>
											<div class="ls__sync-detail-row">
												<span class="ls__sync-detail-label"><?php esc_html_e( 'Last run', 'leat-crm' ); ?></span>
												<span class="ls__sync-detail-value" x-text="voucherSyncStatus?.last_process?.timestamp ? formatSyncTimestamp(voucherSyncStatus.last_process.timestamp) : '<?php echo esc_js( __( 'Never', 'leat-crm' ) ); ?>'"></span>
											</div>
											<template x-if="voucherSyncStatus?.last_process?.items_processed != null">
												<div class="ls__sync-detail-row">
													<span class="ls__sync-detail-label"><?php esc_html_e( 'Vouchers generated', 'leat-crm' ); ?></span>
													<span class="ls__sync-detail-value" x-text="voucherSyncStatus.last_process.items_processed"></span>
												</div>
											</template>
										</div>
									</template>
								</div>
							</template>
						</div>
					</div>

					<template x-if="activePromotionRule?.status?.value !== 'publish'">
						<p class="ls__text-center ls__text-muted" style="margin-top: 12px; font-size: 13px;">
							<?php esc_html_e( 'Publish this promotion to generate vouchers for checkout.', 'leat-crm' ); ?>
						</p>
					</template>

					</template>

				</div><!-- /.ls__col-main -->

				<!-- Aside column -->
				<aside class="ls__col-aside">

					<div class="ls__help-block">
						<p class="ls__help-eyebrow"><span class="ls__help-dot"></span> <?php esc_html_e( 'About Promotions', 'leat-crm' ); ?></p>
						<p class="ls__help-desc"><?php esc_html_e( 'Promotions are created in the Leat Dashboard. Sync them here to import and keep them up to date on your WordPress site.', 'leat-crm' ); ?></p>
						<p class="ls__help-desc ls__help-desc--muted"><?php esc_html_e( 'Promotions removed from Leat will be automatically removed on the next sync.', 'leat-crm' ); ?></p>
						<a href="<?php echo esc_url( self::docs_url( 'promotions' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Read the docs', 'leat-crm' ); ?> &rarr;</a>
						<a href="https://business.leat.com/loyalty/promotion-engine/promotions" target="_blank" rel="noopener noreferrer" class="ls__help-link"><?php esc_html_e( 'Open Leat Dashboard', 'leat-crm' ); ?> &rarr;</a>
					</div>

					<!-- Promotion import status (the import itself is in the list header) -->
					<div class="ls__card ls__card--compact" style="margin-top: 12px;">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h3 class="ls__card-title"><?php esc_html_e( 'Imported from Leat', 'leat-crm' ); ?></h3>
								<p class="ls__card-desc"><?php esc_html_e( 'Import from Leat at the top of the list to fetch the latest promotions.', 'leat-crm' ); ?></p>
							</div>
						</div>

						<div style="padding: 0 16px 16px;">

							<!-- Summary from loaded rules -->
							<template x-if="!promotionRulesLoading && promotionRules.length > 0">
								<div class="ls__sync-details">
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Promotions imported', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="promotionRules.length"></span>
									</div>
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Published', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="promotionRules.filter(r => r.status?.value === 'publish').length"></span>
									</div>
									<div class="ls__sync-detail-row">
										<span class="ls__sync-detail-label"><?php esc_html_e( 'Draft', 'leat-crm' ); ?></span>
										<span class="ls__sync-detail-value" x-text="promotionRules.filter(r => r.status?.value !== 'publish').length"></span>
									</div>
								</div>
							</template>
						</div>
					</div>

				</aside><!-- /.ls__col-aside -->

			</div><!-- /.ls__tab-layout (promotions) -->

		</div><!-- /x-show !loading -->
	</main>
</div><!-- /.ls__body -->

</div><!-- /#leat-settings -->

		<?php
	}

	/**
	 * Renders the Customers tab (list + detail + adjust modal).
	 *
	 * @return void
	 */
	private function render_customers_tab(): void {
		?>
		<div class="ls__tab-layout" x-show="isView('customers')">
			<div class="ls__col-main">

				<!-- List view -->
				<div x-show="!selectedCustomer">
					<?php $this->unreturned_reward_receptions->render_list(); ?>

					<div class="ls__card">
						<div class="ls__card-hdr">
							<div class="ls__card-hdr-text">
								<h2 class="ls__card-title"><?php esc_html_e( 'Customers', 'leat-crm' ); ?></h2>
								<p class="ls__card-desc"><?php esc_html_e( 'Everyone enrolled in the loyalty program. Click a customer to view details.', 'leat-crm' ); ?></p>
							</div>
							<input
								type="search"
								class="ls__input"
								placeholder="<?php esc_attr_e( 'Search name or email', 'leat-crm' ); ?>"
								x-model="customersSearch"
								@input="onCustomersSearch()"
							/>
						</div>

						<?php
						/* translators: %s: date and time the points and tier were last read from Leat. */
						$as_of_row = __( 'As of %s', 'leat-crm' );
						$not_read  = __( 'Not read from Leat yet', 'leat-crm' );
						/* translators: %s: date and time points and tiers were last refreshed from Leat. */
						$as_of_list = __( 'Points and tiers as of %s.', 'leat-crm' );
						?>
						<!-- Tier tabs: All, then one per tier (filters on each member's stored tier). -->
						<div class="ls__lang-tabs ls__cust-tier-tabs" role="tablist" x-show="customersTiers.length > 0">
							<button type="button" role="tab" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': customersTier === '' }" :aria-selected="customersTier === ''" @click="selectCustomersTier('')"><?php esc_html_e( 'All', 'leat-crm' ); ?></button>
							<template x-for="tier in customersTiers" :key="tier.uuid">
								<button type="button" role="tab" class="ls__lang-tab" :class="{ 'ls__lang-tab--active': customersTier === tier.uuid }" :aria-selected="customersTier === tier.uuid" @click="selectCustomersTier(tier.uuid)" x-text="tier.name"></button>
							</template>
						</div>

						<div x-show="customersLoyalty && (!customersLoyalty.leat_available || customersLoyalty.refresh_failed)" class="ls__alert ls__alert--warning ls__cust-notice">
							<?php esc_html_e( 'Leat can\'t be reached right now. Orders and spend are current; points and tiers show the last values read from Leat.', 'leat-crm' ); ?>
						</div>
						<div x-show="customersLoyalty && customersLoyalty.refreshing" class="ls__alert ls__alert--info ls__cust-notice">
							<?php esc_html_e( 'Updating points and tiers from Leat in the background. Members not read yet show a dash and only appear under All.', 'leat-crm' ); ?>
						</div>

						<div x-show="customersLoading" class="ls__rule-loading">
							<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
						</div>
						<div x-show="customersError && !customersLoading" class="ls__alert ls__alert--error" x-text="customersError"></div>
						<div x-show="!customersLoading && customers.length === 0" class="ls__wh-empty">
							<?php esc_html_e( 'No customers found.', 'leat-crm' ); ?>
						</div>

						<p class="ls__card-desc ls__cust-notice" x-show="!customersLoading && customersHaveSegments()">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: last day that counts as Engaged, 2: first day that counts as Lapsing, 3: last day that counts as Lapsing. */
									__( 'Engaged: loyalty activity in the last %1$d days. Lapsing: last activity %2$d to %3$d days ago. Dormant earner: has points, inactive for over %3$d days. Passive: joined, never earned.', 'leat-crm' ),
									CustomerEngagement::ENGAGED_DAYS,
									CustomerEngagement::ENGAGED_DAYS + 1,
									CustomerEngagement::LAPSING_DAYS
								)
							);
							echo ' ';
							echo esc_html(
								sprintf(
									/* translators: %d: last day that counts as Lapsing. */
									__( 'Lapsed: earned before, no points left, inactive for over %d days.', 'leat-crm' ),
									CustomerEngagement::LAPSING_DAYS
								)
							);
							?>
						</p>

						<table class="ls__table" x-show="!customersLoading && customers.length > 0">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Name', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Email', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Orders', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Spent', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Points', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Tier', 'leat-crm' ); ?></th>
									<!-- Engagement label: shown once any row has one. -->
									<th x-show="customersHaveSegments()"><?php esc_html_e( 'Segment', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Registered', 'leat-crm' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<template x-for="c in customers" :key="c.wp_user_id">
									<tr class="ls__rule-row" role="button" tabindex="0" @click="openCustomer(c.wp_user_id)" @keydown.enter="openCustomer(c.wp_user_id)">
										<td x-text="c.display_name || '&mdash;'"></td>
										<td x-text="c.email"></td>
										<td x-text="c.orders_count"></td>
										<td x-text="c.currency + ' ' + Number(c.total_spent).toFixed(2)"></td>
										<td x-text="customerPointsLabel(c)" :title="customerLoyaltyTitle(c, <?php echo esc_attr( (string) wp_json_encode( $as_of_row ) ); ?>, <?php echo esc_attr( (string) wp_json_encode( $not_read ) ); ?>)"></td>
										<td :title="customerLoyaltyTitle(c, <?php echo esc_attr( (string) wp_json_encode( $as_of_row ) ); ?>, <?php echo esc_attr( (string) wp_json_encode( $not_read ) ); ?>)">
											<span class="ls__badge ls__badge--connected" x-show="c.tier && c.tier.name" x-text="c.tier && c.tier.name"></span>
											<span x-show="!(c.tier && c.tier.name)">&mdash;</span>
										</td>
										<td x-show="customersHaveSegments()" x-text="c.segment || '&mdash;'"></td>
										<td x-text="c.date_registered ? c.date_registered.substring(0,10) : '&mdash;'"></td>
									</tr>
								</template>
							</tbody>
						</table>

						<p class="ls__field-desc ls__cust-asof" x-show="!customersLoading && customers.length > 0 && customersAsOfLabel('x')" x-text="customersAsOfLabel(<?php echo esc_attr( (string) wp_json_encode( $as_of_list ) ); ?>)"></p>

						<div class="ls__pagination" x-show="customersTotalPages > 1">
							<button type="button" class="ls__btn ls__btn--sm" :disabled="customersPage <= 1" @click="goToCustomersPage(customersPage - 1)"><?php esc_html_e( 'Previous', 'leat-crm' ); ?></button>
							<span x-text="customersPage + ' / ' + customersTotalPages"></span>
							<button type="button" class="ls__btn ls__btn--sm" :disabled="customersPage >= customersTotalPages" @click="goToCustomersPage(customersPage + 1)"><?php esc_html_e( 'Next', 'leat-crm' ); ?></button>
						</div>
					</div>
				</div>

				<!-- Detail view -->
				<div x-show="selectedCustomer">
					<button type="button" class="ls__link-btn" @click="closeCustomer()">&larr; <?php esc_html_e( 'Back to customers', 'leat-crm' ); ?></button>

					<div x-show="selectedCustomer && selectedCustomer.state === 'loading'" class="ls__rule-loading">
						<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
					</div>
					<div x-show="selectedCustomer && selectedCustomer.state === 'not_enrolled'" class="ls__alert ls__alert--info"><?php esc_html_e( 'This user is not enrolled in the loyalty program.', 'leat-crm' ); ?></div>
					<div x-show="selectedCustomer && selectedCustomer.state === 'contact_missing'" class="ls__alert ls__alert--info"><?php esc_html_e( 'No matching Leat contact was found for this user.', 'leat-crm' ); ?></div>
					<div x-show="selectedCustomer && selectedCustomer.state === 'leat_unavailable'" class="ls__alert ls__alert--error"><?php esc_html_e( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ); ?></div>

					<template x-if="selectedCustomer && selectedCustomer.state === 'ok'">
						<div class="ls__detail-grid">

							<!-- Left column: contact details + activity -->
							<div class="ls__detail-primary">

								<!-- Contact details card -->
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title" x-text="customerFullName()"></h2>
											<p class="ls__card-desc" x-text="selectedCustomer.customer.contact.email"></p>
										</div>
										<span class="ls__badge ls__badge--connected" x-show="selectedCustomer.customer.tier && selectedCustomer.customer.tier.name" x-text="selectedCustomer.customer.tier && selectedCustomer.customer.tier.name"></span>
									</div>
									<div class="ls__card-body">
										<!-- Stat tiles -->
										<div class="ls__stats" style="margin:0">
											<div class="ls__stat"><span class="ls__stat-label"><?php esc_html_e( 'Points', 'leat-crm' ); ?></span><span class="ls__stat-value" x-text="selectedCustomer.customer.contact.balance.credits"></span></div>
											<div class="ls__stat"><span class="ls__stat-label"><?php esc_html_e( 'Orders', 'leat-crm' ); ?></span><span class="ls__stat-value" x-text="selectedCustomer.customer.orders_count"></span></div>
											<div class="ls__stat"><span class="ls__stat-label"><?php esc_html_e( 'Spent', 'leat-crm' ); ?></span><span class="ls__stat-value" x-text="selectedCustomer.customer.currency + ' ' + Number(selectedCustomer.customer.total_spent).toFixed(2)"></span></div>
										</div>

										<!-- Meta: registered / last login / subscriptions -->
										<div class="ls__detail-meta">
											<div class="ls__detail-row" x-show="selectedCustomer.customer.date_registered">
												<span class="ls__detail-label"><?php esc_html_e( 'Registered', 'leat-crm' ); ?></span>
												<span class="ls__detail-value" x-text="selectedCustomer.customer.date_registered ? selectedCustomer.customer.date_registered.substring(0,10) : ''"></span>
											</div>
											<div class="ls__detail-row" x-show="selectedCustomer.customer.last_login">
												<span class="ls__detail-label"><?php esc_html_e( 'Last login', 'leat-crm' ); ?></span>
												<span class="ls__detail-value" x-text="selectedCustomer.customer.last_login ? String(selectedCustomer.customer.last_login).substring(0,10) : ''"></span>
											</div>
											<template x-if="selectedCustomer.customer.contact.subscriptions && selectedCustomer.customer.contact.subscriptions.length">
												<div class="ls__detail-row">
													<span class="ls__detail-label"><?php esc_html_e( 'Subscriptions', 'leat-crm' ); ?></span>
													<span class="ls__detail-value">
														<template x-for="s in selectedCustomer.customer.contact.subscriptions" :key="(s.type && s.type.uuid) || (s.type && s.type.name)">
															<span class="ls__badge" :class="s.is_subscribed ? 'ls__badge--active' : 'ls__badge--inactive'" x-text="(s.type && s.type.name) || s.status"></span>
														</template>
													</span>
												</div>
											</template>
										</div>
									</div>
								</div>

								<!-- Earn rule awards Leat did not confirm -->
								<template x-if="selectedCustomer.customer.unconfirmed_awards && selectedCustomer.customer.unconfirmed_awards.length">
									<div class="ls__card">
										<div class="ls__card-hdr">
											<div class="ls__card-hdr-text">
												<h2 class="ls__card-title"><?php esc_html_e( 'Points awards to check in Leat', 'leat-crm' ); ?></h2>
												<p class="ls__card-desc"><?php esc_html_e( 'Leat\'s answer to these earn rule awards was lost, so the points may or may not have been added. Check the contact\'s points in Leat and add them by hand if they are missing. The customer can\'t claim these rules again.', 'leat-crm' ); ?></p>
											</div>
										</div>
										<div class="ls__card-body">
											<div class="ls__alert ls__alert--error" x-show="unconfirmedAwardError" x-cloak x-text="unconfirmedAwardError" role="status"></div>
											<template x-for="award in selectedCustomer.customer.unconfirmed_awards" :key="award.rule_id">
												<div class="ls__detail-row">
													<span class="ls__detail-label" x-text="award.rule_name"></span>
													<span class="ls__detail-value">
														<span x-text="award.at ? award.amount + ' · ' + award.at : award.amount"></span>
														<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" :disabled="unconfirmedAwardBusy" @click="clearUnconfirmedAward(award.rule_id)"><?php esc_html_e( 'Mark as checked', 'leat-crm' ); ?></button>
													</span>
												</div>
											</template>
										</div>
									</div>
								</template>

								<!-- Activity card -->
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Latest activity', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__card-body">
										<div class="ls__alert" :class="rewardRefundNotice && rewardRefundNotice.type === 'success' ? 'ls__alert--info' : 'ls__alert--error'" x-show="rewardRefundNotice && rewardRefundNotice.message" x-cloak x-text="rewardRefundNotice ? rewardRefundNotice.message : ''" role="status"></div>
										<div x-show="activities.length === 0 && !activitiesLoading" class="ls__wh-empty" style="padding:8px 0"><?php esc_html_e( 'No activity yet.', 'leat-crm' ); ?></div>
										<ul class="ls__activity-list">
											<template x-for="a in activities" :key="a.uuid">
												<li class="ls__activity-row">
													<span class="ls__activity-icon" :class="a.credits >= 0 ? 'is-positive' : 'is-negative'">
														<svg x-show="a.credits >= 0" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
														<svg x-show="a.credits < 0" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
													</span>
													<div class="ls__activity-main">
														<span class="ls__activity-title" x-text="a.title || (a.credits >= 0 ? '<?php echo esc_js( __( 'Points added', 'leat-crm' ) ); ?>' : '<?php echo esc_js( __( 'Points deducted', 'leat-crm' ) ); ?>')"></span>
														<span class="ls__activity-type" x-show="a.type" x-text="activityTypeLabel(a.type)"></span>
													</div>
													<div class="ls__activity-meta">
														<span class="ls__activity-credits" :class="a.credits >= 0 ? 'is-positive' : 'is-negative'" x-text="(a.credits >= 0 ? '+' : '') + a.credits"></span>
														<span class="ls__activity-date" x-text="a.created_at ? a.created_at.substring(0,10) : ''"></span>
													</div>
													<!-- Reward refund: the server decides the state; rows without one show nothing. -->
													<div class="ls__activity-refund" x-show="rewardRefundFor(a)" x-cloak>
														<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" x-show="rewardRefundFor(a) && rewardRefundFor(a).state === 'available'" @click="openRewardRefund(a)"><?php esc_html_e( 'Refund', 'leat-crm' ); ?></button>
														<span class="ls__activity-refund-state" x-show="rewardRefundFor(a) && rewardRefundFor(a).state === 'used'">
															<template x-if="rewardRefundUseKind(a) === 'paid'">
																<span title="<?php esc_attr_e( 'Refunding that order returns the points.', 'leat-crm' ); ?>"><?php esc_html_e( 'Used in order', 'leat-crm' ); ?> <a :href="rewardRefundFor(a).use.order_url || null" x-text="'#' + rewardRefundFor(a).use.order_number"></a></span>
															</template>
															<template x-if="rewardRefundUseKind(a) === 'used'">
																<span><?php esc_html_e( 'Used in order', 'leat-crm' ); ?> <a :href="rewardRefundFor(a).use.order_url || null" x-text="'#' + rewardRefundFor(a).use.order_number"></a></span>
															</template>
															<template x-if="rewardRefundUseKind(a) === 'returned'">
																<span><?php esc_html_e( 'Points returned on order', 'leat-crm' ); ?> <a :href="rewardRefundFor(a).use.order_url || null" x-text="'#' + rewardRefundFor(a).use.order_number"></a></span>
															</template>
															<template x-if="rewardRefundUseKind(a) === 'awaiting'">
																<span><?php esc_html_e( 'Held by order', 'leat-crm' ); ?> <a :href="rewardRefundFor(a).use.order_url || null" x-text="'#' + rewardRefundFor(a).use.order_number"></a><?php esc_html_e( ', awaiting payment', 'leat-crm' ); ?></span>
															</template>
															<template x-if="rewardRefundUseKind(a) === 'order'">
																<span title="<?php esc_attr_e( 'It can\'t be refunded here while an order lists this coupon.', 'leat-crm' ); ?>"><?php esc_html_e( 'Held by order', 'leat-crm' ); ?> <a :href="rewardRefundFor(a).use.order_url || null" x-text="'#' + rewardRefundFor(a).use.order_number"></a> <span x-show="rewardRefundFor(a).use.order_status_label" x-text="'(' + rewardRefundFor(a).use.order_status_label + ')'"></span></span>
															</template>
															<template x-if="rewardRefundUseKind(a) === 'none'">
																<span><?php esc_html_e( 'Coupon in use', 'leat-crm' ); ?></span>
															</template>
														</span>
														<span class="ls__activity-refund-state" x-show="rewardRefundFor(a) && rewardRefundFor(a).state === 'refunded'" :title="rewardRefundFor(a) && rewardRefundFor(a).refunded_by ? rewardRefundFor(a).refunded_by : ''">
															<?php esc_html_e( 'Refunded', 'leat-crm' ); ?>
															<span x-text="rewardRefundFor(a) && rewardRefundFor(a).refunded_at ? new Date(rewardRefundFor(a).refunded_at * 1000).toISOString().substring(0,10) : ''"></span>
														</span>
														<span class="ls__activity-refund-state is-warning" x-show="rewardRefundFor(a) && rewardRefundFor(a).state === 'unconfirmed'" title="<?php esc_attr_e( 'Leat has not confirmed this refund yet. Use Check again; don\'t return points by hand, or the customer may get them twice.', 'leat-crm' ); ?>"><?php esc_html_e( 'Refund not confirmed', 'leat-crm' ); ?></span>
														<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" x-show="rewardRefundFor(a) && rewardRefundFor(a).state === 'unconfirmed'" :disabled="rewardRefundChecking === a.uuid" @click="checkRewardRefund(a)"><?php esc_html_e( 'Check again', 'leat-crm' ); ?></button>
													</div>
												</li>
											</template>
										</ul>
										<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" x-show="activitiesHasMore" :disabled="activitiesLoading" @click="loadMoreActivities()"><?php esc_html_e( 'Load more', 'leat-crm' ); ?></button>
									</div>
								</div>

								<!-- Gift cards card -->
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Gift cards', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__card-body">
										<!-- Bought -->
										<div class="ls__gc-section">
											<div class="ls__gc-section-hdr">
												<span class="ls__gc-section-title"><?php esc_html_e( 'Bought', 'leat-crm' ); ?></span>
												<span class="ls__badge ls__badge--inactive" x-text="customerGiftcards.purchased.length"></span>
											</div>
											<div x-show="customerGiftcards.purchased.length === 0 && !customerGiftcardsLoading" class="ls__wh-empty" style="padding:6px 0"><?php esc_html_e( 'No gift cards bought.', 'leat-crm' ); ?></div>
											<ul class="ls__activity-list">
												<template x-for="g in customerGiftcards.purchased" :key="g.uuid">
													<li class="ls__activity-row">
														<span class="ls__activity-icon ls__gc-icon--buy">
															<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
														</span>
														<div class="ls__activity-main">
															<span class="ls__activity-title" x-text="g.product_name || '<?php echo esc_js( __( 'Gift card', 'leat-crm' ) ); ?>'"></span>
															<span class="ls__activity-type" x-text="[ g.recipient_email ? ('<?php echo esc_js( __( 'To', 'leat-crm' ) ); ?> ' + g.recipient_email) : null, g.email_sent ? '<?php echo esc_js( __( 'Sent', 'leat-crm' ) ); ?>' : null, g.withdrawn ? '<?php echo esc_js( __( 'Withdrawn', 'leat-crm' ) ); ?>' : null, g.expires_at ? ('<?php echo esc_js( __( 'Expires', 'leat-crm' ) ); ?> ' + giftcardExpiryLabel(g.expires_at)) : null ].filter(Boolean).join(' · ')"></span>
														</div>
														<div class="ls__activity-meta">
															<a class="ls__activity-credits ls__gc-amount" :href="g.order_url || '#'" :target="g.order_url ? '_blank' : '_self'" x-text="g.currency + ' ' + Number(g.amount).toFixed(2)"></a>
															<span class="ls__activity-date" x-text="g.date ? g.date.substring(0,10) : ''"></span>
														</div>
													</li>
												</template>
											</ul>
										</div>

										<!-- Used -->
										<div class="ls__gc-section">
											<div class="ls__gc-section-hdr">
												<span class="ls__gc-section-title"><?php esc_html_e( 'Used', 'leat-crm' ); ?></span>
												<span class="ls__badge ls__badge--inactive" x-text="customerGiftcards.redeemed.length"></span>
											</div>
											<div x-show="customerGiftcards.redeemed.length === 0 && !customerGiftcardsLoading" class="ls__wh-empty" style="padding:6px 0"><?php esc_html_e( 'No gift cards used.', 'leat-crm' ); ?></div>
											<ul class="ls__activity-list">
												<template x-for="(g, gi) in customerGiftcards.redeemed" :key="g.transaction_uuid || (g.card_uuid + '-' + gi)">
													<li class="ls__activity-row">
														<span class="ls__activity-icon ls__gc-icon--redeem">
															<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>
														</span>
														<div class="ls__activity-main">
															<span class="ls__activity-title"><?php esc_html_e( 'Redeemed at checkout', 'leat-crm' ); ?></span>
															<span class="ls__activity-type" x-text="[ g.card_code ? g.card_code : null, g.order_number ? ('<?php echo esc_js( __( 'Order', 'leat-crm' ) ); ?> #' + g.order_number) : null ].filter(Boolean).join(' · ')"></span>
														</div>
														<div class="ls__activity-meta">
															<a class="ls__activity-credits ls__gc-amount--spent" :href="g.order_url || '#'" :target="g.order_url ? '_blank' : '_self'" x-text="'− ' + g.currency + ' ' + Number(g.amount).toFixed(2)"></a>
															<span class="ls__activity-date" x-text="g.date ? g.date.substring(0,10) : ''"></span>
														</div>
													</li>
												</template>
											</ul>
										</div>
									</div>
								</div>
							</div>

							<!-- Right column: actions -->
							<div class="ls__detail-aside">
								<div class="ls__card">
									<div class="ls__card-hdr">
										<div class="ls__card-hdr-text">
											<h2 class="ls__card-title"><?php esc_html_e( 'Actions', 'leat-crm' ); ?></h2>
										</div>
									</div>
									<div class="ls__card-body ls__action-list">
										<button type="button" class="ls__btn ls__btn--primary ls__btn--block" @click="openAdjustModal()"><?php esc_html_e( 'Adjust points', 'leat-crm' ); ?></button>

										<div class="ls__action-divider"></div>

										<!-- Copy dropdown -->
										<div class="ls__dropdown" @click.outside="customerCopyMenuOpen = false">
											<button type="button" class="ls__btn ls__btn--outline ls__btn--block ls__dropdown-toggle" @click="customerCopyMenuOpen = ! customerCopyMenuOpen; customerOpenMenuOpen = false">
												<span x-text="customerCopied ? '<?php echo esc_js( __( 'Copied!', 'leat-crm' ) ); ?>' : '<?php echo esc_js( __( 'Copy', 'leat-crm' ) ); ?>'"></span>
												<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
											</button>
											<div class="ls__dropdown-menu" x-show="customerCopyMenuOpen" x-cloak>
												<button type="button" class="ls__split-btn-option" @click="customerCopyMenuOpen = false; copyToClipboard(selectedCustomer.customer.contact.email, 'email')"><?php esc_html_e( 'Email address', 'leat-crm' ); ?></button>
												<button type="button" class="ls__split-btn-option" @click="customerCopyMenuOpen = false; copyToClipboard(leatContactUrl(), 'leat')"><?php esc_html_e( 'Leat contact link', 'leat-crm' ); ?></button>
												<button type="button" class="ls__split-btn-option" x-show="selectedCustomer.customer.edit_url" @click="customerCopyMenuOpen = false; copyToClipboard(selectedCustomer.customer.edit_url, 'wp')"><?php esc_html_e( 'WP profile link', 'leat-crm' ); ?></button>
											</div>
										</div>

										<!-- Open-link dropdown -->
										<div class="ls__dropdown" @click.outside="customerOpenMenuOpen = false">
											<button type="button" class="ls__btn ls__btn--outline ls__btn--block ls__dropdown-toggle" @click="customerOpenMenuOpen = ! customerOpenMenuOpen; customerCopyMenuOpen = false">
												<span><?php esc_html_e( 'Open', 'leat-crm' ); ?></span>
												<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
											</button>
											<div class="ls__dropdown-menu" x-show="customerOpenMenuOpen" x-cloak>
												<a class="ls__split-btn-option" :href="leatContactUrl()" target="_blank" rel="noopener noreferrer" @click="customerOpenMenuOpen = false"><?php esc_html_e( 'Leat contact', 'leat-crm' ); ?></a>
												<a class="ls__split-btn-option" x-show="selectedCustomer.customer.edit_url" :href="selectedCustomer.customer.edit_url" target="_blank" rel="noopener noreferrer" @click="customerOpenMenuOpen = false"><?php esc_html_e( 'WP profile', 'leat-crm' ); ?></a>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Reward refund confirmation -->
							<div class="ls__dialog-overlay" x-show="rewardRefundDialog" x-cloak @click.self="closeRewardRefund()" @keydown.escape.window="closeRewardRefund()">
								<div class="ls__dialog" role="dialog" aria-modal="true">
									<div class="ls__dialog-hdr">
										<h3 class="ls__dialog-title"><?php esc_html_e( 'Refund reward', 'leat-crm' ); ?></h3>
										<button type="button" class="ls__dialog-close" @click="closeRewardRefund()">&times;</button>
									</div>
									<form @submit.prevent="submitRewardRefund()">
										<div class="ls__dialog-body">
											<p x-text="rewardRefundQuestion('<?php /* translators: %d: number of points */ echo esc_js( __( 'Return %d points to the customer and cancel the reward coupon?', 'leat-crm' ) ); ?>')"></p>
											<p class="ls__field-desc" x-show="rewardRefundDialog && rewardRefundDialog.coupon" x-text="'<?php echo esc_js( __( 'Coupon', 'leat-crm' ) ); ?>: ' + (rewardRefundDialog ? rewardRefundDialog.coupon : '')"></p>
											<div class="ls__alert ls__alert--error" x-show="rewardRefundError" style="margin-bottom:0" x-text="rewardRefundError"></div>
										</div>
										<div class="ls__dialog-footer">
											<button type="button" class="ls__btn ls__btn--outline" @click="closeRewardRefund()" :disabled="rewardRefundBusy"><?php esc_html_e( 'Cancel', 'leat-crm' ); ?></button>
											<button type="submit" class="ls__btn ls__btn--primary" :disabled="rewardRefundBusy || rewardRefundError"><?php esc_html_e( 'Refund', 'leat-crm' ); ?></button>
										</div>
									</form>
								</div>
							</div>

							<!-- Adjust dialog (reuses the existing ls__dialog-* overlay system) -->
							<div class="ls__dialog-overlay" x-show="adjustModalOpen" x-cloak @click.self="adjustModalOpen = false" @keydown.escape.window="adjustModalOpen = false">
								<div class="ls__dialog">
									<div class="ls__dialog-hdr">
										<h3 class="ls__dialog-title"><?php esc_html_e( 'Adjust points', 'leat-crm' ); ?></h3>
										<button type="button" class="ls__dialog-close" @click="adjustModalOpen = false">&times;</button>
									</div>
									<form @submit.prevent="submitAdjustPoints()">
										<div class="ls__dialog-body">
											<div class="ls__field">
												<label class="ls__field-label"><?php esc_html_e( 'Amount', 'leat-crm' ); ?></label>
												<p class="ls__field-desc"><?php esc_html_e( 'Positive adds points, negative deducts.', 'leat-crm' ); ?></p>
												<input type="number" step="1" class="ls__input" x-model="adjustAmount" />
											</div>
											<div class="ls__alert ls__alert--warning" x-show="adjustWouldGoNegative()" style="margin-bottom:0">
												<label>
													<input type="checkbox" x-model="adjustConfirmOverdraw" />
													<?php esc_html_e( 'This leaves a negative balance. Apply anyway.', 'leat-crm' ); ?>
												</label>
											</div>
											<div class="ls__alert ls__alert--error" x-show="adjustError" style="margin-bottom:0" x-text="adjustError"></div>
										</div>
										<div class="ls__dialog-footer">
											<button type="button" class="ls__btn ls__btn--outline" @click="adjustModalOpen = false"><?php esc_html_e( 'Cancel', 'leat-crm' ); ?></button>
											<button type="submit" class="ls__btn ls__btn--primary" :disabled="adjustBusy"><?php esc_html_e( 'Apply', 'leat-crm' ); ?></button>
										</div>
									</form>
								</div>
							</div>
						</div>
					</template>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Disable admin notices from other plugins on our settings page.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function maybe_disable_admin_notices(): void {
		$screen = get_current_screen();

		if ( ! $screen || 'toplevel_page_leat' !== $screen->id ) {
			return;
		}

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
		remove_all_actions( 'network_admin_notices' );

		?>
			<style>
				/* Hide all admin notices on Leat settings page */
				.notice,
				.notice-error,
				.notice-warning,
				.notice-success,
				.notice-info,
				.error,
				.updated,
				.update-nag,
				.update-message,
				#message,
				.wrap > .notice,
				.wrap > .error,
				.wrap > .updated {
					display: none !important;
				}
			</style>
		<?php
	}

	/**
	 * Enforce Gutenberg block editor on the selected loyalty dashboard page.
	 *
	 * This ensures the block editor is enabled for the dashboard page even if
	 * users have plugins that disable Gutenberg site-wide (like Classic Editor).
	 *
	 * Uses priority 100 to run after most plugins that disable Gutenberg.
	 * Hooked to both 'use_block_editor_for_post' (WordPress 5.0+) and
	 * 'gutenberg_can_edit_post' (legacy Gutenberg plugin) for compatibility.
	 *
	 * @since 0.1.0
	 * @param bool     $can_edit Whether the post can be edited in the block editor.
	 * @param \WP_Post $post     The post object.
	 * @return bool Whether the post can be edited in the block editor.
	 */
	public function enforce_gutenberg_on_dashboard_page( bool $can_edit, $post ): bool {
		// Early return if post ID is not available.
		if ( empty( $post->ID ) ) {
			return $can_edit;
		}

		// Get the selected dashboard page ID from settings.
		$dashboard_page_id = get_option( 'leat_dashboard_page_id' );

		// If this is the dashboard page, force Gutenberg to be enabled.
		if ( ! empty( $dashboard_page_id ) && (int) $dashboard_page_id === (int) $post->ID ) {
			return true;
		}

		return $can_edit;
	}

	/**
	 * Get languages localization data.
	 */
	private function get_languages_localization_data() {
		$all_languages    = Common::get_languages();
		$current_language = Common::get_current_language();

		// Get languages from settings stored in translatable fields.
		$stored_languages = $this->settings->get_all_translatable_languages();

		// Merge languages from both sources.
		if ( ! empty( $stored_languages ) ) {
			$all_languages = array_values( array_unique( array_merge( $all_languages, $stored_languages ) ) );
		}

		return array(
			'all_languages'    => $all_languages,
			'current_language' => $current_language,
		);
	}

	/**
	 * Alpine.js CDN URL (pinned version — do not use @latest).
	 */
	private const ALPINE_CDN = 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js';

	/**
	 * Lucide icons CDN URL (pinned version — do not use @latest).
	 */
	private const LUCIDE_CDN = 'https://cdn.jsdelivr.net/npm/lucide@0.475.0/dist/umd/lucide.min.js';

	/**
	 * Enqueue the Leat settings page assets.
	 *
	 * Enqueues the Alpine.js + Lucide CDN scripts and the zero-build
	 * assets/js/admin/settings.js and assets/js/admin/icons.js files.
	 *
	 * @since 0.1.0
	 * @param string|null $hook_suffix The current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( ?string $hook_suffix ): void {
		if ( 'toplevel_page_leat' !== $hook_suffix ) {
			return;
		}

		// ── Settings page stylesheet (enqueued in <head>, prefixed for specificity) ──
		wp_enqueue_style(
			'leat-settings-css',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/css/admin-settings.css',
			array(),
			LEAT_VERSION
		);

		// ── Lucide icons UMD bundle ───────────────────────────────────────────
		wp_enqueue_script(
			'lucide-icons',
			self::LUCIDE_CDN,
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Version is pinned in the CDN URL.
			array( 'in_footer' => true )
		);

		// ── Loyalty analytics, merged into the settings component (before it) ──
		wp_enqueue_script(
			'leat-settings-analytics',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/analytics.js',
			array(),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Gift card and prepaid overviews, merged into the settings component (before it) ──
		wp_enqueue_script(
			'leat-settings-giftcards',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/giftcards.js',
			array(),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Promotion stats, merged into the settings component (before it) ──
		wp_enqueue_script(
			'leat-settings-promotion-stats',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/promotion-stats.js',
			array(),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Touchpoints overview: a nested Alpine component the tab markup uses ──
		wp_enqueue_script(
			'leat-settings-touchpoints',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/touchpoints.js',
			array(),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Zero-build Alpine settings component ──────────────────────────────
		// MUST be registered before Alpine so the alpine:init listener is
		// attached before Alpine fires it. Alpine is listed as a dependent
		// below, which guarantees DOM order: settings.js → icons.js → alpine.
		wp_enqueue_script(
			'leat-settings-alpine',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/settings.js',
			array( 'leat-settings-analytics', 'leat-settings-giftcards', 'leat-settings-promotion-stats', 'leat-settings-touchpoints' ),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Lucide icon initialiser ────────────────────────────────────────────
		wp_enqueue_script(
			'leat-settings-icons',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin/icons.js',
			array( 'lucide-icons' ),
			LEAT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		// ── Alpine.js — must come AFTER our component scripts in the DOM ──────
		// Declaring leat-settings-alpine and leat-settings-icons as dependencies
		// ensures WordPress outputs them before this <script> tag, so their
		// alpine:init listeners are registered before Alpine fires the event.
		wp_enqueue_script(
			'alpinejs',
			self::ALPINE_CDN,
			array( 'leat-settings-alpine', 'leat-settings-icons' ),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Version is pinned in the CDN URL.
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$features = FeatureFlags::get_all();
		$user     = wp_get_current_user();

		// Enqueue common data to window.leat against the Alpine settings script,
		// which is always registered.
		$this->localization_helper->enqueue_admin_common_data( 'leat-settings-alpine' );

		wp_localize_script(
			'leat-settings-alpine',
			'leat_admin',
			array_merge(
				$this->get_languages_localization_data(),
				array(
					'api_key_set'                  => $this->settings->has_api_key(),
					'can_view_analytics'           => current_user_can( 'manage_woocommerce' ) && current_user_can( 'view_woocommerce_reports' ),
					'wc_store_api_nonce'           => wp_create_nonce( 'wc-store-api' ),
					'wc_store_api_nonce_timestamp' => time(),
					'settings_page_url'            => menu_page_url( 'leat', false ),
					'current_user'                 => array(
						'id'           => $user->ID,
						'email'        => $user->user_email,
						'display_name' => $user->display_name,
					),
					'features'                     => $features,
					'settings'                     => $this->settings->get_all_settings_keyed(),
					'navigation'                   => array(
						'pages'   => AdminNavigation::for_admin( $this->settings->get_settings_definitions( false ), current_user_can( 'manage_woocommerce' ) && current_user_can( 'view_woocommerce_reports' ) ),
						'groups'  => AdminNavigation::groups(),
						'aliases' => AdminNavigation::ALIASES,
					),
					'has_giftcard_product'         => $this->has_giftcard_product(),
					'onboarding_links'             => $this->get_onboarding_links(),
					'docs_url'                     => self::docs_url(),
					'earn_rule_icons_supported'    => $this->earn_rule_icons->is_supported(),
					'i18n'                         => self::script_strings(),
					// Same text as CustomersEndpoint::adjust_points() answers, for replies the browser can't read.
					'adjust_unconfirmed_message'   => __( 'Leat did not confirm this adjustment, so it may still have gone through. Check the customer\'s points balance and activity before you try again.', 'leat-crm' ),
				)
			)
		);
	}

	/**
	 * Strings settings.js shows that are not in the page markup, translated.
	 *
	 * @return array<string, mixed>
	 */
	public static function script_strings(): array {
		return array(
			/* translators: %1$d: set-up steps done, %2$d: all set-up steps. Shown in the sidebar, e.g. "3/5 complete". */
			'setupProgress'        => __( '%1$d/%2$d complete', 'leat-crm' ),
			'noSettings'           => __( 'No settings data available.', 'leat-crm' ),
			'nonZeroWhole'         => __( 'Enter a non-zero whole number.', 'leat-crm' ),
			'confirmNegative'      => __( 'Tick the confirmation to allow a negative balance.', 'leat-crm' ),
			'newRule'              => __( 'New rule', 'leat-crm' ),
			'titleRequired'        => __( 'Title is required.', 'leat-crm' ),
			'selectEarnRule'       => __( 'Select at least one earn rule.', 'leat-crm' ),
			'dateOrder'            => __( 'Choose a start date on or before the end date.', 'leat-crm' ),
			'memberTrends'         => __( 'Member trends', 'leat-crm' ),
			'pointsEarnedRedeemed' => __( 'Points earned and redeemed', 'leat-crm' ),
			/* translators: the share of earned points customers redeem is too low. */
			'redemptionLow'        => _x( 'Too low', 'redemption rate', 'leat-crm' ),
			/* translators: the share of earned points customers redeem is healthy. */
			'redemptionHealthy'    => _x( 'Healthy', 'redemption rate', 'leat-crm' ),
			/* translators: the share of earned points customers redeem is high. */
			'redemptionHigh'       => _x( 'High', 'redemption rate', 'leat-crm' ),
			'onboardingSteps'      => array(
				'connect'          => array(
					'title'       => __( 'Connect to Leat', 'leat-crm' ),
					'description' => __( 'Link your Leat account to WordPress.', 'leat-crm' ),
				),
				'earn-rules-setup' => array(
					'title'       => __( 'Set up Earn Rules', 'leat-crm' ),
					'description' => __( 'Choose how customers earn points.', 'leat-crm' ),
				),
				'loyalty-behavior' => array(
					'title'       => __( 'Configure Loyalty Behavior', 'leat-crm' ),
					'description' => __( 'Choose how customers join and participate in your loyalty program.', 'leat-crm' ),
				),
				'loyalty-page'     => array(
					'title'       => __( 'Create Loyalty Page', 'leat-crm' ),
					'description' => __( 'Set up a customer-facing loyalty dashboard.', 'leat-crm' ),
				),
				'giftcard'         => array(
					'title'       => __( 'Set up Gift Cards', 'leat-crm' ),
					'description' => __( 'Create a gift card product for your store.', 'leat-crm' ),
				),
			),
			'earnRuleTypes'        => array(
				'LIKE_ON_FACEBOOK'    => __( 'Like on Facebook', 'leat-crm' ),
				'FOLLOW_ON_TIKTOK'    => __( 'Follow on TikTok', 'leat-crm' ),
				'FOLLOW_ON_INSTAGRAM' => __( 'Follow on Instagram', 'leat-crm' ),
				'PLACE_ORDER'         => __( 'Place an order', 'leat-crm' ),
				'CREATE_ACCOUNT'      => __( 'Create an account', 'leat-crm' ),
				'CELEBRATE_BIRTHDAY'  => __( 'Add your birthday', 'leat-crm' ),
				'FOLLOW_ON_X'         => __( 'Follow on X (Twitter)', 'leat-crm' ),
				'VISIT_LINK'          => __( 'Visit a link', 'leat-crm' ),
				'NEWSLETTER_SIGNUP'   => __( 'Sign up for newsletter', 'leat-crm' ),
				'CUSTOM_EVENT'        => __( 'Custom event', 'leat-crm' ),
			),
		);
	}

	/**
	 * Home, below the set-up checklist: what needs attention, the 30-day figures and shortcuts (#298).
	 *
	 * @return void
	 */
	private function render_home_extras(): void {
		$items = \Leat\Container::get()->get( HomeAttention::class )->items();
		?>
		<div x-show="isView('home')" class="ls__home">
			<?php if ( array() !== $items ) : ?>
			<div class="ls__card ls__home-attention">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h2 class="ls__card-title"><?php esc_html_e( 'Needs attention', 'leat-crm' ); ?></h2>
						<p class="ls__card-desc"><?php esc_html_e( 'Problems the plugin knows about, each with where to fix it. The list updates when you reload the page.', 'leat-crm' ); ?></p>
					</div>
				</div>
				<?php foreach ( $items as $item ) : ?>
				<div class="ls__home-attention-row">
					<i data-lucide="alert-triangle"></i>
					<p><?php echo esc_html( $item['message'] ); ?></p>
					<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="setTab(<?php echo esc_attr( wp_json_encode( $item['route'] ) ); ?>)"><?php echo esc_html( $item['action'] ); ?></button>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php AnalyticsView::render_home(); ?>

			<div class="ls__card">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h2 class="ls__card-title"><?php esc_html_e( 'Shortcuts', 'leat-crm' ); ?></h2>
					</div>
				</div>
				<div class="ls__home-shortcuts">
					<template x-for="tab in tabs.filter( ( t ) => [ 'earn-rules', 'rewards', 'touchpoints', 'gift-cards' ].includes( t.id ) )" :key="'shortcut-' + tab.id">
						<button type="button" class="ls__home-shortcut" @click="setTab(tab.id)"><i :data-lucide="tab.icon"></i> <span x-text="tab.label"></span></button>
					</template>
					<a class="ls__home-shortcut" href="https://business.leat.com" target="_blank" rel="noopener noreferrer"><i data-lucide="external-link"></i> <?php esc_html_e( 'Go to Leat Dashboard', 'leat-crm' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * What Settings › Advanced shows for LEAT_WEBHOOK_URL.
	 *
	 * The plugin defines it as the site URL when wp-config.php doesn't, so only another value
	 * means someone set it.
	 *
	 * @param string|null $constant The constant's value, or null when it isn't defined.
	 * @param string      $site_url The site URL.
	 * @return string The value set in wp-config.php, or "Not set".
	 */
	public static function webhook_url_setting( ?string $constant, string $site_url ): string {
		if ( null === $constant || untrailingslashit( $constant ) === untrailingslashit( $site_url ) ) {
			return __( 'Not set', 'leat-crm' );
		}

		return $constant;
	}

	/**
	 * Settings › Advanced, below its settings: the logs and the wp-config constants (#298).
	 *
	 * @return void
	 */
	private function render_advanced_extras(): void {
		$constants = array(
			'LEAT_API_KEY'            => defined( 'LEAT_API_KEY' ) ? __( 'Set in wp-config.php', 'leat-crm' ) : __( 'Not set', 'leat-crm' ),
			'LEAT_WEBHOOK_URL'        => self::webhook_url_setting( defined( 'LEAT_WEBHOOK_URL' ) ? (string) LEAT_WEBHOOK_URL : null, (string) get_site_url() ),
			'LEAT_LOG_LEVEL'          => defined( 'LEAT_LOG_LEVEL' ) ? (string) constant( 'LEAT_LOG_LEVEL' ) : __( 'Not set', 'leat-crm' ),
			'LEAT_LOG_RETENTION_DAYS' => defined( 'LEAT_LOG_RETENTION_DAYS' ) ? (string) constant( 'LEAT_LOG_RETENTION_DAYS' ) : __( 'Not set', 'leat-crm' ),
		);
		?>
		<div class="ls__tab-layout" x-show="isView('settings/advanced')">
			<div class="ls__col-main">
				<div class="ls__card">
					<div class="ls__card-hdr">
						<div class="ls__card-hdr-text">
							<h2 class="ls__card-title"><?php esc_html_e( 'Logs', 'leat-crm' ); ?></h2>
							<p class="ls__card-desc"><?php esc_html_e( 'What the plugin did and what went wrong, for support.', 'leat-crm' ); ?></p>
						</div>
						<a class="ls__btn ls__btn--outline ls__btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=leat-logs' ) ); ?>"><?php esc_html_e( 'Open logs', 'leat-crm' ); ?></a>
					</div>
				</div>
				<div class="ls__card">
					<div class="ls__card-hdr">
						<div class="ls__card-hdr-text">
							<h2 class="ls__card-title"><?php esc_html_e( 'For developers', 'leat-crm' ); ?></h2>
							<p class="ls__card-desc"><?php esc_html_e( 'Constants set in wp-config.php. Shown here, changed there.', 'leat-crm' ); ?></p>
						</div>
					</div>
					<dl class="ls__home-constants">
						<?php foreach ( $constants as $name => $value ) : ?>
						<dt><code><?php echo esc_html( $name ); ?></code></dt>
						<dd><?php echo esc_html( $value ); ?></dd>
						<?php endforeach; ?>
					</dl>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether the store has at least one gift card product.
	 *
	 * @return bool
	 */
	private function has_giftcard_product(): bool {
		$products = get_posts(
			array(
				'post_type'      => 'product',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off admin existence check, not a hot path.
				'meta_key'       => '_leat_giftcard_program_uuid',
				'meta_compare'   => '!=',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One-off admin existence check, not a hot path.
				'meta_value'     => '',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return ! empty( $products );
	}

	/**
	 * Get links for completed onboarding steps.
	 *
	 * @return array
	 */
	private function get_onboarding_links(): array {
		$links = array(
			'loyalty_page'     => null,
			'giftcard_product' => null,
		);

		$dashboard_page_id = $this->settings->get_setting_value_by_id( 'dashboard_page_id' );
		if ( ! empty( $dashboard_page_id ) && get_post_status( $dashboard_page_id ) ) {
			$links['loyalty_page'] = array(
				'edit_url' => get_edit_post_link( $dashboard_page_id, 'raw' ),
				'view_url' => get_permalink( $dashboard_page_id ),
				'title'    => get_the_title( $dashboard_page_id ),
			);
		}

		$giftcard_products = get_posts(
			array(
				'post_type'      => 'product',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off admin existence check, not a hot path.
				'meta_key'       => '_leat_giftcard_program_uuid',
				'meta_compare'   => '!=',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One-off admin existence check, not a hot path.
				'meta_value'     => '',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $giftcard_products ) ) {
			$product_id                = $giftcard_products[0];
			$links['giftcard_product'] = array(
				'edit_url' => get_edit_post_link( $product_id, 'raw' ),
				'view_url' => get_permalink( $product_id ),
				'title'    => get_the_title( $product_id ),
			);
		}

		return $links;
	}
}
