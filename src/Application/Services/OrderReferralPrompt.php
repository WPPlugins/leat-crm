<?php
/**
 * Referral prompt on the order-received page.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Settings;
use Leat\Utils\TranslatedText;

/**
 * Invites a customer who just ordered to share their referral link, using the store's
 * existing "Referrals" texts. Its button has its own label, because it copies rather than shares.
 *
 * This renders a hidden shell and takes no Leat dependency, so the order-received page can
 * neither wait on Leat nor break because of it. The browser asks the existing contact route
 * once the page has loaded and reveals the prompt only when a referral code comes back.
 *
 * Classic templates are covered by `woocommerce_order_details_after_order_table`. Block
 * themes render the order-confirmation blocks, so the same shell is appended to the
 * `woocommerce/order-confirmation-totals` block. A page that fires both renders it once.
 */
class OrderReferralPrompt {

	/**
	 * Setting that turns the prompt on and off.
	 */
	public const SETTING_ID = 'order_referral_prompt';

	/**
	 * Script handle, registered by the build from the package of the same name.
	 */
	private const SCRIPT_HANDLE = 'leat-order-referral-prompt';

	/**
	 * Order statuses after which inviting someone to share would be out of place.
	 */
	private const SILENT_STATUSES = array( 'cancelled', 'failed', 'refunded', 'trash', 'draft', 'checkout-draft' );

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Order IDs the prompt has been rendered for during this request.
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
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_for_classic_order' ), 30 );
		add_filter( 'render_block_woocommerce/order-confirmation-totals', array( $this, 'append_to_confirmation_block' ), 30 );
	}

	/**
	 * Whether the prompt is switched on.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( self::SETTING_ID )
			&& 'off' !== $this->settings->get_setting_value_by_id( 'plugin_enable' );
	}

	/**
	 * Print the prompt under the order details table.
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
	 * Add the prompt to the order-confirmation totals block.
	 *
	 * WooCommerce renders the block empty when the visitor may not see the order.
	 *
	 * @param string $content The block's HTML.
	 * @return string
	 */
	public function append_to_confirmation_block( $content ) {
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			return $content;
		}

		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );

		return $order instanceof \WC_Order ? $content . $this->render_html( $order ) : $content;
	}

	/**
	 * Whether this visitor should get the prompt on this page for this order.
	 *
	 * Only the logged-in customer who placed the order, on its order-received page. The
	 * classic hook also fires on My Account > View order, which this leaves out.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function should_show( \WC_Order $order ): bool {
		if ( ! $this->is_enabled() || absint( get_query_var( 'order-received' ) ) !== (int) $order->get_id() ) {
			return false;
		}

		$user_id = get_current_user_id();

		return $user_id > 0
			&& (int) $order->get_user_id() === $user_id
			&& ! in_array( $order->get_status(), self::SILENT_STATUSES, true );
	}

	/**
	 * The prompt's hidden shell, or an empty string when it doesn't apply.
	 *
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	public function render_html( \WC_Order $order ): string {
		if ( isset( $this->rendered[ $order->get_id() ] ) || ! $this->should_show( $order ) ) {
			return '';
		}

		$this->rendered[ $order->get_id() ] = true;

		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_register_style( 'leat-order-referral', false, array(), defined( 'LEAT_VERSION' ) ? LEAT_VERSION : '1' );
		wp_enqueue_style( 'leat-order-referral' );
		wp_add_inline_style( 'leat-order-referral', self::inline_css() );

		$title = $this->text( 'dashboard_referrals_link_title' );

		return sprintf(
			'<section class="leat-order-referral" data-leat-order-referral data-rest-url="%1$s" data-nonce="%2$s" data-home-url="%3$s" data-copied="%4$s" hidden>'
				. '<h3 class="leat-order-referral__title">%5$s</h3>'
				. '<p class="leat-order-referral__text">%6$s</p>'
				. '<div class="leat-order-referral__row">'
				. '<input class="leat-order-referral__link" type="text" readonly aria-label="%5$s" value="" />'
				. '<button class="leat-order-referral__copy button wp-element-button" type="button">%7$s</button>'
				. '</div>'
				. '<span class="leat-order-referral__status" role="status"></span>'
				. '</section>',
			esc_url( rest_url( 'leat/v1/contact' ) ),
			esc_attr( wp_create_nonce( 'wp_rest' ) ),
			esc_url( untrailingslashit( home_url() ) ),
			esc_attr( $this->text( 'dashboard_referrals_copied' ) ),
			esc_html( $title ),
			esc_html( $this->text( 'dashboard_referrals_description' ) ),
			esc_html__( 'Copy link', 'leat-crm' )
		);
	}

	/**
	 * One of the store's referral texts.
	 *
	 * @param string $setting_id Setting ID.
	 * @return string
	 */
	private function text( string $setting_id ): string {
		return (string) TranslatedText::get_text( $this->settings->get_setting_value_by_id( $setting_id ) );
	}

	/**
	 * The prompt's styles.
	 *
	 * @return string
	 */
	private static function inline_css(): string {
		return '.leat-order-referral{margin:1.5em 0;padding:1em 1.25em;border:1px solid #d5d9e0;border-radius:6px}'
			. '.leat-order-referral[hidden]{display:none}'
			. '.leat-order-referral__title{margin:0 0 .25em;font-size:1.1em}'
			. '.leat-order-referral__text{margin:0 0 .75em}'
			. '.leat-order-referral__row{display:flex;flex-wrap:wrap;gap:.5em}'
			. '.leat-order-referral__link{flex:1 1 14em;min-width:0}'
			. '.leat-order-referral__status{display:block;margin-top:.4em;font-size:.9em}';
	}
}
