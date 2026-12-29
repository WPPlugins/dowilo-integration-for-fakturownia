<?php
/**
 * Helpers for the order screens (classic posts and HPOS).
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Knows which admin screens show orders.
 */
class OrderScreen {

	/**
	 * Screen ID of the single-order screen.
	 *
	 * @return string
	 */
	public static function edit_screen_id() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && method_exists( '\Automattic\WooCommerce\Utilities\OrderUtil', 'get_order_admin_screen' ) ) {
			return (string) \Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_screen();
		}

		return 'shop_order';
	}

	/**
	 * Whether the current screen is the single-order screen.
	 *
	 * @return bool
	 */
	public static function is_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && self::edit_screen_id() === $screen->id;
	}

	/**
	 * Whether the current screen is the list of orders.
	 *
	 * @return bool
	 */
	public static function is_list_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return false;
		}

		return in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true );
	}
}
