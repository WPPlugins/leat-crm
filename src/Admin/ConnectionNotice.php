<?php
/**
 * Site-wide admin notice for an incomplete Leat connection.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Infrastructure\Services\ConnectionStatus;

/**
 * Renders a persistent admin notice while the Leat connection is incomplete.
 *
 * Unlike most Leat admin notices, this one must remain visible on the Leat
 * settings screen itself, where {@see Admin::maybe_disable_admin_notices()}
 * strips every other plugin's `admin_notices` callback (and hides `.notice`
 * markup via CSS) so third-party notices don't clutter the settings UI. To
 * survive that cleanup, {@see init()} re-registers this notice's callback
 * from a later `admin_head` priority, and the markup carries an ID-scoped
 * `!important` override that outranks the settings screen's blanket
 * `.notice { display: none !important }` rule.
 *
 * @package Leat\Admin
 * @since 0.1.0
 */
class ConnectionNotice {

	/**
	 * DOM id for the notice wrapper, used to target the visibility override.
	 */
	private const NOTICE_WRAPPER_ID = 'leat-connection-notice';

	/**
	 * `admin_head` priority for the re-registration callback.
	 *
	 * Must run after Admin::maybe_disable_admin_notices(), which is hooked
	 * to `admin_head` at priority 1 and calls `remove_all_actions( 'admin_notices' )`
	 * on the Leat settings screen.
	 */
	private const REREGISTER_PRIORITY = 2;

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection_status;

	/**
	 * Constructor.
	 *
	 * @param ConnectionStatus $connection_status Connection status service.
	 */
	public function __construct( ConnectionStatus $connection_status ) {
		$this->connection_status = $connection_status;
	}

	/**
	 * Bootstraps the notice hooks.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );

		// Re-add the notice after the Leat settings screen wipes every
		// admin_notices callback (see class docblock).
		add_action( 'admin_head', array( $this, 'reregister_after_notice_cleanup' ), self::REREGISTER_PRIORITY );
	}

	/**
	 * Re-registers the notice callback after the Leat page's notice cleanup.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function reregister_after_notice_cleanup(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Renders the notice when the current user can see it and the connection
	 * is incomplete.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( $this->connection_status->is_connected() ) {
			return;
		}

		$missing = $this->connection_status->missing_fields();

		if ( array() === $missing ) {
			// Both fields are present, so the connection is incomplete because
			// the stored Shop ID failed validation against the connected
			// account (see ShopValidity) — e.g. it was carried over from a
			// different Leat account. Every API call that sends the shop UUID
			// fails with "Shop not found" in this state.
			printf(
				'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-error"><p>%2$s %3$s</p></div>',
				esc_attr( self::NOTICE_WRAPPER_ID ),
				esc_html__( 'The configured Leat Shop ID does not belong to the connected Leat account. Orders cannot be synced and gift cards cannot be funded until the correct shop is selected.', 'leat-crm' ),
				sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url( admin_url( 'admin.php?page=leat#/settings/general' ) ),
					esc_html__( 'Review Leat settings', 'leat-crm' )
				)
			);
			return;
		}

		$missing_labels = array_map( array( $this, 'label_for_field' ), $missing );

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-error"><p>%2$s %3$s</p></div>',
			esc_attr( self::NOTICE_WRAPPER_ID ),
			sprintf(
				/* translators: %s: comma-separated list of missing Leat connection fields, e.g. "API Key, Shop ID". */
				esc_html__( 'Leat is not fully connected. Missing: %s.', 'leat-crm' ),
				esc_html( implode( ', ', $missing_labels ) )
			),
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=leat#/onboarding' ) ),
				esc_html__( 'Finish connecting Leat', 'leat-crm' )
			)
		);
	}

	/**
	 * Translates a connection field identifier to its display label.
	 *
	 * A switch keeps every `__()` call a literal string, as WPCS's i18n
	 * sniff (and `wp i18n make-pot`) requires.
	 *
	 * @param string $field One of "api_key" or "shop_uuid".
	 * @return string
	 */
	private function label_for_field( string $field ): string {
		switch ( $field ) {
			case 'api_key':
				return __( 'API Key', 'leat-crm' );

			case 'shop_uuid':
				return __( 'Shop ID', 'leat-crm' );

			default:
				return $field;
		}
	}
}
