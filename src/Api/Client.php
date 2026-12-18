<?php
/**
 * Plugin-owned HTTP client for the Leat API.
 *
 * @package Leat
 */

namespace Leat\Api;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Throwable;
use WP_Error;

/**
 * Sends Leat API requests through the WordPress HTTP API.
 */
class Client {

	private const DEFAULT_BASE_URL = 'https://api.piggy.eu';
	private const PARTNER_ID       = 'P01-267-loyal_minds';
	private const TIMEOUT          = 10;

	/**
	 * The longest a return-path call (a return, or a read of a Loyalty Order) may take, in seconds.
	 *
	 * Those calls run under an order's lock, which lives 600 seconds between
	 * renewals (ExpiringOptionLock::DEFAULT_TTL). A call that ran longer could see
	 * another request take the order over while its return is still out.
	 */
	public const RETURN_PATH_MAX_TIMEOUT = 120;

	/**
	 * API key used for this client instance.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Filtered API base URL.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * WordPress HTTP transport.
	 *
	 * @var callable
	 */
	private $transport;

	/**
	 * Create an API client.
	 *
	 * @param string        $api_key   API key.
	 * @param string|null   $base_url  Optional API base URL.
	 * @param callable|null $transport Optional injectable transport for tests.
	 */
	public function __construct( string $api_key, ?string $base_url = null, ?callable $transport = null ) {
		// Versions before 5.7 saved keys as entered, surrounding spaces included.
		$this->api_key   = trim( $api_key );
		$this->base_url  = rtrim(
			(string) apply_filters( 'leat_api_base_url', $base_url ?? self::DEFAULT_BASE_URL ),
			'/'
		);
		$this->transport = $transport ?? static function ( string $url, array $args ) {
			return wp_remote_request( $url, $args );
		};
	}

	/**
	 * Whether this client sends the given API key.
	 *
	 * The container builds one client per request, with the key stored when the
	 * request started. A request that changes the key keeps sending the old one, so
	 * work that must reach the new account checks this first.
	 *
	 * @param string $api_key The key to compare.
	 * @return bool
	 */
	public function uses_key( string $api_key ): bool {
		$api_key = trim( $api_key );

		return '' !== $api_key && hash_equals( trim( $this->api_key ), $api_key );
	}

	/**
	 * Whether this client has an API key. Without one, every request throws a NotConnectedException.
	 *
	 * @return bool
	 */
	public function has_key(): bool {
		return '' !== $this->api_key;
	}

	/**
	 * Send a GET request.
	 *
	 * @param string               $endpoint Endpoint path.
	 * @param array                $params   Query parameters.
	 * @param array{timeout?: int} $options  Per-request options. `timeout` overrides
	 *                                       the default request timeout in seconds.
	 */
	public function get( string $endpoint, array $params = array(), array $options = array() ): Response {
		return $this->request_with_query( 'GET', $endpoint, $params, $options );
	}

	/**
	 * Send a POST request.
	 *
	 * @param string               $endpoint Endpoint path.
	 * @param array                $body     Form body.
	 * @param array{timeout?: int} $options  Per-request options. `timeout` overrides
	 *                                       the default request timeout in seconds.
	 */
	public function post( string $endpoint, array $body = array(), array $options = array() ): Response {
		return $this->request( 'POST', $endpoint, $body, $options );
	}

	/**
	 * Send a PUT request.
	 *
	 * @param string $endpoint Endpoint path.
	 * @param array  $body     Form body.
	 */
	public function put( string $endpoint, array $body = array() ): Response {
		return $this->request( 'PUT', $endpoint, $body );
	}

	/**
	 * Send a DELETE request.
	 *
	 * The SDK encoded DELETE parameters in the query string, so this preserves
	 * that behavior.
	 *
	 * @param string $endpoint Endpoint path.
	 * @param array  $params   Query parameters.
	 */
	public function delete( string $endpoint, array $params = array() ): Response {
		return $this->request_with_query( 'DELETE', $endpoint, $params );
	}

	/**
	 * Add query parameters and send a request.
	 *
	 * @param string               $method   HTTP method.
	 * @param string               $endpoint Endpoint path.
	 * @param array                $params   Query parameters.
	 * @param array{timeout?: int} $options  Per-request options.
	 * @return Response
	 */
	private function request_with_query( string $method, string $endpoint, array $params, array $options = array() ): Response {
		$query = http_build_query( $params );
		if ( '' !== $query ) {
			$endpoint .= ( false === strpos( $endpoint, '?' ) ? '?' : '&' ) . $query;
		}

		return $this->request( $method, $endpoint, null, $options );
	}

