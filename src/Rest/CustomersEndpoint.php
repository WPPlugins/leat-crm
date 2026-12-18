<?php
/**
 * Customers admin endpoint for the Leat plugin.
 *
 * Routes (all admin-gated):
 * - GET  /wp-json/leat/v1/admin/customers                  List enrolled members.
 * - GET  /wp-json/leat/v1/admin/customers/{id}             Customer detail.
 * - GET  /wp-json/leat/v1/admin/customers/{id}/activities  Loyalty activity feed.
 * - POST /wp-json/leat/v1/admin/customers/{id}/adjust-points  Adjust points.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\UnconfirmedEarnAwards;
use Leat\Utils\TranslatedText;
use Leat\Settings;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\Interfaces\LeatLoyaltyTransactionRepositoryInterface;
use Leat\Application\Services\CustomerEngagement;
use Leat\Application\Services\CustomerLoyaltyRefresh;
use Leat\Application\Services\CustomerTierCatalog;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Repositories\CustomerOrderTotalsRepository;
use Leat\Infrastructure\Repositories\LeatContactLoyaltyRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Infrastructure\Services\CustomerLoyaltySnapshotStore;
use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RestUtils;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides admin endpoints for the Customers view.
 */
class CustomersEndpoint {

	const MAX_PER_PAGE = 100;

	/**
	 * Cap on how many of the customer's most-recent orders we scan for gift cards.
	 * Keeps the (read-only, order-local) scan bounded on high-volume customers.
	 */
	const MAX_GIFTCARD_ORDERS = 50;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Leat contact repository instance.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $leat_contact_repository;

	/**
	 * Leat tier repository instance.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private $leat_tier_repository;

	/**
	 * Leat credit reception repository instance.
	 *
	 * @var LeatCreditReceptionRepositoryInterface
	 */
	private $leat_credit_reception_repository;

	/**
	 * Leat loyalty transaction repository instance.
	 *
	 * @var LeatLoyaltyTransactionRepositoryInterface
	 */
	private $leat_loyalty_transaction_repository;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Stored points balance and tier per member.
	 *
	 * @var CustomerLoyaltySnapshotStore
	 */
	private CustomerLoyaltySnapshotStore $snapshots;

	/**
	 * Order count and total spent for a page of members.
	 *
	 * @var CustomerOrderTotalsRepository
	 */
	private CustomerOrderTotalsRepository $order_totals;

	/**
	 * Background refresh of the stored balance and tier.
	 *
	 * @var CustomerLoyaltyRefresh
	 */
	private CustomerLoyaltyRefresh $refresh;

