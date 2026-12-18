<?php
/**
 * Tiers List Block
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
 * Tiers List Block
 *
 * @since 1.6.0
 */
class TiersListBlock extends AbstractBlock {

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
		return 'leat/tiers-list';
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
		if ( $registry->is_registered( 'leat/tiers-list' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/tiers-list' ),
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

		// Generate button styles from color attributes.
		$button_styles = $this->generate_button_styles( $attributes );

		// Generate unique ID for this block instance.
		$block_id = 'wp-block-' . md5( wp_json_encode( $attributes ) );

		// Build wrapper attributes.
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'                                => 'leat-tiers-list ' . $block_id,
				'data-enrollment-status'               => $enrollment_status,
				'data-columns'                         => esc_attr( $attributes['columns'] ?? 3 ),
				'data-card-label-level'                => esc_attr( $attributes['cardLabelLevel'] ?? 4 ),
				'data-button-text-join'                => esc_attr( $attributes['buttonTextJoin'] ?? __( 'Join Program', 'leat-crm' ) ),
				'data-button-text-sign-in'             => esc_attr( $attributes['buttonTextSignIn'] ?? __( 'Sign In to Join', 'leat-crm' ) ),
				'data-badge-text-active'               => esc_attr( $attributes['badgeTextActive'] ?? __( 'Active tier', 'leat-crm' ) ),
				'data-badge-text-achieved'             => esc_attr( $attributes['badgeTextAchieved'] ?? __( 'Achieved', 'leat-crm' ) ),
				'data-show-description'                => esc_attr( $attributes['showDescription'] ?? true ? 'true' : 'false' ),
				'data-show-perks'                      => esc_attr( $attributes['showPerks'] ?? true ? 'true' : 'false' ),
				'data-image-height'                    => esc_attr( $attributes['imageHeight'] ?? 200 ),
				'data-image-fit'                       => esc_attr( $attributes['imageFit'] ?? 'cover' ),
				'data-tier-order'                      => esc_attr( $attributes['tierOrder'] ?? 'lowToHigh' ),
				'data-button-text-color'               => ! empty( $attributes['buttonTextColor'] ) ? esc_attr( $attributes['buttonTextColor'] ) : '',
				'data-button-background-color'         => ! empty( $attributes['buttonBackgroundColor'] ) ? esc_attr( $attributes['buttonBackgroundColor'] ) : '',
				'data-badge-active-background-color'   => ! empty( $attributes['badgeActiveBackgroundColor'] ) ? esc_attr( $attributes['badgeActiveBackgroundColor'] ) : '',
				'data-badge-active-text-color'         => ! empty( $attributes['badgeActiveTextColor'] ) ? esc_attr( $attributes['badgeActiveTextColor'] ) : '',
				'data-badge-achieved-background-color' => ! empty( $attributes['badgeAchievedBackgroundColor'] ) ? esc_attr( $attributes['badgeAchievedBackgroundColor'] ) : '',
				'data-badge-achieved-text-color'       => ! empty( $attributes['badgeAchievedTextColor'] ) ? esc_attr( $attributes['badgeAchievedTextColor'] ) : '',
			)
		);

		// Return container with inline button styles if colors are set.
		return sprintf( '<div %s>%s</div>', $wrapper_attributes, $button_styles );
	}

	/**
	 * Generate inline styles for buttons based on color attributes.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Inline style tag or empty string.
	 */
	private function generate_button_styles( $attributes ): string {
		$styles = array();

		// The values land in a raw <style> element, where esc_attr() does not stop
		// a value from closing the declaration, so only plain CSS values are kept.

		// Handle text color.
		$text_color = CssValue::value( $attributes['buttonTextColor'] ?? '' );
		if ( '' !== $text_color ) {
			$styles[] = sprintf( 'color: %s !important;', esc_attr( $text_color ) );
		}

		// Handle background color.
		$bg_color = CssValue::value( $attributes['buttonBackgroundColor'] ?? '' );
		if ( '' !== $bg_color ) {
			$styles[] = sprintf( 'background-color: %s !important;', esc_attr( $bg_color ) );
		}

		// If no styles, return empty.
		if ( empty( $styles ) ) {
			return '';
		}

		// Generate unique ID for this block instance.
		$block_id = 'wp-block-' . md5( wp_json_encode( $attributes ) );

		// Return scoped style tag.
		return sprintf(
			'<style>.%s .leat-block-components-button.contained { %s }</style>',
			esc_attr( $block_id ),
			implode( ' ', $styles )
		);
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
		$contact = $this->contact_repository->get_by_wp_id( $user_id, false );

		return $this->determine_enrollment_status( $contact );
	}
}
