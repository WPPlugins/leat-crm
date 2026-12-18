<?php
/**
 * The Leat admin page's navigation: pages, their views and the settings each shows.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * One source for the sidebar, the pages, their tabs and where every setting lives (#298).
 *
 * Settings keep their keys and the `tab` in their definition; only where the admin page shows
 * them is decided here. A setting nothing reads any more is listed in HIDDEN: it keeps its key
 * and stored value but is no longer shown, so it is never posted and never changes. A setting
 * added through the `leat_settings_definitions` filter that this list doesn't place is shown
 * under "More settings" on the page that took over its old tab.
 *
 * Old tab ids keep working as aliases, because admin notices, the debug toolbar, bookmarks
 * and support answers link to them.
 */
final class AdminNavigation {

	/**
	 * Settings nothing in the plugin reads any more (the shortcode dashboard was removed in 5.0;
	 * each Leat block carries its own texts). Kept, not shown.
	 */
	public const HIDDEN = array(
		'dashboard_show_join_program_cta',
		'dashboard_show_tiers',
		'dashboard_show_referrals',
		'credits_spend_rule_progress',
		'dashboard_title_logged_in',
		'dashboard_title_logged_out',
		'dashboard_join_cta',
		'dashboard_join_program_cta',
		'dashboard_title_join_program',
		'dashboard_login_cta',
		'dashboard_earn_cta',
		'dashboard_coupon_cta',
		'dashboard_spend_cta',
		'dashboard_nav_coupons',
		'dashboard_nav_coupons_empty_state',
		'dashboard_nav_tiers',
		'dashboard_coupons_loading_state',
		'dashboard_nav_earn',
		'dashboard_nav_rewards',
		'dashboard_nav_activity',
		'dashboard_nav_referrals',
		'dashboard_referrals_share_button',
		'dashboard_referrals_share_title',
		'dashboard_referrals_referred_title',
		'dashboard_referrals_completed_title',
	);

	/**
	 * Old tab id => "page" or "page/view".
	 */
	public const ALIASES = array(
		'onboarding'        => 'home',
		'connection'        => 'settings/general',
		'settings'          => 'settings/general',
		'loyalty'           => 'points-on-orders',
		'giftcards'         => 'gift-cards/gift-cards',
		'giftcard-overview' => 'gift-cards/overview',
		'commerce'          => 'gift-cards/vouchers',
		'dashboard'         => 'touchpoints',
		'spend-rules'       => 'rewards',
		'webhooks'          => 'settings/webhooks',
	);

	/**
	 * Where a setting with an old `tab` goes when no section places it.
	 */
	private const TAB_FALLBACK = array(
		'connection' => 'settings/general',
		'loyalty'    => 'points-on-orders',
		'giftcards'  => 'gift-cards/gift-cards',
		'commerce'   => 'gift-cards/vouchers',
		'dashboard'  => 'touchpoints',
	);

	/**
	 * The sidebar groups, in order. The empty id is the ungrouped top.
	 *
	 * @return array<int, array{id:string,label:string}>
	 */
	public static function groups(): array {
		return array(
			array(
				'id'    => '',
				'label' => '',
			),
			array(
				'id'    => 'program',
				'label' => __( 'Loyalty program', 'leat-crm' ),
			),
			array(
				'id'    => 'store',
				'label' => __( 'Your store', 'leat-crm' ),
			),
			array(
				'id'    => 'settings',
				'label' => '',
			),
		);
	}

