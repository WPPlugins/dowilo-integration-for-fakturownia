<?php
/**
 * Access to the plugin settings.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the single settings option with sensible defaults.
 */
class Options {

	const NAME = 'dowilo_fakturownia_settings';

	/**
	 * Default values for every setting.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'api_token'                 => '',
			'subdomain'                 => '',
			'department_id'             => '',
			'payment_deadline_days'     => '7',
			'invoice_issue_place'       => '',
			'invoice_language_mode'     => 'customer_country',
			'invoice_language_selected' => 'pl',
			'invoice_notes'             => '',
			'tax_class_zero'            => '_none_',
			'tax_class_zw'              => '_none_',
			'tax_class_np'              => '_none_',
			'vat_exemption_basis'       => '',
			'nip_display_mode'          => 'always',
			'invoice_checkbox_label'    => '',
			'nip_required'              => 'no',
			'validate_nip_format'       => 'yes',
			'enable_debug_logging'      => 'no',
			'remove_order_references'   => 'no',
		);
	}

	/**
	 * All settings, saved values layered over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::NAME, array() );

		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $fallback Value to use when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $fallback = '' ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Whether a yes/no setting is switched on.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function is_on( $key ) {
		return 'yes' === self::get( $key );
	}
}
