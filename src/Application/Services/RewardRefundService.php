<?php
/**
 * Refunds a reward redemption from the customer's page.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\Interfaces\RenewableLockInterface;
use Leat\Domain\Interfaces\RewardCouponRepositoryInterface;
use Leat\Api\Client;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Domain\ValueObjects\OperationLockHandle;
use Leat\Logger;

/**
 * Gives a customer back the points they spent on a reward they never used.
 *
 * A reward redemption is a Leat reward reception that paid out as a
 * WooCommerce coupon. Staff can refund it only while that coupon was never
 * used: a coupon used in an order is returned through that order's refund
 * ({@see RewardPointsReturnService}), so offering it here too could return
 * the points twice.
 *
 * A refund, under a lock on the reward reception:
 *
 * 1. reads the coupon again and stops when it is refunded, unconfirmed or used;
 * 2. reserves the coupon's one use the way a checkout does. A checkout that
 *    validated the coupon a moment earlier then fails at its own reservation,
 *    and a checkout that reserved it first makes this step fail;
 * 3. checks again that no order lists the coupon;
 * 4. gives the coupon an expiry date in the past, and stops when that does
 *    not read back;
 * 5. saves a pending checkpoint on the coupon, and stops when that does not
 *    read back;
 * 6. asks Leat to reverse the reward reception.
 *
 * After a confirmed refund the hold stays until it lapses, so a checkout that
 * validated the coupon just before step 4 still fails at its own hold.
 *
 * When Leat's answer is lost the checkpoint stays pending and the coupon
 * stays disabled, and a new refund is refused. Staff then use Check again
 * ({@see check_again()}), which sends the same reversal once more under the
 * same lock: Leat refuses a second reversal of one reception (80210), which
 * the repository reports as confirmed, so this can never return the points
 * twice. Anything else leaves the refund pending.
 *
 * @phpstan-import-type RewardCoupon from RewardCouponRepositoryInterface
 * @phpstan-import-type RewardCouponUse from RewardCouponRepositoryInterface
 */
class RewardRefundService {

	/**
	 * Refunded now.
	 */
	public const REFUNDED = 'refunded';

	/**
	 * Was refunded here before; nothing was sent.
	 */
	public const ALREADY_REFUNDED = 'already_refunded';

	/**
	 * No reward coupon of this customer has this reception.
	 */
	public const NOT_FOUND = 'not_found';

	/**
	 * Another refund of this reward is running.
	 */
	public const BUSY = 'busy';

	/**
	 * The coupon was used (or is listed on an order).
	 */
	public const USED = 'used';

	/**
	 * The coupon's use could not be reserved: a checkout holds it, or it has no usage limit.
	 */
	public const IN_USE = 'in_use';

	/**
	 * The coupon could not be disabled or the checkpoint saved; Leat was not called.
	 */
	public const DISABLE_FAILED = 'disable_failed';

	/**
	 * Leat refused the reversal; the coupon was put back.
	 */
	public const REJECTED = 'rejected';

	/**
	 * Leat's answer was lost; the refund may or may not have happened.
	 */
	public const UNCONFIRMED = 'unconfirmed';

	/**
	 * An earlier refund was never confirmed; nothing was sent.
	 */
	public const EARLIER_UNCONFIRMED = 'earlier_unconfirmed';

	/**
	 * Something unexpected went wrong before Leat was called.
	 */
	public const ERROR = 'error';

	/**
	 * Check again found no refund waiting for confirmation.
	 */
	public const NOT_PENDING = 'not_pending';

	/**
	 * Row state: can be refunded.
	 */
	public const STATE_AVAILABLE = 'available';

	/**
	 * Checkpoint state: sent to Leat, answer not (yet) confirmed.
	 */
	public const STATE_PENDING = 'pending';

	/**
	 * Row state: an earlier refund was never confirmed.
	 */
	public const STATE_UNCONFIRMED = 'unconfirmed';

	/**
	 * User meta that keeps one audit row per refunded reward.
	 */
	public const AUDIT_META = '_leat_reward_refunds';

	/**
	 * Lock resource prefix.
	 */
	private const LOCK_PREFIX = 'reward_refund:';

	/**
	 * Reward coupons.
	 *
	 * @var RewardCouponRepositoryInterface
	 */
	private $coupons;

	/**
	 * Leat rewards.
	 *
	 * @var LeatRewardRepositoryInterface
	 */
	private $rewards;

