<?php
/**
 * Leat maintenance mode exception.
 *
 * @package Leat
 */

namespace Leat\Api;

/**
 * Raised for HTTP 503 responses.
 */
class MaintenanceModeException extends ApiException {

	/**
	 * Create a maintenance-mode exception.
	 */
	public function __construct() {
		parent::__construct( 'Leat system is in maintenance mode.', 503, 503 );
	}
}
