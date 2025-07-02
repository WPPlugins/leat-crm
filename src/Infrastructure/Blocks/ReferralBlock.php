<?php

namespace Leat\Infrastructure\Blocks;

use Leat\Domain\Package;
use Leat\Settings;
use Leat\Infrastructure\Repositories\LeatContactRepository;

/**
 * Referral Block Integration
 */
class ReferralBlock {

	/**
	 * The package instance.
	 *
	 * @var Package
	 */
	private $package;

	/**
	 * The settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * The contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Package $package The package instance.
	 * @param Settings $settings The settings instance.
	 * @param LeatContactRepository $leat_contact_repository The contact repository instance.
	 */
	public function __construct( Package $package, Settings $settings, LeatContactRepository $leat_contact_repository ) {
		$this->package  = $package;
		$this->settings = $settings;
		$this->leat_contact_repository = $leat_contact_repository;
	}

		/**
	 * Initialize the block.
	 */
	public function init() {
		$this->register_block();

		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_assets' ] );
	}

	/**
	 * Register the block.
	 */
	public function register_block() {
		// First register the scripts manually
		$editor_asset_path = $this->package->get_path( 'dist/frontend/blocks/referral-block-editor.asset.php' );
		$editor_asset = file_exists( $editor_asset_path ) ? include( $editor_asset_path ) : [
			'dependencies' => [ 'wp-blocks', 'wp-element', 'wp-editor' ],
			'version' => $this->package->get_version(),
		];

		wp_register_script(
			'leat-referral-block-editor',
			$this->package->get_url( 'dist/frontend/blocks/referral-block-editor.js' ),
			$editor_asset['dependencies'],
			$editor_asset['version']
		);

		wp_register_style(
			'leat-referral-block-editor',
			$this->package->get_url( 'dist/frontend/blocks/referral-block-editor.css' ),
			[ 'wp-edit-blocks' ],
			$this->package->get_version()
		);

		// Register view script
		$view_asset_path = $this->package->get_path( 'dist/frontend/blocks/referral-block-view.asset.php' );
		$view_asset = file_exists( $view_asset_path ) ? include( $view_asset_path ) : [
			'dependencies' => [],
			'version' => $this->package->get_version(),
		];

		wp_register_script(
			'leat-referral-block-view',
			$this->package->get_url( 'dist/frontend/blocks/referral-block-view.js' ),
			$view_asset['dependencies'],
			$view_asset['version']
		);

		wp_register_style(
			'leat-referral-block-view',
			$this->package->get_url( 'dist/frontend/blocks/referral-block-view.css' ),
			[],
			$this->package->get_version()
		);

		// Now register the block
		$result = register_block_type(
			'leat/referral',
			[
				'editor_script'   => 'leat-referral-block-editor',
				'editor_style'    => 'leat-referral-block-editor',
				'script'          => 'leat-referral-block-view',
				'style'           => 'leat-referral-block-view',
				'render_callback' => [ $this, 'render_block' ],
				'attributes'      => [
					'showShareButton' => [
						'type'    => 'boolean',
						'default' => true,
					],
					'customClass' => [
						'type'    => 'string',
						'default' => '',
					],
					'buttonColor' => [
						'type'    => 'string',
						'default' => '',
					],
					'buttonTextColor' => [
						'type'    => 'string',
						'default' => '',
					],
					'padding' => [
						'type'    => 'object',
						'default' => [
							'top'    => '',
							'right'  => '',
							'bottom' => '',
							'left'   => '',
						],
					],
				],
			]
		);


	}

