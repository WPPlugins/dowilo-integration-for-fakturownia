/**
 * Order screen: fills the tax ID field from the selected customer.
 *
 * WooCommerce fills the standard address fields itself. The tax ID is an
 * extra field, so it is requested separately.
 */
( function () {
	'use strict';

	var config = window.dowiloFakturowniaTaxId;
	if ( ! config ) {
		return;
	}

	function input() {
		return document.getElementById( '_billing_nip' );
	}

	function fetchTaxId( userId ) {
		var field = input();
		if ( ! field || ! userId ) {
			return;
		}

		var body = new URLSearchParams();
		body.append( 'action', 'dowilo_fakturownia_customer_tax_id' );
		body.append( 'nonce', config.nonce );
		body.append( 'user_id', userId );

		window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success && json.data.tax_id && input() ) {
					input().value = json.data.tax_id;
				}
			} );
	}

	function selectedCustomer() {
		var select = document.getElementById( 'customer_user' );
		return select ? parseInt( select.value, 10 ) || 0 : 0;
	}

	document.addEventListener( 'change', function ( event ) {
		if ( event.target && 'customer_user' === event.target.id ) {
			// Give WooCommerce time to finish its own request first.
			window.setTimeout( function () {
				var field = input();
				if ( field && '' === field.value.trim() ) {
					fetchTaxId( selectedCustomer() );
				}
			}, 500 );
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var link = event.target && event.target.closest ? event.target.closest( 'a.load_customer_billing' ) : null;
		if ( link ) {
			window.setTimeout( function () {
				fetchTaxId( selectedCustomer() );
			}, 700 );
		}
	} );
}() );
