<?php
/**
 * Touchpoints overview admin endpoint.
 *
 * Route (read-only):
 * - GET /wp-json/leat/v1/admin/touchpoints  Every storefront touchpoint with its status, and the "N of M live" summary.
 *
 * It needs `manage_woocommerce`, like the other Leat admin routes (Middleware::is_authorized). It reads settings and the store's own
 * content and never calls Leat.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Infrastructure\Services\TouchpointScanner;
use WP_REST_Response;

/**
 * Serves the Touchpoints tab.
 */
class TouchpointsEndpoint {

	/**
	 * Scanner.
	 *
	 * @var TouchpointScanner
	 */
	private TouchpointScanner $scanner;

	/**
	 * Constructor.
	 *
	 * @param TouchpointScanner $scanner Scanner.
	 */
	public function __construct( TouchpointScanner $scanner ) {
		$this->scanner = $scanner;
	}

	/**
	 * Bootstraps route registration and the cache invalidation.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		$this->scanner->register_invalidation();
	}

	/**
	 * Registers REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'leat/v1',
			'/admin/touchpoints',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_touchpoints' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
			)
		);
	}

	/**
	 * GET: the touchpoints.
	 *
	 * @return WP_REST_Response
	 */
	public function get_touchpoints(): WP_REST_Response {
		return new WP_REST_Response( $this->scanner->get_report() );
	}
}
