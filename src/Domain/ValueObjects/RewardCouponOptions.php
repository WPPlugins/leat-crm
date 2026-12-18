<?php
/**
 * Reward coupon options: expiry, combinations and minimum quantity.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * The options a spend rule (reward) sets on the coupon a customer gets when they redeem it.
 *
 * Pure: no WordPress or WooCommerce calls, so REST validation, coupon generation and
 * coupon validation share one definition of what is allowed.
 *
 * WooCommerce has one combination switch per coupon, individual use. Leat rewards follow
 * the Leat Shopify app instead: a reward names the kinds of discount it can be combined
 * with. Every coupon is put in one or more discount classes (see classify()), and two
 * coupons can share a cart only when each allows the other's classes. A reward that allows
 * none keeps individual use, as every reward coupon did before these options existed.
 *
 * @package Leat\Domain\ValueObjects
 */
final class RewardCouponOptions {

	public const EXPIRY_NEVER  = 'never';
	public const EXPIRY_DAYS   = 'days';
	public const EXPIRY_MONTHS = 'months';
	public const EXPIRY_YEARS  = 'years';

	/**
	 * The longest expiry per unit: ten years.
	 */
	public const MAX_EXPIRY_AMOUNT = array(
		self::EXPIRY_DAYS   => 3650,
		self::EXPIRY_MONTHS => 120,
		self::EXPIRY_YEARS  => 10,
	);

	public const CLASS_PRODUCT  = 'product';
	public const CLASS_ORDER    = 'order';
	public const CLASS_SHIPPING = 'shipping';

	/**
	 * Discount classes in display order.
	 */
	public const DISCOUNT_CLASSES = array( self::CLASS_PRODUCT, self::CLASS_ORDER, self::CLASS_SHIPPING );

	public const MAX_MINIMUM_QUANTITY = 10000;

	public const MAX_BUTTON_TEXT_LENGTH = 100;

	/**
	 * The discount classes a reward of this type may be combined with.
	 *
	 * A free shipping reward can't be combined with another shipping discount, as in Shopify.
	 *
	 * @param string|null $type The spend rule type.
	 * @return array<int, string>
	 */
	public static function combinable_classes( ?string $type ): array {
		if ( 'FREE_SHIPPING' === $type ) {
			return array( self::CLASS_PRODUCT, self::CLASS_ORDER );
		}

		return self::DISCOUNT_CLASSES;
	}

	/**
	 * Keep the known classes this reward type may combine with, deduplicated, in display order.
	 *
	 * @param mixed       $value Stored or requested classes.
	 * @param string|null $type  The spend rule type.
	 * @return array<int, string>
	 */
	public static function normalize_combines_with( $value, ?string $type ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$requested = array_map( 'strval', array_filter( $value, 'is_scalar' ) );

		return array_values( array_intersect( self::combinable_classes( $type ), $requested ) );
	}

	/**
	 * The coupon options a formatted spend rule sets, with defaults for rules saved before they existed.
	 *
	 * @param array $rule A formatted spend rule (WPSpendRuleFormatter shape).
	 * @return array{expiry_unit: string, expiry_amount: int, combines_with: array<int, string>, minimum_quantity: int}
	 */
	public static function from_rule( array $rule ): array {
		$type = isset( $rule['type']['value'] ) && is_string( $rule['type']['value'] ) ? $rule['type']['value'] : null;
		$unit = $rule['discountExpiryUnit']['value'] ?? self::EXPIRY_NEVER;

		return array(
			'expiry_unit'      => is_string( $unit ) && isset( self::MAX_EXPIRY_AMOUNT[ $unit ] ) ? $unit : self::EXPIRY_NEVER,
			'expiry_amount'    => self::to_int( $rule['discountExpiryAmount']['value'] ?? 0 ),
			'combines_with'    => self::normalize_combines_with( $rule['combinesWith']['value'] ?? array(), $type ),
			'minimum_quantity' => max( 0, self::to_int( $rule['minimumQuantity']['value'] ?? 0 ) ),
		);
	}

