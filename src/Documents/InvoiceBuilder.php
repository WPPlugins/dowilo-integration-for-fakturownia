<?php
/**
 * Turns a WooCommerce order into the payload of a Fakturownia VAT invoice.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Settings\Options;

defined( 'ABSPATH' ) || exit;

/**
 * No network access here: the builder only reads the order and the settings.
 */
class InvoiceBuilder {

	/**
	 * Country => Fakturownia invoice language.
	 *
	 * @var array<string,string>
	 */
	const COUNTRY_LANGUAGES = array(
		'PL' => 'pl',
		'GB' => 'en-GB',
		'US' => 'en',
		'DE' => 'de',
		'AT' => 'de',
		'FR' => 'fr',
		'IT' => 'it',
		'ES' => 'es',
		'NL' => 'nl',
		'BE' => 'nl',
		'CZ' => 'cz',
		'HU' => 'hu',
		'HR' => 'hr',
		'SK' => 'sk',
		'SI' => 'sl',
		'EE' => 'et',
		'RU' => 'ru',
		'TR' => 'tr',
		'CN' => 'cn',
		'AR' => 'ar',
		'SA' => 'ar',
		'AE' => 'ar',
		'IR' => 'fa',
	);

	/**
	 * Plugin settings.
	 *
	 * @var array<string,mixed>
	 */
	private $settings;

	/**
	 * VAT symbol resolver.
	 *
	 * @var TaxResolver
	 */
	private $taxes;

	/**
	 * Create a builder.
	 *
	 * @param array<string,mixed>|null $settings Plugin settings (defaults to the saved ones).
	 */
	public function __construct( $settings = null ) {
		$this->settings = array_merge( Options::defaults(), is_array( $settings ) ? $settings : Options::all() );
		$this->taxes    = new TaxResolver( $this->settings );
	}

	/**
	 * Build the invoice.
	 *
	 * @param \WC_Order           $order     Order.
	 * @param int                 $client_id Fakturownia client card ID.
	 * @param array<string,mixed> $params    Document parameters (see Params).
	 * @return array<string,mixed>
	 */
	public function build( $order, $client_id, array $params ) {
		$currency = $order->get_currency() ? $order->get_currency() : 'PLN';

		$data = array(
			// Even a VAT-exempt shop issues a "vat" document with ZW lines. That is what Fakturownia expects and what KSeF accepts.
			'kind'         => 'vat',
			'sell_date'    => $params['sale_date'],
			'issue_date'   => $params['issue_date'],
			'payment_to'   => $params['payment_deadline'],
			'payment_type' => Payments::label( $order ),
			'client_id'    => (int) $client_id,
			'currency'     => $currency,
			// Lets the WooCommerce order number be used in Fakturownia e-mail subjects as {{oid}}.
			'oid'          => sanitize_text_field( (string) $order->get_order_number() ),
			'positions'    => array(),
		);

		$this->add_payment_state( $data, $order, (float) $params['paid_amount'] );
		$this->add_exchange_rate( $data, $order, $currency );

		if ( ! empty( $this->settings['department_id'] ) ) {
			$data['department_id'] = (int) $this->settings['department_id'];
		}

		if ( ! empty( $this->settings['invoice_issue_place'] ) ) {
			$data['place'] = (string) $this->settings['invoice_issue_place'];
		}

		$language = $this->language( $order );
		if ( '' !== $language ) {
			$data['lang'] = $language;
		}

		if ( '' !== trim( (string) $params['note'] ) ) {
			$data['description'] = Placeholders::replace( $params['note'], $order );
		}

		$data['positions'] = $this->positions( $order );

		// The legal basis only makes sense when something on the invoice is exempt.
		$basis = trim( (string) $this->settings['vat_exemption_basis'] );
		if ( '' !== $basis && in_array( 'zw', wp_list_pluck( $data['positions'], 'tax' ), true ) ) {
			$data['exempt_tax_kind'] = $basis;
		}

		return $data;
	}

	/**
	 * Paid amount and status.
	 *
	 * @param array<string,mixed> $data  Invoice being built.
	 * @param \WC_Order           $order Order.
	 * @param float               $paid  Amount paid.
	 * @return void
	 */
	private function add_payment_state( array &$data, $order, $paid ) {
		if ( $paid > 0 ) {
			$data['paid'] = round( $paid, 2 );
		}

		if ( $order->is_paid() && $paid >= (float) $order->get_total() - 0.01 ) {
			$data['status'] = 'paid';

			if ( $order->get_date_paid() ) {
				$data['paid_date'] = $order->get_date_paid()->date( 'Y-m-d' );
			}
		}
	}

