<?php
/**
 * Lightweight PSR-3 file logger.
 *
 * @package Leat\Infrastructure\Logging
 */

namespace Leat\Infrastructure\Logging;

/**
 * Writes Leat logs to daily files without pulling in a full logging framework.
 */
class FileLogger {

	/**
	 * Numeric severity map for supported log levels.
	 */
	private const LEVELS = array(
		'debug'     => 100,
		'info'      => 200,
		'notice'    => 250,
		'warning'   => 300,
		'error'     => 400,
		'critical'  => 500,
		'alert'     => 550,
		'emergency' => 600,
	);

	/**
	 * Context keys whose values are secrets (gift card codes and hashes,
	 * credentials). Everything nested under one of these keys is masked too.
	 */
	private const SECRET_KEYS = array(
		'card_code',
		'gift_card_code',
		'giftcard_code',
		'hash',
		'giftcard_hash',
		'voucher_code',
		'cards',
		'current_cards',
		'new_card',
		'updated_cards',
		'applied_cards',
		'last_added_card',
		'session_data',
		'expected',
		'actual',
		'post_data',
		'password',
		'secret',
		'token',
		'api_key',
		'authorization',
	);

	/**
	 * Context keys that hold customer email addresses.
	 */
	private const EMAIL_KEYS = array(
		'email',
		'user_email',
		'billing_email',
		'recipient_email',
	);

	/**
	 * Longest string kept for a single context value, in bytes.
	 */
	private const MAX_VALUE_LENGTH = 1000;

	/**
	 * Longest message kept, in bytes.
	 */
	private const MAX_MESSAGE_LENGTH = 4000;

	/**
	 * Log channel name.
	 *
	 * @var string
	 */
	private $channel;

	/**
	 * Directory where log files are written.
	 *
	 * @var string
	 */
	private $log_dir;

	/**
	 * Minimum numeric severity to write.
	 *
	 * @var int
	 */
	private $minimum_level;

	/**
	 * Number of days to keep daily log files.
	 *
	 * @var int
	 */
	private $retention_days;

	/**
	 * Whether to mirror log lines to PHP's error log.
	 *
	 * @var bool
	 */
	private $mirror_error_log;

	/**
	 * Provider for per-request metadata.
	 *
	 * @var callable
	 */
	private $extra_provider;

	/**
	 * Size in bytes at which a daily log file stops accepting below-warning lines.
	 * Zero disables the cap.
	 *
	 * @var int
	 */
	private $max_daily_bytes;

	/**
	 * Construct the logger.
	 *
	 * @param string   $channel          Log channel name.
	 * @param string   $log_dir          Directory where daily logs are written.
	 * @param string   $minimum_level    Minimum level to write.
	 * @param int      $retention_days   Number of days to keep log files.
	 * @param bool     $mirror_error_log Whether to mirror log lines to error_log().
	 * @param callable $extra_provider   Callback returning extra log metadata.
	 * @param int      $max_daily_bytes  Size at which a daily file drops below-warning lines, 0 for no cap.
	 */
	public function __construct( string $channel, string $log_dir, string $minimum_level, int $retention_days, bool $mirror_error_log, callable $extra_provider, int $max_daily_bytes = 0 ) {
		$this->channel          = $channel;
		$this->log_dir          = rtrim( $log_dir, '/\\' );
		$this->minimum_level    = self::LEVELS[ strtolower( $minimum_level ) ] ?? self::LEVELS['info'];
		$this->retention_days   = max( 1, $retention_days );
		$this->mirror_error_log = $mirror_error_log;
		$this->extra_provider   = $extra_provider;
		$this->max_daily_bytes  = max( 0, $max_daily_bytes );
	}

	/**
	 * Whether today's log file has reached the daily size cap.
	 *
	 * @return bool
	 */
	public function is_daily_cap_reached(): bool {
		return $this->max_daily_bytes > 0 && $this->get_log_file_size() >= $this->max_daily_bytes;
	}

