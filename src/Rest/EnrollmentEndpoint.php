<?php
/**
 * Enrollment REST API endpoint
 *
 * @package Leat
 */

namespace Leat\Rest;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\StoreApi\LeatCartExtension;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class EnrollmentEndpoint
 *
 * Allows authenticated users to enroll themselves in the loyalty program.
 */
class EnrollmentEndpoint {

	/**
	 * Contact repository
	 *
	 * @var LeatContactRepository
	 */
	private LeatContactRepository $leat_contact_repository;

	/**
	 * Constructor
	 *
	 * @param LeatContactRepository $leat_contact_repository Contact repository.
	 */
	public function __construct( LeatContactRepository $leat_contact_repository ) {
		$this->leat_contact_repository = $leat_contact_repository;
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
	 * Register REST routes
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'leat/v1',
			'/enroll',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'enroll_user' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Check if user has permission to enroll
	 *
	 * @return bool
	 */
	public function check_permission(): bool {
		return is_user_logged_in();
	}

	/**
	 * Enroll authenticated user in loyalty program
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function enroll_user( WP_REST_Request $request ): WP_REST_Response { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new WP_REST_Response(
				array( 'error' => __( 'User not authenticated', 'leat-crm' ) ),
				401
			);
		}

		// Status-aware resolve that creates only on a definitive not-found: an
		// outage must not be mistaken for "not enrolled", otherwise an enrolled
		// user falls through to creation and gets a hard error.
		$result = $this->leat_contact_repository->get_by_wp_id_status( (string) $user_id, true );

		// Only a member already cached on this subsite is "already enrolled". A
		// contact found by email (e.g. one who joined on another subsite) is
		// joining here now, so it still needs its attributes synced and the
		// cart's cached miss cleared below.
		if ( 'ok' === $result['status'] && empty( $result['created'] ) && ! empty( $result['was_cached'] ) ) {
			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => __( 'Already enrolled', 'leat-crm' ),
					'uuid'    => $result['contact']['uuid'],
				),
				200
			);
		}

		if ( 'unavailable' === $result['status'] ) {
			return new WP_REST_Response(
				array( 'error' => __( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ) ),
				503
			);
		}

		// Get user data.
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_REST_Response(
				array( 'error' => __( 'User not found', 'leat-crm' ) ),
				404
			);
		}

		if ( ! $user->user_email ) {
			return new WP_REST_Response(
				array( 'error' => __( 'User email not found', 'leat-crm' ) ),
				400
			);
		}

		$contact = $result['contact'] ?? null;

		if ( ! $contact || ! isset( $contact['uuid'] ) ) {
			return new WP_REST_Response(
				array( 'error' => __( 'Failed to enroll in loyalty program. Please try again or contact support.', 'leat-crm' ) ),
				500
			);
		}

		// Link contact to WordPress user.
		$this->leat_contact_repository->update_with_user_attributes( $contact['uuid'], $user_id );

		// The cart caches "not a contact" answers, so tell it this just changed.
		LeatCartExtension::forget_cart_contact( (int) $user_id, $user->user_email );

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Successfully enrolled', 'leat-crm' ),
				'uuid'    => $contact['uuid'],
			),
			200
		);
	}
}
