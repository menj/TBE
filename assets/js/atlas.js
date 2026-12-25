/**
 * The atlas (0.10.77): zoom, drag and the card of a place. The map is complete without it; the buttons are hidden
 * until this script runs. Nothing is sent anywhere.
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-tbe-atlas]' ).forEach( function ( frame ) {
		var svg = frame.querySelector( 'svg' );
		var tools = frame.querySelector( '.tbe-atlas__tools' );
		var card = frame.querySelector( '.tbe-atlas__card' );
		var places = JSON.parse( frame.querySelector( '.tbe-atlas__places' ).textContent );
		var w = Number( svg.getAttribute( 'data-w' ) );
		var h = Number( svg.getAttribute( 'data-h' ) );
		var zoom = 1;
		var x = 0;
		var y = 0;
		var drag = null;
		var moved = false;

		function draw() {
			x = Math.max( 0, Math.min( w - w / zoom, x ) );
			y = Math.max( 0, Math.min( h - h / zoom, y ) );
			svg.setAttribute( 'viewBox', [ x, y, w / zoom, h / zoom ].join( ' ' ) );
			frame.style.setProperty( '--z', zoom );
			[ 2, 4, 8 ].forEach( function ( step ) {
				frame.classList.toggle( 'is-' + step, zoom >= step );
			} );
			frame.classList.toggle( 'is-close', zoom > 1 );
			tools.querySelector( '[data-act="in"]' ).disabled = zoom >= 8;
			tools.querySelector( '[data-act="out"]' ).disabled = zoom <= 1;
			tools.querySelector( '[data-act="back"]' ).disabled = zoom <= 1;
		}

		function scale( to, cx, cy ) {
			var next = Math.max( 1, Math.min( 8, to ) );
			x = cx - ( cx - x ) * zoom / next;
			y = cy - ( cy - y ) * zoom / next;
			zoom = next;
			draw();
		}

		/** The point of the map under a place on the screen. */
		function at( event ) {
			var box = svg.getBoundingClientRect();
			return [ x + ( event.clientX - box.left ) / box.width * w / zoom, y + ( event.clientY - box.top ) / box.height * h / zoom ];
		}

		function show( dot ) {
			var p = places[ dot.getAttribute( 'data-id' ) ];
			var old = svg.querySelector( '.is-chosen' );
			var link;
			if ( old ) {
				old.classList.remove( 'is-chosen' );
			}
			dot.classList.add( 'is-chosen' );
			card.textContent = '';
			[ [ 'strong', p[ 0 ] ], [ 'span', p[ 1 ] ], [ 'span', p[ 2 ] + ', ' + p[ 3 ] ] ].forEach( function ( line ) {
				if ( line[ 1 ] ) {
					card.appendChild( document.createElement( line[ 0 ] ) ).textContent = line[ 1 ];
				}
			} );
			if ( p[ 4 ] ) {
				link = card.appendChild( document.createElement( 'a' ) );
				link.href = p[ 4 ];
				link.textContent = card.getAttribute( 'data-link' );
			}
			card.hidden = false;
		}

		/** The dot closest to a point, when one is near enough to have been meant. Of two that touch, the later one:
		 * the most named places are drawn last. */
		function nearest( point ) {
			var best = null;
			var reach = 3;
			svg.querySelectorAll( '.tbe-atlas__dot' ).forEach( function ( dot ) {
				var far = Math.floor( Math.hypot( Number( dot.getAttribute( 'cx' ) ) - point[ 0 ], Number( dot.getAttribute( 'cy' ) ) - point[ 1 ] ) * zoom / 7 );
				if ( far <= reach ) {
					best = dot;
					reach = far;
				}
			} );
			return best;
		}

		tools.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( 'button' );
			if ( ! button ) {
				return;
			}
			if ( 'back' === button.getAttribute( 'data-act' ) ) {
				zoom = 1;
				draw();
			} else {
				scale( 'in' === button.getAttribute( 'data-act' ) ? zoom * 2 : zoom / 2, x + w / zoom / 2, y + h / zoom / 2 );
			}
		} );

		svg.addEventListener( 'pointerdown', function ( event ) {
			moved = false;
			if ( zoom > 1 && event.isPrimary ) {
				drag = [ event.clientX, event.clientY, x, y ];
				svg.setPointerCapture( event.pointerId );
			}
		} );
		svg.addEventListener( 'pointermove', function ( event ) {
			var box;
			if ( ! drag || ! event.isPrimary ) {
				return;
			}
			moved = moved || Math.hypot( event.clientX - drag[ 0 ], event.clientY - drag[ 1 ] ) > 5;
			box = svg.getBoundingClientRect();
			x = drag[ 2 ] - ( event.clientX - drag[ 0 ] ) / box.width * w / zoom;
			y = drag[ 3 ] - ( event.clientY - drag[ 1 ] ) / box.height * h / zoom;
			draw();
		} );
		[ 'pointerup', 'pointercancel' ].forEach( function ( type ) {
			svg.addEventListener( type, function () {
				drag = null;
			} );
		} );
		svg.addEventListener( 'click', function ( event ) {
			var dot = moved ? null : nearest( at( event ) );
			if ( dot ) {
				show( dot );
			}
		} );
		svg.addEventListener( 'dblclick', function ( event ) {
			var point = at( event );
			event.preventDefault();
			scale( zoom * 2, point[ 0 ], point[ 1 ] );
		} );

		tools.hidden = false;
		frame.classList.add( 'is-live' );
		draw();
	} );
}() );
