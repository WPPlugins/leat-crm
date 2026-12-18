<?php
/**
 * Custom icon library service.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

/**
 * Stores merchant-uploaded SVG icons and registers them as the "Your icons"
 * collection in the WordPress 7.1 icon registry.
 *
 * Uploads are sanitized with the same allowlist as core's icon registry before
 * they are stored, and earn rules only ever reference them by name. SVGs drawn
 * with strokes or basic shapes are rejected with a clear reason instead of
 * being stored, because the sanitizer would leave them blank or misshapen.
 *
 * @package Leat\Infrastructure\Services
 */
class CustomIconLibrary {

	/**
	 * Slug of the uploaded-icons collection.
	 */
	public const COLLECTION = 'leat-custom';

	/**
	 * Option holding the uploaded icons, keyed by slug.
	 */
	public const OPTION = 'leat_custom_icons';

	/**
	 * Largest accepted upload, in bytes.
	 */
	public const MAX_UPLOAD_BYTES = 102400;

	/**
	 * Largest stored icon after sanitizing, in bytes.
	 */
	public const MAX_STORED_BYTES = 51200;

	/**
	 * Largest combined size of all stored icons, in bytes.
	 *
	 * Every icon is registered on each request, so the whole option is read
	 * every time; this keeps it small whatever the per-icon sizes.
	 */
	public const MAX_TOTAL_BYTES = 262144;

	/**
	 * Most icons a site can upload.
	 */
	public const MAX_ICONS = 100;

	/**
	 * Mirrors the allowlist of WP_Icons_Registry::sanitize_icon_content() (WordPress 7.1).
	 */
	private const ALLOWED_TAGS = array(
		'svg'     => array(
			'class'       => true,
			'xmlns'       => true,
			'width'       => true,
			'height'      => true,
			'viewbox'     => true,
			'aria-hidden' => true,
			'role'        => true,
			'focusable'   => true,
		),
		'path'    => array(
			'fill'      => true,
			'fill-rule' => true,
			'd'         => true,
			'transform' => true,
		),
		'polygon' => array(
			'fill'      => true,
			'fill-rule' => true,
			'points'    => true,
			'transform' => true,
			'focusable' => true,
		),
	);

