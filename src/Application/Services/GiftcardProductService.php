<?php
/**
 * Service class for handling gift cards.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Admin\AdminPageUrl;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\Services\GiftcardRecipientLimits;
use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Repositories\WPGiftcardRepository;
use Leat\Infrastructure\Repositories\LeatGiftcardRepository;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Settings;
use Leat\Logger;
use Leat\Traits\RunsOnInit;
use Leat\Utils\OrderNotes;

/**
 * Class GiftcardProductService
 *
 * Service class for handling gift cards.
 *
 * @package Leat\Domain\Services
 */
class GiftcardProductService {

	use RunsOnInit;

	/**
	 * Action Scheduler hook for a personalized line's scheduled send.
	 *
	 * Separate from the order-level 'leat_giftcard_send_scheduled' so a plugin version
	 * without personalized lines, whose handler sends the whole order to the checkout
	 * recipient, never runs these jobs.
	 */
	public const LINE_SEND_HOOK = 'leat_giftcard_send_scheduled_line';

	/**
	 * Action Scheduler hook that runs an order's gift card issuing again after a pass
	 * that issued nothing but left a slot that can still move on.
	 */
	public const ISSUANCE_RETRY_HOOK = 'leat_giftcard_retry_issuance';

	/**
	 * Funding reversal outcomes: the withdrawal ended (reversed, held or reported).
	 */
	private const REVERSAL_ENDED = 'ended';

	/**
	 * Funding reversal outcomes: Leat refused because the card was used since; reclaim its balance.
	 */
	private const REVERSAL_RECLAIM = 'reclaim';

	/**
	 * Funding reversal outcomes: the card already holds nothing, so there was nothing to cancel.
	 */
	private const REVERSAL_NOTHING_LEFT = 'nothing_left';

	/**
	 * Seconds after an unconfirmed funding attempt before an empty history proves it never landed.
	 *
	 * The same wait the reward issuer uses for the same evidence (GiftcardRewardIssuer). Nothing
	 * has measured how late Leat can apply a request whose answer was lost, so this stays on the
	 * cautious side: an unconfirmed attempt is only sent again by a merchant's re-trigger after it,
	 * while one Leat certainly did not apply (refused, or in maintenance mode) is sent again by the
	 * next automatic retry.
	 */
	public const FUNDING_SETTLE_SECONDS = 900;

	/**
	 * Action Scheduler hook that runs a gift card withdrawal again when the order was busy.
	 */
	public const WITHDRAWAL_RETRY_HOOK = 'leat_giftcard_withdrawal_retry';

	/**
	 * How many times a withdrawal waits for a busy order before the merchant is asked to act.
	 */
	private const WITHDRAWAL_RETRY_LIMIT = 10;

	/**
	 * Automatic issuing retries in one round, before the merchant has to step in. Only one
	 * round runs at a time; a status change after the last retry starts a new one.
	 */
	public const ISSUANCE_RETRY_LIMIT = 3;

	/**
	 * Seconds before the first automatic retry; each later attempt waits this much longer.
	 */
	public const ISSUANCE_RETRY_DELAY = 120;

	/**
	 * How many times an issuing retry that finds the order busy runs again.
	 */
	public const ISSUANCE_BUSY_RETRY_LIMIT = 10;

	/**
	 * Seconds before an issuing retry that found the order busy runs again.
	 */
	public const ISSUANCE_BUSY_RETRY_DELAY = 60;

	/**
	 * Progress states of a card started but not funded for sure, which a cancelling status holds.
	 */
	private const HELD_BY_STATUS_STATES = array(
		GiftcardSlotState::CREATING,
		GiftcardSlotState::CREATION_AMBIGUOUS,
		GiftcardSlotState::LEGACY_CREATION_AMBIGUOUS,
		GiftcardSlotState::CREATED,
		GiftcardSlotState::FUNDING,
		GiftcardSlotState::FUNDING_AMBIGUOUS,
	);

	/**
	 * Slot states no pass moves on from without a merchant, so none is retried automatically.
	 */
	private const DEAD_END_SLOT_STATES = array(
		GiftcardSlotState::CREATION_AMBIGUOUS,
		GiftcardSlotState::LEGACY_CREATION_AMBIGUOUS,
		GiftcardSlotState::INVALID,
	);

	/**
	 * API connection instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Plugin settings instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Gift card repository instance.
	 *
	 * @var WPGiftcardRepository
	 */
	private WPGiftcardRepository $wp_giftcard_repository;

	/**
	 * Leat gift card repository instance.
	 *
	 * @var LeatGiftcardRepository
	 */
	private LeatGiftcardRepository $leat_giftcard_repository;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private LeatContactRepository $leat_contact_repository;

	/**
	 * Shared operation lock.
	 *
	 * @var OperationLockInterface
	 */
	private OperationLockInterface $operation_lock;

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection_status;

	/**
	 * Orders whose payment_complete() is running in this request, mapped to its transaction id.
	 *
	 * @var array<int,string>
	 */
	private array $completing_payment = array();

	/**
	 * Orders whose gift cards the payment gate held back in this request.
	 *
	 * @var array<int,bool>
	 */
	private array $held_back_by_gate = array();

	/**
	 * What the last failed checkpoint verification read back, for the intervention note.
	 *
	 * @var array{key:string,cached:string,committed:string}|null
	 */
	private ?array $last_unverified_readback = null;

	/**
	 * Constructor.
	 *
	 * @param Logger                 $logger                    Logger instance.
	 * @param Settings               $settings                  Plugin settings instance.
	 * @param WPGiftcardRepository   $wp_giftcard_repository    Gift card repository instance.
	 * @param LeatGiftcardRepository $leat_giftcard_repository  Leat gift card repository instance.
	 * @param LeatContactRepository  $leat_contact_repository   Leat contact repository instance.
	 * @param OperationLockInterface $operation_lock            Shared operation lock.
	 * @param ConnectionStatus       $connection_status         Connection status service.
	 */
	public function __construct(
		Logger $logger,
		Settings $settings,
		WPGiftcardRepository $wp_giftcard_repository,
		LeatGiftcardRepository $leat_giftcard_repository,
		LeatContactRepository $leat_contact_repository,
		OperationLockInterface $operation_lock,
		ConnectionStatus $connection_status
	) {
		$this->logger                   = $logger;
		$this->settings                 = $settings;
		$this->wp_giftcard_repository   = $wp_giftcard_repository;
		$this->leat_giftcard_repository = $leat_giftcard_repository;
		$this->leat_contact_repository  = $leat_contact_repository;
		$this->operation_lock           = $operation_lock;
		$this->connection_status        = $connection_status;
	}

	/**
	 * Initialize the service and register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_checkout_create_order', array( $this, 'stamp_giftcard_protocol' ), 99, 2 );
		add_action( 'woocommerce_new_order', array( $this, 'stamp_giftcard_protocol_for_new_order' ), 99, 2 );

		// Record WooCommerce's payment completion: a gift card order only issues once paid (#156).
		// The status hooks fire inside payment_complete(), before woocommerce_payment_complete,
		// so the order is marked as completing its payment first.
		add_action( 'woocommerce_pre_payment_complete', array( $this, 'begin_payment_complete' ), 5, 2 );
		add_action( 'woocommerce_payment_complete', array( $this, 'record_payment_complete' ), 5, 2 );

		// Add giftcard product settings.
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_giftcard_product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'add_giftcard_program_settings' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_giftcard_program_settings' ) );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'format_giftcard_meta_display' ), 10, 3 );

		// Order status hooks depend on settings, which must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_order_status_hooks' ) );

		// Deferred (scheduled) gift card email delivery: the order-level job and each personalized line's.
		add_action( 'leat_giftcard_send_scheduled', array( $this, 'run_scheduled_send' ), 10, 1 );
		add_action( self::LINE_SEND_HOOK, array( $this, 'run_scheduled_line_send' ), 10, 2 );

		// Issuing again after a pass that issued nothing, a bounded number of times.
		add_action( self::ISSUANCE_RETRY_HOOK, array( $this, 'run_issuance_retry' ), 10, 2 );
		add_action( self::WITHDRAWAL_RETRY_HOOK, array( $this, 'run_withdrawal_retry' ), 10, 3 );

		add_action( 'woocommerce_thankyou', array( $this, 'render_scheduled_delivery_notice' ), 20, 1 );

		// Enqueue datetime picker for scheduled send-date on checkout (classic + Blocks).
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_send_date_picker' ) );

		// Recipient email - Classic checkout.
		add_action( 'woocommerce_before_order_notes', array( $this, 'add_giftcard_recipient_field' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_giftcard_recipient_email' ), 99 );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_giftcard_recipient_email' ) );

		// Pre-checkout amount validation against program min/max.
		// woocommerce_check_cart_items covers cart page + "Proceed to checkout" + classic checkout submit.
		add_action( 'woocommerce_check_cart_items', array( $this, 'validate_giftcard_amounts_classic' ) );
		// Store API equivalent for the Blocks (Gutenberg) checkout — same validator, surfaces via cart errors.
		add_action( 'woocommerce_store_api_cart_errors', array( $this, 'validate_giftcard_amounts_blocks' ), 10, 2 );

		// Recipient email - Blocks checkout.
		// Deliberately NOT `woocommerce_store_api_checkout_update_order_meta`: at place-order
		// time WooCommerce fires that action from create_or_update_draft_order(), i.e. BEFORE
		// update_order_from_request() has copied the request's additional_fields onto the
		// order. The only reason the mirror ever worked there was a preceding PATCH having
		// synced the fields into the customer session — a race the buyer wins by clicking
		// "Place order" before the debounced field update lands, which strands the gift card
		// with no recipient. `..._update_order_from_request` fires after the fields are on
		// the order and before WooCommerce saves it, so the mirror is deterministic.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_giftcard_recipient_email_blocks' ), 100, 2 );

		// Recipient email - Blocks checkout.
		// Never register directly from here, and not on woocommerce_init either:
		// - this init() runs at plugins_loaded, before Polylang/WPML have chosen the
		// visitor's language (setup_theme) and before any textdomain may load;
		// - woocommerce_init fires at init priority 0, i.e. BEFORE this plugin's
		// load_plugin_textdomain() at init priority 10, so a label translated there
		// can still come out untranslated.
		// The labels are translated once at registration and then shipped as-is to
		// the Blocks checkout, so register after init:10 (WooCommerce only requires
		// "woocommerce_init or later"; the Store API and the block read the fields
		// much later than this).
		$this->run_on_init( array( $this, 'register_blocks_checkout_fields' ), 20 );

		// Handle refunds for giftcard orders.
		add_action( 'woocommerce_order_item_add_action_buttons', array( $this, 'add_refund_field_script' ) );
	}

	/**
	 * Register the order status hooks that create and cancel gift cards.
	 *
	 * Which statuses to hook is configurable, so this runs on `init` rather than
	 * from init() at plugins_loaded.
	 *
	 * @return void
	 */
	public function register_order_status_hooks(): void {
		// Process giftcards after order status changes. Gated so orders without a
		// gift card are never touched (no lock, no order note).
		$withdraw_statuses = (array) $this->settings->get_setting_value_by_id( 'giftcard_withdraw_order_statuses' );
		foreach ( $this->issuance_statuses() as $status ) {
			add_action( "woocommerce_order_status_{$status}", array( $this, 'maybe_process_giftcard_order' ), 10, 1 );
		}

		// After GiftcardManager (priority 10), which re-places a released gift card tender
		// hold on this same transition, but only after the status hook above already ran.
		add_action( 'woocommerce_order_status_changed', array( $this, 'reprocess_order_held_back_by_gate' ), 20, 4 );

		foreach ( $withdraw_statuses as $status => $enabled ) {
			if ( 'on' === $enabled ) {
				// Every selected status must cancel via its status transition, so
				// marking an order "Refunded" from the dropdown (which fires
				// woocommerce_order_status_refunded, NOT woocommerce_order_refunded)
				// still cancels the card.
				add_action( 'woocommerce_order_status_' . $status, array( $this, 'handle_giftcard_withdrawal' ), 10, 1 );

				// For 'refunded' also hook the refund object so PARTIAL refunds — which
				// never transition the order to 'refunded' — cancel only the refunded
				// cards. A full refund fires both hooks; the GIFT_CARD_WITHDRAWN guard
				// in withdraw_giftcard_balance() dedupes so no card is withdrawn twice.
				if ( 'refunded' === $status ) {
					add_action( 'woocommerce_order_refunded', array( $this, 'handle_giftcard_withdrawal_refund' ), 10, 2 );
				}
			}
		}
	}

	/**
	 * The order statuses that create gift cards.
	 *
	 * The configured trigger status, plus 'completed' as a fallback: an order can reach
	 * 'completed' without ever passing through the trigger status (WooCommerce
	 * auto-completes virtual+downloadable orders on payment, and an admin can move an
	 * order straight to Completed), and must still mint its cards at its terminal status;
	 * see maybe_process_giftcard_order() for the gating. The fallback is left out when
	 * 'completed' is configured to CANCEL gift cards: a status the merchant uses to
	 * withdraw cards must not also mint them, since the withdraw handler on the same hook
	 * would immediately reclaim the fresh cards.
	 *
	 * @return string[]
	 */
	public function issuance_statuses(): array {
		$trigger_status    = (string) $this->settings->get_setting_value_by_id( 'giftcard_order_status' );
		$withdraw_statuses = (array) $this->settings->get_setting_value_by_id( 'giftcard_withdraw_order_statuses' );

		$statuses = array( $trigger_status );
		if ( 'completed' !== $trigger_status && 'on' !== ( $withdraw_statuses['completed'] ?? '' ) ) {
			$statuses[] = 'completed';
		}

		return $statuses;
	}

	/**
	 * Stamp checkout-created orders before WooCommerce persists them.
	 *
	 * @param \WC_Order $order Order being created.
	 * @return void
	 */
	public function stamp_giftcard_protocol( $order ): void {
		if ( is_object( $order ) && is_callable( array( $order, 'update_meta_data' ) ) ) {
			// @phpstan-ignore argument.type (WooCommerce stores scalar metadata values; its stub omits integers.)
			$order->update_meta_data( WCOrders::GIFT_CARD_PROTOCOL, GiftcardSlotState::VERSION );
			// @phpstan-ignore argument.type (WooCommerce stores scalar metadata values; its stub omits integers.)
			$order->update_meta_data( WCOrders::GIFT_CARD_PAYMENT_GATE, GiftcardPaymentGate::VERSION );
		}
	}

	/**
	 * Stamp orders created outside checkout and persist the fallback marker.
	 *
	 * @param int            $order_id Order ID.
	 * @param \WC_Order|null $order    Optional hook-provided order.
	 * @return void
	 */
	public function stamp_giftcard_protocol_for_new_order( $order_id, $order ): void {
		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}
		if (
			! is_object( $order )
			|| ( class_exists( 'WC_Order' ) && ! $order instanceof \WC_Order )
			|| $order instanceof \WC_Order_Refund
			|| ! is_callable( array( $order, 'get_meta' ) )
			|| ! is_callable( array( $order, 'update_meta_data' ) )
			|| ! is_callable( array( $order, 'save_meta_data' ) )
		) {
			return;
		}
		if ( $this->is_new_protocol_order( $order ) && $this->is_payment_gate_order( $order ) ) {
			return;
		}

