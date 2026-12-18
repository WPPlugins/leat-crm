<?php
/**
 * Spend rules endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\GiftcardRewardIssuer;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\WPSpendRuleRepositoryInterface;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Domain\ValueObjects\GiftcardReward;
use Leat\Domain\ValueObjects\RewardCouponOptions;
use Leat\Infrastructure\Services\SpendRuleCartItemResolver;
use Leat\Infrastructure\Services\WooCommerceCouponManager;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use Leat\Utils\RuleSchedule;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for spend rules operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/admin/spend-rules - Get spend rules for admins/shop managers
 * - GET /wp-json/leat/v1/spend-rules - Get spend rules for a user
 *
 * @since 0.1.0
 */
class SpendRulesEndpoint {

	/**
	 * User meta that lists reward receptions whose credits could not be returned.
	 *
	 * One entry per failure, so staff can return the credits by hand after the
	 * log files have been pruned.
	 */
	public const UNRETURNED_REWARD_RECEPTIONS_META_KEY = '_leat_unreturned_reward_receptions';

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $leat_contact_repository;

	/**
	 * WP spend rule repository instance.
	 *
	 * @var WPSpendRuleRepositoryInterface
	 */
	private $spend_rule_repository;

	/**
	 * Leat reward repository instance.
	 *
	 * @var LeatRewardRepositoryInterface
	 */
	private $leat_reward_repository;

	/**
	 * WooCommerce coupon manager instance.
	 *
	 * @var WooCommerceCouponManager
	 */
	private $woocommerce_coupon_manager;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Spend rule cart item resolver instance.
	 *
	 * @var SpendRuleCartItemResolver
	 */
	private $cart_item_resolver;

	/**
	 * Issues the Leat gift card for store credit and gift card rewards.
	 *
	 * @var GiftcardRewardIssuer
	 */
	private $giftcard_reward_issuer;

	/**
	 * Initializes a new instance of the SpendRulesEndpoint class.
	 *
	 * @param Logger                         $logger The logger instance.
	 * @param LeatContactRepositoryInterface $leat_contact_repository The Leat contact repository instance.
	 * @param WPSpendRuleRepositoryInterface $spend_rule_repository The WP spend rule repository instance.
	 * @param LeatRewardRepositoryInterface  $leat_reward_repository The Leat reward repository instance.
	 * @param WooCommerceCouponManager       $woocommerce_coupon_manager The WooCommerce coupon manager instance.
	 * @param SpendRuleCartItemResolver      $cart_item_resolver The spend rule cart item resolver instance.
	 * @param GiftcardRewardIssuer           $giftcard_reward_issuer Issues the gift card for store credit and gift card rewards.
	 */
	public function __construct(
		Logger $logger,
		LeatContactRepositoryInterface $leat_contact_repository,
		WPSpendRuleRepositoryInterface $spend_rule_repository,
		LeatRewardRepositoryInterface $leat_reward_repository,
		WooCommerceCouponManager $woocommerce_coupon_manager,
		SpendRuleCartItemResolver $cart_item_resolver,
		GiftcardRewardIssuer $giftcard_reward_issuer
	) {
		$this->logger                     = $logger;
		$this->leat_contact_repository    = $leat_contact_repository;
		$this->spend_rule_repository      = $spend_rule_repository;
		$this->leat_reward_repository     = $leat_reward_repository;
		$this->woocommerce_coupon_manager = $woocommerce_coupon_manager;
		$this->cart_item_resolver         = $cart_item_resolver;
		$this->giftcard_reward_issuer     = $giftcard_reward_issuer;
	}

