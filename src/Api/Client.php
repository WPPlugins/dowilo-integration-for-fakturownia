<?php
/**
 * HTTP client for the Fakturownia API of the merchant's own account.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Api;

use Dowilo\Fakturownia\Settings\Options;
use Dowilo\Fakturownia\Settings\Sanitizer;
use Dowilo\Fakturownia\Support\Logger;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Talks to https://<subdomain>.fakturownia.pl/ and nothing else.
 */
class Client {

	/**
	 * API token of the Fakturownia account.
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Validated account subdomain ("" when invalid).
	 *
	 * @var string
	 */
	private $subdomain;

	/**
	 * Create a client.
	 *
	 * @param string $token     API token.
	 * @param string $subdomain Account subdomain, for example "mycompany".
	 */
	public function __construct( $token, $subdomain ) {
		$this->token     = trim( (string) $token );
		$this->subdomain = Sanitizer::subdomain( $subdomain );
	}

	/**
	 * Client built from the saved settings.
	 *
	 * @return self
	 */
	public static function from_settings() {
		return new self( Options::get( 'api_token' ), Options::get( 'subdomain' ) );
	}

	/**
	 * Whether a token and a valid subdomain are present.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return '' !== $this->token && '' !== $this->subdomain;
	}

	/**
	 * Address of the Fakturownia account, with a trailing slash.
	 *
	 * @return string Empty when the subdomain is not valid.
	 */
	public function account_url() {
		return '' === $this->subdomain ? '' : 'https://' . $this->subdomain . '.fakturownia.pl/';
	}

	/**
	 * Link that opens a document in Fakturownia.
	 *
	 * @param int $document_id Document ID.
	 * @return string
	 */
	public function document_url( $document_id ) {
		$base = $this->account_url();

		return '' === $base ? '' : $base . 'invoices/' . absint( $document_id );
	}

	/**
	 * Whether a failed request is worth repeating later.
	 *
	 * @param WP_Error $error Error returned by this client.
	 * @return bool
	 */
	public static function is_retryable( WP_Error $error ) {
		$data = $error->get_error_data();

		return is_array( $data ) && ! empty( $data['retryable'] );
	}

