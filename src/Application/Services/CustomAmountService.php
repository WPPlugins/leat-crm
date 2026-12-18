<?php
/**
 * Customer-entered amounts on simple Leat products.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\WooCommerce\GiftcardProduct;

/**
 * Lets the customer enter (or pick) the amount of a simple Legacy Gift Card
 * Product, prepaid top-up or voucher product (a customer-entered amount), the
 * way WPC Name Your Price used to.
 *
 * The amount becomes the product's price for that cart line, in the store's own
 * tax mode, exactly as WPC set it. The line records the amount so issuance values
 * it as "what was paid". Also shares the amount field and price display with the
 * Leat gift card product type.
 */
class CustomAmountService {

	/**
	 * Product meta: the amounts on offer (a GiftcardAmounts array, custom or presets).
	 * The amount chosen on an order line is WCOrders::CUSTOM_AMOUNT.
	 */
	public const META_KEY = '_leat_custom_amounts';

	/**
	 * Cart item data key: the chosen amount in cents.
	 */
	public const CART_KEY = 'leat_custom_amount';

	/**
	 * Posted field name.
	 */
	public const FIELD = 'leat_custom_amount';

	/**
	 * The posted value of the "Custom amount" choice beside preset amounts.
	 */
	public const CUSTOM_CHOICE = 'custom';

	/**
	 * Script handle carrying the product edit screen's inline JS.
	 */
	private const ADMIN_SCRIPT_HANDLE = 'leat-product-edit';

	/**
	 * Style and script handle of preset amounts shown with a custom amount.
	 */
	private const CHOICES_HANDLE = 'leat-amount-choices';

	/**
	 * Keeps to the theme's colours and font: button-style choices without JavaScript.
	 */
	private const CHOICES_CSS = '.leat-amount--choices{border:0;padding:0;margin:0 0 1em}'
		. '.leat-amount--choices legend{padding:0;margin-bottom:.5em}'
		. '.leat-amount__options{display:flex;flex-wrap:wrap;gap:.5em}'
		. '.leat-amount__option{position:relative;margin:0;cursor:pointer}'
		. '.leat-amount__option>input{position:absolute;width:1px;height:1px;margin:0;opacity:0}'
		. '.leat-amount__option>span{display:inline-block;padding:.5em 1em;border:1px solid currentColor;border-radius:4px}'
		. '.leat-amount__option>input:checked+span{box-shadow:inset 0 0 0 1px currentColor;font-weight:700}'
		. '.leat-amount__option>input:focus-visible+span{outline:2px solid currentColor;outline-offset:2px}'
		. '.leat-amount__custom{margin:.75em 0 0}';

