<?php
/**
 * Order result formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

/**
 * Class OrderResultFormatter
 *
 * Formats order result data from API responses.
 *
 * This is the formatter for the "result" object embedded in both
 * `POST /orders/{uuid}/process` responses (consumed directly, see
 * LeatOrderRepositoryInterface::process()) and the `result` key of
 * `POST /order-returns/create-and-process` responses (consumed via
 * ReturnFormatter::format_create_and_process_response()). The `points_transaction`
 * variant is `type: "points_transaction"`, `data: {points, new_balance}`. The `nothing`
 * variant (Leat booked nothing on this call) is `data: {status: "skipped", reason}` for
 * a process and `data: {message}` for a return. Every variant carries `value` and `label`.
 * `prepaid_transaction` is an aspirational/future
 * branch (per the inline "Future implementation" comment below) never observed
 * live; its shape is left loose. No LeatOrderRepositoryInterface /
 * LeatOrderReturnRepositoryInterface method returns this formatter's *output*
 * directly (they return raw payloads formatted downstream by services), so the
 * formatted-output alias lives here rather than on an interface.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatOrderResultRaw array{
 *   type?: string,
 *   value?: int|float,
 *   label?: string,
 *   data?: array{points?: int, new_balance?: int}|array{status?: string, reason?: string, message?: string}|array<mixed>,
 *   amount?: int
 * }
 * @phpstan-type LeatOrderPointsResultData array{points: int, new_balance: int}
 * @phpstan-type LeatOrderNothingResultData array{status?: string, reason?: string, message?: string}
 * @phpstan-type LeatOrderResult array{
 *   type: string,
 *   value?: int|float,
 *   label?: string,
 *   data?: LeatOrderPointsResultData|LeatOrderNothingResultData|array<mixed>,
 *   amount?: int
 * }
 * @phpstan-import-type LeatOrderRaw from OrderFormatter
 * @phpstan-import-type LeatOrder from OrderFormatter
 */
class OrderResultFormatter {

	/**
	 * Format an order result from the API response.
	 *
	 * @param array $result_data The raw result data from the API.
	 * @return LeatOrderResult The formatted result data.
	 *
	 * @phpstan-param LeatOrderResultRaw $result_data
	 */
	public function format( array $result_data ): array {
		$type = $result_data['type'] ?? '';

		$formatted = array(
			'type' => $type,
		);

		if ( isset( $result_data['value'] ) && is_numeric( $result_data['value'] ) ) {
			$formatted['value'] = $result_data['value'] + 0;
		}

		if ( isset( $result_data['label'] ) && is_string( $result_data['label'] ) ) {
			$formatted['label'] = $result_data['label'];
		}

		// Handle different result types.
		switch ( $type ) {
			case 'points_transaction':
			case 'POINTS_TRANSACTION':
				if ( isset( $result_data['data']['points'] ) ) {
					$formatted['data'] = array(
						'points'      => $result_data['data']['points'] ?? 0,
						'new_balance' => $result_data['data']['new_balance'] ?? 0,
					);
				}
				break;

			case 'nothing':
			case 'NOTHING':
				// Leat booked nothing on this call. Its reason is kept as written, for people only.
				$formatted['data'] = array();
				foreach ( array( 'status', 'reason', 'message' ) as $key ) {
					if ( isset( $result_data['data'][ $key ] ) && is_scalar( $result_data['data'][ $key ] ) ) {
						$formatted['data'][ $key ] = (string) $result_data['data'][ $key ];
					}
				}
				break;

			case 'prepaid_transaction':
			case 'PREPAID_TRANSACTION':
				// Future implementation for prepaid transactions.
				$formatted['amount'] = $result_data['amount'] ?? 0;
				$formatted['data']   = $result_data['data'] ?? array();
				break;

			default:
				// For unknown types, pass through the data.
				$formatted['data'] = $result_data['data'] ?? array();
				break;
		}

		return $formatted;
	}

	/**
	 * Format a create-and-process response which includes both order and result.
	 *
	 * Dead code: never called anywhere in this codebase (order-side
	 * create_and_process() itself has no callers either). The shape below is
	 * fully determined by this method's own body (the isset() guards on 'order'
	 * / 'result'), independent of whether the upstream endpoint is ever reached.
	 *
	 * @param array{order?: LeatOrderRaw, result?: LeatOrderResultRaw} $response_data The raw response data from the API.
	 * @return array{order: LeatOrder|array{}, result: LeatOrderResult|array{}} The formatted response data.
	 */
	public function format_create_and_process_response( array $response_data ): array {
		$order_formatter = new OrderFormatter();

		return array(
			'order'  => isset( $response_data['order'] ) ? $order_formatter->format( $response_data['order'] ) : array(),
			'result' => isset( $response_data['result'] ) ? $this->format( $response_data['result'] ) : array(),
		);
	}
}
