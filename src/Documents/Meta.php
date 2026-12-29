<?php
/**
 * Order meta keys used by the plugin.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Documents;

defined( 'ABSPATH' ) || exit;

/**
 * Names of the order meta the plugin stores. They are never shown to customers.
 */
class Meta {

	const INVOICE_ID     = '_dowilo_fakturownia_invoice_id';
	const INVOICE_NUMBER = '_dowilo_fakturownia_invoice_number';
	const MISMATCH       = '_dowilo_fakturownia_total_mismatch';
	const LAST_ERROR     = '_dowilo_fakturownia_last_error';
	const RETRY_COUNT    = '_dowilo_fakturownia_retry_count';
	const PARAMS         = '_dowilo_fakturownia_invoice_params';
	const LUMP_SUM       = '_dowilo_fakturownia_lump_sum';
}
