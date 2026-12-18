<?php
/**
 * Settings.
 *
 * @package Leat
 */

namespace Leat;

use Leat\Infrastructure\Constants\SettingsDefinitions;

/**
 * Contains all the default options and options from the database.
 */
class Settings {

	/**
	 * Name of the constant that can hold the API key in wp-config.php.
	 *
	 * @var string
	 */
	const API_KEY_CONSTANT = 'LEAT_API_KEY';

	/**
	 * Character a masked API key is padded with.
	 *
	 * @var string
	 */
	const API_KEY_MASK_CHAR = '•';

	/**
	 * Get all settings definitions.
	 *
	 * @param  bool $with_options Whether to include the select choices that need a query
	 *                            (only the settings screen and REST response show them).
	 * @return array
	 */
	public function get_settings_definitions( $with_options = true ) {
		return SettingsDefinitions::get_definitions( (bool) $with_options );
	}

	/**
	 * Get all settings with their current values.
	 *
	 * @param  bool $include_api_key Whether to include the API key in the settings.
	 * @param  bool $with_options    Whether to include the select choices that need a query.
	 * @return array
	 */
	public function get_all_settings( $include_api_key = true, $with_options = true ) {
		$all_settings = $this->get_settings_definitions( $with_options );

		if ( ! $include_api_key ) {
			$all_settings = array_filter(
				$all_settings,
				function ( $setting ) {
					return 'api_key' !== $setting['id'];
				}
			);
		}

		return array_map( array( $this, 'get_setting_with_value' ), $all_settings );
	}

	/**
	 * Get all settings as an object.
	 *
	 * @param  bool $include_api_key Whether to include the API key in the settings.
	 */
	public function get_all_settings_as_object( $include_api_key = true ) {
		$settings = $this->get_all_settings( $include_api_key );

		if ( ! $settings ) {
			return array();
		}

		return array_reduce(
			$settings,
			function ( $carry, $item ) {
				$carry[ $item['id'] ] = $item['value'];
				return $carry;
			},
			array()
		);
	}

	/**
	 * Get all settings as an object keyed by ID with full definitions.
	 *
	 * Returns the same shape as the GET /leat/v1/settings REST endpoint.
	 *
	 * @param  bool $include_api_key Whether to include the API key.
	 * @return array<string, array>
	 */
	public function get_all_settings_keyed( $include_api_key = true ) {
		$settings = $this->get_all_settings( $include_api_key );

		if ( ! $settings ) {
			return array();
		}

		$keyed = array();
		foreach ( $settings as $item ) {
			$keyed[ $item['id'] ] = $item;
		}

		return $keyed;
	}

	/**
	 * Get a specific setting with its current value.
	 *
	 * @param  string $id The setting ID.
	 * @return array|null
	 */
	public function get_setting_by_id( $id ) {
		$all_settings = $this->get_settings_definitions( false );

		$setting = current(
			array_filter(
				$all_settings,
				function ( $setting ) use ( $id ) {
					// If the $id somehow includes the leat_ prefix, remove it.

					$setting_id = str_replace( 'leat_', '', $setting['id'] );

					return $setting_id === $id;
				}
			)
		);

		return $setting ? $this->get_setting_with_value( $setting ) : null;
	}

	/**
	 * Get the value of a specific setting by its ID.
	 *
	 * @param  string $id The setting ID.
	 * @return mixed|null
	 */
	public function get_setting_value_by_id( $id ) {
		$setting = $this->get_setting_by_id( $id );

		return $setting ? $setting['value'] : null;
	}

