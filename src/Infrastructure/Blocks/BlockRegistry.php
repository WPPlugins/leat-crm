<?php
/**
 * Registry for managing all Leat blocks.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Interfaces\BlockInterface;
use Leat\Infrastructure\Blocks\GiftcardCouponIntegration;
use Leat\Infrastructure\Blocks\PointsDisplayIntegration;
use Leat\Infrastructure\Blocks\SpendRulesCheckoutIntegration;
use Leat\Infrastructure\Blocks\JoinProgramButton;
use Leat\Infrastructure\Blocks\ReferralRewardsBlock;
use Leat\Infrastructure\Blocks\ProductPointsBlock;
use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

/**
 * Block Registry
 *
 * Manages registration and initialization of all blocks and integrations.
 * Provides a centralized way to handle block lifecycle management.
 *
 * @package Leat\Infrastructure\Blocks
 * @since 1.5.3
 */
class BlockRegistry {

	/**
	 * Collection of registered blocks.
	 *
	 * @var BlockInterface[]
	 */
	private $blocks = array();

	/**
	 * Collection of registered WooCommerce integrations.
	 *
	 * @var IntegrationInterface[]
	 */
	private $wc_integrations = array();

	/**
	 * Whether the registry has been initialized.
	 *
	 * @var bool
	 */
	private $initialized = false;

	/**
	 * Available block instances to be registered.
	 *
	 * @var BlockInterface[]
	 */
	private $available_blocks = array();

	/**
	 * Constructor.
	 *
	 * @param GiftcardCouponIntegration     $giftcard_coupon_integration The giftcard coupon integration instance.
	 * @param PointsDisplayIntegration      $points_display_integration The points display integration instance.
	 * @param SpendRulesCheckoutIntegration $spend_rules_checkout_integration The spend rules checkout integration instance.
	 * @param JoinProgramButton             $join_program_button The join program button instance.
	 * @param AddToWalletButton             $add_to_wallet_button The add to wallet button instance.
	 * @param LoyaltyHeading                $loyalty_heading The loyalty heading instance.
	 * @param LoyaltyParagraph              $loyalty_paragraph The loyalty paragraph instance.
	 * @param LoyaltyPreviewSidebar         $loyalty_preview_sidebar The loyalty preview sidebar instance.
	 * @param EarnRulesListBlock            $earn_rules_list_block The earn rules list block instance.
	 * @param SpendRulesListBlock           $spend_rules_list_block The spend rules list block instance.
	 * @param CouponsListBlock              $coupons_list_block The coupons list block instance.
	 * @param ReferralRewardsBlock          $referral_rewards_block The referral rewards block instance.
	 * @param TiersListBlock                $tiers_list_block The tiers list block instance.
	 * @param ProductPointsBlock            $product_points_block The product points block instance.
	 * @param GiftcardBalanceBlock          $giftcard_balance_block The gift card balance block instance.
	 */
	public function __construct(
		GiftcardCouponIntegration $giftcard_coupon_integration,
		PointsDisplayIntegration $points_display_integration,
		SpendRulesCheckoutIntegration $spend_rules_checkout_integration,
		JoinProgramButton $join_program_button,
		AddToWalletButton $add_to_wallet_button,
		LoyaltyHeading $loyalty_heading,
		LoyaltyParagraph $loyalty_paragraph,
		LoyaltyPreviewSidebar $loyalty_preview_sidebar,
		EarnRulesListBlock $earn_rules_list_block,
		SpendRulesListBlock $spend_rules_list_block,
		CouponsListBlock $coupons_list_block,
		ReferralRewardsBlock $referral_rewards_block,
		TiersListBlock $tiers_list_block,
		ProductPointsBlock $product_points_block,
		GiftcardBalanceBlock $giftcard_balance_block
	) {
		$this->available_blocks = array(
			$giftcard_coupon_integration,
			$points_display_integration,
			$spend_rules_checkout_integration,
			$join_program_button,
			$add_to_wallet_button,
			$loyalty_heading,
			$loyalty_paragraph,
			$loyalty_preview_sidebar,
			$earn_rules_list_block,
			$spend_rules_list_block,
			$coupons_list_block,
			$referral_rewards_block,
			$tiers_list_block,
			$product_points_block,
			$giftcard_balance_block,
		);
	}

