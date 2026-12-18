<?php
/**
 * Plugin Name: Leat
 * Plugin URI:  https://leat.com
 * Description: Customer loyalty & Email marketing that works in-store and online.
 * Version:     5.14.3
 * Requires at least: 6.6
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * Author:      Leat
 * License:     GPL-2.0-or-later
 * WC requires at least: 9.5.0
 * WC tested up to: 11.3.2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: leat-crm
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 *
 * @package Leat
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check minimum PHP version requirement.
if ( version_compare( PHP_VERSION, '7.4.0', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			?>
			<div class="notice notice-error">
				<p>
					<strong><?php esc_html_e( 'Leat requires PHP 7.4 or higher.', 'leat-crm' ); ?></strong>
					<?php
					printf(
						/* translators: %s: Current PHP version */
						esc_html__( 'You are running PHP %s. Please upgrade your PHP version to use this plugin.', 'leat-crm' ),
						esc_html( PHP_VERSION )
					);
					?>
				</p>
			</div>
			<?php
		}
	);
	return;
}

define( 'LEAT_VERSION', '5.14.3' );

/**
 * The plugin directory path.
 */
define( 'LEAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LEAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LEAT_URL', plugins_url( '/', __FILE__ ) );
define( 'LEAT_PLUGIN_FILE', __FILE__ );

// Register generated WordPress scripts and styles.
$leat_build_registry = __DIR__ . '/build/build.php';
if ( ! file_exists( $leat_build_registry ) ) {
	wp_die(
		esc_html__( 'You must run `pnpm build` from the Leat plugin directory before activating the plugin.', 'leat-crm' )
	);
}
require_once $leat_build_registry;

/**
 * Ensure generated package scripts use WordPress' footer group registry.
 *
 * @wordpress/build 0.19 passes the footer flag to WP_Scripts::add() directly,
 * but modern WordPress tracks script placement in the separate `group` data
 * store. Registering the group here prevents WooCommerce from having to move
 * checkout integrations to the footer at enqueue time.
 *
 * @param WP_Scripts $scripts WordPress scripts registry.
 * @return void
 */
function leat_set_generated_script_groups( $scripts ) {
	$registry = require LEAT_PLUGIN_DIR . 'build/scripts/registry.php';
	foreach ( $registry as $script ) {
		$scripts->add_data( $script['handle'], 'group', 1 );
	}
}
add_action( 'wp_default_scripts', 'leat_set_generated_script_groups' );

/**
 * Attach the plugin text domain to every generated classic script.
 *
 * @return void
 */
function leat_set_generated_script_translations() {
	$registry = require LEAT_PLUGIN_DIR . 'build/scripts/registry.php';
	foreach ( $registry as $script ) {
		wp_set_script_translations( $script['handle'], 'leat-crm', LEAT_PLUGIN_DIR . 'languages' );
	}
}
add_action( 'init', 'leat_set_generated_script_translations', 1 );

/**
 * Allows the webhook URL to be overridden for debugging purposes.
 */
if ( ! defined( 'LEAT_WEBHOOK_URL' ) ) {
	define( 'LEAT_WEBHOOK_URL', get_site_url() );
}

/**
 * Public documentation site. Override via wp-config.php to point at a staging
 * docs build during development.
 */
if ( ! defined( 'LEAT_DOCS_URL' ) ) {
	define( 'LEAT_DOCS_URL', 'https://leat-docs.vercel.app' );
}

// Require Strauss autoloader for prefixed vendor dependencies.
$leat_strauss_autoloader = __DIR__ . '/vendor-prefixed/autoload.php';

if ( file_exists( $leat_strauss_autoloader ) ) {
	require_once $leat_strauss_autoloader;
}

// Require Composer autoloader.
$leat_autoloader = __DIR__ . '/vendor/autoload.php';

if ( file_exists( $leat_autoloader ) ) {
	require_once $leat_autoloader;
} else {
	wp_die(
		esc_html__( 'You must run `composer install` from the Leat plugin directory before activating the plugin.', 'leat-crm' )
	);
}

// Public functions for other plugins.
require_once __DIR__ . '/src/functions.php';

use Leat\Plugin;

/**
 * Declare compatibility with WooCommerce HPOS (High-Performance Order Storage).
 *
 * @since 2.4.8
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

/**
 * Returns the singleton instance of the core plugin class.
 *
 * @since 0.1.0
 * @return Plugin
 */
function leat(): Plugin {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new Plugin();
	}

	return $instance;
}

// Initialize after all plugins including WooCommerce are loaded.
add_action(
	'plugins_loaded',
	static function () {
		// Double-check WooCommerce is available.
		if ( ! class_exists( 'WooCommerce' ) ) {
			// If WooCommerce isn't loaded yet, wait for 'init' hook.
			add_action(
				'init',
				function () {
					leat()->init();
				}
			);
		} else {
			// WooCommerce is loaded, initialize immediately.
			leat()->init();
		}
	},
	20
);

register_activation_hook( __FILE__, array( leat(), 'activate' ) );
register_deactivation_hook( __FILE__, array( leat(), 'deactivate' ) );
