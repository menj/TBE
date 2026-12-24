/**
 * The verse pages and the comparison (0.10.67): the copy buttons, and the picture of a verse. Both are hidden until
 * this script runs, so without it the page is complete. The picture is drawn here, in the scheme's colours, and
 * nothing is sent anywhere.
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-tbe-copy]' ).forEach( function ( button ) {
		var source = document.getElementById( button.getAttribute( 'data-tbe-copy' ) );
		var status = button.parentElement.querySelector( '[role="status"]' );
		if ( ! source || ! navigator.clipboard ) {
			return;
		}
		button.parentElement.hidden = false;
		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( source.textContent ).then(
				function () {
					status.textContent = button.getAttribute( 'data-done' );
				},
				function () {
					status.textContent = button.getAttribute( 'data-failed' );
				}
			);
		} );
	} );

	var card = document.querySelector( '[data-tbe-card]' );
	if ( ! card ) {
		return;
	}
	var canvas = card.querySelector( 'canvas' );
	var draw = canvas.getContext( '2d' );
	var text = card.querySelector( '[data-tbe-card-t]' );
	var look = card.querySelector( '[data-tbe-card-c]' );
	var SIZE = 1080;
	var EDGE = 110;
	if ( ! draw ) {
		return;
	}
	card.hidden = false;

	/** Break the words into lines no wider than the card. */
	function lines( words ) {
		var out = [];
		var line = '';
		words.split( ' ' ).forEach( function ( word ) {
			var longer = line ? line + ' ' + word : word;
			if ( line && draw.measureText( longer ).width > SIZE - 2 * EDGE ) {
				out.push( line );
				line = word;
			} else {
				line = longer;
			}
		} );
		return out.concat( line );
	}

	function paint() {
		var style = getComputedStyle( document.documentElement );
		var token = function ( name ) {
			return style.getPropertyValue( '--tbe-' + name ).trim();
		};
		var serif = getComputedStyle( document.querySelector( '.tbe-scripture' ) ).fontFamily;
		var paper = look.value === 'paper';
		var option = text.options[ text.selectedIndex ];
		var size = 76;
		var set;

		draw.fillStyle = token( look.value );
		draw.fillRect( 0, 0, SIZE, SIZE );
		draw.strokeStyle = token( 'gold' );
		draw.lineWidth = 3;
		draw.strokeRect( 45, 45, SIZE - 90, SIZE - 90 );

		// The largest size at which the passage fits above its reference.
		do {
			size -= 2;
			draw.font = size + 'px ' + serif;
			set = lines( option.getAttribute( 'data-text' ) );
		} while ( size > 24 && set.length * size * 1.4 > 640 );

		draw.textAlign = 'center';
		draw.textBaseline = 'middle';
		draw.fillStyle = token( paper ? 'ink' : 'paper' );
		var top = 460 - ( ( set.length - 1 ) * size * 1.4 ) / 2;
		set.forEach( function ( line, i ) {
			draw.fillText( line, SIZE / 2, top + i * size * 1.4 );
		} );
		draw.font = '600 42px ' + serif;
		draw.fillText( card.getAttribute( 'data-ref' ), SIZE / 2, 860 );
		draw.font = '28px ' + serif;
		draw.fillStyle = token( paper ? 'muted' : 'paper' );
		draw.fillText( option.getAttribute( 'data-name' ), SIZE / 2, 912 );
		draw.fillText( card.getAttribute( 'data-site' ), SIZE / 2, 972 );
		canvas.setAttribute( 'aria-label', option.getAttribute( 'data-text' ) + ' ' + card.getAttribute( 'data-ref' ) + ', ' + option.getAttribute( 'data-name' ) );
	}

	text.addEventListener( 'change', paint );
	look.addEventListener( 'change', paint );
	card.querySelector( '[data-tbe-card-save]' ).addEventListener( 'click', function () {
		canvas.toBlob( function ( blob ) {
			var link = document.createElement( 'a' );
			link.href = URL.createObjectURL( blob );
			link.download = card.getAttribute( 'data-file' ) + '-' + text.value + '.png';
			document.body.append( link );
			link.click();
			link.remove();
			setTimeout( function () {
				URL.revokeObjectURL( link.href );
			}, 30000 );
		}, 'image/png' );
	} );
	paint();
	if ( document.fonts ) {
		document.fonts.ready.then( paint );
	}
}() );
