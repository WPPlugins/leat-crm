<?php
/**
 * Expiring options-table lock.
 *
 * @package Leat\Infrastructure\Lock
 */

namespace Leat\Infrastructure\Lock;

use Leat\Domain\Interfaces\RenewableLockInterface;
use Leat\Domain\ValueObjects\OperationLockHandle;

/**
 * A cross-request lock stored as one row of the options table, with an expiry.
 *
 * Taking it is one atomic insert-if-absent on the unique option_name. A row whose
 * expiry has passed is stale (its holder crashed or ran far too long) and is taken
 * over with a compare-and-swap UPDATE on the exact value that was read, so of two
 * requests that both find it stale only one wins. Release deletes the row only
 * while it still holds this holder's value, so a lock taken over after expiry is
 * never released by the old holder. A holder doing long work renews the lock
 * (the same compare-and-swap, on its own value), which also tells it whether it
 * still owns the lock.
 *
 * Unlike MySQL's GET_LOCK, it does not depend on the database connection: wpdb
 * reconnects silently after "MySQL server has gone away", which drops a GET_LOCK
 * without telling anyone, and Playground's SQLite answers GET_LOCK with junk. The
 * same INSERT IGNORE, UPDATE and DELETE work, with exact affected-row counts, on
 * MySQL, MariaDB and the WordPress SQLite integration (checked on Playground).
 */
final class ExpiringOptionLock implements RenewableLockInterface {

	/**
	 * Seconds a lock lives when its holder never releases it.
	 */
	public const DEFAULT_TTL = 600;

	/**
	 * Option name prefix.
	 */
	public const PREFIX = 'leat_lock_';

	/**
	 * Seconds a lock lives when not released.
	 *
	 * @var int
	 */
	private $ttl;

	/**
	 * Constructor.
	 *
	 * @param int $ttl Seconds a lock lives when its holder never releases it.
	 */
	public function __construct( int $ttl = self::DEFAULT_TTL ) {
		$this->ttl = max( 1, $ttl );
	}

	// phpcs:disable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- The approved public API requires $resource.
	/**
	 * Acquire an exclusive lock for a resource.
	 *
	 * @param string $resource Resource identifier.
	 * @return OperationLockHandle|null Acquired handle, or null when another holder has it (or the database can't tell).
	 */
	public function acquire( string $resource ): ?OperationLockHandle {
		global $wpdb;

		if ( ! is_object( $wpdb ) ) {
			return null;
		}

		$name  = self::option_name( $resource );
		$value = $this->new_value();

		if ( null === $value ) {
			return null;
		}

		$insert_sql = "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s)";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Atomic insert-if-absent is the lock; the table name is provided by wpdb.
		if ( 1 === $wpdb->query( $wpdb->prepare( $insert_sql, $name, $value, 'no' ) ) ) {
			return new OperationLockHandle( OperationLockHandle::BACKEND_LEASE, $name, $value );
		}

		$select_sql = "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The row must be read past the options cache; the table name is provided by wpdb.
		$current = $wpdb->get_var( $wpdb->prepare( $select_sql, $name ) );

		if ( ! is_string( $current ) || ! $this->is_expired( $current ) ) {
			// Held, released just now (the next attempt takes it), or unreadable: not ours.
			return null;
		}

		$update_sql = "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Compare-and-swap on the stale value; the table name is provided by wpdb.
		if ( 1 !== $wpdb->query( $wpdb->prepare( $update_sql, $value, $name, $current ) ) ) {
			// Another request took the stale lock over first.
			return null;
		}

		return new OperationLockHandle( OperationLockHandle::BACKEND_LEASE, $name, $value );
	}
	// phpcs:enable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound

	/**
	 * Push the lock's expiry out again, only while this holder still owns it.
	 *
	 * @param OperationLockHandle $handle The holder's current handle.
	 * @return OperationLockHandle|null The handle to use from now on (release it, not the old one); null when lost.
	 */
	public function renew( OperationLockHandle $handle ): ?OperationLockHandle {
		global $wpdb;

		if ( OperationLockHandle::BACKEND_LEASE !== $handle->get_backend() || '' === $handle->get_owner() || ! is_object( $wpdb ) ) {
			return null;
		}

		$value = $this->new_value();

		if ( null === $value ) {
			return null;
		}

		$update_sql = "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Compare-and-swap on the holder's own value; the table name is provided by wpdb.
		if ( 1 !== $wpdb->query( $wpdb->prepare( $update_sql, $value, $handle->get_name(), $handle->get_owner() ) ) ) {
			return null;
		}

		return new OperationLockHandle( OperationLockHandle::BACKEND_LEASE, $handle->get_name(), $value );
	}

	/**
	 * Release a lock, only while this holder still owns it.
	 *
	 * @param OperationLockHandle $handle Acquired lock handle.
	 */
	public function release( OperationLockHandle $handle ): void {
		global $wpdb;

		if ( OperationLockHandle::BACKEND_LEASE !== $handle->get_backend() || '' === $handle->get_owner() || ! is_object( $wpdb ) ) {
			return;
		}

		$delete_sql = "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Owner-checked deletion; the table name is provided by wpdb.
		$wpdb->query( $wpdb->prepare( $delete_sql, $handle->get_name(), $handle->get_owner() ) );

		if ( function_exists( 'wp_cache_delete' ) ) {
			wp_cache_delete( $handle->get_name(), 'options' );
		}
	}

	/**
	 * The option name for a resource: readable when it can be, hashed otherwise.
	 *
	 * @param string $resource Resource identifier, such as "order:123".
	 * @return string At most 64 characters.
	 */
	public static function option_name( string $resource ): string { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- Matches the interface.
		$readable = str_replace( ':', '_', $resource );

		if ( 1 === preg_match( '/^[a-z0-9_]{1,40}$/', $readable ) && false === strpos( $resource, '_' ) ) {
			return self::PREFIX . $readable;
		}

		return self::PREFIX . substr( hash( 'sha256', $resource ), 0, 40 );
	}

	/**
	 * A fresh value for this holder: a unique owner and when the lock expires.
	 *
	 * @return string|null
	 */
	private function new_value(): ?string {
		$owner = function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : bin2hex( random_bytes( 16 ) );

		$value = wp_json_encode(
			array(
				'owner'      => $owner,
				'expires_at' => time() + $this->ttl,
			)
		);

		return is_string( $value ) ? $value : null;
	}

	/**
	 * Whether a stored lock value is past its expiry.
	 *
	 * A value this class did not write has no expiry it can trust; it counts as
	 * expired so a stray row can't block the resource forever.
	 *
	 * @param string $value The stored option value.
	 * @return bool
	 */
	private function is_expired( string $value ): bool {
		$decoded = json_decode( $value, true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['expires_at'] ) || ! is_numeric( $decoded['expires_at'] ) ) {
			return true;
		}

		return (int) $decoded['expires_at'] <= time();
	}
}
