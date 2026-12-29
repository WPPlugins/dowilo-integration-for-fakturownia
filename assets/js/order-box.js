/**
 * Order screen: creates the invoice through AJAX.
 */
( function () {
	'use strict';

	var config = window.dowiloFakturowniaOrder;
	var button = document.getElementById( 'dwl-create-invoice' );
	var message = document.getElementById( 'dwl-create-message' );

	if ( ! config || ! button || ! message ) {
		return;
	}

	button.addEventListener( 'click', function () {
		var body = new URLSearchParams();
		body.append( 'action', 'dowilo_fakturownia_create_invoice' );
		body.append( 'nonce', config.nonce );
		body.append( 'order_id', button.getAttribute( 'data-order-id' ) );

		document.querySelectorAll( '[data-dwl-param]' ).forEach( function ( field ) {
			body.append( field.getAttribute( 'data-dwl-param' ), field.value );
		} );

		button.disabled = true;
		message.className = 'dwl-box__message';
		message.textContent = config.i18n.working;

		window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success ) {
					window.location.reload();
					return;
				}

				message.className = 'dwl-box__message is-error';
				message.textContent = json && json.data && json.data.message ? json.data.message : config.i18n.failed;
				button.disabled = false;
			} )
			.catch( function () {
				message.className = 'dwl-box__message is-error';
				message.textContent = config.i18n.failed;
				button.disabled = false;
			} );
	} );
}() );
