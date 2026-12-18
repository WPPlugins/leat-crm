<?php
/**
 * Order formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

/**
 * Class OrderFormatter
 *
 * Formats order data from API responses.
 *
 * Raw shapes are code-derived from this formatter's own key usage (every key
 * is read with a `??` default, so every key is modelled as optional) and from
 * LeatOrderRepository::create() / create_and_process(), which return this same
 * raw shape verbatim — no repository-level formatting occurs; formatting only
 * happens here. Not independently re-verified against the Leat test tenant this
 * session (unlike the `process()` result shape on LeatOrderResultRaw). Only
 * keys the plugin relies on are listed.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatOrderContactRaw array{uuid?: string, email?: string}
 * @phpstan-type LeatOrderBusinessProfileRaw array{uuid?: string, name?: string}
 * @phpstan-type LeatOrderProductRaw array{external_identifier?: string, name?: string}
 * @phpstan-type LeatOrderSubLineItemRaw array{
 *   uuid?: string,
 *   external_identifier?: string,
 *   name?: string,
 *   quantity?: int,
 *   price?: int,
 *   total_amount?: int,
 *   discount_amount?: int,
 *   product?: LeatOrderProductRaw
 * }
 * @phpstan-type LeatOrderLineItemRaw array{
 *   uuid?: string,
 *   external_identifier?: string,
 *   name?: string,
 *   quantity?: int,
 *   price?: int,
 *   total_amount?: int,
 *   discount_amount?: int,
 *   product?: LeatOrderProductRaw,
 *   sub_line_items?: list<LeatOrderSubLineItemRaw>
 * }
 * @phpstan-type LeatOrderAppliedDiscountRaw array{
 *   uuid?: string,
 *   external_identifier?: string,
 *   name?: string,
 *   amount?: int,
 *   type?: string,
 *   value?: int,
 *   applied_to?: string,
 *   line_items?: array<mixed>,
 *   sub_line_items?: array<mixed>
 * }
 * @phpstan-type LeatOrderChargeRaw array{
 *   external_identifier?: string,
 *   type?: string,
 *   name?: string,
 *   amount?: int,
 *   discount_amount?: int,
 *   total_amount?: int
 * }
 * @phpstan-type LeatOrderRaw array{
 *   uuid?: string,
 *   external_identifier?: string,
 *   reference?: string,
 *   status?: string,
 *   payment_status?: string,
 *   currency?: string,
 *   formatted_total_order_amount?: string,
 *   order_amount?: int,
 *   total_charges_amount?: int,
 *   total_discount_amount?: int,
 *   total_order_amount?: int,
 *   paid_at?: string|null,
 *   completed_at?: string|null,
 *   created_at?: string|null,
 *   updated_at?: string|null,
 *   contact?: LeatOrderContactRaw,
 *   business_profile?: LeatOrderBusinessProfileRaw,
 *   line_items?: list<LeatOrderLineItemRaw>,
 *   applied_discounts?: list<LeatOrderAppliedDiscountRaw>,
 *   charges?: list<LeatOrderChargeRaw>
 * }
 * @phpstan-type LeatOrderContact array{uuid: string, email: string}
 * @phpstan-type LeatOrderBusinessProfile array{uuid: string, name: string}
 * @phpstan-type LeatOrderProduct array{external_identifier: string, name: string}
 * @phpstan-type LeatOrderSubLineItem array{
 *   uuid: string,
 *   external_identifier: string,
 *   name: string,
 *   quantity: int,
 *   price: int,
 *   total_amount: int,
 *   discount_amount: int,
 *   product: LeatOrderProduct
 * }
 * @phpstan-type LeatOrderLineItem array{
 *   uuid: string,
 *   external_identifier: string,
 *   name: string,
 *   quantity: int,
 *   price: int,
 *   total_amount: int,
 *   discount_amount: int,
 *   product: LeatOrderProduct,
 *   sub_line_items: list<LeatOrderSubLineItem>
 * }
 * @phpstan-type LeatOrderAppliedDiscount array{
 *   uuid: string,
 *   external_identifier: string,
 *   name: string,
 *   amount: int,
 *   type: string,
 *   value: int,
 *   applied_to: string,
 *   line_items: array<mixed>,
 *   sub_line_items: array<mixed>
 * }
 * @phpstan-type LeatOrderCharge array{
 *   external_identifier: string,
 *   type: string,
 *   name: string,
 *   amount: int,
 *   discount_amount: int,
 *   total_amount: int
 * }
 * @phpstan-type LeatOrder array{
 *   uuid: string,
 *   external_identifier: string,
 *   reference: string,
 *   status: string,
 *   payment_status: string,
 *   currency: string,
 *   formatted_total_order_amount: string,
 *   order_amount: int,
 *   total_charges_amount: int,
 *   total_discount_amount: int,
 *   total_order_amount: int,
 *   paid_at: string|null,
 *   completed_at: string|null,
 *   created_at: string|null,
 *   updated_at: string|null,
 *   contact: LeatOrderContact,
 *   business_profile: LeatOrderBusinessProfile,
 *   line_items: list<LeatOrderLineItem>,
 *   applied_discounts: list<LeatOrderAppliedDiscount>,
 *   charges: list<LeatOrderCharge>
 * }
 */