	/**
	 * Get a setting with its current value.
	 *
	 * @param  array $setting The setting array.
	 * @return array
	 */
	private function get_setting_with_value( $setting ) {
		$default = isset( $setting['default'] ) ? $setting['default'] : null;
		$id      = $setting['id'];

		// The full key never leaves the server through a settings payload. The UI
		// gets a masked value and flags, and sends a key back only when it changes.
		if ( 'api_key' === $id ) {
			$api_key = trim( (string) $this->get_api_key() );

			$setting['value']     = self::mask_api_key( $api_key );
			$setting['is_set']    = '' !== $api_key;
			$setting['read_only'] = $this->is_api_key_from_constant();

			return $setting;
		}

		$setting['value'] = get_option( 'leat_' . $id, $default );

		// Saved as a single select before it became checkboxes: show the saved status, or the
		// default that applies when none is, as ticked.
		if ( \Leat\Domain\Services\RewardOrderStatuses::SETTING_ID === $id ) {
			$selected         = \Leat\Domain\Services\RewardOrderStatuses::from_setting( $setting['value'] );
			$setting['value'] = \Leat\Domain\Services\RewardOrderStatuses::to_map( array() !== $selected ? $selected : array( \Leat\Domain\Services\RewardOrderStatuses::DEFAULT_STATUS ) );

			return $setting;
		}

		if ( 'translatable_text' === $setting['type'] && is_string( $setting['value'] ) ) {
			$setting['value'] = json_decode( $setting['value'], true );
		}

		if ( 'checkboxes' === $setting['type'] && is_string( $setting['value'] ) ) {
			$setting['value'] = json_decode( $setting['value'], true );
		}

		if ( self::is_id_list_type( $setting['type'] ) ) {
			$setting['value'] = array_map( 'strval', \Leat\Domain\Services\LoyaltyExclusions::normalize_ids( $setting['value'] ) );
		}

		return $setting;
	}

	/**
	 * Get all languages used in translatable text settings.
	 *
	 * @return array
	 */
	public function get_all_translatable_languages() {
		$languages    = array();
		$all_settings = $this->get_settings_definitions( false );

		// Find all translatable text settings.
		$translatable_settings = array_filter(
			$all_settings,
			function ( $setting ) {
				return isset( $setting['type'] ) && 'translatable_text' === $setting['type'];
			}
		);

		// Get values and extract languages.
		foreach ( $translatable_settings as $setting ) {
			$id    = $setting['id'];
			$value = get_option( 'leat_' . $id, array() );

			// Handle stored JSON strings.
			if ( is_string( $value ) ) {
				$value = json_decode( $value, true );
			}

			if ( is_array( $value ) ) {
				$languages = array_merge( $languages, array_keys( $value ) );
			}
		}

		// Filter out 'default' as it's not a real language code.
		$languages = array_filter(
			$languages,
			function ( $lang ) {
				return 'default' !== $lang;
			}
		);

		return array_values( array_unique( $languages ) );
	}

	/**
	 * Update multiple settings.
	 *
	 * @param  array $settings An array of settings to update.
	 * @return bool
	 */
	public function update_settings( $settings ) {
		// Write the API key first. Connecting a key decides whether this subsite
		// may inherit legacy contact UUIDs, and that decision treats a stored shop
		// as proof of an earlier connection; a shop saved earlier in the same
		// request would make a brand-new subsite look like a reconnect.
		//
		// The option name and encoding come from the setting's definition, looked up
		// by its key, never from the 'id' or 'type' the caller put in the entry.
		$types = array_column( $this->get_settings_definitions( false ), 'type', 'id' );

		$api_key_settings = array();
		$other_settings   = array();
		foreach ( $settings as $key => $setting ) {
			if ( ! is_string( $key ) || ! isset( $types[ $key ] ) || ! is_array( $setting ) || ! array_key_exists( 'value', $setting ) ) {
				continue;
			}

			$setting = array(
				'id'    => $key,
				'type'  => $types[ $key ],
				'value' => $setting['value'],
			);

			if ( 'api_key' === $key ) {
				// A key defined in wp-config.php is never copied into the options
				// table, and a masked or empty value means "leave the stored key".
				if ( $this->is_api_key_from_constant() || self::is_unchanged_api_key_value( $setting['value'] ) ) {
					continue;
				}

				$api_key_settings[ $key ] = $setting;
			} else {
				$other_settings[ $key ] = $setting;
			}
		}

		foreach ( $api_key_settings + $other_settings as $setting ) {
			$value = $setting['value'];

			if ( 'translatable_text' === $setting['type'] && is_array( $value ) ) {
				$value = wp_json_encode( $value );
			}

			// One status is stored as its bare string, which 5.9.0 and earlier still read on a rollback.
			if ( \Leat\Domain\Services\RewardOrderStatuses::SETTING_ID === $setting['id'] ) {
				$value = \Leat\Domain\Services\RewardOrderStatuses::to_stored( $value );
			}

			if ( 'checkboxes' === $setting['type'] && is_array( $value ) ) {
				$value = wp_json_encode( $value );
			}

			// Product and category pickers hold IDs only: unique positive integers, stored as strings.
			if ( self::is_id_list_type( $setting['type'] ) ) {
				$value = array_map( 'strval', \Leat\Domain\Services\LoyaltyExclusions::normalize_ids( $value ) );
			}

			update_option( 'leat_' . $setting['id'], $value );
		}

		// Lists and failures cached with the previous key, which would hide that the new one works.
		delete_transient( 'leat_subscription_types_options' );
		delete_transient( 'leat_giftcard_program_expiry_map' );
		delete_transient( 'leat_giftcard_program_limits_map' );
		delete_transient( 'leat_pts_cooldown' );
		delete_transient( 'leat_customers_tiers_unreachable' );

		do_action( 'leat_settings_updated' );

		return true;
	}

