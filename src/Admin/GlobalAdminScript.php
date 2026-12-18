<?php
/**
 * Global admin script functionality.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Traits\ScriptLocalization;
use Leat\Utils\LocalizationHelper;

/**
 * Handles the global Leat script that's loaded on all admin pages.
 *
 * @package Leat\Admin
 */
class GlobalAdminScript {

	use ScriptLocalization;

	/**
	 * Localization helper instance.
	 *
	 * @var LocalizationHelper
	 */
	private LocalizationHelper $localization_helper;

	/**
	 * Constructor.
	 *
	 * @param LocalizationHelper $localization_helper Localization helper instance.
	 */
	public function __construct( LocalizationHelper $localization_helper ) {
		$this->localization_helper = $localization_helper;
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_global_script' ) );
	}

	/**
	 * Enqueue the global Leat script on all admin pages.
	 *
	 * @return void
	 */
	public function enqueue_global_script(): void {
		wp_register_script(
			'leat-global',
			'', // Empty source since we only need it to get global data.
			array(),
			LEAT_VERSION,
			true
		);

		wp_enqueue_script( 'leat-global' );

		// Use the localization helper to ensure window.leat is only added once.
		$this->localization_helper->enqueue_admin_common_data( 'leat-global' );
	}
}
