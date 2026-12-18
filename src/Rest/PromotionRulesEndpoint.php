<?php
/**
 * Promotion rules endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Domain\Interfaces\WPPromotionRuleRepositoryInterface;
use Leat\Application\Services\Syncing\VouchersSync;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use Leat\Utils\Coupons;
use Leat\Utils\Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for promotion rule operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/admin/promotion-rules - Get promotion rules for admins/shop managers
 * - GET /wp-json/leat/v1/promotion-rules - Get all promotion rules
 * - GET /wp-json/leat/v1/promotion-rules/{id} - Get specific promotion rule
 * - POST /wp-json/leat/v1/promotion-rules - Create/update promotion rule
 *
 * @since 0.1.0
 */
class PromotionRulesEndpoint {

	/**
	 * Repository instance.
	 *
	 * @var WPPromotionRuleRepositoryInterface
	 */
	private $repository;

	/**
	 * Sync vouchers service.
	 *
	 * @var VouchersSync
	 */
	private $sync_vouchers;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * Initializes a new instance of the PromotionRulesEndpoint class.
	 *
	 * @param WPPromotionRuleRepositoryInterface $repository     The repository instance.
	 * @param VouchersSync                       $sync_vouchers  The sync vouchers service.
	 * @param Logger                             $logger         The logger instance.
	 * @param ContactIdentityStore               $identity_store The contact identity store.
	 */
	public function __construct( WPPromotionRuleRepositoryInterface $repository, VouchersSync $sync_vouchers, Logger $logger, ContactIdentityStore $identity_store ) {
		$this->repository     = $repository;
		$this->sync_vouchers  = $sync_vouchers;
		$this->logger         = $logger;
		$this->identity_store = $identity_store;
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
		// GET: Get promotion rules for admins/shop managers.
		register_rest_route(
			'leat/v1',
			'/admin/promotion-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_promotion_rules_admin' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'     => array(
						'description'       => __( 'Promotion rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'status' => array(
						'description'       => __( 'Comma-separated promotion rule statuses', 'leat-crm' ),
						'type'              => 'string',
						'default'           => 'publish',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// GET: Get all promotion rules.
		register_rest_route(
			'leat/v1',
			'/promotion-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_promotion_rules' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'status' => array(
						'description'       => __( 'Promotion rule status', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $param ) {
							// Allow comma-separated status values.
							$statuses = explode( ',', $param );
							$valid_statuses = array( 'publish', 'draft', 'private', 'trash' );
							foreach ( $statuses as $status ) {
								if ( ! in_array( trim( $status ), $valid_statuses, true ) ) {
									return false;
								}
							}
							return true;
						},
					),
				),
			)
		);

		// POST: Create or update promotion rule.
		register_rest_route(
			'leat/v1',
			'/admin/promotion-rules',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'create_or_update_promotion_rule' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => $this->get_promotion_rule_args(),
			)
		);

