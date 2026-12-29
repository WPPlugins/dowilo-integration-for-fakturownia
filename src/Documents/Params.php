<?php
/**
 * Document parameters that can be edited per order (dates, paid amount, note).
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Settings\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Defaults come from the settings and the order; values saved on the order win.
 */
class Params {

	/**
	 * Parameters for an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return array{paid_amount:string,issue_date:string,sale_date:string,payment_deadline:string,note:string}
	 */
	public static function for_order( $order ) {
		$saved = $order->get_meta( Meta::PARAMS );
		$saved = is_array( $saved ) ? $saved : array();

		$issue_date = isset( $saved['issue_date'] ) ? $saved['issue_date'] : current_time( 'Y-m-d' );
		$days       = max( 0, (int) Options::get( 'payment_deadline_days', '7' ) );
		$created    = $order->get_date_created();

		$defaults = array(
			'paid_amount'      => $order->is_paid() ? wc_format_decimal( $order->get_total(), 2 ) : '0.00',
			'issue_date'       => $issue_date,
			'sale_date'        => $created ? $created->date( 'Y-m-d' ) : current_time( 'Y-m-d' ),
			'payment_deadline' => gmdate( 'Y-m-d', strtotime( $issue_date . ' +' . $days . ' days' ) ),
			'note'             => trim( (string) Options::get( 'invoice_notes' ) ),
		);

		return array_merge( $defaults, $saved );
	}

	/**
	 * Keep only valid values out of a submitted form.
	 *
	 * @param array<string,mixed> $raw Unslashed input.
	 * @return array<string,string>
	 */
	public static function sanitize( array $raw ) {
		$clean = array();

		foreach ( array( 'issue_date', 'sale_date', 'payment_deadline' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && self::is_date( (string) $raw[ $key ] ) ) {
				$clean[ $key ] = (string) $raw[ $key ];
			}
		}

		if ( isset( $raw['paid_amount'] ) && is_scalar( $raw['paid_amount'] ) && '' !== trim( (string) $raw['paid_amount'] ) ) {
			$amount = (float) wc_format_decimal( (string) $raw['paid_amount'] );
			if ( $amount >= 0 ) {
				$clean['paid_amount'] = wc_format_decimal( $amount, 2 );
			}
		}

		if ( isset( $raw['note'] ) && is_scalar( $raw['note'] ) ) {
			$clean['note'] = sanitize_textarea_field( (string) $raw['note'] );
		}

		return $clean;
	}

	/**
	 * Store submitted parameters on the order.
	 *
	 * @param \WC_Order           $order Order.
	 * @param array<string,mixed> $raw   Unslashed input.
	 * @return void
	 */
	public static function save( $order, array $raw ) {
		$order->update_meta_data( Meta::PARAMS, self::sanitize( $raw ) );
		$order->save_meta_data();
	}

	/**
	 * Whether a string is a real calendar date in Y-m-d form.
	 *
	 * @param string $value Date.
	 * @return bool
	 */
	private static function is_date( $value ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) ) {
			return false;
		}

		return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] );
	}
}
