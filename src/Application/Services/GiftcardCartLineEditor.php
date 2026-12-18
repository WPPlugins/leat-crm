<?php
/**
 * Editing a Leat gift card line in the cart and checkout.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\WooCommerce\GiftcardProduct;

/**
 * Lets the customer change a Leat gift card line after adding it: its amount, recipient,
 * message and delivery date, or split a line of several cards into one line per card.
 *
 * One operation, update(), checks the change with the product page's own rules and
 * re-keys the cart line (WooCommerce derives a line's key from its data, so changed
 * details are a new key, merging with an identical line). The Blocks cart and checkout
 * reach it through a Store API cart update, the classic ones through a wc-ajax call; both
 * open the same modal, fed by line_data().
 */
class GiftcardCartLineEditor {

	/**
	 * Store API cart update namespace (extensionCartUpdate).
	 */
	public const UPDATE_NAMESPACE = 'leat-giftcard-line';

	/**
	 * Store API cart item extension data namespace.
	 */
	public const ITEM_NAMESPACE = 'leat_giftcard';

	private const AJAX_ACTION = 'leat_giftcard_update_line';
	// Starts with "woocommerce" so WooCommerce ties a guest's nonce to their session, not one shared by every guest.
	private const NONCE_ACTION = 'woocommerce-leat-giftcard-line';
	private const SCRIPT       = 'leat-giftcard-line-editor';

	/**
	 * Cart item data key marking a line split off another, so it keeps its own cart key.
	 */
	public const REF_KEY = 'leat_giftcard_line_ref';

	/**
	 * Outcomes of personalization_decision().
	 */
	public const OWN_DETAILS        = 'own';
	public const CHECKOUT_RECIPIENT = 'checkout';
	public const NEEDS_EMAIL        = 'needs_email';

	/**
	 * Keys of a cart line that are WooCommerce's own, not cart item data.
	 */
	private const LINE_KEYS = array( 'key', 'product_id', 'variation_id', 'variation', 'quantity', 'data', 'data_hash', 'line_tax_data', 'line_subtotal', 'line_subtotal_tax', 'line_total', 'line_tax' );

	/**
	 * Personalization and its rules.
	 *
	 * @var GiftcardPersonalization
	 */
	private GiftcardPersonalization $personalization;

	/**
	 * Gift card product service (whether the checkout still needs its recipient fields).
	 *
	 * @var GiftcardProductService
	 */
	private GiftcardProductService $giftcard_service;

	/**
	 * Constructor.
	 *
	 * @param GiftcardPersonalization $personalization  Personalization.
	 * @param GiftcardProductService  $giftcard_service Gift card product service.
	 */
	public function __construct( GiftcardPersonalization $personalization, GiftcardProductService $giftcard_service ) {
		$this->personalization  = $personalization;
		$this->giftcard_service = $giftcard_service;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_store_api();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api' ) );
		}

