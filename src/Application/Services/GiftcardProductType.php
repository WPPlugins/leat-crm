<?php
/**
 * Registers and runs the Leat gift card product type.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Infrastructure\WooCommerce\GiftcardProduct;

/**
 * The "Leat gift card" product type.
 *
 * The merchant picks a Leat program and the amounts on sale (fixed, presets, a
 * custom range, or a promotional fixed amount). The customer chooses an amount and
 * personalizes the card on the product page. The chosen face value and price ride
 * the cart line onto the order item, where the existing per-card engine in
 * GiftcardProductService issues, funds, sends and withdraws the card.
 *
 * The product keeps `_leat_giftcard_program_uuid`, so every existing gift card check
 * (order detection, checkout fields, program limits) treats it as a gift card.
 */
class GiftcardProductType {

	/**
	 * Cart item data key: array{face:int,price:int} in cents.
	 */
	public const CART_KEY = 'leat_giftcard_amount';

	/**
	 * Posted amount field (presets and custom).
	 */
	private const AMOUNT_FIELD = 'leat_giftcard_amount';

	/**
	 * Posted entered amount, alongside the preset choices in AMOUNT_FIELD.
	 */
	private const CUSTOM_AMOUNT_FIELD = self::AMOUNT_FIELD . '_custom';

	/**
	 * Personalization (recipient, message, delivery date) on the product page.
	 *
	 * @var GiftcardPersonalization
	 */
	private GiftcardPersonalization $personalization;

	/**
	 * Constructor.
	 *
	 * @param GiftcardPersonalization $personalization Personalization.
	 */
	public function __construct( GiftcardPersonalization $personalization ) {
		$this->personalization = $personalization;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'product_type_selector', array( $this, 'add_product_type' ) );
		add_filter( 'woocommerce_product_class', array( $this, 'product_class' ), 10, 2 );
		// Converting a variable gift card keeps its variations, so older order lines keep their links and undo can restore it.
		add_filter( 'woocommerce_delete_variations_on_product_type_change', array( $this, 'keep_variations' ), 10, 4 );
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'hide_irrelevant_tabs' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_admin_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_admin_fields' ) );

		// WooCommerce's REST API and a few other paths build products from the class name
		// derived from the type, without the woocommerce_product_class filter.
		if ( did_action( 'woocommerce_loaded' ) ) {
			self::alias_product_class();
		} else {
			add_action( 'woocommerce_loaded', array( self::class, 'alias_product_class' ) );
		}
		// Switching a converted variable product back by the type dropdown: refresh its prices from the variations.
		add_action( 'woocommerce_product_type_changed', array( $this, 'sync_variable_after_type_change' ), 10, 3 );

