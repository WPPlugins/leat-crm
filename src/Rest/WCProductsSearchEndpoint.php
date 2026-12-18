<?php
/**
 * WooCommerce Products Search endpoint for the Leat plugin.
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
 * Provides endpoints for WooCommerce products search operations.
 *
 * Routes:
 * - GET /wp-json/leat/v1/wc-products - Get products by IDs
 * - POST /wp-json/leat/v1/wc-products - Search products by term
 *
 * @since 0.1.0
 */
class WCProductsSearchEndpoint {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Initializes a new instance of the WCProductsSearchEndpoint class.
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
		// GET: Get products by IDs.
		register_rest_route(
			'leat/v1',
			'/wc-products',
			array(
				'methods'             => \WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_products_by_ids' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'ids' => array(
						'description'       => esc_html__( 'Comma-separated product IDs', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// POST: Search products by term.
		register_rest_route(
			'leat/v1',
			'/wc-products',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'search_products' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'term'         => array(
						'description'       => esc_html__( 'Search term', 'leat-crm' ),
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit'        => array(
						'description'       => esc_html__( 'Limit', 'leat-crm' ),
						'type'              => 'integer',
						'required'          => false,
						'default'           => 30,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'include'      => array(
						'description' => esc_html__( 'Include IDs', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'integer',
						),
						'required'    => false,
					),
					'exclude'      => array(
						'description' => esc_html__( 'Exclude IDs', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'integer',
						),
						'required'    => false,
					),
					'exclude_type' => array(
						'description' => esc_html__( 'Exclude product types', 'leat-crm' ),
						'type'        => 'array',
						'items'       => array(
							'type' => 'string',
						),
						'required'    => false,
					),
					'grouped'      => array(
						'description'       => esc_html__( 'Group variable products with their readable variations.', 'leat-crm' ),
						'type'              => 'boolean',
						'required'          => false,
						'default'           => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * Get products by IDs.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_products_by_ids( WP_REST_Request $request ) {
		$ids = $request->get_param( 'ids' );

		if ( empty( $ids ) ) {
			return new WP_REST_Response( array() );
		}

		try {
			$ids              = array_map( 'absint', explode( ',', $ids ) );
			$response_objects = array();

			foreach ( $ids as $id ) {
				$product_object = wc_get_product( $id );

				if ( ! wc_products_array_filter_readable( $product_object ) ) {
					continue;
				}

				$response_objects[] = $this->format_product_response( $product_object );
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
			$this->logger->error( 'Failed to get products by IDs: ' . $e->getMessage() );
			return new WP_Error(
				'get_products_failed',
				esc_html__( 'Failed to get products', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Search products by term.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function search_products( WP_REST_Request $request ) {
		$term = $request->get_param( 'term' );

		if ( empty( $term ) ) {
			return new WP_REST_Response( array() );
		}

		try {
			$limit       = $request->get_param( 'limit' ) ? absint( $request->get_param( 'limit' ) ) : absint( apply_filters( 'leat_woocommerce_json_search_limit', 30 ) );
			$include_ids = $request->get_param( 'include' ) ? array_map( 'absint', (array) $request->get_param( 'include' ) ) : array();
			$exclude_ids = $request->get_param( 'exclude' ) ? array_map( 'absint', (array) $request->get_param( 'exclude' ) ) : array();

			$exclude_types = array();
			if ( $request->get_param( 'exclude_type' ) ) {
				$exclude_types = $request->get_param( 'exclude_type' );
				if ( ! is_array( $exclude_types ) ) {
					$exclude_types = explode( ',', $exclude_types );
				}
				$exclude_types = array_map( 'strtolower', array_map( 'trim', $exclude_types ) );
				$exclude_types = array_intersect(
					array_merge( array( 'variation' ), array_keys( wc_get_product_types() ) ),
					$exclude_types
				);
			}

			$data_store = \WC_Data_Store::load( 'product' );
			$ids        = $data_store->search_products( $term, '', true, false, $limit );

			if ( ! empty( $include_ids ) ) {
				$ids = array_intersect( $ids, $include_ids );
			}
			if ( ! empty( $exclude_ids ) ) {
				$ids = array_diff( $ids, $exclude_ids );
			}

			if ( $request->get_param( 'grouped' ) ) {
				return new WP_REST_Response( $this->format_grouped_product_response( $ids, $exclude_types ) );
			}

			$response_objects = array();

			foreach ( $ids as $id ) {
				$product_object = wc_get_product( $id );

				if ( ! wc_products_array_filter_readable( $product_object ) ) {
					continue;
				}

				if ( in_array( $product_object->get_type(), $exclude_types, true ) ) {
					continue;
				}

				$response_objects[] = $this->format_product_response( $product_object );
			}

			$response_objects = array_filter(
				$response_objects,
				function ( $item ) {
					return ! empty( $item );
				}
			);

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
			$this->logger->error( 'Failed to search products: ' . $e->getMessage() );
			return new WP_Error(
				'search_products_failed',
				esc_html__( 'Failed to search products', 'leat-crm' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Group search matches by their simple product or variable parent.
	 *
	 * A variable parent includes every readable child variation, even when the
	 * search matched only the parent or one child. The default flat endpoint
	 * response remains unchanged for existing consumers.
	 *
	 * @param int[]    $ids           Product IDs returned by WooCommerce search.
	 * @param string[] $exclude_types Product types excluded by the request.
	 * @return array<int, array{product:array,variations:array}>
	 */
	private function format_grouped_product_response( array $ids, array $exclude_types ): array {
		$groups = array();

		foreach ( $ids as $id ) {
			$matched_product = wc_get_product( $id );

			if ( ! wc_products_array_filter_readable( $matched_product ) ) {
				continue;
			}

			$group_product = $matched_product;

			if ( $matched_product->is_type( 'variation' ) ) {
				$group_product = wc_get_product( $matched_product->get_parent_id() );
			}

			if ( ! wc_products_array_filter_readable( $group_product ) || in_array( $group_product->get_type(), $exclude_types, true ) ) {
				continue;
			}

			$group_id = (int) $group_product->get_id();

			if ( isset( $groups[ $group_id ] ) ) {
				continue;
			}

			$variations = array();

			if ( $group_product->is_type( 'variable' ) && ! in_array( 'variation', $exclude_types, true ) ) {
				foreach ( $group_product->get_children() as $variation_id ) {
					$variation = wc_get_product( $variation_id );

					if ( ! wc_products_array_filter_readable( $variation ) ) {
						continue;
					}

					$formatted_variation = $this->format_product_response( $variation );

					if ( ! empty( $formatted_variation ) ) {
						$variations[] = $formatted_variation;
					}
				}
			}

			$groups[ $group_id ] = array(
				'product'    => $this->format_product_response( $group_product ),
				'variations' => $variations,
			);
		}

		return array_values( $groups );
	}

	/**
	 * Format product response.
	 *
	 * @param \WC_Product $product The product object.
	 * @return array The formatted product response.
	 */
	private function format_product_response( $product ) {
		// The admin renders this title as HTML (x-html) to keep WooCommerce's
		// "description" span, but variation attribute values inside it are raw
		// user text. Keep only that span; anything else is stripped.
		$formatted_name = wp_kses( $product->get_formatted_name(), array( 'span' => array( 'class' => true ) ) );

		if ( ! wc_products_array_filter_readable( $product ) ) {
			return array();
		}

		$is_variable = $product->is_type( 'variable' );
		$is_simple   = $product->is_type( 'simple' );
		$is_child    = $product->is_type( 'variation' );
		$parent_id   = $product->is_type( 'variation' ) ? $product->get_parent_id() : null;

		return array(
			'id'          => $product->get_id(),
			'title'       => $formatted_name,
			'is_variable' => $is_variable,
			'is_simple'   => $is_simple,
			'is_child'    => $is_child,
			'parent_id'   => $parent_id,
		);
	}
}
