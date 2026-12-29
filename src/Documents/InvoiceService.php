<?php
/**
 * Creates the Fakturownia invoice for an order and records the outcome.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Api\Client;
use Dowilo\Fakturownia\Clients\Resolver;
use Dowilo\Fakturownia\Settings\Options;
use Dowilo\Fakturownia\Support\Logger;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The one place that talks the whole create-invoice flow through.
 */
class InvoiceService {

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $api;

	/**
	 * Create the service.
	 *
	 * @param Client|null $api API client (defaults to one built from the settings).
	 */
	public function __construct( ?Client $api = null ) {
		$this->api = $api ? $api : Client::from_settings();
	}

	/**
	 * API client in use.
	 *
	 * @return Client
	 */
	public function api() {
		return $this->api;
	}

	/**
	 * Fakturownia invoice ID stored on an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return int 0 when there is no invoice.
	 */
	public static function invoice_id( $order ) {
		return absint( $order->get_meta( Meta::INVOICE_ID ) );
	}

	/**
	 * Issue the invoice for an order.
	 *
	 * @param \WC_Order $order  Order.
	 * @param string    $source "manual" for a click in the admin, "retry" for a scheduled repeat.
	 * @return int|WP_Error Fakturownia invoice ID.
	 */
	public function create( $order, $source = 'manual' ) {
		if ( ! $this->api->is_configured() ) {
			return new WP_Error( 'dowilo_fakturownia_not_configured', __( 'Please enter the API token and the subdomain of your Fakturownia account first.', 'dowilo-integration-for-fakturownia' ) );
		}

		$order_id = $order->get_id();

		if ( ! Lock::acquire( $order_id ) ) {
			return new WP_Error( 'dowilo_fakturownia_in_progress', __( 'An invoice for this order is being created right now.', 'dowilo-integration-for-fakturownia' ) );
		}

		try {
			// Look at the stored order again: another request may have finished while this one waited.
			$fresh = wc_get_order( $order_id );
			$order = $fresh ? $fresh : $order;

			if ( self::invoice_id( $order ) > 0 ) {
				return new WP_Error( 'dowilo_fakturownia_exists', __( 'This order already has an invoice.', 'dowilo-integration-for-fakturownia' ) );
			}

			return $this->issue( $order, $source );
		} finally {
			Lock::release( $order_id );
		}
	}

	/**
	 * Resolve the client, build and send the invoice.
	 *
	 * @param \WC_Order $order  Order.
	 * @param string    $source Origin of the request.
	 * @return int|WP_Error
	 */
	private function issue( $order, $source ) {
		$resolver  = new Resolver( $this->api, (string) Options::get( 'subdomain' ) );
		$client_id = $resolver->resolve( $order );

		if ( is_wp_error( $client_id ) ) {
			$this->record_failure( $order, $client_id );
			return $client_id;
		}

		$builder = new InvoiceBuilder();
		$data    = $builder->build( $order, $client_id, Params::for_order( $order ) );

		/**
		 * Filters the invoice sent to Fakturownia.
		 *
		 * @param array<string,mixed> $data  Invoice fields.
		 * @param \WC_Order           $order Order.
		 */
		$data = apply_filters( 'dowilo_fakturownia_invoice_data', $data, $order );

		$response = $this->api->create_invoice( $data );

		if ( is_wp_error( $response ) ) {
			$this->record_failure( $order, $response );
			return $response;
		}

		if ( ! is_array( $response ) || empty( $response['id'] ) ) {
			$error = new WP_Error( 'dowilo_fakturownia_unknown_response', __( 'Fakturownia did not return an invoice ID.', 'dowilo-integration-for-fakturownia' ) );
			$this->record_failure( $order, $error );
			return $error;
		}

		$this->record_success( $order, $response, $source );

		return absint( $response['id'] );
	}

	/**
	 * Remember a failure, tell the shop manager and plan a repeat when it makes sense.
	 *
	 * @param \WC_Order $order Order.
	 * @param WP_Error  $error Failure.
	 * @return void
	 */
	private function record_failure( $order, WP_Error $error ) {
		$message = $error->get_error_message();

		$order->update_meta_data( Meta::LAST_ERROR, $message );
		$order->save_meta_data();

		/* translators: %s: error message returned by Fakturownia */
		$order->add_order_note( sprintf( __( 'Fakturownia invoice could not be created: %s', 'dowilo-integration-for-fakturownia' ), $message ) );

		if ( Client::is_retryable( $error ) ) {
			Retry::schedule( $order );
		}
	}

	/**
	 * Store the invoice reference and compare the totals.
	 *
	 * @param \WC_Order           $order    Order.
	 * @param array<string,mixed> $response Invoice returned by Fakturownia.
	 * @param string              $source   Origin of the request.
	 * @return void
	 */
	private function record_success( $order, array $response, $source ) {
		$invoice_id = absint( $response['id'] );
		$number     = '';

		foreach ( array( 'number', 'full_number' ) as $key ) {
			if ( ! empty( $response[ $key ] ) && is_scalar( $response[ $key ] ) ) {
				$number = sanitize_text_field( (string) $response[ $key ] );
				break;
			}
		}

		$order->update_meta_data( Meta::INVOICE_ID, $invoice_id );
		$order->update_meta_data( Meta::INVOICE_NUMBER, $number );
		$order->delete_meta_data( Meta::LAST_ERROR );
		$order->delete_meta_data( Meta::RETRY_COUNT );
		$order->delete_meta_data( Meta::MISMATCH );

		$label       = '' !== $number ? $number : (string) $invoice_id;
		$order_total = (float) $order->get_total();
		$invoice_sum = $this->invoice_total( $response );

		// A difference of even one grosz is worth a look: the invoice may not match the order.
		if ( null !== $invoice_sum && abs( $invoice_sum - $order_total ) >= 0.001 ) {
			$order->update_meta_data(
				Meta::MISMATCH,
				array(
					'order'      => $order_total,
					'invoice'    => $invoice_sum,
					'difference' => abs( $invoice_sum - $order_total ),
				)
			);
			$order->add_order_note(
				sprintf(
					/* translators: 1: invoice number, 2: order total, 3: invoice total */
					__( 'Fakturownia invoice created: %1$s. The totals differ: order %2$s, invoice %3$s.', 'dowilo-integration-for-fakturownia' ),
					$label,
					number_format_i18n( $order_total, 2 ),
					number_format_i18n( $invoice_sum, 2 )
				)
			);
		} else {
			/* translators: %s: invoice number */
			$order->add_order_note( sprintf( __( 'Fakturownia invoice created: %s', 'dowilo-integration-for-fakturownia' ), $label ) );
		}

		$order->save();

		Logger::debug( 'Invoice ' . $invoice_id . ' created for order ' . $order->get_id() . ' (' . $source . ').' );

		/**
		 * Fires after an invoice was created in Fakturownia.
		 *
		 * @param \WC_Order           $order      Order.
		 * @param int                 $invoice_id Fakturownia invoice ID.
		 * @param array<string,mixed> $response   Invoice returned by Fakturownia.
		 */
		do_action( 'dowilo_fakturownia_invoice_created', $order, $invoice_id, $response );
	}

	/**
	 * Gross total reported by Fakturownia.
	 *
	 * @param array<string,mixed> $response Invoice returned by Fakturownia.
	 * @return float|null Null when the answer carries no total.
	 */
	private function invoice_total( array $response ) {
		foreach ( array( 'price_gross', 'total', 'price' ) as $key ) {
			if ( isset( $response[ $key ] ) && is_numeric( $response[ $key ] ) ) {
				return (float) $response[ $key ];
			}
		}

		return null;
	}
}