	/**
	 * Check that the token and subdomain are accepted.
	 *
	 * @return true|WP_Error
	 */
	public function ping() {
		$result = $this->request(
			'GET',
			'invoices.json',
			array(
				'page'     => 1,
				'per_page' => 1,
			)
		);

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Search client cards.
	 *
	 * @param array<string,mixed> $query Filters, for example name or tax_no.
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public function find_clients( array $query ) {
		$result = $this->request( 'GET', 'clients.json', array_merge( array( 'per_page' => 50 ), $query ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return is_array( $result ) ? array_values( array_filter( $result, 'is_array' ) ) : array();
	}

	/**
	 * Create a client card.
	 *
	 * @param array<string,mixed> $client Client fields.
	 * @return array<string,mixed>|WP_Error
	 */
	public function create_client( array $client ) {
		Logger::debug( 'Creating client: ' . wp_json_encode( $client, JSON_UNESCAPED_UNICODE ) );

		return $this->request( 'POST', 'clients.json', array(), array( 'client' => $client ) );
	}

	/**
	 * Update a client card.
	 *
	 * @param int                 $client_id Client ID.
	 * @param array<string,mixed> $client    Client fields.
	 * @return array<string,mixed>|WP_Error
	 */
	public function update_client( $client_id, array $client ) {
		$client_id = absint( $client_id );

		return $this->request( 'PUT', 'clients/' . $client_id . '.json', array(), array( 'client' => array_merge( array( 'id' => $client_id ), $client ) ) );
	}

	/**
	 * Create an invoice.
	 *
	 * @param array<string,mixed> $invoice Invoice fields.
	 * @return array<string,mixed>|WP_Error
	 */
	public function create_invoice( array $invoice ) {
		Logger::debug( 'Creating invoice: ' . wp_json_encode( $invoice, JSON_UNESCAPED_UNICODE ) );

		return $this->request( 'POST', 'invoices.json', array(), array( 'invoice' => $invoice ) );
	}

	/**
	 * Download a document as PDF.
	 *
	 * @param int $document_id Document ID.
	 * @return string|WP_Error PDF bytes.
	 */
	public function download_pdf( $document_id ) {
		$response = $this->send( 'GET', 'invoices/' . absint( $document_id ) . '.pdf', array(), null );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$type = (string) wp_remote_retrieve_header( $response, 'content-type' );

		if ( false !== stripos( $type, 'application/pdf' ) || 0 === strpos( $body, '%PDF' ) ) {
			return $body;
		}

		Logger::error( 'Fakturownia returned something other than a PDF (' . $type . ').' );

		return new WP_Error( 'dowilo_fakturownia_not_pdf', __( 'Fakturownia did not return a PDF file.', 'dowilo-integration-for-fakturownia' ) );
	}

	/**
	 * Call any endpoint of the account API (used by add-ons).
	 *
	 * @param string              $method HTTP method.
	 * @param string              $path   Path below the account address, for example "products.json".
	 * @param array<string,mixed> $query  Query string parameters.
	 * @param array<string,mixed> $body   JSON body (the token is added).
	 * @return mixed|WP_Error
	 */
	public function call( $method, $path, array $query = array(), $body = null ) {
		return $this->request( strtoupper( (string) $method ), ltrim( (string) $path, '/' ), $query, $body );
	}

	/**
	 * Send a request and decode the JSON answer.
	 *
	 * @param string              $method HTTP method.
	 * @param string              $path   Path below the account address.
	 * @param array<string,mixed> $query  Query string parameters.
	 * @param array<string,mixed> $body   JSON body (the token is added).
	 * @return mixed|WP_Error
	 */
	private function request( $method, $path, array $query = array(), $body = null ) {
		$response = $this->send( $method, $path, $query, $body );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			Logger::error( 'Fakturownia answer is not valid JSON: ' . json_last_error_msg() );

			return new WP_Error( 'dowilo_fakturownia_bad_response', __( 'Fakturownia sent an answer that could not be read.', 'dowilo-integration-for-fakturownia' ), array( 'retryable' => false ) );
		}

		return $decoded;
	}

	/**
	 * Perform the HTTP call and turn failures into WP_Error.
	 *
	 * @param string              $method HTTP method.
	 * @param string              $path   Path below the account address.
	 * @param array<string,mixed> $query  Query string parameters.
	 * @param array<string,mixed> $body   JSON body.
	 * @return array<string,mixed>|WP_Error WordPress HTTP response.
	 */
	private function send( $method, $path, array $query, $body ) {
		if ( ! $this->is_configured() ) {
			return new WP_Error( 'dowilo_fakturownia_not_configured', __( 'Please enter the API token and the subdomain of your Fakturownia account first.', 'dowilo-integration-for-fakturownia' ), array( 'retryable' => false ) );
		}

		$url  = $this->account_url() . $path;
		$args = array(
			'method'      => $method,
			'timeout'     => 30,
			'redirection' => 3,
			'sslverify'   => true,
		);

		if ( null === $body ) {
			$query['api_token'] = $this->token;
		} else {
			$body['api_token'] = $this->token;
			$args['headers']   = array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			);
			$args['body']      = wp_json_encode( $body );
		}

		if ( ! empty( $query ) ) {
			$url .= '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			Logger::error( $method . ' ' . $path . ' failed: ' . $response->get_error_message() );

			return new WP_Error(
				'dowilo_fakturownia_transport',
				/* translators: %s: technical reason, for example "cURL error 28" */
				sprintf( __( 'Could not reach Fakturownia (%s).', 'dowilo-integration-for-fakturownia' ), $response->get_error_message() ),
				array( 'retryable' => true )
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );

		if ( $status >= 200 && $status < 300 ) {
			return $response;
		}

		return $this->error_from_response( $method, $path, $status, (string) wp_remote_retrieve_body( $response ) );
	}

	/**
	 * Build a WP_Error out of a failed response.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   Request path.
	 * @param int    $status HTTP status.
	 * @param string $body   Raw response body.
	 * @return WP_Error
	 */
	private function error_from_response( $method, $path, $status, $body ) {
		Logger::error( $method . ' ' . $path . ' answered ' . $status . ': ' . substr( $body, 0, 500 ) );

		$decoded = json_decode( $body, true );
		$detail  = is_array( $decoded ) && isset( $decoded['message'] ) ? self::format_message( $decoded['message'] ) : '';
		$data    = array(
			'status'    => $status,
			'retryable' => ( 429 === $status || $status >= 500 ),
		);

		if ( 401 === $status || 403 === $status ) {
			return new WP_Error( 'dowilo_fakturownia_unauthorized', __( 'Fakturownia did not accept the API token or the subdomain.', 'dowilo-integration-for-fakturownia' ), $data );
		}

		if ( 429 === $status ) {
			return new WP_Error( 'dowilo_fakturownia_rate_limited', __( 'Fakturownia is receiving too many requests. The request will be repeated automatically.', 'dowilo-integration-for-fakturownia' ), $data );
		}

		if ( '' !== $detail ) {
			return new WP_Error( 'dowilo_fakturownia_rejected', $detail, $data );
		}

		return new WP_Error(
			'dowilo_fakturownia_status',
			/* translators: %d: HTTP status code */
			sprintf( __( 'Fakturownia answered with status %d.', 'dowilo-integration-for-fakturownia' ), $status ),
			$data
		);
	}

	/**
	 * Turn the "message" of an API error into one readable line.
	 *
	 * The API answers with a string, a list of field errors or a list of
	 * per-position errors.
	 *
	 * @param mixed $message Message from the response.
	 * @return string
	 */
	public static function format_message( $message ) {
		if ( is_string( $message ) ) {
			return $message;
		}

		if ( ! is_array( $message ) ) {
			return is_scalar( $message ) ? (string) $message : '';
		}

		$lines = array();

		foreach ( $message as $key => $value ) {
			if ( is_int( $key ) && is_array( $value ) ) {
				$fields = array();
				foreach ( $value as $field => $problems ) {
					$fields[] = $field . ': ' . ( is_array( $problems ) ? implode( ', ', array_map( 'strval', $problems ) ) : (string) $problems );
				}
				if ( $fields ) {
					/* translators: %d: position number on the invoice */
					$lines[] = sprintf( __( 'Position %d', 'dowilo-integration-for-fakturownia' ), $key + 1 ) . ': ' . implode( '; ', $fields );
				}
			} elseif ( is_array( $value ) ) {
				$nested = isset( $value[0] ) && is_scalar( $value[0] ) ? implode( ', ', array_map( 'strval', $value ) ) : self::format_message( $value );
				if ( '' !== $nested ) {
					$lines[] = $key . ': ' . $nested;
				}
			} else {
				$lines[] = $key . ': ' . (string) $value;
			}
		}

		return implode( '; ', $lines );
	}
}
