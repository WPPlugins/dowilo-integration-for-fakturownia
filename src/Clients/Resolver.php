<?php
/**
 * Finds or creates the Fakturownia client card for an order.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Clients;

use Dowilo\Fakturownia\Api\Client;
use Dowilo\Fakturownia\Support\Logger;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps every document of one customer on one client card.
 */
class Resolver {

	const META_CLIENT_ID   = '_dowilo_fakturownia_client_id';
	const META_FINGERPRINT = '_dowilo_fakturownia_client_fingerprint';

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private $api;

	/**
	 * Account subdomain, part of the fingerprint.
	 *
	 * @var string
	 */
	private $subdomain;

	/**
	 * Create a resolver.
	 *
	 * @param Client $api       API client.
	 * @param string $subdomain Account subdomain.
	 */
	public function __construct( Client $api, $subdomain ) {
		$this->api       = $api;
		$this->subdomain = (string) $subdomain;
	}

	/**
	 * Client card ID for the order.
	 *
	 * Order of preference: the card remembered for this customer, a card with
	 * the same tax number, a card with the same name and contact data, a new card.
	 *
	 * @param \WC_Order $order Order.
	 * @return int|WP_Error
	 */
	public function resolve( $order ) {
		$data = ClientData::from_order( $order );

		if ( '' === trim( (string) $data->fields['name'] ) ) {
			return new WP_Error( 'dowilo_fakturownia_no_buyer', __( 'The order has neither a billing name nor a company name.', 'dowilo-integration-for-fakturownia' ), array( 'retryable' => false ) );
		}

		$fingerprint = $data->fingerprint( $this->subdomain );
		$remembered  = $this->remembered_id( $order, $fingerprint );

		if ( $remembered > 0 ) {
			$updated = $this->api->update_client( $remembered, $data->fields );

			if ( ! is_wp_error( $updated ) ) {
				$this->remember( $order, $remembered, $fingerprint );
				return $remembered;
			}

			// The card is gone (or belongs to another account): look the client up again.
			Logger::warning( 'Remembered client ' . $remembered . ' can no longer be used: ' . $updated->get_error_message() );
			$this->forget( $order );
		}

		$query = ! empty( $data->fields['tax_no'] ) ? array( 'tax_no' => $data->fields['tax_no'] ) : array( 'name' => $data->fields['name'] );
		$found = $this->api->find_clients( $query );

		// A failed search must not end in a duplicate card, so the error is passed on.
		if ( is_wp_error( $found ) ) {
			return $found;
		}

		$card = Matcher::pick( $found, $data->fields );

		if ( null !== $card ) {
			$card_id = absint( $card['id'] );
			Logger::debug( 'Using existing client ' . $card_id );

			$updated = $this->api->update_client( $card_id, $data->fields );
			if ( is_wp_error( $updated ) ) {
				Logger::warning( 'Client ' . $card_id . ' could not be refreshed: ' . $updated->get_error_message() );
			}

			$this->remember( $order, $card_id, $fingerprint );
			return $card_id;
		}

		$created = $this->api->create_client( $data->fields );

		if ( is_wp_error( $created ) ) {
			return $created;
		}

		if ( empty( $created['id'] ) ) {
			return new WP_Error( 'dowilo_fakturownia_client_without_id', __( 'Fakturownia created the client but did not return its ID.', 'dowilo-integration-for-fakturownia' ), array( 'retryable' => false ) );
		}

		$card_id = absint( $created['id'] );
		$this->remember( $order, $card_id, $fingerprint );

		return $card_id;
	}

	/**
	 * Client ID remembered for the customer or the order.
	 *
	 * @param \WC_Order $order       Order.
	 * @param string    $fingerprint Fingerprint of the current buyer data.
	 * @return int 0 when nothing can be reused.
	 */
	private function remembered_id( $order, $fingerprint ) {
		$user_id = (int) $order->get_user_id();

		if ( $user_id > 0 ) {
			$id = (int) get_user_meta( $user_id, self::META_CLIENT_ID, true );
			if ( $id > 0 && get_user_meta( $user_id, self::META_FINGERPRINT, true ) === $fingerprint ) {
				return $id;
			}
		}

		$id = (int) $order->get_meta( self::META_CLIENT_ID );
		if ( $id > 0 && (string) $order->get_meta( self::META_FINGERPRINT ) === $fingerprint ) {
			return $id;
		}

		return 0;
	}

	/**
	 * Remember the card for the order and, when there is one, the customer account.
	 *
	 * @param \WC_Order $order       Order.
	 * @param int       $client_id   Client card ID.
	 * @param string    $fingerprint Fingerprint of the buyer data.
	 * @return void
	 */
	private function remember( $order, $client_id, $fingerprint ) {
		if ( $client_id <= 0 ) {
			return;
		}

		if ( (int) $order->get_meta( self::META_CLIENT_ID ) !== $client_id || (string) $order->get_meta( self::META_FINGERPRINT ) !== $fingerprint ) {
			$order->update_meta_data( self::META_CLIENT_ID, $client_id );
			$order->update_meta_data( self::META_FINGERPRINT, $fingerprint );
			$order->save_meta_data();
		}

		$user_id = (int) $order->get_user_id();
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::META_CLIENT_ID, $client_id );
			update_user_meta( $user_id, self::META_FINGERPRINT, $fingerprint );
		}
	}

	/**
	 * Drop the remembered card.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	private function forget( $order ) {
		$order->delete_meta_data( self::META_CLIENT_ID );
		$order->delete_meta_data( self::META_FINGERPRINT );
		$order->save_meta_data();

		$user_id = (int) $order->get_user_id();
		if ( $user_id > 0 ) {
			delete_user_meta( $user_id, self::META_CLIENT_ID );
			delete_user_meta( $user_id, self::META_FINGERPRINT );
		}
	}
}
