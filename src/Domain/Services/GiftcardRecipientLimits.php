<?php
/**
 * How long a gift card's recipient name and personal message may be.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

/**
 * The one limit every entry point checks: the product page (and the cart line editor),
 * the classic and Blocks checkout, and the admin order panel.
 *
 * Generous on purpose: nothing limited these before, and Leat's send-by-email endpoint
 * documents no limit for its merge tags. Lengths are counted in characters, not bytes.
 * No WordPress calls; the translated messages live in GiftcardProductService.
 */
final class GiftcardRecipientLimits {

	/**
	 * Most characters a recipient name may have.
	 */
	public const NAME_MAX_LENGTH = 100;

	/**
	 * Most characters a personal message may have.
	 */
	public const MESSAGE_MAX_LENGTH = 500;

	/**
	 * Whether a recipient name is longer than allowed.
	 *
	 * @param string $name The (sanitized) name.
	 * @return bool
	 */
	public static function name_too_long( string $name ): bool {
		return self::length( $name ) > self::NAME_MAX_LENGTH;
	}

	/**
	 * Whether a personal message is longer than allowed.
	 *
	 * @param string $message The (sanitized) message.
	 * @return bool
	 */
	public static function message_too_long( string $message ): bool {
		return self::length( $message ) > self::MESSAGE_MAX_LENGTH;
	}

	/**
	 * Length in characters.
	 *
	 * @param string $value The value.
	 * @return int
	 */
	private static function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}
}
