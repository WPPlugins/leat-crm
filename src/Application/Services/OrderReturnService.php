<?php
/**
 * Order return service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatOrderRepositoryInterface;
use Leat\Domain\Interfaces\LeatOrderReturnRepositoryInterface;
use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Domain\ValueObjects\OrderReturnNoOp;
use Leat\Domain\ValueObjects\UnconfirmedOrderReturn;
use Leat\Infrastructure\Formatters\ReturnFormatter;
use Leat\Traits\LogsExceptions;
use Leat\Logger;
use Leat\Settings;

/**
 * Class OrderReturnService
 *
 * Service for handling order return operations.
 *
 * @package Leat\Application\Services
 */
class OrderReturnService {
	use LogsExceptions;

	/**
	 * Order meta set once the order's points are awarded.
	 */
	public const AWARD_EVIDENCE_META = '_leat_earn_rule_credit_transaction_uuid';

	/**
	 * Order meta: the quantity Leat stored for each Loyalty Order line when the order was created (UUID => quantity).
	 */
	public const LINE_ITEM_QUANTITIES_META = '_leat_line_item_quantities';

	/**
	 * Leat error code: the Loyalty Order was never processed, so no points were awarded.
	 *
	 * "No previous order action run found." (HTTP 400; verified on the TEST tenant 2026-11-03).
	 */
	public const LEAT_CODE_NOT_PROCESSED = 140007;

	/**
	 * Leat error code: a line has fewer units left than the return asks for.
	 *
	 * "Cannot return more of line item than is remaining" (HTTP 400; verified on the TEST
	 * tenant 2026-11-03). Leat refuses the whole return, valid lines included.
	 */
	public const LEAT_CODE_EXCEEDS_REMAINING = 140023;

	/**
	 * Error data key: Leat refused a return that asked for everything it still holds on the order.
	 */
	public const WHOLE_ORDER_REFUSED = 'whole_order_refused';

	/**
	 * Order meta: checkpoint key => an order return that was sent but is not confirmed.
	 *
	 * Written before every return request and cleared once Leat's answer settles
	 * it, so a lost answer leaves its entry behind. Leat accepts the same return
	 * twice and takes the points twice (verified on the TEST tenant 2026-11-03),
	 * so an entry blocks sending that return again until Leat's line quantities
	 * show it did not land.
	 */
	public const CHECKPOINTS_META = '_leat_order_return_checkpoints';

	/**
	 * Checkpoint key for a status withdrawal (withdraw_order_statuses).
	 */
	public const WITHDRAWAL_KEY = 'withdrawal';

	/**
	 * Checkpoint key for the return of items refunded before the points were awarded.
	 */
	public const CATCH_UP_KEY = 'catch_up';

	/**
	 * Seconds after a send before "Leat shows nothing returned" may lead to sending again.
	 *
	 * A request that timed out on our side can still be running in Leat. Sooner
	 * than this, a read that shows nothing returned proves nothing.
	 */
	public const RESEND_MIN_AGE = 600;

	/**
	 * The most times one return is sent before it is left to the merchant.
	 */
	public const MAX_SENDS = 3;

	/**
	 * The most failed reads of the Loyalty Order before an unconfirmed return is left to the merchant.
	 */
	public const MAX_FAILED_CHECKS = 5;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Loyalty Order repository instance, used read-only.
	 *
	 * @var LeatOrderRepositoryInterface
	 */
	private $order_repository;

	/**
	 * Order return repository instance.
	 *
	 * @var LeatOrderReturnRepositoryInterface
	 */
	private $return_repository;

	/**
	 * Return formatter instance.
	 *
	 * @var ReturnFormatter
	 */
	private $return_formatter;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * The per-Order lock the order-return work runs under; null leaves calls unguarded.
	 *
	 * @var OrderLock|null
	 */
	private $order_lock;

	/**
	 * Constructor.
	 *
	 * @param Logger                             $logger            The logger.
	 * @param LeatOrderReturnRepositoryInterface $return_repository The return repository.
	 * @param ReturnFormatter                    $return_formatter  The return formatter.
	 * @param Settings                           $settings          Settings.
	 * @param LeatOrderRepositoryInterface       $order_repository  Loyalty Order repository, used read-only.
	 * @param OrderLock|null                     $order_lock        The per-Order lock ReturnHandler runs this under (the same instance).
	 * @return void
	 */
	public function __construct(
		Logger $logger,
		LeatOrderReturnRepositoryInterface $return_repository,
		ReturnFormatter $return_formatter,
		Settings $settings,
		LeatOrderRepositoryInterface $order_repository,
		?OrderLock $order_lock = null
	) {
		$this->logger            = $logger;
		$this->return_repository = $return_repository;
		$this->return_formatter  = $return_formatter;
		$this->settings          = $settings;
		$this->order_repository  = $order_repository;
		$this->order_lock        = $order_lock;
	}

	/**
	 * Before and after each call to Leat: stop when this request lost the order's lock.
	 *
	 * Before a call, so a request whose lease expired sends nothing; after it, so
	 * it saves nothing over what the request that took the order over has saved.
	 * The checkpoint written before a return stays stored, so the retry settles it
	 * from Leat's numbers.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return void
	 * @throws OrderLockLost When the lock was taken over.
	 */
	private function guard( \WC_Order $order ): void {
		if ( null !== $this->order_lock ) {
			$this->order_lock->assert_held( (int) $order->get_id() );
		}
	}

	/**
	 * Whether the order's points may have been awarded, so a refund must ask Leat to take them back.
	 *
	 * True when the order's award is settled ({@see OrderProcessor::is_award_settled()}),
	 * including Leat's `nothing` answer. Without that, Leat may still have
	 * awarded points: a process request whose answer was lost leaves no evidence
	 * (docs/order-synchronization-safety-decision.md). So the order only counts as
	 * never awarded when it also never reached a status that awards points. Leat's
	 * own answer settles every other case (see LEAT_CODE_NOT_PROCESSED).
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return bool
	 */
	public function points_may_have_been_awarded( \WC_Order $order ): bool {
		// Settled with Leat's `nothing` too: it may mean the points were booked by an earlier
		// call, and when there are none Leat answers the return with `nothing`.
		if ( OrderProcessor::is_award_settled( $order ) ) {
			return true;
		}

		return $this->may_have_reached_reward_status( $order );
	}

	/**
	 * Whether the order is, or may once have been, in a status that awards points.
	 *
	 * WooCommerce keeps the date an order was first completed or paid after its
	 * status moves on (to Refunded, say), so those two reward statuses can be
	 * checked after the fact. It keeps no such trace for other statuses, so for
	 * them the answer is "may have".
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return bool
	 */
	private function may_have_reached_reward_status( \WC_Order $order ): bool {
		$statuses = OrderProcessor::filter_reward_statuses( $this->settings->get_setting_value_by_id( 'reward_order_statuses' ) );

		if ( empty( $statuses ) || in_array( $order->get_status(), $statuses, true ) ) {
			return true;
		}

		foreach ( $statuses as $status ) {
			if ( 'completed' === $status ) {
				if ( null !== $order->get_date_completed() ) {
					return true;
				}
				continue;
			}

			if ( 'processing' === $status ) {
				if ( null !== $order->get_date_paid() ) {
					return true;
				}
				continue;
			}

			return true;
		}

		return false;
	}

	/**
	 * The checkpoint key for a WooCommerce refund.
	 *
	 * @param int $refund_id The refund ID.
	 * @return string
	 */
	public static function refund_checkpoint_key( int $refund_id ): string {
		return 'refund_' . $refund_id;
	}

