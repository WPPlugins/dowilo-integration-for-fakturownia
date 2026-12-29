<?php
/**
 * Removes the data of the plugin when it is deleted from the Plugins screen.
 *
 * @package Dowilo\Fakturownia
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$dowilo_fakturownia_settings = get_option( 'dowilo_fakturownia_settings', array() );
$dowilo_fakturownia_remove   = is_array( $dowilo_fakturownia_settings )
	&& isset( $dowilo_fakturownia_settings['remove_order_references'] )
	&& 'yes' === $dowilo_fakturownia_settings['remove_order_references'];

// Settings, locks and anything else stored in the options table. Options of the Pro add-on
// (its licence and settings) belong to that plugin and are left for it to remove.
delete_option( 'dowilo_fakturownia_settings' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s", $wpdb->esc_like( 'dowilo_fakturownia_' ) . '%', $wpdb->esc_like( 'dowilo_fakturownia_pro_' ) . '%' ) );

// Remembered Fakturownia customer cards.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_dowilo_fakturownia_' ) . '%' ) );

// Planned retries.
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'dowilo_fakturownia_retry_invoice', null, 'dowilo-fakturownia' );
}

// Invoice references on orders are removed only when the owner asked for it.
if ( $dowilo_fakturownia_remove ) {
	$dowilo_fakturownia_like = $wpdb->esc_like( '_dowilo_fakturownia_' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $dowilo_fakturownia_like ) );

	$dowilo_fakturownia_hpos = $wpdb->prefix . 'wc_orders_meta';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $dowilo_fakturownia_hpos ) ) === $dowilo_fakturownia_hpos ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key LIKE %s', $dowilo_fakturownia_hpos, $dowilo_fakturownia_like ) );
	}
}
