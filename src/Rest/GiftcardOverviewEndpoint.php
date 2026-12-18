<?php
/**
 * Gift card and prepaid overview admin endpoint.
 *
 * Routes (admin-gated, read-only):
 * - GET  /wp-json/leat/v1/admin/giftcards          KPIs and the product list for a period, cached for an hour.
 * - POST /wp-json/leat/v1/admin/giftcards/refresh  Recompute them.
 * - GET  /wp-json/leat/v1/admin/giftcards/cards    One page of issued gift cards.
 * - GET  /wp-json/leat/v1/admin/giftcards/prepaid  One page of prepaid top-ups.
 * - POST /wp-json/leat/v1/admin/giftcards/balance  The live balance of one issued card (the only Leat call).
 *
 * They take the same period as the analytics routes (`preset`, or `start` and `end`) and need the same
 * capabilities: `manage_woocommerce` and `view_woocommerce_reports`.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\GiftcardOverviewService;
use Leat\Application\Services\LoyaltyAnalyticsService;
use Leat\Logger;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Serves the Gift card overview tab.
 */
class GiftcardOverviewEndpoint {

	/**
	 * Overview builder.
	 *
	 * @var GiftcardOverviewService
	 */
	private GiftcardOverviewService $overview;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param GiftcardOverviewService $overview Overview builder.
	 * @param Logger                  $logger   Logger.
	 */
	public function __construct( GiftcardOverviewService $overview, Logger $logger ) {
		$this->overview = $overview;
		$this->logger   = $logger;
	}

	/**
	 * Bootstraps route registration and the cache invalidation.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		// A card created, sent or withdrawn, or a top-up credited or reversed, changes the figures.
		foreach ( array( 'added', 'updated', 'deleted' ) as $event ) {
			add_action( $event . '_order_item_meta', array( $this->overview, 'maybe_invalidate' ), 10, 3 );
		}
	}

	/**
	 * Registers REST routes.
	 */
	public function register_routes(): void {
		$period = $this->period_args();
		$list   = $period + array(
			'search'   => array(
				'type'              => 'string',
				'required'          => false,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'page'     => array(
				'type'              => 'integer',
				'default'           => 1,
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page' => array(
				'type'              => 'integer',
				'default'           => 20,
				'minimum'           => 1,
				'maximum'           => GiftcardOverviewService::MAX_PER_PAGE,
				'sanitize_callback' => 'absint',
			),
		);

		$routes = array(
			'/admin/giftcards'         => array( \WP_REST_Server::READABLE, 'get_summary', $period ),
			'/admin/giftcards/refresh' => array( \WP_REST_Server::CREATABLE, 'refresh_summary', $period ),
			'/admin/giftcards/cards'   => array( \WP_REST_Server::READABLE, 'get_cards', $list ),
			'/admin/giftcards/prepaid' => array( \WP_REST_Server::READABLE, 'get_prepaid', $list ),
			'/admin/giftcards/balance' => array(
				\WP_REST_Server::CREATABLE,
				'get_balance',
				array(
					'uuid' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		);

		foreach ( $routes as $route => $definition ) {
			register_rest_route(
				'leat/v1',
				$route,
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
	 * GET: the KPIs and products, from the cache when it is there.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_summary( WP_REST_Request $request ) {
		return $this->summary( $request, false );
	}

	/**
	 * POST: recompute the KPIs and products.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function refresh_summary( WP_REST_Request $request ) {
		return $this->summary( $request, true );
	}

	/**
	 * GET: a page of issued gift cards.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_cards( WP_REST_Request $request ) {
		return $this->list_response( $request, true );
	}

	/**
	 * GET: a page of prepaid top-ups.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_prepaid( WP_REST_Request $request ) {
		return $this->list_response( $request, false );
	}

	/**
	 * POST: ask Leat for the balance of one card this store issued.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_balance( WP_REST_Request $request ) {
		$uuid = trim( (string) $request->get_param( 'uuid' ) );

		try {
			$balance = $this->overview->balance( $uuid );
		} catch ( \InvalidArgumentException $error ) {
			return new WP_Error( 'leat_giftcard_unknown', __( 'This store did not issue that gift card.', 'leat-crm' ), array( 'status' => 404 ) );
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Gift card balance lookup failed: ' . $error->getMessage() );
			$balance = null;
		}

		if ( null === $balance ) {
			return new WP_Error( 'leat_giftcard_balance_failed', __( 'Leat could not give the balance. Please try again.', 'leat-crm' ), array( 'status' => 502 ) );
		}

		return new WP_REST_Response( array( 'balance_cents' => $balance ), 200 );
	}

	/**
	 * Build the KPI response.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param bool            $refresh Recompute even when cached.
	 * @return WP_REST_Response|WP_Error
	 */
	private function summary( WP_REST_Request $request, bool $refresh ) {
		$period = $this->period( $request );
		if ( $period instanceof WP_Error ) {
			return $period;
		}

		try {
			$summary = $this->overview->get_summary( $period['start'], $period['end'], $refresh );
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Gift card overview failed: ' . $error->getMessage() );

			return new WP_Error( 'leat_giftcard_overview_failed', __( 'The overview could not be calculated. Please try again.', 'leat-crm' ), array( 'status' => 500 ) );
		}

		$summary['preset'] = $period['preset'];

		return new WP_REST_Response( $summary, 200 );
	}

	/**
	 * Build a list response.
	 *
	 * @param WP_REST_Request $request    Request.
	 * @param bool            $gift_cards True for gift cards, false for prepaid top-ups.
	 * @return WP_REST_Response|WP_Error
	 */
	private function list_response( WP_REST_Request $request, bool $gift_cards ) {
		$period = $this->period( $request );
		if ( $period instanceof WP_Error ) {
			return $period;
		}

		$search = trim( (string) $request->get_param( 'search' ) );
		// A search looks through every card, not just the period's.
		$start = '' === $search ? $period['start'] : '';
		$end   = '' === $search ? $period['end'] : '';
		$page  = max( 1, (int) $request->get_param( 'page' ) );
		$size  = (int) $request->get_param( 'per_page' );
		$size  = $size > 0 ? $size : 20;

		try {
			$result = $gift_cards
				? $this->overview->get_gift_cards( $start, $end, $search, $page, $size )
				: $this->overview->get_prepaid( $start, $end, $search, $page, $size );
		} catch ( \Throwable $error ) {
			$this->logger->error( 'Gift card list failed: ' . $error->getMessage() );

			return new WP_Error( 'leat_giftcard_overview_failed', __( 'The list could not be read. Please try again.', 'leat-crm' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Resolve the period asked for; the last 30 days when none is.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{start:string,end:string,preset:int|null}|WP_Error
	 */
	private function period( WP_REST_Request $request ) {
		$start  = (string) $request->get_param( 'start' );
		$end    = (string) $request->get_param( 'end' );
		$preset = $request->get_param( 'preset' );

		$custom = '' !== $start || '' !== $end;
		$preset = $custom ? null : ( null === $preset || '' === $preset ? 30 : (int) $preset );

		try {
			$period = LoyaltyAnalyticsService::resolve_period( $preset, $custom ? $start : null, $custom ? $end : null, new \DateTimeImmutable( 'now', wp_timezone() ) );
		} catch ( \InvalidArgumentException $error ) {
			return new WP_Error( 'leat_giftcard_invalid_period', $error->getMessage(), array( 'status' => 400 ) );
		}

		$period['preset'] = $preset;

		return $period;
	}

	/**
	 * Period arguments.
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
