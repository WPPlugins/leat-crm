<?php
/**
 * Adjusts earned points when a merchant edits a synced order.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Domain\Services\OrderAmountCalculator;
use Leat\Infrastructure\Lock\ExpiringOptionLock;
use Leat\Logger;
use Leat\Settings;
use Leat\Utils\OrderNotes;

/**
 * Behind the "Automatically adjust points when an order changes" setting.
 *
 * When a merchant edits the items of an order whose points were awarded,
 * lowering a quantity or removing a line, the removed quantity is returned
 * to Leat through the order-return API. Leat takes back the points earned on
 * it, the same way it does for a refund.
 *
 * Points are never added automatically. Leat has no way to add lines to a
 * Loyalty Order after it is processed, so awarding more would mean a separate
 * credit reception. A later refund or cancellation would not take those
 * credits back. If the answer to that request were lost, sending it again
 * could award the points twice (see
 * docs/order-synchronization-safety-decision.md). When an edit raises the
 * total, or lowers it without changing a quantity (price, discount, shipping
 * or fee), the order gets a note asking the merchant to adjust by hand.
 *
 * State lives on the order in `_leat_points_adjustment_state`:
 * - `lines`: item ID => quantity and subtotal as last reconciled;
 * - `amount`: the loyalty-relevant total as last reconciled;
 * - `leat_qty`: item ID => quantity Leat had when the first edit was seen;
 * - `edit_returned`: line-item UUID => quantity already returned by edits;
 * - `pending`: a return whose answer was lost. While it is set, nothing more
 *   is returned automatically for this order.
 *
 * The state is first captured just before the first edit is saved. Every
 * reconcile compares the order with it, so running twice in one request
 * returns nothing the second time.
 */
class OrderEditPointsAdjuster {

	/**
	 * The setting that turns this on.
	 */
	public const SETTING_ID = 'adjust_points_on_order_change';

	/**
	 * Order meta holding the reconcile state.
	 */
	public const STATE_META = '_leat_points_adjustment_state';

	/**
	 * Tolerance for money comparisons.
	 */
	private const EPSILON = 0.005;

	/**
	 * Action Scheduler hook that adjusts an order whose edit found it busy.
	 */
	public const RETRY_HOOK = 'leat_order_edit_points_retry';

	/**
	 * Action Scheduler group of the retries.
	 */
	public const RETRY_GROUP = 'leat-order-edit-points';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Order return service.
	 *
	 * @var OrderReturnService
	 */
	private $order_return_service;

	/**
	 * Loyalty-relevant order total calculator.
	 *
	 * @var OrderAmountCalculator
	 */
	private $amount_calculator;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Store-wide loyalty exclusions.
	 *
	 * @var LoyaltyExclusions
	 */
	private $exclusions;

	/**
	 * Per-Order lock, shared with awards, refunds and reward returns.
	 *
	 * @var OrderLock
	 */
	private $order_lock;

	/**
	 * Constructor.
	 *
	 * @param Settings               $settings             Settings.
	 * @param OrderReturnService     $order_return_service Order return service.
	 * @param OrderAmountCalculator  $amount_calculator    Loyalty-relevant order total calculator.
	 * @param Logger                 $logger               Logger.
	 * @param LoyaltyExclusions|null $exclusions           Store-wide loyalty exclusions; built from the settings when omitted.
	 * @param OrderLock|null         $order_lock           Per-Order lock; one on ExpiringOptionLock when omitted.
	 */
	public function __construct( Settings $settings, OrderReturnService $order_return_service, OrderAmountCalculator $amount_calculator, Logger $logger, ?LoyaltyExclusions $exclusions = null, ?OrderLock $order_lock = null ) {
		$this->settings             = $settings;
		$this->order_return_service = $order_return_service;
		$this->amount_calculator    = $amount_calculator;
		$this->logger               = $logger;
		$this->exclusions           = $exclusions ?? new LoyaltyExclusions( $settings );
		$this->order_lock           = $order_lock ?? new OrderLock( new ExpiringOptionLock() );
	}

