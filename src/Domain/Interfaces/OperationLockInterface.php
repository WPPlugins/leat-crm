<?php
/**
 * Shared operation lock interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\OperationLockHandle;

/**
 * Coordinates exclusive operations across requests.
 */
interface OperationLockInterface {

	// phpcs:disable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- The approved public API requires $resource.
	/**
	 * Acquire an exclusive lock for a resource.
	 *
	 * @param string $resource Resource identifier.
	 * @return OperationLockHandle|null Acquired handle, or null when unavailable.
	 */
	public function acquire( string $resource ): ?OperationLockHandle;
	// phpcs:enable Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound

	/**
	 * Release a previously acquired lock.
	 *
	 * @param OperationLockHandle $handle Acquired lock handle.
	 */
	public function release( OperationLockHandle $handle ): void;
}
