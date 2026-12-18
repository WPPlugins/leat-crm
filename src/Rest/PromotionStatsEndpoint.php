<?php
/**
 * Promotion stats admin endpoint.
 *
 * Routes (admin-gated, read-only), `{id}` being the promotion's post ID:
 * - GET  /wp-json/leat/v1/admin/promotions/{id}/stats          Stats, cached for a few minutes.
 * - POST /wp-json/leat/v1/admin/promotions/{id}/stats/refresh  Fetch them again.
 * - GET  /wp-json/leat/v1/admin/promotions/{id}/vouchers       One page of voucher codes.
 *
 * Same capabilities as the analytics routes: `manage_woocommerce` and `view_woocommerce_reports`.
 * Nothing calls Leat until the merchant opens a promotion.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\PromotionStatsService;
use Leat\Infrastructure\Constants\WPPromotionRuleMetaKeys;
use Leat\Logger;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Serves the stats panel of a promotion.
 */
class PromotionStatsEndpoint {

	/**
	 * Stats builder.
	 *
	 * @var PromotionStatsService
	 */
	private PromotionStatsService $stats;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param PromotionStatsService $stats  Stats builder.
	 * @param Logger                $logger Logger.
	 */
	public function __construct( PromotionStatsService $stats, Logger $logger ) {
		$this->stats  = $stats;
		$this->logger = $logger;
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
		$id = array(
			'type'              => 'integer',
			'required'          => true,
			'sanitize_callback' => 'absint',
		);

		$routes = array(
			'/stats'         => array( \WP_REST_Server::READABLE, 'get_stats', array( 'id' => $id ) ),
			'/stats/refresh' => array( \WP_REST_Server::CREATABLE, 'refresh_stats', array( 'id' => $id ) ),
			'/vouchers'      => array(
				\WP_REST_Server::READABLE,
				'get_vouchers',
				array(
					'id'       => $id,
					'page'     => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 25,
						'minimum'           => 1,
						'maximum'           => PromotionStatsService::MAX_PER_PAGE,
						'sanitize_callback' => 'absint',
					),
					'refresh'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			),
		);

		foreach ( $routes as $route => $definition ) {
			register_rest_route(
				'leat/v1',
				'/admin/promotions/(?P<id>\d+)' . $route,
				array(
					'methods'             => $definition[0],
					'callback'            => array( $this, $definition[1] ),
					'permission_callback' => array( AnalyticsEndpoint::class, 'can_view' ),
					'args'                => $definition[2],
				)
			);
		}
	}

	/**
	 * GET: stats from the cache when it is there.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_stats( WP_REST_Request $request ) {
		return $this->stats_response( $request, false );
	}

	/**
	 * POST: fetch the stats again.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function refresh_stats( WP_REST_Request $request ) {
		return $this->stats_response( $request, true );
	}

	/**
	 * GET: one page of voucher codes.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_vouchers( WP_REST_Request $request ) {
		$promotion = $this->promotion( $request );
		if ( $promotion instanceof WP_Error ) {
			return $promotion;
		}

		try {
			$list = $this->stats->get_vouchers(
				$promotion['uuid'],
				max( 1, (int) $request->get_param( 'page' ) ),
				(int) $request->get_param( 'per_page' ),
				(bool) $request->get_param( 'refresh' )
			);
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Promotion voucher list failed: ' . $error->getMessage() );
			$list = null;
		}

		if ( null === $list ) {
			return $this->unreachable();
		}

		return new WP_REST_Response( $list, 200 );
	}

	/**
	 * Build the stats response.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param bool            $refresh Fetch again even when cached.
	 * @return WP_REST_Response|WP_Error
	 */
	private function stats_response( WP_REST_Request $request, bool $refresh ) {
		$promotion = $this->promotion( $request );
		if ( $promotion instanceof WP_Error ) {
			return $promotion;
		}

		try {
			$stats = $this->stats->get_stats( $promotion['uuid'], $promotion['redemptions_per_voucher'], $refresh );
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Promotion stats failed: ' . $error->getMessage() );
			$stats = null;
		}

		if ( null === $stats ) {
			return $this->unreachable();
		}

		return new WP_REST_Response( $stats, 200 );
	}

	/**
	 * Resolve the promotion rule behind the route. Only a synced promotion rule qualifies, so the
	 * route cannot be pointed at an arbitrary Leat UUID.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{uuid:string, redemptions_per_voucher:int|null}|WP_Error
	 */
	private function promotion( WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'id' ) );
		$uuid = $post && 'leat_promotion_rule' === $post->post_type
			? (string) get_post_meta( $post->ID, WPPromotionRuleMetaKeys::UUID, true )
			: '';

		if ( '' === $uuid ) {
			return new WP_Error( 'leat_promotion_unknown', __( 'This promotion is not synced with Leat.', 'leat-crm' ), array( 'status' => 404 ) );
		}

		$per_voucher = get_post_meta( $post->ID, WPPromotionRuleMetaKeys::REDEMPTIONS_PER_VOUCHER, true );

		return array(
			'uuid'                    => $uuid,
			'redemptions_per_voucher' => is_numeric( $per_voucher ) ? (int) $per_voucher : null,
		);
	}

	/**
	 * Error for a Leat that could not be read.
	 *
	 * @return WP_Error
	 */
	private function unreachable(): WP_Error {
		return new WP_Error( 'leat_promotion_stats_failed', __( 'Leat could not be reached. Please try again.', 'leat-crm' ), array( 'status' => 502 ) );
	}
}
