<?php
/**
 * Coupons List Block
 *
 * Minimal server-side implementation that renders an empty container.
 * All content is rendered client-side via React for consistency and freshness.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Settings;

/**
 * Coupons List Block
 *
 * Displays user's available coupons from loyalty program.
 *
 * @since 1.7.0
 */
class CouponsListBlock extends AbstractBlock {

	/**
	 * Contact repository for checking enrollment status.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Settings                       $settings Settings instance.
	 * @param LeatContactRepositoryInterface $contact_repository Contact repository.
	 */
	public function __construct(
		Settings $settings,
		LeatContactRepositoryInterface $contact_repository
	) {
		parent::__construct( $settings );
		$this->contact_repository = $contact_repository;
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/coupons-list';
	}

	/**
	 * Initialize the block.
	 *
	 * @return void
	 */
	public function init(): void {
		parent::init();
		add_action( 'init', array( $this, 'register_block' ), 20 );
	}

	/**
	 * Register scripts and styles for the block.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Assets are registered via block.json.
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets(): void {
		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/coupons-list' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/coupons-list' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Server-side rendering is minimal - just outputs a container with data attributes
	 * for React to hydrate. All actual content is rendered client-side.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string Rendered block HTML.
	 */
	public function render_block( $attributes, $content = '' ): string {
		$this->enqueue_frontend_assets();

		// Extract attributes with defaults.
		$columns                              = $attributes['columns'] ?? 2;
		$card_label_level                     = $attributes['cardLabelLevel'] ?? 4;
		$button_text_sign_in                  = $attributes['buttonTextSignIn'] ?? __( 'Sign In', 'leat-crm' );
		$button_text_voucher_terms            = $attributes['buttonTextVoucherTerms'] ?? __( 'Voucher terms', 'leat-crm' );
		$button_text_copy_code                = $attributes['buttonTextCopyCode'] ?? __( 'Copy code', 'leat-crm' );
		$button_text_add_to_cart              = $attributes['buttonTextAddToCart'] ?? __( 'Add to cart', 'leat-crm' );
		$discount_code_label                  = $attributes['discountCodeLabel'] ?? __( 'Discount code', 'leat-crm' );
		$message_guest                        = $attributes['messageGuest'] ?? __( 'Please sign in to view your coupons', 'leat-crm' );
		$message_not_enrolled                 = $attributes['messageNotEnrolled'] ?? __( 'Join our program to earn exclusive coupons', 'leat-crm' );
		$empty_state_message                  = $attributes['emptyStateMessage'] ?? __( "You don't have any coupons yet", 'leat-crm' );
		$empty_state_button_text_guest        = $attributes['emptyStateButtonTextGuest'] ?? __( 'Sign In', 'leat-crm' );
		$empty_state_button_text_not_enrolled = $attributes['emptyStateButtonTextNotEnrolled'] ?? __( 'Join Program', 'leat-crm' );
		$show_enrollment_prompt               = $attributes['showEnrollmentPrompt'] ?? true;
		$button_text_color                    = $attributes['buttonTextColor'] ?? '';
		$button_background_color              = $attributes['buttonBackgroundColor'] ?? '';

		// Build data attributes for React hydration.
		$data_attributes = array(
			'data-block-type'                           => 'coupons-list',
			'data-columns'                              => esc_attr( $columns ),
			'data-card-label-level'                     => esc_attr( $card_label_level ),
			'data-button-text-sign-in'                  => esc_attr( $button_text_sign_in ),
			'data-button-text-voucher-terms'            => esc_attr( $button_text_voucher_terms ),
			'data-button-text-copy-code'                => esc_attr( $button_text_copy_code ),
			'data-button-text-add-to-cart'              => esc_attr( $button_text_add_to_cart ),
			'data-discount-code-label'                  => esc_attr( $discount_code_label ),
			'data-message-guest'                        => esc_attr( $message_guest ),
			'data-message-not-enrolled'                 => esc_attr( $message_not_enrolled ),
			'data-empty-state-message'                  => esc_attr( $empty_state_message ),
			'data-empty-state-button-text-guest'        => esc_attr( $empty_state_button_text_guest ),
			'data-empty-state-button-text-not-enrolled' => esc_attr( $empty_state_button_text_not_enrolled ),
			'data-show-enrollment-prompt'               => esc_attr( $show_enrollment_prompt ? 'true' : 'false' ),
			'data-button-text-color'                    => esc_attr( $button_text_color ),
			'data-button-background-color'              => esc_attr( $button_background_color ),
		);

		$wrapper_attributes = get_block_wrapper_attributes( $data_attributes );

		// Render minimal container for React hydration.
		return sprintf(
			'<div %s>%s</div>',
			$wrapper_attributes,
			'<div class="leat-coupons-list__loading">' . esc_html__( 'Loading coupons...', 'leat-crm' ) . '</div>'
		);
	}
}
