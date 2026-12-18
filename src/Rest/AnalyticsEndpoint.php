<?php
/**
 * Loyalty analytics admin endpoint.
 *
 * Routes (admin-gated):
 * - GET  /wp-json/leat/v1/admin/analytics          The report for a period, cached for an hour.
 * - POST /wp-json/leat/v1/admin/analytics/refresh  Recompute the report for a period.
 *
 * Both take either `preset` (7, 30 or 90 days ending today) or `start` and `end` (Y-m-d).
 * They need `manage_woocommerce` (like every Leat admin route) and `view_woocommerce_reports`, the
 * capability WooCommerce Analytics uses, which the Leat Support role is deliberately denied.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\LoyaltyAnalyticsService;
use Leat\Logger;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Serves the Analytics tab and the admin home figures.
 */
class AnalyticsEndpoint {

	/**
	 * Report builder.
	 *
	 * @var LoyaltyAnalyticsService
	 */
	private LoyaltyAnalyticsService $analytics;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param LoyaltyAnalyticsService $analytics Report builder.
	 * @param Logger                  $logger    Logger.
	 */
	public function __construct( LoyaltyAnalyticsService $analytics, Logger $logger ) {
		$this->analytics = $analytics;
		$this->logger    = $logger;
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
			'/admin/analytics',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_report' ),
				'permission_callback' => array( self::class, 'can_view' ),
				'args'                => $this->period_args(),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/analytics/refresh',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'refresh_report' ),
				'permission_callback' => array( self::class, 'can_view' ),
				'args'                => $this->period_args(),
			)
		);
	}

	/**
	 * Whether the current user may see loyalty analytics.
	 *
	 * @return true|WP_Error
	 */
	public static function can_view() {
		$authorized = Middleware::is_authorized();
		if ( $authorized instanceof WP_Error ) {
			return $authorized;
		}

		if ( true !== $authorized || ! current_user_can( 'view_woocommerce_reports' ) ) {
			return new WP_Error( 'leat_rest_invalid_user', __( 'You are not allowed to view store reports.', 'leat-crm' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * GET: the report, from the cache when it is there.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_report( WP_REST_Request $request ) {
		return $this->respond( $request, false );
	}

	/**
	 * POST: recompute the report.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function refresh_report( WP_REST_Request $request ) {
		return $this->respond( $request, true );
	}

	/**
	 * Resolve the period and build the response.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param bool            $refresh Recompute even when cached.
	 * @return WP_REST_Response|WP_Error
	 */
	private function respond( WP_REST_Request $request, bool $refresh ) {
		$start  = (string) $request->get_param( 'start' );
		$end    = (string) $request->get_param( 'end' );
		$preset = $request->get_param( 'preset' );

		// A custom period wins when both of its dates are given; otherwise the last 30 days.
		$custom = '' !== $start || '' !== $end;
		$preset = $custom ? null : ( null === $preset || '' === $preset ? 30 : (int) $preset );

		try {
			$period = LoyaltyAnalyticsService::resolve_period( $preset, $custom ? $start : null, $custom ? $end : null, new \DateTimeImmutable( 'now', wp_timezone() ) );
		} catch ( \InvalidArgumentException $error ) {
			return new WP_Error( 'leat_analytics_invalid_period', $error->getMessage(), array( 'status' => 400 ) );
		}

		try {
			$report = $this->analytics->get_report( $period['start'], $period['end'], $refresh );
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Loyalty analytics failed: ' . $error->getMessage() );

			return new WP_Error( 'leat_analytics_failed', __( 'The analytics could not be calculated. Please try again.', 'leat-crm' ), array( 'status' => 500 ) );
		}

		$report['preset'] = $preset;

		return new WP_REST_Response( $report, 200 );
	}

	/**
	 * Arguments shared by both routes.
	 *
	 * @return array
	 */
	private function period_args(): array {
		return array(
			'preset' => array(
				'type'              => 'integer',
				'enum'              => LoyaltyAnalyticsService::PRESETS,
				'required'          => false,
				'sanitize_callback' => 'absint',
			),
			'start'  => array(
				'type'              => 'string',
				'required'          => false,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'end'    => array(
				'type'              => 'string',
				'required'          => false,
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}
}
