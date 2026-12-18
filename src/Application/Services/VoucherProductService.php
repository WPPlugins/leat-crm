<?php
/**
 * Service class for handling voucher products.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Repositories\WPVoucherRepository;
use Leat\Infrastructure\Repositories\LeatVoucherRepository;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Infrastructure\Services\WooCommerceCouponManager;
use Leat\Settings;
use Leat\Logger;
use Leat\Traits\RunsOnInit;
use Leat\Utils\Coupons;
use Leat\Utils\OrderNotes;

/**
 * Class VoucherProductService
 *
 * Service class for handling voucher product purchases.
 * Vouchers are sent to the customer's billing email (unlike gift cards which have a separate recipient).
 *
 * @package Leat\Application\Services
 */
class VoucherProductService {

	use RunsOnInit;

	/**
	 * The value an attempt record holds once an order note has told the merchant its outcome is unknown.
	 */
	private const ATTEMPT_UNCONFIRMED = 'unconfirmed';

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Plugin settings instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Voucher repository instance.
	 *
	 * @var WPVoucherRepository
	 */
	private WPVoucherRepository $wp_voucher_repository;

	/**
	 * Leat voucher repository instance.
	 *
	 * @var LeatVoucherRepository
	 */
	private LeatVoucherRepository $leat_voucher_repository;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private LeatContactRepository $leat_contact_repository;

	/**
	 * WooCommerce coupon manager instance.
	 *
	 * @var WooCommerceCouponManager
	 */
	private WooCommerceCouponManager $coupon_manager;

	/**
	 * Promotion rule repository instance.
	 *
	 * @var WPPromotionRuleRepository
	 */
	private WPPromotionRuleRepository $promotion_repository;

	/**
	 * Shared operation lock.
	 *
	 * @var OperationLockInterface
	 */
	private OperationLockInterface $operation_lock;

	/**
	 * Constructor.
	 *
	 * @param Logger                    $logger                   Logger instance.
	 * @param Settings                  $settings                 Plugin settings instance.
	 * @param WPVoucherRepository       $wp_voucher_repository    Voucher repository instance.
	 * @param LeatVoucherRepository     $leat_voucher_repository  Leat voucher repository instance.
	 * @param LeatContactRepository     $leat_contact_repository  Leat contact repository instance.
	 * @param WooCommerceCouponManager  $coupon_manager           WooCommerce coupon manager instance.
	 * @param WPPromotionRuleRepository $promotion_repository     Promotion rule repository instance.
	 * @param OperationLockInterface    $operation_lock           Shared operation lock.
	 */
	public function __construct(
		Logger $logger,
		Settings $settings,
		WPVoucherRepository $wp_voucher_repository,
		LeatVoucherRepository $leat_voucher_repository,
		LeatContactRepository $leat_contact_repository,
		WooCommerceCouponManager $coupon_manager,
		WPPromotionRuleRepository $promotion_repository,
		OperationLockInterface $operation_lock
	) {
		$this->logger                  = $logger;
		$this->settings                = $settings;
		$this->wp_voucher_repository   = $wp_voucher_repository;
		$this->leat_voucher_repository = $leat_voucher_repository;
		$this->leat_contact_repository = $leat_contact_repository;
		$this->coupon_manager          = $coupon_manager;
		$this->promotion_repository    = $promotion_repository;
		$this->operation_lock          = $operation_lock;
	}

	/**
	 * Initialize the service and register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Add voucher product settings.
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_voucher_product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'add_voucher_promotion_settings' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_voucher_promotion_settings' ) );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'format_voucher_meta_display' ), 10, 3 );

		// Order status hooks depend on settings, which must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_order_status_hooks' ) );

		// Add voucher details to order emails.
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'add_voucher_details_to_order_item' ), 10, 4 );

		// Handle refunds and withdrawals for voucher orders.
		add_action( 'woocommerce_order_item_add_action_buttons', array( $this, 'add_refund_field_script' ) );
	}

	/**
	 * Register the order status hooks that issue and withdraw vouchers.
	 *
	 * @return void
	 */
	public function register_order_status_hooks(): void {
		// Process vouchers after order status changes.
		$trigger_status = $this->settings->get_setting_value_by_id( 'voucher_order_status' );
		add_action( "woocommerce_order_status_{$trigger_status}", array( $this, 'process_voucher_order' ), 10, 1 );

		$withdraw_statuses = $this->settings->get_setting_value_by_id( 'voucher_withdraw_order_statuses' );
		if ( is_array( $withdraw_statuses ) ) {
			foreach ( $withdraw_statuses as $status => $enabled ) {
				if ( 'on' === $enabled ) {
					// Every selected status deactivates via its status transition, so marking an order
					// "Refunded" from the dropdown (which fires woocommerce_order_status_refunded, NOT
					// woocommerce_order_refunded), or refunding it in full by amount only, still deactivates.
					add_action( 'woocommerce_order_status_' . $status, array( $this, 'handle_voucher_withdrawal' ), 10, 1 );

					// For 'refunded' also hook the refund object so PARTIAL refunds, which never
					// transition the order to 'refunded', deactivate only the refunded vouchers. A full
					// refund fires both hooks; the per-unit withdrawn flag dedupes so no voucher is counted twice.
					if ( 'refunded' === $status ) {
						add_action( 'woocommerce_order_refunded', array( $this, 'handle_voucher_withdrawal_refund' ), 10, 2 );
					}
				}
			}
		}
	}

	/**
	 * Process a voucher order.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function process_voucher_order( $order_id ): void {
		$order = $this->wp_voucher_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->error( "Order not found: {$order_id}" );
			return;
		}

		$has_vouchers = false;

		foreach ( $order->get_items() as $item ) {
			/**
			 * WooCommerce order item object.
			 *
			 * @var \WC_Order_Item_Product $item
			 */
			$product = $item->get_product();

