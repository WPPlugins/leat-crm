<?php
/**
 * Complete Dashboard Pattern
 *
 * A comprehensive loyalty dashboard that combines all section patterns:
 * - Hero section with join CTA
 * - Coupons section
 * - Earn rules section
 * - Spend rules section
 * - Tiers section
 * - Referral section
 *
 * This pattern smartly composes existing patterns without duplication,
 * ensuring consistency and maintainability.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

/**
 * Complete Dashboard Pattern
 */
class CompleteDashboard {

	/**
	 * Loyalty Hero pattern instance.
	 *
	 * @var LoyaltyHeroWithImage
	 */
	private $hero;

	/**
	 * Coupons section pattern instance.
	 *
	 * @var CouponsListSection
	 */
	private $coupons;

	/**
	 * Earn rules section pattern instance.
	 *
	 * @var EarnRulesSection
	 */
	private $earn_rules;

	/**
	 * Spend rules section pattern instance.
	 *
	 * @var SpendRulesSection
	 */
	private $spend_rules;

	/**
	 * Referral section pattern instance.
	 *
	 * @var ReferralSection
	 */
	private $referrals;

	/**
	 * Tiers section pattern instance.
	 *
	 * @var TiersSection
	 */
	private $tiers;

	/**
	 * Constructor
	 *
	 * @param LoyaltyHeroWithImage $hero The hero pattern instance.
	 * @param CouponsListSection   $coupons The coupons section pattern instance.
	 * @param EarnRulesSection     $earn_rules The earn rules section pattern instance.
	 * @param SpendRulesSection    $spend_rules The spend rules section pattern instance.
	 * @param ReferralSection      $referrals The referral section pattern instance.
	 * @param TiersSection         $tiers The tiers section pattern instance.
	 */
	public function __construct(
		LoyaltyHeroWithImage $hero,
		CouponsListSection $coupons,
		EarnRulesSection $earn_rules,
		SpendRulesSection $spend_rules,
		ReferralSection $referrals,
		TiersSection $tiers
	) {
		$this->hero        = $hero;
		$this->coupons     = $coupons;
		$this->earn_rules  = $earn_rules;
		$this->spend_rules = $spend_rules;
		$this->referrals   = $referrals;
		$this->tiers       = $tiers;
	}

	/**
	 * Register the pattern
	 *
	 * @return void
	 */
	public function init(): void {
		register_block_pattern(
			'leat/complete-dashboard',
			array(
				'title'       => __( 'Complete Loyalty Dashboard', 'leat-crm' ),
				'description' => __( 'Full loyalty dashboard with all sections: hero, coupons, earn, spend, referrals, and tiers', 'leat-crm' ),
				'categories'  => array( 'leat', 'featured' ),
				'keywords'    => array( 'loyalty', 'dashboard', 'complete', 'full', 'rewards', 'points' ),
				'content'     => $this->get_pattern_content(),
			)
		);
	}

	/**
	 * Get the pattern content
	 *
	 * Composes all section patterns in the specified order.
	 *
	 * @return string Pattern HTML content
	 */
	public function get_pattern_content(): string {
		// Compose all sections in order.
		$content = $this->hero->get_pattern_content() . "\n\n"
			. $this->coupons->get_pattern_content() . "\n\n"
			. $this->earn_rules->get_pattern_content() . "\n\n"
			. $this->spend_rules->get_pattern_content() . "\n\n"
			. $this->tiers->get_pattern_content() . "\n\n"
			. $this->referrals->get_pattern_content();

		// Wrap in a container group for proper spacing and layout.
		return <<<HTML
<!-- wp:group {"metadata":{"categories":["leat"],"patternName":"leat/complete-dashboard","name":"Complete Loyalty Dashboard"},"align":"full","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull">
{$content}
</div>
<!-- /wp:group -->
HTML;
	}
}
