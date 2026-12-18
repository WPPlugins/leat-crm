<?php
/**
 * Formatter
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Utils\Post;
use Leat\Infrastructure\Constants\WPEarnRuleMetaKeys;
use Leat\Infrastructure\Services\EarnRuleIcons;
use Leat\Utils\EarnRuleFields;

/**
 * WPEarnRuleFormatter class.
 *
 * Shape derived from plugin code (WordPress CPT settings), not a Leat API response.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type WPEarnRuleFieldOption array{label: string}
 * @phpstan-type WPEarnRuleField array{
 *   id: string,
 *   label: string,
 *   default: mixed,
 *   value: mixed,
 *   type: string,
 *   description: string,
 *   options?: array<string, WPEarnRuleFieldOption>,
 *   attributes?: array{min: int, step: int}
 * }
 * @phpstan-type WPEarnRuleIconField array{
 *   id: string,
 *   label: string,
 *   default: string,
 *   value: string,
 *   type: string,
 *   description: string
 * }
 * @phpstan-type WPEarnRule array{
 *   id: int,
 *   createdAt: string,
 *   updatedAt: string,
 *   svg: string,
 *   icon: WPEarnRuleIconField,
 *   status: WPEarnRuleField,
 *   title: WPEarnRuleField,
 *   type: WPEarnRuleField,
 *   leatTierUuids: list<string>,
 *   startsAt: WPEarnRuleField,
 *   expiresAt: WPEarnRuleField,
 *   completed: mixed,
 *   minimumOrderAmount: WPEarnRuleField,
 *   credits: WPEarnRuleField,
 *   socialHandle: WPEarnRuleField,
 *   linkUrl: WPEarnRuleField,
 *   eventKey: WPEarnRuleField,
 *   buttonText: WPEarnRuleField,
 *   instructions: WPEarnRuleField,
 *   label: WPEarnRuleField
 * }
 */
class WPEarnRuleFormatter {

	/**
	 * Earn rule icon registry bridge.
	 *
	 * @var EarnRuleIcons
	 */
	private $icons;

	/**
	 * Constructor.
	 *
	 * @param EarnRuleIcons $icons Earn rule icon registry bridge.
	 */
	public function __construct( EarnRuleIcons $icons ) {
		$this->icons = $icons;
	}

