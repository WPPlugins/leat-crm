<?php
/**
 * Settings endpoint for the Leat plugin.
 *
 * @package Leat
 */

namespace Leat\Rest;

use Leat\Domain\Services\RewardOrderStatuses;
use Leat\Application\Services\Syncing\PromotionsSync;
use Leat\Application\Services\Syncing\RewardsSync;
use Leat\Infrastructure\Constants\SettingsDefinitions;
use Leat\Infrastructure\Services\WebhookManager;
use Leat\Logger;
use Leat\Settings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Provides GET and POST endpoints for Leat plugin settings.
 *
 * Route: /wp-json/leat/v1/settings
 *
 * @since 0.1.0
 */
class SettingsEndpoint {

	/**
	 * Settings definitions instance.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Rewards sync service.
	 *
	 * @var RewardsSync
	 */
	private RewardsSync $rewards_sync;

	/**
	 * Promotions sync service.
	 *
	 * @var PromotionsSync
	 */
	private PromotionsSync $promotions_sync;

	/**
	 * Webhook manager instance.
	 *
	 * @var WebhookManager
	 */
	private WebhookManager $webhook_manager;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param Settings       $settings Settings definitions instance.
	 * @param RewardsSync    $rewards_sync Rewards sync service.
	 * @param PromotionsSync $promotions_sync Promotions sync service.
	 * @param WebhookManager $webhook_manager Webhook manager instance.
	 * @param Logger         $logger Logger instance.
	 */
	public function __construct( Settings $settings, RewardsSync $rewards_sync, PromotionsSync $promotions_sync, WebhookManager $webhook_manager, Logger $logger ) {
		$this->settings        = $settings;
		$this->rewards_sync    = $rewards_sync;
		$this->promotions_sync = $promotions_sync;
		$this->webhook_manager = $webhook_manager;
		$this->logger          = $logger;
	}