	/**
	 * Cross-request lock.
	 *
	 * @var OperationLockInterface
	 */
	private $lock;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param RewardCouponRepositoryInterface $coupons Reward coupons.
	 * @param LeatRewardRepositoryInterface   $rewards Leat rewards.
	 * @param OperationLockInterface          $lock    Cross-request lock, such as ExpiringOptionLock.
	 * @param Logger                          $logger  Logger.
	 */
	public function __construct(
		RewardCouponRepositoryInterface $coupons,
		LeatRewardRepositoryInterface $rewards,
		OperationLockInterface $lock,
		Logger $logger
	) {
		$this->coupons = $coupons;
		$this->rewards = $rewards;
		$this->lock    = $lock;
		$this->logger  = $logger;
	}

	/**
	 * The refund state of each of the customer's reward receptions that issued a coupon.
	 *
	 * Receptions without a coupon of this customer (gift card rewards, rewards
	 * redeemed elsewhere, deleted coupons) are left out: they cannot be refunded here.
	 *
	 * @param int      $user_id         The customer.
	 * @param string[] $reception_uuids Reward reception UUIDs.
	 * @return array<string, array<string, mixed>> Reception UUID => state.
	 */
	public function statuses( int $user_id, array $reception_uuids ): array {
		$statuses = array();

		foreach ( $this->coupons->find_by_receptions( $reception_uuids ) as $uuid => $coupon ) {
			if ( $coupon['user_id'] !== $user_id || $user_id <= 0 ) {
				continue;
			}

			$statuses[ (string) $uuid ] = $this->status_of( $coupon );
		}

		return $statuses;
	}

	/**
	 * Refund one reward redemption.
	 *
	 * @param int    $user_id        The customer the reward belongs to.
	 * @param string $reception_uuid The reward reception UUID.
	 * @param int    $actor_id       The staff member refunding it.
	 * @return array<string, mixed> `result` (a class constant), `credits`, and `use`/`message` where they apply.
	 */
	public function refund( int $user_id, string $reception_uuid, int $actor_id ): array {
		$coupon = $this->coupons->find_by_reception( $reception_uuid );

		if ( null === $coupon || $user_id <= 0 || $coupon['user_id'] !== $user_id ) {
			return array( 'result' => self::NOT_FOUND );
		}

		$handle = $this->lock->acquire( self::LOCK_PREFIX . $reception_uuid );

		if ( null === $handle ) {
			return $this->result( self::BUSY, $coupon );
		}

		try {
			return $this->refund_locked( $user_id, $reception_uuid, $actor_id, $handle );
		} finally {
			$this->lock->release( $handle );
		}
	}

	/**
	 * Ask Leat again about a refund whose answer was lost.
	 *
	 * Only while the checkpoint is pending: the same reversal is sent again. A
	 * reversal Leat already booked is refused with 80210, which counts as
	 * confirmed, so the points are returned once whatever the first call did.
	 *
	 * @param int    $user_id        The customer the reward belongs to.
	 * @param string $reception_uuid The reward reception UUID.
	 * @param int    $actor_id       The staff member checking.
	 * @return array<string, mixed> `result` (a class constant), `credits`, and `message` where it applies.
	 */
	public function check_again( int $user_id, string $reception_uuid, int $actor_id ): array {
		$coupon = $this->coupons->find_by_reception( $reception_uuid );

		if ( null === $coupon || $user_id <= 0 || $coupon['user_id'] !== $user_id ) {
			return array( 'result' => self::NOT_FOUND );
		}

		$handle = $this->lock->acquire( self::LOCK_PREFIX . $reception_uuid );

		if ( null === $handle ) {
			return $this->result( self::BUSY, $coupon );
		}

		try {
			return $this->check_again_locked( $user_id, $reception_uuid, $actor_id, $handle );
		} finally {
			$this->lock->release( $handle );
		}
	}