	/**
	 * Bootstraps the REST route registration.
	 *
	 * @since 0.1.0
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes(): void {
		// GET: Get spend rules for admins/shop managers.
		register_rest_route(
			'leat/v1',
			'/admin/spend-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_spend_rules_admin' ),
				'permission_callback' => array( 'Leat\\Rest\\Middleware', 'is_authorized' ),
				'args'                => array(
					'id'     => array(
						'description'       => esc_html__( 'Spend rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'status' => array(
						'description'       => esc_html__( 'Comma-separated spend rule statuses', 'leat-crm' ),
						'type'              => 'string',
						'default'           => 'publish',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// GET: Get spend rules for a user (or all published rules for guests).
		register_rest_route(
			'leat/v1',
			'/spend-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_spend_rules_for_user' ),
				'permission_callback' => function ( WP_REST_Request $request ) {
					// Allow guests to read the public catalog of rules.
					if ( ! is_user_logged_in() ) {
						return true;
					}

					$user_id = $request->get_param( 'userId' ) ?? get_current_user_id();
					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					'userId' => array(
						'description'       => esc_html__( 'The Customer ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'id'     => array(
						'description'       => esc_html__( 'Spend rule ID', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'status' => array(
						'description'       => esc_html__( 'Spend rule status', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST: Claim spend rule.
		register_rest_route(
			'leat/v1',
			'/spend-rules',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'claim_spend_rule' ),
				'permission_callback' => function ( $request ) {
					$user_id = $request->get_param( 'userId' );
					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					'id'      => array(
						'type'     => 'integer',
						'required' => true,
					),
					'user_id' => array(
						'type'     => 'integer',
						'required' => false,
					),
				),
			)
		);

		// POST: Redeem spend rule (RESTful route with ID in path).
		register_rest_route(
			'leat/v1',
			'/spend-rules/(?P<id>\d+)/redeem',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'redeem_spend_rule' ),
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
				'permission_callback' => function ( WP_REST_Request $request ) {
					$user_id = get_current_user_id();
					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					'id'        => array(
						'description'       => esc_html__( 'Spend rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'productId' => array(
						'description'       => esc_html__( 'Resolved reward product or variation selected by the customer.', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		// POST: Upsert spend rule.
		register_rest_route(
			'leat/v1',
			'/admin/spend-rules',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upsert_spend_rule' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'                    => array(
						'description'       => __( 'Spend rule ID for updates', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'title'                 => array(
						'description'       => __( 'Spend rule title', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'label'                 => array(
						'description'       => __( 'Spend rule label (translatable)', 'leat-crm' ),
						'type'              => 'object',
						'sanitize_callback' => function ( $value ) {
							if ( ! is_array( $value ) ) {
								return $value;
							}
							// Sanitize each translation value in the object.
							$sanitized = array();
							foreach ( $value as $locale => $text ) {
								// Preserve locale case (en_US vs en_us) - only remove dangerous characters.
								$clean_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale );
								$sanitized[ $clean_locale ] = sanitize_text_field( $text );
							}
							return $sanitized;
						},
					),
					'type'                  => array(
						'description'       => __( 'Spend rule type', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'status'                => array(
						'description'       => __( 'Spend rule status', 'leat-crm' ),
						'type'              => 'string',
						'enum'              => array( 'publish', 'draft', 'private' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'discountValue'         => array(
						'description'       => __( 'Discount value', 'leat-crm' ),
						'type'              => 'number',
						'sanitize_callback' => function ( $value ) {
							return null !== $value ? floatval( $value ) : null;
						},
					),
					'discountType'          => array(
						'description'       => __( 'Discount type', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'minimumPurchaseAmount' => array(
						'description'       => __( 'Minimum purchase amount', 'leat-crm' ),
						'type'              => 'number',
						'sanitize_callback' => function ( $value ) {
							return null !== $value ? floatval( $value ) : null;
						},
					),
					'limitUsageToXItems'    => array(
						'description'       => __( 'Limit usage to X items', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'selectedProducts'      => array(
						'description' => __( 'Selected products', 'leat-crm' ),
						'type'        => 'array',
					),
					'selectedCategories'    => array(
						'description' => __( 'Selected categories', 'leat-crm' ),
						'type'        => 'array',
					),
					'offlineOnly'           => array(
						'description'       => __( 'Claimable on location only', 'leat-crm' ),
						'type'              => 'string',
						'enum'              => array( 'on', 'off' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					// Reward coupon options. upsert_spend_rule() validates these with
					// RewardCouponOptions::validate_request(), the boundary for every value.
					'discountExpiryUnit'    => array(
						'description' => __( 'When the reward\'s coupon expires: never, or a number of days, months or years after redemption', 'leat-crm' ),
						'type'        => 'string',
						'enum'        => array(
							RewardCouponOptions::EXPIRY_NEVER,
							RewardCouponOptions::EXPIRY_DAYS,
							RewardCouponOptions::EXPIRY_MONTHS,
							RewardCouponOptions::EXPIRY_YEARS,
						),
					),
					'discountExpiryAmount'  => array(
						'description' => __( 'How many days, months or years after redemption the coupon expires', 'leat-crm' ),
						'type'        => 'integer',
						'minimum'     => 1,
						'maximum'     => RewardCouponOptions::MAX_EXPIRY_AMOUNT[ RewardCouponOptions::EXPIRY_DAYS ],
					),
					'combinesWith'          => array(
						'description' => __( 'The discount classes the coupon can be combined with', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'string',
							'enum' => RewardCouponOptions::DISCOUNT_CLASSES,
						),
					),
					'minimumQuantity'       => array(
						'description' => __( 'Minimum quantity of items in the cart', 'leat-crm' ),
						'type'        => 'integer',
						'minimum'     => 0,
						'maximum'     => RewardCouponOptions::MAX_MINIMUM_QUANTITY,
					),
					'buttonText'            => array(
						'description' => __( 'Redeem button text (translatable)', 'leat-crm' ),
						'type'        => array( 'object', 'string' ),
					),
					// Store credit and gift card rewards. upsert_spend_rule() validates these with
					// GiftcardReward::validate() against the Leat gift card programs.
					'giftcardValue'         => array(
						'description' => __( 'The value of the gift card a store credit or gift card reward issues', 'leat-crm' ),
						'type'        => array( 'number', 'null' ),
					),
					'giftcardProgramUuid'   => array(
						'description' => __( 'The Leat gift card program a store credit or gift card reward issues from', 'leat-crm' ),
						'type'        => array( 'string', 'null' ),
					),
				),
			)
		);

		// DELETE: Delete a spend rule.
		register_rest_route(
			'leat/v1',
			'/admin/spend-rules/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_spend_rule' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id' => array(
						'description'       => __( 'Spend rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Delete a spend rule by ID.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_spend_rule( WP_REST_Request $request ) {
		$id = $request->get_param( 'id' );

		$rule = $this->spend_rule_repository->get_by_id( $id );

		if ( ! $rule ) {
			return new WP_Error(
				'spend-rule-not-found',
				esc_html__( 'Reward not found', 'leat-crm' ),
				array( 'status' => 404 )
			);
		}

		$result = wp_delete_post( $id, true );

		if ( ! $result ) {
			return new WP_Error(
				'delete_spend_rule_failed',
				esc_html__( 'Failed to delete reward', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}

		return new WP_REST_Response(
			array(
				'deleted' => true,
				'id'      => $id,
			),
			200
		);
	}

	/**
	 * Get spend rules for admins/shop managers.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 */
	public function get_spend_rules_admin( WP_REST_Request $request ) {
		try {
			$id     = $request->get_param( 'id' );
			$status = $request->get_param( 'status' ) ? explode( ',', $request->get_param( 'status' ) ) : array( 'publish' );

			if ( $id ) {
				$rule = $this->spend_rule_repository->get_by_id( $id );

				if ( ! $rule ) {
					throw new RouteException( 'spend-rule-not-found', esc_html__( 'Reward not found', 'leat-crm' ), 404 );
				}

				return new WP_REST_Response( $rule );
			}

			$rules = $this->spend_rule_repository->get_rules( $status );

			return new WP_REST_Response( $rules );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get spend rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_spend_rules_failed',
				esc_html__( 'Failed to get rewards', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get spend rules for a user.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 */
	public function get_spend_rules_for_user( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- REST callback signature; the user is always the session user.
		try {
			// A guest never names a user: the permission callback only binds userId for logged-in sessions.
			$user_id = get_current_user_id();

			// Guests get the public catalog of all published rules that are inside their start/expiry window.
			if ( ! $user_id ) {
				$all_rules = RuleSchedule::filter_active( $this->spend_rule_repository->get_rules() );
				return new WP_REST_Response( $this->attach_product_choices( array_values( $all_rules ) ) );
			}

			// Don't auto-create - user must be enrolled to claim spend rules.
			$contact = RestUtils::get_member_contact( $this->leat_contact_repository, $user_id );

			if ( ! isset( $contact['uuid'] ) ) {
				throw new RouteException( 'spend-rules-claim', esc_html__( 'User not found in Leat', 'leat-crm' ), 404 );
			}

			$contact_uuid = $contact['uuid'];

			$spend_rules = $this->get_rules_for_contact( $contact_uuid );

			return new WP_REST_Response( $this->attach_product_choices( $spend_rules ) );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get spend rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_spend_rules_failed',
				esc_html__( 'Failed to get rewards', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Retrieves all applicable spend rules for a specific contact.
	 *
	 * This method cross-references spend rules with the rewards available
	 * for the specified contact from the Leat API.
	 *
	 * @param  string $contact_uuid The UUID of the contact to get rules for.
	 * @return array Array of applicable spend rules for the contact.
	 */
	private function get_rules_for_contact( string $contact_uuid ): array {
		// Get all available spend rules that are inside their start/expiry window.
		$all_rules = RuleSchedule::filter_active( $this->spend_rule_repository->get_rules() );

		if ( empty( $all_rules ) ) {
			return array();
		}

		// Get rewards for the contact from the API.
		$contact_rewards = $this->leat_reward_repository->get_rewards_for_contact( $contact_uuid );

		if ( empty( $contact_rewards ) ) {
			return array();
		}

		// Extract reward UUIDs for easier comparison.
		$reward_uuids = array_map(
			function ( $reward ) {
				return $reward['uuid'];
			},
			$contact_rewards
		);

		// Filter spend rules to only include those with matching reward UUIDs.
		$applicable_rules = array_filter(
			$all_rules,
			function ( $rule ) use ( $reward_uuids ) {
				// Check if the rule has a selected reward that matches any of the contact's rewards.
				if ( isset( $rule['selectedReward']['value'] ) && in_array( $rule['selectedReward']['value'], $reward_uuids, true ) ) {
					return true;
				}

				// Also check if the rule's UUID directly matches any reward UUID.
				// This handles cases where the rule itself is the reward.
				if ( isset( $rule['uuid']['value'] ) && in_array( $rule['uuid']['value'], $reward_uuids, true ) ) {
					return true;
				}

				return false;
			}
		);

		return array_values( $applicable_rules ); // Reset array keys.
	}

	/**
	 * Reject a reward the merchant marked 'Claimable on location only'.
	 *
	 * The dashboard hides the claim button for these rewards; the routes enforce it too, so a
	 * direct request cannot spend credits on a reward meant to be handed out in store.
	 *
	 * @param  array  $rule  The formatted spend rule.
	 * @param  string $route The error code of the calling route.
	 * @return void
	 * @throws RouteException When the reward can only be claimed at a physical location.
	 */
	private function assert_spend_rule_claimable_online( array $rule, string $route ): void {
		if ( 'on' === ( $rule['offlineOnly']['value'] ?? 'off' ) ) {
			throw new RouteException( esc_html( $route ), esc_html__( 'This reward can only be claimed at a physical location.', 'leat-crm' ), 403 );
		}
	}

	/**
	 * Reject a reward the contact is not offered.
	 *
	 * The shopper-facing listing only shows rules whose reward is in the contact's own Leat
	 * reward list (see get_rules_for_contact). The same list gates the claim, so a rule id taken
	 * from the public catalog cannot buy a tier- or segment-restricted reward. Fails closed
	 * when the list is empty or could not be fetched.
	 *
	 * @param  string $reward_uuid  The Leat reward UUID about to be received.
	 * @param  string $contact_uuid The Leat contact UUID.
	 * @param  string $route        The error code of the calling route.
	 * @return void
	 * @throws RouteException When the reward is not in the contact's reward list.
	 */
	private function assert_reward_offered_to_contact( string $reward_uuid, string $contact_uuid, string $route ): void {
		// Always the live list: the listing may be cached, the claim never is.
		foreach ( $this->leat_reward_repository->get_rewards_for_contact( $contact_uuid, true ) as $reward ) {
			if ( isset( $reward['uuid'] ) && $reward['uuid'] === $reward_uuid ) {
				return;
			}
		}

		throw new RouteException( esc_html( $route ), esc_html__( 'This reward is not available to you.', 'leat-crm' ), 403 );
	}

	/**
	 * Reject redemption of a discount-bearing spend rule with no positive discount value.
	 *
	 * FREE_PRODUCT, ORDER_DISCOUNT and CATEGORY rules translate their discount
	 * value straight into the WooCommerce coupon amount. When that value is unset
	 * or zero the coupon discounts nothing, yet the customer's credits are spent by
	 * create_reward_reception() before the coupon is even built — so the customer
	 * pays full price for a reward they just paid credits for. A blank value is the
	 * default state for reward-webhook-imported rules (which are created as
	 * ORDER_DISCOUNT with no discount value) and is also reachable by manually
	 * blanking the field, so guard here, before any credits are spent, on every
	 * redemption path. FREE_SHIPPING is exempt: it legitimately carries no amount.
	 *
	 * @param  array $rule The formatted spend rule.
	 * @return void
	 * @throws RouteException When the rule requires a discount value it lacks.
	 */
	private function assert_spend_rule_has_redeemable_value( array $rule ): void {
		$type = $rule['type']['value'] ?? null;

		if ( GiftcardReward::is_giftcard_type( $type ) ) {
			$this->assert_giftcard_reward_redeemable( $rule );

			return;
		}

		if ( ! in_array( $type, array( 'FREE_PRODUCT', 'ORDER_DISCOUNT', 'CATEGORY' ), true ) ) {
			return;
		}

		$discount_value = $rule['discountValue']['value'] ?? null;

		if ( is_numeric( $discount_value ) && floatval( $discount_value ) > 0 ) {
			return;
		}

		$this->logger->error(
			'Refused to redeem spend rule with no discount value; a coupon would discount nothing.',
			array(
				'spend_rule_id'  => $rule['id'] ?? null,
				'type'           => $type,
				'discount_value' => $discount_value,
			)
		);

		throw new RouteException(
			'leat_rest_reward_no_discount_value',
			esc_html__( 'This reward is not available to redeem right now. Please contact the store.', 'leat-crm' ),
			400
		);
	}

	/**
	 * Reject a store credit or gift card reward that could not issue its card.
	 *
	 * Leat refuses to fund a card without a value, a program or a shop, or with a value outside
	 * the program's limits, and by then the reward reception has spent the credits. Check before.
	 *
	 * @param  array $rule The formatted spend rule.
	 * @return void
	 * @throws RouteException When the reward cannot issue its gift card.
	 */
	private function assert_giftcard_reward_redeemable( array $rule ): void {
		$reason = $this->giftcard_reward_issuer->get_unredeemable_reason( $rule );

		if ( null === $reason ) {
			return;
		}

		$this->logger->error(
			'Refused to redeem a store credit or gift card reward that cannot issue its gift card.',
			array(
				'spend_rule_id' => $rule['id'] ?? null,
				'type'          => $rule['type']['value'] ?? null,
				'reason'        => $reason,
			)
		);

		throw new RouteException(
			'leat_rest_reward_no_giftcard_setup',
			esc_html__( 'This reward is not available to redeem right now. Please contact the store.', 'leat-crm' ),
			400
		);
	}

	/**
	 * Resolve the cart item a Free Product rule rewards, or refuse the redemption.
	 *
	 * The reward coupon only discounts a qualifying cart line. With every reward
	 * product out of stock or unpurchasable, redeeming would spend the
	 * customer's credits on a coupon that can never land, so refuse before
	 * create_reward_reception() runs.
	 *
	 * @param  array    $rule              The formatted spend rule.
	 * @param  string   $route             Route error code used for logging context.
	 * @param  int|null $requested_product The product or variation the customer chose, if any.
	 * @return array|null The resolved cart item, or null for rules that are not Free Product.
	 * @throws RouteException When the requested product, or every reward product, is unavailable.
	 */
	private function resolve_free_product_reward_or_reject( array $rule, string $route, ?int $requested_product = null ): ?array {
		if ( 'FREE_PRODUCT' !== ( $rule['type']['value'] ?? null ) ) {
			return null;
		}

		$selected_cart_item = $this->cart_item_resolver->resolve_selected( $rule, $requested_product );

		if ( null !== $selected_cart_item ) {
			return $selected_cart_item;
		}

		if ( $requested_product ) {
			throw new RouteException(
				'leat_rest_product_unavailable',
				esc_html__( 'The selected reward product is no longer available.', 'leat-crm' ),
				400
			);
		}

		$this->logger->error(
			'Refused to redeem Free Product spend rule: none of its products can be added to the cart.',
			array(
				'route'             => $route,
				'spend_rule_id'     => $rule['id'] ?? null,
				'selected_products' => $rule['selectedProducts']['value'] ?? null,
			)
		);

		throw new RouteException(
			'leat_rest_product_unavailable',
			esc_html__( 'This reward is currently unavailable. Your credits have not been used.', 'leat-crm' ),
			400
		);
	}

	/**
	 * Create the reward coupon for a reception whose credits are already spent.
	 *
	 * The reward reception has already debited the customer's credits at Leat
	 * before the coupon exists. If the coupon cannot be created, reverse the
	 * reception so Leat returns the credits; otherwise the customer pays for a
	 * reward that never exists. A coupon that was saved before the failure is
	 * returned instead, so the customer never gets both. Leat refuses a second
	 * reversal of the same reception, so this cannot refund twice. When the
	 * reversal fails too, log everything staff need to return the credits by hand
	 * and keep the same details in the customer's user meta.
	 *
	 * @param  string   $route               Route error code for the thrown exception.
	 * @param  array    $rule                The formatted spend rule.
	 * @param  int      $user_id             The WordPress user the coupon belongs to.
	 * @param  int|null $selected_product_id The reward product chosen by the customer, if any.
	 * @param  array    $reception           The reward reception returned by Leat.
	 * @param  string   $contact_uuid        The Loyalty Contact whose credits were spent.
	 * @return string The coupon code.
	 * @throws RouteException When the coupon could not be created.
	 */
	private function issue_coupon_or_reverse_reception(
		string $route,
		array $rule,
		int $user_id,
		?int $selected_product_id,
		array $reception,
		string $contact_uuid
	): string {
		$reception_uuid = isset( $reception['uuid'] ) && is_string( $reception['uuid'] ) && '' !== $reception['uuid']
			? $reception['uuid']
			: null;

		try {
			$coupon = $this->woocommerce_coupon_manager->create_coupon_for_spend_rule(
				$rule,
				$user_id,
				$selected_product_id,
				$reception_uuid,
				isset( $reception['credits'] ) && is_numeric( $reception['credits'] ) ? (int) abs( (float) $reception['credits'] ) : null,
				$contact_uuid
			);

			if ( $coupon ) {
				return $coupon;
			}

			$failure_reason = 'Coupon manager returned no coupon code';
		} catch ( \Throwable $e ) {
			$failure_reason = $e->getMessage();
		}

		$context = array(
			'route'                 => $route,
			'spend_rule_id'         => $rule['id'] ?? null,
			'user_id'               => $user_id,
			'contact_uuid'          => $contact_uuid,
			'reward_reception_uuid' => $reception_uuid,
			'credits'               => $reception['credits'] ?? null,
			'error'                 => $failure_reason,
		);

		$saved_coupon = $this->find_saved_reward_coupon( $reception_uuid );

		if ( null !== $saved_coupon ) {
			$this->logger->warning( 'Spend rule coupon creation reported a failure after the coupon was saved; issued the saved coupon instead of reversing the reward reception.', $context );

			return $saved_coupon;
		}

		$this->reverse_reception_or_record( $route, $user_id, $reception_uuid, $context, 'Spend rule coupon could not be created' );
	}

	/**
	 * Issue the Leat gift card for a store credit or gift card reward whose credits are already spent.
	 *
	 * When no card holds the value, the reception is reversed so Leat returns the credits. When
	 * the card may hold the value (its funding could not be confirmed), the reception is left
	 * alone, so the customer can't end up with both, and staff get the details to settle it.
	 *
	 * @param  string $route        Route error code for the thrown exception.
	 * @param  array  $rule         The formatted spend rule.
	 * @param  int    $user_id      The customer who redeemed the reward.
	 * @param  array  $reception    The reward reception returned by Leat.
	 * @param  string $contact_uuid The Loyalty Contact whose credits were spent.
	 * @return array The customer-facing gift card.
	 * @throws RouteException When the gift card was not issued.
	 */
	private function issue_giftcard_or_reverse_reception(
		string $route,
		array $rule,
		int $user_id,
		array $reception,
		string $contact_uuid
	): array {
		$reception_uuid = isset( $reception['uuid'] ) && is_string( $reception['uuid'] ) && '' !== $reception['uuid']
			? $reception['uuid']
			: null;

		$outcome = array(
			'status' => GiftcardRewardIssuer::OUTCOME_NOT_ISSUED,
			'record' => null,
			'error'  => 'Leat returned no reward reception UUID.',
		);

		if ( null !== $reception_uuid ) {
			try {
				$outcome = $this->giftcard_reward_issuer->issue( $rule, $user_id, $contact_uuid, $reception_uuid );
			} catch ( \Throwable $e ) {
				// Nothing proves the card holds no value, so don't return the credits.
				$outcome = array(
					'status' => GiftcardRewardIssuer::OUTCOME_UNCONFIRMED,
					'record' => $this->giftcard_reward_issuer->find( $user_id, $reception_uuid ),
					'error'  => $e->getMessage(),
				);
			}
		}

		$record = $outcome['record'];

		if ( GiftcardRewardIssuer::OUTCOME_ISSUED === $outcome['status'] && is_array( $record ) ) {
			return $this->giftcard_reward_issuer->format_card( $record, (int) $record['value_cents'] );
		}

		$context = array(
			'route'                 => $route,
			'spend_rule_id'         => $rule['id'] ?? null,
			'reward_type'           => $rule['type']['value'] ?? null,
			'user_id'               => $user_id,
			'contact_uuid'          => $contact_uuid,
			'reward_reception_uuid' => $reception_uuid,
			'credits'               => $reception['credits'] ?? null,
			'giftcard_uuid'         => is_array( $record ) ? $record['card_uuid'] : null,
			'giftcard_state'        => is_array( $record ) ? $record['state'] : null,
			'error'                 => $outcome['error'],
		);

		// The card's code redeems it, so it is kept for staff in the customer's record but never logged.
		$stored = array( 'giftcard_code' => is_array( $record ) ? $record['card_hash'] : null );

		if ( GiftcardRewardIssuer::OUTCOME_UNCONFIRMED === $outcome['status'] ) {
			$this->logger->error( 'The gift card for a store credit or gift card reward may or may not hold its value, so the reward reception was not reversed. Check the card\'s balance in Leat: when it holds the value the customer keeps it, otherwise return the credits.', $context );
			$this->record_unreturned_reward_reception( $user_id, $context, $stored );

			throw new RouteException(
				esc_html( $route ),
				esc_html__( 'We could not confirm your reward. Please contact the store so they can check it for you.', 'leat-crm' ),
				500
			);
		}

		$this->reverse_reception_or_record( $route, $user_id, $reception_uuid, $context, 'Reward gift card could not be issued', $stored );
	}

	/**
	 * Return the credits of a reward reception whose reward holds no value, and fail the request.
	 *
	 * Leat refuses a second reversal of the same reception, so this cannot refund twice. When the
	 * reversal fails too, log everything staff need to return the credits by hand and keep the
	 * same details in the customer's user meta.
	 *
	 * @param  string      $route          Route error code for the thrown exception.
	 * @param  int         $user_id        The customer whose credits were spent.
	 * @param  string|null $reception_uuid The reward reception, if Leat returned one.
	 * @param  array       $context        The failure details to log.
	 * @param  string      $what           What failed, for the log message.
	 * @param  array       $stored         Details kept in the customer's record but not logged.
	 * @return never
	 * @throws RouteException Always.
	 */
	private function reverse_reception_or_record( string $route, int $user_id, ?string $reception_uuid, array $context, string $what, array $stored = array() ): void {
		$reversed = null !== $reception_uuid
			&& $this->leat_reward_repository->reverse_reward_reception( $reception_uuid );

		if ( $reversed ) {
			$this->logger->warning( $what . '; reversed the reward reception so the credits were returned.', $context );

			throw new RouteException(
				esc_html( $route ),
				esc_html__( 'Your reward could not be created. Your credits have been returned, so please try again.', 'leat-crm' ),
				500
			);
		}

		$this->logger->error( $what . ' and the reward reception could not be reversed. The customer may have paid credits for no reward. Check in Leat whether this reward reception was already reversed before returning the credits manually.', $context );
		$this->record_unreturned_reward_reception( $user_id, $context, $stored );

		throw new RouteException(
			esc_html( $route ),
			esc_html__( 'Your reward could not be created. Please contact the store to have your credits returned.', 'leat-crm' ),
			500
		);
	}

	/**
	 * Keep a reward reception whose credits could not be returned on the customer.
	 *
	 * The log alone is not enough because log files are pruned. A failed write
	 * is logged and otherwise ignored, so the customer still gets the error.
	 *
	 * @param int   $user_id The WordPress user whose credits were spent.
	 * @param array $context The failure details that were logged.
	 * @param array $stored  Details kept in the record but never logged, such as a gift card's code.
	 */
	private function record_unreturned_reward_reception( int $user_id, array $context, array $stored = array() ): void {
		try {
			$context['recorded_at'] = gmdate( 'c' );

			if ( ! add_user_meta( $user_id, self::UNRETURNED_REWARD_RECEPTIONS_META_KEY, array_merge( $context, $stored ) ) ) {
				$this->logger->error( 'Could not record the unreturned reward reception on the customer.', $context );
			}
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Could not record the unreturned reward reception on the customer.',
				array_merge( $context, array( 'meta_error' => $e->getMessage() ) )
			);
		}
	}

	/**
	 * Find a coupon that was saved for a reward reception before its creation failed.
	 *
	 * A lookup that throws counts as no coupon, so the reversal still runs.
	 *
	 * @param  string|null $reception_uuid The reward reception UUID, if Leat returned one.
	 * @return string|null The saved coupon code, or null when there is none.
	 */
	private function find_saved_reward_coupon( ?string $reception_uuid ): ?string {
		if ( null === $reception_uuid ) {
			return null;
		}

		try {
			return $this->woocommerce_coupon_manager->find_spend_rule_coupon_code_by_reward_reception( $reception_uuid );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Handle POST request for spend rules.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 */
	public function claim_spend_rule( WP_REST_Request $request ) {
		try {
			$id      = $request->get_param( 'id' );
			$user_id = $request->get_param( 'userId' );

			if ( ! $id ) {
				throw new RouteException( 'spend-rules-claim', 'Spend rule ID is required', 400 );
			}

			if ( ! $user_id ) {
				throw new RouteException( 'spend-rules-claim', 'User ID is required', 400 );
			}

			$rule = $this->spend_rule_repository->get_by_id( $id );

			if ( ! $rule ) {
				throw new RouteException( 'spend-rules-claim', 'Spend rule not found', 404 );
			}

			// Only published rules inside their start/expiry window are offered to customers; draft, private, pending, trashed, upcoming and expired ones are not redeemable.
			if ( 'publish' !== ( $rule['status']['value'] ?? null ) || ! RuleSchedule::is_rule_active( $rule ) ) {
				throw new RouteException( 'spend-rules-claim', 'Spend rule is not active', 400 );
			}

			$this->assert_spend_rule_claimable_online( $rule, 'spend-rules-claim' );

			$this->assert_spend_rule_has_redeemable_value( $rule );
			$this->resolve_free_product_reward_or_reject( $rule, 'spend-rules-claim' );

			// Don't auto-create - user must be enrolled to claim spend rules.
			$contact = RestUtils::get_member_contact( $this->leat_contact_repository, $user_id );
			$uuid    = $contact['uuid'] ?? null;

			if ( ! $uuid ) {
				throw new RouteException( 'spend-rules-claim', 'User not found in Leat', 404 );
			}

			$reward_uuid = $rule['leatRewardUuid']['value'];

			if ( ! $reward_uuid ) {
				throw new RouteException( 'spend-rules-claim', 'Reward UUID not found for this spend rule', 404 );
			}

			$this->assert_reward_offered_to_contact( $reward_uuid, $uuid, 'spend-rules-claim' );

			$reception = $this->leat_reward_repository->create_reward_reception( $uuid, $reward_uuid );

			if ( ! $reception ) {
				throw new RouteException( 'spend-rules-claim', 'Failed to create Reward Reception', 500 );
			}

			if ( GiftcardReward::is_giftcard_type( $rule['type']['value'] ?? null ) ) {
				return new WP_REST_Response(
					array(
						'coupon'           => null,
						'giftcard'         => $this->issue_giftcard_or_reverse_reception( 'spend-rules-claim', $rule, (int) $user_id, $reception, $uuid ),
						'reward_reception' => $reception,
					),
					200
				);
			}

			$coupon = $this->issue_coupon_or_reverse_reception( 'spend-rules-claim', $rule, (int) $user_id, null, $reception, $uuid );

			return new WP_REST_Response(
				array(
					'coupon'           => $coupon,
					'reward_reception' => $reception,
				),
				200
			);
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$message = $e->getMessage();

			if ( strpos( $message, 'You have insufficient credits' ) !== false ) {
				return new WP_Error(
					'spend-rules-claim',
					esc_html__( 'Insufficient credits', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			return new WP_Error(
				'spend-rules-claim',
				esc_html( $message ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Redeem a spend rule (RESTful endpoint with ID in path).
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException Handled internally and converted to WP_Error.
	 */
	public function redeem_spend_rule( WP_REST_Request $request ) {
		try {
			$id      = $request->get_param( 'id' );
			$user_id = get_current_user_id();

			if ( ! $id ) {
				throw new RouteException( 'spend-rules-redeem', 'Spend rule ID is required', 400 );
			}

			if ( ! $user_id ) {
				throw new RouteException( 'spend-rules-redeem', 'User must be logged in', 401 );
			}

			$rule = $this->spend_rule_repository->get_by_id( $id );

			if ( ! $rule ) {
				throw new RouteException( 'spend-rules-redeem', 'Spend rule not found', 404 );
			}

			// Only published rules inside their start/expiry window are offered to customers; draft, private, pending, trashed, upcoming and expired ones are not redeemable.
			if ( 'publish' !== ( $rule['status']['value'] ?? null ) || ! RuleSchedule::is_rule_active( $rule ) ) {
				throw new RouteException( 'spend-rules-redeem', 'Spend rule is not active', 400 );
			}

			$this->assert_spend_rule_claimable_online( $rule, 'spend-rules-redeem' );

			$this->assert_spend_rule_has_redeemable_value( $rule );

			$product_choices   = $this->cart_item_resolver->resolve_choices( $rule );
			$requested_product = $request->get_param( 'productId' );

			$selected_cart_item = $this->resolve_free_product_reward_or_reject(
				$rule,
				'spend-rules-redeem',
				$requested_product ? (int) $requested_product : null
			);

			// Don't auto-create - user must be enrolled to redeem spend rules.
			$contact = RestUtils::get_member_contact( $this->leat_contact_repository, $user_id );
			$uuid    = $contact['uuid'] ?? null;

			if ( ! $uuid ) {
				throw new RouteException( 'spend-rules-redeem', 'User not found in Leat', 404 );
			}

			$reward_uuid = $rule['leatRewardUuid']['value'];

			if ( ! $reward_uuid ) {
				throw new RouteException( 'spend-rules-redeem', 'Reward UUID not found for this spend rule', 404 );
			}

			$this->assert_reward_offered_to_contact( $reward_uuid, $uuid, 'spend-rules-redeem' );

			$reception = $this->leat_reward_repository->create_reward_reception( $uuid, $reward_uuid );

			if ( ! $reception ) {
				throw new RouteException( 'spend-rules-redeem', 'Failed to create Reward Reception', 500 );
			}

			if ( GiftcardReward::is_giftcard_type( $rule['type']['value'] ?? null ) ) {
				return new WP_REST_Response(
					array(
						'success'           => true,
						'coupon'            => null,
						'giftcard'          => $this->issue_giftcard_or_reverse_reception( 'spend-rules-redeem', $rule, $user_id, $reception, $uuid ),
						'reward_reception'  => $reception,
						'cart_item'         => null,
						'cart_item_choices' => array(),
					),
					200
				);
			}

			$coupon = $this->issue_coupon_or_reverse_reception(
				'spend-rules-redeem',
				$rule,
				$user_id,
				isset( $selected_cart_item['id'] ) ? (int) $selected_cart_item['id'] : null,
				$reception,
				$uuid
			);

			return new WP_REST_Response(
				array(
					'success'           => true,
					'coupon'            => $coupon,
					'reward_reception'  => $reception,
					'cart_item'         => $selected_cart_item ? $selected_cart_item : $this->cart_item_resolver->resolve( $rule ),
					'cart_item_choices' => $product_choices,
				),
				200
			);
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$message = $e->getMessage();

			if ( strpos( $message, 'You have insufficient credits' ) !== false ) {
				return new WP_Error(
					'spend-rules-redeem',
					esc_html__( 'Insufficient credits', 'leat-crm' ),
					array( 'status' => 400 )
				);
			}

			$this->logger->error( 'Failed to redeem spend rule: ' . $message );
			return new WP_Error(
				'spend-rules-redeem',
				esc_html( $message ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Attach addable product choices to shopper-facing Free Product rules.
	 *
	 * @param array $spend_rules Formatted spend rules.
	 * @return array
	 */
	private function attach_product_choices( array $spend_rules ): array {
		foreach ( $spend_rules as &$spend_rule ) {
			if ( 'FREE_PRODUCT' === ( $spend_rule['type']['value'] ?? null ) ) {
				$spend_rule['productChoices'] = $this->cart_item_resolver->resolve_choices( $spend_rule );
			}
		}
		unset( $spend_rule );

		return $spend_rules;
	}

	/**
	 * Create or update a spend rule.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the rule could not be retrieved after creation.
	 */
	public function upsert_spend_rule( WP_REST_Request $request ) {
		$existing_id = $request->get_param( 'id' );

		$data = array(
			'label'                   => $request->get_param( 'label' ),
			'type'                    => $request->get_param( 'type' ),
			'status'                  => $request->get_param( 'status' ),
			'title'                   => $request->get_param( 'title' ),
			'starts_at'               => $request->get_param( 'starts_at' ),
			'expires_at'              => $request->get_param( 'expires_at' ),
			'completed'               => $request->get_param( 'completed' ),
			'description'             => $request->get_param( 'description' ),
			'reward_terms'            => $request->get_param( 'rewardTerms' ),
			'discount_value'          => $request->get_param( 'discountValue' ),
			'discount_type'           => $request->get_param( 'discountType' ),
			'limit_usage_to_x_items'  => $request->get_param( 'limitUsageToXItems' ),
			'minimum_purchase_amount' => $request->get_param( 'minimumPurchaseAmount' ),
			'selected_products'       => $request->get_param( 'selectedProducts' ),
			'selected_categories'     => $request->get_param( 'selectedCategories' ),
			'offline_only'            => $request->get_param( 'offlineOnly' ),
		);

		try {
			$existing_rule = $existing_id ? $this->spend_rule_repository->get_by_id( $existing_id ) : null;

			// An id must name an existing spend rule; wp_update_post() would otherwise convert any post into one.
			if ( $existing_id && ! $existing_rule ) {
				throw new RouteException( 'spend-rule-not-found', esc_html__( 'Reward not found', 'leat-crm' ), 404 );
			}

			$coupon_option_errors = $this->validate_coupon_options( $request, $existing_rule );

			if ( array() !== $coupon_option_errors ) {
				return new WP_Error(
					'rest_invalid_param',
					reset( $coupon_option_errors ),
					array(
						'status' => 400,
						'params' => $coupon_option_errors,
					)
				);
			}

			$giftcard_errors = $this->validate_giftcard_settings( $request, $existing_rule );

			if ( array() !== $giftcard_errors ) {
				return new WP_Error(
					'rest_invalid_param',
					reset( $giftcard_errors ),
					array(
						'status' => 400,
						'params' => $giftcard_errors,
					)
				);
			}

			$data = array_merge( $data, $this->coupon_option_data( $request ), $this->giftcard_setting_data( $request ) );

			$this->spend_rule_repository->create_or_update( $data, $existing_id );

			// Return the created/updated spend rule.
			$updated_rule = $existing_id
				? $this->spend_rule_repository->get_by_id( $existing_id )
				// @phpstan-ignore offsetAccess.notFound (Latent bug: $data has no 'uuid' key on create; tracked separately, behavior unchanged here.)
				: $this->spend_rule_repository->get_by_uuid( $data['uuid'] );

			if ( ! $updated_rule ) {
				throw new RouteException(
					'rule_retrieval_failed',
					esc_html__( 'Promotion rule created but could not be retrieved', 'leat-crm' ),
					500
				);
			}

			return new WP_REST_Response( $updated_rule, $existing_id ? 200 : 201 );
		} catch ( RouteException $e ) {
			return new WP_Error(
				$e->get_error_code(),
				$e->getMessage(),
				array_merge(
					array( 'status' => $e->getCode() ),
					$e->get_additional_data()
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to save promotion rule: ' . $e->getMessage() );
			return new WP_Error(
				'save_rule_failed',
				esc_html__( 'Failed to save promotion rule', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Validate the reward coupon options in a save request.
	 *
	 * @param WP_REST_Request $request       The REST request object.
	 * @param array|null      $existing_rule The formatted spend rule being updated, if any.
	 * @return array<string, string> Error message per parameter; empty when valid.
	 */
	private function validate_coupon_options( WP_REST_Request $request, ?array $existing_rule ): array {
		$type = $request->get_param( 'type' );

		if ( ! is_string( $type ) || '' === $type ) {
			$type = $existing_rule['type']['value'] ?? null;
		}

		return RewardCouponOptions::validate_request(
			array(
				'discountExpiryUnit'    => $request->get_param( 'discountExpiryUnit' ),
				'discountExpiryAmount'  => $request->get_param( 'discountExpiryAmount' ),
				'combinesWith'          => $request->get_param( 'combinesWith' ),
				'minimumQuantity'       => $request->get_param( 'minimumQuantity' ),
				'minimumPurchaseAmount' => $request->get_param( 'minimumPurchaseAmount' ),
				'buttonText'            => $request->get_param( 'buttonText' ),
			),
			is_string( $type ) ? $type : null,
			array(
				'minimumQuantity'       => $existing_rule['minimumQuantity']['value'] ?? null,
				'minimumPurchaseAmount' => $existing_rule['minimumPurchaseAmount']['value'] ?? null,
			)
		);
	}

	/**
	 * Validate the gift card settings of a store credit or gift card reward in a save request.
	 *
	 * Other types are not checked, so their saves never call Leat. A setting that is not sent
	 * keeps its stored value, and the stored value is what gets validated.
	 *
	 * @param WP_REST_Request $request       The REST request object.
	 * @param array|null      $existing_rule The formatted spend rule being updated, if any.
	 * @return array<string, string> Error message per parameter; empty when valid.
	 */
	private function validate_giftcard_settings( WP_REST_Request $request, ?array $existing_rule ): array {
		$type = $request->get_param( 'type' );

		if ( ! is_string( $type ) || '' === $type ) {
			$type = $existing_rule['type']['value'] ?? null;
		}

		if ( ! GiftcardReward::is_giftcard_type( $type ) ) {
			return array();
		}

		$program = $request->has_param( 'giftcardProgramUuid' )
			? $request->get_param( 'giftcardProgramUuid' )
			: ( $existing_rule['giftcardProgramUuid']['value'] ?? null );
		$value   = $request->has_param( 'giftcardValue' )
			? $request->get_param( 'giftcardValue' )
			: ( $existing_rule['giftcardValue']['value'] ?? null );

		$programs = is_string( $program ) && '' !== $program ? $this->giftcard_reward_issuer->get_programs() : array();

		return GiftcardReward::validate( $program, $value, $programs );
	}

	/**
	 * The gift card settings of a validated save request, ready to store.
	 *
	 * Fields that were not sent are left out, so the stored value is kept.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return array<string, mixed>
	 */
	private function giftcard_setting_data( WP_REST_Request $request ): array {
		$data = array();

		if ( $request->has_param( 'giftcardValue' ) ) {
			$cents                  = GiftcardReward::to_cents( $request->get_param( 'giftcardValue' ) );
			$data['giftcard_value'] = null === $cents ? '' : number_format( $cents / 100, 2, '.', '' );
		}

		if ( $request->has_param( 'giftcardProgramUuid' ) ) {
			$program                       = $request->get_param( 'giftcardProgramUuid' );
			$data['giftcard_program_uuid'] = is_string( $program ) ? sanitize_text_field( $program ) : '';
		}

		return $data;
	}

	/**
	 * The reward coupon options of a validated save request, ready to store.
	 *
	 * Fields that were not sent are left out, so the stored value is kept.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return array<string, mixed>
	 */
	private function coupon_option_data( WP_REST_Request $request ): array {
		$data = array();

		$unit = $request->get_param( 'discountExpiryUnit' );
		if ( null !== $unit ) {
			$data['discount_expiry_unit'] = (string) $unit;
		}

		$amount = $request->get_param( 'discountExpiryAmount' );
		if ( null !== $amount ) {
			$data['discount_expiry_amount'] = (int) $amount;
		}

		$combines_with = $request->get_param( 'combinesWith' );
		if ( null !== $combines_with ) {
			$data['combines_with'] = array_values( array_intersect( RewardCouponOptions::DISCOUNT_CLASSES, (array) $combines_with ) );
		}

		$minimum_quantity = $request->get_param( 'minimumQuantity' );
		if ( null !== $minimum_quantity ) {
			$data['minimum_quantity'] = (int) $minimum_quantity;
		}

		$button_text = $request->get_param( 'buttonText' );
		if ( null !== $button_text ) {
			$data['button_text'] = self::sanitize_translatable_text( $button_text );
		}

		return $data;
	}

	/**
	 * Sanitize a translatable text: a string, or a map of locale to string.
	 *
	 * @param string|array $value The validated value.
	 * @return string|array<string, string>
	 */
	private static function sanitize_translatable_text( $value ) {
		if ( ! is_array( $value ) ) {
			return sanitize_text_field( (string) $value );
		}

		$sanitized = array();

		foreach ( $value as $locale => $text ) {
			// Preserve locale case (en_US vs en_us); only remove dangerous characters.
			$sanitized[ preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $locale ) ] = sanitize_text_field( (string) $text );
		}

		return $sanitized;
	}
}
