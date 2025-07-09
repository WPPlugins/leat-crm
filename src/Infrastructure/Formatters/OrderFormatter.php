<?php

namespace Leat\Infrastructure\Formatters;

/**
 * Class OrderFormatter
 *
 * Formats order data from API responses.
 *
 * @package Leat\Infrastructure\Formatters
 */
class OrderFormatter {

	/**
	 * Format an order from the API response.
	 *
	 * @param array $order_data The raw order data from the API.
	 * @return array The formatted order data.
	 */
	public function format( array $order_data ): array {
		return [
			'uuid'                          => $order_data['uuid'] ?? '',
			'external_identifier'           => $order_data['external_identifier'] ?? '',
			'reference'                     => $order_data['reference'] ?? '',
			'status'                        => $order_data['status'] ?? '',
			'payment_status'                => $order_data['payment_status'] ?? '',
			'currency'                      => $order_data['currency'] ?? '',
			'formatted_total_order_amount'  => $order_data['formatted_total_order_amount'] ?? '',
			'order_amount'                  => $order_data['order_amount'] ?? 0,
			'total_charges_amount'          => $order_data['total_charges_amount'] ?? 0,
			'total_discount_amount'         => $order_data['total_discount_amount'] ?? 0,
			'total_order_amount'            => $order_data['total_order_amount'] ?? 0,
			'paid_at'                       => $order_data['paid_at'] ?? null,
			'completed_at'                  => $order_data['completed_at'] ?? null,
			'created_at'                    => $order_data['created_at'] ?? null,
			'updated_at'                    => $order_data['updated_at'] ?? null,
			'contact'                       => $this->format_contact( $order_data['contact'] ?? [] ),
			'business_profile'              => $this->format_business_profile( $order_data['business_profile'] ?? [] ),
			'line_items'                    => $this->format_line_items( $order_data['line_items'] ?? [] ),
			'applied_discounts'             => $this->format_applied_discounts( $order_data['applied_discounts'] ?? [] ),
			'charges'                       => $this->format_charges( $order_data['charges'] ?? [] ),
		];
	}

	/**
	 * Format contact data.
	 *
	 * @param array $contact The contact data.
	 * @return array The formatted contact data.
	 */
	private function format_contact( array $contact ): array {
		return [
			'uuid'  => $contact['uuid'] ?? '',
			'email' => $contact['email'] ?? '',
		];
	}

	/**
	 * Format business profile data.
	 *
	 * @param array $business_profile The business profile data.
	 * @return array The formatted business profile data.
	 */
	private function format_business_profile( array $business_profile ): array {
		return [
			'uuid' => $business_profile['uuid'] ?? '',
			'name' => $business_profile['name'] ?? '',
		];
	}

	/**
	 * Format line items.
	 *
	 * @param array $line_items The line items data.
	 * @return array The formatted line items.
	 */
	private function format_line_items( array $line_items ): array {
		return array_map(
			function ( $item ) {
				return [
					'uuid'                => $item['uuid'] ?? '',
					'external_identifier' => $item['external_identifier'] ?? '',
					'name'                => $item['name'] ?? '',
					'quantity'            => $item['quantity'] ?? 0,
					'price'               => $item['price'] ?? 0,
					'total_amount'        => $item['total_amount'] ?? 0,
					'discount_amount'     => $item['discount_amount'] ?? 0,
					'product'             => $this->format_product( $item['product'] ?? [] ),
					'sub_line_items'      => $this->format_sub_line_items( $item['sub_line_items'] ?? [] ),
				];
			},
			$line_items
		);
	}

	/**
	 * Format sub line items.
	 *
	 * @param array $sub_line_items The sub line items data.
	 * @return array The formatted sub line items.
	 */
	private function format_sub_line_items( array $sub_line_items ): array {
		return array_map(
			function ( $item ) {
				return [
					'uuid'                => $item['uuid'] ?? '',
					'external_identifier' => $item['external_identifier'] ?? '',
					'name'                => $item['name'] ?? '',
					'quantity'            => $item['quantity'] ?? 0,
					'price'               => $item['price'] ?? 0,
					'total_amount'        => $item['total_amount'] ?? 0,
					'discount_amount'     => $item['discount_amount'] ?? 0,
					'product'             => $this->format_product( $item['product'] ?? [] ),
				];
			},
			$sub_line_items
		);
	}

	/**
	 * Format product data.
	 *
	 * @param array $product The product data.
	 * @return array The formatted product data.
	 */
	private function format_product( array $product ): array {
		return [
			'external_identifier' => $product['external_identifier'] ?? '',
			'name'                => $product['name'] ?? '',
		];
	}

	/**
	 * Format applied discounts.
	 *
	 * @param array $applied_discounts The applied discounts data.
	 * @return array The formatted applied discounts.
	 */
	private function format_applied_discounts( array $applied_discounts ): array {
		return array_map(
			function ( $discount ) {
				return [
					'uuid'                => $discount['uuid'] ?? '',
					'external_identifier' => $discount['external_identifier'] ?? '',
					'name'                => $discount['name'] ?? '',
					'amount'              => $discount['amount'] ?? 0,
					'type'                => $discount['type'] ?? '',
					'value'               => $discount['value'] ?? 0,
					'applied_to'          => $discount['applied_to'] ?? '',
					'line_items'          => $discount['line_items'] ?? [],
					'sub_line_items'      => $discount['sub_line_items'] ?? [],
				];
			},
			$applied_discounts
		);
	}

	/**
	 * Format charges.
	 *
	 * @param array $charges The charges data.
	 * @return array The formatted charges.
	 */
	private function format_charges( array $charges ): array {
		return array_map(
			function ( $charge ) {
				return [
					'external_identifier' => $charge['external_identifier'] ?? '',
					'type'                => $charge['type'] ?? '',
					'name'                => $charge['name'] ?? '',
					'amount'              => $charge['amount'] ?? 0,
					'discount_amount'     => $charge['discount_amount'] ?? 0,
					'total_amount'        => $charge['total_amount'] ?? 0,
				];
			},
			$charges
		);
	}
}