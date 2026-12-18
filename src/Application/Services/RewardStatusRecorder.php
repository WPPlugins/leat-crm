<?php
/**
 * Records the first reward status an order reaches.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Settings;

/**
 * Writes OrderProcessor::REWARD_STATUS_REACHED_META when an order is saved into a reward status.
 *
 * Always on, whether or not the store is connected or processes orders, so a replay after a
 * disconnect can still tell that an order reached a reward status before it moved on. It only
 * writes order meta: nothing is sent to Leat.
 *
 * The meta is set on the order while it is being saved into the new status, before WooCommerce
 * runs that status's hooks, so the save already running stores it: there is no second save and
 * no second status change, with HPOS or posts storage alike. It is written once, so the first
 * reward status reached is kept.
 */
class RewardStatusRecorder {

	/**
	 * The settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings The settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_before_order_object_save', array( $this, 'record' ), 10, 1 );
	}

	/**
	 * Record the status an order is being saved into, when it is the first reward status it reaches.
	 *
	 * @param mixed $order The order being saved.
	 * @return void
	 */
	public function record( $order ): void {
		if ( ! $order instanceof \WC_Order || ! array_key_exists( 'status', $order->get_changes() ) ) {
			return;
		}

		// Settings are read from init on; an order is hardly ever saved before it.
		if ( ! did_action( 'init' ) ) {
			return;
		}

		if ( '' !== (string) $order->get_meta( OrderProcessor::REWARD_STATUS_REACHED_META ) ) {
			return;
		}

		$status = OrderProcessor::status_slug( $order->get_status() );

		if ( ! in_array( $status, OrderProcessor::reward_statuses_for( $this->settings ), true ) ) {
			return;
		}

		$order->update_meta_data( OrderProcessor::REWARD_STATUS_REACHED_META, $status );
	}
}
