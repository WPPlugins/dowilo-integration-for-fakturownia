<?php
/**
 * Tax ID in the customer's profile.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Customer;

use Dowilo\Fakturownia\Checkout\BlocksCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the stored tax ID visible and editable on the user profile screen.
 */
class TaxIdSync {

	const META = 'billing_nip';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_customer_meta_fields', array( $this, 'add_profile_field' ), 999 );
	}

	/**
	 * Tax ID saved for a customer.
	 *
	 * Customers who used the block checkout have it under a different key.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function user_tax_id( $user_id ) {
		foreach ( array( self::META, '_wc_other/' . BlocksCheckout::FIELD_ID ) as $key ) {
			$value = trim( (string) get_user_meta( $user_id, $key, true ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Add the field to the billing section of the profile.
	 *
	 * @param array<string,mixed> $fields Profile fields.
	 * @return array<string,mixed>
	 */
	public function add_profile_field( $fields ) {
		if ( ! isset( $fields['billing']['fields'] ) ) {
			return $fields;
		}

		foreach ( array( self::META, 'billing_company_nip', 'billing_tax_number', 'billing_vat_number', 'billing_vat' ) as $existing ) {
			if ( isset( $fields['billing']['fields'][ $existing ] ) ) {
				return $fields;
			}
		}

		$fields['billing']['fields'][ self::META ] = array(
			'label'       => __( 'Tax ID (NIP)', 'dowilo-integration-for-fakturownia' ),
			'description' => '',
		);

		return $fields;
	}
}
