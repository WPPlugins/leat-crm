<?php

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Utils\TranslatedText;
use Leat\Utils\Logger;
use Leat\Settings;
use WP_Error;

/**
 * Class LeatGiftCardManager
 *
 * Smart Discount approach for gift cards using WooCommerce fee system.
 * Replaces the existing coupon-based implementation with a fee-based solution.
 *
 * @package Leat\Domain\Services
 */
class LeatGiftCardManager {

	/**
	 * Gift card repository instance.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $giftcard_repository;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatGiftcardRepositoryInterface $giftcard_repository Gift card repository instance.
	 * @param Settings                        $settings Settings instance.
	 */
	public function __construct(
		LeatGiftcardRepositoryInterface $giftcard_repository,
		Settings $settings
	) {
		$this->giftcard_repository = $giftcard_repository;
		$this->settings            = $settings;
		$this->logger              = new Logger( 'leat-gift-card-manager' );
	}

	/**
	 * Initialize the gift card manager.
	 *
	 * @return void
	 */
	public function init(): void {
		// Check if gift cards are allowed to be accepted
		$allow_acceptance = $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' );

		if ( "off" === $allow_acceptance ) {
			return;
		}

		// Apply gift cards as negative fees (credits) instead of coupons
		add_action( 'woocommerce_cart_calculate_fees', [ $this, 'apply_gift_card_credits' ] );
		add_action( 'woocommerce_checkout_create_order', [ $this, 'store_gift_card_info_in_order' ] );

		// UI: Add gift card field to checkout
		add_action( 'woocommerce_review_order_before_payment', [ $this, 'render_gift_card_form' ] );

		// Store API: Registration happens in Bootstrap.php to ensure proper timing

		// Update gift card balance based on configured order statuses
		add_action( 'woocommerce_payment_complete', [ $this, 'update_giftcard_balance_after_order' ] );

		$balance_update_order_statuses = $this->settings->get_setting_value_by_id( 'giftcard_coupon_balance_update_order_statuses' ) ?? [
			'processing' => 'on',
			'completed'  => 'on',
		];
		foreach ( $balance_update_order_statuses as $status => $enabled ) {
			if ( 'on' === $enabled ) {
				add_action( 'woocommerce_order_status_' . $status, [ $this, 'update_giftcard_balance_after_order' ], 10, 1 );
			}
		}

		// Refunds: Handle reversals
		add_action( 'woocommerce_order_refunded', [ $this, 'handle_refund' ], 10, 2 );

		// Assets
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

		// AJAX handlers for traditional checkout
		add_action( 'wp_ajax_leat_add_gift_card_to_session', [ $this, 'ajax_add_gift_card_to_session' ] );
		add_action( 'wp_ajax_nopriv_leat_add_gift_card_to_session', [ $this, 'ajax_add_gift_card_to_session' ] );
		add_action( 'wp_ajax_leat_remove_gift_card_from_session', [ $this, 'ajax_remove_gift_card_from_session' ] );
		add_action( 'wp_ajax_nopriv_leat_remove_gift_card_from_session', [ $this, 'ajax_remove_gift_card_from_session' ] );

		// AJAX handler for getting applied gift cards (for display refresh)
		add_action( 'wp_ajax_leat_get_applied_gift_cards', [ $this, 'ajax_get_applied_gift_cards' ] );
		add_action( 'wp_ajax_nopriv_leat_get_applied_gift_cards', [ $this, 'ajax_get_applied_gift_cards' ] );

		// Note: No coupon field interception needed - clean replacement
	}

	/**
	 * Apply gift card credits as negative fees.
	 *
	 * @return void
	 */
	public function apply_gift_card_credits(): void {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		$cards = WC()->session->get( 'leat_gift_cards', [] );

		if ( ! empty( $cards ) ) {
			// Apply each gift card separately to show individual codes
			foreach ( $cards as $card ) {
				// Add as negative fee (shows as discount)
				WC()->cart->add_fee(
					sprintf( __( 'Gift Card: %s', 'leat-crm' ), $card['code'] ),
					-( $card['amount'] / 100 ), // Convert from cents to dollars
					false // Not taxable
				);
			}
		}
	}