	/**
	 * Check again while holding the reception's lock.
	 *
	 * @param int                 $user_id        The customer.
	 * @param string              $reception_uuid The reward reception UUID.
	 * @param int                 $actor_id       The staff member.
	 * @param OperationLockHandle $handle         The lock handle; renewed in place.
	 * @return array<string, mixed>
	 */
	private function check_again_locked( int $user_id, string $reception_uuid, int $actor_id, OperationLockHandle &$handle ): array {
		$coupon = $this->coupons->find_by_reception( $reception_uuid );

		if ( null === $coupon || $coupon['user_id'] !== $user_id ) {
			return array( 'result' => self::NOT_FOUND );
		}

		$checkpoint = is_array( $coupon['refund'] ) ? $coupon['refund'] : array();
		$state      = (string) ( $checkpoint['state'] ?? '' );

		if ( self::REFUNDED === $state ) {
			return $this->result( self::ALREADY_REFUNDED, $coupon );
		}

		if ( self::STATE_PENDING !== $state ) {
			return $this->result( self::NOT_PENDING, $coupon );
		}

		if ( ! $this->renew( $handle ) ) {
			return $this->result( self::BUSY, $coupon );
		}

		$outcome = $this->reverse( $reception_uuid );

		if ( $outcome->is_confirmed() ) {
			return $this->record_refunded( $user_id, $reception_uuid, $actor_id, $coupon, $checkpoint, $outcome );
		}

		// Refused or lost again: the refund stays pending and the coupon stays disabled.
		$this->logger->warning( 'Checked a pending reward refund again; Leat still did not confirm it.', array_merge( $this->context( $reception_uuid, $coupon ), array( 'error' => $outcome->get_message() ) ) );
		return $this->result( self::UNCONFIRMED, $coupon, array( 'message' => $outcome->get_message() ) );
	}

	/**
	 * Refund while holding the reception's lock.
	 *
	 * @param int                 $user_id        The customer.
	 * @param string              $reception_uuid The reward reception UUID.
	 * @param int                 $actor_id       The staff member.
	 * @param OperationLockHandle $handle         The lock handle; renewed in place.
	 * @return array<string, mixed>
	 */
	private function refund_locked( int $user_id, string $reception_uuid, int $actor_id, OperationLockHandle &$handle ): array {
		// Read again under the lock: another refund may have finished in between.
		$coupon = $this->coupons->find_by_reception( $reception_uuid );

		if ( null === $coupon || $coupon['user_id'] !== $user_id ) {
			return array( 'result' => self::NOT_FOUND );
		}

		$state = is_array( $coupon['refund'] ) ? (string) ( $coupon['refund']['state'] ?? '' ) : '';

		if ( self::REFUNDED === $state ) {
			return $this->result( self::ALREADY_REFUNDED, $coupon );
		}

		if ( '' !== $state ) {
			return $this->result( self::EARLIER_UNCONFIRMED, $coupon );
		}

		$use = $this->coupons->find_use( $coupon['id'], $coupon['code'] );

		if ( null !== $use ) {
			return $this->result( self::USED, $coupon, array( 'use' => $use ) );
		}

		$hold_key   = '';
		$disabled   = false;
		$checkpoint = array();

		try {
			$hold_key = (string) $this->coupons->hold( $coupon['id'] );

			if ( '' === $hold_key ) {
				return $this->result( self::IN_USE, $coupon );
			}

			// An order created before the hold that listed the coupon without reserving it.
			$use = $this->coupons->find_use( $coupon['id'], $coupon['code'], $hold_key );

			if ( null !== $use ) {
				$this->roll_back( $coupon, $hold_key, false );
				return $this->result( self::USED, $coupon, array( 'use' => $use ) );
			}

			$disabled = true;

			if ( ! $this->coupons->disable( $coupon['id'] ) ) {
				$this->roll_back( $coupon, $hold_key, true );
				$this->logger->error( 'Reward refund stopped: the coupon could not be disabled, so Leat was not asked to return the points.', $this->context( $reception_uuid, $coupon ) );
				return $this->result( self::DISABLE_FAILED, $coupon );
			}

			$checkpoint = array(
				'state'      => self::STATE_PENDING,
				'credits'    => $coupon['credits'],
				'expires_at' => $coupon['expires_at'],
				'started_at' => time(),
				'by'         => $actor_id,
			);

			if ( ! $this->coupons->save_refund_state( $coupon['id'], $checkpoint ) ) {
				$this->coupons->clear_refund_state( $coupon['id'] );
				$this->roll_back( $coupon, $hold_key, true );
				$this->logger->error( 'Reward refund stopped: the checkpoint could not be saved, so Leat was not asked to return the points.', $this->context( $reception_uuid, $coupon ) );
				return $this->result( self::DISABLE_FAILED, $coupon );
			}
		} catch ( \Throwable $e ) {
			// Nothing was sent to Leat yet.
			$this->coupons->clear_refund_state( $coupon['id'] );
			$this->roll_back( $coupon, $hold_key, $disabled );
			$this->logger->error( 'Reward refund stopped before Leat was called: ' . $e->getMessage(), $this->context( $reception_uuid, $coupon ) );
			return $this->result( self::ERROR, $coupon );
		}

		if ( ! $this->renew( $handle ) ) {
			// The lease ran out before Leat was called; a newer attempt stops at the hold.
			$this->coupons->clear_refund_state( $coupon['id'] );
			$this->roll_back( $coupon, $hold_key, true );
			return $this->result( self::BUSY, $coupon );
		}

		$outcome = $this->reverse( $reception_uuid );

		if ( $outcome->is_confirmed() ) {
			return $this->record_refunded( $user_id, $reception_uuid, $actor_id, $coupon, $checkpoint, $outcome );
		}

		if ( $outcome->is_rejected() ) {
			// Leat changed nothing: put the coupon back so the customer can still use it.
			$this->coupons->clear_refund_state( $coupon['id'] );
			$this->roll_back( $coupon, $hold_key, true );
			$this->logger->warning( 'Leat refused to reverse a reward reception; its coupon was restored.', array_merge( $this->context( $reception_uuid, $coupon ), array( 'error' => $outcome->get_message() ) ) );
			return $this->result( self::REJECTED, $coupon, array( 'message' => $outcome->get_message() ) );
		}

		// Ambiguous: the pending checkpoint and the disabled coupon stay until Check again confirms it.
		$coupon['refund'] = $checkpoint;
		$this->logger->error( 'Could not confirm whether Leat reversed a reward reception; staff can check again from the customer page.', array_merge( $this->context( $reception_uuid, $coupon ), array( 'error' => $outcome->get_message() ) ) );
		return $this->result( self::UNCONFIRMED, $coupon, array( 'message' => $outcome->get_message() ) );
	}

