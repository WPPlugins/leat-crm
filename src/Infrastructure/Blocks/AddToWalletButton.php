<?php
/**
 * Add to Wallet Button Block
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

use Leat\Settings;
use Leat\Infrastructure\Repositories\LeatContactRepository;

/**
 * Add to Wallet Button Block
 *
 * Renders the contact's "add to wallet" link for enrolled users.
 * Styled as a text link by default, or a full button via the variant attribute.
 * Renders nothing for guests, non-enrolled users, or when no wallet URL exists.
 */
class AddToWalletButton extends AbstractBlock {

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * Constructor.
	 *
	 * @param Settings              $settings The settings instance.
	 * @param LeatContactRepository $contact_repository The contact repository instance.
	 */
	public function __construct( Settings $settings, LeatContactRepository $contact_repository ) {
		parent::__construct( $settings );
		$this->contact_repository = $contact_repository;
	}

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/add-to-wallet-button';
	}

	/**
	 * Initialize the block.
	 *
	 * @return void
	 */
	public function init(): void {
		parent::init();
		add_action( 'init', array( $this, 'register_block' ), 20 );
	}

	/**
	 * Register scripts and styles for the block.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Assets are registered via register_block().
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/add-to-wallet-button' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/add-to-wallet-button' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Server-side rendered: the wallet URL is unique per contact and only
	 * available server-side. No client hydration is needed (it is a plain link).
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string Rendered block HTML, or empty string when there is nothing to show.
	 */
	public function render_block( $attributes, $content = '' ): string {
		$contact = $this->get_contact();

		// Only enrolled members have a wallet link.
		if ( 'enrolled' !== $this->determine_enrollment_status( $contact ) ) {
			return '';
		}

		$wallet_url = $contact['attributes']['add_to_wallet'] ?? '';
		if ( empty( $wallet_url ) ) {
			return '';
		}

		$text    = $attributes['text'] ?? __( 'Add to wallet', 'leat-crm' );
		$variant = ( isset( $attributes['variant'] ) && 'button' === $attributes['variant'] ) ? 'button' : 'link';

		if ( 'button' === $variant ) {
			$button_attributes = get_block_wrapper_attributes(
				array(
					'class'  => 'wp-block-button__link wp-element-button leat-block-components-button leat-button--pill',
					'href'   => esc_url( $wallet_url ),
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				)
			);

			return sprintf(
				'<div class="wp-block-button"><a %s>%s</a></div>',
				$button_attributes,
				esc_html( $text )
			);
		}

		$link_attributes = get_block_wrapper_attributes(
			array(
				'class'  => 'leat-add-to-wallet-button leat-add-to-wallet-button--link',
				'href'   => esc_url( $wallet_url ),
				'target' => '_blank',
				'rel'    => 'noopener noreferrer',
			)
		);

		return sprintf(
			'<a %s>%s</a>',
			$link_attributes,
			esc_html( $text )
		);
	}

	/**
	 * Get contact data for the current user.
	 *
	 * @return array|null Contact data or null if not found.
	 */
	private function get_contact(): ?array {
		if ( ! is_user_logged_in() ) {
			return null;
		}

		$user_id = get_current_user_id();

		try {
			$contact = $this->contact_repository->get_by_wp_id( $user_id, false );
			return $contact ? $contact : null;
		} catch ( \Exception $e ) {
			return null;
		}
	}
}
