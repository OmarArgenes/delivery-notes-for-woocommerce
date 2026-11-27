<?php
/**
 * Plugin bootstrap.
 *
 * @package DeliveryNotes
 */

namespace DeliveryNotes;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin together once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Boots the plugin, or shows an admin notice when WooCommerce is missing.
	 */
	public static function boot(): void {
		load_plugin_textdomain( 'delivery-notes-for-woocommerce', false, dirname( plugin_basename( DNWC_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'missing_woocommerce_notice' ) );
			return;
		}

		Checkout_Field::register();
		Rest_Controller::register();
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 */
	public static function missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Delivery Notes for WooCommerce needs WooCommerce to be active.', 'delivery-notes-for-woocommerce' )
		);
	}
}
