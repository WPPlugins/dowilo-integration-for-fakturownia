<?php
/**
 * Admin AJAX actions: create an invoice, test the connection.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Api\Client;
use Dowilo\Fakturownia\Documents\Params;
use Dowilo\Fakturownia\Plugin;
use Dowilo\Fakturownia\Settings\Options;
use Dowilo\Fakturownia\Settings\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Every handler checks a nonce and a capability before it does anything.
 */
class Ajax {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_dowilo_fakturownia_create_invoice', array( $this, 'create_invoice' ) );
		add_action( 'wp_ajax_dowilo_fakturownia_test_connection', array( $this, 'test_connection' ) );
	}

	/**
	 * Create the invoice of an order from the order screen.
	 *
	 * @return void
	 */
	public function create_invoice() {
		check_ajax_referer( 'dowilo_fakturownia_create_invoice', 'nonce' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'dowilo-integration-for-fakturownia' ) ), 403 );
		}

		$order = wc_get_order( isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0 );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'Order not found.', 'dowilo-integration-for-fakturownia' ) ), 404 );
		}

		$params = array();
		foreach ( array( 'paid_amount', 'issue_date', 'sale_date', 'payment_deadline' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$params[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}
		if ( isset( $_POST['note'] ) ) {
			$params['note'] = sanitize_textarea_field( wp_unslash( $_POST['note'] ) );
		}
		Params::save( $order, $params );

		$result = Plugin::invoices()->create( $order );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'invoice_id' => $result ) );
	}

	/**
	 * Check the credentials typed on the settings screen.
	 *
	 * @return void
	 */
	public function test_connection() {
		check_ajax_referer( 'dowilo_fakturownia_test_connection', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'dowilo-integration-for-fakturownia' ) ), 403 );
		}

		$token     = isset( $_POST['api_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_token'] ) ) ) : '';
		$typed     = isset( $_POST['subdomain'] ) ? sanitize_text_field( wp_unslash( $_POST['subdomain'] ) ) : '';
		$subdomain = Sanitizer::subdomain( $typed );

		if ( '' === $token ) {
			$token = (string) Options::get( 'api_token' );
		}

		if ( '' !== trim( $typed ) && '' === $subdomain ) {
			wp_send_json_error( array( 'message' => __( 'The subdomain may contain only letters, digits and hyphens, for example “mycompany”.', 'dowilo-integration-for-fakturownia' ) ) );
		}

		$result = ( new Client( $token, $subdomain ) )->ping();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'The connection works.', 'dowilo-integration-for-fakturownia' ) ) );
	}
}