	/**
	 * Selects Custom once its input is typed in or clicked (never on keyboard focus: tabbing past it must
	 * keep a chosen preset), asks for an amount only then, and adds the browser's limits. The form works without it.
	 */
	private const CHOICES_JS = 'document.querySelectorAll("[data-leat-amount-choices]").forEach(function(box){'
		. 'var custom=box.querySelector(\'input[type="radio"][value="custom"]\'),input=box.querySelector(\'input[type="number"]\');'
		. 'if(!custom||!input){return;}'
		. '["min","max","step"].forEach(function(limit){if(input.dataset[limit]){input[limit]=input.dataset[limit];}});'
		. 'function sync(){input.required=custom.checked;}'
		. 'function pick(){custom.checked=true;sync();}'
		. 'input.addEventListener("input",pick);'
		. 'input.addEventListener("click",pick);'
		. 'box.addEventListener("change",function(e){if(e.target.type==="radio"&&e.target!==custom){input.value="";}sync();});'
		. 'sync();});';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_admin_fields' ), 20 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_admin_fields' ) );

		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_field' ), 5 );
		AddToCartRefill::init();
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		// "Order again" copies lines without the product page form: carry the amount if it is still on offer.
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again_cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'restore_cart_item' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_cart_prices' ), 20 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_data' ), 10, 3 );

		add_filter( 'woocommerce_is_purchasable', array( $this, 'is_purchasable' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html_filter' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loop_url' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'loop_text' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'loop_supports' ), 20, 3 );
		add_filter( 'woocommerce_product_has_options', array( $this, 'has_options' ), 20, 2 );
	}

	/**
	 * The amounts a simple gift card, prepaid or voucher product lets the customer enter, or null.
	 *
	 * @param mixed $product Product.
	 * @return GiftcardAmounts|null
	 */
	public static function amounts_for( $product ): ?GiftcardAmounts {
		if ( ! $product instanceof \WC_Product || $product instanceof GiftcardProduct || ! $product->is_type( 'simple' ) || ! self::is_leat_product( $product ) ) {
			return null;
		}

		$amounts = GiftcardAmounts::from_array( $product->get_meta( self::META_KEY, true ) );

		return null !== $amounts && null === $amounts->problem() && GiftcardAmounts::MODE_FIXED !== $amounts->mode() ? $amounts : null;
	}

	/**
	 * Whether a product is a gift card, prepaid or voucher product, the only products that
	 * sell customer-entered amounts. Mirrors leat_products_meta_query().
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function is_leat_product( \WC_Product $product ): bool {
		return '' !== (string) $product->get_meta( '_leat_giftcard_program_uuid', true )
			|| '' !== (string) $product->get_meta( '_leat_voucher_promotion_uuid', true )
			|| 'yes' === $product->get_meta( WCOrders::IS_PREPAID_PRODUCT, true );
	}

	/**
	 * A meta_query finding gift card, prepaid and voucher products. Mirrors is_leat_product().
	 *
	 * @return array
	 */
	public static function leat_products_meta_query(): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => '_leat_giftcard_program_uuid',
				'value'   => '',
				'compare' => '!=',
			),
			array(
				'key'     => '_leat_voucher_promotion_uuid',
				'value'   => '',
				'compare' => '!=',
			),
			array(
				'key'   => WCOrders::IS_PREPAID_PRODUCT,
				'value' => 'yes',
			),
		);
	}

	/**
	 * Whether an order line was bought at a customer-entered amount.
	 *
	 * @param int $item_id Order item ID.
	 * @return bool
	 */
	public static function line_has_custom_amount( int $item_id ): bool {
		return '' !== (string) wc_get_order_item_meta( $item_id, WCOrders::CUSTOM_AMOUNT, true );
	}

	/**
	 * Whether an order line on a prepaid or voucher product is valued at what was paid: it was
	 * bought at a customer-entered amount, or is valued the way Leat did while WPC Name Your
	 * Price was active (see WpcMigration).
	 *
	 * Gift card lines also look at the product's type before a conversion; see GiftcardProductService.
	 *
	 * @param \WC_Order_Item_Product $item    Order line.
	 * @param \WC_Product            $product Product in the line.
	 * @return bool
	 */
	public static function valued_at_paid( $item, $product ): bool {
		return self::line_has_custom_amount( (int) $item->get_id() ) || WpcMigration::legacy_wpc_rules_apply( $product );
	}

	/**
	 * Admin fields in the General tab of simple products.
	 *
	 * @return void
	 */
	public function render_admin_fields(): void {
		global $post;

		$product = $post ? wc_get_product( $post->ID ) : null;
		$data    = $product ? GiftcardAmounts::from_array( $product->get_meta( self::META_KEY, true ) ) : null;
		$data    = null !== $data ? $data->to_array() : null;
		$money   = static fn( int $cents ): string => $cents > 0 ? GiftcardAmounts::format_cents( $cents ) : '';

		echo '<div class="options_group show_if_simple hide_if_leat_giftcard leat-custom-amount">';
		woocommerce_wp_select(
			array(
				'id'          => 'leat_custom_amount_mode',
				'label'       => __( 'Customer enters an amount', 'leat-crm' ),
				'value'       => null === $data ? '' : $data['mode'],
				'options'     => array(
					''                            => __( 'No, sell at the price above', 'leat-crm' ),
					GiftcardAmounts::MODE_CUSTOM  => __( 'Yes, any amount in a range', 'leat-crm' ),
					GiftcardAmounts::MODE_PRESETS => __( 'Yes, from a list of amounts', 'leat-crm' ),
				),
				'desc_tip'    => true,
				'description' => __( 'For gift card, prepaid and voucher products: the customer chooses what to pay, and that is the value they get.', 'leat-crm' ),
			)
		);
		foreach ( array(
			'min'  => __( 'Minimum amount', 'leat-crm' ),
			'max'  => __( 'Maximum amount', 'leat-crm' ),
			'step' => __( 'Amount step', 'leat-crm' ),
		) as $key => $label ) {
			woocommerce_wp_text_input(
				array(
					'id'          => 'leat_custom_amount_' . $key,
					'label'       => $label . ' (' . get_woocommerce_currency_symbol() . ')',
					'value'       => null !== $data && GiftcardAmounts::MODE_CUSTOM === $data['mode'] ? $money( (int) $data[ $key ] ) : '',
					'data_type'   => 'price',
					'placeholder' => 'max' === $key ? __( 'No maximum', 'leat-crm' ) : '',
				)
			);
		}
		woocommerce_wp_text_input(
			array(
				'id'          => 'leat_custom_amount_presets',
				'label'       => __( 'Amounts', 'leat-crm' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'value'       => null !== $data && GiftcardAmounts::MODE_PRESETS === $data['mode'] ? implode( ', ', array_map( $money, $data['amounts'] ) ) : '',
				'placeholder' => '10, 25, 50',
			)
		);
		echo '</div>';

		// Only relevant once the product is a simple gift card, prepaid or voucher product (see
		// amounts_for()). This runs after WooCommerce's show_if_simple, so it checks the type too:
		// a Leat gift card product has its own amounts.
		self::add_admin_script(
			"function leatCustomAmountFields() {
				var leat = 'simple' === jQuery( 'select#product-type' ).val() && ( !! jQuery( '#_leat_giftcard_program_uuid' ).val() || jQuery( '#_leat_is_prepaid_product' ).is( ':checked' ) || !! jQuery( '#_leat_voucher_promotion_uuid' ).val() );
				var mode = jQuery( '#leat_custom_amount_mode' ).val();
				jQuery( '.leat-custom-amount' ).toggle( leat );
				jQuery( '.leat_custom_amount_min_field, .leat_custom_amount_max_field, .leat_custom_amount_step_field' ).toggle( 'custom' === mode );
				jQuery( '.leat_custom_amount_presets_field' ).toggle( 'presets' === mode );
			}
			jQuery( document.body ).on( 'change', '#leat_custom_amount_mode, #_leat_giftcard_program_uuid, #_leat_is_prepaid_product, #_leat_voucher_promotion_uuid', leatCustomAmountFields );
			jQuery( 'select#product-type' ).on( 'change', function() { setTimeout( leatCustomAmountFields, 0 ); } );
			leatCustomAmountFields();"
		);
	}

	/**
	 * Add JS to the product edit screen, run on DOM ready after WooCommerce's own
	 * product scripts (the replacement for the deprecated wc_enqueue_js()).
	 *
	 * @param string $js JavaScript.
	 * @return void
	 */
	public static function add_admin_script( string $js ): void {
		wp_register_script( self::ADMIN_SCRIPT_HANDLE, false, array( 'jquery' ), LEAT_VERSION, true );
		wp_enqueue_script( self::ADMIN_SCRIPT_HANDLE );
		wp_add_inline_script( self::ADMIN_SCRIPT_HANDLE, "jQuery( function() {\n" . $js . "\n} );" );
	}

	/**
	 * Save the admin fields.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public function save_admin_fields( $product ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the product save nonce before this action.
		if ( ! is_object( $product ) || $product instanceof GiftcardProduct || ! isset( $_POST['leat_custom_amount_mode'] ) ) {
			return;
		}

		$field = static function ( string $name ): string {
			return isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
		};
		// Posted, not stored: the product's own Leat settings are saved after this hook. Mirrors the
		// script in render_admin_fields() that shows the fields.
		$posted_as_leat = '' !== $field( '_leat_giftcard_program_uuid' )
			|| '' !== $field( '_leat_voucher_promotion_uuid' )
			|| isset( $_POST[ WCOrders::IS_PREPAID_PRODUCT ] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$cents = static fn( string $value ): int => (int) GiftcardAmounts::parse_cents( wc_format_decimal( $value ) );

		switch ( $field( 'leat_custom_amount_mode' ) ) {
			case GiftcardAmounts::MODE_CUSTOM:
				$amounts = GiftcardAmounts::custom( $cents( $field( 'leat_custom_amount_min' ) ), $cents( $field( 'leat_custom_amount_max' ) ), max( 1, $cents( $field( 'leat_custom_amount_step' ) ) ) );
				break;
			case GiftcardAmounts::MODE_PRESETS:
				$amounts = GiftcardAmounts::presets( array_filter( array_map( $cents, explode( ',', $field( 'leat_custom_amount_presets' ) ) ) ) );
				break;
			default:
				$product->delete_meta_data( self::META_KEY );
				return;
		}

		$product->update_meta_data( self::META_KEY, $amounts->to_array() );

		// Saved anyway, so the admin can correct it; the fields show only for simple Leat products.
		if ( null !== $amounts->problem() && $posted_as_leat && $product->is_type( 'simple' ) && class_exists( '\WC_Admin_Meta_Boxes' ) ) {
			\WC_Admin_Meta_Boxes::add_error( self::problem_message( $amounts, '' !== (string) $product->get_regular_price() ) );
		}
	}

	/**
	 * What is wrong with a customer-entered amount setup, and what the product does meanwhile.
	 *
	 * @param GiftcardAmounts $amounts   Amounts with a problem().
	 * @param bool            $has_price Whether the product has a regular price to fall back to.
	 * @return string
	 */
	public static function problem_message( GiftcardAmounts $amounts, bool $has_price ): string {
		$problem = 'invalid_range' === $amounts->problem()
			? __( 'Customer enters an amount: the maximum amount is lower than the minimum.', 'leat-crm' )
			: __( 'Customer enters an amount: the list has no amount above zero. Separate amounts with commas, for example 10, 25, 50.', 'leat-crm' );

		return $problem . ' ' . ( $has_price
			? __( 'Until this is fixed, the product sells at its regular price.', 'leat-crm' )
			: __( 'Until this is fixed, customers cannot buy this product.', 'leat-crm' ) );
	}

	/**
	 * The amount field on the product page.
	 *
	 * @return void
	 */
	public function render_field(): void {
		global $product;

		$amounts = self::amounts_for( $product );
		if ( null === $amounts ) {
			return;
		}

		// Only a rejected submission refills: after a successful add the form starts over (#295).
		$posted = AddToCartRefill::should_refill( (int) $product->get_id() ) ? $this->posted_raw() : '';

		self::render_amount_field( $amounts, self::FIELD, $posted, (string) $product->get_price() );
	}

	/**
	 * Render an amount field: radios for a few amounts, a select for many, a number input for a range.
	 *
	 * @param GiftcardAmounts $amounts Amounts on offer.
	 * @param string          $name    Field name.
	 * @param string          $posted  Previously submitted value, for repopulating.
	 * @param string          $initial Initial value for a range (decimal string), or ''.
	 * @param string          $posted_custom Previously submitted entered amount beside preset choices, or ''.
	 * @return void
	 */
	public static function render_amount_field( GiftcardAmounts $amounts, string $name, string $posted, string $initial = '', string $posted_custom = '' ): void {
		if ( GiftcardAmounts::MODE_PRESETS_CUSTOM === $amounts->mode() ) {
			self::render_choices_with_custom( $amounts, $name, $posted, $posted_custom );
			return;
		}

		$posted_cents = '' === $posted ? null : GiftcardAmounts::parse_cents( $posted );

		if ( GiftcardAmounts::MODE_PRESETS === $amounts->mode() ) {
			$options = $amounts->amounts();
			if ( count( $options ) > 8 ) {
				echo '<p class="form-row form-row-wide leat-amount"><label for="' . esc_attr( $name ) . '">' . esc_html__( 'Amount', 'leat-crm' ) . '</label><select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $options as $cents ) {
					echo '<option value="' . esc_attr( GiftcardAmounts::format_cents( $cents ) ) . '"' . selected( $posted_cents, $cents, false ) . '>' . esc_html( wp_strip_all_tags( wc_price( $cents / 100 ) ) ) . '</option>';
				}
				echo '</select></p>';
				return;
			}

			echo '<fieldset class="leat-giftcard-amount leat-amount"><legend>' . esc_html__( 'Amount', 'leat-crm' ) . '</legend>';
			foreach ( $options as $i => $cents ) {
				$checked = null === $posted_cents ? 0 === $i : $posted_cents === $cents;
				echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( GiftcardAmounts::format_cents( $cents ) ) . '"' . checked( $checked, true, false ) . ' /> ' . wp_kses_post( wc_price( $cents / 100 ) ) . '</label> ';
			}
			echo '</fieldset>';
			return;
		}

		if ( GiftcardAmounts::MODE_CUSTOM !== $amounts->mode() ) {
			return;
		}

		$value = '' !== $posted ? $posted : $initial;

		echo '<p class="form-row form-row-wide leat-amount"><label for="' . esc_attr( $name ) . '">' . esc_html( self::range_label( $amounts ) ) . '</label>';
		echo '<input type="number" class="input-text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" required min="' . esc_attr( GiftcardAmounts::format_cents( $amounts->min_price() ) ) . '"' . ( $amounts->has_max() ? ' max="' . esc_attr( GiftcardAmounts::format_cents( $amounts->max_price() ) ) . '"' : '' ) . ' step="' . esc_attr( GiftcardAmounts::format_cents( $amounts->step() ) ) . '" value="' . esc_attr( $value ) . '" /></p>';
	}

	/**
	 * Preset amounts as button-style radios, plus a "Custom amount" choice with its own input.
	 *
	 * Nothing is selected up front. Without JavaScript a buyer can type an amount without
	 * selecting Custom, and a preselected preset would then be what they bought. The input's
	 * limits are added by script: without one, a stale value would block a chosen preset, and
	 * the server still refuses an amount outside them, stating the range.
	 *
	 * @param GiftcardAmounts $amounts       Amounts on offer, presets with a custom amount.
	 * @param string          $name          Field name; the entered amount posts as `{$name}_custom`.
	 * @param string          $posted        Previously submitted choice.
	 * @param string          $posted_custom Previously submitted entered amount.
	 * @return void
	 */
	private static function render_choices_with_custom( GiftcardAmounts $amounts, string $name, string $posted, string $posted_custom ): void {
		$range = $amounts->range();
		if ( null === $range ) {
			return;
		}

		self::enqueue_choices_assets();

		$custom_chosen = self::CUSTOM_CHOICE === $posted || ( '' === $posted && '' !== $posted_custom );
		$custom_field  = $name . '_custom';
		$posted_cents  = '' === $posted ? null : GiftcardAmounts::parse_cents( $posted );

		echo '<fieldset class="leat-amount leat-amount--choices" data-leat-amount-choices><legend>' . esc_html__( 'Amount', 'leat-crm' ) . '</legend><div class="leat-amount__options">';
		foreach ( $amounts->amounts() as $cents ) {
			echo '<label class="leat-amount__option"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( GiftcardAmounts::format_cents( $cents ) ) . '"' . checked( $posted_cents === $cents, true, false ) . ' /><span>' . wp_kses_post( wc_price( $cents / 100 ) ) . '</span></label>';
		}
		echo '<label class="leat-amount__option"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( self::CUSTOM_CHOICE ) . '"' . checked( $custom_chosen, true, false ) . ' /><span>' . esc_html__( 'Custom amount', 'leat-crm' ) . '</span></label>';
		echo '</div>';

		echo '<p class="form-row form-row-wide leat-amount__custom"><label for="' . esc_attr( $custom_field ) . '">' . esc_html( self::range_label( $range ) ) . '</label>';
		echo '<input type="number" class="input-text" id="' . esc_attr( $custom_field ) . '" name="' . esc_attr( $custom_field ) . '" step="any" data-min="' . esc_attr( GiftcardAmounts::format_cents( $range->min_price() ) ) . '"' . ( $range->has_max() ? ' data-max="' . esc_attr( GiftcardAmounts::format_cents( $range->max_price() ) ) . '"' : '' ) . ' data-step="' . esc_attr( GiftcardAmounts::format_cents( $range->step() ) ) . '" value="' . esc_attr( $custom_chosen ? $posted_custom : '' ) . '" /></p></fieldset>';
	}

	/**
	 * Add the choices' style and script once per page.
	 *
	 * @return void
	 */
	private static function enqueue_choices_assets(): void {
		if ( wp_style_is( self::CHOICES_HANDLE, 'registered' ) ) {
			return;
		}

		wp_register_style( self::CHOICES_HANDLE, false, array(), LEAT_VERSION );
		wp_enqueue_style( self::CHOICES_HANDLE );
		wp_add_inline_style( self::CHOICES_HANDLE, self::CHOICES_CSS );

		wp_register_script( self::CHOICES_HANDLE, false, array(), LEAT_VERSION, true );
		wp_enqueue_script( self::CHOICES_HANDLE );
		wp_add_inline_script( self::CHOICES_HANDLE, self::CHOICES_JS );
	}

	/**
	 * "Amount (€10 – €100)" or "Amount (from €10)" for a range, as plain text.
	 *
	 * @param GiftcardAmounts $amounts Amounts on offer, a custom range.
	 * @return string
	 */
	public static function range_label( GiftcardAmounts $amounts ): string {
		return $amounts->has_max()
			/* translators: 1: minimum amount, 2: maximum amount */
			? sprintf( __( 'Amount (%1$s – %2$s)', 'leat-crm' ), self::plain_money( $amounts->min_price() ), self::plain_money( $amounts->max_price() ) )
			/* translators: %s: minimum amount */
			: sprintf( __( 'Amount (from %s)', 'leat-crm' ), self::plain_money( $amounts->min_price() ) );
	}

	/**
	 * Money as plain text ("€25.00"), for labels, notices and script data.
	 *
	 * @param int $cents Cents.
	 * @return string
	 */
	public static function plain_money( int $cents ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $cents / 100 ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * "€10 – €100" or "From €10".
	 *
	 * @param GiftcardAmounts $amounts Amounts on offer.
	 * @return string HTML.
	 */
	public static function price_html( GiftcardAmounts $amounts ): string {
		$min = $amounts->min_price() / 100;
		$max = $amounts->max_price() / 100;

		if ( ! $amounts->has_max() ) {
			/* translators: %s: lowest amount */
			return sprintf( esc_html__( 'From %s', 'leat-crm' ), wc_price( $min ) );
		}

		return $min === $max ? wc_price( $min ) : wc_format_price_range( (string) $min, (string) $max );
	}

	/**
	 * Reject an amount that is not on offer.
	 *
	 * @param bool  $passed         Whether validation passed so far.
	 * @param int   $product_id     Product ID.
	 * @param int   $quantity       Quantity (unused).
	 * @param int   $variation_id   Variation ID (unused).
	 * @param array $variations     Variation attributes (unused).
	 * @param array $cart_item_data Cart item data; "Order again" passes the amount here.
	 * @return bool
	 */
	public function validate( $passed, $product_id, $quantity = 1, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
		unset( $quantity, $variation_id, $variations );

		$amounts = self::amounts_for( wc_get_product( (int) $product_id ) );
		if ( null === $amounts ) {
			return $passed;
		}

		// A line that brings its own amount, even a refused one (null), never falls back to the posted field.
		$chosen = is_array( $cart_item_data ) && array_key_exists( self::CART_KEY, $cart_item_data )
			? self::on_offer( $amounts, $cart_item_data[ self::CART_KEY ] )
			: $this->chosen( $amounts );

		if ( null === $chosen ) {
			wc_add_notice( __( 'Please enter an amount from the ones on offer.', 'leat-crm' ), 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Record the chosen amount on the cart line.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		$amounts = self::amounts_for( wc_get_product( (int) $product_id ) );
		if ( ! is_array( $cart_item_data ) || null === $amounts ) {
			return $cart_item_data;
		}

		$chosen = $this->chosen( $amounts );
		if ( null !== $chosen ) {
			$cart_item_data[ self::CART_KEY ] = $chosen;
		}

		return $cart_item_data;
	}

	/**
	 * Carry a line's customer-entered amount into "Order again", when the product still offers it.
	 *
	 * Otherwise the amount is null, and validate() keeps the line out of the cart. WooCommerce
	 * has checked by now that the order belongs to the customer.
	 *
	 * @param array                  $cart_item_data Cart item data.
	 * @param \WC_Order_Item_Product $item           The earlier order's line.
	 * @return array
	 */
	public function order_again_cart_item_data( $cart_item_data, $item ) {
		if ( ! is_array( $cart_item_data ) || ! is_object( $item ) || ! is_callable( array( $item, 'get_product_id' ) ) ) {
			return $cart_item_data;
		}

		$amounts = self::amounts_for( wc_get_product( (int) $item->get_product_id() ) );
		if ( null === $amounts ) {
			return $cart_item_data;
		}

		// Cents, as save_order_item_data() stored them; at most the 11 digits parse_cents() can produce.
		$stored = $item->get_meta( WCOrders::CUSTOM_AMOUNT, true );
		$cents  = is_scalar( $stored ) && preg_match( '/^\d{1,11}$/D', (string) $stored ) ? (int) $stored : null;

		$cart_item_data[ self::CART_KEY ] = self::on_offer( $amounts, $cents );

		return $cart_item_data;
	}

	/**
	 * Price a line restored from the session; adopt an amount entered through WPC Name Your Price
	 * before its product moved to Leat's own field, so a cart mid-checkout keeps its price.
	 *
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function restore_cart_item( $cart_item ) {
		if ( ! is_array( $cart_item ) ) {
			return $cart_item;
		}

		$amounts = self::amounts_for( $cart_item['data'] ?? null );
		if ( null !== $amounts && ! isset( $cart_item[ self::CART_KEY ] ) && isset( $cart_item['woonp'] ) ) {
			$wpc = GiftcardAmounts::parse_cents( (string) $cart_item['woonp'] );
			if ( null !== $wpc && null !== $amounts->resolve( $wpc ) ) {
				$cart_item[ self::CART_KEY ] = $wpc;
			}
		}

		$entered = self::entered_amount( $cart_item );
		if ( null !== $entered ) {
			$cart_item['data']->set_price( GiftcardAmounts::format_cents( $entered ) );
		}

		return $cart_item;
	}

	/**
	 * Price each line at its chosen amount.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function set_cart_prices( $cart ): void {
		if ( ! is_object( $cart ) || ! is_callable( array( $cart, 'get_cart' ) ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			$entered = self::entered_amount( $cart_item );
			if ( null !== $entered ) {
				$cart_item['data']->set_price( GiftcardAmounts::format_cents( $entered ) );
			}
		}
	}

	/**
	 * The amount a cart line was added with, when that is its price.
	 *
	 * Also for a line added before its gift card was converted to a Leat gift card
	 * product, which keeps the amount the customer entered (GiftcardProductType drops
	 * the line instead if the product's amounts have changed since).
	 *
	 * @param array $cart_item Cart item.
	 * @return int|null Cents.
	 */
	private static function entered_amount( array $cart_item ): ?int {
		if ( ! isset( $cart_item[ self::CART_KEY ] ) ) {
			return null;
		}

		$product          = $cart_item['data'] ?? null;
		$before_converted = $product instanceof GiftcardProduct && ! isset( $cart_item[ GiftcardProductType::CART_KEY ] );

		return null !== self::amounts_for( $product ) || $before_converted ? (int) $cart_item[ self::CART_KEY ] : null;
	}

	/**
	 * Record the chosen amount on the order line; issuance reads this.
	 *
	 * @param \WC_Order_Item_Product $item          Order item.
	 * @param string                 $cart_item_key Cart item key (unused).
	 * @param array                  $values        Cart item.
	 * @return void
	 */
	public function save_order_item_data( $item, $cart_item_key, $values ): void {
		unset( $cart_item_key );

		if ( isset( $values[ self::CART_KEY ] ) ) {
			$item->add_meta_data( WCOrders::CUSTOM_AMOUNT, (string) (int) $values[ self::CART_KEY ], true );
		}
	}

	/**
	 * The customer enters the price, so the product needs no price of its own to be sold.
	 *
	 * WooCommerce's own rule, without the price: it exists, and is published or the viewer can edit it.
	 *
	 * @param bool        $purchasable Whether purchasable so far.
	 * @param \WC_Product $product     Product.
	 * @return bool
	 */
	public function is_purchasable( $purchasable, $product ) {
		if ( $purchasable || null === self::amounts_for( $product ) ) {
			return $purchasable;
		}

		return $product->exists() && ( 'publish' === $product->get_status() || current_user_can( 'edit_post', $product->get_id() ) );
	}

	/**
	 * Show the range instead of the product's price.
	 *
	 * @param string      $html    Price HTML.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function price_html_filter( $html, $product ) {
		$amounts = self::amounts_for( $product );
		return null === $amounts ? $html : self::price_html( $amounts );
	}

	/**
	 * Shop pages link to the product page, where the amount is entered.
	 *
	 * @param string      $url     Add-to-cart URL.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function loop_url( $url, $product ) {
		return null === self::amounts_for( $product ) ? $url : $product->get_permalink();
	}

	/**
	 * Shop-page button text.
	 *
	 * @param string      $text    Button text.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function loop_text( $text, $product ) {
		return null === self::amounts_for( $product ) ? $text : __( 'Choose amount', 'leat-crm' );
	}

	/**
	 * No ajax add-to-cart from shop pages.
	 *
	 * @param bool        $supports Whether supported.
	 * @param string      $feature  Feature.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public function loop_supports( $supports, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && null !== self::amounts_for( $product ) ? false : $supports;
	}

	/**
	 * Block-theme product buttons link to the product page too.
	 *
	 * @param bool        $has_options Whether the product has options.
	 * @param \WC_Product $product     Product.
	 * @return bool
	 */
	public function has_options( $has_options, $product ) {
		return null !== self::amounts_for( $product ) ? true : $has_options;
	}

	/**
	 * The amount chosen in this request, if on offer.
	 *
	 * @param GiftcardAmounts $amounts Amounts on offer.
	 * @return int|null Cents.
	 */
	private function chosen( GiftcardAmounts $amounts ): ?int {
		$posted = $this->posted_raw();

		return self::on_offer( $amounts, '' === $posted ? null : GiftcardAmounts::parse_cents( $posted ) );
	}

	/**
	 * An amount, if the product offers it now.
	 *
	 * @param GiftcardAmounts $amounts Amounts on offer.
	 * @param mixed           $cents   Amount in cents; anything but an integer is refused.
	 * @return int|null Cents.
	 */
	private static function on_offer( GiftcardAmounts $amounts, $cents ): ?int {
		return is_int( $cents ) && null !== $amounts->resolve( $cents ) ? $cents : null;
	}

	/**
	 * The raw posted amount.
	 *
	 * @return string
	 */
	private function posted_raw(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries no nonce; the value is checked against the product's own amounts.
		return isset( $_POST[ self::FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) ) : '';
	}
}
