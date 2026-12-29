<?php
/**
 * Client (buyer) data built from a WooCommerce order.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Clients;

use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * Describes the buyer exactly the way Fakturownia stores client cards.
 */
class ClientData {

	/**
	 * Fields sent to Fakturownia.
	 *
	 * @var array<string,mixed>
	 */
	public $fields = array();

	/**
	 * Whether the buyer is a company (the order has a company name).
	 *
	 * @var bool
	 */
	public $is_company = false;

	/**
	 * Build the data.
	 *
	 * Private persons are sent as "First Last" with company=false. Fakturownia
	 * keeps their name in the same form, which is what makes later lookups match.
	 *
	 * @param \WC_Order $order Order.
	 * @return self
	 */
	public static function from_order( $order ) {
		$data             = new self();
		$data->is_company = '' !== trim( (string) $order->get_billing_company() );

		$country = (string) $order->get_billing_country();
		$street  = trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() );
		$name    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

		$data->fields = array(
			'name'      => $data->is_company ? trim( (string) $order->get_billing_company() ) : $name,
			'street'    => $street,
			'post_code' => $order->get_billing_postcode(),
			'city'      => $order->get_billing_city(),
			'country'   => $country,
			'email'     => $order->get_billing_email(),
			'phone'     => $order->get_billing_phone(),
		);

		if ( ! $data->is_company ) {
			$data->fields['company']    = false;
			$data->fields['first_name'] = $order->get_billing_first_name();
			$data->fields['last_name']  = $order->get_billing_last_name();
		}

		$tax_id = TaxId::from_order( $order );
		if ( '' !== $tax_id ) {
			$data->fields['tax_no'] = TaxId::for_invoice( $tax_id, $country );
		}

		return $data;
	}

	/**
	 * Fingerprint of the fields that identify the client card.
	 *
	 * A remembered Fakturownia client ID is reused only while this stays the same.
	 *
	 * @param string $subdomain Fakturownia account subdomain.
	 * @return string
	 */
	public function fingerprint( $subdomain ) {
		return md5(
			implode(
				'|',
				array(
					$subdomain,
					$this->is_company ? 'company' : 'private',
					isset( $this->fields['name'] ) ? $this->fields['name'] : '',
					isset( $this->fields['tax_no'] ) ? $this->fields['tax_no'] : '',
				)
			)
		);
	}
}
