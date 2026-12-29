<?php
/**
 * Download of the invoice PDF for shop managers and for the customer who placed the order.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Api\Client;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * One signed link per order. The PDF is fetched from Fakturownia on request
 * and is never stored in WordPress.
 */
class PdfDownload {

	const ACTION = 'dowilo_fakturownia_download';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( $this, 'send_guest_to_login' ) );
	}

	/**
	 * Link that downloads the invoice of an order.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	public static function url( $order_id ) {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'order'    => absint( $order_id ),
				'_wpnonce' => wp_create_nonce( self::ACTION . '_' . absint( $order_id ) ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Visitors who are not logged in are sent to the account page.
	 *
	 * @return void
	 */
	public function send_guest_to_login() {
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}

	/**
	 * Check that a user may download the invoice of an order.
	 *
	 * Shop managers may download any invoice, customers only their own.
	 *
	 * @param int $order_id Order ID.
	 * @param int $user_id  User ID (0 for nobody).
	 * @return \WC_Order|WP_Error
	 */
	public static function authorize( $order_id, $user_id ) {
		$order = wc_get_order( absint( $order_id ) );

		if ( ! $order ) {
			return new WP_Error( 'dowilo_fakturownia_no_order', __( 'Order not found.', 'dowilo-integration-for-fakturownia' ) );
		}

		$user_id = absint( $user_id );
		$is_shop = $user_id > 0 && user_can( $user_id, 'edit_shop_orders' );
		$is_own  = $user_id > 0 && (int) $order->get_user_id() === $user_id;

		if ( ! $is_shop && ! $is_own ) {
			return new WP_Error( 'dowilo_fakturownia_forbidden', __( 'You are not allowed to download this document.', 'dowilo-integration-for-fakturownia' ) );
		}

		if ( InvoiceService::invoice_id( $order ) <= 0 ) {
			return new WP_Error( 'dowilo_fakturownia_no_invoice', __( 'This order has no invoice yet.', 'dowilo-integration-for-fakturownia' ) );
		}

		return $order;
	}

	/**
	 * File name and bytes of an order's invoice.
	 *
	 * @param \WC_Order   $order Order with an invoice.
	 * @param Client|null $api   API client (defaults to the configured one).
	 * @return array{filename:string,content:string}|WP_Error
	 */
	public static function fetch( $order, ?Client $api = null ) {
		$api        = $api ? $api : Client::from_settings();
		$invoice_id = InvoiceService::invoice_id( $order );
		$content    = $api->download_pdf( $invoice_id );

		if ( is_wp_error( $content ) ) {
			return $content;
		}

		$number   = (string) $order->get_meta( Meta::INVOICE_NUMBER );
		$filename = '' !== $number ? sanitize_file_name( str_replace( '/', '-', $number ) ) : 'invoice-' . $invoice_id;

		return array(
			'filename' => $filename . '.pdf',
			'content'  => $content,
		);
	}

	/**
	 * Serve the PDF.
	 *
	 * @return void
	 */
	public function handle() {
		$order_id = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0;
		$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! $order_id || ! wp_verify_nonce( $nonce, self::ACTION . '_' . $order_id ) ) {
			wp_die( esc_html__( 'This link has expired. Please go back and try again.', 'dowilo-integration-for-fakturownia' ), '', array( 'response' => 403 ) );
		}

		$order = self::authorize( $order_id, get_current_user_id() );
		if ( is_wp_error( $order ) ) {
			wp_die( esc_html( $order->get_error_message() ), '', array( 'response' => 403 ) );
		}

		$file = self::fetch( $order );
		if ( is_wp_error( $file ) ) {
			wp_die( esc_html( $file->get_error_message() ), '', array( 'response' => 502 ) );
		}

		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . $file['filename'] . '"' );
		header( 'Content-Length: ' . strlen( $file['content'] ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $file['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary PDF body.
		exit;
	}
}
