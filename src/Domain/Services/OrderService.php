<?php
/**
 * OrderService.php
 *
 * Service for handling order operations.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Logger;
use Leat\Domain\Services\ProductService;
use Leat\Domain\Services\OrderAmountCalculator;

/**
 * Class OrderService
 *
 * Service for handling order operations.
 *
 * @package Leat\Domain\Services
 */
class OrderService {

	/**
	 * Order repository instance.
	 *
	 * @var LeatOrderRepositoryInterface
	 */
	private $order_repository;

	/**
	 * Order result formatter instance.
	 *
	 * @var OrderResultFormatter
	 */
	private $result_formatter;

	/**
	 * Product service instance.
	 *
	 * @var ProductService
	 */
	private $product_service;

	/**
	 * Order amount calculator instance.
	 *
	 * @var OrderAmountCalculator
	 */
	private $order_amount_calculator;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Store-wide loyalty exclusions.
	 *
	 * Required, not optional: the container's autowiring skips optional parameters.
	 *
	 * @var LoyaltyExclusions
	 */
	private $exclusions;

	/**
	 * Human-readable description of the last create_order()/process_existing_order() failure.
	 *
	 * @var string|null
	 */
	private ?string $last_error = null;

	/**
	 * Get a description of why the last create_order()/process_existing_order() call failed.
	 *
	 * Lets callers surface the underlying API error (e.g. on an order note)
	 * instead of losing it to log rotation.
	 *
	 * @return string|null Null when the last call succeeded.
	 */
	public function get_last_error(): ?string {
		return $this->last_error;
	}

	/**
	 * Constructor.
	 *
	 * @param Logger                       $logger                   The logger instance.
	 * @param LeatOrderRepositoryInterface $order_repository         The order repository.
	 * @param OrderResultFormatter         $result_formatter         The result formatter.
	 * @param ProductService               $product_service          The product service.
	 * @param OrderAmountCalculator        $order_amount_calculator  The order amount calculator.
	 * @param LoyaltyExclusions            $exclusions               Store-wide loyalty exclusions.
	 */
	public function __construct(
		Logger $logger,
		LeatOrderRepositoryInterface $order_repository,
		OrderResultFormatter $result_formatter,
		ProductService $product_service,
		OrderAmountCalculator $order_amount_calculator,
		LoyaltyExclusions $exclusions
	) {
		$this->logger                  = $logger;
		$this->order_repository        = $order_repository;
		$this->result_formatter        = $result_formatter;
		$this->product_service         = $product_service;
		$this->order_amount_calculator = $order_amount_calculator;
		$this->exclusions              = $exclusions;
	}

	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The order UUID.
	 * @return array|null The formatted response or null on failure.
	 */
	public function process_existing_order( string $order_uuid ): ?array {
		$this->last_error = null;

		try {
			$response = $this->order_repository->process( $order_uuid );

			if ( ! $response ) {
				$this->last_error = $this->order_repository->get_last_error();
				$this->logger->error(
					'Failed to process existing order - no response',
					array( 'order_uuid' => $order_uuid )
				);
				return null;
			}

			return $this->result_formatter->format( $response );
		} catch ( \Exception $e ) {
			$this->last_error = $e->getMessage();
			$this->logger->error(
				'Exception while processing existing order: ' . $e->getMessage(),
				array( 'order_uuid' => $order_uuid )
			);
			return null;
		}
	}

	/**
	 * Process an existing order to award its points, and classify Leat's answer.
	 *
	 * Confirmed carries the formatted result as data. An answer that cannot be
	 * formatted is ambiguous, like a lost one: Leat answered, so it may have awarded.
	 *
	 * @param string $order_uuid The order UUID.
	 * @return LoyaltyMutationOutcome
	 */
	public function process_existing_order_with_outcome( string $order_uuid ): LoyaltyMutationOutcome {
		$this->last_error = null;

		$outcome = $this->order_repository->process_with_outcome( $order_uuid );

		if ( ! $outcome->is_confirmed() ) {
			$this->last_error = $outcome->get_message();
			$this->logger->error(
				'Failed to process existing order',
				array(
					'order_uuid' => $order_uuid,
					'outcome'    => $outcome->get_status(),
				)
			);

			return $outcome;
		}

		try {
			return LoyaltyMutationOutcome::confirmed( $this->result_formatter->format( $outcome->get_data() ) );
		} catch ( \Throwable $e ) {
			$this->last_error = $e->getMessage();
			$this->logger->error(
				'Could not read Leat\'s answer to processing an order: ' . $e->getMessage(),
				array( 'order_uuid' => $order_uuid )
			);

			return LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
		}
	}

