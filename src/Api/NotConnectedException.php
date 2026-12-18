<?php
/**
 * Leat not-connected exception.
 *
 * @package Leat
 */

namespace Leat\Api;

/**
 * Raised instead of sending a request when the site has no Leat API key.
 *
 * Nothing was sent, so Leat changed nothing: callers treat it like a refusal Leat
 * answered (a missing or wrong key used to get a 401), never as an unknown outcome.
 */
class NotConnectedException extends ApiException {

	/**
	 * Create a not-connected exception.
	 */
	public function __construct() {
		parent::__construct( 'This site has no Leat API key, so the request was not sent.' );
	}

	/**
	 * The request changed nothing in Leat.
	 *
	 * @return bool
	 */
	public function was_rejected(): bool {
		return true;
	}

	/**
	 * The request was never sent.
	 *
	 * @return bool
	 */
	public function never_reached_leat(): bool {
		return true;
	}
}
