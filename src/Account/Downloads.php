<?php
/**
 * Invoice link in the customer's "My account > View order" screen.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Account;

use Dowilo\Fakturownia\Documents\InvoiceService;
use Dowilo\Fakturownia\Documents\Meta;
use Dowilo\Fakturownia\Documents\PdfDownload;

defined( 'ABSPATH' ) || exit;

/**
 * Lets customers download their own invoice.
 */
class Downloads {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_view_order', array( $this, 'render' ), 20 );
	}

	/**
	 * Print the download button.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function render( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );

		if ( ! $order || (int) $order->get_user_id() !== get_current_user_id() || InvoiceService::invoice_id( $order ) <= 0 ) {
			return;
		}

		$number = (string) $order->get_meta( Meta::INVOICE_NUMBER );
		$label  = __( 'Download invoice', 'dowilo-integration-for-fakturownia' );

		if ( '' !== $number ) {
			$label .= ' (' . $number . ')';
		}

		printf(
			'<p class="dowilo-fakturownia-download"><a class="button" href="%1$s">%2$s</a></p>',
			esc_url( PdfDownload::url( $order->get_id() ) ),
			esc_html( $label )
		);
	}
}
