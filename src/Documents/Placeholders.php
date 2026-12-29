<?php
/**
 * Placeholders usable in invoice notes.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * Replaces {order_number}, {customer_name} and similar tags with order data.
 */
class Placeholders {

	/**
	 * Placeholders with a short description, for the settings screen.
	 *
	 * @return array<string,string>
	 */
	public static function describe() {
		return array(
			'{order_number}'    => __( 'order number', 'dowilo-integration-for-fakturownia' ),
			'{order_id}'        => __( 'internal order ID', 'dowilo-integration-for-fakturownia' ),
			'{order_date}'      => __( 'order date', 'dowilo-integration-for-fakturownia' ),
			'{order_total}'     => __( 'order total', 'dowilo-integration-for-fakturownia' ),
			'{customer_name}'   => __( 'customer name', 'dowilo-integration-for-fakturownia' ),
			'{customer_email}'  => __( 'customer e-mail', 'dowilo-integration-for-fakturownia' ),
			'{customer_phone}'  => __( 'customer phone', 'dowilo-integration-for-fakturownia' ),
			'{billing_company}' => __( 'company name', 'dowilo-integration-for-fakturownia' ),
			'{billing_nip}'     => __( 'tax ID', 'dowilo-integration-for-fakturownia' ),
			'{payment_method}'  => __( 'payment method', 'dowilo-integration-for-fakturownia' ),
			'{shipping_method}' => __( 'shipping method', 'dowilo-integration-for-fakturownia' ),
		);
	}

	/**
	 * Replace the placeholders in a text.
	 *
	 * @param string    $text  Text with placeholders.
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function replace( $text, $order ) {
		$created = $order->get_date_created();

		$values = array(
			'{order_id}'            => (string) $order->get_id(),
			'{order_number}'        => (string) $order->get_order_number(),
			'{order_date}'          => $created ? $created->date_i18n( get_option( 'date_format' ) ) : '',
			'{order_date_raw}'      => $created ? $created->date( 'Y-m-d' ) : '',
			'{customer_name}'       => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'{customer_first_name}' => $order->get_billing_first_name(),
			'{customer_last_name}'  => $order->get_billing_last_name(),
			'{customer_email}'      => $order->get_billing_email(),
			'{customer_phone}'      => $order->get_billing_phone(),
			'{billing_company}'     => $order->get_billing_company(),
			'{billing_nip}'         => TaxId::from_order( $order ),
			'{billing_address}'     => wp_strip_all_tags( str_replace( '<br/>', ', ', (string) $order->get_formatted_billing_address() ) ),
			'{shipping_address}'    => wp_strip_all_tags( str_replace( '<br/>', ', ', (string) $order->get_formatted_shipping_address() ) ),
			'{order_total}'         => wc_format_decimal( $order->get_total(), 2 ) . ' ' . $order->get_currency(),
			'{payment_method}'      => $order->get_payment_method_title(),
			'{shipping_method}'     => $order->get_shipping_method(),
		);

		return strtr( (string) $text, $values );
	}
}
