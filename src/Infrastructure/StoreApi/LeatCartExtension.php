<?php
/**
 * WooCommerce Store API Leat Cart Extension.
 *
 * Unified extension that provides both points and giftcard data to the cart.
 * This combines the functionality of PointsExtension and GiftcardExtension
 * to avoid namespace collision.
 *
 * @package Leat\Infrastructure\StoreApi
 */

namespace Leat\Infrastructure\StoreApi;

use Leat\Infrastructure\Repositories\LeatCreditReceptionRepository;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Repositories\WPVoucherRepository;
use Leat\Domain\Services\GiftcardTenderPoints;
use Leat\Domain\Services\OrderAmountCalculator;
use Leat\Logger;
use Leat\Application\Services\GiftcardManager;
use Leat\Application\Services\GiftcardProductService;
use Leat\Application\Services\GiftcardTenderHold;

/**
 * Unified Store API Cart Extension class.
 *
 * @since 1.5.8
 */
class LeatCartExtension {

	/**
	 * Transient prefix for a calculated credit count.
	 */
	private const CREDITS_CACHE_PREFIX = 'leat_pts_';

	/**
	 * How long a calculated credit count stays cached, in seconds.
	 */
	private const CREDITS_CACHE_TTL = 300;

	/**
	 * Transient set after a failed credit calculation. While it is present, no
	 * further calls are made.
	 */
	private const CREDITS_COOLDOWN_KEY = 'leat_pts_cooldown';

	/**
	 * How long to skip credit calculation after a failure, in seconds.
	 */
	private const CREDITS_COOLDOWN_TTL = 300;

	/**
	 * Request timeout for the credit calculation, in seconds. Deliberately well
	 * below the client default: this runs on every Store API cart response.
	 */
	private const CREDITS_TIMEOUT = 3;

	/**
	 * Transient prefix for the contact resolved for a cart.
	 */
	private const CONTACT_CACHE_PREFIX = 'leat_cart_contact_';

	/**
	 * How long a resolved contact stays cached, in seconds.
	 */
	private const CONTACT_CACHE_TTL = 300;

	/**
	 * How long a "no such contact" result stays cached, in seconds. Shorter than
	 * a hit: someone can join part-way through checkout, and they shouldn't keep
	 * being told to join for minutes afterwards.
	 */
	private const CONTACT_MISS_CACHE_TTL = 60;

	/**
	 * Transient prefix for the number of guest email lookups a client has made.
	 */
	private const GUEST_LOOKUP_COUNT_PREFIX = 'leat_cart_lookups_';

	/**
	 * How many uncached guest email lookups one client address may trigger per
	 * window. A shopper retypes an email a few times at most, so this is far above
	 * real use and far below what enumerating addresses needs.
	 */
	private const GUEST_LOOKUP_LIMIT = 60;

	/**
	 * Credit reception repository instance.
	 *
	 * @var LeatCreditReceptionRepository
	 */
	private $credit_reception_repository;

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Voucher repository instance.
	 *
	 * @var WPVoucherRepository
	 */
	private $wp_voucher_repository;

	/**
	 * Order amount calculator instance.
	 *
	 * @var OrderAmountCalculator
	 */
	private $order_amount_calculator;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Giftcard product service instance.
	 *
	 * @var GiftcardProductService
	 */
	private $giftcard_service;

	/**
	 * Constructor.
	 *
	 * @param LeatCreditReceptionRepository $credit_reception_repository Credit reception repository.
	 * @param LeatContactRepository         $leat_contact_repository Contact repository.
	 * @param WPVoucherRepository           $wp_voucher_repository Voucher repository.
	 * @param OrderAmountCalculator         $order_amount_calculator Order amount calculator.
	 * @param Logger                        $logger Logger instance.
	 * @param GiftcardProductService        $giftcard_service Giftcard product service.
	 */
	public function __construct(
		LeatCreditReceptionRepository $credit_reception_repository,
		LeatContactRepository $leat_contact_repository,
		WPVoucherRepository $wp_voucher_repository,
		OrderAmountCalculator $order_amount_calculator,
		Logger $logger,
		GiftcardProductService $giftcard_service
	) {
		$this->credit_reception_repository = $credit_reception_repository;
		$this->leat_contact_repository     = $leat_contact_repository;
		$this->wp_voucher_repository       = $wp_voucher_repository;
		$this->order_amount_calculator     = $order_amount_calculator;
		$this->logger                      = $logger;
		$this->giftcard_service            = $giftcard_service;
	}

