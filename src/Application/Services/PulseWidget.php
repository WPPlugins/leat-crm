<?php
/**
 * Pulse: the opt-in floating loyalty widget.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Settings;
use Leat\Utils\RuleSchedule;
use Leat\Utils\TranslatedText;

/**
 * Mounts the Pulse widget once per storefront page.
 *
 * The widget is a thin view over the loyalty blocks' data layer: everything it shows
 * comes from the `leat/enrollment` and `leat/cart` stores and the existing `leat/v1`
 * routes. This class only decides whether the widget appears, enqueues its script and
 * prints one mount point in `wp_footer` with the merchant's position and brand colour.
 *
 * It appears on the storefront only: never in the admin, never on checkout (including the
 * order-received and order-pay endpoints, where the points and reward blocks already
 * live), and never while the store is not connected to Leat or the plugin is switched off.
 */
class PulseWidget {

	/**
	 * Setting that turns the widget on. Off by default.
	 */
	public const SETTING_ENABLED = 'pulse_enabled';

	/**
	 * Setting for the widget's corner.
	 */
	public const SETTING_POSITION = 'pulse_position';

	/**
	 * Setting for the widget's brand colour. Empty uses the theme accent.
	 */
	public const SETTING_BRAND_COLOR = 'pulse_brand_color';

	/**
	 * Script and style handle registered by `@wordpress/build` for `packages/pulse`.
	 */
	public const HANDLE = 'leat-pulse';

	/**
	 * Script and style handle of the loyalty blocks' runtime (stores, auth modal, styles).
	 */
	public const FRONTEND_HANDLE = 'leat-frontend-init';

	/**
	 * Id of the element the widget renders into.
	 */
	public const MOUNT_ID = 'leat-pulse-root';

	/**
	 * Allowed positions; the first is the default.
	 */
	public const POSITIONS = array( 'bottom-right', 'bottom-left' );

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Connection status.
	 *
	 * @var ConnectionStatus
	 */
	private $connection_status;

	/**
	 * Earn rule repository (local posts; no Leat call).
	 *
	 * @var WPEarnRuleRepositoryInterface
	 */
	private $earn_rules;

	/**
	 * Memoized visibility for the current request.
	 *
	 * @var bool|null
	 */
	private $visible = null;

	/**
	 * Constructor.
	 *
	 * @param Settings                      $settings          Settings instance.
	 * @param ConnectionStatus              $connection_status Connection status.
	 * @param WPEarnRuleRepositoryInterface $earn_rules        Earn rule repository.
	 */
	public function __construct( Settings $settings, ConnectionStatus $connection_status, WPEarnRuleRepositoryInterface $earn_rules ) {
		$this->settings          = $settings;
		$this->connection_status = $connection_status;
		$this->earn_rules        = $earn_rules;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
		add_action( 'wp_footer', array( $this, 'render_mount' ), 5 );
	}

	/**
	 * Whether the widget may appear, given the facts about the current request.
	 *
	 * Kept free of WordPress calls so the rule can be tested on its own.
	 *
	 * @param array<string,bool> $context Keys: enabled, plugin_enabled, connected, is_admin,
	 *                                    is_checkout, is_storefront.
	 * @return bool
	 */
	public static function is_visible( array $context ): bool {
		$defaults = array(
			'enabled'        => false,
			'plugin_enabled' => false,
			'connected'      => false,
			'is_admin'       => true,
			'is_checkout'    => true,
			'is_storefront'  => false,
		);
		$context  = array_merge( $defaults, $context );

		return $context['enabled']
			&& $context['plugin_enabled']
			&& $context['connected']
			&& ! $context['is_admin']
			&& ! $context['is_checkout']
			&& $context['is_storefront'];
	}

	/**
	 * Normalise the position setting to one of {@see self::POSITIONS}.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	public static function sanitize_position( $value ): string {
		return is_string( $value ) && in_array( $value, self::POSITIONS, true ) ? $value : self::POSITIONS[0];
	}

	/**
	 * Normalise the brand colour setting to a #rgb / #rrggbb hex colour, or '' for the
	 * theme accent.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	public static function sanitize_brand_color( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );
		if ( '' !== $value && '#' !== $value[0] ) {
			$value = '#' . $value;
		}

		return 1 === preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $value ) ? strtolower( $value ) : '';
	}

	/**
	 * The page type the widget tailors its message to.
	 *
	 * @param bool $is_cart    Whether this is the cart page.
	 * @param bool $is_product Whether this is a single product page.
	 * @return string 'cart', 'product' or 'other'.
	 */
	public static function resolve_page_type( bool $is_cart, bool $is_product ): string {
		if ( $is_cart ) {
			return 'cart';
		}

		return $is_product ? 'product' : 'other';
	}

