<?php
/**
 * Renewable lock interface.
 *
 * @package Leat\Domain\Interfaces
 */

namespace Leat\Domain\Interfaces;

use Leat\Domain\ValueObjects\OperationLockHandle;

/**
 * A lock that expires unless its holder renews it.
 */
interface RenewableLockInterface extends OperationLockInterface {

	/**
	 * Push the lock's expiry out again, only while this holder still owns it.
	 *
	 * @param OperationLockHandle $handle The holder's current handle.
	 * @return OperationLockHandle|null The handle to use from now on; null when the lock was taken over.
	 */
	public function renew( OperationLockHandle $handle ): ?OperationLockHandle;
}
