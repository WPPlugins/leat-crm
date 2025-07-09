<?php

namespace Leat\Infrastructure\Formatters;

/**
 * Class ReturnFormatter
 *
 * Formats order return data from API responses.
 *
 * @package Leat\Infrastructure\Formatters
 */
class ReturnFormatter {

	/**
	 * Format an order return from the API response.
	 *
	 * @param array $return_data The raw return data from the API.
	 * @return array The formatted return data.
	 */
	public function format( array $return_data ): array {
		return [
			'uuid'                   => $return_data['uuid'] ?? '',
			'status'                 => $return_data['status'] ?? '',
			'order'                  => $this->format_order_reference( $return_data['order'] ?? [] ),
			'line_item_returns'      => $this->format_line_item_returns( $return_data['line_item_returns'] ?? [] ),
			'sub_line_item_returns'  => $this->format_sub_line_item_returns( $return_data['sub_line_item_returns'] ?? [] ),
		];
	}

	/**
	 * Format order reference.
	 *
	 * @param array $order The order reference data.
	 * @return array The formatted order reference.
	 */
	private function format_order_reference( array $order ): array {
		return [
			'uuid' => $order['uuid'] ?? '',
		];
	}

	/**
	 * Format line item returns.
	 *
	 * @param array $line_item_returns The line item returns data.
	 * @return array The formatted line item returns.
	 */
	private function format_line_item_returns( array $line_item_returns ): array {
		return array_map(
			function ( $item ) {
				return [
					'uuid'      => $item['uuid'] ?? '',
					'quantity'  => $item['quantity'] ?? 0,
					'line_item' => [
						'uuid' => $item['line_item']['uuid'] ?? '',
					],
				];
			},
			$line_item_returns
		);
	}

	/**
	 * Format sub line item returns.
	 *
	 * @param array $sub_line_item_returns The sub line item returns data.
	 * @return array The formatted sub line item returns.
	 */
	private function format_sub_line_item_returns( array $sub_line_item_returns ): array {
		return array_map(
			function ( $item ) {
				return [
					'uuid'          => $item['uuid'] ?? '',
					'quantity'      => $item['quantity'] ?? 0,
					'sub_line_item' => [
						'uuid' => $item['sub_line_item']['uuid'] ?? '',
					],
				];
			},
			$sub_line_item_returns
		);
	}

	/**
	 * Format a create-and-process return response which includes both return and result.
	 *
	 * @param array $response_data The raw response data from the API.
	 * @return array The formatted response data.
	 */
	public function format_create_and_process_response( array $response_data ): array {
		$result_formatter = new OrderResultFormatter();

		return [
			'return' => isset( $response_data['return'] ) ? $this->format( $response_data['return'] ) : [],
			'result' => isset( $response_data['result'] ) ? $result_formatter->format( $response_data['result'] ) : [],
		];
	}
}