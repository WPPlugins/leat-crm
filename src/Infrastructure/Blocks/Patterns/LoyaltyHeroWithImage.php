<?php
/**
 * Loyalty Hero With Image Pattern
 *
 * A two-column hero section for the loyalty landing page.
 * Image on the left, dynamic loyalty heading + Join Program CTA on the right.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

/**
 * Loyalty Hero With Image Pattern
 */
class LoyaltyHeroWithImage {

	use PatternTranslationTrait;

	/**
	 * Register the pattern
	 *
	 * @return void
	 */
	public function init(): void {
		register_block_pattern(
			'leat/loyalty-hero-with-image',
			array(
				'title'       => __( 'Loyalty Hero with Image', 'leat-crm' ),
				'description' => __( 'Hero section with image and dynamic loyalty heading + join CTA', 'leat-crm' ),
				'categories'  => array( 'leat', 'featured' ),
				'keywords'    => array( 'loyalty', 'join', 'hero', 'image', 'rewards' ),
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
		$placeholder_url = LEAT_PLUGIN_URL . 'assets/images/placeholders/shopping-presents.jpg';

		$column_heading_left  = esc_html( __( 'Loyalty Program', 'leat-crm' ) );
		$img_alt              = esc_attr( __( 'Loyalty rewards program', 'leat-crm' ) );
		$intro                = $this->jt( __( 'Earn points for every purchase and redeem them for rewards.', 'leat-crm' ) );
		$heading_guest        = $this->jt( __( 'Join to see your balance', 'leat-crm' ) );
		$heading_not_enrolled = $this->jt( __( 'Start your balance', 'leat-crm' ) );
		$heading_enrolled     = $this->jt( '{{credits}} {{credits_currency}}' );
		$cta_login_text       = $this->jt( __( 'Sign in to join', 'leat-crm' ) );
		$cta_join_text        = $this->jt( __( 'Join now', 'leat-crm' ) );
		$cta_wallet_text      = $this->jt( __( 'Add to wallet', 'leat-crm' ) );

		return <<<HTML
<!-- wp:group {"metadata":{"categories":["leat","featured"],"patternName":"leat/loyalty-hero-with-image","name":"Loyalty Hero with Image"},"align":"full","style":{"spacing":{"padding":{"top":"3rem","bottom":"3rem"},"margin":{"top":"0","bottom":"0"}},"color":{"background":"#f5f5f5"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-background" style="background-color:#f5f5f5;margin-top:0;margin-bottom:0;padding-top:3rem;padding-bottom:3rem"><!-- wp:columns {"verticalAlignment":"stretch","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns are-vertically-aligned-stretch"><!-- wp:column {"verticalAlignment":"stretch","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-stretch" style="flex-basis:60%"><!-- wp:group {"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem","left":"2rem","right":"2rem"},"blockGap":"24px"},"color":{"background":"#ffffff"},"border":{"radius":"12px"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group has-background" style="border-radius:12px;background-color:#ffffff;padding-top:2rem;padding-right:2rem;padding-bottom:2rem;padding-left:2rem"><!-- wp:heading {"level":2,"style":{"typography":{"fontWeight":"700","lineHeight":"1.2"}},"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size" style="font-weight:700;line-height:1.2">{$column_heading_left}</h2>
<!-- /wp:heading -->

<!-- wp:leat/loyalty-paragraph {"guestText":"{$intro}","loggedInNotEnrolledText":"{$intro}","enrolledText":"{$intro}","enableAnimation":false,"fontSize":"small"} /-->

<!-- wp:image {"aspectRatio":"16/9","scale":"cover","sizeSlug":"large","linkDestination":"none","style":{"border":{"radius":"12px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="{$placeholder_url}" alt="{$img_alt}" style="border-radius:12px;aspect-ratio:16/9;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"stretch","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-stretch" style="flex-basis:40%"><!-- wp:group {"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem","left":"2rem","right":"2rem"},"blockGap":"16px"},"color":{"background":"#ffffff"},"border":{"radius":"12px"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group has-background" style="border-radius:12px;background-color:#ffffff;padding-top:2rem;padding-right:2rem;padding-bottom:2rem;padding-left:2rem"><!-- wp:leat/loyalty-heading {"guestText":"{$heading_guest}","loggedInNotEnrolledText":"{$heading_not_enrolled}","enrolledText":"{$heading_enrolled}","level":3,"style":{"typography":{"lineHeight":"1.1","fontWeight":"700"},"spacing":{"margin":{"top":"0","bottom":"0"}}},"fontSize":"x-large"} /-->

<!-- wp:leat/join-program-button {"text":"{$cta_join_text}","loginText":"{$cta_login_text}"} /-->

<!-- wp:leat/add-to-wallet-button {"text":"{$cta_wallet_text}","variant":"link"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
HTML;
	}
}
