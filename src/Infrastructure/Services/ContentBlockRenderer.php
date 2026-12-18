<?php
/**
 * Content Block Renderer Service
 *
 * Handles rendering content blocks at their configured locations.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Infrastructure\Constants\WPPostTypes;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Logger;
use Leat\Settings;

/**
 * Content Block Renderer
 *
 * This service queries all published content blocks, groups them by location,
 * and renders them at the appropriate WordPress action hooks.
 *
 * @package Leat\Infrastructure\Services
 */
class ContentBlockRenderer {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Contact repository.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Content blocks grouped by location.
	 *
	 * @var array
	 */
	private $blocks_by_location = array();

	/**
	 * Whether blocks have been loaded.
	 *
	 * @var bool
	 */
	private $blocks_loaded = false;

	/**
	 * Whether referral assets have been enqueued.
	 *
	 * @var bool
	 */
	private $referral_assets_enqueued = false;

	/**
	 * Whether product points assets have been enqueued.
	 *
	 * @var bool
	 */
	private $product_points_assets_enqueued = false;

	/**
	 * Constructor.
	 *
	 * @param Logger                         $logger Logger instance.
	 * @param LeatContactRepositoryInterface $contact_repository Contact repository.
	 * @param Settings                       $settings Settings instance.
	 * @param ContactIdentityStore           $identity_store Contact identity store.
	 */
	public function __construct( Logger $logger, LeatContactRepositoryInterface $contact_repository, Settings $settings, ContactIdentityStore $identity_store ) {
		$this->logger             = $logger;
		$this->contact_repository = $contact_repository;
		$this->settings           = $settings;
		$this->identity_store     = $identity_store;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Load blocks early so we can register the appropriate hooks.
		add_action( 'wp', array( $this, 'load_blocks' ), 5 );

		// Register shortcode for page builder compatibility.
		add_shortcode( 'leat_content_block', array( $this, 'shortcode_callback' ) );
	}

	/**
	 * Shortcode callback for [leat_content_block id="123"].
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Rendered block HTML or empty string.
	 */
	public function shortcode_callback( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'leat_content_block'
		);

		$post_id = absint( $atts['id'] );

		if ( ! $post_id ) {
			return '';
		}

