/**
 * The Reorder screen (inc/post-order-admin.php): drag cards into order, move them with their arrows, type a
 * position, or tick several and move them together. Every move renumbers the position boxes, which the form
 * posts with the cards in their new order; without this script the boxes alone set the order.
 */
( function () {
	'use strict';

	var form = document.querySelector( '[data-tbe-order]' );
	var list = form && form.querySelector( '[data-tbe-order-list]' );
	var text = window.tbePostOrder || {};
	if ( ! list ) {
		return;
	}
	var live = form.querySelector( '[data-tbe-order-live]' );
	var tools = form.querySelector( '[data-tbe-order-tools]' );
	var count = form.querySelector( '[data-tbe-order-count]' );
	var dirty = false;
	var dragged = [];

	function cards() {
		return Array.prototype.slice.call( list.children );
	}

	function picked() {
		return cards().filter( function ( card ) {
			return card.querySelector( '[data-tbe-order-pick]' ).checked;
		} );
	}

	function title( card ) {
		var link = card.querySelector( '[data-tbe-order-title]' );
		return link ? link.textContent.trim() : '';
	}

	function format( str, a, b ) {
		return String( str || '' ).replace( '%1$s', a ).replace( '%1$d', a ).replace( '%2$d', b );
	}

	function say( message ) {
		if ( live ) {
			live.textContent = '';
			window.setTimeout( function () {
				live.textContent = message;
			}, 50 );
		}
	}

	function renumber() {
		cards().forEach( function ( card, i ) {
			card.querySelector( '[data-tbe-order-pos]' ).value = i + 1;
		} );
	}

	function showTools() {
		var n = picked().length;
		tools.hidden = n === 0;
		count.textContent = n ? String( text.picked || '%1$d' ).replace( '%1$d', n ) : '';
		cards().forEach( function ( card ) {
			card.classList.toggle( 'is-picked', card.querySelector( '[data-tbe-order-pick]' ).checked );
		} );
	}

	/** Put a group of cards at a position (1 is first), keeping their own order, and say so. */
	function place( group, position ) {
		if ( ! group.length ) {
			return;
		}
		var rest = cards().filter( function ( card ) {
			return group.indexOf( card ) === -1;
		} );
		var at = Math.max( 0, Math.min( rest.length, position - 1 ) );
		var before = rest[ at ] || null;
		group.forEach( function ( card ) {
			list.insertBefore( card, before );
		} );
		renumber();
		dirty = true;
		var first = cards().indexOf( group[ 0 ] ) + 1;
		say( group.length === 1 ? format( text.moved, title( group[ 0 ] ), first ) : format( text.movedN, group.length, first ) );
	}

	// Arrows and position boxes.
	list.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-tbe-order-step]' );
		if ( ! button ) {
			return;
		}
		var card = button.closest( '.tbe-order__card' );
		var step = parseInt( button.getAttribute( 'data-tbe-order-step' ), 10 );
		var position = cards().indexOf( card ) + 1 + step;
		if ( position >= 1 && position <= cards().length ) {
			place( [ card ], position );
			button.focus();
		}
	} );

	list.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( '[data-tbe-order-pos]' ) ) {
			var position = parseInt( e.target.value, 10 );
			var card = e.target.closest( '.tbe-order__card' );
			if ( position >= 1 ) {
				place( [ card ], position );
				card.querySelector( '[data-tbe-order-pos]' ).focus();
			} else {
				renumber();
			}
		} else if ( e.target.matches( '[data-tbe-order-pick]' ) ) {
			showTools();
		}
	} );

	// The tools for the ticked cards.
	tools.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-tbe-order-move]' );
		if ( ! button ) {
			return;
		}
		var group = picked();
		if ( ! group.length ) {
			say( text.none );
			return;
		}
		var where = button.getAttribute( 'data-tbe-order-move' );
		if ( where === 'top' ) {
			place( group, 1 );
		} else if ( where === 'bottom' ) {
			place( group, cards().length );
		} else {
			var to = parseInt( tools.querySelector( '[data-tbe-order-to]' ).value, 10 );
			if ( to >= 1 ) {
				place( group, to );
			}
		}
	} );

	// Typing a position in the tools moves the ticked cards on Enter, without sending the form.
	tools.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && e.target.matches( '[data-tbe-order-to]' ) ) {
			e.preventDefault();
			tools.querySelector( '[data-tbe-order-move="to"]' ).click();
		}
	} );
	list.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && e.target.matches( '[data-tbe-order-pos]' ) ) {
			e.preventDefault();
			e.target.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );

	// Dragging. A ticked card carries the other ticked cards with it.
	list.addEventListener( 'dragstart', function ( e ) {
		var card = e.target.closest && e.target.closest( '.tbe-order__card' );
		if ( ! card ) {
			return;
		}
		var group = picked();
		dragged = group.indexOf( card ) !== -1 ? group : [ card ];
		dragged.forEach( function ( c ) {
			c.classList.add( 'is-dragging' );
		} );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', card.getAttribute( 'data-id' ) );
	} );

	list.addEventListener( 'dragover', function ( e ) {
		if ( ! dragged.length ) {
			return;
		}
		e.preventDefault();
		var over = e.target.closest && e.target.closest( '.tbe-order__card' );
		if ( ! over || dragged.indexOf( over ) !== -1 ) {
			return;
		}
		var box = over.getBoundingClientRect();
		var after = e.clientX > box.left + box.width / 2;
		var ref = after ? over.nextSibling : over;
		dragged.forEach( function ( c ) {
			list.insertBefore( c, ref );
		} );
	} );

	list.addEventListener( 'drop', function ( e ) {
		e.preventDefault();
	} );

	list.addEventListener( 'dragend', function () {
		if ( ! dragged.length ) {
			return;
		}
		dragged.forEach( function ( c ) {
			c.classList.remove( 'is-dragging' );
		} );
		var group = dragged;
		dragged = [];
		place( group, cards().indexOf( group[ 0 ] ) + 1 );
	} );

	// Switches count as changes; saving clears the warning.
	form.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( '[role="switch"]' ) ) {
			dirty = true;
		}
	} );
	form.addEventListener( 'submit', function () {
		renumber();
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = text.leave || '';
		}
	} );

	var reset = document.querySelector( '[data-tbe-order-reset]' );
	if ( reset ) {
		reset.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( text.confirm ) ) {
				e.preventDefault();
			} else {
				dirty = false;
			}
		} );
	}

	list.classList.add( 'is-ready' );
	showTools();
} )();
