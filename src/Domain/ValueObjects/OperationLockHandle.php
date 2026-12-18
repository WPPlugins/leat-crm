<?php
/**
 * Operation lock handle.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * Identifies an acquired lock and the backend that owns it.
 */
final class OperationLockHandle {

	public const BACKEND_MYSQL  = 'mysql';
	public const BACKEND_OPTION = 'option';

	/**
	 * An expiring options-table row (Infrastructure\Lock\ExpiringOptionLock).
	 */
	public const BACKEND_LEASE = 'lease';

	/**
	 * Lock backend.
	 *
	 * @var string
	 */
	private string $backend;

	/**
	 * Lock name.
	 *
	 * @var string
	 */
	private string $name;

	/**
	 * Backend-specific ownership value.
	 *
	 * @var string
	 */
	private string $owner;

	/**
	 * Constructor.
	 *
	 * @param string $backend Lock backend.
	 * @param string $name    Lock name.
	 * @param string $owner   Backend-specific ownership value.
	 */
	public function __construct( string $backend, string $name, string $owner = '' ) {
		$this->backend = $backend;
		$this->name    = $name;
		$this->owner   = $owner;
	}

	/**
	 * Get the lock backend.
	 *
	 * @return string
	 */
	public function get_backend(): string {
		return $this->backend;
	}

	/**
	 * Get the lock name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return $this->name;
	}

	/**
	 * Get the backend-specific ownership value.
	 *
	 * @return string
	 */
	public function get_owner(): string {
		return $this->owner;
	}
}
