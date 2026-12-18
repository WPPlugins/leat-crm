<?php
/**
 * Order points display.
 *
 * Tells a customer how many credits an order earned, on the order-received page
 * and on My Account > View order.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Settings;
use Leat\Utils\TranslatedText;

/**
 * Shows "You earned N credits on this order" once the order's credits are issued, and
 * nothing before that.
 *
 * Classic templates are covered by `woocommerce_order_details_after_order_table`, which
 * both the thank-you page and the My Account order view fire. Block themes render the
 * order-confirmation blocks instead, so the same message is appended to the
 * `woocommerce/order-confirmation-totals` block through a `render_block_*` filter. A
 * page that fires both renders the message only once per order.
 *
 * The message only states what the order synchronization stored on the order, so a page
 * view never calls Leat. An order without issued credits shows nothing: it may predate the
 * store's connection or the customer's membership, or its sync may have failed, and a
 * promise of future credits could not be kept (docs/shopify-parity-decisions.md).
 */
class OrderPointsDisplay {

	/**
	 * Setting that turns the message on and off.
	 */
	public const SETTING_ID = 'order_points_display';

	/**
	 * Order meta: credits awarded by the order synchronization.
	 */
	public const META_POINTS_AWARDED = '_leat_points_awarded';

	/**
	 * Order meta: set once the order's credits are issued.
	 */
	public const META_CREDITS_ISSUED = '_leat_earn_rule_credit_transaction_uuid';

	/**
	 * Order meta: the earned points Leat has taken back since the award (refunds, cancellations, edits).
	 */
	public const META_POINTS_TAKEN_BACK = '_leat_points_taken_back';

	/**
	 * Order meta: set when Leat took back points without saying how many.
	 */
	public const META_TAKEN_BACK_UNKNOWN = '_leat_points_taken_back_unknown';

	/**
	 * The message state.
	 */
	public const STATE_EARNED = 'earned';

