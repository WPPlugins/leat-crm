<?php
/**
 * Logger class for Leat plugin.
 *
 * PSR-style logger with file rotation and WordPress context.
 *
 * @package Leat
 */

namespace Leat;

use Leat\Infrastructure\Logging\FileLogger;

/**
 * Logger class for Leat plugin.
 *
 * Provides PSR-style logging with automatic file rotation,
 * WordPress context enrichment, and performance optimizations.
 *
 * @package Leat
 */
class Logger {

	/**
	 * Singleton logger instance.
	 *
	 * @var FileLogger|null
	 */
	private static ?FileLogger $instance = null;

	/**
	 * Log directory path.
	 *
	 * @var string
	 */
	private static string $log_dir;

	/**
	 * Get singleton logger instance.
	 *
	 * @return FileLogger Logger instance.
	 */
	public static function get_instance(): FileLogger {
		if ( null === self::$instance ) {
			self::$log_dir = WP_CONTENT_DIR . '/leat-logs';

			// Ensure log directory exists.
			if ( ! file_exists( self::$log_dir ) ) {
				wp_mkdir_p( self::$log_dir );
			}

			// Checked on every boot, not only at creation, so a deleted or migrated-away
			// protection file is restored.
			self::protect_log_directory();

			self::$instance = new FileLogger(
				'leat',
				self::$log_dir,
				self::get_log_level(),
				self::get_retention_days(),
				defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG,
				static function (): array {
					return Logger::get_wordpress_context();
				},
				self::get_max_daily_bytes()
			);
		}

		return self::$instance;
	}

	/**
	 * Whether today's log file has reached the daily size cap.
	 *
	 * @return bool
	 */
	public static function is_daily_cap_reached(): bool {
		return self::get_instance()->is_daily_cap_reached();
	}

	/**
	 * Add WordPress-specific context to log records.
	 *
	 * @return array WordPress context.
	 */
	public static function get_wordpress_context(): array {
		$extra = array();

		// Add current user info if logged in.
		if ( is_user_logged_in() ) {
			$user          = wp_get_current_user();
			$extra['user'] = array(
				'id'    => $user->ID,
				'login' => $user->user_login,
			);
		}

		// Add request ID for tracking across multiple log entries.
		if ( ! isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ) {
			$_SERVER['REQUEST_TIME_FLOAT'] = microtime( true );
		}
		$request_time        = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_TIME_FLOAT'] ) ) : '';
		$extra['request_id'] = substr( md5( (string) $request_time ), 0, 8 );

		return $extra;
	}

	/**
	 * Get appropriate log level based on environment.
	 *
	 * @return string Minimum log level.
	 */
	private static function get_log_level(): string {
		// Allow override via constant for production debugging.
		if ( defined( 'LEAT_LOG_LEVEL' ) ) {
			$level_map = array(
				'DEBUG'     => 'debug',
				'INFO'      => 'info',
				'NOTICE'    => 'notice',
				'WARNING'   => 'warning',
				'ERROR'     => 'error',
				'CRITICAL'  => 'critical',
				'ALERT'     => 'alert',
				'EMERGENCY' => 'emergency',
			);

			$constant_level = strtoupper( LEAT_LOG_LEVEL );
			if ( isset( $level_map[ $constant_level ] ) ) {
				return $level_map[ $constant_level ];
			}
		}

		// Development: Log everything (DEBUG and above).
		if ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || Utils::is_local_site() ) {
			return 'debug';
		}

