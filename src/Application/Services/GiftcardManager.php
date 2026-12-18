<?php
/**
 * Giftcard Manager Service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Utils\TranslatedText;
use Leat\Logger;
use Leat\Settings;
use Leat\Traits\RunsOnInit;
use WP_Error;

/**
 * Class GiftcardManager
 *
 * Smart Discount approach for gift cards using WooCommerce fee system.
 * Replaces the existing coupon-based implementation with a fee-based solution.
 *
 * @package Leat\Domain\Services
 */
class GiftcardManager {

	use RunsOnInit;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Gift card repository instance.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private $giftcard_repository;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Gift Card tender hold service.
	 *
	 * @var GiftcardTenderHold
	 */
	private $tender_hold;

	/**
	 * Session key holding the applied gift cards.
	 */
	public const SESSION_CARDS = 'leat_gift_cards';

	/**
	 * Session key holding the original (pre-gift-card) cart total.
	 */
	public const SESSION_ORIGINAL_TOTAL = 'leat_original_cart_total';

	/**
	 * Session key pointing at the Order whose tender hold this session's cards fund.
	 */
	public const SESSION_HOLD_ORDER_ID = 'leat_gift_cards_hold_order_id';

	/**
	 * Action Scheduler hook retrying a gift card release Leat could not confirm.
	 */
	public const RETRY_RELEASE_HOOK = 'leat_giftcard_release_hold_retry';

	/**
	 * Action Scheduler group for the release retries.
	 */
	public const RETRY_RELEASE_GROUP = 'leat-giftcards';

	/**
	 * How often a failed release is retried before it is left to the order note.
	 */
	public const RETRY_RELEASE_MAX_ATTEMPTS = 5;

	/**
	 * Option that shows the merchant a notice after a gift card checkout was refused because
	 * another plugin changed the order total (#309): the refused order and when. Deleted when
	 * the notice is dismissed, and set again by the next refusal.
	 */
	public const REFUSAL_NOTICE_OPTION = 'leat_giftcard_refusal_notice';

	/**
	 * The total an order from before #309 had, in cents, before a recalculation took its cards off
	 * again at a different total (#313): the total the order-pay page may have shown. The next
	 * order-pay submit stops once when the total is no longer that, so the customer sees it first.
	 */
	private const META_TOTAL_BEFORE_REAPPLY = '_leat_gift_cards_total_before_reapply';

	/**
	 * Runtime flag to track orders that have had gift cards applied in this request.
	 * Prevents double-subtraction during checkout when multiple hooks fire.
	 * CRITICAL: Must be static to work across multiple instances of this class.
	 *
	 * @var array Order IDs that have been processed.
	 */
	private static $processed_order_ids = array();

	/**
	 * The total each classic checkout Order without a record was last rebuilt to from its lines
	 * in this request, in cents, keyed by order ID (0 for the order being created). Read and
	 * removed when the cards are applied (#309).
	 *
	 * @var array<int, int>
	 */
	private static $rebuilt_totals = array();

	/**
	 * Orders being recalculated after their unrecorded cards were dropped on order-pay (#312):
	 * the recalculation must not take any card off. Keyed by order ID.
	 *
	 * @var array<int, bool>
	 */
	private static $recalculating_without_cards = array();

	/**
	 * Orders already routed to on-hold because a gift card could not be charged.
	 * Keyed by order ID; guards the status change against re-entering its own hook.
	 *
	 * @var array<int, bool>
	 */
	private static $short_paid_order_ids = array();

	/**
	 * Carts whose total this instance already reduced by the gift cards since
	 * WooCommerce last calculated them, keyed by object hash.
	 *
	 * A repeated after-calculate pass must not take the reduced total as its base.
	 *
	 * @var array<string, bool>
	 */
	private $reduced_carts = array();

	/**
	 * Constructor.
	 *
	 * @param Logger                          $logger Logger instance.
	 * @param LeatGiftcardRepositoryInterface $giftcard_repository Gift card repository instance.
	 * @param Settings                        $settings Settings instance.
	 * @param GiftcardTenderHold              $tender_hold Gift Card tender hold service.
	 */
	public function __construct(
		Logger $logger,
		LeatGiftcardRepositoryInterface $giftcard_repository,
		Settings $settings,
		GiftcardTenderHold $tender_hold
	) {
		$this->logger              = $logger;
		$this->giftcard_repository = $giftcard_repository;
		$this->settings            = $settings;
		$this->tender_hold         = $tender_hold;
	}

	/**
	 * Initialize the gift card manager.
	 *
	 * @return void
	 */
	public function init(): void {
		// Registered before the acceptance check: an order placed while gift cards were still
		// accepted may still owe its customer a release, and turning acceptance off afterwards
		// must not strand that value on the card.
		add_action( self::RETRY_RELEASE_HOOK, array( $this, 'retry_release_hold' ), 10, 3 );

		// The acceptance setting must not be read at plugins_loaded.
		$this->run_on_init( array( $this, 'register_acceptance_hooks' ) );
	}