	/**
	 * Calculate order result without creating it.
	 *
	 * @param \WC_Order $order        The WooCommerce order.
	 * @param string    $contact_uuid The contact UUID.
	 * @return array|null The formatted response or null on failure.
	 */
	public function calculate_order_result( \WC_Order $order, string $contact_uuid ): ?array {
		try {
			// Transform the order to API format.
			$order_data = $this->transform_order( $order, $contact_uuid );

			// Send to API.
			$response = $this->order_repository->calculate( $order_data );

			if ( ! $response || ! isset( $response['data'] ) ) {
				$this->logger->error(
					'Failed to calculate order result',
					array(
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					)
				);
				return null;
			}

			// Format the result.
			if ( isset( $response['data']['result'] ) ) {
				return $this->result_formatter->format( $response['data']['result'] );
			}

			return null;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while calculating order result: ' . $e->getMessage(),
				array(
					'order_id'     => $order->get_id(),
					'contact_uuid' => $contact_uuid,
				)
			);
			return null;
		}
	}

	/**
	 * Create an order without processing it.
	 *
	 * @param \WC_Order $order        The WooCommerce order.
	 * @param string    $contact_uuid The contact UUID.
	 * @return array|null The formatted order or null on failure.
	 */
	public function create_order( \WC_Order $order, string $contact_uuid ): ?array {
		$this->last_error = null;

		try {
			// Sync products to Leat before creating the order.
			$products_synced = $this->product_service->sync_order_products( $order );

			if ( ! $products_synced ) {
				$this->logger->error(
					'Failed to sync all products for order',
					array(
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					)
				);
				// Continue anyway - some products might have synced successfully.
			}

			// The lines that do not earn points are decided once, here, and recorded with the order.
			$excluded_item_ids = $this->excluded_item_ids( $order );

			// So is the Gift Card tender, while gift cards earn when they're bought (#320).
			$tender = $this->tender_reduction( $order, $excluded_item_ids );

			// Transform the order to API format.
			$order_data = $this->transform_order( $order, $contact_uuid, $excluded_item_ids, $tender );

			// Send to API.
			$response = $this->order_repository->create( $order_data );

			if ( ! $response || ! isset( $response['uuid'] ) ) {
				$this->last_error = $this->order_repository->get_last_error();
				$this->logger->error(
					'Failed to create order',
					array(
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					)
				);
				return null;
			}

			// Saved by the caller together with the Loyalty Order UUID. Returns, edits and
			// estimates read it, so a later settings change never changes this order. Every
			// confirmed create replaces it, so a record from an earlier send never outlives it.
			if ( ! empty( $excluded_item_ids ) ) {
				$order->update_meta_data( LoyaltyExclusions::SENT_EXCLUDED_META, $excluded_item_ids );
			} elseif ( '' !== $order->get_meta( LoyaltyExclusions::SENT_EXCLUDED_META ) ) {
				$order->delete_meta_data( LoyaltyExclusions::SENT_EXCLUDED_META );
			}

			if ( null !== $tender ) {
				$order->update_meta_data(
					LoyaltyExclusions::SENT_GIFTCARD_POINTS_META,
					array(
						'mode'      => LoyaltyExclusions::GIFTCARDS_EARN_WHEN_BOUGHT,
						'tender'    => $tender['tender'],
						'base'      => $tender['base'],
						'taken_off' => array_sum( $tender['reductions'] ),
					)
				);
			} elseif ( '' !== $order->get_meta( LoyaltyExclusions::SENT_GIFTCARD_POINTS_META ) ) {
				$order->delete_meta_data( LoyaltyExclusions::SENT_GIFTCARD_POINTS_META );
			}

			// Skipped earlier while excluded, sent now that it is not: the old reason no longer holds.
			if ( '' !== (string) $order->get_meta( LoyaltyExclusions::SKIPPED_META ) ) {
				$order->delete_meta_data( LoyaltyExclusions::SKIPPED_META );
			}

			// Format the order.
			$order_formatter = new \Leat\Infrastructure\Formatters\OrderFormatter();
			return $order_formatter->format( $response );
		} catch ( \Exception $e ) {
			$this->last_error = $e->getMessage();
			$this->logger->error(
				'Exception while creating order: ' . $e->getMessage(),
				array(
					'order_id'     => $order->get_id(),
					'contact_uuid' => $contact_uuid,
				)
			);
			return null;
		}
	}

	/**
	 * The order lines that do not earn points, by the current settings.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return int[] Order item IDs.
	 */
	private function excluded_item_ids( \WC_Order $order ): array {
		return $this->exclusions->current_excluded_item_ids( $order );
	}

	/**
	 * What the order's Gift Card tender takes off each part Leat scores, while gift cards earn when they're bought.
	 *
	 * @param \WC_Order $order             The WooCommerce order.
	 * @param int[]     $excluded_item_ids Order item IDs left out of the Loyalty Order.
	 * @return array{tender: int, base: int, reductions: array<string, int>}|null Null while gift cards earn when they're spent.
	 */
	private function tender_reduction( \WC_Order $order, array $excluded_item_ids ): ?array {
		if ( ! $this->exclusions->giftcards_earn_when_bought() ) {
			return null;
		}

		$tender = GiftcardTenderPoints::tender_of( $order );

		return array(
			'tender'     => $tender['tender'],
			'base'       => $tender['base'],
			'reductions' => GiftcardTenderPoints::allocate( GiftcardTenderPoints::scored_parts( $order, $excluded_item_ids ), $tender['tender'], $tender['base'] ),
		);
	}

	/**
	 * Transform WooCommerce order to Leat API format.
	 *
	 * @param \WC_Order  $order             The WooCommerce order.
	 * @param string     $contact_uuid      The contact UUID.
	 * @param int[]      $excluded_item_ids Order item IDs left out because they do not earn points.
	 * @param array|null $tender            The Gift Card tender to take off (tender_reduction()); null for none.
	 * @return array The transformed order data.
	 */
	private function transform_order( \WC_Order $order, string $contact_uuid, array $excluded_item_ids = array(), ?array $tender = null ): array {
		// Get business profile UUID from settings.
		$business_profile_uuid = get_option( 'leat_business_profile_uuid', get_option( 'leat_shop_uuid', '' ) );

		// Calculate order amount based on configured reward order parts.
		$order_amount = $this->order_amount_calculator->calculate_for_order( $order, $excluded_item_ids );

		$order_amount_cents = (int) round( $order_amount * 100 );
		if ( null !== $tender ) {
			$order_amount_cents = GiftcardTenderPoints::after_tender( $order_amount_cents, $tender['tender'], $tender['base'] );
		}

		$total_order_amount_cents = (int) round( $order->get_total() * 100 );
		$total_discount_cents     = (int) round( $order->get_total_discount() * 100 );

		$this->logger->info(
			'Transforming order for Leat API',
			array(
				'order_id'              => $order->get_id(),
				'order_amount'          => $order_amount_cents,
				'total_order_amount'    => $total_order_amount_cents,
				'total_discount_amount' => $total_discount_cents,
				'currency'              => $order->get_currency(),
			)
		);

		return array(
			'external_identifier'   => 'WC_' . (string) $order->get_id(),
			'reference'             => 'Order #' . $order->get_order_number(),
			'status'                => $this->map_order_status( $order->get_status() ),
			'payment_status'        => $this->map_payment_status( $order ),
			'total_order_amount'    => $total_order_amount_cents,
			'order_amount'          => $order_amount_cents,
			'total_discount_amount' => $total_discount_cents,
			'currency'              => $order->get_currency(),
			'paid_at'               => $order->get_date_paid() ? $order->get_date_paid()->format( 'c' ) : null,
			'completed_at'          => $order->get_date_completed() ? $order->get_date_completed()->format( 'c' ) : null,
			'contact'               => array(
				'uuid' => $contact_uuid,
			),
			'business_profile'      => array(
				'uuid' => $business_profile_uuid,
			),
			'line_items'            => $this->transform_line_items( $order, $excluded_item_ids, $tender['reductions'] ?? array() ),
			'applied_discounts'     => $this->transform_discounts( $order ),
			'charges'               => $this->transform_charges( $order, $tender['reductions'] ?? array() ),
		);
	}

	/**
	 * Map WooCommerce order status to Leat status.
	 *
	 * @param string $wc_status The WooCommerce order status.
	 * @return string The Leat order status.
	 */
	private function map_order_status( string $wc_status ): string {
		$status_map = array(
			'pending'    => 'CREATED',
			'processing' => 'PENDING',
			'completed'  => 'COMPLETED',
			'cancelled'  => 'CANCELLED',
			'refunded'   => 'CANCELLED',
			'failed'     => 'CANCELLED',
			'on-hold'    => 'PENDING',
		);

		return $status_map[ $wc_status ] ?? 'CREATED';
	}

	/**
	 * Map WooCommerce payment status to Leat payment status.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return string The Leat payment status.
	 */
	private function map_payment_status( \WC_Order $order ): string {
		if ( $order->is_paid() ) {
			return 'PAID';
		}

		if ( in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed' ), true ) ) {
			return 'CANCELLED';
		}

		return 'PENDING';
	}

	/**
	 * Transform line items to Leat format.
	 *
	 * Leat computes the order's points from these lines, so a line that does not
	 * earn points is left out. A line's share of the Gift Card tender, while gift cards
	 * earn when they're bought, comes off its total and so off its unit price.
	 *
	 * @param \WC_Order          $order             The WooCommerce order.
	 * @param int[]              $excluded_item_ids Order item IDs to leave out.
	 * @param array<string, int> $reductions        Cents to take off, by GiftcardTenderPoints part key.
	 * @return array The transformed line items.
	 */
	private function transform_line_items( \WC_Order $order, array $excluded_item_ids = array(), array $reductions = array() ): array {
		$line_items = array();
		$excluded   = array_flip( $excluded_item_ids );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( isset( $excluded[ (int) $item_id ] ) ) {
				continue;
			}

			/** The order line item product.
			 *
			 * @var \WC_Order_Item_Product $item
			 * */
			$product = $item->get_product();

			$subtotal_with_tax = $item->get_subtotal() + $item->get_subtotal_tax();
			$total_with_tax    = $item->get_total() + $item->get_total_tax();
			$total_cents       = (int) round( $total_with_tax * 100 ) - ( $reductions[ GiftcardTenderPoints::LINE . (int) $item_id ] ?? 0 );

			$line_item = array(
				'external_identifier' => 'WC_LI_' . $order->get_id() . '_' . $item_id,
				'name'                => $item->get_name(),
				'quantity'            => $item->get_quantity(),
				'price'               => self::unit_price_cents( $total_cents, $item->get_quantity() ),
				'total_amount'        => $total_cents,
				'discount_amount'     => (int) round( ( $subtotal_with_tax - $total_with_tax ) * 100 ),
			);

			if ( $product ) {
				$line_item['product'] = array(
					'external_identifier' => 'WC_' . $product->get_id(),
					'name'                => $product->get_name(),
				);
			}

			// TODO: Add sub_line_items support for product variations/add-ons.
			$line_item['sub_line_items'] = array();

			$line_items[] = $line_item;
		}

		return $line_items;
	}

	/**
	 * Transform discounts to Leat format.
	 *
	 * IMPORTANT: This method prevents double discount application by checking if
	 * discounts are already applied at the line item level. If WooCommerce has
	 * already reduced line item totals (which it does for product-specific coupons),
	 * we skip sending the discount again as an order-level discount to avoid
	 * double deduction in points calculation.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array The transformed discounts.
	 */
	private function transform_discounts( \WC_Order $order ): array {
		$discounts = array();

		// Check if discounts are already applied at line item level.
		// When WooCommerce applies coupons to line items, it reduces the item total.
		// We detect this by comparing subtotal vs total for each line item.
		$line_items_have_discounts = false;
		foreach ( $order->get_items() as $item ) {
			/** The order item product.
			 *
			 *  @var \WC_Order_Item_Product $item
			*/
			if ( $item->get_subtotal() !== $item->get_total() ) {
				$line_items_have_discounts = true;
				break;
			}
		}

		// If discounts are already applied at line item level, don't add them again
		// as order-level discounts. This prevents double discount application.
		if ( $line_items_have_discounts ) {
			$this->logger->info(
				'Skipping order-level discounts as they are already applied to line items',
				array(
					'order_id'       => $order->get_id(),
					'discount_total' => $order->get_discount_total(),
				)
			);
			return $discounts;
		}

		// Only add order-level discounts if they haven't been applied to line items.
		// This typically happens with cart-wide coupons that don't target specific products.
		foreach ( $order->get_coupon_codes() as $coupon_code ) {
			$coupon = new \WC_Coupon( $coupon_code );

			$discount = array(
				'external_identifier' => 'WC_ORDER_' . $order->get_id() . '_' . $coupon_code,
				'name'                => $coupon_code,
				'amount'              => (int) round( $order->get_discount_total() * 100 ), // Total discount in cents.
				'type'                => $coupon->is_type( 'percent' ) ? 'PERCENTAGE' : 'ABSOLUTE',
				'value'               => $coupon->get_amount(),
				'applied_to'          => 'ORDER',
				'line_items'          => array(),
				'sub_line_items'      => array(),
			);

			$discounts[] = $discount;
		}

		return $discounts;
	}

	/**
	 * Transform charges to Leat format.
	 *
	 * A charge's share of the Gift Card tender, while gift cards earn when they're bought,
	 * comes off its total: Leat scores charges too.
	 *
	 * @param \WC_Order          $order      The WooCommerce order.
	 * @param array<string, int> $reductions Cents to take off, by GiftcardTenderPoints part key.
	 * @return array The transformed charges.
	 */
	private function transform_charges( \WC_Order $order, array $reductions = array() ): array {
		$charges = array();

		// Add shipping charges (incl. tax).
		if ( $order->get_shipping_total() > 0 ) {
			$shipping_with_tax = $order->get_shipping_total() + $order->get_shipping_tax();

			$charges[] = array(
				'external_identifier' => 'WC_SHIPPING_' . $order->get_id(),
				'type'                => 'SHIPPING',
				'name'                => 'Shipping',
				'amount'              => (int) round( $shipping_with_tax * 100 ),
				'discount_amount'     => 0,
				'total_amount'        => (int) round( $shipping_with_tax * 100 ) - ( $reductions[ GiftcardTenderPoints::SHIPPING ] ?? 0 ),
			);
		}

		// Add fees (incl. tax).
		foreach ( $order->get_fees() as $fee_id => $fee ) {
			$fee_with_tax = $fee->get_total() + $fee->get_total_tax();

			$charges[] = array(
				'external_identifier' => 'WC_FEE_' . $order->get_id() . '_' . $fee_id,
				'type'                => 'CUSTOM',
				'name'                => $fee->get_name(),
				'amount'              => (int) round( $fee_with_tax * 100 ),
				'discount_amount'     => 0,
				'total_amount'        => (int) round( $fee_with_tax * 100 ) - ( $reductions[ GiftcardTenderPoints::FEE . $fee_id ] ?? 0 ),
			);
		}

		// Tax is included in line items and charges above (incl. tax amounts).
		// No separate tax charge needed.

		return $charges;
	}

	/**
	 * The unit price Leat is sent for a line: what one unit cost after discounts, incl. tax, in cents.
	 *
	 * Leat values a returned unit at this price and refuses a return once that exceeds what is left
	 * of the line's total. With the undiscounted price, the last unit of every discounted line (and
	 * any line discounted below one unit's price) could never be taken back, so a full refund of a
	 * discounted order left its points with the customer. The discounted price makes every unit
	 * returnable, and a partial refund takes back its share. Rounded down, so the units never add up
	 * to more than the line's total. Leat still awards points on the order's amount, and
	 * `discount_amount` keeps the line's discount (checked live: the award is unchanged).
	 *
	 * @param int       $total_cents The line's total after discounts, incl. tax, in cents.
	 * @param int|float $quantity    The line's quantity, as sent to Leat (may be fractional).
	 * @return int
	 */
	public static function unit_price_cents( int $total_cents, $quantity ): int {
		$total    = max( 0, $total_cents );
		$quantity = is_numeric( $quantity ) ? (float) $quantity : 0.0;

		if ( $quantity <= 0 ) {
			return $total;
		}

		if ( floor( $quantity ) === $quantity ) {
			return intdiv( $total, (int) $quantity );
		}

		// A fractional quantity (2.5 units), the same one sent to Leat: still never more than the total.
		$price = (int) floor( $total / $quantity );
		while ( $price > 0 && $price * $quantity > $total ) {
			--$price;
		}

		return $price;
	}
}