	/**
	 * Store gift card info in order when order is created.
	 * The actual transaction will be created when order reaches configured status.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	public function store_gift_card_info_in_order( $order ): void {
		$cards = WC()->session->get( 'leat_gift_cards', [] );

		if ( empty( $cards ) ) {
			return;
		}

		// Store all gift cards as a single meta entry
		$cards_to_process = [];
		foreach ( $cards as $card ) {
			$cards_to_process[] = [
				'card_uuid' => $card['uuid'],
				'card_code' => $card['code'],
				'amount'    => $card['amount'],
			];

			$this->logger->info(
				'Gift card info stored for order',
				[
					'order_id'  => $order->get_id(),
					'card_code' => $card['code'],
					'amount'    => $card['amount'],
				],
				true
			);
		}

		// Store all cards as a single meta value
		$order->update_meta_data( '_leat_gift_cards_pending', $cards_to_process );

		// Clear session
		WC()->session->set( 'leat_gift_cards', [] );
	}

	/**
	 * Render gift card form on checkout.
	 *
	 * @return void
	 */
	public function render_gift_card_form(): void {
		if ( ! is_checkout() ) {
			return;
		}

		// Check if gift cards are allowed to be accepted
		$allow_acceptance = $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' );

		if ( "off" === $allow_acceptance ) {
			return;
		}

		$applied_cards = WC()->session->get( 'leat_gift_cards', [] );
		?>
		<div id="leat-gift-cards" class="checkout-gift-cards">
			<h3><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_form_title' ) ) ); ?></h3>
			<div class="gift-card-input">
				<input type="text" id="gift-card-code" placeholder="<?php echo esc_attr( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_input_placeholder' ) ) ); ?>" />
				<button type="button" id="apply-gift-card" class="button"><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_apply_button_text' ) ) ); ?></button>
			</div>
			<div id="gift-card-messages"></div>

			<div id="applied-gift-cards" class="applied-gift-cards" <?php echo empty( $applied_cards ) ? 'style="display: none;"' : ''; ?>>
				<h4><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_applied_section_title' ) ) ); ?></h4>
				<ul>
					<?php if ( ! empty( $applied_cards ) ) : ?>
						<?php foreach ( $applied_cards as $card ) : ?>
						<li data-code="<?php echo esc_attr( $card['code'] ); ?>">
							<span class="card-code"><?php echo esc_html( $card['code'] ); ?></span>
							<span class="card-amount">-<?php echo wc_price( $card['amount'] / 100 ); ?></span>
							<span class="card-balance"><?php
								$balance_text = TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_balance_text' ) );
								$balance_text = str_replace( '{{ balance }}', '%s', $balance_text );
								printf( $balance_text, wc_price( ( $card['balance'] ?? $card['amount'] ?? 0 ) / 100 ) );
							?></span>
							<a href="#" class="remove-card" data-code="<?php echo esc_attr( $card['code'] ); ?>">×</a>
						</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * REST API handler for balance checking via existing endpoint.
	 * Uses /wp-json/leat/v1/giftcards endpoint.
	 *
	 * @param string $code The gift card code.
	 * @return array|WP_Error The balance check result.
	 */
	public function check_gift_card_balance( $code ) {
		try {
			// Check gift card via Leat API (leveraging existing repository)
			$giftcard = $this->giftcard_repository->find_by_hash( $code );

			if ( ! $giftcard ) {
				return new WP_Error( 'invalid_gift_card', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ), [ 'status' => 400 ] );
			}

			$balance = $giftcard['amount']; // Amount in cents from formatted array

			if ( $balance <= 0 ) {
				return new WP_Error( 'no_balance', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_no_balance_message' ) ), [ 'status' => 400 ] );
			}

			return [
				'success'          => true,
				'balance'          => $balance,
				'balance_formatted' => wc_price( $balance / 100 ),
				'code'             => $code,
				'uuid'             => $giftcard['uuid'],
				'hash'             => $giftcard['hash'],
			];

		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error checking gift card balance',
				[
					'code'  => $code,
					'error' => $e->getMessage(),
				]
			);
			return new WP_Error( 'check_error', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_check_error_message' ) ), [ 'status' => 500 ] );
		}
	}

	/**
	 * Update gift card balance after order reaches configured status.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function update_giftcard_balance_after_order( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Check if gift cards have already been processed
		if ( $order->get_meta( '_leat_gift_cards_processed' ) ) {
			return;
		}

		// Get pending gift cards - stored as a single meta value containing array of cards
		$pending_cards = $order->get_meta( '_leat_gift_cards_pending' );
		if ( empty( $pending_cards ) || ! is_array( $pending_cards ) ) {
			return;
		}

		// Process each gift card
		foreach ( $pending_cards as $card ) {
			// Validate card data structure
			if ( ! is_array( $card ) || ! isset( $card['card_uuid'], $card['card_code'], $card['amount'] ) ) {
				$this->logger->error( 'Invalid gift card data format', [ 'card' => $card ] );
				continue;
			}
			try {
				// Create transaction in Leat API
				$transaction = $this->giftcard_repository->create_transaction(
					$card['card_uuid'],
					-$card['amount'] // Already in cents, negative for deduction
				);

				if ( $transaction ) {
					// Store for refund handling
					$order->add_meta_data(
						'_leat_gift_card_transaction',
						[
							'card_uuid'      => $card['card_uuid'],
							'card_code'      => $card['card_code'],
							'amount'         => $card['amount'],
							'transaction_uuid' => $transaction->getUuid(),
						]
					);

					// Add order note
					$order->add_order_note(
						sprintf(
							__( 'Gift card %1$s used: %2$s. Transaction ID: %3$s', 'leat-crm' ),
							$card['card_code'],
							wc_price( $card['amount'] / 100 ),
							$transaction->getUuid()
						)
					);

					$this->logger->info(
						'Gift card transaction created for order',
						[
							'order_id'       => $order->get_id(),
							'card_code'      => $card['card_code'],
							'amount'         => $card['amount'],
							'transaction_uuid' => $transaction->getUuid(),
						],
						true
					);
				}
			} catch ( \Exception $e ) {
				// Log error but don't fail the order
				$this->logger->error(
					'Failed to create gift card transaction',
					[
						'order_id'  => $order->get_id(),
						'card_code' => $card['card_code'],
						'error'     => $e->getMessage(),
					]
				);
			}
		}

		// Mark as processed to prevent duplicate processing
		$order->add_meta_data( '_leat_gift_cards_processed', true );
		$order->save();
	}

	/**
	 * Handle Store API cart extension updates.
	 *
	 * @param array $data The update data.
	 * @return void
	 */
	public function handle_cart_extension_update( $data ): void {
		if ( ! isset( $data['action'] ) ) {
			return;
		}

		switch ( $data['action'] ) {
			case 'add_gift_card':
				if ( isset( $data['code'] ) ) {
					$result = $this->check_gift_card_balance( $data['code'] );
					if ( ! is_wp_error( $result ) ) {
						$add_result = $this->add_gift_card_to_session_from_data( $result );
						// Log the result for Store API users
						if ( $add_result === 'already_applied' ) {
							$this->logger->info( 'Gift card already applied', [ 'code' => $data['code'] ] );
						} elseif ( $add_result === 'no_remaining_balance' ) {
							$this->logger->info( 'Gift card exceeds remaining total', [ 'code' => $data['code'] ] );
						}
					}
				}
				break;

			case 'remove_gift_card':
				if ( isset( $data['code'] ) ) {
					$this->remove_gift_card_from_session( $data['code'] );
				}
				break;
		}

		// Trigger cart recalculation
		WC()->cart->calculate_totals();
	}

	/**
	 * Add gift card to session from balance check data.
	 *
	 * @param array $data The gift card data.
	 * @return bool|string True if successful, or error code string.
	 */
	private function add_gift_card_to_session_from_data( $data ) {
		$applied_cards = WC()->session->get( 'leat_gift_cards', [] );

		// Debug logging
		$this->logger->info( 'Adding gift card to session', [
			'data'          => $data,
			'current_cards' => $applied_cards,
		] );

		// Check if already applied
		foreach ( $applied_cards as $card ) {
			if ( $card['uuid'] === $data['uuid'] ) {
				$this->logger->info( 'Gift card already applied', [ 'uuid' => $data['uuid'] ] );
				return 'already_applied';
			}
		}

		// Calculate amount to use (don't exceed cart total)
		$cart_total      = WC()->cart->get_total( 'edit' ) * 100; // Convert to cents
		$already_applied = array_sum( array_column( $applied_cards, 'amount' ) );
		$remaining_total = max( 0, $cart_total - $already_applied );

		$amount_to_use = min( $data['balance'] ?? $data['amount'] ?? 0, $remaining_total );

		$this->logger->info( 'Calculated amounts', [
			'cart_total'      => $cart_total,
			'already_applied' => $already_applied,
			'remaining_total' => $remaining_total,
			'amount_to_use'   => $amount_to_use,
		] );

		if ( $amount_to_use > 0 ) {
			$new_card = [
				'uuid'    => $data['uuid'],
				'code'    => $data['code'],
				'balance' => $data['balance'] ?? $data['amount'] ?? 0,
				'amount'  => $amount_to_use,
			];

			$applied_cards[] = $new_card;

			// Debug logging
			$this->logger->info( 'Setting session data', [
				'new_card'      => $new_card,
				'updated_cards' => $applied_cards,
			] );

			WC()->session->set( 'leat_gift_cards', $applied_cards );

			// Verify the session was set correctly
			$verify_session = WC()->session->get( 'leat_gift_cards' );
			$this->logger->info( 'Session verification', [
				'expected' => $applied_cards,
				'actual'   => $verify_session,
			] );

			return true;
		}

		$this->logger->info( 'No remaining balance to apply', [ 'amount_to_use' => $amount_to_use ] );
		return 'no_remaining_balance';
	}

	/**
	 * Remove gift card from session.
	 *
	 * @param string $code The gift card code.
	 * @return void
	 */
	private function remove_gift_card_from_session( $code ): void {
		$applied_cards = WC()->session->get( 'leat_gift_cards', [] );

		foreach ( $applied_cards as $key => $card ) {
			if ( $card['code'] === $code ) {
				unset( $applied_cards[ $key ] );
				break;
			}
		}

		WC()->session->set( 'leat_gift_cards', array_values( $applied_cards ) );
	}

	/**
	 * Handle refunds.
	 *
	 * @param int $order_id The order ID.
	 * @param int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_refund( $order_id, $refund_id ): void {
		$order  = wc_get_order( $order_id );
		$refund = wc_get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			$this->logger->error(
				'Order or refund not found',
				[
					'order_id'  => $order_id,
					'refund_id' => $refund_id,
				]
			);
			return;
		}

		$transactions = $order->get_meta( '_leat_gift_card_transaction', false );

		if ( empty( $transactions ) ) {
			return;
		}

		$refund_amount = abs( $refund->get_amount() ) * 100; // Convert to cents

		foreach ( $transactions as $transaction_meta ) {
			if ( $refund_amount <= 0 ) {
				break;
			}

			// Extract the actual transaction data from the WC_Meta_Data object
			$transaction = $transaction_meta->get_data()['value'] ?? [];

			// Skip if transaction data is invalid
			if ( ! isset( $transaction['amount'] ) || ! isset( $transaction['transaction_uuid'] ) ) {
				$this->logger->error( 'Invalid transaction data structure', [
					'transaction_data' => $transaction,
					'order_id' => $order_id,
					'refund_amount' => $refund_amount,
					'transaction_meta' => $transaction_meta,
				] );

				continue;
			}

			$to_refund = min( $transaction['amount'], $refund_amount );

			try {
				$reversed_transaction = $this->giftcard_repository->reverse_transaction( $transaction['transaction_uuid'] );

				if ( $reversed_transaction ) {
					$refund_amount -= $to_refund;

					// Log the successful refund
					$order->add_order_note(
						sprintf(
							__( 'Gift card %1$s refunded: %2$s', 'leat-crm' ),
							$transaction['card_code'],
							wc_price( $to_refund / 100 )
						)
					);

					$this->logger->info(
						'Gift card transaction reversed for refund',
						[
							'order_id'       => $order_id,
							'card_code'      => $transaction['card_code'],
							'transaction_uuid' => $transaction['transaction_uuid'],
							'amount'         => $to_refund,
						],
						true
					);
				}
			} catch ( \Exception $e ) {
				$this->logger->error(
					'Failed to refund gift card transaction',
					[
						'order_id'  => $order_id,
						'card_code' => $transaction['card_code'],
						'error'     => $e->getMessage(),
					]
				);
			}
		}
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @return void
	 */
	public function enqueue_scripts(): void {
		if ( ! is_checkout() ) {
			return;
		}

		// Get the plugin directory URL from the main plugin file
		$plugin_url      = plugin_dir_url( dirname( dirname( __DIR__ ) ) ) . 'leat-crm.php';
		$plugin_base_url = dirname( $plugin_url ) . '/';

		wp_enqueue_script(
			'leat-gift-cards',
			$plugin_base_url . 'assets/js/gift-cards.js',
			[ 'jquery' ],
			'1.0.0',
			true
		);

		wp_localize_script(
			'leat-gift-cards',
			'leat_gift_cards',
			[
				'rest_url'            => rest_url( 'leat/v1/giftcards' ),
				'nonce'               => wp_create_nonce( 'wp_rest' ),
				'store_api_namespace' => 'leat-giftcards',
				'i18n'                => [
					'invalid_code' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ),
					'checking'     => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_checking_balance_text' ) ),
					'error'        => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_generic_error_message' ) ),
					'success_message' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_success_message' ) ),
					'apply_button_text' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_apply_button_text' ) ),
					'applied_section_title' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_applied_section_title' ) ),
					'balance_text' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_balance_text' ) ),
				],
			]
		);

		wp_enqueue_style(
			'leat-gift-cards',
			$plugin_base_url . 'assets/css/gift-cards.css',
			[],
			'1.0.0'
		);
	}

