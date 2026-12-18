<?php
/**
 * Spend Rules List Block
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
 * Spend Rules List Block
 *
 * Displays available rewards that users can redeem with their loyalty credits.
 *
 * @since 1.6.0
 */
class SpendRulesListBlock extends AbstractBlock {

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
		return 'leat/spend-rules-list';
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
		if ( $registry->is_registered( 'leat/spend-rules-list' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/spend-rules-list' ),
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Returns minimal HTML container with data attributes for React hydration.
	 * All content rendering happens client-side.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Rendered HTML.
	 */
	public function render( $attributes ): string {
		$this->enqueue_frontend_assets();

		// Determine enrollment status.
		$enrollment_status = $this->get_enrollment_status();

		// Prepare data attributes array.
		$data_attributes = array(
			'class'                                     => 'leat-spend-rules-list',
			'data-enrollment-status'                    => $enrollment_status,
			'data-block-type'                           => 'spend-rules-list',
			'data-columns'                              => esc_attr( $attributes['columns'] ?? 3 ),
			'data-show-rules-to-not-enrolled'           => esc_attr( $attributes['showRulesToNotEnrolled'] ?? true ? 'true' : 'false' ),
			'data-card-label-level'                     => esc_attr( $attributes['cardLabelLevel'] ?? 4 ),
			'data-button-text-sign-in'                  => esc_attr( $attributes['buttonTextSignIn'] ?? __( 'Sign In', 'leat-crm' ) ),
			'data-button-text-join'                     => esc_attr( $attributes['buttonTextJoin'] ?? __( 'Join Program', 'leat-crm' ) ),
			'data-button-text-redeem'                   => esc_attr( $attributes['buttonTextRedeem'] ?? __( 'Redeem', 'leat-crm' ) ),
			'data-message-insufficient-credits'         => esc_attr( $attributes['messageInsufficientCredits'] ?? __( 'Insufficient credits', 'leat-crm' ) ),
			'data-message-redeem-success'               => esc_attr( $attributes['messageRedeemSuccess'] ?? __( 'Coupon code: {{coupon}}', 'leat-crm' ) ),
			'data-message-guest'                        => esc_attr( $attributes['messageGuest'] ?? __( 'Please sign in to see available rewards', 'leat-crm' ) ),
			'data-message-not-enrolled'                 => esc_attr( $attributes['messageNotEnrolled'] ?? __( 'Join our program to unlock exclusive rewards', 'leat-crm' ) ),
			'data-empty-state-message'                  => esc_attr( $attributes['emptyStateMessage'] ?? __( 'No rewards available at this time', 'leat-crm' ) ),
			'data-empty-state-button-text-guest'        => esc_attr( $attributes['emptyStateButtonTextGuest'] ?? __( 'Sign In', 'leat-crm' ) ),
			'data-empty-state-button-text-not-enrolled' => esc_attr( $attributes['emptyStateButtonTextNotEnrolled'] ?? __( 'Join Program', 'leat-crm' ) ),
			'data-progress-meter-text'                  => esc_attr( $attributes['progressMeterText'] ?? __( 'Earn {{remaining_credits}} more {{credits_currency}} to unlock', 'leat-crm' ) ),
			'data-image-height'                         => esc_attr( $attributes['imageHeight'] ?? 200 ),
			'data-image-fit'                            => esc_attr( $attributes['imageFit'] ?? 'cover' ),
			'data-button-text-color'                    => ! empty( $attributes['buttonTextColor'] ) ? esc_attr( $attributes['buttonTextColor'] ) : '',
			'data-button-background-color'              => ! empty( $attributes['buttonBackgroundColor'] ) ? esc_attr( $attributes['buttonBackgroundColor'] ) : '',
			'data-button-text-location-only'            => esc_attr( $attributes['buttonTextLocationOnly'] ?? __( 'Claimable on location only', 'leat-crm' ) ),
			'data-show-product-photo'                   => esc_attr( ! empty( $attributes['showProductPhoto'] ) ? 'true' : 'false' ),
			'data-image-aspect-ratio'                   => esc_attr( $attributes['imageAspectRatio'] ?? '1:1' ),
		);

		// Build wrapper attributes.
		$wrapper_attributes = get_block_wrapper_attributes( $data_attributes );

		// React hydrates the children and applies button colors as inline styles.
		return sprintf( '<div %s></div>', $wrapper_attributes );
	}

	/**
	 * Get enrollment status for current user.
	 *
	 * @return string 'guest', 'loggedInNotEnrolled', or 'enrolled'
	 */
	private function get_enrollment_status(): string {
		if ( ! is_user_logged_in() ) {
			return 'guest';
		}

		$user_id = get_current_user_id();
		$contact = $this->contact_repository->get_by_wp_id( (string) $user_id, false );

		return $this->determine_enrollment_status( $contact );
	}
}
