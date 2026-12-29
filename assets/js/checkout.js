/**
 * Classic checkout: shows the tax ID field only when the invoice checkbox is ticked.
 */
( function () {
	'use strict';

	function sync() {
		var checkbox = document.getElementById( 'billing_want_invoice' );
		var row = document.getElementById( 'billing_nip_field' );

		if ( ! checkbox || ! row ) {
			return;
		}

		row.style.display = checkbox.checked ? '' : 'none';
	}

	document.addEventListener( 'change', function ( event ) {
		if ( event.target && 'billing_want_invoice' === event.target.id ) {
			sync();
		}
	} );

	// WooCommerce redraws the form after each address change.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'updated_checkout', sync );
	}

	document.addEventListener( 'DOMContentLoaded', sync );
	sync();
}() );