	/**
	 * Initialize the block registry.
	 *
	 * This method is called by the service container bootstrap process.
	 *
	 * @return void
	 */
	public function init(): void {
		// Register all available blocks.
		foreach ( $this->available_blocks as $block ) {
			$this->register_block( $block );
		}

		// Initialize all registered blocks.
		$this->initialize();
	}

	/**
	 * Register a block with the registry.
	 *
	 * @param BlockInterface $block The block to register.
	 * @return void
	 */
	public function register_block( BlockInterface $block ): void {
		$block_name                  = $block->get_block_name();
		$this->blocks[ $block_name ] = $block;

		// If it's also a WooCommerce integration, register it separately.
		if ( $block instanceof IntegrationInterface ) {
			$this->wc_integrations[ $block->get_name() ] = $block;
		}
	}

	/**
	 * Get all registered blocks.
	 *
	 * @return BlockInterface[]
	 */
	public function get_blocks(): array {
		return $this->blocks;
	}

	/**
	 * Get all registered WooCommerce integrations.
	 *
	 * @return IntegrationInterface[]
	 */
	public function get_wc_integrations(): array {
		return $this->wc_integrations;
	}

	/**
	 * Get a specific block by name.
	 *
	 * @param string $block_name The block name to retrieve.
	 * @return BlockInterface|null The block instance or null if not found.
	 */
	public function get_block( string $block_name ): ?BlockInterface {
		return $this->blocks[ $block_name ] ?? null;
	}

	/**
	 * Check if a block is registered.
	 *
	 * @param string $block_name The block name to check.
	 * @return bool True if registered, false otherwise.
	 */
	public function has_block( string $block_name ): bool {
		return isset( $this->blocks[ $block_name ] );
	}

	/**
	 * Initialize all registered blocks.
	 *
	 * This should be called once during plugin initialization.
	 *
	 * @return void
	 */
	public function initialize(): void {
		if ( $this->initialized ) {
			return;
		}

		// Initialize all blocks.
		foreach ( $this->blocks as $block ) {
			$block->init();
		}

		// Register WooCommerce integrations.
		if ( ! empty( $this->wc_integrations ) ) {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_wc_integrations' ) );
			// Also try to register on init if WooCommerce Blocks is already loaded.
			add_action( 'init', array( $this, 'register_wc_integrations' ), 20 );
			// Fallback: Initialize integrations even if WooCommerce Blocks isn't available.
			add_action( 'init', array( $this, 'fallback_initialize_integrations' ), 25 );
		}

		$this->initialized = true;
	}

	/**
	 * Register WooCommerce block integrations.
	 *
	 * This is called when WooCommerce Blocks is loaded.
	 *
	 * @return void
	 */
	public function register_wc_integrations(): void {
		// Check if WooCommerce Blocks integration registry is available.
		if ( ! function_exists( 'woocommerce_blocks_get_integration_registry' ) ) {
			return;
		}

		// Get the integration registry.
		$integration_registry = woocommerce_blocks_get_integration_registry();

		// Register each integration with WooCommerce Blocks.
		foreach ( $this->wc_integrations as $integration ) {
			$integration_registry->register( $integration );
		}
	}

	/**
	 * Fallback initialization for integrations when WooCommerce Blocks isn't available.
	 *
	 * @return void
	 */
	public function fallback_initialize_integrations(): void {
		// Skip if WooCommerce Blocks is available (proper registration should handle it).
		if ( function_exists( 'woocommerce_blocks_get_integration_registry' ) ) {
			return;
		}

		// Initialize integrations directly for classic WooCommerce pages.
		foreach ( $this->wc_integrations as $integration ) {
			if ( method_exists( $integration, 'initialize' ) ) {
				$integration->initialize();
			}
		}
	}

	/**
	 * Get the number of registered blocks.
	 *
	 * @return int The count of registered blocks.
	 */
	public function count(): int {
		return count( $this->blocks );
	}

	/**
	 * Clear all registered blocks.
	 *
	 * Primarily useful for testing.
	 *
	 * @return void
	 */
	public function clear(): void {
		$this->blocks          = array();
		$this->wc_integrations = array();
		$this->initialized     = false;
	}
}
