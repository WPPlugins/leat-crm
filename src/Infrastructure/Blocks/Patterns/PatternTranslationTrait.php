<?php
/**
 * Pattern Translation Trait
 *
 * Provides a helper method for safely encoding translated strings
 * into JSON block attribute values within Gutenberg pattern content.
 *
 * @package Leat\Infrastructure\Blocks\Patterns
 */

namespace Leat\Infrastructure\Blocks\Patterns;

/**
 * Provides translation helpers for Gutenberg block pattern content.
 */
trait PatternTranslationTrait {

	/**
	 * Encode a string as a safe JSON string value for block attributes.
	 *
	 * Use this when inserting translated text into Gutenberg block JSON
	 * attributes (e.g. enrolledText, guestText). Pass an already-translated
	 * string — call __() at the call site so that translation extraction
	 * tools can find the string literals.
	 *
	 * Example: $this->jt( __( 'My text', 'leat-crm' ) )
	 *
	 * @param string $text The already-translated string.
	 * @return string JSON-escaped string value (no surrounding quotes).
	 */
	private function jt( string $text ): string {
		// json_encode returns "string", strip surrounding quotes to get a JSON string value.
		return substr( json_encode( $text, JSON_UNESCAPED_UNICODE ), 1, -1 );
	}
}
