<?php
/**
 * A refund that changed no loyalty points, and why.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * The confirmed result of a refund for which no points had to be taken back.
 *
 * Returned instead of a Leat order return when there was nothing to return:
 * the order's points were never awarded, the refunded items' points were
 * already taken back, an earlier return whose answer was lost turned out to
 * have gone through, or the refunded items were never sent to Leat because
 * they do not earn points. Nothing changed in Leat, so it is not an error and
 * must not be retried. The one exception is NOT_READ: the catch-up after the
 * award could not read Leat's order, so it sent nothing and is tried again.
 */
final class OrderReturnNoOp {

	/**
	 * No points were awarded for the order (yet).
	 */
	public const NOT_AWARDED = 'not_awarded';

	/**
	 * The points for the refunded items were already taken back.
	 */
	public const ALREADY_RETURNED = 'already_returned';

	/**
	 * An earlier return whose answer was lost went through: Leat's line quantities show it.
	 */
	public const RETURNED_EARLIER = 'returned_earlier';

	/**
	 * The refunded items were left out of the Loyalty Order: they do not earn points.
	 */
	public const NOT_SENT = 'not_sent';

	/**
	 * Leat's Loyalty Order could not be read, so nothing was sent. Unlike the others, this is tried again.
	 */
	public const NOT_READ = 'not_read';

	/**
	 * One of the class constants.
	 *
	 * @var string
	 */
	private $reason;

	/**
	 * Create a no-op.
	 *
	 * @param string $reason One of the class constants.
	 */
	private function __construct( string $reason ) {
		$this->reason = $reason;
	}

	/**
	 * No points were awarded for the order (yet), so there were none to take back.
	 *
	 * @return self
	 */
	public static function not_awarded(): self {
		return new self( self::NOT_AWARDED );
	}

	/**
	 * The points for the refunded items were already taken back.
	 *
	 * @return self
	 */
	public static function already_returned(): self {
		return new self( self::ALREADY_RETURNED );
	}

	/**
	 * An earlier return whose answer was lost went through, as Leat's line quantities show.
	 *
	 * @return self
	 */
	public static function returned_earlier(): self {
		return new self( self::RETURNED_EARLIER );
	}

	/**
	 * The refunded items were never sent to Leat (loyalty exclusions), so they earned no points.
	 *
	 * @return self
	 */
	public static function not_sent(): self {
		return new self( self::NOT_SENT );
	}

	/**
	 * Leat's Loyalty Order could not be read, so the catch-up sent nothing; it is tried again.
	 *
	 * @return self
	 */
	public static function not_read(): self {
		return new self( self::NOT_READ );
	}

	/**
	 * Whether Leat's Loyalty Order could not be read, so nothing was sent.
	 *
	 * @return bool
	 */
	public function is_not_read(): bool {
		return self::NOT_READ === $this->reason;
	}

	/**
	 * Whether the refunded items were never sent to Leat.
	 *
	 * @return bool
	 */
	public function is_not_sent(): bool {
		return self::NOT_SENT === $this->reason;
	}

	/**
	 * Why nothing was returned, one of the class constants.
	 *
	 * @return string
	 */
	public function get_reason(): string {
		return $this->reason;
	}

	/**
	 * Whether the order's points were never awarded.
	 *
	 * @return bool
	 */
	public function is_not_awarded(): bool {
		return self::NOT_AWARDED === $this->reason;
	}

	/**
	 * Whether an earlier, unconfirmed return turned out to have gone through.
	 *
	 * @return bool
	 */
	public function is_returned_earlier(): bool {
		return self::RETURNED_EARLIER === $this->reason;
	}

	/**
	 * Whether Leat no longer counts the items, so there was nothing left to return.
	 *
	 * @return bool
	 */
	public function is_already_returned(): bool {
		return self::ALREADY_RETURNED === $this->reason;
	}
}