	/**
	 * Formats a promotion rule post for API response.
	 *
	 * Converts a WordPress post object into a structured array containing
	 * all promotion rule settings and metadata.
	 *
	 * @param  \WP_Post $post The promotion rule post object.
	 * @return WPEarnRule Formatted earn rule data.
	 */
	public function format( $post ) {
		$type = $this->get_post_meta_data( $post->ID, '_leat_earn_rule_type', null );
		$icon = $this->get_icon_name( $post->ID );

		$earn_rule = array(
			'id'                 => (int) $post->ID,
			'createdAt'          => $post->post_date,
			'updatedAt'          => $post->post_modified,
			'svg'                => $this->get_svg( $type, $icon ),
			'icon'               => array(
				'id'          => 'icon',
				'label'       => __( 'Icon', 'leat-crm' ),
				'default'     => $this->icons->get_default_icon_name( $type ),
				'value'       => $icon,
				'type'        => 'icon',
				'description' => __( 'The icon shown next to this rule. Leave empty to use the default icon for the rule type.', 'leat-crm' ),
			),
			'status'             => array(
				'id'          => 'status',
				'label'       => __( 'Status', 'leat-crm' ),
				'default'     => 'publish',
				'value'       => $post->post_status,
				'options'     => array(
					'publish' => array( 'label' => __( 'Active', 'leat-crm' ) ),
					'draft'   => array( 'label' => __( 'Inactive', 'leat-crm' ) ),
				),
				'type'        => 'select',
				'description' => __( 'Set the status of the rule. Inactive earn rules will not be displayed to users.', 'leat-crm' ),
			),
			'title'              => array(
				'id'          => 'title',
				'label'       => __( 'Title', 'leat-crm' ),
				'default'     => null,
				'value'       => $post->post_title,
				'type'        => 'text',
				'description' => __( 'This is not displayed to the user and is only used for internal reference.', 'leat-crm' ),
			),
			'type'               => array(
				'id'          => 'type',
				'label'       => __( 'Type', 'leat-crm' ),
				'default'     => 'PLACE_ORDER',
				'value'       => $type,
				'type'        => 'select',
				'options'     => array(
					'LIKE_ON_FACEBOOK'    => array( 'label' => __( 'Like on Facebook', 'leat-crm' ) ),
					'FOLLOW_ON_TIKTOK'    => array( 'label' => __( 'Follow on TikTok', 'leat-crm' ) ),
					'FOLLOW_ON_INSTAGRAM' => array( 'label' => __( 'Follow on Instagram', 'leat-crm' ) ),
					'PLACE_ORDER'         => array( 'label' => __( 'Place an order', 'leat-crm' ) ),
					'CREATE_ACCOUNT'      => array( 'label' => __( 'Create an account', 'leat-crm' ) ),
					'CELEBRATE_BIRTHDAY'  => array( 'label' => __( 'Add your birthday', 'leat-crm' ) ),
					'FOLLOW_ON_X'         => array( 'label' => __( 'Follow on X (Twitter)', 'leat-crm' ) ),
					'VISIT_LINK'          => array( 'label' => __( 'Visit a link', 'leat-crm' ) ),
					'NEWSLETTER_SIGNUP'   => array( 'label' => __( 'Sign up for newsletter', 'leat-crm' ) ),
					'CUSTOM_EVENT'        => array( 'label' => __( 'Custom event', 'leat-crm' ) ),
				),
				'description' => __( 'The type of earn rule.', 'leat-crm' ),
			),
			// The tiers whose members may earn the rule; [] for every member. Leat computes
			// Place order points itself, so those rules are never limited to tiers.
			'leatTierUuids'      => 'PLACE_ORDER' === $type ? array() : EarnRuleFields::stored_tier_uuids( get_post_meta( $post->ID, WPEarnRuleMetaKeys::LEAT_TIER_UUIDS, true ) ),
			'startsAt'           => array(
				'id'          => 'startsAt',
				'label'       => __( 'Starts at', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, '_leat_earn_rule_starts_at', null ),
				'type'        => 'date',
				'description' => __( 'Optional date for when the rule should start.', 'leat-crm' ),
			),
			'expiresAt'          => array(
				'id'          => 'expiresAt',
				'label'       => __( 'Expires at', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, '_leat_earn_rule_expires_at', null ),
				'type'        => 'date',
				'description' => __( 'Optional date for when the rule should expire.', 'leat-crm' ),
			),
			'completed'          => $this->get_post_meta_data( $post->ID, '_leat_earn_rule_completed', null ),
			'minimumOrderAmount' => array(
				'id'          => 'minimumOrderAmount',
				'label'       => __( 'Minimum order amount', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, '_leat_earn_rule_min_order_subtotal_cents', null ),
				'type'        => 'number',
				'description' => __( 'The minimum order amount required to satisfy the rule', 'leat-crm' ),
				'attributes'  => array(
					'min'  => 0,
					'step' => 1,
				),
			),
			'credits'            => array(
				'id'          => 'credits',
				'label'       => __( 'Points', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_credits_value( $post->ID ),
				'type'        => 'number',
				'description' => __( 'The number of points awarded for completing this action.', 'leat-crm' ),
				'attributes'  => array(
					'min'  => 0,
					'step' => 1,
				),
			),
			'socialHandle'       => array(
				'id'          => 'social_handle',
				'label'       => $this->get_social_network_label( $type ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, '_leat_earn_rule_social_handle', null ),
				'type'        => 'text',
				'description' => $this->get_social_network_description( $type ),
			),
			'linkUrl'            => array(
				'id'          => 'linkUrl',
				'label'       => 'VISIT_LINK' === $type ? __( 'Link URL', 'leat-crm' ) : __( 'Link', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, WPEarnRuleMetaKeys::LINK_URL, null ),
				'type'        => 'text',
				'description' => 'VISIT_LINK' === $type
					? __( 'The page that opens in a new tab when the customer claims this rule. Must start with http:// or https://.', 'leat-crm' )
					: __( 'Optional. Turns the rule\'s button into a link that opens this page in a new tab. Must start with http:// or https://.', 'leat-crm' ),
			),
			'eventKey'           => array(
				'id'          => 'eventKey',
				'label'       => __( 'Event key', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, WPEarnRuleMetaKeys::EVENT_KEY, null ),
				'type'        => 'text',
				'description' => __( 'The key your code passes to the leat_custom_event action. Lowercase letters, numbers, dashes and underscores.', 'leat-crm' ),
			),
			'buttonText'         => array(
				'id'          => 'buttonText',
				'label'       => __( 'Button text', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, WPEarnRuleMetaKeys::BUTTON_TEXT, null ),
				'type'        => 'translatable_text',
				'description' => __( 'Optional. The text on this rule\'s button. Leave empty to use the button text set in the block.', 'leat-crm' ),
			),
			'instructions'       => array(
				'id'          => 'instructions',
				'label'       => __( 'Instructions', 'leat-crm' ),
				'default'     => null,
				'value'       => $this->get_post_meta_data( $post->ID, WPEarnRuleMetaKeys::INSTRUCTIONS, null ),
				'type'        => 'translatable_text',
				'description' => __( 'Optional. A short explanation shown under the rule, such as how to complete it. Plain text only.', 'leat-crm' ),
			),
		);

		$label_value = $this->get_post_meta_data( $post->ID, '_leat_earn_rule_label', null );

		$earn_rule['label'] = array(
			'id'          => 'label',
			'label'       => __( 'Label', 'leat-crm' ),
			'default'     => $this->get_label_default( $type ),
			'value'       => isset( $label_value ) ? $label_value : $this->get_label_default( $type ),
			'type'        => 'translatable_text',
			'description' => $this->get_label_description( $type ),
		);

		return $earn_rule;
	}

	/**
	 * Get the description for the label field based on the earn rule type.
	 *
	 * @param string $type The earn rule type.
	 * @return string The description text with available placeholders.
	 */
	private function get_label_description( $type ) {
		$placeholders = '';
		switch ( $type ) {
			case 'PLACE_ORDER':
				$placeholders = '{{ credits_currency }}';
				break;
			case 'CREATE_ACCOUNT':
			case 'CELEBRATE_BIRTHDAY':
			case 'VISIT_LINK':
			case 'NEWSLETTER_SIGNUP':
			case 'CUSTOM_EVENT':
				$placeholders = '{{ credits }}, {{ credits_currency }}';
				break;
			case 'LIKE_ON_FACEBOOK':
			case 'FOLLOW_ON_TIKTOK':
			case 'FOLLOW_ON_INSTAGRAM':
			case 'FOLLOW_ON_X':
				$placeholders = '{{ handle }}, {{ credits }}, {{ credits_currency }}';
				break;
		}

		/* translators: %s: List of placeholders that can be used in the label text (e.g. {{ credits }}, {{ credits_currency }}) */
		return sprintf( __( "The text that's shown to the customer in the account and widgets. You can use the following placeholders: %s", 'leat-crm' ), $placeholders );
	}

	/**
	 * Gets post meta data with fallback value support.
	 *
	 * @param  int    $post_id        The post ID.
	 * @param  string $key            The meta key to retrieve.
	 * @param  mixed  $fallback_value Optional. Default value if meta is empty.
	 * @return mixed The meta value or fallback value if empty.
	 */
	private function get_post_meta_data( $post_id, $key, $fallback_value = null ) {
		$value = get_post_meta( $post_id, $key, true );
		return empty( $value ) ? $fallback_value : $value;
	}

	/**
	 * Gets the credits value, unwrapping any nested field structures.
	 *
	 * @param  int $post_id The post ID.
	 * @return mixed The credits value (string, number, or null).
	 */
	private function get_credits_value( $post_id ) {
		$value = $this->get_post_meta_data( $post_id, '_leat_earn_rule_points', null );

		// If the stored value is a structured field object (from previous saves),.
		// recursively extract the actual value to prevent double-wrapping.
		while ( is_array( $value ) && isset( $value['value'] ) ) {
			$value = $value['value'];
		}

		return $value;
	}

	/**
	 * Get the default label text for the earn rule type.
	 *
	 * @param string $type The earn rule type.
	 * @return array Array containing the default label text.
	 */
	private function get_label_default( $type ) {
		$default = '';

		switch ( $type ) {
			case 'LIKE_ON_FACEBOOK':
				$default = __( 'Follow us on Facebook and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'FOLLOW_ON_TIKTOK':
				$default = __( 'Follow us on TikTok and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'FOLLOW_ON_INSTAGRAM':
				$default = __( 'Follow us on Instagram and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'PLACE_ORDER':
				$default = __( 'For every order you place, you earn 10 {{ credits_currency }}', 'leat-crm' );
				break;
			case 'CELEBRATE_BIRTHDAY':
				$default = __( 'Add your birthday and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'CREATE_ACCOUNT':
				$default = __( 'Create an account and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'FOLLOW_ON_X':
				$default = __( 'Follow us on X and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'VISIT_LINK':
				$default = __( 'Visit our page and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'NEWSLETTER_SIGNUP':
				$default = __( 'Sign up for our newsletter and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
			case 'CUSTOM_EVENT':
				$default = __( 'Complete this action and earn {{ credits }} {{ credits_currency }}', 'leat-crm' );
				break;
		}

		return array(
			'default' => $default,
		);
	}

	/**
	 * Get the label for the social network handle field.
	 *
	 * @param string $type The earn rule type.
	 * @return string The label text for the social network handle field.
	 */
	private function get_social_network_label( $type ) {
		switch ( $type ) {
			case 'LIKE_ON_FACEBOOK':
				return __( 'Facebook handle', 'leat-crm' );
			case 'FOLLOW_ON_TIKTOK':
				return __( 'TikTok handle', 'leat-crm' );
			case 'FOLLOW_ON_INSTAGRAM':
				return __( 'Instagram handle', 'leat-crm' );
			case 'FOLLOW_ON_X':
				return __( 'X handle', 'leat-crm' );
			default:
				return __( 'Social network handle', 'leat-crm' );
		}
	}

	/**
	 * Get the description for the social network handle field.
	 *
	 * @param string $type The earn rule type.
	 * @return string The description text for the social network handle field.
	 */
	private function get_social_network_description( $type ) {
		switch ( $type ) {
			case 'LIKE_ON_FACEBOOK':
				return __( 'The handle of the Facebook account (without the @) that the user must like', 'leat-crm' );
			case 'FOLLOW_ON_TIKTOK':
				return __( 'The handle of the TikTok account (without the @) that the user must follow', 'leat-crm' );
			case 'FOLLOW_ON_INSTAGRAM':
				return __( 'The handle of the Instagram account (without the @) that the user must follow', 'leat-crm' );
			case 'FOLLOW_ON_X':
				return __( 'The handle of the X account (without the @) that the user must follow', 'leat-crm' );
			default:
				return __( 'The handle of the social network account that the user must like or follow', 'leat-crm' );
		}
	}

	/**
	 * Gets the stored icon name of an earn rule.
	 *
	 * @param int $post_id The post ID.
	 * @return string The namespaced icon name, or an empty string when none is set.
	 */
	private function get_icon_name( $post_id ) {
		$icon = get_post_meta( $post_id, WPEarnRuleMetaKeys::ICON, true );

		return is_string( $icon ) ? $icon : '';
	}

	/**
	 * Get the SVG icon for an earn rule.
	 *
	 * A merchant-selected registry icon wins. When none is selected, or it is
	 * no longer registered, or WordPress is older than 7.1, the bundled icon
	 * for the rule type is used. The `leat_earn_rule_svg` filter receives the
	 * result either way, so it can still override every card.
	 *
	 * @param string|null $type The earn rule type.
	 * @param string      $icon The selected namespaced icon name, or ''.
	 * @return string The SVG markup for the icon.
	 */
	private function get_svg( $type, $icon = '' ) {
		$svg = '' !== $icon ? $this->icons->render( $icon ) : '';

		if ( '' !== $svg ) {
			/**
			 * Filters the SVG markup of an earn rule's icon.
			 *
			 * @param string      $svg  SVG markup.
			 * @param string|null $type Earn rule type.
			 * @param string      $icon Selected namespaced icon name, or '' for the type default.
			 */
			return apply_filters( 'leat_earn_rule_svg', $svg, $type, $icon );
		}

		if ( ! $type ) {
			return $svg;
		}

		if ( isset( EarnRuleIcons::TYPE_DEFAULTS[ $type ] ) ) {
			$icon_path = trailingslashit( LEAT_PLUGIN_DIR ) . 'assets/images/loyalty-icons/' . EarnRuleIcons::TYPE_DEFAULTS[ $type ] . '-icon.svg';

			if ( file_exists( $icon_path ) ) {
				$svg = (string) file_get_contents( $icon_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			}
		}

		/** This filter is documented in src/Infrastructure/Formatters/WPEarnRuleFormatter.php */
		return apply_filters( 'leat_earn_rule_svg', $svg, $type, '' );
	}
}
