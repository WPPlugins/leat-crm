<?php
/**
 * Points display integration for WooCommerce Blocks.
 *
 * @package Leat
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Settings;

/**
 * Class PointsDisplayIntegration
 *
 * Registers the points display as an inner block that can be added to WooCommerce Checkout.
 * Users must manually add this block to their checkout layout.
 */
class PointsDisplayIntegration extends AbstractBlock {

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Constructor.
	 *
	 * @param Settings             $settings Settings instance.
	 * @param ContactIdentityStore $identity_store Contact identity store.
	 */
	public function __construct( Settings $settings, ContactIdentityStore $identity_store ) {
		parent::__construct( $settings );
		$this->identity_store = $identity_store;
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/points-display';
	}

	/**
	 * Initialize the block.
	 *
	 * @return void
	 */
	public function init(): void {
		parent::init();
		add_action( 'init', array( $this, 'register_block' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'add_inline_script_data' ), 20 );
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/points-display' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/points-display' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Enqueue assets for the block editor.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		// Add inline script for leatPointsConfig in the editor.
		$plugin_settings = $this->get_script_data();
		if ( ! empty( $plugin_settings ) ) {
			$script_handle = 'leat-points-display';
			if ( wp_script_is( $script_handle, 'registered' ) ) {
				wp_add_inline_script(
					$script_handle,
					sprintf(
						'window.leatPointsConfig = %s;',
						wp_json_encode( $plugin_settings )
					),
					'before'
				);
			} else {
				// Fallback to wp-blocks if our script isn't registered yet.
				wp_add_inline_script(
					'wp-blocks',
					sprintf(
						'window.leatPointsConfig = %s;',
						wp_json_encode( $plugin_settings )
					),
					'before'
				);
			}
		}
	}

	/**
	 * Add inline script data to the manually registered view script.
	 *
	 * @return void
	 */
	public function add_inline_script_data(): void {
		// Check if we're on a page with the checkout block or the points display block.
		// This works for both the configured checkout page and test pages with checkout block.
		$has_checkout_block = has_block( 'woocommerce/checkout' );
		$has_points_block   = has_block( 'leat/points-display' );
		$is_checkout_page   = function_exists( 'is_checkout' ) && is_checkout();

		// Only add inline script if we're on a page with checkout or points display block.
		if ( ! $has_checkout_block && ! $has_points_block && ! $is_checkout_page ) {
			return;
		}

		// Use our known script handle.
		$script_handle = 'leat-points-display-view';

		// Check if the script is registered.
		if ( wp_script_is( $script_handle, 'registered' ) ) {
			// Add the configuration as inline script.
			$config_data = $this->get_script_data();
			if ( ! empty( $config_data ) ) {
				wp_add_inline_script(
					$script_handle,
					sprintf(
						'window.leatPointsConfig = %s;',
						wp_json_encode( $config_data )
					),
					'before'
				);
			}
		}
	}

