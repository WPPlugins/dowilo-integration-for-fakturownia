<?php
/**
 * "Fakturownia" column in the list of orders.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Admin;

use Dowilo\Fakturownia\Documents\InvoiceService;
use Dowilo\Fakturownia\Documents\Meta;
use Dowilo\Fakturownia\Documents\PdfDownload;

defined( 'ABSPATH' ) || exit;

/**
 * Works with both order storages: posts and HPOS.
 */
class OrderList {

	const COLUMN = 'dowilo_fakturownia';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_for_post' ), 10, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_for_order' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Put the column after the order total.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public function add_column( $columns ) {
		$label  = __( 'Fakturownia', 'dowilo-integration-for-fakturownia' );
		$result = array();
		$added  = false;

		foreach ( $columns as $key => $title ) {
			$result[ $key ] = $title;

			if ( 'order_total' === $key ) {
				$result[ self::COLUMN ] = $label;
				$added                  = true;
			}
		}

		if ( ! $added ) {
			$result[ self::COLUMN ] = $label;
		}

		return $result;
	}

	/**
	 * Styles for the column.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( OrderScreen::is_list_screen() ) {
			wp_enqueue_style( 'dowilo-fakturownia-admin', DOWILO_FAKTUROWNIA_URL . 'assets/css/admin.css', array(), DOWILO_FAKTUROWNIA_VERSION );
		}
	}

	/**
	 * Cell for the posts-based order list.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order ID.
	 * @return void
	 */
	public function render_for_post( $column, $post_id ) {
		if ( self::COLUMN === $column ) {
			$this->render_cell( wc_get_order( $post_id ) );
		}
	}

	/**
	 * Cell for the HPOS order list.
	 *
	 * @param string    $column Column key.
	 * @param \WC_Order $order  Order.
	 * @return void
	 */
	public function render_for_order( $column, $order ) {
		if ( self::COLUMN === $column ) {
			$this->render_cell( $order );
		}
	}

	/**
	 * Print the cell.
	 *
	 * @param \WC_Order|false $order Order.
	 * @return void
	 */
	private function render_cell( $order ) {
		if ( ! $order instanceof \WC_Order || InvoiceService::invoice_id( $order ) <= 0 ) {
			echo '<span class="dwl-muted" aria-hidden="true">–</span><span class="screen-reader-text">' . esc_html__( 'No invoice', 'dowilo-integration-for-fakturownia' ) . '</span>';
			if ( $order instanceof \WC_Order ) {
				/** This action is documented below. */
				do_action( 'dowilo_fakturownia_order_list_cell', $order );
			}
			return;
		}

		$number   = (string) $order->get_meta( Meta::INVOICE_NUMBER );
		$mismatch = is_array( $order->get_meta( Meta::MISMATCH ) );
		$title    = $mismatch ? __( 'Download the PDF (the totals differ from the order)', 'dowilo-integration-for-fakturownia' ) : __( 'Download the PDF', 'dowilo-integration-for-fakturownia' );

		printf(
			'<a class="dwl-list-link%1$s" href="%2$s" title="%3$s">%4$s</a>',
			$mismatch ? ' dwl-list-link--warn' : '',
			esc_url( PdfDownload::url( $order->get_id() ) ),
			esc_attr( $title ),
			esc_html( '' !== $number ? $number : (string) InvoiceService::invoice_id( $order ) )
		);

		/**
		 * Fires after the invoice link in the order list cell, so add-ons can list more documents.
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'dowilo_fakturownia_order_list_cell', $order );
	}
}
