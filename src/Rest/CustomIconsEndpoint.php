<?php
/**
 * Custom icons endpoint for the Leat plugin.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Infrastructure\Services\CustomIconLibrary;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Uploads and deletes merchant icons for earn rules (WordPress 7.1+).
 *
 * Listing goes through core's /wp/v2/icons?collection=leat-custom.
 *
 * Routes:
 * - POST   /wp-json/leat/v1/admin/icons        - Upload an SVG icon
 * - DELETE /wp-json/leat/v1/admin/icons/{slug} - Delete an uploaded icon
 */
class CustomIconsEndpoint {

	/**
	 * Uploaded icon storage.
	 *
	 * @var CustomIconLibrary
	 */
	private $library;

	/**
	 * Constructor.
	 *
	 * @param CustomIconLibrary $library Uploaded icon storage.
	 */
	public function __construct( CustomIconLibrary $library ) {
		$this->library = $library;
	}

	/**
	 * Bootstraps the REST route registration.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'leat/v1',
			'/admin/icons',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload_icon' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'label' => array(
						'description' => __( 'Icon name', 'leat-crm' ),
						'type'        => 'string',
						'required'    => true,
						'maxLength'   => 100,
					),
					'svg'   => array(
						'description' => __( 'SVG markup of the icon', 'leat-crm' ),
						'type'        => 'string',
						'required'    => true,
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/icons/(?P<slug>[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_icon' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
			)
		);
	}

	/**
	 * Stores an uploaded SVG icon.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function upload_icon( WP_REST_Request $request ) {
		$icon = $this->library->add( $request->get_param( 'label' ), $request->get_param( 'svg' ) );

		if ( $icon instanceof WP_Error ) {
			return $icon;
		}

		return new WP_REST_Response( $icon, 201 );
	}

	/**
	 * Deletes an uploaded icon.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_icon( WP_REST_Request $request ) {
		$slug = $request->get_param( 'slug' );

		if ( ! $this->library->delete( $slug ) ) {
			return new WP_Error(
				'leat_icon_not_found',
				esc_html__( 'Icon not found.', 'leat-crm' ),
				array( 'status' => 404 )
			);
		}

		return new WP_REST_Response(
			array(
				'deleted' => true,
				'name'    => CustomIconLibrary::COLLECTION . '/' . $slug,
			),
			200
		);
	}
}
