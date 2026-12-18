<?php
/**
 * Pattern Registry
 *
 * Manages registration of block patterns.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

use Leat\Traits\RunsOnInit;

/**
 * Pattern Registry
 *
 * Centralized registry for managing block patterns.
 */
class PatternRegistry {

	use RunsOnInit;

	/**
	 * Collection of registered patterns.
	 *
	 * @var array
	 */
	private $patterns = array();

	/**
	 * Whether the registry has been initialized.
	 *
	 * @var bool
	 */
	private $initialized = false;

	/**
	 * Constructor
	 *
	 * @param LoyaltyHeroWithImage $loyalty_hero_with_image The hero pattern instance.
	 * @param EarnRulesSection     $earn_rules_section The earn rules section pattern instance.
	 * @param SpendRulesSection    $spend_rules_section The spend rules section pattern instance.
	 * @param ReferralSection      $referral_section The referral section pattern instance.
	 * @param CouponsListSection   $coupons_list_section The coupons list section pattern instance.
	 * @param TiersSection         $tiers_section The tiers section pattern instance.
	 * @param CompleteDashboard    $complete_dashboard The complete dashboard pattern instance.
	 */
	public function __construct(
		LoyaltyHeroWithImage $loyalty_hero_with_image,
		EarnRulesSection $earn_rules_section,
		SpendRulesSection $spend_rules_section,
		ReferralSection $referral_section,
		CouponsListSection $coupons_list_section,
		TiersSection $tiers_section,
		CompleteDashboard $complete_dashboard
	) {
		$this->patterns = array(
			$loyalty_hero_with_image,
			$earn_rules_section,
			$spend_rules_section,
			$referral_section,
			$coupons_list_section,
			$tiers_section,
			$complete_dashboard,
		);
	}

	/**
	 * Initialize the pattern registry.
	 *
	 * This method is called by the service container bootstrap process.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		// Pattern titles and content are translated, so register them after
		// load_plugin_textdomain() (init:10) rather than at plugins_loaded.
		$this->run_on_init(
			function () {
				$this->register_pattern_category();
				$this->register_patterns();
			},
			20
		);

		$this->initialized = true;
	}

	/**
	 * Register the Leat pattern category.
	 *
	 * @return void
	 */
	public function register_pattern_category(): void {
		if ( function_exists( 'register_block_pattern_category' ) ) {
			register_block_pattern_category(
				'leat',
				array(
					'label' => __( 'Leat Loyalty', 'leat-crm' ),
				)
			);
		}
	}

	/**
	 * Register all patterns.
	 *
	 * @return void
	 */
	public function register_patterns(): void {
		foreach ( $this->patterns as $pattern ) {
			if ( method_exists( $pattern, 'init' ) ) {
				$pattern->init();
			} elseif ( method_exists( $pattern, 'register' ) ) {
				$pattern->register();
			}
		}
	}
}
