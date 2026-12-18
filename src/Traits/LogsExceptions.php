<?php
/**
 * Trait for logging exceptions with enhanced error handling.
 *
 * @package Leat\Traits
 */

namespace Leat\Traits;

use Leat\Api\ApiException;
use Leat\Logger;

/**
 * Provides exception logging functionality for services.
 *
 * This trait should be used in classes that have a Logger dependency injected.
 * It provides a convenient method for logging both standard exceptions and
 * plugin-owned API exceptions with detailed error information.
 *
 * @package Leat\Traits
 * @since 0.1.0
 */
trait LogsExceptions {

	/**
	 * Log exception with enhanced error details.
	 *
	 * Handles both standard Throwable exceptions and ApiException
	 * instances with specific error bag information.
	 *
	 * @param \Throwable $e       The exception to log.
	 * @param string     $context Additional context information.
	 * @return void
	 */
	protected function log_exception( $e, string $context = '' ): void {
		// Log basic error info.
		$this->logger->info( 'API Error: ' . $e->getMessage(), array(), true );

		if ( $e instanceof ApiException ) {
			$this->log_api_exception( $e, $context );
		} else {
			$this->log_standard_exception( $e, $context );
		}
	}

	/**
	 * Build a log context array carrying everything the exception knows.
	 *
	 * For an ApiException this preserves the HTTP status, the Leat error code and
	 * the validation ErrorBag, which a bare getMessage() would throw away. Use it
	 * wherever a logger->error( $message, $context ) call is already in place.
	 *
	 * @param \Throwable $e     The exception.
	 * @param array      $extra Additional context merged into the result.
	 * @return array
	 */
	protected function exception_context( \Throwable $e, array $extra = array() ): array {
		$context = array( 'error' => $e->getMessage() );

		if ( $e instanceof ApiException ) {
			$error_bag = $e->get_error_bag();

			$context['status_code'] = $e->get_status_code();
			$context['leat_code']   = $e->get_leat_code();

			if ( $error_bag ) {
				$context['error_bag'] = wp_json_encode( $error_bag->all() );
			}
		}

		return array_merge( $context, $extra );
	}

	/**
	 * Log ApiException with detailed error bag information.
	 *
	 * @param ApiException $e       The API exception.
	 * @param string       $context Additional context.
	 * @return void
	 */
	private function log_api_exception( ApiException $e, string $context ): void {
		$error_bag = $e->get_error_bag();

		$error_details = array(
			'message'     => $e->getMessage(),
			'code'        => $e->get_leat_code(),
			'status_code' => $e->get_status_code(),
			'error_bag'   => $error_bag ? wp_json_encode( $error_bag->all() ) : null,
			'first_error' => $error_bag ? wp_json_encode( $error_bag->first() ) : null,
			'context'     => $context,
			'trace'       => $e->getTraceAsString(),
		);

		$this->logger->error(
			'API Error Details: ' . wp_json_encode( $error_details, JSON_PRETTY_PRINT )
		);
	}

	/**
	 * Log standard exception with basic error information.
	 *
	 * @param \Throwable $e       The exception.
	 * @param string     $context Additional context.
	 * @return void
	 */
	private function log_standard_exception( \Throwable $e, string $context ): void {
		$error_details = array(
			'error' => $e->getMessage(),
			'trace' => defined( 'WP_DEBUG' ) && WP_DEBUG ? $e->getTraceAsString() : null,
		);

		$this->logger->error(
			$context . ': ' . wp_json_encode( $error_details )
		);
	}
}
