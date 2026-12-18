<?php
/**
 * Return formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

/**
 * Formats order return data from API responses.
 *
 * Raw shapes are code-derived from this formatter's own key usage (every key
 * is read with a `??` default, so every key is modelled as optional). Not
 * independently re-verified against the Leat test tenant this session. Only
 * keys the plugin relies on are listed. No LeatOrderReturnRepositoryInterface
 * method returns this formatter's *output* directly (the repository returns
 * raw payloads; formatting happens downstream in
 * Leat\Application\Services\OrderReturnService), so the formatted-output alias
 * lives here rather than on the interface.
 *
 * `format_create_and_process_response()` IS actively used (unlike its
 * order-side counterpart on OrderResultFormatter): both
 * OrderReturnService::process_return() and process_partial_return() call it
 * directly on the raw `create_and_process()` response. Its `result` key is
 * double-nested (`type: "points_transaction"`, `data: {points, new_balance}`).
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatOrderReturnReferenceRaw array{uuid?: string}
 * @phpstan-type LeatOrderReturnLineItemReturnRaw array{
 *   uuid?: string,
 *   quantity?: int,
 *   line_item?: array{uuid?: string}
 * }
 * @phpstan-type LeatOrderReturnSubLineItemReturnRaw array{
 *   uuid?: string,
 *   quantity?: int,
 *   sub_line_item?: array{uuid?: string}
 * }
 * @phpstan-type LeatOrderReturnRaw array{
 *   uuid?: string,
 *   status?: string,
 *   order?: LeatOrderReturnReferenceRaw,
 *   line_item_returns?: list<LeatOrderReturnLineItemReturnRaw>,
 *   sub_line_item_returns?: list<LeatOrderReturnSubLineItemReturnRaw>
 * }
 * @phpstan-type LeatOrderReturnReference array{uuid: string}
 * @phpstan-type LeatOrderReturnLineItemReturn array{
 *   uuid: string,
 *   quantity: int,
 *   line_item: array{uuid: string}
 * }
 * @phpstan-type LeatOrderReturnSubLineItemReturn array{
 *   uuid: string,
 *   quantity: int,
 *   sub_line_item: array{uuid: string}
 * }
 * @phpstan-type LeatOrderReturn array{
 *   uuid: string,
 *   status: string,
 *   order: LeatOrderReturnReference,
 *   line_item_returns: list<LeatOrderReturnLineItemReturn>,
 *   sub_line_item_returns: list<LeatOrderReturnSubLineItemReturn>
 * }
 * @phpstan-import-type LeatOrderResultRaw from OrderResultFormatter
 * @phpstan-import-type LeatOrderResult from OrderResultFormatter
 */
class ReturnFormatter {

	/**
	 * Format an order return from the API response.
	 *
	 * @param array $return_data The raw return data from the API.
	 * @return LeatOrderReturn The formatted return data.
	 *
	 * @phpstan-param LeatOrderReturnRaw $return_data
	 */
	public function format( array $return_data ): array {
		return array(
			'uuid'                  => $return_data['uuid'] ?? '',
			'status'                => $return_data['status'] ?? '',
			'order'                 => $this->format_order_reference( $return_data['order'] ?? array() ),
			'line_item_returns'     => $this->format_line_item_returns( $return_data['line_item_returns'] ?? array() ),
			'sub_line_item_returns' => $this->format_sub_line_item_returns( $return_data['sub_line_item_returns'] ?? array() ),
		);
	}

	/**
	 * Format order reference.
	 *
	 * @param array $order The order reference data.
	 * @return LeatOrderReturnReference The formatted order reference.
	 *
	 * @phpstan-param LeatOrderReturnReferenceRaw $order
	 */
	private function format_order_reference( array $order ): array {
		return array(
			'uuid' => $order['uuid'] ?? '',
		);
	}

	/**
	 * Format line item returns.
	 *
	 * @param array $line_item_returns The line item returns data.
	 * @return list<LeatOrderReturnLineItemReturn> The formatted line item returns.
	 *
	 * @phpstan-param list<LeatOrderReturnLineItemReturnRaw> $line_item_returns
	 */
	private function format_line_item_returns( array $line_item_returns ): array {
		return array_map(
			function ( $item ) {
				return array(
					'uuid'      => $item['uuid'] ?? '',
					'quantity'  => $item['quantity'] ?? 0,
					'line_item' => array(
						'uuid' => $item['line_item']['uuid'] ?? '',
					),
				);
			},
			$line_item_returns
		);
	}

	/**
	 * Format sub line item returns.
	 *
	 * @param array $sub_line_item_returns The sub line item returns data.
	 * @return list<LeatOrderReturnSubLineItemReturn> The formatted sub line item returns.
	 *
	 * @phpstan-param list<LeatOrderReturnSubLineItemReturnRaw> $sub_line_item_returns
	 */
	private function format_sub_line_item_returns( array $sub_line_item_returns ): array {
		return array_map(
			function ( $item ) {
				return array(
					'uuid'          => $item['uuid'] ?? '',
					'quantity'      => $item['quantity'] ?? 0,
					'sub_line_item' => array(
						'uuid' => $item['sub_line_item']['uuid'] ?? '',
					),
				);
			},
			$sub_line_item_returns
		);
	}

	/**
	 * Format a create-and-process return response which includes both return and result.
	 *
	 * @param array{return?: LeatOrderReturnRaw, result?: LeatOrderResultRaw} $response_data The raw response data from the API.
	 * @return array{return: LeatOrderReturn|array{}, result: LeatOrderResult|array{}} The formatted response data.
	 */
	public function format_create_and_process_response( array $response_data ): array {
		$result_formatter = new OrderResultFormatter();

		return array(
			'return' => isset( $response_data['return'] ) ? $this->format( $response_data['return'] ) : array(),
			'result' => isset( $response_data['result'] ) ? $result_formatter->format( $response_data['result'] ) : array(),
		);
	}
}
