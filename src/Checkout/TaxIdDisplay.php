<?php
/**
 * Shows the tax ID under the billing address.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Checkout;

use Dowilo\Fakturownia\Admin\OrderScreen;
use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * Appears on the thank-you page, in e-mails and in the customer's account.
 */
class TaxIdDisplay {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_order_get_formatted_billing_address', array( $this, 'append' ), 10, 3 );
	}

	/**
	 * Add the tax ID to the formatted address.
	 *
	 * @param string              $address Formatted address.
	 * @param array<string,mixed> $raw     Raw address.
	 * @param \WC_Order           $order   Order.
	 * @return string
	 */
	public function append( $address, $raw, $order ) {
		unset( $raw );

		if ( ! $order instanceof \WC_Order || '' === (string) $address || ( is_admin() && OrderScreen::is_edit_screen() ) ) {
			return $address;
		}

		$tax_id = TaxId::from_order( $order );

		if ( '' === $tax_id || false !== stripos( (string) $address, $tax_id ) ) {
			return $address;
		}

		/* translators: %s: tax ID (NIP) */
		return $address . '<br/>' . esc_html( sprintf( __( 'NIP: %s', 'dowilo-integration-for-fakturownia' ), $tax_id ) );
	}
}
