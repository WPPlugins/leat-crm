<?php
/**
 * The Leat gift card WooCommerce product type.
 *
 * @package Leat\Infrastructure\WooCommerce
 */

namespace Leat\Infrastructure\WooCommerce;

use Leat\Application\Services\CustomAmountService;
use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCProducts;

/**
 * A digital Leat gift card: always virtual, priced by the amount the customer
 * chooses, bought through its own form on the product page.
 *
 * Only loaded once WooCommerce is (WooCommerce instantiates it through the
 * `woocommerce_product_class` filter).
 */
class GiftcardProduct extends \WC_Product {

	/**
	 * Product type.
	 *
	 * @return string
	 */
	public function get_type() {
		return WCProducts::GIFTCARD_TYPE;
	}

	/**
	 * Gift cards are delivered by email.
	 *
	 * @param string $context What the value is for.
	 * @return bool
	 */
	public function get_virtual( $context = 'view' ) {
		unset( $context );
		return true;
	}

	/**
	 * Nothing to download.
	 *
	 * @param string $context What the value is for.
	 * @return bool
	 */
	public function get_downloadable( $context = 'view' ) {
		unset( $context );
		return false;
	}

	/**
	 * Never shown as on sale; a promotional card shows its value in the price instead.
	 *
	 * WooCommerce's data store still asks with 'edit' when saving, to decide whether
	 * the stored price is the sale price, which for a promotional card it is.
	 *
	 * @param string $context What the value is for.
	 * @return bool
	 */
	public function is_on_sale( $context = 'view' ) {
		return 'view' === $context ? false : parent::is_on_sale( $context );
	}

	/**
	 * The amount (and recipient) is chosen on the product page.
	 *
	 * @return bool
	 */
	public function has_options() {
		return true;
	}

	/**
	 * Shop pages link to the product page rather than adding to cart.
	 *
	 * @return string
	 */
	public function add_to_cart_url() {
		return (string) apply_filters( 'woocommerce_product_add_to_cart_url', $this->get_permalink(), $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}

	/**
	 * Shop-page button text: the product page is where the amount and recipient are chosen.
	 *
	 * @return string
	 */
	public function add_to_cart_text() {
		$amounts = $this->get_amounts();
		if ( ! $this->is_purchasable() ) {
			$text = __( 'Read more', 'leat-crm' );
		} elseif ( null !== $amounts && GiftcardAmounts::MODE_FIXED === $amounts->mode() ) {
			// Nothing to choose but the recipient.
			$text = __( 'Buy gift card', 'leat-crm' );
		} else {
			$text = __( 'Choose amount', 'leat-crm' );
		}

		return (string) apply_filters( 'woocommerce_product_add_to_cart_text', $text, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}

	/**
	 * Single-product button text.
	 *
	 * @return string
	 */
	public function single_add_to_cart_text() {
		return (string) apply_filters( 'woocommerce_product_single_add_to_cart_text', __( 'Add to cart', 'leat-crm' ), $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}

	/**
	 * No ajax add-to-cart from shop pages: the amount is chosen on the product page.
	 *
	 * @param string $feature Feature name.
	 * @return bool
	 */
	public function supports( $feature ) {
		return 'ajax_add_to_cart' === $feature ? false : parent::supports( $feature );
	}

	/**
	 * The amounts this product sells.
	 *
	 * @return GiftcardAmounts|null Null when not configured.
	 */
	public function get_amounts(): ?GiftcardAmounts {
		return GiftcardAmounts::from_array( $this->get_meta( GiftcardAmounts::META_KEY, true ) );
	}

	/**
	 * Purchasable only with a Leat program and a valid amount configuration.
	 *
	 * @return bool
	 */
	public function is_purchasable() {
		$amounts     = $this->get_amounts();
		$purchasable = $this->exists()
			&& ( 'publish' === $this->get_status() || current_user_can( 'edit_post', $this->get_id() ) )
			&& '' !== (string) $this->get_meta( '_leat_giftcard_program_uuid', true )
			&& null !== $amounts
			&& null === $amounts->problem();

		return (bool) apply_filters( 'woocommerce_is_purchasable', $purchasable, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}

	/**
	 * "€25" for a fixed amount, "€10 – €100" or "From €10" for presets and custom ranges.
	 *
	 * @param string $deprecated Unused, kept for the parent signature.
	 * @return string
	 */
	public function get_price_html( $deprecated = '' ) {
		unset( $deprecated );

		$amounts = $this->get_amounts();
		if ( null === $amounts || null !== $amounts->problem() ) {
			return (string) apply_filters( 'woocommerce_get_price_html', '', $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
		}

		$html = CustomAmountService::price_html( $amounts );

		if ( $amounts->is_promotional() ) {
			$html .= ' <small class="leat-giftcard-face-value">' . sprintf(
				/* translators: %s: gift card face value */
				esc_html__( 'for a %s gift card', 'leat-crm' ),
				wc_price( $amounts->fixed_face() / 100 )
			) . '</small>';
		}

		return (string) apply_filters( 'woocommerce_get_price_html', $html, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}
}