	/**
	 * Enqueue assets for the block editor.
	 */
	public function enqueue_editor_assets() {
		// Add inline script for leatConfig
		$settings = $this->settings->get_all_settings_with_values( false );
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
				'wp-blocks',
				sprintf(
					'window.leatConfig = %s;',
					wp_json_encode( $plugin_settings )
				),
				'before'
			);
		}
	}

	/**
	 * Render the block on the server side.
	 *
	 * @param array  $attributes The block attributes.
	 * @param string $content    The block content.
	 * @return string The rendered block.
	 */
	public function render_block( $attributes, $content ) {
		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			// In the editor, show a demo version for logged-out users
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_GET['context'] ) && $_GET['context'] === 'edit' ) {
				return $this->render_editor_preview( $attributes );
			}

			return '<div class="wp-block-leat-referral leat-referral-login-required">' .
				   esc_html__( 'Please log in to view your referral information.', 'leat-crm' ) .
				   '</div>';
		}

		$this->enqueue_frontend_assets();

		$user_id = get_current_user_id();
		$contact = $this->leat_contact_repository->get_by_wp_id( $user_id );
		$referral_code = isset( $contact['attributes']['referral_code'] ) ? $contact['attributes']['referral_code'] : '';
		$referred_contacts = isset( $contact['attributes']['number_of_referred_contacts'] ) ? (int) $contact['attributes']['number_of_referred_contacts'] : 0;
		$completed_referrals = isset( $contact['attributes']['number_of_completed_referrals'] ) ? (int) $contact['attributes']['number_of_completed_referrals'] : 0;

		wp_add_inline_script(
			'leat-referral-block-view',
			sprintf(
				'window.leatReferralConfig = %s;',
				wp_json_encode( [
					'referralCode' => $referral_code,
					'referredContacts' => $referred_contacts,
					'completedReferrals' => $completed_referrals,
					'homeUrl' => home_url(),
					'isLoggedIn' => true,
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'leat_referral_nonce' ),
				] )
			),
			'before'
		);

		// Build attributes for the container
		$classes = 'wp-block-leat-referral';
		if ( ! empty( $attributes['customClass'] ) ) {
			$classes .= ' ' . esc_attr( $attributes['customClass'] );
		}
		if ( ! empty( $attributes['className'] ) ) {
			$classes .= ' ' . esc_attr( $attributes['className'] );
		}

		$data_attrs = '';

		if ( isset( $attributes['showShareButton'] ) && ! $attributes['showShareButton'] ) {
			$data_attrs .= ' data-show-share-button="false"';
		}
		if ( ! empty( $attributes['buttonColor'] ) ) {
			$data_attrs .= ' data-button-color="' . esc_attr( $attributes['buttonColor'] ) . '"';
		}
		if ( ! empty( $attributes['buttonTextColor'] ) ) {
			$data_attrs .= ' data-button-text-color="' . esc_attr( $attributes['buttonTextColor'] ) . '"';
		}

		// Handle padding
		$style_attrs = '';
		if ( ! empty( $attributes['padding'] ) ) {
			$padding_values = [];
			foreach ( ['top', 'right', 'bottom', 'left'] as $side ) {
				if ( ! empty( $attributes['padding'][$side] ) ) {
						$padding_values[] = ! empty( $attributes['padding'][$side] )
						? $attributes['padding'][$side] . (is_numeric($attributes['padding'][$side]) ? 'px' : '')
						: '0';
				} else {
					$padding_values[] = '0';
				}
			}
			if ( count( array_filter( $padding_values, function($v) { return $v !== '0'; } ) ) > 0 ) {
				$style_attrs = ' style="padding: ' . esc_attr( implode( ' ', $padding_values ) ) . ';"';
			}
		}

		return sprintf(
			'<div class="%s"%s%s></div>',
			$classes,
			$data_attrs,
			$style_attrs
		);
	}

	/**
	 * Render a preview for the editor.
	 *
	 * @param array $attributes The block attributes.
	 * @return string The rendered preview.
	 */
	protected function render_editor_preview( $attributes ) {
		$this->enqueue_frontend_assets();

		// Add leatConfig for the editor
		$settings = $this->settings->get_all_settings_with_values( false );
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
				'leat-referral-block-view',
				sprintf(
					'window.leatConfig = %s;',
					wp_json_encode( $plugin_settings )
				),
				'before'
			);
		}

		// Provide demo data for the editor
		wp_add_inline_script(
			'leat-referral-block-view',
			sprintf(
				'window.leatReferralConfig = %s;',
				wp_json_encode( [
					'referralCode' => 'DEMO123',
					'referredContacts' => 5,
					'completedReferrals' => 3,
					'homeUrl' => home_url(),
					'isLoggedIn' => true,
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'leat_referral_nonce' ),
				] )
			),
			'before'
		);

		// Build attributes for the container
		$classes = 'wp-block-leat-referral leat-referral-editor-preview';
		if ( ! empty( $attributes['customClass'] ) ) {
			$classes .= ' ' . esc_attr( $attributes['customClass'] );
		}
		if ( ! empty( $attributes['className'] ) ) {
			$classes .= ' ' . esc_attr( $attributes['className'] );
		}

		$data_attrs = '';

		if ( isset( $attributes['showShareButton'] ) && ! $attributes['showShareButton'] ) {
			$data_attrs .= ' data-show-share-button="false"';
		}
		if ( ! empty( $attributes['buttonColor'] ) ) {
			$data_attrs .= ' data-button-color="' . esc_attr( $attributes['buttonColor'] ) . '"';
		}
		if ( ! empty( $attributes['buttonTextColor'] ) ) {
			$data_attrs .= ' data-button-text-color="' . esc_attr( $attributes['buttonTextColor'] ) . '"';
		}

		// Handle padding
		$style_attrs = '';
		if ( ! empty( $attributes['padding'] ) ) {
			$padding_values = [];
			foreach ( ['top', 'right', 'bottom', 'left'] as $side ) {
				if ( ! empty( $attributes['padding'][$side] ) ) {
						$padding_values[] = ! empty( $attributes['padding'][$side] )
						? $attributes['padding'][$side] . (is_numeric($attributes['padding'][$side]) ? 'px' : '')
						: '0';
				} else {
					$padding_values[] = '0';
				}
			}
			if ( count( array_filter( $padding_values, function($v) { return $v !== '0'; } ) ) > 0 ) {
				$style_attrs = ' style="padding: ' . esc_attr( implode( ' ', $padding_values ) ) . ';"';
			}
		}

		return sprintf(
			'<div class="%s"%s%s></div>',
			$classes,
			$data_attrs,
			$style_attrs
		);
	}

		/**
	 * Enqueue frontend assets.
	 */
	protected function enqueue_frontend_assets() {
		// Ensure WordPress dependencies are loaded
		wp_enqueue_script( 'wp-element' );
		wp_enqueue_script( 'wp-i18n' );

		// Enqueue the scripts and styles
		wp_enqueue_script( 'leat-referral-block-view' );
		wp_enqueue_style( 'leat-referral-block-styles' );
		wp_enqueue_style( 'leat-referral-block-view-styles' );
		wp_enqueue_style( 'dashicons' );

		// Add leatConfig if not already added
		if ( ! wp_script_is( 'leat-frontend', 'enqueued' ) ) {
			$settings = $this->settings->get_all_settings_with_values( false );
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
					'leat-referral-block-view',
					sprintf(
						'window.leatConfig = %s;',
						wp_json_encode( $plugin_settings )
					),
					'before'
				);
			}
		}
	}
}