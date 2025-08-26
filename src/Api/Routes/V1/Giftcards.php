<?php

namespace Leat\Api\Routes\V1;

use Leat\Api\Exceptions\RouteException;
use Leat\Api\Routes\V1\AbstractRoute;
use Leat\Api\Routes\V1\Middleware;

/**
 * Giftcards class.
 */
class Giftcards extends AbstractRoute {

	/**
	 * The route identifier.
	 *
	 * @var string
	 */
	const IDENTIFIER = 'giftcards';

	/**
	 * The schema item identifier.
	 *
	 * @var string
	 */
	const SCHEMA_TYPE = 'giftcards';

	/**
	 * Get the path of this REST route.
	 *
	 * @return string
	 */
	public function get_path() {
		return '/giftcards';
	}

	/**
	 * Get method arguments for this REST route.
	 *
	 * @return array An array of endpoints.
	 */
	public function get_args() {
		return [
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_response' ],
				'permission_callback' => [ Middleware::class, 'is_public' ],
			],
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'get_response' ],
				'permission_callback' => [ Middleware::class, 'is_public' ],
				'args'                => [
					'coupon_code' => [
						'description' => __( 'Coupon code', 'leat-crm' ),
						'type'        => 'string',
					],
				],
			],
			'schema' => [ $this->schema, 'get_public_item_schema' ],
		];
	}

	/**
	 * Checks the Giftcard balance
	 *
	 * @param \WP_REST_Request $request Request object.
	 *
	 * @return bool|string|\WP_Error|\WP_REST_Response
	 */
	protected function get_route_post_response( \WP_REST_Request $request ) {
		$giftcard_hash = $request->get_param( 'couponCode' );

		if ( ! $giftcard_hash ) {
			throw new RouteException( 'missing_coupon_code', 'Missing coupon code', 400 );
		}

		try {
			$giftcard = $this->leat_giftcard_repository->find_by_hash( $giftcard_hash );

			if ( ! $giftcard ) {
				throw new RouteException( 'giftcard_not_found', 'Giftcard not found', 404 );
			}

			return $giftcard;
		} catch ( RouteException $e ) {
			throw $e;
		} catch ( \Throwable $th ) {
			throw new RouteException( 'error_checking_giftcard_balance', 'Error checking gift card balance', 500 );
		}
	}
}
