<?php
/**
 * Gift card personalization on the product page, per cart line.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Infrastructure\Repositories\LeatGiftcardRepository;
use Leat\Infrastructure\Repositories\WPGiftcardRepository;
use Leat\Settings;

/**
 * Lets the buyer choose the recipient, message and delivery date for a gift card
 * on its product page, instead of once per order at checkout.
 *
 * Part of the Leat gift card product type, whose form (GiftcardProductType) renders
 * these fields. Each add-to-cart becomes its own cart line with its own
 * personalization, shared by every card on the line, so one order can send gift cards
 * to different people at different times. The personalization rides the cart line
 * into order item meta; issuance, funding, refunds and withdrawal stay on the existing
 * per-card engine in GiftcardProductService, which reads the line's personalization
 * when it sends.
 *
 * A line added without the product-page form (a shop-page "Add to cart" button, the
 * Store API) carries no personalization and falls back to the checkout recipient fields.
 */
class GiftcardPersonalization {

	/**
	 * Cart item data key holding a line's personalization.
	 */
	public const CART_KEY = 'leat_giftcard_personalization';

	/**
	 * Hidden form marker: its presence distinguishes "submitted empty" (send to the
	 * buyer) from "added without the form" (use the checkout recipient fields).
	 */
	private const FORM_MARKER = 'leat_giftcard_personalize';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * WordPress gift card repository.
	 *
	 * @var WPGiftcardRepository
	 */
	private WPGiftcardRepository $wp_giftcard_repository;

	/**
	 * Leat gift card repository.
	 *
	 * @var LeatGiftcardRepository
	 */
	private LeatGiftcardRepository $leat_giftcard_repository;

	/**
	 * Gift card product service.
	 *
	 * @var GiftcardProductService
	 */
	private GiftcardProductService $giftcard_service;

	/**
	 * Whether the fields being rendered show the buyer's submitted values (see AddToCartRefill).
	 *
	 * @var bool
	 */
	private bool $refill = true;

