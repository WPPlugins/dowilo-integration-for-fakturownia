<?php
/**
 * Short-lived lock that stops two invoices being created for one order at once.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

defined( 'ABSPATH' ) || exit;

/**
 * Uses the unique key of the options table, so taking the lock is atomic.
 */
class Lock {

	const PREFIX = 'dowilo_fakturownia_lock_';

	/**
	 * Try to take the lock.
	 *
	 * @param int $order_id Order ID.
	 * @param int $ttl      Seconds after which a forgotten lock is ignored.
	 * @return bool True when the caller now owns the lock.
	 */
	public static function acquire( $order_id, $ttl = 120 ) {
		global $wpdb;

		$name = self::PREFIX . absint( $order_id );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
				$name,
				time() - $ttl
			)
		);

		$suppress = $wpdb->suppress_errors( true );
		$inserted = $wpdb->insert(
			$wpdb->options,
			array(
				'option_name'  => $name,
				'option_value' => (string) time(),
				'autoload'     => 'no',
			),
			array( '%s', '%s', '%s' )
		);
		$wpdb->suppress_errors( $suppress );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return 1 === (int) $inserted;
	}

	/**
	 * Give the lock back.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function release( $order_id ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::PREFIX . absint( $order_id ) ), array( '%s' ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}
}
