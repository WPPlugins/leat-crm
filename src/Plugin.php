<?php
/**
 * Main plugin class.
 *
 * @package Leat
 */

namespace Leat;

use Leat\Container;
use Leat\DatabaseSetup;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Infrastructure\Services\WebhookManager;

/**
 * Main plugin class.
 *
 * @package Leat
 * @since 0.1.0
 */
class Plugin {

	/**
	 * Initialize the plugin.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'load_text_domain' ) );
		add_filter( 'plugin_action_links_leat-crm/leat-crm.php', array( $this, 'add_settings_link' ) );
		add_action( 'activated_plugin', array( $this, 'handle_activation_redirect' ) );
		add_action( 'admin_init', array( $this, 'do_activation_redirect' ) );

		$this->init_components();
		$this->init_wordpress_hooks();

		/**
		 * Fires after the Leat plugin has loaded.
		 *
		 * This hook is intended to be used as a safe event hook for when the plugin has been loaded, and all
		 * dependency requirements have been met.
		 */
		do_action( 'leat_loaded' );
	}


	/**
	 * Load plugin text domain for translations.
	 *
	 * Note: load_plugin_textdomain() is no longer needed for WordPress.org hosted plugins
	 * as WordPress automatically loads translations from translate.wordpress.org.
	 * This is kept for backwards compatibility with custom translations.
	 *
	 * @return void
	 */
	public function load_text_domain(): void {
		load_plugin_textdomain(
			'leat-crm',
			false,
			dirname( plugin_basename( __FILE__ ), 2 ) . '/languages'
		);
	}

	/**
	 * Initialize plugin components.
	 *
	 * @return void
	 */
	private function init_components(): void {
		// Check core dependencies first.
		if ( ! $this->has_core_dependencies() ) {
			return;
		}

		// Bootstrap all services through the container.
		if ( is_admin() ) {
			// Admin-specific services are handled by AdminServiceProvider.
			Container::bootstrap_services();
		} else {
			// Frontend services.
			Container::bootstrap_services();
		}
	}

	/**
	 * Check if core dependencies are available.
	 *
	 * @return bool
	 */
	private function has_core_dependencies(): bool {
		$has_needed_dependencies = class_exists( 'WooCommerce', false );

		if ( $has_needed_dependencies ) {
			$plugin_data = get_file_data(
				LEAT_PLUGIN_FILE,
				array(
					'RequiredWCVersion' => 'WC requires at least',
				)
			);

			if ( isset( $plugin_data['RequiredWCVersion'] ) && version_compare( WC()->version, $plugin_data['RequiredWCVersion'], '<' ) ) {
				$has_needed_dependencies = false;
				add_action(
					'admin_notices',
					function () use ( $plugin_data ) {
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
				);
			}
		}

		return $has_needed_dependencies;
	}

	/**
	 * Initialize WordPress-specific hooks and functionality.
	 *
	 * @return void
	 */
	private function init_wordpress_hooks(): void {
		// Hook into WordPress initialization.
		add_action( 'init', array( $this, 'create_leat_support_role' ) );
		add_action( 'admin_menu', array( $this, 'hide_reports_for_leat_support' ), 999 );

		// Handle migrations if needed.
		if ( is_admin() ) {
			$this->handle_migrations();
		}

		// Schema migrations run on any request, not only in the admin: the claim path depends on them.
		// Without WooCommerce at plugins_loaded the plugin boots during init, past priority 5, so run it now.
		if ( did_action( 'init' ) ) {
			DatabaseSetup::migrate();
		} else {
			add_action( 'init', array( DatabaseSetup::class, 'migrate' ), 5 );
		}
	}

	/**
	 * Handle database migrations.
	 *
	 * @return void
	 */
	private function handle_migrations(): void {
		$this->migrate( (string) get_option( 'leat_version', '0.0.0' ), LEAT_VERSION );
	}

	/**
	 * Run the migrations for an update from one version to another.
	 *
	 * @param string $stored_version The version that last ran, '0.0.0' on a fresh install.
	 * @param string $version        The version running now.
	 * @return void
	 */
	private function migrate( string $stored_version, string $version ): void {
		if ( version_compare( $stored_version, $version, '<' ) ) {
			// Future migrations can be added here.

			// One-time notice for the 5.0.0 legacy-shortcode removal. Only flag
			// real upgrades that crossed into 5.0.0 for the first time — never a
			// fresh install ('0.0.0'), which never had the legacy shortcodes.
			// $stored_version is read before update_option() below, so this
			// fires exactly once and never again on later 5.x upgrades.
			if ( '0.0.0' !== $stored_version && version_compare( $stored_version, '5.0.0', '<' ) ) {
				update_option( 'leat_shortcode_removal_notice', 'yes' );
			}

			// 5.10.0 tags this site's webhook subscriptions with its API key's fingerprint, which is
			// what lets another store on the account with its own key subscribe. Sync once now, so
			// that happens on the update rather than at the next daily check.
			if ( version_compare( $stored_version, '5.10.0', '<' ) ) {
				self::sync_webhooks_after_update();
			}

			// Before this release "Delete plugin settings upon deactivation" did nothing, so a store
			// may have turned it on long ago. It now deletes the settings on uninstall: switch it
			// off once, so keeping it on is a fresh choice made under the new label.
			self::switch_off_delete_settings_on_uninstall_once();

			update_option( 'leat_version', $version );
		}
	}

	/**
	 * Switch "Delete plugin settings on uninstall" off once, on the first update to code that acts on it.
	 *
	 * Runs at most once per site: a marker option records that it ran, so a merchant who turns
	 * the setting on afterwards keeps it on. Drop this step to keep stored values as they are.
	 *
	 * @return void
	 */
	private static function switch_off_delete_settings_on_uninstall_once(): void {
		if ( false !== get_option( Uninstaller::SETTING_SWITCHED_OFF_OPTION, false ) ) {
			return;
		}

		update_option( Uninstaller::SETTING_SWITCHED_OFF_OPTION, 'yes', false );

		if ( 'on' === get_option( Uninstaller::SETTING_OPTION, 'off' ) ) {
			update_option( Uninstaller::SETTING_OPTION, 'off' );
		}
	}

	/**
	 * Schedule one webhook sync on a connected store, once Action Scheduler is up.
	 *
	 * @return void
	 */
	private static function sync_webhooks_after_update(): void {
		$schedule = static function (): void {
			if ( ( new ConnectionStatus() )->is_connected() ) {
				WebhookManager::enqueue_sync();
			}
		};

		// Migrations run at plugins_loaded; Action Scheduler takes jobs from init on.
		if ( did_action( 'init' ) ) {
			$schedule();
		} else {
			add_action( 'init', $schedule, 20 );
		}
	}


	/**
	 * Create the Leat Support role.
	 *
	 * @return void
	 * @since 1.4.2
	 */
	public function create_leat_support_role(): void {
		// Check if the role already exists to avoid recreating it on every init.
		$existing_role = get_role( 'leat_support' );

		if ( $existing_role ) {
			// Ensure manage_options capability is set for existing role.
			if ( ! isset( $existing_role->capabilities['manage_options'] ) || ! $existing_role->capabilities['manage_options'] ) {
				$existing_role->add_cap( 'manage_options' );
			}
			return;
		}

		// Get the Shop Manager role to clone capabilities.
		$shop_manager = get_role( 'shop_manager' );

		if ( ! $shop_manager ) {
			return;
		}

		// Copy capabilities from Shop Manager.
		$capabilities = $shop_manager->capabilities;

		// Remove report-related capabilities.
		unset( $capabilities['view_woocommerce_reports'] );
		unset( $capabilities['view_sales_reports'] );
		unset( $capabilities['manage_woocommerce_reports'] );

		$capabilities['manage_plugins'] = true;
		$capabilities['manage_options'] = true; // Add manage_options to access Leat settings.

		// Add the new role.
		add_role( 'leat_support', 'Leat Support', $capabilities );
	}

	/**
	 * Hide reports for the Leat Support role.
	 *
	 * @return void
	 * @since 1.4.2
	 */
	public function hide_reports_for_leat_support(): void {
		if ( current_user_can( 'leat_support' ) ) {
			remove_menu_page( 'wc-reports' ); // WooCommerce > Reports.
		}
	}

	/**
	 * Handle redirect after plugin activation.
	 *
	 * @since 0.1.0
	 * @param string $plugin The plugin that was activated.
	 * @return void
	 */
	public function handle_activation_redirect( string $plugin ): void {
		if ( 'leat-crm/leat-crm.php' !== $plugin ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['action'] ) && 'activate-selected' === $_REQUEST['action'] ) {
			return;
		}

		// phpcs:ignore WordPress.WP.Capabilities.Unknown
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Set a transient to indicate we should redirect.
		set_transient( 'leat_activation_redirect', true, 30 );
	}

	/**
	 * Perform the activation redirect.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function do_activation_redirect(): void {
		if ( ! get_transient( 'leat_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'leat_activation_redirect' );

		if ( wp_doing_ajax() ) {
			return;
		}

		if ( wp_doing_cron() ) {
			return;
		}

		if ( defined( 'WP_CLI' ) && constant( 'WP_CLI' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=leat#/onboarding' ) );
		exit;
	}

	/**
	 * Runs on plugin activation.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function activate(): void {
		set_transient( 'leat_activation_redirect', true, 30 );

		DatabaseSetup::create_tables();

		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Add Settings link to plugin action links.
	 *
	 * @since 0.1.0
	 * @param array $links Existing plugin action links.
	 * @return array Modified plugin action links.
	 */
	public function add_settings_link( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=leat' ),
			__( 'Settings', 'leat-crm' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}
}