	/**
	 * Ask Leat to reverse the reception, with time for the longer reversal timeout.
	 *
	 * @param string $reception_uuid The reward reception UUID.
	 * @return LoyaltyMutationOutcome
	 */
	private function reverse( string $reception_uuid ): LoyaltyMutationOutcome {
		if ( function_exists( 'wc_set_time_limit' ) ) {
			wc_set_time_limit( Client::RETURN_PATH_MAX_TIMEOUT + 30 );
		}

		return $this->rewards->reverse_reward_reception_with_outcome( $reception_uuid, Client::RETURN_PATH_MAX_TIMEOUT );
	}

	/**
	 * Record a confirmed reversal: the refund state, the audit row and the log.
	 *
	 * @param int                    $user_id        The customer.
	 * @param string                 $reception_uuid The reward reception UUID.
	 * @param int                    $actor_id       The staff member.
	 * @param array                  $coupon         The coupon.
	 * @param array<string, mixed>   $checkpoint     The pending checkpoint.
	 * @param LoyaltyMutationOutcome $outcome        Leat's confirmed answer.
	 * @phpstan-param RewardCoupon $coupon
	 * @return array<string, mixed>
	 */
	private function record_refunded( int $user_id, string $reception_uuid, int $actor_id, array $coupon, array $checkpoint, LoyaltyMutationOutcome $outcome ): array {
		$already = ! empty( $outcome->get_data()['already_reversed'] );

		$refunded = array_merge(
			$checkpoint,
			array(
				'state'            => self::REFUNDED,
				'refunded_at'      => time(),
				'already_reversed' => $already,
			)
		);

		if ( ! $this->coupons->save_refund_state( $coupon['id'], $refunded ) ) {
			// The pending checkpoint stays; Check again confirms it later.
			$this->logger->error( 'Leat returned the reward points, but the refund could not be recorded on the coupon.', $this->context( $reception_uuid, $coupon ) );
		}

		// The coupon stays expired, and any hold is kept until it lapses: a checkout that
		// validated the coupon just before it was disabled still fails at its own hold.

		add_user_meta(
			$user_id,
			self::AUDIT_META,
			array(
				'reward_reception_uuid' => $reception_uuid,
				'coupon'                => $coupon['code'],
				'credits'               => $coupon['credits'],
				'refunded_at'           => $refunded['refunded_at'],
				'by'                    => $actor_id,
				'already_reversed'      => $already,
			)
		);

		$this->logger->info( 'Refunded a reward redemption from the customer page.', array_merge( $this->context( $reception_uuid, $coupon ), array( 'already_reversed' => $already ) ) );

		$coupon['refund'] = $refunded;
		return $this->result( self::REFUNDED, $coupon, array( 'already_reversed' => $already ) );
	}