	/**
	 * Exchange rate source for invoices in a foreign currency.
	 *
	 * Buyers in the EU get the ECB rate, everyone else the NBP rate.
	 *
	 * @param array<string,mixed> $data     Invoice being built.
	 * @param \WC_Order           $order    Order.
	 * @param string              $currency Currency code.
	 * @return void
	 */
	private function add_exchange_rate( array &$data, $order, $currency ) {
		if ( 'PLN' === $currency ) {
			return;
		}

		$eu = ( function_exists( 'WC' ) && WC()->countries ) ? WC()->countries->get_european_union_countries() : array();

		$data['exchange_kind']     = in_array( $order->get_billing_country(), $eu, true ) ? 'ecb' : 'nbp';
		$data['exchange_currency'] = 'PLN';
	}

	/**
	 * Invoice language.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public function language( $order ) {
		if ( 'select' === $this->settings['invoice_language_mode'] ) {
			return (string) $this->settings['invoice_language_selected'];
		}

		$country = (string) $order->get_billing_country();

		return isset( self::COUNTRY_LANGUAGES[ $country ] ) ? self::COUNTRY_LANGUAGES[ $country ] : 'pl';
	}

	/**
	 * Invoice lines: products, fees, shipping.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int,array<string,mixed>>
	 */
	private function positions( $order ) {
		$positions = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$quantity = (float) $item->get_quantity();
			if ( $quantity <= 0 ) {
				continue;
			}

			$product  = $item->get_product();
			$symbol   = $this->taxes->for_item( $item, $product );
			$line_net = round( (float) $item->get_total(), 2 );

			$name = trim( (string) $item->get_name() );
			if ( '' === $name ) {
				$name = $product ? (string) $product->get_name() : '';
			}
			if ( '' === $name ) {
				/* translators: %d: position number on the invoice */
				$name = sprintf( __( 'Position %d', 'dowilo-integration-for-fakturownia' ), count( $positions ) + 1 );
			}

			$position = array(
				'name'              => $name,
				'quantity'          => $quantity,
				'price_net'         => round( $line_net / $quantity, 2 ),
				'tax'               => $symbol,
				'total_price_gross' => TaxResolver::gross( $line_net, $symbol ),
			);

			/**
			 * Filters one product line of the invoice.
			 *
			 * @param array<string,mixed>    $position Line fields.
			 * @param \WC_Order_Item_Product $item     Order line.
			 * @param \WC_Order              $order    Order.
			 */
			$position = apply_filters( 'dowilo_fakturownia_position', $position, $item, $order );

			$positions[] = $position;
		}

		$product_positions = $positions;

		foreach ( $order->get_items( 'fee' ) as $fee ) {
			$fee_net = round( (float) $fee->get_total(), 2 );
			if ( 0.0 === $fee_net ) {
				continue;
			}

			$symbol      = $this->taxes->for_fee( $fee );
			$positions[] = array(
				'name'              => $fee->get_name(),
				'quantity'          => 1,
				'price_net'         => $fee_net,
				'tax'               => $symbol,
				'total_price_gross' => TaxResolver::gross( $fee_net, $symbol ),
			);
		}

		foreach ( $order->get_items( 'shipping' ) as $shipping ) {
			$shipping_net = round( (float) $shipping->get_total(), 2 );
			if ( $shipping_net <= 0 ) {
				continue;
			}

			$symbol   = $this->taxes->for_shipping( $shipping, $product_positions );
			$position = array(
				'name'              => '' !== $shipping->get_name() ? $shipping->get_name() : __( 'Shipping', 'dowilo-integration-for-fakturownia' ),
				'quantity'          => 1,
				'price_net'         => $shipping_net,
				'tax'               => $symbol,
				'total_price_gross' => TaxResolver::gross( $shipping_net, $symbol ),
			);

			/**
			 * Filters the shipping line of the invoice.
			 *
			 * @param array<string,mixed>              $position          Line fields.
			 * @param \WC_Order_Item_Shipping          $shipping          Shipping line.
			 * @param array<int,array<string,mixed>>   $product_positions Product lines of the invoice.
			 * @param \WC_Order                        $order             Order.
			 */
			$positions[] = apply_filters( 'dowilo_fakturownia_shipping_position', $position, $shipping, $product_positions, $order );
		}

		return $positions;
	}
}
