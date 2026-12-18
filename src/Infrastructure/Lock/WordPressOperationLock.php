<?php
/**
 * WordPress database operation lock.
 *
 * @package Leat\Infrastructure\Lock
 */

namespace Leat\Infrastructure\Lock;

use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\ValueObjects\OperationLockHandle;

/**
 * Uses MySQL advisory locks with an atomic options-table fallback.
 */
final class WordPressOperationLock implements OperationLockInterface {

	private const ENGINE_MYSQL  = 'mysql';
	private const ENGINE_SQLITE = 'sqlite';

	// phpcs:disable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- The approved public API requires $resource.
	/**
	 * Acquire an exclusive lock for a resource.
	 *
	 * @param string $resource Resource identifier.
	 * @return OperationLockHandle|null Acquired handle, or null when unavailable.
	 */
	public function acquire( string $resource ): ?OperationLockHandle {
		global $wpdb;

		$name            = $this->lock_name( $resource );
		$previous_errors = $wpdb->suppress_errors();

		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Advisory locks require a direct connection-scoped query.
			$advisory_result = $wpdb->get_var(
				$wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name )
			);
		} finally {
			$wpdb->suppress_errors( $previous_errors );
		}

		if ( 1 === $advisory_result || '1' === $advisory_result ) {
			return new OperationLockHandle( OperationLockHandle::BACKEND_MYSQL, $name );
		}

		if ( 0 === $advisory_result || '0' === $advisory_result ) {
			return null;
		}

		$engine = $this->detect_database_engine( $wpdb );

		/*
		 * SQLite compatibility layers can rewrite unsupported GET_LOCK() calls
		 * to a truthy SQL expression (for example, the string "1=1"). Treat
		 * that as unsupported and use the options-table fallback.
		 */
		if ( null !== $advisory_result && self::ENGINE_SQLITE !== $engine ) {
			return null;
		}

		if ( null === $engine ) {
			return null;
		}

		$owner = wp_json_encode(
			array(
				'owner'       => wp_generate_uuid4(),
				'acquired_at' => time(),
			)
		);

		if ( ! is_string( $owner ) ) {
			return null;
		}

		/*
		 * wpdb always accepts MySQL-flavoured SQL. SQLite integrations translate
		 * that dialect before sending it to SQLite, so native "INSERT OR IGNORE"
		 * is rejected by their compatibility parser.
		 */
		$insert_sql = "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Atomic insert-if-absent is required; the table name is provided by wpdb.
		$affected_rows = $wpdb->query( $wpdb->prepare( $insert_sql, $name, $owner, 'no' ) );

		if ( 1 !== $affected_rows ) {
			return null;
		}

		return new OperationLockHandle( OperationLockHandle::BACKEND_OPTION, $name, $owner );
	}
	// phpcs:enable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound

	/**
	 * Release a previously acquired lock.
	 *
	 * @param OperationLockHandle $handle Acquired lock handle.
	 */
	public function release( OperationLockHandle $handle ): void {
		global $wpdb;

		if ( OperationLockHandle::BACKEND_MYSQL === $handle->get_backend() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Advisory locks require a direct connection-scoped query.
			$wpdb->get_var(
				$wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $handle->get_name() )
			);

			return;
		}

		if ( OperationLockHandle::BACKEND_OPTION !== $handle->get_backend() ) {
			return;
		}

		$delete_sql = "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Owner-checked deletion is required; the table name is provided by wpdb.
		$wpdb->query( $wpdb->prepare( $delete_sql, $handle->get_name(), $handle->get_owner() ) );
		wp_cache_delete( $handle->get_name(), 'options' );
	}

	/**
	 * Build a lock name within MySQL's 64-character limit.
	 *
	 * @param string $identifier Resource identifier.
	 * @return string
	 */
	private function lock_name( string $identifier ): string {
		return 'leat:' . substr( hash( 'sha256', $identifier ), 0, 56 );
	}

	/**
	 * Detect a database engine with known insert-if-absent syntax.
	 *
	 * @param object $database WordPress database object.
	 * @return string|null
	 */
	private function detect_database_engine( $database ): ?string {
		$class_name = strtolower( get_class( $database ) );

		if (
			false !== strpos( $class_name, 'sqlite' ) ||
			defined( 'SQLITE_DB_DROPIN_VERSION' ) ||
			defined( 'SQLITE_DB_VERSION' )
		) {
			return self::ENGINE_SQLITE;
		}

		if ( property_exists( $database, 'is_mysql' ) && true === $database->is_mysql ) {
			return self::ENGINE_MYSQL;
		}

		$server_info = is_callable( array( $database, 'db_server_info' ) )
			? strtolower( (string) $database->db_server_info() )
			: '';

		if ( false !== strpos( $server_info, 'sqlite' ) ) {
			return self::ENGINE_SQLITE;
		}

		if ( false !== strpos( $server_info, 'mysql' ) || false !== strpos( $server_info, 'mariadb' ) ) {
			return self::ENGINE_MYSQL;
		}

		return null;
	}
}
