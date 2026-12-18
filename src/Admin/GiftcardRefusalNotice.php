<?php
/**
 * Notice for gift card checkouts refused because another plugin changed the order total.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Application\Services\GiftcardManager;

/**
 * Tells the merchant that Leat refused a gift card checkout because the order total changed
 * after the gift card was taken off it (#309).
 *
 * The customer only sees "please try again", and another plugin changing the total refuses
 * every attempt the same way, so the merchant has to hear about it. GiftcardManager sets
 * {@see GiftcardManager::REFUSAL_NOTICE_OPTION} on each refusal; dismissing the notice deletes
 * it, so it returns only after a later refusal.
 */
class GiftcardRefusalNotice {

	/**
	 * Query var used by the dismiss link.
	 */
	private const DISMISS_ACTION = 'leat_dismiss_giftcard_refusal_notice';

	/**
	 * Nonce action for the dismiss link.
	 */
	private const DISMISS_NONCE = 'leat_dismiss_giftcard_refusal_notice';

	/**
	 * DOM id for the notice wrapper, used to keep it visible on the Leat settings screen.
	 */
	private const WRAPPER_ID = 'leat-giftcard-refusal-notice';

	/**
	 * `admin_head` priority for the re-registration, after Admin::maybe_disable_admin_notices().
	 */
	private const REREGISTER_PRIORITY = 2;

	/**
	 * Bootstraps the notice hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_init', array( $this, 'maybe_handle_dismiss' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'admin_head', array( $this, 'reregister_after_notice_cleanup' ), self::REREGISTER_PRIORITY );
	}

	/**
	 * Registers the notice again on the Leat settings screen, which removes every other notice.
	 *
	 * @return void
	 */
	public function reregister_after_notice_cleanup(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'toplevel_page_leat' !== $screen->id || has_action( 'admin_notices', array( $this, 'render_notice' ) ) ) {
			return;
		}

		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Deletes the option when the current user follows the dismiss link.
	 *
	 * @return void
	 */
	public function maybe_handle_dismiss(): void {
		if ( ! isset( $_GET[ self::DISMISS_ACTION ] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::DISMISS_NONCE ) ) {
			return;
		}

		delete_option( GiftcardManager::REFUSAL_NOTICE_OPTION );
	}

	/**
	 * Renders the notice while a refusal is reported and the user can act on it.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$refusal = get_option( GiftcardManager::REFUSAL_NOTICE_OPTION );
		if ( ! is_array( $refusal ) || empty( $refusal['order_id'] ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url( add_query_arg( self::DISMISS_ACTION, '1' ), self::DISMISS_NONCE );

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-error"><p>%2$s</p><p><a href="%3$s">%4$s</a> &middot; <a href="%5$s">%6$s</a></p></div>',
			esc_attr( self::WRAPPER_ID ),
			esc_html(
				sprintf(
					empty( $refusal['still_held'] )
						/* translators: %s: order number. */
						? __( 'Leat stopped a gift card checkout (order #%s), because another plugin changed the order total after the gift card was taken off it. The customer was asked to try again and the gift card was not charged. Gift card checkouts are stopped this way until that plugin recalculates the order instead of changing its total.', 'leat-crm' )
						/* translators: %s: order number. */
						: __( 'Leat stopped a gift card checkout (order #%s), because another plugin changed the order total after the gift card was taken off it. The customer was asked to try again. The gift card is still held for that order and will be released automatically. Gift card checkouts are stopped this way until that plugin recalculates the order instead of changing its total.', 'leat-crm' ),
					(string) absint( $refusal['order_id'] )
				)
			),
			esc_url( admin_url( 'admin.php?page=leat-logs' ) ),
			esc_html__( 'View the Leat log', 'leat-crm' ),
			esc_url( $dismiss_url ),
			esc_html__( 'Dismiss', 'leat-crm' )
		);
	}
}