	/**
	 * Register hooks on the admin order editor.
	 *
	 * @return void
	 */
	public function init(): void {
		// Before: capture the order as Leat knows it.
		add_action( 'woocommerce_before_save_order_items', array( $this, 'handle_before_save_items' ), 10, 1 );
		add_action( 'woocommerce_before_delete_order_item', array( $this, 'handle_before_delete_item' ), 10, 1 );

		// After: compare and adjust.
		add_action( 'woocommerce_saved_order_items', array( $this, 'handle_saved_items' ), 20, 1 );
		add_action( 'woocommerce_ajax_order_items_removed', array( $this, 'handle_items_removed' ), 20, 4 );
		add_action( 'woocommerce_ajax_order_items_added', array( $this, 'handle_items_added' ), 20, 2 );

		add_action( self::RETRY_HOOK, array( $this, 'handle_retry' ), 10, 2 );
	}

	/**
	 * Capture the state before the editor saves items.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function handle_before_save_items( $order_id ): void {
		$this->capture( (int) $order_id );
	}

	/**
	 * Capture the state before an item is deleted.
	 *
	 * @param int $item_id The order item ID.
	 * @return void
	 */
	public function handle_before_delete_item( $item_id ): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$order_id = (int) wc_get_order_id_by_order_item_id( (int) $item_id );

