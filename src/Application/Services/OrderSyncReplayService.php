<?php
/**
 * Order sync replay service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Settings;
use Leat\Infrastructure\Services\ConnectionStatus;

/**
 * Replays normal Leat order synchronization for a single order.
 *
 * This orchestrates the existing OrderProcessor entry points to recover an
 * order that missed (or only partially completed) its automatic sync -
 * for example because the site was disconnected when a WooCommerce order
 * status hook fired, or a request failed mid-flight. It never re-implements
 * sync logic: it re-drives the same processor methods WordPress would have
 * called for the order's current status, and reports what changed by
 * comparing the order's Leat metadata before and after.
 *
 * `replay()` returns one of the following `status` values:
 * - `created_and_processed` - the order was created in Leat and its award settled (credits issued, or Leat answered `nothing`).
 * - `created`               - the order was created in Leat (no reward status reached yet).
 * - `processed`             - the award settled (order already existed in Leat): credits issued, or Leat answered `nothing`.
 * - `no_change`             - every processor branch that ran reported success, but no new
 *                             metadata was written (e.g. the Leat order already existed and
 *                             credits were already issued). Not a failure.
 * - `already_synced`        - the award was already settled before replay ran (credits issued, or Leat answered
 *                             `nothing`); nothing was called.
 * - `ineligible`            - the order/settings combination does not qualify for sync
 *                             (disabled, excluded guest, a non-triggering status, or a
 *                             loyalty exclusion: an excluded role or only excluded products).
 * - `unconfirmed`           - an earlier points award was sent and Leat's answer was lost, so
 *                             it is not sent again (Leat may have awarded); check Leat.
 * - `in_progress`           - another request is working on the order's loyalty points; its
 *                             award is retried automatically. Not a failure.
 * - `disconnected`          - Leat is not connected.
 * - `failed`                - a processor branch that ran reported failure, or the order
 *                             could not be loaded.
 *
 * @package Leat\Application\Services
 * @since 0.1.0
 */
class OrderSyncReplayService {

	/**
	 * Order statuses that trigger order creation in Leat.
	 */
	private const CREATE_STATUSES = array( 'on-hold', 'processing' );

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private $connection_status;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Order processor instance.
	 *
	 * @var OrderProcessor
	 */
	private $order_processor;

	/**
	 * Constructor.
	 *
	 * @param ConnectionStatus $connection_status Connection status service.
	 * @param Settings         $settings          Settings instance.
	 * @param OrderProcessor   $order_processor   Order processor instance.
	 */
	public function __construct( ConnectionStatus $connection_status, Settings $settings, OrderProcessor $order_processor ) {
		$this->connection_status = $connection_status;
		$this->settings          = $settings;
		$this->order_processor   = $order_processor;
	}

