<?php
/**
 * Service for handling prepaid products in WooCommerce.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatPrepaidRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Infrastructure\Repositories\WPPrepaidRepository;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Settings;
use Leat\Logger;
use Leat\Traits\RunsOnInit;
use Leat\Utils\OrderNotes;
use WC_Order;
use WP_Post;
use WC_Product;
use WC_Order_Item_Product;

/**
 * Class PrepaidProductService
 *
 * Service class for handling WooCommerce products that add prepaid balance.
 *
 * @package Leat\Domain\Services
 */
class PrepaidProductService {

	use RunsOnInit;

	/**
	 * The value an attempt record holds once an order note has told the merchant its outcome is unknown.
	 */
	private const ATTEMPT_UNCONFIRMED = 'unconfirmed';

	/**
	 * Leat prepaid repository instance.
	 *
	 * @var LeatPrepaidRepositoryInterface
	 */
	private LeatPrepaidRepositoryInterface $leat_prepaid_repository;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private LeatContactRepository $leat_contact_repository;

	/**
	 * WP prepaid repository instance.
	 *
	 * @var WPPrepaidRepository
	 */
	private WPPrepaidRepository $wp_prepaid_repository;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Shared operation lock.
	 *
	 * @var OperationLockInterface
	 */
	private OperationLockInterface $operation_lock;

	/**
	 * Constructor.
	 *
	 * @param Logger                         $logger                    Logger instance.
	 * @param LeatPrepaidRepositoryInterface $leat_prepaid_repository   Leat prepaid repository instance.
	 * @param LeatContactRepository          $leat_contact_repository   Leat contact repository instance.
	 * @param WPPrepaidRepository            $wp_prepaid_repository     WP prepaid repository instance.
	 * @param Settings                       $settings                  Settings instance.
	 * @param OperationLockInterface         $operation_lock            Shared operation lock.
	 */
	public function __construct(
		Logger $logger,
		LeatPrepaidRepositoryInterface $leat_prepaid_repository,
		LeatContactRepository $leat_contact_repository,
		WPPrepaidRepository $wp_prepaid_repository,
		Settings $settings,
		OperationLockInterface $operation_lock
	) {
		$this->logger                  = $logger;
		$this->leat_prepaid_repository = $leat_prepaid_repository;
		$this->leat_contact_repository = $leat_contact_repository;
		$this->wp_prepaid_repository   = $wp_prepaid_repository;
		$this->settings                = $settings;
		$this->operation_lock          = $operation_lock;
	}

