<?php
/**
 * Notice for an order status that is set both to award and to take back credits.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Application\Services\OrderProcessor;
use Leat\Domain\Services\RewardOrderStatuses;
use Leat\Settings;

/**
 * Tells the merchant, on the Leat settings screen, that a reward order status awards nothing
 * because it is also a withdraw status.
 *
 * Saving such a pair is refused, but a store can still have one: saved before the check
 * existed, as the old single reward status, or added through the `leat_reward_order_statuses`
 * filter. Such a status never awards (see OrderProcessor::get_reward_statuses()).
 *
 * Like WebhookOwnershipNotice, it is registered again after the settings screen removes
 * every other notice.
 */
class RewardStatusOverlapNotice {

	/**
	 * DOM id for the notice wrapper, used to target the visibility override.
	 */
	private const WRAPPER_ID = 'leat-reward-status-overlap-notice';

	/**
	 * `admin_head` priority for the re-registration, after Admin::maybe_disable_admin_notices().
	 */
	private const REREGISTER_PRIORITY = 2;

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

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
	 * The statuses set to award credits that also take them back.
	 *
	 * @return string[]
	 */
	public function overlapping_statuses(): array {
		$reward   = OrderProcessor::filter_reward_statuses( $this->settings->get_setting_value_by_id( RewardOrderStatuses::SETTING_ID ) );
		$withdraw = RewardOrderStatuses::from_setting( $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? array( 'refunded' => 'on' ) );

		return array_values( array_intersect( $reward, $withdraw ) );
	}

	/**
	 * Renders the notice when the current user manages the store and such a status exists.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$overlap = $this->overlapping_statuses();
		if ( array() === $overlap ) {
			return;
		}

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-warning"><p>%2$s</p></div>',
			esc_attr( self::WRAPPER_ID ),
			esc_html(
				sprintf(
					/* translators: %s: comma-separated order status names. */
					__( 'Leat awards no points on %s, because that status also takes points back. Untick it under "Reward order statuses" or "Take points back on these order statuses".', 'leat-crm' ),
					RewardOrderStatuses::names( $overlap )
				)
			)
		);
	}
}