	/**
	 * Tiers for the list tabs.
	 *
	 * @var CustomerTierCatalog
	 */
	private CustomerTierCatalog $tier_catalog;

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Logger                                    $logger                              Logger.
	 * @param LeatContactRepositoryInterface            $leat_contact_repository             Contact repo.
	 * @param LeatTierRepositoryInterface               $leat_tier_repository                Tier repo.
	 * @param LeatCreditReceptionRepositoryInterface    $leat_credit_reception_repository    Credit repo.
	 * @param LeatLoyaltyTransactionRepositoryInterface $leat_loyalty_transaction_repository Activity repo.
	 * @param ContactIdentityStore                      $identity_store                       Contact identity store.
	 * @param CustomerLoyaltySnapshotStore              $snapshots                            Stored balance and tier per member.
	 * @param CustomerOrderTotalsRepository             $order_totals                         Order count and total spent per page.
	 * @param CustomerLoyaltyRefresh                    $refresh                              Background refresh of the stored balance and tier.
	 * @param CustomerTierCatalog                       $tier_catalog                         Tiers for the list tabs.
	 * @param Settings                                  $settings                             Plugin settings (the store's name for credits).
	 */
	public function __construct(
		Logger $logger,
		LeatContactRepositoryInterface $leat_contact_repository,
		LeatTierRepositoryInterface $leat_tier_repository,
		LeatCreditReceptionRepositoryInterface $leat_credit_reception_repository,
		LeatLoyaltyTransactionRepositoryInterface $leat_loyalty_transaction_repository,
		ContactIdentityStore $identity_store,
		CustomerLoyaltySnapshotStore $snapshots,
		CustomerOrderTotalsRepository $order_totals,
		CustomerLoyaltyRefresh $refresh,
		CustomerTierCatalog $tier_catalog,
		Settings $settings
	) {
		$this->logger                              = $logger;
		$this->leat_contact_repository             = $leat_contact_repository;
		$this->leat_tier_repository                = $leat_tier_repository;
		$this->leat_credit_reception_repository    = $leat_credit_reception_repository;
		$this->leat_loyalty_transaction_repository = $leat_loyalty_transaction_repository;
		$this->identity_store                      = $identity_store;
		$this->snapshots                           = $snapshots;
		$this->order_totals                        = $order_totals;
		$this->refresh                             = $refresh;
		$this->tier_catalog                        = $tier_catalog;
		$this->settings                            = $settings;
	}

	/**
	 * The store's name for credits, in the current language.
	 *
	 * @return string
	 */
	private function credits_name(): string {
		$name = (string) TranslatedText::get_text( $this->settings->get_setting_value_by_id( 'credits_name' ) );

		return '' !== $name ? $name : _x( 'points', 'credits name when none is set', 'leat-crm' );
	}

	/**
	 * Bootstraps route registration.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			'leat/v1',
			'/admin/customers',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_customers' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'page'     => array(
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 20,
						'sanitize_callback' => 'absint',
					),
					'search'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'orderby'  => array(
						'type'              => 'string',
						'default'           => 'registered',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'order'    => array(
						'type'              => 'string',
						'default'           => 'desc',
						'sanitize_callback' => 'sanitize_text_field',
					),
					// Tier UUID from the list's tabs; empty lists every member.
					'tier'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_customer' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/activities',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_customer_activities' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'    => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'page'  => array(
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'limit' => array(
						'type'              => 'integer',
						'default'           => 10,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/giftcards',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_customer_giftcards' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/adjust-points',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'adjust_points' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'      => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					// NOTE: no absint here — it would strip the sign off deductions.
					'credits' => array( 'required' => true ),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/unconfirmed-awards/(?P<rule_id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'clear_unconfirmed_award' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'      => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'rule_id' => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * DELETE /admin/customers/{id}/unconfirmed-awards/{rule_id} — the merchant checked the award in Leat.
	 *
	 * Only the reminder goes; the claim stays, so the customer can't claim the rule again.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function clear_unconfirmed_award( WP_REST_Request $request ): WP_REST_Response {
		$user_id = (int) $request->get_param( 'id' );
		$rule_id = (int) $request->get_param( 'rule_id' );

		UnconfirmedEarnAwards::clear( $user_id, $rule_id );

		return new WP_REST_Response( array( 'unconfirmed_awards' => UnconfirmedEarnAwards::for_display( $user_id, $this->credits_name() ) ), 200 );
	}

	/**
	 * Build the WP_User_Query args for the enrolled-members list.
	 *
	 * A tier filters on the tier stored for each member (CustomerLoyaltySnapshotStore), so a
	 * tier tab paginates in SQL like the full list. Members whose tier was never read yet are
	 * only in the full list.
	 *
	 * @param array $params Request params (page, per_page, search, orderby, order, tier).
	 * @return array
	 */
	public function build_list_query_args( array $params ): array {
		$page     = max( 1, (int) ( $params['page'] ?? 1 ) );
		$per_page = (int) ( $params['per_page'] ?? 20 );
		$per_page = max( 1, min( self::MAX_PER_PAGE, $per_page ) );

		$orderby_map = array(
			'registered' => 'registered',
			'name'       => 'display_name',
		);
		$orderby     = isset( $orderby_map[ $params['orderby'] ?? '' ] ) ? $orderby_map[ $params['orderby'] ] : 'registered';
		$order       = ( isset( $params['order'] ) && 'asc' === strtolower( (string) $params['order'] ) ) ? 'ASC' : 'DESC';

		$meta_query = $this->identity_store->get_enrolled_meta_query();
		$tier       = trim( (string) ( $params['tier'] ?? '' ) );
		if ( '' !== $tier ) {
			$meta_query = array(
				'relation' => 'AND',
				$meta_query,
				$this->snapshots->get_tier_meta_clause( $tier ),
			);
		}

		$args = array(
			'number'      => $per_page,
			'offset'      => ( $page - 1 ) * $per_page,
			'count_total' => true,
			'orderby'     => $orderby,
			'order'       => $order,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering enrolled members is the point of the view.
			'meta_query'  => $meta_query,
			'fields'      => 'all',
		);

		$search = trim( (string) ( $params['search'] ?? '' ) );
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'user_nicename', 'display_name' );
		}

