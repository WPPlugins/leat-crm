<?php
/**
 * Spend Rules Section Pattern
 *
 * A section showcasing available rewards that users can redeem.
 * Left-aligned heading followed by the spend rules grid.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

/**
 * Spend Rules Section Pattern
 */
class SpendRulesSection {

	/**
	 * Register the pattern
	 *
	 * @return void
	 */
	public function init(): void {
		register_block_pattern(
			'leat/spend-rules-section',
			array(
				'title'       => __( 'Rewards Section', 'leat-crm' ),
				'description' => __( 'Section displaying available rewards that users can redeem', 'leat-crm' ),
				'categories'  => array( 'leat', 'featured' ),
				'keywords'    => array( 'loyalty', 'spend', 'rewards', 'redeem', 'redemptions' ),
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
		$heading = esc_html( __( 'Rewards', 'leat-crm' ) );

		return <<<HTML
<!-- wp:group {"metadata":{"categories":["leat","featured"],"patternName":"leat/spend-rules-section","name":"Spend Rules Section"},"align":"full","style":{"spacing":{"padding":{"top":"3rem","bottom":"3rem"},"margin":{"top":"0","bottom":"0"}},"color":{"background":"#f5f5f5"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-background" style="background-color:#f5f5f5;margin-top:0;margin-bottom:0;padding-top:3rem;padding-bottom:3rem"><!-- wp:heading {"level":2,"style":{"typography":{"fontWeight":"700","lineHeight":"1.2"},"spacing":{"margin":{"bottom":"24px"}}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size" style="margin-bottom:24px;font-weight:700;line-height:1.2">{$heading}</h2>
<!-- /wp:heading -->

<!-- wp:leat/spend-rules-list /--></div>
<!-- /wp:group -->
HTML;
	}
}
