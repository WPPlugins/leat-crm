<?php
/**
 * Earn rule icons service.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

/**
 * Bridges earn rules to the WordPress 7.1 icon registry.
 *
 * Registers the bundled Leat icons as the "leat" icon collection, validates the
 * namespaced icon names merchants pick for an earn rule, and renders them
 * through wp_get_icon(). Every WordPress 7.1 API call is guarded by
 * {@see self::is_supported()}, so WordPress 6.6–7.0 keep the type-based icons.
 *
 * @package Leat\Infrastructure\Services
 */
class EarnRuleIcons {

	/**
	 * Slug of the Leat icon collection.
	 */
	public const COLLECTION = 'leat';

	/**
	 * Rendered icon size in pixels; matches the bundled type-based SVGs.
	 */
	private const SIZE = 44;

	/**
	 * CSS class added to rendered custom icons.
	 */
	public const CSS_CLASS = 'leat-earn-rule-icon';

	/**
	 * Default icon slug for each earn rule type.
	 *
	 * The slug names both the stroke-based original the cards show by default
	 * (assets/images/loyalty-icons/{slug}-icon.svg) and its registry copy in
	 * the "leat" collection.
	 */
	public const TYPE_DEFAULTS = array(
		'LIKE_ON_FACEBOOK'    => 'facebook',
		'FOLLOW_ON_TIKTOK'    => 'tiktok',
		'FOLLOW_ON_INSTAGRAM' => 'instagram',
		'PLACE_ORDER'         => 'cart',
		'ORDER'               => 'cart',
		'CELEBRATE_BIRTHDAY'  => 'cake',
		'CREATE_ACCOUNT'      => 'user',
		'FOLLOW_ON_X'         => 'x',
		'VISIT_LINK'          => 'external-link',
		'NEWSLETTER_SIGNUP'   => 'newsletter',
		'CUSTOM_EVENT'        => 'review',
	);

	/**
	 * Hooks icon registration.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_icons' ) );
	}

	/**
	 * Whether WordPress provides the 7.1 icon collection and rendering APIs.
	 *
	 * WordPress 7.0 already ships WP_Icons_Registry and /wp/v2/icons, but not
	 * collections or wp_get_icon(), so those two functions are the gate.
	 *
	 * @return bool
	 */
	public function is_supported(): bool {
		return function_exists( 'wp_register_icon_collection' ) && function_exists( 'wp_get_icon' );
	}

	/**
	 * Registers the Leat icon collection and its bundled earn rule icons.
	 *
	 * The registry copies live in assets/images/loyalty-icons/registry/ and are
	 * fill-only, because the core sanitizer strips stroke attributes and basic
	 * shapes. Regenerate them with bin/convert-earn-rule-icons.sh.
	 *
	 * @return void
	 */
	public function register_icons(): void {
		if ( ! $this->is_supported() ) {
			return;
		}

		$registered = wp_register_icon_collection(
			self::COLLECTION,
			array(
				'label'       => __( 'Leat', 'leat-crm' ),
				'description' => __( 'Icons for Leat loyalty earn rules.', 'leat-crm' ),
			)
		);

		if ( ! $registered ) {
			return;
		}

		$directory = trailingslashit( LEAT_PLUGIN_DIR ) . 'assets/images/loyalty-icons/registry/';

		foreach ( $this->get_bundled_icons() as $slug => $label ) {
			wp_register_icon(
				self::COLLECTION . '/' . $slug,
				array(
					'label'     => $label,
					'file_path' => $directory . $slug . '.svg',
				)
			);
		}
	}

	/**
	 * Bundled icons keyed by slug, with their translated labels.
	 *
	 * @return array<string, string>
	 */
	public function get_bundled_icons(): array {
		return array(
			'cart'          => __( 'Shopping cart', 'leat-crm' ),
			'cake'          => __( 'Birthday cake', 'leat-crm' ),
			'user'          => __( 'Account', 'leat-crm' ),
			'facebook'      => __( 'Facebook', 'leat-crm' ),
			'instagram'     => __( 'Instagram', 'leat-crm' ),
			'tiktok'        => __( 'TikTok', 'leat-crm' ),
			'x'             => __( 'X', 'leat-crm' ),
			'newsletter'    => __( 'Newsletter', 'leat-crm' ),
			'review'        => __( 'Review', 'leat-crm' ),
			'external-link' => __( 'External link', 'leat-crm' ),
		);
	}

	/**
	 * The registry name of the bundled icon that matches an earn rule type.
	 *
	 * Lets the admin picker preview the default icon. Empty when the icon
	 * registry is unavailable or the type has no default.
	 *
	 * @param string|null $type Earn rule type.
	 * @return string
	 */
	public function get_default_icon_name( $type ): string {
		if ( ! $this->is_supported() || ! is_string( $type ) || ! isset( self::TYPE_DEFAULTS[ $type ] ) ) {
			return '';
		}

		return self::COLLECTION . '/' . self::TYPE_DEFAULTS[ $type ];
	}

	/**
	 * Whether a value has the shape of a namespaced icon name ("collection/icon").
	 *
	 * Uses the same character rules as the core icon registries.
	 *
	 * @param mixed $name Candidate icon name.
	 * @return bool
	 */
	public function is_valid_name( $name ): bool {
		if ( ! is_string( $name ) ) {
			return false;
		}

		$segment = '[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?';

		return 1 === preg_match( '#^' . $segment . '/' . $segment . '$#', $name );
	}

	/**
	 * Whether an icon name is well formed and currently registered.
	 *
	 * @param mixed $name Candidate icon name.
	 * @return bool
	 */
	public function is_registered( $name ): bool {
		if ( ! $this->is_supported() || ! $this->is_valid_name( $name ) || ! class_exists( 'WP_Icons_Registry' ) ) {
			return false;
		}

		return \WP_Icons_Registry::get_instance()->is_registered( $name );
	}

	/**
	 * Renders a registered icon as sanitized, decorative SVG markup.
	 *
	 * The SVG is decorative: wp_get_icon() marks it aria-hidden because the label
	 * already describes the card. The root gets fill="currentColor" so core
	 * icons, which carry no fill of their own, follow the card's text color.
	 *
	 * @param mixed $name Namespaced icon name.
	 * @return string SVG markup, or an empty string when the icon is unavailable.
	 */
	public function render( $name ): string {
		if ( ! $this->is_registered( $name ) ) {
			return '';
		}

		$svg = wp_get_icon(
			$name,
			array(
				'size'  => self::SIZE,
				'class' => self::CSS_CLASS,
			)
		);

		if ( ! is_string( $svg ) || '' === $svg ) {
			return '';
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new \WP_HTML_Tag_Processor( $svg );
			if ( $processor->next_tag( array( 'tag_name' => 'svg' ) ) && null === $processor->get_attribute( 'fill' ) ) {
				$processor->set_attribute( 'fill', 'currentColor' );
				$svg = $processor->get_updated_html();
			}
		}

		return $svg;
	}
}
