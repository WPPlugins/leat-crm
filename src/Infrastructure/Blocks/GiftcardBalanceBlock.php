<?php
/**
 * Gift Card Balance Block
 *
 * Renders an empty container that the frontend view hydrates into a
 * code-entry form backed by POST /leat/v1/giftcards/balance.
 *
 * @package Leat\Infrastructure\Blocks
 */

namespace Leat\Infrastructure\Blocks;

/**
 * Gift Card Balance Block
 *
 * Lets anyone holding a gift card code check its balance and expiry date.
 *
 * @since 5.5.0
 */
class GiftcardBalanceBlock extends AbstractBlock {

	/**
	 * Text attributes that fall back to their default when left empty, because
	 * the form cannot work without them. The others may be cleared to hide them.
	 */
	private const REQUIRED_TEXTS = array( 'inputLabel', 'buttonText', 'expiresLabel', 'expiredMessage', 'inactiveMessage' );

	/**
	 * Get the unique identifier for this block.
	 *
	 * @return string The block identifier.
	 */
	public function get_block_name(): string {
		return 'leat/giftcard-balance';
	}

	/**
	 * Initialize the block.
	 *
	 * @return void
	 */
	public function init(): void {
		parent::init();
		add_action( 'init', array( $this, 'register_block' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'localize_editor_data' ) );
	}

	/**
	 * Register scripts and styles for the block.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Assets are registered via block.json.
	}

	/**
	 * Tell the editor whether the store is connected, so it can warn that the
	 * block will not show until it is, and hand it the translated default texts.
	 *
	 * @return void
	 */
	public function localize_editor_data(): void {
		wp_add_inline_script(
			'leat-giftcard-balance',
			sprintf(
				'window.leatGiftcardBalance = %s;',
				wp_json_encode(
					array(
						'connected'     => $this->settings->has_api_key(),
						'defaults'      => $this->default_texts(),
						'requiredTexts' => self::REQUIRED_TEXTS,
					)
				)
			),
			'before'
		);
	}

	/**
	 * The default text attributes, in the site's language.
	 *
	 * They live here rather than as block.json defaults: WordPress fills
	 * block.json defaults in untranslated, so a fallback after them never runs.
	 *
	 * @return array<string, string> Default text per attribute.
	 */
	private function default_texts(): array {
		return array(
			'title'            => __( 'Gift card balance', 'leat-crm' ),
			'description'      => __( 'Enter the code on your gift card to see its balance.', 'leat-crm' ),
			'inputLabel'       => __( 'Gift card code', 'leat-crm' ),
			'inputPlaceholder' => __( 'Gift card code', 'leat-crm' ),
			'buttonText'       => __( 'Check balance', 'leat-crm' ),
			'expiresLabel'     => __( 'Valid until', 'leat-crm' ),
			'expiredMessage'   => __( 'This gift card expired on {{ date }}.', 'leat-crm' ),
			'inactiveMessage'  => __( 'This gift card is not active.', 'leat-crm' ),
		);
	}

	/**
	 * Resolve the block's text attributes: an unset text gets its default, and
	 * so does a cleared one the form needs.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<string, string> Text per attribute.
	 */
	private function resolve_texts( array $attributes ): array {
		$texts = array();

		foreach ( $this->default_texts() as $key => $default ) {
			$value = isset( $attributes[ $key ] ) ? (string) $attributes[ $key ] : null;

			if ( null === $value || ( '' === trim( $value ) && in_array( $key, self::REQUIRED_TEXTS, true ) ) ) {
				$value = $default;
			}

			$texts[ $key ] = $value;
		}

		return $texts;
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		if ( $registry->is_registered( 'leat/giftcard-balance' ) ) {
			return;
		}

		register_block_type(
			$this->get_plugin_path( 'blocks/giftcard-balance' ),
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * Outputs a container with data attributes for React to hydrate. Renders
	 * nothing on a store that is not connected to Leat, since no code could
	 * be checked there.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string Rendered block HTML.
	 */
	public function render_block( $attributes, $content = '' ): string {
		if ( ! $this->settings->has_api_key() ) {
			return '';
		}

		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );

		$texts = $this->resolve_texts( $attributes );

		$data_attributes = array(
			'data-block-type'              => 'giftcard-balance',
			'data-title'                   => esc_attr( $texts['title'] ),
			'data-description'             => esc_attr( $texts['description'] ),
			'data-card-label-level'        => esc_attr( (string) ( $attributes['cardLabelLevel'] ?? 4 ) ),
			'data-input-label'             => esc_attr( $texts['inputLabel'] ),
			'data-input-placeholder'       => esc_attr( $texts['inputPlaceholder'] ),
			'data-button-text'             => esc_attr( $texts['buttonText'] ),
			'data-expires-label'           => esc_attr( $texts['expiresLabel'] ),
			'data-expired-message'         => esc_attr( $texts['expiredMessage'] ),
			'data-inactive-message'        => esc_attr( $texts['inactiveMessage'] ),
			'data-button-text-color'       => esc_attr( $attributes['buttonTextColor'] ?? '' ),
			'data-button-background-color' => esc_attr( $attributes['buttonBackgroundColor'] ?? '' ),
		);

		return sprintf(
			'<div %s></div>',
			get_block_wrapper_attributes( $data_attributes )
		);
	}
}