	/**
	 * Replay normal Leat order synchronization for a single order.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return array{success:bool,status:string,message:string,order_id:int}
	 */
	public function replay( int $order_id ): array {
		if ( ! $this->connection_status->is_connected() ) {
			return $this->result( false, 'disconnected', 'Leat is not connected.', $order_id );
		}

		if ( 'on' !== $this->settings->get_setting_value_by_id( 'enable_order_processing' ) ) {
			return $this->result( false, 'ineligible', 'Order processing is disabled.', $order_id );
		}

		$order = \wc_get_order( $order_id );

		if ( ! $order ) {
			return $this->result( false, 'failed', 'Order not found.', $order_id );
		}

		$guest_checkout = empty( $order->get_user_id() );
		$include_guests = 'on' === $this->settings->get_setting_value_by_id( 'include_guests' );

		if ( $guest_checkout && ! $include_guests ) {
			return $this->result( false, 'ineligible', 'Guest orders are not included in order processing.', $order_id );
		}

		if ( ! CheckoutOptInService::has_customer_opted_in( $order, $this->settings ) ) {
			return $this->result( false, 'ineligible', 'Customer did not opt in to the loyalty program.', $order_id );
		}

		$order_uuid_before = (string) $order->get_meta( '_leat_order_uuid' );

		// Settled by a confirmed award or by Leat's `nothing` answer: nothing is sent again.
		if ( OrderProcessor::is_award_settled( $order ) ) {
			return $this->result( true, 'already_synced', 'Order already synced to Leat.', $order_id );
		}

		if ( $this->award_unconfirmed( $order ) ) {
			return $this->unconfirmed_result( $order_id );
		}

		// Track whether every processor branch that actually ran reported
		// success, so the no-metadata-delta case below can tell a genuine
		// no-op (e.g. the Leat order already existed, or credits were already
		// issued idempotently) apart from a real failure. Branches that don't
		// run for this order default to `true` so they don't count against
		// the overall outcome.
		$contact_link_succeeded = true;
		$create_succeeded       = true;
		$process_succeeded      = true;

		if ( '' === (string) $order->get_meta( '_leat_contact_uuid' ) ) {
			// No linked contact yet: replay checkout contact linking first, same
			// as would have happened on 'woocommerce_checkout_order_processed'.
			$contact_link_succeeded = null !== $this->order_processor->handle_checkout_order_processed( $order_id );
		}

		$status = $order->get_status();

		$is_create_status = in_array( $status, self::CREATE_STATUSES, true );
		// The current status when it awards points, else one the order reached earlier and moved on
		// from (Processing ticked and the order Completed since, say). Carried into the award, so a
		// retry of it still awards once the order is in a status that doesn't.
		$reward_status    = $this->order_processor->replay_reward_status( $order );
		$is_reward_status = null !== $reward_status;

		if ( ! $is_create_status && ! $is_reward_status ) {
			return $this->result( false, 'ineligible', "Order status '{$status}' does not trigger Leat sync.", $order_id );
		}

		// Loyalty exclusions: the contact is still linked above, but the order is not sent for points.
		$exclusion = $this->order_processor->points_exclusion_reason( $order );
		if ( null !== $exclusion ) {
			return $this->result(
				false,
				'ineligible',
				LoyaltyExclusions::REASON_ROLE === $exclusion
					? "The customer's role is excluded from earning loyalty points."
					: 'Every product in the order is excluded from earning loyalty points.',
				$order_id
			);
		}

		// These are independent conditions, not mutually exclusive: a store can
		// configure its reward status (admin-selectable, filterable via
		// `leat_reward_order_statuses`) to overlap with a create status (e.g.
		// 'processing'), in which case OrderProcessor::init() registers both
		// hooks on the same WooCommerce status transition and both fire in the
		// normal automatic flow.
		if ( $is_create_status ) {
			$create_succeeded = $this->order_processor->create_order_in_leat( $order_id );
		}

		if ( $is_reward_status ) {
			$process_succeeded = $this->order_processor->process_order_in_leat( $order_id, (string) $reward_status );
		}

		// Re-fetch the order for the "after" reads. The processor methods above
		// load their own WC_Order instance internally (another wc_get_order()
		// call) and save metadata writes onto that separate instance;
		// WC_Data::get_meta() caches metadata on first access per instance and
		// never re-reads it, so re-using $order here would silently return the
		// stale "before" values instead of what the processor just persisted.
		$order_after = \wc_get_order( $order_id );

		$order_uuid_after = $order_after ? (string) $order_after->get_meta( '_leat_order_uuid' ) : '';

		$order_created = '' === $order_uuid_before && '' !== $order_uuid_after;
		$award_settled = $order_after && OrderProcessor::is_award_settled( $order_after );

		if ( $order_created && $award_settled ) {
			return $this->result( true, 'created_and_processed', 'Order created and processed in Leat.', $order_id );
		}

		if ( $award_settled ) {
			return $this->result( true, 'processed', 'Order processed in Leat.', $order_id );
		}

		if ( $order_created ) {
			return $this->result( true, 'created', 'Order created in Leat.', $order_id );
		}

		// No new metadata was written, but every branch that ran reported
		// success (e.g. the Leat order already existed, or credits were
		// already issued) - this is a healthy no-op, not a failure.
		if ( $order_after && $this->award_unconfirmed( $order_after ) ) {
			return $this->unconfirmed_result( $order_id );
		}

		if ( $this->order_processor->was_busy( $order_id ) ) {
			return $this->result( false, 'in_progress', 'Another request is working on this order\'s loyalty points; the award is retried automatically.', $order_id );
		}

		if ( $contact_link_succeeded && $create_succeeded && $process_succeeded ) {
			return $this->result( true, 'no_change', 'Order is already up to date in Leat.', $order_id );
		}

		return $this->result( false, 'failed', 'Order sync did not complete.', $order_id );
	}

	/**
	 * Whether the order's award was sent and Leat's answer never settled it.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function award_unconfirmed( \WC_Order $order ): bool {
		$checkpoint = $order->get_meta( OrderProcessor::AWARD_CHECKPOINT_META );

		return is_array( $checkpoint ) && ! empty( $checkpoint );
	}

	/**
	 * The result for an order whose award is unconfirmed.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return array{success:bool,status:string,message:string,order_id:int}
	 */
	private function unconfirmed_result( int $order_id ): array {
		return $this->result( false, 'unconfirmed', 'Leat\'s answer to an earlier points award was lost, so the award is not sent again. Check the customer\'s points in Leat.', $order_id );
	}

	/**
	 * Build the structured replay result.
	 *
	 * @param bool   $success  Whether the replay is considered successful.
	 * @param string $status   One of the documented status values.
	 * @param string $message  Human-readable outcome summary.
	 * @param int    $order_id WooCommerce order ID.
	 * @return array{success:bool,status:string,message:string,order_id:int}
	 */
	private function result( bool $success, string $status, string $message, int $order_id ): array {
		return array(
			'success'  => $success,
			'status'   => $status,
			'message'  => $message,
			'order_id' => $order_id,
		);
	}
}
