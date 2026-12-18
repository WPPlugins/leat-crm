<?php
/**
 * Out-of-stock gift card prompt.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCProducts;
use Leat\Settings;

/**
 * Suggests a gift card on the page of a product that is out of stock.
 *
 * The merchant picks one gift card product (setting `giftcard_out_of_stock_product`);
 * empty means the feature is off and nothing changes on the storefront.
 *
 * Where the prompt is rendered:
 * - Classic themes: `woocommerce_single_product_summary`, right after the add-to-cart area.
 *   Used for simple products and for variable products whose variations are all out of stock.
 * - Block themes: a `render_block_*` filter on the add-to-cart form block, which is the
 *   block that holds the stock message. The same product renders the prompt only once.
 * - Variable products with some variations in stock: the prompt is appended to the
 *   variation's own `availability_html`. WooCommerce swaps that HTML in when a variation is
 *   selected and its AJAX variation lookup returns it too, so no extra JavaScript is needed.
 */
class GiftcardOutOfStockPrompt {

	/**
	 * Setting that holds the gift card product ID. Empty = off.
	 */
	public const SETTING_ID = 'giftcard_out_of_stock_product';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Product IDs the prompt has been printed for during this request.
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
		// Classic themes.
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_for_classic_product' ), 31 );
		// Block themes.
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'append_to_block' ), 20, 3 );
		// Variable products: the selected variation.
		add_filter( 'woocommerce_available_variation', array( $this, 'append_to_variation' ), 20, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
	}

	/**
	 * The chosen gift card product ID, or 0 when the feature is off.
	 *
	 * @return int
	 */
	private function get_target_id(): int {
		return absint( $this->settings->get_setting_value_by_id( self::SETTING_ID ) );
	}

	/**
	 * Whether the prompt may be shown on this product's page.
	 *
	 * This only answers "may we suggest a gift card here"; whether the product is out of
	 * stock is decided by the caller, which knows whether it is looking at a product or a variation.
	 *
	 * @param \WC_Product|mixed $product The product whose page is shown (the parent for a variation).
	 * @return bool
	 */
	public function should_show( $product ): bool {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		// Gift cards work without the loyalty UI, so `plugin_enable` is deliberately not checked.
		$target_id = $this->get_target_id();

		if ( $target_id <= 0 || $target_id === (int) $product->get_id() ) {
			return false;
		}

		// Never suggest a gift card on a gift card page.
		if ( self::is_giftcard( $product ) ) {
			return false;
		}

		return null !== $this->get_target();
	}

	/**
	 * Whether a gift card is chosen and can be bought right now, so the prompt can appear on some product page.
	 *
	 * @return bool
	 */
	public function has_available_target(): bool {
		return null !== $this->get_target();
	}

	/**
	 * The chosen gift card product, if it can be bought right now.
	 *
	 * Unpublished, deleted, no longer a gift card, or out of stock itself: no prompt.
	 *
	 * @return \WC_Product|null
	 */
	private function get_target(): ?\WC_Product {
		$target_id = $this->get_target_id();

		if ( $target_id <= 0 || 'publish' !== get_post_status( $target_id ) ) {
			return null;
		}

		$target = wc_get_product( $target_id );

		if ( ! $target instanceof \WC_Product || ! self::is_giftcard( $target ) || ! $target->is_in_stock() ) {
			return null;
		}

		return $target;
	}

	/**
	 * Whether a product is a Leat gift card product.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	private static function is_giftcard( \WC_Product $product ): bool {
		return $product->is_type( WCProducts::GIFTCARD_TYPE )
			|| '' !== (string) $product->get_meta( '_leat_giftcard_program_uuid', true );
	}

	/**
	 * Print the prompt on a classic single product page.
	 *
	 * @return void
	 */
	public function render_for_classic_product(): void {
		// Block themes: WooCommerce replays this hook while it renders a block and places the output by priority,
		// ahead of the add-to-cart block. The add-to-cart form block filter below renders it after the stock text instead.
		if ( doing_filter( 'render_block' ) ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );

		// Output is escaped inside render_html().
		echo $this->render_for_product( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add the prompt to the add-to-cart form block.
	 *
	 * @param string          $content The block's HTML.
	 * @param array           $parsed_block The parsed block.
	 * @param \WP_Block|mixed $block The block instance.
	 * @return string
	 */
	public function append_to_block( $content, $parsed_block = array(), $block = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$post_id = 0;

		if ( is_object( $block ) && isset( $block->context['postId'] ) ) {
			$post_id = absint( $block->context['postId'] );
		}

		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}

		return $content . $this->render_for_product( wc_get_product( $post_id ) );
	}

	/**
	 * The prompt for a product that is out of stock, once per product and request.
	 *
	 * @param \WC_Product|mixed $product The product.
	 * @return string
	 */
	public function render_for_product( $product ): string {
		if ( ! $product instanceof \WC_Product || $product->is_in_stock() || isset( $this->rendered[ $product->get_id() ] ) ) {
			return '';
		}

		$html = $this->render_html( $product );

		if ( '' !== $html ) {
			$this->rendered[ $product->get_id() ] = true;
		}

		return $html;
	}

	/**
	 * Append the prompt to an out-of-stock variation's availability message.
	 *
	 * @param array                       $data      The variation data sent to the product page.
	 * @param \WC_Product|mixed           $product   The variable product.
	 * @param \WC_Product_Variation|mixed $variation The variation.
	 * @return array
	 */
	public function append_to_variation( $data, $product = null, $variation = null ) {
		if ( ! is_array( $data ) || ! $variation instanceof \WC_Product || $variation->is_in_stock() ) {
			return $data;
		}

		$html = $this->render_html( $product );

		if ( '' !== $html ) {
			$data['availability_html'] = ( isset( $data['availability_html'] ) ? (string) $data['availability_html'] : '' ) . $html;
		}

		return $data;
	}

	/**
	 * The prompt's HTML, or an empty string when it may not be shown.
	 *
	 * @param \WC_Product|mixed $product The product whose page is shown.
	 * @return string
	 */
	public function render_html( $product ): string {
		if ( ! $this->should_show( $product ) ) {
			return '';
		}

		$target = $this->get_target();

		if ( null === $target ) {
			return '';
		}

		$text   = (string) apply_filters( 'leat_out_of_stock_giftcard_text', __( 'Out of stock? Give a gift card instead.', 'leat-crm' ), $product, $target );
		$button = (string) apply_filters( 'leat_out_of_stock_giftcard_button_text', __( 'Buy a gift card', 'leat-crm' ), $product, $target );

		$html = sprintf(
			'<div class="leat-oos-giftcard"><p class="leat-oos-giftcard__text">%1$s</p><a class="leat-oos-giftcard__button button wp-element-button" href="%2$s">%3$s</a></div>',
			esc_html( $text ),
			esc_url( (string) get_permalink( $target->get_id() ) ),
			esc_html( $button )
		);

		/**
		 * Filters the out-of-stock gift card prompt HTML.
		 *
		 * @param string      $html    The HTML.
		 * @param \WC_Product $product The out-of-stock product.
		 * @param \WC_Product $target  The gift card product it links to.
		 */
		return (string) apply_filters( 'leat_out_of_stock_giftcard_html', $html, $product, $target );
	}

	/**
	 * Load the prompt's small stylesheet on single product pages when the feature is on.
	 *
	 * @return void
	 */
	public function enqueue_style(): void {
		if ( $this->get_target_id() <= 0 || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		wp_register_style( 'leat-oos-giftcard', false, array(), defined( 'LEAT_VERSION' ) ? LEAT_VERSION : '1' );
		wp_enqueue_style( 'leat-oos-giftcard' );
		wp_add_inline_style(
			'leat-oos-giftcard',
			'.leat-oos-giftcard{display:flow-root;flex:0 0 100%;width:100%;margin:1em 0}.leat-oos-giftcard__text{margin:0 0 .5em}.leat-oos-giftcard .leat-oos-giftcard__button{display:inline-block;float:none!important}'
		);
	}
}