	/**
	 * Order statuses whose credits are not coming (or were taken back).
	 */
	private const SILENT_STATUSES = array( 'cancelled', 'failed', 'refunded', 'trash', 'draft', 'checkout-draft' );

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Order IDs the message has been rendered for during this request.
	 *
	 * @var array<int, bool>
	 */
	private $rendered = array();

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Classic thank-you page and My Account > View order.
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_for_classic_order' ), 20 );
		// Block themes: the order-confirmation blocks.
		add_filter( 'render_block_woocommerce/order-confirmation-totals', array( $this, 'append_to_confirmation_block' ), 20 );
	}

	/**
	 * Whether the message is switched on.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( self::SETTING_ID )
			&& 'off' !== $this->settings->get_setting_value_by_id( 'plugin_enable' );
	}

	/**
	 * Print the message under the order details table.
	 *
	 * @param \WC_Order|mixed $order The order.
	 * @return void
	 */
	public function render_for_classic_order( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Output is escaped inside render_html().
		echo $this->render_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add the message to the order-confirmation totals block.
	 *
	 * WooCommerce renders the block empty when the visitor may not see the order (a guest
	 * order past its grace period without email verification, another customer's order),
	 * so an empty block gets nothing. When it may, the block fires
	 * `woocommerce_order_details_after_order_table` itself, and the once-per-order guard
	 * keeps the message from appearing twice.
	 *
	 * @param string $content The block's HTML.
	 * @return string
	 */
	public function append_to_confirmation_block( $content ) {
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			return $content;
		}

		$order = $this->get_confirmation_order();

		if ( ! $order ) {
			return $content;
		}

		return $content . $this->render_html( $order );
	}

	/**
	 * The order the order-received page is showing, if the visitor may see it.
	 *
	 * Mirrors what WooCommerce itself requires: the order key from the URL, or being the
	 * order's customer.
	 *
	 * @return \WC_Order|null
	 */
	private function get_confirmation_order(): ?\WC_Order {
		$order_id = absint( get_query_var( 'order-received' ) );

		if ( ! $order_id ) {
			return null;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( is_string( $key ) && '' !== $key && $order->key_is_valid( $key ) ) {
			return $order;
		}

		$user_id = get_current_user_id();

		if ( $user_id && (int) $order->get_user_id() === $user_id ) {
			return $order;
		}

		return null;
	}

	/**
	 * The message's HTML, or an empty string when there is nothing to say.
	 *
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	public function render_html( \WC_Order $order ): string {
		if ( isset( $this->rendered[ $order->get_id() ] ) ) {
			return '';
		}

		$text = $this->get_message( $order );

		if ( null === $text ) {
			return '';
		}

		$this->rendered[ $order->get_id() ] = true;

		if ( function_exists( 'wp_register_style' ) ) {
			wp_register_style( 'leat-order-points', false, array(), defined( 'LEAT_VERSION' ) ? LEAT_VERSION : '1' );
			wp_enqueue_style( 'leat-order-points' );
			wp_add_inline_style( 'leat-order-points', self::inline_css() );
		}

		$link = '';

		// The dashboard tab is a My Account page, so only a logged-in customer can open it.
		if ( is_user_logged_in() && function_exists( 'wc_get_account_endpoint_url' ) ) {
			$link = sprintf(
				' <a class="leat-order-points__link" href="%1$s">%2$s</a>',
				esc_url( wc_get_account_endpoint_url( 'leat-dashboard' ) ),
				esc_html__( 'View your rewards', 'leat-crm' )
			);
		}

		$html = sprintf(
			'<div class="leat-order-points" role="status"><p class="leat-order-points__text">%1$s%2$s</p></div>',
			esc_html( $text ),
			$link
		);

		/**
		 * Filters the order points message HTML.
		 *
		 * @param string    $html  The HTML.
		 * @param string    $text  The message text.
		 * @param \WC_Order $order The order.
		 */
		return (string) apply_filters( 'leat_order_points_html', $html, $text, $order );
	}

	/**
	 * The message for an order, or null when nothing should be shown.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null
	 */
	public function get_message( \WC_Order $order ): ?string {
		if ( ! $this->is_enabled() ) {
			return null;
		}

		$result = $this->resolve( $order );

		if ( null === $result ) {
			return null;
		}

		$credits_name = TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'credits_name' ) );

		/* translators: 1: number of credits, 2: name of the credits (for example "points"). */
		$format = __( 'You earned %1$s %2$s on this order.', 'leat-crm' );

		/**
		 * Filters the order points message text.
		 *
		 * @param string    $text   The message.
		 * @param array     $result The state ('earned') and the credits.
		 * @param \WC_Order $order  The order.
		 */
		return (string) apply_filters( 'leat_order_points_message', sprintf( $format, number_format_i18n( $result['credits'] ), $credits_name ), $result, $order );
	}

	/**
	 * The credits the order earned, from what its synchronization stored.
	 *
	 * Never calls Leat. An order whose credits were not issued shows nothing, whatever its
	 * status: it may predate the store's connection or the customer's membership, or its
	 * sync may have failed, so there is no promise of credits to make.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{state: string, credits: int}|null
	 */
	private function resolve( \WC_Order $order ): ?array {
		if ( $order->has_status( self::SILENT_STATUSES ) ) {
			return null;
		}

		if ( '' === (string) $order->get_meta( self::META_CREDITS_ISSUED ) ) {
			return null;
		}

		// How many points were taken back is not known, so no figure would be right.
		if ( '' !== (string) $order->get_meta( self::META_TAKEN_BACK_UNKNOWN ) ) {
			return null;
		}

		// What the order still earns: the award minus what Leat took back since.
		$earned = (int) $order->get_meta( self::META_POINTS_AWARDED ) - (int) $order->get_meta( self::META_POINTS_TAKEN_BACK );

		return $earned > 0 ? array(
			'state'   => self::STATE_EARNED,
			'credits' => $earned,
		) : null;
	}

	/**
	 * The points the order still holds in Leat: the award minus what Leat confirmed it took back.
	 *
	 * @param \WC_Order $order The order.
	 * @return int|null Null when no award was recorded or a take-back's size is unknown.
	 */
	public static function points_still_held( \WC_Order $order ): ?int {
		if ( '' === (string) $order->get_meta( self::META_CREDITS_ISSUED ) || '' !== (string) $order->get_meta( self::META_TAKEN_BACK_UNKNOWN ) ) {
			return null;
		}

		$awarded = $order->get_meta( self::META_POINTS_AWARDED );
		if ( '' === (string) $awarded || ! is_numeric( $awarded ) ) {
			return null;
		}

		return max( 0, (int) $awarded - (int) $order->get_meta( self::META_POINTS_TAKEN_BACK ) );
	}

	/**
	 * Remember earned points Leat took back from the order, for the message.
	 *
	 * Sets the order's meta; the caller saves the order.
	 *
	 * @param \WC_Order $order  The order.
	 * @param mixed     $points The points Leat reported for the return (negative or positive), or null when it said nothing.
	 * @return void
	 */
	public static function record_taken_back( \WC_Order $order, $points ): void {
		if ( ! is_numeric( $points ) ) {
			$order->update_meta_data( self::META_TAKEN_BACK_UNKNOWN, 'yes' );

			return;
		}

		$taken_back = (int) $order->get_meta( self::META_POINTS_TAKEN_BACK ) + abs( (int) $points );
		$order->update_meta_data( self::META_POINTS_TAKEN_BACK, (string) $taken_back );
	}

	/**
	 * Remember the earned points a confirmed return took back, from Leat's answer.
	 *
	 * Only a points transaction (the type compared case-insensitively) moved points; any other
	 * result took none back. Sets the order's meta; the caller saves the order.
	 *
	 * @param \WC_Order $order  The order.
	 * @param mixed     $result The formatted return response.
	 * @return void
	 */
	public static function record_return_result( \WC_Order $order, $result ): void {
		if ( ! is_array( $result ) || ! isset( $result['result'] ) || ! is_array( $result['result'] ) ) {
			return;
		}

		if ( 'points_transaction' !== strtolower( (string) ( $result['result']['type'] ?? '' ) ) ) {
			return;
		}

		$data = isset( $result['result']['data'] ) && is_array( $result['result']['data'] ) ? $result['result']['data'] : array();
		self::record_taken_back( $order, $data['points'] ?? null );
	}

	/**
	 * Styles for the message, loaded only on pages that show it.
	 *
	 * @return string
	 */
	private static function inline_css(): string {
		return '.leat-order-points{margin:1.5em 0;padding:1em 1.25em;border:1px solid #b7dfc3;border-radius:6px;background:#eefaf1;color:#14532d}'
			. '.leat-order-points__text{margin:0}'
			. '.leat-order-points__link{color:inherit;font-weight:600;text-decoration:underline;white-space:nowrap}';
	}
}
