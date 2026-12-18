<?php
/**
 * Product Points Display Block
 *
 * Displays points customers can earn on product pages.
 * Server-renders a container with product data; React handles content rendering.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Services\LoyaltyExclusions;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Infrastructure\Repositories\LeatCreditReceptionRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Settings;

/**
 * Product Points Display Block
 *
 * @since 3.2.0
 */
class ProductPointsBlock extends AbstractBlock {

	/**
	 * Contact repository for checking enrollment status.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * Credit reception repository for calculating points.
	 *
	 * @var LeatCreditReceptionRepository
	 */
	private $credit_reception_repository;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Store-wide loyalty exclusions.
	 *
	 * @var LoyaltyExclusions
	 */
	private $exclusions;

	/**
	 * Constructor.
	 *
	 * @param Settings                       $settings Settings instance.
	 * @param LeatContactRepositoryInterface $contact_repository Contact repository.
	 * @param LeatCreditReceptionRepository  $credit_reception_repository Credit reception repository.
	 * @param ContactIdentityStore           $identity_store Contact identity store.
	 * @param LoyaltyExclusions|null         $exclusions Store-wide loyalty exclusions; built from the settings when omitted.
	 */
	public function __construct(
		Settings $settings,
		LeatContactRepositoryInterface $contact_repository,
		LeatCreditReceptionRepository $credit_reception_repository,
		ContactIdentityStore $identity_store,
		?LoyaltyExclusions $exclusions = null
	) {
		parent::__construct( $settings );
		$this->contact_repository          = $contact_repository;
		$this->credit_reception_repository = $credit_reception_repository;
		$this->identity_store              = $identity_store;
		$this->exclusions                  = $exclusions ?? new LoyaltyExclusions( $settings );
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/product-points';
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

		$this->enqueue_config_data();
	}

	/**
	 * Enqueue inline scripts with configuration data.
	 *
	 * @return void
	 */
	private function enqueue_config_data(): void {
		// Get current product URL for redirect.
		global $product;
		$current_url = '';
		if ( $product && is_a( $product, 'WC_Product' ) ) {
			$current_url = get_permalink( $product->get_id() );
		} elseif ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$current_url = home_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
		}

		// Build join URL (my-account page with redirect back to current page).
		$my_account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '';
		$join_url       = $my_account_url && $current_url ? add_query_arg( 'redirect_to', rawurlencode( $current_url ), $my_account_url ) : '';

		wp_add_inline_script(
			'leat-frontend-init',
			sprintf(
				'window.leatProductPointsConfig = %s;',
				wp_json_encode(
					array(
						'creditsName'     => $this->settings->get_setting_value_by_id( 'credits_name' ),
						'isAuthenticated' => is_user_logged_in(),
						'isMember'        => $this->identity_store->is_user_enrolled( get_current_user_id() ),
						'includeGuests'   => $this->settings->get_setting_value_by_id( 'include_guests' ) === 'on',
						'autoEnrollOnReg' => $this->settings->get_setting_value_by_id( 'auto_enroll_on_registration' ) === 'on',
						'onlyRewardKnown' => $this->settings->get_setting_value_by_id( 'only_reward_known_contacts' ) === 'on',
						'joinUrl'         => $join_url,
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
		if ( $registry->is_registered( 'leat/product-points' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/product-points' ),
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Returns HTML container with product data for React hydration.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Rendered HTML.
	 */
	public function render( $attributes ): string {
		$this->enqueue_frontend_assets();

		// Get current product.
		global $product;

		// If no product in global context, try to get from post.
		if ( ! $product && is_singular( 'product' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			$product = wc_get_product( get_the_ID() );
		}

		// Return empty if no product context.
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return '';
		}

		// Check if points display is disabled for this product.
		$disable_points = get_post_meta( $product->get_id(), '_leat_disable_product_points', true );
		if ( 'yes' === $disable_points ) {
			return '';
		}

		// Excluded from earning on orders (the product, or the customer's role): nothing to promise.
		if ( $this->exclusions->is_wc_product_excluded( $product ) || $this->exclusions->is_user_excluded( get_current_user_id() ) ) {
			return '';
		}

		// Get product price.
		$price = $this->exclusions->earning_price( $product );
		if ( empty( $price ) || $price <= 0 ) {
			return '';
		}

		// Calculate points.
		$points = $this->calculate_product_points( $price );

		// Don't render if no points and showZeroPoints is false.
		$show_zero_points = $attributes['showZeroPoints'] ?? false;
		if ( ( false === $points || $points <= 0 ) && ! $show_zero_points ) {
			return '';
		}

		// Get credits name.
		$credits_name = $this->settings->get_setting_value_by_id( 'credits_name' );
		$credits_text = '';
		if ( is_array( $credits_name ) ) {
			$credits_text = $credits_name['default'] ?? 'points';
		} else {
			$credits_text = ! empty( $credits_name ) ? $credits_name : 'points';
		}

		// Build wrapper attributes with product data. The client renders the texts as
		// HTML, so they get wp_kses_post like the other loyalty block texts.
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'                 => 'wp-block-leat-product-points',
				'data-product-id'       => esc_attr( $product->get_id() ),
				'data-points'           => esc_attr( $points ? $points : 0 ),
				'data-price'            => esc_attr( $price ),
				'data-is-variable'      => $product->is_type( 'variable' ) ? 'true' : 'false',
				'data-credits-name'     => esc_attr( $credits_text ),
				'data-member-text'      => esc_attr( wp_kses_post( $attributes['memberText'] ?? __( 'Earn {{ points }} {{ credits_currency }} with this purchase', 'leat-crm' ) ) ),
				'data-invitation-text'  => esc_attr( wp_kses_post( $attributes['invitationText'] ?? __( '{{ join_link }}Join our program{{ /join_link }} to earn {{ points }} {{ credits_currency }} with this purchase', 'leat-crm' ) ) ),
				'data-show-zero-points' => ( $attributes['showZeroPoints'] ?? false ) ? 'true' : 'false',
			)
		);

		return sprintf( '<div %s></div>', $wrapper_attributes );
	}

	/**
	 * Calculate points for a price.
	 *
	 * @param string|float $price The price to estimate from.
	 * @return int|false The points or false on failure.
	 */
	private function calculate_product_points( $price ) {
		try {
			// Get current user contact UUID if logged in.
			$user_id      = get_current_user_id();
			$contact_uuid = null;

			if ( $user_id ) {
				$contact = $this->contact_repository->get_by_wp_id( $user_id, false );
				if ( $contact && isset( $contact['uuid'] ) ) {
					$contact_uuid = $contact['uuid'];
				}
			}

			// Calculate credits.
			return $this->credit_reception_repository->calculate_credits(
				$price,
				$contact_uuid,
				null
			);
		} catch ( \Exception $e ) {
			return false;
		}
	}
}
