<?php
/**
 * Tier formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatTierRepositoryInterface;

/**
 * Tier formatter.
 *
 * Only keys the plugin relies on are listed
 * (e.g. the raw `media` object also carries an `id`, and the raw perk
 * definition also carries a `name`; neither is read here).
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatTierPerkDefinitionRaw array{
 *   uuid?: string,
 *   label?: string,
 *   data_type?: string
 * }
 * @phpstan-type LeatTierPerkEntryRaw array{
 *   perk?: LeatTierPerkDefinitionRaw,
 *   value?: string,
 *   label?: string
 * }
 * @phpstan-type LeatTierRaw array{
 *   uuid?: string,
 *   name?: string,
 *   position?: int,
 *   media?: array{type?: string, value?: string}|null,
 *   description?: string|null,
 *   perks?: list<LeatTierPerkEntryRaw>
 * }
 * @phpstan-import-type LeatTier from LeatTierRepositoryInterface
 * @phpstan-import-type LeatTierMedia from LeatTierRepositoryInterface
 * @phpstan-import-type LeatTierPerk from LeatTierRepositoryInterface
 */
class TierFormatter {
	/**
	 * Drawing elements and attributes kept from a tier's SVG media.
	 *
	 * The storefront and the block editor inject this markup as HTML, so anything
	 * that can run script or load content (script, style, foreignObject, image,
	 * use, links, event handlers, style attributes) is left out.
	 */
	private const SVG_ALLOWED_TAGS = array(
		'svg'            => array(
			'class'               => true,
			'xmlns'               => true,
			'width'               => true,
			'height'              => true,
			'viewbox'             => true,
			'preserveaspectratio' => true,
			'fill'                => true,
			'stroke'              => true,
			'aria-hidden'         => true,
			'role'                => true,
			'focusable'           => true,
			'stroke-width'        => true,
			'stroke-linecap'      => true,
			'stroke-linejoin'     => true,
			'fill-rule'           => true,
			'clip-rule'           => true,
			'opacity'             => true,
			'fill-opacity'        => true,
			'stroke-opacity'      => true,
		),
		'g'              => array(
			'id'              => true,
			'class'           => true,
			'fill'            => true,
			'stroke'          => true,
			'opacity'         => true,
			'transform'       => true,
			'clip-path'       => true,
			'fill-rule'       => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'stroke-opacity'  => true,
			'fill-opacity'    => true,
			'clip-rule'       => true,
		),
		'path'           => array(
			'id'              => true,
			'class'           => true,
			'd'               => true,
			'fill'            => true,
			'fill-rule'       => true,
			'clip-rule'       => true,
			'fill-opacity'    => true,
			'opacity'         => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'transform'       => true,
		),
		'circle'         => array(
			'cx'               => true,
			'cy'               => true,
			'r'                => true,
			'fill'             => true,
			'fill-opacity'     => true,
			'opacity'          => true,
			'stroke'           => true,
			'stroke-width'     => true,
			'transform'        => true,
			'stroke-linecap'   => true,
			'stroke-linejoin'  => true,
			'stroke-dasharray' => true,
			'stroke-opacity'   => true,
			'class'            => true,
			'id'               => true,
		),
		'ellipse'        => array(
			'cx'               => true,
			'cy'               => true,
			'rx'               => true,
			'ry'               => true,
			'fill'             => true,
			'fill-opacity'     => true,
			'opacity'          => true,
			'stroke'           => true,
			'stroke-width'     => true,
			'transform'        => true,
			'stroke-linecap'   => true,
			'stroke-linejoin'  => true,
			'stroke-dasharray' => true,
			'stroke-opacity'   => true,
			'class'            => true,
			'id'               => true,
		),
		'rect'           => array(
			'x'                => true,
			'y'                => true,
			'width'            => true,
			'height'           => true,
			'rx'               => true,
			'ry'               => true,
			'fill'             => true,
			'fill-opacity'     => true,
			'opacity'          => true,
			'stroke'           => true,
			'stroke-width'     => true,
			'transform'        => true,
			'stroke-linecap'   => true,
			'stroke-linejoin'  => true,
			'stroke-dasharray' => true,
			'stroke-opacity'   => true,
			'class'            => true,
			'id'               => true,
		),
		'line'           => array(
			'x1'              => true,
			'y1'              => true,
			'x2'              => true,
			'y2'              => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'opacity'         => true,
			'transform'       => true,
		),
		'polyline'       => array(
			'points'          => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'opacity'         => true,
			'transform'       => true,
		),
		'polygon'        => array(
			'points'       => true,
			'fill'         => true,
			'fill-rule'    => true,
			'fill-opacity' => true,
			'opacity'      => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'defs'           => array(),
		'clippath'       => array(
			'id' => true,
		),
		'lineargradient' => array(
			'id'                => true,
			'x1'                => true,
			'y1'                => true,
			'x2'                => true,
			'y2'                => true,
			'gradientunits'     => true,
			'gradienttransform' => true,
		),
		'radialgradient' => array(
			'id'                => true,
			'cx'                => true,
			'cy'                => true,
			'r'                 => true,
			'fx'                => true,
			'fy'                => true,
			'gradientunits'     => true,
			'gradienttransform' => true,
		),
		'stop'           => array(
			'offset'       => true,
			'stop-color'   => true,
			'stop-opacity' => true,
		),
	);

	/**
	 * Format a tier.
	 *
	 * @param array $tier The tier.
	 * @phpstan-param LeatTierRaw $tier
	 * @return LeatTier The formatted tier.
	 */
	public function format( array $tier ): array {
		$media     = ! empty( $tier['media'] ) && is_array( $tier['media'] ) ? $tier['media'] : null;
		$raw_perks = $tier['perks'] ?? array();
		if ( ! is_array( $raw_perks ) ) {
			$raw_perks = array();
		}

		return array(
			'id'          => $tier['uuid'] ?? null,
			'name'        => $tier['name'] ?? '',
			'position'    => isset( $tier['position'] ) ? (int) $tier['position'] : 0,
			'media'       => $media ? array(
				'type'  => $media['type'] ?? null,
				'value' => $this->format_media_value( $media ),
			) : null,
			'description' => $tier['description'] ?? null,
			'perks'       => $this->format_perks( $raw_perks ),
		);
	}

	/**
	 * The media value to expose: SVG markup is reduced to its drawing elements.
	 *
	 * @param array $media Raw media entry from the tier response.
	 * @return mixed The media value; sanitized markup (or null) for SVG media.
	 */
	private function format_media_value( array $media ) {
		$value = $media['value'] ?? null;

		if ( 'svg' !== ( $media['type'] ?? null ) ) {
			return $value;
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		// wp_kses keeps the text of elements it strips, so drop these with their content first.
		$value = (string) preg_replace( '#<(script|style|title|desc|metadata|foreignobject)\b[^>]*>.*?</\1\s*>#is', '', $value );
		$value = (string) preg_replace( '#<(script|style|title|desc|metadata|foreignobject)\b[^>]*/>#i', '', $value );

		return wp_kses( $value, self::SVG_ALLOWED_TAGS );
	}

	/**
	 * Reduce a tier's per-tier perk entries to a flat list of {id, label}.
	 *
	 * Boolean perks: included only when value === 'true', labelled with perk.label.
	 * single_select: included, labelled "perk.label: option.label".
	 * Unknown data types: included with perk.label only (no value formatting).
	 * Perks without a definition or uuid are skipped to avoid React key collisions.
	 *
	 * @param array $perks Raw perks array from the tier response.
	 * @phpstan-param list<LeatTierPerkEntryRaw> $perks
	 * @return list<LeatTierPerk>
	 */
	private function format_perks( array $perks ): array {
		$formatted = array();

		foreach ( $perks as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['perk'] ) || ! is_array( $entry['perk'] ) ) {
				continue;
			}

			$definition = $entry['perk'];
			$uuid       = isset( $definition['uuid'] ) ? (string) $definition['uuid'] : '';
			if ( '' === $uuid ) {
				continue;
			}

			$data_type  = $definition['data_type'] ?? '';
			$value      = $entry['value'] ?? null;
			$perk_label = isset( $definition['label'] ) ? (string) $definition['label'] : '';

			if ( 'boolean' === $data_type ) {
				// The Leat API serialises booleans as the strings "true"/"false",
				// not real booleans. Include the perk only when explicitly enabled.
				if ( 'true' !== $value ) {
					continue;
				}
				$label = $perk_label;
			} elseif ( 'single_select' === $data_type ) {
				$option_label = isset( $entry['label'] ) ? (string) $entry['label'] : '';
				if ( '' === $option_label ) {
					$label = $perk_label;
				} else {
					/*
					 * translators: %1$s is the perk name, %2$s is the selected option label.
					 * The colon separator is localisable — some locales (e.g. fr_FR) require
					 * a non-breaking space before the colon, others use different punctuation.
					 */
					$label = sprintf( __( '%1$s: %2$s', 'leat-crm' ), $perk_label, $option_label );
				}
			} else {
				$label = $perk_label;
			}

			$formatted[] = array(
				'id'    => $uuid,
				'label' => $label,
			);
		}

		return $formatted;
	}
}
