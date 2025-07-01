<?php

namespace Leat\Shortcodes;

use Leat\Shortcodes\AbstractShortcode;
use Leat\Assets\Api as AssetApi;
use Leat\Infrastructure\Repositories\LeatContactRepository;

class ReferralShortcode extends AbstractShortcode {

	/**
	 * Shortcode name within this namespace.
	 *
	 * @var string
	 */
	protected $shortcode_name = 'referral';

	/**
	 * The contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Constructor.
	 *
	 * @param AssetApi $asset_api Instance of the asset API.
	 * @param LeatContactRepository $leat_contact_repository The contact repository instance.
	 */
	public function __construct( AssetApi $asset_api, LeatContactRepository $leat_contact_repository ) {
		parent::__construct( $asset_api );
		$this->leat_contact_repository = $leat_contact_repository;
	}

	/**
	 * Initialize hooks.
	 */
	protected function init_hooks() {
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_assets' ] );
	}

	/**
	 * Get the assets required for this shortcode.
	 *
	 * @return array
	 */
	protected function get_assets() {
		return [];
	}

	/**
	 * Maybe enqueue assets if shortcode is present.
	 */
	public function maybe_enqueue_assets() {
		global $post;

		if ( ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		if ( $this->has_shortcode( $post->post_content ) ) {
			$this->enqueue_referral_assets();
			$this->enqueue_inline_scripts();
		}
	}

	/**
	 * Enqueue referral component assets.
	 */
	protected function enqueue_referral_assets() {
		$plugin_path = dirname( dirname( __FILE__ ) );

		$js_files = glob( $plugin_path . '/dist/frontend/blocks/referral-component.*.js' );
		$js_file = ! empty( $js_files ) ? basename( end( $js_files ) ) : 'referral-component.js';

		$css_files = glob( $plugin_path . '/dist/frontend/blocks/referral-styles.*.css' );
		$css_file = ! empty( $css_files ) ? basename( end( $css_files ) ) : 'referral-styles.css';

		$asset_file_path = $plugin_path . '/dist/frontend/blocks/referral-component.asset.php';
		$asset_file = file_exists( $asset_file_path ) ? include( $asset_file_path ) : null;

		$dependencies = $asset_file ? $asset_file['dependencies'] : [ 'wp-element', 'wp-i18n', 'react', 'react-dom' ];
		$version = $asset_file ? $asset_file['version'] : '1.0.0';

		wp_register_script(
			'leat-referral-component',
			plugins_url( 'dist/frontend/blocks/' . $js_file, $plugin_path . '/leat-crm.php' ),
			$dependencies,
			$version,
			true
		);
		wp_enqueue_script( 'leat-referral-component' );

		wp_register_style(
			'leat-referral-component-styles',
			plugins_url( 'dist/frontend/blocks/' . $css_file, $plugin_path . '/leat-crm.php' ),
			[],
			$version
		);
		wp_enqueue_style( 'leat-referral-component-styles' );

		wp_enqueue_style( 'dashicons' );
	}

	/**
	 * Enqueue inline scripts with configuration data.
	 */
	protected function enqueue_inline_scripts() {
		$referral_code = '';
		$referral_stats = [
			'referred_contacts' => 0,
			'completed_referrals' => 0,
		];

		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			$contact = $this->leat_contact_repository->get_by_wp_id( $user_id );

			if ( $contact ) {
				$referral_code = isset( $contact['attributes']['referral_code'] ) ? $contact['attributes']['referral_code'] : '';
				$referral_stats = [
					'referred_contacts' => isset( $contact['attributes']['number_of_referred_contacts'] ) ? (int) $contact['attributes']['number_of_referred_contacts'] : 0,
					'completed_referrals' => isset( $contact['attributes']['number_of_completed_referrals'] ) ? (int) $contact['attributes']['number_of_completed_referrals'] : 0,
				];
			}
		}

		if ( ! wp_script_is( 'leat-frontend', 'enqueued' ) ) {
			$settings_class = new \Leat\Settings();
			$settings = $settings_class->get_all_settings_with_values( false );

			if ( $settings ) {
				$plugin_settings = array_reduce(
					$settings,
					function ( $carry, $item ) {
						$carry[ $item['id'] ] = $item['value'];
						return $carry;
					},
					[]
				);

				wp_add_inline_script(
					'leat-referral-component',
					sprintf(
						'window.leatConfig = %s;',
						wp_json_encode( $plugin_settings )
					),
					'before'
				);
			}
		}

		wp_add_inline_script(
			'leat-referral-component',
			sprintf(
				'window.leatReferralConfig = %s;',
				wp_json_encode( [
					'referralCode' => $referral_code,
					'referredContacts' => $referral_stats['referred_contacts'],
					'completedReferrals' => $referral_stats['completed_referrals'],
					'homeUrl' => home_url(),
					'isLoggedIn' => is_user_logged_in(),
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'leat_referral_nonce' ),
				] )
			),
			'before'
		);
	}

	/**
	 * Get user's referral code.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	protected function get_user_referral_code( $user_id ) {
		$contact = $this->leat_contact_repository->get_by_wp_id( $user_id );

		if ( $contact && isset( $contact['attributes']['referral_code'] ) ) {
			return $contact['attributes']['referral_code'];
		}

		return '';
	}

	/**
	 * Get user's referral statistics.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	protected function get_user_referral_stats( $user_id ) {
		$contact = $this->leat_contact_repository->get_by_wp_id( $user_id );

		if ( $contact ) {
			return [
				'referred_contacts' => isset( $contact['attributes']['number_of_referred_contacts'] ) ? (int) $contact['attributes']['number_of_referred_contacts'] : 0,
				'completed_referrals' => isset( $contact['attributes']['number_of_completed_referrals'] ) ? (int) $contact['attributes']['number_of_completed_referrals'] : 0,
			];
		}

		return [
			'referred_contacts' => 0,
			'completed_referrals' => 0,
		];
	}

	/**
	 * Sets the shortcode default attributes.
	 *
	 * @return array Default attributes for the shortcode.
	 */
	protected function get_shortcode_type_attributes(): array {
		return [
			'show_stats' => 'no',
			'show_share_button' => 'yes',
			'custom_class' => '',
		];
	}

	/**
	 * Generate the shortcode output.
	 *
	 * @param array  $attributes The shortcode attributes.
	 * @param string $content    The shortcode content.
	 * @return string The rendered shortcode content.
	 */
	protected function shortcode_output( $attributes, $content = '' ) {
		if ( ! is_user_logged_in() ) {
			return '<div class="leat-referral-login-required">' .
				   esc_html__( 'Please log in to view your referral information.', 'leat-crm' ) .
				   '</div>';
		}

		$classes = 'leat-referral-container';
		if ( ! empty( $attributes['custom_class'] ) ) {
			$classes .= ' ' . esc_attr( $attributes['custom_class'] );
		}

		$data_attrs = '';
		if ( $attributes['show_stats'] === 'no' ) {
			$data_attrs .= ' data-show-stats="false"';
		}
		if ( $attributes['show_share_button'] === 'no' ) {
			$data_attrs .= ' data-show-share-button="false"';
		}

		return sprintf(
			'<div id="leat-referral-mount" class="%s"%s></div>',
			$classes,
			$data_attrs
		);
	}
}