	/**
	 * Log an emergency message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function emergency( $message, array $context = array() ): void {
		$this->log( 'emergency', $message, $context );
	}

	/**
	 * Log an alert message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function alert( $message, array $context = array() ): void {
		$this->log( 'alert', $message, $context );
	}

	/**
	 * Log a critical message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function critical( $message, array $context = array() ): void {
		$this->log( 'critical', $message, $context );
	}

	/**
	 * Log an error message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function error( $message, array $context = array() ): void {
		$this->log( 'error', $message, $context );
	}

	/**
	 * Log a warning message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function warning( $message, array $context = array() ): void {
		$this->log( 'warning', $message, $context );
	}

	/**
	 * Log a notice message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function notice( $message, array $context = array() ): void {
		$this->log( 'notice', $message, $context );
	}

	/**
	 * Log an info message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function info( $message, array $context = array() ): void {
		$this->log( 'info', $message, $context );
	}

	/**
	 * Log a debug message.
	 *
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @return void
	 */
	public function debug( $message, array $context = array() ): void {
		$this->log( 'debug', $message, $context );
	}

	/**
	 * Log a message at the given level.
	 *
	 * @param mixed $level   Log level.
	 * @param mixed $message Message to log.
	 * @param array $context Context values.
	 * @param bool  $force   Whether to bypass the minimum level.
	 * @return void
	 */
	public function log( $level, $message, array $context = array(), bool $force = false ): void {
		$level = strtolower( (string) $level );

		if ( ! isset( self::LEVELS[ $level ] ) || ( ! $force && self::LEVELS[ $level ] < $this->minimum_level ) ) {
			return;
		}

		// Past the daily cap only warnings and above are kept, so a flood of info or
		// debug lines (forced ones included) cannot grow the file without bound or
		// push genuine problems out of the admin view.
		$capped      = $this->max_daily_bytes > 0;
		$size_before = $capped ? $this->get_log_file_size() : 0;

		if ( $capped && $size_before >= $this->max_daily_bytes && self::LEVELS[ $level ] < self::LEVELS['warning'] ) {
			return;
		}

		$this->delete_expired_logs();

		// Mask secrets and cap value sizes before anything is rendered, so the log
		// file and the error_log mirror below can never carry them.
		$context = $this->sanitize_context( $context );

		$line = sprintf(
			"[%s] %s.%s: %s %s %s\n",
			gmdate( 'Y-m-d H:i:s' ),
			$this->channel,
			strtoupper( $level ),
			$this->interpolate( (string) $message, $context ),
			$this->encode_json( $context ),
			$this->encode_json( call_user_func( $this->extra_provider ) )
		);

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $this->get_log_file(), $line, FILE_APPEND | LOCK_EX );

		// The write that crosses the cap leaves one visible note, so the Logs page
		// shows why later info and debug lines are missing.
		if ( $capped && $size_before < $this->max_daily_bytes && $size_before + strlen( $line ) >= $this->max_daily_bytes ) {
			$this->write_cap_notice();
		}