	/**
	 * Elements that draw something the registry cannot keep.
	 */
	private const UNSUPPORTED_SHAPES = array( 'circle', 'ellipse', 'rect', 'line', 'polyline', 'use', 'image', 'text', 'mask', 'clippath', 'lineargradient', 'radialgradient', 'pattern' );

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
	 * Hooks icon registration.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_icons' ) );
	}

	/**
	 * Registers the "Your icons" collection and every uploaded icon.
	 *
	 * @return void
	 */
	public function register_icons(): void {
		if ( ! $this->icons->is_supported() ) {
			return;
		}

		$registered = wp_register_icon_collection(
			self::COLLECTION,
			array(
				'label'       => __( 'Your icons', 'leat-crm' ),
				'description' => __( 'Icons uploaded in the Leat settings.', 'leat-crm' ),
			)
		);

		if ( ! $registered ) {
			return;
		}

		foreach ( $this->all() as $slug => $icon ) {
			wp_register_icon(
				self::COLLECTION . '/' . $slug,
				array(
					'label'   => $icon['label'],
					'content' => $icon['content'],
				)
			);
		}
	}

	/**
	 * Every stored icon, keyed by slug. Malformed entries are skipped.
	 *
	 * @return array<string, array{label: string, content: string}>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		$icons  = array();

		if ( ! is_array( $stored ) ) {
			return $icons;
		}

		foreach ( $stored as $slug => $icon ) {
			if (
				is_string( $slug )
				&& $this->icons->is_valid_name( self::COLLECTION . '/' . $slug )
				&& is_array( $icon )
				&& isset( $icon['label'], $icon['content'] )
				&& is_string( $icon['label'] )
				&& is_string( $icon['content'] )
			) {
				$icons[ $slug ] = array(
					'label'   => $icon['label'],
					'content' => $icon['content'],
				);
			}
		}

		return $icons;
	}

	/**
	 * Validates, sanitizes and stores an uploaded SVG.
	 *
	 * @param string $label Human-readable icon name.
	 * @param string $svg   Uploaded SVG markup.
	 * @return array{name: string, label: string, content: string, collection: string}|\WP_Error
	 */
	public function add( $label, $svg ) {
		if ( ! $this->icons->is_supported() ) {
			return $this->error( 'leat_icons_unsupported', __( 'Custom icons require WordPress 7.1 or later.', 'leat-crm' ) );
		}

		$label = trim( sanitize_text_field( (string) $label ) );
		if ( '' === $label ) {
			return $this->error( 'leat_icon_label_required', __( 'Give the icon a name.', 'leat-crm' ) );
		}

		$icons = $this->all();
		if ( count( $icons ) >= self::MAX_ICONS ) {
			return $this->error(
				'leat_icon_limit',
				/* translators: %d: maximum number of uploaded icons. */
				sprintf( __( 'You can upload up to %d icons. Delete one to add another.', 'leat-crm' ), self::MAX_ICONS )
			);
		}

		$content = $this->sanitize( $svg );
		if ( $content instanceof \WP_Error ) {
			return $content;
		}

		if ( $this->stored_bytes( $icons ) + strlen( $content ) > self::MAX_TOTAL_BYTES ) {
			return $this->error(
				'leat_icon_storage_full',
				/* translators: %d: combined size limit of uploaded icons in kilobytes. */
				sprintf( __( 'Your uploaded icons are using all %d KB of icon storage. Delete an icon to add another.', 'leat-crm' ), (int) ( self::MAX_TOTAL_BYTES / 1024 ) )
			);
		}

		$slug = $this->unique_slug( $label, $icons );

		$icons[ $slug ] = array(
			'label'   => $label,
			'content' => $content,
		);
		update_option( self::OPTION, $icons, true );

		return array(
			'name'       => self::COLLECTION . '/' . $slug,
			'label'      => $label,
			'content'    => $content,
			'collection' => self::COLLECTION,
		);
	}

	/**
	 * Deletes an uploaded icon. Earn rules using it fall back to their type icon.
	 *
	 * @param string $slug Icon slug within the collection.
	 * @return bool Whether an icon was deleted.
	 */
	public function delete( $slug ): bool {
		$icons = $this->all();

		if ( ! is_string( $slug ) || ! isset( $icons[ $slug ] ) ) {
			return false;
		}

		unset( $icons[ $slug ] );
		update_option( self::OPTION, $icons, true );

		return true;
	}

	/**
	 * Reduces an uploaded SVG to the markup the icon registry keeps.
	 *
	 * Rejects uploads that would lose part of their drawing: outline icons
	 * drawn with strokes, and basic shapes such as <circle> or <rect>.
	 *
	 * @param mixed $svg Uploaded SVG markup.
	 * @return string|\WP_Error Sanitized SVG markup, or the reason it was rejected.
	 */
	public function sanitize( $svg ) {
		if ( ! is_string( $svg ) || '' === trim( $svg ) ) {
			return $this->error( 'leat_icon_empty', __( 'The file is empty.', 'leat-crm' ) );
		}

		if ( strlen( $svg ) > self::MAX_UPLOAD_BYTES ) {
			return $this->error(
				'leat_icon_too_large',
				/* translators: %d: maximum file size in kilobytes. */
				sprintf( __( 'The file is larger than %d KB.', 'leat-crm' ), (int) ( self::MAX_UPLOAD_BYTES / 1024 ) )
			);
		}

		// Drop non-drawing markup with its text content; wp_kses would keep the text.
		$svg = (string) preg_replace( '#<!--.*?-->#s', '', $svg );
		$svg = (string) preg_replace( '#<\?xml.*?\?>|<!DOCTYPE[^>]*>#is', '', $svg );
		$svg = (string) preg_replace( '#<(script|style|title|desc|metadata|defs|symbol)\b[^>]*>.*?</\1\s*>#is', '', $svg );
		$svg = (string) preg_replace( '#<(script|style|title|desc|metadata|defs|symbol)\b[^>]*/>#i', '', $svg );

		if ( ! preg_match( '#<svg\b#i', $svg ) ) {
			return $this->error( 'leat_icon_not_svg', __( 'The file is not an SVG image.', 'leat-crm' ) );
		}

		if ( preg_match( '#<(' . implode( '|', self::UNSUPPORTED_SHAPES ) . ')\b#i', $svg, $match ) ) {
			return $this->error(
				'leat_icon_unsupported_shape',
				sprintf(
					/* translators: %s: SVG element name, for example <circle>. */
					__( 'The icon uses %s, which WordPress icons do not support. Convert all shapes to paths in your design tool and upload it again.', 'leat-crm' ),
					'<' . strtolower( $match[1] ) . '>'
				)
			);
		}

		// Groups are unwrapped by the sanitizer, so a group transform would be lost.
		if ( preg_match( '#<g\b[^>]*\stransform\s*=#i', $svg ) ) {
			return $this->error(
				'leat_icon_group_transform',
				__( 'The icon uses transformed groups, which WordPress icons do not support. Ungroup or flatten the icon in your design tool and upload it again.', 'leat-crm' )
			);
		}

		if ( preg_match( '#\bstroke(?:-width)?\s*(?:=\s*["\']?|:\s*)(?!none\b)[^"\';\s>]#i', $svg ) ) {
			return $this->error(
				'leat_icon_strokes',
				__( 'This is an outline icon drawn with strokes, which WordPress icons do not support. Upload a filled (solid) icon, or convert strokes to outlines in your design tool.', 'leat-crm' )
			);
		}

		$content = wp_kses( $svg, self::ALLOWED_TAGS );

		// Icons draw nothing with text; drop text left behind by stripped
		// elements such as <foreignObject>, including around the root.
		$first   = strpos( $content, '<' );
		$last    = strrpos( $content, '>' );
		$content = ( false === $first || false === $last ) ? '' : substr( $content, $first, $last - $first + 1 );
		$content = (string) preg_replace( '#>[^<]+<#', '><', $content );

		if ( ! preg_match( '#^<svg\b#i', $content ) || ! preg_match( '#<(path\b[^>]*\sd=|polygon\b[^>]*\spoints=)#i', $content ) ) {
			return $this->error( 'leat_icon_nothing_to_draw', __( 'Nothing in this SVG can be shown as an icon. Upload an icon made of filled paths.', 'leat-crm' ) );
		}

		if ( strlen( $content ) > self::MAX_STORED_BYTES ) {
			return $this->error( 'leat_icon_too_complex', __( 'This icon is too detailed. Simplify it and upload it again.', 'leat-crm' ) );
		}

		return $content;
	}

	/**
	 * Combined size of the stored icons' markup, in bytes.
	 *
	 * @param array<string, array{label: string, content: string}> $icons Stored icons.
	 * @return int
	 */
	private function stored_bytes( array $icons ): int {
		$bytes = 0;
		foreach ( $icons as $icon ) {
			$bytes += strlen( $icon['content'] );
		}

		return $bytes;
	}

	/**
	 * A slug for the label that no stored icon uses yet.
	 *
	 * @param string               $label Icon label.
	 * @param array<string, mixed> $icons Stored icons.
	 * @return string
	 */
	private function unique_slug( $label, array $icons ): string {
		$base = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $label ) ) ), '-' );
		$base = '' === $base ? 'icon' : substr( $base, 0, 60 );
		$base = rtrim( $base, '-' );

		$slug   = $base;
		$suffix = 2;
		while ( isset( $icons[ $slug ] ) ) {
			$slug = $base . '-' . $suffix;
			++$suffix;
		}

		return $slug;
	}

	/**
	 * A 400 error for the upload endpoint.
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @return \WP_Error
	 */
	private function error( $code, $message ): \WP_Error {
		return new \WP_Error( $code, $message, array( 'status' => 400 ) );
	}
}
