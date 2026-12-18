<?php
/**
 * Join Program Button Block
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;
use Leat\Infrastructure\Repositories\LeatContactRepository;

/**
 * Join Program Button Block
 *
 * Simple button block for joining the loyalty program.
 */
class JoinProgramButton extends AbstractBlock {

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
		return 'leat/join-program-button';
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
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/join-program-button' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/join-program-button' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Server-side rendered to prevent content flash.
	 * React will hydrate for interactivity (button clicks, loading states).
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string Rendered block HTML.
	 */
	public function render_block( $attributes, $content = '' ): string {
		// Get block attributes with defaults.
		$text          = $attributes['text'] ?? __( 'Join Loyalty Program', 'leat-crm' );
		$login_text    = $attributes['loginText'] ?? __( 'Login to Join', 'leat-crm' );
		$enrolled_text = $attributes['enrolledText'] ?? __( 'You\'re already a member!', 'leat-crm' );

		// Get contact and enrollment status in one call to avoid duplicate queries.
		$contact           = $this->get_contact();
		$enrollment_status = $this->determine_enrollment_status( $contact );

		// Don't render button for enrolled users (typical use case).
		if ( 'enrolled' === $enrollment_status ) {
			return '';
		}

		// Get the appropriate button text based on enrollment status.
		$button_text = $this->get_button_text_from_status( $text, $login_text, $enrollment_status );

		// Build button attributes with data attributes for React hydration.
		// Note: We need to add wp-block-button__link and wp-element-button classes manually.
		// since get_block_wrapper_attributes() will add the main block class.
		$current_user      = wp_get_current_user();
		$button_attributes = get_block_wrapper_attributes(
			array(
				'class'                      => 'wp-block-button__link wp-element-button leat-block-components-button leat-button--pill',
				'type'                       => 'button',
				// Existing hydration attributes.
				'data-text'                  => esc_attr( $text ),
				'data-login-text'            => esc_attr( $login_text ),
				'data-enrolled-text'         => esc_attr( $enrolled_text ),
				// Enrollment state (avoids async timing issue in frontend).
				'data-enrollment-status'     => esc_attr( $enrollment_status ),
				// User name pre-fill (empty strings for guests).
				'data-first-name'            => esc_attr( $current_user->first_name ),
				'data-last-name'             => esc_attr( $current_user->last_name ),
				'data-email'                 => esc_attr( $current_user->user_email ),
				// Modal text / toggle attributes.
				'data-show-first-name'       => ( $attributes['showFirstName'] ?? true ) ? 'true' : 'false',
				'data-show-last-name'        => ( $attributes['showLastName'] ?? true ) ? 'true' : 'false',
				'data-first-name-label'      => esc_attr( $attributes['firstNameLabel'] ?? 'First name' ),
				'data-last-name-label'       => esc_attr( $attributes['lastNameLabel'] ?? 'Last name' ),
				'data-email-label'           => esc_attr( $attributes['emailLabel'] ?? 'Email address' ),
				'data-modal-title'           => esc_attr( $attributes['modalTitle'] ?? 'Join our loyalty program' ),
				'data-submit-text'           => esc_attr( $attributes['submitText'] ?? 'Join now' ),
				'data-account-creation-note' => esc_attr( $attributes['accountCreationNote'] ?? 'A free account will be created for you automatically.' ),
				'data-success-title'         => esc_attr( $attributes['successTitle'] ?? 'Welcome' ),
				'data-success-message'       => esc_attr( $attributes['successMessage'] ?? "You've successfully joined our loyalty program." ),
			)
		);

		// Return button wrapped in wp-block-button div for proper styling.
		// This matches the WordPress core button block structure.
		// React will hydrate to add click handlers and loading states.
		return sprintf(
			'<div class="wp-block-button"><button %s>%s</button></div>',
			$button_attributes,
			esc_html( $button_text )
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
	 * Get the appropriate button text based on enrollment status.
	 *
	 * @param string $text        Text for logged in but not enrolled users.
	 * @param string $login_text  Text for guest users.
	 * @param string $enrollment_status The enrollment status.
	 * @return string The button text.
	 */
	private function get_button_text_from_status(
		string $text,
		string $login_text,
		string $enrollment_status
	): string {
		switch ( $enrollment_status ) {
			case 'guest':
				return $login_text;

			case 'loggedInNotEnrolled':
				return $text;

			case 'enrolled':
				// This case shouldn't be reached since we return early for enrolled users.
				return '';

			default:
				return $text;
		}
	}
}