	/**
	 * Whether a setting type holds a list of product or category IDs.
	 *
	 * @param string $type The setting type.
	 * @return bool
	 */
	private static function is_id_list_type( $type ): bool {
		return 'products_select' === $type || 'categories_select' === $type;
	}

	/**
	 * Get the Leat API key.
	 *
	 * A LEAT_API_KEY constant in wp-config.php wins over the stored options.
	 * This is the only place the key is read: every caller that needs the real
	 * key goes through here, so the precedence cannot drift between call sites.
	 *
	 * @return string|null The Leat API key.
	 */
	public function get_api_key() {
		return self::resolve_api_key();
	}

	/**
	 * Resolve the Leat API key: the constant, then leat_api_key, then piggy_api_key.
	 *
	 * Static so call sites without a Settings instance share the same precedence.
	 *
	 * @return string|null The Leat API key, or null when none is set.
	 */
	public static function resolve_api_key() {
		$from_constant = self::api_key_from_constant();

		if ( '' !== $from_constant ) {
			return $from_constant;
		}

		$api_key = get_option( 'leat_api_key', null );

		if ( ! $api_key ) {
			/**
			 * For shops running prior to the rename to Leat.
			 */
			$api_key = get_option( 'piggy_api_key', null );
		}

		return $api_key;
	}

	/**
	 * The API key defined as a constant, or an empty string when there is none.
	 *
	 * @return string
	 */
	public static function api_key_from_constant(): string {
		$name = static::API_KEY_CONSTANT;

		if ( ! defined( $name ) ) {
			return '';
		}

		$value = constant( $name );

		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * Whether the API key comes from the LEAT_API_KEY constant.
	 *
	 * @return bool
	 */
	public function is_api_key_from_constant(): bool {
		return '' !== self::api_key_from_constant();
	}

	/**
	 * Mask an API key for display, keeping at most the last 4 characters.
	 *
	 * The mask has a fixed length so it does not reveal how long the key is, and
	 * a short key is hidden completely.
	 *
	 * @param  string $api_key The API key.
	 * @return string The masked key, or an empty string when there is no key.
	 */
	public static function mask_api_key( $api_key ): string {
		$api_key = (string) $api_key;

		if ( '' === $api_key ) {
			return '';
		}

		$visible = strlen( $api_key ) >= 12 ? substr( $api_key, -4 ) : '';

		return str_repeat( self::API_KEY_MASK_CHAR, 8 ) . $visible;
	}

	/**
	 * Whether a submitted API key value means "keep the stored key".
	 *
	 * That is an empty value, or one that still carries the mask the settings
	 * page was rendered with. A real key never contains the mask character.
	 *
	 * @param  mixed $value The submitted value.
	 * @return bool
	 */
	public static function is_unchanged_api_key_value( $value ): bool {
		if ( ! is_string( $value ) ) {
			return true;
		}

		$value = trim( $value );

		return '' === $value || false !== strpos( $value, self::API_KEY_MASK_CHAR );
	}

	/**
	 * Check if the Leat API key is set.
	 *
	 * @return bool True if the API key is set, false otherwise.
	 */
	public function has_api_key() {
		$api_key = $this->get_api_key();
		return ! empty( $api_key );
	}

	/**
	 * Delete all posts of a given post type (hard delete).
	 *
	 * @param string $post_type The post type to delete.
	 * @return int Number of posts deleted.
	 */
	private function delete_all_posts_of_type( $post_type ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			)
		);

