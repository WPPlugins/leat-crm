<?php
/**
 * Loyalty Heading Block
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Utils\Common;

/**
 * Loyalty Heading Block
 *
 * Dynamic heading block that changes based on user enrollment status.
 * Supports variable replacement for {{credits}} and {{credits_currency}}.
 */
class LoyaltyHeading extends AbstractBlock {

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * WordPress contact repository instance.
	 *
	 * @var WPContactRepository
	 */
	private $wp_contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Settings              $settings The settings instance.
	 * @param LeatContactRepository $contact_repository The contact repository instance.
	 * @param WPContactRepository   $wp_contact_repository The WP contact repository instance.
	 */
	public function __construct( Settings $settings, LeatContactRepository $contact_repository, WPContactRepository $wp_contact_repository ) {
		parent::__construct( $settings );
		$this->contact_repository    = $contact_repository;
		$this->wp_contact_repository = $wp_contact_repository;
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/loyalty-heading';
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

		$this->localize_enrollment_data();
	}

	/**
	 * Localize enrollment data for server-side hydration.
	 *
	 * Outputs the contact data as inline script so React can hydrate without
	 * fetching from the API first, preventing the 0 → actual_credits animation.
	 *
	 * @return void
	 */
	private function localize_enrollment_data(): void {
		// Get contact data in the same way as render_block() does.
		$contact           = $this->get_contact();
		$enrollment_status = $this->determine_enrollment_status( $contact );

		// Get claimed rewards for enrolled users.
		$claimed_rewards = array();
		if ( 'enrolled' === $enrollment_status && is_user_logged_in() ) {
			$claimed_rewards = $this->wp_contact_repository->get_user_reward_logs( get_current_user_id() );
		}

		$credits_currency = \Leat\Utils\TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'credits_name' ) );
		if ( ! $credits_currency ) {
			$credits_currency = __( 'Credits', 'leat-crm' );
		}

		// Build enrollment data object.
		$enrollment_data = array(
			'status'          => $enrollment_status,
			'contact'         => $contact,
			'claimedRewards'  => $claimed_rewards,
			'creditsCurrency' => $credits_currency,
		);

		// Output inline script before the main frontend script loads.
		wp_add_inline_script(
			'leat-frontend-init',
			sprintf(
				'window.leatEnrollmentData = %s;',
				wp_json_encode( $enrollment_data )
			),
			'before'
		);
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/loyalty-heading' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/loyalty-heading' ),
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
		$guest_text                  = $attributes['guestText'] ?? __( 'Join our rewards program', 'leat-crm' );
		$logged_in_not_enrolled_text = $attributes['loggedInNotEnrolledText'] ?? __( 'Ready to start earning rewards?', 'leat-crm' );
		$enrolled_text               = $attributes['enrolledText'] ?? __( 'Welcome back! You have {{credits}} {{credits_currency}}', 'leat-crm' );
		$level                       = $attributes['level'] ?? 2;
		$text_align                  = $attributes['textAlign'] ?? 'left';
		$enable_animation            = $attributes['enableAnimation'] ?? true;

		// Get contact and enrollment status in one call to avoid duplicate queries.
		$contact           = $this->get_contact();
		$enrollment_status = $this->determine_enrollment_status( $contact );

		// Get the appropriate heading text based on enrollment status.
		$text = $this->get_heading_text_from_status( $guest_text, $logged_in_not_enrolled_text, $enrolled_text, $enrollment_status, $contact );

		// Build wrapper attributes with block wrapper classes and data attributes.
		// Only include data attributes for enrolled users (React needs to update credits dynamically).
		// The client renders these texts as HTML, so they get the same wp_kses_post as the server copy.
		$data_attributes = array();
		if ( 'enrolled' === $enrollment_status ) {
			$data_attributes = array(
				'data-guest-text'                  => esc_attr( wp_kses_post( $guest_text ) ),
				'data-logged-in-not-enrolled-text' => esc_attr( wp_kses_post( $logged_in_not_enrolled_text ) ),
				'data-enrolled-text'               => esc_attr( wp_kses_post( $enrolled_text ) ),
				'data-level'                       => esc_attr( (string) $level ),
				'data-text-align'                  => esc_attr( $text_align ),
				'data-enrollment-status'           => esc_attr( $enrollment_status ),
				'data-enable-animation'            => esc_attr( $enable_animation ? 'true' : 'false' ),
			);
		}

		// Add text alignment class if set.
		if ( ! empty( $text_align ) ) {
			$data_attributes['class'] = 'has-text-align-' . $text_align;
		}

		$wrapper_attributes = get_block_wrapper_attributes( $data_attributes );

		// Return heading element with server-rendered content.
		return sprintf(
			'<h%d %s>%s</h%d>',
			$level,
			$wrapper_attributes,
			$text,
			$level
		);
	}

	/**
	 * Get contact data for the current user.
	 *
	 * Fetches or creates the contact to ensure we have the most up-to-date data
	 * including the current balance for server-side rendering.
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
	 * Get the appropriate heading text based on enrollment status.
	 *
	 * @param string     $guest_text                  Text for guest users.
	 * @param string     $logged_in_not_enrolled_text Text for logged in but not enrolled users.
	 * @param string     $enrolled_text               Text for enrolled users (with variable replacement).
	 * @param string     $enrollment_status           The enrollment status.
	 * @param array|null $contact                     Contact data or null.
	 * @return string The heading text with variables replaced.
	 */
	private function get_heading_text_from_status(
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
