<?php
/**
 * One-time admin notice for the 5.0.0 legacy-shortcode removal.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Renders a dismissible admin notice once, after a site upgrades into Leat 5.0
 * where the legacy `[leat_dashboard]`, `[leat_reward_points]` and
 * `[leat_referral]` shortcodes were removed in favour of the Gutenberg loyalty
 * blocks.
 *
 * The `leat_shortcode_removal_notice` option is set exactly once by
 * {@see \Leat\Plugin::handle_migrations()} when a real upgrade crosses the 5.0.0
 * boundary. Dismissing the notice deletes that option, so it never returns.
 *
 * @package Leat\Admin
 * @since 5.0.0
 */
class ShortcodeRemovalNotice {

	/**
	 * Option flag that gates the notice. Set on the 5.0.0 upgrade, deleted on
	 * dismiss.
	 */
	private const OPTION_KEY = 'leat_shortcode_removal_notice';

	/**
	 * Query var used by the dismiss link.
	 */
	private const DISMISS_ACTION = 'leat_dismiss_shortcode_notice';

	/**
	 * Nonce action for the dismiss link.
	 */
	private const DISMISS_NONCE = 'leat_dismiss_shortcode_notice';

	/**
	 * Link to the migration guide.
	 */
	private const DOCS_URL = 'https://leat-docs.vercel.app/wordpress-plugin/migrating-from-shortcodes';

	/**
	 * Bootstraps the notice hooks.
	 *
	 * @since 5.0.0
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_init', array( $this, 'maybe_handle_dismiss' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Deletes the flag when the current user follows the dismiss link.
	 *
	 * @since 5.0.0
	 * @return void
	 */
	public function maybe_handle_dismiss(): void {
		if ( ! isset( $_GET[ self::DISMISS_ACTION ] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::DISMISS_NONCE ) ) {
			return;
		}

		delete_option( self::OPTION_KEY );
	}

	/**
	 * Renders the notice when the flag is set and the user can act on it.
	 *
	 * @since 5.0.0
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( 'yes' !== get_option( self::OPTION_KEY ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url(
			add_query_arg( self::DISMISS_ACTION, '1' ),
			self::DISMISS_NONCE
		);

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p><p>%3$s &middot; <a href="%4$s">%5$s</a></p></div>',
			esc_html__( 'Leat 5.0:', 'leat-crm' ),
			esc_html__( 'The legacy [leat_dashboard], [leat_reward_points] and [leat_referral] shortcodes have been removed. Rebuild those areas with the Leat Gutenberg blocks so your loyalty content keeps working.', 'leat-crm' ),
			sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( self::DOCS_URL ),
				esc_html__( 'Read the migration guide', 'leat-crm' )
			),
			esc_url( $dismiss_url ),
			esc_html__( 'Dismiss', 'leat-crm' )
		);
	}
}
