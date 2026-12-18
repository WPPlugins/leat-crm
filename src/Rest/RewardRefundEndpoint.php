<?php
/**
 * Admin endpoint for refunding a customer's reward redemptions.
 *
 * Routes (all admin-gated):
 * - GET  /wp-json/leat/v1/admin/customers/{id}/reward-refunds?receptions=a,b    Refund state per reward reception.
 * - POST /wp-json/leat/v1/admin/customers/{id}/reward-receptions/{uuid}/refund  Refund one reward redemption.
 * - POST /wp-json/leat/v1/admin/customers/{id}/reward-receptions/{uuid}/refund/check  Ask Leat again about an unconfirmed refund.
 *
 * @package Leat\Rest
 */

namespace Leat\Rest;

use Leat\Application\Services\RewardRefundService;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Lets staff give a customer back the points of a reward they never used.
 */
class RewardRefundEndpoint {

	/**
	 * A reward reception UUID.
	 */
	private const UUID_PATTERN = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

	/**
	 * The most receptions one status request may ask for.
	 */
	private const MAX_RECEPTIONS = 50;

	/**
	 * The refund service.
	 *
	 * @var RewardRefundService
	 */
	private $service;

	/**
	 * Constructor.
	 *
	 * @param RewardRefundService $service The refund service.
	 */
	public function __construct( RewardRefundService $service ) {
		$this->service = $service;
	}

	/**
	 * Bootstraps route registration.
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
			'/admin/customers/(?P<id>\d+)/reward-refunds',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_statuses' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'         => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'receptions' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/reward-receptions/(?P<uuid>' . self::UUID_PATTERN . ')/refund',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'refund' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'   => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'uuid' => array(
						'type' => 'string',
					),
				),
			)
		);

		register_rest_route(
			'leat/v1',
			'/admin/customers/(?P<id>\d+)/reward-receptions/(?P<uuid>' . self::UUID_PATTERN . ')/refund/check',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'check_again' ),
				'permission_callback' => array( Middleware::class, 'is_authorized' ),
				'args'                => array(
					'id'   => array(
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'uuid' => array(
						'type' => 'string',
					),
				),
			)
		);
	}

	/**
	 * GET /admin/customers/{id}/reward-refunds — refund state per reward reception.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_statuses( WP_REST_Request $request ): WP_REST_Response {
		$user_id = (int) $request->get_param( 'id' );
		$uuids   = self::parse_receptions( $request->get_param( 'receptions' ) );

		return new WP_REST_Response(
			array( 'statuses' => array() === $uuids ? new \stdClass() : (object) $this->service->statuses( $user_id, $uuids ) ),
			200
		);
	}

	/**
	 * POST /admin/customers/{id}/reward-receptions/{uuid}/refund — refund one reward redemption.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function refund( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$uuid    = strtolower( (string) $request->get_param( 'uuid' ) );

		if ( 1 !== preg_match( '/^' . self::UUID_PATTERN . '$/', $uuid ) ) {
			// Plain text: the admin shows REST messages with x-text, which escapes them.
			return new WP_Error( 'not_found', __( 'This reward has no coupon of this customer, so it can\'t be refunded here.', 'leat-crm' ), array( 'status' => 404 ) );
		}

		$result = $this->service->refund( $user_id, $uuid, get_current_user_id() );

		return self::to_response( $result );
	}

	/**
	 * POST /admin/customers/{id}/reward-receptions/{uuid}/refund/check — ask Leat again about an unconfirmed refund.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function check_again( WP_REST_Request $request ) {
		$user_id = (int) $request->get_param( 'id' );
		$uuid    = strtolower( (string) $request->get_param( 'uuid' ) );

		if ( 1 !== preg_match( '/^' . self::UUID_PATTERN . '$/', $uuid ) ) {
			return new WP_Error( 'not_found', __( 'This reward has no coupon of this customer, so it can\'t be refunded here.', 'leat-crm' ), array( 'status' => 404 ) );
		}

		return self::to_response( $this->service->check_again( $user_id, $uuid, get_current_user_id() ) );
	}

	/**
	 * Turn a refund result into a REST response.
	 *
	 * @param array<string, mixed> $result The service result.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function to_response( array $result ) {
		$code    = (string) ( $result['result'] ?? RewardRefundService::ERROR );
		$credits = (int) ( $result['credits'] ?? 0 );
		$coupon  = (string) ( $result['coupon'] ?? '' );
		$status  = isset( $result['status'] ) && is_array( $result['status'] ) ? $result['status'] : null;

		if ( RewardRefundService::REFUNDED === $code ) {
			$message = ! empty( $result['already_reversed'] )
				/* translators: %s: coupon code */
				? sprintf( __( 'Leat had already returned the points for this reward. It is now marked refunded, and coupon %s is cancelled.', 'leat-crm' ), $coupon )
				: sprintf(
					/* translators: 1: "40 points" or "the points", 2: coupon code */
					__( 'Returned %1$s to the customer and cancelled coupon %2$s.', 'leat-crm' ),
					self::points_phrase( $credits ),
					$coupon
				);