	/**
	 * Every page with its views and sections, before capabilities and the fallback apply.
	 *
	 * A view with `custom` shows hand-built markup (Admin.php) above its sections, if any.
	 * A view with `report` needs report permission.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function definition(): array {
		return array(
			self::page( 'home', '', 'house', __( 'Home', 'leat-crm' ), __( 'Set-up, how your program is doing, and anything that needs attention.', 'leat-crm' ), 'getting-started', array( self::view( '', '', array(), 'home' ) ) ),
			self::page( 'analytics', '', 'chart-line', __( 'Analytics', 'leat-crm' ), __( 'How your loyalty program turns members into revenue.', 'leat-crm' ), '', array( self::view( '', '', array(), 'analytics', true ) ) ),
			self::page( 'customers', '', 'contact', __( 'Customers', 'leat-crm' ), __( 'Browse loyalty members, view details, and adjust points.', 'leat-crm' ), 'getting-started', array( self::view( '', '', array(), 'customers' ) ) ),
			self::page( 'earn-rules', 'program', 'zap', __( 'Earn rules', 'leat-crm' ), __( 'How customers earn points.', 'leat-crm' ), 'earn-rules', array( self::view( '', '', array(), 'earn-rules' ) ) ),
			self::page( 'rewards', 'program', 'award', __( 'Rewards', 'leat-crm' ), __( 'Rewards customers redeem with their points.', 'leat-crm' ), 'rewards', array( self::view( '', '', array(), 'rewards' ) ) ),
			self::page( 'promotions', 'program', 'badge-percent', __( 'Promotions', 'leat-crm' ), __( 'Promotions from Leat, and the vouchers customers use at checkout.', 'leat-crm' ), 'promotions', array( self::view( '', '', array(), 'promotions' ) ) ),
			self::page(
				'points-on-orders',
				'program',
				'receipt',
				__( 'Points on orders', 'leat-crm' ),
				__( 'When orders earn points, which parts count, and what happens on returns and edits.', 'leat-crm' ),
				'settings',
				array(
					self::view(
						'',
						'',
						array(
							self::section( 'orders', __( 'Orders in Leat', 'leat-crm' ), __( 'Whether orders are sent to Leat to earn points.', 'leat-crm' ), array( 'enable_order_processing', 'include_guests' ) ),
							self::section( 'awarded', __( 'When points are awarded', 'leat-crm' ), __( 'The order statuses and order parts that earn points.', 'leat-crm' ), array( 'reward_order_statuses', 'reward_order_parts' ) ),
							self::section( 'returns', __( 'Returns, cancellations and edits', 'leat-crm' ), __( 'When points are taken back or given back.', 'leat-crm' ), array( 'withdraw_order_statuses', 'refund_reward_points_on_partial_returns', 'adjust_points_on_order_change' ) ),
							self::section( 'exclusions', __( 'Exclusions', 'leat-crm' ), __( 'Products, categories and customer roles that never earn points on orders', 'leat-crm' ), array( 'loyalty_excluded_product_ids', 'loyalty_excluded_category_ids', 'loyalty_excluded_roles', 'giftcard_points_when' ) ),
						)
					),
				)
			),
			self::page(
				'joining',
				'program',
				'user-plus',
				__( 'Joining the program', 'leat-crm' ),
				__( 'Who joins, the checkout opt-in, and what members share with you.', 'leat-crm' ),
				'settings',
				array(
					self::view(
						'',
						'',
						array(
							self::section( 'accounts', __( 'Accounts', 'leat-crm' ), __( 'How customers become members.', 'leat-crm' ), array( 'auto_enroll_on_registration', 'allow_signup_from_modal', 'create_customers_from_contacts' ) ),
							self::section( 'opt_in', __( 'Checkout opt-in', 'leat-crm' ), __( 'A checkbox at checkout for customers to join while they order.', 'leat-crm' ), array( 'loyalty_opt_in_enabled', 'loyalty_opt_in_show_for_authenticated', 'loyalty_opt_in_default_checked', 'loyalty_opt_in_checkbox_label', 'only_reward_known_contacts' ) ),
							self::section( 'profile', __( 'Profile and consent', 'leat-crm' ), __( 'What members share with you when they join.', 'leat-crm' ), array( 'enable_birthdate', 'marketing_consent_subscription' ) ),
						)
					),
				)
			),
			self::page(
				'touchpoints',
				'store',
				'map-pin',
				__( 'Touchpoints', 'leat-crm' ),
				__( 'Every place shoppers see the loyalty program, whether it is live, and its settings.', 'leat-crm' ),
				'dashboard',
				array(
					self::view(
						'',
						'',
						array(
							self::section( 'loyalty_page', __( 'Loyalty page', 'leat-crm' ), __( 'The page members manage their points on, also shown in My Account. Texts on that page are set on each Leat block in the editor.', 'leat-crm' ), array( 'dashboard_page_id', 'dashboard_myaccount_title' ) ),
							self::section( 'order_confirmation', __( 'Order confirmation', 'leat-crm' ), __( 'What customers see after they place an order.', 'leat-crm' ), array( 'order_points_display', 'order_referral_prompt' ) ),
							self::section( 'pulse', __( 'Loyalty widget', 'leat-crm' ), __( 'A floating widget with points, rewards and a join prompt on your store pages', 'leat-crm' ), array( 'pulse_enabled', 'pulse_position', 'pulse_brand_color' ) ),
							self::section( 'referral_sharing', __( 'Referral sharing', 'leat-crm' ), __( 'Shared by the referral prompt on the order confirmation page and the loyalty widget.', 'leat-crm' ), array( 'dashboard_referrals_description', 'dashboard_referrals_link_title', 'dashboard_referrals_share_text', 'dashboard_referrals_copied' ) ),
						),
						'touchpoints',
						false
					),
				)
			),
			self::page(
				'gift-cards',
				'store',
				'gift',
				__( 'Gift cards & vouchers', 'leat-crm' ),
				__( 'Gift cards, vouchers and prepaid top-ups you sell, and how they are issued.', 'leat-crm' ),
				'gift-cards',
				array(
					self::view( 'overview', __( 'Overview', 'leat-crm' ), array(), 'giftcard-overview', true ),
					self::view(
						'gift-cards',
						__( 'Gift cards', 'leat-crm' ),
						array(
							self::section( 'issuing', __( 'Issuing', 'leat-crm' ), __( 'When gift cards are created and cancelled.', 'leat-crm' ), array( 'giftcard_order_status', 'giftcard_withdraw_order_statuses' ) ),
							self::section( 'redeeming', __( 'Redeeming', 'leat-crm' ), __( 'Using Leat gift cards at checkout.', 'leat-crm' ), array( 'giftcard_coupon_allow_acceptance' ) ),
							self::section( 'delivery', __( 'Recipient and delivery', 'leat-crm' ), __( 'What buyers fill in, and when the gift card arrives.', 'leat-crm' ), array( 'giftcard_disable_recipient_email', 'giftcard_disable_recipient_name', 'giftcard_disable_recipient_message', 'giftcard_delivery_date_only', 'giftcard_delivery_send_time', 'giftcard_min_remaining_days' ) ),
							self::section( 'out_of_stock', __( 'Out-of-stock suggestion', 'leat-crm' ), __( 'Suggest a gift card on products that are out of stock.', 'leat-crm' ), array( 'giftcard_out_of_stock_product' ) ),
							self::section( 'checkout_texts', __( 'Checkout texts', 'leat-crm' ), __( 'The gift card form at checkout. The Gift Card Balance block has its own texts in the editor.', 'leat-crm' ), array( 'giftcard_form_title', 'giftcard_input_placeholder', 'giftcard_apply_button_text', 'giftcard_success_message' ) ),
							self::section(
								'checkout_messages',
								__( 'More checkout messages', 'leat-crm' ),
								__( 'Messages shoppers see while checking, applying or removing a gift card.', 'leat-crm' ),
								array( 'giftcard_checking_balance_text', 'giftcard_applied_section_title', 'giftcard_balance_text', 'giftcard_invalid_code_message', 'giftcard_not_found_message', 'giftcard_no_balance_message', 'giftcard_check_error_message', 'giftcard_already_applied_message', 'giftcard_exceeds_total_message', 'giftcard_generic_error_message', 'giftcard_invalid_data_message', 'giftcard_unable_to_apply_message', 'giftcard_removed_message' ),
								true
							),
						)
					),
					self::view(
						'vouchers',
						__( 'Vouchers & top-ups', 'leat-crm' ),
						array(
							self::section( 'vouchers', __( 'Vouchers', 'leat-crm' ), __( 'Voucher products issue a Leat voucher for a promotion.', 'leat-crm' ), array( 'voucher_order_status', 'voucher_withdraw_order_statuses' ) ),
							self::section( 'prepaid', __( 'Prepaid top-ups', 'leat-crm' ), __( 'Prepaid products add value to the customer\'s Leat balance.', 'leat-crm' ), array( 'prepaid_order_status', 'prepaid_withdraw_order_statuses' ) ),
						)
					),
				)
			),
			self::page(
				'settings',
				'settings',
				'settings',
				__( 'Settings', 'leat-crm' ),
				__( 'Connection to Leat, webhooks and advanced options.', 'leat-crm' ),
				'settings',
				array(
					self::view(
						'general',
						__( 'General', 'leat-crm' ),
						array(
							self::section( 'api', __( 'Connection', 'leat-crm' ), __( 'Your Leat store credentials', 'leat-crm' ), array( 'api_key', 'shop_uuid' ), false, 'connected' ),
							self::section( 'store', __( 'Leat on your store', 'leat-crm' ), __( 'Pause everything Leat does on your storefront without disconnecting.', 'leat-crm' ), array( 'plugin_enable' ) ),
							self::section( 'program', __( 'Program', 'leat-crm' ), __( 'Names shoppers see.', 'leat-crm' ), array( 'credits_name' ) ),
						)
					),
					self::view( 'webhooks', __( 'Webhooks', 'leat-crm' ), array(), 'webhooks' ),
					self::view(
						'advanced',
						__( 'Advanced', 'leat-crm' ),
						array(
							self::section( 'data', __( 'Data', 'leat-crm' ), __( 'What happens to your Leat settings when the plugin goes.', 'leat-crm' ), array( 'plugin_reset' ) ),
						),
						'advanced'
					),
				)
			),
		);
	}

	/**
	 * The navigation for the admin page: report views the user can't see are left out, and
	 * settings no section places are added under "More settings".
	 *
	 * @param array<int, array<string, mixed>> $definitions Setting definitions (id, tab).
	 * @param bool                             $can_view_reports Whether the user may see reports.
	 * @return array<int, array<string, mixed>>
	 */
	public static function for_admin( array $definitions, bool $can_view_reports ): array {
		$pages = self::with_fallback( self::definition(), $definitions );

		$visible = array();
		foreach ( $pages as $page ) {
			$page['views'] = array_values(
				array_filter(
					$page['views'],
					static function ( array $view ) use ( $can_view_reports ): bool {
						return $can_view_reports || ! $view['report'];
					}
				)
			);
			if ( array() !== $page['views'] ) {
				$visible[] = $page;
			}
		}

		return $visible;
	}

