<?php
/**
 * Tax ID field on the block-based checkout.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Checkout;

use Dowilo\Fakturownia\Settings\Options;
use Dowilo\Fakturownia\Support\TaxId;

defined( 'ABSPATH' ) || exit;

/**
 * Uses WooCommerce's additional checkout fields (WooCommerce 8.9 and newer).
 */
class BlocksCheckout {

	const FIELD_ID = 'dowilo-fakturownia/billing_nip';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		// After the default priority, so tax ID fields of other plugins are already registered.
		add_action( 'woocommerce_init', array( $this, 'register_field' ), 20 );
		add_action( 'woocommerce_validate_additional_field', array( $this, 'validate' ), 10, 3 );
		add_action( 'woocommerce_set_additional_field_value', array( $this, 'copy_value' ), 10, 4 );
	}

	/**
	 * Register the field with the checkout block.
	 *
	 * @return void
	 */
	public function register_field() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		if ( $this->has_foreign_field() ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => self::FIELD_ID,
				'label'    => __( 'Tax ID (NIP) for the invoice', 'dowilo-integration-for-fakturownia' ),
				'location' => 'contact',
				'type'     => 'text',
				'required' => 'always' === Options::get( 'nip_display_mode' ) && Options::is_on( 'nip_required' ),
			)
		);
	}

	/**
	 * Whether another plugin already registered a tax ID field for the block checkout.
	 *
	 * @return bool
	 */
	private function has_foreign_field() {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Package' ) || ! class_exists( '\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields' ) ) {
			return false;
		}

		try {
			$registry = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
			$fields   = method_exists( $registry, 'get_additional_fields' ) ? (array) $registry->get_additional_fields() : array();
		} catch ( \Throwable $e ) {
			return false;
		}

		foreach ( array_keys( $fields ) as $id ) {
			if ( self::FIELD_ID !== $id && preg_match( '/(^|[\/_-])(nip|company_nip|tax_number|vat_number|vat)$/i', (string) $id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check the format of the typed value.
	 *
	 * @param \WP_Error $errors Errors.
	 * @param string    $key    Field ID.
	 * @param mixed     $value  Typed value.
	 * @return void
	 */
	public function validate( $errors, $key, $value ) {
		if ( self::FIELD_ID !== $key || '' === trim( (string) $value ) || ! Options::is_on( 'validate_nip_format' ) ) {
			return;
		}

		if ( ! TaxId::is_valid( (string) $value ) ) {
			$errors->add( 'dowilo_fakturownia_tax_id_invalid', __( 'The tax ID (NIP) looks incorrect. Please check it and try again.', 'dowilo-integration-for-fakturownia' ) );
		}
	}

	/**
	 * Keep the value where the rest of the plugin reads it.
	 *
	 * @param string $key       Field ID.
	 * @param mixed  $value     Saved value.
	 * @param string $group     Field group.
	 * @param object $wc_object Order or customer.
	 * @return void
	 */
	public function copy_value( $key, $value, $group, $wc_object ) {
		unset( $group );

		if ( self::FIELD_ID !== $key || ! is_object( $wc_object ) || ! method_exists( $wc_object, 'update_meta_data' ) ) {
			return;
		}

		$wc_object->update_meta_data( $wc_object instanceof \WC_Order ? TaxId::ORDER_META : 'billing_nip', sanitize_text_field( (string) $value ) );
	}
}
