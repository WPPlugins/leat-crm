<?php
/**
 * Store-wide loyalty exclusions.
 *
 * @package Leat\Domain\Services
 */

namespace Leat\Domain\Services;

use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Settings;

/**
 * Which products, and which customers' orders, never earn points on orders.
 *
 * Leat works out an order's points itself, from the order lines the plugin sends
 * (verified on the TEST tenant 2026-11-03: dropping a line lowers the points,
 * changing `order_amount` alone does not). So an excluded product is left out of
 * the lines sent to Leat, and an order of a customer with an excluded role is not
 * sent for points at all.
 *
 * - A product is excluded when it is picked, or it is assigned to a picked
 *   category or to a subcategory of one (`wc_get_product_cat_ids()`, the rule
 *   WooCommerce coupons use). A variation follows its parent; picking a single
 *   variation excludes only that variation.
 * - A customer is excluded when their WordPress user has an excluded role.
 *   Guest orders have no role and are never excluded by it.
 * - Stored value never earns points (Chris, 2026-11-09 and 2026-11-10). That is a
 *   gift card (a Leat gift card product, or any product with a gift card program), a
 *   prepaid top-up and a voucher product. Each is recognised the way the plugin issues
 *   it, so a line earns unless it issues that value.
 * - Gift cards are the one opt-in exception (Chris, 2026-11-27, #320): with "Gift cards
 *   earn points" set to "When they're bought", a gift card line earns on what was paid
 *   for it, and the Order's Gift Card tender earns nothing instead (GiftcardTenderPoints).
 *   The default, "When they're spent", is the rule above. Prepaid top-ups and vouchers
 *   never earn, in either mode.
 *
 * Once an order is sent to Leat, the lines left out are recorded on it
 * (`SENT_EXCLUDED_META`, only when there are any), and so is "When they're bought"
 * (`SENT_GIFTCARD_POINTS_META`, only in that mode). Returns, order edits and the
 * order's own estimate use those records, not the settings as they are now, so
 * changing the settings later never changes how an earlier order is treated.
 * All settings empty means nothing is excluded and nothing is recorded.
 */
class LoyaltyExclusions {

	/**
	 * Setting: product IDs that never earn points.
	 */
	public const PRODUCTS_SETTING = 'loyalty_excluded_product_ids';

	/**
	 * Setting: product category IDs whose products never earn points.
	 */
	public const CATEGORIES_SETTING = 'loyalty_excluded_category_ids';

	/**
	 * Setting: WordPress roles whose orders never earn points.
	 */
	public const ROLES_SETTING = 'loyalty_excluded_roles';

	/**
	 * Setting: when gift cards earn points (GIFTCARDS_EARN_WHEN_*).
	 */
	public const GIFTCARD_POINTS_SETTING = 'giftcard_points_when';

	/**
	 * Gift cards earn when they're spent: a gift card line earns nothing, Gift Card tender earns. The default.
	 */
	public const GIFTCARDS_EARN_WHEN_SPENT = 'spent';

	/**
	 * Gift cards earn when they're bought: a gift card line earns, Gift Card tender earns nothing.
	 */
	public const GIFTCARDS_EARN_WHEN_BOUGHT = 'bought';

	/**
	 * Order meta: the order item IDs left out when the order was sent to Leat.
	 */
	public const SENT_EXCLUDED_META = '_leat_excluded_line_item_ids';

	/**
	 * Order meta: the order was sent while gift cards earned when bought, and what its Gift Card
	 * tender took off (`mode`, `tender`, `base`, `taken_off`, in cents). Absent: when spent.
	 */
	public const SENT_GIFTCARD_POINTS_META = '_leat_giftcard_points';

	/**
	 * Order meta: why an order was not sent for points (one of the REASON_* constants).
	 */
	public const SKIPPED_META = '_leat_points_excluded';

	/**
	 * The customer has an excluded role.
	 */
	public const REASON_ROLE = 'role';

	/**
	 * Every product in the order is excluded.
	 */
	public const REASON_PRODUCTS = 'products';

	/**
	 * Gift cards earn when they're bought, and the order's Gift Card tender paid all it would earn on.
	 */
	public const REASON_GIFTCARD_TENDER = 'giftcard_tender';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Category IDs per product ID, for this request.
	 *
	 * @var array<int, int[]>
	 */
	private $category_cache = array();