		// The error_log copy is not covered by the log directory protection, retention
		// or the admin "Clear" action, so only warnings and above are mirrored there.
		if ( $this->mirror_error_log && self::LEVELS[ $level ] >= self::LEVELS['warning'] ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional WP_DEBUG_LOG mirror.
			error_log( rtrim( $line ) );
		}
	}

	/**
	 * Get today's log file path.
	 *
	 * @return string
	 */
	private function get_log_file(): string {
		return $this->log_dir . '/app-' . gmdate( 'Y-m-d' ) . '.log';
	}

	/**
	 * Get the current size of today's log file.
	 *
	 * @return int Size in bytes, 0 when the file does not exist.
	 */
	private function get_log_file_size(): int {
		$file = $this->get_log_file();

		clearstatcache( true, $file );

		return is_file( $file ) ? (int) filesize( $file ) : 0;
	}

	/**
	 * Append the warning that tells admins the daily size cap was reached.
	 *
	 * @return void
	 */
	private function write_cap_notice(): void {
		$line = sprintf(
			"[%s] %s.WARNING: Daily log size limit of %d bytes reached; info and debug entries are skipped until tomorrow, warnings and errors are still logged. %s %s\n",
			gmdate( 'Y-m-d H:i:s' ),
			$this->channel,
			$this->max_daily_bytes,
			$this->encode_json( array( 'max_daily_bytes' => $this->max_daily_bytes ) ),
			$this->encode_json( call_user_func( $this->extra_provider ) )
		);

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $this->get_log_file(), $line, FILE_APPEND | LOCK_EX );
	}

	/**
	 * Delete expired daily log files.
	 *
	 * @return void
	 */
	private function delete_expired_logs(): void {
		$files = glob( $this->log_dir . '/app-*.log' );

		if ( empty( $files ) ) {
			return;
		}

		$threshold = time() - ( $this->retention_days * 86400 );

		foreach ( $files as $file ) {
			if ( is_file( $file ) && filemtime( $file ) < $threshold ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
				unlink( $file );
			}
		}
	}

	/**
	 * Replace PSR-style context placeholders in a message.
	 *
	 * @param string $message Message template.
	 * @param array  $context Context values.
	 * @return string
	 */
	private function interpolate( string $message, array $context ): string {
		$replace = array();

		foreach ( $context as $key => $value ) {
			if ( is_scalar( $value ) || ( is_object( $value ) && method_exists( $value, '__toString' ) ) ) {
				$replace[ '{' . $key . '}' ] = (string) $value;
			}
		}

		$message = strtr( $message, $replace );

		// Backstop for an address written straight into a message instead of the context.
		// The bounded quantifiers keep this linear on long input.
		$masked  = preg_replace_callback(
			'/[A-Za-z0-9._%+\-]{1,64}@[A-Za-z0-9.\-]{1,255}\.[A-Za-z]{2,24}/',
			function ( array $found ): string {
				return $this->mask_email( $found[0] );
			},
			$message
		);
		$message = is_string( $masked ) ? $masked : $message;

		// Values and messages are single-line: a newline would forge extra log entries.
		return $this->truncate( str_replace( array( "\r", "\n" ), ' ', $message ), self::MAX_MESSAGE_LENGTH );
	}

	/**
	 * Mask secrets, partially mask emails and cap string sizes in a context array.
	 *
	 * @param array $context Context values.
	 * @param bool  $secret  Whether the array sits under a secret key.
	 * @return array
	 */
	private function sanitize_context( array $context, bool $secret = false ): array {
		foreach ( $context as $key => $value ) {
			$name      = is_string( $key ) ? strtolower( $key ) : '';
			$is_secret = $secret || in_array( $name, self::SECRET_KEYS, true );

			if ( is_array( $value ) ) {
				$context[ $key ] = $this->sanitize_context( $value, $is_secret );
				continue;
			}

			$is_text = is_scalar( $value ) || ( is_object( $value ) && method_exists( $value, '__toString' ) );

			if ( ! $is_text || '' === (string) $value || is_bool( $value ) ) {
				continue;
			}

			if ( $is_secret ) {
				$context[ $key ] = $this->mask_secret( (string) $value );
			} elseif ( in_array( $name, self::EMAIL_KEYS, true ) ) {
				$context[ $key ] = $this->mask_email( (string) $value );
			} elseif ( is_string( $value ) ) {
				$context[ $key ] = $this->truncate( $value );
			}
		}

		return $context;
	}

	/**
	 * Mask a secret, keeping only the last four characters of longer values.
	 *
	 * @param string $value Secret value.
	 * @return string
	 */
	private function mask_secret( string $value ): string {
		if ( strlen( $value ) < 8 ) {
			return '[redacted]';
		}

		return 'XXXX-' . substr( $value, -4 );
	}

	/**
	 * Mask the local part of an email address, keeping the domain.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	private function mask_email( string $email ): string {
		$at = strrpos( $email, '@' );

		if ( false === $at || 0 === $at ) {
			return '[redacted]';
		}

		return substr( $email, 0, 1 ) . '***' . $this->truncate( substr( $email, $at ) );
	}

	/**
	 * Cap a string without splitting a UTF-8 character.
	 *
	 * @param string $value String to cap.
	 * @param int    $max   Maximum length in bytes.
	 * @return string
	 */
	private function truncate( string $value, int $max = self::MAX_VALUE_LENGTH ): string {
		if ( strlen( $value ) <= $max ) {
			return $value;
		}

		$head = function_exists( 'mb_strcut' ) ? mb_strcut( $value, 0, $max, 'UTF-8' ) : substr( $value, 0, $max );

		return $head . '...[truncated]';
	}

	/**
	 * Encode data for log output.
	 *
	 * @param array $data Data to encode.
	 * @return string
	 */
	private function encode_json( array $data ): string {
		$encoded = wp_json_encode( $data );

		return false === $encoded ? '{}' : $encoded;
	}
}