	/**
	 * Register the checkout, order and admin hooks for accepting gift cards, unless
	 * accepting them is switched off.
	 *
	 * @return void
	 */
	public function register_acceptance_hooks(): void {
		// Check if gift cards are allowed to be accepted.
		$allow_acceptance = $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' );

		if ( 'off' === $allow_acceptance ) {
			return;
		}

		add_action( 'woocommerce_before_calculate_totals', array( $this, 'forget_cart_reduction' ), 10 );
		add_action( 'woocommerce_after_calculate_totals', array( $this, 'calculate_gift_card_on_totals' ), 999 );
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'initialize_original_cart_total' ), 10 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'store_gift_card_info_in_order' ) );
		add_action( 'woocommerce_order_after_calculate_totals', array( $this, 'calculate_order_totals' ), 10, 2 );

		// Register Store API update callback for Blocks checkout.
		// Use priority 10 to ensure it runs after WooCommerce Blocks is loaded.
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_update_callback' ), 10 );

		// Also try to register immediately if blocks are already loaded.
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_store_api_update_callback();
		}

		// Hold the gift card value as soon as the checkout has an order, before payment, so it
		// cannot be spent twice while the customer is at the payment provider. The classic
		// checkout and the Store API (Blocks) fire different actions for that moment.
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'process_gift_cards_immediately' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'ensure_gift_card_hold_for_store_api' ), 10, 1 );

		// The classic checkout records the cards before the order has an ID (#309): stamp it first,
		// before other plugins recalculate the saved order on the same hook.
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'stamp_subtraction_record' ), PHP_INT_MIN, 1 );

		// Last on those hooks, right before payment: a total changed after the card was debited
		// would have the gateway charge a total that no longer takes the card off (#309).
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'recheck_gift_card_subtraction_for_checkout' ), PHP_INT_MAX, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'recheck_gift_card_subtraction_for_store_api' ), PHP_INT_MAX, 1 );

		// Re-place a released hold when the order is paid after all (order-pay page, gateway
		// callbacks, manual status changes), and release it when the order is never paid.
		add_action( 'woocommerce_before_pay_action', array( $this, 'ensure_gift_card_hold_before_pay' ), 10, 1 );
		// Order-pay page: say that cards never taken off the order's total won't be used; they are
		// dropped when the customer pays, so the full total is paid (#312).
		add_action( 'before_woocommerce_pay_form', array( $this, 'show_unapplied_cards_on_pay_page' ), 10, 1 );
		add_action( 'woocommerce_pre_payment_complete', array( $this, 'ensure_gift_card_hold_before_payment_complete' ), 10, 1 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'handle_order_status_changed' ), 10, 4 );

		// UI: Add gift card field to checkout.
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'render_gift_card_form' ) );

		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'render_applied_gift_cards' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'render_applied_gift_cards' ) );
		add_filter( 'woocommerce_get_order_item_totals', array( $this, 'display_gift_cards_in_order_totals' ), 10, 2 );

		// Refunds: Handle reversals.
		add_action( 'woocommerce_order_refunded', array( $this, 'handle_refund' ), 10, 2 );
		add_action( 'wp_ajax_woocommerce_refund_line_items', array( $this, 'handle_ajax_refund' ), 1 );

		// Admin display hooks.
		add_action( 'woocommerce_admin_order_totals_after_tax', array( $this, 'display_total_in_admin_order_totals' ) );
		add_action( 'woocommerce_admin_order_totals_after_total', array( $this, 'display_gift_cards_in_refund_overview' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_gift_cards_meta_box' ), 10, 2 );

		// Order list columns - Legacy post-based orders.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_gift_card_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'display_gift_card_column' ), 10, 2 );

		// Order list columns - HPOS (High-Performance Order Storage).
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_gift_card_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'display_gift_card_column' ), 10, 2 );

		// Session cleanup. The applied cards deliberately survive order creation: they fund the
		// order's tender hold, and a repeated submit must find the same cart (and cart hash) so
		// WooCommerce resumes the existing order instead of creating a full-price one.
		add_action( 'woocommerce_cart_emptied', array( $this, 'destroy_cart_session' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'revalidate_gift_card_balances' ) );
		add_action( 'woocommerce_checkout_validate_order_before_payment', array( $this, 'validate_gift_cards_before_store_api_payment' ), 10, 2 );

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// AJAX handlers for traditional checkout.
		add_action( 'wp_ajax_leat_add_gift_card_to_session', array( $this, 'ajax_add_gift_card_to_session' ) );
		add_action( 'wp_ajax_nopriv_leat_add_gift_card_to_session', array( $this, 'ajax_add_gift_card_to_session' ) );
		add_action( 'wp_ajax_leat_remove_gift_card_from_session', array( $this, 'ajax_remove_gift_card_from_session' ) );
		add_action( 'wp_ajax_nopriv_leat_remove_gift_card_from_session', array( $this, 'ajax_remove_gift_card_from_session' ) );

		// AJAX handler for getting applied gift cards (for display refresh).
		add_action( 'wp_ajax_leat_get_applied_gift_cards', array( $this, 'ajax_get_applied_gift_cards' ) );
		add_action( 'wp_ajax_nopriv_leat_get_applied_gift_cards', array( $this, 'ajax_get_applied_gift_cards' ) );
	}

	/**
	 * Initialize original cart total when cart is loaded from session.
	 *
	 * @param \WC_Cart $cart The cart object.
	 * @return void
	 */
	public function initialize_original_cart_total( $cart ): void {
		// This ensures we capture the original total before any gift cards are processed.
		if ( WC()->session && WC()->session->get( 'leat_original_cart_total' ) === null ) {
			// The restored cart total may already have gift cards subtracted; its parts never do.
			$total = $this->cart_total_before_gift_cards_from_parts( $cart );

			if ( $total > 0 ) {
				WC()->session->set( 'leat_original_cart_total', $total );
			}
		}
	}

	/**
	 * What the cart costs before gift cards, summed from WooCommerce's calculated parts.
	 *
	 * Uses the discounted item totals and taxes, so coupons stay applied. Only a fallback
	 * for when WooCommerce's own total is unavailable or may already be reduced.
	 *
	 * @param \WC_Cart $cart The cart object.
	 * @return float
	 */
	private function cart_total_before_gift_cards_from_parts( $cart ): float {
		$total = (float) $cart->get_cart_contents_total()
			+ (float) $cart->get_cart_contents_tax()
			+ (float) $cart->get_shipping_total()
			+ (float) $cart->get_shipping_tax()
			+ (float) $cart->get_fee_total()
			+ (float) $cart->get_fee_tax();

		return round( $total, wc_get_price_decimals() );
	}

	/**
	 * Forget that a cart's total was reduced, because WooCommerce is calculating it afresh.
	 *
	 * @param \WC_Cart $cart The cart object.
	 * @return void
	 */
	public function forget_cart_reduction( $cart ): void {
		if ( is_object( $cart ) ) {
			unset( $this->reduced_carts[ spl_object_hash( $cart ) ] );
		}
	}

	/**
	 * Calculate gift card amounts on cart totals (NEW: Direct total modification).
	 *
	 * @param \WC_Cart $cart The cart object.
	 * @return void
	 */
	public function calculate_gift_card_on_totals( $cart ): void {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		$cards    = WC()->session->get( 'leat_gift_cards', array() );
		$cart_key = spl_object_hash( $cart );

		// WooCommerce has just calculated this total, with coupons, shipping, fees and taxes,
		// so gift cards pay what is left after coupons. A repeated pass without a new
		// calculation would see the reduced total, so it keeps the stored base instead.
		$stored_total = WC()->session->get( 'leat_original_cart_total' );
		if ( isset( $this->reduced_carts[ $cart_key ] ) && null !== $stored_total ) {
			$original_total = (float) $stored_total;
		} else {
			$original_total = (float) $cart->get_total( 'edit' );
		}

		// Always store the original total for use in other methods.
		WC()->session->set( 'leat_original_cart_total', $original_total );

		if ( empty( $cards ) ) {
			return;
		}

		// Update amount used per gift card based on order total.
		$this->update_amount_used_per_gift_card_for_order_total( $original_total );

		// Re-fetch updated gift cards.
		$cards = WC()->session->get( 'leat_gift_cards', array() );

		// Calculate total gift card discount.
		$total_discount = 0;
		foreach ( $cards as $card ) {
			$total_discount += ( $card['amount_used'] ?? $card['amount'] );
		}

		// Set new cart total.
		$new_total = max( $original_total - ( $total_discount / 100 ), 0 );
		$cart->set_total( $new_total );

		$this->reduced_carts[ $cart_key ] = true;
	}

	/**
	 * Update amount used per gift card based on order total (NEW).
	 *
	 * @param float $order_total The order total.
	 * @return void
	 */
	public function update_amount_used_per_gift_card_for_order_total( $order_total ): void {
		$cards = WC()->session->get( 'leat_gift_cards', array() );
		// Whole cents: 145.74 * 100 is a hair under 14574 in floating point.
		$order_total_to_cover = (int) round( (float) $order_total * 100 );

		foreach ( $cards as &$card ) {
			// If total is covered, no more balance from this card will be applied.
			if ( $order_total_to_cover <= 0 ) {
				$card['amount_used'] = 0;
				continue;
			}

			// Calculate how much of the gift card balance can be applied.
			$balance               = $card['balance'] ?? $card['amount'];
			$apply_amount          = min( $balance, $order_total_to_cover );
			$order_total_to_cover -= $apply_amount;

			$card['amount_used'] = $apply_amount;
		}

		WC()->session->set( 'leat_gift_cards', $cards );
	}

	/**
	 * Render applied gift cards in cart/checkout totals (NEW).
	 * Shows gift cards as NEGATIVE amounts for customers.
	 *
	 * @return void
	 */
	public function render_applied_gift_cards(): void {
		// Retrieve applied gift cards from session.
		$applied_gift_cards = WC()->session->get( 'leat_gift_cards', array() );

		if ( empty( $applied_gift_cards ) ) {
			return;
		}

		// Get original total from session.
		$cart_total_before_gift_cards = WC()->session->get( 'leat_original_cart_total' );

		if ( null === $cart_total_before_gift_cards ) {
			// Fallback to current cart total if not set.
			$cart_total_before_gift_cards = WC()->cart->get_total( 'edit' );
		}

		// Update calculations for proper display.
		$this->update_amount_used_per_gift_card_for_order_total( (float) $cart_total_before_gift_cards );

		// Re-fetch updated gift cards.
		$applied_gift_cards = WC()->session->get( 'leat_gift_cards', array() );

		// Display each gift card as a line item with NEGATIVE value.
		foreach ( $applied_gift_cards as $gift_card ) {
			$amount_used = ( $gift_card['amount_used'] ?? $gift_card['amount'] ) / 100;
			if ( $amount_used > 0 ) {
				?>
				<tr class="gift-card-total">
					<th><?php echo esc_html( __( 'Gift Card', 'leat-crm' ) . ' (' . $this->mask_gift_card_code( $gift_card['code'] ) . ')' ); ?></th>
					<td data-title="<?php echo esc_attr( __( 'Gift Card', 'leat-crm' ) ); ?>">
						<?php echo wp_kses_post( wc_price( -$amount_used ) ); // NEGATIVE VALUE for customer display. ?>
					</td>
				</tr>
				<?php
			}
		}
	}

	/**
	 * Display gift cards in order totals (emails, thank you page) - NEGATIVE amounts.
	 *
	 * @param array     $total_rows The existing total rows.
	 * @param \WC_Order $order The order object.
	 * @return array Modified total rows.
	 */
	public function display_gift_cards_in_order_totals( $total_rows, $order ) {
		if ( $this->is_order( $order ) && $this->has_unrecorded_cards_for_order_pay( $order ) ) {
			// Its cards will not be used (#312): no card rows, and the total the customer will pay.
			if ( isset( $total_rows['order_total']['value'] ) ) {
				$total_rows['order_total']['value'] = wc_price( $this->full_total_from_lines( $order ), array( 'currency' => $order->get_currency() ) );
			}
			return $total_rows;
		}
		if ( $this->is_order( $order ) && $order->has_status( array( 'pending', 'failed' ) ) && ! $order->get_date_paid() && isset( $total_rows['order_total']['value'] ) ) {
			// An order from before #309 is paid with its cards taken off its lines (#313), whatever its
			// total was rebuilt to: show the total the customer will pay.
			$legacy  = $this->legacy_subtraction_from_lines( $order );
			$current = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
			if ( null !== $legacy && $current !== $legacy['result'] ) {
				$total_rows['order_total']['value'] = wc_price( $legacy['result'] / 100, array( 'currency' => $order->get_currency() ) );
			}
		}
		if ( $this->is_order( $order ) && '' !== $order->get_meta( GiftcardTenderHold::META_DROPPED_ON_ORDER_PAY ) ) {
			// Cards dropped on order-pay were never part of this order's payment (#312).
			return $total_rows;
		}

		$gift_cards = $this->get_all_gift_cards_from_order( $order->get_id() );

		if ( empty( $gift_cards ) || ! is_array( $gift_cards ) ) {
			return $total_rows;
		}

		// Find position to insert gift cards (before order total).
		$new_total_rows  = array();
		$order_total_key = null;

		foreach ( $total_rows as $key => $row ) {
			if ( 'order_total' === $key ) {
				$order_total_key = $key;
				// Add gift cards before order total.
				foreach ( $gift_cards as $gift_card ) {
					// Ensure gift_card is an array and has required fields.
					if ( ! is_array( $gift_card ) ) {
						continue;
					}

					$amount    = ( $gift_card['amount_used'] ?? $gift_card['amount'] ?? 0 ) / 100;
					$card_uuid = $gift_card['card_uuid'] ?? uniqid();
					$card_code = $gift_card['card_code'] ?? 'UNKNOWN';

					$new_total_rows[ 'gift_card_' . $card_uuid ] = array(
						'label' => __( 'Gift Card', 'leat-crm' ) . ' (' . $this->mask_gift_card_code( $card_code ) . '):',
						'value' => wc_price( -$amount ), // NEGATIVE VALUE for customer display.
					);
				}
			}
			$new_total_rows[ $key ] = $row;
		}

		return $new_total_rows;
	}

	/**
	 * Store gift card info in order when order is created.
	 * The actual transaction will be created immediately to prevent reuse.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	public function store_gift_card_info_in_order( $order ): void {
		$cards = WC()->session->get( self::SESSION_CARDS, array() );

		if ( empty( $cards ) ) {
			$this->clear_stale_pending_cards( $order );
			return;
		}

		$wanted = array();
		foreach ( $cards as $card ) {
			$wanted[] = array(
				'card_uuid' => $card['uuid'],
				'card_code' => $card['code'],
				'amount'    => (int) ( $card['amount_used'] ?? $card['amount'] ),
				'balance'   => $card['balance'] ?? $card['amount'],
			);
		}

		$this->subtract_gift_cards( $order, $wanted );

		$this->logger->info(
			'Gift cards stored on order',
			array(
				'order_id'    => $order->get_id(),
				'cards'       => $wanted,
				'subtraction' => GiftcardTenderHold::subtraction_of( $order ),
				'order_total' => $order->get_total(),
			),
			true
		);

		// DO NOT clear session here - we need it for immediate processing.
		$order->save();
	}

	/**
	 * Take the cards off the Order's total and record exactly what was taken off (#309).
	 *
	 * The cards are later debited from this record, never from the session, so a card is never
	 * debited for more than the total shows taken off. Where the subtraction is taken from:
	 * - an Order whose total already shows its record: the same base, so nothing is taken off twice;
	 * - a classic checkout Order: WooCommerce copied the cart's total, from which the cards were
	 *   already taken, so the subtraction is recorded and the total left alone (or, when another
	 *   plugin rebuilt the Order from its lines, as below);
	 * - any other Order (the Store API builds it from its lines): its own total, so a cent of
	 *   rounding against the cart no longer skips the subtraction.
	 * When the total does not match what Leat can explain, nothing is recorded; the card is then
	 * not debited, and the checkout is refused before payment.
	 *
	 * @param \WC_Order $order  The order.
	 * @param array     $wanted The cards and the amounts the cart applied, in cents.
	 * @return void
	 */
	private function subtract_gift_cards( $order, array $wanted ): void {
		$this->adopt_legacy_subtraction( $order );

		$current = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
		$record  = GiftcardTenderHold::subtraction_of( $order );
		$rebuilt = self::$rebuilt_totals[ (int) $order->get_id() ] ?? null;
		unset( self::$rebuilt_totals[ (int) $order->get_id() ] );

		if ( null !== $record && $record['result'] === $current ) {
			// The total still shows the recorded subtraction: re-apply it to the same base.
			$base = $record['base'];
		} elseif ( 'checkout' === $this->created_via( $order ) ) {
			$cart_total = ( WC()->cart && is_callable( array( WC()->cart, 'get_total' ) ) ) ? GiftcardTenderHold::cents( WC()->cart->get_total( 'edit' ) ) : null;
			if ( $cart_total === $current ) {
				// WooCommerce copied the cart's total, from which the cards were already taken.
				GiftcardTenderHold::record_subtraction( $order, $current + array_sum( array_column( $wanted, 'amount' ) ), $wanted, $current, $this->amounts_by_card( $wanted ) );
				return;
			}
			if ( $rebuilt !== $current ) {
				// Something changed the copied total: the cards may or may not be in it.
				$this->keep_unrecorded_cards( $order, $wanted, $cart_total );
				return;
			}
			// Another plugin rebuilt the Order from its lines, which undid the cards.
			$base = $current;
		} elseif ( null !== $record ) {
			// The total changed without a rebuild (a rebuild re-applies the record): whether it
			// still shows the cards cannot be told, so they are not debited.
			$this->logger->error(
				'Order total changed after the gift cards were taken off; not debiting them',
				array(
					'order_id'    => $order->get_id(),
					'subtraction' => $record,
					'order_total' => $order->get_total(),
				),
				true
			);
			return;
		} else {
			// The Store API built the total from the Order's lines, before any card.
			$base = $current;
		}

		$by_card = $this->amounts_by_card( $wanted );
		$record  = GiftcardTenderHold::record_subtraction( $order, $base, $this->cover_rounding_gap( GiftcardTenderHold::allocate( $wanted, $base ), $base, $by_card ), null, $by_card );
		if ( $record['result'] !== $current ) {
			$order->set_total( (string) ( $record['result'] / 100 ) );
		}
	}

	/**
	 * Keep the cards on a classic Order without a record, so none is debited.
	 *
	 * The Order is marked with the cart total its total was copied from: that copy may already
	 * have had the cards taken off, so a later paid status puts it on hold instead of treating
	 * the cards as never taken off (see handle_unrecorded_after_payment()).
	 *
	 * @param \WC_Order $order      The order.
	 * @param array     $wanted     The cards.
	 * @param int|null  $cart_total The cart total the Order's total was copied from, in cents.
	 * @return void
	 */
	private function keep_unrecorded_cards( $order, array $wanted, ?int $cart_total ): void {
		$order->update_meta_data( GiftcardTenderHold::META_PENDING, $wanted );
		// Keeps the legacy recalculation from taking them off later without a record.
		$order->update_meta_data( GiftcardTenderHold::META_TOTAL_APPLIED, true );
		$order->delete_meta_data( GiftcardTenderHold::META_SUBTRACTION );
		// Without it the Order is not mistaken for one from before #309 (adopt_legacy_subtraction()).
		$order->delete_meta_data( GiftcardTenderHold::META_ORIGINAL_TOTAL );
		$order->update_meta_data(
			GiftcardTenderHold::META_UNRECORDED_COPY,
			array(
				'cart_total'  => $cart_total,
				'order_total' => GiftcardTenderHold::cents( $order->get_total( 'edit' ) ),
				'cards'       => array_sum( array_column( $wanted, 'amount' ) ),
			)
		);

		$this->logger->error(
			'Order total does not match the cart the gift cards were applied to; not taking them off',
			array(
				'order_id'    => $order->get_id(),
				'order_total' => $order->get_total( 'edit' ),
				'cart_total'  => null === $cart_total ? null : $cart_total / 100,
			),
			true
		);
	}

	/**
	 * How the Order was created ('checkout' for the classic checkout, 'store-api' for Blocks).
	 *
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	private function created_via( $order ): string {
		return is_callable( array( $order, 'get_created_via' ) ) ? (string) $order->get_created_via() : '';
	}

	/**
	 * Give an Order from before #309 (pending cards, the "applied" flag, the original total, no
	 * record) the record of its cards.
	 *
	 * What its total shows taken off (the original total minus it) is recorded. Before payment, when
	 * the total was rebuilt to the full amount (WooCommerce's Store API rebuilds a pending order it
	 * reuses as the session's draft when the order-pay page loads), the cards are taken off its own
	 * lines instead and the total is set to what that leaves, the total the order-pay page shows
	 * (#313). After payment the total is what was paid and is never changed.
	 *
	 * @param \WC_Order $order          The order.
	 * @param bool      $before_payment Whether the customer has not paid yet.
	 * @return void
	 */
	private function adopt_legacy_subtraction( $order, bool $before_payment = true ): void {
		if ( ! $this->is_legacy_order( $order ) ) {
			return;
		}

		$current = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
		if ( $before_payment ) {
			$legacy = $this->legacy_subtraction_from_lines( $order );
			if ( null === $legacy ) {
				return;
			}
			GiftcardTenderHold::record_subtraction( $order, $legacy['base'], $legacy['cards'], $legacy['result'] );
			if ( $legacy['result'] !== $current ) {
				$order->set_total( (string) ( $legacy['result'] / 100 ) );
			}
			return;
		}

		$original = GiftcardTenderHold::cents( $order->get_meta( GiftcardTenderHold::META_ORIGINAL_TOTAL ) );
		$cards    = GiftcardTenderHold::allocate( $this->tender_hold->get_pending_cards( $order ), max( 0, $original - $current ) );
		if ( ! empty( $cards ) ) {
			GiftcardTenderHold::record_subtraction( $order, $current + array_sum( array_column( $cards, 'amount' ) ), $cards, $current );
		}
	}

	/**
	 * Whether the Order is from before #309: pending cards, the "applied" flag and the original
	 * total, and no record at all (not even one copied from another order). Read-only.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function is_legacy_order( $order ): bool {
		return GiftcardTenderHold::is_legacy_order( $order, array( $this->tender_hold, 'get_pending_cards' ) );
	}

	/**
	 * The record a legacy Order gets before payment. Read-only.
	 *
	 * What its total shows taken off (the original total minus the total) when the total clearly
	 * shows the cards taken off: it is not the lines' total, and it is short of the original by the
	 * cards' amount (each within one minor unit). Otherwise (the total was rebuilt to the lines, even
	 * a cent off, or shows some other amount) the cards taken off its own lines.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{base: int, cards: array, result: int}|null Null when it is not legacy or nothing is taken off.
	 */
	private function legacy_subtraction_from_lines( $order ): ?array {
		if ( ! $this->is_legacy_order( $order ) ) {
			return null;
		}

		$pending  = $this->tender_hold->get_pending_cards( $order );
		$current  = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
		$original = GiftcardTenderHold::cents( $order->get_meta( GiftcardTenderHold::META_ORIGINAL_TOTAL ) );
		$base     = GiftcardTenderHold::cents( $this->full_total_from_lines( $order ) );
		$unit     = max( 1, $this->minor_unit_in_cents() );
		$shown    = $original - $current;

		// The total still shows the cards taken off (it is not the lines' total, and what it is short
		// of the original is the cards' amount): record what it shows. Anything else, a total rebuilt
		// to the lines (even a cent off) or one that shows some other amount, takes the cards off the
		// lines, so a card is never left nearly unused.
		if ( abs( $current - $base ) > $unit && $shown > 0 && abs( $shown - array_sum( array_column( $pending, 'amount' ) ) ) <= $unit ) {
			$cards = GiftcardTenderHold::allocate( $pending, $shown );
			return array(
				'base'   => $current + array_sum( array_column( $cards, 'amount' ) ),
				'cards'  => $cards,
				'result' => $current,
			);
		}

		$cards = GiftcardTenderHold::allocate( $pending, $base );
		if ( empty( $cards ) ) {
			return null;
		}

		return array(
			'base'   => $base,
			'cards'  => $cards,
			'result' => max( 0, $base - array_sum( array_column( $cards, 'amount' ) ) ),
		);
	}

	/**
	 * What WooCommerce would recalculate the order's total to from its lines, without changing it.
	 *
	 * The sum calculate_totals( false ) makes: item and fee totals, shipping, and the stored taxes.
	 *
	 * @param \WC_Order $order The order.
	 * @return float
	 */
	private function full_total_from_lines( $order ): float {
		$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
		$total    = 0.0;
		foreach ( $order->get_items() as $item ) {
			// Line items: WooCommerce types get_items() as the base item class.
			if ( is_callable( array( $item, 'get_total' ) ) ) {
				$total += (float) $item->get_total();
			}
		}
		foreach ( $order->get_fees() as $fee ) {
			$total += (float) $fee->get_total();
		}
		foreach ( $order->get_shipping_methods() as $shipping ) {
			$total += round( (float) $shipping->get_total(), $decimals );
		}
		$total += (float) $order->get_cart_tax() + (float) $order->get_shipping_tax();

		return round( $total, $decimals );
	}

	/**
	 * Render gift card form on checkout.
	 *
	 * @return void
	 */
	public function render_gift_card_form(): void {
		if ( ! is_checkout() ) {
			return;
		}

		// Check if gift cards are allowed to be accepted.
		$allow_acceptance = $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' );

		if ( 'off' === $allow_acceptance ) {
			return;
		}

		$applied_cards = WC()->session->get( 'leat_gift_cards', array() );
		?>
		<div id="leat-gift-cards" class="checkout-gift-cards">
			<h3><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_form_title' ) ) ); ?></h3>
			<div class="gift-card-input">
				<input type="text" id="gift-card-code" placeholder="<?php echo esc_attr( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_input_placeholder' ) ) ); ?>" />
				<button type="button" id="apply-gift-card" class="button"><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_apply_button_text' ) ) ); ?></button>
			</div>
			<div id="gift-card-messages"></div>

			<div id="applied-gift-cards" class="applied-gift-cards" <?php echo empty( $applied_cards ) ? 'style="display: none;"' : ''; ?>>
				<h4><?php echo esc_html( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_applied_section_title' ) ) ); ?></h4>
				<ul>
					<?php if ( ! empty( $applied_cards ) ) : ?>
						<?php foreach ( $applied_cards as $card ) : ?>
						<li data-code="<?php echo esc_attr( $card['code'] ); ?>">
							<span class="card-code"><?php echo esc_html( $card['code'] ); ?></span>
							<span class="card-amount">-<?php echo wp_kses_post( wc_price( $card['amount'] / 100 ) ); ?></span>
							<span class="card-balance">
							<?php
								$balance_text = TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_balance_text' ) );
								$balance_text = str_replace( '{{ balance }}', '%s', $balance_text );
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_price() is escaped via wp_kses_post() when used in context
								printf( esc_html( $balance_text ), wp_kses_post( wc_price( ( $card['balance'] ?? $card['amount'] ?? 0 ) / 100 ) ) );
							?>
							</span>
							<a href="#" class="remove-card" data-code="<?php echo esc_attr( $card['code'] ); ?>">×</a>
						</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * REST API handler for balance checking via existing endpoint.
	 * Uses /wp-json/leat/v1/giftcards endpoint.
	 *
	 * @param string $code The gift card code.
	 * @return array|WP_Error The balance check result.
	 */
	public function check_gift_card_balance( $code ) {
		$code = is_string( $code ) ? trim( $code ) : '';

		// An oversized or empty code cannot be a gift card; refuse it before it costs a lookup.
		if ( '' === $code || strlen( $code ) > GiftcardLookupLimiter::CODE_MAX_LENGTH ) {
			return new WP_Error( 'invalid_gift_card', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ), array( 'status' => 400 ) );
		}

		// Every anonymous route to a code lookup ends here, so this is where guessing is bounded.
		if ( ! GiftcardLookupLimiter::consume() ) {
			return new WP_Error(
				'too_many_attempts',
				esc_html__( 'Too many attempts. Please try again in a few minutes.', 'leat-crm' ),
				array( 'status' => 429 )
			);
		}

		try {
			// Check gift card via Leat API (leveraging existing repository).
			$giftcard = $this->giftcard_repository->find_by_hash( $code );

			if ( ! $giftcard ) {
				return new WP_Error( 'invalid_gift_card', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ), array( 'status' => 400 ) );
			}

			// Check if gift card is active.
			if ( isset( $giftcard['active'] ) && false === $giftcard['active'] ) {
				// Return generic error for security - don't reveal why it's invalid.
				return new WP_Error( 'invalid_gift_card', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ), array( 'status' => 400 ) );
			}

			// Check if gift card has expired (expiration_date is DateTime|null per LeatGiftcard).
			if ( isset( $giftcard['expiration_date'] ) && $giftcard['expiration_date'] instanceof \DateTime ) {
				$expiration_date = $giftcard['expiration_date']->getTimestamp();

				if ( $expiration_date && $expiration_date < time() ) {
					// Return generic error for security - don't reveal why it's invalid.
					return new WP_Error( 'invalid_gift_card', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ), array( 'status' => 400 ) );
				}
			}

			// Current balance from the API (in cents), plus whatever this session's own
			// unpaid order already holds on the card: that value belongs to this checkout.
			$balance = (int) $giftcard['amount'] + $this->session_held_amount_for_card( (string) $giftcard['uuid'] );

			if ( $balance <= 0 ) {
				return new WP_Error( 'no_balance', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_no_balance_message' ) ), array( 'status' => 400 ) );
			}

			return array(
				'success'           => true,
				'balance'           => $balance,
				'balance_formatted' => wc_price( $balance / 100 ),
				'code'              => $code,
				'uuid'              => $giftcard['uuid'],
				'hash'              => $giftcard['hash'],
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error checking gift card balance',
				array(
					'card_code' => $code,
					'error'     => $e->getMessage(),
				)
			);
			return new WP_Error( 'check_error', TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_check_error_message' ) ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Hold the gift card value for an order created by the classic checkout.
	 *
	 * Kept under its historical name: it runs on `woocommerce_checkout_order_processed`.
	 *
	 * @param int       $order_id    The order ID.
	 * @param array     $posted_data Posted data from checkout.
	 * @param \WC_Order $order       The order object.
	 * @return void
	 * @throws \Exception When a card could not be held, so the checkout stops and the customer is told.
	 */
	public function process_gift_cards_immediately( $order_id, $posted_data = array(), $order = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $this->is_order( $order ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $this->is_order( $order ) ) {
			return;
		}

		$this->ensure_hold_for_checkout_order( $order, 'checkout' );
	}

	/**
	 * Hold the gift card value for an order created by the Store API (Blocks checkout).
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 * @throws \Exception When a card could not be held, so the checkout stops and the customer is told.
	 */
	public function ensure_gift_card_hold_for_store_api( $order ): void {
		if ( ! $this->is_order( $order ) ) {
			return;
		}

		$this->ensure_hold_for_checkout_order( $order, 'store-api' );
	}

	/**
	 * Ensure the order holds every pending card, releasing the hold of an order
	 * this session superseded, and stop the checkout when a card cannot be held.
	 *
	 * @param \WC_Order $order   The order being checked out.
	 * @param string    $context 'checkout' or 'store-api'.
	 * @return void
	 * @throws \Exception When a card could not be held.
	 */
	private function ensure_hold_for_checkout_order( $order, string $context ): void {
		$stranded = $this->release_superseded_session_hold( $order );
		if ( ! empty( $stranded ) ) {
			$this->throw_checkout_failure( $this->stranded_hold_message( $stranded ), $context );
		}

		$pending = $this->tender_hold->get_pending_cards( $order );
		if ( empty( $pending ) ) {
			return;
		}

		$this->logger->info(
			'Ensuring gift card hold for order',
			array(
				'order_id'    => $order->get_id(),
				'context'     => $context,
				'cards_count' => count( $pending ),
			)
		);

		$this->adopt_legacy_subtraction( $order );
		$outcome = $this->tender_hold->ensure( $order, $context );
		$order->save();

		if ( ! empty( $outcome['held'] ) || ! empty( $outcome['already_held'] ) ) {
			$this->set_session_hold_order_id( $order->get_id() );
		}

		if ( ! empty( $outcome['unrecorded'] ) ) {
			// The total does not show the card taken off: refuse before payment rather than charge
			// the full total and debit the card too (#309). The total is left as it is.
			$this->report_refusal( $order, $outcome['unrecorded'], $context );
			$order->save();
			$this->throw_checkout_failure( $this->unrecorded_message( $outcome['unrecorded'] ), $context );
		}

		if ( ! empty( $outcome['busy'] ) ) {
			// Another request is holding this order's cards right now. Nothing was
			// debited or dropped here; stopping is the only answer that cannot
			// either double-debit or let the order through unfunded.
			$this->throw_checkout_failure( $this->busy_hold_message(), $context );
		}

		if ( ! empty( $outcome['already_held'] ) ) {
			$this->logger->info(
				'Gift card hold already in place for order; not debiting again',
				array(
					'order_id' => $order->get_id(),
					'cards'    => array_column( $outcome['already_held'], 'card_code' ),
				),
				true
			);
		}

		if ( ! empty( $outcome['failed'] ) ) {
			$this->throw_hold_failure( $order, $outcome['failed'], $context );
		}
	}

	/**
	 * Re-place a released hold before the customer pays on the order-pay page.
	 *
	 * When a card can no longer be held it is removed from the order and the total
	 * raised; an error notice blocks this payment attempt so the customer sees the
	 * new total before paying.
	 *
	 * @param \WC_Order $order The order about to be paid.
	 * @return void
	 */
	public function ensure_gift_card_hold_before_pay( $order ): void {
		if ( ! $this->is_order( $order ) ) {
			return;
		}

		// A recalculation took an older order's cards off again at a total other than the one stored
		// before it, which the order-pay page may have shown (#313): stop once, show the real total.
		$before_reapply = (string) $order->get_meta( self::META_TOTAL_BEFORE_REAPPLY );
		if ( '' !== $before_reapply ) {
			$order->delete_meta_data( self::META_TOTAL_BEFORE_REAPPLY );
			$order->save();
			$now = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
			if ( $now !== (int) $before_reapply ) {
				wc_add_notice(
					sprintf(
						/* translators: %s: the order total. */
						__( 'The total of your order is now %s. Please review it and pay again.', 'leat-crm' ),
						wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) )
					),
					'error'
				);
				return;
			}
		}

		// Cards never taken off the total are dropped (#312), and the full total the order-pay page
		// announced is paid in this request: a notice, not an error. When the recalculated total is
		// not what the page showed (another plugin's after-calculate-totals hook, tax rounding), an
		// error stops this attempt, so the customer sees the real total before paying it.
		$dropped = $this->drop_unrecorded_cards_for_order_pay( $order );
		if ( ! empty( $dropped ) ) {
			$charged = GiftcardTenderHold::cents( $dropped['order']->get_total( 'edit' ) );
			$shown   = GiftcardTenderHold::cents( $dropped['expected'] );
			wc_add_notice( $this->dropped_cards_message( $dropped['cards'], $dropped['order'] ), $charged === $shown ? 'notice' : 'error' );
			return;
		}
		// A held order still goes through ensure() when its total no longer shows the cards (#309).
		if ( $this->tender_hold->is_fully_held( $order ) && null !== GiftcardTenderHold::subtraction_in_effect( $order ) ) {
			return;
		}

		$this->adopt_legacy_subtraction( $order );
		$outcome = $this->tender_hold->ensure( $order, 'order-pay' );
		$order->save();

		if ( ! empty( $outcome['held'] ) ) {
			$this->set_session_hold_order_id( $order->get_id() );
		}

		if ( ! empty( $outcome['busy'] ) ) {
			wc_add_notice( $this->busy_hold_message(), 'error' );
			return;
		}

		if ( ! empty( $outcome['unrecorded'] ) ) {
			$this->report_refusal( $order, $outcome['unrecorded'], 'order-pay' );
			$order->save();
			wc_add_notice( $this->unrecorded_message( $outcome['unrecorded'] ), 'error' );
		}

		foreach ( $outcome['failed'] as $card ) {
			wc_add_notice( $this->hold_failure_message( $card, $order ), 'error' );
		}
	}

	/**
	 * Safety net: make sure the hold is in place when a gateway confirms payment.
	 *
	 * If a card cannot be charged at this point the payment has already been taken
	 * for the reduced amount, so the order lands on-hold with a note instead of
	 * silently under-collecting.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function ensure_gift_card_hold_before_payment_complete( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $this->is_order( $order ) || $this->tender_hold->is_fully_held( $order ) ) {
			return;
		}

		$this->adopt_legacy_subtraction( $order, false );
		$outcome = $this->tender_hold->ensure( $order, 'payment-complete' );
		$copied  = $this->handle_unrecorded_after_payment( $order, $outcome['unrecorded'] ?? array() );
		$order->save();

		if ( empty( $outcome['failed'] ) && empty( $outcome['busy'] ) && ! $copied ) {
			return;
		}

		$this->logger->error(
			'Gift card could not be charged at payment completion; routing order to on-hold',
			array(
				'order_id' => $order_id,
				'cards'    => array_column( array_merge( $outcome['failed'], $copied ? $outcome['unrecorded'] : array() ), 'card_code' ),
			),
			true
		);
		if ( ! $copied ) {
			\Leat\Utils\OrderNotes::add_error(
				$order,
				__( 'Payment was received for the reduced total but a gift card could not be charged. The outstanding amount is not collected; review before fulfilling.', 'leat-crm' )
			);
		}

		// Remember it: the gateway's payment_complete() will still be recorded for this order, and
		// the order must not pass for fully paid (purchased gift cards are not issued) until a merchant says so.
		$order->update_meta_data( WCOrders::GIFT_CARD_SHORT_PAID, (string) time() );
		$order->save();

		add_filter(
			'woocommerce_payment_complete_order_status',
			function ( $status, $completed_order_id ) use ( $order_id ) {
				return (int) $completed_order_id === (int) $order_id ? 'on-hold' : $status;
			},
			10,
			2
		);
	}

	/**
	 * Release the hold when an unpaid order is cancelled or fails; re-place it when
	 * an order with a released hold is moved to a paid status by other means.
	 *
	 * @param int       $order_id The order ID.
	 * @param string    $from     Previous status.
	 * @param string    $to       New status.
	 * @param \WC_Order $order    The order.
	 * @return void
	 */
	public function handle_order_status_changed( $order_id, $from, $to, $order = null ): void {
		if ( ! $this->is_order( $order ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $this->is_order( $order ) ) {
			return;
		}

		$paid_statuses = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array( 'processing', 'completed' );

		if ( in_array( $to, array( 'cancelled', 'failed' ), true ) ) {
			if ( $order->get_date_paid() || in_array( $from, $paid_statuses, true ) ) {
				// A paid order's gift card value is returned through refunds, not by cancelling.
				return;
			}
			if ( ! $this->tender_hold->has_live_hold( $order ) ) {
				return;
			}

			$reason  = 'cancelled' === $to ? GiftcardTenderHold::RELEASE_REASON_CANCELLED : GiftcardTenderHold::RELEASE_REASON_FAILED;
			$outcome = $this->tender_hold->release( $order, $reason );
			$order->save();

			if ( ! empty( $outcome['failed'] ) ) {
				// The order has reached a terminal status, so this hook will not fire again:
				// without a retry the value would stay on the order instead of the card.
				$this->schedule_release_retry( $order, $reason );
			}
			return;
		}

		if ( in_array( $to, $paid_statuses, true ) && ! $this->tender_hold->is_fully_held( $order ) ) {
			$this->adopt_legacy_subtraction( $order, false );
			$outcome = $this->tender_hold->ensure( $order, 'status-' . $to );
			$copied  = $this->handle_unrecorded_after_payment( $order, $outcome['unrecorded'] ?? array() );
			$order->save();

			if ( ! empty( $outcome['busy'] ) ) {
				// A concurrent request owns the hold; it dropped nothing and debited
				// nothing here, so there is no short payment to route out of the way.
				return;
			}

			if ( $copied ) {
				// Its total may already have the card taken off, and the card was not charged.
				$this->hold_short_paid_order( $order );
				return;
			}

			if ( ! empty( $outcome['failed'] ) ) {
				\Leat\Utils\OrderNotes::add_error(
					$order,
					__( 'The order was marked as paid but a gift card could not be charged. The outstanding amount is not collected; review before fulfilling.', 'leat-crm' )
				);

				// ensure() removed the card and raised the total, so this order is now
				// short-paid. Park it out of the fulfilment flow the way the payment-complete
				// path does, instead of leaving it in processing/completed.
				$this->hold_short_paid_order( $order );
			}
		}
	}

	/**
	 * Move an order that could not charge its gift card out of a paid status.
	 *
	 * Guarded against re-entrancy: this runs on `woocommerce_order_status_changed`
	 * and changes the status again, which fires the same hook. Without the guard the
	 * re-entry would find the hold still missing and loop over the Leat API.
	 *
	 * @param \WC_Order $order The short-paid order.
	 * @return void
	 */
	private function hold_short_paid_order( $order ): void {
		$order_id = (int) $order->get_id();
		if ( isset( self::$short_paid_order_ids[ $order_id ] ) ) {
			return;
		}
		self::$short_paid_order_ids[ $order_id ] = true;

		$this->logger->error(
			'Order was marked as paid but a gift card could not be charged; routing it to on-hold',
			array( 'order_id' => $order_id ),
			true
		);

		$order->update_status( 'on-hold', __( 'A gift card could not be charged, so the order total is not fully collected.', 'leat-crm' ) );
	}

	/**
	 * Release the hold of the order this session funded before, when the checkout
	 * continues with a different order (double submit with a changed cart, expired
	 * resume, ...). Without this the card would be debited for two orders.
	 *
	 * @param \WC_Order $order The order now being checked out.
	 * @return array The cards whose hold could not be released; empty when it is safe to continue.
	 */
	private function release_superseded_session_hold( $order ): array {
		$previous_id = $this->get_session_hold_order_id();
		if ( ! $previous_id || $previous_id === (int) $order->get_id() ) {
			return array();
		}

		$previous = wc_get_order( $previous_id );
		if ( ! $this->is_order( $previous ) ) {
			$this->set_session_hold_order_id( 0 );
			return array();
		}

		if ( ! $this->is_unpaid_checkout_order( $previous ) || ! $this->tender_hold->has_live_hold( $previous ) ) {
			// Paid, on-hold or already released: nothing this session may take back.
			$this->set_session_hold_order_id( 0 );
			return array();
		}

		$this->logger->warning(
			'Checkout continued with a new order while the session still funded a previous one; releasing its gift card hold',
			array(
				'previous_order_id' => $previous_id,
				'order_id'          => $order->get_id(),
			),
			true
		);

		$outcome = $this->tender_hold->release(
			$previous,
			GiftcardTenderHold::RELEASE_REASON_SUPERSEDED,
			sprintf(
				/* translators: %d: order number. */
				__( 'the checkout continued as order #%d', 'leat-crm' ),
				$order->get_id()
			)
		);
		$previous->save();

		if ( ! empty( $outcome['failed'] ) ) {
			// The value is still held by the previous order. Placing a hold for this one
			// would either debit the card twice or fail on a balance the customer cannot
			// see; keep the association so a retry can still take the value back.
			$this->logger->error(
				'Could not release the gift card hold of a superseded order; stopping this checkout',
				array(
					'previous_order_id' => $previous_id,
					'order_id'          => $order->get_id(),
					'cards'             => array_column( $outcome['failed'], 'card_code' ),
				),
				true
			);
			$this->schedule_release_retry( $previous, GiftcardTenderHold::RELEASE_REASON_SUPERSEDED );

			return $outcome['failed'];
		}

		$this->set_session_hold_order_id( 0 );

		return array();
	}

	/**
	 * Stop the checkout with a customer-facing message for cards that could not be held.
	 *
	 * @param \WC_Order $order   The order.
	 * @param array     $failed  The cards that failed.
	 * @param string    $context 'checkout' or 'store-api'.
	 * @return void
	 * @throws \Exception Always; a Store API RouteException (HTTP 400) when the Blocks checkout is running.
	 */
	private function throw_hold_failure( $order, array $failed, string $context ): void {
		$messages = array();
		foreach ( $failed as $card ) {
			$messages[] = $this->hold_failure_message( $card, $order );
		}

		$this->throw_checkout_failure( implode( ' ', $messages ), $context );
	}

	/**
	 * Tell the customer their card was not used because the order total does not show it.
	 *
	 * @param array $cards The cards not debited.
	 * @return string
	 */
	private function unrecorded_message( array $cards ): string {
		$codes = array();
		foreach ( $cards as $card ) {
			$codes[] = $this->mask_gift_card_code( (string) ( $card['card_code'] ?? '' ) );
		}

		return sprintf(
			/* translators: %s: masked gift card code(s). */
			__( 'Gift card %s could not be applied, because your order total changed. Nothing was charged. Please review your order and try again.', 'leat-crm' ),
			implode( ', ', $codes )
		);
	}

	/**
	 * Note on a paid Order the cards that were not debited because its total does not show them.
	 *
	 * The customer paid that total in full, so nothing is owed and the total stays as it is.
	 *
	 * @param \WC_Order $order The order.
	 * @param array     $cards The cards not debited.
	 * @return void
	 */
	private function note_unrecorded_cards( $order, array $cards ): void {
		foreach ( $cards as $card ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: gift card code, 2: amount. */
					__( 'Gift card %1$s was not charged for %2$s, because that amount was not taken off this order\'s total.', 'leat-crm' ),
					(string) ( $card['card_code'] ?? '' ),
					wp_strip_all_tags( wc_price( ( (int) ( $card['amount'] ?? 0 ) ) / 100 ) )
				)
			);
		}
	}

	/**
	 * Handle cards not debited after payment because the Order's total does not show them.
	 *
	 * Normally nothing was taken off for them, so the customer paid the full total: the Order gets
	 * a note and keeps its total. A classic Order kept without a record because its copied total
	 * changed (keep_unrecorded_cards()) may have had them taken off already, so it is reported for
	 * the merchant to check, and the caller puts it on hold.
	 *
	 * @param \WC_Order $order The order.
	 * @param array     $cards The cards not debited.
	 * @return bool Whether the Order must be put on hold.
	 */
	private function handle_unrecorded_after_payment( $order, array $cards ): bool {
		$copy = $order->get_meta( GiftcardTenderHold::META_UNRECORDED_COPY );
		if ( empty( $cards ) || ! is_array( $copy ) ) {
			$this->note_unrecorded_cards( $order, $cards );
			return false;
		}

		$codes = array_map(
			function ( $card ) {
				return (string) ( $card['card_code'] ?? '' );
			},
			$cards
		);
		\Leat\Utils\OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: 1: gift card code(s), 2: the order total, 3: the gift card amount. */
				__( 'Gift card %1$s was not charged, but this order\'s total of %2$s was copied from a cart that had already taken %3$s off for it. Check what the customer paid before fulfilling the order.', 'leat-crm' ),
				implode( ', ', $codes ),
				wp_strip_all_tags( wc_price( $order->get_total( 'edit' ) ) ),
				wp_strip_all_tags( wc_price( array_sum( array_column( $cards, 'amount' ) ) / 100 ) )
			)
		);
		$this->logger->error(
			'Paid order has gift cards that were not charged, and its copied total may already have them taken off',
			array(
				'order_id' => $order->get_id(),
				'copy'     => $copy,
				'cards'    => $codes,
			),
			true
		);

		return true;
	}

	/**
	 * Make a refused gift card checkout visible to the merchant (#309).
	 *
	 * The customer is told to try again, but another plugin changing the order total refuses
	 * every attempt the same way, so the refusal is logged as an error, noted on the order with
	 * both totals, and raised as an admin notice.
	 *
	 * @param \WC_Order $order      The refused order.
	 * @param array     $cards      The cards not debited, or still held when `$still_held`.
	 * @param string    $context    Where the checkout was refused.
	 * @param bool      $still_held Whether the cards are still held: their release failed and is retried.
	 * @return void
	 */
	private function report_refusal( $order, array $cards, string $context, bool $still_held = false ): void {
		$current  = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
		$expected = $this->expected_total_after_cards( $order );
		$codes    = array_map(
			function ( $card ) {
				return (string) ( $card['card_code'] ?? '' );
			},
			$cards
		);

		$this->logger->error(
			'Gift card checkout refused: the order total does not show the gift card taken off',
			array(
				'order_id'       => $order->get_id(),
				'context'        => $context,
				'order_total'    => $current / 100,
				'expected_total' => null === $expected ? null : $expected / 100,
				'cards'          => $codes,
				'still_held'     => $still_held,
			),
			true
		);

		if ( $still_held ) {
			\Leat\Utils\OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: gift card code(s), 2: the order total. */
					__( 'Gift card %1$s is still held for this order and will be released automatically: the checkout was stopped because the order total of %2$s no longer shows the gift card taken off.', 'leat-crm' ),
					implode( ', ', $codes ),
					wp_strip_all_tags( wc_price( $current / 100 ) )
				)
			);
		} elseif ( null === $expected ) {
			$this->note_unrecorded_cards( $order, $cards );
		} else {
			\Leat\Utils\OrderNotes::add_error(
				$order,
				sprintf(
					/* translators: 1: gift card code(s), 2: the order total, 3: the order total expected after the gift card. */
					__( 'Gift card %1$s was not applied and the checkout was stopped: the order total is %2$s, but %3$s was expected after the gift card was taken off. Another plugin may have changed the order total without recalculating it.', 'leat-crm' ),
					implode( ', ', $codes ),
					wp_strip_all_tags( wc_price( $current / 100 ) ),
					wp_strip_all_tags( wc_price( $expected / 100 ) )
				)
			);
		}

		update_option(
			self::REFUSAL_NOTICE_OPTION,
			array(
				'order_id'   => (int) $order->get_id(),
				'time'       => time(),
				'still_held' => $still_held,
			),
			false
		);
	}

	/**
	 * The total the Order was expected to have after its cards were taken off, in cents.
	 *
	 * @param \WC_Order $order The order.
	 * @return int|null Null when nothing says what it should be.
	 */
	private function expected_total_after_cards( $order ): ?int {
		$record = GiftcardTenderHold::subtraction_of( $order );
		if ( null !== $record ) {
			return $record['result'];
		}

		$copy = $order->get_meta( GiftcardTenderHold::META_UNRECORDED_COPY );

		return ( is_array( $copy ) && isset( $copy['cart_total'] ) ) ? (int) $copy['cart_total'] : null;
	}

	/**
	 * Stamp the classic checkout's record with the order ID once the order is saved (#309).
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function stamp_subtraction_record( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( $this->is_order( $order ) && GiftcardTenderHold::stamp_owner( $order ) ) {
			$order->save();
		}
	}

	/**
	 * Classic checkout: refuse the payment when the total no longer takes the card off (#309).
	 *
	 * @param int            $order_id    The order ID.
	 * @param array          $posted_data Posted checkout data.
	 * @param \WC_Order|null $order       The order.
	 * @return void
	 * @throws \Exception When the total no longer shows the card taken off.
	 */
	public function recheck_gift_card_subtraction_for_checkout( $order_id, $posted_data = array(), $order = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $this->is_order( $order ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( $this->is_order( $order ) ) {
			$this->recheck_gift_card_subtraction( $order, 'checkout' );
		}
	}

	/**
	 * Store API checkout: refuse the payment when the total no longer takes the card off (#309).
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 * @throws \Exception When the total no longer shows the card taken off.
	 */
	public function recheck_gift_card_subtraction_for_store_api( $order ): void {
		if ( $this->is_order( $order ) ) {
			$this->recheck_gift_card_subtraction( $order, 'store-api' );
		}
	}

	/**
	 * Release the card and stop the checkout when, after the debit, something changed the total
	 * so that it no longer shows the card taken off: the gateway would charge it in full.
	 *
	 * @param \WC_Order $order   The order about to be paid.
	 * @param string    $context 'checkout' or 'store-api'.
	 * @return void
	 * @throws \Exception When the total no longer shows the card taken off.
	 */
	private function recheck_gift_card_subtraction( $order, string $context ): void {
		if ( ! $this->tender_hold->has_live_hold( $order ) || null !== GiftcardTenderHold::subtraction_in_effect( $order ) ) {
			return;
		}

		$outcome = $this->tender_hold->release( $order, GiftcardTenderHold::RELEASE_REASON_AMOUNT );
		if ( ! empty( $outcome['released'] ) ) {
			$this->report_refusal( $order, $outcome['released'], $context );
		}
		if ( ! empty( $outcome['failed'] ) ) {
			// Still debited: say so, rather than that the card was not charged.
			$this->report_refusal( $order, $outcome['failed'], $context, true );
		}
		$order->save();

		if ( ! empty( $outcome['failed'] ) ) {
			$this->schedule_release_retry( $order, GiftcardTenderHold::RELEASE_REASON_AMOUNT );
			$this->throw_checkout_failure( $this->stranded_hold_message( $outcome['failed'] ), $context );
		}

		$this->throw_checkout_failure( $this->unrecorded_message( $outcome['released'] ), $context );
	}

	/**
	 * Order-pay page: tell the customer a card that was never taken off the order's total will not
	 * be used, and what they will pay (#312). Nothing changes here: opening the page (or a mail
	 * scanner prefetching the link) must not touch an order a payment may still be under way for.
	 * The cards are dropped when the customer pays.
	 *
	 * @param \WC_Order $order The order about to be shown for payment.
	 * @return void
	 */
	public function show_unapplied_cards_on_pay_page( $order ): void {
		if ( ! $this->is_order( $order ) || ! $this->has_unrecorded_cards_for_order_pay( $order ) || ! function_exists( 'wc_print_notice' ) ) {
			return;
		}

		$codes = array();
		foreach ( $this->tender_hold->get_pending_cards( $order ) as $card ) {
			$codes[] = $this->mask_gift_card_code( (string) $card['card_code'] );
		}
		wc_print_notice(
			sprintf(
				/* translators: 1: masked gift card code(s), 2: the order total to pay. */
				__( 'Gift card %1$s can\'t be applied to this order. It won\'t be charged, and you will pay the full total of %2$s. Contact us if you have any questions.', 'leat-crm' ),
				implode( ', ', $codes ),
				wp_strip_all_tags( wc_price( $this->full_total_from_lines( $order ), array( 'currency' => $order->get_currency() ) ) )
			),
			'notice'
		);
	}

	/**
	 * Store API order-pay route (`/checkout/{id}`): drop cards never taken off the order's total,
	 * and stop this attempt so the customer sees the full total before paying it (#312).
	 *
	 * @param \WC_Order $order The order being paid.
	 * @return void
	 * @throws \Exception When cards were dropped.
	 */
	public function drop_unrecorded_cards_for_store_api_order_pay( $order ): void {
		$dropped = $this->drop_unrecorded_cards_for_order_pay( $order );
		if ( ! empty( $dropped ) ) {
			$this->throw_checkout_failure( $this->dropped_cards_message( $dropped['cards'], $dropped['order'] ), 'store-api' );
		}
	}

	/**
	 * Drop the cards of an order waiting for payment whose total does not show them taken off
	 * (no subtraction record in effect, e.g. after a refused classic checkout, or an older order).
	 *
	 * Their value goes back first if an earlier attempt still holds it; when that fails, nothing is
	 * dropped and the order-pay hold logic handles the order as before. The total is recalculated
	 * from the order's lines, because the total of a refused classic checkout may already have the
	 * cards taken off. Orders with a record in effect are left alone.
	 *
	 * @param \WC_Order $order The order.
	 * @return array Empty when nothing was dropped; else `cards` (the dropped cards), `order` (the
	 *               order as saved) and `expected` (the full total from its lines before the
	 *               recalculation, which is what the order-pay page showed).
	 */
	private function drop_unrecorded_cards_for_order_pay( $order ): array {
		if ( ! $this->is_order( $order ) || ! $this->has_unrecorded_cards_for_order_pay( $order ) ) {
			return array();
		}

		// Under the hold lock, re-checked on the order as stored: a hold or a payment for the same
		// order may have moved on since this request loaded it.
		$dropped = $this->tender_hold->with_hold_lock(
			$order,
			function () use ( $order ) {
				// Re-checked and edited on the same object: the order as stored.
				$stored = $this->tender_hold->reload_order( $order );
				if ( ! $this->has_unrecorded_cards_for_order_pay( $stored ) || ! $this->has_unrecorded_cards_for_order_pay( $order ) ) {
					return array();
				}

				$dropped = $this->drop_unrecorded_cards_locked( $stored );
				if ( ! empty( $dropped ) && $stored !== $order ) {
					// WooCommerce goes on with this request's copy: give it what was saved.
					$order->set_total( (string) $stored->get_total( 'edit' ) );
					if ( is_callable( array( $order, 'read_meta_data' ) ) ) {
						$order->read_meta_data( true );
					}
				}

				return $dropped;
			}
		);

		return is_array( $dropped ) ? $dropped : array();
	}

	/**
	 * Whether an order waiting for payment has cards its total does not show taken off (#312).
	 *
	 * Read-only. Not for an order with a payment date or a transaction ID (a payment may be under
	 * way), nor for one whose record is in effect or can be derived (adopt_legacy_subtraction()).
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function has_unrecorded_cards_for_order_pay( $order ): bool {
		if ( ! $order->has_status( array( 'pending', 'failed' ) ) || $order->get_date_paid() || '' !== (string) $order->get_transaction_id() ) {
			return false;
		}
		if ( empty( $this->tender_hold->get_pending_cards( $order ) ) || null !== GiftcardTenderHold::subtraction_in_effect( $order ) ) {
			return false;
		}

		return null === $this->legacy_subtraction_from_lines( $order );
	}

	/**
	 * Drop the cards; the caller holds the hold lock and checked the order.
	 *
	 * @param \WC_Order $order The order.
	 * @return array The dropped cards, empty when nothing was dropped.
	 */
	private function drop_unrecorded_cards_locked( $order ): array {
		$cards    = $this->tender_hold->get_pending_cards( $order );
		$expected = $this->full_total_from_lines( $order );

		if ( $this->tender_hold->has_live_hold( $order ) ) {
			$outcome = $this->tender_hold->release( $order, GiftcardTenderHold::RELEASE_REASON_REMOVED );
			if ( ! empty( $outcome['failed'] ) ) {
				$order->save();
				return array();
			}
		}

		$order->delete_meta_data( GiftcardTenderHold::META_PENDING );
		$order->delete_meta_data( GiftcardTenderHold::META_TOTAL_APPLIED );
		$order->delete_meta_data( GiftcardTenderHold::META_SUBTRACTION );
		$order->delete_meta_data( GiftcardTenderHold::META_UNRECORDED_COPY );
		$order->delete_meta_data( GiftcardTenderHold::META_ORIGINAL_TOTAL );
		$order->update_meta_data( GiftcardTenderHold::META_DROPPED_ON_ORDER_PAY, (string) time() );

		if ( is_callable( array( $order, 'calculate_totals' ) ) ) {
			self::$recalculating_without_cards[ (int) $order->get_id() ] = true;
			try {
				$order->calculate_totals( false );
			} finally {
				unset( self::$recalculating_without_cards[ (int) $order->get_id() ] );
			}
		}

		$codes = array_map(
			function ( $card ) {
				return (string) $card['card_code'];
			},
			$cards
		);
		\Leat\Utils\OrderNotes::add_warning(
			$order,
			sprintf(
				/* translators: 1: gift card code(s), 2: the order total. */
				__( 'Gift card %1$s was removed from this order on the payment page and was not charged, because its amount was never taken off the order total. The order total is now %2$s.', 'leat-crm' ),
				implode( ', ', $codes ),
				wp_strip_all_tags( wc_price( $order->get_total() ) )
			)
		);
		$this->logger->warning(
			'Gift cards never taken off the total were dropped from an order on order-pay',
			array(
				'order_id'    => $order->get_id(),
				'cards'       => $codes,
				'order_total' => $order->get_total( 'edit' ),
			),
			true
		);
		$order->save();

		return array(
			'cards'    => $cards,
			'order'    => $order,
			'expected' => $expected,
		);
	}

	/**
	 * Tell the customer their gift card was taken off an order they are paying, and what to pay.
	 *
	 * @param array     $cards The dropped cards.
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	private function dropped_cards_message( array $cards, $order ): string {
		$codes = array();
		foreach ( $cards as $card ) {
			$codes[] = $this->mask_gift_card_code( (string) ( $card['card_code'] ?? '' ) );
		}

		return sprintf(
			/* translators: 1: masked gift card code(s), 2: the order total. */
			__( 'Gift card %1$s could not be applied to this order, so it was removed and not charged. You can pay the full total of %2$s, or contact us if you have any questions.', 'leat-crm' ),
			implode( ', ', $codes ),
			wp_strip_all_tags( wc_price( $order->get_total() ) )
		);
	}

	/**
	 * Take one more minor unit off a card when rounding leaves only that to pay (#312).
	 *
	 * When the cards cover the cart in full but the order's own line math comes out one cent
	 * higher, the card with balance to spare covers the cent, so the order places at 0.00 as the
	 * cart showed. The amount is part of the allocation, so it is recorded and debited like the
	 * rest. A larger gap, or no balance to spare, leaves the allocation as it is.
	 *
	 * Never more than one minor unit above what the cart applied (`$wanted`), however often the
	 * order is rebuilt.
	 *
	 * @param array $cards     The allocated cards (see GiftcardTenderHold::allocate()).
	 * @param int   $available The total they were allocated against, in cents.
	 * @param array $wanted    What the cart applied per card UUID, in cents.
	 * @return array
	 */
	private function cover_rounding_gap( array $cards, int $available, array $wanted ): array {
		$gap = $available - array_sum( array_column( $cards, 'amount' ) );
		// 100 cents: one unit of a currency without decimals, the largest minor unit there is.
		if ( $gap <= 0 || $gap > 100 ) {
			return $cards;
		}
		$unit         = $this->minor_unit_in_cents();
		$wanted_total = 0;
		foreach ( $cards as $card ) {
			$wanted_total += (int) ( $wanted[ (string) $card['card_uuid'] ] ?? $card['amount'] );
		}
		if ( $gap > $unit || array_sum( array_column( $cards, 'amount' ) ) + $gap > $wanted_total + $unit ) {
			return $cards;
		}

		foreach ( $cards as $i => $card ) {
			$cap = (int) ( $wanted[ (string) $card['card_uuid'] ] ?? $card['amount'] ) + $unit;
			if ( isset( $card['balance'] ) && (int) $card['balance'] - (int) $card['amount'] >= $gap && (int) $card['amount'] + $gap <= $cap ) {
				$cards[ $i ]['amount'] = (int) $card['amount'] + $gap;
				$this->logger->info(
					'Gift card covers a rounding gap of one minor unit',
					array(
						'card_code' => $card['card_code'] ?? '',
						'gap'       => $gap,
					),
					true
				);
				return $cards;
			}
		}

		return $cards;
	}

	/**
	 * The amounts per card UUID, in cents.
	 *
	 * @param array $cards The cards.
	 * @return array<string, int>
	 */
	private function amounts_by_card( array $cards ): array {
		$amounts = array();
		foreach ( $cards as $card ) {
			$amounts[ (string) $card['card_uuid'] ] = (int) $card['amount'];
		}

		return $amounts;
	}

	/**
	 * One minor unit of the store currency, in the cents the records use (0 when finer than a cent).
	 *
	 * @return int
	 */
	private function minor_unit_in_cents(): int {
		$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;

		return $decimals > 2 ? 0 : (int) pow( 10, 2 - max( 0, $decimals ) );
	}

	/**
	 * Customer-facing message for a hold another request is still placing.
	 *
	 * @return string
	 */
	private function busy_hold_message(): string {
		return __( 'Your order is already being placed with this gift card. Nothing was charged twice. Please wait a moment before trying again.', 'leat-crm' );
	}

	/**
	 * Customer-facing message for cards still held by an order this checkout replaced.
	 *
	 * @param array $stranded The ledger entries that could not be released.
	 * @return string
	 */
	private function stranded_hold_message( array $stranded ): string {
		$codes = array();
		foreach ( $stranded as $entry ) {
			$codes[] = $this->mask_gift_card_code( (string) ( $entry['card_code'] ?? '' ) );
		}

		return sprintf(
			/* translators: %s: masked gift card code(s). */
			__( 'Gift card %s is still being used by an earlier attempt to place this order. Nothing was charged twice. Please wait a moment and try again, or contact us if this keeps happening.', 'leat-crm' ),
			implode( ', ', $codes )
		);
	}

	/**
	 * Stop the checkout with a customer-facing message.
	 *
	 * @param string $message The message the customer sees.
	 * @param string $context 'checkout' or 'store-api'.
	 * @return void
	 * @throws \Exception Always; a Store API RouteException (HTTP 400) when the Blocks checkout is running.
	 */
	private function throw_checkout_failure( string $message, string $context ): void {
		$exception = new \Exception( esc_html( $message ) );
		if ( 'store-api' === $context && class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			// The Store API turns this into a 400 with the message, instead of a generic 500.
			$exception = new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'leat_gift_card_hold_failed', esc_html( $message ), 400 ); // @phpstan-ignore-line -- Store API classes are not part of the analysed stubs.
		}

		throw $exception; // @phpstan-ignore-line -- See above.
	}

	/**
	 * Customer-facing message for a card that could not be held.
	 *
	 * @param array     $card  The card (with 'error').
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	private function hold_failure_message( array $card, $order ): string {
		return sprintf(
			/* translators: 1: masked gift card code, 2: new order total. */
			__( 'Gift card %1$s could not be applied to your order, so it was removed and your order total is now %2$s. Please review your order and place it again.', 'leat-crm' ),
			$this->mask_gift_card_code( $card['card_code'] ),
			wp_strip_all_tags( wc_price( $order->get_total() ) )
		);
	}

	/**
	 * Forget pending cards an earlier attempt stored on an order that has since
	 * lost them from the session (e.g. a Blocks draft order retried after the
	 * card was removed), so no hold is placed for a card the customer no longer uses.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function clear_stale_pending_cards( $order ): void {
		$pending = $this->tender_hold->get_pending_cards( $order );
		if ( empty( $pending ) ) {
			return;
		}

		if ( $this->tender_hold->has_live_hold( $order ) ) {
			// The customer removed the cards while this order still holds their value.
			// Give it back before forgetting the cards, or the debit would be orphaned:
			// nothing left on the order would point at the transaction to reverse.
			$outcome = $this->tender_hold->release( $order, GiftcardTenderHold::RELEASE_REASON_REMOVED );

			if ( ! empty( $outcome['failed'] ) ) {
				// Keep the pending meta: it is the only record tying this order to the
				// live debit, and a retry needs it.
				$this->logger->error(
					'Gift cards were removed from the checkout but their hold could not be released; keeping the record for a retry',
					array(
						'order_id' => $order->get_id(),
						'cards'    => array_column( $outcome['failed'], 'card_code' ),
					),
					true
				);
				$this->schedule_release_retry( $order, GiftcardTenderHold::RELEASE_REASON_REMOVED );
				return;
			}
		}

		// Give back what was taken off the total for them, or the customer would underpay (#309).
		$in_effect = GiftcardTenderHold::subtraction_in_effect( $order );
		if ( null !== $in_effect ) {
			$order->set_total( (string) ( $in_effect['base'] / 100 ) );
		}

		$order->delete_meta_data( GiftcardTenderHold::META_PENDING );
		$order->delete_meta_data( GiftcardTenderHold::META_TOTAL_APPLIED );
		$order->delete_meta_data( GiftcardTenderHold::META_ORIGINAL_TOTAL );
		$order->delete_meta_data( GiftcardTenderHold::META_SUBTRACTION );
		$order->delete_meta_data( GiftcardTenderHold::META_UNRECORDED_COPY );
		unset( self::$rebuilt_totals[ (int) $order->get_id() ] );

		$this->logger->info(
			'Gift cards no longer in session; cleared pending cards from order',
			array(
				'order_id' => $order->get_id(),
				'cards'    => array_column( $pending, 'card_code' ),
			),
			true
		);
	}

	/**
	 * Schedule another attempt at a release Leat did not confirm.
	 *
	 * A reversal that fails leaves the card debited for an order that will never
	 * be paid, and the status change that should have returned it has already
	 * happened, so nothing would retry on its own. Best-effort: without Action
	 * Scheduler (or with a stalled queue) the order note stays the backstop.
	 *
	 * @param \WC_Order $order   The order whose hold is still live.
	 * @param string    $reason  One of the GiftcardTenderHold::RELEASE_REASON_* constants.
	 * @param int       $attempt The attempt that just failed.
	 * @return void
	 */
	private function schedule_release_retry( $order, string $reason, int $attempt = 1 ): void {
		if ( $attempt >= self::RETRY_RELEASE_MAX_ATTEMPTS || ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$order_id = (int) $order->get_id();
		$args     = array( $order_id, $reason, $attempt + 1 );

		if ( function_exists( 'as_next_scheduled_action' ) && false !== as_next_scheduled_action( self::RETRY_RELEASE_HOOK, $args, self::RETRY_RELEASE_GROUP ) ) {
			return;
		}

		// Back off exponentially: 5, 10, 20, 40 minutes.
		$delay = 300 * ( 2 ** ( $attempt - 1 ) );

		as_schedule_single_action( time() + $delay, self::RETRY_RELEASE_HOOK, $args, self::RETRY_RELEASE_GROUP );

		$this->logger->info(
			'Scheduled a retry for a gift card hold that could not be released',
			array(
				'order_id' => $order_id,
				'reason'   => $reason,
				'attempt'  => $attempt + 1,
				'delay'    => $delay,
			),
			true
		);
	}

	/**
	 * Retry a release that failed earlier (Action Scheduler callback).
	 *
	 * @param int    $order_id The order ID.
	 * @param string $reason   One of the GiftcardTenderHold::RELEASE_REASON_* constants.
	 * @param int    $attempt  Which attempt this is.
	 * @return void
	 */
	public function retry_release_hold( $order_id, $reason = GiftcardTenderHold::RELEASE_REASON_CANCELLED, $attempt = 1 ): void {
		$order = wc_get_order( $order_id );
		if ( ! $this->is_order( $order ) || ! $this->tender_hold->has_live_hold( $order ) ) {
			return;
		}

		$outcome = $this->tender_hold->release( $order, (string) $reason );
		$order->save();

		if ( ! empty( $outcome['failed'] ) ) {
			$this->schedule_release_retry( $order, (string) $reason, (int) $attempt );
		}
	}

	/**
	 * Whether a hook argument is an order we may act on.
	 *
	 * Guards on class_exists() like the rest of the plugin, so unit tests can pass
	 * plain order doubles while production still rejects refunds and non-orders.
	 *
	 * @param mixed $order The candidate.
	 * @return bool
	 */
	private function is_order( $order ): bool {
		if ( ! is_object( $order ) || $order instanceof \WC_Order_Refund ) {
			return false;
		}

		return ! class_exists( 'WC_Order' ) || $order instanceof \WC_Order;
	}

	/**
	 * Whether the customer's session has gift cards applied.
	 *
	 * @return bool
	 */
	private function session_has_cards(): bool {
		return function_exists( 'WC' ) && WC()->session && ! empty( WC()->session->get( self::SESSION_CARDS, array() ) );
	}

	/**
	 * The order whose tender hold this session's cards fund, if any.
	 *
	 * @return int
	 */
	private function get_session_hold_order_id(): int {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return 0;
		}

		return (int) WC()->session->get( self::SESSION_HOLD_ORDER_ID, 0 );
	}

	/**
	 * Remember (or forget, with 0) the order this session's cards fund.
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	private function set_session_hold_order_id( int $order_id ): void {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		if ( $order_id > 0 ) {
			WC()->session->set( self::SESSION_HOLD_ORDER_ID, $order_id );
		} else {
			WC()->session->__unset( self::SESSION_HOLD_ORDER_ID );
		}
	}

	/**
	 * Whether an order is still an unpaid checkout that WooCommerce would resume.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function is_unpaid_checkout_order( $order ): bool {
		return $order->has_status( array( 'pending', 'failed' ) ) && ! $order->get_date_paid();
	}

	/**
	 * The amount (cents) of a card that this session's own unpaid order holds.
	 *
	 * That value is not on the card right now, but it belongs to this checkout:
	 * a repeated submit must see it as available or the card would silently
	 * drop out and the customer would be asked for the full price.
	 *
	 * @param string $card_uuid The card UUID.
	 * @return int
	 */
	private function session_held_amount_for_card( string $card_uuid ): int {
		$order_id = $this->get_session_hold_order_id();
		if ( ! $order_id ) {
			return 0;
		}

		$order = wc_get_order( $order_id );
		if ( ! $this->is_order( $order ) || ! $this->is_unpaid_checkout_order( $order ) ) {
			return 0;
		}

		return $this->tender_hold->held_amount_for_card( $order, $card_uuid );
	}

	/**
	 * Handle Store API cart extension updates.
	 *
	 * @param array $data The update data.
	 * @return void
	 */
	public function handle_cart_extension_update( $data ): void {
		if ( ! isset( $data['action'] ) ) {
			return;
		}

		switch ( $data['action'] ) {
			case 'add_gift_card':
				if ( isset( $data['code'] ) ) {
					$result = $this->check_gift_card_balance( $data['code'] );
					if ( ! is_wp_error( $result ) ) {
						$add_result = $this->add_gift_card_to_session_from_data( $result );
						// Log the result for Store API users.
						if ( 'already_applied' === $add_result ) {
							$this->logger->info( 'Gift card already applied', array( 'card_code' => $data['code'] ) );
						} elseif ( 'no_remaining_balance' === $add_result ) {
							$this->logger->info( 'Gift card exceeds remaining total', array( 'card_code' => $data['code'] ) );
						}
					}
				}
				break;

			case 'remove_gift_card':
				if ( isset( $data['code'] ) ) {
					$this->remove_gift_card_from_session( $data['code'] );
				}
				break;
		}

		// Trigger cart recalculation.
		WC()->cart->calculate_totals();
	}

	/**
	 * Add gift card to session from balance check data.
	 *
	 * @param array $data The gift card data.
	 * @return bool|string True if successful, or error code string.
	 */
	private function add_gift_card_to_session_from_data( $data ) {
		$applied_cards = WC()->session->get( 'leat_gift_cards', array() );

		// Debug logging.
		$this->logger->info(
			'Adding gift card to session',
			array(
				'uuid'          => $data['uuid'] ?? '',
				'applied_count' => count( $applied_cards ),
			)
		);

		// Check if already applied.
		foreach ( $applied_cards as $card ) {
			if ( $card['uuid'] === $data['uuid'] ) {
				$this->logger->info( 'Gift card already applied', array( 'uuid' => $data['uuid'] ) );
				return 'already_applied';
			}
		}

		// Calculate amount to use (don't exceed cart total after coupons).
		$calculated_original = $this->cart_total_before_gift_cards_from_parts( WC()->cart );

		// Use stored original if available and valid.
		$stored_original = WC()->session->get( 'leat_original_cart_total' );

		if ( null !== $stored_original && $stored_original > 0 ) {
			// Prefer stored original if it exists and is greater than 0.
			// This handles the case where cart components return 0 (e.g., in Blocks checkout).
			$cart_total = (int) round( (float) $stored_original * 100 ); // Convert to cents.
		} elseif ( $calculated_original > 0 ) {
			// Use calculated original if it's greater than 0.
			$cart_total = (int) round( $calculated_original * 100 ); // Convert to cents.
			// Update session with correct original.
			WC()->session->set( 'leat_original_cart_total', $calculated_original );
		} else {
			// Both are 0 or invalid - can't apply gift card to empty cart.
			$this->logger->info( 'Cannot apply gift card: cart total is 0' );
			return 'cart_already_covered';
		}

		$already_applied = array_sum( array_column( $applied_cards, 'amount' ) );
		$remaining_total = max( 0, $cart_total - $already_applied );

		// Gift card balance is already in cents from the API.
		$gift_card_balance = $data['balance'] ?? $data['amount'] ?? 0;

		// Allow partial use of gift card - use the lesser of gift card balance or remaining total.
		$amount_to_use = min( $gift_card_balance, $remaining_total );

		$this->logger->info(
			'Calculated amounts',
			array(
				'calculated_original'     => $calculated_original,
				'stored_original'         => $stored_original,
				'cart_total_cents'        => $cart_total,
				'already_applied_cents'   => $already_applied,
				'remaining_total_cents'   => $remaining_total,
				'gift_card_balance_cents' => $gift_card_balance,
				'amount_to_use_cents'     => $amount_to_use,
				'cart_total_euros'        => $cart_total / 100,
				'remaining_total_euros'   => $remaining_total / 100,
				'gift_card_balance_euros' => $gift_card_balance / 100,
				'amount_to_use_euros'     => $amount_to_use / 100,
			)
		);

		// Check if we can apply any amount at all.
		if ( $remaining_total <= 0 ) {
			$this->logger->info( 'Cart is already fully covered by gift cards' );
			return 'cart_already_covered';
		}

		if ( $amount_to_use > 0 ) {
			$new_card = array(
				'uuid'    => $data['uuid'],
				'code'    => $data['code'],
				'balance' => $data['balance'] ?? $data['amount'] ?? 0,
				'amount'  => $amount_to_use,
			);

			$applied_cards[] = $new_card;

			// Debug logging.
			$this->logger->info(
				'Setting session data',
				array(
					'new_card'      => $new_card,
					'updated_cards' => $applied_cards,
				)
			);

			WC()->session->set( 'leat_gift_cards', $applied_cards );

			// Verify the session was set correctly.
			$verify_session = WC()->session->get( 'leat_gift_cards' );
			$this->logger->info(
				'Session verification',
				array(
					'expected' => $applied_cards,
					'actual'   => $verify_session,
				)
			);

			return true;
		}

		$this->logger->info( 'No remaining balance to apply', array( 'amount_to_use' => $amount_to_use ) );
		return 'no_remaining_balance';
	}

	/**
	 * Remove gift card from session.
	 *
	 * @param string $code The gift card code.
	 * @return void
	 */
	private function remove_gift_card_from_session( $code ): void {
		$applied_cards = WC()->session->get( 'leat_gift_cards', array() );

		foreach ( $applied_cards as $key => $card ) {
			if ( $card['code'] === $code ) {
				unset( $applied_cards[ $key ] );
				break;
			}
		}

		$applied_cards = array_values( $applied_cards );
		WC()->session->set( 'leat_gift_cards', $applied_cards );

		// If no cards remain, clear the original total to allow fresh calculation.
		if ( empty( $applied_cards ) ) {
			WC()->session->__unset( 'leat_original_cart_total' );
		}
	}

	/**
	 * Calculate order totals with gift cards (NEW).
	 *
	 * @param bool      $and_taxes Whether to calculate taxes.
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	public function calculate_order_totals( $and_taxes, $order ): void {
		// Skip if not a regular order.
		if ( ! $this->is_order( $order ) || isset( self::$recalculating_without_cards[ (int) $order->get_id() ] ) ) {
			return;
		}

		// WooCommerce has just rebuilt the total from the order's lines, which undoes the cards:
		// take the recorded cards off again (#309). A rebuild always starts from the lines, so
		// this cannot take them off twice, and a fee another plugin adds with a recalculation
		// after the cards were taken off no longer leaves the order at its full total.
		$record = GiftcardTenderHold::subtraction_of( $order );
		if ( null === $record ) {
			if ( 'checkout' === $this->created_via( $order ) && $this->session_has_cards() ) {
				// Lets the classic checkout tell a rebuilt total from the cart's copied one.
				self::$rebuilt_totals[ (int) $order->get_id() ] = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
			}
		} else {
			$current = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
			$held    = array();
			$free    = array();
			foreach ( $this->tender_hold->get_pending_cards( $order ) as $card ) {
				if ( ! isset( $record['cards'][ $card['card_uuid'] ] ) ) {
					continue;
				}
				$card['amount'] = $record['cards'][ $card['card_uuid'] ];
				if ( $this->tender_hold->held_amount_for_card( $order, $card['card_uuid'] ) > 0 ) {
					// Already debited: an edit to the order never changes what a card was charged.
					$held[] = $card;
				} else {
					$free[] = $card;
				}
			}
			$held_total = array_sum( array_column( $held, 'amount' ) );
			$available  = max( 0, $current - $held_total );
			$cards      = array_merge( $held, $this->cover_rounding_gap( GiftcardTenderHold::allocate( $free, $available ), $available, $record['wanted'] ) );
			$result     = max( 0, $current - array_sum( array_column( $cards, 'amount' ) ) );
			GiftcardTenderHold::record_subtraction( $order, $current, $cards, $result );
			$order->set_total( (string) ( $result / 100 ) );
			return;
		}

		$order_id    = $order->get_id();
		$object_hash = 'obj_' . spl_object_hash( $order );

		// Guard: Check runtime flag to prevent double-subtraction during this request.
		if ( in_array( $order_id, self::$processed_order_ids, true ) || in_array( $object_hash, self::$processed_order_ids, true ) ) {
			$this->logger->info(
				'Gift cards already applied in this request (runtime flag), skipping',
				array(
					'order_id'    => $order_id,
					'object_hash' => $object_hash,
				)
			);
			return;
		}

		// Secondary guard: Check if gift cards were already subtracted (for subsequent edits).
		$already_applied = $order->get_meta( '_leat_gift_cards_total_applied' );

		if ( $already_applied ) {
			// An order from before #309 took its cards off without recording how much. WooCommerce has
			// just rebuilt its total from the lines (the Store API rebuilds a pending order it reuses
			// as the session's draft, for one), which undid the cards: take them off again and record
			// it (#313), as the record branch above does for newer orders. Otherwise the order-pay page
			// shows one total and the payment asks for another.
			$pending  = $this->tender_hold->get_pending_cards( $order );
			$original = $order->get_meta( GiftcardTenderHold::META_ORIGINAL_TOTAL );
			if ( ! empty( $pending ) && '' !== $original && null !== $original
				&& '' === $order->get_meta( GiftcardTenderHold::META_SUBTRACTION )
				&& '' === $order->get_meta( GiftcardTenderHold::META_UNRECORDED_COPY ) ) {
				$current = GiftcardTenderHold::cents( $order->get_total( 'edit' ) );
				$record  = GiftcardTenderHold::record_subtraction( $order, $current, GiftcardTenderHold::allocate( $pending, $current ) );
				$order->set_total( (string) ( $record['result'] / 100 ) );
				// The total as stored before this recalculation: what the order-pay page rendered with
				// when WooCommerce's Store API rebuilds the order after the form (see META_TOTAL_BEFORE_REAPPLY).
				$stored = is_callable( array( $order, 'get_data' ) ) ? $order->get_data() : array();
				if ( isset( $stored['total'] ) && GiftcardTenderHold::cents( $stored['total'] ) !== $record['result'] ) {
					$order->update_meta_data( self::META_TOTAL_BEFORE_REAPPLY, (string) GiftcardTenderHold::cents( $stored['total'] ) );
				}
				$this->logger->info(
					'Order from before #309 rebuilt from its lines; gift cards taken off again and recorded',
					array(
						'order_id' => $order_id,
						'record'   => $record,
					),
					true
				);
				return;
			}

			$this->logger->info(
				'Gift cards already applied (meta flag), skipping calculate_order_totals',
				array(
					'order_id'   => $order_id,
					'flag_value' => $already_applied,
				)
			);
			return;
		}

		// Get gift cards from order meta.
		$gift_cards = $order->get_meta( '_leat_gift_cards_pending' );
		if ( empty( $gift_cards ) ) {
			$gift_cards = $order->get_meta( '_leat_gift_cards_processed' );
		}

		if ( empty( $gift_cards ) ) {
			return;
		}

		// Calculate total gift card amount.
		$gift_card_total = 0;
		if ( is_array( $gift_cards ) ) {
			foreach ( $gift_cards as $gift_card ) {
				if ( is_array( $gift_card ) ) {
					$gift_card_total += ( $gift_card['amount'] ?? 0 );
				}
			}
		}
		$gift_card_total = $gift_card_total / 100;

		$current_total = (float) $order->get_total( 'edit' );
		$new_total     = max( 0, $current_total - $gift_card_total );

		// Reduce order total. Cards still to be debited are recorded, so they are debited for
		// what was taken off; cards already processed are not pending again.
		$pending = $this->tender_hold->get_pending_cards( $order );
		if ( ! empty( $pending ) ) {
			$base      = GiftcardTenderHold::cents( $current_total );
			$record    = GiftcardTenderHold::record_subtraction( $order, $base, GiftcardTenderHold::allocate( $pending, $base ) );
			$new_total = $record['result'] / 100;
		}
		$order->set_total( (string) $new_total );

		// Mark as applied to prevent double-subtraction (both runtime and meta).
		if ( $order_id > 0 ) {
			self::$processed_order_ids[] = $order_id;
		}
		self::$processed_order_ids[] = $object_hash;
		$order->update_meta_data( '_leat_gift_cards_total_applied', true );

		$this->logger->info(
			'Gift cards applied via calculate_order_totals hook',
			array(
				'order_id'         => $order_id,
				'object_hash'      => $object_hash,
				'current_total'    => $current_total,
				'gift_card_amount' => $gift_card_total,
				'new_total'        => $new_total,
				'processed_ids'    => self::$processed_order_ids,
			)
		);
	}

	/**
	 * Get all gift cards from order (NEW helper method).
	 *
	 * @param int $order_id The order ID.
	 * @return array Array of gift cards.
	 */
	private function get_all_gift_cards_from_order( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			$this->logger->warning( 'Order not found', array( 'order_id' => $order_id ) );
			return array();
		}

		// Try to get processed cards first.
		$gift_cards = $order->get_meta( '_leat_gift_cards_processed' );
		$this->logger->debug(
			'Retrieved processed gift cards',
			array(
				'order_id'        => $order_id,
				'processed_cards' => $gift_cards,
				'processed_type'  => gettype( $gift_cards ),
			)
		);

		// If no processed cards, check for pending.
		if ( empty( $gift_cards ) ) {
			$gift_cards = $order->get_meta( '_leat_gift_cards_pending' );
			$this->logger->debug(
				'Retrieved pending gift cards',
				array(
					'order_id'      => $order_id,
					'pending_cards' => $gift_cards,
					'pending_type'  => gettype( $gift_cards ),
				)
			);
		}

		// Ensure gift_cards is an array.
		if ( ! is_array( $gift_cards ) ) {
			// If it's a string, it might be serialized or JSON.
			if ( is_string( $gift_cards ) ) {
				// Try to unserialize or decode JSON.
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Intentional error suppression.
				$decoded = @json_decode( $gift_cards, true );
				if ( is_array( $decoded ) ) {
					$gift_cards = $decoded;
				} else {
					// If not JSON, might be serialized.
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Intentional error suppression, legacy data compatibility.
					$unserialized = @unserialize( $gift_cards );
					if ( is_array( $unserialized ) ) {
						$gift_cards = $unserialized;
					} else {
						// If neither work, default to empty array.
						$gift_cards = array();
					}
				}
			} else {
				$gift_cards = array();
			}
		}

		// Attach the hold state: the live transaction (for refunds) and whether the
		// held value was already returned to the card.
		if ( ! empty( $gift_cards ) && is_array( $gift_cards ) ) {
			$ledger = $this->tender_hold->read_ledger( $order )['cards'];
			foreach ( $gift_cards as &$card ) {
				if ( ! is_array( $card ) || ! isset( $card['card_uuid'] ) || ! isset( $ledger[ $card['card_uuid'] ] ) ) {
					continue;
				}
				$entry = $ledger[ $card['card_uuid'] ];
				if ( empty( $entry['released'] ) && ! empty( $entry['transaction_uuid'] ) ) {
					$card['transaction_uuid'] = $entry['transaction_uuid'];
				} elseif ( ! empty( $entry['released'] ) && GiftcardTenderHold::RELEASE_REASON_REFUND !== ( $entry['release_reason'] ?? null ) ) {
					$card['hold_released'] = true;
				}
			}
			unset( $card );
		}

		return is_array( $gift_cards ) ? $gift_cards : array();
	}

	/**
	 * The live hold transactions of an order, in the legacy transaction shape.
	 *
	 * Released holds (unpaid order, superseded checkout, earlier refund) are
	 * excluded so a refund never reverses a transaction that was already reversed.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, array{card_uuid: string, card_code: string, amount: int, transaction_uuid: string}>
	 */
	private function get_live_hold_transactions( $order ): array {
		$transactions = array();
		foreach ( $this->tender_hold->read_ledger( $order )['cards'] as $uuid => $entry ) {
			if ( ! empty( $entry['released'] ) || empty( $entry['transaction_uuid'] ) ) {
				continue;
			}
			$transactions[] = array(
				'card_uuid'        => $uuid,
				'card_code'        => $entry['card_code'] ?? '',
				'amount'           => (int) $entry['amount'],
				'transaction_uuid' => (string) $entry['transaction_uuid'],
			);
		}

		return $transactions;
	}

	/**
	 * Mask gift card code (NEW helper method).
	 *
	 * @param string $code The gift card code.
	 * @return string Masked code.
	 */
	private function mask_gift_card_code( $code ) {
		// If code is already masked or too short, return as is.
		if ( strpos( $code, 'X' ) !== false || strlen( $code ) < 4 ) {
			return $code;
		}

		// Get last 4 characters.
		$last_four = substr( $code, -4 );

		// Return masked format.
		return 'XXXX-XXXX-XXXX-' . $last_four;
	}

	/**
	 * Handle AJAX refunds for gift cards (NEW - Critical for accounting).
	 *
	 * @return void
	 */
	public function handle_ajax_refund(): void {
		// Check if this is a gift card refund.
		$is_gift_card_refund = isset( $_POST['leat_refund'] ) && 'true' === $_POST['leat_refund'];

		if ( ! $is_gift_card_refund ) {
			return;
		}

		check_ajax_referer( 'order-item', 'security' );

		// This handler runs ahead of WooCommerce's, so it must enforce what WooCommerce does: a nonce is bound to a user, not to a role.
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'error' => __( 'Permission denied.', 'leat-crm' ) ), 403 );
		}

		$order_id      = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$refund_amount = isset( $_POST['refund_amount'] ) ? (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['refund_amount'] ) ) ) : 0.0;
		$order         = wc_get_order( $order_id );
		if ( ! $this->is_order( $order ) ) {
			wp_send_json_error( array( 'error' => __( 'Order not found.', 'leat-crm' ) ), 404 );
		}
		$gift_cards = $this->get_all_gift_cards_from_order( $order_id );

		// IMPORTANT: Temporarily increase order total for refund calculation.
		// This ensures accounting sees the correct amounts.
		$original_order_total = $order->get_total();
		$gift_cards_total     = 0;
		if ( is_array( $gift_cards ) ) {
			foreach ( $gift_cards as $gift_card ) {
				if ( is_array( $gift_card ) ) {
					$gift_cards_total += ( $gift_card['amount'] ?? 0 );
				}
			}
		}
		$gift_cards_total = $gift_cards_total / 100;
		$order->set_total( $original_order_total + $gift_cards_total );
		$order->save();

		try {
			// Process refund transactions.
			$total_refunded = 0;

			foreach ( $this->get_live_hold_transactions( $order ) as $transaction ) {
				if ( $refund_amount <= 0 ) {
					break;
				}

				// Find matching gift card.
				foreach ( $gift_cards as &$card ) {
					if ( ! is_array( $card ) || ! isset( $card['card_uuid'] ) ) {
						continue;
					}

					if ( $card['card_uuid'] === $transaction['card_uuid'] ) {
						$already_refunded    = $card['amount_refunded'] ?? 0;
						$available_to_refund = $transaction['amount'] - $already_refunded;

						if ( $available_to_refund > 0 ) {
							$amount_to_refund = min( $refund_amount * 100, $available_to_refund );

							// Reverse transaction in Leat API.
							try {
								$attempt  = $this->giftcard_repository->attempt_reverse_transaction( $transaction['transaction_uuid'] );
								$reversed = $attempt['transaction'];

								// Null on failure; a successful reversal may legitimately carry an empty body, which is falsy.
								if ( null === $reversed ) {
									$this->note_failed_card_refund( $order, $transaction, (int) round( $amount_to_refund ), $attempt );
								} else {
									$card['amount_refunded'] = $already_refunded + $amount_to_refund;
									$total_refunded         += $amount_to_refund;
									$refund_amount          -= ( $amount_to_refund / 100 );
									$this->tender_hold->record_refund_release( $order, $transaction['card_uuid'], (string) ( $reversed['uuid'] ?? '' ) );

									// Add order note.
									$order->add_order_note(
										sprintf(
											/* translators: %1$s is the gift card code, %2$s is the refund amount. */
											__( 'Gift card %1$s manually refunded: %2$s', 'leat-crm' ),
											$transaction['card_code'],
											wc_price( $amount_to_refund / 100 )
										)
									);
								}
							} catch ( \Exception $e ) {
								$this->logger->error(
									'Failed to reverse gift card transaction',
									array(
										'transaction_uuid' => $transaction['transaction_uuid'],
										'error'            => $e->getMessage(),
									)
								);
							}
						}
						break;
					}
				}
			}

			// Update gift card data WITHOUT creating a WooCommerce refund.
			if ( $total_refunded > 0 ) {
				$order->update_meta_data( '_leat_gift_cards_processed', $gift_cards );
				$order->save();

				$this->logger->info(
					'Gift cards manually refunded',
					array(
						'order_id'       => $order_id,
						'total_refunded' => $total_refunded / 100,
					)
				);
			}
		} finally {
			// ALWAYS restore original order total (no changes to order total for gift card refunds).
			$order->set_total( $original_order_total );
			$order->save();
		}

		wp_send_json_success( array( 'status' => 'refunded' ) );
	}

	/**
	 * Handle refunds.
	 *
	 * @param int $order_id The order ID.
	 * @param int $refund_id The refund ID.
	 * @return void
	 */
	public function handle_refund( $order_id, $refund_id ): void {
		$order  = wc_get_order( $order_id );
		$refund = wc_get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			$this->logger->error(
				'Order or refund not found',
				array(
					'order_id'  => $order_id,
					'refund_id' => $refund_id,
				)
			);
			return;
		}

		// Get all gift cards used in this order.
		$gift_cards = $this->get_all_gift_cards_from_order( $order_id );

		if ( empty( $gift_cards ) ) {
			return;
		}

		// Check if this is a full refund.
		$is_full_refund = false;
		$order_total    = $order->get_total();
		$refund_total   = abs( $refund->get_amount() );

		// Get original order total (before gift cards).
		$original_total = $order->get_meta( '_leat_original_order_total' );
		if ( $original_total ) {
			// This is a full refund if the refund amount equals the customer payment.
			// OR if it's marked as a full refund.
			$is_full_refund = ( abs( $order_total - $refund_total ) < 0.01 );
		}

		// Calculate how much gift card to refund.
		$gift_card_refund_amount = 0;

		if ( $is_full_refund ) {
			// For full refunds, refund all gift cards that were used.
			foreach ( $gift_cards as $gift_card ) {
				if ( is_array( $gift_card ) ) {
					$already_refunded         = $gift_card['amount_refunded'] ?? 0;
					$amount_to_refund         = ( $gift_card['amount'] ?? 0 ) - $already_refunded;
					$gift_card_refund_amount += $amount_to_refund;
				}
			}
		} else {
			// For partial refunds, we need to determine how much of the gift card to refund.
			// This is complex and depends on business logic.
			// For now, we'll skip partial refunds of gift cards.
			return;
		}

		// Process gift card refunds: only holds that still live on the order.
		$total_refunded = 0;

		foreach ( $this->get_live_hold_transactions( $order ) as $transaction ) {

			// Find the corresponding gift card.
			$card_to_refund = null;
			foreach ( $gift_cards as &$card ) {
				if ( is_array( $card ) && isset( $card['card_uuid'] ) &&
					$card['card_uuid'] === $transaction['card_uuid'] ) {
					$card_to_refund = &$card;
					break;
				}
			}

			if ( ! $card_to_refund ) {
				continue;
			}

			// Calculate amount to refund for this card.
			$already_refunded = $card_to_refund['amount_refunded'] ?? 0;
			$to_refund        = ( $card_to_refund['amount'] ?? $transaction['amount'] ) - $already_refunded;

			if ( $to_refund <= 0 ) {
				continue;
			}

			try {
				$attempt              = $this->giftcard_repository->attempt_reverse_transaction( $transaction['transaction_uuid'] );
				$reversed_transaction = $attempt['transaction'];

				// Null on failure; a successful reversal may legitimately carry an empty body, which is falsy.
				if ( null === $reversed_transaction ) {
					$this->note_failed_card_refund( $order, $transaction, (int) $to_refund, $attempt );
				} else {
					$total_refunded += $to_refund;

					// Update the card's refunded amount.
					$card_to_refund['amount_refunded'] = ( $card_to_refund['amount_refunded'] ?? 0 ) + $to_refund;
					$this->tender_hold->record_refund_release( $order, $transaction['card_uuid'], (string) ( $reversed_transaction['uuid'] ?? '' ) );

					// Log the successful refund.
					$order->add_order_note(
						sprintf(
							/* translators: %1$s is the gift card code, %2$s is the refund amount. */
							__( 'Gift card %1$s refunded: %2$s', 'leat-crm' ),
							$transaction['card_code'],
							wc_price( $to_refund / 100 )
						)
					);

					$this->logger->info(
						'Gift card transaction reversed for refund',
						array(
							'order_id'         => $order_id,
							'card_code'        => $transaction['card_code'],
							'transaction_uuid' => $transaction['transaction_uuid'],
							'amount'           => $to_refund,
						),
						true
					);
				}
			} catch ( \Exception $e ) {
				$this->logger->error(
					'Failed to refund gift card transaction',
					array(
						'order_id'  => $order_id,
						'card_code' => $transaction['card_code'],
						'error'     => $e->getMessage(),
					)
				);
			}
		}

		// Save the updated gift cards data with refund amounts.
		if ( $total_refunded > 0 ) {
			$order->update_meta_data( '_leat_gift_cards_processed', $gift_cards );
			$order->save();

			$this->logger->info(
				'Gift cards refunded for order',
				array(
					'order_id'       => $order_id,
					'total_refunded' => $total_refunded,
					'gift_cards'     => $gift_cards,
				)
			);
		}
	}

	/**
	 * Tell the merchant that value paid with a gift card was not confirmed back onto the card.
	 *
	 * Leat only reverses a card's latest transaction, so a refusal usually means the card was used
	 * again after this order. Without a clear answer, such as after a timeout, the value may have
	 * gone back after all. The refund itself still stands.
	 *
	 * @param \WC_Order $order       The order.
	 * @param array     $transaction The live hold transaction.
	 * @param int       $amount      The amount that was not confirmed, in cents.
	 * @param array     $attempt     The result of attempt_reverse_transaction().
	 * @return void
	 */
	private function note_failed_card_refund( $order, array $transaction, int $amount, array $attempt ): void {
		\Leat\Utils\OrderNotes::add_error(
			$order,
			sprintf(
				$attempt['definite_failure']
					/* translators: 1: gift card code, 2: amount. */
					? __( 'Gift card %1$s: %2$s could not be returned to the card automatically. Please check the card in Leat.', 'leat-crm' )
					/* translators: 1: gift card code, 2: amount. */
					: __( 'Gift card %1$s: Leat did not confirm that %2$s went back on the card. Please check the card in Leat.', 'leat-crm' ),
				$transaction['card_code'] ?? '',
				wc_price( $amount / 100 )
			),
			$attempt['error']
		);
	}

	/**
	 * Display gift cards in admin order totals (POSITIVE amounts for admin).
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function display_total_in_admin_order_totals( $order_id ): void {
		$order = wc_get_order( $order_id );

		// Get both pending and processed gift cards.
		$gift_cards     = $this->get_all_gift_cards_from_order( $order_id );
		$original_total = $order->get_meta( '_leat_original_order_total' );

		// Debug logging.
		$this->logger->info(
			'Admin display gift cards',
			array(
				'order_id'            => $order_id,
				'gift_cards'          => $gift_cards,
				'original_total'      => $original_total,
				'gift_cards_empty'    => empty( $gift_cards ),
				'gift_cards_is_array' => is_array( $gift_cards ),
			)
		);

		if ( empty( $gift_cards ) || ! is_array( $gift_cards ) ) {
			return;
		}

		// Calculate totals - these will be shown as POSITIVE amounts.
		$gift_cards_total        = 0;
		$gift_cards_refund_total = 0;

		foreach ( $gift_cards as $gift_card ) {
			if ( is_array( $gift_card ) ) {
				if ( ! empty( $gift_card['hold_released'] ) ) {
					continue; // Returned to the card: not paid with.
				}
				$gift_cards_total        += ( $gift_card['amount'] ?? 0 );
				$gift_cards_refund_total += ( $gift_card['amount_refunded'] ?? 0 );
			}
		}

		$gift_cards_total        = $gift_cards_total / 100;
		$gift_cards_refund_total = $gift_cards_refund_total / 100;

		// Get payment date if order was paid.
		$gift_card_payment_date = null;
		if ( $order->get_date_paid() ) {
			$gift_card_payment_date = $order->get_date_paid()->date_i18n( get_option( 'date_format' ) );
		}

		// Calculate order total before gift cards.
		$order_total_before_cards = $order->get_total() + $gift_cards_total;
		?>
		<!-- Order Total Row (Full amount before gift cards) -->
		<tr>
			<td class="label"><?php esc_html_e( 'Order Total', 'leat-crm' ); ?>:</td>
			<td width="1%"></td>
			<td class="total">
				<?php echo wp_kses_post( wc_price( $order_total_before_cards, array( 'currency' => $order->get_currency() ) ) ); ?>
			</td>
		</tr>

		<!-- Gift Card Payment Section with Visual Separator -->
		<tr>
			<td colspan="3">
				<table class="wc-order-totals" style="border-top: 1px solid #999; margin-top:12px; padding-top:12px; width: 100%;">
					<tr>
						<td class="<?php echo $gift_cards_refund_total ? 'label' : 'label label-highlight'; ?>">
							<?php esc_html_e( 'Paid', 'leat-crm' ); ?>:
						</td>
						<td width="1%"></td>
						<td class="total">
							<?php echo wp_kses_post( wc_price( $gift_cards_total, array( 'currency' => $order->get_currency() ) ) ); ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>

		<!-- Payment Method and Date -->
		<tr>
			<td>
				<span class="description">
					<?php
					if ( $gift_card_payment_date ) {
						echo esc_html(
							sprintf(
								/* translators: %1$s is the payment date, %2$s is the payment method. */
								__( '%1$s via %2$s', 'leat-crm' ),
								$gift_card_payment_date,
								'Leat Gift Cards'
							)
						);
					} else {
						echo esc_html__( 'via Leat Gift Cards', 'leat-crm' );
					}
					?>
				</span>
			</td>
			<td colspan="2"></td>
		</tr>

		<!-- Individual Gift Card Breakdown - POSITIVE VALUES IN ADMIN! -->
		<?php foreach ( $gift_cards as $gift_card ) : ?>
		<tr class="gift-card">
			<td class="label">
				<?php echo esc_html( __( 'Gift Card', 'leat-crm' ) ); ?>
				<small>(<?php echo esc_html( $this->mask_gift_card_code( $gift_card['card_code'] ) ); ?>)</small>:
			</td>
			<td width="1%"></td>
			<td class="total">
				<?php
				// IMPORTANT: POSITIVE VALUE - No minus sign!
				echo wp_kses_post( wc_price( $gift_card['amount'] / 100, array( 'currency' => $order->get_currency() ) ) );
				if ( ! empty( $gift_card['hold_released'] ) ) {
					echo ' <small>(' . esc_html__( 'returned to card', 'leat-crm' ) . ')</small>';
				}
				?>
			</td>
		</tr>
		<?php endforeach; ?>

		<!-- Refund Display if Applicable -->
		<?php if ( $gift_cards_refund_total > 0 ) : ?>
		<tr>
			<td class="label refunded-total"><?php esc_html_e( 'Refunded', 'leat-crm' ); ?>:</td>
			<td width="1%"></td>
			<td class="total refunded-total">
				-<?php echo wp_kses_post( wc_price( $gift_cards_refund_total, array( 'currency' => $order->get_currency() ) ) ); ?>
			</td>
		</tr>
		<?php endif; ?>

		<tr class="leat-order-totals"></tr>
		<?php
	}

	/**
	 * Display gift cards in refund overview (admin).
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	public function display_gift_cards_in_refund_overview( $order_id ): void {
		$order = wc_get_order( $order_id );

		// Only show refund option if gift cards have been processed.
		if ( ! $order->get_meta( '_leat_gift_cards_processing_complete' ) ) {
			return;
		}

		$gift_cards = $this->get_all_gift_cards_from_order( $order_id );

		if ( empty( $gift_cards ) || ! is_array( $gift_cards ) ) {
			return;
		}

		// Check if there are any transactions to refund.
		$transactions = $order->get_meta( '_leat_gift_card_transaction', false );
		if ( empty( $transactions ) ) {
			return;
		}

		$available_to_refund = 0;
		$already_refunded    = 0;

		foreach ( $gift_cards as $gift_card ) {
			if ( is_array( $gift_card ) && empty( $gift_card['hold_released'] ) ) {
				$available_to_refund += ( $gift_card['amount'] ?? 0 );
				$already_refunded    += ( $gift_card['amount_refunded'] ?? 0 );
			}
		}

		$available_to_refund -= $already_refunded;

		if ( $available_to_refund <= 0 ) {
			return;
		}
		?>
		<tr>
			<td class="label"><?php esc_html_e( 'Gift Cards Available to Refund', 'leat-crm' ); ?>:</td>
			<td width="1%"></td>
			<td class="total">
				<?php echo wp_kses_post( wc_price( $available_to_refund / 100 ) ); ?>
				<button type="button" class="button button-small refund-gift-cards"
					data-order-id="<?php echo esc_attr( $order_id ); ?>"
					data-amount="<?php echo esc_attr( $available_to_refund / 100 ); ?>"
					onclick="if(confirm('<?php esc_attr_e( 'Are you sure you want to refund the gift cards?', 'leat-crm' ); ?>')) { jQuery(this).prop('disabled', true).text('<?php esc_attr_e( 'Processing...', 'leat-crm' ); ?>'); jQuery.post(ajaxurl, { action: 'woocommerce_refund_line_items', order_id: <?php echo absint( $order_id ); ?>, leat_refund: 'true', refund_amount: <?php echo esc_js( $available_to_refund / 100 ); ?>, security: '<?php echo esc_js( wp_create_nonce( 'order-item' ) ); ?>' }, function() { location.reload(); }); }">
					<?php esc_html_e( 'Refund Gift Cards', 'leat-crm' ); ?>
				</button>
			</td>
		</tr>
		<?php
	}

	/**
	 * Resolve the order being edited from the add_meta_boxes hook arguments.
	 *
	 * WordPress passes a WP_Post on the classic order screen; WooCommerce passes
	 * a WC_Order on the HPOS order screen.
	 *
	 * @param mixed $post_or_order Post or order passed to the add_meta_boxes hook.
	 * @return \WC_Order|null
	 */
	private function resolve_meta_box_order( $post_or_order ): ?\WC_Order {
		if ( is_a( $post_or_order, 'WC_Order' ) ) {
			return $post_or_order;
		}
		if ( $post_or_order instanceof \WP_Post ) {
			$order = wc_get_order( $post_or_order->ID );
			return is_a( $order, 'WC_Order' ) ? $order : null;
		}
		return null;
	}

	/**
	 * Add gift cards meta box to order page.
	 *
	 * @param string $post_type     The post type / screen id (from add_meta_boxes).
	 * @param mixed  $post_or_order  The post (classic) or order (HPOS) being edited.
	 * @return void
	 */
	public function add_gift_cards_meta_box( $post_type = '', $post_or_order = null ): void {
		// "Gift Cards Applied" lists gift cards redeemed as payment on the order.
		// Only register it when such cards exist, otherwise every order shows an
		// empty "No gift cards were used for this order." box.
		$order = $this->resolve_meta_box_order( $post_or_order );
		if ( ! $order || empty( $this->get_all_gift_cards_from_order( $order->get_id() ) ) ) {
			return;
		}

		// Support for legacy post-based orders.
		add_meta_box(
			'leat_gift_cards_details',
			__( 'Gift Cards Applied', 'leat-crm' ),
			array( $this, 'render_gift_cards_meta_box' ),
			'shop_order',
			'normal',
			'high'
		);

		// Support for HPOS (High Performance Order Storage).
		$screen = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		if ( $screen && 'shop_order' !== $screen ) {
			add_meta_box(
				'leat_gift_cards_details',
				__( 'Gift Cards Applied', 'leat-crm' ),
				array( $this, 'render_gift_cards_meta_box_hpos' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render gift cards meta box for HPOS.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	public function render_gift_cards_meta_box_hpos( $order ): void {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			return;
		}

		$order_id = $order->get_id();
		$this->render_gift_cards_content( $order_id );
	}

	/**
	 * Render gift cards meta box for legacy orders.
	 *
	 * @param \WP_Post $post The post object.
	 * @return void
	 */
	public function render_gift_cards_meta_box( $post ): void {
		$order_id = $post->ID;
		$this->render_gift_cards_content( $order_id );
	}

	/**
	 * Render gift cards content (shared by both legacy and HPOS).
	 *
	 * @param int $order_id The order ID.
	 * @return void
	 */
	private function render_gift_cards_content( $order_id ): void {
		$gift_cards = $this->get_all_gift_cards_from_order( $order_id );

		if ( empty( $gift_cards ) ) {
			echo '<p>' . esc_html__( 'No gift cards were used for this order.', 'leat-crm' ) . '</p>';
			return;
		}

		// Display gift cards in a simple table format if template doesn't exist.
		?>
		<table class="widefat" style="width: 100%;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Gift Card Code', 'leat-crm' ); ?></th>
					<th><?php esc_html_e( 'Amount Used', 'leat-crm' ); ?></th>
					<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $gift_cards as $card ) :
					if ( ! is_array( $card ) ) {
						continue;
					}
					?>
				<tr>
					<td><?php echo esc_html( $card['card_code'] ?? 'N/A' ); ?></td>
					<td>
						<?php
						$amount   = ( $card['amount'] ?? 0 ) / 100;
						$refunded = ( $card['amount_refunded'] ?? 0 ) / 100;
						echo wp_kses_post( wc_price( $amount ) );
						if ( $refunded > 0 ) {
							/* translators: %s is the refunded amount. */
							echo ' <span style="color: #999;">(' . sprintf( esc_html__( '%s refunded', 'leat-crm' ), wp_kses_post( wc_price( $refunded ) ) ) . ')</span>';
						}
						?>
					</td>
					<td>
						<?php
						$has_refund = ! empty( $card['amount_refunded'] ) && $card['amount_refunded'] > 0;
						if ( $has_refund ) :
							?>
							<span style="color: #c77800;">↻ <?php esc_html_e( 'Refunded', 'leat-crm' ); ?></span>
						<?php elseif ( ! empty( $card['hold_released'] ) ) : ?>
							<span style="color: #c77800;">↻ <?php esc_html_e( 'Returned to card', 'leat-crm' ); ?></span>
						<?php elseif ( ! empty( $card['transaction_uuid'] ) ) : ?>
							<span style="color: green;">✓ <?php esc_html_e( 'Processed', 'leat-crm' ); ?></span>
						<?php else : ?>
							<span style="color: orange;"><?php esc_html_e( 'Pending', 'leat-crm' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Add gift card column to orders list.
	 *
	 * @param array $columns The existing columns.
	 * @return array Modified columns.
	 */
	public function add_gift_card_column( $columns ) {
		$columns['gift_cards'] = __( 'Gift Cards', 'leat-crm' );
		return $columns;
	}

	/**
	 * Display gift card column content.
	 *
	 * @param string $column The column name.
	 * @param int    $post_id The post ID.
	 * @return void
	 */
	public function display_gift_card_column( $column, $post_id ): void {
		if ( 'gift_cards' === $column ) {
			$gift_cards = $this->get_all_gift_cards_from_order( $post_id );
			if ( ! empty( $gift_cards ) && is_array( $gift_cards ) ) {
				$count = count( $gift_cards );
				$total = 0;
				foreach ( $gift_cards as $gift_card ) {
					if ( is_array( $gift_card ) ) {
						$total += ( $gift_card['amount'] ?? 0 );
					}
				}
				$total = $total / 100;
				echo '<span class="dashicons dashicons-tickets-alt" style="color: #007cba;"></span> ';
				printf(
					// translators: %1$d is the number of gift cards, %2$s is the total amount.
					esc_html( _n( '%1$d card (%2$s)', '%1$d cards (%2$s)', $count, 'leat-crm' ) ),
					esc_html( $count ),
					wp_kses_post( wc_price( $total ) )
				);
			} else {
				echo '&ndash;';
			}
		}
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @return void
	 */
	public function enqueue_scripts(): void {
		if ( ! is_checkout() ) {
			return;
		}

		// Get the plugin directory URL from the main plugin file.
		$plugin_url      = plugin_dir_url( dirname( dirname( __DIR__ ) ) ) . 'leat-crm.php';
		$plugin_base_url = dirname( $plugin_url ) . '/';

		wp_enqueue_script(
			'leat-gift-cards',
			$plugin_base_url . 'assets/js/gift-cards.js',
			array( 'jquery' ),
			'1.0.0',
			true
		);

		wp_localize_script(
			'leat-gift-cards',
			'leat_gift_cards',
			array(
				'nonce'               => wp_create_nonce( 'wp_rest' ),
				'store_api_namespace' => 'leat-giftcards',
				'i18n'                => array(
					'invalid_code'          => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ),
					'not_found'             => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_not_found_message' ) ),
					'checking'              => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_checking_balance_text' ) ),
					'error'                 => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_generic_error_message' ) ),
					'success_message'       => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_success_message' ) ),
					'apply_button_text'     => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_apply_button_text' ) ),
					'applied_section_title' => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_applied_section_title' ) ),
					'balance_text'          => TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_balance_text' ) ),
				),
			)
		);

		wp_enqueue_style(
			'leat-gift-cards',
			$plugin_base_url . 'assets/css/gift-cards.css',
			array(),
			'1.0.0'
		);
	}

	/**
	 * AJAX handler for adding gift card to session.
	 *
	 * @return void
	 */
	public function ajax_add_gift_card_to_session(): void {
		// Verify nonce.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated server-side below.
		$gift_card_data = isset( $_POST['gift_card_data'] ) ? wp_unslash( $_POST['gift_card_data'] ) : array();

		if ( empty( $gift_card_data ) || ! is_array( $gift_card_data ) || ! isset( $gift_card_data['code'] ) || ! is_string( $gift_card_data['code'] ) ) {
			wp_send_json_error( TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_data_message' ) ) );
			return;
		}

		// IMPORTANT: Re-validate the gift card server-side, don't trust frontend data.
		$validated_data = $this->check_gift_card_balance( sanitize_text_field( $gift_card_data['code'] ) );

		if ( is_wp_error( $validated_data ) ) {
			wp_send_json_error( $validated_data->get_error_message() );
			return;
		}

		// Debug logging.
		$this->logger->info(
			'AJAX: Adding gift card to session after validation',
			array(
				'uuid' => $validated_data['uuid'] ?? '',
			)
		);

		$result = $this->add_gift_card_to_session_from_data( $validated_data );

		if ( 'already_applied' === $result ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_already_applied_message' ) ) );
		} elseif ( 'no_remaining_balance' === $result ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_exceeds_total_message' ) ) );
		} elseif ( 'cart_already_covered' === $result ) {
			wp_send_json_error( __( 'Your cart is already fully covered by gift cards', 'leat-crm' ) );
		} elseif ( true === $result ) {
			// Get the updated gift card data to return to frontend.
			$applied_cards   = WC()->session->get( 'leat_gift_cards', array() );
			$last_added_card = end( $applied_cards );

			// Add formatted prices for frontend display.
			if ( $last_added_card ) {
				$last_added_card['amount_formatted']  = wc_price( $last_added_card['amount'] / 100 );
				$last_added_card['balance_formatted'] = wc_price( ( $last_added_card['balance'] ?? $last_added_card['amount'] ?? 0 ) / 100 );
			}

			// Debug logging.
			$this->logger->info(
				'AJAX: Gift card added successfully',
				array(
					'applied_cards'   => $applied_cards,
					'last_added_card' => $last_added_card,
					'session_data'    => WC()->session->get( 'leat_gift_cards' ),
				)
			);

			wp_send_json_success( $last_added_card );
		} else {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_unable_to_apply_message' ) ) );
		}
	}

	/**
	 * AJAX handler for removing gift card from session.
	 *
	 * @return void
	 */
	public function ajax_remove_gift_card_from_session(): void {
		// Verify nonce.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

		if ( empty( $code ) ) {
			wp_send_json_error( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_invalid_code_message' ) ) );
			return;
		}

		$this->remove_gift_card_from_session( $code );
		wp_send_json_success( \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'giftcard_removed_message' ) ) );
	}

	/**
	 * AJAX handler for getting applied gift cards from session.
	 *
	 * @return void
	 */
	public function ajax_get_applied_gift_cards(): void {
		// Verify nonce.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_die( 'Security check failed' );
		}

		$applied_cards = WC()->session->get( 'leat_gift_cards', array() );

		// Add formatted prices for frontend display.
		foreach ( $applied_cards as &$card ) {
			// What the card pays now: the cart may have changed (e.g. a coupon) since it was added.
			$card['amount_formatted']  = wc_price( ( $card['amount_used'] ?? $card['amount'] ) / 100 );
			$card['balance_formatted'] = wc_price( ( $card['balance'] ?? $card['amount'] ?? 0 ) / 100 );
		}

		// Debug logging.
		$this->logger->info(
			'AJAX: Getting applied gift cards',
			array(
				'applied_cards' => $applied_cards,
			)
		);

		wp_send_json_success( $applied_cards );
	}

	/**
	 * Destroy cart session data (NEW - Session cleanup).
	 *
	 * @return void
	 */
	public function destroy_cart_session(): void {
		// Clear gift card session data.
		if ( WC()->session ) {
			WC()->session->__unset( self::SESSION_CARDS );
			WC()->session->__unset( self::SESSION_ORIGINAL_TOTAL );
			WC()->session->__unset( self::SESSION_HOLD_ORDER_ID );
		}
	}

	/**
	 * Revalidate the applied gift cards before the classic checkout creates an order.
	 *
	 * Every problem becomes an error notice, which stops the checkout so the
	 * customer sees the corrected total before placing the order again.
	 *
	 * @return void
	 */
	public function revalidate_gift_card_balances(): void {
		foreach ( $this->revalidate_session_gift_cards() as $message ) {
			wc_add_notice( $message, 'error' );
		}
	}

	/**
	 * Revalidate the applied gift cards before the Store API (Blocks) takes payment.
	 *
	 * @param \WC_Order $order  The order being validated.
	 * @param \WP_Error $errors Validation errors to add to.
	 * @return void
	 */
	public function validate_gift_cards_before_store_api_payment( $order, $errors ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		if ( ! $errors instanceof \WP_Error ) {
			return;
		}

		foreach ( $this->revalidate_session_gift_cards() as $message ) {
			$errors->add( 'leat_gift_card_changed', $message );
		}

		// The order may take a rounding cent more off a card than the cart showed (#312), counted
		// against the balance the session remembered. Check it against the balance just read, so a
		// card spent down to the cart's amount is refused clearly here instead of at the debit.
		$record = $this->is_order( $order ) ? GiftcardTenderHold::subtraction_in_effect( $order ) : null;
		if ( null === $record || $errors->has_errors() ) {
			return;
		}
		foreach ( WC()->session->get( self::SESSION_CARDS, array() ) as $card ) {
			$recorded = (int) ( $record['cards'][ (string) $card['uuid'] ] ?? 0 );
			if ( isset( $card['balance'] ) && $recorded > (int) $card['balance'] ) {
				$errors->add(
					'leat_gift_card_changed',
					sprintf(
						/* translators: %s: masked gift card code. */
						__( 'Gift card %s no longer has enough balance to cover your whole order. Please review your order and place it again.', 'leat-crm' ),
						$this->mask_gift_card_code( (string) $card['code'] )
					)
				);
			}
		}
	}

	/**
	 * Check every applied card against its live balance and correct the session.
	 *
	 * The balance a card can still give this checkout is its live balance plus
	 * what this session's own unpaid order already holds on it. A card that lost
	 * value is applied for less, a card without value (or no longer valid) is
	 * removed, and each such change is reported so it is never silent.
	 *
	 * @return string[] Customer-facing messages, one per change; empty when nothing changed.
	 */
	private function revalidate_session_gift_cards(): array {
		$cards = WC()->session->get( self::SESSION_CARDS, array() );

		if ( empty( $cards ) ) {
			return array();
		}

		$original_total = WC()->session->get( self::SESSION_ORIGINAL_TOTAL );
		if ( $original_total ) {
			$this->update_amount_used_per_gift_card_for_order_total( (float) $original_total );
			$cards = WC()->session->get( self::SESSION_CARDS, array() );
		}

		$messages    = array();
		$has_changes = false;
		$applied     = array();
		foreach ( $cards as $card ) {
			$applied[ $card['code'] ] = (int) ( $card['amount_used'] ?? $card['amount'] );
		}

		foreach ( $cards as $index => $card ) {
			$masked = $this->mask_gift_card_code( $card['code'] );

			// Re-check the card via the API.
			$current_giftcard = $this->giftcard_repository->find_by_hash( $card['code'] );

			$invalid = ! $current_giftcard
				|| ( isset( $current_giftcard['active'] ) && false === $current_giftcard['active'] );

			if ( ! $invalid && isset( $current_giftcard['expiration_date'] ) && $current_giftcard['expiration_date'] instanceof \DateTime ) {
				$expiration_date = $current_giftcard['expiration_date']->getTimestamp();
				$invalid         = $expiration_date && $expiration_date < time();
			}

			if ( $invalid ) {
				// Generic wording on purpose: do not reveal why the card is invalid.
				/* translators: %s is the masked gift card code. */
				$messages[] = sprintf( __( 'Gift card %s is no longer valid and was removed from your order.', 'leat-crm' ), $masked );
				unset( $cards[ $index ] );
				$has_changes = true;
				$this->log_card_dropped( $card, 'invalid' );
				continue;
			}

			$available = (int) $current_giftcard['amount'] + $this->session_held_amount_for_card( (string) $card['uuid'] );

			if ( $available <= 0 ) {
				/* translators: %s is the masked gift card code. */
				$messages[] = sprintf( __( 'Gift card %s has no remaining balance and was removed from your order.', 'leat-crm' ), $masked );
				unset( $cards[ $index ] );
				$has_changes = true;
				$this->log_card_dropped( $card, 'no_balance' );
				continue;
			}

			if ( ! isset( $card['balance'] ) || (int) $card['balance'] !== $available ) {
				$cards[ $index ]['balance'] = $available;
				$has_changes                = true;
			}
		}

		if ( ! $has_changes ) {
			return array();
		}

		$cards = array_values( $cards );
		WC()->session->set( self::SESSION_CARDS, $cards );

		if ( empty( $cards ) ) {
			WC()->session->__unset( self::SESSION_ORIGINAL_TOTAL );
		} elseif ( $original_total ) {
			$this->update_amount_used_per_gift_card_for_order_total( (float) $original_total );
			$cards = WC()->session->get( self::SESSION_CARDS, array() );
		}

		foreach ( $cards as $card ) {
			$now_applied = (int) ( $card['amount_used'] ?? $card['amount'] );
			// Any change matters, in either direction: applying more gift card value
			// lowers what the gateway charges, which the customer must see first.
			if ( isset( $applied[ $card['code'] ] ) && $now_applied !== $applied[ $card['code'] ] ) {
				$messages[] = sprintf(
					/* translators: 1: masked gift card code, 2: amount now applied. */
					__( 'The available balance of gift card %1$s changed: %2$s is now applied to your order. Please review your total and place the order again.', 'leat-crm' ),
					$this->mask_gift_card_code( $card['code'] ),
					wp_strip_all_tags( wc_price( $now_applied / 100 ) )
				);
				$this->logger->warning(
					'Gift card applied amount changed after balance revalidation',
					array(
						'card_code' => $card['code'],
						'before'    => $applied[ $card['code'] ],
						'after'     => $now_applied,
					),
					true
				);
			}
		}

		// Recalculate the cart so the customer sees the corrected total.
		WC()->cart->calculate_totals();

		return $messages;
	}

	/**
	 * Log that a card dropped out of the checkout.
	 *
	 * @param array  $card   The session card.
	 * @param string $reason Why it was dropped.
	 * @return void
	 */
	private function log_card_dropped( array $card, string $reason ): void {
		$this->logger->warning(
			'Gift card removed from checkout during revalidation',
			array(
				'card_code' => $card['code'],
				'amount'    => $card['amount_used'] ?? $card['amount'],
				'reason'    => $reason,
			),
			true
		);
	}

	/**
	 * Update gift card balance in session.
	 *
	 * @param string $code The gift card code.
	 * @param int    $new_balance The new balance in cents.
	 * @return void
	 */
	private function update_gift_card_balance_in_session( $code, $new_balance ): void {
		$applied_cards = WC()->session->get( 'leat_gift_cards', array() );

		foreach ( $applied_cards as &$card ) {
			if ( $card['code'] === $code ) {
				$card['balance'] = $new_balance;
				// Recalculate amount to use.
				$cart_total      = WC()->cart->get_total( 'edit' ) * 100;
				$already_applied = 0;
				foreach ( $applied_cards as $other_card ) {
					if ( $other_card['code'] !== $code ) {
						$already_applied += $other_card['amount'];
					}
				}
				$remaining_total = max( 0, $cart_total - $already_applied );
				$card['amount']  = min( $new_balance, $remaining_total );
				break;
			}
		}

		WC()->session->set( 'leat_gift_cards', $applied_cards );
	}

	/**
	 * Register Store API update callback for WooCommerce Blocks.
	 *
	 * This allows the Blocks checkout to trigger cart recalculation when gift cards are added/removed.
	 *
	 * @return void
	 */
	public function register_store_api_update_callback(): void {
		// Check if the Store API is available.
		if ( ! class_exists( 'Automattic\WooCommerce\StoreApi\StoreApi' ) ) {
			$this->logger->info( 'Store API not available, skipping registration' );
			return;
		}

		try {
			// Use the ExtendSchema class to register the update callback.
			$extend = \Automattic\WooCommerce\StoreApi\StoreApi::container()->get(
				\Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema::class
			);

			$extend->register_update_callback(
				array(
					'namespace' => 'leat-giftcards',
					'callback'  => function ( $data ) {
						// The frontend sends { action: "refresh" } to trigger a cart recalculation.
						// We don't need to do anything here - the cart will automatically recalculate.
						// when WooCommerce processes this callback.
						if ( isset( $data['action'] ) && 'refresh' === $data['action'] ) {
							// Force cart recalculation.
							if ( WC()->cart ) {
								WC()->cart->calculate_totals();
							}

							$this->logger->info( 'Store API cart refresh triggered by gift card action' );
						}
					},
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Failed to register Store API update callback',
				array( 'error' => $e->getMessage() )
			);
		}
	}
}
