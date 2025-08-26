<?php

namespace Leat\Infrastructure\Formatters;

/**
 * Class OrderResultFormatter
 *
 * Formats order result data from API responses.
 *
 * @package Leat\Infrastructure\Formatters
 */
class OrderResultFormatter {

	/**
	 * Format an order result from the API response.
	 *
	 * @param array $result_data The raw result data from the API.
	 * @return array The formatted result data.
	 */
	public function format( array $result_data ): array {
		$type = $result_data['type'] ?? '';

		$formatted = [
			'type' => $type,
		];

		// Handle different result types.
		switch ( $type ) {
			case 'points_transaction':
			case 'POINTS_TRANSACTION':
				if ( isset( $result_data['data']['points'] ) ) {
					$formatted['data'] = [
						'points'      => $result_data['data']['points'] ?? 0,
						'new_balance' => $result_data['data']['new_balance'] ?? 0,
					];
				}
				break;

			case 'prepaid_transaction':
			case 'PREPAID_TRANSACTION':
				// Future implementation for prepaid transactions.
				$formatted['amount'] = $result_data['amount'] ?? 0;
				$formatted['data']   = $result_data['data'] ?? [];
				break;

			default:
				// For unknown types, pass through the data.
				$formatted['data'] = $result_data['data'] ?? [];
				break;
		}

		return $formatted;
	}

	/**
	 * Format a create-and-process response which includes both order and result.
	 *
	 * @param array $response_data The raw response data from the API.
	 * @return array The formatted response data.
	 */
	public function format_create_and_process_response( array $response_data ): array {
		$order_formatter = new OrderFormatter();

		return [
			'order'  => isset( $response_data['order'] ) ? $order_formatter->format( $response_data['order'] ) : [],
			'result' => isset( $response_data['result'] ) ? $this->format( $response_data['result'] ) : [],
		];
	}
}
