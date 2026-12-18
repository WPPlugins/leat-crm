<?php
/**
 * Per-Order lock.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\Interfaces\RenewableLockInterface;
use Leat\Domain\ValueObjects\OperationLockHandle;

/**
 * Runs work for one Order while no other request runs work for it.
 *
 * One resource per Order ("order:<id>"), so different Orders never wait for each
 * other. A caller that finds the Order busy gets false back and decides how to
 * retry; nothing waits. The lock is released on every exit, exceptions included,
 * and only by the request that took it.
 *
 * Not re-entrant, on purpose: work for an Order that starts inside work for the
 * same Order (a hook fired during it) gets false, like any other busy caller.
 * The outer work holds its own in-memory order and saves it later, so nested
 * work reading and saving a fresh copy in between would be overwritten or would
 * overwrite it. The nested caller retries once the outer work is done.
 *
 * Work that runs long calls renew() before each call to Leat and before saving
 * what came of one: that keeps the lease alive and stops the work when the
 * lease expired and another request took the Order over.
 */
class OrderLock {

	/**
	 * The underlying cross-request lock.
	 *
	 * @var OperationLockInterface
	 */
	private $lock;

	/**
	 * Locks this request holds: Order ID => current handle.
	 *
	 * @var array<int, OperationLockHandle>
	 */
	private $held = array();

	/**
	 * Orders whose lease this request lost while its work still runs.
	 *
	 * @var array<int, bool>
	 */
	private $lost = array();

	/**
	 * Constructor.
	 *
	 * @param OperationLockInterface $lock The cross-request lock, such as ExpiringOptionLock.
	 */
	public function __construct( OperationLockInterface $lock ) {
		$this->lock = $lock;
	}

	/**
	 * The lock resource for an Order.
	 *
	 * @param int $order_id The Order ID.
	 * @return string
	 */
	public static function resource_for( int $order_id ): string {
		return 'order:' . $order_id;
	}

	/**
	 * Run work while holding the Order's lock.
	 *
	 * @param int      $order_id The Order ID.
	 * @param callable $work     The work; its return value is ignored.
	 * @return bool True when the work ran; false when the Order is busy, in another request or in this one.
	 * @throws \Throwable Whatever the work throws, after the lock is released.
	 */
	public function run( int $order_id, callable $work ): bool {
		if ( isset( $this->held[ $order_id ] ) || isset( $this->lost[ $order_id ] ) ) {
			return false;
		}

		$handle = $this->lock->acquire( self::resource_for( $order_id ) );

		if ( null === $handle ) {
			return false;
		}

		$this->held[ $order_id ] = $handle;

		try {
			$work();
		} finally {
			// The latest handle: a renewal changed the stored value.
			$current = $this->held[ $order_id ] ?? null;
			unset( $this->held[ $order_id ], $this->lost[ $order_id ] );

			if ( null !== $current ) {
				$this->lock->release( $current );
			}
		}

		return true;
	}

	/**
	 * Whether this request holds the Order's lock.
	 *
	 * @param int $order_id The Order ID.
	 * @return bool
	 */
	public function is_held( int $order_id ): bool {
		return isset( $this->held[ $order_id ] );
	}

	/**
	 * Renew the Order's lease, and say whether this request still holds the Order.
	 *
	 * @param int $order_id The Order ID.
	 * @return bool False when this request does not hold it, or its lease was taken over.
	 */
	public function renew( int $order_id ): bool {
		if ( ! isset( $this->held[ $order_id ] ) ) {
			return false;
		}

		if ( ! $this->lock instanceof RenewableLockInterface ) {
			// A lock without expiry is held until released.
			return true;
		}

		$renewed = $this->lock->renew( $this->held[ $order_id ] );

		if ( null === $renewed ) {
			// Taken over: nothing of ours is left to release, and the work must not go on.
			unset( $this->held[ $order_id ] );
			$this->lost[ $order_id ] = true;

			return false;
		}

		$this->held[ $order_id ] = $renewed;

		return true;
	}

	/**
	 * Stop locked work for the Order when this request no longer holds it.
	 *
	 * Does nothing for an Order this request does not run locked work for.
	 *
	 * @param int $order_id The Order ID.
	 * @return void
	 * @throws OrderLockLost When the lease was taken over.
	 */
	public function assert_held( int $order_id ): void {
		if ( isset( $this->lost[ $order_id ] ) || ( isset( $this->held[ $order_id ] ) && ! $this->renew( $order_id ) ) ) {
			throw new OrderLockLost( $order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- An integer, for logs only.
		}
	}
}
