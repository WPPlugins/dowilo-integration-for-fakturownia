<?php
/**
 * Repeats invoice creation after a temporary failure.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

use Dowilo\Fakturownia\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Up to three further attempts (5, 10 and 20 minutes later) through Action Scheduler.
 */
class Retry {

	const HOOK         = 'dowilo_fakturownia_retry_invoice';
	const GROUP        = 'dowilo-fakturownia';
	const MAX_ATTEMPTS = 3;

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Plan the next attempt for an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool Whether an attempt was planned.
	 */
	public static function schedule( $order ) {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return false;
		}

		$attempts = (int) $order->get_meta( Meta::RETRY_COUNT );
		if ( $attempts >= self::MAX_ATTEMPTS ) {
			return false;
		}

		$args = array( $order->get_id() );
		if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::HOOK, $args, self::GROUP ) ) {
			return true;
		}

		$delay = min( 300 * ( 2 ** $attempts ), 3600 );
		as_schedule_single_action( time() + $delay, self::HOOK, $args, self::GROUP );

		$order->update_meta_data( Meta::RETRY_COUNT, $attempts + 1 );
		$order->save_meta_data();

		return true;
	}

	/**
	 * Scheduled attempt.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function run( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );

		if ( ! $order || InvoiceService::invoice_id( $order ) > 0 ) {
			return;
		}

		Plugin::invoices()->create( $order, 'retry' );
	}
}
