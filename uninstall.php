<?php
/**
 * Uninstall handler.
 *
 * Runs when the plugin is deleted via the WordPress admin, never on deactivation: clears the
 * plugin's caches and logs, and its options when the merchant asked for that.
 *
 * @package Leat
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Clear transients (these are cache data only, safe to remove).
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_leat\_%'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_leat\_%'" );
// phpcs:enable WordPress.DB.DirectDatabaseQuery

// Delete the plugin's own options, on each site where "Delete plugin settings on uninstall"
// is on. Orders, posts, users, WooCommerce data and Leat data are never deleted.
$leat_autoloader = __DIR__ . '/vendor/autoload.php';

if ( ! class_exists( \Leat\Uninstaller::class ) && file_exists( $leat_autoloader ) ) {
	require_once $leat_autoloader;
}

if ( class_exists( \Leat\Uninstaller::class ) ) {
	\Leat\Uninstaller::run();
}

// Remove the log directory. It holds gift card, contact and order details the
// plugin logged, and nothing prunes it once the plugin is gone.
$leat_log_dir = WP_CONTENT_DIR . '/leat-logs';

if ( is_dir( $leat_log_dir ) ) {
	$leat_log_files = array_merge(
		(array) glob( $leat_log_dir . '/app*.log' ),
		array(
			$leat_log_dir . '/.htaccess',
			$leat_log_dir . '/web.config',
			$leat_log_dir . '/index.php',
		)
	);

	foreach ( $leat_log_files as $leat_log_file ) {
		if ( is_file( $leat_log_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			unlink( $leat_log_file );
		}
	}

	// Only removes the directory when it is empty, so unrelated files are never deleted.
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	rmdir( $leat_log_dir );
}