		add_action( 'woocommerce_' . WCProducts::GIFTCARD_TYPE . '_add_to_cart', array( $this, 'render_add_to_cart' ) );
		AddToCartRefill::init();
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_amount' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		// "Order again" copies lines without the product page form: carry the amount if it is still on offer.
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again_cart_item_data' ), 10, 2 );
		// A converted variable product's old variation line comes back as the product with that amount.
		add_filter( 'woocommerce_add_order_again_cart_item', array( $this, 'order_again_as_product' ) );
		// A cart can outlive the amounts on offer (a promotion ended, an amount removed).
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'remove_withdrawn_amounts' ) );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_cart_prices' ), 20 );
		// Also on session load: classic themes render mini-carts without recalculating totals.
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'set_session_item_price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 5, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_data' ), 10, 3 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'display_order_item_data' ), 5, 2 );
		add_filter( 'woocommerce_coupon_is_valid_for_product', array( $this, 'exclude_from_coupons' ), 10, 4 );
		// Cart-wide coupons skip the per-product check, so also drop gift cards from the lines they spread over.
		add_filter( 'woocommerce_coupon_get_items_to_apply', array( $this, 'exclude_from_coupon_items' ), 10, 1 );
		add_filter( 'get_post_metadata', array( $this, 'disable_wpc_name_your_price' ), 10, 3 );
	}

	/**
	 * Make the type's product class findable by WooCommerce's name convention (WC_Product_Leat_giftcard).
	 *
	 * @return void
	 */
	public static function alias_product_class(): void {
		if ( class_exists( '\WC_Product' ) && ! class_exists( 'WC_Product_Leat_giftcard', false ) ) {
			class_alias( GiftcardProduct::class, 'WC_Product_Leat_giftcard' );
		}
	}

	/**
	 * Keep WPC Name Your Price off this type.
	 *
	 * WPC applies to every product unless its `_woonp_status` says otherwise, and it
	 * reads a posted `woonp` price even without its field on the page, so a buyer could
	 * pay what they like for a card funded at its chosen amount. Reading the status as
	 * "disable" turns off WPC's field, validation and cart price for this type and its
	 * variations (WPC checks a variation's parent).
	 *
	 * @param mixed  $value     Value short-circuiting the meta read (null = none).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @return mixed
	 */
	public function disable_wpc_name_your_price( $value, $object_id, $meta_key ) {
		if ( '_woonp_status' !== $meta_key || ! class_exists( '\WC_Product_Factory' ) || WCProducts::GIFTCARD_TYPE !== \WC_Product_Factory::get_product_type( (int) $object_id ) ) {
			return $value;
		}

		return array( 'disable' );
	}

	/**
	 * Add the type to the product editor's type selector.
	 *
	 * @param array $types Product types.
	 * @return array
	 */
	public function add_product_type( $types ) {
		$types[ WCProducts::GIFTCARD_TYPE ] = __( 'Leat gift card', 'leat-crm' );
		return $types;
	}

	/**
	 * Map the type to its class.
	 *
	 * @param string $classname    Class name.
	 * @param string $product_type Product type.
	 * @return string
	 */
	public function product_class( $classname, $product_type ) {
		return WCProducts::GIFTCARD_TYPE === $product_type ? GiftcardProduct::class : $classname;
	}

	/**
	 * Keep variations when a variable gift card becomes a Leat gift card.
	 *
	 * @param bool   $delete  Whether WooCommerce deletes the variations.
	 * @param mixed  $product Product (unused).
	 * @param string $from    Previous type.
	 * @param string $to      New type.
	 * @return bool
	 */
	public function keep_variations( $delete, $product, $from, $to ) {
		unset( $product, $from );
		return WCProducts::GIFTCARD_TYPE === $to ? false : $delete;
	}

	/**
	 * Hide shipping and attribute tabs for gift cards; keep Inventory (SKU, stock).
	 *
	 * @param array $tabs Product data tabs.
	 * @return array
	 */
	public function hide_irrelevant_tabs( $tabs ) {
		foreach ( array( 'shipping', 'attribute', 'linked_product' ) as $tab ) {
			if ( isset( $tabs[ $tab ]['class'] ) && is_array( $tabs[ $tab ]['class'] ) ) {
				$tabs[ $tab ]['class'][] = 'hide_if_' . WCProducts::GIFTCARD_TYPE;
			}
		}
		// WooCommerce shows Inventory only for its own types; a converted gift card keeps its SKU and stock there.
		if ( isset( $tabs['inventory']['class'] ) && is_array( $tabs['inventory']['class'] ) ) {
			$tabs['inventory']['class'][] = 'show_if_' . WCProducts::GIFTCARD_TYPE;
		}
		return $tabs;
	}

	/**
	 * Amount fields in the General tab, shown only for this type.
	 *
	 * @return void
	 */
	public function render_admin_fields(): void {
		global $post;

		$product = $post ? wc_get_product( $post->ID ) : null;
		$amounts = $product instanceof GiftcardProduct ? $product->get_amounts() : null;
		$data    = null !== $amounts ? $amounts->to_array() : GiftcardAmounts::presets( array( 2500, 5000, 10000 ) )->to_array();
		$money   = static fn( int $cents ): string => $cents > 0 ? GiftcardAmounts::format_cents( $cents ) : '';

		echo '<div class="options_group show_if_' . esc_attr( WCProducts::GIFTCARD_TYPE ) . ' leat-giftcard-amounts">';

		woocommerce_wp_select(
			array(
				'id'      => 'leat_giftcard_amount_mode',
				'label'   => __( 'Gift card amounts', 'leat-crm' ),
				'value'   => $data['mode'],
				'options' => array(
					GiftcardAmounts::MODE_FIXED          => __( 'One fixed amount', 'leat-crm' ),
					GiftcardAmounts::MODE_PRESETS        => __( 'Choice of amounts', 'leat-crm' ),
					GiftcardAmounts::MODE_CUSTOM         => __( 'Customer enters an amount', 'leat-crm' ),
					GiftcardAmounts::MODE_PRESETS_CUSTOM => __( 'Choice of amounts and a custom amount', 'leat-crm' ),
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'leat_giftcard_fixed_amount',
				'label'       => __( 'Price', 'leat-crm' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'value'       => GiftcardAmounts::MODE_FIXED === $data['mode'] ? $money( (int) ( $data['amounts'][0] ?? 0 ) ) : '',
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'What the customer pays, including tax. The gift card is worth the same unless you set a higher value below.', 'leat-crm' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'leat_giftcard_face_value',
				'label'       => __( 'Promotional value', 'leat-crm' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'value'       => $money( (int) $data['face'] ),
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'Optional. Fund the gift card with more than its price, for example a 50 gift card for 40. Leave empty to fund the price.', 'leat-crm' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'leat_giftcard_preset_amounts',
				'label'       => __( 'Amounts', 'leat-crm' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'value'       => in_array( $data['mode'], array( GiftcardAmounts::MODE_PRESETS, GiftcardAmounts::MODE_PRESETS_CUSTOM ), true ) ? implode( ', ', array_map( $money, $data['amounts'] ) ) : '',
				'placeholder' => '25, 50, 100',
				'desc_tip'    => true,
				'description' => __( 'Comma-separated amounts the customer can choose from, including tax.', 'leat-crm' ),
			)
		);
		foreach ( array(
			'min'  => __( 'Minimum amount', 'leat-crm' ),
			'max'  => __( 'Maximum amount', 'leat-crm' ),
			'step' => __( 'Amount step', 'leat-crm' ),
		) as $key => $label ) {
			woocommerce_wp_text_input(
				array(
					'id'          => 'leat_giftcard_' . $key,
					'label'       => $label . ' (' . get_woocommerce_currency_symbol() . ')',
					'value'       => in_array( $data['mode'], array( GiftcardAmounts::MODE_CUSTOM, GiftcardAmounts::MODE_PRESETS_CUSTOM ), true ) ? $money( (int) $data[ $key ] ) : '',
					'data_type'   => 'price',
					'placeholder' => 'max' === $key ? __( 'No maximum', 'leat-crm' ) : '',
				)
			);
		}

		echo '</div>';

		// Tax status/class matter for bookkeeping, and stock and "sold individually" for limited
		// cards; WooCommerce shows them only for its own types.
		$type = WCProducts::GIFTCARD_TYPE;
		CustomAmountService::add_admin_script(
			"jQuery( '._tax_status_field' ).closest( '.options_group' ).addClass( 'show_if_{$type}' );
			jQuery( '._manage_stock_field, ._manage_stock_disabled_field, .stock_fields, .inventory_sold_individually, ._sold_individually_field' ).addClass( 'show_if_{$type}' );
			function leatGiftcardAmountFields() {
				var mode = jQuery( '#leat_giftcard_amount_mode' ).val();
				jQuery( '.leat_giftcard_fixed_amount_field, .leat_giftcard_face_value_field' ).toggle( 'fixed' === mode );
				jQuery( '.leat_giftcard_preset_amounts_field' ).toggle( 'presets' === mode || 'presets_custom' === mode );
				jQuery( '.leat_giftcard_min_field, .leat_giftcard_max_field, .leat_giftcard_step_field' ).toggle( 'custom' === mode || 'presets_custom' === mode );
			}
			jQuery( '#leat_giftcard_amount_mode' ).on( 'change', leatGiftcardAmountFields );
			leatGiftcardAmountFields();
			jQuery( 'select#product-type' ).trigger( 'change' );"
		);
	}

	/**
	 * Save the amount fields.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public function save_admin_fields( $product ): void {
		if ( ! $product instanceof GiftcardProduct ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the product save nonce before this action.
		$field = static function ( string $name ): string {
			return isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
		};
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$cents = static function ( string $value ): int {
			return (int) GiftcardAmounts::parse_cents( wc_format_decimal( $value ) );
		};

		switch ( $field( 'leat_giftcard_amount_mode' ) ) {
			case GiftcardAmounts::MODE_FIXED:
				$amounts = GiftcardAmounts::fixed( $cents( $field( 'leat_giftcard_fixed_amount' ) ), $cents( $field( 'leat_giftcard_face_value' ) ) );
				break;
			case GiftcardAmounts::MODE_CUSTOM:
				$amounts = GiftcardAmounts::custom( $cents( $field( 'leat_giftcard_min' ) ), $cents( $field( 'leat_giftcard_max' ) ), max( 1, $cents( $field( 'leat_giftcard_step' ) ) ) );
				break;
			case GiftcardAmounts::MODE_PRESETS_CUSTOM:
				$amounts = GiftcardAmounts::presets_custom(
					array_filter( array_map( $cents, explode( ',', $field( 'leat_giftcard_preset_amounts' ) ) ) ),
					$cents( $field( 'leat_giftcard_min' ) ),
					$cents( $field( 'leat_giftcard_max' ) ),
					max( 1, $cents( $field( 'leat_giftcard_step' ) ) )
				);
				break;
			default:
				$amounts = GiftcardAmounts::presets( array_filter( array_map( $cents, explode( ',', $field( 'leat_giftcard_preset_amounts' ) ) ) ) );
		}

		self::apply_amounts( $product, $amounts );

		if ( null !== $amounts->problem() && class_exists( '\WC_Admin_Meta_Boxes' ) ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'This gift card cannot be bought until its amounts are set.', 'leat-crm' ) );
		} elseif ( $amounts->presets_with_open_range() && class_exists( '\WC_Admin_Meta_Boxes' ) ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'The custom amount on this gift card has no minimum or maximum, so customers can enter any amount your Leat program allows. Set a minimum and a maximum to limit it.', 'leat-crm' ) );
		}
	}

	/**
	 * Store an amount configuration and the price props WooCommerce and older code read.
	 *
	 * The regular price holds the fixed amount's face value and the sale price its
	 * promotional price, mirroring how a legacy promotional gift card stores them, so
	 * an order line without a stored face value is still valued the legacy way.
	 *
	 * @param \WC_Product     $product Product.
	 * @param GiftcardAmounts $amounts Amounts.
	 * @return void
	 */
	public static function apply_amounts( $product, GiftcardAmounts $amounts ): void {
		$product->update_meta_data( GiftcardAmounts::META_KEY, $amounts->to_array() );

		$promotional = $amounts->is_promotional();
		$product->update_meta_data( '_leat_giftcard_use_regular_price', $promotional ? 'yes' : 'no' );

		$price = $amounts->min_price() > 0 ? GiftcardAmounts::format_cents( $amounts->min_price() ) : '';
		$product->set_regular_price( $promotional ? GiftcardAmounts::format_cents( $amounts->fixed_face() ) : $price );
		$product->set_sale_price( $promotional ? $price : '' );
		$product->set_date_on_sale_from( '' );
		$product->set_date_on_sale_to( '' );
		$product->set_price( $price );
	}

	/**
	 * The add-to-cart form: amount, personalization, quantity.
	 *
	 * @return void
	 */
	public function render_add_to_cart(): void {
		global $product;

		if ( ! $product instanceof GiftcardProduct || ! $product->is_purchasable() ) {
			return;
		}

		$amounts = $product->get_amounts();
		if ( null === $amounts ) {
			return;
		}

		do_action( 'woocommerce_before_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.

		echo '<form class="cart leat-giftcard-form" action="' . esc_url( $product->get_permalink() ) . '" method="post" enctype="multipart/form-data">';
		do_action( 'woocommerce_before_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.

		// Only a rejected submission refills: after a successful add the form starts over (#295).
		$refill = AddToCartRefill::should_refill( (int) $product->get_id() );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Repopulating the buyer's own rejected submission.
		$posted = $refill && isset( $_POST[ self::AMOUNT_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::AMOUNT_FIELD ] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Repopulating the buyer's own rejected submission.
		$posted_custom = $refill && isset( $_POST[ self::CUSTOM_AMOUNT_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::CUSTOM_AMOUNT_FIELD ] ) ) : '';

		CustomAmountService::render_amount_field( $amounts, self::AMOUNT_FIELD, $posted, '', $posted_custom );

		$this->personalization->render_fields();

		do_action( 'woocommerce_before_add_to_cart_quantity' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
		woocommerce_quantity_input( array( 'min_value' => 1 ), $product );
		do_action( 'woocommerce_after_add_to_cart_quantity' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.

		// Block themes style buttons through this class, as WooCommerce's own add-to-cart templates do.
		$theme_class = function_exists( 'wc_wp_theme_get_element_class_name' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '';
		echo '<button type="submit" name="add-to-cart" value="' . esc_attr( (string) $product->get_id() ) . '" class="single_add_to_cart_button button alt' . esc_attr( $theme_class ) . '">' . esc_html( $product->single_add_to_cart_text() ) . '</button>';

		do_action( 'woocommerce_after_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
		echo '</form>';
		do_action( 'woocommerce_after_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
	}

	/**
	 * Reject an amount that is not on offer.
	 *
	 * @param bool  $passed         Whether validation passed so far.
	 * @param int   $product_id     Product ID.
	 * @param int   $quantity       Quantity (unused).
	 * @param int   $variation_id   Variation ID: a converted product's old variations can't be bought on their own.
	 * @param array $variations     Variation attributes (unused).
	 * @param array $cart_item_data Cart item data; "Order again" passes the amount here.
	 * @return bool
	 */
	public function validate_amount( $passed, $product_id, $quantity = 1, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		unset( $quantity, $variations );

		$product = wc_get_product( (int) $product_id );
		if ( ! $product instanceof GiftcardProduct ) {
			return $passed;
		}

		// A line that brings its own amount, even a refused one (null), never falls back to the posted field.
		$from_order_again = is_array( $cart_item_data ) && array_key_exists( self::CART_KEY, $cart_item_data );
		if ( $from_order_again ) {
			$brought = $cart_item_data[ self::CART_KEY ];
			$amount  = is_array( $brought ) && self::still_offered( $product, $brought ) ? $brought : null;
		} else {
			$amount = $this->chosen_amount( $product );
		}

		// A converted product's old variations can't be bought on their own; Order again re-adds them as the product.
		if ( ( (int) $variation_id > 0 && ! $from_order_again ) || null === $amount ) {
			$amounts = $product->get_amounts();
			wc_add_notice( null !== $amounts && GiftcardAmounts::MODE_PRESETS_CUSTOM === $amounts->mode() ? GiftcardCartLineEditor::amount_error( $amounts ) : __( 'Please choose a gift card amount from the ones on offer.', 'leat-crm' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Record the chosen face value and price on the cart line.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		$product = wc_get_product( (int) $product_id );
		if ( ! is_array( $cart_item_data ) || ! $product instanceof GiftcardProduct ) {
			return $cart_item_data;
		}

		$amount = $this->chosen_amount( $product );
		// Without one, a converted product's line would pass for one added before the conversion and sell
		// on the old terms. Every add after it comes through here (WC_Cart::add_to_cart(), the Store API),
		// with or without validation, so it is marked refused: validate_amount() then turns it down, and
		// remove_withdrawn_amounts() drops it if another plugin added it without asking.
		// An amount the caller passed is kept: validate_amount() and remove_withdrawn_amounts() check it.
		if ( array_key_exists( self::CART_KEY, $cart_item_data ) ) {
			return $cart_item_data;
		}
		if ( null !== $amount || is_array( $product->get_meta( GiftcardProductConversion::BACKUP_META, true ) ) ) {
			$cart_item_data[ self::CART_KEY ] = $amount;
		}

		return $cart_item_data;
	}

	/**
	 * Carry a gift card line's amount into "Order again", when that amount is still on offer.
	 *
	 * Otherwise the amount is null, and validate_amount() keeps the line out of the cart.
	 *
	 * @param array                  $cart_item_data Cart item data.
	 * @param \WC_Order_Item_Product $item           The earlier order's line.
	 * @return array
	 */
	public function order_again_cart_item_data( $cart_item_data, $item ) {
		if ( ! is_array( $cart_item_data ) || ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return $cart_item_data;
		}

		$product = wc_get_product( (int) $item->get_product_id() );
		if ( ! $product instanceof GiftcardProduct ) {
			return $cart_item_data;
		}

		// The amount chosen then: stored on the line, or for a line without one (bought before
		// the product's conversion, or added in the admin) the product price it was sold at,
		// before discounts, as the store enters prices (with or without tax).
		$price = (int) $item->get_meta( WCOrders::GIFT_CARD_PURCHASE_PRICE, true );
		if ( $price <= 0 && is_callable( array( $item, 'get_subtotal' ) ) ) {
			$entered = (float) $item->get_subtotal() + ( wc_prices_include_tax() ? (float) $item->get_subtotal_tax() : 0.0 );
			$price   = GiftcardAmountCalculator::to_cents( $entered / max( 1, (int) $item->get_quantity() ) );
		}

		// A fixed amount is re-bought as it is offered now; a chosen amount only if still on offer.
		$amounts                          = $product->get_amounts();
		$cart_item_data[ self::CART_KEY ] = null !== $amounts ? $amounts->resolve( $price ) : null;

		return $cart_item_data;
	}

	/**
	 * Turn an Order again line of a converted product's old variation into a line of the product itself.
	 *
	 * @param array $cart_item Cart item WooCommerce is about to add.
	 * @return array
	 */
	public function order_again_as_product( $cart_item ) {
		if ( ! is_array( $cart_item ) || ! isset( $cart_item[ self::CART_KEY ] ) || empty( $cart_item['variation_id'] ) ) {
			return $cart_item;
		}

		$product = wc_get_product( (int) ( $cart_item['product_id'] ?? 0 ) );
		if ( ! $product instanceof GiftcardProduct ) {
			return $cart_item;
		}

		$cart_item['variation_id'] = 0;
		$cart_item['variation']    = array();
		$cart_item['data']         = $product;
		$cart_item['data_hash']    = wc_get_cart_item_data_hash( $product );

		return $cart_item;
	}

	/**
	 * Drop cart lines whose chosen amount the product no longer offers.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function remove_withdrawn_amounts( $cart ): void {
		if ( ! is_object( $cart ) || ! is_callable( array( $cart, 'get_cart' ) ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $key => $cart_item ) {
			$product = $cart_item['data'] ?? null;
			if ( ! array_key_exists( self::CART_KEY, $cart_item ) ) {
				// A line from before the product's conversion sells on the terms it was converted from,
				// so only while those are known and the merchant hasn't changed the amounts since.
				if ( ! $product instanceof GiftcardProduct || ! self::is_legacy_cart_line( $product, $cart_item ) ) {
					continue;
				}
				$price_known = isset( $cart_item[ CustomAmountService::CART_KEY ] ) || null !== self::price_before_conversion( $product, $cart_item );
				if ( $price_known && self::amounts_unchanged_since_conversion( $product ) ) {
					continue;
				}
			} elseif ( is_array( $cart_item[ self::CART_KEY ] ) && $product instanceof GiftcardProduct && self::still_offered( $product, $cart_item[ self::CART_KEY ] ) ) {
				// No longer a Leat gift card (its conversion undone): the line would sell at another price.
				continue;
			}

			$cart->remove_cart_item( $key );
			wc_add_notice(
				sprintf(
					/* translators: %s: product name */
					__( 'The gift card amount you chose for %s is no longer available, so it was removed from your cart. Please choose it again.', 'leat-crm' ),
					is_object( $product ) && is_callable( array( $product, 'get_name' ) ) ? $product->get_name() : __( 'a gift card', 'leat-crm' )
				),
				'error'
			);
		}
	}

	/**
	 * Whether a converted product still sells the amounts it was converted to.
	 *
	 * @param GiftcardProduct $product Product.
	 * @return bool
	 */
	private static function amounts_unchanged_since_conversion( GiftcardProduct $product ): bool {
		$backup = $product->get_meta( GiftcardProductConversion::BACKUP_META, true );
		if ( ! is_array( $backup ) ) {
			return false;
		}
		// Converted before the backup recorded its amounts: nothing to compare with.
		if ( ! array_key_exists( 'amounts', $backup ) ) {
			return true;
		}

		$amounts = $product->get_amounts();

		return null !== $amounts && $amounts->to_array() == $backup['amounts']; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Stored arrays may come back with string numbers.
	}

	/**
	 * Whether a chosen face value and price are still on offer, exactly.
	 *
	 * @param GiftcardProduct $product Product.
	 * @param array           $chosen  array{face:int,price:int} in cents.
	 * @return bool
	 */
	public static function still_offered( GiftcardProduct $product, array $chosen ): bool {
		$amounts = $product->get_amounts();
		if ( null === $amounts ) {
			return false;
		}

		$current = $amounts->resolve( (int) ( $chosen['price'] ?? 0 ) );

		return null !== $current
			&& (int) ( $chosen['face'] ?? 0 ) === $current['face']
			&& (int) ( $chosen['price'] ?? 0 ) === $current['price'];
	}

	/**
	 * Refresh a variable product's prices after it stops being a Leat gift card.
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $from    Previous type.
	 * @param string      $to      New type.
	 * @return void
	 */
	public function sync_variable_after_type_change( $product, $from, $to ): void {
		if ( WCProducts::GIFTCARD_TYPE === $from && 'variable' === $to && is_object( $product ) && is_callable( array( $product, 'get_id' ) ) ) {
			// Synced from the object being saved: WooCommerce's type and product instance caches
			// still hold the gift card at this point, so loading it by ID would sync nothing.
			\WC_Product_Variable::sync( $product, false );
		}
	}

	/**
	 * Price each gift card line at its chosen amount.
	 *
	 * Amounts are gross: when the store enters prices without tax and the card is
	 * taxable, the net price is set so the customer still pays exactly the amount.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function set_cart_prices( $cart ): void {
		if ( ! is_object( $cart ) || ! is_callable( array( $cart, 'get_cart' ) ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'] ?? null;
			if ( ! $product instanceof GiftcardProduct || ! isset( $cart_item[ self::CART_KEY ]['price'] ) ) {
				continue;
			}

			$product->set_price( (string) self::net_price( $product, (int) $cart_item[ self::CART_KEY ]['price'] ) );
		}
	}

	/**
	 * Price a gift card line as it is restored from the session.
	 *
	 * A line added before the product's conversion keeps the price it was added at, not the
	 * product's new lowest amount: its card keeps its old value. Such a line always comes from
	 * the session, and is priced only here, so what another plugin takes off later still counts.
	 *
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function set_session_item_price( $cart_item ) {
		$product = is_array( $cart_item ) ? ( $cart_item['data'] ?? null ) : null;
		if ( ! $product instanceof GiftcardProduct ) {
			return $cart_item;
		}

		if ( isset( $cart_item[ self::CART_KEY ]['price'] ) ) {
			$product->set_price( (string) self::net_price( $product, (int) $cart_item[ self::CART_KEY ]['price'] ) );
		} elseif ( self::is_legacy_cart_line( $product, $cart_item ) && ! isset( $cart_item[ CustomAmountService::CART_KEY ] ) ) {
			$before = self::price_before_conversion( $product, $cart_item );
			if ( null !== $before ) {
				$product->set_price( (string) $before );
			}
		}

		return $cart_item;
	}

	/**
	 * What a cart line added before the product's conversion, without an entered amount, cost then.
	 *
	 * @param GiftcardProduct $product   Product.
	 * @param array           $cart_item Cart item.
	 * @return float|null Null when unknown: the product had no price, or WPC Name Your Price set the line's.
	 */
	private static function price_before_conversion( GiftcardProduct $product, array $cart_item ): ?float {
		return isset( $cart_item['woonp'] ) ? null : GiftcardProductConversion::price_before( (array) $product->get_meta( GiftcardProductConversion::BACKUP_META, true ) );
	}

	/**
	 * The price to set so the customer pays exactly the gross amount, whatever their tax situation.
	 *
	 * @param \WC_Product $product     Product.
	 * @param int         $gross_cents Gross amount in cents.
	 * @return float
	 */
	public static function net_price( $product, int $gross_cents ): float {
		$gross = $gross_cents / 100;

		if ( ! wc_tax_enabled() || ! $product->is_taxable() ) {
			return $gross;
		}

		$customer = function_exists( 'WC' ) && WC()->customer ? WC()->customer : null;
		$rates    = \WC_Tax::get_rates( $product->get_tax_class(), $customer );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, read as its cart totals do.
		$stripped = apply_filters( 'woocommerce_adjust_non_base_location_prices', true )
			? \WC_Tax::get_base_tax_rates( $product->get_tax_class( 'unfiltered' ) )
			: $rates;

		return GiftcardAmountCalculator::price_for_gross(
			$gross,
			wc_prices_include_tax(),
			null !== $customer && $customer->get_is_vat_exempt(),
			static fn( float $amount ): float => (float) array_sum( \WC_Tax::calc_inclusive_tax( $amount, $rates ) ),
			static fn( float $amount ): float => (float) array_sum( \WC_Tax::calc_exclusive_tax( $amount, $stripped ) )
		);
	}

	/**
	 * Show the card's value in the cart when it differs from what the line costs.
	 *
	 * @param array $item_data Display rows.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function display_cart_item_data( $item_data, $cart_item ) {
		if ( is_array( $item_data ) && isset( $cart_item[ self::CART_KEY ]['face'], $cart_item[ self::CART_KEY ]['price'] ) && (int) $cart_item[ self::CART_KEY ]['face'] !== (int) $cart_item[ self::CART_KEY ]['price'] ) {
			$item_data[] = array(
				'key'   => __( 'Gift card value', 'leat-crm' ),
				'value' => wp_strip_all_tags( wc_price( (int) $cart_item[ self::CART_KEY ]['face'] / 100 ) ),
			);
		}

		return $item_data;
	}

	/**
	 * Copy the chosen face value and price onto the order item; issuance reads these.
	 *
	 * @param \WC_Order_Item_Product $item          Order item.
	 * @param string                 $cart_item_key Cart item key (unused).
	 * @param array                  $values        Cart item.
	 * @return void
	 */
	public function save_order_item_data( $item, $cart_item_key, $values ): void {
		unset( $cart_item_key );

		if ( ! isset( $values[ self::CART_KEY ]['face'], $values[ self::CART_KEY ]['price'] ) ) {
			// Bought from a cart filled before the product's conversion: valued with its settings from then,
			// when it was charged its price from then (GiftcardProductService::line_backup()).
			$parent = wc_get_product( (int) ( $values['product_id'] ?? 0 ) );
			if ( $parent instanceof GiftcardProduct && self::is_legacy_cart_line( $parent, $values ) ) {
				$item->add_meta_data( WCOrders::GIFT_CARD_LEGACY_LINE, '1', true );
			}
			return;
		}
		if ( ! ( $values['data'] ?? null ) instanceof GiftcardProduct ) {
			return;
		}

		$item->add_meta_data( WCOrders::GIFT_CARD_FACE_VALUE, (string) (int) $values[ self::CART_KEY ]['face'], true );
		$item->add_meta_data( WCOrders::GIFT_CARD_PURCHASE_PRICE, (string) (int) $values[ self::CART_KEY ]['price'], true );
	}

	/**
	 * Show a promotional card's value on the order.
	 *
	 * @param array                  $formatted_meta Formatted meta rows.
	 * @param \WC_Order_Item_Product $item           Order item.
	 * @return array
	 */
	public function display_order_item_data( $formatted_meta, $item ) {
		if ( ! is_array( $formatted_meta ) || ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) ) {
			return $formatted_meta;
		}

		$face  = (int) $item->get_meta( WCOrders::GIFT_CARD_FACE_VALUE, true );
		$price = (int) $item->get_meta( WCOrders::GIFT_CARD_PURCHASE_PRICE, true );
		if ( $face > 0 && $face !== $price ) {
			$value                                 = wp_strip_all_tags( wc_price( $face / 100 ) );
			$formatted_meta['leat_giftcard_value'] = (object) array(
				'key'           => 'leat_giftcard_value',
				'value'         => $value,
				'display_key'   => __( 'Gift card value', 'leat-crm' ),
				'display_value' => wpautop( esc_html( $value ) ),
			);
		}

		return $formatted_meta;
	}

	/**
	 * Coupons never discount a gift card: its value is money.
	 *
	 * A line added before its product was converted (no chosen amount) is still
	 * bought the legacy way, coupons included, so its total doesn't change mid-checkout.
	 *
	 * @param bool        $valid   Whether the coupon applies.
	 * @param \WC_Product $product Product.
	 * @param mixed       $coupon  Coupon (unused).
	 * @param array       $values  Cart item.
	 * @return bool
	 */
	public function exclude_from_coupons( $valid, $product, $coupon = null, $values = array() ) {
		unset( $coupon );
		return $product instanceof GiftcardProduct && ! self::is_legacy_cart_line( $product, $values ) ? false : $valid;
	}

	/**
	 * Whether a Leat gift card cart line was added before its product was converted.
	 *
	 * @param GiftcardProduct $product   Product.
	 * @param mixed           $cart_item Cart item.
	 * @return bool
	 */
	private static function is_legacy_cart_line( GiftcardProduct $product, $cart_item ): bool {
		return is_array( $cart_item ) && ! array_key_exists( self::CART_KEY, $cart_item ) && is_array( $product->get_meta( GiftcardProductConversion::BACKUP_META, true ) );
	}

	/**
	 * Drop gift card lines from the lines a coupon discounts.
	 *
	 * @param array $items Cart items WooCommerce would discount (objects with a `product`).
	 * @return array
	 */
	public function exclude_from_coupon_items( $items ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}

		return array_filter(
			$items,
			static fn( $item ) => ! ( is_object( $item ) && isset( $item->product ) && $item->product instanceof GiftcardProduct && ! self::is_legacy_cart_line( $item->product, $item->object ?? null ) )
		);
	}

	/**
	 * The amount chosen in the current request.
	 *
	 * @param GiftcardProduct $product Product.
	 * @return array{face:int,price:int}|null
	 */
	private function chosen_amount( GiftcardProduct $product ): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries no nonce; the value is checked against the product's own amounts.
		$posted = isset( $_POST[ self::AMOUNT_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::AMOUNT_FIELD ] ) ) : '';

		// The Custom choice, or no choice at all: a buyer without JavaScript can type an amount without selecting Custom.
		$amounts = $product->get_amounts();
		if ( null !== $amounts && GiftcardAmounts::MODE_PRESETS_CUSTOM === $amounts->mode() && ( '' === $posted || CustomAmountService::CUSTOM_CHOICE === $posted ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- As above.
			$posted = isset( $_POST[ self::CUSTOM_AMOUNT_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::CUSTOM_AMOUNT_FIELD ] ) ) : '';
		}

		return self::amount_for( $product, $posted );
	}

	/**
	 * Resolve an entered amount against a product's amounts on offer.
	 *
	 * @param GiftcardProduct $product Product.
	 * @param string          $entered Decimal amount as entered ("25", "25,50"); ignored for a fixed amount.
	 * @return array{face:int,price:int}|null Face value and price in cents, or null when not on offer.
	 */
	public static function amount_for( GiftcardProduct $product, string $entered ): ?array {
		$amounts = $product->get_amounts();
		if ( null === $amounts ) {
			return null;
		}

		$entered = trim( $entered );

		return $amounts->resolve( '' === $entered ? null : GiftcardAmounts::parse_cents( $entered ) );
	}
}
