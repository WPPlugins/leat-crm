<?php
/**
 * Earn endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\BirthdayService;
use Leat\Application\Services\EarnRuleTierGate;
use Leat\Application\Services\MarketingConsentService;
use Leat\Application\Services\UnconfirmedEarnAwards;
use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Infrastructure\Constants\EarnRuleTypes;
use Leat\Infrastructure\Constants\WPEarnRuleMetaKeys;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Infrastructure\Services\EarnRuleIcons;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use Leat\Utils\EarnRuleFields;
use Leat\Utils\RuleSchedule;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for earn rule operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/admin/earn-rules - Get earn rules for admins/shop managers
 * - GET /wp-json/leat/v1/earn-rules - Get all earn rules
 * - GET /wp-json/leat/v1/earn-rules/{id} - Get specific earn rule
 * - POST /wp-json/leat/v1/admin/earn-rules - Create/update earn rule
 * - POST /wp-json/leat/v1/earn-reward - Earn reward for a customer
 *
 * @since 0.1.0
 */
class EarnRulesEndpoint {

	/**
	 * Repository instance.
	 *
	 * @var WPEarnRuleRepositoryInterface
	 */
	private $wp_repository;

	/**
	 * WP contact repository instance.
	 *
	 * @var WPContactRepository
	 */
	private $wp_contact_repository;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $leat_contact_repository;

	/**
	 * Leat credit reception repository instance.
	 *
	 * @var LeatCreditReceptionRepositoryInterface
	 */
	private $leat_credit_reception_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Birthday service.
	 *
	 * @var BirthdayService
	 */
	private $birthday_service;

	/**
	 * Cross-request operation lock.
	 *
	 * @var OperationLockInterface
	 */
	private $operation_lock;

	/**
	 * Earn rule icon registry bridge.
	 *
	 * @var EarnRuleIcons
	 */
	private $icons;

	/**
	 * Marketing consent service, used by the newsletter sign-up rule.
	 *
	 * @var MarketingConsentService
	 */
	private $marketing_consent;

	/**
	 * Tier gate for rules limited to chosen tiers.
	 *
	 * @var EarnRuleTierGate
	 */
	private $tier_gate;

	/**
	 * User meta that marks a newsletter sign-up whose subscription succeeded but
	 * whose credits are still owed, so a retry can finish the award even though
	 * the customer is now subscribed.
	 */
	public const NEWSLETTER_PENDING_META_KEY = 'leat_newsletter_reward_pending';

