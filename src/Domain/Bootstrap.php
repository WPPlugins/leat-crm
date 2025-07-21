<?php

namespace Leat\Domain;

use Leat\Api\Api;
use Leat\Api\Connection;
use Leat\Assets\Api as AssetApi;
use Leat\AssetsController;
use Leat\Installer;
use Leat\Migration;
use Leat\PostTypeController;
use Leat\RedirectController;
use Leat\Registry\Container;
use Leat\Settings;
use Leat\Utils\Logger;
use Leat\WebhookManager;
use Leat\WooCommerceAccountTab;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Services\ContactService;
use Leat\Domain\Services\Customer\CustomerAttributeSync;
use Leat\Domain\Services\Customer\NewCustomerService;
use Leat\Domain\Services\EarnRules;
use Leat\Domain\Services\GiftcardProductService;
use Leat\Domain\Services\GiftcardCouponService;
use Leat\Domain\Services\OrderProcessor;
use Leat\Domain\Services\ReturnHandler;
use Leat\Domain\Services\OrderService;
use Leat\Domain\Services\OrderReturnService;
use Leat\Domain\Services\PromotionRulesService;
use Leat\Domain\Services\SpendRulesService;
use Leat\Domain\Services\TierService;
use Leat\Domain\Services\ReferralTrackingService;
use Leat\Domain\Services\ProductService;
use Leat\Domain\Services\CategoryService;

use Leat\Infrastructure\Blocks\BlocksManager;
use Leat\Infrastructure\Blocks\GiftcardCouponIntegration;
use Leat\Infrastructure\Blocks\ReferralBlock;
use Leat\Infrastructure\Repositories\WPGiftcardRepository;
use Leat\Infrastructure\Repositories\WPGiftcardCouponRepository;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Infrastructure\Repositories\WPSpendRuleRepository;
use Leat\Infrastructure\Repositories\LeatTierRepository;
use Leat\Infrastructure\Repositories\LeatContactRepository;

use Leat\Shortcodes\CustomerDashboardShortcode;
use Leat\Shortcodes\ReferralShortcode;
use Leat\Shortcodes\RewardPointsShortcode;

use Leat\Domain\Syncing\SyncPromotions;
use Leat\Domain\Syncing\SyncRewards;
use Leat\Domain\Syncing\SyncVouchers;
use Leat\Infrastructure\Repositories\LeatGiftcardRepository;
use Leat\Infrastructure\Repositories\LeatPrepaidRepository;
use Leat\Infrastructure\Repositories\WPPrepaidRepository;
use Leat\Domain\Interfaces\LeatPrepaidRepositoryInterface;
use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Leat\Domain\Interfaces\LeatProductRepositoryInterface;
use Leat\Domain\Services\PrepaidProductService;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Infrastructure\Repositories\LeatOrderRepository;
use Leat\Infrastructure\Repositories\LeatOrderReturnRepository;
use Leat\Infrastructure\Repositories\LeatProductRepository;
use Leat\Infrastructure\Repositories\LeatCategoryRepository;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Infrastructure\Formatters\ReturnFormatter;
use Leat\Domain\Interfaces\LeatCategoryRepositoryInterface;
use Leat\Cli\CliRegistry;

/**
 * Takes care of bootstrapping the plugin.
 */
class Bootstrap {


	/**
	 * Holds the Dependency Injection Container
	 *
	 * @var Container
	 */
	private $container;

	/**
	 * Holds the Package instance
	 *
	 * @var Package
	 */
	private $package;

	/**
	 * Holds the Migration instance
	 *
	 * @var Migration
	 */
	private $migration;

	/**
	 * Constructor
	 *
	 * @param Container $container The Dependency Injection Container.
	 */
	public function __construct( Container $container ) {
		$this->container = $container;
		$this->package   = $container->get( Package::class );
		$this->migration = $container->get( Migration::class );

		if ( $this->has_core_dependencies() ) {
			$this->init();
			/**
			 * Fires after the Leat plugin has loaded.
			 *
			 * This hook is intended to be used as a safe event hook for when the plugin has been loaded, and all
			 * dependency requirements have been met.
			 */
			do_action( 'leat_loaded' );

			add_action( 'init', [ $this, 'create_leat_support_role' ] );
			add_action( 'admin_menu', [ $this, 'hide_reports_for_leat_support' ], 999 );
		}
	}

