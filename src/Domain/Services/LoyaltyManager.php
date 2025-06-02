<?php

namespace Leat\Domain\Services;

use Leat\Domain\Services\Order\{
	OrderProcessor,
	OrderCreditHandler
};

use Leat\Settings;

/**
 * Class LoyaltyManager
 */
class LoyaltyManager {

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;


	/**
	 * OrderProcessor instance.
	 *
	 * @var OrderProcessor
	 */
	private $order_processor;

	/**
	 * OrderCreditHandler instance.
	 *
	 * @var OrderCreditHandler
	 */
	private $order_credit_handler;

	/**
	 * LoyaltyManager constructor.
	 *
	 * @param Settings           $settings
	 * @param OrderProcessor     $order_processor
	 * @param OrderCreditHandler $order_credit_handler
	 */
	public function __construct(
		Settings $settings,
		OrderProcessor $order_processor,
		OrderCreditHandler $order_credit_handler,
	) {
		$this->settings             = $settings;
		$this->order_processor      = $order_processor;
		$this->order_credit_handler = $order_credit_handler;

		$this->register_hooks();
	}

	private function register_hooks(): void {
		$reward_status = $this->settings->get_setting_value_by_id( 'reward_order_statuses' );
		add_action( 'woocommerce_order_status_' . $reward_status, [ $this->order_processor, 'sync_attributes_on_order_completed' ], 10, 1 );

		add_action( 'woocommerce_checkout_order_processed', [ $this->order_processor, 'handle_checkout_order_processed' ], 10, 1 );
		add_action( 'woocommerce_rest_checkout_process_payment_with_context', [ $this->order_processor, 'handle_blocks_checkout_order_processed' ], 10, 2 );

		$withdraw_statuses = $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? [ 'refunded' => 'on' ];
		foreach ( $withdraw_statuses as $status => $enabled ) {
			if ( 'on' === $enabled ) {
				if ( 'refunded' === $status ) {
					add_action( 'woocommerce_order_refunded', [ $this->order_credit_handler, 'handle_order_credit_withdrawal_refund' ], 10, 2 );
				} else {
					add_action( 'woocommerce_order_status_' . $status, [ $this->order_credit_handler, 'handle_order_credit_withdrawal' ], 10, 1 );
				}
			}
		}
	}
}