		$deleted_count = 0;

		foreach ( $posts as $post_id ) {
			// Force delete (bypass trash).
			$result = wp_delete_post( $post_id, true );
			if ( $result ) {
				++$deleted_count;
			}
		}

		return $deleted_count;
	}

	/**
	 * Delete all Leat custom post types.
	 *
	 * @return array Array with counts of deleted posts per type.
	 */
	private function delete_all_leat_posts() {
		$post_types = array(
			'leat_earn_rule',
			'leat_spend_rule',
			'leat_promotion_rule',
		);

		$deleted = array();

		foreach ( $post_types as $post_type ) {
			$count                 = $this->delete_all_posts_of_type( $post_type );
			$deleted[ $post_type ] = $count;
		}

		return $deleted;
	}

	/**
	 * Disconnect this site from Leat by removing the saved API key and shop.
	 *
	 * Deletes only the stored connection (the key, the legacy key of installs that
	 * predate the rename, and the shop). Every other setting, reward, earn rule and
	 * promotion stays, and nothing is sent to Leat, so webhooks registered there are
	 * left alone. A key defined in wp-config.php is not stored here and stays too.
	 *
	 * @return bool True once the stored connection is removed.
	 */
	public function disconnect() {
		// delete_option() rather than a direct query keeps the delete_option hook
		// that ContactIdentityStore listens on.
		delete_option( 'leat_api_key' );
		delete_option( 'piggy_api_key' );
		delete_option( 'leat_shop_uuid' );

		// Leat keeps delivering to this site's subscriptions after a disconnect, and the
		// next connection may be another Leat account. A new secret, made and sent to
		// Leat on the next webhook sync, makes deliveries signed with this one fail.
		\Leat\Infrastructure\Services\WebhookManager::forget_secret();

		do_action( 'leat_settings_disconnected' );

		return true;
	}

	/**
	 * The value a reset stores for a setting: its default, in the shape it is saved in.
	 *
	 * The reward order statuses default is stored as the bare string 'completed', as a save with
	 * one status ticked stores it, so a rollback to 5.9.0 or earlier still awards on Completed.
	 *
	 * @param array $setting The setting definition.
	 * @return mixed Null when the setting has no default.
	 */
	private static function default_to_store( array $setting ) {
		$default = isset( $setting['default'] ) ? $setting['default'] : null;

		if ( null !== $default && \Leat\Domain\Services\RewardOrderStatuses::SETTING_ID === ( $setting['id'] ?? '' ) ) {
			return \Leat\Domain\Services\RewardOrderStatuses::to_stored( $default );
		}

		return $default;
	}

	/**
	 * Reset all settings to their defaults.
	 *
	 * @return bool True on success.
	 */
	public function reset_all_settings() {
		$all_settings = $this->get_settings_definitions( false );

		foreach ( $all_settings as $setting ) {
			$default = self::default_to_store( $setting );

			if ( null !== $default ) {
				update_option( 'leat_' . $setting['id'], $default );
			} else {
				delete_option( 'leat_' . $setting['id'] );
			}
		}

		// Delete all custom post types.
		$deleted_posts = $this->delete_all_leat_posts();

		do_action( 'leat_settings_reset_all', $deleted_posts );

		return true;
	}

	/**
	 * Reset all settings except API key and shop UUID.
	 *
	 * @return bool True on success.
	 */
	public function reset_settings_except_key() {
		$all_settings = $this->get_settings_definitions( false );

		// Settings to preserve.
		$preserve = array( 'api_key', 'shop_uuid' );

		foreach ( $all_settings as $setting ) {
			// Skip preserved settings.
			if ( in_array( $setting['id'], $preserve, true ) ) {
				continue;
			}

			$default = self::default_to_store( $setting );

			if ( null !== $default ) {
				update_option( 'leat_' . $setting['id'], $default );
			} else {
				delete_option( 'leat_' . $setting['id'] );
			}
		}

		// Delete all custom post types.
		$deleted_posts = $this->delete_all_leat_posts();

		do_action( 'leat_settings_reset_except_key', $deleted_posts );

		return true;
	}
}
