<?php
/**
 * "Fakturownia" box on the order screen.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Api\Client;
use Dowilo\Fakturownia\Documents\InvoiceService;
use Dowilo\Fakturownia\Documents\Meta;
use Dowilo\Fakturownia\Documents\Params;
use Dowilo\Fakturownia\Documents\PdfDownload;
use Dowilo\Fakturownia\Settings\Page;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the invoice of an order, or the form that creates it.
 */
class OrderBox {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the box.
	 *
	 * @return void
	 */
	public function add_box() {
		add_meta_box(
			'dowilo-fakturownia-invoice',
			__( 'Fakturownia', 'dowilo-integration-for-fakturownia' ),
			array( $this, 'render' ),
			OrderScreen::edit_screen_id(),
			'side',
			'high'
		);
	}

	/**
	 * Load assets on the order screen.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! OrderScreen::is_edit_screen() ) {
			return;
		}

		wp_enqueue_style( 'dowilo-fakturownia-admin', DOWILO_FAKTUROWNIA_URL . 'assets/css/admin.css', array(), DOWILO_FAKTUROWNIA_VERSION );
		wp_enqueue_script( 'dowilo-fakturownia-order', DOWILO_FAKTUROWNIA_URL . 'assets/js/order-box.js', array(), DOWILO_FAKTUROWNIA_VERSION, true );
		wp_localize_script(
			'dowilo-fakturownia-order',
			'dowiloFakturowniaOrder',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dowilo_fakturownia_create_invoice' ),
				'i18n'    => array(
					'working' => __( 'Creating the invoice…', 'dowilo-integration-for-fakturownia' ),
					'failed'  => __( 'The invoice could not be created.', 'dowilo-integration-for-fakturownia' ),
				),
			)
		);
	}

	/**
	 * Print the box.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post (classic storage) or order (HPOS).
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order ) {
			return;
		}

		echo '<div class="dwl-box">';

		if ( InvoiceService::invoice_id( $order ) > 0 ) {
			$this->render_invoice( $order );
		} elseif ( in_array( $order->get_status(), array( 'auto-draft', 'checkout-draft' ), true ) ) {
			echo '<p>' . esc_html__( 'Save the order first. Then you can create the invoice here.', 'dowilo-integration-for-fakturownia' ) . '</p>';
		} else {
			$this->render_form( $order );
		}

		/**
		 * End of the order box. Add-ons print their own documents here.
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'dowilo_fakturownia_order_box_end', $order );

		echo '</div>';
	}

	/**
	 * Invoice that already exists.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	private function render_invoice( $order ) {
		$invoice_id = InvoiceService::invoice_id( $order );
		$number     = (string) $order->get_meta( Meta::INVOICE_NUMBER );
		$mismatch   = $order->get_meta( Meta::MISMATCH );

		echo '<p class="dwl-box__status dwl-box__status--ok">' . esc_html__( 'Invoice issued', 'dowilo-integration-for-fakturownia' ) . '</p>';
		echo '<p class="dwl-box__number">' . esc_html( '' !== $number ? $number : (string) $invoice_id ) . '</p>';

		if ( is_array( $mismatch ) ) {
			echo '<div class="dwl-box__warning"><strong>' . esc_html__( 'The totals differ', 'dowilo-integration-for-fakturownia' ) . '</strong><br />';
			echo esc_html(
				sprintf(
					/* translators: 1: order total, 2: invoice total, 3: difference */
					__( 'Order: %1$s · Invoice: %2$s · Difference: %3$s', 'dowilo-integration-for-fakturownia' ),
					number_format_i18n( (float) ( isset( $mismatch['order'] ) ? $mismatch['order'] : 0 ), 2 ),
					number_format_i18n( (float) ( isset( $mismatch['invoice'] ) ? $mismatch['invoice'] : 0 ), 2 ),
					number_format_i18n( (float) ( isset( $mismatch['difference'] ) ? $mismatch['difference'] : 0 ), 2 )
				)
			);
			echo '<br />' . esc_html__( 'Please check the invoice in Fakturownia.', 'dowilo-integration-for-fakturownia' ) . '</div>';
		}

		echo '<p class="dwl-box__buttons">';
		echo '<a class="button" href="' . esc_url( PdfDownload::url( $order->get_id() ) ) . '">' . esc_html__( 'Download PDF', 'dowilo-integration-for-fakturownia' ) . '</a> ';

		$view = Client::from_settings()->document_url( $invoice_id );
		if ( '' !== $view ) {
			echo '<a class="button" href="' . esc_url( $view ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open in Fakturownia', 'dowilo-integration-for-fakturownia' ) . '</a>';
		}
		echo '</p>';
	}

	/**
	 * Form that creates the invoice.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	private function render_form( $order ) {
		if ( ! Client::from_settings()->is_configured() ) {
			echo '<p>' . esc_html__( 'Connect your Fakturownia account first.', 'dowilo-integration-for-fakturownia' ) . '</p>';
			echo '<p><a class="button" href="' . esc_url( add_query_arg( array( 'page' => Page::SLUG ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Open the settings', 'dowilo-integration-for-fakturownia' ) . '</a></p>';
			return;
		}

		$last_error = (string) $order->get_meta( Meta::LAST_ERROR );
		$attempts   = (int) $order->get_meta( Meta::RETRY_COUNT );
		$params     = Params::for_order( $order );

		echo '<p class="dwl-box__status">' . esc_html__( 'No invoice yet', 'dowilo-integration-for-fakturownia' ) . '</p>';

		if ( '' !== $last_error ) {
			echo '<div class="dwl-box__error"><strong>' . esc_html__( 'The last attempt failed', 'dowilo-integration-for-fakturownia' ) . '</strong><br />' . esc_html( $last_error );
			if ( $attempts > 0 ) {
				echo '<br /><small>' . esc_html(
					sprintf(
						/* translators: %d: number of automatic repeats planned so far */
						_n( '%d automatic repeat has been planned.', '%d automatic repeats have been planned.', $attempts, 'dowilo-integration-for-fakturownia' ),
						$attempts
					)
				) . '</small>';
			}
			echo '</div>';
		}

		echo '<details class="dwl-box__details"><summary>' . esc_html__( 'Invoice details', 'dowilo-integration-for-fakturownia' ) . '</summary>';

		$this->param_input(
			'paid_amount',
			__( 'Paid amount', 'dowilo-integration-for-fakturownia' ),
			$params['paid_amount'],
			'number',
			array(
				'step' => '0.01',
				'min'  => '0',
			)
		);
		$this->param_input( 'issue_date', __( 'Issue date', 'dowilo-integration-for-fakturownia' ), $params['issue_date'], 'date' );
		$this->param_input( 'sale_date', __( 'Sale date', 'dowilo-integration-for-fakturownia' ), $params['sale_date'], 'date' );
		$this->param_input( 'payment_deadline', __( 'Payment deadline', 'dowilo-integration-for-fakturownia' ), $params['payment_deadline'], 'date' );

		echo '<p><label for="dwl-param-note">' . esc_html__( 'Note', 'dowilo-integration-for-fakturownia' ) . '</label>';
		echo '<textarea id="dwl-param-note" data-dwl-param="note" rows="3">' . esc_textarea( $params['note'] ) . '</textarea></p>';
		echo '</details>';

		echo '<p class="dwl-box__buttons"><button type="button" class="button button-primary" id="dwl-create-invoice" data-order-id="' . esc_attr( (string) $order->get_id() ) . '">';
		echo esc_html( '' !== $last_error ? __( 'Try again', 'dowilo-integration-for-fakturownia' ) : __( 'Create invoice', 'dowilo-integration-for-fakturownia' ) );
		echo '</button></p>';
		echo '<p class="dwl-box__message" id="dwl-create-message" role="status" aria-live="polite"></p>';
	}

	/**
	 * One editable parameter.
	 *
	 * @param string               $key   Parameter key.
	 * @param string               $label Label.
	 * @param string               $value Current value.
	 * @param string               $type  Input type.
	 * @param array<string,string> $attrs Extra attributes.
	 * @return void
	 */
	private function param_input( $key, $label, $value, $type, array $attrs = array() ) {
		$id = 'dwl-param-' . $key;

		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" data-dwl-param="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"';
		foreach ( $attrs as $attr => $attr_value ) {
			echo ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"';
		}
		echo ' /></p>';
	}
}
