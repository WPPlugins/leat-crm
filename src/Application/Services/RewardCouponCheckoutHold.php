<?php
/**
 * Keeps a reward coupon with the customer's own unpaid order.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCOrders;
use Leat\Utils\OrderNotes;

/**
 * A Leat reward coupon can be used once. WooCommerce counts the unpaid order a checkout
 * leaves behind (a held coupon, or a recorded use once the order is pending) against that
 * limit, so when the customer comes back to the cart from an unfinished payment it
 * removed the reward from their own order's cart, and the reward product stayed at full
 * price.
 *
 * For reward coupons only, and only for the order in this customer's own session:
 *
 * - The cart keeps the coupon while that order is genuinely unpaid, and an unchanged cart
 *   resumes the same order with its discount. The order's own hold or recorded use is not
 *   counted against it, the way WooCommerce's Store API skips an order's recorded use.
 * - A changed cart creates a new order, and the reward moves to it: it is taken off the
 *   unpaid order (its hold released or its use given back, the total recalculated) so the
 *   coupon is never held by, or paid on, two orders.
 * - An order that is no longer genuinely unpaid (a payment or transaction recorded, on hold,
 *   processing, completed) keeps its reward, and the new checkout is refused with a notice
 *   that names it.
 * - A payment that still arrives for the order the reward moved off (a second tab, a bank
 *   app) is flagged on that order and parks it on hold for review. The coupon is never put
 *   back on it.
 *
 * Every other session, customer and coupon is counted exactly as WooCommerce counts it.
 *
 * Runs whether or not the store is connected to Leat: issued reward coupons are used at
 * checkout either way.
 */
class RewardCouponCheckoutHold {

	/**
	 * Order meta in which WooCommerce keeps the coupon hold keys: coupon ID => coupon meta key.
	 */
	private const HELD_KEYS_META = '_coupon_held_keys';

