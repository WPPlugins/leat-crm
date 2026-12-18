<?php
/**
 * Gift card coupon integration for WooCommerce Blocks.
 *
 * @package Leat
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;

/**
 * Class GiftcardCouponIntegration
 *
 * Adds gift card balance checking functionality to WooCommerce Blocks.
 */
class GiftcardCouponIntegration extends AbstractWooCommerceBlockIntegration {

	/**
	 * The name of the integration.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'leat-giftcard-coupon';
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/giftcard-coupon';
	}

	/**
	 * Enqueue assets when blocks are present.
	 *
	 * @return void
	 */
	public function enqueue_block_assets(): void {
		// Always enqueue on cart and checkout pages, regardless of block detection.
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			wp_enqueue_script( 'leat-giftcard-checkout-integration' );
			wp_enqueue_style( 'leat-giftcard-checkout-integration' );
		} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
			wp_enqueue_script( 'leat-giftcard-checkout-integration' );
			wp_enqueue_style( 'leat-giftcard-checkout-integration' );
		} elseif ( has_block( 'woocommerce/checkout' ) || has_block( 'woocommerce/cart' ) ) {
			wp_enqueue_script( 'leat-giftcard-checkout-integration' );
			wp_enqueue_style( 'leat-giftcard-checkout-integration' );
		}
	}

	/**
	 * Register scripts and styles for the integration.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		wp_add_inline_script(
			'leat-giftcard-checkout-integration',
			'if (typeof wp === "undefined" || typeof wp.plugins === "undefined") { console.error("wp.plugins is not available"); }',
			'before'
		);

		$this->localize_script(
			'leat-giftcard-checkout-integration',
			'leatGiftCardConfig',
			$this->get_script_data()
		);
	}

	/**
	 * Returns an array of script handles to enqueue in the frontend context.
	 *
	 * @return string[]
	 */
	public function get_script_handles(): array {
		return array( 'leat-giftcard-checkout-integration' );
	}

	/**
	 * An array of key, value pairs of data made available to the block on the client side.
	 *
	 * @return array
	 */
	public function get_script_data(): array {
		return array(
			'ajaxUrl'                       => $this->get_ajax_url(),
			'nonce'                         => wp_create_nonce( 'wp_rest' ),
			'allowAcceptance'               => $this->settings->get_setting_value_by_id( 'giftcard_coupon_allow_acceptance' ),
			'checkingText'                  => $this->settings->get_setting_value_by_id( 'giftcard_checking_balance_text' ),
			'giftcardAppliedSuccessMessage' => $this->settings->get_setting_value_by_id( 'giftcard_success_message' ),
			'errorText'                     => __( 'Not a valid gift card or error checking balance.', 'leat-crm' ),
			'inputPlaceholder'              => $this->settings->get_setting_value_by_id( 'giftcard_input_placeholder' ),
			'applyButtonText'               => $this->settings->get_setting_value_by_id( 'giftcard_apply_button_text' ),
			'successMessage'                => $this->settings->get_setting_value_by_id( 'giftcard_success_message' ),
			'appliedSectionTitle'           => $this->settings->get_setting_value_by_id( 'giftcard_applied_section_title' ),
			'balanceText'                   => $this->settings->get_setting_value_by_id( 'giftcard_balance_text' ),
			'formTitle'                     => $this->settings->get_setting_value_by_id( 'giftcard_form_title' ),
		);
	}
}
