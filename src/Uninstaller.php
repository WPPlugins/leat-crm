<?php
/**
 * What deleting the plugin removes.
 *
 * @package Leat
 */

namespace Leat;

use Leat\Infrastructure\Constants\SettingsDefinitions;

/**
 * Deletes the plugin's own options when the plugin is deleted, if the merchant asked for it.
 *
 * Runs from uninstall.php only, never on deactivation. With the "Delete plugin settings on
 * uninstall" setting (`plugin_reset`) off, nothing is deleted. With it on, the options this
 * plugin owns are deleted: every setting in SettingsDefinitions and the internal state listed
 * in INTERNAL_OPTIONS. Orders and their meta, posts, users and their meta, WooCommerce data,
 * the plugin's database tables and everything stored in Leat are never touched.
 *
 * On a multisite network every site is handled on its own, by that site's own setting.
 */
final class Uninstaller {

	/**
	 * The option behind the "Delete plugin settings on uninstall" setting.
	 */
	public const SETTING_OPTION = 'leat_plugin_reset';

	/**
	 * Marks that the one-time switch-off of the setting has run; see Plugin::migrate().
	 */
	public const SETTING_SWITCHED_OFF_OPTION = 'leat_plugin_reset_switched_off';

	/**
	 * Options the plugin keeps outside its settings, deleted together with them.
	 *
	 * Deliberately NOT listed, because they describe data that stays behind: the database
	 * schema version and migration error (the tables are kept), the legacy identity
	 * eligibility flag (it decides whether this site may read the Leat IDs kept in user meta),
	 * the WPC Name Your Price migration result and summary (the migrated product meta is kept), the custom
	 * icon library (the earn rule posts that use the icons are kept) and the records of
	 * contacts this store created in Leat (`leat_site_contact_*`).
	 *
	 * @var string[]
	 */
	private const INTERNAL_OPTIONS = array(
		// Legacy API key, from before the plugin was renamed; disconnecting deletes it too.
		'piggy_api_key',
		// Connection state.
		'leat_business_profile_uuid',
		'leat_shop_uuid_validity',
		// Webhook state.
		'leat_webhook_site',
		'leat_webhook_previous_address',
		'leat_webhook_conflicts',
		'leat_webhooks_last_sync',
		'leat_webhooks_sync_lock',
		'leat_webhook_secret',
		'leat_webhook_secret_synced',
		'leat_webhook_previous_secret',
		'leat_webhook_secret_retry_attempt',
		// When partial-return refunds were turned on; belongs to that setting.
		'leat_refund_reward_points_on_partial_returns_enabled_at',
		// Caches and bookkeeping for admin screens.
		'leat_customers_known_tiers',
		'leat_customer_loyalty_refresh',
		'leat_customers_list_viewed_at',
		'leat_giftcard_overview_version',
		'leat_reward_cache_generation',
		// One-time notices.
		'leat_shortcode_removal_notice',
		'leat_giftcard_conversion_offer_dismissed',
		// Plugin version and rewrite-rule flags.
		'leat_version',
		'leat_dashboard_endpoint_added',
		'leat_flush_rewrite_rules',
		// Log storage from before the file logger.
		'leat_logs',
		// WPC Name Your Price migration bookkeeping: its lock and last attempt.
		'leat_wpc_migration_lock',
		'leat_wpc_migration_attempt',
		// The one-time switch-off of this setting has run.
		self::SETTING_SWITCHED_OFF_OPTION,
	);

	/**
	 * Delete the plugin's options on every site whose setting asks for it.
	 *
	 * @return void
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::delete_site_options();
			return;
		}

		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::delete_site_options();
			restore_current_blog();
		}
	}

	/**
	 * Delete the plugin's options on the current site, if its setting is on.
	 *
	 * @return string[] The option names deleted; empty when the setting is off.
	 */
	public static function delete_site_options(): array {
		if ( 'on' !== get_option( self::SETTING_OPTION, 'off' ) ) {
			return array();
		}

		try {
			$names = self::option_names();
		} catch ( \Throwable $e ) {
			// Without the full list, keep everything rather than delete part of it.
			return array();
		}

		foreach ( $names as $name ) {
			delete_option( $name );
		}

		return $names;
	}

	/**
	 * Every option this plugin owns on a site: its settings and its internal state.
	 *
	 * @return string[]
	 */
	public static function option_names(): array {
		$settings = array_map(
			static function ( $id ): string {
				return 'leat_' . $id;
			},
			SettingsDefinitions::get_setting_ids()
		);

		return array_values( array_unique( array_merge( $settings, self::INTERNAL_OPTIONS ) ) );
	}
}
