<?php
/**
 * Links to the Leat admin page.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Builds links to the Leat admin page (`admin.php?page=leat`) and its tabs.
 *
 * The page picks its page from the URL hash: a route such as `#/settings/general`,
 * or an old tab ID such as `#/dashboard` or `#/giftcard-overview`, which
 * AdminNavigation::ALIASES maps to the page that holds it now. Anything else opens Home.
 */
final class AdminPageUrl {

	/**
	 * The admin menu slug of the Leat page.
	 */
	public const SLUG = 'leat';

	/**
	 * The Leat admin page URL, optionally opened on a tab.
	 *
	 * @param string $tab Tab ID, such as 'dashboard'. Empty for the default tab.
	 * @return string Unescaped URL.
	 */
	public static function get( string $tab = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		$tab = trim( $tab, "#/ \t\n\r\0\x0B" );

		return '' === $tab ? $url : $url . '#/' . $tab;
	}
}
