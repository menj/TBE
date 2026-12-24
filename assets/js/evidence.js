/**
 * The evidence database (0.10.65): the button that copies a proposition's summary. The summary is plain text on the
 * page, so without script nothing is missing but the button.
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-tbe-copy]' ).forEach( function ( button ) {
		var source = document.getElementById( button.getAttribute( 'data-tbe-copy' ) );
		var row = button.parentElement;
		var status = row.querySelector( '[role="status"]' );
		if ( ! source || ! navigator.clipboard ) {
			return;
		}
		row.hidden = false;
		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( source.innerText ).then(
				function () {
					status.textContent = button.getAttribute( 'data-done' );
				},
				function () {
					status.textContent = button.getAttribute( 'data-failed' );
				}
			);
		} );
	} );
}() );