		if ( $order_id > 0 ) {
			$this->capture( $order_id );
		}
	}

	/**
	 * Adjust after the editor saved items.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function handle_saved_items( $order_id ): void {
		$this->reconcile( (int) $order_id );
	}

	/**
	 * Adjust after the editor removed an item.
	 *
	 * @param int            $item_id       The removed item ID.
	 * @param mixed          $item          The removed item.
	 * @param mixed          $changed_stock Stock change.
	 * @param \WC_Order|null $order         The order.
	 * @return void
	 */
	public function handle_items_removed( $item_id, $item, $changed_stock, $order ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		if ( $order instanceof \WC_Order ) {
			$this->reconcile( $order->get_id() );
		}
	}

	/**
	 * Adjust after the editor added items.
	 *
	 * @param mixed          $items The added items.
	 * @param \WC_Order|null $order The order.
	 * @return void
	 */
	public function handle_items_added( $items, $order ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		if ( $order instanceof \WC_Order ) {
			$this->reconcile( $order->get_id() );
		}
	}

	/**
	 * Adjust an order whose edit found it busy.
	 *
	 * @param int $order_id The order ID.
	 * @param int $attempt  Which retry this is.
	 * @return void
	 */
	public function handle_retry( $order_id, $attempt = 1 ): void {
		if ( $this->is_enabled() ) {
			$this->reconcile_under_lock( (int) $order_id, (int) $attempt );
		}
	}

	/**
	 * Save the order's current state, unless one is already saved.
	 *
	 * Takes no lock: it must run before the editor changes the items, so it can't wait, and
	 * it only stores what the order holds now, when nothing is stored yet.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function capture( int $order_id ): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order || ! $this->is_synced( $order ) ) {
				return;
			}

			if ( is_array( $order->get_meta( self::STATE_META ) ) ) {
				return;
			}

			$lines    = $this->current_lines( $order );
			$uuids    = $this->line_item_uuids( $order );
			$leat_qty = array();

			foreach ( $lines as $item_id => $line ) {
				if ( isset( $uuids[ $item_id ] ) ) {
					$leat_qty[ $item_id ] = $line['qty'];
				}
			}

			$order->update_meta_data(
				self::STATE_META,
				array(
					'lines'         => $lines,
					'amount'        => $this->amount_calculator->calculate_for_order( $order ),
					'leat_qty'      => $leat_qty,
					'edit_returned' => array(),
					'pending'       => null,
				)
			);
			$order->save();
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error capturing order state for points adjustment: ' . $e->getMessage(), array( 'order_id' => $order_id ) );
		}
	}

	/**
	 * Compare the order with the saved state and adjust points.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function reconcile( int $order_id ): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$this->reconcile_under_lock( $order_id, 0 );
	}

	/**
	 * Adjust the order under its lock, or retry when another request holds it.
	 *
	 * The same lock as awards, refunds and reward returns, so an edit's return never races them.
	 * Nothing waits, and the edit is never dropped: the retry compares the saved state with the
	 * order as it is then, which covers later edits too.
	 *
	 * @param int $order_id The order ID.
	 * @param int $attempt  How many times it has been retried already.
	 * @return void
	 */
	private function reconcile_under_lock( int $order_id, int $attempt ): void {
		try {
			$ran = $this->order_lock->run(
				$order_id,
				function () use ( $order_id ) {
					$this->reconcile_held( $order_id );
				}
			);

			if ( $ran ) {
				return;
			}
		} catch ( OrderLockLost $e ) {
			$this->logger->warning( 'This request lost the order\'s lock part-way through a points adjustment; retrying later', array( 'order_id' => $order_id ) );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Could not take the order\'s lock for a points adjustment; retrying later: ' . $e->getMessage(), array( 'order_id' => $order_id ) );
		}

		$this->defer( $order_id, $attempt + 1 );
	}

	/**
	 * Adjust one order, on an order whose lock this request holds.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 * @throws OrderLockLost When this request lost the order's lock; the caller retries it.
	 */
	private function reconcile_held( int $order_id ): void {
		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof \WC_Order ) {
				return;
			}

			// Read after taking the lock: a refund or award may have saved the order since this request read it.
			$order->read_meta_data( true );

			if ( ! $this->is_synced( $order ) ) {
				return;
			}

			$state = $order->get_meta( self::STATE_META );

			if ( ! is_array( $state ) ) {
				return;
			}

			$this->reconcile_order( $order, $state );
		} catch ( OrderLockLost $e ) {
			throw $e;
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Error adjusting points for an order edit: ' . $e->getMessage(), array( 'order_id' => $order_id ) );
		}
	}

	/**
	 * Retry an adjustment that found its order busy.
	 *
	 * @param int $order_id The order ID.
	 * @param int $attempt  Which retry this is, from 1.
	 * @return void
	 */
	private function defer( int $order_id, int $attempt ): void {
		$this->logger->info(
			'Another request is working on this order\'s loyalty points; adjusting for the edit later',
			array(
				'order_id' => $order_id,
				'attempt'  => $attempt,
			)
		);

		try {
			if ( ! function_exists( 'as_schedule_single_action' ) ) {
				// Action Scheduler ships with WooCommerce; without it nothing can retry, so the merchant has to know.
				$order = wc_get_order( $order_id );
				if ( $order instanceof \WC_Order ) {
					OrderNotes::add_warning( $order, __( 'Points were not adjusted for this edit: another process was working on this order and it could not be retried. Check the customer\'s balance in Leat and adjust it by hand.', 'leat-crm' ) );
				}

				return;
			}

			$args = array( $order_id, $attempt );

			// Only a waiting retry counts: one that is running may already have read the items.
			$pending = as_get_scheduled_actions(
				array(
					'hook'     => self::RETRY_HOOK,
					'args'     => $args,
					'group'    => self::RETRY_GROUP,
					'status'   => 'pending',
					'per_page' => 1,
				),
				'ids'
			);

			if ( empty( $pending ) ) {
				as_schedule_single_action( time() + ReturnHandler::lock_retry_delay( $attempt ), self::RETRY_HOOK, $args, self::RETRY_GROUP );
			}

			OrderBusyNotice::maybe_note( $order_id, $attempt );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Could not schedule a retry of a points adjustment: ' . $e->getMessage(), array( 'order_id' => $order_id ) );
		}
	}

	/**
	 * Compare and adjust one order.
	 *
	 * @param \WC_Order            $order The order.
	 * @param array<string, mixed> $state The saved state.
	 * @return void
	 */
	private function reconcile_order( \WC_Order $order, array $state ): void {
		$old_lines = isset( $state['lines'] ) && is_array( $state['lines'] ) ? $state['lines'] : array();
		$new_lines = $this->current_lines( $order );

		if ( $old_lines == $new_lines && abs( $this->amount_calculator->calculate_for_order( $order ) - (float) ( $state['amount'] ?? 0 ) ) < self::EPSILON ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Order-independent array comparison.
			return;
		}

		if ( ! empty( $state['pending'] ) ) {
			OrderNotes::add_warning( $order, __( 'Points were not adjusted for this edit: an earlier adjustment could not be confirmed. Check the customer\'s balance in Leat and adjust it by hand.', 'leat-crm' ) );
			return;
		}

		if ( ! OrderProcessor::is_award_settled( $order ) ) {
			// Leat will award points on the order as it was first sent; there is nothing to return yet.
			$award_in_doubt = is_array( $order->get_meta( OrderProcessor::AWARD_CHECKPOINT_META ) );
			$order->delete_meta_data( self::STATE_META );
			$order->save();
			OrderNotes::add_warning(
				$order,
				$award_in_doubt
					? __( 'This order was edited while its points award is not confirmed by Leat, so its points were not adjusted. Check the customer\'s balance in Leat and adjust it by hand.', 'leat-crm' )
					: __( 'This order was edited before its points were awarded. Leat awards points on the order as it was first sent, so adjust the points by hand once they are awarded.', 'leat-crm' )
			);
			return;
		}

		$uuids         = $this->line_item_uuids( $order );
		$leat_qty      = isset( $state['leat_qty'] ) && is_array( $state['leat_qty'] ) ? $state['leat_qty'] : array();
		$edit_returned = isset( $state['edit_returned'] ) && is_array( $state['edit_returned'] ) ? $state['edit_returned'] : array();
		$refunded      = $order->get_meta( '_leat_returned_items' );
		$refunded      = is_array( $refunded ) ? $refunded : array();

		$returns = array();
		$names   = array();
		$labels  = array();
		foreach ( $old_lines as $item_id => $old ) {
			if ( ! isset( $uuids[ $item_id ] ) ) {
				continue;
			}

			$uuid    = (string) $uuids[ $item_id ];
			$new_qty = isset( $new_lines[ $item_id ] ) ? (float) $new_lines[ $item_id ]['qty'] : 0.0;
			$removed = (float) $old['qty'] - $new_qty;

			// Never return more than Leat still counts for the line.
			$left_in_leat = (float) ( $leat_qty[ $item_id ] ?? 0 ) - (float) ( $refunded[ $uuid ] ?? 0 ) - (float) ( $edit_returned[ $uuid ] ?? 0 );
			$quantity     = (int) floor( min( $removed, $left_in_leat ) );

			if ( $quantity > 0 ) {
				$returns[ $uuid ] = $quantity;
				$labels[ $uuid ]  = (string) ( $old['name'] ?? $item_id );
				$names[]          = sprintf( '%s × %d', $labels[ $uuid ], $quantity );
			}
		}

		if ( ! empty( $returns ) && $this->order_return_service->has_unconfirmed_returns( $order ) ) {
			// A refund's return to Leat is not confirmed yet, and it is checked against Leat's line
			// quantities: an edit return now would change those and could make it look settled.
			// The edit is recorded as handled, so a later save does not return it either.
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: list of products and quantities */
					__( 'Points were not adjusted for this edit (%s): a refund\'s return to Leat is not confirmed yet. Check the customer\'s balance in Leat and adjust it by hand.', 'leat-crm' ),
					implode( ', ', $names )
				)
			);

			$state['lines']  = $new_lines;
			$state['amount'] = $this->amount_calculator->calculate_for_order( $order );
			$order->update_meta_data( self::STATE_META, $state );
			$order->save();

			return;
		}

		if ( ! empty( $returns ) && ! $this->return_quantities( $order, $state, $returns, $names, $labels ) ) {
			return;
		}

		$this->note_unadjusted_changes( $order, $old_lines, $new_lines, (float) ( $state['amount'] ?? 0 ), ! empty( $returns ) );

		// Re-read: return_quantities() may have saved edit_returned.
		$state           = $order->get_meta( self::STATE_META );
		$state           = is_array( $state ) ? $state : array();
		$state['lines']  = $new_lines;
		$state['amount'] = $this->amount_calculator->calculate_for_order( $order );

		$order->update_meta_data( self::STATE_META, $state );
		$order->save();
	}

	/**
	 * Send the removed quantities to Leat.
	 *
	 * @param \WC_Order             $order   The order.
	 * @param array<string, mixed>  $state   The saved state.
	 * @param array<string, int>    $returns Line-item UUID => quantity.
	 * @param string[]              $names   Readable list of what is returned.
	 * @param array<string, string> $labels Line-item UUID => product name.
	 * @return bool Whether Leat confirmed the return.
	 */
	private function return_quantities( \WC_Order $order, array $state, array $returns, array $names, array $labels ): bool {
		$this->order_lock->assert_held( (int) $order->get_id() );

		// Checkpoint before the request: if the answer is lost, this stays and blocks a second attempt.
		$state['pending'] = array(
			'returns'    => $returns,
			'started_at' => time(),
		);
		$order->update_meta_data( self::STATE_META, $state );

		// Only the checkpoint is compared: the state also holds floats, which a low serialize_precision can change.
		$stored = ConfirmedOrderSave::read_back( $order, self::STATE_META );
		if ( ! is_array( $stored ) || empty( $stored['pending'] ) ) {
			$this->logger->error( 'Could not store the checkpoint for an order-edit return; nothing was sent to Leat.', array( 'order_id' => $order->get_id() ) );
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: list of products and quantities */
					__( 'The points for %s were not taken back: this order could not be saved, so nothing was sent to Leat. Saving the order items again tries again.', 'leat-crm' ),
					implode( ', ', $names )
				)
			);

			return false;
		}

		$result = $this->order_return_service->process_adjustment_return( $order, $returns, 'Order edited' );

		// Only the request that still holds the order saves the answer; the checkpoint stays otherwise.
		$this->order_lock->assert_held( (int) $order->get_id() );

		if ( is_array( $result ) ) {
			// What Leat took back: less than asked when it had less (a quantity raised while
			// points were not adjusted was never sent to it).
			$returned      = isset( $result['returned'] ) && is_array( $result['returned'] ) ? $result['returned'] : $returns;
			$edit_returned = isset( $state['edit_returned'] ) && is_array( $state['edit_returned'] ) ? $state['edit_returned'] : array();
			$returned_list = array();
			foreach ( $returned as $uuid => $quantity ) {
				$edit_returned[ $uuid ] = (int) ( $edit_returned[ $uuid ] ?? 0 ) + (int) $quantity;
				$returned_list[]        = sprintf( '%s × %d', $labels[ $uuid ] ?? (string) $uuid, (int) $quantity );
			}

			$state['edit_returned'] = $edit_returned;
			$state['pending']       = null;
			$order->update_meta_data( self::STATE_META, $state );
			if ( array() !== $returned_list ) {
				OrderPointsDisplay::record_return_result( $order, $result );
			}
			$order->save();

			if ( array() === $returned_list ) {
				OrderNotes::add_note(
					$order,
					sprintf(
						/* translators: %s: list of products and quantities */
						__( 'Order edited: no points were taken back for %s, because Leat no longer counts them on this order.', 'leat-crm' ),
						implode( ', ', $names )
					)
				);

				return true;
			}

			$points = $result['result']['data']['points'] ?? null;
			$list   = implode( ', ', $returned_list );

			OrderNotes::add_success(
				$order,
				is_numeric( $points )
					? sprintf(
						/* translators: 1: number of points, 2: list of products and quantities */
						__( 'Order edited: took back %1$d loyalty points for %2$s.', 'leat-crm' ),
						abs( (int) $points ),
						$list
					)
					: sprintf(
						/* translators: %s: list of products and quantities */
						__( 'Order edited: returned %s to Leat, which takes back the points earned on them.', 'leat-crm' ),
						$list
					)
			);

			return true;
		}

		$definite = is_wp_error( $result ) && ! empty( $result->get_error_data()['definite_failure'] );
		$detail   = is_wp_error( $result ) ? $result->get_error_message() : 'Leat returned no order return.';

		if ( $definite ) {
			$state['pending'] = null;
			$order->update_meta_data( self::STATE_META, $state );
			$order->save();

			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: list of products and quantities */
					__( 'Leat refused to take back the points for %s, so no points changed. Saving the order items again tries again, or adjust the points by hand.', 'leat-crm' ),
					implode( ', ', $names )
				),
				$detail
			);

			return false;
		}

		$this->logger->error(
			'Could not confirm an order-edit return; automatic adjustments for this order are stopped.',
			array(
				'order_id' => $order->get_id(),
				'returns'  => $returns,
				'error'    => $detail,
			)
		);

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: %s: list of products and quantities */
				__( 'Could not confirm whether Leat took back the points for %s. Check the customer\'s balance in Leat before adjusting it by hand. Points for this order are no longer adjusted automatically.', 'leat-crm' ),
				implode( ', ', $names )
			),
			$detail
		);

		return false;
	}

	/**
	 * Tell the merchant about changes that were not adjusted automatically.
	 *
	 * @param \WC_Order                               $order      The order.
	 * @param array<int|string, array<string, mixed>> $old_lines  Lines as last reconciled.
	 * @param array<int|string, array<string, mixed>> $new_lines  Lines now.
	 * @param float                                   $old_amount Loyalty-relevant total as last reconciled.
	 * @param bool                                    $returned   Whether quantities were returned.
	 * @return void
	 */
	private function note_unadjusted_changes( \WC_Order $order, array $old_lines, array $new_lines, float $old_amount, bool $returned ): void {
		$went_up   = false;
		$went_down = false;

		foreach ( $new_lines as $item_id => $new ) {
			if ( ! isset( $old_lines[ $item_id ] ) ) {
				$went_up = true;
				continue;
			}

			$old = $old_lines[ $item_id ];

			if ( (float) $new['qty'] > (float) $old['qty'] ) {
				$went_up = true;
			}

			$old_unit = (float) $old['qty'] > 0 ? (float) $old['subtotal'] / (float) $old['qty'] : 0.0;
			$new_unit = (float) $new['qty'] > 0 ? (float) $new['subtotal'] / (float) $new['qty'] : 0.0;

			if ( $new_unit > $old_unit + self::EPSILON ) {
				$went_up = true;
			} elseif ( $new_unit < $old_unit - self::EPSILON ) {
				$went_down = true;
			}
		}

		// Without a quantity return, any change of the total came from prices, shipping or fees.
		if ( ! $returned && ! $went_up && ! $went_down ) {
			$new_amount = $this->amount_calculator->calculate_for_order( $order );
			$went_up    = $new_amount > $old_amount + self::EPSILON;
			$went_down  = $new_amount < $old_amount - self::EPSILON;
		}

		if ( $went_up ) {
			OrderNotes::add_warning( $order, __( 'This edit raised the order total. Points are not added automatically; add any points the customer is owed from their page in Leat.', 'leat-crm' ) );
		}

		if ( $went_down ) {
			OrderNotes::add_warning( $order, __( 'This edit lowered the order total without lowering a quantity (a price, discount, shipping or fee change). Points are only taken back automatically for lower quantities and removed products; adjust any other difference from the customer\'s page in Leat.', 'leat-crm' ) );
		}
	}

	/**
	 * Whether the setting is on.
	 *
	 * @return bool
	 */
	private function is_enabled(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( self::SETTING_ID );
	}

	/**
	 * Whether the order is a Loyalty Order whose points have not been withdrawn.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function is_synced( \WC_Order $order ): bool {
		return '' !== (string) $order->get_meta( '_leat_order_uuid' )
			&& ! empty( $this->line_item_uuids( $order ) )
			&& ! $order->get_meta( '_leat_points_withdrawn' );
	}

	/**
	 * Loyalty Order line-item UUIDs by order item ID.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int|string, string>
	 */
	private function line_item_uuids( \WC_Order $order ): array {
		$uuids = $order->get_meta( '_leat_line_item_uuids' );

		return is_array( $uuids ) ? $uuids : array();
	}

	/**
	 * The order's product lines that earn points.
	 *
	 * Lines that do not earn points (left out when the order was sent, or added
	 * since and excluded now) were never part of the Loyalty Order, so editing
	 * them changes no points and needs no note.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{name: string, qty: float, subtotal: float}>
	 */
	private function current_lines( \WC_Order $order ): array {
		$lines    = array();
		$excluded = array_flip( $this->exclusions->excluded_item_ids( $order ) );

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product || isset( $excluded[ (int) $item_id ] ) ) {
				continue;
			}

			$lines[ (int) $item_id ] = array(
				'name'     => (string) $item->get_name(),
				'qty'      => (float) $item->get_quantity(),
				'subtotal' => round( (float) $item->get_subtotal(), 4 ),
			);
		}

		return $lines;
	}
}
