<?php
/**
 * Frontend functionality for the Leat plugin.
 *
 * @package Leat\Frontend
 */

namespace Leat\Frontend;

use Leat\Utils\LocalizationHelper;

/**
 * Handles frontend script and style enqueuing.
 *
 * @since 0.1.0
 */
class Frontend {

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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_global_script' ), 5 );
		add_filter( 'woocommerce_registration_redirect', array( $this, 'handle_registration_redirect' ) );
	}

	/**
	 * Enqueue the global Leat script on all frontend pages.
	 *
	 * @return void
	 */
	public function enqueue_global_script(): void {
		wp_register_script(
			'leat-global-frontend',
			'',
			array(),
			LEAT_VERSION,
			true
		);

		wp_enqueue_script( 'leat-global-frontend' );

		$this->localization_helper->enqueue_common_data( 'leat-global-frontend' );
	}

	/**
	 * Handle WooCommerce registration redirect to respect redirect_to parameter.
	 *
	 * @param string $redirect Default redirect URL.
	 * @return string Modified redirect URL.
	 */
	public function handle_registration_redirect( string $redirect ): string {
		// Check if redirect_to is set in the URL.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading redirect parameter only
		if ( isset( $_GET['redirect_to'] ) && ! empty( $_GET['redirect_to'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce validates this
			$redirect_to = wp_unslash( $_GET['redirect_to'] );

			// Validate the redirect URL is safe.
			$redirect_to = wp_validate_redirect( $redirect_to, $redirect );

			return $redirect_to;
		}

		return $redirect;
	}
}