		$this->stamp_giftcard_protocol( $order );
		$order->save_meta_data();
	}

	/**
	 * Enqueue the scheduled-send datetime picker on checkout (classic + Blocks).
	 *
	 * @return void
	 */
	public function enqueue_send_date_picker(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		wp_enqueue_script( 'leat-giftcard-send-date-picker' );
		wp_enqueue_style( 'leat-giftcard-send-date-picker' );

		$send_time = GiftcardDeliveryDate::send_time( $this->settings );
		if ( null === $send_time || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		// Date-only delivery: the picker's window, in the store's timezone rather than the browser's.
		wp_localize_script(
			'leat-giftcard-send-date-picker',
			'leatGiftcardSendDate',
			ScheduledGiftcardCalculator::picker_bounds(
				new \DateTimeImmutable( 'now', wp_timezone() ),
				$this->get_tightest_cart_expiration_days(),
				max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) ),
				$send_time
			)
		);
	}

	/**
	 * Process a gift card order.
	 *
	 * @param  int $order_id      The order ID.
	 * @param  int $retry_attempt Which automatic retry this pass is; 0 when a status change or a merchant started it.
	 * @return void
	 */
	public function process_giftcard_order( $order_id, int $retry_attempt = 0 ): void {
		$this->try_process_giftcard_order( (int) $order_id, $retry_attempt );
	}

	/**
	 * Process a gift card order under its issuing lock, saying whether the lock was free.
	 *
	 * @param  int $order_id      The order ID.
	 * @param  int $retry_attempt Which automatic retry this pass is; 0 when it was not one.
	 * @return bool False when another request held the order, so nothing ran.
	 */
	private function try_process_giftcard_order( int $order_id, int $retry_attempt = 0 ): bool {
		$resource = 'giftcard-order:' . (int) $order_id;
		$handle   = $this->operation_lock->acquire( $resource );

		if ( null === $handle ) {
			$this->logger->info(
				'Gift card order processing lock is busy.',
				array(
					'resource' => $resource,
					'order_id' => (int) $order_id,
				),
				true
			);
			return false;
		}

		try {
			$this->process_giftcard_order_locked( (int) $order_id, $retry_attempt );
		} finally {
			$this->operation_lock->release( $handle );
		}

		return true;
	}

	/**
	 * Process a gift card order only when it actually contains a gift card.
	 *
	 * Gated entry point used by both status triggers (the configured status and
	 * the 'completed' fallback, which covers orders that reach 'completed' without
	 * passing through the trigger status: virtual/downloadable orders WooCommerce
	 * auto-completes on payment, offline-gateway orders an admin completes
	 * directly, manual status changes). Bails silently for orders without a gift
	 * card so unrelated orders are never touched (no lock, no order note); card
	 * creation is idempotent via the order-level GIFT_CARD_CREATED guard, so an
	 * order that already minted its cards on the trigger status is a no-op here.
	 *
	 * @param int $order_id The order ID (passed positionally by the status hook).
	 * @return void
	 */
	public function maybe_process_giftcard_order( $order_id ): void {
		if ( ! $this->order_contains_giftcard( (int) $order_id ) ) {
			return;
		}

		// Reached from inside payment_complete(): record the payment now, or the order it
		// is paying for would be held back for want of a payment.
		if ( isset( $this->completing_payment[ (int) $order_id ] ) ) {
			$order = $this->wp_giftcard_repository->get_order( (int) $order_id );
			if ( $order ) {
				$this->record_gateway_payment( $order, $this->completing_payment[ (int) $order_id ] );
			}
		}

		$this->process_giftcard_order( (int) $order_id );
	}

	/**
	 * Issue an order's gift cards when the payment gate held them back earlier in the
	 * same status transition and the order has been paid since.
	 *
	 * WooCommerce fires woocommerce_order_status_{status} (which issues) before
	 * woocommerce_order_status_changed, where GiftcardManager re-places a gift card
	 * tender hold that was released when the unpaid order was cancelled or failed. The
	 * gate therefore saw no payment and held the cards back, and nothing would look
	 * again once the hold is back. Runs the gate once more, through the normal locked
	 * issuance path, so the created guard and progress markers still prevent a re-mint.
	 *
	 * @param int       $order_id Order ID.
	 * @param string    $from     Previous status.
	 * @param string    $to       New status.
	 * @param \WC_Order $order    The order.
	 * @return void
	 */
	public function reprocess_order_held_back_by_gate( $order_id, $from, $to, $order = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$order_id = (int) $order_id;
		if ( ! isset( $this->held_back_by_gate[ $order_id ] ) ) {
			return;
		}
		// Used up first: a nested transition (a short-paid order moved to on-hold) must
		// not leave it set for the outer one.
		unset( $this->held_back_by_gate[ $order_id ] );

		if ( ! in_array( (string) $to, $this->issuance_statuses(), true ) ) {
			return;
		}

		$order = $this->wp_giftcard_repository->get_order( $order_id );
		if ( ! $order || ! $order->has_status( (string) $to ) || $order->get_meta( WCOrders::GIFT_CARD_CREATED, true ) ) {
			return;
		}

		if ( GiftcardPaymentGate::PAID !== $this->payment_gate_state( $order ) ) {
			return;
		}

		$this->process_giftcard_order( $order_id );
	}

	/**
	 * Note that payment_complete() is about to complete an order's payment.
	 *
	 * Mirrors the status check payment_complete() itself makes: on any other status it
	 * completes nothing and fires woocommerce_payment_complete_order_status_* instead.
	 *
	 * @param int    $order_id       Order ID.
	 * @param string $transaction_id Gateway transaction id, if any.
	 * @return void
	 */
	public function begin_payment_complete( $order_id, $transaction_id = '' ): void {
		$order = $this->wp_giftcard_repository->get_order( (int) $order_id );
		if ( ! $order || ! is_callable( array( $order, 'has_status' ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, read the way payment_complete() reads it.
		$valid_statuses = apply_filters( 'woocommerce_valid_order_statuses_for_payment_complete', array( 'on-hold', 'pending', 'failed', 'cancelled' ), $order );
		if ( $order->has_status( $valid_statuses ) ) {
			$this->completing_payment[ (int) $order_id ] = (string) $transaction_id;
		}
	}

	/**
	 * Record that WooCommerce completed a gift card order's payment.
	 *
	 * @param int    $order_id       Order ID.
	 * @param string $transaction_id Gateway transaction id, if any.
	 * @return void
	 */
	public function record_payment_complete( $order_id, $transaction_id = '' ): void {
		$order_id = (int) $order_id;

		try {
			$order = $this->wp_giftcard_repository->get_order( $order_id );
			if ( ! $order || ! $this->order_has_giftcard_items( $order ) ) {
				return;
			}

			$this->record_gateway_payment( $order, (string) $transaction_id );
			// Still marked as completing its payment: the pass's fresh read of the order may not
			// show the confirmation written just now (order caches).
			$this->issue_cards_held_back_before_payment( $order );
		} finally {
			unset( $this->completing_payment[ $order_id ] );
		}
	}

	/**
	 * Issue an order's gift cards once its payment is recorded, when a status change that
	 * reached the order before the payment was recorded held them back (#251).
	 *
	 * WooCommerce's payment_complete() saves the paid status and runs the status hooks before
	 * woocommerce_payment_complete. Another request (a thank-you page snippet completing the
	 * order, a second gateway webhook) can move the order to its gift card status in that
	 * window, and its pass finds no payment yet. Nothing in that request looks again, so the
	 * payment is checked here, from what the database holds: the order's stored status and
	 * whether issuing ever started. The pass runs under the order's issuing lock with every
	 * guard issuing has; when the lock is busy, an issuing retry is scheduled instead.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function issue_cards_held_back_before_payment( $order ): void {
		$order_id = (int) $order->get_id();

		if (
			$order->get_meta( WCOrders::GIFT_CARD_CREATED, true )
			|| $this->wp_giftcard_repository->get_committed_order_meta( $order_id, WCOrders::GIFT_CARD_CREATED )
			|| ! $this->order_at_issuance_status( $order )
			|| $this->order_at_cancelling_status( $order )
			|| GiftcardPaymentGate::PAID !== $this->payment_gate_state( $order )
			|| $this->order_has_started_issuance( $order )
			// The status hook's pass already noted why it stopped; the payment changes nothing there.
			|| $this->connection_status->shop_uuid_invalid()
		) {
			return;
		}

		$this->logger->info( "Payment recorded for order {$order_id} after its gift cards were held back; issuing them now.", array( 'order_id' => $order_id ), true );

		if ( $this->try_process_giftcard_order( $order_id ) ) {
			return;
		}

		// Another pass holds the order. Whatever it decides, this retry runs the gate again
		// once the order is free, and finds the order issued if that pass issued it.
		if ( ! function_exists( 'as_schedule_single_action' ) || $this->issuance_retry_is_pending( $order_id, 0 ) ) {
			return;
		}

		as_schedule_single_action( time() + self::ISSUANCE_RETRY_DELAY, self::ISSUANCE_RETRY_HOOK, self::issuance_retry_args( $order_id, 1 ), PendingLeatActions::GROUP );
		$this->logger->info( "Gift card order {$order_id} was busy when its payment was recorded; issuing retry scheduled.", array( 'order_id' => $order_id ), true );
	}

	/**
	 * Whether the order's stored status is one that creates gift cards.
	 *
	 * Read past the object cache: the request recording a payment holds a copy of the order
	 * from before another request changed its status.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function order_at_issuance_status( $order ): bool {
		$status = $this->wp_giftcard_repository->get_committed_order_status( (int) $order->get_id() );
		if ( null !== $status ) {
			return in_array( $status, $this->issuance_statuses(), true );
		}

		$fresh = $this->wp_giftcard_repository->get_order( (int) $order->get_id() );

		return $fresh && $fresh->has_status( $this->issuance_statuses() );
	}

	/**
	 * The payment confirmation the database holds for the order, past a cached order object.
	 *
	 * @param \WC_Order $order The order.
	 * @return array|null
	 */
	private function committed_payment_confirmation( $order ): ?array {
		$confirmation = $this->wp_giftcard_repository->get_committed_order_meta( (int) $order->get_id(), WCOrders::GIFT_CARD_PAYMENT_CONFIRMED );

		return is_array( $confirmation ) && isset( $confirmation['source'] ) ? $confirmation : null;
	}

	/**
	 * Store the payment_complete() confirmation on an order, unless one is already there.
	 *
	 * @param \WC_Order $order          The order.
	 * @param string    $transaction_id Gateway transaction id, if any.
	 * @return void
	 */
	private function record_gateway_payment( $order, string $transaction_id ): void {
		if ( null !== $this->payment_confirmation( $order ) || ! $order->get_date_paid() ) {
			return;
		}

		// WooCommerce runs payment_complete() for every zero-total order; what paid it is the tender.
		if ( $this->record_giftcard_tender_payment( $order ) ) {
			return;
		}

		$order->update_meta_data(
			WCOrders::GIFT_CARD_PAYMENT_CONFIRMED,
			array(
				'source'         => GiftcardPaymentGate::SOURCE_PAYMENT_COMPLETE,
				'at'             => time(),
				'payment_method' => (string) $order->get_payment_method(),
				'transaction_id' => $transaction_id,
			)
		);
		$order->save_meta_data();
	}

	/**
	 * The order's stored payment confirmation, if any.
	 *
	 * @param \WC_Order $order The order.
	 * @return array|null
	 */
	public function payment_confirmation( $order ): ?array {
		$confirmation = $order->get_meta( WCOrders::GIFT_CARD_PAYMENT_CONFIRMED, true );

		return is_array( $confirmation ) && isset( $confirmation['source'] ) ? $confirmation : null;
	}

	/**
	 * Whether the order is paid enough to issue its gift cards; see GiftcardPaymentGate.
	 *
	 * @param \WC_Order  $order        The order.
	 * @param array|null $confirmation The payment confirmation to decide with; null for the one the order holds.
	 * @return string A GiftcardPaymentGate state.
	 */
	public function payment_gate_state( $order, ?array $confirmation = null ): string {
		/**
		 * Filters the payment methods whose gift cards wait for a merchant to confirm the payment.
		 *
		 * Add a gateway here when WooCommerce cannot know that its payment arrived, such as
		 * an invoice or pay-later method that marks orders as processing straight away.
		 *
		 * @since 5.6.0
		 *
		 * @param string[]  $methods Payment gateway ids. Default bacs, cheque and cod.
		 * @param \WC_Order $order   The order.
		 */
		$offline_methods = (array) apply_filters( 'leat_giftcard_offline_payment_methods', GiftcardPaymentGate::DEFAULT_OFFLINE_METHODS, $order );

		// Inside payment_complete() the payment is completing now, whether or not a fresh
		// read of the order already sees the confirmation written moments ago (order caches).
		$confirmation = $confirmation ?? $this->payment_confirmation( $order );
		if ( null === $confirmation && isset( $this->completing_payment[ (int) $order->get_id() ] ) ) {
			$confirmation = array( 'source' => GiftcardPaymentGate::SOURCE_PAYMENT_COMPLETE );
		}

		$total_cents = GiftcardAmountCalculator::to_cents( (float) $order->get_total() );

		return GiftcardPaymentGate::decide(
			$total_cents,
			(string) $order->get_payment_method(),
			(bool) $order->get_date_paid(),
			$confirmation,
			$this->is_payment_gate_order( $order ),
			$offline_methods,
			$total_cents <= 0 && null !== $this->giftcard_tender_payment( $order ),
			(bool) $order->get_meta( WCOrders::GIFT_CARD_SHORT_PAID, true )
		);
	}

	/**
	 * The Leat gift card tender that paid the order, when it paid all of it.
	 *
	 * Read from the tender hold ledger every time: a debit counts only while it is live,
	 * never because it was recorded once.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{tender_cents: int, payable_cents: int, transactions: string[]}|null Null when the tender did not pay the order.
	 */
	private function giftcard_tender_payment( $order ): ?array {
		$pending = GiftcardTenderHold::pending_cards_of( $order );
		if ( empty( $pending ) ) {
			return null;
		}

		$ledger  = GiftcardTenderHold::ledger_of( $order )['cards'];
		$debited = GiftcardPaymentGate::debited_tender_cents( $pending, $ledger );
		$payable = $this->payable_before_tender_cents( $order );
		if ( ! GiftcardPaymentGate::tender_pays( $payable, $debited ) ) {
			return null;
		}

		$transactions = array();
		foreach ( $pending as $card ) {
			$transactions[] = (string) $ledger[ $card['card_uuid'] ]['transaction_uuid'];
		}

		return array(
			'tender_cents'  => $debited,
			'payable_cents' => $payable,
			'transactions'  => $transactions,
		);
	}

	/**
	 * What the order costs after coupons and discounts, before gift card tender, in cents.
	 *
	 * Rebuilt from the order's own totals the way WooCommerce adds them up, not from the
	 * tender's stored original total, so a coupon always counts.
	 *
	 * @param \WC_Order $order The order.
	 * @return int
	 */
	private function payable_before_tender_cents( $order ): int {
		return GiftcardAmountCalculator::to_cents(
			(float) $order->get_subtotal()
			- (float) $order->get_discount_total()
			+ (float) $order->get_shipping_total()
			+ (float) $order->get_total_fees()
			+ (float) $order->get_total_tax()
		);
	}

	/**
	 * Record that Leat gift card tender paid a zero-total order, unless a confirmation is stored.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool Whether the tender payment was recorded.
	 */
	private function record_giftcard_tender_payment( $order ): bool {
		if ( null !== $this->payment_confirmation( $order ) || GiftcardAmountCalculator::to_cents( (float) $order->get_total() ) > 0 ) {
			return false;
		}

		$tender = $this->giftcard_tender_payment( $order );
		if ( null === $tender ) {
			return false;
		}

		$order->update_meta_data(
			WCOrders::GIFT_CARD_PAYMENT_CONFIRMED,
			array(
				'source'         => GiftcardPaymentGate::SOURCE_GIFTCARD_TENDER,
				'at'             => time(),
				'payment_method' => (string) $order->get_payment_method(),
				'tender_cents'   => $tender['tender_cents'],
				'payable_cents'  => $tender['payable_cents'],
				'transactions'   => $tender['transactions'],
			)
		);
		$order->save_meta_data();
		OrderNotes::add(
			$order,
			sprintf(
				/* translators: %s: amount paid with gift cards. */
				__( 'The order was paid in full with Leat gift cards (%s), so its gift cards are issued without a separate payment confirmation.', 'leat-crm' ),
				wp_strip_all_tags( wc_price( $tender['tender_cents'] / 100, array( 'currency' => $order->get_currency() ) ) )
			)
		);

		return true;
	}

	/**
	 * Explain why an order's gift cards were not created, for its order note and panel.
	 *
	 * @param \WC_Order $order The order.
	 * @param string    $state A GiftcardPaymentGate state other than PAID.
	 * @return string
	 */
	public function payment_gate_message( $order, string $state ): string {
		switch ( $state ) {
			case GiftcardPaymentGate::OFFLINE_UNCONFIRMED:
				$method = (string) $order->get_payment_method_title();
				return sprintf(
					/* translators: %s: payment method name, such as "Direct bank transfer". */
					__( 'No gift cards were created yet: %s is an offline payment method, so WooCommerce cannot tell whether the money has arrived. Once you have received the payment, use "Confirm payment for gift cards" in the Leat: Gift Card Delivery panel to create them.', 'leat-crm' ),
					'' !== $method ? $method : (string) $order->get_payment_method()
				);
			case GiftcardPaymentGate::ZERO_TOTAL:
				return __( 'No gift cards were created: the order total is zero and no Leat gift card payment covers it (a coupon or discount made it free, or a gift card used to pay was not charged or was refunded), so its gift cards are not issued automatically. To issue them anyway, use "Confirm payment for gift cards" in the Leat: Gift Card Delivery panel.', 'leat-crm' );
			default:
				if ( $order->get_meta( WCOrders::GIFT_CARD_SHORT_PAID, true ) ) {
					return __( 'No gift cards were created yet: the order was paid for a reduced total because a gift card used at checkout could not be charged. Once you have confirmed that the remaining amount arrived, use "Confirm payment for gift cards" in the Leat: Gift Card Delivery panel to create them.', 'leat-crm' );
				}

				return __( 'No gift cards were created yet: WooCommerce has not recorded a completed payment for this order. They are created once the payment completes. If you received the payment another way, use "Confirm payment for gift cards" in the Leat: Gift Card Delivery panel.', 'leat-crm' );
		}
	}

	/**
	 * The capability needed to confirm a payment for gift cards.
	 *
	 * @return string
	 */
	public function confirm_payment_capability(): string {
		/**
		 * Filters the capability needed to confirm an order's payment for its gift cards.
		 *
		 * @since 5.6.0
		 *
		 * @param string $capability Default manage_woocommerce.
		 */
		return (string) apply_filters( 'leat_giftcard_confirm_payment_capability', 'manage_woocommerce' );
	}

	/**
	 * Whether a paid order still waits for gift cards it should already have.
	 *
	 * True when the order is paid and sits at a status that creates gift cards, but none
	 * were created and creating them never started: the status hook ran before the order
	 * counted as paid. The delivery panel then offers to create them.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function paid_order_awaits_issuance( $order ): bool {
		return ! $order->get_meta( WCOrders::GIFT_CARD_CREATED, true )
			&& $order->has_status( $this->issuance_statuses() )
			&& $this->can_confirm_payment_for_status( $order )
			&& GiftcardPaymentGate::PAID === $this->payment_gate_state( $order )
			&& ! $this->order_has_started_issuance( $order );
	}

	/**
	 * The order statuses selected to cancel gift cards.
	 *
	 * @return string[]
	 */
	private function enabled_withdraw_statuses(): array {
		return array_keys( array_filter( (array) $this->settings->get_setting_value_by_id( 'giftcard_withdraw_order_statuses' ), static fn( $enabled ): bool => 'on' === $enabled ) );
	}

	/**
	 * Whether the order's status allows confirming its payment for gift cards.
	 *
	 * Not for orders that are unpaid at the gateway, dead, or in a status that cancels
	 * gift cards: the withdraw handler would reclaim the fresh cards.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function can_confirm_payment_for_status( $order ): bool {
		return ! $order->has_status( array_merge( array( 'pending', 'failed', 'cancelled', 'refunded', 'checkout-draft', 'trash' ), $this->enabled_withdraw_statuses() ) );
	}

	/**
	 * Confirm, as a merchant, that an order's payment arrived, then issue its gift cards.
	 *
	 * The confirmation is recorded with who made it and when (order meta and an order
	 * note) before the cards are created through the normal, locked issuance path, so
	 * a second confirmation only retries cards the first one could not create.
	 *
	 * An order that is already paid needs no confirmation. When it sits at a status that
	 * creates gift cards but has none (see paid_order_awaits_issuance()), the request
	 * creates them instead, with an audit note; the payment record is left as it is, so
	 * the gate keeps checking the payment itself.
	 *
	 * @param int    $order_id   Order ID.
	 * @param int    $user_id    ID of the confirming user.
	 * @param string $user_login Login of the confirming user.
	 * @return string One of: issued, not_issued, already_issued, in_progress, not_needed, status_not_allowed, not_found.
	 */
	public function confirm_payment_for_giftcards( int $order_id, int $user_id, string $user_login ): string {
		$order = $this->wp_giftcard_repository->get_order( $order_id );
		if ( ! $order || ! $this->order_has_giftcard_items( $order ) ) {
			return 'not_found';
		}
		if ( $order->get_meta( WCOrders::GIFT_CARD_CREATED, true ) ) {
			return 'already_issued';
		}

		if ( ! $this->can_confirm_payment_for_status( $order ) ) {
			return 'status_not_allowed';
		}

		$existing = $this->payment_confirmation( $order );
		if ( GiftcardPaymentGate::SOURCE_MERCHANT === ( $existing['source'] ?? '' ) ) {
			OrderNotes::add(
				$order,
				sprintf(
					/* translators: 1: user login, 2: user ID, 3: date and time of the first confirmation. */
					__( 'Payment for gift cards was already confirmed by %1$s (user ID %2$d) on %3$s; creating the gift cards that are still missing.', 'leat-crm' ),
					(string) ( $existing['user_login'] ?? '' ),
					(int) ( $existing['user_id'] ?? 0 ),
					wp_date( 'Y-m-d H:i', (int) ( $existing['at'] ?? 0 ) )
				)
			);
		} elseif ( GiftcardPaymentGate::PAID === $this->payment_gate_state( $order ) ) {
			if ( $this->order_has_started_issuance( $order ) ) {
				// Creation already began; a repeated request must not start it again.
				return 'in_progress';
			}
			if ( ! $order->has_status( $this->issuance_statuses() ) ) {
				// The cards are created when the order reaches its trigger status.
				return 'not_needed';
			}
			OrderNotes::add(
				$order,
				sprintf(
					/* translators: 1: user login, 2: user ID, 3: date and time. */
					__( 'Creating the gift cards of this paid order was requested by %1$s (user ID %2$d) on %3$s.', 'leat-crm' ),
					$user_login,
					$user_id,
					wp_date( 'Y-m-d H:i', time() )
				)
			);
		} else {
			$now = time();
			$order->update_meta_data(
				WCOrders::GIFT_CARD_PAYMENT_CONFIRMED,
				array(
					'source'         => GiftcardPaymentGate::SOURCE_MERCHANT,
					'at'             => $now,
					'user_id'        => $user_id,
					'user_login'     => $user_login,
					'payment_method' => (string) $order->get_payment_method(),
				)
			);
			$order->save_meta_data();
			OrderNotes::add(
				$order,
				sprintf(
					/* translators: 1: user login, 2: user ID, 3: date and time. */
					__( 'Payment for gift cards confirmed by %1$s (user ID %2$d) on %3$s.', 'leat-crm' ),
					$user_login,
					$user_id,
					wp_date( 'Y-m-d H:i', $now )
				)
			);
		}

		$this->process_giftcard_order( $order_id );

		$order = $this->wp_giftcard_repository->get_order( $order_id );

		return $order && $order->get_meta( WCOrders::GIFT_CARD_CREATED, true ) ? 'issued' : 'not_issued';
	}

	/**
	 * Whether creating the order's gift cards has already begun.
	 *
	 * A slot with a progress record, completion marker or card uuid was already allowed
	 * to issue (possibly before the payment gate existed), so finishing it is recovery,
	 * not a new issuance.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function order_has_started_issuance( $order ): bool {
		foreach ( $this->wp_giftcard_repository->get_order_items( (int) $order->get_id() ) as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( ! $product_id || ! $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) ) {
				continue;
			}

			$item_id  = (int) $item->get_id();
			$quantity = (int) $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				if (
					null !== $this->read_progress( $item_id, $i )
					|| wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_COMPLETE . '_' . $i, true )
					|| wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_UUID . '_' . $i, true )
				) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Add the order note explaining why its gift cards are held back, once per reason.
	 *
	 * Both the trigger status and the 'completed' fallback reach an unpaid order, so
	 * without the marker the same note would be added on each.
	 *
	 * @param \WC_Order $order The order.
	 * @param string    $state A GiftcardPaymentGate state other than PAID.
	 * @return void
	 */
	private function add_payment_gate_note( $order, string $state ): void {
		if ( $state === (string) $order->get_meta( WCOrders::GIFT_CARD_PAYMENT_GATE_NOTE, true ) ) {
			return;
		}

		$order->update_meta_data( WCOrders::GIFT_CARD_PAYMENT_GATE_NOTE, $state );
		$order->save_meta_data();
		OrderNotes::add_warning( $order, $this->payment_gate_message( $order, $state ) );
	}

	/**
	 * Whether an order contains at least one gift card product line.
	 *
	 * @param int $order_id The order ID.
	 * @return bool
	 */
	private function order_contains_giftcard( int $order_id ): bool {
		$order = $this->wp_giftcard_repository->get_order( $order_id );

		return $order ? $this->order_has_giftcard_items( $order ) : false;
	}

	/**
	 * Whether a loaded order contains at least one gift card product line.
	 *
	 * Single source of truth for gift-card order detection; see
	 * resolve_item_product_id() for how the configured product is found without
	 * loading a product object per line. Public so the admin delivery panel can
	 * recognise a gift card order whose cards have not been issued yet — the window
	 * in which correcting the recipient stops a wrong delivery instead of repairing one.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function order_has_giftcard_items( $order ): bool {
		foreach ( $order->get_items() as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( $product_id && $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolve the product id that carries gift-card configuration for a line item.
	 *
	 * Line items store _product_id, which for variation lines already holds the
	 * parent product id (where the gift-card program is configured), so no
	 * product object is loaded. Importer/API-built items may set only a
	 * variation id and leave _product_id at 0 — resolve the variation's parent
	 * through the post hierarchy instead of silently skipping the line.
	 *
	 * @param \WC_Order_Item $item Order line item.
	 * @return int The product id, or 0 when the item carries no resolvable product.
	 */
	private function resolve_item_product_id( $item ): int {
		if ( ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return 0;
		}

		$product_id = (int) $item->get_product_id();
		if ( ! $product_id && is_callable( array( $item, 'get_variation_id' ) ) ) {
			$variation_id = (int) $item->get_variation_id();
			if ( $variation_id ) {
				$product_id = (int) wp_get_post_parent_id( $variation_id );
			}
		}

		return $product_id;
	}

	/**
	 * Whether any gift-card slot on the order can still make progress.
	 *
	 * A slot is dead-ended when its progress record sits in a diagnostic state
	 * (creation-ambiguous or invalid) that is deliberately never auto-retried.
	 * Fresh slots (no record), resumable slots, and completed slots all count
	 * as actionable — a completed slot still needs the order-level created
	 * marker and the arm/send step if a previous pass stopped between the two.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function order_has_actionable_giftcard_slots( $order ): bool {
		foreach ( $this->wp_giftcard_repository->get_order_items( (int) $order->get_id() ) as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( ! $product_id || ! $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) ) {
				continue;
			}

			$item_id  = (int) $item->get_id();
			$quantity = (int) $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$progress = $this->read_progress( $item_id, $i );
				if ( null === $progress || ! in_array( $progress['state'] ?? null, self::DEAD_END_SLOT_STATES, true ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Process a gift card order while holding its operation lock.
	 *
	 * @param int $order_id      The order ID.
	 * @param int $retry_attempt Which automatic retry this pass is; 0 when it was not one.
	 * @return void
	 */
	private function process_giftcard_order_locked( int $order_id, int $retry_attempt = 0 ): void {
		$order = $this->wp_giftcard_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->error( "Order not found: {$order_id}" );
			return;
		}

		$this->logger->info( "process_giftcard_order triggered for order: {$order_id}", array( 'order_id' => $order_id ), true );

		$cards_created = 0;
		// Slots this pass failed for a reason another pass can get past.
		$unfinished_slots = array();

		// Defense in depth: both hook entry points are already gated by
		// maybe_process_giftcard_order(), but process_giftcard_order() is public.
		if ( ! $this->order_has_giftcard_items( $order ) ) {
			$this->logger->info(
				"No gift cards found in order {$order_id}, skipping processing",
				array(
					'order_id' => $order_id,
				),
				true
			);
			OrderNotes::add(
				$order,
				__( 'Leat: Gift card processing triggered but no gift card products were found in this order.', 'leat-crm' )
			);
			return;
		}

		if ( $this->connection_status->shop_uuid_invalid() ) {
			// A wrong-account Shop ID makes the funding transaction fail AFTER
			// the card was already created in Leat, stranding orphaned unfunded
			// cards in the tenant. Gate the public processing boundary before
			// minting anything: the order stays untouched, so re-triggering the
			// status once the shop selection is fixed processes it normally.
			OrderNotes::add_error(
				$order,
				__( 'Gift card processing is paused: the configured Leat Shop ID does not belong to the connected Leat account. Correct the shop selection in the Leat settings, then set this order to the gift card trigger status again.', 'leat-crm' )
			);
			return;
		}

		// An order at a status that cancels gift cards issues nothing, and nothing is stored for
		// its cards, so they issue as usual once the order is paid or set back to the gift card status.
		if ( $this->order_at_cancelling_status( $order ) ) {
			$this->logger->info( "Gift cards for order {$order_id} are not issued while it is at a cancelling status.", array( 'order_id' => $order_id ), true );
			OrderNotes::add_warning(
				$order,
				__( 'Gift cards on this order were not issued, because the order is at a status that cancels gift cards. They are issued if the order is paid or set back to the gift card status.', 'leat-crm' )
			);
			return;
		}

		$this->logger->info( "Starting to process gift card order: {$order_id}", array( 'order_id' => $order_id ), true );

		// What this pass reads through the cache must not be a copy a concurrent request
		// left there.
		$this->forget_cached_giftcard_item_meta( $order );

		// A request that loaded the order before another one issued its cards holds a copy without the marker.
		$giftcards_created = $order->get_meta( WCOrders::GIFT_CARD_CREATED, true )
			|| $this->wp_giftcard_repository->get_committed_order_meta( $order_id, WCOrders::GIFT_CARD_CREATED );
		$this->logger->info( "Gift cards already created for order {$order_id}: " . ( $giftcards_created ? 'yes' : 'no' ), array(), true );

		if ( $giftcards_created ) {
			$this->logger->info(
				'Giftcards already created for order',
				array(
					'order_id' => $order_id,
				),
				true
			);
			$this->repair_durable_slots_after_completion( $order );
			// A card whose funding failed while another card on the order was issued is finished here.
			// Without an API key the card keeps waiting for its funding.
			if ( ! $this->connection_status->is_api_key_missing() ) {
				$this->resume_unfunded_slots_after_completion( $order, $retry_attempt );
			}
			// Log-only: with the 'completed' fallback trigger a second, deduped pass
			// over an already-created order is expected (not an anomaly) and must
			// not leave a note on every such order — which is also why the
			// "creation started" note below sits after this guard.
			return;
		}

		// Gift cards are money: none is created, funded or emailed before the order is
		// paid, whatever status it reached (#156). The order is left untouched, so it
		// issues when the payment completes or a merchant confirms it.
		$payment_state = $this->payment_gate_state( $order );
		// A request that loaded the order before another one recorded its payment holds a copy
		// without the confirmation (#251): decide with the stored one before holding the cards back.
		if ( GiftcardPaymentGate::PAID !== $payment_state && null === $this->payment_confirmation( $order ) ) {
			$committed_confirmation = $this->committed_payment_confirmation( $order );
			if ( null !== $committed_confirmation ) {
				$payment_state = $this->payment_gate_state( $order, $committed_confirmation );
			}
		}
		if ( GiftcardPaymentGate::PAID !== $payment_state && ! $this->order_has_started_issuance( $order ) ) {
			$this->logger->info(
				"Gift cards for order {$order_id} are held back until it is paid.",
				array(
					'order_id' => $order_id,
					'state'    => $payment_state,
				),
				true
			);
			$this->add_payment_gate_note( $order, $payment_state );
			$this->held_back_by_gate[ $order_id ] = true;
			return;
		}

		// A zero-total order the gift card tender paid records why it issued (no-op otherwise).
		if ( GiftcardPaymentGate::PAID === $payment_state ) {
			$this->record_giftcard_tender_payment( $order );
		}

		// A pass that cannot make progress must also be note-silent: with the
		// 'completed' fallback trigger, an order whose creation dead-ended at the
		// trigger status (every slot creation-ambiguous or invalid — states that
		// are never auto-retried) is re-processed when it completes, and would
		// otherwise repeat its entire failure note set on every such transition.
		// The diagnosis notes were already added when the slots dead-ended.
		if ( ! $this->order_has_actionable_giftcard_slots( $order ) ) {
			$this->logger->info(
				"All gift card slots for order {$order_id} are dead-ended (ambiguous/invalid); skipping re-pass without notes.",
				array( 'order_id' => $order_id ),
				true
			);
			return;
		}

		// Without an API key nothing can be created, and a card whose creation failed is never
		// created again. The order is left untouched, so it issues as usual once connected.
		if ( $this->connection_status->is_api_key_missing() ) {
			OrderNotes::add_error(
				$order,
				__( 'Gift cards were not created: this site is not connected to Leat. Connect it in the Leat settings, then set this order to the gift card trigger status again.', 'leat-crm' )
			);
			return;
		}

		// OrderNotes::add prepends the "Leat: " prefix itself.
		OrderNotes::add( $order, __( 'Gift card creation started.', 'leat-crm' ) );

		$recipient_email = $this->wp_giftcard_repository->get_recipient_email_for_order( $order_id );
		$this->logger->info(
			"Retrieved recipient email for order {$order_id}: " . ( $recipient_email ? $recipient_email : 'null' ),
			array(
				'order_id' => $order_id,
			),
			true
		);

		$disable_recipient_email = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );

		$this->logger->info(
			'Gift card recipient email disabled setting: ' . ( 'on' === $disable_recipient_email ? 'yes' : 'no' ),
			array(
				'order_id' => $order_id,
			),
			true
		);

		if ( 'on' === $disable_recipient_email ) {
			OrderNotes::add( $order, __( 'Gift card recipient email is disabled in settings; the gift card will be sent to the buyer\'s own email address.', 'leat-crm' ) );
		} elseif ( empty( $recipient_email ) && $this->order_has_order_level_giftcards( $order ) ) {
			// Only cards bought through the checkout fields use this recipient; personalized ones carry their own.
			OrderNotes::add_warning( $order, __( 'No gift card recipient email was found; the gift card will be sent to the buyer\'s own email address instead. This could also mean that something went wrong with the checkout process.', 'leat-crm' ) );
		}

		$items = $this->wp_giftcard_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			$this->logger->error( "No items found in order: {$order_id}" );
			return;
		}

		foreach ( $items as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( ! $product_id ) {
				continue;
			}

			$program_uuid = $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id );
			if ( ! $program_uuid ) {
				continue;
			}

			$quantity = $item->get_quantity();
			// IMPORTANT: Use $item->get_product() to get the actual product (variation or simple).
			// Using wc_get_product( $product_id ) returns the parent for variations!
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			// Add note about starting to create gift cards.
			OrderNotes::add(
				$order,
				sprintf(
					// translators: 1: quantity of gift cards, 2: product name.
					__( 'Starting to create %1$d gift card(s) for %2$s.', 'leat-crm' ),
					$quantity,
					$product->get_name()
				)
			);

			// A Leat gift card product line carries the face value and price chosen in the
			// cart; fund that, whatever the product says now, unless less was paid for it.
			$face_value      = (int) wc_get_order_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_FACE_VALUE, true );
			$purchase_price  = (int) wc_get_order_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_PURCHASE_PRICE, true );
			$paid_line_cents = GiftcardAmountCalculator::to_cents( (float) $item->get_total() + (float) $item->get_total_tax() );
			$funding         = null;
			if ( $face_value > 0 ) {
				$funding = GiftcardAmountCalculator::face_value_funding(
					$face_value,
					$purchase_price,
					$paid_line_cents,
					(int) $quantity
				);
				// Prices set in another currency (a currency switcher) can't be compared with the chosen amount.
				// The store's own currency, not get_woocommerce_currency(), which switchers change per visitor.
				if ( $funding['short'] && $order->get_currency() !== get_option( 'woocommerce_currency' ) ) {
					$funding = array(
						'amount' => $face_value,
						'short'  => false,
					);
				}
				// Noted once, while the line still has cards to create.
				if ( $funding['short'] && $this->line_has_uncreated_cards( (int) $item->get_id(), (int) $quantity ) ) {
					OrderNotes::add_warning(
						$order,
						sprintf(
							/* translators: 1: product name, 2: gift card value, 3: amount the card is funded with. */
							__( 'Less was paid for %1$s than its %2$s gift card value, so each card is funded with the paid share: %3$s.', 'leat-crm' ),
							$product->get_name(),
							wp_strip_all_tags( wc_price( $face_value / 100, array( 'currency' => $order->get_currency() ) ) ),
							wp_strip_all_tags( wc_price( $funding['amount'] / 100, array( 'currency' => $order->get_currency() ) ) )
						)
					);
				}
			}

			// A converted product's settings from before conversion, for a line that predates it.
			$line_backup = $this->line_backup( (int) $product_id, $product, $item, $order );

			for ( $i = 1; $i <= $quantity; $i++ ) {
				$item_id  = (int) $item->get_id();
				$progress = null;
				// Check if promotional mode is enabled for this product.
				$is_promotional = $this->legacy_use_regular_price( $product_id, $line_backup );

				$amount_in_cents      = $this->calculate_giftcard_amount( $product, $item, $line_backup );
				$amount_paid_in_cents = $paid_line_cents;

				if ( null !== $funding ) {
					$amount_in_cents = $funding['amount'];
					$is_promotional  = $purchase_price !== $face_value;
				}
				if ( $amount_in_cents <= 0 ) {
					OrderNotes::add_error(
						$order,
						sprintf(
							// translators: 1: product name.
							__( 'Invalid amount (0 or negative) for gift card for %1$s.', 'leat-crm' ),
							$product->get_name()
						)
					);
					continue;
				}

				$completion = wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_COMPLETE . '_' . $i, true );
				if ( GiftcardSlotState::VERSION === $completion || (string) GiftcardSlotState::VERSION === $completion ) {
					++$cards_created;
					continue;
				}

				if ( ! $this->is_new_protocol_order( $order ) ) {
					if ( $this->process_legacy_slot( $order, $item_id, $i, $program_uuid, $amount_in_cents, $amount_paid_in_cents, $is_promotional ) ) {
						++$cards_created;
					} else {
						$unfinished_slots[] = array( $item_id, $i );
					}
					continue;
				}

				$progress = $this->read_progress( $item_id, $i );
				if ( null !== $progress ) {
					$resumed = GiftcardSlotState::INVALID === ( $progress['state'] ?? null )
						? $progress
						: GiftcardSlotState::resume( $progress, time() );
					if ( $resumed !== $progress && ! $this->write_progress( $item_id, $i, $resumed ) ) {
						$this->add_intervention_note( $order, $item_id, $i, $resumed );
						$unfinished_slots[] = array( $item_id, $i );
						continue;
					}
					$progress = $resumed;
				} else {
					// The order moved to a cancelling status during this pass: nothing is stored, so
					// the card issues once the order is paid or reinstated.
					if ( $this->order_at_cancelling_status( $order ) ) {
						continue;
					}
					$progress = GiftcardSlotState::snapshot(
						wp_generate_uuid4(),
						(int) $order->get_id(),
						$item_id,
						$i,
						$program_uuid,
						$amount_in_cents,
						$amount_paid_in_cents,
						$is_promotional,
						time()
					);
				}
				if ( GiftcardSlotState::CREATING === $progress['state'] && ! $this->write_progress( $item_id, $i, $progress ) ) {
					$this->add_intervention_note( $order, $item_id, $i, $progress );
					$unfinished_slots[] = array( $item_id, $i );
					continue;
				}
				if ( GiftcardSlotState::INVALID === ( $progress['state'] ?? null ) ) {
					if ( $this->write_progress( $item_id, $i, $progress ) ) {
						$this->add_invalid_progress_note( $order, $item_id, $i, $progress );
					} else {
						$this->add_intervention_note( $order, $item_id, $i, $progress );
					}
					continue;
				}
				if ( ! $this->progress_matches_slot( $progress, (int) $order->get_id(), $item_id, $i, $program_uuid, $amount_in_cents, $amount_paid_in_cents, $is_promotional ) ) {
					$this->add_intervention_note( $order, $item_id, $i, $progress );
					continue;
				}

				if ( $this->advance_slot( $order, $item_id, $i, $progress ) ) {
					++$cards_created;
				} else {
					$unfinished_slots[] = array( $item_id, $i );
				}
			}
		}

		// Only mark the order created — and arm/send — when at least one card was
		// actually minted. Gating on "the order has gift-card items" alone flagged
		// the order created even when every create_giftcard() failed, then
		// armed/sent zero cards. Reaching this point implies the order has
		// gift-card items — the no-giftcards case returned above.
		if ( $cards_created > 0 ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_CREATED, true );
			$order->save();

			$this->send_unless_cancelled( $order );

			OrderNotes::add_success( $order, __( 'Gift card processing completed.', 'leat-crm' ) );

			// Another card on the order could not be funded yet: retry it like a pass that issued nothing.
			if ( ! empty( $unfinished_slots ) ) {
				$this->schedule_issuance_retry( $order, $retry_attempt, $unfinished_slots );
			}
		} else {
			OrderNotes::add_error(
				$order,
				__( 'Gift card processing finished but no gift cards could be created. The order was not marked as completed so processing can be retried.', 'leat-crm' )
			);

			$this->schedule_issuance_retry( $order, $retry_attempt, $unfinished_slots );
		}
	}

	/**
	 * Drop the cached item meta of every line on an order before a pass reads it.
	 *
	 * A concurrent request can leave a pre-write copy of a line's meta in a persistent object
	 * cache after an earlier pass's last checkpoint write. Progress records are read from the
	 * database whatever the cache holds (read_progress()), but a pass also reads completion
	 * markers and card UUIDs, which load the committed rows once the copy is gone.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function forget_cached_giftcard_item_meta( $order ): void {
		foreach ( $this->wp_giftcard_repository->get_order_items( (int) $order->get_id() ) as $item ) {
			wp_cache_delete( (int) $item->get_id(), 'order_item_meta' );
		}
	}

	/**
	 * Schedule another issuing pass after one that issued nothing, while a slot can still move on.
	 *
	 * Run again, a pass only resumes from committed checkpoints: a created card is funded, an
	 * unconfirmed funding is matched against the card's transaction history, and a slot that
	 * never reached the API starts over. Nothing that can call the API twice is retried, because
	 * creation-ambiguous and invalid slots are dead ends. Without this, a pass that stopped on a
	 * transient read-back left the card unsent until someone moved the order to its status again.
	 *
	 * @param \WC_Order                     $order            The order.
	 * @param int                           $retry_attempt    Which automatic retry the failed pass was; 0 when it was not one.
	 * @param array<int,array{0:int,1:int}> $unfinished_slots Item ID and card index of each slot the pass could not finish.
	 * @return void
	 */
	private function schedule_issuance_retry( $order, int $retry_attempt, array $unfinished_slots ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		if ( ! $this->any_slot_can_resume( $unfinished_slots ) ) {
			return;
		}

		$next_attempt = $retry_attempt + 1;
		if ( $next_attempt > self::ISSUANCE_RETRY_LIMIT ) {
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %d: number of automatic retries. */
					_n(
						'Gift card issuing was retried automatically %d time without success. Set this order to the gift card trigger status again to retry.',
						'Gift card issuing was retried automatically %d times without success. Set this order to the gift card trigger status again to retry.',
						self::ISSUANCE_RETRY_LIMIT,
						'leat-crm'
					),
					self::ISSUANCE_RETRY_LIMIT
				)
			);
			return;
		}

		// Two passes can fail on one order (the status hook and a merchant's re-trigger): one round at a time.
		if ( $this->issuance_retry_is_pending( (int) $order->get_id(), $retry_attempt ) ) {
			return;
		}

		$delay = self::ISSUANCE_RETRY_DELAY * $next_attempt;
		as_schedule_single_action( time() + $delay, self::ISSUANCE_RETRY_HOOK, self::issuance_retry_args( (int) $order->get_id(), $next_attempt ), PendingLeatActions::GROUP );

		OrderNotes::add(
			$order,
			sprintf(
				/* translators: 1: minutes until the retry, 2: this retry's number, 3: number of automatic retries. */
				__( 'Gift card issuing will be retried automatically in %1$d minutes (attempt %2$d of %3$d).', 'leat-crm' ),
				intdiv( $delay, 60 ),
				$next_attempt,
				self::ISSUANCE_RETRY_LIMIT
			)
		);
	}

	/**
	 * Whether any of these slots is in a state another pass can move on from.
	 *
	 * @param array<int,array{0:int,1:int}> $slots Item ID and card index of each slot.
	 * @return bool
	 */
	private function any_slot_can_resume( array $slots ): bool {
		foreach ( $slots as $slot ) {
			// A card whose line was refunded before it was issued, or that was withdrawn, is never issued.
			if ( $this->card_closed( (int) $slot[0], (int) $slot[1] ) ) {
				continue;
			}

			$progress = $this->read_progress( $slot[0], $slot[1] );
			if ( null === $progress || ! in_array( $progress['state'] ?? null, self::DEAD_END_SLOT_STATES, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether another automatic retry of an order is waiting to run.
	 *
	 * @param int $order_id        Order ID.
	 * @param int $running_attempt The retry running now, which Action Scheduler still lists; 0 when none is.
	 * @return bool
	 */
	private function issuance_retry_is_pending( int $order_id, int $running_attempt ): bool {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return false;
		}

		for ( $attempt = 1; $attempt <= self::ISSUANCE_RETRY_LIMIT; $attempt++ ) {
			if ( $attempt !== $running_attempt && as_has_scheduled_action( self::ISSUANCE_RETRY_HOOK, self::issuance_retry_args( $order_id, $attempt ), PendingLeatActions::GROUP ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Action Scheduler args for an issuing retry (ISSUANCE_RETRY_HOOK).
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Which automatic retry this is.
	 * @return array{order_id:int,attempt:int}
	 */
	private static function issuance_retry_args( int $order_id, int $attempt ): array {
		return array(
			'order_id' => $order_id,
			'attempt'  => $attempt,
		);
	}

	/**
	 * Run a scheduled issuing retry for an order that is still waiting for its gift cards.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Which automatic retry this is.
	 * @return void
	 */
	public function run_issuance_retry( $order_id, $attempt = 1 ): void {
		if ( $this->defer_while_disconnected( self::ISSUANCE_RETRY_HOOK, self::issuance_retry_args( (int) $order_id, (int) $attempt ) ) ) {
			return;
		}

		$order = $this->wp_giftcard_repository->get_order( (int) $order_id );
		if ( ! $order || ! $this->order_has_giftcard_items( $order ) ) {
			return;
		}

		// Issued since (a merchant re-triggered it) with no card left to fund, or moved off its
		// issuing status (refunded, cancelled).
		if ( ( $order->get_meta( WCOrders::GIFT_CARD_CREATED, true ) && ! $this->has_unfunded_slot( $order ) ) || ! $order->has_status( $this->issuance_statuses() ) ) {
			$this->logger->info(
				"Gift card issuing retry for order {$order_id} skipped: already issued or no longer at an issuing status.",
				array(
					'order_id' => (int) $order_id,
					'attempt'  => (int) $attempt,
				),
				true
			);
			return;
		}

		if ( $this->try_process_giftcard_order( (int) $order_id, max( 1, (int) $attempt ) ) ) {
			if ( $order->get_meta( WCOrders::GIFT_CARD_RETRY_BUSY, true ) ) {
				$order->delete_meta_data( WCOrders::GIFT_CARD_RETRY_BUSY );
				$order->save_meta_data();
			}
			return;
		}

		$this->defer_busy_issuance_retry( $order, max( 1, (int) $attempt ) );
	}

	/**
	 * Run an issuing retry again shortly when another pass holds the order (#251).
	 *
	 * A refund's cancellation, or a pass started by the payment or a merchant, can hold the
	 * order's lock when the retry comes due. The same attempt runs again a minute later, a
	 * bounded number of times, then a note hands the order back to the merchant.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $attempt Which automatic retry found the order busy.
	 * @return void
	 */
	private function defer_busy_issuance_retry( $order, int $attempt ): void {
		$busy = (int) $order->get_meta( WCOrders::GIFT_CARD_RETRY_BUSY, true ) + 1;

		if ( $busy > self::ISSUANCE_BUSY_RETRY_LIMIT || ! function_exists( 'as_schedule_single_action' ) ) {
			$order->delete_meta_data( WCOrders::GIFT_CARD_RETRY_BUSY );
			$order->save_meta_data();
			OrderNotes::add_error(
				$order,
				__( 'Gift card issuing could not run: other gift card work kept this order busy. Set this order to the gift card trigger status again to retry.', 'leat-crm' )
			);
			return;
		}

		// @phpstan-ignore argument.type (WooCommerce stores scalar metadata values; its stub omits integers.)
		$order->update_meta_data( WCOrders::GIFT_CARD_RETRY_BUSY, $busy );
		$order->save_meta_data();
		// No pending check: the running action itself still counts as scheduled.
		as_schedule_single_action( time() + self::ISSUANCE_BUSY_RETRY_DELAY, self::ISSUANCE_RETRY_HOOK, self::issuance_retry_args( (int) $order->get_id(), $attempt ), PendingLeatActions::GROUP );
		$this->logger->info(
			'Gift card issuing retry found the order busy; running it again shortly.',
			array(
				'order_id' => (int) $order->get_id(),
				'attempt'  => $attempt,
				'busy'     => $busy,
			),
			true
		);
	}

	/**
	 * Whether an order carries the exact current gift card protocol marker.
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return bool
	 */
	private function is_new_protocol_order( $order ): bool {
		$version = $order->get_meta( WCOrders::GIFT_CARD_PROTOCOL, true );

		return GiftcardSlotState::VERSION === $version || (string) GiftcardSlotState::VERSION === $version;
	}

	/**
	 * Whether an order was created while the payment gate existed, see GiftcardPaymentGate.
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return bool
	 */
	private function is_payment_gate_order( $order ): bool {
		$version = $order->get_meta( WCOrders::GIFT_CARD_PAYMENT_GATE, true );

		return GiftcardPaymentGate::VERSION === $version || (string) GiftcardPaymentGate::VERSION === $version;
	}

	/**
	 * Build the indexed progress metadata key.
	 *
	 * @param int $index One-based card index.
	 * @return string
	 */
	private function progress_key( int $index ): string {
		return WCOrders::GIFT_CARD_PROGRESS . '_' . $index;
	}

	/**
	 * Read one slot's progress record from the row the database committed.
	 *
	 * Never through the object cache: a stale copy without the record would start a new
	 * creation and mint a second card, and a copy still at "creating" would make a created
	 * card ambiguous. Dropping the cache first is not enough, because a concurrent request
	 * can put the stale copy back before the read.
	 *
	 * @param int $item_id Item ID.
	 * @param int $index   One-based card index.
	 * @return array|null
	 */
	private function read_progress( int $item_id, int $index ): ?array {
		$raw = $this->wp_giftcard_repository->get_committed_item_meta( $item_id, $this->progress_key( $index ) );
		if ( false === $raw || null === $raw || '' === $raw ) {
			return null;
		}

		return is_array( $raw ) ? $raw : GiftcardSlotState::resume( $raw, time() );
	}

	/**
	 * Persist progress and verify the stored value.
	 *
	 * @param int   $item_id Item ID.
	 * @param int   $index   One-based card index.
	 * @param array $progress Progress snapshot.
	 * @return bool
	 */
	private function write_progress( int $item_id, int $index, array $progress ): bool {
		$key = $this->progress_key( $index );
		wc_update_order_item_meta( $item_id, $key, $progress );

		return $this->item_meta_verified( $item_id, $key, $progress );
	}

	/**
	 * Verify a just-written item meta value, tolerating a stale object cache.
	 *
	 * The protocol fails closed on an unverified write, because it must not call
	 * the non-idempotent gift card API without durable evidence of its intent.
	 * On sites running a shared persistent object cache, a concurrent request can
	 * re-prime the `order_item_meta` group between our write and our read-back, so
	 * the cached read can return the pre-write copy even though the row committed.
	 * Flushing once and reading through the cache again was not enough: a request
	 * that completes the order at the same moment as the payment webhook can put
	 * the stale copy back before the second read (#103 recurred on a live store).
	 * A mismatch is therefore settled against the row the database committed,
	 * which is the durable evidence the protocol needs. A write that did not
	 * persist, or a different record under our key, still fails closed.
	 *
	 * @param int    $item_id  Item ID.
	 * @param string $key      Meta key.
	 * @param mixed  $expected Value that was just written.
	 * @return bool
	 */
	private function item_meta_verified( int $item_id, string $key, $expected ): bool {
		$this->last_unverified_readback = null;

		$cached = wc_get_order_item_meta( $item_id, $key, true );
		if ( $this->item_meta_value_matches( $expected, $cached ) ) {
			return true;
		}

		$committed = $this->wp_giftcard_repository->get_committed_item_meta( $item_id, $key );
		// Whatever the cache holds is wrong either way; later reads load the row.
		wp_cache_delete( $item_id, 'order_item_meta' );

		if ( $this->item_meta_value_matches( $expected, $committed ) ) {
			return true;
		}

		$this->last_unverified_readback = array(
			'key'       => $key,
			'cached'    => $this->describe_meta_value( $cached ),
			'committed' => $this->describe_meta_value( $committed ),
		);

		return false;
	}

	/**
	 * Summarize a read-back value for a diagnosis note: a progress record's state and
	 * operation, or a short scalar. Never the whole record.
	 *
	 * @param mixed $value Value read back.
	 * @return string
	 */
	private function describe_meta_value( $value ): string {
		if ( false === $value || null === $value || '' === $value ) {
			return 'missing';
		}
		if ( is_array( $value ) ) {
			$state     = isset( $value['state'] ) && is_scalar( $value['state'] ) ? (string) $value['state'] : 'no state';
			$operation = isset( $value['operation_uuid'] ) && is_string( $value['operation_uuid'] ) ? substr( $value['operation_uuid'], 0, 8 ) : '';
			return '' !== $operation ? "{$state} ({$operation})" : $state;
		}
		if ( is_scalar( $value ) ) {
			return substr( (string) $value, 0, 40 );
		}

		return gettype( $value );
	}

	/**
	 * Verify that immutable persisted evidence belongs to the current slot.
	 *
	 * @param array  $progress       Progress record.
	 * @param int    $order_id       Order ID.
	 * @param int    $item_id        Item ID.
	 * @param int    $index          One-based card index.
	 * @param string $program_uuid   Program UUID.
	 * @param int    $issued_cents   Issued value.
	 * @param int    $paid_cents     Paid value.
	 * @param bool   $is_promotional Promotional mode.
	 * @return bool
	 */
	private function progress_matches_slot( array $progress, int $order_id, int $item_id, int $index, string $program_uuid, int $issued_cents, int $paid_cents, bool $is_promotional ): bool {
		return isset( $progress['order_id'], $progress['item_id'], $progress['index'], $progress['program_uuid'], $progress['issued_cents'], $progress['paid_cents'], $progress['promotional'] )
			&& $order_id === $progress['order_id']
			&& $item_id === $progress['item_id']
			&& $index === $progress['index']
			&& $program_uuid === $progress['program_uuid']
			&& $issued_cents === $progress['issued_cents']
			&& $paid_cents === $progress['paid_cents']
			&& $is_promotional === $progress['promotional'];
	}

	/**
	 * Preserve historical indexed UUIDs and fail closed for unknown legacy slots.
	 *
	 * @param \WC_Order $order          Order object.
	 * @param int       $item_id        Item ID.
	 * @param int       $index          One-based card index.
	 * @param string    $program_uuid   Program UUID.
	 * @param int       $issued_cents   Issued value.
	 * @param int       $paid_cents     Paid value.
	 * @param bool      $is_promotional Promotional mode.
	 * @return bool
	 */
	private function process_legacy_slot( $order, int $item_id, int $index, string $program_uuid, int $issued_cents, int $paid_cents, bool $is_promotional ): bool {
		$legacy_uuid = wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_UUID . '_' . $index, true );
		if ( is_string( $legacy_uuid ) && '' !== $legacy_uuid ) {
			return true;
		}

		$progress = $this->read_progress( $item_id, $index );
		if ( null === $progress ) {
			$progress = GiftcardSlotState::snapshot(
				wp_generate_uuid4(),
				(int) $order->get_id(),
				$item_id,
				$index,
				$program_uuid,
				$issued_cents,
				$paid_cents,
				$is_promotional,
				time()
			);
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				return false;
			}
		}
		if ( GiftcardSlotState::CREATING === ( $progress['state'] ?? null ) ) {
			$progress = GiftcardSlotState::transition( $progress, GiftcardSlotState::LEGACY_CREATION_AMBIGUOUS, array(), time() );
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				return false;
			}
		}
		if ( GiftcardSlotState::INVALID === ( $progress['state'] ?? null ) ) {
			$this->write_progress( $item_id, $index, $progress );
			$this->last_unverified_readback = null;
			$this->add_invalid_progress_note( $order, $item_id, $index, $progress );
			return false;
		}
		if ( ! $this->progress_matches_slot( $progress, (int) $order->get_id(), $item_id, $index, $program_uuid, $issued_cents, $paid_cents, $is_promotional ) ) {
			$this->add_intervention_note( $order, $item_id, $index, $progress );
			return false;
		}
		$this->add_creation_ambiguity_note( $order, $item_id, $index, $progress );

		return false;
	}

	/**
	 * Finish the cards still waiting for their funding on an order whose other cards were issued.
	 *
	 * Once one card is issued the order is marked created, and that used to end issuing for the
	 * whole order. A card created in Leat whose funding failed (CREATED or FUNDING_AMBIGUOUS) is
	 * now advanced here with the same guards as the first pass: never in the pass it failed in,
	 * only when Leat shows it was never funded, and never once a refund stopped it. A card is never
	 * created here. Cards that finish are sent, and a retry is scheduled while any is left.
	 *
	 * @param \WC_Order $order         The order.
	 * @param int       $retry_attempt The automatic retry running now; 0 for a trigger.
	 * @return void
	 */
	private function resume_unfunded_slots_after_completion( $order, int $retry_attempt ): void {
		$order_id   = (int) $order->get_id();
		$unfinished = array();
		$finished   = 0;

		foreach ( $this->unfunded_slots( $order ) as $slot ) {
			list( $item_id, $index, $progress, $resumed ) = $slot;

			// A resumed state is stored before anything reaches Leat, as the issuing pass does.
			if ( $resumed && ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				$unfinished[] = array( $item_id, $index );
				continue;
			}

			if ( $this->advance_slot( $order, $item_id, $index, $progress ) ) {
				++$finished;
			} else {
				$unfinished[] = array( $item_id, $index );
			}
		}

		if ( $finished > 0 ) {
			$this->send_unless_cancelled( $order );
		}

		if ( ! empty( $unfinished ) ) {
			$this->schedule_issuance_retry( $order, $retry_attempt, $unfinished );
		}

		if ( $finished > 0 || ! empty( $unfinished ) ) {
			$this->logger->info(
				'Resumed gift cards waiting for their funding on an issued order',
				array(
					'order_id'   => $order_id,
					'finished'   => $finished,
					'unfinished' => count( $unfinished ),
				),
				true
			);
		}
	}

	/**
	 * Whether the order has a card created in Leat that still waits for its funding.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function has_unfunded_slot( $order ): bool {
		return array() !== $this->unfunded_slots( $order );
	}

	/**
	 * The order's cards created in Leat but not funded yet, and not stopped by a refund.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{0:int,1:int,2:array,3:bool}> Item ID, card index, resumed progress, and whether resuming changed it.
	 */
	private function unfunded_slots( $order ): array {
		$order_id = (int) $order->get_id();
		$slots    = array();

		foreach ( $this->wp_giftcard_repository->get_order_items( $order_id ) as $item ) {
			$item_id  = (int) $item->get_id();
			$quantity = (int) $item->get_quantity();
			for ( $index = 1; $index <= $quantity; $index++ ) {
				if ( $this->card_closed( $item_id, $index ) ) {
					continue;
				}

				$progress = $this->read_progress( $item_id, $index );
				if ( null === $progress ) {
					continue;
				}

				// Resumed first, so a card left at "funding" by a request that died mid-call is
				// picked up as ambiguous, like the issuing pass does.
				$validated = GiftcardSlotState::resume( $progress, time() );
				if (
					! in_array( $validated['state'] ?? null, array( GiftcardSlotState::CREATED, GiftcardSlotState::FUNDING_AMBIGUOUS ), true )
					|| ( $validated['order_id'] ?? null ) !== $order_id
					|| ( $validated['item_id'] ?? null ) !== $item_id
					|| ( $validated['index'] ?? null ) !== $index
				) {
					continue;
				}

				$slots[] = array( $item_id, $index, $validated, $validated !== $progress );
			}
		}

		return $slots;
	}

	/**
	 * Repair only locally durable funded/finalized slots behind the global guard.
	 *
	 * This path deliberately has no creation, funding, or history reconciliation.
	 * Missing, interrupted, ambiguous, invalid, or mismatched slots remain closed.
	 *
	 * @param \WC_Order $order Order object.
	 * @return void
	 */
	private function repair_durable_slots_after_completion( $order ): void {
		$order_id = (int) $order->get_id();
		foreach ( $this->wp_giftcard_repository->get_order_items( $order_id ) as $item ) {
			$item_id  = (int) $item->get_id();
			$quantity = (int) $item->get_quantity();
			for ( $index = 1; $index <= $quantity; $index++ ) {
				// A card a refund stopped is never finalized, even when its cancellation failed, nor a withdrawn one.
				if ( $this->card_closed( $item_id, $index ) ) {
					continue;
				}

				$progress = $this->read_progress( $item_id, $index );
				if ( null === $progress || ! in_array( $progress['state'] ?? null, array( GiftcardSlotState::FUNDED, GiftcardSlotState::FINALIZED ), true ) ) {
					continue;
				}

				$validated = GiftcardSlotState::resume( $progress, time() );
				if (
					$validated !== $progress
					|| ( $progress['order_id'] ?? null ) !== $order_id
					|| ( $progress['item_id'] ?? null ) !== $item_id
					|| ( $progress['index'] ?? null ) !== $index
				) {
					$this->add_intervention_note( $order, $item_id, $index, $progress );
					continue;
				}

				if ( ! $this->finalize_slot( $item_id, $index, $progress ) ) {
					$this->add_intervention_note( $order, $item_id, $index, $progress );
				}
			}
		}
	}

	/**
	 * Advance one checkpointed slot without repeating an ambiguous remote effect.
	 *
	 * @param \WC_Order $order    Order object.
	 * @param int       $item_id  Item ID.
	 * @param int       $index    One-based card index.
	 * @param array     $progress Valid progress record.
	 * @return bool Whether the slot is finalized.
	 */
	private function advance_slot( $order, int $item_id, int $index, array $progress ): bool {
		$funding_error = null;
		// A slot whose funding failed in this pass is never sent its funding again in the same pass.
		$funding_failed_in_this_pass = false;

		// Before anything reaches Leat: a card a refund stopped, or one on an order at a cancelling
		// status, is never created, funded or sent.
		if ( $this->issuing_stopped( $order, $item_id, $index, $progress ) ) {
			return false;
		}

		if ( in_array( $progress['state'], array( GiftcardSlotState::CREATION_AMBIGUOUS, GiftcardSlotState::LEGACY_CREATION_AMBIGUOUS ), true ) ) {
			$this->add_creation_ambiguity_note( $order, $item_id, $index, $progress );
			return false;
		}
		if ( GiftcardSlotState::INVALID === $progress['state'] ) {
			$this->add_invalid_progress_note( $order, $item_id, $index, $progress );
			return false;
		}

		if ( GiftcardSlotState::CREATING === $progress['state'] ) {
			try {
				$giftcard = $this->leat_giftcard_repository->create_giftcard( $progress['program_uuid'] );
			} catch ( \Throwable $throwable ) {
				$this->logger->error( 'Gift card creation response was not confirmed.', array( 'error' => $throwable->getMessage() ) );
				$giftcard = null;
			}

			if ( ! is_array( $giftcard ) || empty( $giftcard['uuid'] ) ) {
				$create_error = $this->leat_giftcard_repository->get_last_create_error();
				$progress     = GiftcardSlotState::transition( $progress, GiftcardSlotState::CREATION_AMBIGUOUS, array(), time() );
				$this->write_progress( $item_id, $index, $progress );
				$this->last_unverified_readback = null;
				$this->add_creation_ambiguity_note(
					$order,
					$item_id,
					$index,
					$progress,
					is_string( $create_error ) && '' !== $create_error
						? sprintf( 'Leat reported: %s', $create_error )
						: null
				);
				return false;
			}

			$expiry_ts = $this->normalize_expiry_to_timestamp( $giftcard['expiration_date'] ?? null );
			$progress  = GiftcardSlotState::transition(
				$progress,
				GiftcardSlotState::CREATED,
				array(
					'card_uuid'  => (string) $giftcard['uuid'],
					'card_hash'  => isset( $giftcard['hash'] ) ? (string) $giftcard['hash'] : '',
					'card_id'    => isset( $giftcard['id'] ) ? (int) $giftcard['id'] : 0,
					'expires_at' => null === $expiry_ts ? 0 : $expiry_ts,
				),
				time()
			);
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				return false;
			}
		}

		if ( GiftcardSlotState::CREATED === $progress['state'] ) {
			$shop_uuid = get_option( 'leat_shop_uuid', null );
			if ( ! is_string( $shop_uuid ) || '' === $shop_uuid ) {
				$this->add_invalid_progress_note( $order, $item_id, $index, $progress );
				return false;
			}

			$progress = GiftcardSlotState::transition(
				$progress,
				GiftcardSlotState::FUNDING,
				array(
					'shop_uuid'    => $shop_uuid,
					'attempted_at' => time(),
				),
				time()
			);
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				return false;
			}

			try {
				$transaction = $this->leat_giftcard_repository->create_transaction(
					$progress['card_uuid'],
					$progress['issued_cents'],
					$progress['shop_uuid']
				);
			} catch ( \Throwable $throwable ) {
				$this->logger->error( 'Gift card funding response was not confirmed.', array( 'error' => $throwable->getMessage() ) );
				$funding_error = $throwable->getMessage();
				$transaction   = null;
			}
			$transaction_uuid = is_array( $transaction ) ? ( $transaction['uuid'] ?? null ) : null;
			if ( is_string( $transaction_uuid ) && '' !== $transaction_uuid ) {
				$progress = GiftcardSlotState::transition( $progress, GiftcardSlotState::FUNDED, array( 'transaction_uuid' => $transaction_uuid ), time() );
				if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
					$this->add_intervention_note( $order, $item_id, $index, $progress );
					return false;
				}
			} else {
				if ( null === $funding_error ) {
					// create_transaction() catches API errors internally and
					// returns null, so the throwable never reaches this layer —
					// pull the captured reason for the ambiguity note instead.
					$funding_error = $this->leat_giftcard_repository->get_last_transaction_error();
				}
				// Before the state changes, so a pass that finds the slot ambiguous can rely on it.
				$this->record_funding_not_processed( $item_id, $index, (int) $progress['attempted_at'] );
				$funding_failed_in_this_pass = true;
				$progress                    = GiftcardSlotState::transition( $progress, GiftcardSlotState::FUNDING_AMBIGUOUS, array(), time() );
				if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
					$this->add_intervention_note( $order, $item_id, $index, $progress );
					return false;
				}
			}
		}

		if ( GiftcardSlotState::FUNDING_AMBIGUOUS === $progress['state'] ) {
			$transactions = $this->leat_giftcard_repository->get_transactions( $progress['card_uuid'] );
			$matched      = GiftcardTransactionMatcher::find_unique(
				is_array( $transactions ) ? $transactions : array(),
				$progress['issued_cents'],
				$progress['shop_uuid'],
				$progress['card_uuid'],
				$progress['attempted_at'],
				time()
			);
			$matched_uuid = null === $matched ? null : ( $matched['uuid'] ?? null );
			$funded_again = false;
			if ( ( ! is_string( $matched_uuid ) || '' === $matched_uuid ) && ! $funding_failed_in_this_pass && $this->may_fund_again( $item_id, $index, $progress, $transactions ) ) {
				$matched_uuid = $this->fund_again( $item_id, $index, $progress, $funding_error );
				$funded_again = is_string( $matched_uuid ) && '' !== $matched_uuid;
			}
			if ( ! is_string( $matched_uuid ) || '' === $matched_uuid ) {
				$this->add_funding_ambiguity_note( $order, $item_id, $index, $progress, $funding_error );
				return false;
			}

			$progress = GiftcardSlotState::transition( $progress, GiftcardSlotState::FUNDED, array( 'transaction_uuid' => $matched_uuid ), time() );
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				$this->add_intervention_note( $order, $item_id, $index, $progress );
				return false;
			}
			OrderNotes::add_success(
				$order,
				$funded_again
					? sprintf(
						/* translators: 1: card UUID, 2: item ID, 3: card index, 4: operation UUID. */
						__( 'Gift card %1$s had not been funded (Leat shows no transactions on it), so it was funded now (item %2$d, index %3$d, operation %4$s).', 'leat-crm' ),
						$progress['card_uuid'],
						$item_id,
						$index,
						$progress['operation_uuid']
					)
					: sprintf(
						/* translators: 1: item ID, 2: card index, 3: operation UUID, 4: card UUID. */
						__( 'Gift card funding reconciled from transaction history (item %1$d, index %2$d, operation %3$s, card %4$s).', 'leat-crm' ),
						$item_id,
						$index,
						$progress['operation_uuid'],
						$progress['card_uuid']
					)
			);
		}

		if ( ! in_array( $progress['state'], array( GiftcardSlotState::FUNDED, GiftcardSlotState::FINALIZED ), true ) ) {
			$this->add_invalid_progress_note( $order, $item_id, $index, $progress );
			return false;
		}
		if ( ! $this->finalize_slot( $item_id, $index, $progress ) ) {
			$this->add_intervention_note( $order, $item_id, $index, $progress );
			return false;
		}

		if ( '' !== $progress['card_hash'] ) {
			/* translators: %s: gift card code. */
			OrderNotes::add_note( $order, sprintf( __( 'Gift Card Code: %s', 'leat-crm' ), $progress['card_hash'] ) );
		}
		OrderNotes::add_success(
			$order,
			sprintf(
				/* translators: 1: gift card UUID, 2: amount. */
				__( 'Gift card %1$s created with amount %2$s successfully.', 'leat-crm' ),
				$progress['card_uuid'],
				number_format( $progress['issued_cents'] / 100, 2 )
			)
		);

		return true;
	}

	/**
	 * Finish all compatibility metadata, with the completion marker last.
	 *
	 * @param int   $item_id Item ID.
	 * @param int   $index   One-based card index.
	 * @param array $progress Funded progress.
	 * @return bool
	 */
	private function finalize_slot( int $item_id, int $index, array $progress ): bool {
		$writes     = GiftcardOrderItemMetaBuilder::build(
			array(
				'uuid'             => $progress['card_uuid'],
				'transaction_uuid' => $progress['transaction_uuid'],
			),
			$index,
			0 < $progress['expires_at'] ? $progress['expires_at'] : null,
			$progress['promotional'],
			$progress['issued_cents'],
			$progress['paid_cents']
		);
		$completion = array_pop( $writes );
		foreach ( $writes as $write ) {
			wc_update_order_item_meta( $item_id, $write['key'], $write['value'] );
		}
		foreach ( $writes as $write ) {
			if ( ! $this->item_meta_verified( $item_id, $write['key'], $write['value'] ) ) {
				return false;
			}
		}

		if ( GiftcardSlotState::FINALIZED !== $progress['state'] ) {
			$progress = GiftcardSlotState::transition( $progress, GiftcardSlotState::FINALIZED, array( 'finalized_at' => time() ), time() );
			if ( ! $this->write_progress( $item_id, $index, $progress ) ) {
				return false;
			}
		}

		wc_update_order_item_meta( $item_id, $completion['key'], $completion['value'] );

		return $this->item_meta_verified( $item_id, $completion['key'], $completion['value'] );
	}

	/**
	 * Compare item metadata while allowing WordPress scalar stringification.
	 *
	 * Arrays and objects retain strict identity/equality semantics; only scalar
	 * values are normalized to their persisted string representation.
	 *
	 * @param mixed $expected Expected value.
	 * @param mixed $actual   Read-back value.
	 * @return bool
	 */
	private function item_meta_value_matches( $expected, $actual ): bool {
		if ( is_scalar( $expected ) && is_scalar( $actual ) ) {
			return (string) $expected === (string) $actual;
		}

		return $expected === $actual;
	}

	/**
	 * Read identity evidence from a valid record or its preserved invalid payload.
	 *
	 * @param array  $progress Progress record.
	 * @param string $field    Identity field.
	 * @return string
	 */
	private function note_identity( array $progress, string $field ): string {
		if ( isset( $progress[ $field ] ) && is_string( $progress[ $field ] ) && '' !== $progress[ $field ] ) {
			return $progress[ $field ];
		}
		$invalid_payload = $progress['invalid_payload'] ?? null;
		if ( is_array( $invalid_payload ) && isset( $invalid_payload[ $field ] ) && is_string( $invalid_payload[ $field ] ) && '' !== $invalid_payload[ $field ] ) {
			return $invalid_payload[ $field ];
		}

		return 'unknown';
	}

	/**
	 * Add a fail-closed creation ambiguity note.
	 *
	 * @param \WC_Order   $order    Order object.
	 * @param int         $item_id  Item ID.
	 * @param int         $index    One-based card index.
	 * @param array       $progress Progress record.
	 * @param string|null $detail   Optional underlying error detail.
	 * @return void
	 */
	private function add_creation_ambiguity_note( $order, int $item_id, int $index, array $progress, ?string $detail = null ): void {
		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: item ID, 2: card index, 3: operation UUID, 4: card UUID. */
				__( 'Gift card creation is ambiguous and requires intervention (item %1$d, index %2$d, operation %3$s, card %4$s).', 'leat-crm' ),
				$item_id,
				$index,
				$this->note_identity( $progress, 'operation_uuid' ),
				$this->note_identity( $progress, 'card_uuid' )
			),
			$detail
		);
	}

	/**
	 * Record whether Leat certainly did not apply the funding attempt made at $attempted_at.
	 *
	 * @param int $item_id      Item ID.
	 * @param int $index        One-based card index.
	 * @param int $attempted_at The attempt's time, as recorded for it.
	 * @return void
	 */
	private function record_funding_not_processed( int $item_id, int $index, int $attempted_at ): void {
		$key = WCOrders::GIFT_CARD_FUNDING_NOT_PROCESSED . '_' . $index;

		if ( $this->leat_giftcard_repository->last_transaction_not_processed() ) {
			wc_update_order_item_meta( $item_id, $key, $attempted_at );
		} else {
			wc_delete_order_item_meta( $item_id, $key );
		}
	}

	/**
	 * Whether a card whose funding is ambiguous can safely be sent its funding again.
	 *
	 * Only when Leat proves the card was never funded: its transaction history was read and is
	 * empty, and its balance is zero. The latest attempt must also be settled: Leat certainly did
	 * not apply it (refused, or in maintenance mode), or it is older than FUNDING_SETTLE_SECONDS,
	 * so a late-landing request would show in the history by now. The card is never replaced: the
	 * same card is funded, under the order's gift card lock.
	 *
	 * @param int        $item_id      Item ID.
	 * @param int        $index        One-based card index.
	 * @param array      $progress     The ambiguous progress record.
	 * @param array|null $transactions The card's transaction history, null when it could not be read.
	 * @return bool
	 */
	private function may_fund_again( int $item_id, int $index, array $progress, $transactions ): bool {
		if ( ! is_array( $transactions ) || array() !== $transactions ) {
			return false;
		}

		$latest_attempt = max(
			(int) $progress['attempted_at'],
			(int) $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_FUNDING_RETRIED_AT . '_' . $index )
		);
		$not_processed  = (int) $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_FUNDING_NOT_PROCESSED . '_' . $index );

		if ( $not_processed !== $latest_attempt && time() - $latest_attempt < self::FUNDING_SETTLE_SECONDS ) {
			return false;
		}

		return 0 === $this->leat_giftcard_repository->get_balance_in_cents( $progress['card_uuid'] );
	}

	/**
	 * Send an unfunded card its funding again, and return the new transaction's UUID.
	 *
	 * The attempt's time is written first, so a pass after a lost answer waits for it to settle.
	 *
	 * @param int         $item_id       Item ID.
	 * @param int         $index         One-based card index.
	 * @param array       $progress      The ambiguous progress record.
	 * @param string|null $funding_error Receives Leat's error when the attempt fails.
	 * @return string|null The funding transaction UUID, or null when the attempt did not succeed.
	 */
	private function fund_again( int $item_id, int $index, array $progress, ?string &$funding_error ): ?string {
		$attempted_at = time();
		if ( ! wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_FUNDING_RETRIED_AT . '_' . $index, $attempted_at ) ) {
			// Without the attempt's time a lost answer could not be waited out, so nothing is sent.
			$funding_error = 'The time of the new funding attempt could not be saved, so the funding was not sent again.';

			return null;
		}

		try {
			$transaction = $this->leat_giftcard_repository->create_transaction(
				$progress['card_uuid'],
				$progress['issued_cents'],
				$progress['shop_uuid']
			);
		} catch ( \Throwable $throwable ) {
			$this->logger->error( 'Gift card funding response was not confirmed.', array( 'error' => $throwable->getMessage() ) );
			$funding_error = $throwable->getMessage();
			wc_delete_order_item_meta( $item_id, WCOrders::GIFT_CARD_FUNDING_NOT_PROCESSED . '_' . $index );

			return null;
		}

		$transaction_uuid = is_array( $transaction ) ? ( $transaction['uuid'] ?? null ) : null;
		if ( is_string( $transaction_uuid ) && '' !== $transaction_uuid ) {
			return $transaction_uuid;
		}

		$funding_error = $this->leat_giftcard_repository->get_last_transaction_error();
		$this->record_funding_not_processed( $item_id, $index, $attempted_at );

		return null;
	}

	/**
	 * Whether this card must not be issued now: a refund stopped it, or the order is at a cancelling status.
	 *
	 * A refund marks exactly the cards it counts (`GIFT_CARD_ISSUING_STOPPED_<index>`), so other
	 * cards on a partly refunded line are still issued. A cancelling status stores nothing: it is
	 * checked here on every pass, so a card on an order that is later paid or reinstated is issued
	 * then. The marker and the order's status are read from the database, because the refund or
	 * the status change may have been made by another request.
	 *
	 * @param \WC_Order $order    The order.
	 * @param int       $item_id  The gift card line's item ID.
	 * @param int       $index    One-based card index.
	 * @param array     $progress The card's progress record.
	 * @return bool
	 */
	private function issuing_stopped( $order, int $item_id, int $index, array $progress ): bool {
		// A withdrawn card (cancelled before it was finalized, then the order reinstated) is never
		// finalized: it holds nothing, and "created successfully" would not be true.
		if ( $this->card_closed( $item_id, $index ) ) {
			return true;
		}

		if ( ! $this->order_at_cancelling_status( $order ) ) {
			return false;
		}

		$this->add_held_by_status_note( $order, $item_id, $index, $progress );

		return true;
	}

	/**
	 * Whether the order is at a status that cancels its gift cards, as stored right now.
	 *
	 * The status is read past the object cache, so a cancel another request saved during this
	 * pass is seen. When it can't be read, a freshly loaded order is asked instead.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function order_at_cancelling_status( $order ): bool {
		$withdraw_statuses = $this->enabled_withdraw_statuses();
		if ( array() === $withdraw_statuses ) {
			return false;
		}

		$status = $this->wp_giftcard_repository->get_committed_order_status( (int) $order->get_id() );
		if ( null !== $status ) {
			return in_array( $status, $withdraw_statuses, true );
		}

		$fresh = $this->wp_giftcard_repository->get_order( (int) $order->get_id() );

		return $fresh && $fresh->has_status( $withdraw_statuses );
	}

	/**
	 * Arm or send the order's finished cards, unless the order was cancelled during this pass.
	 *
	 * The cancel's own withdrawal runs once this pass lets go of the order, so the cards are not
	 * emailed in between.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function send_unless_cancelled( $order ): void {
		if ( $this->order_at_cancelling_status( $order ) ) {
			$this->logger->info( 'Gift cards not sent: the order moved to a cancelling status during issuing.', array( 'order_id' => (int) $order->get_id() ), true );
			return;
		}

		$this->arm_or_send_giftcards( $order );
	}

	/**
	 * Whether a refund stopped this card, or it was withdrawn, so issuing never moves it on.
	 *
	 * @param int $item_id Item ID.
	 * @param int $index   One-based card index.
	 * @return bool
	 */
	private function card_closed( int $item_id, int $index ): bool {
		return (bool) $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_ISSUING_STOPPED . '_' . $index )
			|| (bool) $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index );
	}

	/**
	 * Say that a card was not issued because the order is at a cancelling status.
	 *
	 * @param \WC_Order $order    Order object.
	 * @param int       $item_id  Item ID.
	 * @param int       $index    One-based card index.
	 * @param array     $progress Progress record.
	 * @return void
	 */
	private function add_held_by_status_note( $order, int $item_id, int $index, array $progress ): void {
		OrderNotes::add_warning(
			$order,
			sprintf(
				/* translators: 1: card UUID, 2: item ID, 3: card index. */
				__( 'Gift card %1$s (item %2$d, index %3$d) was not funded or sent, because the order is at a status that cancels gift cards. It is issued if the order is paid or set back to the gift card status.', 'leat-crm' ),
				$this->note_identity( $progress, 'card_uuid' ),
				$item_id,
				$index
			)
		);
	}

	/**
	 * Add a fail-closed funding ambiguity note.
	 *
	 * @param \WC_Order   $order    Order object.
	 * @param int         $item_id  Item ID.
	 * @param int         $index    One-based card index.
	 * @param array       $progress Progress record.
	 * @param string|null $detail   Optional underlying error detail.
	 * @return void
	 */
	private function add_funding_ambiguity_note( $order, int $item_id, int $index, array $progress, ?string $detail = null ): void {
		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: item ID, 2: card index, 3: operation UUID, 4: card UUID. */
				__( 'Gift card funding is not confirmed (item %1$d, index %2$d, operation %3$s, card %4$s). If Leat refused the funding or was in maintenance, the next automatic retry funds this same card. If Leat\'s answer was lost, the card is only funded again when you set the order to the gift card status again, at least 15 minutes after the attempt, and only if Leat shows the card was never funded. Don\'t fund it by hand or send a replacement card without checking it in Leat first.', 'leat-crm' ),
				$item_id,
				$index,
				$this->note_identity( $progress, 'operation_uuid' ),
				$this->note_identity( $progress, 'card_uuid' )
			),
			$detail
		);
	}

	/**
	 * Add an invalid-progress note.
	 *
	 * @param \WC_Order $order    Order object.
	 * @param int       $item_id  Item ID.
	 * @param int       $index    One-based card index.
	 * @param array     $progress Progress record.
	 * @return void
	 */
	private function add_invalid_progress_note( $order, int $item_id, int $index, array $progress ): void {
		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: item ID, 2: card index, 3: operation UUID, 4: card UUID. */
				__( 'Gift card progress is invalid and requires intervention (item %1$d, index %2$d, operation %3$s, card %4$s).', 'leat-crm' ),
				$item_id,
				$index,
				$this->note_identity( $progress, 'operation_uuid' ),
				$this->note_identity( $progress, 'card_uuid' )
			)
		);
	}

	/**
	 * Add a persistence-evidence mismatch note.
	 *
	 * @param \WC_Order $order    Order object.
	 * @param int       $item_id  Item ID.
	 * @param int       $index    One-based card index.
	 * @param array     $progress Progress record.
	 * @return void
	 */
	private function add_intervention_note( $order, int $item_id, int $index, array $progress ): void {
		// What a failed read-back saw, consumed here so it never labels a later, unrelated note.
		$readback                       = $this->last_unverified_readback;
		$this->last_unverified_readback = null;
		$detail                         = null === $readback
			? null
			: sprintf( 'Read back %s: cached %s, database %s.', $readback['key'], $readback['cached'], $readback['committed'] );

		$this->logger->error(
			'Gift card evidence could not be verified and requires intervention.',
			array(
				'order_id'       => is_object( $order ) && method_exists( $order, 'get_id' ) ? $order->get_id() : 0,
				'item_id'        => $item_id,
				'index'          => $index,
				'state'          => isset( $progress['state'] ) ? $progress['state'] : 'unknown',
				'operation_uuid' => $this->note_identity( $progress, 'operation_uuid' ),
				'card_uuid'      => $this->note_identity( $progress, 'card_uuid' ),
				'readback'       => $detail,
			)
		);

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: item ID, 2: card index, 3: operation UUID, 4: card UUID. */
				__( 'Gift card evidence could not be verified and requires intervention (item %1$d, index %2$d, operation %3$s, card %4$s).', 'leat-crm' ),
				$item_id,
				$index,
				$this->note_identity( $progress, 'operation_uuid' ),
				$this->note_identity( $progress, 'card_uuid' )
			),
			$detail
		);
	}

	/**
	 * Resolve which address a gift card send would deliver to, and why.
	 *
	 * The single source of truth for recipient resolution. `send_order_giftcard_emails()`
	 * consumes it, and the admin delivery panel displays it, so what an admin sees before
	 * pressing Send now / Re-send is exactly what the send will do.
	 *
	 * When "Disable recipient email" is ON the setting's own contract is that the gift card
	 * "will be sent to the customer's own email address", so the buyer is always the
	 * recipient — stored recipient meta is ignored (it can exist even with the setting on,
	 * e.g. orders placed before the setting was toggled: the meta is persisted ungated at
	 * checkout). Otherwise a dedicated recipient email collected at checkout wins, and the
	 * buyer's (billing) email is the fallback when the field was left empty — delivering to
	 * the buyer beats emailing nobody (the card code otherwise only lands in a private admin
	 * note the buyer never sees).
	 *
	 * @param \WC_Order $order The order.
	 * @return array{email:string,source:string} `source` is one of: 'recipient' (a dedicated gift
	 *   card recipient address collected at checkout), 'billing_forced' (the buyer's own address
	 *   because the disable setting makes it the only possible recipient), 'billing' (the buyer's
	 *   own address as the fallback for an empty recipient field), or 'none' when the order carries
	 *   no usable address at all. Both billing sources deliver to the buyer; they are distinguished
	 *   because only under 'billing' does editing the recipient field change anything.
	 */
	public function resolve_recipient_for_order( $order ): array {
		$none = array(
			'email'  => '',
			'source' => 'none',
		);

		if ( ! is_object( $order ) || ! is_callable( array( $order, 'get_billing_email' ) ) ) {
			return $none;
		}

		$forced          = ( 'on' === $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' ) );
		$recipient_email = '';
		if ( ! $forced ) {
			$recipient_email = (string) ( $this->wp_giftcard_repository->get_recipient_email_for_order( $order->get_id() ) ?? '' );
		}

		if ( ! empty( $recipient_email ) ) {
			return array(
				'email'  => $recipient_email,
				'source' => 'recipient',
			);
		}

		$billing_email = (string) $order->get_billing_email();
		if ( ! empty( $billing_email ) ) {
			return array(
				'email'  => $billing_email,
				'source' => $forced ? 'billing_forced' : 'billing',
			);
		}

		return $none;
	}

	/**
	 * Send the gift card emails for an order, idempotently and per card.
	 *
	 * Re-derives recipient + card UUIDs from order/item meta. Skips cards that
	 * are already sent or withdrawn. Leaves a card's guard UNSET on failure so a
	 * manual admin re-send can recover it.
	 *
	 * Cards on a line personalized on the product page go to that line's own
	 * recipient, and wait for its own send date: they are skipped until it is due,
	 * unless an admin sends or re-sends them by hand.
	 *
	 * @param int    $order_id The order ID.
	 * @param bool   $force    When true, re-send even cards already marked sent (admin recovery). Withdrawn cards are still skipped.
	 * @param string $context  How the send was triggered: 'scheduled', 'manual', 'resend', or '' for an immediate send. Only affects order-note wording.
	 * @param int[]  $item_ids  Limit the send to these order items (empty = every line).
	 * @param bool   $only_sent Skip cards not sent yet, leaving them to their own (scheduled) send. Use with $force.
	 * @return void
	 */
	public function send_order_giftcard_emails( $order_id, bool $force = false, string $context = '', array $item_ids = array(), bool $only_sent = false ): void {
		$order = $this->wp_giftcard_repository->get_order( $order_id );
		if ( ! $order ) {
			$this->logger->info( "send_order_giftcard_emails: order not found, no-op: {$order_id}" );
			return;
		}

		$lock_key = 'leat_giftcard_send_lock_' . $order_id;
		if ( get_transient( $lock_key ) ) {
			$this->logger->info( "Gift card sending already in progress for order {$order_id}, skipping." );
			return;
		}
		set_transient( $lock_key, 1, 60 );

		$disable_recipient_email   = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );
		$disable_recipient_message = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' );
		$disable_recipient_name    = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' );
		$admin_send                = in_array( $context, array( 'manual', 'resend' ), true );

		$resolved = $this->resolve_recipient_for_order( $order );
		// Any billing source (forced by the setting, or the fallback for an empty field)
		// means the card is going to the buyer rather than a dedicated recipient.
		$used_billing_fallback = ( 'recipient' !== $resolved['source'] );

		// The buyer-fallback note is recorded only when an email is actually
		// attempted (first card below): a pass that skips every card (already
		// sent / withdrawn / none created yet) sends nothing, and noting
		// "sending to the buyer" on such a no-op pass would misreport a send
		// that never happened — scheduled sends and admin re-sends can invoke
		// this repeatedly.
		$fallback_note_pending = $used_billing_fallback;
		$missing_recipient     = false;
		$order_message         = null;
		$order_name            = null;

		// A scheduled send goes out long after the order was paid, so it looks at the order again
		// as the database holds it now (#248): a refund or cancel whose cancellation failed leaves
		// the card live, and it must not be emailed.
		$scheduled        = 'scheduled' === $context;
		$order_cancelling = $scheduled && $this->order_at_cancelling_status( $order );
		$held_for_status  = array();
		$held_for_refund  = array();
		$refunds_cancel   = $scheduled && in_array( 'refunded', $this->enabled_withdraw_statuses(), true );

		foreach ( $this->wp_giftcard_repository->get_order_items( $order_id ) as $item ) {
			if ( ! empty( $item_ids ) && ! in_array( (int) $item->get_id(), $item_ids, true ) ) {
				continue;
			}

			$personalized = $this->line_personalization( (int) $item->get_id() );
			if ( null !== $personalized ) {
				// Not due yet: its own scheduled job sends it.
				if ( ! $admin_send && null !== $personalized['send_at'] && $personalized['send_at']->getTimestamp() > time() ) {
					continue;
				}

				// Same settings gates as the order-level recipient: with the recipient
				// email disabled every card goes to the buyer.
				$recipient_email   = 'on' !== $disable_recipient_email && '' !== $personalized['email'] ? $personalized['email'] : (string) $order->get_billing_email();
				$recipient_message = 'on' !== $disable_recipient_message ? $personalized['message'] : '';
				$recipient_name    = 'on' !== $disable_recipient_name && 'on' !== $disable_recipient_email ? $personalized['name'] : '';
			} else {
				// Order-level message and name are read once, and only when an order-level card can be sent.
				if ( null === $order_message && '' !== $resolved['email'] ) {
					$order_message = 'on' !== $disable_recipient_message
						? (string) $this->wp_giftcard_repository->get_recipient_message_for_order( $order_id )
						: '';
					$order_name    = 'on' !== $disable_recipient_name && 'on' !== $disable_recipient_email
						? (string) ( $this->wp_giftcard_repository->get_recipient_name_for_order( $order_id ) ?? '' )
						: '';
				}
				$recipient_email   = $resolved['email'];
				$recipient_message = (string) $order_message;
				$recipient_name    = (string) $order_name;
			}

			$quantity = $item->get_quantity();
			// Cards of a refunded line whose cancellation did not finish.
			$refunded_unclosed = $refunds_cancel && ! $order_cancelling ? $this->refunded_cards_left_live( (int) $item->get_id(), (int) $quantity ) : array();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$giftcard_uuid = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i, true );
				// A scheduled send reads every guard from the database.
				$stale_copy = $scheduled;
				if ( ! $giftcard_uuid ) {
					// A stale cached copy must not leave a funded card unsent, with nothing to say so.
					$giftcard_uuid = $this->wp_giftcard_repository->get_committed_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i );
					if ( ! $giftcard_uuid ) {
						continue;
					}
					$stale_copy = true;
					wp_cache_delete( (int) $item->get_id(), 'order_item_meta' );
				}

				// Skip already-sent (per-card guard) unless force-resend is requested.
				$already_sent = (bool) $this->read_card_guard( (int) $item->get_id(), WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, $stale_copy );
				if ( $already_sent && ! $force ) {
					continue;
				}
				// A re-send of delivered cards must not deliver a pending card early.
				if ( ! $already_sent && $only_sent ) {
					continue;
				}
				// Always skip withdrawn cards (dead card — never re-send).
				if ( $this->read_card_guard( (int) $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i, $stale_copy ) ) {
					continue;
				}
				// Nor a card whose cancellation may have gone through: it could arrive empty.
				if ( $this->read_card_guard( (int) $item->get_id(), WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $i, $stale_copy ) ) {
					continue;
				}
				// Nor a card a refund stopped before it was issued, which may still hold value.
				if ( $this->read_card_guard( (int) $item->get_id(), WCOrders::GIFT_CARD_ISSUING_STOPPED . '_' . $i, $stale_copy ) ) {
					continue;
				}

				if ( $order_cancelling ) {
					$held_for_status[] = (string) $giftcard_uuid;
					continue;
				}
				if ( in_array( $i, $refunded_unclosed, true ) ) {
					$held_for_refund[] = (string) $giftcard_uuid;
					continue;
				}

				if ( empty( $recipient_email ) ) {
					$missing_recipient = true;
					continue;
				}

				if ( null === $personalized && $fallback_note_pending ) {
					OrderNotes::add( $order, __( 'No separate gift card recipient email was set; sending the gift card to the buyer\'s email address.', 'leat-crm' ) );
					$fallback_note_pending = false;
				}

				$email_result = $this->send_giftcard_email( $giftcard_uuid, $recipient_email, $recipient_message, $recipient_name );

				if ( true === $email_result ) {
					// update (not add) so a force re-send refreshes the timestamp in place
					// instead of stacking duplicate "_email_sent_$i" meta rows.
					wc_update_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, time() );
					OrderNotes::add_success(
						$order,
						$this->format_giftcard_sent_note( $giftcard_uuid, $recipient_email, $context )
					);
				} else {
					OrderNotes::add_error(
						$order,
						sprintf(
							/* translators: 1: gift card UUID, 2: recipient email. */
							__( 'Failed to send gift card %1$s email to %2$s.', 'leat-crm' ),
							$giftcard_uuid,
							$recipient_email
						),
						is_string( $email_result ) ? $email_result : null
					);
				}
			}
		}

		if ( $missing_recipient ) {
			OrderNotes::add_warning( $order, __( 'No gift card recipient email or billing email was found; nothing to send.', 'leat-crm' ) );
		}

		if ( array() !== $held_for_status ) {
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: gift card UUIDs, comma-separated. */
					__( 'The scheduled gift card email was not sent for %s, because the order is at a status that cancels gift cards.', 'leat-crm' ),
					implode( ', ', $held_for_status )
				)
			);
		}
		if ( array() !== $held_for_refund ) {
			OrderNotes::add_warning(
				$order,
				sprintf(
					/* translators: %s: gift card UUIDs, comma-separated. */
					__( 'The scheduled gift card email was not sent for %s, because its order line was refunded and the gift card was not cancelled. Check the gift card in Leat before sending it by hand.', 'leat-crm' ),
					implode( ', ', $held_for_refund )
				)
			);
		}

		delete_transient( $lock_key );
	}

	/**
	 * The cards of a line that a refund reached but did not cancel, read from the database.
	 *
	 * WooCommerce records how many units of the line were refunded, not which ones. The refund
	 * handler cancels a line's cards in index order, and a card whose cancellation failed is left
	 * without a mark, so the next refund tries it first again. A card on hold counts toward the
	 * refunded quantity like a closed one: its reversal was most likely this refund's, which Leat
	 * did not confirm (a card already on hold before a refund is passed by it, so such a refund
	 * holds one card too few here). So when the line's refunded quantity is larger than its closed
	 * and held cards (a cancellation failed, or is still waiting for the order), the lowest open
	 * cards are the refunded ones still live.
	 *
	 * @param int $item_id  Order item ID.
	 * @param int $quantity The line's quantity.
	 * @return int[] One-based card indexes.
	 */
	private function refunded_cards_left_live( int $item_id, int $quantity ): array {
		$refunded = $this->wp_giftcard_repository->get_committed_refunded_quantity( $item_id );
		if ( $refunded <= 0 ) {
			return array();
		}

		$open = array();
		for ( $i = 1; $i <= $quantity; $i++ ) {
			if ( $this->card_closed( $item_id, $i ) ) {
				--$refunded;
				continue;
			}
			// A card on hold is never sent; it accounts for a refunded unit.
			if ( $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $i ) ) {
				--$refunded;
				continue;
			}
			$open[] = $i;
		}

		return $refunded > 0 ? array_slice( $open, 0, $refunded ) : array();
	}

	/**
	 * Re-send every gift card on the order that was already delivered.
	 *
	 * Cards not delivered yet are left alone, so a card waiting for its send date
	 * still goes out on that date rather than now.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function resend_delivered_giftcard_emails( $order_id ): void {
		$this->send_order_giftcard_emails( $order_id, true, 'resend', array(), true );
	}

	/**
	 * Action Scheduler callback for a deferred (scheduled) send.
	 *
	 * Thin wrapper so the order note records that this delivery fired from the
	 * schedule rather than an immediate or manual send.
	 *
	 * @param int $order_id The order ID (passed positionally by Action Scheduler).
	 * @return void
	 */
	public function run_scheduled_send( $order_id ): void {
		if ( $this->defer_while_disconnected( PendingLeatActions::ORDER_SEND_HOOK, array( 'order_id' => (int) $order_id ) ) ) {
			return;
		}

		$this->send_order_giftcard_emails( (int) $order_id, false, 'scheduled' );
	}

	/**
	 * Action Scheduler callback for a personalized line's scheduled send: sends only that line.
	 *
	 * @param int $order_id The order ID (passed positionally by Action Scheduler).
	 * @param int $item_id  The order item ID.
	 * @return void
	 */
	public function run_scheduled_line_send( $order_id, $item_id ): void {
		if ( $this->defer_while_disconnected( self::LINE_SEND_HOOK, self::line_send_args( (int) $order_id, (int) $item_id ) ) ) {
			return;
		}

		$this->send_order_giftcard_emails( (int) $order_id, false, 'scheduled', array( (int) $item_id ) );
	}

	/**
	 * While the site is not connected to Leat, schedule a due send again for later
	 * instead of letting it fail without an API key (see PendingLeatActions).
	 *
	 * Same arguments, so refunds and cancellations still unschedule it, and no
	 * duplicate check, because the running action itself still counts as scheduled.
	 *
	 * @param string $hook The send hook.
	 * @param array  $args The action's exact arguments.
	 * @return bool True when the send was put off.
	 */
	private function defer_while_disconnected( string $hook, array $args ): bool {
		if ( $this->connection_status->is_connected() ) {
			return false;
		}

		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + PendingLeatActions::DEFER_DELAY, $hook, $args, PendingLeatActions::GROUP );
		}

		$this->logger->info(
			'Scheduled gift card work waits until the site is connected to Leat again',
			array(
				'hook'  => $hook,
				'args'  => $args,
				'delay' => PendingLeatActions::DEFER_DELAY,
			)
		);

		return true;
	}

	/**
	 * Read a guard that stops a card being sent.
	 *
	 * Once a read has shown the line's cached meta is stale, the guards come from the database:
	 * a stale copy could send a withdrawn card, or send a card twice.
	 *
	 * @param int    $item_id    Item ID.
	 * @param string $key        Meta key.
	 * @param bool   $stale_copy Whether the line's cached meta is known to be stale.
	 * @return mixed
	 */
	private function read_card_guard( int $item_id, string $key, bool $stale_copy ) {
		return $stale_copy
			? $this->wp_giftcard_repository->get_committed_item_meta( $item_id, $key )
			: wc_get_order_item_meta( $item_id, $key, true );
	}

	/**
	 * Action Scheduler args for a personalized line's scheduled send (LINE_SEND_HOOK).
	 *
	 * @param int $order_id Order ID.
	 * @param int $item_id  Order item ID.
	 * @return array
	 */
	public static function line_send_args( int $order_id, int $item_id ): array {
		return array(
			'order_id' => $order_id,
			'item_id'  => $item_id,
		);
	}

	/**
	 * Unschedule the pending per-line sends of an order's personalized gift cards.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	public function unschedule_personalized_sends( $order ): void {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			if ( null !== $this->line_personalization( (int) $item->get_id() ) ) {
				as_unschedule_all_actions( self::LINE_SEND_HOOK, self::line_send_args( (int) $order->get_id(), (int) $item->get_id() ), 'leat-giftcards' );
			}
		}
	}

	/**
	 * Which recipient details the gift card email uses under the current settings.
	 *
	 * Mirrors the gates in send_order_giftcard_emails(): the name is only used while the
	 * recipient email is asked for, because otherwise the card goes to the buyer.
	 *
	 * @return array{email:bool,name:bool,message:bool}
	 */
	public function recipient_details_in_use(): array {
		$email = 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );

		return array(
			'email'   => $email,
			'name'    => $email && 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' ),
			'message' => 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' ),
		);
	}

	/**
	 * Buyer- and admin-facing errors for a recipient name or message over the shared limit.
	 *
	 * Every entry point (product page, cart line editor, classic and Blocks checkout, the
	 * admin order panel) checks through this, so they refuse the same lengths with the same words.
	 *
	 * @param string|null $name    The sanitized name, or null when not submitted.
	 * @param string|null $message The sanitized message, or null when not submitted.
	 * @return array<string,string> 'name' and/or 'message' => error; empty when both fit.
	 */
	public static function recipient_length_problems( ?string $name, ?string $message ): array {
		$problems = array();
		if ( null !== $name && GiftcardRecipientLimits::name_too_long( $name ) ) {
			$problems['name'] = sprintf(
				/* translators: %d: maximum number of characters. */
				_n( 'The recipient name can be at most %d character long.', 'The recipient name can be at most %d characters long.', GiftcardRecipientLimits::NAME_MAX_LENGTH, 'leat-crm' ),
				GiftcardRecipientLimits::NAME_MAX_LENGTH
			);
		}
		if ( null !== $message && GiftcardRecipientLimits::message_too_long( $message ) ) {
			$problems['message'] = sprintf(
				/* translators: %d: maximum number of characters. */
				_n( 'The gift card message can be at most %d character long.', 'The gift card message can be at most %d characters long.', GiftcardRecipientLimits::MESSAGE_MAX_LENGTH, 'leat-crm' ),
				GiftcardRecipientLimits::MESSAGE_MAX_LENGTH
			);
		}
		return $problems;
	}

	/**
	 * The Gift Card personalization the buyer entered for one line on the product page.
	 *
	 * Null for lines without one; those use the order-level recipient from checkout.
	 * An empty email means the buyer chose to receive the card themselves.
	 *
	 * @param int $item_id Order item ID.
	 * @return array{email:string,name:string,message:string,send_at:\DateTimeImmutable|null}|null
	 */
	public function line_personalization( int $item_id ): ?array {
		if ( ! wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_PERSONALIZED, true ) ) {
			return null;
		}

		return array(
			'email'   => (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_EMAIL, true ),
			'name'    => (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_NAME, true ),
			'message' => (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, true ),
			'send_at' => self::parse_send_at(
				(string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_DATE, true ),
				(string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_TZ, true )
			),
		);
	}

	/**
	 * Parse a stored send date in its stored timezone (the site's when missing or unknown).
	 *
	 * @param string $send_date Canonical "Y-m-d H:i" wall-clock time, or ''.
	 * @param string $send_tz   Timezone identifier, or ''.
	 * @return \DateTimeImmutable|null
	 */
	public static function parse_send_at( string $send_date, string $send_tz ): ?\DateTimeImmutable {
		if ( '' === $send_date ) {
			return null;
		}

		try {
			$tz = '' !== $send_tz ? new \DateTimeZone( $send_tz ) : wp_timezone();
		} catch ( \Exception $e ) {
			$tz = wp_timezone();
		}

		return ScheduledGiftcardCalculator::parse( $send_date, $tz );
	}

	/**
	 * Build the per-card "email sent" order note, worded for how the send fired.
	 *
	 * @param string $uuid    Gift card UUID.
	 * @param string $email   Recipient email address.
	 * @param string $context 'scheduled', 'manual', 'resend', or '' for immediate.
	 * @return string
	 */
	private function format_giftcard_sent_note( string $uuid, string $email, string $context ): string {
		switch ( $context ) {
			case 'scheduled':
				/* translators: 1: gift card UUID, 2: recipient email. */
				return sprintf( __( 'Scheduled delivery sent: gift card %1$s emailed to %2$s.', 'leat-crm' ), $uuid, $email );
			case 'resend':
				/* translators: 1: gift card UUID, 2: recipient email. */
				return sprintf( __( 'Gift card %1$s email re-sent to %2$s (admin re-send).', 'leat-crm' ), $uuid, $email );
			case 'manual':
				/* translators: 1: gift card UUID, 2: recipient email. */
				return sprintf( __( 'Gift card %1$s email sent to %2$s (sent now by admin).', 'leat-crm' ), $uuid, $email );
			default:
				/* translators: 1: gift card UUID, 2: recipient email. */
				return sprintf( __( 'Gift card %1$s email sent to %2$s.', 'leat-crm' ), $uuid, $email );
		}
	}

	/**
	 * Show the buyer when their scheduled gift card will be delivered.
	 *
	 * Only shown while a send is still pending — suppressed if any card has
	 * already been emailed (e.g. the trigger status fired synchronously and the
	 * arm step chose send-now), so we never promise future delivery for a card
	 * that already went out.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function render_scheduled_delivery_notice( $order_id ): void {
		$send_date = $this->wp_giftcard_repository->get_send_date_for_order( $order_id );
		if ( empty( $send_date ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( $order ) {
			foreach ( $order->get_items() as $item ) {
				$quantity = $item->get_quantity();
				for ( $i = 1; $i <= $quantity; $i++ ) {
					if ( wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, true ) ) {
						return; // Already delivered; don't promise a future date.
					}
				}
			}
		}

		printf(
			'<p class="leat-giftcard-scheduled-notice">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: scheduled delivery datetime. */
					__( 'Your gift card will be delivered on %s.', 'leat-crm' ),
					$send_date
				)
			)
		);
	}

	/**
	 * After cards are created, either schedule the deferred send or send now.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function arm_or_send_giftcards( $order ): void {
		$order_id = $order->get_id();

		$due_personalized = $this->arm_personalized_giftcards( $order );
		if ( ! $this->order_has_order_level_giftcards( $order ) ) {
			if ( ! empty( $due_personalized ) ) {
				$this->send_order_giftcard_emails( $order_id, false, '', $due_personalized );
			}
			return;
		}

		$min_remaining_days = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
		$tz                 = wp_timezone();
		$now                = new \DateTimeImmutable( 'now', $tz );

		$send_date_raw = $this->wp_giftcard_repository->get_send_date_for_order( $order_id );
		$raw_tz_id     = $this->wp_giftcard_repository->get_send_tz_for_order( $order_id );
		$send_tz_id    = $raw_tz_id ? $raw_tz_id : $tz->getName();

		$send_at = null;
		if ( ! empty( $send_date_raw ) ) {
			$send_at = ScheduledGiftcardCalculator::parse( $send_date_raw, new \DateTimeZone( $send_tz_id ) );
		}

		// Use the earliest real card expiry across the order as the conservative bound.
		$earliest_expiry = $this->get_earliest_card_expiry( $order );

		$action = ScheduledGiftcardCalculator::decide_arm_action( $send_at, $earliest_expiry, $min_remaining_days, $now );

		if ( ScheduledGiftcardCalculator::ARM_SCHEDULE === $action && null !== $send_at && function_exists( 'as_schedule_single_action' ) ) {
			// $send_at is guaranteed non-null in the ARM_SCHEDULE branch; the explicit
			// check also satisfies static analysis before getTimestamp().
			$timestamp = $send_at->getTimestamp();
			as_schedule_single_action(
				$timestamp,
				'leat_giftcard_send_scheduled',
				array( 'order_id' => $order_id ),
				'leat-giftcards'
			);
			OrderNotes::add(
				$order,
				sprintf(
					/* translators: %s: scheduled send datetime. */
					__( 'Gift card delivery scheduled for %s.', 'leat-crm' ),
					$send_at->format( 'Y-m-d H:i' )
				)
			);
			// Personalized cards keep their own timing: send the ones already due.
			if ( ! empty( $due_personalized ) ) {
				$this->send_order_giftcard_emails( $order_id, false, '', $due_personalized );
			}
			return;
		}

		// Any send-now branch (no date, past, too close to expiry, or AS unavailable).
		if ( ScheduledGiftcardCalculator::ARM_SEND_NOW_TOO_CLOSE === $action ) {
			OrderNotes::add_warning( $order, __( 'Scheduled date is too close to the gift card expiry; sending immediately instead.', 'leat-crm' ) );
		}
		$this->send_order_giftcard_emails( $order_id );
	}

	/**
	 * Arm each personalized line's own delivery: schedule the future ones, report the due ones.
	 *
	 * Mirrors the order-level decision per line, against that line's real card
	 * expiry, so a card never arrives almost expired.
	 *
	 * @param \WC_Order $order The order.
	 * @return int[] IDs of personalized lines whose cards are due now.
	 */
	private function arm_personalized_giftcards( $order ): array {
		$min_remaining_days = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
		$now                = new \DateTimeImmutable( 'now', wp_timezone() );
		$due                = array();
		$earliest           = null;

		foreach ( $order->get_items() as $item ) {
			$item_id         = (int) $item->get_id();
			$personalization = $this->line_personalization( $item_id );
			if ( null === $personalization ) {
				continue;
			}

			$send_at = $personalization['send_at'];
			$action  = ScheduledGiftcardCalculator::decide_arm_action( $send_at, $this->get_earliest_card_expiry( $order, $item_id ), $min_remaining_days, $now );

			if ( ScheduledGiftcardCalculator::ARM_SCHEDULE === $action && null !== $send_at && function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action( $send_at->getTimestamp(), self::LINE_SEND_HOOK, self::line_send_args( (int) $order->get_id(), $item_id ), 'leat-giftcards' );
				$earliest = null === $earliest || $send_at < $earliest ? $send_at : $earliest;
				OrderNotes::add(
					$order,
					sprintf(
						/* translators: 1: product name, 2: scheduled send datetime. */
						__( 'Gift card delivery for %1$s scheduled for %2$s.', 'leat-crm' ),
						$item->get_name(),
						$send_at->format( 'Y-m-d H:i' )
					)
				);
				continue;
			}

			// A future date that is not scheduled (too close to expiry, or no scheduler)
			// is dropped, so the send-time due check lets the card go out now.
			if ( ScheduledGiftcardCalculator::ARM_SCHEDULE === $action ) {
				wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_DATE, '' );
			} elseif ( ScheduledGiftcardCalculator::ARM_SEND_NOW_TOO_CLOSE === $action ) {
				wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_DATE, '' );
				OrderNotes::add_warning(
					$order,
					sprintf(
						/* translators: %s: product name. */
						__( 'Scheduled date for %s is too close to the gift card expiry; sending immediately instead.', 'leat-crm' ),
						$item->get_name()
					)
				);
			}

			$due[] = $item_id;
		}

		// Lets the orders list's "Scheduled delivery" filter find this order.
		if ( null !== $earliest ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_LINE_SEND_DATE, $earliest->setTimezone( wp_timezone() )->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) );
			$order->save_meta_data();
		}

		return $due;
	}

	/**
	 * Whether an order has gift card lines delivered through the order-level checkout fields.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function order_has_order_level_giftcards( $order ): bool {
		foreach ( $order->get_items() as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( $product_id && $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) && null === $this->line_personalization( (int) $item->get_id() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Arm-time decision for a proposed send instant against an order's real card expiry.
	 *
	 * Lets callers (e.g. the admin reschedule panel) apply the same expiry-safety
	 * guard the automatic arm step uses, instead of only checking "is it in the future".
	 *
	 * @param \WC_Order          $order   The order.
	 * @param \DateTimeImmutable $send_at Proposed send instant.
	 * @param int                $item_id Only count this order item's cards (0 = every line).
	 * @return string One of the ScheduledGiftcardCalculator::ARM_* constants.
	 */
	public function decide_arm_action_for_order( $order, \DateTimeImmutable $send_at, int $item_id = 0 ): string {
		$min_remaining_days = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
		$now                = new \DateTimeImmutable( 'now', wp_timezone() );
		$earliest_expiry    = $this->get_earliest_card_expiry( $order, $item_id );

		return ScheduledGiftcardCalculator::decide_arm_action( $send_at, $earliest_expiry, $min_remaining_days, $now );
	}

	/**
	 * Earliest real expiry (DateTimeImmutable) across all created cards in an order.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $item_id Limit to one order item (0 = every line).
	 * @return \DateTimeImmutable|null Null when no card has a stored expiry.
	 */
	private function get_earliest_card_expiry( $order, int $item_id = 0 ): ?\DateTimeImmutable {
		$earliest = null;
		foreach ( $order->get_items() as $item ) {
			if ( $item_id && (int) $item->get_id() !== $item_id ) {
				continue;
			}
			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$ts = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EXPIRES_AT . '_' . $i, true );
				if ( ! $ts ) {
					continue;
				}
				$dt = ( new \DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( wp_timezone() );
				if ( null === $earliest || $dt < $earliest ) {
					$earliest = $dt;
				}
			}
		}
		return $earliest;
	}

	/**
	 * Calculate the gift card amount.
	 *
	 * @param  \WC_Product            $product The product object.
	 * @param  \WC_Order_Item_Product $item    The order item object.
	 * @param  array|null             $backup  The product's settings before conversion, for a line that predates it.
	 * @return int The amount in cents.
	 */
	private function calculate_giftcard_amount( $product, $item, ?array $backup = null ): int {
		$quantity            = max( 1, (int) $item->get_quantity() );
		$paid_total_incl_tax = (float) $item->get_total() + (float) $item->get_total_tax();

		// A customer-entered amount: trust the amount actually charged.
		$customer_entered = CustomAmountService::line_has_custom_amount( (int) $item->get_id() ) || $this->valued_by_wpc_rules( $product, $backup );

		// Product setting: should the gift card value match the regular price or the (sale) price paid?
		// Default to "use price paid" for backwards compatibility.
		$product_id        = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$use_regular_price = $this->legacy_use_regular_price( $product_id, $backup );

		// Only resolve the regular price when promotional mode applies (a customer-entered amount always wins).
		$regular_price_incl_tax = ( $use_regular_price && ! $customer_entered )
			? $this->resolve_regular_price_incl_tax( $product, true, $backup )
			: null;

		$amount = GiftcardAmountCalculator::per_card_cents(
			$customer_entered,
			$use_regular_price,
			$regular_price_incl_tax,
			$paid_total_incl_tax,
			$quantity
		);

		// Promotional mode keeps what a sale price took off the card's value, but not what a coupon
		// took off afterwards: the line's price before coupons is what the card is worth, so a card is
		// never worth more than the share of it that was paid, as with a Leat gift card product line.
		if ( $use_regular_price && ! $customer_entered && null !== $regular_price_incl_tax && $regular_price_incl_tax > 0.0 ) {
			$list_line_incl_tax = (float) $item->get_subtotal() + (float) $item->get_subtotal_tax();
			$funding            = GiftcardAmountCalculator::face_value_funding(
				$amount,
				GiftcardAmountCalculator::to_cents( $list_line_incl_tax / $quantity ),
				GiftcardAmountCalculator::to_cents( $paid_total_incl_tax ),
				$quantity
			);
			if ( $funding['short'] ) {
				$amount = $funding['amount'];
			}
		}

		return $amount;
	}

	/**
	 * Whether any card on an order line is not fully created yet.
	 *
	 * @param int $item_id  Order item ID.
	 * @param int $quantity Cards on the line.
	 * @return bool
	 */
	private function line_has_uncreated_cards( int $item_id, int $quantity ): bool {
		for ( $i = 1; $i <= $quantity; $i++ ) {
			if ( (string) GiftcardSlotState::VERSION !== (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_COMPLETE . '_' . $i, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a line valued the legacy way (no stored face value) uses promotional regular-price mode.
	 *
	 * A Leat gift card product's own flag describes its amounts, which its lines carry,
	 * so a line without them (an admin-created order, say) is valued at what was paid.
	 * A line that predates the product's conversion uses the setting from before it.
	 *
	 * @param int        $product_id Product (parent) ID.
	 * @param array|null $backup     The product's settings before conversion, for a line that predates it.
	 * @return bool
	 */
	private function legacy_use_regular_price( int $product_id, ?array $backup ): bool {
		if ( has_term( WCProducts::GIFTCARD_TYPE, 'product_type', $product_id ) ) {
			return null !== $backup && 'yes' === ( $backup['use_regular_price'] ?? '' );
		}

		return 'yes' === get_post_meta( $product_id, '_leat_giftcard_use_regular_price', true );
	}

	/**
	 * A converted product's settings from before conversion, when this order line predates the conversion.
	 *
	 * It does when it was bought from a cart filled before the conversion (marked at
	 * checkout) or in an order placed before it. Anything added since carries its own
	 * amount or is valued at what was paid.
	 *
	 * The old settings can make a card worth more than its price, so they hold only for a line
	 * that was charged its old price. A marked line must match the price at the conversion. An
	 * order placed before it may have had another price (an earlier sale), so there only a line
	 * charged the converted product's lowest amount is ruled out: it was added to the order since.
	 *
	 * @param int                    $product_id Product (parent) ID.
	 * @param \WC_Product            $product    Product or variation in the line.
	 * @param \WC_Order_Item_Product $item       Order line.
	 * @param \WC_Order              $order      Order.
	 * @return array|null
	 */
	private function line_backup( int $product_id, $product, $item, $order ): ?array {
		$backup = $this->conversion_backup( $product_id );
		if ( null === $backup ) {
			return null;
		}

		$marked  = (bool) wc_get_order_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_LEGACY_LINE, true );
		$created = $order->get_date_created();
		if ( ! $marked && ( null === $created || ! isset( $backup['converted_at'] ) || $created->getTimestamp() >= (int) $backup['converted_at'] ) ) {
			return null;
		}

		// Prices set in another currency (a currency switcher) can't be compared with the product's.
		if ( $order->get_currency() !== get_option( 'woocommerce_currency' ) ) {
			return $backup;
		}

		$charged = fn( ?float $price ): bool => $this->line_charged( $product, (float) $item->get_subtotal(), (float) $item->get_subtotal_tax(), (int) $item->get_quantity(), $price );
		if ( $charged( $this->price_before_conversion( $product, $backup ) ) ) {
			return $backup;
		}
		// A converted product's old variation is never sold at the product's own amounts.
		if ( $marked || $product->is_type( 'variation' ) ) {
			return $marked ? null : $backup;
		}

		foreach ( array( $backup['amounts'] ?? null, get_post_meta( $product_id, GiftcardAmounts::META_KEY, true ) ) as $stored ) {
			$amounts = GiftcardAmounts::from_array( $stored );
			if ( null !== $amounts && $charged( $amounts->min_price() / 100 ) ) {
				return null;
			}
		}

		return $backup;
	}

	/**
	 * What a converted product, or one of its old variations, sold at before the conversion.
	 *
	 * @param \WC_Product $product Product or variation in the line.
	 * @param array       $backup  The product's settings before conversion.
	 * @return float|null As the store enters prices; null when unknown.
	 */
	private function price_before_conversion( $product, array $backup ): ?float {
		// Conversion leaves variations and their prices as they were.
		return $product->is_type( 'variation' ) ? (float) $product->get_price( 'edit' ) : GiftcardProductConversion::price_before( $backup );
	}

	/**
	 * Whether a line was charged a price for each card, before coupons.
	 *
	 * Compared as the store enters prices. With prices including tax, a VAT-exempt customer or
	 * one taxed at another rate pays another gross price, so the price without tax counts too.
	 * A cent per card is allowed for rounding.
	 *
	 * @param \WC_Product $product      Product or variation in the line.
	 * @param float       $subtotal     Line subtotal, without tax.
	 * @param float       $subtotal_tax Tax on the line subtotal.
	 * @param int         $quantity     Cards on the line; values below 1 are treated as 1.
	 * @param float|null  $price        Price of one card; null matches nothing.
	 * @return bool
	 */
	private function line_charged( $product, float $subtotal, float $subtotal_tax, int $quantity, ?float $price ): bool {
		if ( null === $price ) {
			return false;
		}

		$quantity = max( 1, $quantity );
		$matches  = static fn( float $line, float $one ): bool => abs( GiftcardAmountCalculator::to_cents( $line / $quantity ) - GiftcardAmountCalculator::to_cents( $one ) ) <= 1;
		if ( ! wc_prices_include_tax() ) {
			return $matches( $subtotal, $price );
		}

		return $matches( $subtotal + $subtotal_tax, $price )
			|| $matches(
				$subtotal,
				(float) wc_get_price_excluding_tax(
					$product,
					array(
						'price' => $price,
						'qty'   => 1,
					)
				)
			);
	}

	/**
	 * What a converted Leat gift card product was before conversion, or null.
	 *
	 * @param int $product_id Product (parent) ID.
	 * @return array|null
	 */
	private function conversion_backup( int $product_id ): ?array {
		$backup = get_post_meta( $product_id, GiftcardProductConversion::BACKUP_META, true );

		return is_array( $backup ) && has_term( WCProducts::GIFTCARD_TYPE, 'product_type', $product_id ) ? $backup : null;
	}

	/**
	 * Whether a line is valued as a customer-entered amount by the rule Leat applied while
	 * WPC Name Your Price was active, which holds until the WPC migration has finished.
	 *
	 * The rule is keyed on simple products, so a product converted from a simple one
	 * keeps it for the lines that predate its conversion.
	 *
	 * @param \WC_Product $product Product in the line.
	 * @param array|null  $backup  The product's settings before conversion, for a line that predates it.
	 * @return bool
	 */
	private function valued_by_wpc_rules( $product, ?array $backup ): bool {
		return WpcMigration::is_pending()
			&& ( $product->is_type( 'simple' ) || ( null !== $backup && 'simple' === ( $backup['type'] ?? '' ) ) );
	}

	/**
	 * Resolve the regular price (incl. tax) for a single card, or null when none is set.
	 *
	 * Variations read `_regular_price` meta directly to bypass WooCommerce's sale-price
	 * logic, which can otherwise return the wrong value; simple products use
	 * get_regular_price(). The price is returned including tax so that prices entered
	 * ex. tax still fund the card with its full face value (a £50.00 / £41.67-ex-VAT
	 * card issues £50.00, not £41.67). Returns null — and the caller falls back to the
	 * paid amount — when no positive regular price exists.
	 *
	 * @param \WC_Product $product     The product or variation in the line.
	 * @param bool        $log_missing Whether to log when a variation in promotional mode has no regular price.
	 * @param array|null  $backup      The product's settings before conversion, for a line that predates it.
	 * @return float|null Regular price incl. tax for one card, or null.
	 */
	private function resolve_regular_price_incl_tax( $product, bool $log_missing, ?array $backup = null ): ?float {
		if ( $product->is_type( 'variation' ) ) {
			$regular_price = get_post_meta( $product->get_id(), '_regular_price', true );

			if ( empty( $regular_price ) || $regular_price <= 0 ) {
				if ( $log_missing ) {
					$this->logger->error(
						"Variation {$product->get_id()} has promotional mode enabled but no regular price set. Using sale price instead.",
						array(
							'variation_id' => $product->get_id(),
							'product_name' => $product->get_name(),
						)
					);
				}

				return null;
			}
		} else {
			// A converted product's price props now hold its new amounts; legacy lines are valued at the price it had.
			$regular_price = null !== $backup && isset( $backup['regular_price'] ) ? $backup['regular_price'] : $product->get_regular_price();

			if ( empty( $regular_price ) || $regular_price <= 0 ) {
				return null;
			}
		}

		return (float) wc_get_price_including_tax(
			$product,
			array(
				'price' => $regular_price,
				'qty'   => 1,
			)
		);
	}

	/**
	 * Cart-time equivalent of calculate_giftcard_amount().
	 *
	 * Kept in lockstep with calculate_giftcard_amount() but reads from cart-item shape
	 * (line_total / line_tax / quantity / data) so we can validate against program limits
	 * before checkout submission.
	 *
	 * @param  \WC_Product $product   The product or variation in the cart line.
	 * @param  array       $cart_item Cart item array (from WC()->cart->get_cart()).
	 * @return int The per-card amount in cents.
	 */
	private function calculate_giftcard_amount_from_cart_item( $product, array $cart_item ): int {
		if ( isset( $cart_item[ GiftcardProductType::CART_KEY ]['face'] ) ) {
			return (int) $cart_item[ GiftcardProductType::CART_KEY ]['face'];
		}

		$quantity            = max( 1, (int) ( $cart_item['quantity'] ?? 1 ) );
		$paid_total_incl_tax = (float) ( $cart_item['line_total'] ?? 0 ) + (float) ( $cart_item['line_tax'] ?? 0 );

		// A line without a chosen amount on a converted product was added before the conversion, and
		// is valued as before when it costs what it did then (see line_backup()).
		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$backup     = array_key_exists( GiftcardProductType::CART_KEY, $cart_item ) ? null : $this->conversion_backup( (int) $product_id );
		if ( null !== $backup
			&& get_woocommerce_currency() === get_option( 'woocommerce_currency' )
			&& ! $this->line_charged( $product, (float) ( $cart_item['line_subtotal'] ?? 0 ), (float) ( $cart_item['line_subtotal_tax'] ?? 0 ), $quantity, $this->price_before_conversion( $product, $backup ) ) ) {
			$backup = null;
		}
		$customer_entered  = isset( $cart_item[ CustomAmountService::CART_KEY ] ) || $this->valued_by_wpc_rules( $product, $backup );
		$use_regular_price = $this->legacy_use_regular_price( $product_id, $backup );

		// Cart-time path stays silent on a missing variation regular price (the
		// order-time path logs it); both otherwise resolve the amount identically.
		$regular_price_incl_tax = ( $use_regular_price && ! $customer_entered )
			? $this->resolve_regular_price_incl_tax( $product, false, $backup )
			: null;

		return GiftcardAmountCalculator::per_card_cents(
			$customer_entered,
			$use_regular_price,
			$regular_price_incl_tax,
			$paid_total_incl_tax,
			$quantity
		);
	}

	/**
	 * Validate gift card amounts against program min/max limits.
	 *
	 * Iterates the cart, computes the per-card amount for each gift card line item,
	 * and compares against the program's configured min_amount_in_cents / max_amount_in_cents.
	 *
	 * Returns one error per offending line item; messages reveal the limit so the shopper
	 * knows what to change. Empty array means OK to checkout.
	 *
	 * Open-by-default: if the program list fetch fails (network/auth), no errors are returned
	 * and the post-payment path still catches the API rejection.
	 *
	 * @param  \WC_Cart|null $cart Optional cart object (passed by Store API). Falls back to WC()->cart.
	 * @return array<int,array{code:string,message:string}>
	 */
	public function validate_cart_giftcard_amounts( $cart = null ): array {
		$errors = array();

		$cart_items = array();
		if ( $cart instanceof \WC_Cart ) {
			$cart_items = $cart->get_cart();
		} elseif ( function_exists( 'WC' ) && WC()->cart ) {
			$cart_items = WC()->cart->get_cart();
		}

		if ( empty( $cart_items ) ) {
			return $errors;
		}

		foreach ( $cart_items as $cart_item ) {
			$product = $cart_item['data'] ?? null;
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$product_id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			$program_uuid = $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id );
			if ( ! $program_uuid ) {
				continue;
			}

			$amount_in_cents = $this->calculate_giftcard_amount_from_cart_item( $product, $cart_item );
			if ( $amount_in_cents <= 0 ) {
				continue;
			}

			$limits    = $this->leat_giftcard_repository->get_limits_for_program( $program_uuid );
			$max       = isset( $limits['max'] ) ? (int) $limits['max'] : null;
			$min       = isset( $limits['min'] ) ? (int) $limits['min'] : null;
			$violation = GiftcardAmountCalculator::limit_violation( $amount_in_cents, $min, $max );

			if ( GiftcardAmountCalculator::ERROR_EXCEEDS_MAX === $violation ) {
				$errors[] = array(
					'code'    => 'leat_giftcard_amount_exceeds_max',
					'message' => sprintf(
						/* translators: 1: product name, 2: maximum amount with currency, 3: entered amount with currency. */
						__( 'Maximum gift card amount for %1$s is %2$s. You entered %3$s.', 'leat-crm' ),
						$product->get_name(),
						$this->format_amount_for_notice( (int) $max ),
						$this->format_amount_for_notice( $amount_in_cents )
					),
				);
				continue;
			}

			if ( GiftcardAmountCalculator::ERROR_BELOW_MIN === $violation ) {
				$errors[] = array(
					'code'    => 'leat_giftcard_amount_below_min',
					'message' => sprintf(
						/* translators: 1: product name, 2: minimum amount with currency. */
						__( 'Minimum gift card amount for %1$s is %2$s.', 'leat-crm' ),
						$product->get_name(),
						$this->format_amount_for_notice( (int) $min )
					),
				);
			}
		}

		return $errors;
	}

	/**
	 * Format a cents amount as a plain-text currency string suitable for a notice or
	 * Store API error. wc_price() returns HTML which Blocks would strip; decode + strip
	 * so classic and Blocks both render an identical readable amount.
	 *
	 * @param  int $amount_in_cents The amount in cents.
	 * @return string
	 */
	private function format_amount_for_notice( int $amount_in_cents ): string {
		return wp_strip_all_tags( html_entity_decode( wc_price( $amount_in_cents / 100 ) ) );
	}

	/**
	 * Classic checkout / cart hook: surface program-limit violations via wc_add_notice.
	 *
	 * Fires on cart render, "Proceed to checkout", and classic checkout submission.
	 *
	 * @return void
	 */
	public function validate_giftcard_amounts_classic(): void {
		foreach ( $this->validate_cart_giftcard_amounts() as $error ) {
			wc_add_notice( $error['message'], 'error' );
		}
	}

	/**
	 * Blocks (Store API) checkout hook: push program-limit violations into the cart errors WP_Error.
	 *
	 * @param  \WP_Error      $errors WP_Error collected by the Store API cart endpoint.
	 * @param  \WC_Cart|mixed $cart   The cart instance passed by the Store API.
	 * @return void
	 */
	public function validate_giftcard_amounts_blocks( $errors, $cart ): void {
		if ( ! ( $errors instanceof \WP_Error ) ) {
			return;
		}
		$cart_arg = $cart instanceof \WC_Cart ? $cart : null;
		foreach ( $this->validate_cart_giftcard_amounts( $cart_arg ) as $error ) {
			$errors->add( $error['code'], $error['message'] );
		}
	}

	/**
	 * Normalize a Leat expiration_date value to a UTC timestamp.
	 *
	 * @param mixed $expiration_date DateTime, array{date:string,...}, or null.
	 * @return int|null UTC timestamp, or null when no expiry.
	 */
	private function normalize_expiry_to_timestamp( $expiration_date ): ?int {
		$timestamp = GiftcardExpiryNormalizer::to_timestamp( $expiration_date );

		// Preserve the original warning, which fired iff a `{date, ...}` array
		// failed to parse. The pure normalizer swallows that case to null, so we
		// reconstruct the same firing condition here (minus the exception text).
		if ( null === $timestamp && is_array( $expiration_date ) && ! empty( $expiration_date['date'] ) ) {
			$this->logger->warning( 'Could not parse gift card expiration_date' );
		}

		return $timestamp;
	}

	/**
	 * Send a gift card email via the Leat API.
	 *
	 * @param  string $giftcard_uuid   The gift card UUID.
	 * @param  string $recipient_email The recipient email.
	 * @param  string $message         Optional custom message to include with the gift card.
	 * @param  string $recipient_name  Optional recipient name, sent as {{custom.recipient_name}}.
	 * @return bool|string True on success, error-message string on failure.
	 */
	private function send_giftcard_email( $giftcard_uuid, $recipient_email, $message = '', $recipient_name = '' ) {
		$this->logger->info(
			'Attempting to send gift card email',
			array(
				'giftcard_uuid'   => $giftcard_uuid,
				'recipient_email' => $recipient_email,
				'has_message'     => ! empty( $message ),
			)
		);

		try {
			// Sending a giftcard email requires a Leat contact.
			$this->logger->info( "Creating contact for recipient email: {$recipient_email}" );
			$contact = $this->leat_contact_repository->find_or_create( $recipient_email, LeatContactRepository::ORIGIN_GIFTCARD_RECIPIENT );

			if ( ! $contact || ! isset( $contact['uuid'] ) ) {
				$this->logger->error( "Failed to create contact for recipient email: {$recipient_email}" );
				return "Failed to create contact for recipient email: {$recipient_email}";
			}

			$this->logger->info( "Created contact for recipient email: {$recipient_email}, UUID: {$contact['uuid']}" );

			$this->logger->info(
				'Sending gift card email to contact',
				array(
					'giftcard_uuid'      => $giftcard_uuid,
					'contact_uuid'       => $contact['uuid'],
					'has_message'        => ! empty( $message ),
					'has_recipient_name' => ! empty( $recipient_name ),
				)
			);

			// Add the message to the API call if provided.
			$params = array(
				'giftcard_uuid' => $giftcard_uuid,
				'contact_uuid'  => $contact['uuid'],
			);

			if ( ! empty( $message ) ) {
				$params['message'] = $message;
				$this->logger->info( 'Including custom message with gift card' );
			}

			$response = $this->leat_giftcard_repository->send_giftcard_email( $giftcard_uuid, $contact['uuid'], $message, $recipient_name );

			$this->logger->info(
				'Gift card email API response',
				array( 'response' => $response )
			);

			if ( $response ) {
				$this->logger->info( "Gift card email sent successfully to {$recipient_email}" );
				return true;
			} else {
				$this->logger->error( 'Failed to send gift card email - response was false' );
				return 'The Leat API rejected the request. Please check the gift card email template configuration in the Leat dashboard.';
			}
		} catch ( \Exception $e ) {
			$this->logger->error( 'Error sending giftcard email: ' . $e->getMessage() );
			return $e->getMessage();
		}
	}

	/**
	 * Cancel a single issued gift card by reversing its funding, or else reclaiming its remaining balance.
	 *
	 * Shared kernel for both withdrawal triggers (refund and order-status change).
	 *
	 * The card's own funding transaction, stored when the card was issued, is reversed first. Leat
	 * only reverses a card's latest transaction, so that succeeds exactly while the card is untouched,
	 * and it can never reverse a redemption or a transaction from another order.
	 *
	 * When Leat refuses the reversal because the card was used since it was funded (55025: no longer
	 * the latest transaction; 1113: the reversal would take the balance below zero), or a card has
	 * no stored funding transaction (issued by an older version), this reads the card's live balance
	 * and posts one negative adjustment for exactly that amount. The card ends at zero and the
	 * recipient's redemption history is never touched. Other outcomes stop here, see
	 * {@see reverse_funding()}: after a timeout the reversal may have gone through, and an adjustment
	 * on top of it would take the value twice, so such a card is flagged and no later attempt
	 * reclaims its balance or sends it; any other refusal leaves the card as it is, with a note that
	 * says what it holds.
	 *
	 * Idempotent: a card already marked withdrawn is skipped, so repeated
	 * `woocommerce_order_refunded` firings (e.g. multiple partial refunds) cannot
	 * post a second adjustment and drive the balance negative. Every outcome —
	 * reversed, reclaimed, nothing-to-reclaim, or failure — leaves an order note.
	 *
	 * @param \WC_Order   $order         The purchase order being refunded/cancelled.
	 * @param object      $item          The order item holding the card's meta (write target for the guard).
	 * @param int         $index         The 1-based per-item card index.
	 * @param string      $giftcard_uuid The issued gift card UUID.
	 * @param string      $context       Human-readable trigger for the order note ('refund' or 'order status change').
	 * @param string|null $funding_uuid The card's funding transaction; read from the line when null.
	 * @return bool False when the card held nothing to reclaim (already fully used), true otherwise, including when the attempt failed.
	 */
	private function withdraw_giftcard_balance( $order, $item, int $index, string $giftcard_uuid, string $context, ?string $funding_uuid = null ): bool {
		// Idempotency: never act twice on the same card. woocommerce_order_refunded
		// fires per partial refund, so without this a second run would post another
		// negative adjustment and push the balance below zero (the Leat API allows it).
		if ( $this->wp_giftcard_repository->get_committed_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index ) ) {
			$this->logger->info(
				"Gift card {$giftcard_uuid} already withdrawn; skipping.",
				array(
					'order_id'      => $order->get_id(),
					'giftcard_uuid' => $giftcard_uuid,
				),
				true
			);
			return true;
		}

		$shop_uuid = get_option( 'leat_shop_uuid', null );
		if ( ! $shop_uuid ) {
			$this->logger->error( 'Cannot withdraw gift card: Shop UUID not configured', array( 'giftcard_uuid' => $giftcard_uuid ) );
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: gift card UUID */
					__( 'Cannot cancel gift card %s: Shop UUID not configured.', 'leat-crm' ),
					$giftcard_uuid
				)
			);
			return true;
		}

		try {
			// A card funded but not finalized has its funding only in its progress record; the caller passes it.
			$funding_uuid = $funding_uuid ?? (string) wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_TRANSACTION_ID . '_' . $index, true );
			if ( '' !== $funding_uuid ) {
				$outcome = $this->reverse_funding( $order, $item, $index, $giftcard_uuid, $funding_uuid, $context );
				if ( self::REVERSAL_ENDED === $outcome ) {
					return true;
				}
				if ( self::REVERSAL_NOTHING_LEFT === $outcome ) {
					return false;
				}
			}

			$balance = $this->leat_giftcard_repository->get_balance_in_cents( $giftcard_uuid );

			$this->logger->info(
				"Retrieved balance for gift card {$giftcard_uuid}",
				array(
					'giftcard_uuid' => $giftcard_uuid,
					'balance'       => $balance,
				),
				true
			);

			// null = lookup failed. Refuse to guess: leave the guard UNSET so a manual
			// admin re-trigger can recover the card once the API is reachable again.
			if ( null === $balance ) {
				OrderNotes::add_error(
					$order,
					sprintf(
						/* translators: %s: gift card UUID */
						__( 'Cannot cancel gift card %s: its balance could not be read from Leat.', 'leat-crm' ),
						$giftcard_uuid
					)
				);
				return true;
			}

			// Fully spent (or already empty): nothing to reclaim. Mark it handled so a
			// later partial refund does not re-query, and leave a note for the trail.
			if ( $balance <= 0 ) {
				OrderNotes::add(
					$order,
					sprintf(
						/* translators: %s: gift card UUID */
						__( 'Gift card %s was already fully used; no balance to reclaim.', 'leat-crm' ),
						$giftcard_uuid
					)
				);
				wc_add_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index, time() );
				return false;
			}

			// Reclaim exactly the remaining balance with one negative adjustment.
			$transaction = $this->leat_giftcard_repository->create_transaction( $giftcard_uuid, -$balance, $shop_uuid );

			$transaction_uuid = is_array( $transaction ) ? ( $transaction['uuid'] ?? null ) : null;
			if ( is_string( $transaction_uuid ) && '' !== $transaction_uuid ) {
				OrderNotes::add_success(
					$order,
					sprintf(
						/* translators: 1: gift card UUID, 2: reclaimed amount, 3: trigger context, 4: adjustment transaction UUID */
						__( 'Gift card %1$s cancelled due to %3$s: %2$s reclaimed (adjustment: %4$s).', 'leat-crm' ),
						$giftcard_uuid,
						wc_price( $balance / 100 ),
						$context,
						$transaction_uuid
					)
				);
				// Mark withdrawn: blocks re-runs and makes any pending scheduled send skip it.
				wc_add_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index, time() );
			} else {
				// Leave the guard UNSET so the card can be recovered on a manual re-trigger.
				OrderNotes::add_error(
					$order,
					sprintf(
						/* translators: %s: gift card UUID */
						__( 'Failed to cancel gift card %s (the balance adjustment was rejected).', 'leat-crm' ),
						$giftcard_uuid
					)
				);
			}
		} catch ( \Exception $e ) {
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: gift card UUID, 2: error message */
					__( 'Error cancelling gift card %1$s: %2$s', 'leat-crm' ),
					$giftcard_uuid,
					$e->getMessage()
				)
			);
		}

		return true;
	}

	/**
	 * Try to reverse the transaction that funded this card, and say what is left to do.
	 *
	 * Leat refuses the reversal of a card that was used after it was funded, with 55025 (the
	 * funding is no longer the card's latest transaction) or 1113 (the reversal would take the
	 * balance below zero). Either one changed nothing, so the remaining balance is reclaimed
	 * instead and the spent part stands.
	 *
	 * After an earlier attempt Leat did not confirm, any answer other than a clear success may
	 * mean that attempt worked: a refusal of a second reversal, a 55025 or 1113 because the earlier
	 * reversal is now the latest transaction, or no answer at all. A balance read could also be
	 * stale, so that case stops with a note that makes no claim about the card's value.
	 *
	 * Any other refusal leaves the card as it is. The note then says what the card holds, read
	 * from Leat, and a card already at zero is handled like one with nothing to reclaim.
	 *
	 * @param \WC_Order $order         The purchase order being refunded/cancelled.
	 * @param object    $item          The order item holding the card's meta.
	 * @param int       $index         The 1-based per-item card index.
	 * @param string    $giftcard_uuid The issued gift card UUID.
	 * @param string    $funding_uuid  The stored funding transaction UUID.
	 * @param string    $context       Human-readable trigger for the order note.
	 * @return string One of REVERSAL_ENDED, REVERSAL_RECLAIM or REVERSAL_NOTHING_LEFT.
	 */
	private function reverse_funding( $order, $item, int $index, string $giftcard_uuid, string $funding_uuid, string $context ): string {
		$attempt = $this->leat_giftcard_repository->attempt_reverse_transaction( $funding_uuid );

		if ( null !== $attempt['transaction'] ) {
			OrderNotes::add_success(
				$order,
				sprintf(
					/* translators: 1: gift card UUID, 2: reversed amount, 3: trigger context, 4: reversal transaction UUID */
					__( 'Gift card %1$s cancelled due to %3$s: its funding transaction was reversed, %2$s removed (reversal: %4$s).', 'leat-crm' ),
					$giftcard_uuid,
					wc_price( abs( (int) ( $attempt['transaction']['amount_in_cents'] ?? 0 ) ) / 100 ),
					$context,
					(string) ( $attempt['transaction']['uuid'] ?? '' )
				)
			);
			// Mark withdrawn: blocks re-runs and makes any pending scheduled send skip it.
			wc_add_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index, time() );

			return self::REVERSAL_ENDED;
		}

		if ( $this->wp_giftcard_repository->get_committed_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $index ) ) {
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %s: gift card UUID */
					__( 'Did not cancel gift card %s: an earlier reversal may have gone through without Leat confirming it, or the card was used since. Nothing more was taken from the card and its delivery stays on hold, so please check the card in Leat.', 'leat-crm' ),
					$giftcard_uuid
				),
				$attempt['error']
			);

			return self::REVERSAL_ENDED;
		}

		if ( in_array( (int) $attempt['leat_code'], LeatGiftcardRepositoryInterface::REVERSAL_SUPERSEDED_CODES, true ) ) {
			return self::REVERSAL_RECLAIM;
		}

		// Either way the guard stays UNSET: moving the order to a cancelling status tries again.
		if ( $attempt['definite_failure'] ) {
			$balance = $this->leat_giftcard_repository->get_balance_in_cents( $giftcard_uuid );

			if ( null !== $balance && $balance <= 0 && LeatGiftcardRepositoryInterface::REVERSAL_ALREADY_REVERSED_CODE === (int) $attempt['leat_code']
				&& $this->history_shows_funding_reversed( $giftcard_uuid, $funding_uuid ) ) {
				// Its funding was already reversed (in Leat, or by an attempt whose answer was lost and
				// whose flag did not survive), and the card's history shows that reversal: the value went
				// back and it delivered nothing. It is the card this refund cancels, so it counts.
				OrderNotes::add(
					$order,
					sprintf(
						/* translators: %s: gift card UUID */
						__( 'Gift card %s was already cancelled in Leat (its funding was reversed), so there was nothing more to take back.', 'leat-crm' ),
						$giftcard_uuid
					)
				);
				wc_add_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index, time() );

				return self::REVERSAL_ENDED;
			}

			if ( null !== $balance && $balance <= 0 ) {
				// Any other refusal on an empty card: its value was spent, so it delivered what was
				// paid for. Like a fully used card it does not use up a refund's quantity, or a spent
				// card would shield a funded one whose price was just refunded.
				OrderNotes::add(
					$order,
					sprintf(
						/* translators: %s: gift card UUID */
						__( 'Gift card %s already holds no balance, so there was nothing to cancel.', 'leat-crm' ),
						$giftcard_uuid
					)
				);
				wc_add_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $index, time() );

				return self::REVERSAL_NOTHING_LEFT;
			}

			OrderNotes::add_error(
				$order,
				null === $balance
					? sprintf(
						/* translators: %s: gift card UUID */
						__( 'Could not cancel gift card %s: Leat refused the reversal, and the card\'s balance could not be read. Please check the card in Leat.', 'leat-crm' ),
						$giftcard_uuid
					)
					: sprintf(
						/* translators: 1: gift card UUID, 2: the card's remaining balance */
						__( 'Could not cancel gift card %1$s: Leat refused the reversal, and the card still holds %2$s. Please check the card in Leat.', 'leat-crm' ),
						$giftcard_uuid,
						wc_price( $balance / 100 )
					),
				$attempt['error']
			);

			return self::REVERSAL_ENDED;
		}

		wc_update_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $index, time() );

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: %s: gift card UUID */
				__( 'Could not cancel gift card %s: Leat did not confirm the reversal, so the card may or may not still hold its value. Its delivery is on hold, so please check the card in Leat.', 'leat-crm' ),
				$giftcard_uuid
			),
			$attempt['error']
		);

		return self::REVERSAL_ENDED;
	}

	/**
	 * Whether the card's history shows its funding transaction reversed.
	 *
	 * Leat's 80210 says the funding cannot be reversed; only the history says why. A reversal of the
	 * funding's full amount means the value went back; without one the card was spent.
	 *
	 * @param string $giftcard_uuid The gift card UUID.
	 * @param string $funding_uuid  The funding transaction UUID.
	 * @return bool
	 */
	private function history_shows_funding_reversed( string $giftcard_uuid, string $funding_uuid ): bool {
		$transactions = $this->leat_giftcard_repository->get_transactions( $giftcard_uuid );
		if ( ! is_array( $transactions ) ) {
			return false;
		}

		$funded = null;
		foreach ( $transactions as $transaction ) {
			if ( is_array( $transaction ) && ( $transaction['uuid'] ?? null ) === $funding_uuid ) {
				$funded = (int) ( $transaction['amount_in_cents'] ?? 0 );
			}
		}

		if ( null === $funded || $funded <= 0 ) {
			return false;
		}

		foreach ( $transactions as $transaction ) {
			if ( is_array( $transaction ) && 'REVERSAL' === ( $transaction['type'] ?? null ) && 0 === (int) ( $transaction['amount_in_cents'] ?? 0 ) + $funded ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Handle gift card withdrawal for refunds.
	 *
	 * @param  int $order_id  The order ID.
	 * @param  int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_giftcard_withdrawal_refund( $order_id, $refund_id ): void {
		$this->withdraw_under_lock( (int) $order_id, (int) $refund_id, 0 );
	}

	/**
	 * Cancel the gift cards a refund refunded, on an order whose lock this request holds.
	 *
	 * @param  int $order_id  The order ID.
	 * @param  int $refund_id The refund ID.
	 * @return void
	 */
	private function withdraw_for_refund( int $order_id, int $refund_id ): void {
		$order  = $this->wp_giftcard_repository->get_order( $order_id );
		$refund = $this->wp_giftcard_repository->get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			return;
		}

		$refund_items = $refund->get_items();
		if ( empty( $refund_items ) ) {
			// A refund of only shipping or fees says nothing about the cards.
			if ( empty( $refund->get_items( array( 'shipping', 'fee' ) ) ) ) {
				$this->note_refund_without_card_quantity( $order );
			}
			return;
		}

		$missing_card_quantity = false;

		foreach ( $refund_items as $refund_item ) {
			$original_item = $this->find_matching_refunded_order_item( $order, $refund_item );
			if ( ! $original_item ) {
				continue;
			}

			$product_id = wc_get_order_item_meta( $original_item->get_id(), '_product_id', true );
			if ( ! $product_id ) {
				continue;
			}

			$program_uuid = $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id );
			if ( ! $program_uuid ) {
				continue;
			}

			// Get the refunded quantity.
			$refunded_qty = abs( $refund_item->get_quantity() );
			if ( $refunded_qty <= 0 ) {
				$missing_card_quantity = true;
				continue;
			}

			// Reclaim exactly $refunded_qty cards, advancing past any already
			// withdrawn by earlier partial refunds. WooCommerce refund line items
			// carry only a product + quantity (never WHICH units), and each
			// woocommerce_order_refunded firing reports only THIS refund's quantity.
			// Iterating 1..$refunded_qty from 1 every time meant a second qty-1
			// refund re-hit card #1 (the WITHDRAWN guard skips it) and never
			// reached card #2 — so N separate partial refunds only ever cancelled
			// one card. Scan for the first not-yet-withdrawn indices instead.
			// Count each attempt (not just successes): a failed card is left
			// recoverable (guard UNSET) but must still consume this refund's quota
			// so a qty-1 refund never spills into a second, still-live card. A card
			// that is already fully used has nothing to reclaim: it is marked handled
			// but does not use the quota, or a spent low-index card would shield a
			// funded one whose price was just refunded.
			$line_quantity = (int) $original_item->get_quantity();
			$reclaimed     = 0;
			for ( $i = 1; $i <= $line_quantity && $reclaimed < $refunded_qty; $i++ ) {
				$line_id = (int) $original_item->get_id();

				// Skip cards an earlier refund already reclaimed. Read from the database: another
				// request may have withdrawn the card while this one's object cache still says not.
				if ( $this->wp_giftcard_repository->get_committed_item_meta( $line_id, WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i ) ) {
					continue;
				}

				// Skip a card whose earlier reversal Leat did not confirm. It may already be
				// cancelled, and it stays on hold for the merchant, so it must not use up this
				// refund's quantity and leave the card that was paid back live.
				if ( $this->wp_giftcard_repository->get_committed_item_meta( $line_id, WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $i ) ) {
					$this->note_held_card_skipped( $order, $i );
					continue;
				}

				$giftcard_uuid = (string) $this->wp_giftcard_repository->get_committed_item_meta( $line_id, WCOrders::GIFT_CARD_UUID . '_' . $i );
				if ( '' === $giftcard_uuid ) {
					// Not issued yet: this refund stops (or cancels) exactly this card, so it counts.
					$stopped = $this->stop_unissued_card( $order, $original_item, $i, 'refund' );
					if ( null !== $stopped ) {
						$reclaimed += $stopped ? 1 : 0;
					}
					continue;
				}

				if ( $this->withdraw_giftcard_balance( $order, $original_item, $i, $giftcard_uuid, 'refund' ) ) {
					++$reclaimed;
				}
			}
		}

		if ( $missing_card_quantity ) {
			$this->note_refund_without_card_quantity( $order );
		}

		$this->maybe_unschedule_when_done( $order );
	}

	/**
	 * Warn that a refund by amount alone left the order's gift cards usable.
	 *
	 * An order on a withdraw status needs no warning: that status cancels every card itself,
	 * and any failure there leaves its own note. WooCommerce fires the refund hook with no
	 * items for a full refund by amount and when an order is set to Refunded by hand.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function note_refund_without_card_quantity( $order ): void {
		if ( $order->has_status( $this->enabled_withdraw_statuses() ) || ! $this->has_live_giftcard( $order ) ) {
			return;
		}

		OrderNotes::add_warning(
			$order,
			__( 'This refund, or part of it, has no gift card quantity, so the gift cards still active on this order stay usable. If it was for a gift card, refund that card by quantity or check it in Leat.', 'leat-crm' )
		);
	}

	/**
	 * For a refund: stop a card that was not issued yet, or cancel one that was funded but not sent.
	 *
	 * The card is marked `GIFT_CARD_ISSUING_STOPPED_<index>` first, so issuing never creates,
	 * funds, finalizes or sends it afterwards. A card that already reached Leat funded (FUNDED in
	 * its progress, not finalized yet) holds value, so it is withdrawn like an issued card, with
	 * the card and funding transaction its progress recorded. Any earlier card has no value.
	 *
	 * @param \WC_Order $order   The order.
	 * @param object    $item    The gift card order line.
	 * @param int       $index   The 1-based card index on the line.
	 * @param string    $context Human-readable trigger for the order note.
	 * @return bool|null Whether this card counts toward a refund's quantity; null when it was stopped before.
	 *                   False when the marker could not be written, so the card is not counted.
	 */
	private function stop_unissued_card( $order, $item, int $index, string $context ): ?bool {
		$item_id     = (int) $item->get_id();
		$stopped_key = WCOrders::GIFT_CARD_ISSUING_STOPPED . '_' . $index;

		if ( $this->wp_giftcard_repository->get_committed_item_meta( $item_id, $stopped_key ) ) {
			return null;
		}

		if ( false === wc_update_order_item_meta( $item_id, $stopped_key, time() ) ) {
			// Unmarked, issuing could still fund and send it, so it is not counted as cancelled.
			OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: %d: card number on the order line */
					__( 'Gift card %d on this line was not issued yet, and this refund could not record that it must not be issued, so it may still be funded and sent. Check the order, and cancel the card in Leat if it was sent.', 'leat-crm' ),
					$index
				)
			);
			return false;
		}

		$progress = $this->read_progress( $item_id, $index );
		if ( is_array( $progress ) && in_array( $progress['state'], array( GiftcardSlotState::FUNDED, GiftcardSlotState::FINALIZED ), true ) && ! empty( $progress['card_uuid'] ) ) {
			return $this->withdraw_giftcard_balance( $order, $item, $index, (string) $progress['card_uuid'], $context, (string) ( $progress['transaction_uuid'] ?? '' ) );
		}

		$this->note_unissued_card_stopped( $order, $index, is_array( $progress ) );

		return true;
	}

	/**
	 * For a cancelling status: cancel a card funded but not sent, and say why a started card is held.
	 *
	 * Nothing is stored. Issuing checks the order's status itself (`issuing_stopped()`), so a card
	 * on an order that is later paid or reinstated is still issued. A card that never started has
	 * nothing in Leat, so it gets no note.
	 *
	 * @param \WC_Order $order The order.
	 * @param object    $item  The gift card order line.
	 * @param int       $index The 1-based card index on the line.
	 * @return void
	 */
	private function hold_unissued_card_for_status( $order, $item, int $index ): void {
		$item_id  = (int) $item->get_id();
		$progress = $this->read_progress( $item_id, $index );
		if ( null === $progress ) {
			return;
		}

		$state = $progress['state'] ?? null;
		// Funded in Leat but not sent yet: it holds value, so it is cancelled like an issued card.
		if ( in_array( $state, array( GiftcardSlotState::FUNDED, GiftcardSlotState::FINALIZED ), true ) && ! empty( $progress['card_uuid'] ) ) {
			$this->withdraw_giftcard_balance( $order, $item, $index, (string) $progress['card_uuid'], 'order status change', (string) ( $progress['transaction_uuid'] ?? '' ) );
			return;
		}

		// A refund already stopped it, and said so.
		if ( $this->wp_giftcard_repository->get_committed_item_meta( $item_id, WCOrders::GIFT_CARD_ISSUING_STOPPED . '_' . $index ) ) {
			return;
		}

		if ( in_array( $state, self::HELD_BY_STATUS_STATES, true ) ) {
			OrderNotes::add_note(
				$order,
				sprintf(
					/* translators: %d: card number on the order line */
					__( 'Gift card %d on this line was not issued yet, so this status change had nothing to cancel. It is not funded or sent while the order is at this status, and is issued if the order is paid or set back to the gift card status.', 'leat-crm' ),
					$index
				)
			);
		}
	}

	/**
	 * Say that a refund passed over a card whose earlier cancellation Leat did not confirm.
	 *
	 * @param \WC_Order $order The order.
	 * @param int       $index The 1-based card index on the line.
	 * @return void
	 */
	private function note_held_card_skipped( $order, int $index ): void {
		OrderNotes::add_note(
			$order,
			sprintf(
				/* translators: %d: card number on the order line */
				__( 'Gift card %d on this line was left out of this refund: its earlier cancellation is not confirmed by Leat and it stays on hold.', 'leat-crm' ),
				$index
			)
		);
	}

	/**
	 * Say that a refund stopped a card that was not issued yet.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $index   The 1-based card index on the line.
	 * @param bool      $started Whether issuing had started the card, so it may exist in Leat.
	 * @return void
	 */
	private function note_unissued_card_stopped( $order, int $index, bool $started ): void {
		if ( ! $started ) {
			OrderNotes::add_note(
				$order,
				sprintf(
					/* translators: %d: card number on the order line */
					__( 'Gift card %d on this line was not issued yet. After this refund it will not be issued.', 'leat-crm' ),
					$index
				)
			);
			return;
		}

		OrderNotes::add_warning(
			$order,
			sprintf(
				/* translators: %d: card number on the order line */
				__( 'Gift card %d on this line was not issued yet, because its funding is not confirmed. After this refund it will not be funded or sent; check the card in Leat.', 'leat-crm' ),
				$index
			)
		);
	}

	/**
	 * Whether the order has an issued gift card that has not been withdrawn.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function has_live_giftcard( $order ): bool {
		foreach ( $this->wp_giftcard_repository->get_order_items( $order->get_id() ) as $item ) {
			$quantity = (int) $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				if ( wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i, true )
					&& ! wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i, true ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Find the matching order item for a refund item.
	 *
	 * @param  object $order       The order object.
	 * @param  object $refund_item The refund item object.
	 * @return object|null The matching order item or null if not found.
	 */
	private function find_matching_refunded_order_item( $order, $refund_item ): ?object {
		// WooCommerce records which order line a refund line refunds. Several lines can
		// share a product (one per recipient), so the product alone is not enough.
		$refunded_item_id = (int) wc_get_order_item_meta( $refund_item->get_id(), '_refunded_item_id', true );
		if ( $refunded_item_id > 0 ) {
			foreach ( $order->get_items() as $item ) {
				if ( (int) $item->get_id() === $refunded_item_id ) {
					return $item;
				}
			}
			return null;
		}

		$refunded_product_id   = wc_get_order_item_meta( $refund_item->get_id(), '_product_id', true );
		$refunded_variation_id = wc_get_order_item_meta( $refund_item->get_id(), '_variation_id', true );

		foreach ( $order->get_items() as $item ) {
			$product_id = wc_get_order_item_meta( $item->get_id(), '_product_id', true );
			if ( $product_id === $refunded_product_id && ( ! $refunded_variation_id || wc_get_order_item_meta( $item->get_id(), '_variation_id', true ) === $refunded_variation_id ) ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Handle gift card withdrawal for order status changes.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function handle_giftcard_withdrawal( $order_id ): void {
		$this->withdraw_under_lock( (int) $order_id, 0, 0 );
	}

	/**
	 * Run a withdrawal again after it found the order busy.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID, or 0 for an order status change.
	 * @param int $attempt   Which retry this is, from 1.
	 * @return void
	 */
	public function run_withdrawal_retry( $order_id, $refund_id = 0, $attempt = 1 ): void {
		// Cancelling a card needs Leat: wait for the connection without using up an attempt.
		if ( $this->defer_while_disconnected( self::WITHDRAWAL_RETRY_HOOK, array( (int) $order_id, (int) $refund_id, (int) $attempt ) ) ) {
			return;
		}

		$order = $this->wp_giftcard_repository->get_order( (int) $order_id );
		if ( ! $order ) {
			return;
		}

		// A status change that was undone since no longer cancels the cards.
		if ( 0 === (int) $refund_id && ! $order->has_status( $this->enabled_withdraw_statuses() ) ) {
			return;
		}

		$this->withdraw_under_lock( (int) $order_id, (int) $refund_id, max( 1, (int) $attempt ) );
	}

	/**
	 * Run a withdrawal under the order's gift card lock, or retry it when the order is busy.
	 *
	 * Issuing holds the same lock, so a card is never cancelled while it is being funded or sent,
	 * and two withdrawals (a gateway's refund webhook and an admin cancelling) never both reclaim
	 * the same balance.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID, or 0 for an order status change.
	 * @param int $attempt   Which retry this is; 0 for the first run.
	 * @return void
	 */
	private function withdraw_under_lock( int $order_id, int $refund_id, int $attempt ): void {
		$handle = $this->operation_lock->acquire( 'giftcard-order:' . $order_id );

		if ( null === $handle ) {
			$this->defer_withdrawal( $order_id, $refund_id, $attempt + 1 );
			return;
		}

		try {
			if ( $refund_id > 0 ) {
				$this->withdraw_for_refund( $order_id, $refund_id );
			} else {
				$this->withdraw_for_status( $order_id );
			}
		} finally {
			$this->operation_lock->release( $handle );
		}
	}

	/**
	 * Retry a withdrawal that found the order busy, or tell the merchant when it can't wait longer.
	 *
	 * @param int $order_id  The order ID.
	 * @param int $refund_id The refund ID, or 0 for an order status change.
	 * @param int $attempt   Which retry this is, from 1.
	 * @return void
	 */
	private function defer_withdrawal( int $order_id, int $refund_id, int $attempt ): void {
		$args = array( $order_id, $refund_id, $attempt );

		$order = $this->wp_giftcard_repository->get_order( $order_id );

		if ( $attempt <= self::WITHDRAWAL_RETRY_LIMIT && function_exists( 'as_schedule_single_action' ) ) {
			if ( ! function_exists( 'as_has_scheduled_action' ) || ! as_has_scheduled_action( self::WITHDRAWAL_RETRY_HOOK, $args, 'leat-giftcards' ) ) {
				as_schedule_single_action( time() + 60, self::WITHDRAWAL_RETRY_HOOK, $args, 'leat-giftcards' );
			}

			if ( 1 === $attempt && $order ) {
				OrderNotes::add_note(
					$order,
					$refund_id > 0
						? sprintf(
							/* translators: %d: refund ID */
							__( 'Cancelling the gift cards for refund #%d is pending: other gift card work is running on this order. It is retried automatically.', 'leat-crm' ),
							$refund_id
						)
						: __( 'Cancelling the gift cards for this order status is pending: other gift card work is running on this order. It is retried automatically.', 'leat-crm' )
				);
			}

			return;
		}

		if ( $order ) {
			OrderNotes::add_error(
				$order,
				$refund_id > 0
					? sprintf(
						/* translators: %d: refund ID */
						__( 'The gift cards for refund #%d were not cancelled: the order stayed busy with other gift card work. Cancel them by hand in Leat.', 'leat-crm' ),
						$refund_id
					)
					: __( 'The gift cards on this order were not cancelled for its new status: the order stayed busy with other gift card work. Cancel them by hand in Leat.', 'leat-crm' )
			);
		}
	}

	/**
	 * Cancel every gift card on the order, for a cancelling order status, under its lock.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	private function withdraw_for_status( int $order_id ): void {
		$order = $this->wp_giftcard_repository->get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$items = $this->wp_giftcard_repository->get_order_items( $order_id );
		if ( empty( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			$product_id = $this->resolve_item_product_id( $item );
			if ( ! $product_id ) {
				continue;
			}

			$program_uuid = $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id );
			if ( ! $program_uuid ) {
				continue;
			}

			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$giftcard_uuid = (string) $this->wp_giftcard_repository->get_committed_item_meta( (int) $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i );

				if ( '' === $giftcard_uuid ) {
					$this->hold_unissued_card_for_status( $order, $item, $i );
					continue;
				}

				$this->withdraw_giftcard_balance( $order, $item, $i, $giftcard_uuid, 'order status change' );
			}
		}

		$this->maybe_unschedule_when_done( $order );
	}

	/**
	 * Cancel the order's pending scheduled send only if no card still needs sending.
	 *
	 * A card "still needs sending" when it has a UUID, is not withdrawn, and is not
	 * yet sent. Partial refunds therefore leave the schedule intact for survivors.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function maybe_unschedule_when_done( $order ): void {
		if ( ! function_exists( 'as_unschedule_action' ) ) {
			return;
		}

		// Checked before the loop below, which already drops finished lines' jobs, so the
		// "cancelled" note is only left when a send was actually scheduled.
		$had_scheduled_send = $this->has_scheduled_send( $order );

		$sendable_remaining = false;
		foreach ( $order->get_items() as $item ) {
			$line_sendable  = false;
			$line_has_cards = false;
			$quantity       = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$uuid = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i, true );
				if ( ! $uuid ) {
					continue;
				}
				$line_has_cards = true;

				$withdrawn = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i, true );
				$on_hold   = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $i, true );
				$sent      = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, true );
				$stopped   = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_ISSUING_STOPPED . '_' . $i, true );
				if ( ! $withdrawn && ! $on_hold && ! $sent && ! $stopped ) {
					$line_sendable = true;
					break;
				}
			}

			$sendable_remaining = $sendable_remaining || $line_sendable;
			// A personalized line has its own job; drop it once the line has nothing left to send.
			if ( $line_has_cards && ! $line_sendable && function_exists( 'as_unschedule_all_actions' ) && null !== $this->line_personalization( (int) $item->get_id() ) ) {
				as_unschedule_all_actions( self::LINE_SEND_HOOK, self::line_send_args( (int) $order->get_id(), (int) $item->get_id() ), 'leat-giftcards' );
			}
		}

		if ( ! $sendable_remaining ) {
			as_unschedule_action( 'leat_giftcard_send_scheduled', array( 'order_id' => $order->get_id() ), 'leat-giftcards' );
			$this->unschedule_personalized_sends( $order );
			if ( $had_scheduled_send ) {
				OrderNotes::add( $order, __( 'No gift cards left to deliver; pending scheduled send cancelled.', 'leat-crm' ) );
			}
		}
	}

	/**
	 * Whether the order has a pending scheduled send, order-level or for a personalized line.
	 *
	 * Without as_has_scheduled_action() (Action Scheduler < 3.3) this cannot be told, and
	 * reports true so callers keep noting the cancellation.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function has_scheduled_send( $order ): bool {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return true;
		}
		if ( as_has_scheduled_action( 'leat_giftcard_send_scheduled', array( 'order_id' => $order->get_id() ), 'leat-giftcards' ) ) {
			return true;
		}
		foreach ( $order->get_items() as $item ) {
			if ( null !== $this->line_personalization( (int) $item->get_id() ) && as_has_scheduled_action( self::LINE_SEND_HOOK, self::line_send_args( (int) $order->get_id(), (int) $item->get_id() ), 'leat-giftcards' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Validate gift card recipient email.
	 *
	 * @return void
	 */
	public function validate_giftcard_recipient_email(): void {
		$needs_order_recipient = $this->cart_needs_order_recipient();

		// Name and message length, the same limit as the product page and the admin panel.
		if ( $needs_order_recipient ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by WC checkout.
			$problems = self::recipient_length_problems(
				isset( $_POST['giftcard_recipient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['giftcard_recipient_name'] ) ) : null,
				isset( $_POST['giftcard_recipient_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['giftcard_recipient_message'] ) ) : null
			);
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			foreach ( $problems as $problem ) {
				wc_add_notice( esc_html( $problem ), 'error' );
			}
		}

		$disable_recipient_email = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );
		if ( 'on' === $disable_recipient_email ) {
			return;
		}

		// Nonce verification is handled by WooCommerce checkout process.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified elsewhere.
		if ( $needs_order_recipient && ( ! isset( $_POST['giftcard_recipient_email'] ) || empty( $_POST['giftcard_recipient_email'] ) ) ) {
			wc_add_notice( __( 'Please enter a recipient email address for the gift card.', 'leat-crm' ), 'error' );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified elsewhere.
		} elseif ( $needs_order_recipient && isset( $_POST['giftcard_recipient_email'] ) && ! is_email( wp_unslash( $_POST['giftcard_recipient_email'] ) ) ) {
			wc_add_notice( __( 'Please enter a valid recipient email address for the gift card.', 'leat-crm' ), 'error' );
		}

		// Validate the optional scheduled send date.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WC checkout.
		$send_date_raw = isset( $_POST['giftcard_send_date'] ) ? sanitize_text_field( wp_unslash( $_POST['giftcard_send_date'] ) ) : '';
		if ( $needs_order_recipient && '' !== $send_date_raw ) {
			$expiration_days = $this->get_tightest_cart_expiration_days();
			$min_remaining   = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
			$now             = new \DateTimeImmutable( 'now', wp_timezone() );
			$result          = ScheduledGiftcardCalculator::validate_checkout(
				GiftcardDeliveryDate::canonical( $this->settings, $send_date_raw, $now ),
				wp_timezone(),
				$expiration_days,
				$min_remaining,
				$now
			);
			if ( ! $result['valid'] ) {
				wc_add_notice( esc_html( $this->send_date_error_message( $result['code'], $result['params'] ) ), 'error' );
			}
		}
	}

	/**
	 * Map a ScheduledGiftcardCalculator error code to a translated, buyer-facing message.
	 *
	 * The calculator is WordPress-free and returns a code; translation lives here.
	 *
	 * @param string|null          $code   One of ScheduledGiftcardCalculator::ERROR_* (null = generic fallback).
	 * @param array<string, mixed> $params Message params (e.g. 'minutes', 'max').
	 * @return string
	 */
	public function send_date_error_message( ?string $code, array $params ): string {
		switch ( $code ) {
			case ScheduledGiftcardCalculator::ERROR_LEAD_WINDOW:
				return sprintf(
					/* translators: %d: minimum number of minutes ahead the send time must be. */
					__( 'Please choose a send time at least %d minutes from now.', 'leat-crm' ),
					isset( $params['minutes'] ) ? (int) $params['minutes'] : ScheduledGiftcardCalculator::MIN_LEAD_MINUTES
				);
			case ScheduledGiftcardCalculator::ERROR_BEYOND_CAP:
				return sprintf(
					/* translators: %s: the latest allowed send datetime (YYYY-MM-DD HH:MM). */
					__( 'The latest you can schedule this gift card is %s.', 'leat-crm' ),
					isset( $params['max'] ) ? (string) $params['max'] : ''
				);
			case ScheduledGiftcardCalculator::ERROR_UNPARSEABLE:
			default:
				return null !== GiftcardDeliveryDate::send_time( $this->settings )
					? __( 'Please enter a valid send date in the format YYYY-MM-DD.', 'leat-crm' )
					: __( 'Please enter a valid send date in the format YYYY-MM-DD HH:MM.', 'leat-crm' );
		}
	}

	/**
	 * Register gift card recipient fields for WooCommerce Blocks checkout.
	 *
	 * @return void
	 */
	public function register_blocks_checkout_fields(): void {
		// Check if the function exists (WooCommerce Blocks is active).
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			$this->logger->warning( '[BLOCKS] woocommerce_register_additional_checkout_field function not available - Blocks checkout fields will not be registered' );
			return;
		}

		// Without the recipient's email the gift card goes to the buyer: no recipient email, name or send
		// date, but the personal message is still asked when its own switch is on, as on the product page (#303).
		$ask_recipient_email = 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );

		// Get gift card product IDs for conditional visibility.
		$giftcard_product_ids = $this->get_giftcard_product_ids();

		if ( empty( $giftcard_product_ids ) ) {
			$this->logger->debug( '[BLOCKS] No gift card products found - fields will be registered but always hidden' );
		}

		if ( $ask_recipient_email ) {
			// Register recipient email field.

			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                => 'leat/giftcard_recipient_email',
						'label'             => __( 'Gift Card Recipient Email', 'leat-crm' ),
						'location'          => 'order',
						'type'              => 'text',
						'required'          => array(
							'type'       => 'object',
							'properties' => array(
								'cart' => array(
									'properties' => array(
										'extensions' => array(
											'properties' => array(
												'leat' => array(
													'properties' => array(
														'has_giftcard' => array(
															'const' => true,
														),
													),
												),
											),
										),
									),
								),
							),
						),
						'hidden'            => array(
							'type'       => 'object',
							'properties' => array(
								'cart' => array(
									'properties' => array(
										'extensions' => array(
											'properties' => array(
												'leat' => array(
													'properties' => array(
														'has_giftcard' => array(
															'const' => false,
														),
													),
												),
											),
										),
									),
								),
							),
						),
						'attributes'        => array(
							'autocomplete' => 'email',
							'pattern'      => '[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$',
							'title'        => __( 'Please enter a valid email address', 'leat-crm' ),
						),
						'validate_callback' => array( $this, 'validate_blocks_recipient_email' ),
					)
				);
			} catch ( \Exception $e ) {
				$this->logger->error( '[BLOCKS] Failed to register leat/giftcard_recipient_email field: ' . $e->getMessage() );
			}
		}

		// Register recipient name field if not disabled.
		// Also gated on recipient_email — when the gift card has no recipient address,
		// there is no third party to address by name.
		$disable_recipient_name = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' );

		if ( 'on' !== $disable_recipient_name && $ask_recipient_email ) {
			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                => 'leat/giftcard_recipient_name',
						'label'             => __( 'Gift Card Recipient Name', 'leat-crm' ),
						'location'          => 'order',
						'type'              => 'text',
						'required'          => false,
						'validate_callback' => array( $this, 'validate_blocks_recipient_name' ),
						'hidden'            => array(
							'type'       => 'object',
							'properties' => array(
								'cart' => array(
									'properties' => array(
										'extensions' => array(
											'properties' => array(
												'leat' => array(
													'properties' => array(
														'has_giftcard' => array(
															'const' => false,
														),
													),
												),
											),
										),
									),
								),
							),
						),
					)
				);
			} catch ( \Exception $e ) {
				$this->logger->error( '[BLOCKS] Failed to register leat/giftcard_recipient_name field: ' . $e->getMessage() );
			}
		}

		// Register recipient message field if not disabled.
		$disable_recipient_message = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' );

		if ( 'on' !== $disable_recipient_message ) {
			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                => 'leat/giftcard_recipient_message',
						'label'             => __( 'Gift Card Message', 'leat-crm' ),
						'location'          => 'order',
						'type'              => 'text',
						'required'          => false,
						'validate_callback' => array( $this, 'validate_blocks_recipient_message' ),
						'hidden'            => array(
							'type'       => 'object',
							'properties' => array(
								'cart' => array(
									'properties' => array(
										'extensions' => array(
											'properties' => array(
												'leat' => array(
													'properties' => array(
														'has_giftcard' => array(
															'const' => false,
														),
													),
												),
											),
										),
									),
								),
							),
						),
					)
				);
			} catch ( \Exception $e ) {
				$this->logger->error( '[BLOCKS] Failed to register leat/giftcard_recipient_message field: ' . $e->getMessage() );
			}
		}

		if ( $ask_recipient_email ) {
			// Register optional scheduled send-date field.
			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                => 'leat/giftcard_send_date',
						'label'             => __( 'Schedule delivery', 'leat-crm' ),
						'location'          => 'order',
						'type'              => 'text',
						'required'          => false,
						'hidden'            => array(
							'type'       => 'object',
							'properties' => array(
								'cart' => array(
									'properties' => array(
										'extensions' => array(
											'properties' => array(
												'leat' => array(
													'properties' => array(
														'show_send_date_field' => array(
															'const' => false,
														),
													),
												),
											),
										),
									),
								),
							),
						),
						'validate_callback' => array( $this, 'validate_blocks_send_date' ),
					)
				);
			} catch ( \Exception $e ) {
				$this->logger->error( '[BLOCKS] Failed to register leat/giftcard_send_date field: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Get all gift card product IDs.
	 *
	 * @return array
	 */
	private function get_giftcard_product_ids(): array {
		global $wpdb;

		// Direct database query is necessary to efficiently retrieve all gift card products for Blocks checkout field visibility.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$product_ids = $wpdb->get_col(
			"SELECT DISTINCT post_id
			FROM {$wpdb->postmeta}
			WHERE meta_key = '_leat_giftcard_program_uuid'
			AND meta_value != ''"
		);

		return array_map( 'intval', $product_ids );
	}


	/**
	 * Validate blocks checkout recipient email.
	 *
	 * @param string $field_value The field value.
	 * @return true|\WP_Error
	 */
	public function validate_blocks_recipient_email( $field_value ) {
		// Only validate if the cart has gift cards delivered through these fields.
		if ( ! $this->cart_needs_order_recipient() ) {
			return true;
		}

		// Field is required when gift cards are present.
		if ( empty( $field_value ) ) {
			return new \WP_Error(
				'required_email',
				__( 'Please enter a recipient email address for the gift card.', 'leat-crm' )
			);
		}

		if ( ! is_email( $field_value ) ) {
			return new \WP_Error(
				'invalid_email',
				__( 'Please enter a valid recipient email address for the gift card.', 'leat-crm' )
			);
		}

		return true;
	}

	/**
	 * Validate the Blocks checkout recipient name field's length.
	 *
	 * @param mixed $field_value The submitted name.
	 * @return true|\WP_Error
	 */
	public function validate_blocks_recipient_name( $field_value ) {
		if ( ! $this->cart_needs_order_recipient() ) {
			return true;
		}
		$problems = self::recipient_length_problems( sanitize_text_field( (string) $field_value ), null );
		return isset( $problems['name'] ) ? new \WP_Error( 'leat_giftcard_recipient_name_too_long', $problems['name'] ) : true;
	}

	/**
	 * Validate the Blocks checkout message field's length.
	 *
	 * @param mixed $field_value The submitted message.
	 * @return true|\WP_Error
	 */
	public function validate_blocks_recipient_message( $field_value ) {
		if ( ! $this->cart_needs_order_recipient() ) {
			return true;
		}
		$problems = self::recipient_length_problems( null, sanitize_textarea_field( (string) $field_value ) );
		return isset( $problems['message'] ) ? new \WP_Error( 'leat_giftcard_message_too_long', $problems['message'] ) : true;
	}

	/**
	 * Validate the Blocks checkout scheduled send-date field.
	 *
	 * @param string $field_value The field value.
	 * @return true|\WP_Error
	 */
	public function validate_blocks_send_date( $field_value ) {
		if ( empty( $field_value ) ) {
			return true; // Optional.
		}

		if ( ! $this->cart_needs_order_recipient() ) {
			return true;
		}

		$now    = new \DateTimeImmutable( 'now', wp_timezone() );
		$result = ScheduledGiftcardCalculator::validate_checkout(
			GiftcardDeliveryDate::canonical( $this->settings, (string) $field_value, $now ),
			wp_timezone(),
			$this->get_tightest_cart_expiration_days(),
			max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) ),
			$now
		);

		if ( ! $result['valid'] ) {
			return new \WP_Error( 'leat_invalid_send_date', esc_html( $this->send_date_error_message( $result['code'], $result['params'] ) ) );
		}

		return true;
	}

	/**
	 * Add gift card product tab to WooCommerce product data tabs.
	 *
	 * @param  array $tabs The existing tabs.
	 * @return array The modified tabs.
	 */
	public function add_giftcard_product_tab( $tabs ): array {
		$tabs['leat_giftcard'] = array(
			'label'  => __( 'Leat gift card', 'leat-crm' ),
			'target' => 'leat_giftcard_product_data',
			'class'  => array(),
		);
		return $tabs;
	}

	/**
	 * Add gift card program settings to WooCommerce product data panels.
	 *
	 * @return void
	 */
	public function add_giftcard_program_settings(): void {
		global $post;

		// Verify user permissions.
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		wp_nonce_field( 'leat_giftcard_program_settings', 'leat_giftcard_program_nonce' );

		echo '<div id="' . esc_attr( 'leat_giftcard_product_data' ) . '" class="panel woocommerce_options_panel">';

		$programs = $this->leat_giftcard_repository->list_giftcard_programs();
		$stored   = (string) get_post_meta( $post->ID, '_leat_giftcard_program_uuid', true );

		// Its own group: WooCommerce hides a tab whose groups are all hidden, and the one
		// below is hidden for Leat gift card products, which still need their program.
		echo '<div class="options_group">';
		LeatChoiceField::render_unavailable_notice( $programs );
		woocommerce_wp_select(
			array(
				'id'          => '_leat_giftcard_program_uuid',
				'label'       => esc_html__( 'Giftcard Program', 'leat-crm' ),
				'description' => esc_html__( 'Select the giftcard program this product is connected to', 'leat-crm' ),
				'desc_tip'    => true,
				'options'     => LeatChoiceField::options( $programs, $stored, esc_html__( 'Select a program', 'leat-crm' ) ),
				'value'       => esc_attr( $stored ),
			)
		);
		echo '</div>';

		// Leat gift card products set a promotional value with their amounts instead.
		echo '<div class="options_group hide_if_leat_giftcard">';
		woocommerce_wp_checkbox(
			array(
				'id'          => '_leat_giftcard_use_regular_price',
				'label'       => esc_html__( 'Enable Sale Price', 'leat-crm' ),
				'description' => wp_kses_post(
					__( '<strong>How it works:</strong> Gift card value is based on what the customer pays. When you enable this option and set a sale price, the gift card will be worth the <em>regular price</em> instead of the sale price.', 'leat-crm' ) . '<br><br>' .
					'<strong>' . __( 'Example:', 'leat-crm' ) . '</strong> ' .
					__( '50€ regular price, 25€ sale price → Customer pays 25€, receives a 50€ gift card.', 'leat-crm' ) . '<br><br>' .
					'<strong>' . __( 'When to use:', 'leat-crm' ) . '</strong> ' . __( 'Only enable this if you want to run promotional sales where customers receive more value than they pay.', 'leat-crm' ) . '<br><br>' .
					'<span style="color: #d63638;">⚠️ <strong>' . __( 'Important:', 'leat-crm' ) . '</strong></span> ' .
					__( 'If you use accounting or tax software that syncs WooCommerce orders, be aware that the revenue (25€) won\'t match the gift card liability (50€). The difference must be tracked as a promotional expense. Verify your accounting integration can handle this correctly.', 'leat-crm' )
				),
				'desc_tip'    => false,
				'value'       => get_post_meta( $post->ID, '_leat_giftcard_use_regular_price', true ),
			)
		);
		echo '</div>';

		// Add JavaScript to control sale price field visibility based on checkbox state.
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			var $checkbox = $('#_leat_giftcard_use_regular_price');

			// Function to toggle sale price visibility for both simple and variable products.
			function toggleSalePriceVisibility() {
				var programUuid = $('#_leat_giftcard_program_uuid').val();

				// Only control visibility if this is a gift card product.
				if (programUuid && programUuid !== '') {
					if ($checkbox.is(':checked')) {
						// Simple product sale price fields.
						$('._sale_price_field').show();
						$('.sale_price_dates_fields').show();

						// Variable product sale price fields.
						$('[id^="variable_sale_price"]').closest('.form-row').show();
					} else {
						// Simple product sale price fields.
						$('._sale_price_field').hide();
						$('.sale_price_dates_fields').hide();

						// Variable product sale price fields.
						$('[id^="variable_sale_price"]').closest('.form-row').hide();
					}
				}
			}

			// Initial state.
			toggleSalePriceVisibility();

			// Watch for checkbox changes.
			$checkbox.on('change', toggleSalePriceVisibility);

			// Watch for program selection changes.
			$('#_leat_giftcard_program_uuid').on('change', toggleSalePriceVisibility);

			// Watch for variation changes (when variations are loaded or added)
			$('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', function() {
				toggleSalePriceVisibility();
			});
		});
		</script>
		<?php

		echo '</div>';
	}

	/**
	 * Save gift card program settings from WooCommerce product meta.
	 *
	 * @param  int $post_id The post ID.
	 * @return void
	 */
	public function save_giftcard_program_settings( $post_id ): void {
		if ( ! isset( $_POST['leat_giftcard_program_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leat_giftcard_program_nonce'] ) ), 'leat_giftcard_program_settings' )
		) {
			return;
		}

		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$program_uuid = isset( $_POST['_leat_giftcard_program_uuid'] )
			? sanitize_text_field( wp_unslash( $_POST['_leat_giftcard_program_uuid'] ) )
			: '';

		$this->wp_giftcard_repository->save_program_uuid_for_product( $post_id, $program_uuid );

		// Save the "use regular price" setting. A Leat gift card product derives it from its amounts.
		// The type being saved, not the stored one: this runs before WooCommerce saves a type change.
		$product_type = isset( $_POST['product-type'] ) ? sanitize_title( wp_unslash( $_POST['product-type'] ) ) : \WC_Product_Factory::get_product_type( $post_id );
		if ( WCProducts::GIFTCARD_TYPE !== $product_type ) {
			$use_regular_price = isset( $_POST['_leat_giftcard_use_regular_price'] ) ? 'yes' : 'no';
			update_post_meta( $post_id, '_leat_giftcard_use_regular_price', $use_regular_price );
		}

		// Force a refetch on next cart visit so program-limit validation sees the latest config.
		delete_transient( 'leat_giftcard_program_limits_map' );
	}

	/**
	 * Add gift card recipient field to WooCommerce checkout.
	 *
	 * @param  object $checkout The checkout object.
	 * @return void
	 */
	public function add_giftcard_recipient_field( $checkout ): void {
		$has_giftcard   = false;
		$giftcard_count = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id = $cart_item['product_id'];
			if ( ! isset( $cart_item[ GiftcardPersonalization::CART_KEY ] ) && $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) ) {
				$has_giftcard    = true;
				$giftcard_count += $cart_item['quantity'];
			}
		}

		// Without the recipient's email the gift card goes to the buyer: no recipient email, name or send
		// date, but the personal message is still asked when its own switch is on, as on the product page (#303).
		$ask_recipient_email = 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );
		$ask_message         = 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' );
		if ( ! $ask_recipient_email && ! $ask_message ) {
			return;
		}

		if ( $has_giftcard ) {
			$nonce = wp_create_nonce( 'leat_giftcard_recipient' );
			$this->logger->info( "Generated gift card recipient nonce: {$nonce}" );

			wp_nonce_field( 'leat_giftcard_recipient', 'leat_giftcard_recipient_nonce' );

			if ( $ask_recipient_email ) {
				woocommerce_form_field(
					'giftcard_recipient_email',
					array(
						'type'        => 'email',
						'class'       => array( 'form-row-wide' ),
						'label'       => __( 'Gift Card Recipient Email', 'leat-crm' ),
						'placeholder' => __( 'Enter recipient email address', 'leat-crm' ),
						'required'    => true,
					),
					esc_attr( $checkout->get_value( 'giftcard_recipient_email' ) )
				);

				// Recipient name field (optional, controlled by giftcard_disable_recipient_name).
				$disable_recipient_name = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' );
				if ( 'on' !== $disable_recipient_name ) {
					woocommerce_form_field(
						'giftcard_recipient_name',
						array(
							'type'        => 'text',
							'class'       => array( 'form-row-wide' ),
							'label'       => __( 'Gift Card Recipient Name', 'leat-crm' ),
							'placeholder' => __( 'Enter recipient name', 'leat-crm' ),
							'required'    => false,
						),
						esc_attr( $checkout->get_value( 'giftcard_recipient_name' ) )
					);
				}
			}

			// Add recipient message field if not disabled.
			if ( $ask_message ) {
				woocommerce_form_field(
					'giftcard_recipient_message',
					array(
						'type'        => 'textarea',
						'class'       => array( 'form-row-wide' ),
						'label'       => __( 'Gift Card Message', 'leat-crm' ),
						'placeholder' => __( 'Add a personal message', 'leat-crm' ),
						'required'    => false,
					),
					esc_attr( $checkout->get_value( 'giftcard_recipient_message' ) )
				);
			}

			if ( $ask_recipient_email ) {
				// Scheduled send date (optional). Hidden when the program lifetime is too short.
				if ( $this->is_scheduling_available_for_cart() ) {
					woocommerce_form_field(
						'giftcard_send_date',
						array(
							'type'        => 'text',
							'class'       => array( 'form-row-wide', 'leat-giftcard-send-date' ),
							'label'       => __( 'Schedule delivery', 'leat-crm' ),
							'placeholder' => null !== GiftcardDeliveryDate::send_time( $this->settings )
								? __( 'YYYY-MM-DD (leave blank to send right away)', 'leat-crm' )
								: __( 'YYYY-MM-DD HH:MM (leave blank to send right away)', 'leat-crm' ),
							'required'    => false,
						),
						esc_attr( $checkout->get_value( 'giftcard_send_date' ) )
					);
				}

				if ( $giftcard_count > 1 ) {
					printf(
						'<p class="giftcard-notice"><em>%s</em></p>',
						sprintf(
							/* translators: %d: number of gift cards */
							esc_html__( 'Important: You are purchasing %d gift cards. All gift cards will be sent to the same recipient email address entered above. If you want to send gift cards to different recipients, please place separate orders.', 'leat-crm' ),
							esc_html( $giftcard_count )
						)
					);
				}
			}
		}
	}

	/**
	 * Save gift card recipient email from WooCommerce checkout.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function save_giftcard_recipient_email( $order_id ): void {
		$email   = null;
		$message = null;
		$name    = null;

		// Try to get data from Blocks checkout additional fields first.
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$blocks_email   = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL, true );
			$blocks_message = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE, true );
			$blocks_name    = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME, true );

			if ( ! empty( $blocks_email ) ) {
				$email = sanitize_email( $blocks_email );
			}

			if ( ! empty( $blocks_message ) ) {
				$message = sanitize_textarea_field( $blocks_message );
			}

			if ( ! empty( $blocks_name ) ) {
				$name = sanitize_text_field( $blocks_name );
			}
		}

		// Fallback to classic checkout if Blocks data not found. Only when a cart line uses these
		// fields: a field left on the page after every line got its own recipient is ignored.
		if ( empty( $email ) && ( ! function_exists( 'WC' ) || ! WC()->cart || $this->cart_needs_order_recipient() ) ) {
			$nonce_valid = true;
			if ( isset( $_POST['leat_giftcard_recipient_nonce'] ) ) {
				$nonce_valid = wp_verify_nonce(
					sanitize_text_field( wp_unslash( $_POST['leat_giftcard_recipient_nonce'] ) ),
					'leat_giftcard_recipient'
				);

				if ( ! $nonce_valid ) {
					$this->logger->warning( 'Nonce verification failed for gift card recipient email' );
				}
			}

			if ( ! empty( $_POST['giftcard_recipient_email'] ) ) {
				$email = sanitize_email( wp_unslash( $_POST['giftcard_recipient_email'] ) );
			}

			// Save recipient message if provided.
			$disable_recipient_message = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' );
			if ( 'on' !== $disable_recipient_message && empty( $message ) && isset( $_POST['giftcard_recipient_message'] ) ) {
				$message = sanitize_textarea_field( wp_unslash( $_POST['giftcard_recipient_message'] ) );
			}

			// Recipient name (classic checkout). Gated on both name- and email-disable:
			// the classic render exits early when email is disabled, so we honour the same
			// coupling on save in case the POST is hand-crafted.
			$disable_recipient_name  = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' );
			$disable_recipient_email = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );
			if ( 'on' !== $disable_recipient_name && 'on' !== $disable_recipient_email && empty( $name ) && isset( $_POST['giftcard_recipient_name'] ) ) {
				$name = sanitize_text_field( wp_unslash( $_POST['giftcard_recipient_name'] ) );
			}
		}

		// Save the email if we found one.
		if ( ! empty( $email ) ) {
			$this->wp_giftcard_repository->save_recipient_email_for_order( $order_id, $email );
		}

		// Save the message if we found one.
		if ( ! empty( $message ) ) {
			$this->wp_giftcard_repository->save_recipient_message_for_order( $order_id, $message );
		}

		// Save the name if we found one.
		if ( ! empty( $name ) ) {
			$this->wp_giftcard_repository->save_recipient_name_for_order( $order_id, $name );
		}

		// Scheduled send date — blocks first, then classic POST.
		$send_date = '';
		if ( $order ) {
			$blocks_send_date = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_SEND_DATE, true );
			if ( ! empty( $blocks_send_date ) ) {
				$send_date = sanitize_text_field( $blocks_send_date );
			}
		}
		if ( '' === $send_date && ! empty( $_POST['giftcard_send_date'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WC checkout.
			$send_date = sanitize_text_field( wp_unslash( $_POST['giftcard_send_date'] ) );
		}

		$submitted = '' !== $send_date;
		$send_date = GiftcardDeliveryDate::canonical( $this->settings, $send_date, new \DateTimeImmutable( 'now', wp_timezone() ) );

		if ( '' !== $send_date ) {
			$parsed = ScheduledGiftcardCalculator::parse( $send_date, wp_timezone() );
			if ( null !== $parsed ) {
				$this->wp_giftcard_repository->save_send_date_for_order(
					$order_id,
					$parsed->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ),
					wp_timezone()->getName()
				);
			}
		} elseif ( $submitted && $order ) {
			// A date that resolves to "right after purchase": a resumed order must not keep an earlier attempt's date.
			$order->delete_meta_data( WCOrders::GIFT_CARD_SEND_DATE );
			$order->delete_meta_data( WCOrders::GIFT_CARD_SEND_TZ );
			$order->save_meta_data();
		}
	}

	/**
	 * Mirror the Blocks additional checkout fields into the plugin's own order meta.
	 *
	 * Runs on `woocommerce_store_api_checkout_update_order_from_request`, which fires
	 * once the request's additional fields have been written to `$order` and just before
	 * WooCommerce persists it. Writes go onto that same in-memory instance and ride the
	 * save WooCommerce performs right after the action, so our keys and WooCommerce's
	 * `_wc_other/leat/*` copies land in one write and can never diverge again.
	 *
	 * @param  \WC_Order             $order   The order object.
	 * @param  \WP_REST_Request|null $request The Store API request (unused; the fields are already on the order).
	 * @return void
	 */
	public function save_giftcard_recipient_email_blocks( $order, $request = null ): void {
		unset( $request );

		if (
			! is_object( $order )
			|| ( class_exists( 'WC_Order' ) && ! $order instanceof \WC_Order )
			|| ! is_callable( array( $order, 'get_meta' ) )
			|| ! is_callable( array( $order, 'update_meta_data' ) )
			|| ! is_callable( array( $order, 'delete_meta_data' ) )
		) {
			return;
		}

		// Once every gift card line has its own recipient, the checkout hides these fields,
		// but WooCommerce still submits and stores their stale values. Drop them, and our
		// copies, so neither the order nor the repository's Blocks fallback shows a recipient
		// the cards don't go to. Mirrors the classic checkout guard in save_giftcard_recipient_email().
		if ( function_exists( 'WC' ) && WC()->cart && ! $this->cart_needs_order_recipient() ) {
			foreach ( array(
				WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL,
				WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE,
				WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME,
				WCOrders::BLOCKS_GIFT_CARD_SEND_DATE,
				WCOrders::GIFT_CARD_RECIPIENT_EMAIL,
				WCOrders::GIFT_CARD_RECIPIENT_MESSAGE,
				WCOrders::GIFT_CARD_RECIPIENT_NAME,
				WCOrders::GIFT_CARD_SEND_DATE,
				WCOrders::GIFT_CARD_SEND_TZ,
			) as $key ) {
				$order->delete_meta_data( $key );
			}
			return;
		}

		// WooCommerce stores additional checkout fields with location "order" as "_wc_other/{namespace}/{field-name}".
		$email   = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL, true );
		$message = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE, true );
		$name    = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME, true );

		if ( ! empty( $email ) ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, sanitize_email( $email ) );
		}

		$disable_recipient_message = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' );
		if ( 'on' !== $disable_recipient_message && ! empty( $message ) ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, sanitize_textarea_field( $message ) );
		}

		// Gated on both name- and email-disable: when the gift card goes back to the buyer,
		// there is no third party to address by name.
		$disable_recipient_name  = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' );
		$disable_recipient_email = $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );
		if ( 'on' !== $disable_recipient_name && 'on' !== $disable_recipient_email && ! empty( $name ) ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_RECIPIENT_NAME, sanitize_text_field( $name ) );
		}

		$send_date = $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_SEND_DATE, true );
		if ( ! empty( $send_date ) ) {
			$submitted = sanitize_text_field( $send_date );
			$canonical = GiftcardDeliveryDate::canonical( $this->settings, $submitted, new \DateTimeImmutable( 'now', wp_timezone() ) );

			if ( '' === $canonical ) {
				// Sends right after purchase. WooCommerce's copy is read as a schedule by the
				// repository's fallback and the overview, so a bare date can't stay behind, nor
				// an earlier attempt's date on a resumed order.
				$order->delete_meta_data( WCOrders::BLOCKS_GIFT_CARD_SEND_DATE );
				$order->delete_meta_data( WCOrders::GIFT_CARD_SEND_DATE );
				$order->delete_meta_data( WCOrders::GIFT_CARD_SEND_TZ );
				return;
			}

			$parsed = ScheduledGiftcardCalculator::parse( $canonical, wp_timezone() );
			if ( null !== $parsed ) {
				$order->update_meta_data( WCOrders::GIFT_CARD_SEND_DATE, $parsed->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) );
				$order->update_meta_data( WCOrders::GIFT_CARD_SEND_TZ, wp_timezone()->getName() );

				// Storage stays canonical: WooCommerce's own copy gets the time the card is sent at.
				if ( $canonical !== $submitted ) {
					$order->update_meta_data( WCOrders::BLOCKS_GIFT_CARD_SEND_DATE, $canonical );
				}
			}
		}
	}

	/**
	 * Whether the cart holds a gift card delivered through the checkout recipient fields.
	 *
	 * Lines personalized on the product page carry their own recipient and send
	 * date, so a cart of only those needs no checkout recipient fields.
	 *
	 * @return bool
	 */
	public function cart_needs_order_recipient(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( ! isset( $cart_item[ GiftcardPersonalization::CART_KEY ] ) && $this->wp_giftcard_repository->get_program_uuid_for_product( $cart_item['product_id'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether scheduled sending should be offered for the current cart.
	 *
	 * False when the tightest gift-card program lifetime is not longer than the
	 * configured minimum-remaining-days floor.
	 *
	 * @return bool
	 */
	public function is_scheduling_available_for_cart(): bool {
		$expiration_days = $this->get_tightest_cart_expiration_days();
		$min_remaining   = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
		return ScheduledGiftcardCalculator::is_scheduling_available( $expiration_days, $min_remaining );
	}

	/**
	 * Tightest program expiration_days across all gift-card products in the cart.
	 *
	 * @return int 0 when none have an expiry (or cart unavailable).
	 */
	private function get_tightest_cart_expiration_days(): int {
		$tightest = 0;
		if ( ! WC()->cart ) {
			return 0;
		}
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$program_uuid = $this->wp_giftcard_repository->get_program_uuid_for_product( $cart_item['product_id'] );
			if ( ! $program_uuid ) {
				continue;
			}
			$days = $this->leat_giftcard_repository->get_expiration_days_for_program( $program_uuid );
			if ( $days > 0 && ( 0 === $tightest || $days < $tightest ) ) {
				$tightest = $days;
			}
		}
		return $tightest;
	}

	/**
	 * Format gift card meta display in WooCommerce orders.
	 *
	 * @param  string $display_value The display value.
	 * @param  object $meta          The meta object.
	 * @param  object $item          The item object (unused but required by filter signature).
	 * @return string The formatted display value.
	 */
	public function format_giftcard_meta_display( $display_value, $meta, $item ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( '_leat_giftcard_uuid' === $meta->key ) {
			$display_value = sprintf(
				'<a href="%s" target="_blank">%s</a>',
				esc_url( AdminPageUrl::get( 'giftcard-overview' ) ),
				esc_html( $meta->value )
			);
		}

		return $display_value;
	}

	/**
	 * Add refund field script to WooCommerce order edit screen.
	 *
	 * @param  int $order_id The order ID.
	 * @return void
	 */
	public function add_refund_field_script( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		if ( $this->order_has_giftcard_items( $order ) ) {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					$('.refund-actions').before('<div class="leat-giftcard-refund-notice"><p><strong><?php esc_html_e( 'Note:', 'leat-crm' ); ?></strong> <?php esc_html_e( 'This order contains gift cards. Refunding will withdraw the gift card balance if possible.', 'leat-crm' ); ?></p></div>');
				});
			</script>
			<?php
		}
	}
}