	/**
	 * Credits the store's sign-up (CREATE_ACCOUNT) earn rule awards, or null without one.
	 *
	 * The guest toast needs only this number, so it is sent with the config instead of
	 * the widget reading every earn rule on each page view.
	 *
	 * @param array<int,array<string,mixed>> $rules Published earn rules inside their window.
	 * @return int|null
	 */
	public static function signup_credits( array $rules ): ?int {
		foreach ( $rules as $rule ) {
			if ( 'CREATE_ACCOUNT' !== ( $rule['type']['value'] ?? '' ) ) {
				continue;
			}

			$credits = (int) ( $rule['credits']['value'] ?? 0 );
			return $credits > 0 ? $credits : null;
		}

		return null;
	}

	/**
	 * Whether the widget appears on the current request.
	 *
	 * @return bool
	 */
	public function should_render(): bool {
		if ( null === $this->visible ) {
			$this->visible = self::is_visible( $this->get_request_context() );
		}

		return $this->visible;
	}

	/**
	 * Enqueue the widget's script and styles, and the data it needs before the stores load.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->should_render() ) {
			return;
		}

		// The widget composes the blocks' components, so it needs their styles and the
		// runtime (stores + auth modal) that `leat-pulse` already depends on.
		wp_enqueue_style( self::FRONTEND_HANDLE );
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		wp_add_inline_script(
			self::HANDLE,
			sprintf( 'window.leatPulseConfig = %s;', wp_json_encode( $this->get_config() ) ),
			'before'
		);

		// The enrollment store reads the credits name from the server data a block prints.
		// On a page without loyalty blocks there is none, so supply the name only; a block's
		// own (fuller) data, printed later, replaces it.
		wp_add_inline_script(
			self::FRONTEND_HANDLE,
			sprintf(
				'window.leatEnrollmentData = window.leatEnrollmentData || %s;',
				wp_json_encode( array( 'creditsCurrency' => $this->get_credits_currency() ) )
			),
			'before'
		);
	}

	/**
	 * Print the mount point.
	 *
	 * @return void
	 */
	public function render_mount(): void {
		if ( ! $this->should_render() ) {
			return;
		}

		$config = $this->get_config();
		$style  = '' !== $config['brandColor'] ? sprintf( '--pulse-brand:%s;', $config['brandColor'] ) : '';

		printf(
			'<div id="%1$s" class="leat-pulse-root leat-pulse-root--%2$s"%3$s></div>',
			esc_attr( self::MOUNT_ID ),
			esc_attr( $config['position'] ),
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : ''
		);
	}

	/**
	 * Configuration passed to the widget script.
	 *
	 * The referral copy is the merchant's existing "Referrals" dashboard text.
	 *
	 * @return array{position: string, brandColor: string, pageType: string, productId: int, referralText: string, shareText: string, signupCredits: int|null}
	 */
	public function get_config(): array {
		$is_cart    = function_exists( 'is_cart' ) && is_cart();
		$is_product = function_exists( 'is_product' ) && is_product();
		$page_type  = self::resolve_page_type( $is_cart, $is_product );

		return array(
			'position'      => self::sanitize_position( $this->settings->get_setting_value_by_id( self::SETTING_POSITION ) ),
			'brandColor'    => self::sanitize_brand_color( $this->settings->get_setting_value_by_id( self::SETTING_BRAND_COLOR ) ),
			'pageType'      => $page_type,
			'productId'     => 'product' === $page_type ? (int) get_queried_object_id() : 0,
			'referralText'  => (string) TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'dashboard_referrals_description' ) ),
			'shareText'     => (string) TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'dashboard_referrals_share_text' ) ),
			'signupCredits' => self::signup_credits( RuleSchedule::filter_active( $this->earn_rules->get_rules( array( 'publish' ) ) ) ),
		);
	}

	/**
	 * Facts about the current request, for {@see self::is_visible()}.
	 *
	 * @return array<string,bool>
	 */
	private function get_request_context(): array {
		$is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;

		return array(
			'enabled'        => 'on' === $this->settings->get_setting_value_by_id( self::SETTING_ENABLED ),
			'plugin_enabled' => 'off' !== $this->settings->get_setting_value_by_id( 'plugin_enable' ),
			'connected'      => $this->connection_status->is_connected(),
			'is_admin'       => is_admin(),
			// is_checkout() also covers the order-received and order-pay endpoints.
			'is_checkout'    => function_exists( 'is_checkout' ) && is_checkout(),
			'is_storefront'  => ! $is_rest && ! wp_doing_ajax() && ! is_feed() && ! is_embed(),
		);
	}

	/**
	 * The merchant's name for credits, as the loyalty blocks resolve it.
	 *
	 * @return string
	 */
	private function get_credits_currency(): string {
		$credits_currency = TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'credits_name' ) );

		return $credits_currency ? $credits_currency : __( 'Credits', 'leat-crm' );
	}
}
