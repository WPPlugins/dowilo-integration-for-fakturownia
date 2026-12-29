<?php
/**
 * Greyed-out preview of the settings that the Pro add-on provides.
 *
 * Nothing here is locked: the fields only show what the add-on adds. They post nothing and change nothing.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Screens, fields and the notice for the Pro add-on.
 */
class ProPreview {

	/**
	 * Whether the Pro add-on is installed (it answers the filter).
	 *
	 * @return bool
	 */
	public static function installed() {
		return (bool) apply_filters( 'dowilo_fakturownia_pro_installed', false );
	}

	/**
	 * Screens the add-on provides, with the same fields as the add-on shows.
	 *
	 * Field types: checkbox, select, statuses (several order statuses), taxclasses, number, warehouse, text, textarea.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function sections() {
		$conditions = array(
			'all'            => __( 'All orders', 'dowilo-integration-for-fakturownia' ),
			'with_tax_id'    => __( 'Only orders with a tax ID', 'dowilo-integration-for-fakturownia' ),
			'without_tax_id' => __( 'Only orders without a tax ID', 'dowilo-integration-for-fakturownia' ),
		);

		$field_order = static function ( $type, $label, $statuses, $condition, $default_statuses, $default_condition = 'all' ) use ( $conditions ) {
			unset( $type );

			return array(
				$statuses  => array(
					'type'    => 'statuses',
					'label'   => sprintf( '%s: %s', $label, __( 'order statuses', 'dowilo-integration-for-fakturownia' ) ),
					'default' => $default_statuses,
				),
				$condition => array(
					'type'    => 'select',
					'label'   => sprintf( '%s: %s', $label, __( 'which orders', 'dowilo-integration-for-fakturownia' ) ),
					'options' => $conditions,
					'default' => $default_condition,
				),
			);
		};

		$languages = array(
			'pl'    => __( 'Polish', 'dowilo-integration-for-fakturownia' ),
			'en'    => __( 'English', 'dowilo-integration-for-fakturownia' ),
			'en-GB' => __( 'English (UK)', 'dowilo-integration-for-fakturownia' ),
			'ar'    => __( 'Arabic', 'dowilo-integration-for-fakturownia' ),
			'cn'    => __( 'Chinese', 'dowilo-integration-for-fakturownia' ),
			'cz'    => __( 'Czech', 'dowilo-integration-for-fakturownia' ),
			'de'    => __( 'German', 'dowilo-integration-for-fakturownia' ),
			'es'    => __( 'Spanish', 'dowilo-integration-for-fakturownia' ),
			'et'    => __( 'Estonian', 'dowilo-integration-for-fakturownia' ),
			'fa'    => __( 'Persian', 'dowilo-integration-for-fakturownia' ),
			'fr'    => __( 'French', 'dowilo-integration-for-fakturownia' ),
			'hu'    => __( 'Hungarian', 'dowilo-integration-for-fakturownia' ),
			'hr'    => __( 'Croatian', 'dowilo-integration-for-fakturownia' ),
			'it'    => __( 'Italian', 'dowilo-integration-for-fakturownia' ),
			'nl'    => __( 'Dutch', 'dowilo-integration-for-fakturownia' ),
			'ru'    => __( 'Russian', 'dowilo-integration-for-fakturownia' ),
			'sk'    => __( 'Slovak', 'dowilo-integration-for-fakturownia' ),
			'sl'    => __( 'Slovenian', 'dowilo-integration-for-fakturownia' ),
			'tr'    => __( 'Turkish', 'dowilo-integration-for-fakturownia' ),
		);

		$automation                             = array(
			'invoice_auto' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Issue invoices automatically', 'dowilo-integration-for-fakturownia' ),
				'default' => 'no',
			),
		);
		$automation                             = array_merge( $automation, $field_order( 'invoice', __( 'Invoice', 'dowilo-integration-for-fakturownia' ), 'invoice_statuses', 'invoice_condition', array( 'processing', 'completed' ) ) );
		$automation['invoice_statuses']['help'] = __( 'The invoice is issued when the order gets one of these statuses.', 'dowilo-integration-for-fakturownia' );
		$automation['invoice_email']            = array(
			'type'    => 'checkbox',
			'label'   => __( 'E-mail the invoice to the customer after it is issued automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);

		$automation['proforma_auto']  = array(
			'type'    => 'checkbox',
			'label'   => __( 'Issue proforma invoices automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);
		$automation                   = array_merge( $automation, $field_order( 'proforma', __( 'Proforma', 'dowilo-integration-for-fakturownia' ), 'proforma_statuses', 'proforma_condition', array( 'pending', 'on-hold' ) ) );
		$automation['proforma_email'] = array(
			'type'    => 'checkbox',
			'label'   => __( 'E-mail the proforma invoice to the customer after it is issued automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);

		$automation['receipt_auto']  = array(
			'type'    => 'checkbox',
			'label'   => __( 'Issue receipts automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);
		$automation                  = array_merge( $automation, $field_order( 'receipt', __( 'Receipt', 'dowilo-integration-for-fakturownia' ), 'receipt_statuses', 'receipt_condition', array( 'processing', 'completed' ), 'without_tax_id' ) );
		$automation['receipt_email'] = array(
			'type'    => 'checkbox',
			'label'   => __( 'E-mail the receipt to the customer after it is issued automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);

		$automation['bill_auto']  = array(
			'type'    => 'checkbox',
			'label'   => __( 'Issue bills automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);
		$automation               = array_merge( $automation, $field_order( 'bill', __( 'Bill', 'dowilo-integration-for-fakturownia' ), 'bill_statuses', 'bill_condition', array( 'processing', 'completed' ) ) );
		$automation['bill_email'] = array(
			'type'    => 'checkbox',
			'label'   => __( 'E-mail the bill to the customer after it is issued automatically', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);

		$automation['correction_auto']  = array(
			'type'    => 'checkbox',
			'label'   => __( 'Issue a correction automatically when an order is refunded', 'dowilo-integration-for-fakturownia' ),
			'help'    => __( 'Needs an invoice for the order. Each refund gets its own correction.', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);
		$automation['correction_email'] = array(
			'type'    => 'checkbox',
			'label'   => __( 'E-mail the correction to the customer after it is issued automatically', 'dowilo-integration-for-fakturownia' ),
			'help'    => __( 'The wording of every document e-mail can be changed in WooCommerce under Settings, E-mails.', 'dowilo-integration-for-fakturownia' ),
			'default' => 'no',
		);

		return array(
			'automation' => array(
				'title'  => __( 'Automation', 'dowilo-integration-for-fakturownia' ),
				'intro'  => __( 'Documents can be issued on their own when an order reaches a status. Every document is issued once per order.', 'dowilo-integration-for-fakturownia' ),
				'fields' => $automation,
			),
			'documents'  => array(
				'title'  => __( 'Documents', 'dowilo-integration-for-fakturownia' ),
				'intro'  => __( 'Settings of the documents the Pro version issues. Placeholders for the notes: {order_number}, {order_date}, {customer_name}, {shop_name}.', 'dowilo-integration-for-fakturownia' ),
				'fields' => array(
					'global_note'                    => array(
						'type'    => 'textarea',
						'label'   => __( 'Note added to every document', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Added below the note of the invoice, proforma invoice, receipt and bill. The same placeholders work here.', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
					'lump_sum_enable'                => array(
						'type'    => 'checkbox',
						'label'   => __( 'Lump sum (ryczałt): add a rate to invoice lines', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'A rate field appears on every product and variation. The rate is sent in addition to the VAT rate.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
					'lump_sum_default_value'         => array(
						'type'    => 'select',
						'label'   => __( 'Default lump sum rate', 'dowilo-integration-for-fakturownia' ),
						'options' => array(
							'empty' => __( 'No default rate', 'dowilo-integration-for-fakturownia' ),
							'3'     => '3%',
							'5.5'   => '5,5%',
							'8.5'   => '8,5%',
							'10'    => '10%',
							'12'    => '12%',
							'12.5'  => '12,5%',
							'14'    => '14%',
							'15'    => '15%',
							'17'    => '17%',
						),
						'help'    => __( 'Used for products that have no rate of their own.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'empty',
					),
					'correction_note'                => array(
						'type'    => 'text',
						'label'   => __( 'Correction reason', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
					'no_vat_document_type'           => array(
						'type'    => 'select',
						'label'   => __( 'Document when WooCommerce taxes are switched off', 'dowilo-integration-for-fakturownia' ),
						'options' => array(
							'invoice_without_vat' => __( 'Invoice without VAT', 'dowilo-integration-for-fakturownia' ),
							'bill'                => __( 'Bill', 'dowilo-integration-for-fakturownia' ),
						),
						'help'    => __( 'Chooses what the invoice button and the automatic invoice issue for orders without VAT.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'invoice_without_vat',
					),
					'proforma_payment_deadline_days' => array(
						'type'    => 'number',
						'label'   => __( 'Proforma invoice: payment deadline (days)', 'dowilo-integration-for-fakturownia' ),
						'default' => '7',
					),
					'proforma_note'                  => array(
						'type'    => 'textarea',
						'label'   => __( 'Proforma invoice: note', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Leave empty to use the note of the invoices.', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
					'receipt_payment_deadline_days'  => array(
						'type'    => 'number',
						'label'   => __( 'Receipt: payment deadline (days)', 'dowilo-integration-for-fakturownia' ),
						'default' => '7',
					),
					'receipt_language_mode'          => array(
						'type'    => 'select',
						'label'   => __( 'Receipt: language', 'dowilo-integration-for-fakturownia' ),
						'options' => array(
							'customer_country' => __( 'By the customer country', 'dowilo-integration-for-fakturownia' ),
							'select'           => __( 'Always the language chosen below', 'dowilo-integration-for-fakturownia' ),
						),
						'default' => 'customer_country',
					),
					'receipt_language_selected'      => array(
						'type'    => 'select',
						'label'   => __( 'Receipt: chosen language', 'dowilo-integration-for-fakturownia' ),
						'options' => $languages,
						'default' => 'pl',
					),
					'receipt_note'                   => array(
						'type'    => 'textarea',
						'label'   => __( 'Receipt: note', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
					'default_unit'                   => array(
						'type'    => 'text',
						'label'   => __( 'Default unit of measure', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Sent with each line unless the product has its own unit.', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
				),
			),
			'vat'        => array(
				'title'  => __( 'EU VAT', 'dowilo-integration-for-fakturownia' ),
				'intro'  => __( 'Rules for buyers from other EU countries.', 'dowilo-integration-for-fakturownia' ),
				'fields' => array(
					'vies_enable'           => array(
						'type'    => 'checkbox',
						'label'   => __( 'Check EU VAT numbers in VIES', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'The number is sent to the European Commission VIES service when an EU buyer gives one.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
					'vies_failure_handling' => array(
						'type'    => 'select',
						'label'   => __( 'When VIES does not answer', 'dowilo-integration-for-fakturownia' ),
						'options' => array(
							'accept_with_vat' => __( 'Accept the order and charge VAT', 'dowilo-integration-for-fakturownia' ),
							'reject'          => __( 'Do not accept the order', 'dowilo-integration-for-fakturownia' ),
						),
						'help'    => __( 'Applies to buyers who gave a VAT number that could not be checked.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'accept_with_vat',
					),
					'reverse_charge_enable' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Reverse charge for EU companies with a valid VAT number', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Takes VAT off the order at checkout and marks the document as reverse charge. Needs the VIES check.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
					'reverse_charge_basis'  => array(
						'type'    => 'text',
						'label'   => __( 'Reverse charge legal basis', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Printed on the document, for example the article of the VAT act.', 'dowilo-integration-for-fakturownia' ),
						'default' => '',
					),
					'oss_enable'            => array(
						'type'    => 'checkbox',
						'label'   => __( 'OSS: mark documents for consumers in other EU countries', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Consumers from other EU countries get the OSS procedure on the document.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
					'oss_tax_classes'       => array(
						'type'    => 'taxclasses',
						'label'   => __( 'OSS: only for these tax classes', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Leave empty to use OSS for every order from another EU country. Otherwise OSS is used only when the order has a product in one of the chosen classes.', 'dowilo-integration-for-fakturownia' ),
						'default' => array(),
					),
					'oss_location_check'    => array(
						'type'    => 'checkbox',
						'label'   => __( 'OSS: ask the buyer to confirm the location', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'When the country of the buyer IP address differs from the billing country, the buyer confirms at checkout that they live there. The confirmation is kept with the order as evidence.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
				),
			),
			'warehouse'  => array(
				'title'  => __( 'Warehouse', 'dowilo-integration-for-fakturownia' ),
				'intro'  => __( 'Stock levels follow the warehouse in Fakturownia. Every product gets a field for its Fakturownia product ID.', 'dowilo-integration-for-fakturownia' ),
				'fields' => array(
					'warehouse_enable' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Keep stock levels in step with Fakturownia', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'Sold items are taken off the warehouse in Fakturownia and stock changes there are copied to the shop.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
					'warehouse_id'     => array(
						'type'    => 'warehouse',
						'label'   => __( 'Warehouse', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'The warehouse that documents are issued from. Products are matched by their Fakturownia product ID or by the SKU.', 'dowilo-integration-for-fakturownia' ),
						'default' => '0',
					),
					'sync_prices'      => array(
						'type'    => 'checkbox',
						'label'   => __( 'Keep prices in step with Fakturownia', 'dowilo-integration-for-fakturownia' ),
						'help'    => __( 'A price changed in the shop is sent to Fakturownia, and a price changed there is copied to the shop.', 'dowilo-integration-for-fakturownia' ),
						'default' => 'no',
					),
				),
			),
		);
	}

	/**
	 * Address of the page that describes the Pro version.
	 *
	 * @return string
	 */
	public static function info_url() {
		return 'https://dowilo.pl/wtyczki/fakturownia-woocommerce-pro/';
	}

