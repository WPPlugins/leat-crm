<?php
/**
 * Validates block attribute values before they are written into CSS.
 *
 * @package Leat
 */

namespace Leat\Infrastructure\Blocks;

/**
 * Block attributes are free-form strings in post content, and esc_attr() is an
 * HTML escape that leaves ';', '{', '}' and ':' intact. Anything that ends up
 * in a style attribute or a <style> element goes through here first.
 */
final class CssValue {

	/**
	 * Functions a color, length or spacing value may use.
	 *
	 * @var string[]
	 */
	private const ALLOWED_FUNCTIONS = array( 'var', 'calc', 'min', 'max', 'clamp', 'rgb', 'rgba', 'hsl', 'hsla' );

	/**
	 * Box sides a padding or margin property may be suffixed with.
	 *
	 * @var string[]
	 */
	private const SIDES = array( 'top', 'right', 'bottom', 'left' );

	/**
	 * Return the value when it is a single, plain CSS value, otherwise ''.
	 *
	 * Accepts keywords, numbers, lengths, hex colors and a short list of
	 * functions (var, calc, rgb, hsl...). It rejects anything that could end the
	 * declaration or add another one: ';', braces, quotes, backslashes, comments,
	 * '!' and unbalanced parentheses.
	 *
	 * @param mixed $value The raw attribute value.
	 * @return string The trimmed value, or '' when it is not safe.
	 */
	public static function value( $value ): string {
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}

		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );

		if ( '' === $value || strlen( $value ) > 200 ) {
			return '';
		}

		if ( ! preg_match( '/^[A-Za-z0-9#%.,()\-+*\/|:_ ]+$/', $value ) || false !== strpos( $value, '/*' ) ) {
			return '';
		}

		$depth = 0;
		foreach ( str_split( $value ) as $char ) {
			if ( '(' === $char ) {
				++$depth;
			} elseif ( ')' === $char && --$depth < 0 ) {
				return '';
			}
		}

		if ( 0 !== $depth ) {
			return '';
		}

		preg_match_all( '/([A-Za-z-]*)\(/', $value, $matches );
		foreach ( $matches[1] as $function ) {
			// A bare group, as in calc((1px + 2px) * 2), has no name; the depth check above balances it.
			if ( '' !== $function && ! in_array( strtolower( $function ), self::ALLOWED_FUNCTIONS, true ) ) {
				return '';
			}
		}

		return $value;
	}

	/**
	 * Build a "property: value" declaration, or null when the value is not safe.
	 *
	 * @param string $property The CSS property name, chosen by the caller.
	 * @param mixed  $value    The raw attribute value.
	 * @return string|null Declaration ready for a style attribute.
	 */
	public static function declaration( string $property, $value ): ?string {
		$safe = self::value( $value );

		return '' === $safe ? null : $property . ': ' . esc_attr( $safe );
	}

	/**
	 * Build a "padding-top: value" style declaration for one box side.
	 *
	 * @param string $property The base property, 'padding' or 'margin'.
	 * @param mixed  $side     The side key from the block attribute.
	 * @param mixed  $value    The raw attribute value.
	 * @return string|null Declaration ready for a style attribute.
	 */
	public static function side_declaration( string $property, $side, $value ): ?string {
		if ( ! is_string( $side ) || ! in_array( $side, self::SIDES, true ) ) {
			return null;
		}

		return self::declaration( $property . '-' . $side, $value );
	}
}
