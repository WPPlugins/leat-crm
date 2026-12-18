<?php
/**
 * Coupons utility class.
 *
 * @package Leat\Utils
 */

namespace Leat\Utils;

/**
 * Common Helper class.
 */
class Coupons {

	/**
	 * Find or create a coupon.
	 *
	 * @param  string $voucher_code The coupon code to find or create.
	 * @return \WC_Coupon
	 */
	public static function find_or_create_coupon_by_code( $voucher_code ) {
		// Try to load existing coupon.
		$coupon = new \WC_Coupon( $voucher_code );

		// If coupon exists (has an ID), return it.
		if ( $coupon->get_id() ) {
			return $coupon;
		}

		// Coupon doesn't exist, create new one with the code set.
		$coupon = new \WC_Coupon();
		$coupon->set_code( strtoupper( $voucher_code ) );

		return $coupon;
	}

	/**
	 * Find a coupon by its code.
	 *
	 * @param  string $voucher_code The coupon code to find.
	 * @return \WC_Coupon
	 */
	public static function find_coupon_by_code( $voucher_code ) {
		return new \WC_Coupon( $voucher_code );
	}

	/**
	 * Generate a random coupon code.
	 *
	 * @return string
	 */
	public static function generate_coupon_code() {
		$chars  = apply_filters( 'leat_wc_coupon_code_generator_characters', 'ABCDEFGHJKMNPQRSTUVWXYZ23456789' );
		$length = apply_filters( 'leat_wc_coupon_code_generator_character_length', 8 );

		return substr( str_shuffle( $chars ), 0, $length );
	}

