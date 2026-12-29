<?php
/**
 * Tax ID field on the classic (shortcode) checkout and in the customer's address form.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Checkout;

use Dowilo\Fakturownia\Settings\Options;
use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * Adds "billing_nip" (and an optional "I want an invoice" checkbox) to the billing form.
 *
 * WooCommerce verifies the checkout nonce before it validates and saves the posted fields,
 * so the hooks below read the already processed data and need no second check.
 */
class ClassicCheckout {

	const FIELD    = 'billing_nip';
	const CHECKBOX = 'billing_want_invoice';

	/**
	 * Fields other plugins use for the same purpose.
	 *
	 * @var string[]
	 */
	const FOREIGN_FIELDS = array( 'billing_company_nip', 'billing_tax_number', 'billing_vat_number', 'billing_vat' );

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		// Late on purpose: other plugins have added their own tax ID field by then, and then only that one is used.
		add_filter( 'woocommerce_billing_fields', array( $this, 'add_tax_id_field' ), 999 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'add_checkbox' ), 999 );
		add_filter( 'woocommerce_form_field_text', array( $this, 'mark_required' ), 10, 4 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'before_save' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Whether another plugin already provides a tax ID field.
	 *
	 * @param array<string,mixed> $fields Billing fields.
	 * @return bool
	 */
	private function has_foreign_field( array $fields ) {
		foreach ( self::FOREIGN_FIELDS as $key ) {
			if ( isset( $fields[ $key ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the checkbox mode is on.
	 *
	 * @return bool
	 */
	private function uses_checkbox() {
		return 'checkbox' === Options::get( 'nip_display_mode' );
	}

	/**
	 * Add the tax ID to the billing form.
	 *
	 * @param array<string,array<string,mixed>> $fields Billing fields.
	 * @return array<string,array<string,mixed>>
	 */
	public function add_tax_id_field( $fields ) {
		if ( isset( $fields[ self::FIELD ] ) || $this->has_foreign_field( $fields ) ) {
			return $fields;
		}

		$priority = isset( $fields['billing_company']['priority'] ) ? (int) $fields['billing_company']['priority'] + 1 : 35;

		// In checkbox mode the field is checked by the plugin itself, because it is only needed when asked for.
		$required = ! $this->uses_checkbox() && Options::is_on( 'nip_required' ) && ! is_account_page();

		$fields[ self::FIELD ] = array(
			'type'         => 'text',
			'label'        => __( 'Tax ID (NIP)', 'dowilo-integration-for-fakturownia' ),
			'placeholder'  => __( 'e.g. 1234567890', 'dowilo-integration-for-fakturownia' ),
			'required'     => $required,
			'class'        => array( 'form-row-wide', 'dwl-tax-id-row' ),
			'priority'     => $priority,
			'autocomplete' => 'off',
			// Marks the field as ours, so the tick box is only added next to it.
			'dowilo_owned' => true,
		);

		return $fields;
	}

	/**
	 * In tick box mode the field is checked by the plugin, so WooCommerce would call it optional.
	 * Show the asterisk instead when the number is required.
	 *
	 * @param string              $field Field HTML.
	 * @param string              $key   Field key.
	 * @param array<string,mixed> $args  Field arguments.
	 * @param mixed               $value Field value.
	 * @return string
	 */
	public function mark_required( $field, $key, $args, $value ) {
		unset( $value );

		if ( self::FIELD !== $key || empty( $args['dowilo_owned'] ) || ! $this->uses_checkbox() || ! Options::is_on( 'nip_required' ) ) {
			return $field;
		}

		return (string) preg_replace( '#\s*<span class="optional">.*?</span>#s', ' <abbr class="required" aria-hidden="true">*</abbr>', (string) $field, 1 );
	}

	/**
	 * Add the checkbox that reveals the tax ID field.
	 *
	 * @param array<string,array<string,array<string,mixed>>> $fields Checkout fields.
	 * @return array<string,array<string,array<string,mixed>>>
	 */
	public function add_checkbox( $fields ) {
		if ( ! $this->uses_checkbox() || empty( $fields['billing'][ self::FIELD ]['dowilo_owned'] ) ) {
			return $fields;
		}

		$label = trim( (string) Options::get( 'invoice_checkbox_label' ) );
		if ( '' === $label ) {
			$label = __( 'I want an invoice', 'dowilo-integration-for-fakturownia' );
		}

		$fields['billing'][ self::CHECKBOX ] = array(
			'type'     => 'checkbox',
			'label'    => $label,
			'required' => false,
			'class'    => array( 'form-row-wide', 'dwl-want-invoice' ),
			'priority' => (int) $fields['billing'][ self::FIELD ]['priority'] - 1,
		);

		return $fields;
	}

	/**
	 * Check the tax ID before the order is created.
	 *
	 * @param array<string,mixed> $data   Posted checkout data.
	 * @param \WP_Error           $errors Errors collected so far.
	 * @return void
	 */
	public function validate( $data, $errors ) {
		if ( ! isset( $data[ self::FIELD ] ) ) {
			return;
		}

		$value = trim( (string) $data[ self::FIELD ] );

		// Without our tick box in the form the field belongs to another plugin: only its format is checked.
		if ( $this->uses_checkbox() && array_key_exists( self::CHECKBOX, $data ) ) {
			if ( empty( $data[ self::CHECKBOX ] ) ) {
				return;
			}

			if ( '' === $value && Options::is_on( 'nip_required' ) ) {
				$errors->add( 'dowilo_fakturownia_tax_id_required', __( 'Please enter the tax ID (NIP) for the invoice.', 'dowilo-integration-for-fakturownia' ) );
				return;
			}
		}

		if ( '' === $value || ! Options::is_on( 'validate_nip_format' ) ) {
			return;
		}

		$country = isset( $data['billing_country'] ) ? (string) $data['billing_country'] : '';

		if ( ! TaxId::is_valid( $value, $country ) ) {
			$errors->add( 'dowilo_fakturownia_tax_id_invalid', __( 'The tax ID (NIP) looks incorrect. Please check it and try again.', 'dowilo-integration-for-fakturownia' ) );
		}
	}

	/**
	 * Drop a tax ID the customer typed but did not ask an invoice for.
	 *
	 * @param \WC_Order           $order Order being created.
	 * @param array<string,mixed> $data  Posted checkout data.
	 * @return void
	 */
	public function before_save( $order, $data ) {
		if ( $this->uses_checkbox() && isset( $data[ self::FIELD ] ) && array_key_exists( self::CHECKBOX, $data ) && empty( $data[ self::CHECKBOX ] ) ) {
			$order->update_meta_data( TaxId::ORDER_META, '' );
		}
	}

	/**
	 * Script that shows the field only when the checkbox is ticked.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->uses_checkbox() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		wp_enqueue_script( 'dowilo-fakturownia-checkout', DOWILO_FAKTUROWNIA_URL . 'assets/js/checkout.js', array(), DOWILO_FAKTUROWNIA_VERSION, true );
	}
}
