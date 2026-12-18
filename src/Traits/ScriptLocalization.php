<?php
/**
 * Trait for sharing common script localization data between frontend and admin.
 *
 * @package Leat\Traits
 */

namespace Leat\Traits;

use Leat\Rest\ContactEndpoint;
use Leat\Utils\Common;

/**
 * Trait for sharing common script localization data between frontend and admin.
 *
 * @since 0.1.0
 */
trait ScriptLocalization {

	/**
	 * Get WooCommerce settings.
	 *
	 * @return array
	 */
	protected function get_wc_settings() {
		return array(
			'adminUrl'                      => admin_url(),
			'countries'                     => WC()->countries->get_countries(),
			'countryTaxOrVat'               => WC()->countries->tax_or_vat(),
			'currency'                      => $this->get_currency_data(),
			'currentUserIsAdmin'            => current_user_can( 'manage_woocommerce' ),
			'homeUrl'                       => esc_url( home_url( '/' ) ),
			'locale'                        => $this->get_locale_data(),
			'placeholderImgSrc'             => wc_placeholder_img_src(),
			'taxesEnabled'                  => wc_tax_enabled(),
			'couponsEnabled'                => wc_coupons_enabled(),
			'displayCartPricesIncludingTax' => 'incl' === get_option( 'woocommerce_tax_display_cart' ),
			'shippingEnabled'               => wc_shipping_enabled(),
			'baseLocation'                  => wc_get_base_location(),
			'shippingCalculatorEnabled'     => filter_var( get_option( 'woocommerce_enable_shipping_calc' ), FILTER_VALIDATE_BOOLEAN ),
			'showCartPricesIncTax'          => 'incl' === get_option( 'woocommerce_tax_display_cart' ),
			'taxTotalDisplayItemized'       => 'itemized' === get_option( 'woocommerce_tax_total_display' ),
			'productsSettings'              => $this->get_products_settings(),
			'siteTitle'                     => get_bloginfo( 'name' ),
			'wcVersion'                     => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			'wpLoginUrl'                    => wp_login_url(),
			'wpVersion'                     => get_bloginfo( 'version' ),
			'canUserRegister'               => 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ),
			'endpoints'                     => array(
				'order-received' => array(
					'active' => is_wc_endpoint_url( 'order-received' ),
				),
			),
		);
	}

	/**
	 * Get locale data.
	 *
	 * @return array
	 */
	protected function get_locale_data() {
		global $wp_locale;

		return array(
			'siteLocale'    => get_locale(),
			'userLocale'    => get_user_locale(),
			'weekdaysShort' => array_values( $wp_locale->weekday_abbrev ),
		);
	}

	/**
	 * Get product settings.
	 *
	 * @return array
	 */
	protected function get_products_settings() {
		return array(
			'cartRedirectAfterAdd' => get_option( 'woocommerce_cart_redirect_after_add' ) === 'yes',
		);
	}

	/**
	 * Get currency data.
	 *
	 * @return array
	 */
	protected function get_currency_data() {
		$currency = get_woocommerce_currency();

		return array(
			'code'              => $currency,
			'precision'         => wc_get_price_decimals(),
			'symbol'            => html_entity_decode( get_woocommerce_currency_symbol( $currency ), ENT_COMPAT, 'UTF-8' ),
			'symbolPosition'    => get_option( 'woocommerce_currency_pos' ),
			'decimalSeparator'  => wc_get_price_decimal_separator(),
			'thousandSeparator' => wc_get_price_thousand_separator(),
			'priceFormat'       => html_entity_decode( get_woocommerce_price_format(), ENT_COMPAT, 'UTF-8' ),
		);
	}

	/**
	 * Format a page resource.
	 *
	 * @param int $page_id The page ID.
	 * @return array
	 */
	protected function format_page_resource( $page_id ) {
		if ( empty( $page_id ) || $page_id < 0 ) {
			return array(
				'id'        => 0,
				'title'     => '',
				'permalink' => null,
			);
		}

		return array(
			'id'        => $page_id,
			'title'     => get_the_title( $page_id ),
			'permalink' => get_permalink( $page_id ),
		);
	}

	/**
	 * Get store pages.
	 *
	 * @return array
	 */
	protected function get_store_pages() {
		return array_map(
			array( $this, 'format_page_resource' ),
			array(
				'myaccount'      => wc_get_page_id( 'myaccount' ),
				'shop'           => wc_get_page_id( 'shop' ),
				'cart'           => wc_get_page_id( 'cart' ),
				'checkout'       => wc_get_page_id( 'checkout' ),
				'privacy'        => wc_privacy_policy_page_id(),
				'terms'          => wc_terms_and_conditions_page_id(),
				'leat_dashboard' => $this->get_leat_dashboard_page_id(),
			)
		);
	}

	/**
	 * Get the Leat Dashboard page ID.
	 *
	 * Since leat-dashboard is an endpoint and not a page, we use the myaccount page
	 * and append the endpoint.
	 *
	 * @return int
	 */
	protected function get_leat_dashboard_page_id() {
		return wc_get_page_id( 'myaccount' );
	}


	/**
	 * Get common data to be localized for all Leat scripts.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed> Common localization data.
	 */
	protected function get_common_localization_data(): array {
		// Get languages localization data.
		$current_language = Common::get_current_language();

		return array(
			'current_language'             => $current_language,
			'nonce'                        => wp_create_nonce( 'wp_rest' ),
			'api_root_url'                 => get_rest_url(),
			'admin_url'                    => admin_url(),
			'home_url'                     => esc_url( home_url( '/' ) ),
			'wcSettings'                   => $this->get_wc_settings(),
			'loggedIn'                     => is_user_logged_in() ? '1' : '0',
			'userId'                       => is_user_logged_in() ? get_current_user_id() : null,
			'enable_birthdate'             => get_option( 'leat_enable_birthdate', 'off' ),
			'allow_signup_from_modal'      => ContactEndpoint::is_modal_signup_enabled() ? 'on' : 'off',
			'wc_store_api_nonce'           => wp_create_nonce( 'wc-store-api' ),
			'wc_store_api_nonce_timestamp' => time(),
			'storePages'                   => $this->get_store_pages(),
		);
	}


	/**
	 * Get global data that should be available in all admin pages.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed> Global admin data.
	 */
	protected function get_global_admin_data(): array {
		$user_id = is_user_logged_in() ? get_current_user_id() : null;

		return array_merge(
			$this->get_common_localization_data(),
			array(
				'version'                  => LEAT_VERSION,
				'userId'                   => $user_id,
				'siteLanguage'             => get_bloginfo( 'language' ),
				'storeApiNonce'            => wp_create_nonce( 'wc_store_api' ),
				'wcStoreApiNonceTimestamp' => time(),
				'wpApiNonce'               => wp_create_nonce( 'wp_rest' ),
				'wcStoreApiUrl'            => get_rest_url( null, 'wc/store/v1' ),
			)
		);
	}
}
