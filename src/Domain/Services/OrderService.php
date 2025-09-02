<?php

namespace Leat\Domain\Services;

use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Infrastructure\Formatters\OrderResultFormatter;
use Leat\Utils\Logger;
use Leat\Domain\Services\ProductService;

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
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatOrderRepositoryInterface $order_repository The order repository.
	 * @param OrderResultFormatter         $result_formatter The result formatter.
	 * @param ProductService               $product_service  The product service.
	 */
	public function __construct( LeatOrderRepositoryInterface $order_repository, OrderResultFormatter $result_formatter, ProductService $product_service ) {
		$this->order_repository = $order_repository;
		$this->result_formatter = $result_formatter;
		$this->product_service  = $product_service;
		$this->logger           = new Logger();
	}



	/**
	 * Process an existing order.
	 *
	 * @param string $order_uuid The order UUID.
	 * @return array|null The formatted response or null on failure.
	 */
	public function process_existing_order( string $order_uuid ): ?array {
		try {
			$response = $this->order_repository->process( $order_uuid );

			if ( ! $response ) {
				$this->logger->error(
					'Failed to process existing order - no response',
					[ 'order_uuid' => $order_uuid ]
				);
				return null;
			}

			return $this->result_formatter->format( $response['data'] );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while processing existing order: ' . $e->getMessage(),
				[ 'order_uuid' => $order_uuid ]
			);
			return null;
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
					[
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					]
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
				[
					'order_id'     => $order->get_id(),
					'contact_uuid' => $contact_uuid,
				]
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
		try {
			// Sync products to Leat before creating the order.
			$products_synced = $this->product_service->sync_order_products( $order );

			if ( ! $products_synced ) {
				$this->logger->error(
					'Failed to sync all products for order',
					[
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					]
				);
				// Continue anyway - some products might have synced successfully.
			}

			// Transform the order to API format.
			$order_data = $this->transform_order( $order, $contact_uuid );

			// Send to API.
			$response = $this->order_repository->create( $order_data );

			if ( ! $response || ! isset( $response['uuid'] ) ) {
				$this->logger->error(
					'Failed to create order',
					[
						'order_id'     => $order->get_id(),
						'contact_uuid' => $contact_uuid,
					]
				);
				return null;
			}

			// Format the order.
			$order_formatter = new \Leat\Infrastructure\Formatters\OrderFormatter();
			return $order_formatter->format( $response );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while creating order: ' . $e->getMessage(),
				[
					'order_id'     => $order->get_id(),
					'contact_uuid' => $contact_uuid,
				]
			);
			return null;
		}
	}

	/**
	 * Transform WooCommerce order to Leat API format.
	 *
	 * @param \WC_Order $order        The WooCommerce order.
	 * @param string    $contact_uuid The contact UUID.
	 * @return array The transformed order data.
	 */
	private function transform_order( \WC_Order $order, string $contact_uuid ): array {
		// Get business profile UUID from settings.
		$business_profile_uuid = get_option( 'leat_business_profile_uuid', get_option( 'leat_shop_uuid', '' ) );

		return [
			'external_identifier'   => 'WC_' . (string) $order->get_id(),
			'reference'             => 'Order #' . $order->get_order_number(),
			'status'                => $this->map_order_status( $order->get_status() ),
			'payment_status'        => $this->map_payment_status( $order ),
			'total_order_amount'    => (int) round( $order->get_total() * 100 ), // Convert to cents.
			'order_amount'          => (int) round( $order->get_subtotal() * 100 ),
			'total_discount_amount' => (int) round( $order->get_total_discount() * 100 ),
			'currency'              => $order->get_currency(),
			'paid_at'               => $order->get_date_paid() ? $order->get_date_paid()->format( 'c' ) : null,
			'completed_at'          => $order->get_date_completed() ? $order->get_date_completed()->format( 'c' ) : null,
			'contact'               => [
				'uuid' => $contact_uuid,
			],
			'business_profile'      => [
				'uuid' => $business_profile_uuid,
			],
			'line_items'            => $this->transform_line_items( $order ),
			'applied_discounts'     => $this->transform_discounts( $order ),
			'charges'               => $this->transform_charges( $order ),
		];
	}

	/**
	 * Map WooCommerce order status to Leat status.
	 *
	 * @param string $wc_status The WooCommerce order status.
	 * @return string The Leat order status.
	 */
	private function map_order_status( string $wc_status ): string {
		$status_map = [
			'pending'    => 'CREATED',
			'processing' => 'PENDING',
			'completed'  => 'COMPLETED',
			'cancelled'  => 'CANCELLED',
			'refunded'   => 'CANCELLED',
			'failed'     => 'CANCELLED',
			'on-hold'    => 'PENDING',
		];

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

		if ( in_array( $order->get_status(), [ 'cancelled', 'refunded', 'failed' ], true ) ) {
			return 'CANCELLED';
		}

		return 'PENDING';
	}

	/**
	 * Transform line items to Leat format.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array The transformed line items.
	 */
	private function transform_line_items( \WC_Order $order ): array {
		$line_items = [];

		foreach ( $order->get_items() as $item_id => $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product = $item->get_product();

			$line_item = [
				'external_identifier' => 'WC_LI_' . $order->get_id() . '_' . $item_id,
				'name'                => $item->get_name(),
				'quantity'            => $item->get_quantity(),
				'price'               => (int) round( $item->get_subtotal() / $item->get_quantity() * 100 ), // Unit price in cents.
				'total_amount'        => (int) round( $item->get_total() * 100 ),
				'discount_amount'     => (int) round( ( $item->get_subtotal() - $item->get_total() ) * 100 ),
			];

			// Add product information if available.
			if ( $product ) {
				$line_item['product'] = [
					'external_identifier' => 'WC_ORDER_' . $order->get_id() . '_PRODUCT_' . $product->get_id(),
					'name'                => $product->get_name(),
				];
			}

			// TODO: Add sub_line_items support for product variations/add-ons.
			$line_item['sub_line_items'] = [];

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
		$discounts = [];

		// Check if discounts are already applied at line item level.
		// When WooCommerce applies coupons to line items, it reduces the item total.
		// We detect this by comparing subtotal vs total for each line item.
		$line_items_have_discounts = false;
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			if ( $item->get_subtotal() != $item->get_total() ) {
				$line_items_have_discounts = true;
				break;
			}
		}

		// If discounts are already applied at line item level, don't add them again
		// as order-level discounts. This prevents double discount application.
		if ( $line_items_have_discounts ) {
			$this->logger->info(
				'Skipping order-level discounts as they are already applied to line items',
				[
					'order_id'       => $order->get_id(),
					'discount_total' => $order->get_discount_total(),
				]
			);
			return $discounts;
		}

		// Only add order-level discounts if they haven't been applied to line items.
		// This typically happens with cart-wide coupons that don't target specific products.
		foreach ( $order->get_coupon_codes() as $coupon_code ) {
			$coupon = new \WC_Coupon( $coupon_code );

			$discount = [
				'external_identifier' => 'WC_ORDER_' . $order->get_id() . '_' . $coupon_code,
				'name'                => $coupon_code,
				'amount'              => (int) round( $order->get_discount_total() * 100 ), // Total discount in cents.
				'type'                => $coupon->is_type( 'percent' ) ? 'PERCENTAGE' : 'ABSOLUTE',
				'value'               => $coupon->get_amount(),
				'applied_to'          => 'ORDER',
				'line_items'          => [],
				'sub_line_items'      => [],
			];

			$discounts[] = $discount;
		}

		return $discounts;
	}

	/**
	 * Transform charges to Leat format.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array The transformed charges.
	 */
	private function transform_charges( \WC_Order $order ): array {
		$charges = [];

		// Add shipping charges.
		if ( $order->get_shipping_total() > 0 ) {
			$charges[] = [
				'external_identifier' => 'WC_SHIPPING_' . $order->get_id(),
				'type'                => 'SHIPPING',
				'name'                => 'Shipping',
				'amount'              => (int) round( $order->get_shipping_total() * 100 ),
				'discount_amount'     => 0,
				'total_amount'        => (int) round( $order->get_shipping_total() * 100 ),
			];
		}

		// Add fees.
		foreach ( $order->get_fees() as $fee_id => $fee ) {
			$charges[] = [
				'external_identifier' => 'WC_FEE_' . $order->get_id() . '_' . $fee_id,
				'type'                => 'CUSTOM',
				'name'                => $fee->get_name(),
				'amount'              => (int) round( $fee->get_total() * 100 ),
				'discount_amount'     => 0,
				'total_amount'        => (int) round( $fee->get_total() * 100 ),
			];
		}

		// Add taxes.
		if ( $order->get_total_tax() > 0 ) {
			$charges[] = [
				'external_identifier' => 'WC_TAX_' . $order->get_id(),
				'type'                => 'CUSTOM',
				'name'                => 'Tax',
				'amount'              => (int) round( $order->get_total_tax() * 100 ),
				'discount_amount'     => 0,
				'total_amount'        => (int) round( $order->get_total_tax() * 100 ),
			];
		}

		return $charges;
	}
}