	/**
	 * When a coupon redeemed at $now expires, or null when it never does.
	 *
	 * Months and years are calendar arithmetic in $now's timezone (pass the site timezone),
	 * so a coupon redeemed on 31 January with a one month expiry expires on 3 March, as
	 * PHP's DateTime::modify() counts it.
	 *
	 * @param string             $unit   One of the EXPIRY_* units.
	 * @param int                $amount How many units after redemption.
	 * @param \DateTimeImmutable $now    The redemption time.
	 * @return int|null Unix timestamp.
	 */
	public static function expiry_timestamp( string $unit, int $amount, \DateTimeImmutable $now ): ?int {
		if ( ! isset( self::MAX_EXPIRY_AMOUNT[ $unit ] ) || $amount < 1 ) {
			return null;
		}

		$amount = min( $amount, self::MAX_EXPIRY_AMOUNT[ $unit ] );

		return $now->modify( sprintf( '+%d %s', $amount, $unit ) )->getTimestamp();
	}

	/**
	 * The discount classes a coupon belongs to, from its WooCommerce settings.
	 *
	 * - Free shipping with no amount: shipping only (how free shipping rewards are made).
	 * - A fixed product discount, or any coupon limited to products or categories: product.
	 * - Any other amount (fixed cart, unrestricted percentage, discount types added by
	 *   other plugins): order.
	 * - Free shipping with an amount belongs to shipping and to the class of its amount.
	 *
	 * @param string $discount_type      WooCommerce discount type.
	 * @param float  $amount             Coupon amount.
	 * @param bool   $free_shipping      Whether the coupon grants free shipping.
	 * @param bool   $limited_to_products Whether the coupon is limited to products or categories.
	 * @return array<int, string>
	 */
	public static function classify( string $discount_type, float $amount, bool $free_shipping, bool $limited_to_products ): array {
		$classes = array();

		if ( ! $free_shipping || $amount > 0 ) {
			$classes[] = ( 'fixed_product' === $discount_type || $limited_to_products ) ? self::CLASS_PRODUCT : self::CLASS_ORDER;
		}

		if ( $free_shipping ) {
			$classes[] = self::CLASS_SHIPPING;
		}

		return $classes;
	}

	/**
	 * Whether a coupon that allows $allowed may share a cart with a coupon in $classes.
	 *
	 * @param array<int, string> $allowed The classes one coupon may be combined with.
	 * @param array<int, string> $classes The other coupon's classes.
	 * @return bool
	 */
	public static function allows( array $allowed, array $classes ): bool {
		return array() === array_diff( $classes, $allowed );
	}