	/**
	 * The row state for one reward coupon.
	 *
	 * @param array $coupon The coupon.
	 * @phpstan-param RewardCoupon $coupon
	 * @return array<string, mixed>
	 */
	private function status_of( array $coupon ): array {
		$refund = is_array( $coupon['refund'] ) ? $coupon['refund'] : null;
		$state  = null !== $refund ? (string) ( $refund['state'] ?? '' ) : '';
		$base   = array(
			'credits' => $coupon['credits'],
			'coupon'  => $coupon['code'],
		);

		if ( self::REFUNDED === $state ) {
			return array_merge(
				$base,
				array(
					'state'       => self::REFUNDED,
					'refunded_at' => isset( $refund['refunded_at'] ) ? (int) $refund['refunded_at'] : null,
					'refunded_by' => $this->actor_name( (int) ( $refund['by'] ?? 0 ) ),
				)
			);
		}

		if ( '' !== $state ) {
			return array_merge(
				$base,
				array(
					'state'      => self::STATE_UNCONFIRMED,
					'started_at' => isset( $refund['started_at'] ) ? (int) $refund['started_at'] : null,
				)
			);
		}

		$use = $this->coupons->find_use( $coupon['id'], $coupon['code'] );

		if ( null !== $use ) {
			return array_merge(
				$base,
				array(
					'state' => self::USED,
					'use'   => $use,
				)
			);
		}

		return array_merge( $base, array( 'state' => self::STATE_AVAILABLE ) );
	}

	/**
	 * Undo the hold and, when it was disabled, the coupon's expiry.
	 *
	 * @param array  $coupon   The coupon as read before the refund.
	 * @param string $hold_key The hold key, or ''.
	 * @param bool   $disabled Whether disable() may have run.
	 * @phpstan-param RewardCoupon $coupon
	 * @return void
	 */
	private function roll_back( array $coupon, string $hold_key, bool $disabled ): void {
		if ( $disabled && ! $this->coupons->restore( $coupon['id'], $coupon['expires_at'] ) ) {
			$this->logger->error( 'A reward coupon could not be restored after its refund stopped; it stays expired.', array( 'coupon' => $coupon['code'] ) );
		}

		if ( '' !== $hold_key ) {
			$this->coupons->release_hold( $coupon['id'], $hold_key );
		}
	}

	/**
	 * Renew the lock before calling Leat, and say whether this request still holds it.
	 *
	 * @param OperationLockHandle $handle The lock handle; replaced with the renewed one.
	 * @return bool
	 */
	private function renew( OperationLockHandle &$handle ): bool {
		if ( ! $this->lock instanceof RenewableLockInterface ) {
			return true;
		}

		$renewed = $this->lock->renew( $handle );

		if ( null === $renewed ) {
			return false;
		}

		$handle = $renewed;

		return true;
	}

	/**
	 * Build a result.
	 *
	 * @param string               $result The result, a class constant.
	 * @param array                $coupon The coupon.
	 * @param array<string, mixed> $extra  More fields.
	 * @phpstan-param RewardCoupon $coupon
	 * @return array<string, mixed>
	 */
	private function result( string $result, array $coupon, array $extra = array() ): array {
		return array_merge(
			array(
				'result'  => $result,
				'credits' => $coupon['credits'],
				'coupon'  => $coupon['code'],
				'status'  => $this->status_of( $coupon ),
			),
			$extra
		);
	}

	/**
	 * The display name of a staff member, or null.
	 *
	 * @param int $user_id The user ID.
	 * @return string|null
	 */
	private function actor_name( int $user_id ): ?string {
		if ( $user_id <= 0 ) {
			return null;
		}

		$user = get_userdata( $user_id );

		return $user instanceof \WP_User ? (string) $user->display_name : null;
	}

	/**
	 * Log context.
	 *
	 * @param string $reception_uuid The reward reception UUID.
	 * @param array  $coupon         The coupon.
	 * @phpstan-param RewardCoupon $coupon
	 * @return array<string, mixed>
	 */
	private function context( string $reception_uuid, array $coupon ): array {
		return array(
			'reward_reception_uuid' => $reception_uuid,
			'coupon'                => $coupon['code'],
			'credits'               => $coupon['credits'],
			'user_id'               => $coupon['user_id'],
		);
	}
}