	/**
	 * Initializes a new instance of the EarnEndpoint class.
	 *
	 * @param Logger                                 $logger The logger instance.
	 * @param WPEarnRuleRepositoryInterface          $wp_repository The repository instance.
	 * @param WPContactRepository                    $wp_contact_repository The WP contact repository instance.
	 * @param LeatContactRepositoryInterface         $leat_contact_repository The Leat contact repository instance.
	 * @param LeatCreditReceptionRepositoryInterface $leat_credit_reception_repository The Leat credit reception repository instance.
	 * @param BirthdayService                        $birthday_service Birthday service.
	 * @param OperationLockInterface                 $operation_lock Cross-request operation lock.
	 * @param EarnRuleIcons                          $icons Earn rule icon registry bridge.
	 * @param MarketingConsentService                $marketing_consent Marketing consent service.
	 * @param EarnRuleTierGate                       $tier_gate Tier gate for rules limited to chosen tiers.
	 */
	public function __construct(
		Logger $logger,
		WPEarnRuleRepositoryInterface $wp_repository,
		WPContactRepository $wp_contact_repository,
		LeatContactRepositoryInterface $leat_contact_repository,
		LeatCreditReceptionRepositoryInterface $leat_credit_reception_repository,
		BirthdayService $birthday_service,
		OperationLockInterface $operation_lock,
		EarnRuleIcons $icons,
		MarketingConsentService $marketing_consent,
		EarnRuleTierGate $tier_gate
	) {
		$this->logger                           = $logger;
		$this->wp_repository                    = $wp_repository;
		$this->wp_contact_repository            = $wp_contact_repository;
		$this->leat_contact_repository          = $leat_contact_repository;
		$this->leat_credit_reception_repository = $leat_credit_reception_repository;
		$this->birthday_service                 = $birthday_service;
		$this->operation_lock                   = $operation_lock;
		$this->icons                            = $icons;
		$this->marketing_consent                = $marketing_consent;
		$this->tier_gate                        = $tier_gate;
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
		// GET: Get earn rules for admins/shop managers.
		register_rest_route(
			'leat/v1',
			'/admin/earn-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_earn_rules_admin' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'     => array(
						'description'       => esc_html__( 'Earn rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'status' => array(
						'description'       => esc_html__( 'Comma-separated earn rule statuses', 'leat-crm' ),
						'type'              => 'string',
						'default'           => 'publish',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// GET: Get all earn rules.
		register_rest_route(
			'leat/v1',
			'/earn-rules',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_earn_rules' ),
				'permission_callback' => array( Middleware::class, 'is_public' ),
				'args'                => array(
					'id'     => array(
						'description'       => esc_html__( 'Earn rule ID', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'status' => array(
						'description'       => esc_html__( 'Earn rule status', 'leat-crm' ),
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

		// POST: Create or update earn rule.
		register_rest_route(
			'leat/v1',
			'/admin/earn-rules',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'create_or_update_earn_rule' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'                    => array(
						'description'       => __( 'Earn rule ID for updates', 'leat-crm' ),
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'status'                => array(
						'description'       => __( 'Earn rule status', 'leat-crm' ),
						'type'              => 'string',
						'enum'              => array( 'publish', 'draft', 'private' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
					'label'                 => array(
						'description'       => __( 'Earn rule label (translatable)', 'leat-crm' ),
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
					'title'                 => array(
						'description'       => __( 'Earn rule title', 'leat-crm' ),
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'type'                  => array(
						'description'       => __( 'Earn rule type', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'leatTierUuids'         => array(
						'description' => __( 'The Leat tiers whose members may earn this rule; empty for every member. Ignored for Place order rules, whose points Leat computes.', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
					),
					'startsAt'              => array(
						'description'       => __( 'Start date', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'expiresAt'             => array(
						'description'       => __( 'Expiration date', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'completed'             => array(
						'description' => __( 'Completion status', 'leat-crm' ),
						'type'        => 'boolean',
					),
					'credits'               => array(
						'description'       => __( 'Credits amount', 'leat-crm' ),
						'type'              => 'number',
						'sanitize_callback' => function ( $value ) {
							return null !== $value ? floatval( $value ) : null;
						},
					),
					'socialHandle'          => array(
						'description'       => __( 'Social handle', 'leat-crm' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'excludedCollectionIds' => array(
						'description' => __( 'Excluded collection IDs', 'leat-crm' ),
						'type'        => 'array',
					),
					'excludedProductIds'    => array(
						'description' => __( 'Excluded product IDs', 'leat-crm' ),
						'type'        => 'array',
					),
					'minimumOrderAmount'    => array(
						'description'       => __( 'Minimum order amount', 'leat-crm' ),
						'type'              => 'number',
						'sanitize_callback' => function ( $value ) {
							return null !== $value ? floatval( $value ) : null;
						},
					),
					'icon'                  => array(
						'description' => __( 'Namespaced name of a registered icon (WordPress 7.1+), or an empty string for the default icon', 'leat-crm' ),
						'type'        => 'string',
						'maxLength'   => 200,
					),
					'linkUrl'               => array(
						'description' => __( 'The http or https URL a "Visit a link" rule opens', 'leat-crm' ),
						'type'        => 'string',
						'maxLength'   => 2048,
					),
					'eventKey'              => array(
						'description' => __( 'The key a custom event rule listens for', 'leat-crm' ),
						'type'        => 'string',
						'maxLength'   => EarnRuleFields::EVENT_KEY_MAX_LENGTH,
					),
					'buttonText'            => array(
						'description' => __( 'The text on this rule\'s button, as plain text or per language; empty uses the block\'s button text', 'leat-crm' ),
						'type'        => array( 'string', 'object', 'null' ),
					),
					'instructions'          => array(
						'description' => __( 'Plain-text instructions shown under the rule, as plain text or per language', 'leat-crm' ),
						'type'        => array( 'string', 'object', 'null' ),
					),
				),
			)
		);

		// POST: Earn reward for a customer.
		register_rest_route(
			'leat/v1',
			'/earn-reward',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'earn_reward' ),
				'permission_callback' => function ( WP_REST_Request $request ) {
					$user_id = $request->get_param( 'userId' ) ?? get_current_user_id();

					$result = Middleware::is_valid_user( intval( $user_id ) );
					if ( true === $result ) {
						return true;
					}
					return false;
				},
				'args'                => array(
					'earnRuleId' => array(
						'description'       => esc_html__( 'The Earn Rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'userId'     => array(
						'description'       => esc_html__( 'The Customer ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'birthdate'  => array(
						'description'       => esc_html__( 'Birthday in Y-m-d format for birthday earn rules', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// DELETE: Delete an earn rule.
		register_rest_route(
			'leat/v1',
			'/admin/earn-rules/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_earn_rule' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id' => array(
						'description'       => __( 'Earn rule ID', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Delete an earn rule by ID.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_earn_rule( WP_REST_Request $request ) {
		$id = $request->get_param( 'id' );

		$rule = $this->wp_repository->get_by_id( $id );

		if ( ! $rule ) {
			return new WP_Error(
				'earn-rule-not-found',
				esc_html__( 'Earn rule not found', 'leat-crm' ),
				array( 'status' => 404 )
			);
		}

		$result = wp_delete_post( $id, true );

		if ( ! $result ) {
			return new WP_Error(
				'delete_earn_rule_failed',
				esc_html__( 'Failed to delete earn rule', 'leat-crm' ),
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
	 * Get earn rules for admins/shop managers.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the earn rule is not found.
	 */
	public function get_earn_rules_admin( WP_REST_Request $request ) {
		try {
			$id     = $request->get_param( 'id' );
			$status = $request->get_param( 'status' ) ? explode( ',', $request->get_param( 'status' ) ) : array( 'publish' );

			if ( $id ) {
				$rule = $this->wp_repository->get_by_id( $id );

				if ( ! $rule ) {
					throw new RouteException( 'earn-rule-not-found', esc_html__( 'Earn rule not found', 'leat-crm' ), 404 );
				}

				return new WP_REST_Response( $rule );
			}

			$rules = $this->wp_repository->get_rules( $status );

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
			$this->logger->error( 'Failed to get earn rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_earn_rules_failed',
				esc_html__( 'Failed to get earn rules', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Get all earn rules or a specific earn rule.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_earn_rules( WP_REST_Request $request ) {
		$id           = $request->get_param( 'id' );
		$status       = $request->get_param( 'status' );
		$status_array = $status ? explode( ',', $status ) : array( 'publish' );
		$status_array = array_map( 'trim', $status_array );

		// This route is public: only shop managers may see rules that are not published.
		$can_see_unpublished = current_user_can( 'manage_woocommerce' );
		if ( ! $can_see_unpublished ) {
			$status_array = array( 'publish' );
		}

		if ( $id ) {
			$earn_rule = $this->wp_repository->get_by_id( $id );

			// An unpublished rule, or one outside its start/expiry window, looks the same as a missing one.
			if ( $earn_rule && ! $can_see_unpublished && ( 'publish' !== ( $earn_rule['status']['value'] ?? '' ) || ! RuleSchedule::is_rule_active( $earn_rule ) ) ) {
				$earn_rule = null;
			}

			if ( $earn_rule ) {
				$earn_rule = $this->prepare_newsletter_rules( array( $earn_rule ), $can_see_unpublished )[0] ?? null;
			}

			return new WP_REST_Response( $earn_rule );
		}

		try {
			$earn_rules = $this->wp_repository->get_rules( $status_array );

			// Shoppers only see rules that are inside their start/expiry window; shop managers see them all.
			if ( ! $can_see_unpublished ) {
				$earn_rules = RuleSchedule::filter_active( $earn_rules );
			}

			$earn_rules = $this->prepare_newsletter_rules( $earn_rules, $can_see_unpublished );

			return new WP_REST_Response( $earn_rules );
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
			$this->logger->error( 'Failed to get earn rules: ' . $e->getMessage() );
			return new WP_Error(
				'get_earn_rules_failed',
				esc_html__( 'Failed to get earn rules', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Give newsletter sign-up rules the subscription type they subscribe to, so
	 * the card can hide itself for members who are already subscribed. While the
	 * "Marketing consent subscription" setting is off there is nothing to
	 * subscribe to, so shoppers don't see the rule at all.
	 *
	 * @param array $rules               Formatted earn rules.
	 * @param bool  $can_see_unpublished Whether the viewer is a shop manager.
	 * @return array Re-indexed rules.
	 */
	private function prepare_newsletter_rules( array $rules, bool $can_see_unpublished ): array {
		$subscription_type_uuid = $this->marketing_consent->get_subscription_type_uuid();
		$prepared               = array();

		foreach ( $rules as $rule ) {
			if ( EarnRuleTypes::NEWSLETTER_SIGNUP === ( $rule['type']['value'] ?? '' ) ) {
				if ( '' === $subscription_type_uuid && ! $can_see_unpublished ) {
					continue;
				}

				$rule['subscriptionTypeUuid'] = array( 'value' => '' === $subscription_type_uuid ? null : $subscription_type_uuid );
			}

			$prepared[] = $rule;
		}

		return $prepared;
	}

	/**
	 * Create or update an earn rule.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the rule could not be retrieved after creation.
	 */
	public function create_or_update_earn_rule( WP_REST_Request $request ) {
		$data = array(
			'id'                    => $request->get_param( 'id' ),
			'status'                => $request->get_param( 'status' ),
			'label'                 => $request->get_param( 'label' ),
			'title'                 => $request->get_param( 'title' ),
			'type'                  => $request->get_param( 'type' ),
			'leatTierUuids'         => $request->get_param( 'leatTierUuids' ),
			'startsAt'              => $request->get_param( 'startsAt' ),
			'expiresAt'             => $request->get_param( 'expiresAt' ),
			'completed'             => $request->get_param( 'completed' ),
			'credits'               => $request->get_param( 'credits' ),
			'socialHandle'          => $request->get_param( 'socialHandle' ),
			'excludedCollectionIds' => $request->get_param( 'excludedCollectionIds' ),
			'excludedProductIds'    => $request->get_param( 'excludedProductIds' ),
			'minimumOrderAmount'    => $request->get_param( 'minimumOrderAmount' ),
			'icon'                  => $request->get_param( 'icon' ),
			'linkUrl'               => $request->get_param( 'linkUrl' ),
			'eventKey'              => $request->get_param( 'eventKey' ),
			'buttonText'            => $request->get_param( 'buttonText' ),
			'instructions'          => $request->get_param( 'instructions' ),
		);

		try {
			$existing_post_id = ! empty( $data['id'] ) ? $data['id'] : null;
			$existing_rule    = $existing_post_id ? $this->wp_repository->get_by_id( $existing_post_id ) : null;

			// An id must name an existing earn rule; wp_update_post() would otherwise convert any post into one.
			if ( $existing_post_id && ! $existing_rule ) {
				throw new RouteException( 'earn-rule-not-found', esc_html__( 'Earn rule not found', 'leat-crm' ), 404 );
			}

			$this->validate_icon( $data['icon'], $existing_post_id );
			$data = $this->validate_type_fields( $data, $existing_rule );

			$post_id = $this->wp_repository->create_or_update( $data, $existing_post_id );

			// Return the created/updated promotion rule.
			$updated_rule = $this->wp_repository->get_by_id( $post_id );

			if ( ! $updated_rule ) {
				throw new RouteException(
					'rule_retrieval_failed',
					__( 'Promotion rule created but could not be retrieved', 'leat-crm' ),
					500
				);
			}

			return new WP_REST_Response( $updated_rule, $existing_post_id ? 200 : 201 );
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
			$this->logger->error( 'Failed to save earn rule: ' . $e->getMessage() );
			return new WP_Error(
				'save_earn_rule_failed',
				esc_html__( 'Failed to save earn rule', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Validates a submitted earn rule icon name.
	 *
	 * Only names of currently registered icons are accepted, never SVG markup.
	 * An empty string clears the icon, and a value equal to the stored one
	 * passes unchecked: the icon's collection may have gone away since it was
	 * picked (or WordPress was downgraded below 7.1), and that must not block
	 * saving the rule's other fields. Rendering falls back to the type icon.
	 *
	 * @param mixed    $icon             Submitted icon value; null when absent.
	 * @param int|null $existing_post_id Earn rule being updated, if any.
	 * @return void
	 * @throws RouteException When the icon is not a registered icon name.
	 */
	private function validate_icon( $icon, $existing_post_id ): void {
		if ( null === $icon || '' === $icon ) {
			return;
		}

		if ( $existing_post_id && get_post_meta( $existing_post_id, WPEarnRuleMetaKeys::ICON, true ) === $icon ) {
			return;
		}

		if ( ! $this->icons->is_supported() ) {
			throw new RouteException(
				'leat_icons_unsupported',
				esc_html__( 'Custom earn rule icons require WordPress 7.1 or later.', 'leat-crm' ),
				400
			);
		}

		if ( ! $this->icons->is_registered( $icon ) ) {
			throw new RouteException(
				'leat_invalid_icon',
				esc_html__( 'The selected icon is not a registered icon.', 'leat-crm' ),
				400
			);
		}
	}

	/**
	 * Validates and normalizes the optional earn rule fields.
	 *
	 * A rule's link may only be an absolute http or https URL, and a "Visit a
	 * link" rule cannot be active without one. Tiers must be well-formed tier
	 * ids (Place order rules are never limited to tiers), and the button text
	 * and instructions are short plain text, per language or not. A custom event rule needs a well-formed
	 * key to be active, and no two custom event rules may share a key, so one
	 * event always names one rule.
	 *
	 * New rules are always saved as drafts (WPEarnRuleRepository::create_or_update()
	 * ignores the submitted status on insert, and onboarding relies on that to create
	 * rules before they are configured), so the "active" checks only apply to updates.
	 *
	 * Credits may never be negative (Leat accepts a negative credit reception, which
	 * would take credits from every customer who claims the rule), and a rule other
	 * than Place order (whose credits Leat computes) cannot be active without credits.
	 *
	 * @param array      $data          Submitted earn rule data.
	 * @param array|null $existing_rule The formatted rule being updated, if any.
	 * @return array The data with normalized linkUrl, eventKey, leatTierUuids, buttonText and instructions values.
	 * @throws RouteException When a field is invalid or missing for an active rule.
	 */
	private function validate_type_fields( array $data, ?array $existing_rule ): array {
		$type         = (string) ( $data['type'] ?? ( $existing_rule['type']['value'] ?? '' ) );
		$status       = (string) ( $data['status'] ?? ( $existing_rule['status']['value'] ?? 'draft' ) );
		$is_activated = null !== $existing_rule && 'publish' === $status;

		if ( null !== $data['credits'] && (float) $data['credits'] < 0 ) {
			throw new RouteException( 'invalid-credits', esc_html__( 'Points cannot be negative.', 'leat-crm' ), 400 );
		}

		if ( EarnRuleTypes::PLACE_ORDER !== $type && $is_activated ) {
			$credits = $data['credits'] ?? ( $existing_rule['credits']['value'] ?? 0 );
			if ( (int) $credits <= 0 ) {
				throw new RouteException( 'credits-required', esc_html__( 'Enter the points customers earn before activating this rule.', 'leat-crm' ), 400 );
			}
		}

		if ( null !== $data['linkUrl'] ) {
			$link_url = EarnRuleFields::normalize_link_url( $data['linkUrl'] );
			if ( null === $link_url ) {
				throw new RouteException( 'invalid-link-url', esc_html__( 'Enter a full link that starts with http:// or https://.', 'leat-crm' ), 400 );
			}
			$data['linkUrl'] = $link_url;
		}

		if ( EarnRuleTypes::VISIT_LINK === $type && $is_activated ) {
			$link_url = $data['linkUrl'] ?? ( $existing_rule['linkUrl']['value'] ?? '' );
			if ( '' === (string) $link_url ) {
				throw new RouteException( 'link-url-required', esc_html__( 'Enter the link customers visit before activating this rule.', 'leat-crm' ), 400 );
			}
		}

		if ( null !== $data['eventKey'] ) {
			$event_key = EarnRuleFields::normalize_event_key( $data['eventKey'] );
			if ( null === $event_key ) {
				throw new RouteException( 'invalid-event-key', esc_html__( 'The event key may only contain lowercase letters, numbers, dashes and underscores.', 'leat-crm' ), 400 );
			}
			$data['eventKey'] = $event_key;
		}

		if ( null !== $data['leatTierUuids'] ) {
			$tier_uuids = EarnRuleFields::normalize_tier_uuids( $data['leatTierUuids'] );
			if ( null === $tier_uuids ) {
				throw new RouteException( 'invalid-tier-uuids', esc_html__( 'Choose tiers from the list of your Leat tiers.', 'leat-crm' ), 400 );
			}

			// Leat computes Place order points itself, so those rules are never limited to tiers here.
			$data['leatTierUuids'] = EarnRuleTypes::PLACE_ORDER === $type ? array() : $tier_uuids;
		}

		if ( null !== $data['buttonText'] ) {
			$button_text = EarnRuleFields::normalize_plain_text( $data['buttonText'], EarnRuleFields::BUTTON_TEXT_MAX_LENGTH );
			if ( null === $button_text ) {
				/* translators: %d: maximum number of characters. */
				throw new RouteException( 'invalid-button-text', esc_html( sprintf( __( 'The button text must be plain text of at most %d characters.', 'leat-crm' ), EarnRuleFields::BUTTON_TEXT_MAX_LENGTH ) ), 400 );
			}
			$data['buttonText'] = $button_text;
		}

		if ( null !== $data['instructions'] ) {
			$instructions = EarnRuleFields::normalize_plain_text( $data['instructions'], EarnRuleFields::INSTRUCTIONS_MAX_LENGTH, true );
			if ( null === $instructions ) {
				/* translators: %d: maximum number of characters. */
				throw new RouteException( 'invalid-instructions', esc_html( sprintf( __( 'The instructions must be plain text of at most %d characters.', 'leat-crm' ), EarnRuleFields::INSTRUCTIONS_MAX_LENGTH ) ), 400 );
			}
			$data['instructions'] = $instructions;
		}

		if ( EarnRuleTypes::CUSTOM_EVENT === $type ) {
			$event_key = (string) ( $data['eventKey'] ?? ( $existing_rule['eventKey']['value'] ?? '' ) );

			if ( '' === $event_key && $is_activated ) {
				throw new RouteException( 'event-key-required', esc_html__( 'Enter an event key before activating this rule.', 'leat-crm' ), 400 );
			}

			if ( '' !== $event_key ) {
				$own_id = (int) ( $existing_rule['id'] ?? 0 );
				// Trashed rules count too: restoring one must not bring back a second rule for the same event.
				foreach ( $this->wp_repository->get_custom_event_rules( $event_key, array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ) ) as $rule ) {
					if ( (int) ( $rule['id'] ?? 0 ) !== $own_id ) {
						throw new RouteException( 'event-key-in-use', esc_html__( 'Another custom event rule already uses this event key.', 'leat-crm' ), 400 );
					}
				}
			}
		}

		return $data;
	}

	/**
	 * Earn reward for a customer.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws RouteException If the earn rule is not found, already claimed, or contact not found.
	 */
	public function earn_reward( WP_REST_Request $request ) {
		$data = array(
			'earn_rule_id' => $request->get_param( 'earnRuleId' ),
			'user_id'      => $request->get_param( 'userId' ) ?? get_current_user_id(),
		);

		try {
			$data = array(
				'earn_rule_id' => $request->get_param( 'earnRuleId' ),
				'user_id'      => $request->get_param( 'userId' ) ?? get_current_user_id(),
			);

			$post = $this->wp_repository->get_by_id( $data['earn_rule_id'] );

			// get_by_id returns the rule in any post status; only published ("Active") rules can be claimed.
			if ( ! $post || 'publish' !== ( $post['status']['value'] ?? '' ) ) {
				throw new RouteException( 'earn-rule-not-found', 'Earn rule not found', 404 );
			}

			// A rule that has not started yet, or has expired, cannot be claimed.
			if ( ! RuleSchedule::is_rule_active( $post ) ) {
				throw new RouteException( 'earn-rule-inactive', esc_html__( 'This reward is not available right now.', 'leat-crm' ), 403 );
			}

			// Only "click to claim" rules (social/account/birthday) may be awarded through this
			// client-facing endpoint. Server-side types such as PLACE_ORDER are earned from a
			// verified trigger and must never be claimable from a client-supplied request,
			// otherwise any enrolled customer could mint unlimited credits by replaying the call.
			if ( ! $this->wp_repository->is_type_manually_claimable( (string) ( $post['type']['value'] ?? '' ) ) ) {
				throw new RouteException( 'earn-rule-not-claimable', esc_html__( 'This reward cannot be claimed here.', 'leat-crm' ), 403 );
			}

			// A rule without credits awards nothing, and one with negative credits would take
			// credits away (Leat accepts negative receptions), so neither can be claimed.
			if ( (int) ( $post['credits']['value'] ?? 0 ) <= 0 ) {
				throw new RouteException( 'earn-rule-inactive', esc_html__( 'This reward is not available right now.', 'leat-crm' ), 403 );
			}

			// Check if the rule is claimable only once and if the user has already claimed it.
			if ( $this->wp_repository->is_rule_claimable_once( $data['earn_rule_id'] ) ) {
				if ( $this->wp_repository->has_user_claimed_rule( $data['user_id'], $data['earn_rule_id'] ) ) {
					throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
				}
			}

			// A newsletter sign-up needs a subscription type to subscribe to.
			if ( EarnRuleTypes::NEWSLETTER_SIGNUP === ( $post['type']['value'] ?? '' ) && '' === $this->marketing_consent->get_subscription_type_uuid() ) {
				throw new RouteException( 'newsletter-unavailable', esc_html__( 'This reward is not available right now.', 'leat-crm' ), 403 );
			}

			// Get the Leat UUID for the user - don't auto-create, user must be enrolled.
			$contact = RestUtils::get_member_contact( $this->leat_contact_repository, $data['user_id'] );
			$uuid    = $contact['uuid'] ?? null;

			if ( ! $uuid ) {
				throw new RouteException( 'earn-reward-no-contact', esc_html__( 'User not found in Leat. Please join the loyalty program first.', 'leat-crm' ), 404 );
			}

			// A rule limited to tiers is only for members in one of them. Checked before the
			// birthday and newsletter steps, which save, sync or subscribe before awarding.
			// A claim already under way passed this check when it started (the member may
			// be subscribed or have their birthday saved already), so finishing it is not
			// gated again: a tier change in between must not leave it without its credits.
			if ( ! $this->is_resuming_claim( (int) $data['user_id'], (int) $data['earn_rule_id'], (string) ( $post['type']['value'] ?? '' ) ) ) {
				$tier_check = $this->tier_gate->check( $post, (string) $uuid, (int) $data['user_id'] );
				if ( EarnRuleTierGate::NOT_IN_TIER === $tier_check ) {
					throw new RouteException( 'earn-rule-tier-restricted', esc_html__( 'This reward is only available to members of certain tiers.', 'leat-crm' ), 403 );
				}
				if ( EarnRuleTierGate::ALLOWED !== $tier_check ) {
					throw new RouteException( 'leat_unavailable', esc_html__( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ), 503 );
				}
			}

			$credits = $post['credits']['value'] ?? 0;

			if ( 'CELEBRATE_BIRTHDAY' === ( $post['type']['value'] ?? '' ) ) {
				return $this->earn_birthday_reward( $request, $data, $contact, (string) $uuid, (int) $credits );
			}

			if ( null !== $request->get_param( 'birthdate' ) ) {
				throw new RouteException( 'birthdate-not-allowed', esc_html__( 'A birthday can only be submitted for a birthday earn rule.', 'leat-crm' ), 400 );
			}

			if ( EarnRuleTypes::NEWSLETTER_SIGNUP === ( $post['type']['value'] ?? '' ) ) {
				return $this->earn_newsletter_reward( $data, (string) $uuid, (int) $credits );
			}

			$user_id      = (int) $data['user_id'];
			$earn_rule_id = (int) $data['earn_rule_id'];
			$lock         = $this->operation_lock->acquire( "earn-reward:{$user_id}:{$earn_rule_id}" );
			if ( null === $lock ) {
				throw new RouteException( 'earn-reward-busy', esc_html__( 'Your reward is already being processed. Please try again.', 'leat-crm' ), 409 );
			}

			try {
				// Revalidate inside the lock so concurrent requests cannot both award.
				if ( $this->wp_repository->is_rule_claimable_once( $earn_rule_id ) && $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
					throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
				}

				// Record the claim before issuing credits: the database refuses a second row for the same
				// user and rule, so a request that slipped past the lock still awards nothing.
				if ( ! $this->wp_contact_repository->add_reward_log( $user_id, $earn_rule_id, $credits ) ) {
					if ( $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
						throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
					}

					throw new RouteException( 'earn-reward-failed', esc_html__( 'The reward could not be recorded. Please try again.', 'leat-crm' ), 500 );
				}

				try {
					$outcome = $this->leat_credit_reception_repository->apply_credits_with_outcome( $uuid, (int) $credits );
				} catch ( \Throwable $e ) {
					$outcome = LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
				}

				if ( $outcome->is_rejected() ) {
					// Leat refused, so nothing was issued: the customer must be able to claim again.
					$this->wp_contact_repository->remove_reward_log( $user_id, $earn_rule_id );
					throw new RouteException( 'earn-reward-failed', esc_html__( 'The reward could not be issued. Please try again.', 'leat-crm' ), 502 );
				}

				if ( ! $outcome->is_confirmed() ) {
					// The credits may have been issued: keep the claim, so they are never issued twice.
					$this->keep_unconfirmed_claim( $user_id, (int) $earn_rule_id, (int) $credits, $outcome );
					$data['unconfirmed'] = true;
				}
			} finally {
				$this->operation_lock->release( $lock );
			}

			return new WP_REST_Response( $data );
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
			$this->logger->error( 'Failed to earn reward: ' . $e->getMessage() );
			return new WP_Error(
				'earn_reward_failed',
				esc_html__( 'Failed to earn reward', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Whether this claim resumes one that already started for this member and
	 * rule: a newsletter sign-up whose subscription succeeded but whose credits
	 * are still owed, or a birthday reward with saved progress.
	 *
	 * @param int    $user_id      WordPress user ID.
	 * @param int    $earn_rule_id Earn rule ID.
	 * @param string $type         Earn rule type.
	 * @return bool
	 */
	private function is_resuming_claim( int $user_id, int $earn_rule_id, string $type ): bool {
		if ( EarnRuleTypes::NEWSLETTER_SIGNUP === $type ) {
			return (int) get_user_meta( $user_id, self::NEWSLETTER_PENDING_META_KEY, true ) === $earn_rule_id;
		}

		if ( EarnRuleTypes::CELEBRATE_BIRTHDAY === $type ) {
			$pending = get_user_meta( $user_id, BirthdayService::PENDING_META_KEY, true );
			return is_array( $pending ) && (int) ( $pending['rule_id'] ?? 0 ) === $earn_rule_id;
		}

		return false;
	}

	/**
	 * Subscribe a member to the marketing subscription, then award the newsletter
	 * sign-up rule once.
	 *
	 * Only members who are not subscribed yet can earn it: subscribing someone who
	 * already is would award credits for nothing (members are subscribed
	 * automatically when their contact is created, which earns nothing). The
	 * subscription is read fresh from Leat inside the lock. When the subscription
	 * succeeds but the credits cannot be issued, a pending marker lets the retry
	 * finish the award although the member is subscribed by then.
	 *
	 * @param array  $data    Claim data.
	 * @param string $uuid    Contact UUID.
	 * @param int    $credits Credits to award.
	 * @return WP_REST_Response
	 * @throws RouteException When the member is already subscribed, or subscribing or awarding fails.
	 */
	private function earn_newsletter_reward( array $data, string $uuid, int $credits ): WP_REST_Response {
		$user_id      = (int) $data['user_id'];
		$earn_rule_id = (int) $data['earn_rule_id'];
		$lock         = $this->operation_lock->acquire( "earn-reward:{$user_id}:{$earn_rule_id}" );
		if ( null === $lock ) {
			throw new RouteException( 'earn-reward-busy', esc_html__( 'Your reward is already being processed. Please try again.', 'leat-crm' ), 409 );
		}

		try {
			// Revalidate inside the lock so concurrent requests cannot both award.
			if ( $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
				throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
			}

			$subscription_type_uuid = $this->marketing_consent->get_subscription_type_uuid();
			$is_resuming            = (int) get_user_meta( $user_id, self::NEWSLETTER_PENDING_META_KEY, true ) === $earn_rule_id;

			if ( ! $is_resuming ) {
				$fresh = $this->leat_contact_repository->get_by_uuid_status( $uuid );
				if ( 'ok' !== $fresh['status'] ) {
					throw new RouteException( 'leat_unavailable', esc_html__( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ), 503 );
				}

				foreach ( $fresh['contact']['subscriptions'] ?? array() as $subscription ) {
					if ( ( $subscription['type']['uuid'] ?? null ) === $subscription_type_uuid && ! empty( $subscription['is_subscribed'] ) ) {
						throw new RouteException( 'newsletter-already-subscribed', esc_html__( 'You are already subscribed to our newsletter.', 'leat-crm' ), 400 );
					}
				}

				if ( ! $this->marketing_consent->subscribe( $uuid ) ) {
					throw new RouteException( 'newsletter-subscribe-failed', esc_html__( 'You could not be subscribed. Please try again.', 'leat-crm' ), 502 );
				}

				update_user_meta( $user_id, self::NEWSLETTER_PENDING_META_KEY, $earn_rule_id );
			}

			// Record the claim before issuing credits: the database refuses a second row for the same user and rule.
			if ( ! $this->wp_contact_repository->add_reward_log( $user_id, $earn_rule_id, $credits ) ) {
				// @phpstan-ignore-next-line The claimed state can change while the subscription is made.
				if ( $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
					delete_user_meta( $user_id, self::NEWSLETTER_PENDING_META_KEY );
					throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
				}

				throw new RouteException( 'earn-reward-failed', esc_html__( 'The reward could not be recorded. Please try again.', 'leat-crm' ), 500 );
			}

			try {
				$outcome = $this->leat_credit_reception_repository->apply_credits_with_outcome( $uuid, (int) $credits );
			} catch ( \Throwable $e ) {
				$this->logger->error( 'Newsletter sign-up reward failed: ' . $e->getMessage(), array( 'earn_rule_id' => $earn_rule_id ) );
				$outcome = LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
			}

			if ( $outcome->is_rejected() ) {
				// Leat refused, so nothing was issued; the pending marker lets the subscribed member retry.
				$this->wp_contact_repository->remove_reward_log( $user_id, $earn_rule_id );
				throw new RouteException( 'newsletter-reward-failed', esc_html__( 'You are subscribed, but the reward could not be issued. Please try again.', 'leat-crm' ), 502 );
			}

			$response = array(
				'earn_rule_id' => $earn_rule_id,
				'user_id'      => $user_id,
			);

			if ( ! $outcome->is_confirmed() ) {
				// The credits may have been issued: keep the claim, so they are never issued twice.
				$this->keep_unconfirmed_claim( $user_id, (int) $earn_rule_id, (int) $credits, $outcome );
				$response['unconfirmed'] = true;
			}

			delete_user_meta( $user_id, self::NEWSLETTER_PENDING_META_KEY );

			return new WP_REST_Response( $response );
		} finally {
			$this->operation_lock->release( $lock );
		}
	}

	/**
	 * Save and synchronize a birthday before awarding its one-time reward.
	 *
	 * The pending state makes external steps resumable without issuing credits
	 * twice when a later step fails.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param array           $data Claim data.
	 * @param array           $contact Formatted contact.
	 * @param string          $uuid Contact UUID.
	 * @param int             $credits Credits to award.
	 * @return WP_REST_Response
	 * @throws RouteException When validation, synchronization, or awarding fails.
	 */
	private function earn_birthday_reward( WP_REST_Request $request, array $data, array $contact, string $uuid, int $credits ): WP_REST_Response {
		$birthdate = (string) $request->get_param( 'birthdate' );
		if ( ! BirthdayService::is_valid_input( $birthdate ) ) {
			throw new RouteException( 'invalid-birthdate', esc_html__( 'Please enter a valid birthday no more than 125 years ago and not in the future.', 'leat-crm' ), 400 );
		}

		$user_id      = (int) $data['user_id'];
		$earn_rule_id = (int) $data['earn_rule_id'];
		$lock         = $this->operation_lock->acquire( "birthday-reward:{$user_id}:{$earn_rule_id}" );
		if ( null === $lock ) {
			throw new RouteException( 'birthday-reward-busy', esc_html__( 'Your birthday reward is already being processed. Please try again.', 'leat-crm' ), 409 );
		}

		try {
			// Revalidate inside the lock so concurrent requests cannot both award.
			if ( $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
				throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
			}

			$pending     = get_user_meta( $user_id, BirthdayService::PENDING_META_KEY, true );
			$is_resuming = is_array( $pending ) && (int) ( $pending['rule_id'] ?? 0 ) === $earn_rule_id;
			$existing    = $this->birthday_service->get_birthday( $user_id, $contact );

			if ( $existing && ! $is_resuming ) {
				throw new RouteException( 'birthdate-already-set', esc_html__( 'Your birthday is already set.', 'leat-crm' ), 400 );
			}

			if ( ! $is_resuming ) {
				$pending = array(
					'rule_id'         => $earn_rule_id,
					'birthdate'       => $birthdate,
					'contact_synced'  => false,
					'credits_applied' => false,
				);
				update_user_meta( $user_id, BirthdayService::PENDING_META_KEY, $pending );
			} else {
				$birthdate = BirthdayService::normalize( $pending['birthdate'] ?? null ) ?? $birthdate;
			}

			$saved = $this->birthday_service->save_local( $user_id, $birthdate );
			if ( is_wp_error( $saved ) ) {
				$is_invalid = 'invalid_birthdate' === $saved->get_error_code();
				throw new RouteException(
					$is_invalid ? 'invalid-birthdate' : 'birthdate-save-failed',
					esc_html( $saved->get_error_message() ),
					$is_invalid ? 400 : 500
				);
			}

			if ( empty( $pending['contact_synced'] ) ) {
				if ( ! $this->birthday_service->sync_user( $user_id, $uuid ) ) {
					throw new RouteException( 'birthdate-sync-failed', esc_html__( 'Your birthday could not be synchronized. Please try again.', 'leat-crm' ), 502 );
				}
				$pending['contact_synced'] = true;
				update_user_meta( $user_id, BirthdayService::PENDING_META_KEY, $pending );
			}

			$unconfirmed = false;
			if ( empty( $pending['credits_applied'] ) ) {
				try {
					$outcome = $this->leat_credit_reception_repository->apply_credits_with_outcome( $uuid, (int) $credits );
				} catch ( \Throwable $e ) {
					$outcome = LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
				}

				if ( $outcome->is_rejected() ) {
					throw new RouteException( 'birthday-reward-failed', esc_html__( 'Your birthday was saved, but the reward could not be issued. Please try again.', 'leat-crm' ), 502 );
				}

				// Applied, or possibly applied: a retry must never issue the credits a second time.
				$pending['credits_applied'] = true;
				update_user_meta( $user_id, BirthdayService::PENDING_META_KEY, $pending );

				if ( ! $outcome->is_confirmed() ) {
					$this->keep_unconfirmed_claim( $user_id, (int) $earn_rule_id, (int) $credits, $outcome );
					$unconfirmed = true;
				}
			}

			if ( ! $this->wp_contact_repository->add_reward_log( $user_id, $earn_rule_id, $credits ) ) {
				// The database refused a second claim: another request already completed this award.
				// @phpstan-ignore-next-line The claimed state can change while the credits are issued.
				if ( $this->wp_repository->has_user_claimed_rule( $user_id, $earn_rule_id ) ) {
					delete_user_meta( $user_id, BirthdayService::PENDING_META_KEY );
					throw new RouteException( 'earn-rule-already-claimed', esc_html__( 'You have already claimed this.', 'leat-crm' ), 400 );
				}

				throw new RouteException( 'birthday-reward-log-failed', esc_html__( 'The reward was issued but completion could not be recorded. Please try again.', 'leat-crm' ), 500 );
			}

			delete_user_meta( $user_id, BirthdayService::PENDING_META_KEY );

			$response = array(
				'earn_rule_id' => $earn_rule_id,
				'user_id'      => $user_id,
				'birthdate'    => $birthdate,
			);
			if ( $unconfirmed ) {
				$response['unconfirmed'] = true;
			}

			return new WP_REST_Response( $response );
		} finally {
			$this->operation_lock->release( $lock );
		}
	}

	/**
	 * Keep a claim whose credits Leat did not confirm, and flag it for the merchant.
	 *
	 * @param int                    $user_id The customer.
	 * @param int                    $rule_id The earn rule.
	 * @param int                    $credits The credits that may have been issued.
	 * @param LoyaltyMutationOutcome $outcome Leat's answer.
	 * @return void
	 */
	private function keep_unconfirmed_claim( int $user_id, int $rule_id, int $credits, LoyaltyMutationOutcome $outcome ): void {
		UnconfirmedEarnAwards::record( $user_id, $rule_id, $credits, $outcome->get_message() );

		$this->logger->warning(
			'Earn rule claim not confirmed by Leat: the claim is kept, check the customer\'s balance in Leat',
			array(
				'user_id'      => $user_id,
				'earn_rule_id' => $rule_id,
				'credits'      => $credits,
				'detail'       => $outcome->get_message(),
			)
		);
	}
}
