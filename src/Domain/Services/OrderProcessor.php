<?php

namespace Leat\Domain\Services;

use Leat\Domain\Services\OrderService;
use Leat\Domain\Services\OrderReturnService;
use Leat\Domain\Interfaces\WPContactRepositoryInterface;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Settings;
use Leat\Utils\Logger;
use Leat\Utils\OrderNotes;
use Automattic\WooCommerce\StoreApi\Payments\PaymentContext;
use Automattic\WooCommerce\StoreApi\Payments\PaymentResult;
use WC_Order;

/**
 * Handles order processing operations for the loyalty system.
 *
 * This class manages order-related operations including attribute synchronization,
 * credit processing, and checkout handling for both registered users and guest customers.
 */
class OrderProcessor {

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Earn Rules service instance.
	 *
	 * @var WPContactRepositoryInterface
	 */
	private $wp_contact_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Include guests
	 *
	 * @var bool
	 */
	private $include_guests;

	/**
	 * Enable order processing
	 *
	 * @var bool
	 */
	private $enable_order_processing;

	/**
	 * Only reward known contacts
	 *
	 * @var bool
	 */
	private $only_reward_known_contacts;

	/**
	 * Order service instance.
	 *
	 * @var OrderService
	 */
	private $order_service;

	/**
	 * Order return service instance.
	 *
	 * @var OrderReturnService
	 */
	private $order_return_service;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepository        $leat_contact_repository Contact repository instance.
	 * @param WPContactRepositoryInterface $wp_contact_repository   WP contact repository instance.
	 * @param EarnRules                    $earn_rules              Earn rules service instance.
	 * @param Settings                     $settings                Settings instance.
	 * @param OrderService                 $order_service           Order service instance.
	 * @param OrderReturnService           $order_return_service    Order return service instance.
	 */
	public function __construct(
		LeatContactRepository $leat_contact_repository,
		WPContactRepositoryInterface $wp_contact_repository,
		Settings $settings,
		OrderService $order_service,
		OrderReturnService $order_return_service
	) {
		$this->leat_contact_repository = $leat_contact_repository;
		$this->wp_contact_repository   = $wp_contact_repository;
		$this->settings                = $settings;
		$this->order_service           = $order_service;
		$this->order_return_service    = $order_return_service;
		$this->logger                  = new Logger();

		$this->include_guests             = $this->settings->get_setting_value_by_id( 'include_guests' ) === 'on';
		$this->only_reward_known_contacts = $this->settings->get_setting_value_by_id( 'only_reward_known_contacts' ) === 'on';
		$this->enable_order_processing    = $this->settings->get_setting_value_by_id( 'enable_order_processing' ) === 'on';
	}