	/**
	 * Init the package and define constants.
	 */
	protected function init() {
		/**
		 * Action triggered before Leat initialization begins.
		 */
		do_action( 'leat_before_init' );

		$this->register_dependencies();

		if ( is_admin() ) {
			if ( $this->package->get_version() !== $this->package->get_version_stored_on_db() ) {
				$this->migration->run_migrations();
				$this->package->set_version_stored_on_db();
			}
		}

		$is_rest = \wc()->is_rest_api_request();

		// Load and init assets.
		$this->container->get( Api::class )->init();

		// Load assets in admin and on the frontend.
		if ( ! $is_rest ) {
			$this->add_build_notice();
			$this->container->get( Installer::class )->init();
			$this->container->get( AssetsController::class );
			$this->container->get( PostTypeController::class );
		}

		$this->container->get( CustomerDashboardShortcode::class )->init();
		$this->container->get( ReferralShortcode::class )->init();
		$this->container->get( RewardPointsShortcode::class )->init();

		// Initialize blocks
		$this->container->get( BlocksManager::class )->init();
		$this->container->get( ReferralBlock::class )->init();

		// Services
		$this->container->get( OrderProcessor::class )->init();
		$this->container->get( NewCustomerService::class )->init();
		$this->container->get( CustomerAttributeSync::class )->init();
		$this->container->get( ReferralTrackingService::class )->init();
		$this->container->get( ReturnHandler::class )->init();

		// Domain
		$this->container->get( SyncVouchers::class )->init();
		$this->container->get( SyncPromotions::class )->init();
		$this->container->get( SyncRewards::class )->init();
		$this->container->get( WebhookManager::class )->init();

		$this->container->get( GiftcardProductService::class )->init();
		$this->container->get( PrepaidProductService::class )->init();
		$this->container->get( WooCommerceAccountTab::class )->init();

		$settings = $this->container->get( Settings::class );
		if ( $settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' ) === 'on' ) {
			$this->container->get( GiftcardCouponService::class )->init();
		}

		$this->register_blocks_integration();

		// Initialize CLI commands if WP_CLI is available.
		CliRegistry::init();

		/**
		 * Action triggered after Leat initialization finishes.
		 */
		do_action( 'leat_init' );
	}

	/**
	 * Check core dependencies exist.
	 *
	 * @return boolean
	 */
	protected function has_core_dependencies() {
		$has_needed_dependencies = class_exists( 'WooCommerce', false );

		if ( $has_needed_dependencies ) {
			$plugin_data = \get_file_data(
				$this->package->get_path( 'leat-crm.php' ),
				[
					'RequiredWCVersion' => 'WC requires at least',
				]
			);

			if ( isset( $plugin_data['RequiredWCVersion'] ) && version_compare( \WC()->version, $plugin_data['RequiredWCVersion'], '<' ) ) {
					$has_needed_dependencies = false;
				add_action(
					'admin_notices',
					function () use ( $plugin_data ) {
						if ( leat_should_display_compatibility_notices() ) {
							?>
						<div class="notice notice-error">
							<p>
							<?php
							/* translators: %s: Required WooCommerce version */
							printf( esc_html__( 'The Leat plugin requires at least version %s of WooCommerce and has been deactivated. Please update WooCommerce.', 'leat-crm' ), esc_html( $plugin_data['RequiredWCVersion'] ) );
							?>
							</p>
						</div>
							<?php
						}
					}
				);
			}
		}

		return $has_needed_dependencies;
	}