			return new WP_REST_Response(
				array(
					'result'  => $code,
					'message' => $message,
					'status'  => $status,
				),
				200
			);
		}

		$errors = array(
			RewardRefundService::ALREADY_REFUNDED    => array( 409, __( 'This reward was already refunded. Nothing was returned again.', 'leat-crm' ) ),
			RewardRefundService::NOT_FOUND           => array( 404, __( 'This reward has no coupon of this customer, so it can\'t be refunded here.', 'leat-crm' ) ),
			RewardRefundService::BUSY                => array( 409, __( 'This reward is being refunded right now. Reload the page in a moment.', 'leat-crm' ) ),
			RewardRefundService::IN_USE              => array( 409, __( 'The reward coupon is in a checkout right now, or WooCommerce could not reserve it, so nothing was returned. Try again later.', 'leat-crm' ) ),
			RewardRefundService::DISABLE_FAILED      => array( 500, __( 'The reward coupon could not be cancelled, so no points were returned. Try again.', 'leat-crm' ) ),
			RewardRefundService::REJECTED            => array( 502, __( 'Leat refused to return the points, so nothing changed and the customer can still use the coupon.', 'leat-crm' ) ),
			RewardRefundService::UNCONFIRMED         => array( 502, __( 'Leat has not confirmed the refund yet. The coupon stays cancelled. Use Check again in a moment; don\'t return points by hand, or the customer may get them twice.', 'leat-crm' ) ),
			RewardRefundService::EARLIER_UNCONFIRMED => array( 409, __( 'An earlier refund of this reward is not confirmed yet. Use Check again instead of refunding again.', 'leat-crm' ) ),
			RewardRefundService::NOT_PENDING         => array( 409, __( 'This reward has no refund waiting for confirmation.', 'leat-crm' ) ),
			RewardRefundService::ERROR               => array( 500, __( 'Something went wrong before the points were returned, so nothing changed. Try again.', 'leat-crm' ) ),
		);

		if ( RewardRefundService::USED === $code ) {
			$use   = isset( $result['use'] ) && is_array( $result['use'] ) ? $result['use'] : array();
			$entry = array( 409, self::used_message( $use ) );
		} else {
			$entry = $errors[ $code ] ?? $errors[ RewardRefundService::ERROR ];
		}

		return new WP_Error(
			'leat_reward_refund_' . $code,
			// Plain text: the admin shows REST messages with x-text, which escapes them.
			$entry[1],
			array(
				'status' => $entry[0],
				'result' => $code,
				'refund' => $status,
			)
		);
	}

	/**
	 * Why a used reward can't be refunded, and what staff can do, by the state of its order.
	 *
	 * Only a paid order returns the points when refunded. Any other order that
	 * lists the coupon blocks the refund here. Staff are never told to delete an
	 * order: an unpaid one may still be paid, and an order's refund history is
	 * part of what stops points being returned twice.
	 *
	 * @param array<string, mixed> $order_use The use, from the coupon repository.
	 * @return string
	 */
	public static function used_message( array $order_use ): string {
		$number = isset( $order_use['order_number'] ) ? (string) $order_use['order_number'] : '';
		$status = isset( $order_use['order_status'] ) ? (string) $order_use['order_status'] : '';
		$label  = isset( $order_use['order_status_label'] ) && '' !== (string) $order_use['order_status_label'] ? (string) $order_use['order_status_label'] : $status;

		if ( ! empty( $order_use['returned'] ) ) {
			return '' !== $number
				/* translators: %s: order number */
				? sprintf( __( 'A refund of order #%s already returned, or tried to return, points for this reward, so it can\'t be refunded here.', 'leat-crm' ), $number )
				: __( 'An order refund already returned, or tried to return, points for this reward, so it can\'t be refunded here.', 'leat-crm' );
		}

		if ( '' === $number ) {
			return __( 'The reward coupon is in use, so it can\'t be refunded here.', 'leat-crm' );
		}

		if ( ! empty( $order_use['paid'] ) ) {
			/* translators: %s: order number */
			return sprintf( __( 'The reward coupon was used in order #%s, so it can\'t be refunded here. Refunding that order returns the points.', 'leat-crm' ), $number );
		}

		if ( 'refunded' === $status ) {
			/* translators: %s: order number */
			return sprintf( __( 'The reward coupon was used in order #%s, which is refunded, so it can\'t be refunded here.', 'leat-crm' ), $number );
		}

		if ( in_array( $status, array( 'pending', 'on-hold' ), true ) ) {
			/* translators: %s: order number */
			return sprintf( __( 'Held by order #%s, awaiting payment.', 'leat-crm' ), $number );
		}

		if ( '' === $label ) {
			/* translators: %s: order number */
			return sprintf( __( 'Held by order #%s. It can\'t be refunded here while an order lists this coupon.', 'leat-crm' ), $number );
		}

		return sprintf(
			/* translators: 1: order number, 2: order status, such as "Draft" or "Cancelled" */
			__( 'Held by order #%1$s (%2$s). It can\'t be refunded here while an order lists this coupon.', 'leat-crm' ),
			$number,
			$label
		);
	}

	/**
	 * Parse the comma-separated reception UUIDs, keeping only well-formed ones.
	 *
	 * @param mixed $raw The parameter.
	 * @return string[]
	 */
	public static function parse_receptions( $raw ): array {
		$parts = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$uuids = array();

		foreach ( $parts as $part ) {
			$uuid = strtolower( trim( (string) $part ) );

			if ( 1 === preg_match( '/^' . self::UUID_PATTERN . '$/', $uuid ) ) {
				$uuids[ $uuid ] = $uuid;
			}
		}

		return array_slice( array_values( $uuids ), 0, self::MAX_RECEPTIONS );
	}

	/**
	 * "40 points", or "the points" when the number is unknown.
	 *
	 * @param int $credits The number of points.
	 * @return string
	 */
	private static function points_phrase( int $credits ): string {
		if ( $credits <= 0 ) {
			return __( 'the points', 'leat-crm' );
		}

		/* translators: %d: number of points */
		return sprintf( _n( '%d point', '%d points', $credits, 'leat-crm' ), $credits );
	}
}