			$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			if ( get_post_meta( $product_id, '_leat_voucher_promotion_uuid', true ) ) {
				$has_vouchers = true;
				$this->logger->info(
					"Found voucher product in order: {$product_id}",
					array(
						'product_id' => $product_id,
						'order_id'   => $order_id,
					),
					true
				);
				break;
			}
		}

		if ( ! $has_vouchers ) {
			$this->logger->info(
				"No vouchers found in order {$order_id}, skipping processing",
				array(
					'order_id' => $order_id,
				),
				true
			);
			return;
		}

		$this->logger->info( "Starting to process voucher order: {$order_id}", array( 'order_id' => $order_id ), true );

		// Each voucher is created remotely, and the created flag is only written once they all are.
		// Without a lock, two requests that both pass the check below (a gateway webhook and the
		// customer's return, say) create the vouchers twice.
		$resource = 'voucher-order:' . $order_id;
		$handle   = $this->operation_lock->acquire( $resource );

		if ( null === $handle ) {
			$this->logger->info(
				"Voucher processing already in progress for order {$order_id}, skipping.",
				array( 'order_id' => $order_id ),
				true
			);
			return;
		}

		try {
			$this->process_voucher_order_locked( (int) $order_id );
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Create the vouchers of an order while holding its lock.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	private function process_voucher_order_locked( int $order_id ): void {
		// Load the order again: another request may have finished it while this one waited.
		$order = $this->wp_voucher_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->error( "Order not found: {$order_id}" );
			return;
		}

		$vouchers_created = $order->get_meta( WCOrders::VOUCHER_CREATED, true );
		$this->logger->info( "Vouchers already created for order {$order_id}: " . ( $vouchers_created ? 'yes' : 'no' ), array(), true );

		if ( $vouchers_created ) {
			$this->logger->info(
				'Vouchers already created for order',
				array(
					'order_id' => $order_id,
				),
				true
			);
			OrderNotes::add_warning( $order, 'Attempted to process vouchers again, but they were already created.' );
			return;
		}

		// Use the billing email for voucher contact association.
		$billing_email = $order->get_billing_email();
		$contact_uuid  = null;

		if ( ! empty( $billing_email ) ) {
			try {
				$contact = $this->leat_contact_repository->find_or_create( $billing_email );
			} catch ( \Exception $e ) {
				// Uncaught, this ends WooCommerce's status change early: other plugins' hooks and the
				// order email after it never run. Nothing was created yet, so the order can be retried.
				$this->logger->error(
					"Error finding or creating contact for voucher order {$order_id}: " . $e->getMessage(),
					array( 'order_id' => $order_id )
				);
				OrderNotes::add_error(
					$order,
					__( 'Vouchers were not created: the customer could not be looked up in Leat. Check the Leat connection, then set this order to the voucher trigger status again.', 'leat-crm' )
				);
				return;
			}
			if ( $contact && isset( $contact['uuid'] ) ) {
				$contact_uuid = $contact['uuid'];
				$this->logger->info(
					"Created/found contact for voucher: {$contact_uuid}",
					array(
						'email'        => $billing_email,
						'contact_uuid' => $contact_uuid,
					),
					true
				);
			}
		}

		$items = $this->wp_voucher_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			$this->logger->error( "No items found in order: {$order_id}" );
			return;
		}

		// Vouchers Leat refused this run. Units skipped on purpose, or left for the merchant to check
		// because Leat may already have made them, are not counted: they are never retried
		// automatically, so counting them would only keep the order open forever.
		$outstanding = 0;

		// Vouchers left for the merchant to check, so the order cannot be reported as fully done.
		$unconfirmed = 0;

		foreach ( $items as $item ) {
			$product_id = wc_get_order_item_meta( $item->get_id(), '_product_id', true );
			if ( ! $product_id ) {
				continue;
			}

			$promotion_uuid = $this->wp_voucher_repository->get_promotion_uuid_for_product( $product_id );
			if ( ! $promotion_uuid ) {
				continue;
			}

			// IMPORTANT: Use $item->get_product() to get the actual product (variation or simple).
			// Using wc_get_product( $product_id ) returns the parent for variations!
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$units = $this->units_to_request( $order, $item, (int) $item->get_quantity(), $product->get_name(), $unconfirmed );
			if ( empty( $units ) ) {
				continue;
			}

			// Add note about starting to create vouchers.
			OrderNotes::add(
				$order,
				sprintf(
					// translators: 1: number of vouchers being created, 2: product name.
					__( 'Starting to create %1$d voucher(s) for %2$s.', 'leat-crm' ),
					count( $units ),
					$product->get_name()
				)
			);

			foreach ( $units as $i ) {
				// Check if promotional mode is enabled for this product.
				$use_regular_price = get_post_meta( $product_id, '_leat_voucher_use_regular_price', true );
				$is_promotional    = ( 'yes' === $use_regular_price );

				// Record the request before it leaves: if this run dies before the answer is stored,
				// the record is what tells the next run that Leat may already have created the voucher.
				// No record exists yet, so a failed write means nothing would mark this request: it is
				// not sent, because a lost answer could then not be told apart from a request never made.
				if ( ! wc_update_order_item_meta( $item->get_id(), WCOrders::VOUCHER_ATTEMPT . '_' . $i, time() ) ) {
					$this->logger->error(
						"Voucher {$i} of item #{$item->get_id()} was not requested: its attempt record could not be written.",
						array( 'order_id' => $order_id )
					);
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: product name.
							__( 'Could not start a voucher for %1$s: the request could not be recorded first, so it was not sent to Leat. It will be tried again the next time the order reaches the voucher status.', 'leat-crm' ),
							$product->get_name()
						)
					);
					++$outstanding;
					continue;
				}

				$attempt      = $this->create_voucher( $promotion_uuid, $contact_uuid, $billing_email );
				$voucher_data = $attempt['voucher'];
				if ( ! $voucher_data || ! isset( $voucher_data['uuid'] ) ) {
					if ( $attempt['definite_failure'] ) {
						// Leat refused the request, so no voucher exists and the unit can be requested again.
						wc_delete_order_item_meta( $item->get_id(), WCOrders::VOUCHER_ATTEMPT . '_' . $i );
						OrderNotes::add_error(
							$order,
							sprintf(
								// translators: 1: product name.
								__( 'Failed to create voucher for %1$s.', 'leat-crm' ),
								$product->get_name()
							)
						);
						++$outstanding;
					} else {
						// The answer was lost or unreadable: the attempt record stays, so this unit is never requested again.
						wc_update_order_item_meta( $item->get_id(), WCOrders::VOUCHER_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
						++$unconfirmed;
						OrderNotes::add_error(
							$order,
							sprintf(
								// translators: 1: product name.
								__( 'Leat did not confirm the voucher for %1$s, and may already have created it. It will not be tried again automatically. Check the contact\'s vouchers in Leat and add the voucher by hand if it is missing.', 'leat-crm' ),
								$product->get_name()
							)
						);
					}
					continue;
				}

				$voucher_uuid = $voucher_data['uuid'];
				$voucher_code = $voucher_data['code'] ?? null;

				if ( ! $attempt['coupon_created'] ) {
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: voucher UUID.
							__( 'Voucher %1$s exists in Leat, but its WooCommerce coupon could not be created, so its code cannot be used in the store yet. Check the Leat log for the reason.', 'leat-crm' ),
							$voucher_uuid
						)
					);
				}

				// Add customer-facing note with the voucher code if available.
				if ( $voucher_code ) {
					OrderNotes::add_customer_note(
						$order,
						sprintf(
							// translators: 1: voucher code.
							__( 'Voucher Code: %s', 'leat-crm' ),
							$voucher_code
						)
					);
				}

				OrderNotes::add_success(
					$order,
					sprintf(
						// translators: 1: voucher UUID, 2: voucher code.
						__( 'Voucher %1$s created successfully (code: %2$s).', 'leat-crm' ),
						$voucher_uuid,
						$voucher_code ? $voucher_code : 'N/A'
					)
				);

				// Store the voucher UUID and code as item meta.
				$uuid_stored = wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_UUID . '_' . $i, $voucher_uuid );
				wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_UUID, $voucher_uuid );
				if ( $uuid_stored ) {
					wc_delete_order_item_meta( $item->get_id(), WCOrders::VOUCHER_ATTEMPT . '_' . $i );
				} else {
					// Leat made the voucher but its UUID was not stored. Keep the record, or the next run would request it again.
					$this->logger->error(
						"Could not store the UUID of voucher {$i} of item #{$item->get_id()}.",
						array( 'order_id' => $order->get_id() )
					);
					wc_update_order_item_meta( $item->get_id(), WCOrders::VOUCHER_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
				}

				if ( $voucher_code ) {
					wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_CODE . '_' . $i, $voucher_code );
					wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_CODE, $voucher_code );
				}

				// Store promotional mode tracking for audit trail.
				if ( $is_promotional ) {
					$amount_paid_in_cents = (int) round( ( $item->get_total() + $item->get_total_tax() ) * 100 );
					wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_PROMOTIONAL_MODE . '_' . $i, 'yes' );
					wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_AMOUNT_PAID . '_' . $i, $amount_paid_in_cents );

					// Calculate and store the discount value (regular price).
					$discount_value = $this->calculate_voucher_discount_value( $product, $item );
					wc_add_order_item_meta( $item->get_id(), WCOrders::VOUCHER_DISCOUNT_VALUE . '_' . $i, $discount_value );
				}
			}
		}

		// Leave the order unflagged so the next trigger retries the missing vouchers. Vouchers
		// that already have a stored UUID are skipped above, so a retry cannot create them twice.
		if ( $outstanding > 0 ) {
			$this->logger->warning(
				"Voucher order {$order_id} still has vouchers to create.",
				array(
					'order_id'    => $order_id,
					'outstanding' => $outstanding,
				)
			);
			OrderNotes::add_error(
				$order,
				sprintf(
					// translators: %d is the number of vouchers still to be created.
					__( '%d voucher(s) could not be created. They will be tried again the next time the order reaches the voucher status.', 'leat-crm' ),
					$outstanding
				)
			);
			return;
		}

		$order->update_meta_data( WCOrders::VOUCHER_CREATED, true );
		$order->save();

		// Not everything was created, and the notes above say what to check: don't claim it was.
		if ( $unconfirmed > 0 ) {
			return;
		}

		OrderNotes::add_success( $order, __( 'Voucher processing completed. Voucher codes are included in the order confirmation email.', 'leat-crm' ) );
	}

	/**
	 * The units of an order line that still need a voucher request.
	 *
	 * Units with a stored voucher UUID are done. A unit with an attempt record but no UUID was
	 * requested and its outcome is unknown, so it is left for the merchant instead of risking a second
	 * voucher. Of the rest, no more are requested than the buyer is still owed: the line's quantity,
	 * less the units refunded, less the units already issued or possibly issued (unknown outcome).
	 *
	 * @param object $order        The order object.
	 * @param object $item         The order line.
	 * @param int    $quantity     The line's quantity.
	 * @param string $product_name The product's name, for notes.
	 * @param int    $unconfirmed  Counts the units left alone for their unknown outcome, added to.
	 * @return int[] The unit numbers, from 1.
	 */
	private function units_to_request( $order, $item, int $quantity, string $product_name, int &$unconfirmed ): array {
		$item_id    = (int) $item->get_id();
		$missing    = array();
		$issued     = 0;
		$unreported = array();

		for ( $i = 1; $i <= $quantity; $i++ ) {
			if ( wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_UUID . '_' . $i, true ) ) {
				// A withdrawn voucher was taken back by a refund that is already subtracted below.
				if ( ! wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_WITHDRAWN . '_' . $i, true ) ) {
					++$issued;
				}
				continue;
			}

			$attempt = wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_ATTEMPT . '_' . $i, true );
			if ( $attempt ) {
				$this->logger->warning(
					"Not retrying voucher {$i} of item #{$item_id}: an earlier request has no known outcome.",
					array( 'order_id' => $order->get_id() )
				);
				// It may well have been issued, so it counts against what the buyer is still owed.
				++$issued;
				++$unconfirmed;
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
					// translators: 1: number of vouchers, 2: product name.
					__( '%1$d voucher(s) for %2$s were requested, but a run that stopped part-way never stored the answer, and Leat may already have created them. They will not be tried again automatically. Check the contact\'s vouchers in Leat and add the vouchers by hand if they are missing.', 'leat-crm' ),
					count( $unreported ),
					$product_name
				)
			);
			foreach ( $unreported as $i ) {
				wc_update_order_item_meta( $item_id, WCOrders::VOUCHER_ATTEMPT . '_' . $i, self::ATTEMPT_UNCONFIRMED );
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
					// translators: 1: number of vouchers, 2: product name.
					__( '%1$d voucher(s) for %2$s were not created and will not be tried again, because the quantity refunded on the line covers them.', 'leat-crm' ),
					count( $missing ),
					$product_name
				)
			);
			return array();
		}

		return array_slice( $missing, 0, $owed );
	}

	/**
	 * Calculate the voucher discount value (for promotional pricing).
	 *
	 * @param \WC_Product            $product The product object.
	 * @param \WC_Order_Item_Product $item    The order item object.
	 * @return int The discount value in cents.
	 */
	private function calculate_voucher_discount_value( $product, $item ): int {
		$item_quantity = max( 1, (int) $item->get_quantity() );

		// A customer-entered amount has no meaningful regular price: use what was paid.
		if ( CustomAmountService::valued_at_paid( $item, $product ) ) {
			$total_including_tax = $item->get_total() + $item->get_total_tax();
			return (int) round( ( $total_including_tax / $item_quantity ) * 100 );
		}

		// Check product setting: should voucher value match regular price or sale price?
		$product_id        = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$use_regular_price = get_post_meta( $product_id, '_leat_voucher_use_regular_price', true );

		// If enabled, use regular price (promotional sale: customer gets full value despite discount).
		if ( 'yes' === $use_regular_price ) {
			$regular_price = null;

			// For variations, get the regular price directly from product meta.
			if ( $product->is_type( 'variation' ) ) {
				$regular_price = get_post_meta( $product->get_id(), '_regular_price', true );

				if ( empty( $regular_price ) || $regular_price <= 0 ) {
					$this->logger->error(
						"Variation {$product->get_id()} has promotional mode enabled but no regular price set.",
						array(
							'variation_id' => $product->get_id(),
							'product_name' => $product->get_name(),
						)
					);
					$regular_price = null;
				}
			} else {
				$regular_price = $product->get_regular_price();
			}

			// If regular price is available, use it with proper tax handling.
			if ( ! empty( $regular_price ) && $regular_price > 0 ) {
				$regular_price_incl_tax = wc_get_price_including_tax(
					$product,
					array(
						'price' => $regular_price,
						'qty'   => 1,
					)
				);

				return (int) round( (float) $regular_price_incl_tax * 100 );
			}
		}

		// Default behavior: use the amount customer actually paid (including tax).
		$total_including_tax = $item->get_total() + $item->get_total_tax();
		return (int) round( ( $total_including_tax / $item_quantity ) * 100 );
	}

	/**
	 * Create a voucher and its corresponding WooCommerce coupon.
	 *
	 * @param string      $promotion_uuid The promotion UUID.
	 * @param string|null $contact_uuid   Optional contact UUID.
	 * @param string|null $billing_email  Optional buyer email the coupon is restricted to.
	 * @return array{voucher: array|null, definite_failure: bool, coupon_created: bool} The voucher data (null
	 *   on failure), whether a failure was certain (only then can the voucher be requested again without
	 *   risking two), and whether the voucher's WooCommerce coupon was created.
	 */
	private function create_voucher( $promotion_uuid, $contact_uuid = null, ?string $billing_email = null ): array {
		try {
			$attempt = $this->leat_voucher_repository->attempt_create_voucher( $promotion_uuid, $contact_uuid );
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error creating voucher: ' . $e->getMessage() );

			// The request was sent, so Leat may have created the voucher.
			return array(
				'voucher'          => null,
				'definite_failure' => false,
				'coupon_created'   => false,
			);
		}

		$voucher = $attempt['voucher'];
		if ( ! $voucher || ! isset( $voucher['uuid'] ) ) {
			// A 2xx answer without a voucher UUID may still have created one.
			return array(
				'voucher'          => null,
				'definite_failure' => $attempt['definite_failure'],
				'coupon_created'   => false,
			);
		}

		try {
			// Create WooCommerce coupon immediately.
			$coupon_created = $this->create_woocommerce_coupon( $voucher, $contact_uuid, $billing_email );
		} catch ( \Exception $e ) {
			// The voucher exists in Leat, so its UUID is still stored and only the coupon is missing.
			$this->logger->error( 'Error creating voucher: ' . $e->getMessage() );
			$coupon_created = false;
		}

		return array(
			'voucher'          => array(
				'uuid' => $voucher['uuid'],
				'code' => $voucher['code'] ?? null,
			),
			'definite_failure' => false,
			'coupon_created'   => $coupon_created,
		);
	}

	/**
	 * Create a WooCommerce coupon for a voucher.
	 *
	 * @param array       $voucher       The voucher data from Leat API.
	 * @param string|null $contact_uuid  Optional contact UUID.
	 * @param string|null $billing_email Optional buyer email the coupon is restricted to.
	 * @return bool Whether the coupon was created.
	 */
	private function create_woocommerce_coupon( array $voucher, ?string $contact_uuid = null, ?string $billing_email = null ): bool {
		try {
			$promotion_uuid = $voucher['promotion']['uuid'] ?? null;
			if ( ! $promotion_uuid ) {
				$this->logger->error( 'Cannot create WooCommerce coupon: missing promotion UUID in voucher data' );
				return false;
			}

			// Get the promotion rule configuration (if it exists in WordPress).
			$formatted_rule = $this->promotion_repository->get_by_uuid( $promotion_uuid );

			if ( $formatted_rule ) {
				// Full coupon creation with promotion rule configuration.
				$voucher_data = array(
					'code'            => $voucher['code'],
					'uuid'            => $voucher['uuid'],
					'name'            => $voucher['name'] ?? '',
					'status'          => $voucher['status'] ?? 'ACTIVE',
					'description'     => $voucher['description'] ?? '',
					'contact_uuid'    => $contact_uuid,
					'billing_email'   => $billing_email,
					'expiration_date' => $voucher['expiration_date'] ?? null,
					'activation_date' => $voucher['activation_date'] ?? null,
					'redeemed_at'     => null,
					'is_redeemed'     => false,
					'promotion'       => $voucher['promotion'],
				);

				$this->coupon_manager->upsert_coupon_for_promotion_rule( $formatted_rule, $voucher_data );
				$this->logger->info( "Created WooCommerce coupon for voucher {$voucher['code']} with promotion rule configuration" );
			} else {
				// Create a basic coupon without promotion rule.
				// The webhook can later update it with full configuration if needed.
				$this->create_basic_woocommerce_coupon( $voucher, $contact_uuid, $billing_email );
				$this->logger->info(
					"Created basic WooCommerce coupon for voucher {$voucher['code']}. " .
					"No promotion rule found for {$promotion_uuid} - coupon has no discount configured."
				);
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error creating WooCommerce coupon: ' . $e->getMessage() );

			return false;
		}
	}

	/**
	 * Create a basic WooCommerce coupon without promotion rule configuration.
	 *
	 * This creates a placeholder coupon that can be updated by the webhook
	 * when it fires with the full promotion rule configuration.
	 *
	 * @param array       $voucher       The voucher data from Leat API.
	 * @param string|null $contact_uuid  Optional contact UUID.
	 * @param string|null $billing_email Optional buyer email the coupon is restricted to.
	 * @return void
	 */
	private function create_basic_woocommerce_coupon( array $voucher, ?string $contact_uuid = null, ?string $billing_email = null ): void {
		$coupon_code = strtoupper( $voucher['code'] );
		$coupon      = Coupons::find_or_create_coupon_by_code( $coupon_code );

		// Ensure the code is set (find_or_create may return empty coupon).
		if ( ! $coupon->get_code() ) {
			$coupon->set_code( $coupon_code );
		}

		// Set basic coupon properties.
		$coupon->set_description(
			sprintf(
				/* translators: %s: The voucher/promotion name */
				__( 'Leat Voucher: %s', 'leat-crm' ),
				$voucher['name'] ?? $voucher['code']
			)
		);

		// Store Leat metadata for later sync/updates.
		$coupon->update_meta_data( '_leat_voucher_uuid', $voucher['uuid'] );
		$coupon->update_meta_data( '_leat_promotion_uuid', $voucher['promotion']['uuid'] ?? '' );

		if ( $contact_uuid ) {
			$coupon->update_meta_data( '_leat_contact_uuid', $contact_uuid );

			// Use billing email if provided (voucher purchase), otherwise fall back to contact's Leat email.
			if ( ! empty( $billing_email ) ) {
				$coupon->set_email_restrictions( array( $billing_email ) );
			} else {
				$contact = $this->leat_contact_repository->get_by_uuid( $contact_uuid );
				if ( $contact && ! empty( $contact['email'] ) ) {
					$coupon->set_email_restrictions( array( $contact['email'] ) );
				}
			}
		}

		// Each voucher can only be used once.
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		$coupon->set_individual_use( true );

		// Set expiration date if available.
		if ( ! empty( $voucher['expiration_date'] ) && $voucher['expiration_date'] instanceof \DateTime ) {
			$coupon->set_date_expires( $voucher['expiration_date']->getTimestamp() );
		}

		$coupon->save();
	}

	/**
	 * Deactivate a WooCommerce coupon by voucher code.
	 *
	 * @param string $voucher_code The voucher code.
	 * @return bool Whether the coupon was deactivated successfully.
	 */
	private function deactivate_woocommerce_coupon( string $voucher_code ): bool {
		try {
			$coupon = Coupons::find_coupon_by_code( $voucher_code );
			if ( ! $coupon || ! $coupon->get_id() ) {
				$this->logger->info( "No WooCommerce coupon found for voucher code {$voucher_code}" );
				return false;
			}

			// Set coupon to draft status (deactivated).
			wp_update_post(
				array(
					'ID'          => $coupon->get_id(),
					'post_status' => 'draft',
				)
			);

			$this->logger->info( "Deactivated WooCommerce coupon for voucher code {$voucher_code}" );
			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( "Error deactivating WooCommerce coupon for {$voucher_code}: " . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Handle voucher withdrawal for refunds.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_voucher_withdrawal_refund( $order_id, $refund_id ): void {
		$order  = $this->wp_voucher_repository->get_order( $order_id );
		$refund = $this->wp_voucher_repository->get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			return;
		}

		$refund_items = $refund->get_items();
		if ( empty( $refund_items ) ) {
			return;
		}

		// Vouchers requested from Leat whose outcome is unknown: no voucher UUID is stored to deactivate.
		$unknown = 0;

		foreach ( $refund_items as $refund_item ) {
			$original_item = $this->find_matching_refunded_order_item( $order, $refund_item );
			if ( ! $original_item ) {
				continue;
			}

			$product_id = wc_get_order_item_meta( $original_item->get_id(), '_product_id', true );
			if ( ! $product_id ) {
				continue;
			}

			$promotion_uuid = $this->wp_voucher_repository->get_promotion_uuid_for_product( $product_id );
			if ( ! $promotion_uuid ) {
				continue;
			}

			// Get the refunded quantity.
			$refunded_qty = abs( $refund_item->get_quantity() );
			if ( $refunded_qty <= 0 ) {
				continue;
			}

			// Deactivate exactly $refunded_qty vouchers, advancing past any an earlier refund already
			// deactivated. A refund line carries only a product and a quantity, never WHICH units, and each
			// woocommerce_order_refunded firing reports only THIS refund's quantity. Counting from 1 every
			// time re-hit voucher 1 on each qty-1 refund and never reached the others. Count each attempt
			// (not just successes): a failed voucher stays recoverable but still uses up this refund's quota.
			$line_quantity = (int) $original_item->get_quantity();
			$attempted     = 0;
			for ( $i = 1; $i <= $line_quantity && $attempted < $refunded_qty; $i++ ) {
				if ( $this->withdraw_voucher( $order, (int) $original_item->get_id(), $i, true ) ) {
					++$attempted;
				} elseif ( $this->has_unknown_outcome( (int) $original_item->get_id(), $i ) ) {
					++$unknown;
				}
			}
		}
		$this->note_unknown_vouchers( $order, $unknown );
	}

	/**
	 * Find the matching order item for a refund item.
	 *
	 * WooCommerce records which order line a refund line refunds. Several lines can share a
	 * product (two variations of one variable product, or one product on two lines), so the
	 * product alone would pick the first of them, whichever was refunded.
	 *
	 * @param object $order       The order object.
	 * @param object $refund_item The refund item object.
	 * @return object|null The matching order item or null if not found.
	 */
	private function find_matching_refunded_order_item( $order, $refund_item ): ?object {
		$refunded_item_id = (int) wc_get_order_item_meta( $refund_item->get_id(), '_refunded_item_id', true );
		if ( $refunded_item_id <= 0 ) {
			$this->logger->warning( "Could not find original item ID (_refunded_item_id) for refund item #{$refund_item->get_id()}." );
			return null;
		}

		foreach ( $order->get_items() as $item ) {
			if ( (int) $item->get_id() === $refunded_item_id ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Handle voucher withdrawal for order status changes.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function handle_voucher_withdrawal( $order_id ): void {
		$order = $this->wp_voucher_repository->get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$items = $this->wp_voucher_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			return;
		}

		// Vouchers requested from Leat whose outcome is unknown: no voucher UUID is stored to deactivate.
		$unknown = 0;

		foreach ( $items as $item ) {
			$product_id = wc_get_order_item_meta( $item->get_id(), '_product_id', true );
			if ( ! $product_id ) {
				continue;
			}

			$promotion_uuid = $this->wp_voucher_repository->get_promotion_uuid_for_product( $product_id );
			if ( ! $promotion_uuid ) {
				continue;
			}

			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				if ( ! $this->withdraw_voucher( $order, (int) $item->get_id(), $i, false ) && $this->has_unknown_outcome( (int) $item->get_id(), $i ) ) {
					++$unknown;
				}
			}
		}
		$this->note_unknown_vouchers( $order, $unknown );
	}

	/**
	 * Whether a voucher was requested from Leat but no answer was stored, so Leat may have created it.
	 *
	 * @param int $item_id The order line.
	 * @param int $index   The voucher's position within the line, from 1.
	 * @return bool
	 */
	private function has_unknown_outcome( int $item_id, int $index ): bool {
		return ! wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_UUID . '_' . $index, true )
			&& wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_ATTEMPT . '_' . $index, true );
	}

	/**
	 * Tell the merchant that vouchers with an unknown outcome were not deactivated, once per withdrawal.
	 *
	 * No API call is made for them: with no voucher UUID there is nothing to deactivate.
	 *
	 * @param object $order   The order object.
	 * @param int    $unknown How many such vouchers the withdrawal passed over.
	 * @return void
	 */
	private function note_unknown_vouchers( $order, int $unknown ): void {
		if ( $unknown <= 0 ) {
			return;
		}

		OrderNotes::add_error(
			$order,
			sprintf(
				// translators: %d is the number of vouchers.
				__( 'Leat may have created %d voucher(s) of this order whose answer was never stored, so there is no voucher to deactivate. Check the contact\'s vouchers in Leat and deactivate them by hand.', 'leat-crm' ),
				$unknown
			)
		);
	}

	/**
	 * Deactivate one issued voucher and its WooCommerce coupon, unless an earlier withdrawal already did.
	 *
	 * @param object $order         The order object.
	 * @param int    $item_id       The order line the voucher was issued for.
	 * @param int    $index         The voucher's position within the line, from 1.
	 * @param bool   $due_to_refund Whether a refund (rather than an order status change) withdraws it.
	 * @return bool Whether a deactivation was attempted: false when the voucher was already withdrawn or was never issued.
	 */
	private function withdraw_voucher( $order, int $item_id, int $index, bool $due_to_refund ): bool {
		if ( wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_WITHDRAWN . '_' . $index, true ) ) {
			return false;
		}

		$voucher_uuid = wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_UUID . '_' . $index, true );
		$voucher_code = wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_CODE . '_' . $index, true );

		if ( ! $voucher_uuid ) {
			return false;
		}

		try {
			$deactivated = $this->leat_voucher_repository->deactivate_voucher( $voucher_uuid );

			if ( $deactivated ) {
				$note = $due_to_refund
					? sprintf(
						/* translators: %s: voucher UUID */
						__( 'Voucher %s has been deactivated due to refund.', 'leat-crm' ),
						$voucher_uuid
					)
					: sprintf(
						/* translators: %s: voucher UUID */
						__( 'Voucher %s has been deactivated due to order status change.', 'leat-crm' ),
						$voucher_uuid
					);

				OrderNotes::add_success( $order, $note );

				// Mark withdrawn, so a later refund or status change doesn't count it again.
				wc_add_order_item_meta( $item_id, WCOrders::VOUCHER_WITHDRAWN . '_' . $index, time() );

				// Also deactivate the WooCommerce coupon immediately.
				if ( $voucher_code ) {
					$this->deactivate_woocommerce_coupon( $voucher_code );
				}
			} else {
				$note = sprintf(
					/* translators: %s: voucher UUID */
					__( 'Failed to deactivate voucher %s.', 'leat-crm' ),
					$voucher_uuid
				);

				OrderNotes::add_error( $order, $note );
			}
		} catch ( \Exception $e ) {
			$note = sprintf(
				/* translators: 1: voucher UUID, 2: error message */
				__( 'Error deactivating voucher %1$s: %2$s', 'leat-crm' ),
				$voucher_uuid,
				$e->getMessage()
			);

			OrderNotes::add_error( $order, $note );
		}

		return true;
	}

	/**
	 * Add voucher product tab to WooCommerce product data tabs.
	 *
	 * @param array $tabs The existing tabs.
	 * @return array The modified tabs.
	 */
	public function add_voucher_product_tab( $tabs ): array {
		$tabs['leat_voucher'] = array(
			'label'  => __( 'Leat voucher', 'leat-crm' ),
			'target' => 'leat_voucher_product_data',
			'class'  => array(),
		);
		return $tabs;
	}

	/**
	 * Add voucher promotion settings to WooCommerce product data panels.
	 *
	 * @return void
	 */
	public function add_voucher_promotion_settings(): void {
		global $post;

		// Verify user permissions.
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		wp_nonce_field( 'leat_voucher_promotion_settings', 'leat_voucher_promotion_nonce' );

		echo '<div id="' . esc_attr( 'leat_voucher_product_data' ) . '" class="panel woocommerce_options_panel">';

		$promotions = $this->leat_voucher_repository->list_promotions();
		$stored     = (string) get_post_meta( $post->ID, '_leat_voucher_promotion_uuid', true );

		LeatChoiceField::render_unavailable_notice( $promotions );
		woocommerce_wp_select(
			array(
				'id'          => '_leat_voucher_promotion_uuid',
				'label'       => esc_html__( 'Voucher Promotion', 'leat-crm' ),
				'description' => esc_html__( 'Select the promotion this voucher product is connected to', 'leat-crm' ),
				'desc_tip'    => true,
				'options'     => LeatChoiceField::options( $promotions, $stored, esc_html__( 'Select a promotion', 'leat-crm' ) ),
				'value'       => esc_attr( $stored ),
			)
		);

		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => '_leat_voucher_use_regular_price',
				'label'       => esc_html__( 'Enable Sale Price', 'leat-crm' ),
				'description' => wp_kses_post(
					__( '<strong>How it works:</strong> When you enable this option and set a sale price, the voucher discount value will be based on the <em>regular price</em> instead of the sale price.', 'leat-crm' ) . '<br><br>' .
					'<strong>' . __( 'Example:', 'leat-crm' ) . '</strong> ' .
					__( '50€ regular price, 25€ sale price → Customer pays 25€, receives a voucher worth 50€ discount.', 'leat-crm' ) . '<br><br>' .
					'<strong>' . __( 'When to use:', 'leat-crm' ) . '</strong> ' . __( 'Only enable this if you want to run promotional sales where customers receive more value than they pay.', 'leat-crm' ) . '<br><br>' .
					'<span style="color: #d63638;">⚠️ <strong>' . __( 'Important:', 'leat-crm' ) . '</strong></span> ' .
					__( 'If you use accounting or tax software that syncs WooCommerce orders, be aware that the revenue (25€) won\'t match the voucher value (50€). The difference must be tracked as a promotional expense.', 'leat-crm' )
				),
				'desc_tip'    => false,
				'value'       => get_post_meta( $post->ID, '_leat_voucher_use_regular_price', true ),
			)
		);
		echo '</div>';

		// Add JavaScript to control sale price field visibility based on checkbox state.
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			var $checkbox = $('#_leat_voucher_use_regular_price');

			// Function to toggle sale price visibility for both simple and variable products.
			function toggleVoucherSalePriceVisibility() {
				var promotionUuid = $('#_leat_voucher_promotion_uuid').val();

				// Only control visibility if this is a voucher product.
				if (promotionUuid && promotionUuid !== '') {
					if ($checkbox.is(':checked')) {
						// Simple product sale price fields.
						$('._sale_price_field').show();
						$('.sale_price_dates_fields').show();

						// Variable product sale price fields.
						$('[id^="variable_sale_price"]').closest('.form-row').show();
					} else {
						// Simple product sale price fields.
						$('._sale_price_field').hide();
						$('.sale_price_dates_fields').hide();

						// Variable product sale price fields.
						$('[id^="variable_sale_price"]').closest('.form-row').hide();
					}
				}
			}

			// Initial state.
			toggleVoucherSalePriceVisibility();

			// Watch for checkbox changes.
			$checkbox.on('change', toggleVoucherSalePriceVisibility);

			// Watch for promotion selection changes.
			$('#_leat_voucher_promotion_uuid').on('change', toggleVoucherSalePriceVisibility);

			// Watch for variation changes (when variations are loaded or added)
			$('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', function() {
				toggleVoucherSalePriceVisibility();
			});
		});
		</script>
		<?php

		echo '</div>';
	}

	/**
	 * Save voucher promotion settings from WooCommerce product meta.
	 *
	 * @param int $post_id The post ID.
	 * @return void
	 */
	public function save_voucher_promotion_settings( $post_id ): void {
		if ( ! isset( $_POST['leat_voucher_promotion_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leat_voucher_promotion_nonce'] ) ), 'leat_voucher_promotion_settings' )
		) {
			return;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$promotion_uuid = isset( $_POST['_leat_voucher_promotion_uuid'] )
			? sanitize_text_field( wp_unslash( $_POST['_leat_voucher_promotion_uuid'] ) )
			: '';

		$this->wp_voucher_repository->save_promotion_uuid_for_product( $post_id, $promotion_uuid );

		// Save the "use regular price" setting.
		$use_regular_price = isset( $_POST['_leat_voucher_use_regular_price'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_leat_voucher_use_regular_price', $use_regular_price );
	}

	/**
	 * Format voucher meta display in WooCommerce orders.
	 *
	 * @param string $display_value The display value.
	 * @param object $meta          The meta object.
	 * @param object $item          The item object (unused but required by filter signature).
	 * @return string The formatted display value.
	 */
	public function format_voucher_meta_display( $display_value, $meta, $item ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( WCOrders::VOUCHER_UUID === $meta->key || strpos( $meta->key, WCOrders::VOUCHER_UUID ) === 0 ) {
			$display_value = sprintf(
				'<code>%s</code>',
				esc_html( $meta->value )
			);
		}

		if ( WCOrders::VOUCHER_CODE === $meta->key || strpos( $meta->key, WCOrders::VOUCHER_CODE ) === 0 ) {
			$display_value = sprintf(
				'<strong>%s</strong>',
				esc_html( $meta->value )
			);
		}

		return $display_value;
	}

	/**
	 * Add refund field script to WooCommerce order edit screen.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function add_refund_field_script( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$has_voucher = false;
		foreach ( $order->get_items() as $item ) {
			$product_id = wc_get_order_item_meta( $item->get_id(), '_product_id', true );
			if ( $product_id && $this->wp_voucher_repository->get_promotion_uuid_for_product( $product_id ) ) {
				$has_voucher = true;
				break;
			}
		}

		if ( $has_voucher ) {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					$('.refund-actions').before('<div class="leat-voucher-refund-notice"><p><strong><?php esc_html_e( 'Note:', 'leat-crm' ); ?></strong> <?php esc_html_e( 'This order contains vouchers. Refunding will deactivate the voucher(s) if possible.', 'leat-crm' ); ?></p></div>');
				});
			</script>
			<?php
		}
	}

	/**
	 * Add voucher details to order item display in emails and order details.
	 *
	 * @param int       $item_id    The order item ID.
	 * @param object    $item       The order item object.
	 * @param \WC_Order $order      The order object.
	 * @param bool      $plain_text Whether this is plain text email.
	 * @return void
	 */
	public function add_voucher_details_to_order_item( $item_id, $item, $order, $plain_text = false ): void {
		// Collect all voucher codes for this item.
		$codes = array();

		// Check for single voucher code first.
		$voucher_code = wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_CODE, true );

		if ( ! empty( $voucher_code ) ) {
			$codes[] = $voucher_code;
		} else {
			// Check for indexed voucher codes.
			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$code = wc_get_order_item_meta( $item_id, WCOrders::VOUCHER_CODE . '_' . $i, true );
				if ( ! empty( $code ) ) {
					$codes[] = $code;
				}
			}
		}

		if ( empty( $codes ) ) {
			return;
		}

		$is_multiple = count( $codes ) > 1;
		$label       = $is_multiple
			? esc_html__( 'Your Voucher Code(s):', 'leat-crm' )
			: esc_html__( 'Your Voucher Code:', 'leat-crm' );

		if ( $plain_text ) {
			echo "\n";
			echo $label . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			foreach ( $codes as $code ) {
				echo '  - ' . esc_html( $code ) . "\n";
			}
		} else {
			echo '<div class="leat-voucher-codes" style="margin-top: 10px; padding: 10px; background: #f8f8f8; border-left: 3px solid #0073aa;">';
			echo '<strong style="display: block; margin-bottom: 5px;">' . $label . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( $is_multiple ) {
				echo '<ul style="margin: 0; padding-left: 20px;">';
				foreach ( $codes as $code ) {
					echo '<li><code style="font-size: 14px; padding: 2px 6px; background: #fff; border: 1px solid #ddd;">' . esc_html( $code ) . '</code></li>';
				}
				echo '</ul>';
			} else {
				echo '<code style="font-size: 14px; padding: 2px 6px; background: #fff; border: 1px solid #ddd;">' . esc_html( $codes[0] ) . '</code>';
			}
			echo '</div>';
		}
	}
}
