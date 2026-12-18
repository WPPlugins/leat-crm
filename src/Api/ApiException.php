<?php
/**
 * Leat API exception.
 *
 * @package Leat
 */

namespace Leat\Api;

use Throwable;
use WP_Error;

/**
 * Represents transport, HTTP, and Leat application errors.
 */
class ApiException extends \RuntimeException {

	/**
	 * HTTP status code.
	 *
	 * @var int
	 */
	private $status_code;

	/**
	 * Leat application error code.
	 *
	 * @var int
	 */
	private $leat_code;

	/**
	 * Structured field errors.
	 *
	 * @var ErrorBag|null
	 */
	private $error_bag;

	/**
	 * Create an API exception.
	 *
	 * WP_Error cannot be used as Exception::$previous because it is not a
	 * Throwable, so it is retained separately.
	 *
	 * @var WP_Error|null
	 */
	private $transport_error;

	/**
	 * Whether this was built from a decoded non-2xx Leat response.
	 *
	 * @var bool
	 */
	private $decoded_response = false;

	/**
	 * Create an API exception.
	 *
	 * @param string         $message         Error message.
	 * @param int            $leat_code       Leat application error code.
	 * @param int            $status_code     HTTP status code.
	 * @param ErrorBag|null  $error_bag       Structured errors.
	 * @param WP_Error|null  $transport_error WordPress transport error.
	 * @param Throwable|null $previous        Previous thrown transport error.
	 */
	public function __construct(
		string $message,
		int $leat_code = 0,
		int $status_code = 0,
		?ErrorBag $error_bag = null,
		?WP_Error $transport_error = null,
		?Throwable $previous = null
	) {
		$this->status_code     = $status_code;
		$this->leat_code       = $leat_code;
		$this->error_bag       = $error_bag;
		$this->transport_error = $transport_error;

		parent::__construct( $message, $leat_code, $previous );
	}

	/**
	 * Create an exception from a decoded non-2xx Leat response.
	 *
	 * @param int   $status_code HTTP status code.
	 * @param array $response    Decoded response.
	 * @return self
	 */
	public static function from_response( int $status_code, array $response ): self {
		$leat_code = isset( $response['code'] ) && is_numeric( $response['code'] ) ? (int) $response['code'] : 0;
		$message   = isset( $response['message'] ) && is_string( $response['message'] )
			? $response['message']
			: 'Leat API request failed with HTTP status ' . $status_code . '.';
		$error_bag = isset( $response['errors'] ) && is_array( $response['errors'] )
			? new ErrorBag( $response['errors'] )
			: null;

		$exception                   = new self( $message, $leat_code, $status_code, $error_bag );
		$exception->decoded_response = true;

		return $exception;
	}

	/**
	 * Get the HTTP status code.
	 *
	 * @return int
	 */
	public function get_status_code(): int {
		return $this->status_code;
	}

	/**
	 * Whether Leat answered with a decoded 4xx response, so the request was refused and changed nothing.
	 *
	 * A transport failure, a 5xx, an unreadable body and a 408 leave the outcome unknown: Leat may
	 * have acted on the request before the answer was lost.
	 *
	 * @return bool
	 */
	public function was_rejected(): bool {
		return $this->decoded_response
			&& $this->status_code >= 400
			&& $this->status_code < 500
			&& 408 !== $this->status_code;
	}

	/**
	 * The cURL errors raised before an HTTP request is written: the host was not
	 * resolved (5, 6), the connection was refused or failed (7), or the TLS
	 * handshake failed (35) or its certificate was refused (60, 77).
	 */
	private const CURL_ERRORS_BEFORE_SENDING = array( 5, 6, 7, 35, 60, 77 );

	/**
	 * Whether the request provably never reached Leat, so Leat cannot have acted on it.
	 *
	 * True when WordPress refused to send it (`http_request_not_executed`), and
	 * for a cURL failure in the connect phase: one of
	 * CURL_ERRORS_BEFORE_SENDING, or a timeout (28) that libcurl words "Resolving
	 * timed out" or "Connection timed out", which it uses while it resolves the
	 * host, connects or completes the TLS handshake. A timeout once the request is
	 * written reads "Operation timed out … bytes received" and stays unknown, like
	 * every other transport's error: those can't be told apart here, so they fail
	 * closed.
	 *
	 * @return bool
	 */
	public function never_reached_leat(): bool {
		if ( $this->decoded_response || 0 !== $this->status_code ) {
			return false;
		}

		// WordPress refused to send it (WP_HTTP_BLOCK_EXTERNAL, or a pre_http_request filter).
		if ( null !== $this->transport_error && 'http_request_not_executed' === $this->transport_error->get_error_code() ) {
			return true;
		}

		$message = null !== $this->transport_error ? $this->transport_error->get_error_message() : $this->getMessage();

		if ( ! preg_match( '/cURL error (\d+):\s*(.*)/s', (string) $message, $matches ) ) {
			return false;
		}

		$errno = (int) $matches[1];

		if ( in_array( $errno, self::CURL_ERRORS_BEFORE_SENDING, true ) ) {
			return true;
		}

		return 28 === $errno && 1 === preg_match( '/^(Resolving|Connection) timed out after/i', trim( $matches[2] ) );
	}

	/**
	 * Get the Leat application error code.
	 *
	 * @return int
	 */
	public function get_leat_code(): int {
		return $this->leat_code;
	}

	/**
	 * Get structured field errors.
	 *
	 * @return ErrorBag|null
	 */
	public function get_error_bag(): ?ErrorBag {
		return $this->error_bag;
	}

	/**
	 * Get a WordPress transport error.
	 *
	 * @return WP_Error|null
	 */
	public function get_transport_error(): ?WP_Error {
		return $this->transport_error;
	}
}
