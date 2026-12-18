<?php
/**
 * Settings definitions for the Leat plugin.
 *
 * @package Leat
 */

namespace Leat\Infrastructure\Constants;

use Leat\Application\Services\ScheduledGiftcardCalculator;

/**
 * Contains all settings definitions with metadata.
 *
 * @since 0.1.0
 */
class SettingsDefinitions {

	/**
	 * Definitions built during this request, by site and locale.
	 *
	 * @var array<string, array>
	 */
	private static $built = array();

	/**
	 * Get all settings definitions with metadata.
	 *
	 * Every setting lookup reads these, on the storefront too, so they are built at
	 * most once per request for each site and locale: building them translates every
	 * label. Before `init` they are built every time, because translations are not
	 * loaded yet. Roles and custom order statuses may still be registered during
	 * `init`, so what is built then is replaced by one build after `wp_loaded`: at
	 * most two builds a request. The `leat_settings_definitions` filter still runs on
	 * every call.
	 *
	 * The choices of the gift card product, page and subscription type selects come
	 * from the database or from Leat, and only the settings screen and the settings
	 * REST response show them. Without $with_options those three settings have no
	 * choices, which is all a lookup of a value, default or type needs.
	 *
	 * @since 0.1.0
	 * @param bool $with_options Whether to include the choices that need a query.
	 * @return array Array of setting definitions.
	 */
	public static function get_definitions( bool $with_options = true ): array {
		$key = self::build_key();

		if ( null === $key ) {
			$settings = self::build_definitions( $with_options );
		} else {
			$key .= $with_options ? ':options' : '';
			if ( ! isset( self::$built[ $key ] ) ) {
				self::$built[ $key ] = self::build_definitions( $with_options );
			}
			$settings = self::$built[ $key ];
		}

		/**
		 * Filter the settings definitions.
		 *
		 * @param array $settings Array of setting definitions.
		 */
		return apply_filters( 'leat_settings_definitions', $settings );
	}

	/**
	 * Forget the definitions built during this request.
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$built = array();
	}

	/**
	 * The site, locale and load stage the definitions are built for, or null before `init`.
	 *
	 * @return string|null
	 */
	private static function build_key(): ?string {
		if ( ! function_exists( 'did_action' ) || ! did_action( 'init' ) ) {
			return null;
		}

		$blog_id = function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 1;
		$locale  = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$stage   = did_action( 'wp_loaded' ) ? 'loaded' : 'init';

		return $blog_id . ':' . $locale . ':' . $stage;
	}

