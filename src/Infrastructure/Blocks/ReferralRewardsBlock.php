<?php
/**
 * Referral Rewards Block
 *
 * Displays referral program benefits and sharing options.
 * Server-renders an empty container; React handles all content rendering.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Settings;

/**
 * Referral Rewards Block
 *
 * @since 1.6.0
 */
class ReferralRewardsBlock extends AbstractBlock {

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
		return 'leat/referral-rewards';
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
	 * Enqueue frontend assets and inline scripts.
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets(): void {
		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );

		$this->enqueue_referral_data();
	}

	/**
	 * Enqueue inline scripts with referral configuration data.
	 *
	 * @return void
	 */
	private function enqueue_referral_data(): void {
		$referral_code  = '';
		$referral_stats = array(
			'referred_contacts'   => 0,
			'completed_referrals' => 0,
		);

		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			// Don't auto-create contact - respect auto-enroll setting.
			$contact = $this->contact_repository->get_by_wp_id( $user_id, false );

			if ( $contact ) {
				$referral_code  = isset( $contact['attributes']['referral_code'] ) ? $contact['attributes']['referral_code'] : '';
				$referral_stats = array(
					'referred_contacts'   => isset( $contact['attributes']['number_of_referred_contacts'] ) ? (int) $contact['attributes']['number_of_referred_contacts'] : 0,
					'completed_referrals' => isset( $contact['attributes']['number_of_completed_referrals'] ) ? (int) $contact['attributes']['number_of_completed_referrals'] : 0,
				);
			}
		}

		wp_add_inline_script(
			'leat-frontend-init',
			sprintf(
				'window.leatReferralConfig = %s;',
				wp_json_encode(
					array(
						'referralCode'       => $referral_code,
						'referredContacts'   => $referral_stats['referred_contacts'],
						'completedReferrals' => $referral_stats['completed_referrals'],
						'homeUrl'            => home_url(),
						'isLoggedIn'         => is_user_logged_in(),
						'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
						'nonce'              => wp_create_nonce( 'leat_referral_nonce' ),
					)
				)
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
		if ( $registry->is_registered( 'leat/referral-rewards' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/referral-rewards' ),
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

		// Build wrapper attributes.
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'                        => 'leat-referral-rewards',
				'data-enrollment-status'       => $enrollment_status,
				'data-friend-heading'          => esc_attr( $attributes['friendHeading'] ?? __( 'Your friend gets', 'leat-crm' ) ),
				'data-friend-value'            => esc_attr( $attributes['friendValue'] ?? __( '75 points', 'leat-crm' ) ),
				'data-friend-description'      => esc_attr( $attributes['friendDescription'] ?? __( 'Complete your first purchase to receive 75 points', 'leat-crm' ) ),
				'data-your-heading'            => esc_attr( $attributes['yourHeading'] ?? __( 'You get', 'leat-crm' ) ),
				'data-your-value'              => esc_attr( $attributes['yourValue'] ?? __( '25% discount', 'leat-crm' ) ),
				'data-your-description'        => esc_attr( $attributes['yourDescription'] ?? __( 'Receive a 25% discount when your friends make their first purchase', 'leat-crm' ) ),
				'data-referral-link-label'     => esc_attr( $attributes['referralLinkLabel'] ?? __( 'Your referral link', 'leat-crm' ) ),
				'data-button-text'             => esc_attr( $attributes['buttonText'] ?? __( 'Share with friends', 'leat-crm' ) ),
				'data-button-text-join'        => esc_attr( $attributes['buttonTextJoin'] ?? __( 'Join Program', 'leat-crm' ) ),
				'data-button-text-sign-in'     => esc_attr( $attributes['buttonTextSignIn'] ?? __( 'Sign In', 'leat-crm' ) ),
				'data-share-message'           => esc_attr( $attributes['shareMessage'] ?? __( 'Check out this loyalty program!', 'leat-crm' ) ),
				'data-card-label-level'        => esc_attr( $attributes['cardLabelLevel'] ?? 4 ),
				'data-button-text-color'       => ! empty( $attributes['buttonTextColor'] ) ? esc_attr( $attributes['buttonTextColor'] ) : '',
				'data-button-background-color' => ! empty( $attributes['buttonBackgroundColor'] ) ? esc_attr( $attributes['buttonBackgroundColor'] ) : '',
			)
		);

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
		$contact = $this->contact_repository->get_by_wp_id( $user_id, false );

		return $this->determine_enrollment_status( $contact );
	}
}