	/**
	 * Orders the reward moved off during this classic checkout request, for the note that
	 * names the new order once it exists.
	 *
	 * @var array<int, array<int, string>> Order ID => moved coupon codes.
	 */
	private $moved_this_request = array();

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'woocommerce_coupon_get_usage_limit', array( $this, 'filter_usage_limit' ), 10, 2 );
		add_filter( 'woocommerce_coupon_error', array( $this, 'name_order_with_reward' ), 10, 3 );

		// Classic checkout.
		add_action( 'woocommerce_resume_order', array( $this, 'release_resumed_order_hold' ), 10, 1 );
		add_filter( 'woocommerce_create_order', array( $this, 'move_rewards_for_classic_checkout' ), 5, 1 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'note_classic_move' ), 10, 1 );

		// Store API (blocks) checkout.
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'handle_store_api_order' ), 5, 1 );

		// A payment for an order whose reward moved.
		add_action( 'woocommerce_pre_payment_complete', array( $this, 'flag_late_payment' ), 10, 1 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'flag_late_paid_status' ), 10, 4 );
		add_action( 'woocommerce_before_pay_action', array( $this, 'accept_repriced_payment' ), 10, 1 );
	}

	/**
	 * Don't count the session order's own hold or use of its reward coupon against it.
	 *
	 * Only in the view context, which WooCommerce's validation and hold use. The edit
	 * context and the coupon's stored limit are untouched.
	 *
	 * @param mixed      $limit  The usage limit.
	 * @param \WC_Coupon $coupon The coupon.
	 * @return mixed
	 */
	public function filter_usage_limit( $limit, $coupon ) {
		if ( (int) $limit <= 0 || ! $coupon instanceof \WC_Coupon || ! self::is_reward_coupon( $coupon ) ) {
			return $limit;
		}

		$order = $this->own_session_order_with( $coupon, array( self::class, 'is_genuinely_unpaid' ) );
		if ( ! $order ) {
			return $limit;
		}

		if ( $order->get_recorded_coupon_usage_counts() ) {
			// The order's use is already counted; WooCommerce neither checks nor holds it again.
			return 0;
		}

		if ( null !== $this->live_held_key( $order, (int) $coupon->get_id() ) ) {
			// One of the holds counted is this order's own.
			return (int) $limit + 1;
		}

		return $limit;
	}

	/**
	 * Name the order that has the reward when the coupon is refused because it is used.
	 *
	 * @param string     $message The error message.
	 * @param int        $code    The WooCommerce coupon error code.
	 * @param \WC_Coupon $coupon  The coupon.
	 * @return string
	 */
	public function name_order_with_reward( $message, $code, $coupon ) {
		if ( ! $coupon instanceof \WC_Coupon || ! self::is_reward_coupon( $coupon ) ) {
			return $message;
		}

		$code = (int) $code;

		if ( \WC_Coupon::E_WC_COUPON_INVALID_REMOVED === $code ) {
			// The cart's removal notice: keep the reason when it is ours.
			$reason = (string) $coupon->get_error_message();
			$order  = $this->own_session_order_with( $coupon, array( self::class, 'keeps_reward' ) );

			return $order && self::already_used_message( $order ) === $reason ? $reason : $message;
		}

		$usage_codes = array(
			\WC_Coupon::E_WC_COUPON_USAGE_LIMIT_REACHED,
			\WC_Coupon::E_WC_COUPON_USAGE_LIMIT_COUPON_STUCK,
			\WC_Coupon::E_WC_COUPON_USAGE_LIMIT_COUPON_STUCK_GUEST,
		);
		if ( ! in_array( $code, $usage_codes, true ) ) {
			return $message;
		}

		// Only an order that still keeps the reward; a cancelled or refunded one isn't named.
		$order = $this->own_session_order_with( $coupon, array( self::class, 'keeps_reward' ) );
		if ( ! $order ) {
			return $message;
		}

		return self::already_used_message( $order );
	}

	/**
	 * Release the resumed order's own reward holds before WooCommerce holds the coupons again.
	 *
	 * Otherwise the order would hold its reward twice, and the second hold would fail once
	 * the old one is counted.
	 *
	 * @param int $order_id The resumed order.
	 * @return void
	 */
	public function release_resumed_order_hold( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || ! $this->is_own_order( $order ) ) {
			return;
		}

		if ( $this->release_reward_holds( $order ) ) {
			$order->save();
		}
	}

	/**
	 * Before a classic checkout creates a new order, take the cart's rewards off the
	 * session's earlier unpaid order, or refuse when that order keeps them.
	 *
	 * Runs on the `woocommerce_create_order` filter, so the value is passed through.
	 *
	 * @param mixed $order_id An order ID a plugin created instead, or null.
	 * @return mixed
	 * @throws \Exception When an earlier order keeps the reward; WooCommerce shows the message.
	 */
	public function move_rewards_for_classic_checkout( $order_id ) {
		if ( $order_id || ! $this->has_session() || ! WC()->cart ) {
			return $order_id;
		}

		// The order WooCommerce is about to resume keeps its reward. Same test as
		// WC_Checkout::create_order().
		$resumed_id = absint( WC()->session->get( 'order_awaiting_payment' ) );
		$resumed    = $resumed_id ? wc_get_order( $resumed_id ) : null;
		if ( ! ( $resumed instanceof \WC_Order && $resumed->has_cart_hash( WC()->cart->get_cart_hash() ) && $resumed->has_status( array( 'pending', 'failed' ) ) ) ) {
			$resumed_id = 0;
		}

		foreach ( $this->move_rewards_off_session_orders( $resumed_id, 0 ) as $moved_id => $codes ) {
			$this->moved_this_request[ $moved_id ] = $codes;
		}

		return $order_id;
	}

	/**
	 * Note, on the orders a classic checkout took the reward off, which order has it now.
	 *
	 * @param \WC_Order $order The new order.
	 * @return void
	 */
	public function note_classic_move( $order ): void {
		if ( ! $order instanceof \WC_Order || array() === $this->moved_this_request ) {
			return;
		}

		foreach ( $this->moved_this_request as $moved_id => $codes ) {
			$moved = wc_get_order( $moved_id );
			if ( $moved instanceof \WC_Order ) {
				$this->note_move( $moved, $codes, $order );
			}
		}

		$this->moved_this_request = array();
	}

	/**
	 * Store API checkout: release a resumed order's own reward holds, or move the cart's
	 * rewards off the session's earlier unpaid order to this new one.
	 *
	 * @param \WC_Order $order The order being checked out.
	 * @return void
	 * @throws \Exception When an earlier order keeps the reward: a Store API RouteException, whose message the customer sees.
	 */
	public function handle_store_api_order( $order ): void {
		if ( ! $order instanceof \WC_Order || ! $this->has_session() || ! WC()->cart ) {
			return;
		}

		$order_id = (int) $order->get_id();

		if ( absint( WC()->session->get( 'store_api_draft_order' ) ) === $order_id ) {
			// The session's draft order, resumed.
			if ( $this->is_own_order( $order ) && $this->release_reward_holds( $order ) ) {
				$order->save();
			}
			return;
		}

		try {
			$moved = $this->move_rewards_off_session_orders( $order_id, $order_id );
		} catch ( \Exception $e ) {
			if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
				// The Store API shows a RouteException's message to the customer.
				$e = new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'leat_reward_on_another_order', esc_html( $e->getMessage() ), 409 ); // @phpstan-ignore-line -- Store API classes are not part of the analysed stubs.
			}
			throw $e; // @phpstan-ignore-line -- See above.
		}

		foreach ( $moved as $moved_id => $codes ) {
			$moved_order = wc_get_order( $moved_id );
			if ( $moved_order instanceof \WC_Order ) {
				$this->note_move( $moved_order, $codes, $order );
			}
		}
	}

	/**
	 * A payment completes for an order whose reward moved: flag it and park it on hold.
	 *
	 * The customer started paying while the order still had the reward (a second tab, a
	 * bank app), so the payment may not cover its recalculated total.
	 *
	 * @param int $order_id The order.
	 * @return void
	 */
	public function flag_late_payment( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || ! $this->flag_if_moved( $order ) ) {
			return;
		}

		add_filter(
			'woocommerce_payment_complete_order_status',
			static function ( $status, $completed_order_id ) use ( $order_id ) {
				return (int) $completed_order_id === (int) $order_id ? 'on-hold' : $status;
			},
			10,
			2
		);
	}

	/**
	 * An order whose reward moved is set to a paid status another way: flag it.
	 *
	 * @param int            $order_id The order.
	 * @param string         $from     Previous status.
	 * @param string         $to       New status.
	 * @param \WC_Order|null $order    The order.
	 * @return void
	 */
	public function flag_late_paid_status( $order_id, $from, $to, $order = null ): void {
		$paid_statuses = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array( 'processing', 'completed' );
		if ( ! in_array( $to, $paid_statuses, true ) ) {
			return;
		}

		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( $order instanceof \WC_Order ) {
			$this->flag_if_moved( $order );
		}
	}

	/**
	 * The customer pays an order whose reward moved on its payment page, which charges the
	 * current total: that payment covers the order, so it is not flagged.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	public function accept_repriced_payment( $order ): void {
		if ( ! $order instanceof \WC_Order || ! $order->get_meta( WCOrders::REWARD_MOVED, true ) ) {
			return;
		}

		$order->delete_meta_data( WCOrders::REWARD_MOVED );
		$order->save();
	}

	/**
	 * Take the cart's reward coupons off the session's other orders.
	 *
	 * @param int $keep_id      An order to leave alone (the order WooCommerce resumes or is checking out).
	 * @param int $new_order_id The order the rewards move to, when it exists.
	 * @return array<int, array<int, string>> Order ID => coupon codes taken off it.
	 * @throws \Exception When one of those orders keeps its reward; the message names it.
	 */
	private function move_rewards_off_session_orders( int $keep_id, int $new_order_id ): array {
		$cart_codes = array();
		foreach ( WC()->cart->get_applied_coupons() as $code ) {
			$coupon = new \WC_Coupon( $code );
			if ( $coupon->get_id() && self::is_reward_coupon( $coupon ) ) {
				$cart_codes[] = wc_strtolower( (string) $code );
			}
		}
		if ( array() === $cart_codes ) {
			return array();
		}

		$moved = array();
		foreach ( $this->session_order_ids() as $previous_id ) {
			if ( $previous_id === $keep_id || $previous_id === $new_order_id ) {
				continue;
			}

			$previous = wc_get_order( $previous_id );
			if ( ! $previous instanceof \WC_Order || ! $this->is_own_order( $previous ) ) {
				continue;
			}

			$shared = array_values( array_intersect( $cart_codes, self::coupon_codes( $previous ) ) );
			if ( array() === $shared ) {
				continue;
			}

			if ( self::is_genuinely_unpaid( $previous ) ) {
				$this->take_rewards_off( $previous, $shared );
				$moved[ $previous_id ] = $shared;
				continue;
			}

			if ( self::keeps_reward( $previous ) ) {
				// The earlier order keeps its reward. Take the coupon out of the cart (its
				// reward product goes with it) and tell the customer which order has it.
				foreach ( $shared as $code ) {
					WC()->cart->remove_coupon( $code );
				}
				WC()->cart->calculate_totals();

				throw new \Exception( esc_html( self::already_used_message( $previous ) ) );
			}

			// A cancelled, failed, trashed or refunded order: WooCommerce already gave the
			// use back or still counts it, and its own usage limit decides.
		}

		return $moved;
	}

	/**
	 * Take reward coupons off an unpaid order: release its hold or give back its recorded
	 * use, remove the coupon lines, recalculate, and mark the order.
	 *
	 * @param \WC_Order          $order The unpaid order.
	 * @param array<int, string> $codes Lowercased coupon codes.
	 * @return void
	 */
	private function take_rewards_off( \WC_Order $order, array $codes ): void {
		$total_before = (string) $order->get_total();
		$recorded     = (bool) $order->get_recorded_coupon_usage_counts();

		foreach ( $codes as $code ) {
			$coupon_id = (int) wc_get_coupon_id_by_code( $code );
			if ( $coupon_id ) {
				$this->release_hold( $order, $coupon_id );
			}
		}

		if ( $recorded ) {
			// WooCommerce gives the recorded use back and recalculates.
			foreach ( $order->get_items( 'coupon' ) as $item ) {
				if ( $item instanceof \WC_Order_Item_Coupon && in_array( wc_strtolower( $item->get_code() ), $codes, true ) ) {
					$order->remove_coupon( $item->get_code() );
				}
			}
		} else {
			// No use was recorded, so there is none to give back.
			foreach ( $order->get_items( 'coupon' ) as $item_id => $item ) {
				if ( $item instanceof \WC_Order_Item_Coupon && in_array( wc_strtolower( $item->get_code() ), $codes, true ) ) {
					$order->remove_item( $item_id );
				}
			}
			$order->recalculate_coupons();
		}

		$order->update_meta_data(
			WCOrders::REWARD_MOVED,
			array(
				'codes'        => $codes,
				'total_before' => $total_before,
				'moved_at'     => time(),
			)
		);
		$order->save();
	}

	/**
	 * Note on the order the reward moved off which order has it now.
	 *
	 * @param \WC_Order          $moved     The order the reward moved off.
	 * @param array<int, string> $codes     The coupon codes.
	 * @param \WC_Order          $new_order The order that has it now.
	 * @return void
	 */
	private function note_move( \WC_Order $moved, array $codes, \WC_Order $new_order ): void {
		$marker = $moved->get_meta( WCOrders::REWARD_MOVED, true );
		if ( is_array( $marker ) ) {
			$marker['new_order_id'] = (int) $new_order->get_id();
			$moved->update_meta_data( WCOrders::REWARD_MOVED, $marker );
		}

		OrderNotes::add_warning(
			$moved,
			sprintf(
				/* translators: 1: coupon code(s), 2: order number. */
				__( 'The reward coupon %1$s moved from this unpaid order to order #%2$s, when the customer checked out again with a changed cart. This order\'s total no longer includes the reward.', 'leat-crm' ),
				implode( ', ', array_map( 'strtoupper', $codes ) ),
				$new_order->get_order_number()
			)
		);
		$moved->save();
	}

	/**
	 * Flag an order whose reward moved, once.
	 *
	 * @param \WC_Order $order The order a payment arrived for.
	 * @return bool Whether it was flagged now.
	 */
	private function flag_if_moved( \WC_Order $order ): bool {
		$marker = $order->get_meta( WCOrders::REWARD_MOVED, true );
		if ( ! is_array( $marker ) || '' !== (string) $order->get_meta( WCOrders::REWARD_MOVED_LATE_PAYMENT, true ) ) {
			return false;
		}

		$codes = isset( $marker['codes'] ) && is_array( $marker['codes'] ) ? $marker['codes'] : array();

		OrderNotes::add_error(
			$order,
			sprintf(
				/* translators: %s: coupon code(s). */
				__( 'A payment arrived for this order after its reward coupon %s moved to a newer order from the same customer. The payment may not cover this order\'s current total; check it before fulfilling.', 'leat-crm' ),
				implode( ', ', array_map( 'strtoupper', array_map( 'strval', $codes ) ) )
			)
		);
		$order->update_meta_data( WCOrders::REWARD_MOVED_LATE_PAYMENT, (string) time() );
		$order->save();

		return true;
	}

	/**
	 * Release the order's holds on its reward coupons.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool Whether a hold was released (the order needs saving).
	 */
	private function release_reward_holds( \WC_Order $order ): bool {
		$released = false;
		foreach ( self::coupon_codes( $order ) as $code ) {
			$coupon = new \WC_Coupon( $code );
			if ( $coupon->get_id() && self::is_reward_coupon( $coupon ) ) {
				$released = $this->release_hold( $order, (int) $coupon->get_id() ) || $released;
			}
		}

		return $released;
	}

	/**
	 * Release one coupon's hold placed by this order. The caller saves the order.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $coupon_id The coupon.
	 * @return bool Whether the order had a hold for the coupon.
	 */
	private function release_hold( \WC_Order $order, int $coupon_id ): bool {
		$keys = $order->get_meta( self::HELD_KEYS_META, true );
		if ( ! is_array( $keys ) || ! isset( $keys[ $coupon_id ] ) ) {
			return false;
		}

		$coupon = new \WC_Coupon( $coupon_id );
		$coupon->delete_meta_data( (string) $keys[ $coupon_id ] );
		$coupon->save_meta_data();

		// Update rather than delete the meta, even when no key is left: on a resume
		// WooCommerce then writes the new holds through its own copy of the order,
		// which updates this same meta row.
		unset( $keys[ $coupon_id ] );
		$order->update_meta_data( self::HELD_KEYS_META, $keys );

		return true;
	}

	/**
	 * The coupon meta key of this order's hold on the coupon, while it is live.
	 *
	 * @param \WC_Order $order     The order.
	 * @param int       $coupon_id The coupon.
	 * @return string|null
	 */
	private function live_held_key( \WC_Order $order, int $coupon_id ): ?string {
		$keys = $order->get_meta( self::HELD_KEYS_META, true );
		$key  = is_array( $keys ) && isset( $keys[ $coupon_id ] ) ? (string) $keys[ $coupon_id ] : '';

		return self::is_live_hold( $coupon_id, $key ) ? $key : null;
	}

	/**
	 * Whether a hold key still holds a use of the coupon: not expired and still stored.
	 *
	 * @param int    $coupon_id The coupon.
	 * @param string $key       The hold's meta key.
	 * @return bool
	 */
	private static function is_live_hold( int $coupon_id, string $key ): bool {
		// WooCommerce names a hold _coupon_held_{expiry timestamp}_{random}.
		if ( ! preg_match( '/^_coupon_held_(\d+)_/', $key, $matches ) || (int) $matches[1] <= time() ) {
			return false;
		}

		return metadata_exists( 'post', $coupon_id, $key );
	}

	/**
	 * The session's own order that carries the coupon and matches.
	 *
	 * @param \WC_Coupon $coupon  The coupon.
	 * @param callable   $matches Called with each order; the first that passes is returned.
	 * @return \WC_Order|null
	 */
	private function own_session_order_with( \WC_Coupon $coupon, callable $matches ): ?\WC_Order {
		if ( ! $this->has_session() || ! get_current_user_id() ) {
			return null;
		}

		$owner_id = (int) $coupon->get_meta( '_leat_user_id', true );
		if ( $owner_id && get_current_user_id() !== $owner_id ) {
			return null;
		}

		$code = wc_strtolower( (string) $coupon->get_code() );

		foreach ( $this->session_order_ids() as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof \WC_Order || ! $this->is_own_order( $order ) || ! in_array( $code, self::coupon_codes( $order ), true ) ) {
				continue;
			}

			if ( ! $matches( $order ) ) {
				continue;
			}

			return $order;
		}

		return null;
	}

	/**
	 * The orders this session is checking out: the classic order awaiting payment and the
	 * Store API draft order.
	 *
	 * @return array<int, int>
	 */
	private function session_order_ids(): array {
		if ( ! $this->has_session() ) {
			return array();
		}

		$ids = array(
			absint( WC()->session->get( 'order_awaiting_payment' ) ),
			absint( WC()->session->get( 'store_api_draft_order' ) ),
		);

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Whether the order belongs to the logged-in customer.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private function is_own_order( \WC_Order $order ): bool {
		$user_id = get_current_user_id();

		return $user_id > 0 && (int) $order->get_customer_id() === $user_id;
	}

	/**
	 * Whether a customer session is loaded.
	 *
	 * @return bool
	 */
	private function has_session(): bool {
		return function_exists( 'WC' ) && WC()->session instanceof \WC_Session;
	}

	/**
	 * Whether the order is still an unpaid checkout: waiting for its first payment, with no
	 * payment or transaction recorded.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public static function is_genuinely_unpaid( \WC_Order $order ): bool {
		if ( '' !== (string) $order->get_transaction_id() || $order->get_date_paid() ) {
			return false;
		}

		if ( $order->has_status( 'checkout-draft' ) ) {
			return true;
		}

		return $order->has_status( array( 'pending', 'failed' ) ) && $order->needs_payment();
	}

	/**
	 * Whether an order that is not genuinely unpaid still keeps its reward coupons, so
	 * another order must not use them.
	 *
	 * It does when it is paid or on hold, a payment is recorded, or its coupon use is
	 * counted or held. A cancelled, failed or trashed order doesn't: WooCommerce gave its
	 * use back. Nor does a refunded one: WooCommerce still counts its use, and its own
	 * usage limit refuses the coupon.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public static function keeps_reward( \WC_Order $order ): bool {
		if ( self::is_genuinely_unpaid( $order ) ) {
			// It can move to the new order instead.
			return false;
		}

		/** This filter is documented in WooCommerce's wc_update_coupon_usage_counts(). */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External hook.
		$gave_back = (array) apply_filters( 'woocommerce_update_coupon_usage_invalid_statuses', array( 'cancelled', 'failed', 'trash' ) );
		if ( $order->has_status( array_merge( $gave_back, array( 'refunded' ) ) ) ) {
			return false;
		}

		$paid_statuses = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array( 'processing', 'completed' );
		if ( $order->has_status( array_merge( $paid_statuses, array( 'on-hold' ) ) ) ) {
			return true;
		}

		if ( '' !== (string) $order->get_transaction_id() || $order->get_date_paid() || $order->get_recorded_coupon_usage_counts() ) {
			return true;
		}

		$keys = $order->get_meta( self::HELD_KEYS_META, true );
		foreach ( is_array( $keys ) ? $keys : array() as $coupon_id => $key ) {
			if ( self::is_live_hold( (int) $coupon_id, (string) $key ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the coupon was issued for a Leat reward.
	 *
	 * @param \WC_Coupon $coupon The coupon.
	 * @return bool
	 */
	public static function is_reward_coupon( \WC_Coupon $coupon ): bool {
		return 'true' === (string) $coupon->get_meta( '_leat_spend_rule_coupon', true );
	}

	/**
	 * The order's coupon codes, lowercased.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int, string>
	 */
	private static function coupon_codes( \WC_Order $order ): array {
		return array_map( 'wc_strtolower', array_map( 'strval', $order->get_coupon_codes() ) );
	}

	/**
	 * The notice for a reward another order of this customer keeps.
	 *
	 * @param \WC_Order $order The order with the reward.
	 * @return string
	 */
	private static function already_used_message( \WC_Order $order ): string {
		return sprintf(
			/* translators: %s: order number. */
			__( 'This reward is already used on order #%s.', 'leat-crm' ),
			$order->get_order_number()
		);
	}
}