	/**
	 * Build all settings definitions with metadata.
	 *
	 * @param bool $with_options Whether to include the choices that need a query.
	 * @return array Array of setting definitions.
	 */
	private static function build_definitions( bool $with_options ): array {
		$settings = array();

		$settings[] = array(
			'title'   => __( 'Quick actions', 'leat-crm' ),
			'id'      => 'plugin_enable',
			'tab'     => 'connection',
			'default' => 'on',
			'type'    => 'switch',
			'label'   => __( 'Leat is active on your store', 'leat-crm' ),
			'tooltip' => __( 'If you disable this, the plugin will stop working on the front-end of your website. This is useful if you temporarily want to disable plugin functionality without deactivating the entire plugin.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'plugin_reset',
			'tab'     => 'connection',
			'default' => 'off',
			'type'    => 'switch',
			'label'   => __( 'Delete plugin settings on uninstall', 'leat-crm' ),
			'tooltip' => __( 'When you delete the plugin on the Plugins page, its settings are deleted too, including the API key. Deactivating the plugin keeps them. Orders, customers, products and your Leat data are never deleted.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'create_customers_from_contacts',
			'tab'         => 'connection',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Create WooCommerce customers from Leat contacts', 'leat-crm' ),
			'description' => __( 'Contacts created in Leat are added to your store as WooCommerce customers. If a customer with the same email address already exists, their name is updated; otherwise a new customer is created. Accounts with any role other than customer or subscriber, such as administrators and shop managers, are never linked or changed. Contacts your store creates in Leat itself, for guest orders or gift card recipients, do not become customers. No account or password emails are sent.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'api_key',
			'tab'         => 'connection',
			'default'     => '',
			'type'        => 'text',
			'label'       => __( 'API Key', 'leat-crm' ),
			'tooltip'     => __( 'Enter your API key here.', 'leat-crm' ),
			'description' => sprintf(
			/* translators: %1$s: opening link tag, %2$s: closing link tag */
				__( 'You can generate an API key in your %1$sLeat Business Dashboard%2$s.', 'leat-crm' ),
				'<a href="' . esc_url( 'https://business.leat.com/apps/integrations/personal-access-tokens' ) . '" target="_blank" rel="noopener noreferrer">',
				'</a>'
			),
		);
		$settings[] = array(
			'id'      => 'shop_uuid',
			'tab'     => 'connection',
			'default' => '',
			'type'    => 'text',
			'label'   => __( 'Shop ID', 'leat-crm' ),
			'tooltip' => __( 'Select the shop you want to connect to.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'credits_name',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Credits', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Points name', 'leat-crm' ),
			'description' => __( 'The word shoppers see for points in your store, such as Points or Stars. The Leat dashboard calls them credits.', 'leat-crm' ),
		);

		$settings[] = array(
			'id'          => 'credits_spend_rule_progress',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'You have {{ credits }} {{ credits_currency }} out of {{ credits_required }}', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Credits balance', 'leat-crm' ),
			/* translators: %s: a list of placeholders */
			'description' => sprintf( __( 'The format of the credits balance message that will be displayed to the user. The following placeholders can be used: %s', 'leat-crm' ), '{{ credits }}, {{ credits_currency }} and {{ credits_required }}' ),
		);
		$settings[] = array(
			'id'          => 'enable_order_processing',
			'tab'         => 'loyalty',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Send orders to Leat', 'leat-crm' ),
			'description' => __( 'Send your orders to Leat so customers earn points on them. While this is off, orders are not sent to Leat and earn no points.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'order_points_display',
			'tab'         => 'loyalty',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Show points on orders', 'leat-crm' ),
			'description' => __( 'Show customers the points an order earns on the order confirmation page and on My Account > View order.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'order_referral_prompt',
			'tab'         => 'loyalty',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Show the referral link after purchase', 'leat-crm' ),
			'description' => __( 'Invite customers who have a referral link to share it on the order confirmation page, using your referral texts. It stays hidden for guests, and for customers without a referral link.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'include_guests',
			'tab'         => 'loyalty',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Include guest orders', 'leat-crm' ),
			'description' => __( 'Add orders to Leat for customers without an account (guests).', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'auto_enroll_on_registration',
			'tab'         => 'loyalty',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Auto-enroll on registration', 'leat-crm' ),
			'description' => __( 'Automatically enroll customers in the loyalty program when they create an account. When disabled, customers must explicitly click "Join Program" to opt-in.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'allow_signup_from_modal',
			'tab'         => 'loyalty',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Allow sign-up from the Leat modal', 'leat-crm' ),
			'description' => __( 'Let visitors create a WordPress account from the Leat sign-in modal. When disabled, only people who already have an account can sign in there. This does not change WooCommerce\'s own registration settings.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'enable_birthdate',
			'tab'         => 'loyalty',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Ask customers for their birthday', 'leat-crm' ),
			'description' => __( 'Show an optional birthday field during registration, loyalty enrollment, and in My Account. Birthday earn rules remain available when this is disabled.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'reward_order_statuses',
			'tab'         => 'loyalty',
			'type'        => 'checkboxes',
			'label'       => __( 'Reward order statuses', 'leat-crm' ),
			'description' => __( 'Select which order statuses award points to customers. Points are awarded once per order, when it first reaches any of the selected statuses. For example, select "Processing" for pickup or delivery orders that never reach "Completed", and keep "Completed" selected too: virtual or download-only orders, and some orders created in the admin, go straight to "Completed". A status can\'t also be selected under "Take points back on these order statuses".', 'leat-crm' ),
			'default'     => array( 'completed' => 'on' ),
			'options'     => self::get_woocommerce_order_statuses_options(),
		);
		$settings[] = array(
			'id'          => 'withdraw_order_statuses',
			'tab'         => 'loyalty',
			'type'        => 'checkboxes',
			'label'       => __( 'Take points back on these order statuses', 'leat-crm' ),
			'description' => __( 'Select which order statuses take back the points an order earned. This happens only once, when the order first reaches any of the selected statuses. For example, if both "Refunded" and "Cancelled" are selected, the points are taken back when the order is either refunded or cancelled, whichever happens first. Note that partial refunds are only supported for refunded orders.', 'leat-crm' ),
			'default'     => array( 'refunded' => 'on' ),
			'options'     => self::get_woocommerce_order_statuses_options(),
		);
		$settings[] = array(
			'id'          => 'refund_reward_points_on_partial_returns',
			'tab'         => 'loyalty',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Refund reward points on partial returns', 'leat-crm' ),
			'description' => __( 'When part of an order that used a reward is returned, the customer gets back a proportional share of the points spent on that reward. Full refunds always return all points. Only applies to orders placed after this setting is enabled.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'adjust_points_on_order_change',
			'tab'         => 'loyalty',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Automatically adjust points when an order changes', 'leat-crm' ),
			'description' => __( 'When you edit an order in WooCommerce and lower the quantity of a product or remove it, the points earned for it are taken back. Points are never added automatically: when an edit raises the order total, or lowers it without changing a quantity, an order note tells you to adjust the points yourself.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'reward_order_parts',
			'tab'         => 'loyalty',
			'type'        => 'checkboxes',
			'label'       => __( 'Order parts that earn points', 'leat-crm' ),
			'description' => __( 'Select which parts of an order contribute to loyalty points calculation.', 'leat-crm' ),
			'default'     => array(
				'subtotal' => 'on',
			),
			'options'     => array(
				'subtotal' => array(
					'label'   => __( 'Subtotal', 'leat-crm' ),
					'tooltip' => __( 'Product prices before tax.', 'leat-crm' ),
				),
				'tax'      => array(
					'label'   => __( 'Tax', 'leat-crm' ),
					'tooltip' => __( 'Product tax (e.g., VAT/BTW on items).', 'leat-crm' ),
				),
				'shipping' => array(
					'label'   => __( 'Shipping', 'leat-crm' ),
					'tooltip' => __( 'Shipping costs including shipping tax.', 'leat-crm' ),
				),
				'fees'     => array(
					'label'   => __( 'Fees', 'leat-crm' ),
					'tooltip' => __( 'Payment fees, handling fees, and other charges.', 'leat-crm' ),
				),
			),
		);

		// Loyalty exclusions (store-wide, every order). Empty by default: nothing is excluded.
		$settings[] = array(
			'id'          => 'loyalty_excluded_product_ids',
			'tab'         => 'loyalty',
			'type'        => 'products_select',
			'label'       => __( 'Products that don\'t earn points', 'leat-crm' ),
			'description' => __( 'These products never earn points on orders. Choosing a variable product excludes all its variations.', 'leat-crm' ),
			'default'     => array(),
		);
		$settings[] = array(
			'id'          => 'loyalty_excluded_category_ids',
			'tab'         => 'loyalty',
			'type'        => 'categories_select',
			'label'       => __( 'Categories that don\'t earn points', 'leat-crm' ),
			'description' => __( 'Products in these categories, or in their subcategories, never earn points on orders.', 'leat-crm' ),
			'default'     => array(),
		);
		$settings[] = array(
			'id'          => 'loyalty_excluded_roles',
			'tab'         => 'loyalty',
			'type'        => 'checkboxes',
			'label'       => __( 'Customer roles that don\'t earn points', 'leat-crm' ),
			'description' => __( 'Orders from customers with these roles never earn points. Guest orders are not affected, and these customers\' loyalty accounts are still kept up to date. If you remove a role later, its customers\' past orders can still earn points when they are synced again, for example by a bulk sync or a status change.', 'leat-crm' ),
			'default'     => array(),
			// WordPress roles as checkbox options.
			'options'     => ( static function (): array {
				$options = array();

				if ( function_exists( 'wp_roles' ) ) {
					foreach ( wp_roles()->get_names() as $role => $name ) {
						$options[ (string) $role ] = array(
							'label' => function_exists( 'translate_user_role' ) ? translate_user_role( $name ) : (string) $name,
						);
					}
				}

				return $options;
			} )(),
		);

		// Gift cards are stored value and earn once (#320): when spent (default) or when bought.
		$settings[] = array(
			'id'          => 'giftcard_points_when',
			'tab'         => 'loyalty',
			'type'        => 'select',
			'label'       => __( 'Gift cards earn points', 'leat-crm' ),
			'description' => __( 'When they\'re spent: buying a gift card earns no points, and an order paid with a gift card earns points on its full amount. When they\'re bought: buying a gift card earns points, and the part of an order paid with a gift card earns none.', 'leat-crm' ),
			'default'     => 'spent',
			'options'     => array(
				'spent'  => array( 'label' => __( 'When they\'re spent', 'leat-crm' ) ),
				'bought' => array( 'label' => __( 'When they\'re bought', 'leat-crm' ) ),
			),
		);

		$settings[] = array(
			'id'          => 'marketing_consent_subscription',
			'tab'         => 'dashboard',
			'type'        => 'select',
			'label'       => __( 'Marketing consent subscription', 'leat-crm' ),
			'description' => __( 'Opt-in users to receive marketing emails.', 'leat-crm' ),
			'default'     => 'off',
			'options'     => $with_options ? self::get_subscription_types_options() : array(),
		);
		$settings[] = array(
			'id'          => 'dashboard_title_logged_in',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'You have {{ credits }} {{ credits_currency }}', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Title (Logged in)', 'leat-crm' ),
			/* translators: %s: a list of placeholders */
			'description' => sprintf( __( 'The title that will be displayed on the dashboard when the user is logged in. You can use the following placeholders: %s', 'leat-crm' ), '{{ credits }} {{ credits_currency }}' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_title_logged_out',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Join our Loyalty Program and get rewarded when you shop with us. ', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Title (Logged out)', 'leat-crm' ),
			/* translators: %s: a list of placeholders */
			'description' => sprintf( __( 'The title that will be displayed on the dashboard when the user is logged out. You can use the following placeholders: %s', 'leat-crm' ), '{{ credits }} {{ credits_currency }}' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_join_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Join now', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Join program button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to join the loyalty program.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_title_join_program',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Join our Loyalty Program and get rewarded when you shop with us.', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Title (Join program)', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_join_program_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Join program', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Join program button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to join the loyalty program.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_show_join_program_cta',
			'tab'         => 'dashboard',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Show join program CTA', 'leat-crm' ),
			'description' => sprintf(
			/* translators: %1$s: opening link tag, %2$s: closing link tag */
				esc_html__( 'Show the join program CTA on the dashboard. You must enable customer registration in %1$sWooCommerce Account Settings%2$s to use this feature.', 'leat-crm' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=account' ) ) . '">',
				'</a>'
			),
		);
		$settings[] = array(
			'id'          => 'dashboard_show_tiers',
			'tab'         => 'dashboard',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Show tiers', 'leat-crm' ),
			'description' => __( 'Show the tiers on the dashboard.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_show_referrals',
			'tab'         => 'dashboard',
			'default'     => 'on',
			'type'        => 'switch',
			'label'       => __( 'Show referrals', 'leat-crm' ),
			'description' => __( 'Show the referrals on the dashboard.', 'leat-crm' ),
		);
		// Pulse: the floating loyalty widget (opt-in).
		$settings[] = array(
			'id'          => 'pulse_enabled',
			'tab'         => 'dashboard',
			'default'     => 'off',
			'type'        => 'switch',
			'label'       => __( 'Show the loyalty widget', 'leat-crm' ),
			'description' => __( 'Show a floating loyalty widget on your store pages. Customers see their points, can redeem rewards for their cart, and guests can join. It is never shown on the checkout.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'pulse_position',
			'tab'         => 'dashboard',
			'default'     => 'bottom-right',
			'type'        => 'select',
			'label'       => __( 'Loyalty widget position', 'leat-crm' ),
			'description' => __( 'The corner of the screen the loyalty widget appears in.', 'leat-crm' ),
			'options'     => array(
				'bottom-right' => array( 'label' => __( 'Bottom right', 'leat-crm' ) ),
				'bottom-left'  => array( 'label' => __( 'Bottom left', 'leat-crm' ) ),
			),
		);
		$settings[] = array(
			'id'          => 'pulse_brand_color',
			'tab'         => 'dashboard',
			'default'     => '',
			'type'        => 'text',
			'label'       => __( 'Loyalty widget colour', 'leat-crm' ),
			'description' => __( 'A hex colour such as #c0392b. Leave empty to use your theme\'s accent colour.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_page_id',
			'tab'         => 'dashboard',
			'type'        => 'select',
			'label'       => __( 'Loyalty page', 'leat-crm' ),
			'description' => __( 'Select the page that holds your Leat loyalty blocks. It is also shown in the My Account tab. Without a page, that tab stays empty for customers. We recommend the "Complete Loyalty Dashboard" pattern for this page.', 'leat-crm' ),
			'default'     => '',
			'options'     => $with_options ? self::get_wordpress_pages_options() : array(),
		);
		$settings[] = array(
			'id'          => 'dashboard_myaccount_title',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Loyalty Program', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'My Account tab title', 'leat-crm' ),
			'description' => __( 'The title for the WooCommerce My Account page that displays the loyalty program.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_login_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Log in', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Log in button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to log in.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_coupons',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Your coupons', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Coupons navigation item', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_coupons_empty_state',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'You don\'t have any coupons yet.', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Coupons empty state', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_tiers',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Tiers', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Tiers navigation item', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_coupons_loading_state',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Loading your coupons...', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Coupons loading state', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_nav_earn',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Earn {{ credits_currency }}', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Earn navigation item', 'leat-crm' ),
			/* translators: %s: a list of placeholders */
			'description' => sprintf( __( 'The text that will be displayed on the navigation item that allows users to earn credits. You can use the following placeholders: %s', 'leat-crm' ), '{{ credits_currency }}' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_rewards',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Rewards', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Rewards navigation item', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_activity',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Your activity', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Activity navigation item', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_nav_referrals',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Referrals', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Referrals navigation item', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_description',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Share your referral link with friends and earn rewards when they sign up!', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Referral invitation', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_link_title',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Your Referral Link', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Referral link title', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_share_button',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Share Link', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Share link button', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_share_text',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Join me and start earning rewards!', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Share text', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_share_title',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Referral Link', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Share title', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_referred_title',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'People Referred', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'People referred title', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_completed_title',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Successful Referrals', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Successful referrals title', 'leat-crm' ),
		);
		$settings[] = array(
			'id'      => 'dashboard_referrals_copied',
			'tab'     => 'dashboard',
			'default' => array(
				'default' => __( 'Copied!', 'leat-crm' ),
			),
			'type'    => 'translatable_text',
			'label'   => __( 'Copied message', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_earn_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Claim reward', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Claim reward button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to claim their reward.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_coupon_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Use coupon', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Use coupon button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to use a coupon.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'dashboard_spend_cta',
			'tab'         => 'dashboard',
			'default'     => array(
				'default' => __( 'Unlock', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Spend credits button', 'leat-crm' ),
			'description' => __( 'The text that will be displayed on the button that allows users to spend their credits.', 'leat-crm' ),
		);
		$settings[] = array(
			'id'          => 'giftcard_order_status',
			'tab'         => 'giftcards',
			'type'        => 'select',
			'label'       => __( 'Create gift cards when an order is', 'leat-crm' ),
			'description' => __( 'When should gift cards be created and sent to customers?', 'leat-crm' ),
			'default'     => 'completed',
			'options'     => self::get_woocommerce_order_statuses_options(),
		);
		$settings[] = array(
			'id'          => 'giftcard_out_of_stock_product',
			'tab'         => 'giftcards',
			'type'        => 'select',
			'label'       => __( 'Out-of-stock gift card', 'leat-crm' ),
			'description' => __( 'When a product is out of stock, show a button on its page that suggests buying this gift card instead. Leave empty to turn this off.', 'leat-crm' ),
			'default'     => '',
			'options'     => $with_options ? self::get_giftcard_product_options() : array(),
		);
		$settings[] = array(
			'id'          => 'giftcard_withdraw_order_statuses',
			'tab'         => 'giftcards',
			'type'        => 'checkboxes',
			'label'       => __( 'Cancel gift cards on these order statuses', 'leat-crm' ),
			'description' => __( 'Select which order statuses will invalidate previously issued gift cards. When an order containing a gift card purchase changes to any of these statuses, the gift card will be canceled. This happens only once, when the order first reaches any selected status.', 'leat-crm' ),
			'default'     => array( 'refunded' => 'on' ),
			'options'     => self::get_woocommerce_order_statuses_options(),
		);

		$settings[] = array(
			'id'          => 'giftcard_coupon_allow_acceptance',
			'tab'         => 'giftcards',
			'type'        => 'switch',
			'label'       => __( 'Accept Leat gift cards at checkout', 'leat-crm' ),
			'description' => __( 'If enabled, customers will be able to redeem Leat gift cards.', 'leat-crm' ),
			'default'     => 'on',
		);

		$settings[] = array(
			'id'             => 'giftcard_disable_recipient_email',
			'tab'            => 'giftcards',
			'type'           => 'switch',
			// Shown inverted: the switch is on while the stored value is 'off' (decision 6 of #298).
			'shown_inverted' => true,
			'label'          => __( 'Ask for the recipient\'s email', 'leat-crm' ),
			'description'    => __( 'Ask for the recipient\'s email address when someone buys a gift card. While this is off, the gift card is sent to the buyer\'s own email address.', 'leat-crm' ),
			'default'        => 'off',
		);

		$settings[] = array(
			'id'             => 'giftcard_disable_recipient_message',
			'tab'            => 'giftcards',
			'type'           => 'switch',
			// Shown inverted: the switch is on while the stored value is 'off' (decision 6 of #298).
			'shown_inverted' => true,
			'label'          => __( 'Ask for a personal message', 'leat-crm' ),
			'description'    => __( 'Let the buyer add an optional personal message to the gift card when they buy it.', 'leat-crm' ),
			'default'        => 'on',
		);

		$settings[] = array(
			'id'             => 'giftcard_disable_recipient_name',
			'tab'            => 'giftcards',
			'type'           => 'switch',
			// Shown inverted: the switch is on while the stored value is 'off' (decision 6 of #298).
			'shown_inverted' => true,
			'label'          => __( 'Ask for the recipient\'s name', 'leat-crm' ),
			'description'    => __( 'Ask for the recipient\'s name when someone buys a gift card. Only while "Ask for the recipient\'s email" is on.', 'leat-crm' ),
			'default'        => 'off',
		);

		$settings[] = array(
			'id'          => 'giftcard_min_remaining_days',
			'tab'         => 'giftcards',
			'type'        => 'text',
			'label'       => __( 'Minimum gift card lifetime on delivery (days)', 'leat-crm' ),
			'description' => __( 'When a customer schedules a gift card for a future date, it must arrive with at least this many days left before it expires. Gift cards start expiring when they are created (at purchase), not when they are sent. Example: a gift card that expires 365 days after purchase, with this set to 30, can be scheduled up to ~335 days ahead. If a gift card program\'s total lifetime is shorter than this value, scheduling is turned off for it and it sends immediately.', 'leat-crm' ),
			'default'     => '30',
		);

		$settings[] = array(
			'id'          => 'giftcard_delivery_date_only',
			'tab'         => 'giftcards',
			'type'        => 'switch',
			'label'       => __( 'Ask for a delivery date only', 'leat-crm' ),
			'description' => __( 'If enabled, customers pick a delivery date without a time, and the gift card is sent at the send time below on that date. A date whose send time has already passed today is sent right after purchase. Staff can still pick an exact date and time on the order.', 'leat-crm' ),
			'default'     => 'off',
		);

		$settings[] = array(
			'id'          => 'giftcard_delivery_send_time',
			'tab'         => 'giftcards',
			'type'        => 'text',
			'label'       => __( 'Delivery send time', 'leat-crm' ),
			'description' => __( 'The time of day gift cards with a date-only delivery are sent, in your store\'s timezone. Use the 24-hour format HH:MM, for example 09:00. If this is empty or not a valid time, 09:00 is used.', 'leat-crm' ),
			'default'     => ScheduledGiftcardCalculator::DEFAULT_SEND_TIME,
		);

		$settings[] = array(
			'id'          => 'giftcard_checking_balance_text',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Checking balance text', 'leat-crm' ),
			'description' => __( 'The text shown while checking a gift card balance.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Checking gift card balance...', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_success_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card success message', 'leat-crm' ),
			'description' => __( 'The success message shown when a gift card is applied successfully.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Gift card applied successfully!', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_form_title',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card form title', 'leat-crm' ),
			'description' => __( 'The title displayed above the gift card input field on checkout.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Have a gift card?', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_input_placeholder',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card input placeholder', 'leat-crm' ),
			'description' => __( 'The placeholder text shown in the gift card code input field.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Enter gift card code', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_apply_button_text',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card apply button text', 'leat-crm' ),
			'description' => __( 'The text displayed on the button to apply a gift card.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Apply', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_applied_section_title',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Applied gift cards section title', 'leat-crm' ),
			'description' => __( 'The title for the section that shows applied gift cards.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Applied gift cards:', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_balance_text',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card balance text', 'leat-crm' ),
			'description' => __( 'The text shown for gift card balance. Use placeholder: {{ balance }}', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Balance: {{ balance }}', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_invalid_code_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Invalid gift card code message', 'leat-crm' ),
			'description' => __( 'The error message shown when an invalid gift card code is entered.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Please enter a valid gift card code', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_not_found_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card not found message', 'leat-crm' ),
			'description' => __( 'The error message shown when a gift card is not found.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Gift card not found', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_no_balance_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card no balance message', 'leat-crm' ),
			'description' => __( 'The error message shown when a gift card has no remaining balance.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Gift card has no balance', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_check_error_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card check error message', 'leat-crm' ),
			'description' => __( 'The error message shown when there is an error checking a gift card balance.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Error checking gift card', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_already_applied_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card already applied message', 'leat-crm' ),
			'description' => __( 'The error message shown when a gift card has already been applied.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'This gift card has already been applied', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_exceeds_total_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card exceeds total message', 'leat-crm' ),
			'description' => __( 'The error message shown when a gift card amount exceeds the remaining order total.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'The gift card amount exceeds the remaining order total', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_generic_error_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Generic gift card error message', 'leat-crm' ),
			'description' => __( 'The generic error message shown when an error occurs with gift card operations.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'An error occurred. Please try again.', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_invalid_data_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Invalid gift card data message', 'leat-crm' ),
			'description' => __( 'The error message shown when invalid gift card data is received.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Invalid gift card data', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_unable_to_apply_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Unable to apply gift card message', 'leat-crm' ),
			'description' => __( 'The error message shown when a gift card cannot be applied.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Unable to apply this gift card. Please try again.', 'leat-crm' ),
			),
		);

		$settings[] = array(
			'id'          => 'giftcard_removed_message',
			'tab'         => 'giftcards',
			'type'        => 'translatable_text',
			'label'       => __( 'Gift card removed message', 'leat-crm' ),
			'description' => __( 'The success message shown when a gift card is removed from the session.', 'leat-crm' ),
			'default'     => array(
				'default' => __( 'Gift card removed', 'leat-crm' ),
			),
		);

		// Loyalty Opt-in Settings.
		$settings[] = array(
			'id'          => 'only_reward_known_contacts',
			'tab'         => 'loyalty',
			'type'        => 'switch',
			'label'       => __( 'Only reward known contacts', 'leat-crm' ),
			'description' => __( 'Only customers who already exist in Leat will earn points. New customers will be excluded unless they explicitly opt-in (if opt-in checkbox is enabled).', 'leat-crm' ),
			'default'     => 'off',
		);

		$settings[] = array(
			'id'          => 'loyalty_opt_in_enabled',
			'tab'         => 'loyalty',
			'type'        => 'switch',
			'label'       => __( 'Show a loyalty opt-in checkbox at checkout', 'leat-crm' ),
			'description' => __( "Show a checkbox on checkout allowing customers to opt-in to the loyalty program. When enabled, customers will see a checkbox at checkout to opt-in to the loyalty program. Customer opt-in consent overrides the 'Only reward known contacts' setting - if they check the box, they will be enrolled even if they don't exist in Leat yet.", 'leat-crm' ),
			'default'     => 'off',
		);
		$settings[] = array(
			'id'          => 'loyalty_opt_in_show_for_authenticated',
			'tab'         => 'loyalty',
			'type'        => 'switch',
			'label'       => __( 'Also show it to logged-in customers', 'leat-crm' ),
			'description' => __( 'If enabled, the opt-in checkbox will also be shown to logged-in users. If disabled, only guest customers will see the checkbox. ', 'leat-crm' ),
			'default'     => 'off',
		);
		$settings[] = array(
			'id'          => 'loyalty_opt_in_default_checked',
			'tab'         => 'loyalty',
			'type'        => 'switch',
			'label'       => __( 'Tick the checkbox by default', 'leat-crm' ),
			'description' => __( 'If enabled, the opt-in checkbox will be checked by default.', 'leat-crm' ),
			'default'     => 'on',
		);
		$settings[] = array(
			'id'          => 'loyalty_opt_in_checkbox_label',
			'tab'         => 'loyalty',
			'default'     => array(
				'default' => __( 'I want to earn loyalty points with this order', 'leat-crm' ),
			),
			'type'        => 'translatable_text',
			'label'       => __( 'Checkbox text', 'leat-crm' ),
			'description' => __( 'The text that will be displayed next to the opt-in checkbox on checkout.', 'leat-crm' ),
		);

		// Prepaid Settings.
		$settings[] = array(
			'id'          => 'prepaid_order_status',
			'tab'         => 'commerce',
			'type'        => 'select',
			'label'       => __( 'Credit top-ups when an order is', 'leat-crm' ),
			'description' => __( 'Select the order status that triggers adding value to the customer\'s prepaid balance.', 'leat-crm' ),
			'default'     => 'completed',
			'options'     => self::get_woocommerce_order_statuses_options(),
		);
		$settings[] = array(
			'id'          => 'prepaid_withdraw_order_statuses',
			'tab'         => 'commerce',
			'type'        => 'checkboxes',
			'label'       => __( 'Reverse top-ups on these order statuses', 'leat-crm' ),
			'description' => __( 'Select order statuses that should reverse a previously completed prepaid top-up transaction.', 'leat-crm' ),
			'default'     => array(
				'refunded'  => 'on',
				'cancelled' => 'on',
			), // Default to refunded and cancelled.
			'options'     => self::get_woocommerce_order_statuses_options(),
		);

		// Voucher Settings.
		$settings[] = array(
			'id'          => 'voucher_order_status',
			'tab'         => 'commerce',
			'type'        => 'select',
			'label'       => __( 'Create vouchers when an order is', 'leat-crm' ),
			'description' => __( 'When should vouchers be created for customers? The voucher code will be included in the WooCommerce order email.', 'leat-crm' ),
			'default'     => 'completed',
			'options'     => self::get_woocommerce_order_statuses_options(),
		);
		$settings[] = array(
			'id'          => 'voucher_withdraw_order_statuses',
			'tab'         => 'commerce',
			'type'        => 'checkboxes',
			'label'       => __( 'Cancel vouchers on these order statuses', 'leat-crm' ),
			'description' => __( 'Select which order statuses will deactivate previously issued vouchers. When an order containing a voucher purchase changes to any of these statuses, the voucher will be deactivated. This happens only once, when the order first reaches any selected status.', 'leat-crm' ),
			'default'     => array( 'refunded' => 'on' ),
			'options'     => self::get_woocommerce_order_statuses_options(),
		);

		return $settings;
	}

	/**
	 * Get all setting IDs.
	 *
	 * @since 0.1.0
	 * @return array Array of setting ID strings.
	 */
	public static function get_setting_ids(): array {
		return array_column( self::get_definitions( false ), 'id' );
	}

	/**
	 * Get WooCommerce order statuses for select/checkbox options.
	 *
	 * @return array
	 */
	private static function get_woocommerce_order_statuses_options(): array {
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return array();
		}

		$order_statuses     = wc_get_order_statuses();
		$formatted_statuses = array();

		foreach ( $order_statuses as $status_key => $status_label ) {
			$clean_key                        = str_replace( 'wc-', '', $status_key );
			$formatted_statuses[ $clean_key ] = array(
				'label' => $status_label,
			);
		}

		return apply_filters( 'leat_order_statuses_options', $formatted_statuses );
	}

	/**
	 * Get subscription types from the Leat API for select options.
	 *
	 * Returns an "Off" option followed by active subscription types.
	 * Gracefully returns only the "Off" option if the API key is not
	 * configured or the request fails.
	 *
	 * @return array
	 */
	private static function get_subscription_types_options(): array {
		$options = array(
			'off' => array(
				'label' => __( 'Off', 'leat-crm' ),
			),
		);

		$api_key = \Leat\Settings::resolve_api_key();

		if ( empty( $api_key ) ) {
			return $options;
		}

		$cache_key = 'leat_subscription_types_options';
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		try {
			$client             = new \Leat\Api\Client( $api_key );
			$subscription_types = $client->get( '/api/v3/oauth/clients/subscription-types' )->get_data();

			foreach ( $subscription_types as $type ) {
				if ( empty( $type['active'] ) ) {
					continue;
				}

				$strategy = $type['strategy'] ?? null;
				$label    = $type['name'];

				if ( $strategy ) {
					$label .= ' (' . ucfirst( strtolower( str_replace( '_', ' ', $strategy ) ) ) . ')';
				}

				$options[ $type['uuid'] ] = array(
					'label' => $label,
				);
			}
		} catch ( \Throwable $e ) {
			// API call failed — return just the "Off" option.
			\Leat\Logger::debug( 'Failed to load subscription types: ' . $e->getMessage() );
		}

		$options = apply_filters( 'leat_subscription_types_options', $options );

		set_transient( $cache_key, $options, HOUR_IN_SECONDS );

		return $options;
	}

	/**
	 * Get published gift card products for select options.
	 *
	 * @return array
	 */
	private static function get_giftcard_product_options(): array {
		$options = array(
			'' => array(
				'label' => __( '-- Off --', 'leat-crm' ),
			),
		);

		if ( ! function_exists( 'get_posts' ) ) {
			return $options;
		}

		$products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only for the settings screen and REST response, see get_definitions().
				'meta_key'       => '_leat_giftcard_program_uuid',
				'meta_compare'   => '!=',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- only for the settings screen and REST response, see get_definitions().
				'meta_value'     => '',
				'orderby'        => 'title',
				'order'          => 'ASC',
				'posts_per_page' => 100,
			)
		);

		foreach ( $products as $product ) {
			$options[ (string) $product->ID ] = array(
				'label' => $product->post_title,
			);
		}

		return apply_filters( 'leat_giftcard_product_options', $options );
	}

	/**
	 * Get WordPress pages for select options.
	 *
	 * @return array
	 */
	private static function get_wordpress_pages_options(): array {
		$pages = get_pages(
			array(
				'sort_column'  => 'post_title',
				'sort_order'   => 'ASC',
				'post_status'  => 'publish',
				'hierarchical' => false,
			)
		);

		$formatted_pages = array(
			'' => array(
				'label' => __( '-- No loyalty page --', 'leat-crm' ),
			),
		);

		foreach ( $pages as $page ) {
			$formatted_pages[ $page->ID ] = array(
				'label' => $page->post_title,
			);
		}

		return apply_filters( 'leat_wordpress_pages_options', $formatted_pages );
	}
}
