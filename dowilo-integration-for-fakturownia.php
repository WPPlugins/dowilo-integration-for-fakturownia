<?php
/**
 * Plugin Name:       Dowilo Integration for Fakturownia
 * Description:       Issue Fakturownia VAT invoices from WooCommerce orders, keep client cards tidy and collect a tax ID at checkout.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Dowilo
 * Author URI:        https://dowilo.pl/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dowilo-integration-for-fakturownia
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   10.9
 *
 * @package Dowilo\Fakturownia
 */

defined( 'ABSPATH' ) || exit;

define( 'DOWILO_FAKTUROWNIA_VERSION', '1.1.0' );
define( 'DOWILO_FAKTUROWNIA_FILE', __FILE__ );
define( 'DOWILO_FAKTUROWNIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOWILO_FAKTUROWNIA_URL', plugin_dir_url( __FILE__ ) );

/*
 * Classes live in src/ and follow their namespace:
 * Dowilo\Fakturownia\Api\Client => src/Api/Client.php
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Dowilo\\Fakturownia\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = DOWILO_FAKTUROWNIA_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

// WooCommerce reads this before it initialises, so it has to be registered early.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', DOWILO_FAKTUROWNIA_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', DOWILO_FAKTUROWNIA_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		\Dowilo\Fakturownia\Plugin::boot();
	}
);

// Settings are only needed in admin and when invoices are created, so they are not loaded on every request.
register_activation_hook(
	__FILE__,
	static function () {
		add_option( \Dowilo\Fakturownia\Settings\Options::NAME, array(), '', false );
	}
);