	/**
	 * Whether a product is a gift card, for this request ("product:variation" => bool).
	 *
	 * @var array<string, bool>
	 */
	private $giftcard_cache = array();

	/**
	 * The settings read so far, by setting ID.
	 *
	 * Each read of a setting rebuilds every setting definition, and the checks
	 * below run per order line and per cart line on every cart response, so each
	 * setting is read once per instance. Saving the settings clears this.
	 *
	 * @var array<string, array<int, int|string>>
	 */
	private $lists = array();

	/**
	 * Whether gift cards earn when they're bought, as read so far; null until read.
	 *
	 * @var bool|null
	 */
	private $giftcards_when_bought = null;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;

		if ( function_exists( 'add_action' ) ) {
			add_action( 'leat_settings_updated', array( $this, 'forget_settings' ) );
		}
	}

	/**
	 * Forget the settings read so far, so the next check reads them again.
	 *
	 * @return void
	 */
	public function forget_settings(): void {
		$this->lists                 = array();
		$this->giftcards_when_bought = null;
	}

	/**
	 * Whether gift cards earn points when they're bought, by the current settings.
	 *
	 * Only the exact "bought" value turns it on; anything else is the default, when they're spent.
	 *
	 * @return bool
	 */
	public function giftcards_earn_when_bought(): bool {
		if ( null === $this->giftcards_when_bought ) {
			$this->giftcards_when_bought = self::GIFTCARDS_EARN_WHEN_BOUGHT === $this->settings->get_setting_value_by_id( self::GIFTCARD_POINTS_SETTING );
		}

		return $this->giftcards_when_bought;
	}

	/**
	 * Whether gift cards earn when they're bought for this order.
	 *
	 * Before the order is sent to Leat: the current settings. After: what it was sent with,
	 * so an order sent before #320, or while gift cards earned when spent, stays that way.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public function giftcards_earn_when_bought_for( \WC_Order $order ): bool {
		return self::was_sent( $order ) ? null !== self::recorded_giftcard_points( $order ) : $this->giftcards_earn_when_bought();
	}

	/**
	 * The record of an order sent while gift cards earned when bought, or null.
	 *
	 * @param \WC_Order $order The order.
	 * @return array{mode: string, tender: int, base: int, taken_off: int}|null
	 */
	public static function recorded_giftcard_points( \WC_Order $order ): ?array {
		$record = $order->get_meta( self::SENT_GIFTCARD_POINTS_META );

		if ( ! is_array( $record ) || self::GIFTCARDS_EARN_WHEN_BOUGHT !== ( $record['mode'] ?? null ) ) {
			return null;
		}

		return array(
			'mode'      => self::GIFTCARDS_EARN_WHEN_BOUGHT,
			'tender'    => (int) ( $record['tender'] ?? 0 ),
			'base'      => (int) ( $record['base'] ?? 0 ),
			'taken_off' => (int) ( $record['taken_off'] ?? 0 ),
		);
	}

	/**
	 * Excluded product IDs.
	 *
	 * @return int[]
	 */
	public function product_ids(): array {
		if ( ! isset( $this->lists[ self::PRODUCTS_SETTING ] ) ) {
			$this->lists[ self::PRODUCTS_SETTING ] = self::normalize_ids( $this->settings->get_setting_value_by_id( self::PRODUCTS_SETTING ) );
		}

		/** Normalized to IDs above. @var int[] $ids */
		$ids = $this->lists[ self::PRODUCTS_SETTING ];

		return $ids;
	}

	/**
	 * Excluded product category IDs.
	 *
	 * @return int[]
	 */
	public function category_ids(): array {
		if ( ! isset( $this->lists[ self::CATEGORIES_SETTING ] ) ) {
			$this->lists[ self::CATEGORIES_SETTING ] = self::normalize_ids( $this->settings->get_setting_value_by_id( self::CATEGORIES_SETTING ) );
		}

		/** Normalized to IDs above. @var int[] $ids */
		$ids = $this->lists[ self::CATEGORIES_SETTING ];

		return $ids;
	}

	/**
	 * Excluded WordPress roles.
	 *
	 * @return string[]
	 */
	public function roles(): array {
		if ( ! isset( $this->lists[ self::ROLES_SETTING ] ) ) {
			$this->lists[ self::ROLES_SETTING ] = self::normalize_roles( $this->settings->get_setting_value_by_id( self::ROLES_SETTING ) );
		}

		/** Normalized to role keys above. @var string[] $roles */
		$roles = $this->lists[ self::ROLES_SETTING ];

		return $roles;
	}

	/**
	 * Whether a product is sold as a gift card: a Leat gift card product, or one with a gift card program.
	 *
	 * @param int $product_id   The product ID (the parent, for a variation).
	 * @param int $variation_id The variation ID, 0 for none.
	 * @return bool
	 */
	public function is_giftcard( int $product_id, int $variation_id = 0 ): bool {
		$key = $product_id . ':' . $variation_id;

		if ( ! isset( $this->giftcard_cache[ $key ] ) ) {
			$is_giftcard = false;

			foreach ( array_filter( array( $product_id, $variation_id ) ) as $id ) {
				$is_giftcard = $is_giftcard || '' !== (string) get_post_meta( $id, '_leat_giftcard_program_uuid', true );
			}

			$this->giftcard_cache[ $key ] = $is_giftcard || ( $product_id > 0 && has_term( WCProducts::GIFTCARD_TYPE, 'product_type', $product_id ) );
		}

		return $this->giftcard_cache[ $key ];
	}

	/**
	 * Whether a product tops up the buyer's prepaid balance.
	 *
	 * The flag is saved per variation, so a variation line reads the variation's own
	 * flag: a flag left on its parent issues no top-up, as in PrepaidProductService.
	 *
	 * @param int $product_id   The product ID (the parent, for a variation).
	 * @param int $variation_id The variation ID, 0 for none.
	 * @return bool
	 */
	public function is_prepaid_top_up( int $product_id, int $variation_id = 0 ): bool {
		$id = $variation_id > 0 ? $variation_id : $product_id;

		return 'yes' === get_post_meta( $id, WCOrders::IS_PREPAID_PRODUCT, true );
	}

	/**
	 * Whether a product is a voucher product: one with a Voucher Promotion picked.
	 *
	 * The promotion is set on the product, never on a variation, so a variation follows
	 * its parent. An ordinary product that also hands out a code counts too: nothing
	 * stored tells it apart from a product sold as a voucher.
	 *
	 * @param int $product_id The product ID (the parent, for a variation).
	 * @return bool
	 */
	public function is_voucher_product( int $product_id ): bool {
		return '' !== (string) get_post_meta( $product_id, '_leat_voucher_promotion_uuid', true );
	}

	/**
	 * Whether a product is excluded by the current settings, or is stored value.
	 *
	 * @param int       $product_id      The product ID (the parent, for a variation).
	 * @param int       $variation_id    The variation ID, 0 for none.
	 * @param bool|null $giftcards_earn  Whether gift cards earn (when bought); null reads the current settings.
	 * @return bool
	 */
	public function is_product_excluded( int $product_id, int $variation_id = 0, ?bool $giftcards_earn = null ): bool {
		$giftcards_earn = null === $giftcards_earn ? $this->giftcards_earn_when_bought() : $giftcards_earn;

		if (
			( ! $giftcards_earn && $this->is_giftcard( $product_id, $variation_id ) )
			|| $this->is_prepaid_top_up( $product_id, $variation_id )
			|| $this->is_voucher_product( $product_id )
		) {
			return true;
		}

		$product_ids  = $this->product_ids();
		$category_ids = $this->category_ids();

		if ( empty( $product_ids ) && empty( $category_ids ) ) {
			return false;
		}

		if ( array_intersect( array_filter( array( $product_id, $variation_id ) ), $product_ids ) ) {
			return true;
		}

		if ( empty( $category_ids ) || $product_id <= 0 ) {
			return false;
		}

		return (bool) array_intersect( $this->product_category_ids( $product_id ), $category_ids );
	}

	/**
	 * Whether a WooCommerce product (or variation) is excluded by the current settings.
	 *
	 * @param \WC_Product|mixed $product The product.
	 * @return bool
	 */
	public function is_wc_product_excluded( $product ): bool {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		$id        = (int) $product->get_id();
		$parent_id = (int) $product->get_parent_id();

		if ( $parent_id > 0 ) {
			return $this->is_product_excluded( $parent_id, $id );
		}

		return $this->is_product_excluded( $id ) || $this->sells_only_top_ups( $product );
	}

	/**
	 * The price to estimate a product's points from.
	 *
	 * A variable product's own price is its cheapest variation. When that one earns
	 * nothing, this is the cheapest variation that does.
	 *
	 * @param \WC_Product $product The product.
	 * @return string|float The price, as the product reports it.
	 */
	public function earning_price( \WC_Product $product ) {
		if ( $product instanceof \WC_Product_Variable ) {
			// WooCommerce sorts these cheapest first, and they hold only variations on sale.
			foreach ( $product->get_variation_prices( true )['price'] as $variation_id => $price ) {
				if ( ! $this->is_product_excluded( (int) $product->get_id(), (int) $variation_id ) ) {
					return $price;
				}
			}
		}

		return $product->get_price();
	}

	/**
	 * Whether every variation a customer can buy from a variable product is a prepaid top-up.
	 *
	 * The product page shows one estimate for the whole variable product, and the prepaid
	 * flag is saved per variation, so the product's own flag can't answer this.
	 *
	 * @param \WC_Product $product The product.
	 * @return bool False for any other product, and for one with no variation on sale.
	 */
	private function sells_only_top_ups( \WC_Product $product ): bool {
		if ( ! $product instanceof \WC_Product_Variable ) {
			return false;
		}

		$variation_ids = array_map( 'intval', $product->get_visible_children() );

		foreach ( $variation_ids as $variation_id ) {
			if ( ! $this->is_prepaid_top_up( (int) $product->get_id(), $variation_id ) ) {
				return false;
			}
		}

		return ! empty( $variation_ids );
	}

	/**
	 * Whether an order line's product is excluded by the current settings.
	 *
	 * Reads IDs from the line, so it works for a product deleted since.
	 *
	 * @param \WC_Order_Item_Product|mixed $item           The order line.
	 * @param bool|null                    $giftcards_earn Whether gift cards earn (when bought); null reads the current settings.
	 * @return bool
	 */
	public function is_item_excluded( $item, ?bool $giftcards_earn = null ): bool {
		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return false;
		}

		return $this->is_product_excluded( (int) $item->get_product_id(), (int) $item->get_variation_id(), $giftcards_earn );
	}

	/**
	 * Whether a WordPress user has an excluded role. False for guests.
	 *
	 * @param int $user_id The user ID.
	 * @return bool
	 */
	public function is_user_excluded( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		$roles = $this->roles();

		if ( empty( $roles ) ) {
			return false;
		}

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return false;
		}

		return (bool) array_intersect( array_map( 'strval', (array) $user->roles ), $roles );
	}

	/**
	 * The order's lines excluded by the current settings.
	 *
	 * @param \WC_Order $order          The order.
	 * @param bool|null $giftcards_earn Whether gift cards earn (when bought); null reads the current settings.
	 * @return int[] Order item IDs.
	 */
	public function current_excluded_item_ids( \WC_Order $order, ?bool $giftcards_earn = null ): array {
		$ids = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( $this->is_item_excluded( $item, $giftcards_earn ) ) {
				$ids[] = (int) $item_id;
			}
		}

		return $ids;
	}

	/**
	 * The order's lines that do not earn points.
	 *
	 * Before the order is sent to Leat: the lines the current settings exclude.
	 * After: the lines left out when it was sent, plus lines added since that
	 * the current settings exclude (they were never sent, so they earn nothing).
	 * Whether a gift card added since is one of them follows what the order was
	 * sent with, not the current settings.
	 *
	 * @param \WC_Order $order The order.
	 * @return int[] Order item IDs.
	 */
	public function excluded_item_ids( \WC_Order $order ): array {
		if ( ! self::was_sent( $order ) ) {
			return $this->current_excluded_item_ids( $order );
		}

		$ids   = self::recorded_excluded_item_ids( $order );
		$uuids = $order->get_meta( '_leat_line_item_uuids' );

		if ( is_array( $uuids ) && ! empty( $uuids ) ) {
			foreach ( $this->current_excluded_item_ids( $order, $this->giftcards_earn_when_bought_for( $order ) ) as $item_id ) {
				if ( ! isset( $uuids[ $item_id ] ) && ! isset( $uuids[ (string) $item_id ] ) ) {
					$ids[] = $item_id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Why an order that was not sent to Leat yet must not be sent for points, if it must not.
	 *
	 * @param \WC_Order $order The order.
	 * @return string|null One of the REASON_* constants, or null when the order earns points.
	 */
	public function order_exclusion_reason( \WC_Order $order ): ?string {
		if ( $this->is_user_excluded( (int) $order->get_user_id() ) ) {
			return self::REASON_ROLE;
		}

		$lines    = 0;
		$excluded = 0;

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			++$lines;

			if ( $this->is_item_excluded( $item ) ) {
				++$excluded;
			}
		}

		if ( $lines > 0 && $lines === $excluded ) {
			return self::REASON_PRODUCTS;
		}

		return $this->giftcards_earn_when_bought() && $this->tender_leaves_nothing( $order ) ? self::REASON_GIFTCARD_TENDER : null;
	}

	/**
	 * Whether the order's Gift Card tender takes off everything Leat would score on it.
	 *
	 * Leat answers a Loyalty Order that scores nothing with a result that is not an award, which
	 * would leave the order looking unconfirmed, so such an order is not sent for points at all.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool False when the order has no Gift Card tender.
	 */
	private function tender_leaves_nothing( \WC_Order $order ): bool {
		$tender = GiftcardTenderPoints::tender_of( $order );

		if ( $tender['tender'] <= 0 ) {
			return false;
		}

		$parts      = GiftcardTenderPoints::scored_parts( $order, $this->current_excluded_item_ids( $order ) );
		$reductions = GiftcardTenderPoints::allocate( $parts, $tender['tender'], $tender['base'] );

		return array_sum( $parts ) - array_sum( $reductions ) <= 0;
	}

	/**
	 * Whether the order has been sent to Leat as a Loyalty Order.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	public static function was_sent( \WC_Order $order ): bool {
		return '' !== (string) $order->get_meta( '_leat_order_uuid' );
	}

	/**
	 * The order item IDs recorded as left out when the order was sent, and that Leat does not have.
	 *
	 * A line with a stored Loyalty Order line ID is in Leat whatever the record says
	 * (the Loyalty Order was created again, or Leat answered a lost create with the
	 * order it already had), so the record only counts for lines without one. When
	 * Leat sent back no line IDs at all, the record is all there is.
	 *
	 * @param \WC_Order $order The order.
	 * @return int[]
	 */
	public static function recorded_excluded_item_ids( \WC_Order $order ): array {
		$ids   = self::normalize_ids( $order->get_meta( self::SENT_EXCLUDED_META ) );
		$uuids = $order->get_meta( '_leat_line_item_uuids' );

		if ( empty( $ids ) || ! is_array( $uuids ) || empty( $uuids ) ) {
			return $ids;
		}

		return array_values(
			array_filter(
				$ids,
				static function ( $item_id ) use ( $uuids ) {
					return ! isset( $uuids[ $item_id ] ) && ! isset( $uuids[ (string) $item_id ] );
				}
			)
		);
	}

	/**
	 * A stored ID list as unique positive integers.
	 *
	 * Accepts an array, a JSON array or a comma-separated string; anything else is empty.
	 *
	 * @param mixed $value The stored value.
	 * @return int[]
	 */
	public static function normalize_ids( $value ): array {
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );
			$value   = is_array( $decoded ) ? $decoded : explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();

		foreach ( $value as $id ) {
			if ( is_int( $id ) || ( is_string( $id ) && ctype_digit( trim( $id ) ) ) ) {
				$id = (int) $id;

				if ( $id > 0 ) {
					$ids[ $id ] = $id;
				}
			}
		}

		return array_values( $ids );
	}

	/**
	 * A stored role setting as a list of role keys.
	 *
	 * The setting is a checkboxes map (`role => 'on'|'off'`, as an array or JSON);
	 * a plain list of role keys is accepted too.
	 *
	 * @param mixed $value The stored value.
	 * @return string[]
	 */
	public static function normalize_roles( $value ): array {
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );
			$value   = is_array( $decoded ) ? $decoded : array();
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$roles = array();

		foreach ( $value as $key => $state ) {
			$role = is_int( $key ) ? $state : ( 'on' === $state ? $key : null );

			if ( is_string( $role ) && '' !== $role ) {
				$roles[ $role ] = $role;
			}
		}

		return array_values( $roles );
	}

	/**
	 * A product's categories, including the parents of its categories.
	 *
	 * @param int $product_id The product ID.
	 * @return int[]
	 */
	private function product_category_ids( int $product_id ): array {
		if ( ! isset( $this->category_cache[ $product_id ] ) ) {
			$this->category_cache[ $product_id ] = function_exists( 'wc_get_product_cat_ids' )
				? array_map( 'intval', (array) wc_get_product_cat_ids( $product_id ) )
				: array();
		}

		return $this->category_cache[ $product_id ];
	}
}