class OrderFormatter {

	/**
	 * Format an order from the API response.
	 *
	 * @param array $order_data The raw order data from the API.
	 * @return LeatOrder The formatted order data.
	 *
	 * @phpstan-param LeatOrderRaw $order_data
	 */
	public function format( array $order_data ): array {
		return array(
			'uuid'                         => $order_data['uuid'] ?? '',
			'external_identifier'          => $order_data['external_identifier'] ?? '',
			'reference'                    => $order_data['reference'] ?? '',
			'status'                       => $order_data['status'] ?? '',
			'payment_status'               => $order_data['payment_status'] ?? '',
			'currency'                     => $order_data['currency'] ?? '',
			'formatted_total_order_amount' => $order_data['formatted_total_order_amount'] ?? '',
			'order_amount'                 => $order_data['order_amount'] ?? 0,
			'total_charges_amount'         => $order_data['total_charges_amount'] ?? 0,
			'total_discount_amount'        => $order_data['total_discount_amount'] ?? 0,
			'total_order_amount'           => $order_data['total_order_amount'] ?? 0,
			'paid_at'                      => $order_data['paid_at'] ?? null,
			'completed_at'                 => $order_data['completed_at'] ?? null,
			'created_at'                   => $order_data['created_at'] ?? null,
			'updated_at'                   => $order_data['updated_at'] ?? null,
			'contact'                      => $this->format_contact( $order_data['contact'] ?? array() ),
			'business_profile'             => $this->format_business_profile( $order_data['business_profile'] ?? array() ),
			'line_items'                   => $this->format_line_items( $order_data['line_items'] ?? array() ),
			'applied_discounts'            => $this->format_applied_discounts( $order_data['applied_discounts'] ?? array() ),
			'charges'                      => $this->format_charges( $order_data['charges'] ?? array() ),
		);
	}

	/**
	 * Format contact data.
	 *
	 * @param array $contact The contact data.
	 * @return LeatOrderContact The formatted contact data.
	 *
	 * @phpstan-param LeatOrderContactRaw $contact
	 */
	private function format_contact( array $contact ): array {
		return array(
			'uuid'  => $contact['uuid'] ?? '',
			'email' => $contact['email'] ?? '',
		);
	}

	/**
	 * Format business profile data.
	 *
	 * @param array $business_profile The business profile data.
	 * @return LeatOrderBusinessProfile The formatted business profile data.
	 *
	 * @phpstan-param LeatOrderBusinessProfileRaw $business_profile
	 */
	private function format_business_profile( array $business_profile ): array {
		return array(
			'uuid' => $business_profile['uuid'] ?? '',
			'name' => $business_profile['name'] ?? '',
		);
	}