	/**
	 * See if files have been built or not.
	 *
	 * @return bool
	 */
	protected function is_built() {
		$dev_files = array(
			'dist/admin/vite-dev-server.json',
			'dist/frontend/vite-dev-server.json',
		);

		$prod_files = array(
			'dist/admin/manifest.json',
			'dist/frontend/manifest.json',
		);

		foreach ( $dev_files as $dev_file ) {
			if ( file_exists( $this->package->get_path( $dev_file ) ) ) {
				return true;
			}
		}

		foreach ( $prod_files as $prod_file ) {
			if ( file_exists( $this->package->get_path( $prod_file ) ) ) {
				if ( file_exists( $this->package->get_path( 'dist/frontend/assets' ) ) && file_exists( $this->package->get_path( 'dist/admin/assets' ) ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Add a notice stating that the build has not been done yet.
	 */
	protected function add_build_notice() {
		if ( $this->is_built() ) {
			return;
		}
		add_action(
			'admin_notices',
			function () {
				echo '<div class="error"><p>';
				printf(
				/* translators: %1$s is the install command, %2$s is the build command, %3$s is the watch command. */
					esc_html__( 'Leat requires files to be built—it looks like the dist folder is empty. From the plugin directory, run %1$s to install dependencies, %2$s to build the files or %3$s to build the files and watch for changes.', 'leat-crm' ),
					'<code>pnpm install</code>',
					'<code>pnpm run build</code>',
					'<code>pnpm start</code>'
				);
				echo '</p></div>';
			}
		);
	}

	/**
	 * Register core dependencies with the container.
	 */
	protected function register_dependencies() {
		$this->container->register(
			Logger::class,
			function () {
				return new Logger();
			}
		);
		$this->container->register(
			PostTypeController::class,
			function () {
				return new PostTypeController();
			}
		);
		$this->container->register(
			Settings::class,
			function () {
				return new Settings();
			}
		);
		$this->container->register(
			RedirectController::class,
			function () {
				return new RedirectController();
			}
		);
		$this->container->register(
			WooCommerceAccountTab::class,
			function () {
				return new WooCommerceAccountTab( $this->container->get( Settings::class ) );
			}
		);
		$this->container->register(
			AssetApi::class,
			function ( Container $container ) {
				return new AssetApi( $container->get( Package::class ) );
			}
		);
		$this->container->register(
			Connection::class,
			function () {
				return new Connection();
			}
		);
		$this->container->register(
			ApiService::class,
			function () {
				return new ApiService();
			}
		);
		$this->container->register(
			EarnRules::class,
			function () {
				return new EarnRules();
			}
		);
		$this->container->register(
			WPPromotionRuleRepository::class,
			function () {
				return new WPPromotionRuleRepository();
			}
		);
		$this->container->register(
			PromotionRulesService::class,
			function ( Container $container ) {
				return new PromotionRulesService(
					$container->get( WPPromotionRuleRepository::class )
				);
			}
		);
		$this->container->register(
			WPSpendRuleRepository::class,
			function () {
				return new WPSpendRuleRepository();
			}
		);
		$this->container->register(
			SpendRulesService::class,
			function ( Container $container ) {
				return new SpendRulesService(
					$container->get( WPSpendRuleRepository::class )
				);
			}
		);

		$this->container->register(
			LeatTierRepository::class,
			function ( Container $container ) {
				return new LeatTierRepository( $container->get( ApiService::class ) );
			}
		);
		$this->container->register(
			TierService::class,
			function ( Container $container ) {
				return new TierService( $container->get( LeatTierRepository::class ) );
			}
		);

		$this->container->register(
			SyncVouchers::class,
			function ( Container $container ) {
				return new SyncVouchers( $container->get( Connection::class ), $container->get( PromotionRulesService::class ), $container->get( LeatContactRepository::class ) );
			}
		);
		$this->container->register(
			SyncPromotions::class,
			function ( Container $container ) {
				return new SyncPromotions( $container->get( Connection::class ), $container->get( PromotionRulesService::class ) );
			}
		);
		$this->container->register(
			SyncRewards::class,
			function ( Container $container ) {
				return new SyncRewards( $container->get( Connection::class ), $container->get( SpendRulesService::class ) );
			}
		);
		$this->container->register(
			AssetsController::class,
			function ( Container $container ) {
				return new AssetsController(
					$container->get( AssetApi::class ),
					$container->get( Settings::class ),
					$container->get( Connection::class ),
					$container->get( LeatContactRepository::class )
				);
			}
		);
		$this->container->register(
			CustomerAttributeSync::class,
			function ( Container $container ) {
				return new CustomerAttributeSync(
					$container->get( LeatContactRepository::class )
				);
			}
		);
		$this->container->register(
			NewCustomerService::class,
			function ( Container $container ) {
				return new NewCustomerService(
					$container->get( LeatContactRepository::class )
				);
			}
		);
		$this->container->register(
			OrderProcessor::class,
			function ( Container $container ) {
				return new OrderProcessor(
					$container->get( LeatContactRepository::class ),
					$container->get( WPContactRepository::class ),
					$container->get( Settings::class ),
					$container->get( OrderService::class ),
					$container->get( OrderReturnService::class )
				);
			}
		);

		$this->container->register(
			Installer::class,
			function ( Container $container ) {
				return new Installer(
					$container->get( WebhookManager::class )
				);
			}
		);
		$this->container->register(
			WebhookManager::class,
			function ( Container $container ) {
				return new WebhookManager( $container->get( Connection::class ) );
			}
		);
		$this->container->register(
			CustomerDashboardShortcode::class,
			function ( Container $container ) {
				return new CustomerDashboardShortcode( $container->get( AssetApi::class ) );
			}
		);
		$this->container->register(
			ReferralShortcode::class,
			function ( Container $container ) {
				return new ReferralShortcode(
					$container->get( AssetApi::class ),
					$container->get( LeatContactRepository::class ),
					$container->get( Package::class )
				);
			}
		);
		$this->container->register(
			RewardPointsShortcode::class,
			function ( Container $container ) {
				return new RewardPointsShortcode(
					$container->get( AssetApi::class ),
					$container->get( LeatContactRepository::class ),
					$container->get( Settings::class )
				);
			}
		);

		$this->container->register(
			WPGiftcardRepository::class,
			function () {
				return new WPGiftcardRepository();
			}
		);
		$this->container->register(
			GiftcardProductService::class,
			function ( Container $container ) {
				return new GiftcardProductService(
					$container->get( Connection::class ),
					$container->get( Settings::class ),
					$container->get( WPGiftcardRepository::class ),
					$container->get( LeatContactRepository::class )
				);
			}
		);

		$this->container->register(
			WPGiftcardCouponRepository::class,
			function () {
				return new WPGiftcardCouponRepository();
			}
		);

		$this->container->register(
			LeatGiftcardRepository::class,
			function ( Container $container ) {
				return new LeatGiftcardRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			WPPrepaidRepository::class,
			function () {
				return new WPPrepaidRepository();
			}
		);
		$this->container->register(
			LeatPrepaidRepositoryInterface::class,
			function ( Container $container ) {
				return new LeatPrepaidRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			LeatOrderRepositoryInterface::class,
			function ( Container $container ) {
				return new LeatOrderRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			LeatOrderReturnRepositoryInterface::class,
			function ( Container $container ) {
				return new LeatOrderReturnRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			OrderResultFormatter::class,
			function () {
				return new OrderResultFormatter();
			}
		);

		$this->container->register(
			ReturnFormatter::class,
			function () {
				return new ReturnFormatter();
			}
		);

		$this->container->register(
			OrderService::class,
			function ( Container $container ) {
				return new OrderService(
					$container->get( LeatOrderRepositoryInterface::class ),
					$container->get( OrderResultFormatter::class ),
					$container->get( ProductService::class )
				);
			}
		);

		$this->container->register(
			OrderReturnService::class,
			function ( Container $container ) {
				return new OrderReturnService(
					$container->get( LeatOrderReturnRepositoryInterface::class ),
					$container->get( ReturnFormatter::class )
				);
			}
		);

		$this->container->register(
			ReturnHandler::class,
			function ( Container $container ) {
				return new ReturnHandler(
					$container->get( OrderReturnService::class ),
					$container->get( Settings::class )
				);
			}
		);

		$this->container->register(
			GiftcardCouponService::class,
			function ( Container $container ) {
				return new GiftcardCouponService(
					$container->get( Settings::class ),
					$container->get( WPGiftcardCouponRepository::class ),
					$container->get( LeatGiftcardRepository::class ),
				);
			}
		);

		$this->container->register(
			PrepaidProductService::class,
			function ( Container $container ) {
				return new PrepaidProductService(
					$container->get( LeatPrepaidRepositoryInterface::class ),
					$container->get( LeatContactRepository::class ),
					$container->get( WPPrepaidRepository::class ),
					$container->get( Settings::class ),
					$container->get( ApiService::class )
				);
			}
		);

		$this->container->register(
			LeatContactRepository::class,
			function ( Container $container ) {
				return new LeatContactRepository(
					$container->get( ApiService::class ),
					$container->get( Logger::class )
				);
			}
		);

		$this->container->register(
			WPContactRepository::class,
			function () {
				return new WPContactRepository();
			}
		);

		$this->container->register(
			ContactService::class,
			function ( Container $container ) {
				return new ContactService(
					$container->get( LeatContactRepository::class ),
					$container->get( Logger::class )
				);
			}
		);

		$this->container->register(
			Api::class,
			function ( Container $container ) {
				return new Api(
					$container->get( Connection::class ),
					$container->get( Settings::class ),
					$container->get( WPContactRepository::class ),
					$container->get( LeatContactRepository::class ),
					$container->get( PromotionRulesService::class ),
					$container->get( SpendRulesService::class ),
					$container->get( SyncVouchers::class ),
					$container->get( SyncPromotions::class ),
					$container->get( SyncRewards::class ),
					$container->get( WebhookManager::class ),
					$container->get( WPGiftcardCouponRepository::class ),
					$container->get( TierService::class )
				);
			}
		);

		$this->container->register(
			ReferralTrackingService::class,
			function ( Container $container ) {
				return new ReferralTrackingService(
					$container->get( Logger::class )
				);
			}
		);

		$this->container->register(
			LeatProductRepositoryInterface::class,
			function ( Container $container ) {
				return new LeatProductRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			LeatCategoryRepositoryInterface::class,
			function ( Container $container ) {
				return new LeatCategoryRepository( $container->get( ApiService::class ) );
			}
		);

		$this->container->register(
			CategoryService::class,
			function ( Container $container ) {
				return new CategoryService(
					$container->get( LeatCategoryRepositoryInterface::class )
				);
			}
		);

		$this->container->register(
			BlocksManager::class,
			function () {
				return new BlocksManager();
			}
		);
		$this->container->register(
			ReferralBlock::class,
			function ( Container $container ) {
				return new ReferralBlock(
					$container->get( Package::class ),
					$container->get( Settings::class ),
					$container->get( LeatContactRepository::class )
				);
			}
		);

		$this->container->register(
			ProductService::class,
			function ( Container $container ) {
				return new ProductService(
					$container->get( LeatProductRepositoryInterface::class ),
					$container->get( CategoryService::class )
				);
			}
		);
	}

	/**
	 * Register integration with WooCommerce Blocks
	 */
	public function register_blocks_integration(): void {
		// Check if WooCommerce Blocks classes exist, using a class that should be available if Blocks is active
		if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Package' ) ) {
			return;
		}

		$settings = $this->container->get( Settings::class );

		if ( $settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' ) === 'on' ) {
			add_action(
				'woocommerce_blocks_cart_block_registration',
				function ( $integration_registry ) {
					$integration_registry->register( new GiftcardCouponIntegration( $this->container->get( Package::class ), $this->container->get( Settings::class ) ) );
				}
			);

			add_action(
				'woocommerce_blocks_checkout_block_registration',
				function ( $integration_registry ) {
					$integration_registry->register( new GiftcardCouponIntegration( $this->container->get( Package::class ), $this->container->get( Settings::class ) ) );
				}
			);
		}
	}

	/**
	 * Create the Leat Support role.
	 *
	 * @return void
	 * @since  1.4.2
	 */
	public function create_leat_support_role() {
		// Get the Shop Manager role to clone capabilities
		$shop_manager = get_role( 'shop_manager' );

		if ( ! $shop_manager ) {
			return;
		}

		// Copy capabilities from Shop Manager
		$capabilities = $shop_manager->capabilities;

		// Remove report-related capabilities
		unset( $capabilities['view_woocommerce_reports'] );
		unset( $capabilities['view_sales_reports'] );
		unset( $capabilities['manage_woocommerce_reports'] );

		$capabilities['manage_plugins'] = true;

		// Remove existing role if it exists
		remove_role( 'leat_support' );

		// Add the new role
		add_role( 'leat_support', 'Leat Support', $capabilities );
	}

	/**
	 * Hide reports for the Leat Support role.
	 *
	 * @return void
	 * @since  1.4.2
	 */
	public function hide_reports_for_leat_support() {
		if ( current_user_can( 'leat_support' ) ) {
			remove_menu_page( 'wc-reports' ); // WooCommerce > Reports
		}
	}

	/**
	 * Throws a deprecation notice for a dependency without breaking requests.
	 *
	 * @param string $function              Class or function being deprecated.
	 * @param string $version               Version in which it was deprecated.
	 * @param string $replacement           Replacement class or function, if applicable.
	 * @param string $trigger_error_version Optional version to start surfacing this as a PHP error rather than a log. Defaults to $version.
	 */
	protected function deprecated_dependency( $function, $version, $replacement = '', $trigger_error_version = '' ) {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			return;
		}

		$trigger_error_version = $trigger_error_version ? $trigger_error_version : $version;
		$error_message         = $replacement ? sprintf(
			'%1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
			$function,
			$version,
			$replacement
		) : sprintf(
			'%1$s is <strong>deprecated</strong> since version %2$s with no alternative available.',
			$function,
			$version
		);

		/**
		 * Filters the deprecation notice for a dependency.
		 *
		 * @param string $error_message The error message.
		 */
		do_action( 'deprecated_function_run', $function, $replacement, $version );

		$log_error = false;

		// If headers have not been sent yet, log to avoid breaking the request.
		if ( ! headers_sent() ) {
			$log_error = true;
		}

		// If the $trigger_error_version was not yet reached, only log the error.
		if ( version_compare( $this->package->get_version(), $trigger_error_version, '<' ) ) {
			$log_error = true;
		}

		/**
		 * Filters whether to trigger a PHP error for deprecated dependencies.
		 */
		if ( ! apply_filters( 'deprecated_function_trigger_error', true ) ) {
			$log_error = true;
		}

		if ( $log_error ) {
         // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( $error_message );
		} else {
         // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DevelopmentFunctions.error_log_trigger_error
			trigger_error( $error_message, E_USER_DEPRECATED );
		}
	}
}
