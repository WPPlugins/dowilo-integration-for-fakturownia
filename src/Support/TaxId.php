<?php
/**
 * Helpers for the buyer's tax ID (NIP / EU VAT number).
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Reading, cleaning and checking tax IDs.
 */
class TaxId {

	/**
	 * Order meta key the plugin writes the tax ID to.
	 */
	const ORDER_META = '_billing_nip';

	/**
	 * Order meta keys that can hold a tax ID, most important first.
	 *
	 * Other checkout plugins use their own keys, so several are understood.
	 *
	 * @return array<int,string>
	 */
	public static function order_meta_keys() {
		$keys = array(
			self::ORDER_META,
			'_billing_company_nip',
			'_billing_tax_number',
			'_billing_vat_number',
			'_billing_vat',
			'vat_number',
			'_wc_other/dowilo-fakturownia/billing_nip',
		);

		/**
		 * Filters the order meta keys that are searched for a buyer tax ID.
		 *
		 * @param array<int,string> $keys Meta keys.
		 */
		return (array) apply_filters( 'dowilo_fakturownia_tax_id_meta_keys', $keys );
	}

	/**
	 * Tax ID stored on an order, as typed by the customer.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function from_order( $order ) {
		foreach ( self::order_meta_keys() as $key ) {
			$value = trim( (string) $order->get_meta( $key ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Remove spaces, dashes and dots and upper-case the letters.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function clean( $value ) {
		return strtoupper( preg_replace( '/[\s\-.]+/', '', (string) $value ) );
	}

	/**
	 * Tax ID in the form Fakturownia expects.
	 *
	 * Polish numbers are digits only ("PL 123-456-32-18" becomes "1234563218");
	 * foreign numbers keep their country prefix.
	 *
	 * @param string $value   Raw value.
	 * @param string $country Billing country code.
	 * @return string
	 */
	public static function for_invoice( $value, $country ) {
		if ( 'PL' === strtoupper( (string) $country ) ) {
			return preg_replace( '/\D+/', '', $value );
		}

		return self::clean( $value );
	}

	/**
	 * Check the format of a tax ID.
	 *
	 * A Polish NIP has exactly 10 digits (an optional "PL" prefix is allowed).
	 * A number that starts with another country prefix is accepted as an EU VAT number.
	 *
	 * @param string $value   Raw value.
	 * @param string $country Billing country code, when known.
	 * @return bool
	 */
	public static function is_valid( $value, $country = '' ) {
		$clean = self::clean( $value );

		if ( '' === $clean ) {
			return false;
		}

		$country = strtoupper( (string) $country );

		if ( '' !== $country && 'PL' !== $country ) {
			return (bool) preg_match( '/^[A-Z0-9]{5,15}$/', $clean );
		}

		if ( 0 === strpos( $clean, 'PL' ) ) {
			$clean = substr( $clean, 2 );
		} elseif ( preg_match( '/^[A-Z]{2}[A-Z0-9]{2,12}$/', $clean ) ) {
			return true;
		}

		return (bool) preg_match( '/^[0-9]{10}$/', $clean );
	}
}
