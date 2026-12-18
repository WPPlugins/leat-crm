<?php
/**
 * Authoritative Leat connection state.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Settings;

/**
 * Determines whether the site has a complete Leat connection.
 *
 * A connection is complete only when both the API key and the shop UUID are
 * present, and the shop UUID is not known to belong to a different Leat
 * account (see {@see ShopValidity}). This is the single definition of
 * "connected" used by PHP operational guards and admin notices; the admin
 * JavaScript mirrors the presence rule via its own `isConnected()` helper.
 *
 * @package Leat\Infrastructure\Services
 * @since 0.1.0
 */
class ConnectionStatus {

	/**
	 * Whether the connection is complete.
	 *
	 * @return bool
	 */
	public function is_connected(): bool {
		return array() === $this->missing_fields() && ! $this->shop_uuid_invalid();
	}

	/**
	 * Whether the site has no API key, so nothing can be sent to Leat.
	 *
	 * @return bool
	 */
	public function is_api_key_missing(): bool {
		return in_array( 'api_key', $this->missing_fields(), true );
	}

	/**
	 * Whether the stored shop UUID is known not to belong to the connected
	 * account.
	 *
	 * Reads the verdict maintained by {@see ShopValidity}. An absent verdict
	 * counts as valid, so an unverified (or unreachable-API) site is never
	 * degraded — only a definitive mismatch breaks the connection.
	 *
	 * @return bool
	 */
	public function shop_uuid_invalid(): bool {
		return ShopValidity::VERDICT_INVALID === get_option( ShopValidity::VERDICT_OPTION );
	}

	/**
	 * The required connection fields that are currently missing.
	 *
	 * @return array<int,string> Any of "api_key" and/or "shop_uuid".
	 */
	public function missing_fields(): array {
		$missing = array();

		if ( '' === trim( (string) Settings::resolve_api_key() ) ) {
			$missing[] = 'api_key';
		}

		if ( '' === trim( (string) get_option( 'leat_shop_uuid', '' ) ) ) {
			$missing[] = 'shop_uuid';
		}

		return $missing;
	}
}