	/**
	 * Initialize the extension.
	 *
	 * @return void
	 */
	public function init(): void {
		// Try to register immediately if function already exists.
		if ( function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			$this->register_store_api_extension();
		} else {
			// Register on woocommerce_blocks_loaded hook.
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_extension' ), 10 );
		}
	}

	/**
	 * Register the Store API extension.
	 *
	 * @return void
	 */
	public function register_store_api_extension(): void {
		// Check if WooCommerce Store API is available.
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		// Prevent double registration.
		static $registered = false;
		if ( $registered ) {
			return;
		}
		$registered = true;

		// Register the unified extension for the cart endpoint.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'leat',
				'data_callback'   => array( $this, 'get_cart_data' ),
				'schema_callback' => array( $this, 'get_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Get combined cart data (points + giftcard + voucher).
	 *
	 * @return array Array of cart extension data.
	 */
	public function get_cart_data(): array {
		// Merge points data, giftcard data, and voucher data.
		return array_merge(
			$this->get_points_data(),
			$this->get_giftcard_data(),
			$this->get_voucher_data()
		);
	}

	/**
	 * Get points data for the cart.
	 *
	 * Every Store API cart response goes through here, so the Leat call behind it
	 * is cached, skipped entirely when it cannot produce anything, and given a
	 * short timeout: the estimated credit count is a nice-to-have, and a slow or
	 * unreachable API must not hold up a customer's cart.
	 *
	 * @return array Array of points data.
	 */
	private function get_points_data(): array {
		try {
			// Get cart total.
			if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
				return $this->no_points_data();
			}

			// Not connected — nothing to calculate, and no request to make.
			$shop_uuid = get_option( 'leat_shop_uuid', null );
			if ( ! $shop_uuid ) {
				return $this->no_points_data();
			}

			// A customer whose role is excluded earns nothing on orders.
			if ( $this->order_amount_calculator->get_exclusions()->is_user_excluded( get_current_user_id() ) ) {
				return $this->no_points_data();
			}

			// Calculate cart total based on configured reward order parts, leaving out excluded products.
			$cart_total = $this->order_amount_calculator->calculate_for_cart( WC()->cart );

			// While gift cards earn when they're bought, what a gift card pays earns nothing (#320).
			if ( $this->order_amount_calculator->get_exclusions()->giftcards_earn_when_bought() ) {
				$cart_total = $this->after_gift_card_tender( WC()->cart, $cart_total );
			}

			// An empty (or fully discounted) cart earns nothing.
			if ( $cart_total <= 0 ) {
				return $this->no_points_data();
			}

			// A previous credit calculation failed. The API is unreachable or
			// erroring for the whole site, not for this cart, so every lookup
			// below is skipped until the cooldown expires rather than making
			// each cart request pay the timeout again.
			$in_cooldown = false !== get_transient( self::CREDITS_COOLDOWN_KEY );

			list( $contact_uuid, $is_known_contact ) = $this->resolve_cart_contact( $in_cooldown );

			$cache_key = self::CREDITS_CACHE_PREFIX . md5(
				$shop_uuid . '_' . number_format( $cart_total, 2, '.', '' ) . '_' . ( $contact_uuid ?? 'guest' )
			);

			$cached_credits = get_transient( $cache_key );
			if ( false !== $cached_credits ) {
				return array(
					'points'         => (int) $cached_credits,
					'error'          => null,
					'isKnownContact' => $is_known_contact,
				);
			}

			if ( $in_cooldown ) {
				return array(
					'points'         => 0,
					'error'          => null,
					'isKnownContact' => $is_known_contact,
				);
			}

			// Calculate credits using the credit reception repository.
			// Don't pass unit_name - let it default to 'purchase_amount'.
			$credits = $this->credit_reception_repository->calculate_credits(
				$cart_total,
				$contact_uuid,
				null,
				self::CREDITS_TIMEOUT
			);

			// If calculation failed, return 0 points and back off. The shop UUID
			// was checked above, so this is a real API failure.
			if ( false === $credits ) {
				set_transient( self::CREDITS_COOLDOWN_KEY, 1, self::CREDITS_COOLDOWN_TTL );

				return array(
					'points'         => 0,
					'error'          => null,
					'isKnownContact' => $is_known_contact,
				);
			}

			set_transient( $cache_key, (int) $credits, self::CREDITS_CACHE_TTL );

			return array(
				'points'         => (int) $credits,
				'error'          => null,
				'isKnownContact' => $is_known_contact,
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error calculating points in Store API extension',
				array(
					'error' => $e->getMessage(),
				)
			);

			return array(
				'points'         => 0,
				'error'          => $e->getMessage(),
				'isKnownContact' => false,
			);
		}
	}

	/**
	 * The points-earning cart amount with the applied gift cards' share taken off.
	 *
	 * The same rule as the Order (GiftcardTenderPoints): the cards pay every part of the cart
	 * total in proportion, so the earning amount loses the cards' share of it. The cards and
	 * the total they are taken from come from what GiftcardManager stored for this cart.
	 *
	 * @param \WC_Cart $cart   The cart.
	 * @param float    $amount The points-earning amount, before the gift cards.
	 * @return float
	 */
	private function after_gift_card_tender( $cart, float $amount ): float {
		$session = WC()->session;
		if ( ! $session ) {
			return $amount;
		}

		$tender = 0;
		foreach ( (array) $session->get( GiftcardManager::SESSION_CARDS, array() ) as $card ) {
			if ( is_array( $card ) ) {
				$tender += max( 0, (int) ( $card['amount_used'] ?? $card['amount'] ?? 0 ) );
			}
		}

		if ( $tender <= 0 ) {
			return $amount;
		}

		$stored = $session->get( GiftcardManager::SESSION_ORIGINAL_TOTAL );
		$base   = null !== $stored ? GiftcardTenderHold::cents( $stored ) : GiftcardTenderHold::cents( $cart->get_total( 'edit' ) ) + $tender;

		return GiftcardTenderPoints::after_tender( GiftcardTenderHold::cents( $amount ), $tender, $base ) / 100;
	}

	/**
	 * Resolve the Leat contact behind the current cart.
	 *
	 * Both branches end at the same `find-one-by email` API call, which ran
	 * uncached on every Store API cart response — including every checkout
	 * update, where a guest's billing email is present. The identity behind a
	 * cart doesn't change between requests, so the lookup is cached per user /
	 * per email; a resolved miss is cached too, so an unknown shopper doesn't
	 * re-ask on every request.
	 *
	 * A guest's email is whatever the visitor typed into the cart, so looking it
	 * up and reporting the result would let anyone test whether an address is a
	 * contact. It is therefore done only when "Only reward known contacts" needs
	 * that answer, and only a bounded number of times per client address.
	 *
	 * @param bool $in_cooldown Whether Leat calls are currently being skipped.
	 * @return array{0: string|null, 1: bool} The contact UUID (or null) and
	 *                                        whether a guest was recognised.
	 */
	private function resolve_cart_contact( bool $in_cooldown ): array {
		$user_id = get_current_user_id();

		if ( $user_id ) {
			$cache_key = self::CONTACT_CACHE_PREFIX . 'u_' . $user_id;
		} else {
			// Nothing but "Only reward known contacts" reads the answer for a guest.
			if ( 'on' !== get_option( 'leat_only_reward_known_contacts', 'off' ) ) {
				return array( null, false );
			}

			// Guest - check if their email exists in Leat.
			$billing_email = WC()->cart->get_customer()->get_billing_email();
			if ( empty( $billing_email ) ) {
				return array( null, false );
			}

			$cache_key = self::CONTACT_CACHE_PREFIX . 'e_' . md5( strtolower( $billing_email ) );
		}

		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return array( $cached['uuid'] ?? null, (bool) ( $cached['known'] ?? false ) );
		}

		if ( $in_cooldown ) {
			return array( null, false );
		}

		if ( ! $user_id && ! $this->reserve_guest_lookup() ) {
			return array( null, false );
		}

		$contact = $user_id
			? $this->leat_contact_repository->get_by_wp_id( (string) $user_id, false )
			: $this->leat_contact_repository->get_by_email( $billing_email );

		$contact_uuid = ( $contact && isset( $contact['uuid'] ) ) ? $contact['uuid'] : null;

		// Guest-only by design, not by omission: `isKnownContact` exists to drive
		// the "only reward known contacts" display, and that setting is enforced
		// guest-only server-side too — an authenticated checkout always
		// find-or-creates the contact (see OrderProcessor::get_contact_uuid).
		$is_known_contact = ! $user_id && null !== $contact_uuid;

		set_transient(
			$cache_key,
			array(
				'uuid'  => $contact_uuid,
				'known' => $is_known_contact,
			),
			null === $contact_uuid ? self::CONTACT_MISS_CACHE_TTL : self::CONTACT_CACHE_TTL
		);

		return array( $contact_uuid, $is_known_contact );
	}

