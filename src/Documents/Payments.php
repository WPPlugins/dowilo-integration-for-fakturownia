<?php
/**
 * Payment method label for documents.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

defined( 'ABSPATH' ) || exit;

/**
 * The title the customer saw at checkout (Stripe, Autopay, ...) is sent as the
 * payment type, instead of a generic "transfer".
 */
class Payments {

	/**
	 * Payment type text for an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function label( $order ) {
		$title = trim( (string) $order->get_payment_method_title() );
		if ( '' !== $title ) {
			return $title;
		}

		$method_id = (string) $order->get_payment_method();
		if ( '' !== $method_id ) {
			$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();

			if ( isset( $gateways[ $method_id ] ) ) {
				$gateway_title = trim( (string) $gateways[ $method_id ]->get_title() );
				if ( '' !== $gateway_title ) {
					return $gateway_title;
				}
			}

			return $method_id;
		}

		return __( 'Transfer', 'dowilo-integration-for-fakturownia' );
	}
}