		return $this->render_block_by_id( $post_id );
	}

	/**
	 * Render a content block by post ID and return as string.
	 *
	 * @param int $post_id Post ID of the content block.
	 * @return string Rendered HTML or empty string.
	 */
	public function render_block_by_id( int $post_id ): string {
		$post = get_post( $post_id );

		if ( ! $post || WPPostTypes::CONTENT_BLOCK !== $post->post_type || 'publish' !== $post->post_status ) {
			return '';
		}

		$content = $post->post_content;

		if ( empty( $content ) ) {
			return '';
		}

		// Enqueue frontend assets for any blocks in this content.
		$this->enqueue_block_assets( $content );

		// Parse and render Gutenberg blocks.
		$rendered_content = do_blocks( $content );

		// Apply standard WordPress content filters.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External hook.
		$rendered_content = apply_filters( 'the_content', $rendered_content );

		return sprintf(
			'<div class="leat-content-block leat-content-block-%d" data-block-id="%d" data-block-title="%s">%s</div>',
			absint( $post->ID ),
			absint( $post->ID ),
			esc_attr( $post->post_title ),
			wp_kses_post( $rendered_content )
		);
	}

	/**
	 * Load all published content blocks and group them by location.
	 *
	 * @return void
	 */
	public function load_blocks(): void {
		if ( $this->blocks_loaded ) {
			return;
		}

		// Query all published content blocks.
		$query_args = array(
			'post_type'      => WPPostTypes::CONTENT_BLOCK,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);

		$blocks = get_posts( $query_args );

		// Group blocks by their location.
		foreach ( $blocks as $block ) {
			$location    = get_post_meta( $block->ID, ContentBlockManager::LOCATION_META_KEY, true );
			$custom_hook = get_post_meta( $block->ID, ContentBlockManager::CUSTOM_HOOK_META_KEY, true );

			// Determine the actual hook to use.
			if ( 'custom' === $location && ! empty( $custom_hook ) ) {
				$hook = $custom_hook;
			} elseif ( ! empty( $location ) ) {
				$hook = $location;
			} else {
				// Skip blocks without a location set.
				continue;
			}

			// Initialize array for this location if needed.
			if ( ! isset( $this->blocks_by_location[ $hook ] ) ) {
				$this->blocks_by_location[ $hook ] = array();
			}

			// Add block to this location.
			$this->blocks_by_location[ $hook ][] = $block;
		}

		// Register hooks for each location that has blocks.
		foreach ( array_keys( $this->blocks_by_location ) as $hook ) {
			add_action( $hook, array( $this, 'render_blocks_for_location' ), 10 );
			$this->logger->debug( sprintf( 'Registered content block hook: %s', $hook ) );
		}

		$this->blocks_loaded = true;

		$this->logger->debug(
			sprintf(
				'Loaded %d content blocks across %d locations: %s',
				count( $blocks ),
				count( $this->blocks_by_location ),
				implode( ', ', array_keys( $this->blocks_by_location ) )
			)
		);
	}

	/**
	 * Render blocks for the current action hook.
	 *
	 * This is called by WordPress action hooks and automatically
	 * receives the current hook name.
	 *
	 * @return void
	 */
	public function render_blocks_for_location(): void {
		// Get the current hook name.
		$current_hook = current_action();

		$this->logger->debug( sprintf( 'Content block hook fired: %s', $current_hook ) );

		// Get blocks for this location.
		$blocks = $this->get_blocks_for_location( $current_hook );

		if ( empty( $blocks ) ) {
			$this->logger->debug( sprintf( 'No blocks found for location: %s', $current_hook ) );
			return;
		}

		$this->logger->debug( sprintf( 'Rendering %d blocks for location: %s', count( $blocks ), $current_hook ) );

		// Render each block.
		foreach ( $blocks as $block ) {
			$this->render_block( $block );
		}
	}

	/**
	 * Get blocks for a specific location.
	 *
	 * @param string $location Location/hook name.
	 * @return array Array of WP_Post objects.
	 */
	private function get_blocks_for_location( string $location ): array {
		return $this->blocks_by_location[ $location ] ?? array();
	}

	/**
	 * Render a single content block.
	 *
	 * @param \WP_Post $block Block post object.
	 * @return void
	 */
	private function render_block( $block ): void {
		// Get the block content.
		$content = $block->post_content;

		if ( empty( $content ) ) {
			return;
		}

		// Enqueue frontend assets for any blocks in this content.
		$this->enqueue_block_assets( $content );

		// Parse and render Gutenberg blocks.
		$rendered_content = do_blocks( $content );

		// Apply standard WordPress content filters.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External hook.
		$rendered_content = apply_filters( 'the_content', $rendered_content );

		// Wrap in a container with identifying classes and data attributes.
		printf(
			'<div class="leat-content-block leat-content-block-%d" data-block-id="%d" data-block-title="%s">%s</div>',
			absint( $block->ID ),
			absint( $block->ID ),
			esc_attr( $block->post_title ),
			wp_kses_post( $rendered_content )
		);

		$this->logger->debug(
			sprintf(
				'Rendered content block "%s" (ID: %d) at location "%s"',
				$block->post_title,
				$block->ID,
				current_action()
			)
		);
	}

	/**
	 * Enqueue frontend assets for blocks found in content.
	 *
	 * @param string $content Block content to parse.
	 * @return void
	 */
	private function enqueue_block_assets( string $content ): void {
		// Check if content contains leat/referral-rewards block.
		if ( has_block( 'leat/referral-rewards', $content ) ) {
			$this->enqueue_referral_rewards_assets();
		}

		// Check if content contains leat/product-points block.
		if ( has_block( 'leat/product-points', $content ) ) {
			$this->enqueue_product_points_assets();
		}
	}

	/**
	 * Enqueue assets for referral rewards block.
	 *
	 * @return void
	 */
	private function enqueue_referral_rewards_assets(): void {
		if ( $this->referral_assets_enqueued ) {
			return;
		}

		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );
		$this->enqueue_referral_data();

		$this->referral_assets_enqueued = true;
		$this->logger->debug( 'Enqueued referral rewards block assets' );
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
	 * Enqueue assets for product points block.
	 *
	 * @return void
	 */
	private function enqueue_product_points_assets(): void {
		if ( $this->product_points_assets_enqueued ) {
			return;
		}

		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );
		$this->enqueue_product_points_data();

		$this->product_points_assets_enqueued = true;
		$this->logger->debug( 'Enqueued product points block assets' );
	}

	/**
	 * Enqueue inline scripts with product points configuration data.
	 *
	 * @return void
	 */
	private function enqueue_product_points_data(): void {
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
	 * Get all blocks grouped by location.
	 *
	 * Primarily for debugging and testing.
	 *
	 * @return array Blocks grouped by location.
	 */
	public function get_all_blocks(): array {
		if ( ! $this->blocks_loaded ) {
			$this->load_blocks();
		}

		return $this->blocks_by_location;
	}

	/**
	 * Clear the loaded blocks cache.
	 *
	 * Primarily for testing.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		$this->blocks_by_location = array();
		$this->blocks_loaded      = false;
	}
}
