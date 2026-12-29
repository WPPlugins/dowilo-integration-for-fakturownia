<?php
/**
 * Validation of the settings form.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Every settings screen is a separate form. Only the fields of the submitted
 * screen are touched, so saving one screen never resets another.
 */
class Sanitizer {

	/**
	 * Result of the latest run.
	 *
	 * @var array<string,mixed>|null
	 */
	private $last_result = null;

	/**
	 * Fields (and which of them are checkboxes) per settings screen.
	 *
	 * @return array<string,array<string,array<int,string>>>
	 */
	public static function sections() {
		return array(
			'connection' => array(
				'fields'     => array( 'api_token', 'subdomain', 'department_id' ),
				'checkboxes' => array(),
			),
			'invoices'   => array(
				'fields'     => array( 'payment_deadline_days', 'invoice_issue_place', 'invoice_language_mode', 'invoice_language_selected', 'invoice_notes' ),
				'checkboxes' => array(),
			),
			'taxes'      => array(
				'fields'     => array( 'tax_class_zero', 'tax_class_zw', 'tax_class_np', 'vat_exemption_basis' ),
				'checkboxes' => array(),
			),
			'checkout'   => array(
				'fields'     => array( 'nip_display_mode', 'invoice_checkbox_label' ),
				'checkboxes' => array( 'nip_required', 'validate_nip_format' ),
			),
			'advanced'   => array(
				'fields'     => array(),
				'checkboxes' => array( 'enable_debug_logging', 'remove_order_references' ),
			),
		);
	}

	/**
	 * Invoice languages Fakturownia understands.
	 *
	 * @return array<int,string>
	 */
	public static function language_codes() {
		return array( 'pl', 'en', 'en-GB', 'ar', 'cn', 'cz', 'de', 'es', 'et', 'fa', 'fr', 'hu', 'hr', 'it', 'nl', 'ru', 'sk', 'sl', 'tr' );
	}

	/**
	 * Turn whatever a visitor typed into a bare Fakturownia subdomain.
	 *
	 * "https://shop.fakturownia.pl/invoices" and "Shop.Fakturownia.pl" both become "shop".
	 * Anything that is not a valid host label yields an empty string, so the
	 * value can never point the plugin at another host.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function subdomain( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = strtolower( trim( (string) $value ) );
		$value = preg_replace( '#^[a-z][a-z0-9+.\-]*://#', '', $value );
		$value = preg_replace( '#[/?\#].*$#', '', $value );
		$value = preg_replace( '#\.fakturownia\.pl\.?$#', '', $value );

		return preg_match( '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $value ) ? $value : '';
	}

	/**
	 * Option sanitize callback.
	 *
	 * @param mixed $input Submitted values.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ) {
		// WordPress runs this callback a second time when the option is created on the first save,
		// feeding it the first result. That result is final and must not be reduced to the old settings.
		if ( null !== $this->last_result && $input === $this->last_result ) {
			return $input;
		}

		$current = get_option( Options::NAME, array() );
		$current = is_array( $current ) ? $current : array();

		if ( ! is_array( $input ) ) {
			return $current;
		}

		$input    = wp_unslash( $input );
		$sections = self::sections();
		$section  = isset( $input['_section'] ) && is_scalar( $input['_section'] ) ? sanitize_key( (string) $input['_section'] ) : '';

		if ( ! isset( $sections[ $section ] ) ) {
			return $current;
		}

		$result = $current;

		foreach ( $sections[ $section ]['checkboxes'] as $field ) {
			$result[ $field ] = ( isset( $input[ $field ] ) && 'yes' === $input[ $field ] ) ? 'yes' : 'no';
		}

		foreach ( $sections[ $section ]['fields'] as $field ) {
			$raw = array_key_exists( $field, $input ) ? $input[ $field ] : null;
			$this->apply_field( $result, $field, $raw, $input );
		}

		$this->last_result = $result;

		return $result;
	}

	/**
	 * Sanitize a single field into the result.
	 *
	 * @param array<string,mixed> $result Settings being built.
	 * @param string              $field  Field key.
	 * @param mixed               $raw    Submitted value (null when absent).
	 * @param array<string,mixed> $input  Whole submission.
	 * @return void
	 */
	private function apply_field( array &$result, $field, $raw, array $input ) {
		$text = is_scalar( $raw ) ? (string) $raw : '';

		switch ( $field ) {
			case 'api_token':
				if ( ! empty( $input['clear_api_token'] ) ) {
					$result['api_token'] = '';
					break;
				}
				// A blank field keeps the saved token: the token is never printed back into the form.
				$token = trim( preg_replace( '/[\x00-\x1F\x7F]/', '', $text ) );
				if ( '' !== $token ) {
					$result['api_token'] = $token;
				}
				break;

			case 'subdomain':
				$subdomain = self::subdomain( $raw );

				if ( '' === $subdomain && '' !== trim( $text ) ) {
					// Keep the saved value and say why the typed one was refused.
					add_settings_error(
						Options::NAME,
						'dowilo_fakturownia_subdomain',
						__( 'The subdomain may contain only letters, digits and hyphens, for example “mycompany”.', 'dowilo-integration-for-fakturownia' )
					);
					break;
				}

				$result['subdomain'] = $subdomain;
				break;

			case 'department_id':
				$id                      = absint( $text );
				$result['department_id'] = $id > 0 ? (string) $id : '';
				break;

			case 'payment_deadline_days':
				$result['payment_deadline_days'] = (string) min( 365, absint( $text ) );
				break;

			case 'invoice_issue_place':
			case 'vat_exemption_basis':
			case 'invoice_checkbox_label':
				$result[ $field ] = sanitize_text_field( $text );
				break;

			case 'invoice_notes':
				$result['invoice_notes'] = sanitize_textarea_field( $text );
				break;

			case 'invoice_language_mode':
				$result['invoice_language_mode'] = in_array( $text, array( 'customer_country', 'select' ), true ) ? $text : 'customer_country';
				break;

			case 'invoice_language_selected':
				$result['invoice_language_selected'] = in_array( $text, self::language_codes(), true ) ? $text : 'pl';
				break;

			case 'tax_class_zero':
			case 'tax_class_zw':
			case 'tax_class_np':
				$result[ $field ] = $this->tax_class( $text );
				break;

			case 'nip_display_mode':
				$result['nip_display_mode'] = in_array( $text, array( 'always', 'checkbox' ), true ) ? $text : 'always';
				break;
		}
	}

	/**
	 * A WooCommerce tax class slug that exists, or "_none_".
	 *
	 * @param string $slug Submitted slug.
	 * @return string
	 */
	private function tax_class( $slug ) {
		$slug = sanitize_title( $slug );

		if ( '' === $slug || '_none_' === $slug ) {
			return '_none_';
		}

		$classes = function_exists( 'wc_get_product_tax_class_options' ) ? array_keys( wc_get_product_tax_class_options() ) : array();

		return in_array( $slug, $classes, true ) ? $slug : '_none_';
	}
}
