<?php
/**
 * Referral Section Pattern
 *
 * A section showcasing the referral program with benefits and sharing options.
 * Left-aligned heading followed by the referral rewards block.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

/**
 * Referral Section Pattern
 */
class ReferralSection {

	/**
	 * Register the pattern
	 *
	 * @return void
	 */
	public function init(): void {
		register_block_pattern(
			'leat/referral-section',
			array(
				'title'       => __( 'Referral Section', 'leat-crm' ),
				'description' => __( 'Section displaying referral program benefits and sharing options', 'leat-crm' ),
				'categories'  => array( 'leat', 'featured' ),
				'keywords'    => array( 'loyalty', 'referral', 'rewards', 'share', 'friend' ),
				'content'     => $this->get_pattern_content(),
			)
		);
	}

	/**
	 * Get the pattern content
	 *
	 * @return string Pattern HTML content
	 */
	public function get_pattern_content(): string {
		$heading = esc_html( __( 'Refer your friends', 'leat-crm' ) );

		return <<<HTML
<!-- wp:group {"metadata":{"categories":["leat","featured"],"patternName":"leat/referral-section","name":"Referral Section"},"align":"full","style":{"spacing":{"padding":{"top":"3rem","bottom":"3rem"},"margin":{"top":"0","bottom":"0"}},"color":{"background":"#f5f5f5"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-background" style="background-color:#f5f5f5;margin-top:0;margin-bottom:0;padding-top:3rem;padding-bottom:3rem"><!-- wp:heading {"level":2,"style":{"typography":{"fontWeight":"700","lineHeight":"1.2"},"spacing":{"margin":{"bottom":"24px"}}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size" style="margin-bottom:24px;font-weight:700;line-height:1.2">{$heading}</h2>
<!-- /wp:heading -->

<!-- wp:leat/referral-rewards /--></div>
<!-- /wp:group -->
HTML;
	}
}