	/**
	 * Add every setting no section places and HIDDEN doesn't list to "More settings" on the
	 * page that took over its old tab.
	 *
	 * @param array<int, array<string, mixed>> $pages       Pages.
	 * @param array<int, array<string, mixed>> $definitions Setting definitions (id, tab).
	 * @return array<int, array<string, mixed>>
	 */
	public static function with_fallback( array $pages, array $definitions ): array {
		$placed = array_fill_keys( array_merge( self::placed_ids( $pages ), self::HIDDEN ), true );

		foreach ( $definitions as $definition ) {
			$id = (string) ( $definition['id'] ?? '' );
			if ( '' === $id || isset( $placed[ $id ] ) ) {
				continue;
			}
			$placed[ $id ] = true;
			$target        = explode( '/', self::TAB_FALLBACK[ (string) ( $definition['tab'] ?? '' ) ] ?? 'settings/advanced' );
			$pages         = self::append_to_more( $pages, $target[0], $target[1] ?? '', $id );
		}

		return $pages;
	}

	/**
	 * Every setting id a section shows.
	 *
	 * @param array<int, array<string, mixed>> $pages Pages.
	 * @return string[]
	 */
	public static function placed_ids( array $pages ): array {
		$ids = array();
		foreach ( $pages as $page ) {
			foreach ( $page['views'] as $view ) {
				foreach ( $view['sections'] as $section ) {
					foreach ( $section['fields'] as $field ) {
						$ids[] = $field;
					}
				}
			}
		}

		return $ids;
	}

