<?php
/**
 * Helper class for managing script localization data.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

use Leat\Traits\ScriptLocalization;

/**
 * Centralizes script localization to avoid duplicate data.
 *
 * @since 0.1.0
 */
class LocalizationHelper {

	use ScriptLocalization;

	/**
	 * Track if common data has been enqueued.
	 *
	 * @var bool
	 */
	private static bool $common_data_enqueued = false;

	/**
	 * Track if admin common data has been enqueued.
	 *
	 * @var bool
	 */
	private static bool $admin_data_enqueued = false;

	/**
	 * Enqueue common localization data for frontend.
	 *
	 * @param string $handle Script handle to attach localization to.
	 * @return void
	 */
	public function enqueue_common_data( string $handle ): void {
		if ( ! self::$common_data_enqueued ) {
			wp_localize_script(
				$handle,
				'leat',
				$this->get_common_localization_data()
			);
			self::$common_data_enqueued = true;
		}
	}

	/**
	 * Enqueue common localization data for admin.
	 *
	 * @param string $handle Script handle to attach localization to.
	 * @return void
	 */
	public function enqueue_admin_common_data( string $handle ): void {
		if ( ! self::$admin_data_enqueued ) {
			wp_localize_script(
				$handle,
				'leat',
				$this->get_global_admin_data()
			);
			self::$admin_data_enqueued = true;
		}
	}

	/**
	 * Check if common data has been enqueued.
	 *
	 * @return bool
	 */
	public function is_common_data_enqueued(): bool {
		return self::$common_data_enqueued;
	}

	/**
	 * Check if admin data has been enqueued.
	 *
	 * @return bool
	 */
	public function is_admin_data_enqueued(): bool {
		return self::$admin_data_enqueued;
	}

	/**
	 * Reset enqueued flags (mainly for testing).
	 *
	 * @return void
	 */
	public function reset_enqueued_flags(): void {
		self::$common_data_enqueued = false;
		self::$admin_data_enqueued  = false;
	}
}