	/**
	 * Format line items.
	 *
	 * @param array $line_items The line items data.
	 * @return list<LeatOrderLineItem> The formatted line items.
	 *
	 * @phpstan-param list<LeatOrderLineItemRaw> $line_items
	 */
	private function format_line_items( array $line_items ): array {
		return array_map(
			function ( $item ) {
				return array(
					'uuid'                => $item['uuid'] ?? '',
					'external_identifier' => $item['external_identifier'] ?? '',
					'name'                => $item['name'] ?? '',
					'quantity'            => $item['quantity'] ?? 0,
					'price'               => $item['price'] ?? 0,
					'total_amount'        => $item['total_amount'] ?? 0,
					'discount_amount'     => $item['discount_amount'] ?? 0,
					'product'             => $this->format_product( $item['product'] ?? array() ),
					'sub_line_items'      => $this->format_sub_line_items( $item['sub_line_items'] ?? array() ),
				);
			},
			$line_items
		);
	}

	/**
	 * Format sub line items.
	 *
	 * @param array $sub_line_items The sub line items data.
	 * @return list<LeatOrderSubLineItem> The formatted sub line items.
	 *
	 * @phpstan-param list<LeatOrderSubLineItemRaw> $sub_line_items
	 */
	private function format_sub_line_items( array $sub_line_items ): array {
		return array_map(
			function ( $item ) {
				return array(
					'uuid'                => $item['uuid'] ?? '',
					'external_identifier' => $item['external_identifier'] ?? '',
					'name'                => $item['name'] ?? '',
					'quantity'            => $item['quantity'] ?? 0,
					'price'               => $item['price'] ?? 0,
					'total_amount'        => $item['total_amount'] ?? 0,
					'discount_amount'     => $item['discount_amount'] ?? 0,
					'product'             => $this->format_product( $item['product'] ?? array() ),
				);
			},
			$sub_line_items
		);
	}

	/**
	 * Format product data.
	 *
	 * @param array $product The product data.
	 * @return LeatOrderProduct The formatted product data.
	 *
	 * @phpstan-param LeatOrderProductRaw $product
	 */
	private function format_product( array $product ): array {
		return array(
			'external_identifier' => $product['external_identifier'] ?? '',
			'name'                => $product['name'] ?? '',
		);
	}

	/**
	 * Format applied discounts.
	 *
	 * @param array $applied_discounts The applied discounts data.
	 * @return list<LeatOrderAppliedDiscount> The formatted applied discounts.
	 *
	 * @phpstan-param list<LeatOrderAppliedDiscountRaw> $applied_discounts
	 */
	private function format_applied_discounts( array $applied_discounts ): array {
		return array_map(
			function ( $discount ) {
				return array(
					'uuid'                => $discount['uuid'] ?? '',
					'external_identifier' => $discount['external_identifier'] ?? '',
					'name'                => $discount['name'] ?? '',
					'amount'              => $discount['amount'] ?? 0,
					'type'                => $discount['type'] ?? '',
					'value'               => $discount['value'] ?? 0,
					'applied_to'          => $discount['applied_to'] ?? '',
					'line_items'          => $discount['line_items'] ?? array(),
					'sub_line_items'      => $discount['sub_line_items'] ?? array(),
				);
			},
			$applied_discounts
		);
	}

	/**
	 * Format charges.
	 *
	 * @param array $charges The charges data.
	 * @return list<LeatOrderCharge> The formatted charges.
	 *
	 * @phpstan-param list<LeatOrderChargeRaw> $charges
	 */
	private function format_charges( array $charges ): array {
		return array_map(
			function ( $charge ) {
				return array(
					'external_identifier' => $charge['external_identifier'] ?? '',
					'type'                => $charge['type'] ?? '',
					'name'                => $charge['name'] ?? '',
					'amount'              => $charge['amount'] ?? 0,
					'discount_amount'     => $charge['discount_amount'] ?? 0,
					'total_amount'        => $charge['total_amount'] ?? 0,
				);
			},
			$charges
		);
	}
}