	/**
	 * Send a return to Leat, treating Leat's "nothing to return" refusals as no-ops.
	 *
	 * The Loyalty Order is read first, so Leat's line quantities before the
	 * return are known, and a checkpoint is written before the request. When
	 * Leat's answer is lost the checkpoint stays, and the return is not sent
	 * again until those quantities show that it did not land.
	 *
	 * @param \WC_Order $order       The WooCommerce order.
	 * @param array     $return_data The return payload.
	 * @param string    $key         The checkpoint key.
	 * @return array{response: mixed, line_items: array}|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error
	 *   The confirmed response with the line items it returned, a no-op, an
	 *   unconfirmed return, or Leat's refusal.
	 */
	private function send_return( \WC_Order $order, array $return_data, string $key ) {
		$return_data['external_identifier'] = $this->external_identifier( $order, $key );

		$baseline = $this->read_remaining( $order, (string) $return_data['order']['uuid'] );

		return $this->send_with_checkpoint( $order, $return_data, $key, $baseline, 1, true );
	}

	/**
	 * Write the checkpoint, send the return, and classify Leat's answer.
	 *
	 * Leat refuses a return for a Loyalty Order it never processed (no points were
	 * awarded) and a return that asks for more of a line than is left. Both are
	 * decoded 400s, so nothing changed. For the second, Leat refuses the whole
	 * return even when only one line is over, so the Loyalty Order is read to find
	 * what is left: nothing left means the points were already taken back; some
	 * left means the rest is sent once more, which is safe because the refused
	 * request changed nothing.
	 *
	 * @param \WC_Order              $order       The WooCommerce order.
	 * @param array                  $return_data The return payload.
	 * @param string                 $key         The checkpoint key.
	 * @param array<string,int>|null $baseline    Leat's remaining quantity per line before this request; null when unknown.
	 * @param int                    $sends       How many times this return has been sent, this time included.
	 * @param bool                   $allow_rest  Whether a "more than is remaining" refusal may send what is left.
	 * @param int[]|null             $covers      The refunds a catch-up return covers.
	 * @return array{response: mixed, line_items: array}|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error
	 */
	private function send_with_checkpoint( \WC_Order $order, array $return_data, string $key, ?array $baseline, int $sends, bool $allow_rest, ?array $covers = null ) {
		$this->guard( $order );

		if ( ! $this->write_checkpoint( $order, $key, $return_data, $baseline, $sends, $covers ) ) {
			// Nothing was sent, so this is a definite failure: without the checkpoint, a lost answer could take the points back twice.
			$this->logger->error(
				'Could not store the checkpoint for an order return; nothing was sent to Leat',
				array(
					'order_id'   => $order->get_id(),
					'checkpoint' => $key,
				)
			);

			return new \WP_Error( 'return_checkpoint_not_saved', 'This order could not be saved, so the return was not sent to Leat.', array( 'definite_failure' => true ) );
		}

		$response = $this->return_repository->create_and_process( $return_data );

		// Whatever Leat answered, it is settled by whoever holds the order now.
		$this->guard( $order );

		if ( is_array( $response ) && isset( $response['return'] ) ) {
			// Not saved here: the caller saves this with the returned items and the refund's
			// processed mark in one go, so a failed save leaves the checkpoint, never a gap.
			$this->clear_checkpoint( $order, $key, false );

			return array(
				'response'   => $response,
				'line_items' => $return_data['line_items'],
			);
		}

		if ( ! is_wp_error( $response ) || ! $this->is_definite_failure( $response ) ) {
			$detail = is_wp_error( $response ) ? $response->get_error_message() : 'Leat returned no readable answer.';

			$this->logger->error(
				'Could not confirm an order return; it is not sent again until Leat shows whether it landed',
				array(
					'order_id'            => $order->get_id(),
					'checkpoint'          => $key,
					'external_identifier' => $return_data['external_identifier'],
					'line_items'          => $return_data['line_items'],
					'baseline'            => $baseline,
					'error'               => $detail,
				)
			);

			if ( null === $baseline ) {
				$this->update_checkpoint( $order, $key, array( 'final' => UnconfirmedOrderReturn::NO_BASELINE ) );

				return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::NO_BASELINE, $detail );
			}

			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::ANSWER_LOST, $detail );
		}

		// A definite answer: Leat refused the return. Usually nothing changed, but Leat applies a
		// return it answers with 140007 ("not processed"), which the catch-up after the award
		// reconciles from Leat's line quantities.
		$this->clear_checkpoint( $order, $key );

		$code = $this->leat_code( $response );

		if ( self::LEAT_CODE_NOT_PROCESSED === $code ) {
			$this->logger->info(
				'Leat has not processed this Loyalty Order, so no points were awarded and none were taken back',
				array(
					'order_id'   => $order->get_id(),
					'order_uuid' => $return_data['order']['uuid'],
				)
			);

			return OrderReturnNoOp::not_awarded();
		}

		if ( self::LEAT_CODE_EXCEEDS_REMAINING !== $code || ! $allow_rest ) {
			return $response;
		}

		return $this->send_what_is_left( $order, $return_data, $response, $key, $sends );
	}

	/**
	 * After a "more than is remaining" refusal, return only what Leat still has.
	 *
	 * @param \WC_Order $order       The WooCommerce order.
	 * @param array     $return_data The refused return payload.
	 * @param \WP_Error $refusal     Leat's refusal.
	 * @param string    $key         The checkpoint key.
	 * @param int       $sends       How many times this return has been sent.
	 * @return array{response: mixed, line_items: array}|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error
	 */
	private function send_what_is_left( \WC_Order $order, array $return_data, \WP_Error $refusal, string $key, int $sends ) {
		$remaining = $this->read_remaining( $order, (string) $return_data['order']['uuid'] );

		if ( null === $remaining ) {
			// Leat's answer can't be checked against the order: report the refusal.
			return $refusal;
		}

		$left    = array();
		$reduced = false;

		foreach ( $return_data['line_items'] as $line ) {
			if ( ! isset( $remaining[ $line['uuid'] ] ) ) {
				// Leat's answer can't be checked against the order: report the refusal.
				return $refusal;
			}

			$quantity = min( (int) $line['quantity'], $remaining[ $line['uuid'] ] );
			$reduced  = $reduced || $quantity < (int) $line['quantity'];

			if ( $quantity > 0 ) {
				$line['quantity'] = $quantity;
				$left[]           = $line;
			}
		}

		$this->logger->info(
			'Leat refused a return for more than is remaining',
			array(
				'order_id'  => $order->get_id(),
				'requested' => $return_data['line_items'],
				'remaining' => $remaining,
			)
		);

		if ( empty( $left ) ) {
			return OrderReturnNoOp::already_returned();
		}

		if ( ! $reduced ) {
			// By Leat's own numbers the return fits, so the refusal is unexplained. That is what an
			// order sent with undiscounted unit prices gets (before 5.7.x sent the discounted ones):
			// Leat values each unit at that price and refuses the whole return once that exceeds what
			// is left of a line's total. When the return asked for everything Leat still holds, none
			// of the order's points were taken back, which the merchant is told.
			return $this->covers_whole_order( $return_data['line_items'], $remaining ) ? self::flag_whole_order( $refusal ) : $refusal;
		}

		$return_data['line_items']           = $left;
		$return_data['external_identifier'] .= '_REST';

		// The refused request changed nothing, so the numbers just read are the baseline.
		return $this->send_with_checkpoint( $order, $return_data, $key, $remaining, $sends, false );
	}

	/**
	 * Whether a return asks for every unit Leat still holds on the Loyalty Order.
	 *
	 * @param array             $line_items The return's lines: uuid, quantity.
	 * @param array<string,int> $remaining  Leat's remaining quantity per line.
	 * @return bool
	 */
	private function covers_whole_order( array $line_items, array $remaining ): bool {
		$requested = array();
		foreach ( $line_items as $line ) {
			$requested[ (string) $line['uuid'] ] = (int) $line['quantity'];
		}

		foreach ( $remaining as $uuid => $quantity ) {
			if ( $quantity > 0 && ( $requested[ (string) $uuid ] ?? 0 ) < $quantity ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Mark a refusal as one for the whole order, so the merchant can be told what was not taken back.
	 *
	 * @param \WP_Error $refusal Leat's refusal.
	 * @return \WP_Error
	 */
	private static function flag_whole_order( \WP_Error $refusal ): \WP_Error {
		$data = $refusal->get_error_data();
		$data = is_array( $data ) ? $data : array();

		$data[ self::WHOLE_ORDER_REFUSED ] = true;

		return new \WP_Error( $refusal->get_error_code(), $refusal->get_error_message(), $data );
	}

	/**
	 * Leat's remaining quantity per Loyalty Order line. Read-only.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param string    $order_uuid The Loyalty Order UUID.
	 * @return array<string,int>|null Line UUID => quantity left; null when the order can't be read.
	 */
	private function read_remaining( \WC_Order $order, string $order_uuid ): ?array {
		$this->guard( $order );
		$leat_order = $this->order_repository->get( $order_uuid );
		$this->guard( $order );

		if ( ! is_array( $leat_order ) || ! isset( $leat_order['line_items'] ) || ! is_array( $leat_order['line_items'] ) ) {
			return null;
		}

		$remaining = array();

		foreach ( $leat_order['line_items'] as $line ) {
			if ( is_array( $line ) && isset( $line['uuid'], $line['quantity'] ) && is_numeric( $line['quantity'] ) ) {
				$remaining[ (string) $line['uuid'] ] = max( 0, (int) $line['quantity'] );
			}
		}

		return empty( $remaining ) ? null : $remaining;
	}

	/**
	 * Whether a return error is Leat's refusal, so nothing changed.
	 *
	 * @param \WP_Error $error The error.
	 * @return bool
	 */
	private function is_definite_failure( \WP_Error $error ): bool {
		$data = $error->get_error_data();

		return is_array( $data ) && ! empty( $data['definite_failure'] );
	}

	/**
	 * The external identifier sent with a return, stable per checkpoint so it can be found in Leat.
	 *
	 * Leat does not use it to refuse a repeated return; it is only for reading Leat's records.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @return string
	 */
	private function external_identifier( \WC_Order $order, string $key ): string {
		return 'WC_RETURN_' . $order->get_id() . '_' . strtoupper( $key );
	}

	/**
	 * The Leat error code carried by a return error, 0 when there is none.
	 *
	 * @param \WP_Error $error The error.
	 * @return int
	 */
	private function leat_code( \WP_Error $error ): int {
		$data = $error->get_error_data();

		return is_array( $data ) && isset( $data['leat_code'] ) && is_numeric( $data['leat_code'] ) ? (int) $data['leat_code'] : 0;
	}

	/**
	 * The order's lines that are not in the Loyalty Order because they do not earn points.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return int[] Order item IDs.
	 */
	private function left_out_item_ids( \WC_Order $order ): array {
		return ( new LoyaltyExclusions( $this->settings ) )->excluded_item_ids( $order );
	}

	/**
	 * Whether any of the given order items has a Loyalty Order line-item UUID.
	 *
	 * @param \WC_Order         $order    The WooCommerce order.
	 * @param array<int|string> $item_ids Order item IDs.
	 * @return bool
	 */
	private function has_line_item_uuid( \WC_Order $order, array $item_ids ): bool {
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' );

		if ( ! is_array( $line_item_uuids ) ) {
			return false;
		}

		foreach ( $item_ids as $item_id ) {
			if ( isset( $line_item_uuids[ $item_id ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Process a full order return.
	 *
	 * @param \WC_Order $order          The WooCommerce order.
	 * @param array     $refund_data    The refund data.
	 * @param string    $checkpoint_key The checkpoint key.
	 * @return array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null The formatted response;
	 *   a no-op when there were no points to take back; an unconfirmed return when Leat's answer
	 *   was lost; WP_Error when Leat refused; null when the order has no Loyalty Order line items.
	 */
	public function process_return( \WC_Order $order, array $refund_data, string $checkpoint_key = self::WITHDRAWAL_KEY ) {
		try {
			// Get the original order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				$this->logger->error(
					'Cannot process return: Order UUID not found',
					array( 'order_id' => $order->get_id() )
				);
				return null;
			}

			if ( ! $this->points_may_have_been_awarded( $order ) ) {
				return OrderReturnNoOp::not_awarded();
			}

			$return_data = $this->transform_full_return( $order, $order_uuid, $refund_data );

			// If no line items to return, skip the API call.
			if ( empty( $return_data['line_items'] ) ) {
				$this->logger->warning(
					'All line items have already been returned - skipping duplicate return',
					array(
						'order_id'   => $order->get_id(),
						'order_uuid' => $order_uuid,
					)
				);

				return $this->has_line_item_uuid( $order, array_keys( $order->get_items() ) ) ? OrderReturnNoOp::already_returned() : null;
			}

			return $this->finish( $order, $this->send_return( $order, $return_data, $checkpoint_key ) );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while processing order return: ' . $e->getMessage(),
				array(
					'order_id' => $order->get_id(),
					'trace'    => $e->getTraceAsString(),
				)
			);
			return new \WP_Error( 'return_exception', $e->getMessage() );
		}
	}

	/**
	 * Process a partial order return.
	 *
	 * @param \WC_Order $order          The WooCommerce order.
	 * @param array     $line_items     The line items to return.
	 * @param array     $amounts        The amounts to return.
	 * @param string    $checkpoint_key The checkpoint key, see refund_checkpoint_key().
	 * @return array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null The formatted response;
	 *   a no-op when there were no points to take back; an unconfirmed return when Leat's answer
	 *   was lost; WP_Error when Leat refused; null when no refunded item has a Loyalty Order line item.
	 */
	public function process_partial_return( \WC_Order $order, array $line_items, array $amounts, string $checkpoint_key = 'partial_return' ) {
		$this->logger->info(
			'=== PROCESS_PARTIAL_RETURN CALLED ===',
			array(
				'order_id'   => $order->get_id(),
				'line_items' => $line_items,
				'amounts'    => $amounts,
			)
		);

		try {
			// Get the original order UUID.
			$order_uuid = $order->get_meta( '_leat_order_uuid' );

			if ( ! $order_uuid ) {
				$this->logger->error(
					'Cannot process partial return: Order UUID not found',
					array( 'order_id' => $order->get_id() )
				);
				return null;
			}

			if ( ! $this->points_may_have_been_awarded( $order ) ) {
				$this->logger->info(
					'No points were awarded for this order and it never reached a reward status - not asking Leat to take any back',
					array( 'order_id' => $order->get_id() )
				);

				return OrderReturnNoOp::not_awarded();
			}

			$this->logger->info(
				'Order UUID found',
				array(
					'order_id'   => $order->get_id(),
					'order_uuid' => $order_uuid,
				)
			);

			// Get line item UUIDs to see what we're working with.
			$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ? $order->get_meta( '_leat_line_item_uuids' ) : array();
			$this->logger->info(
				'Line item UUIDs from order meta',
				array(
					'order_id'        => $order->get_id(),
					'line_item_uuids' => $line_item_uuids,
				)
			);

			// Get already returned items.
			$returned_items = $this->get_returned_items( $order );
			$this->logger->info(
				'Already returned items',
				array(
					'order_id'       => $order->get_id(),
					'returned_items' => $returned_items,
				)
			);

			// Transform the return data.
			$return_data = $this->transform_partial_return( $order, $order_uuid, $line_items, $amounts );

			$this->logger->info(
				'Transformed return data',
				array(
					'order_id'    => $order->get_id(),
					'return_data' => $return_data,
				)
			);

			// If no line items to return, skip the API call.
			if ( empty( $return_data['line_items'] ) ) {
				$this->logger->warning(
					'No line items to return (already returned or invalid) - skipping',
					array(
						'order_id'   => $order->get_id(),
						'order_uuid' => $order_uuid,
					)
				);

				if ( $this->has_line_item_uuid( $order, array_keys( $line_items ) ) ) {
					return OrderReturnNoOp::already_returned();
				}

				// Every refunded line was left out of the Loyalty Order (when it was sent, or added
				// since and excluded now): it earned nothing, and nothing goes to Leat.
				return array_diff( array_map( 'intval', array_keys( $line_items ) ), $this->left_out_item_ids( $order ) )
					? null
					: OrderReturnNoOp::not_sent();
			}

			$this->logger->info(
				'Sending return to Leat API',
				array(
					'order_id'    => $order->get_id(),
					'return_data' => $return_data,
				)
			);

			// Send to API.
			return $this->finish( $order, $this->send_return( $order, $return_data, $checkpoint_key ) );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Exception while processing partial order return: ' . $e->getMessage(),
				array( 'order_id' => $order->get_id() )
			);
			return new \WP_Error( 'return_exception', $e->getMessage() );
		}
	}

	/**
	 * Turn what send_return() gave into the result callers get, tracking confirmed lines.
	 *
	 * A confirmed return's changes (checkpoint cleared, lines tracked) are left
	 * unsaved: the caller records its own outcome and saves the order once.
	 *
	 * @param \WC_Order                                                                                  $order The WooCommerce order.
	 * @param array{response: mixed, line_items: array}|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error $sent  What send_return() gave.
	 * @return array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error The formatted response, or what was given.
	 */
	private function finish( \WC_Order $order, $sent ) {
		if ( ! is_array( $sent ) ) {
			if ( is_wp_error( $sent ) ) {
				$this->logger->error(
					'Leat refused an order return',
					array(
						'order_id' => $order->get_id(),
						'error'    => $sent->get_error_message(),
					)
				);
			}

			return $sent;
		}

		$response = $sent['response'];

		$this->track_returned_items( $order, $sent['line_items'], false );

		$this->logger->info(
			'Successfully processed order return',
			array(
				'order_id'        => $order->get_id(),
				'return_uuid'     => $response['return']['uuid'] ?? null,
				'points_refunded' => $response['result']['data']['points'] ?? 0,
			)
		);

		// Format the response - pass the response directly since it's not wrapped in 'data'.
		return $this->return_formatter->format_create_and_process_response( $response );
	}

	/**
	 * Return the items refunded before the order's points were awarded.
	 *
	 * Leat refuses returns for a Loyalty Order it has not processed, and the
	 * Loyalty Order keeps the quantities it was created with, so items refunded
	 * before the award are awarded points anyway. Called right after a confirmed
	 * award: for each line it returns what WooCommerce has refunded minus what was
	 * already returned, capped at what Leat still has.
	 *
	 * The checkpoint records $covers, the refunds whose items it returns, so only
	 * those are marked handled once it is settled: a refund made after this
	 * return was sent is not part of it.
	 *
	 * @param \WC_Order $order  The WooCommerce order.
	 * @param int[]     $covers The IDs of the refunds this return covers.
	 * @return array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null The formatted response;
	 *   a no-op when Leat has nothing left to return; an unconfirmed return; Leat's refusal, or an
	 *   error when refunded items have no Loyalty Order line to return; null when nothing was
	 *   refunded that is not returned yet.
	 */
	public function process_catch_up_return( \WC_Order $order, array $covers = array() ) {
		$order_uuid = (string) $order->get_meta( '_leat_order_uuid' );
		$line_items = $this->catch_up_owed_lines( $order );

		if ( empty( $line_items ) ) {
			if ( ! empty( $this->unreturnable_refunded_items( $order ) ) ) {
				// Refunded items Leat can't be told about: the merchant has to act.
				return new \WP_Error( 'return_no_line_items', 'The refunded items have no Loyalty Order line items to return.', array( 'definite_failure' => true ) );
			}

			return null;
		}

		$baseline = $this->read_remaining( $order, $order_uuid );

		// Leat applies a return it answers with 140007 (seen live, order 890010), so a refund that
		// raced the award may already be off the Loyalty Order although nothing recorded it here.
		// Only Leat's current quantities tell, so without them nothing is sent: sending the full owed
		// quantity could take the same units back twice. The caller tries again later.
		if ( null === $baseline ) {
			return OrderReturnNoOp::not_read();
		}
		foreach ( array_keys( $line_items ) as $uuid ) {
			if ( ! isset( $baseline[ $uuid ] ) ) {
				return OrderReturnNoOp::not_read();
			}
		}

		$should_remain = $this->quantities_left_after_refunds( $order );
		$lines         = array();
		$taken_already = array();

		foreach ( $line_items as $uuid => $owed ) {
			// Take back only what Leat still counts beyond what should be left.
			$beyond   = isset( $should_remain[ $uuid ] ) ? $baseline[ $uuid ] - $should_remain[ $uuid ] : $baseline[ $uuid ];
			$quantity = min( $owed, $baseline[ $uuid ], max( 0, $beyond ) );

			if ( $quantity > 0 ) {
				$lines[] = array(
					'uuid'     => (string) $uuid,
					'quantity' => (int) $quantity,
					'reason'   => 'Refunded before points were awarded',
				);
			}

			// The units Leat already took off are returned too, so they are never owed again.
			if ( $owed > $quantity ) {
				$taken_already[] = array(
					'uuid'     => (string) $uuid,
					'quantity' => (int) ( $owed - $quantity ),
				);
			}
		}

		if ( ! empty( $taken_already ) ) {
			// Left unsaved: the caller's save, or the return's checkpoint, stores it.
			$this->track_returned_items( $order, $taken_already, false );
		}

		if ( empty( $lines ) ) {
			return OrderReturnNoOp::already_returned();
		}

		$return_data = array(
			'order'               => array( 'uuid' => $order_uuid ),
			'external_identifier' => $this->external_identifier( $order, self::CATCH_UP_KEY ),
			'status'              => 'COMPLETED',
			'line_items'          => $lines,
		);

		$this->logger->info(
			'Returning items refunded before the points were awarded',
			array(
				'order_id'   => $order->get_id(),
				'line_items' => $lines,
				'baseline'   => $baseline,
			)
		);

		return $this->finish( $order, $this->send_with_checkpoint( $order, $return_data, self::CATCH_UP_KEY, $baseline, 1, true, $covers ) );
	}

	/**
	 * How many units each Loyalty Order line should still hold: what was sent to Leat minus what was refunded.
	 *
	 * The quantity sent is the one Leat stored when the order was created (`_leat_line_item_quantities`),
	 * so a line raised in WooCommerce before the award doesn't count units Leat never had. Orders
	 * created before that was stored fall back to the item's current quantity.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array<string, int> Loyalty Order line UUID => quantity.
	 */
	private function quantities_left_after_refunds( \WC_Order $order ): array {
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' );
		$line_item_uuids = is_array( $line_item_uuids ) ? $line_item_uuids : array();
		$sent            = $order->get_meta( self::LINE_ITEM_QUANTITIES_META );
		$sent            = is_array( $sent ) ? $sent : array();
		$left            = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! isset( $line_item_uuids[ $item_id ] ) ) {
				continue;
			}

			$uuid     = (string) $line_item_uuids[ $item_id ];
			$quantity = isset( $sent[ $uuid ] ) && is_numeric( $sent[ $uuid ] ) ? (int) $sent[ $uuid ] : (int) $item->get_quantity();
			$refunded = (int) abs( (float) $order->get_qty_refunded_for_item( $item_id ) );

			$left[ $uuid ] = max( 0, $quantity - $refunded );
		}

		return $left;
	}

	/**
	 * What a catch-up return owes per Loyalty Order line: refunded minus already returned.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array<string, int> Loyalty Order line UUID => quantity.
	 */
	public function catch_up_owed_lines( \WC_Order $order ): array {
		$order_uuid      = (string) $order->get_meta( '_leat_order_uuid' );
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' );
		$line_item_uuids = is_array( $line_item_uuids ) ? $line_item_uuids : array();
		$returned        = $this->get_returned_items( $order );
		$line_items      = array();

		if ( '' === $order_uuid ) {
			return $line_items;
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! isset( $line_item_uuids[ $item_id ] ) ) {
				// See unreturnable_refunded_items().
				continue;
			}

			$refunded = (int) abs( (float) $order->get_qty_refunded_for_item( $item_id ) );
			$uuid     = (string) $line_item_uuids[ $item_id ];
			$owed     = $refunded - (int) ( $returned[ $uuid ] ?? 0 );

			if ( $owed > 0 ) {
				$line_items[ $uuid ] = $owed;
			}
		}

		return $line_items;
	}

	/**
	 * Refunded items a catch-up return can't take back: they have no Loyalty Order line.
	 *
	 * Lines left out of the Loyalty Order because they do not earn points are not
	 * among them: they earned nothing, so there is nothing to take back.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array<int, int> Order item ID => refunded quantity.
	 */
	public function unreturnable_refunded_items( \WC_Order $order ): array {
		$order_uuid      = (string) $order->get_meta( '_leat_order_uuid' );
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' );
		$line_item_uuids = is_array( $line_item_uuids ) ? $line_item_uuids : array();
		$items           = array();
		$left_out        = null;

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( '' !== $order_uuid && isset( $line_item_uuids[ $item_id ] ) ) {
				continue;
			}

			$refunded = (int) abs( (float) $order->get_qty_refunded_for_item( $item_id ) );

			if ( $refunded <= 0 ) {
				continue;
			}

			$left_out = $left_out ?? array_flip( $this->left_out_item_ids( $order ) );

			if ( ! isset( $left_out[ (int) $item_id ] ) ) {
				$items[ (int) $item_id ] = $refunded;
			}
		}

		return $items;
	}

	/**
	 * The order's returns that were sent but are not confirmed.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array<string, array<string, mixed>> Checkpoint key => checkpoint.
	 */
	public function get_unconfirmed_returns( \WC_Order $order ): array {
		$checkpoints = $order->get_meta( self::CHECKPOINTS_META );

		return is_array( $checkpoints ) ? array_filter( $checkpoints, 'is_array' ) : array();
	}

	/**
	 * Whether any return on the order was sent but is not confirmed.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return bool
	 */
	public function has_unconfirmed_returns( \WC_Order $order ): bool {
		return ! empty( $this->get_unconfirmed_returns( $order ) );
	}

	/**
	 * Whether an unconfirmed return can still be settled without the merchant.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @return bool False when nothing is unconfirmed under the key, or only the merchant can settle it.
	 */
	public function can_check_later( \WC_Order $order, string $key ): bool {
		$checkpoints = $this->get_unconfirmed_returns( $order );

		return isset( $checkpoints[ $key ] ) && empty( $checkpoints[ $key ]['final'] );
	}

	/**
	 * Settle an unconfirmed return by reading what Leat has.
	 *
	 * Never sends the return again without first reading the Loyalty Order:
	 * - every returned line is down by the returned quantity: the return landed;
	 * - every returned line still has what it had before: the return did not land,
	 *   and once it is older than RESEND_MIN_AGE it is sent once more, with a new
	 *   checkpoint;
	 * - anything else, or no quantities from before the request: it cannot be
	 *   told, so it is left to the merchant.
	 * A failed read changes nothing and can be tried again later.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @return array|OrderReturnNoOp|UnconfirmedOrderReturn|\WP_Error|null The formatted response of a
	 *   confirmed new send; OrderReturnNoOp::returned_earlier() when the first one landed (or another
	 *   no-op from a new send); an unconfirmed return while it stays open; Leat's refusal of a new
	 *   send; null when nothing under that key is unconfirmed.
	 */
	public function resolve_unconfirmed_return( \WC_Order $order, string $key ) {
		$checkpoints = $this->get_unconfirmed_returns( $order );

		if ( ! isset( $checkpoints[ $key ] ) ) {
			return null;
		}

		$entry = $checkpoints[ $key ];

		if ( ! empty( $entry['final'] ) ) {
			return new UnconfirmedOrderReturn( (string) $entry['final'] );
		}

		$line_items = isset( $entry['line_items'] ) && is_array( $entry['line_items'] ) ? $entry['line_items'] : array();
		$baseline   = isset( $entry['baseline'] ) && is_array( $entry['baseline'] ) ? $entry['baseline'] : null;

		if ( null === $baseline || empty( $line_items ) ) {
			$this->update_checkpoint( $order, $key, array( 'final' => UnconfirmedOrderReturn::NO_BASELINE ) );

			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::NO_BASELINE );
		}

		$now = $this->read_remaining( $order, (string) $order->get_meta( '_leat_order_uuid' ) );

		if ( null === $now ) {
			$checks = (int) ( $entry['failed_checks'] ?? 0 ) + 1;

			if ( $checks >= self::MAX_FAILED_CHECKS ) {
				$this->update_checkpoint( $order, $key, array( 'final' => UnconfirmedOrderReturn::GAVE_UP ) );

				return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::GAVE_UP );
			}

			$this->update_checkpoint( $order, $key, array( 'failed_checks' => $checks ) );

			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::READ_FAILED );
		}

		$landed = $this->compare_with_leat( $line_items, $baseline, $now );

		$this->logger->info(
			'Checked an unconfirmed order return against the Loyalty Order',
			array(
				'order_id'   => $order->get_id(),
				'checkpoint' => $key,
				'line_items' => $line_items,
				'baseline'   => $baseline,
				'now'        => $now,
				'result'     => $landed,
			)
		);

		if ( 'landed' === $landed ) {
			// Left unsaved for the caller, as for a confirmed return.
			$this->track_returned_items( $order, $line_items, false );
			$this->clear_checkpoint( $order, $key, false );

			return OrderReturnNoOp::returned_earlier();
		}

		if ( 'not_landed' !== $landed ) {
			$this->update_checkpoint( $order, $key, array( 'final' => UnconfirmedOrderReturn::MISMATCH ) );

			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::MISMATCH );
		}

		if ( time() - (int) ( $entry['started_at'] ?? 0 ) < self::RESEND_MIN_AGE ) {
			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::TOO_SOON );
		}

		$sends = (int) ( $entry['sends'] ?? 1 );

		if ( $sends >= self::MAX_SENDS ) {
			$this->update_checkpoint( $order, $key, array( 'final' => UnconfirmedOrderReturn::GAVE_UP ) );

			return new UnconfirmedOrderReturn( UnconfirmedOrderReturn::GAVE_UP );
		}

		$return_data = array(
			'order'               => array( 'uuid' => (string) $order->get_meta( '_leat_order_uuid' ) ),
			'external_identifier' => (string) ( $entry['external_identifier'] ?? $this->external_identifier( $order, $key ) ) . '_' . ( $sends + 1 ),
			'status'              => 'COMPLETED',
			'line_items'          => $line_items,
		);

		$this->logger->info(
			'Leat shows an unconfirmed order return did not land; sending it once more',
			array(
				'order_id'   => $order->get_id(),
				'checkpoint' => $key,
				'sends'      => $sends + 1,
			)
		);

		return $this->finish( $order, $this->send_with_checkpoint( $order, $return_data, $key, $now, $sends + 1, true ) );
	}

	/**
	 * Record that a note about an unconfirmed return was added, so it is added once.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @param string    $topic What the note is about.
	 * @return bool True the first time for this checkpoint and topic.
	 */
	public function claim_note( \WC_Order $order, string $key, string $topic ): bool {
		$checkpoints = $this->get_unconfirmed_returns( $order );

		if ( ! isset( $checkpoints[ $key ] ) ) {
			return true;
		}

		$noted = isset( $checkpoints[ $key ]['noted'] ) && is_array( $checkpoints[ $key ]['noted'] ) ? $checkpoints[ $key ]['noted'] : array();

		if ( in_array( $topic, $noted, true ) ) {
			return false;
		}

		$noted[] = $topic;
		$this->update_checkpoint( $order, $key, array( 'noted' => $noted ) );

		return true;
	}

	/**
	 * Whether Leat's line quantities show the return landed, did not land, or neither.
	 *
	 * Leat applies a return to all its lines or none (it refuses the whole return
	 * when one line is over), so a mix means something else changed the order.
	 *
	 * @param array             $line_items The returned lines.
	 * @param array<string,int> $baseline   Leat's quantities before the return.
	 * @param array<string,int> $now        Leat's quantities now.
	 * @return string 'landed', 'not_landed' or 'unknown'.
	 */
	private function compare_with_leat( array $line_items, array $baseline, array $now ): string {
		$landed     = 0;
		$not_landed = 0;

		foreach ( $line_items as $line ) {
			$uuid     = is_array( $line ) ? (string) ( $line['uuid'] ?? '' ) : '';
			$quantity = is_array( $line ) ? (int) ( $line['quantity'] ?? 0 ) : 0;

			if ( '' === $uuid || $quantity <= 0 || ! isset( $baseline[ $uuid ], $now[ $uuid ] ) ) {
				return 'unknown';
			}

			if ( (int) $now[ $uuid ] === (int) $baseline[ $uuid ] - $quantity ) {
				++$landed;
			} elseif ( (int) $now[ $uuid ] === (int) $baseline[ $uuid ] ) {
				++$not_landed;
			} else {
				return 'unknown';
			}
		}

		if ( $landed > 0 && 0 === $not_landed ) {
			return 'landed';
		}

		if ( $not_landed > 0 && 0 === $landed ) {
			return 'not_landed';
		}

		return 'unknown';
	}

	/**
	 * Record a return as sent but not confirmed, before the request goes out.
	 *
	 * @param \WC_Order              $order       The WooCommerce order.
	 * @param string                 $key         The checkpoint key.
	 * @param array                  $return_data The return payload.
	 * @param array<string,int>|null $baseline    Leat's quantities before the request.
	 * @param int                    $sends       How many times this return has been sent.
	 * @param int[]|null             $covers      The refunds a catch-up return covers; null keeps what was recorded.
	 * @return bool Whether the database holds the checkpoint.
	 */
	private function write_checkpoint( \WC_Order $order, string $key, array $return_data, ?array $baseline, int $sends, ?array $covers = null ): bool {
		$checkpoints = $this->get_unconfirmed_returns( $order );
		$lines       = array();

		foreach ( $return_data['line_items'] as $line ) {
			$lines[] = array(
				'uuid'     => (string) $line['uuid'],
				'quantity' => (int) $line['quantity'],
				'reason'   => (string) ( $line['reason'] ?? '' ),
			);
		}

		$previous = isset( $checkpoints[ $key ] ) && is_array( $checkpoints[ $key ] ) ? $checkpoints[ $key ] : array();
		$noted    = isset( $previous['noted'] ) && is_array( $previous['noted'] ) ? $previous['noted'] : array();

		$checkpoints[ $key ] = array(
			'external_identifier' => (string) $return_data['external_identifier'],
			'line_items'          => $lines,
			'baseline'            => $baseline,
			'started_at'          => time(),
			'sends'               => $sends,
			'noted'               => $noted,
		);

		// The refunds a catch-up return covers, kept across later sends of the same return.
		$covers = $covers ?? ( isset( $previous['covers'] ) && is_array( $previous['covers'] ) ? $previous['covers'] : null );
		if ( null !== $covers ) {
			$checkpoints[ $key ]['covers'] = array_values( array_map( 'intval', $covers ) );
		}

		$order->update_meta_data( self::CHECKPOINTS_META, $checkpoints );

		return ConfirmedOrderSave::save( $order, self::CHECKPOINTS_META, $checkpoints );
	}

	/**
	 * Merge changes into one checkpoint and save the order.
	 *
	 * @param \WC_Order            $order   The WooCommerce order.
	 * @param string               $key     The checkpoint key.
	 * @param array<string, mixed> $changes The fields to change.
	 * @return void
	 */
	private function update_checkpoint( \WC_Order $order, string $key, array $changes ): void {
		$checkpoints = $this->get_unconfirmed_returns( $order );

		if ( ! isset( $checkpoints[ $key ] ) ) {
			return;
		}

		$checkpoints[ $key ] = array_merge( $checkpoints[ $key ], $changes );

		$order->update_meta_data( self::CHECKPOINTS_META, $checkpoints );
		$order->save();
	}

	/**
	 * Remove a checkpoint once Leat's answer settles it.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @param string    $key   The checkpoint key.
	 * @param bool      $save  Whether to save the order; false leaves it to the caller.
	 * @return void
	 */
	private function clear_checkpoint( \WC_Order $order, string $key, bool $save = true ): void {
		$checkpoints = $this->get_unconfirmed_returns( $order );

		if ( ! isset( $checkpoints[ $key ] ) ) {
			return;
		}

		unset( $checkpoints[ $key ] );

		if ( empty( $checkpoints ) ) {
			$order->delete_meta_data( self::CHECKPOINTS_META );
		} else {
			$order->update_meta_data( self::CHECKPOINTS_META, $checkpoints );
		}

		if ( $save ) {
			$order->save();
		}
	}


	/**
	 * Return line-item quantities that an order edit removed.
	 *
	 * Sends the same create-and-process return as a refund, but for explicit
	 * Loyalty Order line items, and does not add them to `_leat_returned_items`:
	 * that record counts refunded quantities against the order's current line
	 * quantities, which the edit has already lowered.
	 *
	 * When Leat refuses the return as more than it still has (a quantity raised
	 * while points were not adjusted was never sent to Leat), it is sent again
	 * once for what Leat has left, like a refund's return.
	 *
	 * @param \WC_Order         $order   The WooCommerce order.
	 * @param array<string,int> $returns Loyalty Order line-item UUID => quantity to return.
	 * @param string            $reason  Reason sent to Leat.
	 * @return array|\WP_Error|null The formatted response, with `returned` holding the
	 *   line-item UUID => quantity Leat took back (an empty `returned` alone when Leat
	 *   had none of them left); a WP_Error whose data has `definite_failure` true when
	 *   Leat refused the return; null when Leat's answer could not be read, so the
	 *   return may or may not have happened.
	 */
	public function process_adjustment_return( \WC_Order $order, array $returns, string $reason ) {
		$order_uuid = (string) $order->get_meta( '_leat_order_uuid' );

		if ( '' === $order_uuid ) {
			return new \WP_Error( 'return_no_order_uuid', 'Order UUID not found.', array( 'definite_failure' => true ) );
		}

		$line_items = array();
		foreach ( $returns as $uuid => $quantity ) {
			if ( (int) $quantity > 0 ) {
				$line_items[] = array(
					'uuid'     => (string) $uuid,
					'quantity' => (int) $quantity,
					'reason'   => $reason,
				);
			}
		}

		if ( empty( $line_items ) ) {
			return new \WP_Error( 'return_no_line_items', 'Nothing to return.', array( 'definite_failure' => true ) );
		}

		$return_data = array(
			'order'               => array( 'uuid' => $order_uuid ),
			'external_identifier' => 'WC_EDIT_' . $order->get_id() . '_' . time(),
			'status'              => 'COMPLETED',
			'line_items'          => $line_items,
		);

		$response = $this->return_repository->create_and_process( $return_data );

		if ( is_wp_error( $response ) && self::LEAT_CODE_EXCEEDS_REMAINING === $this->leat_code( $response ) && $this->is_definite_failure( $response ) ) {
			$left = $this->trim_to_remaining( $order, $line_items, $order_uuid );

			if ( null === $left ) {
				// Leat's numbers can't be read or don't explain the refusal: report it.
				return $response;
			}

			if ( array() === $left ) {
				return array( 'returned' => array() );
			}

			// The refused request changed nothing, so this sends only what Leat has.
			$return_data['line_items']           = $left;
			$return_data['external_identifier'] .= '_REST';
			$line_items                          = $left;
			$response                            = $this->return_repository->create_and_process( $return_data );
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( ! is_array( $response ) || ! isset( $response['return'] ) ) {
			return null;
		}

		$formatted = $this->return_formatter->format_create_and_process_response( $response );
		$formatted = is_array( $formatted ) ? $formatted : array();
		$returned  = array();

		foreach ( $line_items as $line ) {
			$returned[ (string) $line['uuid'] ] = (int) $line['quantity'];
		}

		$formatted['returned'] = $returned;

		return $formatted;
	}

	/**
	 * Lower each line of a refused edit return to what Leat still has.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param array     $line_items The refused line items.
	 * @param string    $order_uuid The Loyalty Order UUID.
	 * @return array|null The lines to send (empty when Leat has none of them left); null when
	 *   Leat's numbers can't be read or every line already fits, so the refusal is unexplained.
	 */
	private function trim_to_remaining( \WC_Order $order, array $line_items, string $order_uuid ): ?array {
		$remaining = $this->read_remaining( $order, $order_uuid );

		if ( null === $remaining ) {
			return null;
		}

		$left    = array();
		$reduced = false;

		foreach ( $line_items as $line ) {
			if ( ! isset( $remaining[ $line['uuid'] ] ) ) {
				return null;
			}

			$quantity = min( (int) $line['quantity'], $remaining[ $line['uuid'] ] );
			$reduced  = $reduced || $quantity < (int) $line['quantity'];

			if ( $quantity > 0 ) {
				$line['quantity'] = $quantity;
				$left[]           = $line;
			}
		}

		$this->logger->info(
			'Leat refused an order-edit return for more than is remaining',
			array(
				'order_id'  => $order->get_id(),
				'requested' => $line_items,
				'remaining' => $remaining,
			)
		);

		return $reduced ? $left : null;
	}

	/**
	 * Transform full return data to Leat API format.
	 *
	 * @param \WC_Order $order       The WooCommerce order.
	 * @param string    $order_uuid  The original order UUID.
	 * @param array     $refund_data The refund data.
	 * @return array The transformed return data.
	 */
	private function transform_full_return( \WC_Order $order, string $order_uuid, array $refund_data ): array {
		$line_items = array();

		// Get stored line item UUIDs from order meta.
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ? $order->get_meta( '_leat_line_item_uuids' ) : array();

		// Get already returned items to avoid duplicate returns.
		$returned_items = $this->get_returned_items( $order );

		// Return all line items with their remaining quantities (original minus already returned).
		foreach ( $order->get_items() as $item_id => $item ) {
			/**
			 * WC Order Item.
			 *
			 * @var \WC_Order_Item_Product $item
			 */
			if ( isset( $line_item_uuids[ $item_id ] ) ) {
				$uuid = $line_item_uuids[ $item_id ];

				// Calculate remaining quantity to return.
				$original_quantity    = $item->get_quantity();
				$already_returned_qty = $returned_items[ $uuid ] ?? 0;
				$remaining_quantity   = $original_quantity - $already_returned_qty;

				// Skip if this line item has already been fully returned.
				if ( $remaining_quantity <= 0 ) {
					$this->logger->info(
						'Skipping line item - already fully returned',
						array(
							'order_id'         => $order->get_id(),
							'item_id'          => $item_id,
							'uuid'             => $uuid,
							'original'         => $original_quantity,
							'already_returned' => $already_returned_qty,
						)
					);
					continue;
				}

				$this->logger->info(
					'Processing full return for line item',
					array(
						'order_id'         => $order->get_id(),
						'item_id'          => $item_id,
						'uuid'             => $uuid,
						'original'         => $original_quantity,
						'already_returned' => $already_returned_qty,
						'returning_now'    => $remaining_quantity,
					)
				);

				$line_items[] = array(
					'uuid'     => $uuid,
					'quantity' => $remaining_quantity,
					'reason'   => $refund_data['reason'] ?? 'Full order refund',
				);
			} else {
				$this->logger->warning(
					'Line item UUID not found for return',
					array(
						'order_id'  => $order->get_id(),
						'item_id'   => $item_id,
						'item_name' => $item->get_name(),
					)
				);
			}
		}

		// If no line items with UUIDs are found, we can still create a return.
		// without line items - this will handle the points transaction reversal.
		if ( empty( $line_items ) ) {
			$this->logger->warning(
				'No line item UUIDs found for return - creating return without line items',
				array(
					'order_id'   => $order->get_id(),
					'order_uuid' => $order_uuid,
				)
			);
		}

		// Generate external identifier for this return.
		$external_identifier = 'WC_RETURN_' . $order->get_id() . '_' . time();

		$return_data = array(
			'order'               => array(
				'uuid' => $order_uuid,
			),
			'external_identifier' => $external_identifier,
			'status'              => 'COMPLETED',
			'line_items'          => $line_items,
		);

		return $return_data;
	}

	/**
	 * Transform partial return data to Leat API format.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param string    $order_uuid The original order UUID.
	 * @param array     $line_items The line items to return.
	 * @param array     $amounts    The amounts to return.
	 * @return array The transformed return data.
	 */
	private function transform_partial_return( \WC_Order $order, string $order_uuid, array $line_items, array $amounts ): array {
		$this->logger->info(
			'=== TRANSFORM_PARTIAL_RETURN CALLED ===',
			array(
				'order_id'   => $order->get_id(),
				'order_uuid' => $order_uuid,
				'line_items' => $line_items,
				'amounts'    => $amounts,
			)
		);

		$api_line_items = array();

		// Get stored line item UUIDs from order meta.
		$line_item_uuids = $order->get_meta( '_leat_line_item_uuids' ) ? $order->get_meta( '_leat_line_item_uuids' ) : array();

		$this->logger->info(
			'Retrieved line item UUIDs',
			array(
				'order_id'        => $order->get_id(),
				'line_item_uuids' => $line_item_uuids,
			)
		);

		// Get already returned items to check if we're over-returning.
		$returned_items = $this->get_returned_items( $order );

		$this->logger->info(
			'Retrieved already returned items',
			array(
				'order_id'       => $order->get_id(),
				'returned_items' => $returned_items,
			)
		);

		// Get original order items to check total quantities.
		$original_items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			/** The order item product. @var \WC_Order_Item_Product $item */
			$original_items[ $item_id ] = array(
				'name'     => $item->get_name(),
				'quantity' => $item->get_quantity(),
			);
		}

		$this->logger->info(
			'Original order items',
			array(
				'order_id'       => $order->get_id(),
				'original_items' => $original_items,
			)
		);

		// Process each line item to return.
		// The $line_items array contains the ACTUAL quantities being refunded (from the refund object),.
		// so we use them directly without modification.
		foreach ( $line_items as $item_id => $quantity ) {
			$this->logger->info(
				'Processing line item for return',
				array(
					'order_id'      => $order->get_id(),
					'item_id'       => $item_id,
					'quantity'      => $quantity,
					'has_uuid'      => isset( $line_item_uuids[ $item_id ] ),
					'original_item' => $original_items[ $item_id ] ?? 'not found',
				)
			);

			if ( isset( $line_item_uuids[ $item_id ] ) && $quantity > 0 ) {
				$uuid = $line_item_uuids[ $item_id ];

				// Check how much has already been returned for this UUID.
				$already_returned = $returned_items[ $uuid ] ?? 0;
				$original_qty     = $original_items[ $item_id ]['quantity'] ?? 0;
				$remaining_qty    = $original_qty - $already_returned;

				$this->logger->info(
					'Checking return quantities',
					array(
						'order_id'         => $order->get_id(),
						'item_id'          => $item_id,
						'uuid'             => $uuid,
						'original_qty'     => $original_qty,
						'already_returned' => $already_returned,
						'remaining_qty'    => $remaining_qty,
						'trying_to_return' => $quantity,
					)
				);

				// Check if we're trying to return more than what's left.
				$actual_return_qty = $quantity;
				if ( $quantity > $remaining_qty ) {
					$this->logger->warning(
						'Attempting to return more than remaining quantity - clamping to remaining',
						array(
							'order_id'         => $order->get_id(),
							'item_id'          => $item_id,
							'uuid'             => $uuid,
							'remaining_qty'    => $remaining_qty,
							'trying_to_return' => $quantity,
							'clamped_to'       => $remaining_qty,
						)
					);
					$actual_return_qty = $remaining_qty;
				}

				// Skip if there's nothing left to return.
				if ( $actual_return_qty <= 0 ) {
					$this->logger->info(
						'Skipping line item - nothing left to return',
						array(
							'order_id' => $order->get_id(),
							'item_id'  => $item_id,
							'uuid'     => $uuid,
						)
					);
					continue;
				}

				$this->logger->info(
					'Adding line item to API return',
					array(
						'order_id' => $order->get_id(),
						'item_id'  => $item_id,
						'uuid'     => $uuid,
						'quantity' => $actual_return_qty,
					)
				);

				$api_line_items[] = array(
					'uuid'     => $uuid,
					'quantity' => (int) $actual_return_qty,
					'reason'   => 'Partial order refund',
				);
			} else {
				$this->logger->warning(
					'Line item skipped - no UUID or zero quantity',
					array(
						'order_id' => $order->get_id(),
						'item_id'  => $item_id,
						'quantity' => $quantity,
						'has_uuid' => isset( $line_item_uuids[ $item_id ] ),
					)
				);
			}
		}

		// Generate external identifier for this return.
		$external_identifier = 'WC_RETURN_' . $order->get_id() . '_' . time();

		$final_return_data = array(
			'order'               => array(
				'uuid' => $order_uuid,
			),
			'external_identifier' => $external_identifier,
			'status'              => 'COMPLETED',
			'line_items'          => $api_line_items,
		);

		$this->logger->info(
			'Final return data prepared',
			array(
				'order_id'          => $order->get_id(),
				'final_return_data' => $final_return_data,
				'line_item_count'   => count( $api_line_items ),
			)
		);

		return $final_return_data;
	}

	/**
	 * Store line item UUIDs from order response.
	 *
	 * The quantities Leat stored are kept only from the create response (`$from_create`): a later
	 * answer, like the award's, may show quantities already reduced by returns.
	 *
	 * @param \WC_Order $order          The WooCommerce order.
	 * @param array     $order_response The order response from API.
	 * @param bool      $from_create    Whether the response is the one that created the order in Leat.
	 */
	public function store_line_item_uuids( \WC_Order $order, array $order_response, bool $from_create = false ): void {
		if ( ! isset( $order_response['line_items'] ) ) {
			$this->logger->warning(
				'No line_items found in order response',
				array(
					'order_id' => $order->get_id(),
				)
			);
			return;
		}

		$line_item_uuids = array();
		$quantities      = array();

		foreach ( $order_response['line_items'] as $api_line_item ) {
			if ( ! isset( $api_line_item['external_identifier'], $api_line_item['uuid'] ) ) {
				$this->logger->warning(
					'API line item missing required fields',
					array(
						'order_id'      => $order->get_id(),
						'api_line_item' => $api_line_item,
					)
				);
				continue;
			}

			// Extract the item ID from the external identifier (format: WC_LI_{order_id}_{item_id}).
			$parts = explode( '_', $api_line_item['external_identifier'] );
			if ( 4 === count( $parts ) && 'WC' === $parts[0] && 'LI' === $parts[1] ) {
				$item_id                     = $parts[3];
				$line_item_uuids[ $item_id ] = $api_line_item['uuid'];
				if ( $from_create && isset( $api_line_item['quantity'] ) && is_numeric( $api_line_item['quantity'] ) ) {
					$quantities[ (string) $api_line_item['uuid'] ] = (int) $api_line_item['quantity'];
				}
			} else {
				$this->logger->warning(
					'Invalid external identifier format',
					array(
						'order_id'            => $order->get_id(),
						'external_identifier' => $api_line_item['external_identifier'],
						'expected_format'     => 'WC_LI_{order_id}_{item_id}',
					)
				);
			}
		}

		if ( ! empty( $line_item_uuids ) ) {
			$order->update_meta_data( '_leat_line_item_uuids', $line_item_uuids );
			// The quantities Leat stored, so a later change in WooCommerce isn't mistaken for Leat's.
			if ( ! empty( $quantities ) ) {
				$order->update_meta_data( self::LINE_ITEM_QUANTITIES_META, $quantities );
			}
			$order->save();

			$this->logger->info(
				'Successfully stored line item UUIDs',
				array(
					'order_id' => $order->get_id(),
					'count'    => count( $line_item_uuids ),
				)
			);
		} else {
			$this->logger->warning(
				'No line item UUIDs to store',
				array(
					'order_id' => $order->get_id(),
				)
			);
		}
	}

	/**
	 * Track returned line items.
	 *
	 * @param \WC_Order $order      The WooCommerce order.
	 * @param array     $line_items The line items that were returned.
	 * @param bool      $save       Whether to save the order; false leaves it to the caller.
	 */
	private function track_returned_items( \WC_Order $order, array $line_items, bool $save = true ): void {
		// Get existing returned items tracking.
		$returned_items = $order->get_meta( '_leat_returned_items' ) ? $order->get_meta( '_leat_returned_items' ) : array();

		// Add the newly returned items.
		foreach ( $line_items as $line_item ) {
			$uuid     = $line_item['uuid'];
			$quantity = $line_item['quantity'];

			if ( isset( $returned_items[ $uuid ] ) ) {
				$returned_items[ $uuid ] += $quantity;
			} else {
				$returned_items[ $uuid ] = $quantity;
			}
		}

		// Save the updated tracking.
		$order->update_meta_data( '_leat_returned_items', $returned_items );
		if ( $save ) {
			$order->save();
		}

		$this->logger->info(
			'Tracked returned items',
			array(
				'order_id'       => $order->get_id(),
				'returned_items' => $returned_items,
			)
		);
	}

	/**
	 * Get already returned items for an order.
	 *
	 * @param \WC_Order $order The WooCommerce order.
	 * @return array Array of UUID => quantity already returned.
	 */
	private function get_returned_items( \WC_Order $order ): array {
		return $order->get_meta( '_leat_returned_items' ) ? $order->get_meta( '_leat_returned_items' ) : array();
	}
}