		add_action( 'woocommerce_after_cart_item_name', array( $this, 'render_classic_cart_button' ), 10, 2 );
		add_filter( 'woocommerce_checkout_cart_item_quantity', array( $this, 'append_classic_checkout_button' ), 10, 3 );
		add_action( 'wc_ajax_' . self::AJAX_ACTION, array( $this, 'handle_ajax' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * The Store API cart update and the per-line data the Blocks modal reads.
	 *
	 * @return void
	 */
	public function register_store_api(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) || ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => self::UPDATE_NAMESPACE,
				'callback'  => function ( $data ) {
					$result = $this->apply( is_array( $data ) ? $data : array() );
					if ( is_wp_error( $result ) ) {
						// The Store API turns this into an error response carrying the message and the field to correct
						// (it drops the data of a WC_REST_Exception).
						// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Returned as JSON and shown as text by the modal.
						throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( (string) $result->get_error_code(), $result->get_error_message(), 400, (array) $result->get_error_data() ); // @phpstan-ignore-line -- Store API classes are not part of the analysed stubs.
					}
				},
			)
		);

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart-item', // CartItemSchema::IDENTIFIER.
				'namespace'       => self::ITEM_NAMESPACE,
				'data_callback'   => function ( $cart_item ) {
					return is_array( $cart_item ) ? ( $this->line_data( (string) ( $cart_item['key'] ?? '' ), $cart_item ) ?? array() ) : array();
				},
				'schema_callback' => static fn() => array(),
				'schema_type'     => 'ARRAY_A',
			)
		);
	}

	/**
	 * Run an edit posted by either checkout: update a line, or split it into one line per card.
	 *
	 * @param array $input Posted data: key, action ('update' or 'split'), amount, email, name, message, send_date.
	 * @return true|\WP_Error
	 */
	public function apply( array $input ) {
		$key    = sanitize_text_field( (string) ( $input['key'] ?? '' ) );
		$values = array(
			'amount'    => sanitize_text_field( (string) ( $input['amount'] ?? '' ) ),
			'email'     => sanitize_text_field( (string) ( $input['email'] ?? '' ) ),
			'name'      => sanitize_text_field( (string) ( $input['name'] ?? '' ) ),
			'message'   => GiftcardPersonalization::sanitize_message( (string) ( $input['message'] ?? '' ) ),
			'send_date' => sanitize_text_field( (string) ( $input['send_date'] ?? '' ) ),
		);

		// Split keeps what the customer typed in the modal: save it first, then split the line.
		$has_values = isset( $input['amount'] ) || isset( $input['email'] );
		$updated    = 'split' !== ( $input['action'] ?? '' ) || $has_values ? $this->update( $key, $values ) : $key;
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		return 'split' === ( $input['action'] ?? '' ) ? $this->split( $updated ) : true;
	}

	/**
	 * Change a gift card line's amount and personalization.
	 *
	 * @param string               $key   Cart item key.
	 * @param array<string,string> $input Sanitized amount, email, name, message, send_date.
	 * @return string|\WP_Error The line's key after the change.
	 */
	public function update( string $key, array $input ) {
		$line = $this->editable_line( $key );
		if ( is_wp_error( $line ) ) {
			return $line;
		}
		list( $cart, $item, $product ) = $line;

		$amount = GiftcardProductType::amount_for( $product, (string) ( $input['amount'] ?? '' ) );
		if ( null === $amount ) {
			return new \WP_Error( 'leat_giftcard_line_amount', self::amount_error( $product->get_amounts() ), array( 'field' => 'amount' ) );
		}

		$product_id = (int) $item['product_id'];
		$decision   = self::personalization_decision(
			is_array( $item[ GiftcardPersonalization::CART_KEY ] ?? null ),
			$this->personalization->editor_fields( $product_id )['email'],
			$input
		);
		if ( self::NEEDS_EMAIL === $decision ) {
			return new \WP_Error( 'leat_giftcard_line_invalid', __( 'Enter a recipient email to give this gift card its own name, message or delivery date. To receive it yourself, enter your own email.', 'leat-crm' ), array( 'field' => 'email' ) );
		}

		if ( self::OWN_DETAILS === $decision ) {
			// A date field can't hold a time: saving the same date keeps the time the line already has.
			$input['existing_send_date'] = GiftcardPersonalization::existing_send_date( (array) ( $item[ GiftcardPersonalization::CART_KEY ] ?? array() ) );

			$problems = $this->personalization->personalization_problems( $product_id, $input );
			if ( ! empty( $problems ) ) {
				return new \WP_Error( 'leat_giftcard_line_invalid', (string) reset( $problems ), array( 'field' => (string) key( $problems ) ) );
			}
			$item[ GiftcardPersonalization::CART_KEY ] = $this->personalization->build_personalization( $product_id, $input );
		}

		$item[ GiftcardProductType::CART_KEY ] = $amount;

		return $this->store( $cart, $key, array( $item ) )[0];
	}

	/**
	 * Whether a save gives a line its own personalization.
	 *
	 * A line that has it keeps it. One without it uses the recipient entered at
	 * checkout, and only gets its own once the customer names a recipient email here, so
	 * saving it (an amount change, say) never throws away that checkout recipient. With the
	 * recipient email turned off every card goes to the buyer, so any detail entered counts.
	 *
	 * @param bool                 $has_own       Whether the line already has its own personalization.
	 * @param bool                 $email_enabled Whether the recipient email field is offered.
	 * @param array<string,string> $input         Entered email, name, message, send_date.
	 * @return string OWN_DETAILS, CHECKOUT_RECIPIENT or NEEDS_EMAIL.
	 */
	public static function personalization_decision( bool $has_own, bool $email_enabled, array $input ): string {
		if ( $has_own ) {
			return self::OWN_DETAILS;
		}

		$entered = static fn( string $field ): bool => '' !== trim( (string) ( $input[ $field ] ?? '' ) );
		$other   = $entered( 'name' ) || $entered( 'message' ) || $entered( 'send_date' );

		if ( ! $email_enabled ) {
			return $other ? self::OWN_DETAILS : self::CHECKOUT_RECIPIENT;
		}
		if ( $entered( 'email' ) ) {
			return self::OWN_DETAILS;
		}

		return $other ? self::NEEDS_EMAIL : self::CHECKOUT_RECIPIENT;
	}

	/**
	 * Why an entered amount was refused, with the range for a customer-entered amount.
	 *
	 * @param GiftcardAmounts|null $amounts Amounts on offer.
	 * @return string
	 */
	public static function amount_error( ?GiftcardAmounts $amounts ): string {
		// Only an amount typed in can be wrong: a preset is on offer whatever the range.
		$amounts = null !== $amounts ? $amounts->range() : null;
		if ( null === $amounts ) {
			return __( 'Please choose a gift card amount from the ones on offer.', 'leat-crm' );
		}

		$min  = $amounts->min_price();
		$max  = $amounts->max_price();
		$step = $amounts->step();

		if ( ! $amounts->has_max() ) {
			return 1 === $step
				/* translators: %s: minimum amount */
				? sprintf( __( 'Please enter an amount of at least %s.', 'leat-crm' ), CustomAmountService::plain_money( $min ) )
				/* translators: 1: minimum amount, 2: amount step */
				: sprintf( __( 'Please enter an amount of at least %1$s, in steps of %2$s.', 'leat-crm' ), CustomAmountService::plain_money( $min ), CustomAmountService::plain_money( $step ) );
		}

		return 1 === $step
			/* translators: 1: minimum amount, 2: maximum amount */
			? sprintf( __( 'Please enter an amount between %1$s and %2$s.', 'leat-crm' ), CustomAmountService::plain_money( $min ), CustomAmountService::plain_money( $max ) )
			/* translators: 1: minimum amount, 2: maximum amount, 3: amount step */
			: sprintf( __( 'Please enter an amount between %1$s and %2$s, in steps of %3$s.', 'leat-crm' ), CustomAmountService::plain_money( $min ), CustomAmountService::plain_money( $max ), CustomAmountService::plain_money( $step ) );
	}

	/**
	 * Split a line of several cards into one line per card, each with the line's details.
	 *
	 * @param string $key Cart item key.
	 * @return true|\WP_Error
	 */
	public function split( string $key ) {
		$line = $this->editable_line( $key );
		if ( is_wp_error( $line ) ) {
			return $line;
		}
		list( $cart, $item ) = $line;

		$quantity = (int) $item['quantity'];
		if ( $quantity < 2 ) {
			return true;
		}

		// Each card keeps the line's details, or the checkout recipient when it has none, and
		// gets its own marker so the lines don't merge back into one.
		$items = array();
		for ( $i = 0; $i < $quantity; $i++ ) {
			$card                  = $item;
			$card['quantity']      = 1;
			$card[ self::REF_KEY ] = wp_generate_uuid4();
			$items[]               = $card;
		}

		$this->store( $cart, $key, $items );

		return true;
	}

	/**
	 * Replace a cart line with new lines, in its place, merging into an identical existing line.
	 *
	 * @param array<string,array> $contents     Cart contents, keyed by cart item key.
	 * @param string              $key          The line being replaced.
	 * @param array<string,array> $replacements New lines, keyed by their cart item key.
	 * @return array<string,array>
	 */
	public static function replace_line( array $contents, string $key, array $replacements ): array {
		$merged = array();
		foreach ( $replacements as $new_key => $item ) {
			$new_key = (string) $new_key;
			// Identical to another line already in the cart: add the cards to it.
			if ( $new_key !== $key && isset( $contents[ $new_key ] ) ) {
				$contents[ $new_key ]['quantity'] = (int) $contents[ $new_key ]['quantity'] + (int) $item['quantity'];
				continue;
			}
			$item['key']        = $new_key;
			$merged[ $new_key ] = $item;
		}

		$out = array();
		foreach ( $contents as $existing_key => $existing ) {
			if ( (string) $existing_key === $key ) {
				$out += $merged;
				continue;
			}
			$out[ $existing_key ] = $existing;
		}

		return $out;
	}

	/**
	 * What the modal needs to edit a line, or null for lines it doesn't edit.
	 *
	 * @param string $key       Cart item key.
	 * @param array  $cart_item Cart item.
	 * @return array|null
	 */
	public function line_data( string $key, array $cart_item ): ?array {
		$product    = $cart_item['data'] ?? null;
		$product_id = (int) ( $cart_item['product_id'] ?? 0 );
		if ( '' === $key || ! $product instanceof GiftcardProduct || ! $this->personalization->is_enabled_for_product( $product_id ) ) {
			return null;
		}

		$amounts = $product->get_amounts();
		$chosen  = $cart_item[ GiftcardProductType::CART_KEY ] ?? null;
		if ( null === $amounts || ! is_array( $chosen ) ) {
			return null;
		}

		$line_personalization = is_array( $cart_item[ GiftcardPersonalization::CART_KEY ] ?? null ) ? $cart_item[ GiftcardPersonalization::CART_KEY ] : array();
		$send_at              = GiftcardProductService::parse_send_at( (string) ( $line_personalization['send_date'] ?? '' ), (string) ( $line_personalization['send_tz'] ?? '' ) );
		$fields               = $this->personalization->editor_fields( $product_id );

		$amount = array(
			'mode'     => $amounts->mode(),
			'editable' => GiftcardAmounts::MODE_FIXED !== $amounts->mode(),
			'current'  => GiftcardAmounts::format_cents( (int) $chosen['price'] ),
			'label'    => (int) $chosen['face'] > (int) $chosen['price']
				/* translators: 1: price, 2: gift card value */
				? sprintf( __( '%1$s for a %2$s gift card', 'leat-crm' ), CustomAmountService::plain_money( (int) $chosen['price'] ), CustomAmountService::plain_money( (int) $chosen['face'] ) )
				: CustomAmountService::plain_money( (int) $chosen['price'] ),
			'options'  => array_map(
				static fn( int $cents ): array => array(
					'value' => GiftcardAmounts::format_cents( $cents ),
					'label' => CustomAmountService::plain_money( $cents ),
				),
				in_array( $amounts->mode(), array( GiftcardAmounts::MODE_PRESETS, GiftcardAmounts::MODE_PRESETS_CUSTOM ), true ) ? $amounts->amounts() : array()
			),
		);
		$range  = $amounts->range();
		if ( null !== $range ) {
			$amount['min']        = GiftcardAmounts::format_cents( $range->min_price() );
			$amount['step']       = GiftcardAmounts::format_cents( $range->step() );
			$amount['rangeLabel'] = CustomAmountService::range_label( $range );
			if ( $range->has_max() ) {
				$amount['max'] = GiftcardAmounts::format_cents( $range->max_price() );
			}
		}

		// Without its own details (added by a link or "Order again") the line goes to the checkout recipient.
		$checkout = ! is_array( $cart_item[ GiftcardPersonalization::CART_KEY ] ?? null );
		$email    = (string) ( $line_personalization['email'] ?? '' );
		$summary  = $checkout
			? __( 'Recipient entered at checkout', 'leat-crm' )
			: ( '' !== $email
				/* translators: %s: recipient email address */
				? sprintf( __( 'For %s', 'leat-crm' ), $email )
				: __( 'For you', 'leat-crm' ) )
				. ' · '
				. ( null !== $send_at ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $send_at->getTimestamp() ) : __( 'Right after purchase', 'leat-crm' ) );

		return array(
			'checkoutRecipient' => $checkout,
			'key'               => $key,
			'name'              => $product->get_name(),
			'quantity'          => (int) ( $cart_item['quantity'] ?? 1 ),
			'amount'            => $amount,
			'personalization'   => array(
				'email'    => $email,
				'name'     => (string) ( $line_personalization['name'] ?? '' ),
				'message'  => (string) ( $line_personalization['message'] ?? '' ),
				'sendDate' => null !== $send_at ? $send_at->setTimezone( wp_timezone() )->format( ( $fields['schedule']['dateOnly'] ?? false ) ? 'Y-m-d' : 'Y-m-d\TH:i' ) : '',
			),
			'fields'            => $fields,
			'summary'           => $summary,
			/* translators: 1: product name, 2: who and when, e.g. "For sam@example.com · Right after purchase" */
			'label'             => sprintf( __( 'Edit gift card: %1$s, %2$s', 'leat-crm' ), $product->get_name(), $summary ),
		);
	}

	/**
	 * The Edit button under a gift card line in the classic cart.
	 *
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return void
	 */
	public function render_classic_cart_button( $cart_item, $cart_item_key ): void {
		echo $this->classic_button( is_array( $cart_item ) ? $cart_item : array(), (string) $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in classic_button().
	}

	/**
	 * The Edit button next to a gift card line in the classic checkout's order review.
	 *
	 * @param string $html          Quantity markup.
	 * @param array  $cart_item     Cart item.
	 * @param string $cart_item_key Cart item key.
	 * @return string
	 */
	public function append_classic_checkout_button( $html, $cart_item, $cart_item_key ) {
		return (string) $html . $this->classic_button( is_array( $cart_item ) ? $cart_item : array(), (string) $cart_item_key );
	}

	/**
	 * Save an edit from the classic cart or checkout.
	 *
	 * @return void
	 */
	public function handle_ajax(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$fields = array( 'key', 'action', 'amount', 'email', 'name', 'message', 'send_date' );
		$input  = array();
		foreach ( $fields as $field ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field in apply().
			$input[ $field ] = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
		}

		$input = array_filter( $input, static fn( $value, $field ) => 'key' === $field || 'action' === $field || isset( $_POST[ $field ] ), ARRAY_FILTER_USE_BOTH ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.

		$result = $this->apply( $input );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'field'   => is_array( $data ) ? (string) ( $data['field'] ?? '' ) : '',
				)
			);
		}

		// The classic checkout hides its recipient fields once no line uses them.
		wp_send_json_success( array( 'needsRecipient' => $this->giftcard_service->cart_needs_order_recipient() ) );
	}

	/**
	 * Load the modal on the cart and checkout pages.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		if ( ! function_exists( 'is_cart' ) || ! ( is_cart() || ( is_checkout() && ! is_wc_endpoint_url() ) ) ) {
			return;
		}

		// The Blocks cart and checkout mount it in their order summary.
		$blocks = has_block( 'woocommerce/cart' ) || has_block( 'woocommerce/checkout' );
		$script = wp_scripts()->query( self::SCRIPT );
		if ( $script ) {
			$script->deps = array_values( array_unique( array_merge( $script->deps, $blocks ? array( 'wp-plugins', 'wp-hooks', 'wc-blocks-checkout', 'wc-blocks-data-store' ) : array( 'jquery' ) ) ) );
		}

		wp_enqueue_script( self::SCRIPT );
		wp_enqueue_style( self::SCRIPT );

		wp_localize_script(
			self::SCRIPT,
			'leatGiftcardLineEditor',
			array(
				'mode'      => $blocks ? 'blocks' : 'classic',
				'ajaxUrl'   => class_exists( '\WC_AJAX' ) ? \WC_AJAX::get_endpoint( self::AJAX_ACTION ) : '',
				'nonce'     => wp_create_nonce( self::NONCE_ACTION ),
				'namespace' => self::UPDATE_NAMESPACE,
				'itemKey'   => self::ITEM_NAMESPACE,
				'i18n'      => array(
					'edit'           => __( 'Edit gift card', 'leat-crm' ),
					'panelTitle'     => __( 'Gift cards', 'leat-crm' ),
					'modalTitle'     => __( 'Edit gift card', 'leat-crm' ),
					'amount'         => __( 'Amount', 'leat-crm' ),
					'customAmount'   => __( 'Custom amount', 'leat-crm' ),
					'recipientEmail' => __( 'Recipient email', 'leat-crm' ),
					'emailHelp'      => __( 'Leave empty to receive the gift card yourself.', 'leat-crm' ),
					'emailCheckout'  => __( 'Leave empty to keep the recipient entered at checkout.', 'leat-crm' ),
					'recipientName'  => __( 'Recipient name', 'leat-crm' ),
					'message'        => __( 'Message', 'leat-crm' ),
					'deliveryDate'   => __( 'Delivery date', 'leat-crm' ),
					'deliveryHelp'   => __( 'Leave empty to send it right after purchase.', 'leat-crm' ),
					'save'           => __( 'Save', 'leat-crm' ),
					'cancel'         => __( 'Cancel', 'leat-crm' ),
					'saving'         => __( 'Saving…', 'leat-crm' ),
					'split'          => __( 'Send to different people', 'leat-crm' ),
					/* translators: %d: number of gift cards on the line */
					'sharedNote'     => __( 'All %d gift cards on this line go to the same recipient.', 'leat-crm' ),
					'error'          => __( 'Something went wrong. Please try again.', 'leat-crm' ),
				),
			)
		);
	}

	/**
	 * The classic Edit button, carrying the line's data for the modal.
	 *
	 * @param array  $cart_item Cart item.
	 * @param string $key       Cart item key.
	 * @return string
	 */
	private function classic_button( array $cart_item, string $key ): string {
		$data = $this->line_data( $key, $cart_item );
		if ( null === $data ) {
			return '';
		}

		return '<button type="button" class="leat-giftcard-line-edit" aria-label="' . esc_attr( $data['label'] ) . '" data-leat-line="' . esc_attr( (string) wp_json_encode( $data ) ) . '">' . esc_html__( 'Edit gift card', 'leat-crm' ) . '</button>';
	}

	/**
	 * The current cart, the line and its Leat gift card product, or an error.
	 *
	 * @param string $key Cart item key.
	 * @return array{0:\WC_Cart,1:array,2:GiftcardProduct}|\WP_Error
	 */
	private function editable_line( string $key ) {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		$item = $cart && '' !== $key ? $cart->get_cart_item( $key ) : array();
		// Only lines with a chosen amount, like the ones the modal is shown for: a line added before
		// its product's conversion keeps selling on the old terms until checkout.
		if ( empty( $item ) || ! ( $item['data'] ?? null ) instanceof GiftcardProduct || ! is_array( $item[ GiftcardProductType::CART_KEY ] ?? null ) || ! $this->personalization->is_enabled_for_product( (int) $item['product_id'] ) ) {
			return new \WP_Error( 'leat_giftcard_line_missing', __( 'This gift card is no longer in your cart. Please refresh the page.', 'leat-crm' ), array( 'field' => '' ) );
		}

		return array( $cart, $item, $item['data'] );
	}

	/**
	 * Put the new lines in place of the old one and recalculate.
	 *
	 * @param \WC_Cart $cart  Cart.
	 * @param string   $key   The line being replaced.
	 * @param array[]  $items New lines.
	 * @return string[] Their keys.
	 */
	private function store( $cart, string $key, array $items ): array {
		$keyed = array();
		foreach ( $items as $item ) {
			$data         = array_diff_key( $item, array_flip( self::LINE_KEYS ) );
			$id           = $cart->generate_cart_id( (int) $item['product_id'], (int) ( $item['variation_id'] ?? 0 ), (array) ( $item['variation'] ?? array() ), $data );
			$keyed[ $id ] = $item;
		}

		$cart->set_cart_contents( self::replace_line( $cart->get_cart_contents(), $key, $keyed ) );
		$cart->calculate_totals();

		return array_map( 'strval', array_keys( $keyed ) );
	}
}
