<?php
/**
 * Utility class for REST API endpoints.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Traits\ToolsConfig;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Utility class for REST API endpoints.
 *
 * @since 0.1.0
 *
 * @phpstan-import-type LeatContact from LeatContactRepositoryInterface
 */
class RestUtils {
	/**
	 * Check if the current user has permission to manage WooCommerce.
	 *
	 * @return \WP_REST_Response|WP_Error|bool True if the user has permission, WP_Error otherwise.
	 */
	public static function can_manage_woocommerce_permission() {
		// phpcs:ignore WordPress.WP.Capabilities.Unknown
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to use this endpoint.', 'leat-crm' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Build the shared error for a temporary Leat outage.
	 *
	 * @return WP_Error
	 */
	public static function leat_unavailable_error(): WP_Error {
		return new WP_Error(
			'leat_unavailable',
			esc_html__( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ),
			array( 'status' => 503 )
		);
	}

	/**
	 * Resolve the current member's contact for a route that needs one.
	 *
	 * Never creates a contact. An outage throws instead of returning null, so a
	 * route can't tell an enrolled member they are "not found in Leat" just
	 * because Leat was unreachable.
	 *
	 * @param LeatContactRepositoryInterface $repository Contact repository.
	 * @param int|string                     $user_id    WordPress user ID.
	 * @return LeatContact|null The contact, or null when Leat has no contact for the user.
	 * @throws RouteException 503 `leat_unavailable` when Leat can't be reached.
	 */
	public static function get_member_contact( LeatContactRepositoryInterface $repository, $user_id ): ?array {
		$result = $repository->get_by_wp_id_status( (string) $user_id );

		if ( 'unavailable' === $result['status'] ) {
			throw new RouteException( 'leat_unavailable', esc_html__( 'Leat is temporarily unavailable. Please try again.', 'leat-crm' ), 503 );
		}

		return 'ok' === $result['status'] ? $result['contact'] : null;
	}
}
