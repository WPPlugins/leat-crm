<?php
/**
 * Trait for deferring work that must not run during plugin bootstrap.
 *
 * @package Leat\Traits
 */

namespace Leat\Traits;

/**
 * Defers a callback to WordPress `init`.
 *
 * Services are bootstrapped at plugins_loaded. Anything that reads a setting
 * (Settings::get_setting_value_by_id() builds the translated settings
 * definitions) or translates a string must wait until after_setup_theme, or
 * WordPress logs a "translation loading triggered too early" notice and pins the
 * leat-crm domain to untranslated strings for the rest of the request.
 */
trait RunsOnInit {

	/**
	 * Run a callback on `init` at the given priority.
	 *
	 * The plugin boots on `init:10` itself when WooCommerce was not loaded at
	 * plugins_loaded. A priority `init` has already reached runs right away; a later
	 * one is still hooked, so work that needs load_plugin_textdomain() still waits.
	 *
	 * @param callable $callback The callback.
	 * @param int      $priority The `init` priority. Keep 0 for hook registration so
	 *                           it lands before anything on `init` can change an
	 *                           order; use 20 for anything that ships translated
	 *                           labels, so it runs after load_plugin_textdomain().
	 * @return void
	 */
	protected function run_on_init( callable $callback, int $priority = 0 ): void {
		if ( ! did_action( 'init' ) || ( doing_action( 'init' ) && $priority > $this->current_init_priority() ) ) {
			add_action( 'init', $callback, $priority );
			return;
		}

		$callback();
	}

	/**
	 * The `init` priority WordPress is running now.
	 *
	 * @return int
	 */
	private function current_init_priority(): int {
		global $wp_filter;

		return isset( $wp_filter['init'] ) ? (int) $wp_filter['init']->current_priority() : PHP_INT_MAX;
	}
}