		// Production: Only log INFO and above (skip DEBUG).
		// This keeps logs clean but still captures important events.
		return 'info';
	}

	/**
	 * Get log retention days.
	 *
	 * @return int Number of days to keep logs.
	 */
	private static function get_retention_days(): int {
		// Allow override via constant for extended debugging.
		if ( defined( 'LEAT_LOG_RETENTION_DAYS' ) && is_numeric( LEAT_LOG_RETENTION_DAYS ) ) {
			return max( 1, min( 90, (int) LEAT_LOG_RETENTION_DAYS ) ); // 1-90 days.
		}

		// Default: 30 days in production, 7 days in development.
		return ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || Utils::is_local_site() ) ? 7 : 30;
	}

	/**
	 * Get the size at which a daily log file stops accepting info and debug lines.
	 *
	 * @return int Bytes, 0 when the cap is disabled.
	 */
	private static function get_max_daily_bytes(): int {
		/**
		 * Filters the daily log size cap in bytes (default 25 MB). Past the cap only
		 * warnings and errors are written for the rest of the day. Return 0 to disable.
		 *
		 * @param int $max_bytes Maximum size of one daily log file before lines below warning are dropped.
		 */
		return max( 0, (int) apply_filters( 'leat_log_max_daily_bytes', 25 * 1024 * 1024 ) );
	}

	/**
	 * Protect log directory with .htaccess (Apache 2.2 and 2.4) and web.config (IIS).
	 *
	 * Servers that ignore both files (nginx, Caddy) need a deny rule in their own
	 * configuration for wp-content/leat-logs.
	 *
	 * @return void
	 */
	private static function protect_log_directory(): void {
		// A read-only or foreign-owned directory cannot be protected from here, and a failed
		// write must not surface as a PHP warning on every request.
		if ( ! is_dir( self::$log_dir ) || ! is_writable( self::$log_dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			return;
		}

		$htaccess_file = self::$log_dir . '/.htaccess';

		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content  = "# Protect Leat logs from public access\n";
			$htaccess_content .= "<IfModule mod_authz_core.c>\n";
			$htaccess_content .= "\tRequire all denied\n";
			$htaccess_content .= "</IfModule>\n";
			$htaccess_content .= "<IfModule !mod_authz_core.c>\n";
			$htaccess_content .= "\tOrder deny,allow\n";
			$htaccess_content .= "\tDeny from all\n";
			$htaccess_content .= "</IfModule>\n";

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $htaccess_file, $htaccess_content );
		}

		$web_config_file = self::$log_dir . '/web.config';
		if ( ! file_exists( $web_config_file ) ) {
			$web_config_content  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
			$web_config_content .= "<configuration>\n";
			$web_config_content .= "\t<system.webServer>\n";
			$web_config_content .= "\t\t<authorization>\n";
			$web_config_content .= "\t\t\t<deny users=\"*\" />\n";
			$web_config_content .= "\t\t</authorization>\n";
			$web_config_content .= "\t</system.webServer>\n";
			$web_config_content .= "</configuration>\n";

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $web_config_file, $web_config_content );
		}

		// Also add index.php to prevent directory listing.
		$index_file = self::$log_dir . '/index.php';
		if ( ! file_exists( $index_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $index_file, '<?php // Silence is golden' );
		}
	}

	/**
	 * Log debug message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function debug( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'debug', $message, $context, $force_debug );
	}

	/**
	 * Log info message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function info( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'info', $message, $context, $force_debug );
	}

	/**
	 * Log warning message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function warning( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'warning', $message, $context, $force_debug );
	}

	/**
	 * Log error message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function error( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'error', $message, $context, $force_debug );
	}

	/**
	 * Log critical message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function critical( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'critical', $message, $context, $force_debug );
	}

	/**
	 * Log alert message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function alert( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'alert', $message, $context, $force_debug );
	}

	/**
	 * Log emergency message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function emergency( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'emergency', $message, $context, $force_debug );
	}

	/**
	 * Log notice message.
	 *
	 * @param string $message     The message to log.
	 * @param array  $context     Additional context data.
	 * @param bool   $force_debug Kept for backward-compatible call sites.
	 * @return void
	 */
	public static function notice( string $message, array $context = array(), bool $force_debug = false ): void {
		self::get_instance()->log( 'notice', $message, $context, $force_debug );
	}

	/**
	 * Log API request details.
	 *
	 * @param string $endpoint The API endpoint.
	 * @param array  $payload The request payload.
	 * @param string $method HTTP method.
	 * @return void
	 */
	public static function log_api_request( string $endpoint, array $payload = array(), string $method = 'POST' ): void {
		self::debug(
			'API Request',
			array(
				'endpoint'     => $endpoint,
				'method'       => $method,
				'payload_size' => count( $payload ),
				'has_payload'  => ! empty( $payload ),
			)
		);
	}

	/**
	 * Log API response details.
	 *
	 * @param string $endpoint The API endpoint.
	 * @param mixed  $response The API response.
	 * @param bool   $is_error Whether the response is an error.
	 * @return void
	 */
	public static function log_api_response( string $endpoint, $response, bool $is_error = false ): void {
		$context = array(
			'endpoint' => $endpoint,
			'is_error' => $is_error,
		);

		if ( is_wp_error( $response ) ) {
			$context['error_code']    = $response->get_error_code();
			$context['error_message'] = $response->get_error_message();
			self::error( 'API Response Error', $context );
		} else {
			$context['response_type'] = gettype( $response );
			if ( is_array( $response ) ) {
				$context['response_keys'] = array_keys( $response );
			}

			if ( $is_error ) {
				self::error( 'API Response Error', $context );
			} else {
				self::debug( 'API Response Success', $context );
			}
		}
	}

	/**
	 * Log product processing details.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $action Action being performed.
	 * @param string $status Status of the action.
	 * @param array  $additional_data Additional data to log.
	 * @return void
	 */
	public static function log_product_processing( int $product_id, string $action, string $status, array $additional_data = array() ): void {
		self::info(
			'Product Processing',
			array_merge(
				array(
					'product_id' => $product_id,
					'action'     => $action,
					'status'     => $status,
				),
				$additional_data
			)
		);
	}

	/**
	 * Get all logs from the log file.
	 *
	 * Memory-efficient implementation that reads files line by line
	 * and stops early once the limit is reached.
	 *
	 * @param int $limit Maximum number of log entries to return.
	 * @return array Array of log entries.
	 */
	public static function get_logs( int $limit = 1000 ): array {
		$log_dir = WP_CONTENT_DIR . '/leat-logs';

		// Get all log files (app.log, app-YYYY-MM-DD.log).
		$log_files = glob( $log_dir . '/app*.log' );

		if ( empty( $log_files ) ) {
			return array();
		}

		// Sort by modification time (newest first).
		usort(
			$log_files,
			function ( $a, $b ) {
				return filemtime( $b ) - filemtime( $a );
			}
		);

		$all_logs = array();

		// Read logs from files, starting with newest.
		// Stop early once we have enough entries (with buffer for sorting).
		$max_to_read = $limit * 2; // Read extra for proper timestamp sorting.

		foreach ( $log_files as $log_file ) {
			if ( count( $all_logs ) >= $max_to_read ) {
				break;
			}

			if ( ! file_exists( $log_file ) || ! is_readable( $log_file ) ) {
				continue;
			}

			// Read file in reverse order (newest entries last in file).
			$lines = self::read_file_lines_reverse( $log_file, $max_to_read - count( $all_logs ) );

			foreach ( $lines as $line ) {
				if ( count( $all_logs ) >= $max_to_read ) {
					break;
				}

				$parsed = self::parse_log_line( $line );
				if ( $parsed ) {
					$all_logs[] = $parsed;
				}
			}
		}

		// Sort by timestamp (newest first).
		usort(
			$all_logs,
			function ( $a, $b ) {
				return strtotime( $b['timestamp'] ) - strtotime( $a['timestamp'] );
			}
		);

		// Return limited results.
		return array_slice( $all_logs, 0, $limit );
	}

	/**
	 * Read file lines in reverse order (last lines first).
	 *
	 * Memory-efficient implementation that reads from end of file.
	 *
	 * @param string $file_path Path to the file.
	 * @param int    $max_lines Maximum number of lines to read.
	 * @return array Array of lines (newest first).
	 */
	private static function read_file_lines_reverse( string $file_path, int $max_lines ): array {
		$lines = array();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return $lines;
		}

		// Get file size.
		$file_size = filesize( $file_path );
		if ( 0 === $file_size ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );
			return $lines;
		}

		// For small files (< 1MB), just read normally and reverse.
		if ( $file_size < 1048576 ) {
			$content = '';
			while ( ! feof( $handle ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
				$content .= fread( $handle, 8192 );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );

			$all_lines = explode( "\n", trim( $content ) );
			$all_lines = array_reverse( $all_lines );

			return array_slice( $all_lines, 0, $max_lines );
		}

		// For large files, read from the end in chunks.
		$chunk_size  = 8192;
		$position    = $file_size;
		$buffer      = '';
		$lines_found = 0;

		while ( $position > 0 && $lines_found < $max_lines ) {
			$read_size = min( $chunk_size, $position );
			$position -= $read_size;

			fseek( $handle, $position );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			$chunk  = fread( $handle, $read_size );
			$buffer = $chunk . $buffer;

			// Extract complete lines from buffer.
			// phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition -- Intentional assignment for buffer processing.
			while ( ( $newline_pos = strrpos( $buffer, "\n" ) ) !== false && $lines_found < $max_lines ) {
				$line = substr( $buffer, $newline_pos + 1 );
				if ( '' !== $line ) {
					$lines[] = $line;
					++$lines_found;
				}
				$buffer = substr( $buffer, 0, $newline_pos );
			}
		}

		// Don't forget the remaining buffer (first line of file).
		if ( '' !== $buffer && $lines_found < $max_lines ) {
			$lines[] = $buffer;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );

		return $lines;
	}

	/**
	 * Parse a log line into structured data.
	 *
	 * @param string $line Log line.
	 * @return array Parsed log entry.
	 */
	private static function parse_log_line( string $line ): array {
		// Pattern: [YYYY-MM-DD HH:MM:SS] channel.LEVEL: message context extra.
		$pattern = '/^\[(?P<timestamp>[^\]]+)\]\s+(?P<channel>[^\.]+)\.(?P<level>[^:]+):\s+(?P<message>.*?)(?:\s+(?P<context>\{.*?\}))?\s*(?P<extra>\{.*?\})?\s*$/';

		if ( preg_match( $pattern, $line, $matches ) ) {
			$context = array();
			$extra   = array();

			// Parse context JSON if present.
			if ( ! empty( $matches['context'] ) ) {
				$decoded_context = json_decode( $matches['context'], true );
				if ( json_last_error() === JSON_ERROR_NONE ) {
					$context = $decoded_context;
				}
			}

			// Parse extra JSON if present.
			if ( ! empty( $matches['extra'] ) ) {
				$decoded_extra = json_decode( $matches['extra'], true );
				if ( json_last_error() === JSON_ERROR_NONE ) {
					$extra = $decoded_extra;
				}
			}

			return array(
				'timestamp' => $matches['timestamp'],
				'channel'   => $matches['channel'],
				'level'     => strtoupper( trim( $matches['level'] ) ),
				'message'   => trim( $matches['message'] ),
				'context'   => $context,
				'extra'     => $extra,
			);
		}

		// Fallback for unparseable lines.
		return array(
			'timestamp' => gmdate( 'Y-m-d H:i:s' ),
			'channel'   => 'leat',
			'level'     => 'INFO',
			'message'   => $line,
			'context'   => array(),
			'extra'     => array(),
		);
	}

	/**
	 * Clear all logs.
	 *
	 * @return void
	 */
	public static function clear_logs(): void {
		$log_dir = WP_CONTENT_DIR . '/leat-logs';

		// Get all log files.
		$log_files = glob( $log_dir . '/app*.log' );

		if ( ! empty( $log_files ) ) {
			foreach ( $log_files as $log_file ) {
				if ( file_exists( $log_file ) ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
					unlink( $log_file );
				}
			}
		}

		// Also clear old option-based logs for migration.
		delete_option( 'leat_logs' );
	}

	/**
	 * Get approximate logs count.
	 *
	 * Memory-efficient implementation that counts lines without loading content.
	 *
	 * @return int Number of log entries (approximate).
	 */
	public static function get_logs_count(): int {
		$log_dir = WP_CONTENT_DIR . '/leat-logs';

		$log_files = glob( $log_dir . '/app*.log' );

		if ( empty( $log_files ) ) {
			return 0;
		}

		$count = 0;

		foreach ( $log_files as $log_file ) {
			if ( ! file_exists( $log_file ) || ! is_readable( $log_file ) ) {
				continue;
			}

			// Count lines efficiently without loading file content.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			$handle = fopen( $log_file, 'r' );
			if ( $handle ) {
				while ( ! feof( $handle ) ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
					$chunk  = fread( $handle, 65536 );
					$count += substr_count( $chunk, "\n" );
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				fclose( $handle );
			}
		}

		return $count;
	}
}