	/**
	 * Bootstraps the REST route registration.
	 *
	 * @since 0.1.0
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes(): void {
		// Read settings.
		register_rest_route(
			'leat/v1',
			'/settings',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_settings' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'id' => array(
						'description' => __( 'Setting ID', 'leat-crm' ),
						'type'        => 'string',
					),
				),
			)
		);

		// Update settings.
		register_rest_route(
			'leat/v1',
			'/settings',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'update_settings' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'settings' => array(
						'description' => __( 'Settings', 'leat-crm' ),
						'type'        => 'object',
					),
				),
			)
		);

		// Remove the saved API key and shop.
		register_rest_route(
			'leat/v1',
			'/settings/disconnect',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'disconnect' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	/**
	 * Settings hold the Leat API key and shop, so they need the same capability as
	 * the Leat settings page (manage_options), not the shared manage_woocommerce tier.
	 *
	 * @since 0.1.0
	 */
	public function check_permissions(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Returns the current plugin settings.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @since 0.1.0
	 */
	public function get_settings( WP_REST_Request $request ) {
		$id = $request->get_param( 'id' );

		if ( $id ) {
			$setting = $this->settings->get_setting_by_id( $id );

			if ( ! $setting ) {
				return rest_ensure_response( null );
			}

			return rest_ensure_response( $setting );
		}

		return new WP_REST_Response( $this->get_settings_by_id() );
	}

	/**
	 * Returns every setting keyed by its ID.
	 *
	 * @return array<string,array>
	 */
	private function get_settings_by_id(): array {
		// The API key arrives masked from Settings, whoever asks.
		$all_settings = $this->settings->get_all_settings();

		// Returns settings as an object rather than an array.
		// This makes it easier to work with in the front-end.
		$settings_obj = array();
		foreach ( $all_settings as $item ) {
			$settings_obj[ $item['id'] ] = $item;
		}

		return $settings_obj;
	}

	/**
	 * Validates incoming settings before saving.
	 *
	 * Returns an array of field-keyed error messages, or an empty array when valid.
	 *
	 * @param array $settings Filtered settings array from the request.
	 * @return array<string,string> Field-keyed error messages.
	 */
	private function validate_settings( array $settings ): array {
		$errors = array();

		// Determine whether plugin_enable is being turned on (use incoming value,
		// fall back to stored value if not present in this request).
		$plugin_enable = isset( $settings['plugin_enable']['value'] )
			? $settings['plugin_enable']['value']
			: get_option( 'leat_plugin_enable', 'on' );

		// Only enforce connection-completeness when this request actually changes
		// a connection field (plugin_enable / api_key / shop_uuid). The settings
		// UI saves one tab at a time, so an unrelated save (e.g. gift card or
		// general settings) omits these fields entirely; validating them anyway
		// would 422 with errors keyed to fields that aren't on the visible tab,
		// silently blocking the save while the connection is still incomplete
		// (e.g. mid-onboarding, where plugin_enable defaults to 'on'). Turning
		// the plugin on, or editing the key/shop, still runs the full check.
		$touches_connection = isset( $settings['plugin_enable'] )
			|| isset( $settings['api_key'] )
			|| isset( $settings['shop_uuid'] );

		if ( 'on' === $plugin_enable && $touches_connection ) {
			// Compute the effective value for each connection field: the incoming
			// value when this request changes it, the stored value otherwise. This
			// closes a gap where an unrelated settings save (one that touches neither
			// api_key nor shop_uuid) could leave the plugin "on" without a complete
			// connection, because the old checks only fired when the field itself was
			// present in the request.
			$stored_api_key = trim( (string) $this->settings->get_api_key() );
			$api_key        = isset( $settings['api_key']['value'] )
				? trim( (string) $settings['api_key']['value'] )
				: $stored_api_key;

			// The shop_uuid select is populated from /leat/v1/shops, which needs a valid
			// API key — requiring shop_uuid while the user is fixing/adding a key would
			// trap them, so shop_uuid is only required once the API key isn't changing.
			$api_key_changed = isset( $settings['api_key'] ) && $api_key !== $stored_api_key;

			if ( '' === $api_key ) {
				$errors['api_key'] = __( 'API key is required when the plugin is enabled.', 'leat-crm' );
			}

			if ( ! $api_key_changed ) {
				$stored_shop_uuid = trim( (string) get_option( 'leat_shop_uuid', '' ) );
				$shop_uuid        = isset( $settings['shop_uuid']['value'] )
					? trim( (string) $settings['shop_uuid']['value'] )
					: $stored_shop_uuid;

				if ( '' === $shop_uuid ) {
					$errors['shop_uuid'] = __( 'Shop ID is required when the plugin is enabled.', 'leat-crm' );
				}
			}
		}

		// Validate order status fields.
		$order_status_fields = array( 'giftcard_order_status' );
		$valid_statuses      = self::valid_order_statuses();

		foreach ( $order_status_fields as $field_id ) {
			if ( ! isset( $settings[ $field_id ] ) ) {
				continue;
			}
			$value = isset( $settings[ $field_id ]['value'] ) ? (string) $settings[ $field_id ]['value'] : '';
			if ( ! empty( $valid_statuses ) && ! in_array( $value, $valid_statuses, true ) ) {
				/* translators: %s: field label */
				$errors[ $field_id ] = sprintf( __( 'Invalid order status: %s', 'leat-crm' ), esc_html( $value ) );
			}
		}

		if ( isset( $settings[ RewardOrderStatuses::SETTING_ID ] ) ) {
			$reward_error = $this->reward_statuses_error( $settings, $valid_statuses );
			if ( null !== $reward_error ) {
				$errors[ RewardOrderStatuses::SETTING_ID ] = $reward_error;
			}
		} elseif ( isset( $settings['withdraw_order_statuses'] ) ) {
			// Only the withdraw statuses saved: check them against the stored reward statuses
			// (Settings reads nothing stored as the default, Completed).
			$overlap = self::overlap_error(
				RewardOrderStatuses::from_setting( $this->settings->get_setting_value_by_id( RewardOrderStatuses::SETTING_ID ) ),
				RewardOrderStatuses::from_setting( $settings['withdraw_order_statuses']['value'] ?? null )
			);
			if ( null !== $overlap ) {
				$errors['withdraw_order_statuses'] = $overlap;
			}
		}

		// Validate translatable_text fields.
		foreach ( $settings as $field_id => $setting ) {
			if ( ! isset( $setting['type'] ) || 'translatable_text' !== $setting['type'] ) {
				continue;
			}
			$value = isset( $setting['value'] ) ? $setting['value'] : null;
			if ( ! is_array( $value ) ) {
				$errors[ $field_id ] = __( 'Translatable text must be an object with at least a "default" key.', 'leat-crm' );
				continue;
			}
			if ( ! isset( $value['default'] ) ) {
				$errors[ $field_id ] = __( 'Translatable text must include a "default" language value.', 'leat-crm' );
				continue;
			}
			foreach ( $value as $lang => $text ) {
				if ( '' === trim( (string) $text ) ) {
					/* translators: %s: language code */
					$errors[ $field_id ] = sprintf( __( 'Translatable text value for "%s" must not be empty.', 'leat-crm' ), esc_html( $lang ) );
					break;
				}
			}
		}

		return $errors;
	}

	/**
	 * WooCommerce's order statuses without "wc-", or empty when WooCommerce isn't loaded.
	 *
	 * @return string[]
	 */
	private static function valid_order_statuses(): array {
		return function_exists( 'wc_get_order_statuses' )
			? array_map(
				static function ( $key ) {
					return str_replace( 'wc-', '', (string) $key );
				},
				array_keys( wc_get_order_statuses() )
			)
			: array();
	}

	/**
	 * The selected reward statuses that WooCommerce knows.
	 *
	 * A status removed since it was saved (a custom status whose plugin is gone) has no
	 * checkbox left to untick, so it is dropped rather than refused.
	 *
	 * @param mixed    $value          Submitted value.
	 * @param string[] $valid_statuses WooCommerce's statuses without "wc-", or empty when unknown.
	 * @return string[]
	 */
	private static function known_reward_statuses( $value, array $valid_statuses ): array {
		$selected = RewardOrderStatuses::from_setting( $value );

		return array() === $valid_statuses ? $selected : array_values( array_intersect( $selected, $valid_statuses ) );
	}

	/**
	 * Why the submitted reward statuses can't be saved, or null.
	 *
	 * @param array    $settings       Submitted settings.
	 * @param string[] $valid_statuses WooCommerce's statuses without "wc-", or empty when unknown.
	 * @return string|null
	 */
	private function reward_statuses_error( array $settings, array $valid_statuses ): ?string {
		$selected = self::known_reward_statuses( $settings[ RewardOrderStatuses::SETTING_ID ]['value'] ?? null, $valid_statuses );
		if ( array() === $selected ) {
			return __( 'Select at least one order status that awards points.', 'leat-crm' );
		}

		$withdraw = RewardOrderStatuses::from_setting(
			isset( $settings['withdraw_order_statuses'] )
				? ( $settings['withdraw_order_statuses']['value'] ?? null )
				: ( $this->settings->get_setting_value_by_id( 'withdraw_order_statuses' ) ?? array( 'refunded' => 'on' ) )
		);

		return self::overlap_error( $selected, $withdraw );
	}

	/**
	 * Why statuses selected both to award and to take back credits can't be saved, or null.
	 *
	 * Plain text: the admin shows it with x-text.
	 *
	 * @param string[] $reward   Reward statuses.
	 * @param string[] $withdraw Withdraw statuses.
	 * @return string|null
	 */
	private static function overlap_error( array $reward, array $withdraw ): ?string {
		$both = array_values( array_intersect( $reward, $withdraw ) );
		if ( array() === $both ) {
			return null;
		}

		/* translators: %s: comma-separated order status names. */
		return sprintf( __( 'An order status can\'t both award points and take them back: %s. Untick it under "Reward order statuses" or "Take points back on these order statuses".', 'leat-crm' ), RewardOrderStatuses::names( $both ) );
	}

	/**
	 * Updates plugin settings.
	 *
	 * @since 0.1.0
	 * @param WP_REST_Request $request The request object.
	 */
	public function update_settings( WP_REST_Request $request ) {
		$settings = $request->get_param( 'settings' );

		if ( ! $settings ) {
			return rest_ensure_response( null );
		}

		$old_shop_uuid = $this->settings->get_setting_by_id( 'shop_uuid' );

		$old_api_key_value   = trim( (string) $this->settings->get_api_key() );
		$old_shop_uuid_value = is_array( $old_shop_uuid ) ? ( $old_shop_uuid['value'] ?? '' ) : $old_shop_uuid;

		$allowed_keys      = SettingsDefinitions::get_setting_ids();
		$filtered_settings = array_intersect_key( $settings, array_flip( $allowed_keys ) );

		// The settings page only ever holds a masked key, so an empty or masked value
		// means the admin did not touch the field: leave the stored key alone.
		if ( isset( $filtered_settings['api_key'] ) ) {
			$submitted_api_key = is_array( $filtered_settings['api_key'] ) ? ( $filtered_settings['api_key']['value'] ?? '' ) : $filtered_settings['api_key'];

			if ( Settings::is_unchanged_api_key_value( $submitted_api_key ) ) {
				unset( $filtered_settings['api_key'] );
			} elseif ( $this->settings->is_api_key_from_constant() ) {
				return new WP_REST_Response(
					array(
						'code'         => 'api_key_defined_in_config',
						'message'      => __( 'The API key is defined in wp-config.php and cannot be changed here.', 'leat-crm' ),
						'field_errors' => array(
							'api_key' => __( 'This API key is defined in wp-config.php (LEAT_API_KEY). Change it there.', 'leat-crm' ),
						),
					),
					422
				);
			} else {
				$filtered_settings['api_key'] = array(
					'id'    => 'api_key',
					'type'  => 'text',
					'value' => trim( $submitted_api_key ),
				);
			}
		}

		$new_api_key_value   = isset( $filtered_settings['api_key'] ) ? $filtered_settings['api_key']['value'] : $old_api_key_value;
		$new_shop_uuid_value = isset( $settings['shop_uuid'] ) ? ( is_array( $settings['shop_uuid'] ) ? ( $settings['shop_uuid']['value'] ?? '' ) : $settings['shop_uuid'] ) : $old_shop_uuid_value;

		$field_errors = $this->validate_settings( $filtered_settings );
		if ( ! empty( $field_errors ) ) {
			return new WP_REST_Response(
				array(
					'code'         => 'validation_error',
					'message'      => __( 'Please correct the errors below.', 'leat-crm' ),
					'field_errors' => $field_errors,
				),
				422
			);
		}

		// Only the statuses WooCommerce knows, whatever shape was posted. Settings stores one as its
		// bare string, which 5.9.0 still reads on a rollback, and more as the checkboxes map.
		if ( isset( $filtered_settings[ RewardOrderStatuses::SETTING_ID ] ) && is_array( $filtered_settings[ RewardOrderStatuses::SETTING_ID ] ) ) {
			$filtered_settings[ RewardOrderStatuses::SETTING_ID ]['value'] = RewardOrderStatuses::to_map( self::known_reward_statuses( $filtered_settings[ RewardOrderStatuses::SETTING_ID ]['value'] ?? null, self::valid_order_statuses() ) );
		}

		// New-connection detection lives on the `leat_api_key` option hooks in
		// ContactIdentityStore, so every write route is covered, not just this one.
		$result = $this->settings->update_settings( $filtered_settings );

		/**
		 * If the API key or shop UUID changes, sync the rewards and promotions
		 * and sync the webhooks but only if both are set.
		 */
		$api_key_changed   = isset( $new_api_key_value ) && $new_api_key_value !== $old_api_key_value && ! empty( $new_shop_uuid_value );
		$shop_uuid_changed = isset( $new_shop_uuid_value ) && $new_shop_uuid_value !== $old_shop_uuid_value && ! empty( $new_api_key_value );

		if ( $api_key_changed || $shop_uuid_changed ) {
			$this->sync_after_connection_change( ! $shop_uuid_changed );
		}

		return new WP_REST_Response( $result );
	}

	/**
	 * Removes the saved API key and shop, leaving every other setting in place.
	 *
	 * Only the stored connection is cleared and Leat is not contacted, so webhooks
	 * registered there stay. A key from wp-config.php can only be removed there.
	 *
	 * @since 5.7.0
	 */
	public function disconnect() {
		if ( $this->settings->is_api_key_from_constant() ) {
			return new WP_REST_Response(
				array(
					'code'    => 'api_key_defined_in_config',
					'message' => __( 'The API key is defined in wp-config.php. Remove the LEAT_API_KEY constant there to disconnect this site.', 'leat-crm' ),
				),
				422
			);
		}

		$this->settings->disconnect();

		return new WP_REST_Response( $this->get_settings_by_id() );
	}

	/**
	 * Reconcile rewards, promotions, and webhooks after a connection change.
	 *
	 * A fetch failure (e.g. the Leat API being briefly unreachable) is logged
	 * and swallowed so it cannot fatal the settings save or skip webhook sync;
	 * the settings were already persisted and the manual import remains for recovery.
	 *
	 * @param bool $same_shop Whether the shop stayed the same (a new key for the same account).
	 * @return void
	 */
	private function sync_after_connection_change( bool $same_shop ): void {
		// The new key or shop may belong to another Leat account, whose subscriptions
		// must not share a secret with the old one's. The webhook sync makes a new
		// secret and sends it to every subscription it keeps or creates. With the same
		// shop the old secret is accepted for a few minutes, for deliveries Leat signs
		// before it has the new one.
		WebhookManager::forget_secret( $same_shop );

		try {
			$this->rewards_sync->start_sync();
		} catch ( \Throwable $throwable ) {
			$this->logger->error( 'Failed to sync rewards after connection change: ' . $throwable->getMessage() );
		}

		try {
			$this->promotions_sync->start_sync();
		} catch ( \Throwable $throwable ) {
			$this->logger->error( 'Failed to sync promotions after connection change: ' . $throwable->getMessage() );
		}

		// In a request of its own: this request's API client still has the old key, so a
		// sync from here would send the new secret to the old account.
		$this->webhook_manager->schedule_sync();
	}
}
