<?php
/**
 * Admin notices about Leat webhook subscriptions this site can't manage.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Infrastructure\Services\WebhookManager;

/**
 * Tells the merchant, on the Leat settings screen, about webhook subscriptions this site
 * leaves alone (#253): those still delivering to a previous address of this site, and those of
 * another site that hold event types this site needs.
 *
 * Leat keeps one subscription per event type for an API client, and a POST for an event type it
 * already holds updates that subscription. So this site doesn't subscribe to an event type another
 * site's subscription may hold, and says so here instead.
 *
 * A sync never removes those subscriptions: from inside, a site that moved and a staging copy
 * of it look the same, and the copy must not remove the original's. Leat keeps sending signed
 * payloads with customer data to the old address, though, so the merchant is asked to decide.
 * Reads what the last sync recorded, so the screen makes no call to Leat.
 *
 * Like ConnectionNotice, it is registered again after the settings screen removes every
 * other admin notice.
 *
 * @package Leat\Admin
 */
class WebhookOwnershipNotice {

	/**
	 * DOM id for the notice wrapper, used to target the visibility override.
	 */
	private const NOTICE_WRAPPER_ID = 'leat-webhook-previous-address-notice';

	/**
	 * DOM id for the conflict notice wrapper.
	 */
	private const CONFLICT_WRAPPER_ID = 'leat-webhook-conflict-notice';