	/**
	 * Whether a call is on the return path: an order return, a read of one Loyalty
	 * Order, or the reversal of a reward reception.
	 *
	 * @param string $method   HTTP method.
	 * @param string $endpoint Endpoint path.
	 * @return bool
	 */
	private static function is_return_path( string $method, string $endpoint ): bool {
		$path = (string) strtok( $endpoint, '?' );

		return false !== strpos( $path, '/order-returns/' )
			|| ( 'GET' === strtoupper( $method ) && 1 === preg_match( '#/orders/[^/]+$#', $path ) )
			|| ( 'POST' === strtoupper( $method ) && 1 === preg_match( '#/reward-receptions/[^/]+/reverse$#', $path ) );
	}

	/**
	 * Send and parse one request.
	 *
	 * POST and PUT bodies remain arrays so WordPress uses its standard
	 * application/x-www-form-urlencoded encoding, matching the existing API contract.
	 *
	 * @param string               $method   HTTP method.
	 * @param string               $endpoint Endpoint path.
	 * @param array|null           $body     Optional form body.
	 * @param array{timeout?: int} $options  Per-request options.
	 * @return Response
	 * @throws ApiException When transport or response validation fails.
	 * @throws MaintenanceModeException When Leat reports maintenance mode.
	 * @throws NotConnectedException When the site has no API key; nothing is sent.
	 */
	private function request( string $method, string $endpoint, ?array $body = null, array $options = array() ): Response {
		// Leat can only refuse a request without a key, and the URL or body may hold a customer's email.
		if ( ! $this->has_key() ) {
			throw new NotConnectedException();
		}

		$timeout = isset( $options['timeout'] ) ? (int) $options['timeout'] : self::TIMEOUT;

		/**
		 * Filters the HTTP timeout for a Leat API request.
		 *
		 * Some API calls — most notably the points-award call
		 * (POST /orders/{uuid}/process) — can run long on the Leat side, so
		 * their callers pass a longer per-request timeout. This filter lets a
		 * site tune any request's timeout without a plugin update.
		 *
		 * @since 5.1.0
		 *
		 * @param int    $timeout  Timeout in seconds.
		 * @param string $endpoint Endpoint path (may include a query string).
		 * @param string $method   HTTP method.
		 */
		$timeout = (int) apply_filters( 'leat_api_request_timeout', $timeout, $endpoint, $method );

		if ( self::is_return_path( $method, $endpoint ) ) {
			$timeout = min( $timeout, self::RETURN_PATH_MAX_TIMEOUT );
		}

		$args = array(
			'method'  => $method,
			'timeout' => $timeout,
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'X-Partner-ID'  => self::PARTNER_ID,
				'Accept'        => 'application/json',
			),
		);

		if ( null !== $body ) {
			$args['body'] = $body;
		}

		// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values are exception metadata, not output.
		try {
			$raw_response = call_user_func( $this->transport, $this->base_url . '/' . ltrim( $endpoint, '/' ), $args );
		} catch ( Throwable $exception ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception text is not rendered.
			throw new ApiException(
				'Leat API transport error: ' . $exception->getMessage(),
				0,
				0,
				null,
				null,
				$exception
			);
		}

		if ( $raw_response instanceof WP_Error ) {
			throw new ApiException(
				'Leat API transport error: ' . $raw_response->get_error_message(),
				0,
				0,
				null,
				$raw_response
			);
		}
		// phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped

		$status_code = isset( $raw_response['response']['code'] ) ? (int) $raw_response['response']['code'] : 0;
		$body_text   = isset( $raw_response['body'] ) ? (string) $raw_response['body'] : '';

		$decoded      = json_decode( $body_text, true );
		$is_malformed = JSON_ERROR_NONE !== json_last_error();

		// This code says for certain that a reversal changed nothing, so it outranks the HTTP status.
		if ( is_array( $decoded ) && isset( $decoded['code'] ) && is_numeric( $decoded['code'] ) && LeatGiftcardRepositoryInterface::REVERSAL_NOT_LATEST_CODE === (int) $decoded['code'] ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Parsed response becomes exception metadata.
			throw ApiException::from_response( $status_code, $decoded );
		}

		if ( 503 === $status_code ) {
			throw new MaintenanceModeException();
		}

		if ( '' === trim( $body_text ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Status is exception metadata.
			throw new ApiException( 'Leat API returned an empty response body.', 0, $status_code );
		}

		if ( $is_malformed ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Status is exception metadata.
			throw new ApiException( 'Leat API returned malformed JSON.', 0, $status_code );
		}

		if ( ! is_array( $decoded ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Status is exception metadata.
			throw new ApiException( 'Leat API returned an unexpected response shape.', 0, $status_code );
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Parsed response becomes exception metadata.
			throw ApiException::from_response( $status_code, $decoded );
		}

		if ( ! array_key_exists( 'data', $decoded ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Status is exception metadata.
			throw new ApiException( 'Leat API response is missing the data property.', 0, $status_code );
		}

		return new Response( $decoded['data'], $decoded['meta'] ?? array() );
	}
}
