<?php
/**
 * WooCommerce Coupon Manager
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\ValueObjects\RewardCouponOptions;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Formatters\VoucherFormatter;
use Leat\Infrastructure\Repositories\WPPromotionRuleRepository;
use Leat\Utils\Coupons;
use Leat\Utils\WPPromotionRuleUtils;
use Leat\Logger;

/**
 * Manages WooCommerce coupon operations for promotion vouchers.
 *
 * This service handles the creation and updating of WooCommerce coupons
 * based on promotion rule data and voucher information from the Leat API.
 *
 * @package Leat\Infrastructure\Services
 */
class WooCommerceCouponManager {

	/**
	 * The contact repository.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * The Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * The promotion rule repository.
	 *
	 * @var WPPromotionRuleRepository
	 */
	private $promotion_repository;

	/**
	 * The voucher formatter.
	 *
	 * @var VoucherFormatter
	 */
	private $voucher_formatter;

	/**
	 * Constructor.
	 *
	 * @param Logger                         $logger               The logger instance.
	 * @param LeatContactRepositoryInterface $contact_repository   The contact repository instance.
	 * @param WPPromotionRuleRepository      $promotion_repository The promotion rule repository instance.
	 * @param VoucherFormatter               $voucher_formatter    The voucher formatter instance.
	 */
	public function __construct(
		Logger $logger,
		LeatContactRepositoryInterface $contact_repository,
		WPPromotionRuleRepository $promotion_repository,
		VoucherFormatter $voucher_formatter
	) {
		$this->logger               = $logger;
		$this->contact_repository   = $contact_repository;
		$this->promotion_repository = $promotion_repository;
		$this->voucher_formatter    = $voucher_formatter;
	}

