<?php
/**
 * Credit display utility class.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

use Leat\Settings;
use Leat\Utils\TranslatedText;
use Leat\Utils\Common;
use Leat\Infrastructure\Repositories\LeatContactRepository;

/**
 * Class CreditDisplay
 *
 * @package Leat\Utils
 */
class CreditDisplay {

	/**
	 * LeatContactRepository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings              $settings   Settings instance.
	 * @param LeatContactRepository $leat_contact_repository LeatContactRepository instance.
	 */
	public function __construct( Settings $settings, LeatContactRepository $leat_contact_repository ) {
		$this->settings                = $settings;
		$this->leat_contact_repository = $leat_contact_repository;
	}

	/**
	 * Get formatted credit display for a user
	 *
	 * @param  int         $user_id   WordPress user ID.
	 * @param  string|null $format    Optional custom format string.
	 * @param  bool        $hide_zero Whether to hide zero credit balances.
	 * @return string|null Formatted credit display or null if no display should be shown
	 */
	public function get_formatted_credits( $user_id, ?string $format = null, bool $hide_zero = false ): ?string {
		if ( ! is_user_logged_in() && 0 === $user_id ) {
			return null;
		}

		$cache_key = 'contact_data_' . $user_id;
		$contact   = wp_cache_get( $cache_key );

		if ( false === $contact ) {
			// Don't auto-create contact - respect auto-enroll setting.
			$contact = $this->leat_contact_repository->get_by_wp_id( $user_id, false );

			if ( $contact ) {
				// Cache for 5 minutes.
				wp_cache_set( $cache_key, $contact, '', 300 );
			}
		}

		if ( ! $contact ) {
			return null;
		}

		$points = $contact['balance']['credits'];

		if ( 0 === $points && $hide_zero ) {
			return null;
		}

		$credits_currency_setting = $this->settings->get_setting_value_by_id( 'credits_name' );
		$credits_currency         = TranslatedText::get_text( $credits_currency_setting );

		if ( ! $format ) {
			$default_format = $this->settings->get_setting_value_by_id( 'dashboard_title_logged_in' );

			$format = TranslatedText::get_text( $default_format );
		}

		$replacements = array(
			'credits'          => $points,
			'credits_currency' => $credits_currency,
		);

		return Common::replace_placeholders( $format, $replacements );
	}
}