	/**
	 * Initialize hooks.
	 */
	public function init(): void {
		// Add early indicator when order is created.
		add_action( 'woocommerce_checkout_order_created', array( $this, 'mark_prepaid_products_on_creation' ), 10, 1 );

		// Order status hooks depend on settings, which must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_order_status_hooks' ) );

		// Variations.
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'add_variation_prepaid_settings' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_prepaid_settings' ), 10, 2 );

		// Simple products.
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_simple_product_prepaid_settings' ), 10 );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_simple_product_prepaid_settings' ), 10, 1 );
	}

	/**
	 * Register the order status hooks that top up and withdraw prepaid balance.
	 *
	 * @return void
	 */
	public function register_order_status_hooks(): void {
		// Process prepaid top-ups after order status changes.
		$configured_status = $this->settings->get_setting_value_by_id( 'prepaid_order_status', 'completed' );
		$trigger_status    = $this->paid_trigger_status();
		if ( $configured_status !== $trigger_status ) {
			// Debug level: this runs on every request, so a warning would flood the log.
			$this->logger->debug(
				"Prepaid top-ups are issued from a paid order status; \"{$configured_status}\" is not one, so \"{$trigger_status}\" is used.",
				array( 'configured_status' => $configured_status )
			);
		}
		add_action( "woocommerce_order_status_{$trigger_status}", array( $this, 'process_prepaid_order' ), 10, 1 );

		// Handle refunds/cancellations for prepaid orders.
		$withdraw_statuses = $this->settings->get_setting_value_by_id(
			'prepaid_withdraw_order_statuses',
			array(
				'refunded'  => 'on',
				'cancelled' => 'on',
			)
		); // Default.

		if ( is_array( $withdraw_statuses ) ) {
			foreach ( $withdraw_statuses as $status => $enabled ) {
				if ( 'on' === $enabled ) {
					// Every selected status reverses via its status transition, so marking an order
					// "Refunded" from the dropdown (which fires woocommerce_order_status_refunded, NOT
					// woocommerce_order_refunded), or refunding it in full by amount only, still reverses.
					add_action( 'woocommerce_order_status_' . $status, array( $this, 'handle_prepaid_withdrawal' ), 10, 1 );

					// For 'refunded' also hook the refund object so PARTIAL refunds, which never
					// transition the order to 'refunded', reverse only the refunded top-ups. A full refund
					// fires both hooks; the per-unit reversed flag dedupes so no top-up is reversed twice.
					if ( 'refunded' === $status ) {
						add_action( 'woocommerce_order_refunded', array( $this, 'handle_prepaid_withdrawal_refund' ), 10, 2 );
					}
				}
			}
		}
	}

	/**
	 * The order status that issues top-ups: the configured one if it is a paid status, else completed.
	 *
	 * A top-up is money in the buyer's balance, so it is not issued from a status such as
	 * pending, on-hold or failed, where the order has not been paid.
	 *
	 * @return string
	 */
	private function paid_trigger_status(): string {
		$status = $this->settings->get_setting_value_by_id( 'prepaid_order_status', 'completed' );

		return in_array( $status, wc_get_is_paid_statuses(), true ) ? $status : 'completed';
	}

	/**
	 * Mark prepaid products on order creation for early visibility.
	 *
	 * @param  WC_Order $order The order object.
	 * @return void
	 */
	public function mark_prepaid_products_on_creation( WC_Order $order ): void {
		$order_id = $order->get_id();
		$items    = $this->wp_prepaid_repository->get_order_items( $order_id );

		if ( empty( $items ) ) {
			return;
		}

		$prepaid_items = array();

		foreach ( $items as $item ) {
			/**
			 * WC Order item.
			 *
			 * @var WC_Order_Item_Product $item
			 */
			if ( ! $this->issues_top_up( $item ) ) {
				continue; // Skip non-prepaid products.
			}

			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$quantity        = $item->get_quantity();
			$prepaid_items[] = array(
				'name'     => $product->get_name(),
				'quantity' => $quantity,
			);
		}

		if ( ! empty( $prepaid_items ) ) {
			// Store prepaid items info for debug toolbar.
			$order->update_meta_data( '_leat_prepaid_items_pending', $prepaid_items );
			$order->save();

			// Add order note.
			$trigger_status = $this->paid_trigger_status();
			$total_items    = array_sum( array_column( $prepaid_items, 'quantity' ) );

			OrderNotes::add(
				$order,
				sprintf(
					// translators: 1: total quantity, 2: trigger status.
					__( 'Leat: This order contains %1$d prepaid top-up product(s). They will be processed when the order status changes to "%2$s".', 'leat-crm' ),
					$total_items,
					$trigger_status
				)
			);

			$this->logger->info(
				"Order {$order_id} created with {$total_items} prepaid product(s). Will process on status: {$trigger_status}",
				array( 'order_id' => $order_id ),
				true
			);
		}
	}

	/**
	 * Check whether any order item is a prepaid top-up product.
	 *
	 * @param  \WC_Order_Item[] $items Order items.
	 * @return bool
	 */
	private function order_has_prepaid_items( array $items ): bool {
		foreach ( $items as $item ) {
			if ( $item instanceof \WC_Order_Item_Product && $this->issues_top_up( $item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an order line tops up the buyer's prepaid balance.
	 *
	 * A gift card product (a Leat gift card, or any product with a gift card program) issues
	 * a gift card for the payment, so it never also tops up, even with the prepaid flag set.
	 *
	 * @param  WC_Order_Item_Product $item Order line.
	 * @return bool
	 */
	private function issues_top_up( $item ): bool {
		$effective_product_id = self::effective_product_id( $item );

		return $effective_product_id
			&& $this->wp_prepaid_repository->is_prepaid_product( $effective_product_id )
			&& ! self::is_giftcard_product( self::parent_product_id( $item ) );
	}

	/**
	 * Whether an order line was topped up: it tops up the buyer's balance, or it holds a top-up
	 * made before its product stopped being prepaid, which a withdrawal still reverses.
	 *
	 * @param  WC_Order_Item_Product $item Order line.
	 * @return bool
	 */
	private function was_topped_up( $item ): bool {
		return $this->issues_top_up( $item ) || $this->has_stored_top_up( $item );
	}

	/**
	 * Whether any unit of an order line has a stored top-up transaction.
	 *
	 * @param  WC_Order_Item_Product $item Order line.
	 * @return bool
	 */
	private function has_stored_top_up( $item ): bool {
		$quantity = (int) $item->get_quantity();
		for ( $i = 1; $i <= $quantity; $i++ ) {
			if ( null !== $this->wp_prepaid_repository->get_transaction_uuid_for_item( (int) $item->get_id(), $i ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The ID that carries an order line's prepaid flag: its variation, or else its product.
	 *
	 * @param  WC_Order_Item_Product $item Order line.
	 * @return int
	 */
	private static function effective_product_id( $item ): int {
		$variation_id = (int) $item->get_variation_id();

		return $variation_id ? $variation_id : (int) $item->get_product_id();
	}

	/**
	 * The product (parent) ID of an order line. A line written by an importer or the API can
	 * hold only its variation, so this falls back to the variation's parent, as gift card
	 * issuance does.
	 *
	 * @param  WC_Order_Item_Product $item Order line.
	 * @return int
	 */
	private static function parent_product_id( $item ): int {
		$product_id   = (int) $item->get_product_id();
		$variation_id = (int) $item->get_variation_id();

		if ( ! $product_id && $variation_id ) {
			$product_id = (int) wp_get_post_parent_id( $variation_id );
		}

		return $product_id;
	}

	/**
	 * Whether a product issues a gift card: a Leat gift card product, or one with a gift card program.
	 *
	 * A Leat gift card product without a program issues no card, but it can't be bought either
	 * (see GiftcardProduct::is_purchasable()), so its type alone is enough here.
	 *
	 * @param  int $product_id Product (parent) ID.
	 * @return bool
	 */
	private static function is_giftcard_product( int $product_id ): bool {
		return self::issues_giftcard(
			has_term( WCProducts::GIFTCARD_TYPE, 'product_type', $product_id ) ? WCProducts::GIFTCARD_TYPE : '',
			(string) get_post_meta( $product_id, '_leat_giftcard_program_uuid', true )
		);
	}

	/**
	 * Whether a product of this type with this gift card program issues a gift card.
	 *
	 * @param  string $type    Product type.
	 * @param  string $program Gift card program UUID, or ''.
	 * @return bool
	 */
	private static function issues_giftcard( string $type, string $program ): bool {
		return WCProducts::GIFTCARD_TYPE === $type || '' !== $program;
	}

	/**
	 * Process a prepaid top-up order.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function process_prepaid_order( int $order_id ): void {
		$this->logger->info( "Starting to process prepaid order: {$order_id}", array( 'order_id' => $order_id ), true );
		$order = $this->wp_prepaid_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->error( "Order not found for prepaid processing: {$order_id}" );
			return;
		}

		// Check if already processed.
		if ( $this->wp_prepaid_repository->were_prepaid_transactions_created( $order_id ) ) {
			$this->logger->info( 'Prepaid transactions already created for order', array( 'order_id' => $order_id ), true );
			OrderNotes::add_warning( $order, 'Attempted to process prepaid top-up again, but it was already processed.' );
			return;
		}

		$items = $this->wp_prepaid_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			$this->logger->error( "No items found in prepaid order: {$order_id}" );
			return;
		}

		if ( ! $this->order_has_prepaid_items( $items ) ) {
			// Nothing for this service to do: don't touch billing email/contact
			// lookups or leave a note on orders with no prepaid top-up product.
			return;
		}

		// Whatever hook brought us here, an order that is not in a paid status gets no top-up.
		if ( ! $order->has_status( wc_get_is_paid_statuses() ) ) {
			$this->logger->warning(
				'Prepaid top-up skipped: the order is not in a paid status.',
				array(
					'order_id' => $order_id,
					'status'   => $order->get_status(),
				)
			);
			OrderNotes::add_warning(
				$order,
				sprintf(
					// translators: %s is the order status.
					__( 'Prepaid top-up not processed: the order status "%s" is not a paid status.', 'leat-crm' ),
					$order->get_status()
				)
			);
			return;
		}

		// Each top-up is a remote credit that can't be taken back by repeating the call, and the
		// marker is only written once they are all made. Without a lock, two requests that both
		// pass the check above (a gateway webhook and the customer's return, say) credit twice.
		$resource = 'prepaid-order:' . $order_id;
		$handle   = $this->operation_lock->acquire( $resource );

		if ( null === $handle ) {
			$this->logger->info(
				'Prepaid order processing lock is busy.',
				array(
					'resource' => $resource,
					'order_id' => $order_id,
				),
				true
			);
			return;
		}

		try {
			$this->process_prepaid_order_locked( $order_id );
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Top up a prepaid order while holding its lock.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	private function process_prepaid_order_locked( int $order_id ): void {
		// Load the order again: another request may have finished it while this one waited.
		$order = $this->wp_prepaid_repository->get_order( $order_id );
		if ( ! $order || $this->wp_prepaid_repository->were_prepaid_transactions_created( $order_id ) ) {
			return;
		}

		$items = $this->wp_prepaid_repository->get_order_items( $order_id );

		$billing_email = $order->get_billing_email();
		if ( empty( $billing_email ) ) {
			$this->logger->error( "Cannot process prepaid order {$order_id}: Billing email not found.", array( 'order_id' => $order_id ) );
			OrderNotes::add_error( $order, __( 'Could not process prepaid top-up: Billing email is missing from the order.', 'leat-crm' ) );
			return;
		}

		// Find or create Leat contact using the billing email.
		try {
			$contact_data       = $this->leat_contact_repository->find_or_create( $billing_email );
			$buyer_contact_uuid = $contact_data['uuid'] ?? null;
		} catch ( \Exception $e ) {
			$this->logger->error(
				"Error finding or creating contact for prepaid order {$order_id}: " . $e->getMessage(),
				array(
					'order_id'  => $order_id,
					'email'     => $billing_email,
					'exception' => $e,
				)
			);
			// translators: %s is the billing email address.
			OrderNotes::add_error( $order, sprintf( __( 'Could not process prepaid top-up: Error communicating with Leat API for email %s.', 'leat-crm' ), $billing_email ) );
			return;
		}

		$shop_uuid = get_option( 'leat_shop_uuid', null );

		if ( ! $buyer_contact_uuid ) {
			$this->logger->error( "Cannot process prepaid order {$order_id}: Buyer Leat contact UUID not found.", array( 'order_id' => $order_id ) );
			OrderNotes::add_error( $order, __( 'Could not process prepaid top-up: Buyer is not linked to a Leat contact.', 'leat-crm' ) );
			return;
		}

		if ( ! $shop_uuid ) {
			$this->logger->error( "Cannot process prepaid order {$order_id}: Shop UUID not configured.", array( 'order_id' => $order_id ) );
			OrderNotes::add_error( $order, __( 'Could not process prepaid top-up: Shop is not configured correctly in Leat settings.', 'leat-crm' ) );
			return;
		}

		$this->logger->info( "Processing prepaid for order {$order_id}, Contact: {$buyer_contact_uuid}, Shop: {$shop_uuid}", array( 'order_id' => $order_id ), true );

		// Top-ups Leat refused this run. Units skipped on purpose, or left for the merchant to check
		// because Leat may already have made them, are not counted: they are never retried
		// automatically, so counting them would only keep the order open forever.
		$outstanding = 0;

		foreach ( $items as $item ) {
			/**
			 * WC Order item.
			 *
			 * @var WC_Order_Item_Product $item
			*/
			if ( ! $this->issues_top_up( $item ) ) {
				continue; // Skip non-prepaid products.
			}

			$effective_product_id = self::effective_product_id( $item );

			$product = $item->get_product(); // Get product associated with the item.
			if ( ! $product ) {
				$this->logger->warning( "Could not get product for item ID {$item->get_id()} in order {$order_id}", array( 'order_id' => $order_id ) );
				continue;
			}

			$quantity = $item->get_quantity();
			$this->logger->info( "Found prepaid item in order {$order_id}: Product ID {$effective_product_id}, Quantity: {$quantity}", array( 'order_id' => $order_id ), true );

			$units = $this->units_to_request( $order, $item, (int) $quantity, $product->get_name() );
			if ( empty( $units ) ) {
				continue;
			}

			OrderNotes::add(
				$order,
				sprintf(
					// translators: 1: number of top-ups to create, 2: product name.
					__( 'Starting to process %1$d prepaid top-up(s) for %2$s.', 'leat-crm' ),
					count( $units ),
					$product->get_name()
				)
			);

			foreach ( $units as $i ) {
				$amount_in_cents = $this->calculate_prepaid_amount( $product, $item, $i, $order_id );
				if ( $amount_in_cents <= 0 ) {
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: product name.
							__( 'Invalid amount (0 or negative) for prepaid top-up for %1$s.', 'leat-crm' ),
							$product->get_name()
						)
					);
					continue;
				}

				// Record the request before it leaves: if this run dies before the answer is stored,
				// the record is what tells the next run that Leat may already have credited the unit.
				// No record exists yet, so a failed write means nothing would mark this request: it is
				// not sent, because a lost answer could then not be told apart from a request never made.
				if ( ! \wc_update_order_item_meta( $item->get_id(), WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i, time() ) ) {
					$this->logger->error(
						"Prepaid top-up {$i} of item #{$item->get_id()} was not requested: its attempt record could not be written.",
						array( 'order_id' => $order_id )
					);
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: product name.
							__( 'Could not start a prepaid top-up for %1$s: the request could not be recorded first, so it was not sent to Leat. It will be tried again the next time the order reaches the top-up status.', 'leat-crm' ),
							$product->get_name()
						)
					);
					++$outstanding;
					continue;
				}

				$attempt     = $this->leat_prepaid_repository->attempt_create_transaction( $buyer_contact_uuid, $amount_in_cents, $shop_uuid );
				$transaction = $attempt['transaction'];

				if ( ! empty( $transaction['uuid'] ) ) {
					$tx_uuid = $transaction['uuid'];
					$this->wp_prepaid_repository->save_transaction_uuid_for_item( $item->get_id(), $tx_uuid, $i );
					if ( $tx_uuid === $this->wp_prepaid_repository->get_transaction_uuid_for_item( $item->get_id(), $i ) ) {
						\wc_delete_order_item_meta( $item->get_id(), WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i );
					} else {
						// Leat made the top-up but its ID was not stored. Keep the record, or the next run would request it again.
						$this->logger->error(
							"Could not store the transaction UUID of prepaid top-up {$i} of item #{$item->get_id()}.",
							array( 'order_id' => $order->get_id() )
						);
						\wc_update_order_item_meta( $item->get_id(), WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
					}
					OrderNotes::add_success(
						$order,
						sprintf(
							// translators: 1: amount, 2: Transaction UUID.
							__( 'Successfully processed prepaid top-up of %1$s. Transaction ID: %2$s', 'leat-crm' ),
							\wc_price( $amount_in_cents / 100 ),
							$tx_uuid
						)
					);
				} elseif ( $attempt['definite_failure'] ) {
					// Leat refused the request, so nothing was credited and the unit can be requested again.
					\wc_delete_order_item_meta( $item->get_id(), WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i );
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: product name.
							__( 'Failed to create prepaid transaction via API for %1$s.', 'leat-crm' ),
							$product->get_name()
						)
					);
					++$outstanding;
				} else {
					// The answer was lost or unreadable: the attempt record stays, so this unit is never requested again.
					\wc_update_order_item_meta( $item->get_id(), WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: amount, 2: product name.
							__( 'Leat did not confirm the prepaid top-up of %1$s for %2$s, and may already have created it. It will not be tried again automatically. Check the contact\'s prepaid balance in Leat and add the top-up by hand if it is missing.', 'leat-crm' ),
							\wc_price( $amount_in_cents / 100 ),
							$product->get_name()
						)
					);
				}
			}
		}

		// Leave the order unmarked so the next trigger retries the missing units. Units that
		// already have a stored UUID are skipped above, so a retry cannot credit them twice.
		if ( $outstanding > 0 ) {
			$this->logger->warning(
				"Prepaid order {$order_id} still has top-ups to create.",
				array(
					'order_id'    => $order_id,
					'outstanding' => $outstanding,
				)
			);
			OrderNotes::add_error(
				$order,
				sprintf(
					// translators: %d is the number of prepaid top-ups still to be created.
					__( '%d prepaid top-up(s) could not be created. They will be tried again the next time the order reaches the top-up status.', 'leat-crm' ),
					$outstanding
				)
			);
			return;
		}

		// The guard above guarantees at least one prepaid item, so mark the order
		// as processed and clear the pending-items meta now that we're done.
		$this->wp_prepaid_repository->mark_prepaid_transactions_created( $order_id );
		$order->delete_meta_data( '_leat_prepaid_items_pending' );
		$order->save();

		$this->logger->info( "Finished processing prepaid order: {$order_id}", array( 'order_id' => $order_id ), true );
	}

	/**
	 * The units of an order line that still need a top-up request.
	 *
	 * Units with a stored transaction UUID are done. A unit with an attempt record but no UUID was
	 * requested and its outcome is unknown, so it is left for the merchant instead of risking a second
	 * credit. Of the rest, no more are requested than the buyer is still owed: the line's quantity,
	 * less the units refunded, less the units already topped up or possibly topped up (unknown outcome).
	 *
	 * @param  WC_Order              $order        The order.
	 * @param  WC_Order_Item_Product $item         The order line.
	 * @param  int                   $quantity     The line's quantity.
	 * @param  string                $product_name The product's name, for notes.
	 * @return int[] The unit numbers, from 1.
	 */
	private function units_to_request( WC_Order $order, $item, int $quantity, string $product_name ): array {
		$item_id    = (int) $item->get_id();
		$missing    = array();
		$issued     = 0;
		$unreported = array();

		for ( $i = 1; $i <= $quantity; $i++ ) {
			if ( null !== $this->wp_prepaid_repository->get_transaction_uuid_for_item( $item_id, $i ) ) {
				// A reversed top-up was taken back by a refund that is already subtracted below.
				if ( ! \wc_get_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_REVERSED . '_' . $i, true ) ) {
					++$issued;
				}
				continue;
			}

			$attempt = \wc_get_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i, true );
			if ( $attempt ) {
				$this->logger->warning(
					"Not retrying prepaid top-up {$i} of item #{$item_id}: an earlier request has no known outcome.",
					array( 'order_id' => $order->get_id() )
				);
				// It may well have been issued, so it counts against what the buyer is still owed.
				++$issued;
				// A timestamp is a record nothing has reported yet: the run that wrote it died before it could.
				if ( is_numeric( $attempt ) ) {
					$unreported[] = $i;
				}
				continue;
			}

			$missing[] = $i;
		}

		if ( ! empty( $unreported ) ) {
			OrderNotes::add_error(
				$order,
				sprintf(
					// translators: 1: number of top-ups, 2: product name.
					__( '%1$d prepaid top-up(s) for %2$s were requested, but a run that stopped part-way never stored the answer, and Leat may already have created them. They will not be tried again automatically. Check the contact\'s prepaid balance in Leat and add the top-ups by hand if they are missing.', 'leat-crm' ),
					count( $unreported ),
					$product_name
				)
			);
			foreach ( $unreported as $i ) {
				\wc_update_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
			}
		}

		if ( empty( $missing ) ) {
			return array();
		}

		$owed = $quantity - abs( (int) $order->get_qty_refunded_for_item( $item_id ) ) - $issued;
		if ( $owed <= 0 ) {
			OrderNotes::add_warning(
				$order,
				sprintf(
					// translators: 1: number of top-ups, 2: product name.
					__( '%1$d prepaid top-up(s) for %2$s were not created and will not be tried again, because the quantity refunded on the line covers them.', 'leat-crm' ),
					count( $missing ),
					$product_name
				)
			);
			return array();
		}

		return array_slice( $missing, 0, $owed );
	}

	/**
	 * Calculate the prepaid top-up amount based on product price.
	 *
	 * @param  WC_Product            $product        The product object.
	 * @param  WC_Order_Item_Product $item           The order item object.
	 * @param  int                   $quantity_index The index within the total quantity (for item total calculation).
	 * @param  int                   $order_id       The order ID.
	 * @return int The amount in cents.
	 */
	private function calculate_prepaid_amount( $product, $item, $quantity_index, $order_id ): int {
		// A top-up is worth what the buyer paid for the line: the line total after coupons and
		// discounts, before tax like the customer-entered amounts it already matched. The
		// pre-coupon subtotal credited more than was paid whenever a coupon applied.
		$item_total    = $item->get_total();
		$item_quantity = $item->get_quantity();

		if ( $item_quantity > 0 ) {
			// Amount per single unit.
			$amount_per_unit = $item_total / $item_quantity;
			$this->logger->info(
				'Calculated amount per unit: ' . ( $amount_per_unit / 100 ),
				array(
					'order_id' => $order_id,
					'item_id'  => $item->get_id(),
				),
				true
			);
			return (int) round( $amount_per_unit * 100 );
		} else {
			$this->logger->warning( "Item quantity is zero or invalid for item ID {$item->get_id()} in order {$order_id}", array( 'order_id' => $order_id ) );

			// Fallback to product price if quantity is weird, though this shouldn't happen.
			$price = $product->get_price();
			$this->logger->info(
				'Falling back to product price: ' . ( $price ),
				array(
					'order_id' => $order_id,
					'item_id'  => $item->get_id(),
				)
			);
			return (int) round( $price * 100 );
		}
	}

	/**
	 * Handle prepaid transaction reversal for refunds.
	 *
	 * @param  int $order_id  The order ID.
	 * @param  int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_prepaid_withdrawal_refund( int $order_id, int $refund_id ): void {
		$this->logger->info(
			"Handling prepaid withdrawal for refund. Order: {$order_id}, Refund: {$refund_id}",
			array(
				'order_id'  => $order_id,
				'refund_id' => $refund_id,
			),
			true
		);
		$order  = $this->wp_prepaid_repository->get_order( $order_id );
		$refund = \wc_get_order( $refund_id ); // Refunds are post types, use wc_get_order.

		if ( ! $order || ! $refund ) {
			$this->logger->error(
				'Could not find original order or refund object for prepaid withdrawal.',
				array(
					'order_id'  => $order_id,
					'refund_id' => $refund_id,
				)
			);
			return;
		}

		// Get items directly from the refund object.
		$refund_items = $refund->get_items();

		if ( empty( $refund_items ) ) {
			return;
		}

		// Units requested from Leat whose outcome is unknown: no transaction UUID is stored to reverse.
		$unknown = 0;

		foreach ( $refund_items as $refund_item_id => $refund_item ) {
			// Get the ID of the item in the original order that this refund item corresponds to.
			$original_item_id = \wc_get_order_item_meta( $refund_item_id, '_refunded_item_id', true );

			if ( ! $original_item_id ) {
				$this->logger->warning(
					"Could not find original item ID (_refunded_item_id) for refund item #{$refund_item_id}.",
					array(
						'order_id'  => $order_id,
						'refund_id' => $refund_id,
					)
				);
				continue;
			}

			// Get the original order item object.
			$original_item = $order->get_item( $original_item_id );
			if ( ! $original_item instanceof \WC_Order_Item_Product ) {
				$this->logger->warning(
					"Could not retrieve original order item object for ID #{$original_item_id} from order #{$order_id}.",
					array(
						'order_id'         => $order_id,
						'refund_id'        => $refund_id,
						'original_item_id' => $original_item_id,
					)
				);
				continue;
			}

			// Now check if the *original* item was a prepaid product.
			$effective_product_id = self::effective_product_id( $original_item );
			$is_prepaid           = $this->was_topped_up( $original_item );
			// Get quantity directly from the refund item (it's negative, so use abs).
			$refunded_qty = abs( $refund_item->get_quantity() );

			$this->logger->debug(
				'Checking refund item',
				array(
					'order_id'             => $order_id,
					'refund_id'            => $refund_id,
					'refund_item_id'       => $refund_item_id,
					'original_item_id'     => $original_item_id,
					'effective_product_id' => $effective_product_id,
					'is_prepaid_original'  => $is_prepaid,
					'refunded_qty'         => $refunded_qty,
				),
				true
			);

			if ( ! $is_prepaid ) {
				continue; // Original item wasn't prepaid.
			}

			if ( $refunded_qty <= 0 ) {
				$this->logger->warning(
					"Refund item #{$refund_item_id} has non-positive quantity ({$refunded_qty}). Skipping.",
					array(
						'order_id'  => $order_id,
						'refund_id' => $refund_id,
					)
				);
				continue; // Should not happen for line item refunds.
			}

			$original_qty = $original_item->get_quantity();
			$this->logger->info(
				"Found refunded prepaid item via refund object. Original Item ID: {$original_item_id}, Original Qty: {$original_qty}, Refunded Qty: {$refunded_qty}",
				array(
					'order_id'  => $order_id,
					'refund_id' => $refund_id,
				)
			);

			// Reverse exactly $refunded_qty top-ups, the last ones first, advancing past any an earlier
			// refund already reversed. A refund line carries only a product and a quantity, never WHICH
			// units, and each woocommerce_order_refunded firing reports only THIS refund's quantity. Counting
			// down from the last unit every time re-hit the same unit on each qty-1 refund and never reached
			// the others. Count each attempt (not just successes): a failed reversal stays recoverable but
			// still uses up this refund's quota.
			$attempted = 0;
			for ( $i = (int) $original_qty; $i >= 1 && $attempted < $refunded_qty; $i-- ) {
				if ( $this->reverse_unit( $order, (int) $original_item_id, $i, true ) ) {
					++$attempted;
				} elseif ( $this->has_unknown_outcome( (int) $original_item_id, $i ) ) {
					++$unknown;
				}
			}
		}
		$this->note_unknown_top_ups( $order, $unknown );
		$this->logger->info(
			"Finished prepaid withdrawal processing based on refund object items. Order: {$order_id}, Refund: {$refund_id}",
			array(
				'order_id'  => $order_id,
				'refund_id' => $refund_id,
			),
			true
		);
	}

	/**
	 * Handle prepaid transaction reversal for non-refund status changes (e.g., cancelled).
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function handle_prepaid_withdrawal( int $order_id ): void {
		$this->logger->info( "Handling prepaid withdrawal for status change. Order: {$order_id}", array( 'order_id' => $order_id ), true );
		$order = $this->wp_prepaid_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->error( "Order not found for prepaid withdrawal: {$order_id}" );
			return;
		}

		$items = $this->wp_prepaid_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			return;
		}

		// Only proceed if transactions were created in the first place. An order that is still
		// waiting for a failed unit has no marker yet, but its issued top-ups must still be reversed.
		if ( ! $this->wp_prepaid_repository->were_prepaid_transactions_created( $order_id ) && ! $this->has_issued_top_up( $items ) && ! $this->has_unknown_top_up( $items ) ) {
			$this->logger->info( "Skipping prepaid withdrawal for order {$order_id}: Transactions were never created.", array( 'order_id' => $order_id ) );
			return;
		}

		// Units requested from Leat whose outcome is unknown: no transaction UUID is stored to reverse.
		$unknown = 0;

		foreach ( $items as $item ) {
			/**
			 * WC Order Item.
			 *
			 * @var \WC_Order_Item_Product $item
			 */
			if ( ! $this->was_topped_up( $item ) ) {
				continue;
			}

			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				if ( ! $this->reverse_unit( $order, (int) $item->get_id(), $i, false ) && $this->has_unknown_outcome( (int) $item->get_id(), $i ) ) {
					++$unknown;
				}
			}
		}
		$this->note_unknown_top_ups( $order, $unknown );
		$this->logger->info( "Finished prepaid withdrawal for status change. Order: {$order_id}", array( 'order_id' => $order_id ), true );
	}

	/**
	 * Whether any unit of any of the order's lines has a stored top-up transaction.
	 *
	 * @param  array $items The order's lines.
	 * @return bool
	 */
	private function has_issued_top_up( array $items ): bool {
		foreach ( $items as $item ) {
			if ( $this->has_stored_top_up( $item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether any unit of any of the order's lines was requested from Leat with an unknown outcome.
	 *
	 * @param  array $items The order's lines.
	 * @return bool
	 */
	private function has_unknown_top_up( array $items ): bool {
		foreach ( $items as $item ) {
			$quantity = (int) $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				if ( $this->has_unknown_outcome( (int) $item->get_id(), $i ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Whether a unit was requested from Leat but no answer was stored, so Leat may have credited it.
	 *
	 * @param  int $item_id The order line.
	 * @param  int $index   The top-up's position within the line, from 1.
	 * @return bool
	 */
	private function has_unknown_outcome( int $item_id, int $index ): bool {
		return null === $this->wp_prepaid_repository->get_transaction_uuid_for_item( $item_id, $index )
			&& \wc_get_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' . $index, true );
	}

	/**
	 * Tell the merchant that top-ups with an unknown outcome were not reversed, once per withdrawal.
	 *
	 * No API call is made for them: with no transaction UUID there is nothing to reverse.
	 *
	 * @param  WC_Order $order   The order object.
	 * @param  int      $unknown How many such top-ups the withdrawal passed over.
	 * @return void
	 */
	private function note_unknown_top_ups( WC_Order $order, int $unknown ): void {
		if ( $unknown <= 0 ) {
			return;
		}

		OrderNotes::add_error(
			$order,
			sprintf(
				// translators: %d is the number of prepaid top-ups.
				__( 'Leat may have credited %d prepaid top-up(s) of this order whose answer was never stored, so there is no transaction to reverse. Check the contact\'s prepaid balance in Leat and reverse them by hand.', 'leat-crm' ),
				$unknown
			)
		);
	}

	/**
	 * Reverse one top-up of an order line, unless an earlier withdrawal already did.
	 *
	 * @param  WC_Order $order         The order object.
	 * @param  int      $item_id       The order line the top-up was made for.
	 * @param  int      $index         The top-up's position within the line, from 1.
	 * @param  bool     $due_to_refund Whether a refund (rather than an order status change) withdraws it.
	 * @return bool Whether a reversal was attempted: false when the top-up was already reversed or was never made.
	 */
	private function reverse_unit( WC_Order $order, int $item_id, int $index, bool $due_to_refund ): bool {
		if ( \wc_get_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_REVERSED . '_' . $index, true ) ) {
			return false;
		}

		$transaction_uuid = $this->wp_prepaid_repository->get_transaction_uuid_for_item( $item_id, $index );
		if ( ! $transaction_uuid ) {
			$this->logger->warning(
				"Could not find prepaid transaction UUID for item #{$item_id}, index {$index} during " . ( $due_to_refund ? 'refund.' : 'status change withdrawal.' ),
				array( 'order_id' => $order->get_id() )
			);
			return false;
		}

		if ( $this->reverse_prepaid_transaction( $transaction_uuid, $order ) ) {
			// Mark reversed, so a later refund or status change doesn't reverse it again.
			\wc_add_order_item_meta( $item_id, WCOrders::PREPAID_TRANSACTION_REVERSED . '_' . $index, time() );
		}

		return true;
	}

	/**
	 * Helper function to reverse a single prepaid transaction and add order notes.
	 *
	 * @param  string   $transaction_uuid The transaction UUID to reverse.
	 * @param  WC_Order $order            The order object for adding notes.
	 * @return bool Whether Leat reversed the transaction.
	 */
	private function reverse_prepaid_transaction( string $transaction_uuid, WC_Order $order ): bool {
		try {
			$reversal_transaction = $this->leat_prepaid_repository->reverse_transaction( $transaction_uuid );
			if ( ! empty( $reversal_transaction['uuid'] ) ) {
				OrderNotes::add_success(
					$order,
					sprintf(
						/* translators: 1: Original Transaction UUID, 2: Reversal Transaction UUID */
						__( 'Prepaid transaction %1$s reversed due to order status change/refund. Reversal Transaction ID: %2$s', 'leat-crm' ),
						$transaction_uuid,
						$reversal_transaction['uuid']
					)
				);

				return true;
			} else {
				OrderNotes::add_error(
					$order,
					sprintf(
						/* translators: %s: Original Transaction UUID */
						__( 'Failed to reverse prepaid transaction %s via API.', 'leat-crm' ),
						$transaction_uuid
					)
				);
			}
		} catch ( \Exception $e ) {
			$this->logger->error(
				"Exception reversing prepaid transaction {$transaction_uuid}: " . $e->getMessage(),
				array(
					'order_id'  => $order->get_id(),
					'exception' => $e,
				)
			);
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: Original Transaction UUID, 2: Error message */
					__( 'Error reversing prepaid transaction %1$s: %2$s', 'leat-crm' ),
					$transaction_uuid,
					$e->getMessage()
				)
			);
		}

		return false;
	}

	/**
	 * Add prepaid product settings checkbox to variation options.
	 *
	 * @param  int     $loop           The loop index.
	 * @param  array   $variation_data The variation data.
	 * @param  WP_Post $variation      The variation post object.
	 * @return void
	 */
	public function add_variation_prepaid_settings( int $loop, array $variation_data, WP_Post $variation ): void {
		// Verify user permissions (check for parent product edit capability).
		$parent_product_id = $variation->post_parent;
		if ( ! $parent_product_id || ! current_user_can( 'edit_product', $parent_product_id ) ) {
			return;
		}

		$variation_id = $variation->ID;
		$is_prepaid   = $this->wp_prepaid_repository->is_prepaid_product( $variation_id );

		\woocommerce_wp_checkbox(
			array(
				// Name format required by WC for variations.
				'id'          => WCOrders::IS_PREPAID_PRODUCT . '[' . $loop . ']',
				'label'       => __( 'Leat: Prepaid Top-up', 'leat-crm' ),
				'description' => __( 'Enable this to make purchasing this variation add value to the customer\'s Leat prepaid balance.', 'leat-crm' ),
				'desc_tip'    => true,
				'value'       => $is_prepaid ? 'yes' : 'no',
				// The value saved when checked.
				'cbvalue'     => 'yes',
				// 'name' is automatically generated by woocommerce_wp_checkbox from 'id' .
			)
		);
	}

	/**
	 * Save prepaid product settings for a variation.
	 *
	 * @param  int $variation_id The variation ID.
	 * @param  int $i            The loop index.
	 * @return void
	 */
	public function save_variation_prepaid_settings( int $variation_id, int $i ): void {
		// Verify user permissions (check for parent product edit capability).
		$variation_post = get_post( $variation_id );
		if ( ! $variation_post || ! isset( $variation_post->post_parent ) || ! current_user_can( 'edit_product', $variation_post->post_parent ) ) {
			return;
		}

		// Nonce verification is handled by WooCommerce core before this hook is triggered.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$is_prepaid = isset( $_POST[ WCOrders::IS_PREPAID_PRODUCT ][ $i ] );

		// A variation of a gift card product issues a gift card for the payment. This sees the
		// parent's stored program only: a program chosen in the same edit is caught at payment.
		if ( $is_prepaid && self::is_giftcard_product( (int) $variation_post->post_parent ) ) {
			$is_prepaid = false;

			// Once per save, however many variations were flagged.
			if ( class_exists( '\WC_Admin_Meta_Boxes' ) && ! in_array( self::giftcard_prepaid_warning(), \WC_Admin_Meta_Boxes::$meta_box_errors, true ) ) {
				\WC_Admin_Meta_Boxes::add_error( self::giftcard_prepaid_warning() );
			}
		}

		$this->wp_prepaid_repository->save_is_prepaid_product( $variation_id, $is_prepaid );
	}

	/**
	 * Add prepaid product setting checkbox to simple products.
	 *
	 * @return void
	 */
	public function add_simple_product_prepaid_settings(): void {
		\woocommerce_wp_checkbox(
			array(
				'id'            => WCOrders::IS_PREPAID_PRODUCT,
				'label'         => __( 'Leat: Prepaid Top-up?', 'leat-crm' ),
				'description'   => __( 'Enable this to make purchasing this product add value to the customer\'s Leat prepaid balance.', 'leat-crm' ),
				'desc_tip'      => true,
				'value'         => $this->wp_prepaid_repository->is_prepaid_product( get_the_ID() ) ? 'yes' : 'no',
				'cbvalue'       => 'yes',
				// A Leat gift card product issues a gift card for the payment.
				'wrapper_class' => 'hide_if_' . WCProducts::GIFTCARD_TYPE,
			)
		);
	}

	/**
	 * Save prepaid product settings for a simple product.
	 *
	 * @param  int $product_id The product ID.
	 * @return void
	 */
	public function save_simple_product_prepaid_settings( int $product_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the product save nonce before this hook.
		$is_prepaid = isset( $_POST[ WCOrders::IS_PREPAID_PRODUCT ] );
		// The type and program being saved, not the stored ones: WooCommerce saves a type change
		// on this same hook, and the gift card program may be saved after this.
		$type    = isset( $_POST['product-type'] ) ? sanitize_title( wp_unslash( $_POST['product-type'] ) ) : \WC_Product_Factory::get_product_type( $product_id );
		$program = isset( $_POST['_leat_giftcard_program_uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['_leat_giftcard_program_uuid'] ) ) : (string) get_post_meta( $product_id, '_leat_giftcard_program_uuid', true );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// A gift card product issues a gift card for the payment; a top-up as well would pay out twice.
		if ( $is_prepaid && self::issues_giftcard( $type, $program ) ) {
			$is_prepaid = false;

			// A Leat gift card product doesn't show the checkbox.
			if ( WCProducts::GIFTCARD_TYPE !== $type && class_exists( '\WC_Admin_Meta_Boxes' ) ) {
				\WC_Admin_Meta_Boxes::add_error( self::giftcard_prepaid_warning() );
			}
		}

		$this->wp_prepaid_repository->save_is_prepaid_product( $product_id, $is_prepaid );
	}

	/**
	 * The admin warning shown when saving turns prepaid off on a gift card product.
	 *
	 * @return string
	 */
	private static function giftcard_prepaid_warning(): string {
		return __( 'Leat: Prepaid Top-up was turned off. This product has a gift card program, so it issues a gift card for the payment; a prepaid top-up as well would pay the customer twice.', 'leat-crm' );
	}
}
