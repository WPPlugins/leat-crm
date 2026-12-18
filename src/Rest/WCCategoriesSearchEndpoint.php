<?php
/**
 * WooCommerce Categories Search endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Logger;
use Leat\Rest\Middleware;
use Leat\Rest\RouteException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Provides endpoints for WooCommerce categories search operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/wc-categories - Get categories by IDs
 * - POST /wp-json/leat/v1/wc-categories - Search categories by term
 *
 * @since 0.1.0
 */
class WCCategoriesSearchEndpoint {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Initializes a new instance of the WCCategoriesSearchEndpoint class.
	 *
	 * @param Logger $logger The logger instance.
	 */
	public function __construct( Logger $logger ) {
		$this->logger = $logger;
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
		// GET: Get categories by IDs.
		register_rest_route(
			'leat/v1',
			'/wc-categories',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_categories_by_ids' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'ids' => array(
						'description'       => esc_html__( 'Comma-separated category IDs', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST: Search categories by term.
		register_rest_route(
			'leat/v1',
			'/wc-categories',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'search_categories' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'term'    => array(
						'description'       => esc_html__( 'Search term', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit'   => array(
						'description'       => esc_html__( 'Limit', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'default'           => 30,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'include' => array(
						'description' => esc_html__( 'Include IDs', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'integer',
						),
						'required'    => false,
					),
					'exclude' => array(
						'description' => esc_html__( 'Exclude IDs', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'integer',
						),
						'required'    => false,
					),
				),
			)
		);
	}

	/**
	 * Get categories by IDs.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_categories_by_ids( WP_REST_Request $request ) {
		$ids = $request->get_param( 'ids' );

		if ( empty( $ids ) ) {
			return new WP_REST_Response( array() );
		}

		try {
			$ids              = array_map( 'absint', explode( ',', $ids ) );
			$response_objects = array();

			foreach ( $ids as $id ) {
				$term = get_term( $id, 'product_cat' );

				if ( ! $term || is_wp_error( $term ) ) {
					continue;
				}

				$response_objects[] = array(
					'id'    => $term->term_id,
					'title' => $term->name,
				);
			}

			return new WP_REST_Response( $response_objects );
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
			$this->logger->error( 'Failed to get categories by IDs: ' . $e->getMessage() );
			return new WP_Error(
				'get_categories_failed',
				esc_html__( 'Failed to get categories', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Search categories by term.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function search_categories( WP_REST_Request $request ) {
		$term = $request->get_param( 'term' );

		if ( empty( $term ) ) {
			return new WP_REST_Response( array() );
		}

		try {
			$limit = $request->get_param( 'limit' );
			$args  = array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'search'     => $term,
				'number'     => $limit ? $limit : 30,
			);

			if ( $request->get_param( 'include' ) ) {
				$args['include'] = array_map( 'absint', (array) $request->get_param( 'include' ) );
			}

			if ( $request->get_param( 'exclude' ) ) {
				$args['exclude'] = array_map( 'absint', (array) $request->get_param( 'exclude' ) );
			}

			$terms = get_terms( $args );

			if ( is_wp_error( $terms ) || ! $terms ) {
				return new WP_REST_Response( array() );
			}

			$response_objects = array();
			foreach ( $terms as $term ) {
				$response_objects[] = array(
					'id'    => $term->term_id,
					'title' => $term->name,
				);
			}

			return new WP_REST_Response( $response_objects );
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
			$this->logger->error( 'Failed to search categories: ' . $e->getMessage() );
			return new WP_Error(
				'search_categories_failed',
				esc_html__( 'Failed to search categories', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}
}
