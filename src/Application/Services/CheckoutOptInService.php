<?php
/**
 * Service for handling checkout opt-in for loyalty program.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Settings;
use Leat\Logger;
use Leat\Traits\RunsOnInit;
use Leat\Utils\TranslatedText;

/**
 * Handles opt-in checkbox for loyalty program on checkout.
 *
 * This service adds a checkbox to the WooCommerce checkout that allows
 * customers (especially guests) to opt-in to the loyalty program.
 */
class CheckoutOptInService {

	use RunsOnInit;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param Logger   $logger   Logger instance.
	 * @param Settings $settings Settings instance.
	 */
	public function __construct( Logger $logger, Settings $settings ) {
		$this->logger   = $logger;
		$this->settings = $settings;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// The field label is translated once at registration and shipped as-is to the
		// Blocks checkout, so this waits until after load_plugin_textdomain() (init:10).
		// That also keeps the settings reads out of plugins_loaded.
		$this->run_on_init( array( $this, 'register_hooks' ), 20 );
	}

	/**
	 * Register the opt-in field and hooks, unless the opt-in is switched off.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( 'on' !== $this->settings->get_setting_value_by_id( 'loyalty_opt_in_enabled' ) ) {
			return;
		}

		$this->register_checkout_field_for_blocks();

		// Add opt-in checkbox to classic checkout.
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'add_opt_in_checkbox' ), 10 );

		// Save opt-in preference to order meta (classic checkout).
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_opt_in_preference' ), 10, 1 );

		// Handle WooCommerce Blocks checkout - save the field value.
		// Not `..._update_order_meta`: at place-order time that fires before WooCommerce has
		// copied the request's additional_fields onto the order, so the checkbox read as
		// unticked whenever the buyer's last field update had not been PATCHed yet.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_opt_in_preference_blocks' ), 100, 2 );
	}

	/**
	 * Register the opt-in field for WooCommerce Blocks checkout.
	 *
	 * @return void
	 */
	public function register_checkout_field_for_blocks(): void {
		// Check if the registration function exists (WC 8.6+).
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		// Get translatable text.
		$checkbox_label = $this->get_translatable_setting( 'loyalty_opt_in_checkbox_label', __( 'I want to earn loyalty points with this order', 'leat-crm' ) );

		// Get default checked state.
		$default_checked = $this->settings->get_setting_value_by_id( 'loyalty_opt_in_default_checked' ) === 'on';

		// Build registration config.
		$field_config = array(
			'id'       => 'leat/loyalty-opt-in',
			'label'    => $checkbox_label,
			'type'     => 'checkbox',
			'location' => 'order',
			'required' => false,
			'default'  => $default_checked,
		);

		// Use the 'hidden' property to conditionally show field based on user authentication.
		// If show_for_authenticated is OFF, hide the field for logged-in users (user_id > 0).
		if ( ! $this->show_for_authenticated() ) {
			// Hide field when user ID is NOT 0 (i.e., user is logged in).
			$field_config['hidden'] = array(
				'customer' => array(
					'properties' => array(
						'id' => array(
							'minimum' => 1, // Hide if user ID >= 1 (logged in).
						),
					),
				),
			);
		}

		woocommerce_register_additional_checkout_field( $field_config );
	}

	/**
	 * Add opt-in checkbox to checkout page.
	 *
	 * @return void
	 */
	public function add_opt_in_checkbox(): void {
		$user_id = get_current_user_id();

		// If user is authenticated and we don't show checkbox for authenticated users, skip.
		if ( $user_id && ! $this->show_for_authenticated() ) {
			return;
		}

		// Get translatable text.
		$checkbox_label = $this->get_translatable_setting( 'loyalty_opt_in_checkbox_label', __( 'I want to earn loyalty points with this order', 'leat-crm' ) );

		// Get default checked state.
		$default_checked = $this->settings->get_setting_value_by_id( 'loyalty_opt_in_default_checked' ) === 'on';

		// Check if user has previously opted in (stored in session).
		$previously_opted_in = WC()->session ? WC()->session->get( 'leat_loyalty_opt_in', $default_checked ) : $default_checked;

		woocommerce_form_field(
			'leat_loyalty_opt_in',
			array(
				'type'    => 'checkbox',
				'class'   => array( 'form-row-wide', 'leat-loyalty-opt-in' ),
				'label'   => esc_html( $checkbox_label ),
				'default' => $previously_opted_in ? 1 : 0,
			),
			$previously_opted_in ? 1 : 0
		);
	}