	/**
	 * Render the block on the server side.
	 *
	 * @param array  $attributes The block attributes.
	 * @param string $content    The block content.
	 * @return string The rendered block.
	 */
	public function render_block( $attributes, $content = '' ) {
		// Extract our custom attributes (non-style related).
		$custom_attributes = array(
			'enabled'               => $attributes['enabled'] ?? true,
			'pointsText'            => $attributes['pointsText'] ?? 'You will earn {{ points }} {{ credits_currency }} from this order',
			'showZeroPoints'        => $attributes['showZeroPoints'] ?? false,
			'invitationText'        => $attributes['invitationText'] ?? 'Join our loyalty program and earn {{ points }} {{ credits_currency }} from this order!',
			'invitationCta'         => $attributes['invitationCta'] ?? 'Join Now',
			'buttonVariant'         => $attributes['buttonVariant'] ?? 'contained',
			'buttonFullWidth'       => $attributes['buttonFullWidth'] ?? true,
			'buttonBackgroundColor' => $attributes['buttonBackgroundColor'] ?? '',
			'buttonTextColor'       => $attributes['buttonTextColor'] ?? '',
			'buttonBorderColor'     => $attributes['buttonBorderColor'] ?? '',
		);

		// Build the style attribute from block attributes.
		$style_parts = array();

		// Handle border styles.
		if ( ! empty( $attributes['style']['border'] ) ) {
			$border = $attributes['style']['border'];
			if ( ! empty( $border['color'] ) ) {
				$style_parts[] = CssValue::declaration( 'border-color', $border['color'] );
			}
			if ( ! empty( $border['width'] ) ) {
				$style_parts[] = CssValue::declaration( 'border-width', $border['width'] );
			}
			if ( ! empty( $border['radius'] ) ) {
				$style_parts[] = CssValue::declaration( 'border-radius', $border['radius'] );
			}
			if ( ! empty( $border['style'] ) ) {
				$style_parts[] = CssValue::declaration( 'border-style', $border['style'] );
			} elseif ( ! empty( $border['width'] ) || ! empty( $border['color'] ) ) {
				// Default to solid if width or color is set.
				$style_parts[] = 'border-style: solid';
			}
		}

		// Handle color styles.
		if ( ! empty( $attributes['style']['color'] ) ) {
			$color = $attributes['style']['color'];
			if ( ! empty( $color['background'] ) ) {
				$style_parts[] = CssValue::declaration( 'background-color', $color['background'] );
			}
			if ( ! empty( $color['text'] ) ) {
				$style_parts[] = CssValue::declaration( 'color', $color['text'] );
			}
		}

		// Handle spacing styles.
		if ( ! empty( $attributes['style']['spacing'] ) ) {
			$spacing = $attributes['style']['spacing'];
			if ( ! empty( $spacing['padding'] ) ) {
				foreach ( $spacing['padding'] as $side => $value ) {
					$style_parts[] = CssValue::side_declaration( 'padding', $side, $value );
				}
			}
			if ( ! empty( $spacing['margin'] ) ) {
				foreach ( $spacing['margin'] as $side => $value ) {
					$style_parts[] = CssValue::side_declaration( 'margin', $side, $value );
				}
			}
		}

		// Handle typography styles.
		if ( ! empty( $attributes['style']['typography'] ) ) {
			$typography = $attributes['style']['typography'];
			if ( ! empty( $typography['fontSize'] ) ) {
				$style_parts[] = CssValue::declaration( 'font-size', $typography['fontSize'] );
			}
			if ( ! empty( $typography['lineHeight'] ) ) {
				$style_parts[] = CssValue::declaration( 'line-height', $typography['lineHeight'] );
			}
			if ( ! empty( $typography['fontWeight'] ) ) {
				$style_parts[] = CssValue::declaration( 'font-weight', $typography['fontWeight'] );
			}
		}

		// Build style attribute, leaving out any value that is not plain CSS.
		$style_parts = array_filter( $style_parts );
		$style_attr  = ! empty( $style_parts ) ? ' style="' . implode( '; ', $style_parts ) . ';"' : '';

		// Build class attribute.
		$classes    = array( 'wp-block-leat-points-display', 'leat-points-display' );
		$class_attr = 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';

		// Build data attribute.
		$data_attr = 'data-block-attributes="' . esc_attr( wp_json_encode( $custom_attributes ) ) . '"';

		// Return the block HTML.
		return sprintf(
			'<div %s %s%s></div>',
			$class_attr,
			$data_attr,
			$style_attr
		);
	}

	/**
	 * Register scripts and styles for the block.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Assets are registered automatically via block.json.
		// The inline script data is added in add_inline_script_data() hook.
	}

	/**
	 * An array of key, value pairs of data made available to the block on the client side.
	 *
	 * @return array
	 */
	public function get_script_data(): array {
		return array(
			// Credits name for placeholder replacement.
			'creditsName'     => $this->settings->get_setting_value_by_id( 'credits_name' ),

			// User context.
			'isAuthenticated' => is_user_logged_in(),
			'isMember'        => $this->identity_store->is_user_enrolled( get_current_user_id() ),

			// Access control settings (source of truth for display logic).
			'includeGuests'   => $this->settings->get_setting_value_by_id( 'include_guests' ) === 'on',
			'onlyRewardKnown' => $this->settings->get_setting_value_by_id( 'only_reward_known_contacts' ) === 'on',
			'autoEnrollOnReg' => $this->settings->get_setting_value_by_id( 'auto_enroll_on_registration' ) === 'on',
			'optInEnabled'    => $this->settings->get_setting_value_by_id( 'loyalty_opt_in_enabled' ) === 'on',

			// REST API nonce for enrollment.
			'restNonce'       => wp_create_nonce( 'wp_rest' ),
		);
	}
}