	/**
	 * AJAX handler for adding gift card to session.
	 *
	 * @return void
	 */
	public function ajax_add_gift_card_to_session(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'], 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		$gift_card_data = $_POST['gift_card_data'] ?? [];

		if ( empty( $gift_card_data ) ) {
			wp_send_json_error( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_data_message' ) ) );
			return;
		}

		// Debug logging
		$this->logger->info( 'AJAX: Adding gift card to session', [
			'gift_card_data' => $gift_card_data,
			'post_data'      => $_POST,
		] );

		$result = $this->add_gift_card_to_session_from_data( $gift_card_data );

		if ( $result === 'already_applied' ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_already_applied_message' ) ) );
		} elseif ( $result === 'no_remaining_balance' ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_exceeds_total_message' ) ) );
		} elseif ( $result === true ) {
			// Get the updated gift card data to return to frontend
			$applied_cards = WC()->session->get( 'leat_gift_cards', [] );
			$last_added_card = end( $applied_cards );
			
			// Add formatted prices for frontend display
			if ( $last_added_card ) {
				$last_added_card['amount_formatted'] = wc_price( $last_added_card['amount'] / 100 );
				$last_added_card['balance_formatted'] = wc_price( ( $last_added_card['balance'] ?? $last_added_card['amount'] ?? 0 ) / 100 );
			}

			// Debug logging
			$this->logger->info( 'AJAX: Gift card added successfully', [
				'applied_cards'   => $applied_cards,
				'last_added_card' => $last_added_card,
				'session_data'    => WC()->session->get( 'leat_gift_cards' ),
			] );

			wp_send_json_success(
				__( 'Gift card applied successfully', 'leat-crm' ),
				$last_added_card
			);
		} else {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_unable_to_apply_message' ) ) );
		}
	}

	/**
	 * AJAX handler for removing gift card from session.
	 *
	 * @return void
	 */
	public function ajax_remove_gift_card_from_session(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'], 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		$code = $_POST['code'] ?? '';

		if ( empty( $code ) ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ) );
			return;
		}

		$this->remove_gift_card_from_session( $code );
		wp_send_json_success( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_removed_message' ) ) );
	}

	/**
	 * AJAX handler for getting applied gift cards from session.
	 *
	 * @return void
	 */
	public function ajax_get_applied_gift_cards(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'], 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		$applied_cards = WC()->session->get( 'leat_gift_cards', [] );
		
		// Add formatted prices for frontend display
		foreach ( $applied_cards as &$card ) {
			$card['amount_formatted'] = wc_price( $card['amount'] / 100 );
			$card['balance_formatted'] = wc_price( ( $card['balance'] ?? $card['amount'] ?? 0 ) / 100 );
		}

		// Debug logging
		$this->logger->info( 'AJAX: Getting applied gift cards', [
			'applied_cards' => $applied_cards,
		] );

		wp_send_json_success( $applied_cards );
	}
}