	/**
	 * Validate the coupon option fields of a spend rule save request.
	 *
	 * Null means the field was not sent. Every value is checked here because WordPress skips
	 * its own schema checks for arguments that have a sanitize callback.
	 *
	 * A minimum quantity and a minimum purchase amount cannot both be set. A partial update
	 * that sends only one of them is checked against the other's stored value, so the pair
	 * can never end up both set. A request that sends neither leaves them as stored.
	 *
	 * @param array       $params Request values keyed by REST parameter name.
	 * @param string|null $type   The rule type after the save.
	 * @param array       $stored The rule's stored minimumQuantity and minimumPurchaseAmount, when updating.
	 * @return array<string, string> Error message per parameter; empty when valid.
	 */
	public static function validate_request( array $params, ?string $type, array $stored = array() ): array {
		$errors = array();
		$unit   = $params['discountExpiryUnit'] ?? null;
		$amount = $params['discountExpiryAmount'] ?? null;

		if ( null !== $unit && self::EXPIRY_NEVER !== $unit && ! ( is_string( $unit ) && isset( self::MAX_EXPIRY_AMOUNT[ $unit ] ) ) ) {
			$errors['discountExpiryUnit'] = __( 'Discount expiration must be never, days, months or years.', 'leat-crm' );
		}

		if ( null !== $amount && ! self::is_whole_number( $amount ) ) {
			$errors['discountExpiryAmount'] = __( 'Discount expiration must be a whole number.', 'leat-crm' );
		} elseif ( is_string( $unit ) && isset( self::MAX_EXPIRY_AMOUNT[ $unit ] ) ) {
			$max = self::MAX_EXPIRY_AMOUNT[ $unit ];

			if ( null === $amount || self::to_int( $amount ) < 1 || self::to_int( $amount ) > $max ) {
				$errors['discountExpiryAmount'] = sprintf(
					/* translators: 1: largest allowed number, 2: unit (days, months or years). */
					__( 'Discount expiration must be between 1 and %1$d %2$s.', 'leat-crm' ),
					$max,
					$unit
				);
			}
		}

		$combines_with = $params['combinesWith'] ?? null;

		if ( null !== $combines_with ) {
			if ( ! is_array( $combines_with ) ) {
				$errors['combinesWith'] = __( 'Combinations must be a list.', 'leat-crm' );
			} else {
				$allowed = self::combinable_classes( $type );

				foreach ( $combines_with as $class ) {
					if ( ! is_string( $class ) || ! in_array( $class, $allowed, true ) ) {
						$errors['combinesWith'] = 'FREE_SHIPPING' === $type && self::CLASS_SHIPPING === $class
							? __( 'A free shipping reward cannot be combined with shipping discounts.', 'leat-crm' )
							: __( 'Combinations can only be product, order or shipping discounts.', 'leat-crm' );
						break;
					}
				}
			}
		}

		$minimum_quantity = $params['minimumQuantity'] ?? null;

		if ( null !== $minimum_quantity
			&& ( ! self::is_whole_number( $minimum_quantity ) || self::to_int( $minimum_quantity ) < 0 || self::to_int( $minimum_quantity ) > self::MAX_MINIMUM_QUANTITY )
		) {
			$errors['minimumQuantity'] = sprintf(
				/* translators: %d: largest allowed quantity. */
				__( 'Minimum quantity must be a whole number between 0 and %d.', 'leat-crm' ),
				self::MAX_MINIMUM_QUANTITY
			);
		} elseif ( null !== $minimum_quantity || null !== ( $params['minimumPurchaseAmount'] ?? null ) ) {
			$quantity = $minimum_quantity ?? ( $stored['minimumQuantity'] ?? null );
			$purchase = $params['minimumPurchaseAmount'] ?? ( $stored['minimumPurchaseAmount'] ?? null );

			if ( is_numeric( $quantity ) && self::to_int( $quantity ) > 0 && is_numeric( $purchase ) && (float) $purchase > 0 ) {
				$errors['minimumQuantity'] = __( 'Choose either a minimum purchase amount or a minimum quantity of items, not both.', 'leat-crm' );
			}
		}

		$button_text = $params['buttonText'] ?? null;

		if ( null !== $button_text ) {
			$texts = is_array( $button_text ) ? $button_text : array( $button_text );

			foreach ( $texts as $text ) {
				if ( ! is_string( $text ) ) {
					$errors['buttonText'] = __( 'Button text must be text.', 'leat-crm' );
					break;
				}

				$length = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );

				if ( $length > self::MAX_BUTTON_TEXT_LENGTH ) {
					$errors['buttonText'] = sprintf(
						/* translators: %d: largest allowed number of characters. */
						__( 'Button text can be at most %d characters.', 'leat-crm' ),
						self::MAX_BUTTON_TEXT_LENGTH
					);
					break;
				}
			}
		}

		return $errors;
	}

	/**
	 * Whether a request value is a whole number (an int, or a numeric string or float without a fraction).
	 *
	 * @param mixed $value The value.
	 * @return bool
	 */
	private static function is_whole_number( $value ): bool {
		if ( is_int( $value ) ) {
			return true;
		}

		if ( is_bool( $value ) || ! is_numeric( $value ) ) {
			return false;
		}

		return floor( (float) $value ) === (float) $value;
	}

	/**
	 * Cast a stored or requested number to int.
	 *
	 * @param mixed $value The value.
	 * @return int
	 */
	private static function to_int( $value ): int {
		return is_numeric( $value ) ? (int) $value : 0;
	}
}
