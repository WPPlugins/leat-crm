<?php
/**
 * Outcome of one mutating Leat loyalty request.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * The classified result of a request that changes a contact's credits.
 *
 * A request is either confirmed (Leat answered with the change), definitely
 * rejected (Leat answered with a refusal, so nothing changed and a later
 * attempt is safe) or ambiguous (the answer was lost or unreadable, so the
 * change may have happened). Callers must not retry an ambiguous request
 * automatically: retrying a credit reception that already landed would give
 * the customer the credits twice.
 */
final class LoyaltyMutationOutcome {

	public const CONFIRMED = 'confirmed';
	public const REJECTED  = 'rejected';
	public const AMBIGUOUS = 'ambiguous';

	/**
	 * One of the class constants.
	 *
	 * @var string
	 */
	private $status;

	/**
	 * Error message for rejected and ambiguous outcomes.
	 *
	 * @var string
	 */
	private $message;

	/**
	 * Whether a rejected request failed for a passing reason (Leat was unreachable), so an automatic retry fits.
	 *
	 * @var bool
	 */
	private $retry_later = false;

	/**
	 * Raw response payload for confirmed outcomes.
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * Create an outcome.
	 *
	 * @param string               $status  One of the class constants.
	 * @param string               $message Error message.
	 * @param array<string, mixed> $data    Response payload.
	 */
	private function __construct( string $status, string $message, array $data ) {
		$this->status  = $status;
		$this->message = $message;
		$this->data    = $data;
	}

	/**
	 * Leat answered with the change.
	 *
	 * @param array<string, mixed> $data The response payload.
	 * @return self
	 */
	public static function confirmed( array $data = array() ): self {
		return new self( self::CONFIRMED, '', $data );
	}

	/**
	 * Leat refused the request, or provably never received it, so nothing changed.
	 *
	 * @param string $message     Why Leat refused, or why the request never reached it.
	 * @param bool   $retry_later Whether the reason passes (Leat unreachable), so an automatic retry fits.
	 * @return self
	 */
	public static function rejected( string $message, bool $retry_later = false ): self {
		$outcome              = new self( self::REJECTED, $message, array() );
		$outcome->retry_later = $retry_later;

		return $outcome;
	}

	/**
	 * Whether a rejected request failed for a passing reason, so it may be retried automatically.
	 *
	 * @return bool
	 */
	public function should_retry_later(): bool {
		return $this->retry_later;
	}

	/**
	 * The change may or may not have happened.
	 *
	 * @param string $message What went wrong.
	 * @return self
	 */
	public static function ambiguous( string $message ): self {
		return new self( self::AMBIGUOUS, $message, array() );
	}

	/**
	 * The outcome status, one of the class constants.
	 *
	 * @return string
	 */
	public function get_status(): string {
		return $this->status;
	}

	/**
	 * Whether Leat confirmed the change.
	 *
	 * @return bool
	 */
	public function is_confirmed(): bool {
		return self::CONFIRMED === $this->status;
	}

	/**
	 * Whether Leat refused the request.
	 *
	 * @return bool
	 */
	public function is_rejected(): bool {
		return self::REJECTED === $this->status;
	}

	/**
	 * Whether the change may have happened without a readable answer.
	 *
	 * @return bool
	 */
	public function is_ambiguous(): bool {
		return self::AMBIGUOUS === $this->status;
	}

	/**
	 * The error message; empty for confirmed outcomes.
	 *
	 * @return string
	 */
	public function get_message(): string {
		return $this->message;
	}

	/**
	 * The response payload of a confirmed outcome.
	 *
	 * @return array<string, mixed>
	 */
	public function get_data(): array {
		return $this->data;
	}
}
