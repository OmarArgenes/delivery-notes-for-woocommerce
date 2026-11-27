<?php
/**
 * Read-only REST endpoint for delivery notes.
 *
 * @package DeliveryNotes
 */

namespace DeliveryNotes;

defined( 'ABSPATH' ) || exit;

/**
 * GET /wp-json/delivery-notes/v1/orders/{id}
 * Returns the delivery note of an order to users who can edit shop orders.
 */
final class Rest_Controller {

	public const ROUTE_NAMESPACE = 'delivery-notes/v1';

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Registers the route.
	 */
	public static function routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/orders/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_note' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_shop_orders' );
				},
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Returns the note for one order.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function get_note( \WP_REST_Request $request ) {
		$order = wc_get_order( (int) $request['id'] );
		if ( ! $order ) {
			return new \WP_Error( 'dnwc_not_found', __( 'Order not found.', 'delivery-notes-for-woocommerce' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response(
			array(
				'order_id'      => $order->get_id(),
				'delivery_note' => (string) $order->get_meta( Checkout_Field::META_KEY ),
			)
		);
	}
}
