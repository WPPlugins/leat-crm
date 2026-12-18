<?php
/**
 * Loyalty Paragraph Block
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Utils\Common;

/**
 * Loyalty Paragraph Block
 *
 * Dynamic paragraph block that changes based on user enrollment status.
 * Supports variable replacement for {{credits}} and {{credits_currency}}.
 */
class LoyaltyParagraph extends AbstractBlock {

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Settings              $settings The settings instance.
	 * @param LeatContactRepository $contact_repository The contact repository instance.
	 */
	public function __construct( Settings $settings, LeatContactRepository $contact_repository ) {
		parent::__construct( $settings );
		$this->contact_repository = $contact_repository;
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/loyalty-paragraph';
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
		if ( $registry->is_registered( 'leat/loyalty-paragraph' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/loyalty-paragraph' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Server-side rendered to prevent content flash.
	 * React will only hydrate for enrolled users to update credits dynamically.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string Rendered block HTML.
	 */
	public function render_block( $attributes, $content = '' ): string {
		$this->enqueue_frontend_assets();

		// Get block attributes with defaults.
		$guest_text                  = $attributes['guestText'] ?? __( 'Sign up to start earning rewards on every purchase.', 'leat-crm' );
		$logged_in_not_enrolled_text = $attributes['loggedInNotEnrolledText'] ?? __( 'Join our rewards program today and start earning points.', 'leat-crm' );
		$enrolled_text               = $attributes['enrolledText'] ?? __( 'You currently have {{credits}} {{credits_currency}} available to use on your next purchase.', 'leat-crm' );
		$drop_cap                    = $attributes['dropCap'] ?? false;
		$text_align                  = $attributes['textAlign'] ?? '';
		$enable_animation            = $attributes['enableAnimation'] ?? true;

		// Get contact and enrollment status in one call to avoid duplicate queries.
		$contact           = $this->get_contact();
		$enrollment_status = $this->determine_enrollment_status( $contact );

		// Get the appropriate paragraph text based on enrollment status.
		$text = $this->get_paragraph_text_from_status( $guest_text, $logged_in_not_enrolled_text, $enrolled_text, $enrollment_status, $contact );

		// Build class array for drop cap and text alignment support.
		$classes = array();
		if ( $drop_cap ) {
			$classes[] = 'has-drop-cap';
		}
		if ( ! empty( $text_align ) ) {
			$classes[] = 'has-text-align-' . $text_align;
		}

		// Build wrapper attributes with block wrapper classes and data attributes.
		// Only include data attributes for enrolled users (React needs to update credits dynamically).
		$data_attributes = array(
			'class' => implode( ' ', $classes ),
		);

		if ( 'enrolled' === $enrollment_status ) {
			$data_attributes = array_merge(
				$data_attributes,
				array(
					'data-guest-text'                  => esc_attr( wp_kses_post( $guest_text ) ),
					'data-logged-in-not-enrolled-text' => esc_attr( wp_kses_post( $logged_in_not_enrolled_text ) ),
					'data-enrolled-text'               => esc_attr( wp_kses_post( $enrolled_text ) ),
					'data-enrollment-status'           => esc_attr( $enrollment_status ),
					'data-enable-animation'            => esc_attr( $enable_animation ? 'true' : 'false' ),
				)
			);
		}

		$wrapper_attributes = get_block_wrapper_attributes( $data_attributes );

		// Return paragraph element with server-rendered content.
		return sprintf(
			'<p %s>%s</p>',
			$wrapper_attributes,
			$text
		);
	}

	/**
	 * Get contact data for the current user.
	 *
	 * @return array|null Contact data or null if not found.
	 */
	private function get_contact(): ?array {
		if ( ! is_user_logged_in() ) {
			return null;
		}

		$user_id = get_current_user_id();

		try {
			$contact = $this->contact_repository->get_by_wp_id( $user_id, false );
			return $contact ? $contact : null;
		} catch ( \Exception $e ) {
			return null;
		}
	}


	/**
	 * Get the appropriate paragraph text based on enrollment status.
	 *
	 * @param string     $guest_text                  Text for guest users.
	 * @param string     $logged_in_not_enrolled_text Text for logged in but not enrolled users.
	 * @param string     $enrolled_text               Text for enrolled users (with variable replacement).
	 * @param string     $enrollment_status           The enrollment status.
	 * @param array|null $contact                     Contact data or null.
	 * @return string The paragraph text with variables replaced.
	 */
	private function get_paragraph_text_from_status(
		string $guest_text,
		string $logged_in_not_enrolled_text,
		string $enrolled_text,
		string $enrollment_status,
		?array $contact
	): string {
		switch ( $enrollment_status ) {
			case 'guest':
				return wp_kses_post( $guest_text );

			case 'loggedInNotEnrolled':
				return wp_kses_post( $logged_in_not_enrolled_text );

			case 'enrolled':
				if ( $contact ) {
					// Credits are nested in balance.credits.
					$credits              = $contact['balance']['credits'] ?? 0;
					$credits_name_setting = $this->settings->get_setting_value_by_id( 'credits_name' );
					$credits_currency     = \Leat\Utils\TranslatedText::get_text( $credits_name_setting );
					if ( empty( $credits_currency ) ) {
						$credits_currency = __( 'Credits', 'leat-crm' );
					}

					// Replace variables.
					$text = str_replace(
						array( '{{credits}}', '{{credits_currency}}' ),
						array( $credits, $credits_currency ),
						$enrolled_text
					);

					return wp_kses_post( $text );
				}

				// Fallback if no contact data available.
				return wp_kses_post( $enrolled_text );

			default:
				return wp_kses_post( $guest_text );
		}
	}
}