	/**
	 * Count one uncached guest email lookup against the calling address.
	 *
	 * @return bool False when the address has used up its lookups for this window.
	 */
	private function reserve_guest_lookup(): bool {
		$key   = self::GUEST_LOOKUP_COUNT_PREFIX . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$count = (int) get_transient( $key );

		if ( $count >= self::GUEST_LOOKUP_LIMIT ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Forget the cached contact for a user and/or email.
	 *
	 * A miss is cached too, so anything that turns an unknown shopper into a
	 * known one - enrolling, for instance - has to say so, or the cart would
	 * keep inviting them to join for the rest of the cache window.
	 *
	 * @param int|null    $user_id The WordPress user ID, if any.
	 * @param string|null $email   The contact's email address, if known.
	 * @return void
	 */
	public static function forget_cart_contact( ?int $user_id = null, ?string $email = null ): void {
		if ( $user_id ) {
			delete_transient( self::CONTACT_CACHE_PREFIX . 'u_' . $user_id );
		}

		if ( ! empty( $email ) ) {
			delete_transient( self::CONTACT_CACHE_PREFIX . 'e_' . md5( strtolower( $email ) ) );
		}
	}

	/**
	 * The zero-points payload, for when no calculation can or should happen.
	 *
	 * @return array Array of points data.
	 */
	private function no_points_data(): array {
		return array(
			'points'         => 0,
			'error'          => null,
			'isKnownContact' => false,
		);
	}

	/**
	 * Get giftcard data for the cart.
	 *
	 * @return array Array of giftcard data.
	 */
	private function get_giftcard_data(): array {
		try {
			// 'has_giftcard' drives the checkout recipient fields, which personalized lines don't use.
			$needs_order_recipient = $this->giftcard_service->cart_needs_order_recipient();

			$show_send_date_field = $needs_order_recipient && $this->giftcard_service->is_scheduling_available_for_cart();

			return array(
				'has_giftcard'         => $needs_order_recipient,
				'show_send_date_field' => $show_send_date_field,
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error checking giftcard in Store API extension',
				array(
					'error' => $e->getMessage(),
				)
			);

			return array(
				'has_giftcard'         => false,
				'show_send_date_field' => false,
			);
		}
	}

	/**
	 * Get voucher data for the cart.
	 *
	 * @return array Array of voucher data.
	 */
	private function get_voucher_data(): array {
		try {
			$has_voucher = false;

			if ( function_exists( 'WC' ) && WC()->cart ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$product_id = $cart_item['product_id'];
					if ( $this->wp_voucher_repository->get_promotion_uuid_for_product( $product_id ) ) {
						$has_voucher = true;
						break;
					}
				}
			}

			return array(
				'has_voucher' => $has_voucher,
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error checking voucher in Store API extension',
				array(
					'error' => $e->getMessage(),
				)
			);

			return array(
				'has_voucher' => false,
			);
		}
	}

	/**
	 * Define the schema for the combined cart data.
	 *
	 * @return array Schema definition.
	 */
	public function get_schema(): array {
		return array(
			'properties' => array(
				// Points fields.
				'points'               => array(
					'description' => __( 'Number of loyalty points that will be earned from this order', 'leat-crm' ),
					'type'        => 'integer',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				'error'                => array(
					'description' => __( 'Error message if points calculation failed', 'leat-crm' ),
					'type'        => array( 'string', 'null' ),
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				'isKnownContact'       => array(
					'description' => __( 'Whether the guest user is a known contact (has email in Leat)', 'leat-crm' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				// Giftcard fields.
				'has_giftcard'         => array(
					'description' => __( 'Whether the cart contains a gift card delivered through the checkout recipient fields', 'leat-crm' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				'show_send_date_field' => array(
					'description' => __( 'Whether the scheduled send-date field should be shown', 'leat-crm' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				// Voucher fields.
				'has_voucher'          => array(
					'description' => __( 'Whether the cart contains a voucher product', 'leat-crm' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
			),
		);
	}
}
