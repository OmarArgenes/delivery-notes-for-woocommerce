<?php
/**
 * Plugin Name:       Delivery Notes for WooCommerce
 * Description:       Adds an optional "delivery instructions" field to the WooCommerce checkout, stores it on the order (HPOS compatible) and exposes it in the admin, emails and a read-only REST endpoint.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Omar Argenes Quispe
 * Author URI:        https://omar-argenes.netlify.app
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       delivery-notes-for-woocommerce
 * WC requires at least: 8.0
 *
 * @package DeliveryNotes
 */

defined( 'ABSPATH' ) || exit;

define( 'DNWC_VERSION', '1.0.0' );
define( 'DNWC_FILE', __FILE__ );

require_once __DIR__ . '/src/class-note-sanitizer.php';
require_once __DIR__ . '/src/class-checkout-field.php';
require_once __DIR__ . '/src/class-rest-controller.php';
require_once __DIR__ . '/src/class-plugin.php';

// Declare compatibility with WooCommerce High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', DNWC_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \DeliveryNotes\Plugin::class, 'boot' ) );