	/**
	 * Upsert a coupon for a promotion rule.
	 *
	 * @param array $formatted_rule The formatted promotion rule.
	 * @param array $voucher_data The voucher data.
	 */
	public function upsert_coupon_for_promotion_rule( $formatted_rule, $voucher_data ) {
		$coupon       = Coupons::find_or_create_coupon_by_code( $voucher_data['code'] );
		$contact_uuid = $voucher_data['contact_uuid'];
		$is_redeemed  = $voucher_data['is_redeemed'];

		try {
			/**
			 * Set a description so that it's easier to identify how the coupon was created.
			 */
			$coupon->set_description(
				sprintf(
					/* translators: %s: The promotion rule name */
					__( 'Leat Promotion Voucher: %s', 'leat-crm' ),
					$voucher_data['name']
				)
			);

			$coupon->update_meta_data( '_leat_contact_uuid', $contact_uuid );
			$coupon->update_meta_data( '_leat_voucher_uuid', $voucher_data['uuid'] );
			$coupon->update_meta_data( '_leat_promotion_uuid', $voucher_data['promotion']['uuid'] );
			$coupon->update_meta_data( '_leat_promotion_rule_id', $formatted_rule['id'] );

			/**
			 * Set the coupon individual use.
			 */
			if ( 'on' === $formatted_rule['individualUse']['value'] ) {
					$coupon->set_individual_use( true );
			} else {
				$coupon->set_individual_use( false );
			}

			// Each voucher can only be used once.
			$coupon->set_usage_limit( 1 );
			$coupon->set_usage_limit_per_user( 1 );

			/**
			 * Expiration date of the voucher.
			 *
			 * @var \DateTime|null
			 */
			$expiration_date = $voucher_data['expiration_date'] instanceof \DateTime ? $voucher_data['expiration_date'] : null;
			if ( $expiration_date ) {
				// UTC timestamp, or ISO 8601 DateTime. If the DateTime string has no timezone or offset, WordPress site timezone will be assumed. Null if there is no date.
				$coupon->set_date_expires( $expiration_date->getTimestamp() );
			}

			// Handle discount type and free shipping.
			if ( 'free_shipping' === $formatted_rule['discountType']['value'] ) {
				// For free shipping coupons, we don't set a discount type.
				// Just enable free shipping.
				$coupon->set_free_shipping( true );
			} else {
				// For percentage and fixed discounts, set the discount type.
				$discount_type = WPPromotionRuleUtils::get_discount_type( $formatted_rule['discountType']['value'] );
				if ( $discount_type ) {
					$coupon->set_discount_type( $discount_type );
				}

				// Set the discount amount.
				$discount_value = $formatted_rule['discountValue']['value'];
				if ( $discount_value ) {
					$coupon->set_amount( $discount_value );
				}
			}

			/**
			 * Assign a minimum purchase amount to the coupon.
			 */
			if ( isset( $formatted_rule['minimumPurchaseAmount'] )
				&& is_numeric( $formatted_rule['minimumPurchaseAmount']['value'] )
			) {
				$min_amount = floatval( $formatted_rule['minimumPurchaseAmount']['value'] );
				if ( $min_amount > 0 ) {
					$coupon->set_minimum_amount( $min_amount );
				}
			}

			if ( isset( $voucher_data['custom_attributes'] ) ) {
				foreach ( $voucher_data['custom_attributes'] as $key => $value ) {
					$coupon->update_meta_data( "_leat_custom_attribute_{$key}", $value );
				}
			}

			// Check if any products are selected.
			if ( isset( $formatted_rule['selectedProducts']['value'] ) ) {
				$coupon->set_product_ids( $formatted_rule['selectedProducts']['value'] );
			}

			// Handle contact-specific restrictions.
			if ( ! empty( $voucher_data['contact_uuid'] ) ) {
				$coupon->update_meta_data( '_leat_contact_uuid', $contact_uuid );
				$contact = $this->contact_repository->get_by_uuid( $contact_uuid );

				if ( ! $contact ) {
					$this->logger->error(
						'Contact not found for voucher ' . $voucher_data['code'],
						array(
							'voucher' => $voucher_data,
						)
					);

					return;
				}

				// Use billing_email if provided (e.g. voucher product purchase) so the restriction
				// matches the purchasing account rather than the Leat contact's primary email.
				if ( ! empty( $voucher_data['billing_email'] ) ) {
					$coupon->set_email_restrictions( array( $voucher_data['billing_email'] ) );
				} else {
					/**
					 * Silently create a new user, without sending notification emails.
					 *
					 * @var \WP_User|WP_Error
					 */
					$user = $this->contact_repository->find_or_create_wp_user_by_uuid( $contact['uuid'] );

					if ( ! $user ) {
						$this->logger->error( 'Failed to create user for voucher ' . $voucher_data['code'] );

						return;
					}

					$coupon->set_email_restrictions( array( $user->user_email ) );

					// If we have a wp user and the voucher is redeemed.
					if ( $is_redeemed ) {
						$coupon->set_used_by( array( $user->user_email ) );
					}
				}
			}

			/**
			 * Set the coupon status.
			 */
			$new_status = self::post_status_for_voucher( $voucher_data );

			// First save other coupon data.
			$coupon->save();

			/**
			 * Have to use wp_update_post, because $coupon->set_status() doesn't work ¯\_(ツ)_/¯.
			 */
			wp_update_post(
				array(
					'ID'          => $coupon->get_id(),
					'post_status' => $new_status,
				)
			);
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Failed to save coupon for voucher ' . $voucher_data['code'],
				array(
					'error'          => $th->getMessage(),
					'voucher_data'   => $voucher_data,
					'formatted_rule' => $formatted_rule,
				)
			);

			return;
		}
	}

	/**
	 * The post status a voucher's coupon gets: draft when the voucher can't be used, publish otherwise.
	 *
	 * A redeemed voucher is spent whatever its status says. An ACTIVE one that Leat already reports
	 * as redeemed must not be usable here again (see handle_voucher_redeemed_webhook()).
	 *
	 * @param array $voucher_data The voucher data.
	 * @return string
	 */
	private static function post_status_for_voucher( array $voucher_data ): string {
		if ( 'INACTIVE' === $voucher_data['status'] || 'DEACTIVATED' === $voucher_data['status'] || ! empty( $voucher_data['is_redeemed'] ) ) {
			return 'draft';
		}

		return 'publish';
	}

	/**
	 * Creates a WooCommerce coupon for a spend rule.
	 *
	 * @param  array       $formatted_spend_rule  The formatted spend rule data.
	 * @param  int|null    $user_id               Optional. The user ID to restrict the coupon to.
	 * @param  int|null    $selected_product_id   Optional resolved product or variation selected by the customer.
	 * @param  string|null $reward_reception_uuid Optional Leat reward reception that paid for this coupon.
	 * @param  int|null    $reward_credits        Optional credits the reward reception cost.
	 * @param  string|null $contact_uuid          Optional Leat contact whose credits paid for the reward.
	 * @return string The generated coupon code.
	 * @throws \RuntimeException When WooCommerce does not save the coupon.
	 */
	public function create_coupon_for_spend_rule( $formatted_spend_rule, $user_id, $selected_product_id = null, $reward_reception_uuid = null, $reward_credits = null, $contact_uuid = null ): string {
		$coupon_code = Coupons::generate_coupon_code();

		$existing_coupon = new \WC_Coupon( $coupon_code );

		if ( $existing_coupon ) {
			$coupon_code = Coupons::generate_coupon_code();
		}

		$rule_amount                 = $formatted_spend_rule['discountValue']['value'];
		$rule_limit_usage_to_x_items = $formatted_spend_rule['limitUsageToXItems']['value'];
		$coupon_options              = RewardCouponOptions::from_rule( $formatted_spend_rule );

		$coupon = new \WC_Coupon();
		$coupon->set_code( strtoupper( $coupon_code ) );
		$coupon->set_description( 'Leat Spend Rule: ' . $formatted_spend_rule['title']['value'] );
		$coupon->set_usage_limit( 1 );
		// A reward that may be combined with other discounts drops individual use;
		// RewardCouponRestrictions keeps out the discounts it doesn't allow.
		$coupon->set_individual_use( array() === $coupon_options['combines_with'] );

		$coupon->add_meta_data( '_leat_spend_rule_coupon', 'true', true );
		$coupon->add_meta_data( WCCoupons::SPEND_RULE_ID, $formatted_spend_rule['id'], true );

		if ( $reward_reception_uuid ) {
			$coupon->add_meta_data( WCCoupons::REWARD_RECEPTION_UUID, $reward_reception_uuid, true );

			// Kept so a refund of the order that uses this coupon can return a share of the credits.
			if ( null !== $reward_credits && $reward_credits > 0 ) {
				$coupon->add_meta_data( WCCoupons::REWARD_RECEPTION_CREDITS, (string) (int) $reward_credits, true );
			}

			if ( is_string( $contact_uuid ) && '' !== $contact_uuid ) {
				$coupon->add_meta_data( WCCoupons::REWARD_RECEPTION_CONTACT_UUID, $contact_uuid, true );
			}
		}

		$discount_type = $formatted_spend_rule['discountType']['value'];

		if ( $user_id ) {
			$user       = get_user_by( 'id', $user_id );
			$user_email = $user->user_email;

			$coupon->add_meta_data( '_leat_user_id', $user_id, true );
			$coupon->set_email_restrictions( array( $user_email ) );
		}

		switch ( $formatted_spend_rule['type']['value'] ) {
			case 'FREE_PRODUCT':
				$coupon->set_amount( $rule_amount );

				if ( 'fixed' === $discount_type ) {
					$coupon->set_discount_type( 'fixed_product' );
				} else {
					$coupon->set_discount_type( 'percent' );
				}

				$eligible_product_ids = array_values(
					array_unique(
						array_filter(
							array_map( 'intval', (array) $formatted_spend_rule['selectedProducts']['value'] ),
							static function ( $product_id ) {
								return $product_id > 0;
							}
						)
					)
				);

				// Keep the products that were eligible when the customer spent
				// their credits. The active product_ids may later be narrowed to
				// one customer selection, while this immutable snapshot keeps
				// retries independent from subsequent spend-rule edits.
				$coupon->add_meta_data( WCCoupons::ELIGIBLE_PRODUCT_IDS, $eligible_product_ids, true );

				$product_ids = $selected_product_id
					? array( (int) $selected_product_id )
					: $eligible_product_ids;

				$coupon->set_product_ids( $product_ids );

				// A product reward represents exactly one item. The separate
				// category reward keeps its configurable item limit below.
				$coupon->set_limit_usage_to_x_items( 1 );

				break;
			case 'ORDER_DISCOUNT':
				$coupon->set_amount( $rule_amount );

				if ( 'fixed' === $discount_type ) {
					$coupon->set_discount_type( 'fixed_cart' );
				} else {
					$coupon->set_discount_type( 'percent' );
				}

				break;
			case 'FREE_SHIPPING':
				$coupon->set_discount_type( 'fixed_cart' );
				$coupon->set_amount( 0 );
				$coupon->set_free_shipping( true );

				break;
			case 'CATEGORY':
				$coupon->set_amount( $rule_amount );

				// Set product categories.
				if ( ! empty( $formatted_spend_rule['selectedCategories']['value'] ) ) {
					$coupon->set_product_categories( $formatted_spend_rule['selectedCategories']['value'] );
				}

				// Add limit usage to X items if set.
				if ( isset( $rule_limit_usage_to_x_items ) ) {
					$limit = $rule_limit_usage_to_x_items;

					if ( $limit ) {
						$coupon->set_limit_usage_to_x_items( intval( $limit ) );
					} else {
						// By default, always limit usage to 1 item.
						$coupon->set_limit_usage_to_x_items( 1 );
					}
				}

				break;
		}

		// Check for minimum purchase amount.
		if ( isset( $formatted_spend_rule['minimumPurchaseAmount'] )
			&& is_numeric( $formatted_spend_rule['minimumPurchaseAmount']['value'] )
		) {
			$min_amount = floatval( $formatted_spend_rule['minimumPurchaseAmount']['value'] );
			if ( $min_amount > 0 ) {
				$coupon->set_minimum_amount( $min_amount );
			}
		}

		$this->apply_reward_coupon_options( $coupon, $coupon_options );

		// WooCommerce doesn't throw when the insert fails. It passes the
		// WP_Error from wp_insert_post() to set_id(), which absint()s it to 1,
		// so save() reports post 1 for a coupon that doesn't exist. Only trust
		// the id when looking the code up again (case-insensitive) finds that
		// same coupon. The guard stops WooCommerce from writing the coupon's
		// meta onto post 1 in the meantime.
		$coupon_id = CouponInsertMetaGuard::save( $coupon );

		if ( $coupon_id <= 0
			|| 'shop_coupon' !== get_post_type( $coupon_id )
			|| (int) wc_get_coupon_id_by_code( $coupon_code ) !== $coupon_id
		) {
			// The guard keeps the coupon's meta off that bogus id. Should a
			// write still get through, remove the reception link, or the
			// saved-coupon lookup could hand out the post's own coupon instead
			// of returning the credits.
			if ( $coupon_id > 0 && $reward_reception_uuid ) {
				delete_post_meta( $coupon_id, WCCoupons::REWARD_RECEPTION_UUID, $reward_reception_uuid );
			}

			throw new \RuntimeException( 'WooCommerce did not save the spend rule coupon.' );
		}

		$this->logger->info(
			'Coupon created',
			array(
				'coupon_code'          => $coupon_code,
				'coupon'               => $coupon,
				'formatted_spend_rule' => $formatted_spend_rule,
			),
		);

		return $coupon_code;
	}

	/**
	 * Set the reward's expiry, combinations and minimum quantity on its coupon.
	 *
	 * Each is written only when the reward sets it, so a reward that keeps the defaults
	 * gets exactly the coupon it got before these options existed. Combinations and the
	 * minimum quantity are copied onto the coupon so later edits to the reward don't
	 * change a coupon a customer already paid credits for.
	 *
	 * @param \WC_Coupon $coupon  The coupon being created.
	 * @param array      $options RewardCouponOptions::from_rule() output.
	 * @return void
	 */
	private function apply_reward_coupon_options( \WC_Coupon $coupon, array $options ): void {
		if ( RewardCouponOptions::EXPIRY_NEVER !== $options['expiry_unit'] ) {
			// The site timezone, so months and years follow the merchant's calendar.
			$expires_at = RewardCouponOptions::expiry_timestamp( $options['expiry_unit'], $options['expiry_amount'], current_datetime() );

			if ( null !== $expires_at ) {
				$coupon->set_date_expires( $expires_at );
			}
		}

		if ( array() !== $options['combines_with'] ) {
			$coupon->add_meta_data( WCCoupons::COMBINES_WITH, $options['combines_with'], true );
		}

		if ( $options['minimum_quantity'] > 0 ) {
			$coupon->add_meta_data( WCCoupons::MINIMUM_QUANTITY, $options['minimum_quantity'], true );
		}
	}

	/**
	 * Find the spend rule coupon a reward reception paid for.
	 *
	 * Coupon creation can throw after the coupon is already saved. Callers
	 * check here before reversing the reception, so a customer never gets both
	 * the coupon and their credits back.
	 *
	 * @param  string $reward_reception_uuid The Leat reward reception UUID.
	 * @return string|null The coupon code, or null when no coupon was saved.
	 */
	public function find_spend_rule_coupon_code_by_reward_reception( string $reward_reception_uuid ): ?string {
		$coupon_ids = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only runs after a failed redemption.
				'meta_query'     => array(
					array(
						'key'   => WCCoupons::REWARD_RECEPTION_UUID,
						'value' => $reward_reception_uuid,
					),
				),
			)
		);

		if ( empty( $coupon_ids ) ) {
			return null;
		}

		$coupon_code = wc_get_coupon_code_by_id( (int) $coupon_ids[0] );

		return '' !== $coupon_code ? $coupon_code : null;
	}

	/**
	 * Handle voucher created webhook.
	 *
	 * @param array $voucher The voucher data from webhook.
	 */
	public function handle_voucher_created_webhook( $voucher ) {
		try {
			$voucher_data = $this->format_voucher_webhook( $voucher );

			$promotion_rule_uuid = isset( $voucher_data['promotion']['uuid'] ) ? $voucher_data['promotion']['uuid'] : null;

			if ( ! $promotion_rule_uuid ) {
				$this->logger->error(
					'Promotion rule not found for voucher ' . $voucher_data['code'],
					array(
						'voucher' => $voucher_data,
					)
				);

				return;
			}

			$formatted_promotion_rule = $this->promotion_repository->get_by_uuid( $promotion_rule_uuid );

			if ( ! $formatted_promotion_rule ) {
				$this->logger->error(
					'Promotion rule not found for voucher ' . $voucher_data['code'],
					array(
						'voucher' => $voucher_data,
					)
				);

				return;
			}

			$this->upsert_coupon_for_promotion_rule( $formatted_promotion_rule, $voucher_data );

			$this->logger->info( 'Created coupon for voucher ' . $voucher_data['code'] );
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Failed to create coupon for voucher ' . $voucher['code'],
				array(
					'error'   => $th->getMessage(),
					'voucher' => $voucher,
				)
			);
		}
	}

	/**
	 * Handle voucher updated webhook.
	 *
	 * @param array $data The webhook data.
	 */
	public function handle_voucher_updated_webhook( $data ) {
		try {
			// Extract voucher data from webhook payload.
			$voucher_data = isset( $data['voucher'] ) ? $data['voucher'] : $data;

			$coupon = Coupons::find_or_create_coupon_by_code( $voucher_data['code'] );

			$promotion_rule_uuid = $coupon->get_meta( '_leat_promotion_uuid' );

			if ( ! $promotion_rule_uuid ) {
				$this->logger->error( 'Promotion rule not found for voucher ' . $voucher_data['code'] );
				return;
			}

			$formatted_promotion_rule = $this->promotion_repository->get_by_uuid( $promotion_rule_uuid );
			$voucher_data             = $this->format_voucher_webhook( $voucher_data );

			$this->upsert_coupon_for_promotion_rule( $formatted_promotion_rule, $voucher_data );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Failed to update coupon for voucher ' . $voucher_data['code'],
				array(
					'error'   => $e->getMessage(),
					'voucher' => $voucher_data,
				)
			);
		}
	}

	/**
	 * When a voucher gets redeemed, we need to check if we have to disable the coupon.
	 * Because it could be used on this WooCommerce store or in a physical store (or other location).
	 *
	 * @param array $voucher The voucher data.
	 */
	public function handle_voucher_redeemed_webhook( $voucher ) {
		$this->logger->debug(
			'Voucher redeemed webhook processed',
			array(
				'voucher' => $voucher,
			)
		);

		try {
			$coupon        = Coupons::find_coupon_by_code( $voucher['code'] );
			$coupon_status = $coupon->get_status();

			if ( 'publish' === $coupon_status ) {
				$coupon->set_status( 'draft' );

				$contact_uuid = $coupon->get_meta( '_leat_contact_uuid' );

				if ( $contact_uuid ) {
					$user = $this->contact_repository->find_or_create_wp_user_by_uuid( $contact_uuid );
					if ( $user ) {
						$coupon->set_used_by( array( $user->user_email ) );
					}
				}

				$coupon->save();

				$this->logger->info( 'Coupon disabled for voucher ' . $voucher['code'] );
			}
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Failed to disable coupon for voucher ' . $voucher['code'],
				array(
					'error'   => $th->getMessage(),
					'voucher' => $voucher,
				)
			);
		}
	}

	/**
	 * Handle voucher deleted webhook.
	 *
	 * @param array $voucher The voucher data.
	 */
	public function handle_voucher_deleted_webhook( $voucher ) {
		try {
			$coupon = Coupons::find_coupon_by_code( $voucher['code'] );

			if ( $coupon ) {
				$coupon->delete();
			}

			$this->logger->info( 'Deleted coupon for voucher ' . $voucher['code'] );
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Failed to delete coupon for voucher ' . $voucher['code'],
				array(
					'error'   => $th->getMessage(),
					'voucher' => $voucher,
				)
			);
		}
	}

	/**
	 * Format voucher data from webhook payload into standardized structure.
	 *
	 * @param  array $voucher_data Raw voucher data from webhook.
	 * @return array Formatted voucher data
	 */
	private function format_voucher_webhook( $voucher_data ) {
		return array(
			'code'            => $voucher_data['code'],
			'uuid'            => $voucher_data['uuid'],
			'name'            => $voucher_data['name'],
			'status'          => $voucher_data['status'],
			'description'     => $voucher_data['description'] ?? '',
			'contact_uuid'    => isset( $voucher_data['contact'] ) ? $voucher_data['contact']['uuid'] : null,
			'expiration_date' => isset( $voucher_data['expiration_date'] ) ? new \DateTime( $voucher_data['expiration_date'] ) : null,
			'activation_date' => isset( $voucher_data['activation_date'] ) ? new \DateTime( $voucher_data['activation_date'] ) : null,
			'redeemed_at'     => isset( $voucher_data['redeemed_at'] ) ? new \DateTime( $voucher_data['redeemed_at'] ) : null,
			'is_redeemed'     => $voucher_data['is_redeemed'],
			'promotion'       => $voucher_data['promotion'],
		);
	}
}