	/**
	 * Append a setting to the "More settings" section of a view, adding the section if needed.
	 *
	 * @param array<int, array<string, mixed>> $pages   Pages.
	 * @param string                           $page_id Page id.
	 * @param string                           $view_id View id.
	 * @param string                           $id      Setting id.
	 * @return array<int, array<string, mixed>>
	 */
	private static function append_to_more( array $pages, string $page_id, string $view_id, string $id ): array {
		foreach ( $pages as $p => $page ) {
			if ( $page['id'] !== $page_id ) {
				continue;
			}
			foreach ( $page['views'] as $v => $view ) {
				if ( $view['id'] !== $view_id ) {
					continue;
				}
				foreach ( $view['sections'] as $s => $section ) {
					if ( 'more' === $section['id'] ) {
						$pages[ $p ]['views'][ $v ]['sections'][ $s ]['fields'][] = $id;
						return $pages;
					}
				}
				$pages[ $p ]['views'][ $v ]['sections'][] = self::section( 'more', __( 'More settings', 'leat-crm' ), '', array( $id ) );
				return $pages;
			}
		}

		return $pages;
	}

	/**
	 * A page.
	 *
	 * @param string $id          Page id, used in the URL.
	 * @param string $group       Sidebar group id.
	 * @param string $icon        Lucide icon name.
	 * @param string $label       Sidebar and title label.
	 * @param string $description One line under the title.
	 * @param string $docs        Docs slug under /wordpress-plugin/, or '' for the docs root.
	 * @param array  $views       Views; one with id '' when the page has no tabs.
	 * @return array<string, mixed>
	 */
	private static function page( string $id, string $group, string $icon, string $label, string $description, string $docs, array $views ): array {
		return array(
			'id'          => $id,
			'group'       => $group,
			'icon'        => $icon,
			'label'       => $label,
			'description' => $description,
			'docs'        => $docs,
			'views'       => $views,
		);
	}