	/**
	 * Save opt-in preference to order meta.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function save_opt_in_preference( $order_id ): void {
		// Get the order object.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Check if this is a blocks checkout by looking for the blocks-specific meta key.
		// If it exists, the blocks handler will handle it, so skip this classic handler.
		if ( $order->get_meta( '_wc_other/leat/loyalty-opt-in' ) !== '' ) {
			$this->logger->info( 'Skipping classic opt-in handler for blocks checkout', array( 'order_id' => $order_id ) );
			return;
		}

		// Check if checkbox was shown to the user.
		// If user is authenticated and we don't show for authenticated, skip saving.
		// This allows authenticated users to automatically participate without explicit opt-in.
		$user_id = $order->get_user_id();
		if ( $user_id && ! $this->show_for_authenticated() ) {
			$this->logger->info( 'Skipping opt-in save for authenticated user (checkbox not shown)', array( 'order_id' => $order_id ) );
			// Don't set any meta - this allows has_customer_opted_in() to return true by default.
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$opt_in = isset( $_POST['leat_loyalty_opt_in'] ) ? 1 : 0;

		// Save to order meta using WooCommerce API.
		$order->update_meta_data( '_leat_loyalty_opt_in', $opt_in );
		$order->save();

		// Save to session for next checkout.
		if ( WC()->session ) {
			WC()->session->set( 'leat_loyalty_opt_in', $opt_in );
		}

		$this->logger->info(
			"Loyalty opt-in preference saved for order {$order_id}: " . ( $opt_in ? 'yes' : 'no' ),
			array(
				'order_id' => $order_id,
				'opt_in'   => $opt_in,
			)
		);
	}

	/**
	 * Save opt-in preference for WooCommerce Blocks checkout.
	 *
	 * @param \WC_Order             $order   Order object.
	 * @param \WP_REST_Request|null $request The Store API request (unused; the field is already on the order).
	 * @return void
	 */
	public function save_opt_in_preference_blocks( $order, $request = null ): void {
		unset( $request );

		// Check if checkbox was shown to the user.
		// If user is authenticated and we don't show for authenticated, skip saving.
		// This allows authenticated users to automatically participate without explicit opt-in.
		$user_id = $order->get_user_id();
		if ( $user_id && ! $this->show_for_authenticated() ) {
			$this->logger->info( 'Skipping opt-in save for authenticated user (checkbox not shown) - blocks', array( 'order_id' => $order->get_id() ) );
			// Don't set any meta - this allows has_customer_opted_in() to return true by default.
			return;
		}

		// Get the field value directly from order meta.
		// WooCommerce stores additional checkout fields with location "order" as "_wc_other/{namespace}/{field-name}".
		$field_value = $order->get_meta( '_wc_other/leat/loyalty-opt-in' );
		$opt_in      = $field_value ? 1 : 0;

		// Save to our own meta key for consistency.
		$order->update_meta_data( '_leat_loyalty_opt_in', $opt_in );
		$order->save();

		// Save to session for next checkout.
		if ( WC()->session ) {
			WC()->session->set( 'leat_loyalty_opt_in', $opt_in );
		}

		$this->logger->info(
			"Loyalty opt-in preference saved for order {$order->get_id()} (blocks): " . ( $opt_in ? 'yes' : 'no' ),
			array(
				'order_id' => $order->get_id(),
				'opt_in'   => $opt_in,
			)
		);
	}

	/**
	 * Check if customer opted in for loyalty program.
	 *
	 * @param \WC_Order     $order    Order object.
	 * @param Settings|null $settings Settings instance. Defaults to a fresh instance.
	 * @return bool True if customer opted in, false otherwise.
	 */
	public static function has_customer_opted_in( $order, ?Settings $settings = null ): bool {
		// If opt-in is not enabled, assume all customers are opted in (backward compatibility).
		$settings = $settings ?? new Settings();
		if ( $settings->get_setting_value_by_id( 'loyalty_opt_in_enabled' ) !== 'on' ) {
			return true;
		}

		// Get opt-in preference from order meta.
		$opt_in = $order->get_meta( '_leat_loyalty_opt_in' );

		// If no preference is stored, check default behavior.
		if ( '' === $opt_in ) {
			// For backward compatibility, if no preference is set, assume opted in.
			return true;
		}

		return (bool) $opt_in;
	}

	/**
	 * Whether logged-in customers are asked to opt in too.
	 *
	 * @return bool
	 */
	private function show_for_authenticated(): bool {
		return 'on' === $this->settings->get_setting_value_by_id( 'loyalty_opt_in_show_for_authenticated' );
	}

	/**
	 * Get translatable setting value.
	 *
	 * @param string $setting_id Setting ID.
	 * @param string $default    Default value.
	 * @return string
	 */
	private function get_translatable_setting( $setting_id, $default ): string { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames
		$value = $this->settings->get_setting_value_by_id( $setting_id );

		if ( ! $value ) {
			return $default;
		}

		// Use the standard TranslatedText utility to handle translations.
		$translated = TranslatedText::get_text( $value );

		return ! empty( $translated ) ? $translated : $default;
	}
}