		// GET: Get coupons by user ID.
		register_rest_route(
			'leat/v1',
			'/promotion-coupons',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_coupons_by_user_id' ),
				'permission_callback' => array( $this, 'can_read_user_coupons' ),
				'args'                => array(
					'user_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);
	}

	/**
	 * Only the logged-in customer may read their own coupons.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return bool
	 */
	public function can_read_user_coupons( WP_REST_Request $request ): bool {
		return true === Middleware::is_valid_user( intval( $request->get_param( 'user_id' ) ) );
	}

	/**
	 * Get promotion rule arguments for REST validation.
	 *
	 * @return array
	 */
	private function get_promotion_rule_args(): array {
		return array(
			'id'                    => array(
				'description'       => __( 'Promotion rule ID for updates', 'leat-crm' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'uuid'                  => array(
				'description'       => __( 'Promotion rule UUID', 'leat-crm' ),
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'title'                 => array(
				'description'       => __( 'Promotion rule title', 'leat-crm' ),
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'status'                => array(
				'description'       => __( 'Promotion rule status', 'leat-crm' ),
				'type'              => 'string',
				'enum'              => array( 'publish', 'draft', 'private' ),
				'sanitize_callback' => 'sanitize_text_field',
			),
			'label'                 => array(
				'description'       => __( 'Promotion rule label (translatable)', 'leat-crm' ),
				'type'              => array( 'string', 'object' ),
				'sanitize_callback' => function ( $value ) {
					if ( is_array( $value ) ) {
						return array_map( 'sanitize_text_field', $value );
					}
					return is_string( $value ) ? sanitize_text_field( $value ) : null;
				},
			),
			'selectedProducts'      => array(
				'description' => __( 'Selected products for the promotion', 'leat-crm' ),
				'type'        => 'array',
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
			'voucherLimit'          => array(
				'description'       => __( 'Voucher limit', 'leat-crm' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'individualUse'         => array(
				'description'       => __( 'Individual use flag', 'leat-crm' ),
				'type'              => 'string',
				'enum'              => array( 'on', 'off' ),
				'sanitize_callback' => 'sanitize_text_field',
			),
			'limitPerContact'       => array(
				'description'       => __( 'Limit per contact', 'leat-crm' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'expirationDuration'    => array(
				'description'       => __( 'Expiration duration', 'leat-crm' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'redemptionsPerVoucher' => array(
				'description'       => __( 'Redemptions per voucher', 'leat-crm' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * Get promotion rules for admins/shop managers.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the promotion rule is not found.
	 */
	public function get_promotion_rules_admin( WP_REST_Request $request ) {
		try {
			$id     = $request->get_param( 'id' );
			$status = $request->get_param( 'status' ) ? explode( ',', $request->get_param( 'status' ) ) : array( 'publish' );

			if ( $id ) {
				$rule = $this->repository->get_by_id( $id );

				if ( ! $rule ) {
					throw new RouteException( 'promotion-rule-not-found', esc_html__( 'Promotion rule not found', 'leat-crm' ), 404 );
				}

				return new WP_REST_Response( $rule );
			}

			$rules = $this->repository->get_rules( $status );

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
			$this->logger->error( 'Failed to get promotion rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_promotion_rules_failed',
				esc_html__( 'Failed to get promotion rules', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get all promotion rules.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the promotion rule is not found.
	 */
	public function get_promotion_rules( WP_REST_Request $request ) {
		$id     = $request->get_param( 'id' );
		$status = $request->get_param( 'status' ) ? explode( ',', $request->get_param( 'status' ) ) : array( 'publish' );

		// This route is public: only shop managers may see rules that are not published.
		$can_see_unpublished = current_user_can( 'manage_woocommerce' );
		if ( ! $can_see_unpublished ) {
			$status = array( 'publish' );
		}

		try {
			$posts = $id ? $this->repository->get_by_id( $id ) : $this->repository->get_rules( $status );

			// An unpublished rule looks the same as a missing one.
			if ( $id && $posts && ! $can_see_unpublished && 'publish' !== ( $posts['status']['value'] ?? '' ) ) {
				$posts = null;
			}

			return new WP_REST_Response( $posts );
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
			$this->logger->error( 'Failed to get promotion rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_rules_failed',
				esc_html__( 'Failed to get promotion rules', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get a specific promotion rule by ID.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the promotion rule is not found.
	 */
	public function get_promotion_rule( WP_REST_Request $request ) {
		$id = $request->get_param( 'id' );

		try {
			$rule = $this->repository->get_by_id( $id );

			if ( ! $rule ) {
				throw new RouteException(
					'promotion_rule_not_found',
					__( 'Promotion rule not found', 'leat-crm' ),
					404
				);
			}

			return new WP_REST_Response( $rule );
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
			$this->logger->error( 'Failed to get promotion rule: ' . $e->getMessage() );
			return new WP_Error(
				'get_rule_failed',
				esc_html__( 'Failed to get promotion rule', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Create or update a promotion rule.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the rule could not be retrieved after creation.
	 */
	public function create_or_update_promotion_rule( WP_REST_Request $request ) {
		$existing_id = $request->get_param( 'id' );
		$old_status  = $existing_id ? get_post_status( $existing_id ) : null;
		$new_status  = $request->get_param( 'status' );

		// Map camelCase parameters to snake_case for the repository.
		$promotion = array(
			'uuid'                    => $request->get_param( 'uuid' ),
			'title'                   => $request->get_param( 'title' ),
			'selected_products'       => $request->get_param( 'selectedProducts' ),
			'status'                  => $new_status,
			'label'                   => $request->get_param( 'label' ),
			'discount_value'          => $request->get_param( 'discountValue' ),
			'discount_type'           => $request->get_param( 'discountType' ),
			'minimum_purchase_amount' => $request->get_param( 'minimumPurchaseAmount' ),
			'voucher_limit'           => $request->get_param( 'voucherLimit' ),
			'individual_use'          => $request->get_param( 'individualUse' ),
			'limit_per_contact'       => $request->get_param( 'limitPerContact' ),
			'expiration_duration'     => $request->get_param( 'expirationDuration' ),
			'redemptions_per_voucher' => $request->get_param( 'redemptionsPerVoucher' ),
		);

		try {
			// An id must name an existing promotion rule; wp_update_post() would otherwise convert any post into one.
			if ( $existing_id && ! $this->repository->get_by_id( $existing_id ) ) {
				throw new RouteException( 'promotion-rule-not-found', esc_html__( 'Promotion rule not found', 'leat-crm' ), 404 );
			}

			$this->repository->create_or_update( $promotion, $existing_id );

			// Trigger voucher sync if promotion was just published.
			if ( 'publish' !== $old_status && 'publish' === $new_status ) {
				$this->logger->info( 'Promotion rule published, syncing vouchers' );
				$this->sync_vouchers->start_sync();
			}

			// Return the created/updated promotion rule.
			$updated_rule = $existing_id
				? $this->repository->get_by_id( $existing_id )
				: $this->repository->get_by_uuid( $promotion['uuid'] );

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
	 * Retrieves valid coupons for a specific user.
	 * Fetches and validates coupons associated with a user, checking expiration
	 * dates and usage limits.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response Array of valid coupon data with associated promotion rules.
	 */
	public function get_coupons_by_user_id( WP_REST_Request $request ): WP_REST_Response {
		$user_id = $request->get_param( 'user_id' );
		$user    = get_user_by( 'id', $user_id );

		if ( ! $user || is_wp_error( $user ) ) {
			return new WP_REST_Response(
				array(
					'message' => 'User not found',
					'code'    => 'user_not_found',
				),
				404
			);
		}

		$coupon_codes = array();
		$coupons      = Coupons::get_coupons_for_user( $user, $this->identity_store->get_cached_uuid( (int) $user->ID ) );

		foreach ( $coupons as $coupon ) {
			$post_id = Post::get_post_meta_data( $coupon['id'], WCCoupons::PROMOTION_RULE_ID );

			if ( ! $post_id ) {
				continue;
			}

			$coupon_codes[] = array(
				'type' => 'promotion_rule',
				'code' => $coupon['code'],
				'rule' => $this->repository->get_by_id( $post_id ),
			);
		}

		return new WP_REST_Response( $coupon_codes );
	}
}
