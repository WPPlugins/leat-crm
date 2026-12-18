<?php
/**
 * Earn Rules List Block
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
 * Earn Rules List Block
 *
 * @since 1.6.0
 */
class EarnRulesListBlock extends AbstractBlock {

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
		return 'leat/earn-rules-list';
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
		if ( $registry->is_registered( 'leat/earn-rules-list' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/earn-rules-list' ),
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

		// Serialize badgeStyle for data attribute.
		$badge_style_json = ! empty( $attributes['badgeStyle'] ) ? wp_json_encode( $attributes['badgeStyle'] ) : '';

		// Build wrapper attributes.
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'                           => 'leat-earn-rules-list ' . $block_id,
				'data-enrollment-status'          => $enrollment_status,
				'data-columns'                    => esc_attr( $attributes['columns'] ?? 2 ),
				'data-show-claimed'               => esc_attr( $attributes['showClaimedRules'] ?? true ? 'true' : 'false' ),
				'data-show-to-guests'             => esc_attr( $attributes['showToGuests'] ?? true ? 'true' : 'false' ),
				'data-show-rules-to-not-enrolled' => esc_attr( $attributes['showRulesToNotEnrolled'] ?? true ? 'true' : 'false' ),
				'data-card-label-level'           => esc_attr( $attributes['cardLabelLevel'] ?? 4 ),
				'data-button-text-join'           => esc_attr( $attributes['buttonTextJoin'] ?? __( 'Join Program', 'leat-crm' ) ),
				'data-button-text-sign-in'        => esc_attr( $attributes['buttonTextSignIn'] ?? __( 'Sign In to Claim', 'leat-crm' ) ),
				'data-button-text-claim'          => esc_attr( $attributes['buttonTextClaim'] ?? __( 'Claim', 'leat-crm' ) ),
				'data-button-text-claimed'        => esc_attr( $attributes['buttonTextClaimed'] ?? __( 'Completed', 'leat-crm' ) ),
				'data-button-text-automatic'      => esc_attr( $attributes['buttonTextAutomatic'] ?? __( 'Automatic', 'leat-crm' ) ),
				'data-button-text-birthday'       => esc_attr( $attributes['buttonTextBirthday'] ?? __( 'Add your birthday', 'leat-crm' ) ),
				'data-button-text-subscribe'      => esc_attr( $attributes['buttonTextSubscribe'] ?? __( 'Subscribe', 'leat-crm' ) ),
				'data-empty-state-text'           => esc_attr( $attributes['emptyStateText'] ?? __( 'No earning opportunities available at this time.', 'leat-crm' ) ),
				'data-badge-text-color'           => ! empty( $attributes['badgeTextColor'] ) ? esc_attr( $attributes['badgeTextColor'] ) : '',
				'data-badge-background-color'     => ! empty( $attributes['badgeBackgroundColor'] ) ? esc_attr( $attributes['badgeBackgroundColor'] ) : '',
				'data-badge-style'                => ! empty( $badge_style_json ) ? esc_attr( $badge_style_json ) : '',
				'data-button-text-color'          => ! empty( $attributes['buttonTextColor'] ) ? esc_attr( $attributes['buttonTextColor'] ) : '',
				'data-button-background-color'    => ! empty( $attributes['buttonBackgroundColor'] ) ? esc_attr( $attributes['buttonBackgroundColor'] ) : '',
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

		// Handle text color - check both custom colors and preset slugs.
		$text_color = null;
		if ( ! empty( $attributes['buttonStyle']['color']['text'] ) ) {
			// Custom color from buttonStyle attribute.
			$text_color = $attributes['buttonStyle']['color']['text'];
		} elseif ( ! empty( $attributes['buttonTextColor'] ) ) {
			// Preset slug - convert to CSS variable.
			$text_color = sprintf( 'var(--wp--preset--color--%s)', $attributes['buttonTextColor'] );
		}

		// The values land in a raw <style> element, where esc_attr() does not stop
		// a value from closing the declaration, so only plain CSS values are kept.
		$text_color = CssValue::value( $text_color );
		if ( '' !== $text_color ) {
			$styles[] = sprintf( 'color: %s !important;', esc_attr( $text_color ) );
		}

		// Handle background color - check both custom colors and preset slugs.
		$bg_color = null;
		if ( ! empty( $attributes['buttonStyle']['color']['background'] ) ) {
			// Custom color from buttonStyle attribute.
			$bg_color = $attributes['buttonStyle']['color']['background'];
		} elseif ( ! empty( $attributes['buttonBackgroundColor'] ) ) {
			// Preset slug - convert to CSS variable.
			$bg_color = sprintf( 'var(--wp--preset--color--%s)', $attributes['buttonBackgroundColor'] );
		}

		$bg_color = CssValue::value( $bg_color );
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
