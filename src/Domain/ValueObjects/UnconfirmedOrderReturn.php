<?php
/**
 * An order return that may or may not have happened in Leat.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * An order return whose outcome is not known yet.
 *
 * Leat's answer to a return was lost (a timeout, a 5xx, an unreadable 2xx), so
 * the points may or may not have been taken back. Leat accepts the same return
 * twice and takes the points twice, so the return must never be sent again
 * until Leat's line quantities show it did not land
 * (docs/order-synchronization-safety-decision.md, "Ambiguous mutations fail
 * closed"). The reason says whether the plugin can still settle it by itself.
 */
final class UnconfirmedOrderReturn {

	/**
	 * Leat's answer was lost; it can be checked against Leat's line quantities later.
	 */
	public const ANSWER_LOST = 'answer_lost';

	/**
	 * Leat shows the return did not land, but it was sent too recently to rule out that
	 * Leat is still working on it.
	 */
	public const TOO_SOON = 'too_soon';

	/**
	 * The Loyalty Order could not be read, so the return could not be checked.
	 */
	public const READ_FAILED = 'read_failed';

	/**
	 * Leat's line quantities match neither outcome, so the return cannot be checked.
	 */
	public const MISMATCH = 'mismatch';

	/**
	 * The Loyalty Order could not be read before the return was sent, so there is
	 * nothing to check Leat's quantities against.
	 */
	public const NO_BASELINE = 'no_baseline';

	/**
	 * The return was sent the most times allowed without a readable answer.
	 */
	public const GAVE_UP = 'gave_up';

	/**
	 * One of the class constants.
	 *
	 * @var string
	 */
	private $reason;

	/**
	 * Technical detail for the order note, such as the transport error.
	 *
	 * @var string
	 */
	private $detail;

	/**
	 * Create an unconfirmed return.
	 *
	 * @param string $reason One of the class constants.
	 * @param string $detail Technical detail.
	 */
	public function __construct( string $reason, string $detail = '' ) {
		$this->reason = $reason;
		$this->detail = $detail;
	}

	/**
	 * Why the return is not confirmed, one of the class constants.
	 *
	 * @return string
	 */
	public function get_reason(): string {
		return $this->reason;
	}

	/**
	 * Technical detail, such as the transport error; may be empty.
	 *
	 * @return string
	 */
	public function get_detail(): string {
		return $this->detail;
	}

	/**
	 * Whether a later automatic check can still settle it.
	 *
	 * The other reasons need a person: the plugin cannot tell from Leat's numbers
	 * whether the points were taken back.
	 *
	 * @return bool
	 */
	public function can_be_checked_later(): bool {
		return in_array( $this->reason, array( self::ANSWER_LOST, self::TOO_SOON, self::READ_FAILED ), true );
	}
}