	/**
	 * Constructor.
	 *
	 * @param Settings               $settings                 Plugin settings.
	 * @param WPGiftcardRepository   $wp_giftcard_repository   WordPress gift card repository.
	 * @param LeatGiftcardRepository $leat_giftcard_repository Leat gift card repository.
	 * @param GiftcardProductService $giftcard_service         Gift card product service.
	 */
	public function __construct(
		Settings $settings,
		WPGiftcardRepository $wp_giftcard_repository,
		LeatGiftcardRepository $leat_giftcard_repository,
		GiftcardProductService $giftcard_service
	) {
		$this->settings                 = $settings;
		$this->wp_giftcard_repository   = $wp_giftcard_repository;
		$this->leat_giftcard_repository = $leat_giftcard_repository;
		$this->giftcard_service         = $giftcard_service;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_fields' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again_cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_data' ), 10, 3 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'display_order_item_data' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_order_item_meta' ) );
	}

	/**
	 * Keep the raw keys out of the admin order items view; display_order_item_data() shows them readably.
	 *
	 * @param array $keys Hidden meta keys.
	 * @return array
	 */
	public function hide_order_item_meta( $keys ) {
		if ( ! is_array( $keys ) ) {
			return $keys;
		}

		return array_merge(
			$keys,
			array(
				WCOrders::GIFT_CARD_PERSONALIZED,
				WCOrders::GIFT_CARD_RECIPIENT_EDITED,
				WCOrders::GIFT_CARD_RECIPIENT_EMAIL,
				WCOrders::GIFT_CARD_RECIPIENT_NAME,
				WCOrders::GIFT_CARD_RECIPIENT_MESSAGE,
				WCOrders::GIFT_CARD_SEND_DATE,
				WCOrders::GIFT_CARD_SEND_TZ,
				WCOrders::GIFT_CARD_FACE_VALUE,
				WCOrders::GIFT_CARD_PURCHASE_PRICE,
				WCOrders::GIFT_CARD_LEGACY_LINE,
			)
		);
	}

	/**
	 * Whether a product takes personalization on its product page: Leat gift card products do.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function is_enabled_for_product( int $product_id ): bool {
		return $product_id > 0
			&& has_term( WCProducts::GIFTCARD_TYPE, 'product_type', $product_id )
			&& (bool) $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id );
	}

	/**
	 * Render the personalization fields inside the add-to-cart form (called by GiftcardProductType).
	 *
	 * @return void
	 */
	public function render_fields(): void {
		global $product;

		if ( ! is_object( $product ) || ! is_callable( array( $product, 'get_id' ) ) || ! $this->is_enabled_for_product( (int) $product->get_id() ) ) {
			return;
		}

		$fields = $this->enabled_fields( (int) $product->get_id() );

		// Only a rejected submission refills: after a successful add the form starts over (#295).
		$this->refill = AddToCartRefill::should_refill( (int) $product->get_id() );

		echo '<div class="leat-giftcard-personalize">';
		echo '<input type="hidden" name="' . esc_attr( self::FORM_MARKER ) . '" value="1" />';

		if ( $fields['email'] ) {
			$this->render_input(
				'leat_giftcard_recipient_email',
				__( 'Recipient email', 'leat-crm' ),
				'email',
				__( 'Leave empty to receive the gift card yourself.', 'leat-crm' )
			);
		}
		if ( $fields['name'] ) {
			$this->render_input( 'leat_giftcard_recipient_name', __( 'Recipient name', 'leat-crm' ), 'text' );
		}
		if ( $fields['message'] ) {
			echo '<p class="form-row form-row-wide"><label for="leat_giftcard_recipient_message">' . esc_html__( 'Message', 'leat-crm' ) . '</label>';
			echo '<textarea class="input-text" id="leat_giftcard_recipient_message" name="leat_giftcard_recipient_message" rows="3">' . esc_textarea( $this->refill_value( 'leat_giftcard_recipient_message' ) ) . '</textarea></p>';
		}
		if ( null !== $fields['schedule'] ) {
			$this->render_input(
				'leat_giftcard_send_date',
				__( 'Delivery date', 'leat-crm' ),
				$fields['schedule']['date_only'] ? 'date' : 'datetime-local',
				__( 'Leave empty to send it right after purchase.', 'leat-crm' ),
				array(
					'min' => $fields['schedule']['min'],
					'max' => $fields['schedule']['max'],
				)
			);
		}

		echo '</div>';
	}

	/**
	 * Reject an add-to-cart whose personalization is invalid.
	 *
	 * @param bool $passed     Whether validation has passed so far.
	 * @param int  $product_id Product (parent) ID.
	 * @param int  $quantity   Quantity (unused).
	 * @return bool
	 */
	public function validate_fields( $passed, $product_id, $quantity = 1 ) {
		unset( $quantity );

		$product_id = (int) $product_id;
		if ( ! $this->is_enabled_for_product( $product_id ) || ! $this->form_submitted() ) {
			return $passed;
		}

		foreach ( $this->personalization_problems( $product_id, $this->posted_personalization() ) as $message ) {
			wc_add_notice( esc_html( $message ), 'error' );
			$passed = false;
		}

		return $passed;
	}

	/**
	 * What is wrong with a line's personalization, per field, honoring the store's settings.
	 *
	 * Shared by the product page and the cart/checkout line editor.
	 *
	 * @param int                  $product_id Product (parent) ID.
	 * @param array<string,string> $input      Raw details: email, name, message, send_date ("Y-m-d H:i" or "Y-m-d\TH:i", or "Y-m-d"
	 *                                         with date-only delivery), and existing_send_date when editing a line.
	 * @return array<string,string> Field => message; empty when valid.
	 */
	public function personalization_problems( int $product_id, array $input ): array {
		$fields   = $this->enabled_fields( $product_id );
		$problems = array();

		$email = trim( (string) ( $input['email'] ?? '' ) );
		if ( $fields['email'] && '' !== $email && ! is_email( $email ) ) {
			$problems['email'] = __( 'Please enter a valid recipient email address for the gift card.', 'leat-crm' );
		}

		$problems += GiftcardProductService::recipient_length_problems(
			$fields['name'] ? (string) ( $input['name'] ?? '' ) : null,
			$fields['message'] ? (string) ( $input['message'] ?? '' ) : null
		);

		$send_date = trim( (string) ( $input['send_date'] ?? '' ) );
		if ( null !== $fields['schedule'] && '' !== $send_date ) {
			$now    = new \DateTimeImmutable( 'now', wp_timezone() );
			$result = ScheduledGiftcardCalculator::validate_checkout(
				GiftcardDeliveryDate::canonical( $this->settings, $send_date, $now, (string) ( $input['existing_send_date'] ?? '' ) ),
				wp_timezone(),
				$fields['schedule']['expiration_days'],
				$fields['schedule']['min_remaining_days'],
				$now
			);
			if ( ! $result['valid'] ) {
				$problems['send_date'] = $this->giftcard_service->send_date_error_message( $result['code'], $result['params'] );
			}
		}

		return $problems;
	}

	/**
	 * A line's personalization as stored on the cart line, keeping only the fields the store collects.
	 *
	 * @param int                  $product_id Product (parent) ID.
	 * @param array<string,string> $input      Details (already sanitized): email, name, message, send_date, and existing_send_date when editing a line.
	 * @return array{email:string,name:string,message:string,send_date:string,send_tz:string}
	 */
	public function build_personalization( int $product_id, array $input ): array {
		$fields          = $this->enabled_fields( $product_id );
		$personalization = array(
			'email'     => $fields['email'] ? sanitize_email( (string) ( $input['email'] ?? '' ) ) : '',
			'name'      => $fields['name'] ? (string) ( $input['name'] ?? '' ) : '',
			'message'   => $fields['message'] ? (string) ( $input['message'] ?? '' ) : '',
			'send_date' => '',
			'send_tz'   => '',
		);

		if ( null !== $fields['schedule'] ) {
			$send_date = GiftcardDeliveryDate::canonical( $this->settings, (string) ( $input['send_date'] ?? '' ), new \DateTimeImmutable( 'now', wp_timezone() ), (string) ( $input['existing_send_date'] ?? '' ) );
			$send_at   = ScheduledGiftcardCalculator::parse( $send_date, wp_timezone() );
			if ( null !== $send_at ) {
				$personalization['send_date'] = $send_at->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT );
				$personalization['send_tz']   = wp_timezone()->getName();
			}
		}

		return $personalization;
	}

	/**
	 * The fields the line editor shows for a product, with the delivery date window.
	 *
	 * @param int $product_id Product (parent) ID.
	 * @return array{email:bool,name:bool,message:bool,schedule:array{min:string,max:string,dateOnly:bool}|null}
	 */
	public function editor_fields( int $product_id ): array {
		$fields = $this->enabled_fields( $product_id );

		return array(
			'email'    => $fields['email'],
			'name'     => $fields['name'],
			'message'  => $fields['message'],
			'schedule' => null === $fields['schedule'] ? null : array(
				'min'      => $fields['schedule']['min'],
				'max'      => $fields['schedule']['max'],
				'dateOnly' => $fields['schedule']['date_only'],
			),
		);
	}

	/**
	 * A line's current delivery as canonical store-local time, or '' when it has none.
	 *
	 * @param array<string,string> $personalization The line's personalization.
	 * @return string
	 */
	public static function existing_send_date( array $personalization ): string {
		$send_at = GiftcardProductService::parse_send_at( (string) ( $personalization['send_date'] ?? '' ), (string) ( $personalization['send_tz'] ?? '' ) );

		return null !== $send_at ? $send_at->setTimezone( wp_timezone() )->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) : '';
	}

	/**
	 * The personalization posted with the product page form.
	 *
	 * @return array<string,string>
	 */
	private function posted_personalization(): array {
		return array(
			'email'     => $this->posted( 'leat_giftcard_recipient_email' ),
			'name'      => $this->posted( 'leat_giftcard_recipient_name' ),
			'message'   => $this->posted( 'leat_giftcard_recipient_message', true ),
			'send_date' => $this->posted( 'leat_giftcard_send_date' ),
		);
	}

	/**
	 * Attach the submitted personalization to the new cart line.
	 *
	 * Distinct details give the line a distinct cart key, so cards for different
	 * recipients never merge into one line.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product (parent) ID.
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		$product_id = (int) $product_id;
		if ( ! is_array( $cart_item_data ) || ! $this->is_enabled_for_product( $product_id ) || ! $this->form_submitted() ) {
			return $cart_item_data;
		}

		$cart_item_data[ self::CART_KEY ] = $this->build_personalization( $product_id, $this->posted_personalization() );

		return $cart_item_data;
	}

	/**
	 * Carry a line's recipient and message into "Order again"; its delivery date has passed, so it sends on purchase.
	 *
	 * @param array                  $cart_item_data Cart item data.
	 * @param \WC_Order_Item_Product $item           The earlier order's line.
	 * @return array
	 */
	public function order_again_cart_item_data( $cart_item_data, $item ) {
		if ( ! is_array( $cart_item_data ) || ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) || ! $item->get_meta( WCOrders::GIFT_CARD_PERSONALIZED, true ) ) {
			return $cart_item_data;
		}

		$product_id = (int) $item->get_product_id();
		if ( ! $this->is_enabled_for_product( $product_id ) ) {
			return $cart_item_data;
		}

		$fields = $this->enabled_fields( $product_id );

		$cart_item_data[ self::CART_KEY ] = array(
			'email'     => $fields['email'] ? (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, true ) : '',
			'name'      => $fields['name'] ? (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_NAME, true ) : '',
			'message'   => $fields['message'] ? (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, true ) : '',
			'send_date' => '',
			'send_tz'   => '',
		);

		return $cart_item_data;
	}

	/**
	 * Show a line's personalization in the cart and checkout (classic and Blocks).
	 *
	 * @param array $item_data Display rows.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function display_cart_item_data( $item_data, $cart_item ) {
		if ( ! is_array( $item_data ) || ! is_array( $cart_item ) || ! isset( $cart_item[ self::CART_KEY ] ) || ! is_array( $cart_item[ self::CART_KEY ] ) ) {
			return $item_data;
		}

		foreach ( $this->display_rows( $cart_item[ self::CART_KEY ] ) as $label => $value ) {
			$item_data[] = array(
				'key'     => $label,
				'value'   => $value,
				// The classic cart runs the display through wp_kses_post(), which would read "a < b" as a tag.
				'display' => esc_html( $value ),
			);
		}

		return $item_data;
	}

	/**
	 * Copy a line's personalization onto its order item.
	 *
	 * Fires for both classic and Store API checkout, which share
	 * WC_Checkout::create_order_line_items().
	 *
	 * @param \WC_Order_Item_Product $item          Order item.
	 * @param string                 $cart_item_key Cart item key (unused).
	 * @param array                  $values        Cart item.
	 * @return void
	 */
	public function save_order_item_data( $item, $cart_item_key, $values ): void {
		unset( $cart_item_key );

		if ( ! is_array( $values ) || ! isset( $values[ self::CART_KEY ] ) || ! is_array( $values[ self::CART_KEY ] ) ) {
			return;
		}

		$personalization = $values[ self::CART_KEY ];

		$item->add_meta_data( WCOrders::GIFT_CARD_PERSONALIZED, '1', true );
		$item->add_meta_data( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, (string) ( $personalization['email'] ?? '' ), true );
		$item->add_meta_data( WCOrders::GIFT_CARD_RECIPIENT_NAME, (string) ( $personalization['name'] ?? '' ), true );
		$item->add_meta_data( WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, (string) ( $personalization['message'] ?? '' ), true );
		$item->add_meta_data( WCOrders::GIFT_CARD_SEND_DATE, (string) ( $personalization['send_date'] ?? '' ), true );
		$item->add_meta_data( WCOrders::GIFT_CARD_SEND_TZ, (string) ( $personalization['send_tz'] ?? '' ), true );
	}

	/**
	 * Show a line's personalization on the order: admin, emails, thank-you page and My Account.
	 *
	 * The details are stored under hidden keys, so WooCommerce leaves them out of the
	 * formatted meta; this adds readable rows back in.
	 *
	 * @param array                  $formatted_meta Formatted meta rows.
	 * @param \WC_Order_Item_Product $item           Order item.
	 * @return array
	 */
	public function display_order_item_data( $formatted_meta, $item ) {
		if ( ! is_array( $formatted_meta ) || ! is_object( $item ) || ! is_callable( array( $item, 'get_meta' ) ) || ! $item->get_meta( WCOrders::GIFT_CARD_PERSONALIZED, true ) ) {
			return $formatted_meta;
		}

		$personalization = array(
			'email'     => (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, true ),
			'name'      => (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_NAME, true ),
			'message'   => (string) $item->get_meta( WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, true ),
			'send_date' => (string) $item->get_meta( WCOrders::GIFT_CARD_SEND_DATE, true ),
			'send_tz'   => (string) $item->get_meta( WCOrders::GIFT_CARD_SEND_TZ, true ),
		);

		$i = 0;
		foreach ( $this->display_rows( $personalization ) as $label => $value ) {
			$key                    = 'leat_giftcard_personalization_' . ( ++$i );
			$formatted_meta[ $key ] = (object) array(
				'key'           => $key,
				'value'         => $value,
				'display_key'   => $label,
				'display_value' => wpautop( esc_html( $value ) ),
			);
		}

		return $formatted_meta;
	}

	/**
	 * Human-readable rows for a line's personalization.
	 *
	 * @param array $personalization Personalization (email, name, message, send_date, send_tz).
	 * @return array<string,string> Label => value.
	 */
	private function display_rows( array $personalization ): array {
		$email = (string) ( $personalization['email'] ?? '' );
		$rows  = array(
			__( 'Gift card for', 'leat-crm' ) => '' !== $email ? $email : __( 'You', 'leat-crm' ),
		);

		if ( '' !== (string) ( $personalization['name'] ?? '' ) ) {
			$rows[ __( 'Recipient name', 'leat-crm' ) ] = (string) $personalization['name'];
		}
		if ( '' !== (string) ( $personalization['message'] ?? '' ) ) {
			$rows[ __( 'Message', 'leat-crm' ) ] = (string) $personalization['message'];
		}

		$send_at = GiftcardProductService::parse_send_at( (string) ( $personalization['send_date'] ?? '' ), (string) ( $personalization['send_tz'] ?? '' ) );

		$rows[ __( 'Delivery', 'leat-crm' ) ] = null !== $send_at
			? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $send_at->getTimestamp() )
			: __( 'Right after purchase', 'leat-crm' );

		return $rows;
	}

	/**
	 * Which fields the store collects for a product, honoring the global gift card settings.
	 *
	 * @param int $product_id Product (parent) ID.
	 * @return array{email:bool,name:bool,message:bool,schedule:array{min:string,max:string,date_only:bool,expiration_days:int,min_remaining_days:int}|null}
	 */
	private function enabled_fields( int $product_id ): array {
		$email = 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_email' );

		$schedule           = null;
		$expiration_days    = $this->leat_giftcard_repository->get_expiration_days_for_program( (string) $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) );
		$min_remaining_days = max( 0, (int) $this->settings->get_setting_value_by_id( 'giftcard_min_remaining_days' ) );
		if ( ScheduledGiftcardCalculator::is_scheduling_available( $expiration_days, $min_remaining_days ) ) {
			$send_time = GiftcardDeliveryDate::send_time( $this->settings );
			$bounds    = ScheduledGiftcardCalculator::picker_bounds( new \DateTimeImmutable( 'now', wp_timezone() ), $expiration_days, $min_remaining_days, $send_time );
			$schedule  = array(
				'min'                => $bounds['min'],
				'max'                => $bounds['max'],
				'date_only'          => null !== $send_time,
				'expiration_days'    => $expiration_days,
				'min_remaining_days' => $min_remaining_days,
			);
		}

		return array(
			'email'    => $email,
			// No recipient address means no third party to address by name.
			'name'     => $email && 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_name' ),
			'message'  => 'on' !== $this->settings->get_setting_value_by_id( 'giftcard_disable_recipient_message' ),
			'schedule' => $schedule,
		);
	}

	/**
	 * Render one labelled input, repopulated from a rejected submission.
	 *
	 * @param string               $name        Field name and id.
	 * @param string               $label       Label.
	 * @param string               $type        Input type.
	 * @param string               $description Optional help text.
	 * @param array<string,string> $attributes  Extra attributes.
	 * @return void
	 */
	private function render_input( string $name, string $label, string $type, string $description = '', array $attributes = array() ): void {
		echo '<p class="form-row form-row-wide"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
		echo '<input type="' . esc_attr( $type ) . '" class="input-text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $this->refill_value( $name ) ) . '"';
		foreach ( $attributes as $attribute => $value ) {
			echo ' ' . esc_attr( $attribute ) . '="' . esc_attr( $value ) . '"';
		}
		echo ' />';
		if ( '' !== $description ) {
			echo '<small class="description">' . esc_html( $description ) . '</small>';
		}
		echo '</p>';
	}

	/**
	 * The value a field shows: the buyer's own after a rejected add, empty otherwise.
	 *
	 * @param string $name Field name.
	 * @return string
	 */
	private function refill_value( string $name ): string {
		return $this->refill ? $this->posted( $name ) : '';
	}

	/**
	 * Whether this request is a product-page form submission.
	 *
	 * @return bool
	 */
	private function form_submitted(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries no nonce; the values only describe the buyer's own cart line.
		return ! empty( $_POST[ self::FORM_MARKER ] );
	}

	/**
	 * A sanitized posted value.
	 *
	 * @param string $name      Field name.
	 * @param bool   $multiline Whether to keep line breaks.
	 * @return string
	 */
	private function posted( string $name, bool $multiline = false ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries no nonce; the values only describe the buyer's own cart line.
		if ( ! isset( $_POST[ $name ] ) || ! is_string( $_POST[ $name ] ) ) {
			return '';
		}

		$value = wp_unslash( $_POST[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized on the next line.
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $multiline ? self::sanitize_message( $value ) : trim( sanitize_text_field( $value ) );
	}

	/**
	 * Clean a gift card message as plain text, keeping what people write in one.
	 *
	 * WordPress's sanitize_textarea_field() reads "I <3 you & 5 > 3" as a tag and strips it, and
	 * stores a lone "<" as "&lt;". A message is plain text, escaped wherever it is shown,
	 * so only real HTML tags, invalid UTF-8 and control characters are removed.
	 *
	 * @param string $value Raw message.
	 * @return string
	 */
	public static function sanitize_message( string $value ): string {
		$value = wp_check_invalid_utf8( $value );
		$value = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $value );
		$value = (string) preg_replace( '#</?[a-z][^>]*>#i', '', $value );
		$value = (string) preg_replace( '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace( "\r\n", "\n", $value ) );

		return trim( $value );
	}
}
