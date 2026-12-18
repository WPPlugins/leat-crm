<?php
/**
 * Database setup and management.
 *
 * @package Leat
 */

namespace Leat;

/**
 * Handles database table creation and updates.
 *
 * @since 0.1.0
 */
class DatabaseSetup {

	/**
	 * Schema version that added the one-claim-per-rule key on the reward log table.
	 */
	public const CLAIM_KEY_VERSION = '1.1.0';

	/**
	 * Name of the one-claim-per-rule unique key.
	 */
	private const CLAIM_KEY_NAME = 'leat_user_claim';

	/**
	 * Transient that keeps concurrent requests from migrating at once.
	 */
	private const MIGRATION_LOCK = 'leat_db_migration_lock';

	/**
	 * Transient that holds off a retry after a failed migration.
	 */
	private const MIGRATION_BACKOFF = 'leat_db_migration_backoff';

	/**
	 * Create all plugin tables.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Include upgrade functions.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Create rewards table.
		self::create_rewards_table( $charset_collate );

		// Update database version. Reactivating must not roll back a newer schema.
		if ( version_compare( (string) get_option( 'leat_db_schema_version', '0.0.0' ), '1.0.0', '<' ) ) {
			update_option( 'leat_db_schema_version', '1.0.0' );
		}

		self::migrate();
	}

	/**
	 * Create rewards table.
	 *
	 * @param string $charset_collate Database charset collate.
	 * @return void
	 */
	private static function create_rewards_table( string $charset_collate ): void {
		global $wpdb;

		$table_name = $wpdb->prefix . 'leat_reward_logs';

		$sql = "CREATE TABLE $table_name (
			`id` mediumint(9) NOT NULL AUTO_INCREMENT,
			`wp_user_id` bigint(20) NOT NULL,
			`earn_rule_id` bigint(20) NOT NULL,
			`credits` bigint(20) NOT NULL,
			`timestamp` datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			`claim_rule_id` bigint(20) DEFAULT NULL,
			PRIMARY KEY (id)
		) $charset_collate;";

		dbDelta( $sql );
	}

	/**
	 * Drop all plugin tables.
	 *
	 * @return void
	 */
	public static function drop_tables(): void {
		global $wpdb;

		$tables = array(
			$wpdb->prefix . 'leat_reward_logs',
		);

		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "DROP TABLE IF EXISTS $table" );
		}

		delete_option( 'leat_db_schema_version' );
	}

	/**
	 * Check if tables exist.
	 *
	 * @return bool
	 */
	public static function tables_exist(): bool {
		global $wpdb;

		$required_tables = array(
			$wpdb->prefix . 'leat_reward_logs',
		);

		foreach ( $required_tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether the reward log table enforces one claim per user and earn rule.
	 *
	 * Only true once the migration has added the key, so callers never write the
	 * claim column before it exists.
	 *
	 * @return bool
	 */
	public static function has_claim_key(): bool {
		return version_compare( (string) get_option( 'leat_db_schema_version', '0.0.0' ), self::CLAIM_KEY_VERSION, '>=' );
	}

	/**
	 * Run database migrations.
	 *
	 * @return void
	 */
	public static function migrate(): void {
		$current_version = (string) get_option( 'leat_db_schema_version', '0.0.0' );

		if ( version_compare( $current_version, self::CLAIM_KEY_VERSION, '<' ) ) {
			self::migrate_to_1_1_0();
		}
	}

	/**
	 * Allow one reward log row per user and earn rule.
	 *
	 * PLACE_ORDER rows are logged with earn rule id 0 and repeat on purpose, so the key sits on a
	 * separate nullable column that holds the rule id and stays NULL for rule id 0. A UNIQUE key
	 * accepts any number of NULLs on MySQL 5.7+ and MariaDB, and needs no generated column.
	 *
	 * Every step checks what is already there, so a run that stopped half way continues on the next
	 * request. The schema version only moves once the column and the key both exist.
	 *
	 * @return void
	 */
	private static function migrate_to_1_1_0(): void {
		global $wpdb;

		if ( get_transient( self::MIGRATION_LOCK ) || get_transient( self::MIGRATION_BACKOFF ) ) {
			return;
		}

		set_transient( self::MIGRATION_LOCK, 1, 5 * MINUTE_IN_SECONDS );

		try {
			$table = $wpdb->prefix . 'leat_reward_logs';

			if ( ! self::tables_exist() ) {
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				self::create_rewards_table( $wpdb->get_charset_collate() );
			}

			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Table name is internal and uses wpdb->prefix which is safe.
			if ( ! self::reward_log_column_exists( $table ) ) {
				$wpdb->query( "ALTER TABLE $table ADD COLUMN `claim_rule_id` bigint(20) DEFAULT NULL" );
			}

			// Keep the oldest row per user and rule. Rows with rule id 0 are PLACE_ORDER logs and are never merged.
			$wpdb->query(
				"DELETE FROM $table WHERE earn_rule_id > 0 AND id NOT IN (
					SELECT keep_id FROM ( SELECT MIN(id) AS keep_id FROM $table WHERE earn_rule_id > 0 GROUP BY wp_user_id, earn_rule_id ) AS kept
				)"
			);

			$wpdb->query( "UPDATE $table SET claim_rule_id = earn_rule_id WHERE earn_rule_id > 0 AND claim_rule_id IS NULL" );

			if ( ! self::reward_log_claim_key_exists( $table ) ) {
				$wpdb->query( 'ALTER TABLE ' . $table . ' ADD UNIQUE KEY ' . self::CLAIM_KEY_NAME . ' (wp_user_id, claim_rule_id)' );
			}

			$done = self::reward_log_column_exists( $table ) && self::reward_log_claim_key_exists( $table );
			// phpcs:enable

			if ( $done ) {
				update_option( 'leat_db_schema_version', self::CLAIM_KEY_VERSION );
				delete_option( 'leat_db_migration_error' );
			} else {
				update_option( 'leat_db_migration_error', (string) $wpdb->last_error, false );
				set_transient( self::MIGRATION_BACKOFF, 1, HOUR_IN_SECONDS );
			}
		} finally {
			delete_transient( self::MIGRATION_LOCK );
		}
	}

	/**
	 * Whether the claim column exists on the reward log table.
	 *
	 * @param  string $table The reward log table name.
	 * @return bool
	 */
	private static function reward_log_column_exists( string $table ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Table name is internal and uses wpdb->prefix which is safe.
		return null !== $wpdb->get_var( "SHOW COLUMNS FROM $table LIKE 'claim_rule_id'" );
	}

	/**
	 * Whether the one-claim-per-rule unique key exists on the reward log table.
	 *
	 * @param  string $table The reward log table name.
	 * @return bool
	 */
	private static function reward_log_claim_key_exists( string $table ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Table name and key name are internal.
		return null !== $wpdb->get_var( "SHOW INDEX FROM $table WHERE Key_name = '" . self::CLAIM_KEY_NAME . "'" );
	}
}