	/**
	 * Notice that says where the options come from, with the link to the details.
	 *
	 * @return string HTML.
	 */
	public static function notice() {
		$link = '<a href="' . esc_url( self::info_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Details of the Pro version', 'dowilo-integration-for-fakturownia' ) . '</a>';

		$notice = esc_html__( 'These options are available in the Pro version.', 'dowilo-integration-for-fakturownia' ) . ' ' . $link;

		/**
		 * Text above the greyed-out settings. An installed add-on explains here why they are greyed out.
		 *
		 * @param string $notice HTML; links are allowed.
		 */
		return (string) apply_filters( 'dowilo_fakturownia_pro_notice', $notice );
	}

	/**
	 * Print a screen as a disabled preview that looks like the real one.
	 *
	 * @param string $key Section key.
	 * @return void
	 */
	public static function render( $key ) {
		$sections = self::sections();

		if ( ! isset( $sections[ $key ] ) ) {
			return;
		}

		$section = $sections[ $key ];

		echo '<h2 class="dwl-card__title">' . esc_html( $section['title'] ) . ' <span class="dwl-badge">' . esc_html__( 'Pro', 'dowilo-integration-for-fakturownia' ) . '</span></h2>';
		echo '<p class="dwl-lead">' . esc_html( $section['intro'] ) . '</p>';
		echo '<div class="dwl-notice">' . wp_kses(
			self::notice(),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</div>';
		echo '<div class="dwl-preview" aria-disabled="true">';

		foreach ( $section['fields'] as $field_key => $field ) {
			$id = 'dwl-preview-' . $field_key;

			echo '<div class="dwl-field"><div class="dwl-field__label"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></div><div class="dwl-field__control">';
			self::render_field( $id, $field );
			if ( ! empty( $field['help'] ) ) {
				echo '<p class="dwl-help">' . esc_html( $field['help'] ) . '</p>';
			}
			echo '</div></div>';
		}

		if ( 'warehouse' === $key ) {
			echo '<div class="dwl-field"><div class="dwl-field__label"><label for="dwl-preview-webhook">' . esc_html__( 'Webhook address', 'dowilo-integration-for-fakturownia' ) . '</label></div><div class="dwl-field__control">';
			echo '<input type="text" id="dwl-preview-webhook" class="large-text code" disabled="disabled" />';
			echo '<p class="dwl-help">' . esc_html__( 'In Fakturownia, add a webhook for product changes that calls this address.', 'dowilo-integration-for-fakturownia' ) . '</p>';
			echo '</div></div>';
		}

		if ( 'warehouse' === $key ) {
			echo '<div class="dwl-field"><div class="dwl-field__label">' . esc_html__( 'Tools', 'dowilo-integration-for-fakturownia' ) . '</div><div class="dwl-field__control"><button type="button" class="button" disabled="disabled">' . esc_html__( 'Test the connection', 'dowilo-integration-for-fakturownia' ) . '</button> <button type="button" class="button" disabled="disabled">' . esc_html__( 'Sync stock now', 'dowilo-integration-for-fakturownia' ) . '</button></div></div>';
		}

		echo '<p class="dwl-actions"><button type="button" class="button button-primary" disabled="disabled">' . esc_html__( 'Save changes', 'dowilo-integration-for-fakturownia' ) . '</button></p>';
		echo '</div>';
	}

	/**
	 * A disabled list of tick boxes.
	 *
	 * @param array<string,string> $options  Value => label.
	 * @param string[]             $selected Ticked values.
	 * @return void
	 */
	private static function render_checks( array $options, array $selected ) {
		echo '<div class="dwl-checks">';

		foreach ( $options as $value => $label ) {
			echo '<label class="dwl-check"><input type="checkbox" disabled="disabled"' . checked( in_array( (string) $value, $selected, true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}

		echo '</div>';
	}

	/**
	 * One disabled control.
	 *
	 * @param string              $id    Element ID.
	 * @param array<string,mixed> $field Field definition.
	 * @return void
	 */
	private static function render_field( $id, array $field ) {
		$default = isset( $field['default'] ) ? $field['default'] : '';

		switch ( $field['type'] ) {
			case 'checkbox':
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" disabled="disabled"' . checked( 'yes', $default, false ) . ' />';
				break;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" disabled="disabled">';
				foreach ( $field['options'] as $value => $label ) {
					echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( (string) $value, (string) $default, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;

			case 'statuses':
				$options = array();
				foreach ( wc_get_order_statuses() as $status => $label ) {
					if ( 'wc-checkout-draft' === $status ) {
						continue;
					}

					$options[ substr( $status, 3 ) ] = $label;
				}
				self::render_checks( $options, (array) $default );
				break;

			case 'taxclasses':
				$classes = array( 'standard' => __( 'Standard', 'dowilo-integration-for-fakturownia' ) );
				foreach ( \WC_Tax::get_tax_classes() as $name ) {
					$classes[ sanitize_title( $name ) ] = $name;
				}
				self::render_checks( $classes, (array) $default );
				break;

			case 'number':
				echo '<input type="number" id="' . esc_attr( $id ) . '" class="small-text" value="' . esc_attr( (string) $default ) . '" disabled="disabled" />';
				break;

			case 'warehouse':
				echo '<select id="' . esc_attr( $id ) . '" disabled="disabled"><option>' . esc_html__( 'Not chosen', 'dowilo-integration-for-fakturownia' ) . '</option></select>';
				break;

			case 'textarea':
				echo '<textarea id="' . esc_attr( $id ) . '" rows="5" class="large-text" disabled="disabled">' . esc_textarea( (string) $default ) . '</textarea>';
				break;

			default:
				echo '<input type="text" id="' . esc_attr( $id ) . '" class="regular-text" value="' . esc_attr( (string) $default ) . '" disabled="disabled" />';
		}
	}
}
