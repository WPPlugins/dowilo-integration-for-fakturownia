<?php
/**
 * Editable tax ID in the billing section of the order screen.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Customer\TaxIdSync;
use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce saves the extra billing field itself (as order meta "_billing_nip").
 * The script below fills it when a customer is picked or "Load billing address" is used.
 */
class OrderTaxId {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_admin_billing_fields', array( $this, 'add_billing_field' ), 999 );
		add_filter( 'woocommerce_ajax_get_customer_details', array( $this, 'add_to_customer_details' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_dowilo_fakturownia_customer_tax_id', array( $this, 'ajax_customer_tax_id' ) );
	}

	/**
	 * Add the field unless another plugin already provides one.
	 *
	 * @param array<string,array<string,mixed>> $fields Billing fields of the order screen.
	 * @return array<string,array<string,mixed>>
	 */
	public function add_billing_field( $fields ) {
		foreach ( array( 'nip', 'company_nip', 'tax_number', 'vat_number', 'vat' ) as $existing ) {
			if ( isset( $fields[ $existing ] ) ) {
				return $fields;
			}
		}

		$fields['nip'] = array(
			'label' => __( 'Tax ID (NIP)', 'dowilo-integration-for-fakturownia' ),
			'show'  => true,
		);

		return $fields;
	}

	/**
	 * Put the customer's tax ID into the data WooCommerce returns for "Load billing address".
	 *
	 * @param array<string,mixed> $data     Customer data.
	 * @param \WC_Customer        $customer Customer.
	 * @param int                 $user_id  Customer ID.
	 * @return array<string,mixed>
	 */
	public function add_to_customer_details( $data, $customer, $user_id ) {
		unset( $customer );

		$tax_id = TaxIdSync::user_tax_id( (int) $user_id );

		if ( '' !== $tax_id ) {
			$data['billing']['nip'] = $tax_id;
		}

		return $data;
	}

	/**
	 * Load the script on the order screen.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! OrderScreen::is_edit_screen() ) {
			return;
		}

		wp_enqueue_script( 'dowilo-fakturownia-order-tax-id', DOWILO_FAKTUROWNIA_URL . 'assets/js/order-tax-id.js', array(), DOWILO_FAKTUROWNIA_VERSION, true );
		wp_localize_script(
			'dowilo-fakturownia-order-tax-id',
			'dowiloFakturowniaTaxId',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dowilo_fakturownia_customer_tax_id' ),
			)
		);
	}

	/**
	 * Tax ID of a customer, for the script above.
	 *
	 * @return void
	 */
	public function ajax_customer_tax_id() {
		check_ajax_referer( 'dowilo_fakturownia_customer_tax_id', 'nonce' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'dowilo-integration-for-fakturownia' ) ), 403 );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;

		wp_send_json_success( array( 'tax_id' => $user_id ? TaxIdSync::user_tax_id( $user_id ) : '' ) );
	}
}