	/**
	 * Whether a coupon is reserved for exactly this email address.
	 *
	 * The customer_email meta is searched with a LIKE, so a shorter address matches the
	 * coupon of every longer address containing it. This is the exact, case-insensitive
	 * check that keeps only the real owner. When a user ID is given, a coupon that
	 * records a different Leat owner (_leat_user_id) is refused too, whatever email the
	 * caller presents.
	 *
	 * @param  \WC_Coupon $coupon  The coupon to check.
	 * @param  string     $email   The email address the coupon must be restricted to.
	 * @param  int|null   $user_id Optional. The WordPress user the coupon must belong to.
	 * @return bool
	 */
	public static function is_reserved_for( $coupon, string $email, ?int $user_id = null ): bool {
		$restrictions = array_map( 'strtolower', array_map( 'strval', (array) $coupon->get_email_restrictions() ) );

		if ( ! in_array( strtolower( trim( $email ) ), $restrictions, true ) ) {
			return false;
		}

		if ( null !== $user_id ) {
			$owner_id = (int) $coupon->get_meta( '_leat_user_id', true );

			if ( $owner_id && $owner_id !== $user_id ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Find coupons by email. Unfortunately, WooCommerce doesn't store the email in the coupon meta table, so we have to use this workaround.
	 *
	 * @param  string $email The email address to search coupons for.
	 * @return array<\WC_Coupon> The list of coupons found.
	 */
	public static function find_coupons_by_email( $email ) {
		global $wpdb;

		$coupon_codes = array();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$coupon_codes = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.post_name
                FROM {$wpdb->prefix}posts p
                INNER JOIN {$wpdb->prefix}postmeta pm2
                    ON p.ID = pm2.post_id
                WHERE p.post_type = 'shop_coupon'
                    AND p.post_status = 'publish'
                    AND pm2.meta_key = 'customer_email'
                    AND pm2.meta_value LIKE %s
                ORDER BY p.post_name DESC",
				'%' . $wpdb->esc_like( $email ) . '%'
			)
		);

		$coupons = array_filter(
			array_map(
				function ( $code ) {
					try {
						return new \WC_Coupon( $code );
					} catch ( \Exception $e ) {
						return null;
					}
				},
				$coupon_codes
			)
		);

		// The LIKE above is only a prefilter: keep the coupons restricted to exactly this address.
		return array_filter(
			$coupons,
			function ( $coupon ) use ( $email ) {
				return null !== $coupon && self::is_reserved_for( $coupon, $email );
			}
		);
	}

	/**
	 * Whether a coupon found through an email address may be listed for this user.
	 *
	 * The email is only a lookup key: the account email is verified, but the billing email is
	 * editable by the customer, so it never proves identity on its own.
	 *
	 * 1. A coupon that records a Leat owner (_leat_user_id) is listed for that user only.
	 * 2. Otherwise, a coupon that records its Leat contact (_leat_contact_uuid) is listed only
	 *    for the user whose cached Leat contact UUID equals it. A user with no cached UUID sees none.
	 * 3. Otherwise (no recorded owner) it is listed only when the matched email is the account email.
	 *
	 * @param  \WC_Coupon  $coupon       The coupon to check.
	 * @param  string      $matched_email The email the coupon was found by.
	 * @param  \WP_User    $user          The user the list is for.
	 * @param  string|null $contact_uuid The user's cached Leat contact UUID, if enrolled.
	 * @return bool
	 */
	public static function is_listable_for( $coupon, string $matched_email, \WP_User $user, ?string $contact_uuid ): bool {
		if ( ! self::is_reserved_for( $coupon, $matched_email, (int) $user->ID ) ) {
			return false;
		}

		// A recorded WordPress owner already decided it in is_reserved_for().
		if ( (int) $coupon->get_meta( '_leat_user_id', true ) ) {
			return true;
		}

		$coupon_uuid = strtolower( trim( (string) $coupon->get_meta( '_leat_contact_uuid', true ) ) );

		if ( '' !== $coupon_uuid ) {
			return null !== $contact_uuid && strtolower( trim( $contact_uuid ) ) === $coupon_uuid;
		}

		return strtolower( trim( $matched_email ) ) === strtolower( trim( (string) $user->user_email ) );
	}

	/**
	 * Get all valid coupons for a specific user.
	 *
	 * Searches by both the WP login email and the WooCommerce billing email (if different),
	 * so coupons restricted to a billing email are still found even when the account's
	 * login email differs. A coupon found only through the billing email is listed when it
	 * is bound to this user's Leat contact, see is_listable_for().
	 *
	 * @param  \WP_User    $user         WordPress user object.
	 * @param  string|null $contact_uuid The user's cached Leat contact UUID, if enrolled.
	 * @return array Array of valid coupon data
	 */
	public static function get_coupons_for_user( \WP_User $user, ?string $contact_uuid ): array {
		$emails_to_search = array( $user->user_email );

		// Also check the WooCommerce billing email if it differs from the login email.
		$billing_email = get_user_meta( $user->ID, 'billing_email', true );
		if ( ! empty( $billing_email ) && $billing_email !== $user->user_email ) {
			$emails_to_search[] = $billing_email;
		}

		$coupons  = array();
		$seen_ids = array();

		foreach ( $emails_to_search as $email ) {
			foreach ( self::find_coupons_by_email( $email ) as $coupon ) {
				if ( in_array( $coupon->get_id(), $seen_ids, true ) ) {
					continue;
				}

				if ( self::is_listable_for( $coupon, $email, $user, $contact_uuid ) && self::is_coupon_valid( $coupon, $user ) ) {
					$seen_ids[] = $coupon->get_id();
					$coupons[]  = array(
						'id'          => $coupon->get_id(),
						'code'        => $coupon->get_code(),
						'type'        => $coupon->get_discount_type(),
						'amount'      => $coupon->get_amount(),
						'expiry_date' => $coupon->get_date_expires() ?
							$coupon->get_date_expires()->format( 'Y-m-d' ) : null,
						'usage_count' => $coupon->get_usage_count(),
						'usage_limit' => $coupon->get_usage_limit( 'edit' ),
						'description' => $coupon->get_description(),
					);
				}
			}
		}

		return $coupons;
	}

	/**
	 * Check if a coupon is still valid.
	 *
	 * @param  \WC_Coupon $coupon WooCommerce coupon object.
	 * @param  \WP_User   $user   The WordPress user to check validity for.
	 * @return bool Whether the coupon is valid.
	 */
	private static function is_coupon_valid( \WC_Coupon $coupon, \WP_User $user ): bool {
		// Check if coupon is expired.
		$expiry_date = $coupon->get_date_expires();
		if ( $expiry_date && time() > $expiry_date->getTimestamp() ) {
			return false;
		}

		// Check usage limits.
		$usage_limit = $coupon->get_usage_limit( 'edit' );
		if ( $usage_limit && $coupon->get_usage_count() >= $usage_limit ) {
			return false;
		}

		// Skip if per user usage limit is reached.
		if ( $coupon->get_usage_limit_per_user() > 0 ) {
			$used_by          = $coupon->get_used_by();
			$user_usage_count = count(
				array_filter(
					$used_by,
					function ( $user_data ) use ( $user ) {
						return $user_data === $user->ID || $user_data === $user->user_email;
					}
				)
			);
			if ( $user_usage_count >= $coupon->get_usage_limit_per_user() ) {
				return false;
			}
		}

		return true;
	}
}