		return $args;
	}

	/**
	 * Build a single list row for a member.
	 *
	 * Takes no Leat call: points, tier and loyalty activity come from the stored copy, orders and
	 * total spent from the batch read for the page.
	 *
	 * @param int                                                                                      $user_id      WP user ID.
	 * @param string                                                                                   $display_name Display name.
	 * @param string                                                                                   $email        Email.
	 * @param string                                                                                   $registered   WP `user_registered` (GMT) string.
	 * @param array                                                                                    $roles        WP roles.
	 * @param array{orders_count: int, total_spent: float}                                             $totals       Order count and total spent.
	 * @param array{credits: int|null, tier_uuid: string|null, tier_name: string, synced_at: int|null} $snapshot   Stored balance and tier.
	 * @param array<string, string>                                                                    $tier_names   Tier UUID => current name.
	 * @return array
	 */
	public function build_customer_row( int $user_id, string $display_name, string $email, string $registered, array $roles, array $totals, array $snapshot, array $tier_names = array() ): array {
		$tier = null;
		if ( null !== $snapshot['tier_uuid'] && '' !== $snapshot['tier_uuid'] ) {
			$uuid = $snapshot['tier_uuid'];
			$tier = array(
				'uuid' => $uuid,
				// The current name, so a renamed tier shows its new name; the stored one while Leat is away.
				'name' => isset( $tier_names[ $uuid ] ) ? $tier_names[ $uuid ] : $snapshot['tier_name'],
			);
		}

		return array(
			'wp_user_id'      => $user_id,
			'display_name'    => $display_name,
			'email'           => $email,
			'date_registered' => $registered,
			'roles'           => $roles,
			'orders_count'    => (int) $totals['orders_count'],
			'total_spent'     => (float) $totals['total_spent'],
			'currency'        => get_woocommerce_currency(),
			'points'          => $snapshot['credits'],
			'tier'            => $tier,
			// True once points and tier were read from Leat; false = not read yet.
			'loyalty_known'   => null !== $snapshot['synced_at'],
			'loyalty_as_of'   => null !== $snapshot['synced_at'] ? gmdate( 'c', $snapshot['synced_at'] ) : null,
			'segment'         => CustomerEngagement::label(
				CustomerEngagement::classify(
					$snapshot['last_activity'] ?? null,
					$snapshot['credits_received'] ?? null,
					$snapshot['credits'],
					(int) ( $snapshot['joined_at'] ?? self::utc_timestamp( $registered ) ),
					time(),
					wp_timezone()
				)
			),
		);
	}

	/**
	 * WP `user_registered` as a timestamp.
	 *
	 * @param string $registered GMT datetime.
	 * @return int 0 when empty or invalid.
	 */
	private static function utc_timestamp( string $registered ): int {
		$date = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $registered, new \DateTimeZone( 'UTC' ) );

		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * GET /admin/customers — paginated enrolled-member list.
	 *
	 * Reads WordPress and WooCommerce only, plus one tier-list read that is cached and skipped
	 * while Leat is unreachable: never a Leat call per row. Starts the background refresh when
	 * the stored balances and tiers are stale.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_customers( WP_REST_Request $request ) {
		$params = array(
			'page'     => $request->get_param( 'page' ),
			'per_page' => $request->get_param( 'per_page' ),
			'search'   => $request->get_param( 'search' ),
			'orderby'  => $request->get_param( 'orderby' ),
			'order'    => $request->get_param( 'order' ),
			'tier'     => $request->get_param( 'tier' ),
		);

		$args     = $this->build_list_query_args( $params );
		$query    = new \WP_User_Query( $args );
		$per_page = $args['number'];
		$page     = (int) ( $args['offset'] / $per_page ) + 1;

		$users    = (array) $query->get_results();
		$user_ids = array();
		foreach ( $users as $user ) {
			$user_ids[] = (int) $user->ID;
		}

		$totals    = $this->order_totals->get_for_users( $user_ids );
		$snapshots = $this->snapshots->get_many( $user_ids );
		$catalog   = $this->tier_catalog->get();

		$tier_names = array();
		foreach ( $catalog['tiers'] as $tier ) {
			$tier_names[ $tier['uuid'] ] = $tier['name'];
		}

		$rows = array();
		foreach ( $users as $user ) {
			$id     = (int) $user->ID;
			$rows[] = $this->build_customer_row(
				$id,
				(string) $user->display_name,
				(string) $user->user_email,
				(string) $user->user_registered,
				(array) $user->roles,
				$totals[ $id ] ?? array(
					'orders_count' => 0,
					'total_spent'  => 0.0,
				),
				$snapshots[ $id ] ?? array(
					'credits'   => null,
					'tier_uuid' => null,
					'tier_name' => '',
					'synced_at' => null,
				),
				$tier_names
			);
		}

		$total = (int) $query->get_total();

		$this->refresh->note_list_viewed();
		$this->refresh->maybe_start();
		$refresh = $this->refresh->status();

		return new WP_REST_Response(
			array(
				'customers'  => $rows,
				'pagination' => array(
					'total'       => $total,
					'total_pages' => (int) ceil( $total / $per_page ),
					'page'        => $page,
					'per_page'    => $per_page,
				),
				'tiers'      => array_map(
					static function ( array $tier ): array {
						return array(
							'uuid' => $tier['uuid'],
							'name' => $tier['name'],
						);
					},
					$catalog['tiers']
				),
				'loyalty'    => array(
					'leat_available' => $catalog['available'],
					'refreshing'     => $refresh['refreshing'],
					'refreshed_at'   => null !== $refresh['refreshed_at'] ? gmdate( 'c', $refresh['refreshed_at'] ) : null,
					'refresh_failed' => null !== $refresh['failed_at'],
				),
			)
		);
	}

	/**
	 * GET /admin/customers/{id} — customer detail with distinct states.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_customer( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$user    = get_user_by( 'id', $user_id );

		if ( ! $user ) {
			return new WP_REST_Response( array( 'state' => 'not_enrolled' ), 200 );
		}

		$result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id );

		if ( 'not_found' === $result['status'] ) {
			$state = ! empty( $result['was_cached'] ) ? 'contact_missing' : 'not_enrolled';
			return new WP_REST_Response( array( 'state' => $state ), 200 );
		}
		if ( 'ok' !== $result['status'] ) {
			return new WP_REST_Response( array( 'state' => 'leat_unavailable' ), 200 );
		}

		$uuid       = (string) $result['contact']['uuid'];
		$edit_url   = current_user_can( 'edit_user', $user_id ) ? get_edit_user_link( $user_id ) : null;
		$last_login = get_user_meta( $user_id, 'leat_last_login', true );

		// Opening a customer reads fresh points and tier, so the list's stored copy is updated too.
		// A failed tier read keeps the stored copy rather than recording "no tier".
		$tier_result = $this->leat_tier_repository->get_by_contact_uuid_status( $uuid );
		$tier        = 'ok' === $tier_result['status'] ? $tier_result['tier'] : null;
		if ( 'ok' === $tier_result['status'] ) {
			$this->snapshots->record(
				$user_id,
				(int) ( $result['contact']['balance']['credits'] ?? 0 ),
				CustomerLoyaltyRefresh::tier_from_formatted( $tier ),
				null,
				LeatContactLoyaltyRepository::engagement_from_values( (array) ( $result['contact']['attributes'] ?? array() ) )
			);
		}

		return new WP_REST_Response(
			array(
				'state'    => 'ok',
				'customer' => array(
					'contact'            => $result['contact'],
					'tier'               => $tier,
					'orders_count'       => (int) wc_get_customer_order_count( $user_id ),
					'total_spent'        => (float) wc_get_customer_total_spent( $user_id ),
					'currency'           => get_woocommerce_currency(),
					'edit_url'           => $edit_url,
					'date_registered'    => (string) $user->user_registered,
					'roles'              => (array) $user->roles,
					'last_login'         => $last_login ? $last_login : null,
					// Earn rule awards whose answer from Leat was lost: the merchant checks them in Leat.
					'unconfirmed_awards' => UnconfirmedEarnAwards::for_display( $user_id, $this->credits_name() ),
				),
			),
			200
		);
	}

	/**
	 * GET /admin/customers/{id}/activities — paginated loyalty activity feed.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_customer_activities( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$page    = max( 1, (int) $request->get_param( 'page' ) );
		$limit   = max( 1, min( 50, (int) $request->get_param( 'limit' ) ) );

		$contact_result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id );
		if ( 'not_found' === $contact_result['status'] ) {
			return new WP_REST_Response(
				array(
					'activities' => array(),
					'pagination' => array(
						'page'      => $page,
						'limit'     => $limit,
						'total'     => 0,
						'last_page' => $page,
						'has_more'  => false,
					),
				),
				200
			);
		}
		if ( 'ok' !== $contact_result['status'] ) {
			return RestUtils::leat_unavailable_error();
		}

		$uuid   = (string) $contact_result['contact']['uuid'];
		$result = $this->leat_loyalty_transaction_repository->get_for_contact( $uuid, $page, $limit );
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * GET /admin/customers/{id}/giftcards — gift cards bought and used by the customer.
	 *
	 * Read-only and entirely order-local: no Leat API call (there is no
	 * contact→giftcard lookup, and an order scan avoids the offline-fatal API paths).
	 * "Purchased" = cards issued from this customer's own orders; "redeemed" = cards
	 * applied as payment on this customer's own orders. Cards a customer merely
	 * *received* (bought by someone else, sent to their email) are not included.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_customer_giftcards( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$user    = get_user_by( 'id', $user_id );

		$empty = array(
			'purchased' => array(),
			'redeemed'  => array(),
			'counts'    => array(
				'purchased' => 0,
				'redeemed'  => 0,
			),
			'truncated' => false,
		);

		if ( ! $user || ! function_exists( 'wc_get_orders' ) ) {
			return new WP_REST_Response( $empty, 200 );
		}

		$orders = wc_get_orders(
			array(
				'customer' => $user_id,
				'limit'    => self::MAX_GIFTCARD_ORDERS,
				'orderby'  => 'date',
				'order'    => 'DESC',
				'type'     => 'shop_order',
				'status'   => 'any',
			)
		);

		if ( ! is_array( $orders ) ) {
			return new WP_REST_Response( $empty, 200 );
		}

		$purchased = array();
		$redeemed  = array();
		foreach ( $orders as $order ) {
			$extracted = $this->extract_order_giftcards( $order );
			$purchased = array_merge( $purchased, $extracted['purchased'] );
			$redeemed  = array_merge( $redeemed, $extracted['redeemed'] );
		}

		return new WP_REST_Response(
			array(
				'purchased' => $purchased,
				'redeemed'  => $redeemed,
				'counts'    => array(
					'purchased' => count( $purchased ),
					'redeemed'  => count( $redeemed ),
				),
				'truncated' => count( $orders ) >= self::MAX_GIFTCARD_ORDERS,
			),
			200
		);
	}

	/**
	 * Extract gift-card purchases and redemptions recorded on a single WC order.
	 *
	 * Public + framework-light so the order-meta parsing can be unit-tested against a
	 * mocked order without a live WooCommerce install.
	 *
	 * @param object $order A WC_Order (or compatible) instance.
	 * @return array{purchased: array<int,array<string,mixed>>, redeemed: array<int,array<string,mixed>>}
	 */
	public function extract_order_giftcards( $order ): array {
		$purchased = array();
		$redeemed  = array();

		if ( ! is_object( $order ) || ! is_callable( array( $order, 'get_id' ) ) ) {
			return array(
				'purchased' => $purchased,
				'redeemed'  => $redeemed,
			);
		}

		/**
		 * Narrow the validated order type for static analysis.
		 *
		 * @var \WC_Order $order
		 */

		$order_id = (int) $order->get_id();
		$number   = is_callable( array( $order, 'get_order_number' ) ) ? (string) $order->get_order_number() : (string) $order_id;
		$currency = is_callable( array( $order, 'get_currency' ) ) ? (string) $order->get_currency() : get_woocommerce_currency();
		$edit_url = is_callable( array( $order, 'get_edit_order_url' ) ) ? $order->get_edit_order_url() : null;

		$date     = null;
		$date_obj = is_callable( array( $order, 'get_date_created' ) ) ? $order->get_date_created() : null;
		if ( is_object( $date_obj ) && is_callable( array( $date_obj, 'date' ) ) ) {
			$date = $date_obj->date( 'c' );
		}

		// --- Purchased (issued) gift cards: per-card item meta written at creation. ---
		if ( $order->get_meta( WCOrders::GIFT_CARD_CREATED ) ) {
			$recipient = (string) $order->get_meta( WCOrders::GIFT_CARD_RECIPIENT_EMAIL );
			if ( '' === $recipient ) {
				$recipient = (string) $order->get_meta( WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL );
			}

			foreach ( $order->get_items() as $item ) {
				/**
				 * Narrow the order item type for static analysis.
				 *
				 * @var \WC_Order_Item_Product $item
				 */
				$item_id  = (int) $item->get_id();
				$quantity = (int) $item->get_quantity();
				if ( $quantity < 1 ) {
					$quantity = 1;
				}

				$line_total = (float) $item->get_total() + (float) $item->get_total_tax();
				$per_card   = round( $line_total / $quantity, 2 );

				for ( $i = 1; $i <= $quantity; $i++ ) {
					$uuid = (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_UUID . '_' . $i, true );
					if ( '' === $uuid ) {
						continue;
					}

					$expires_ts = wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_EXPIRES_AT . '_' . $i, true );

					$purchased[] = array(
						'uuid'            => $uuid,
						'order_id'        => $order_id,
						'order_number'    => $number,
						'order_url'       => $edit_url,
						'date'            => $date,
						'product_name'    => (string) $item->get_name(),
						'amount'          => $per_card,
						'currency'        => $currency,
						'recipient_email' => '' !== $recipient ? $recipient : null,
						'expires_at'      => $expires_ts ? (int) $expires_ts : null,
						'email_sent'      => (bool) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, true ),
						'withdrawn'       => (bool) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i, true ),
					);
				}
			}
		}

		// --- Redeemed gift cards: repeatable order meta written at checkout redemption. ---
		$txns = $order->get_meta( '_leat_gift_card_transaction', false );
		if ( is_array( $txns ) ) {
			foreach ( $txns as $meta ) {
				// WC returns an array of WC_Meta_Data; unwrap to the stored value array.
				if ( is_object( $meta ) && is_callable( array( $meta, 'get_data' ) ) ) {
					$data  = $meta->get_data();
					$value = isset( $data['value'] ) ? $data['value'] : array();
				} else {
					$value = $meta;
				}

				if ( ! is_array( $value ) || empty( $value['card_uuid'] ) ) {
					continue;
				}

				$amount_cents = isset( $value['amount'] ) ? (int) $value['amount'] : 0;

				$redeemed[] = array(
					'card_uuid'        => (string) $value['card_uuid'],
					'card_code'        => isset( $value['card_code'] ) ? (string) $value['card_code'] : null,
					'transaction_uuid' => isset( $value['transaction_uuid'] ) ? (string) $value['transaction_uuid'] : null,
					'amount'           => round( $amount_cents / 100, 2 ),
					'currency'         => $currency,
					'order_id'         => $order_id,
					'order_number'     => $number,
					'order_url'        => $edit_url,
					'date'             => $date,
				);
			}
		}

		return array(
			'purchased' => $purchased,
			'redeemed'  => $redeemed,
		);
	}

	/**
	 * POST /admin/customers/{id}/adjust-points — add or deduct credits.
	 *
	 * A refusal Leat answered is `adjust_failed` (safe to try again). A lost or
	 * unreadable answer is `adjust_unconfirmed`: Leat may have booked the credits,
	 * so the admin checks the balance instead of retrying blindly (#247).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function adjust_points( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$raw     = $request->get_param( 'credits' );

		// Must be a non-zero integer. Reject floats, strings, and 0.
		// phpcs:ignore WordPress.PHP.YodaConditions.NotYoda -- symmetric float equality check; both operands derive from $raw.
		if ( ! is_numeric( $raw ) || (float) $raw !== (float) (int) $raw || 0 === (int) $raw ) {
			return new WP_Error( 'invalid_credits', esc_html__( 'Points must be a non-zero whole number.', 'leat-crm' ), array( 'status' => 400 ) );
		}
		$credits = (int) $raw;

		$contact_result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id );
		if ( 'not_found' === $contact_result['status'] ) {
			return new WP_Error( 'not_enrolled', esc_html__( 'This user is not enrolled in the loyalty program.', 'leat-crm' ), array( 'status' => 404 ) );
		}
		if ( 'ok' !== $contact_result['status'] ) {
			return RestUtils::leat_unavailable_error();
		}
		$uuid = (string) $contact_result['contact']['uuid'];

		if ( '' === (string) get_option( 'leat_shop_uuid', '' ) ) {
			return new WP_Error( 'shop_not_configured', esc_html__( 'No Leat shop is configured. Set a shop in the plugin settings first.', 'leat-crm' ), array( 'status' => 400 ) );
		}

		// A credit reception is not idempotent: when Leat's answer is lost it may already have
		// booked the credits, so only a refusal Leat answered is safe to try again.
		$outcome = $this->leat_credit_reception_repository->apply_credits_with_outcome( $uuid, $credits );
		if ( $outcome->is_rejected() ) {
			$this->logger->error(
				'Failed to adjust customer points',
				array(
					'uuid'    => $uuid,
					'credits' => $credits,
					'detail'  => $outcome->get_message(),
				)
			);
			return new WP_Error( 'adjust_failed', esc_html__( 'Could not adjust points. Please try again.', 'leat-crm' ), array( 'status' => 502 ) );
		}
		if ( $outcome->is_ambiguous() ) {
			$this->logger->warning(
				'Could not confirm whether Leat applied a points adjustment',
				array(
					'uuid'    => $uuid,
					'credits' => $credits,
					'detail'  => $outcome->get_message(),
				)
			);
			return new WP_Error(
				'adjust_unconfirmed',
				esc_html__( 'Leat did not confirm this adjustment, so it may still have gone through. Check the customer\'s points balance and activity before you try again.', 'leat-crm' ),
				array( 'status' => 502 )
			);
		}

		// Re-fetch the authoritative balance.
		$contact = $this->leat_contact_repository->get_by_uuid( $uuid );
		$balance = ( is_array( $contact ) && isset( $contact['balance']['credits'] ) ) ? (int) $contact['balance']['credits'] : null;
		if ( null !== $balance ) {
			$this->snapshots->record_credits( $user_id, $balance );
		}

		return new WP_REST_Response( array( 'balance' => $balance ), 200 );
	}
}