	/**
	 * A view: the whole page, or one of its tabs.
	 *
	 * @param string $id       View id ('' when the page has no tabs).
	 * @param string $label    Tab label.
	 * @param array  $sections Settings sections.
	 * @param string $custom   Hand-built markup shown above the sections, or ''.
	 * @param bool   $report   Whether it needs report permission.
	 * @return array<string, mixed>
	 */
	private static function view( string $id, string $label, array $sections, string $custom = '', bool $report = false ): array {
		return array(
			'id'       => $id,
			'label'    => $label,
			'sections' => $sections,
			'custom'   => $custom,
			'report'   => $report,
		);
	}

	/**
	 * A settings section (a card).
	 *
	 * @param string   $id          Section id.
	 * @param string   $title       Card title.
	 * @param string   $description One line under the title.
	 * @param string[] $fields      Setting ids, in order.
	 * @param bool     $collapsed   Whether the card starts collapsed.
	 * @param string   $badge       'connected' shows the Connected badge.
	 * @return array<string, mixed>
	 */
	private static function section( string $id, string $title, string $description, array $fields, bool $collapsed = false, string $badge = '' ): array {
		return array(
			'id'          => $id,
			'title'       => $title,
			'description' => $description,
			'placement'   => 'main',
			'fields'      => $fields,
			'collapsed'   => $collapsed,
			'badge'       => $badge,
		);
	}
}