	/**
	 * Initialize the order processor by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( ! $this->enable_order_processing ) {
			return;
		}

		// Create orders when they reach on-hold status (earlier than processing).
		add_action( 'woocommerce_order_status_on-hold', [ $this, 'create_order_in_leat' ], 10, 1 );

		// Also create orders when they reach processing status (in case they skip on-hold).
		add_action( 'woocommerce_order_status_processing', [ $this, 'create_order_in_leat' ], 10, 1 );

		// Process orders (award points) based on configured reward status.
		$reward_status = $this->settings->get_setting_value_by_id( 'reward_order_statuses' );
		add_action( 'woocommerce_order_status_' . $reward_status, [ $this, 'process_order_in_leat' ], 10, 1 );

		// Register checkout processing hooks.
		add_action( 'woocommerce_checkout_order_processed', [ $this, 'handle_checkout_order_processed' ], 10, 1 );
		add_action( 'woocommerce_rest_checkout_process_payment_with_context', [ $this, 'handle_blocks_checkout_order_processed' ], 10, 2 );
	}

	/**
	 * Creates an order in Leat when it reaches on-hold or processing status.
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return void
	 */
	public function create_order_in_leat( $order_id ): void {
		try {
			$order          = \wc_get_order( $order_id );
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests ) {
				return;
			}

			$uuid = $this->get_order_uuid( $order, $guest_checkout );

			if ( ! $uuid ) {
				throw new \Exception( "No UUID found for order $order_id" );
			}

			// Check if order has already been created in Leat.
			if ( $order->get_meta( '_leat_order_uuid' ) ) {
				// Order already exists in Leat.
				return;
			}

			if ( $guest_checkout ) {
				$this->leat_contact_repository->update_with_guest_attributes( $uuid, $order );
			} else {
				$this->leat_contact_repository->update_with_user_attributes( $uuid, $user_id );
			}

			// Create the order in Leat.
			$result = $this->order_service->create_order( $order, $uuid );

			if ( ! $result ) {
				$this->logger->error( "Failed to create order {$order->get_id()} in Leat" );
				OrderNotes::add_error( $order, 'Failed to create loyalty order.' );
				return;
			}

			// Store the order UUID for future reference.
			$order_uuid = $result['uuid'] ?? null;
			if ( $order_uuid ) {
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );

				// Store line item UUIDs for potential returns.
				if ( isset( $result['line_items'] ) ) {
					$this->order_return_service->store_line_item_uuids( $order, $result );
				}

				$order->save();
				OrderNotes::add_success( $order, sprintf( 'Created loyalty order %s', $order_uuid ) );
			}
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error creating order in Leat: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error creating loyalty order: ' . $th->getMessage() );
		}
	}

	/**
	 * Processes an order in Leat to award points when it reaches the configured status.
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return void
	 */
	public function process_order_in_leat( $order_id ): void {
		try {
			$order          = \wc_get_order( $order_id );
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests ) {
				return;
			}

			// Check if credits have already been issued.
			if ( $this->are_credits_already_issued( $order ) ) {
				return;
			}

			// Get the order UUID from Leat.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				// Order doesn't exist in Leat yet, we need to create it first.
				$uuid = $this->get_order_uuid( $order, $guest_checkout );

				if ( ! $uuid ) {
					throw new \Exception( "No contact UUID found for order $order_id" );
				}

				// Create the order.
				$create_result = $this->order_service->create_order( $order, $uuid );

				if ( ! $create_result || ! isset( $create_result['uuid'] ) ) {
					$this->logger->error( "Failed to create order {$order->get_id()} in Leat" );
					OrderNotes::add_error( $order, 'Failed to create loyalty order.' );
					return;
				}

				$order_uuid = $create_result['uuid'];
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );
				$order->save();
			}

			// Process the order to award points.
			$result = $this->order_service->process_existing_order( $order_uuid );

			if ( ! $result ) {
				$this->logger->error( "Failed to process order {$order->get_id()}" );
				OrderNotes::add_error( $order, 'Failed to process loyalty order.' );
				return;
			}

			// The result from process_existing_order is the formatted result object.
			// We need to wrap it in the expected format for handle_order_result.
			$formatted_result = [
				'order'  => [ 'uuid' => $order_uuid ],
				'result' => $result,
			];

			$this->handle_order_result( $order, $formatted_result, $user_id );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing order in Leat: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty order: ' . $th->getMessage() );
		}
	}



	/**
	 * Processes an order during checkout.
	 *
	 * Creates or links loyalty accounts and syncs basic attributes during the checkout process.*
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return void
	 */
	public function handle_checkout_order_processed( $order_id ): void {
		try {
			$order          = $this->get_order( $order_id );
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests ) {
				return;
			}

			$uuid = $this->process_checkout_contact( $order, $guest_checkout );

			if ( ! $uuid ) {
				OrderNotes::add_error( $order, 'Failed to create/find loyalty account' );
				return;
			}

			OrderNotes::add_success( $order, sprintf( 'Successfully linked to loyalty account %s', $uuid ) );
			$this->leat_contact_repository->update_with_basic_attributes_from_order( $uuid, $order, $guest_checkout );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing checkout order: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty account: ' . $th->getMessage() );
		}
	}


	/**
	 * Handle checkout payment processing for WooCommerce Blocks
	 *
	 * @param PaymentContext $context Contains order and payment data
	 * @param PaymentResult  $result  Payment result object
	 */
	public function handle_blocks_checkout_order_processed( $context, $result ): void {
		try {
			$order          = $context->order;
			$user_id        = $order->get_user_id();
			$guest_checkout = empty( $user_id );

			if ( $guest_checkout && ! $this->include_guests ) {
				return;
			}

			$uuid = $this->process_checkout_contact( $order, $guest_checkout );

			if ( ! $uuid ) {
				OrderNotes::add_error( $order, 'Failed to create/find loyalty account' );
				return;
			}

			OrderNotes::add_success( $order, sprintf( 'Successfully linked to loyalty account %s', $uuid ) );
			$this->leat_contact_repository->update_with_basic_attributes_from_order( $uuid, $order, $guest_checkout );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error processing checkout order: ' . $th->getMessage() );
			OrderNotes::add_error( $order, 'Error processing loyalty account: ' . $th->getMessage() );
		}
	}

	/**
	 * Retrieves the UUID associated with an order.
	 *
	 * @param  \WC_Order $order          WooCommerce order object.
	 * @param  bool      $guest_checkout Whether this is a guest checkout.
	 * @return string|null UUID if found, null otherwise.
	 */
	private function get_order_uuid( $order, bool $guest_checkout ): ?string {
		if ( $guest_checkout ) {
			return $order->get_meta( '_leat_contact_uuid' );
		}

		$contact = $this->leat_contact_repository->get_by_wp_id( $order->get_user_id() );
		return $contact['uuid'] ?? null;
	}

	/**
	 * Checks if credits have already been issued for an order.
	 *
	 * @param  \WC_Order $order WooCommerce order object.
	 * @return bool True if credits were already issued, false otherwise.
	 */
	private function are_credits_already_issued( $order ): bool {
		return (bool) $order->get_meta( '_leat_earn_rule_credit_transaction_uuid' );
	}



	/**
	 * Handle the order result from the API.
	 *
	 * @param \WC_Order $order   The WooCommerce order.
	 * @param array     $result  The API response.
	 * @param int|null  $user_id The WordPress user ID.
	 */
	private function handle_order_result( \WC_Order $order, array $result, ?int $user_id ): void {
		// Extract the result data from the response.
		if ( ! isset( $result['result'] ) ) {
			$this->logger->warning( 'No result data in order response' );
			return;
		}

		$result_data = $result['result'];

		// Currently only points_transaction is supported.
		if ( 'points_transaction' === $result_data['type'] ) {
			$points      = $result_data['data']['points'] ?? 0;
			$new_balance = $result_data['data']['new_balance'] ?? null;

			// Store the order UUID for future reference (e.g., returns).
			$order_uuid = $result['order']['uuid'] ?? null;
			if ( $order_uuid ) {
				$order->update_meta_data( '_leat_order_uuid', $order_uuid );
			}

			// Store points transaction data.
			$order->update_meta_data( '_leat_points_awarded', $points );
			if ( $new_balance ) {
				$order->update_meta_data( '_leat_points_new_balance', $new_balance );
			}

			// Add order note.
			OrderNotes::add_success(
				$order,
				sprintf( 'Awarded %d loyalty points. New balance: %d', $points, $new_balance )
			);

			// Store line item UUIDs for potential returns.
			if ( isset( $result['order']['line_items'] ) ) {
				$this->order_return_service->store_line_item_uuids( $order, $result['order'] );
			}

			$order->save();

			// Log to WordPress user if applicable.
			if ( $user_id && $points > 0 ) {
				// Note: We no longer have earn_rule_id in the new API.
				// This may need to be adjusted based on business requirements.
				$this->wp_contact_repository->add_reward_log( $user_id, 0, $points );
			}
		}
	}

	/**
	 * Retrieves a WooCommerce order by ID.
	 *
	 * @param  int $order_id WooCommerce order ID.
	 * @return \WC_Order
	 * @throws \Exception When order cannot be found.
	 */
	private function get_order( $order_id ): \WC_Order {
		$order = \wc_get_order( $order_id );
		if ( ! $order ) {
			throw new \Exception( 'Could not find order with ID: ' . $order_id );
		}
		return $order;
	}

	/**
	 * Processes contact information during checkout.
	 *
	 * Creates a new Leat contact for guest users or retrieves existing contact for registered users.
	 *
	 * @param  \WC_Order $order          WooCommerce order object.
	 * @param  bool      $guest_checkout Whether this is a guest checkout.
	 * @return string|null Contact UUID if successful, null otherwise.
	 */
	private function process_checkout_contact( $order, bool $guest_checkout ): ?string {
		if ( $guest_checkout ) {
			$email = $order->get_billing_email();
			if ( ! $email ) {
				$this->logger->error( 'No email provided for guest order: ' . $order->get_id() );
				return null;
			}

			if ( $this->only_reward_known_contacts ) {
				$contact = $this->leat_contact_repository->get_by_email( $email );
				if ( ! $contact ) {
					$this->logger->info( 'Skipping credit attribution for unknown guest contact: ' . $email );
					return null;
				}
				$uuid = $contact['uuid'];
				$order->update_meta_data( '_leat_contact_uuid', $uuid );
				$order->save();
				return $uuid;
			}

			$contact = $this->leat_contact_repository->find_or_create( $email );
			if ( ! $contact ) {
				$this->logger->error( 'Failed to create contact for guest order: ' . $order->get_id() );
				return null;
			}

			$uuid = $contact['uuid'];
			$order->update_meta_data( '_leat_contact_uuid', $uuid );
			$order->save();
			return $uuid;
		}

		$contact = $this->leat_contact_repository->get_by_wp_id( $order->get_user_id() );
		return $contact['uuid'] ?? null;
	}
}
