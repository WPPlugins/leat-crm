<?php
/**
 * The store's date-only gift card delivery setting, applied to a submitted delivery date.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Settings;

/**
 * Connects the store's setting to ScheduledGiftcardCalculator, which stays WordPress-free.
 *
 * Every path that validates or stores a buyer's delivery date reads it through canonical(),
 * so a bare date becomes the stored "Y-m-d H:i" before anything else sees it.
 */
class GiftcardDeliveryDate {

	/**
	 * The send time for date-only delivery, or null when buyers still pick a date and time.
	 *
	 * @param Settings $settings Plugin settings.
	 * @return string|null "H:i" in the store's timezone; a malformed setting falls back to the default.
	 */
	public static function send_time( Settings $settings ): ?string {
		if ( 'on' !== $settings->get_setting_value_by_id( 'giftcard_delivery_date_only' ) ) {
			return null;
		}

		return ScheduledGiftcardCalculator::send_time_or_default( $settings->get_setting_value_by_id( 'giftcard_delivery_send_time' ) );
	}

	/**
	 * A submitted delivery date in the form validation and storage expect.
	 *
	 * @param Settings           $settings Plugin settings.
	 * @param string             $value    The raw submitted value.
	 * @param \DateTimeImmutable $now      Current instant; pass the one validation will use.
	 * @param string             $existing The line's current canonical value, when editing one.
	 * @return string The value to validate and store; '' means send right after purchase.
	 */
	public static function canonical( Settings $settings, string $value, \DateTimeImmutable $now, string $existing = '' ): string {
		return ScheduledGiftcardCalculator::normalize_send_date( $value, wp_timezone(), self::send_time( $settings ), $now, $existing );
	}
}