	/**
	 * DOM id for the shared API key notice wrapper.
	 */
	private const SHARED_KEY_WRAPPER_ID = 'leat-webhook-shared-key-notice';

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
		add_action( 'admin_head', array( $this, 'reregister_after_notice_cleanup' ), self::REREGISTER_PRIORITY );
	}

	/**
	 * Registers the notice on the Leat settings screen, after its notice cleanup.
	 *
	 * @return void
	 */
	public function reregister_after_notice_cleanup(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'toplevel_page_leat' !== $screen->id ) {
			return;
		}

		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Renders the notice when the current user manages the store and such subscriptions exist.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$this->render_previous_address_notice();
		$this->render_conflict_notice();
	}

	/**
	 * The hosts these subscriptions deliver to, comma-separated.
	 *
	 * @param array<int, array<string, mixed>> $subscriptions Subscriptions.
	 * @param bool                             $with_until    Whether to say until when each host's marker was in use.
	 * @return string
	 */
	private static function hosts_of( array $subscriptions, bool $with_until = false ): string {
		$hosts = array();
		foreach ( $subscriptions as $subscription ) {
			$host = (string) wp_parse_url( (string) ( $subscription['url'] ?? '' ), PHP_URL_HOST );
			if ( '' !== $host ) {
				$hosts[ $host ] = max( $hosts[ $host ] ?? 0, (int) ( $subscription['until'] ?? 0 ) );
			}
		}

		$parts = array();
		foreach ( $hosts as $host => $until ) {
			$parts[] = $with_until && $until > 0
				/* translators: 1: an address (host name), 2: the date this site last used it. */
				? sprintf( __( '%1$s (in use until %2$s)', 'leat-crm' ), $host, wp_date( (string) get_option( 'date_format', 'Y-m-d' ), $until ) )
				: $host;
		}

		return implode( ', ', $parts );
	}

	/**
	 * The notice for subscriptions at a previous address of this site.
	 *
	 * @return void
	 */
	private function render_previous_address_notice(): void {
		$subscriptions = WebhookManager::recorded_previous_address_subscriptions();
		if ( array() === $subscriptions ) {
			return;
		}

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-warning"><p>%2$s %3$s</p></div>',
			esc_attr( self::NOTICE_WRAPPER_ID ),
			esc_html(
				sprintf(
					/* translators: 1: number of webhook subscriptions, 2: comma-separated old addresses (host names). */
					_n(
						'%1$d Leat webhook subscription still points at a previous address of this site, or at a copy of another site (a staging site or a cloned store): %2$s. Leat keeps sending it signed customer data, and this site does not receive this event until it is removed. If this site moved, remove it on the Webhooks tab. If this site is a staging copy or a clone, leave it: it belongs to the other site.',
						'%1$d Leat webhook subscriptions still point at a previous address of this site, or at a copy of another site (a staging site or a cloned store): %2$s. Leat keeps sending them signed customer data, and this site does not receive these events until they are removed. If this site moved, remove them on the Webhooks tab. If this site is a staging copy or a clone, leave them: they belong to the other site.',
						count( $subscriptions ),
						'leat-crm'
					),
					count( $subscriptions ),
					self::hosts_of( $subscriptions, true )
				)
			),
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=leat#/webhooks' ) ),
				esc_html__( 'Review webhooks', 'leat-crm' )
			)
		);
	}

	/**
	 * The notices for event types another site's subscriptions hold.
	 *
	 * One that carries this site's own key fingerprint means two stores share an API key: the
	 * notice for those leads with giving each store its own key, after which both subscribe. Ones
	 * made under an unknown key (by 5.9.0 or earlier) keep the general notice. Conflicts recorded
	 * by 5.9.0 carry no kind and count as unknown.
	 *
	 * @return void
	 */
	private function render_conflict_notice(): void {
		$shared    = array();
		$conflicts = array();
		foreach ( WebhookManager::recorded_conflicts() as $conflict ) {
			if ( WebhookManager::CONFLICT_SHARED_KEY === ( $conflict['kind'] ?? '' ) ) {
				$shared[] = $conflict;
			} else {
				$conflicts[] = $conflict;
			}
		}

		$this->render_shared_key_notice( $shared );

		if ( array() === $conflicts ) {
			return;
		}

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-warning"><p>%2$s %4$s %3$s</p></div>',
			esc_attr( self::CONFLICT_WRAPPER_ID ),
			esc_html(
				sprintf(
					/* translators: 1: number of webhook events, 2: comma-separated addresses (host names) of the other site. */
					_n(
						'This site does not receive %1$d Leat webhook event: Leat delivered it to another site connected to this Leat account (%2$s), and this site does not take it over, so that site keeps receiving it. If that address is no longer used, take its webhooks over on the Webhooks tab, or delete that subscription in the Leat dashboard.',
						'This site does not receive %1$d Leat webhook events: Leat delivered them to another site connected to this Leat account (%2$s), and this site does not take them over, so that site keeps receiving them. If that address is no longer used, take its webhooks over on the Webhooks tab, or delete those subscriptions in the Leat dashboard.',
						count( $conflicts ),
						'leat-crm'
					),
					count( $conflicts ),
					self::hosts_of( $conflicts )
				)
			),
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=leat#/webhooks' ) ),
				esc_html__( 'Review webhooks', 'leat-crm' )
			),
			esc_html__( 'If a store with its own Leat API key still runs at that address, update its Leat plugin: both stores then receive their webhooks.', 'leat-crm' )
		);
	}

	/**
	 * The notice for event types another site with the same API key receives.
	 *
	 * @param array<int, array<string, mixed>> $shared The holding subscriptions.
	 * @return void
	 */
	private function render_shared_key_notice( array $shared ): void {
		if ( array() === $shared ) {
			return;
		}

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-warning"><p>%2$s %3$s</p></div>',
			esc_attr( self::SHARED_KEY_WRAPPER_ID ),
			esc_html(
				sprintf(
					/* translators: 1: number of webhook events, 2: comma-separated addresses (host names) of the other site. */
					_n(
						'A site that uses or used this same Leat API key receives %1$d webhook event this site needs (%2$s), so this site does not. If it is a live store, give each store its own API key in Leat. If it is a staging copy, take over its webhooks on the Webhooks tab, or disconnect it there and then delete its subscription in the Leat dashboard.',
						'A site that uses or used this same Leat API key receives %1$d webhook events this site needs (%2$s), so this site does not. If it is a live store, give each store its own API key in Leat. If it is a staging copy, take over its webhooks on the Webhooks tab, or disconnect it there and then delete its subscriptions in the Leat dashboard.',
						count( $shared ),
						'leat-crm'
					),
					count( $shared ),
					self::hosts_of( $shared )
				)
			),
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=leat#/webhooks' ) ),
				esc_html__( 'Review webhooks', 'leat-crm' )
			)
		);
	}
}
