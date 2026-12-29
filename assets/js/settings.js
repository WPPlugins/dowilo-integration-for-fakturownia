/**
 * Settings screen: "Test connection" button and the language selector.
 */
( function () {
	'use strict';

	var config = window.dowiloFakturowniaSettings;
	if ( ! config ) {
		return;
	}

	var button = document.getElementById( 'dwl-test-connection' );
	var result = document.getElementById( 'dwl-test-result' );

	function value( id ) {
		var field = document.getElementById( id );
		return field ? field.value : '';
	}

	function show( message, ok ) {
		result.textContent = message;
		result.className = 'dwl-test-result ' + ( ok ? 'is-ok' : 'is-error' );
	}

	if ( button && result ) {
		button.addEventListener( 'click', function () {
			var body = new URLSearchParams();
			body.append( 'action', 'dowilo_fakturownia_test_connection' );
			body.append( 'nonce', config.nonce );
			body.append( 'api_token', value( 'dwl-api_token' ) );
			body.append( 'subdomain', value( 'dwl-subdomain' ) );

			button.disabled = true;
			result.className = 'dwl-test-result';
			result.textContent = config.i18n.testing;

			window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					var message = json && json.data && json.data.message ? json.data.message : config.i18n.failed;
					show( message, !! ( json && json.success ) );
				} )
				.catch( function () {
					show( config.i18n.failed, false );
				} )
				.then( function () {
					button.disabled = false;
				} );
		} );
	}

	// The fixed language only matters when the mode asks for it.
	var mode = document.getElementById( 'dwl-invoice_language_mode' );
	var fixed = document.getElementById( 'dwl-invoice_language_selected' );

	if ( mode && fixed ) {
		var row = fixed.closest( '.dwl-field' );
		var sync = function () {
			if ( row ) {
				row.style.display = 'select' === mode.value ? '' : 'none';
			}
		};
		mode.addEventListener( 'change', sync );
		sync();
	}
}() );
