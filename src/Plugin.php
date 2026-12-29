<?php
/**
 * Plugin bootstrap: wires every component to WordPress.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the components once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Start the plugin.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		( new Support\Translations() )->register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'render_missing_woocommerce_notice' ) );
			return;
		}

		( new Settings\Page() )->register();
		( new Admin\OrderBox() )->register();
		( new Admin\OrderList() )->register();
		( new Admin\Ajax() )->register();
		( new Admin\ProPreview() )->register();
		( new Admin\OrderTaxId() )->register();
		( new Documents\Retry() )->register();
		( new Documents\PdfDownload() )->register();
		( new Account\Downloads() )->register();
		( new Checkout\ClassicCheckout() )->register();
		( new Checkout\BlocksCheckout() )->register();
		( new Checkout\TaxIdDisplay() )->register();
		( new Customer\TaxIdSync() )->register();

		/**
		 * Fires when the plugin is ready. Add-ons start from here.
		 */
		do_action( 'dowilo_fakturownia_loaded' );
	}

	/**
	 * Invoice service working with the current settings.
	 *
	 * @return Documents\InvoiceService
	 */
	public static function invoices() {
		return new Documents\InvoiceService();
	}

	/**
	 * Tell administrators that WooCommerce is required.
	 *
	 * @return void
	 */
	public static function render_missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Dowilo Integration for Fakturownia needs WooCommerce. Please install and activate WooCommerce.', 'dowilo-integration-for-fakturownia' );
		echo '</p></div>';
	}
}
