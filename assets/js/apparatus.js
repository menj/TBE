/**
 * The apparatus (0.10.84). A note number shows its note: in the margin where an article has room beside it, else
 * on a card over the number, and on a phone on a slip at the foot of the screen. It also marks links that leave
 * the site, sets LORD in small capitals in quotations, and words the way back from a WordPress footnote.
 * Without JavaScript the numbers still lead to the note list.
 */
( function () {
	'use strict';

	var REFS = '.tbe-noteref a[data-tbe-note], sup.fn a, sup[data-fn] a';
	var words = window.tbeApparatus || { note: 'Note %s', close: 'Close', list: 'Go to the list of notes' };
	var sides = [];
	var card = null;
	var slip = null;
	var opener = null;
	var timer = 0;

	/** The note a number points to, copied without its ids and its ways back; null when it is not on the page. */
	function noteOf( ref ) {
		var id = ( ref.getAttribute( 'href' ) || '' ).replace( /^.*#/, '' );
		var item = id && document.getElementById( id );
		if ( ! item ) {
			return null;
		}
		var copy = item.cloneNode( true );
		copy.querySelectorAll( '.tbe-note__back, [role="doc-backlink"], a[href$="-link"]' ).forEach( function ( a ) {
			a.remove();
		} );
		copy.querySelectorAll( '[id]' ).forEach( function ( el ) {
			el.removeAttribute( 'id' );
		} );
		return copy;
	}

	/** A number and its note, as the inside of a margin note, a card or a slip. */
	function fill( box, ref ) {
		var copy = noteOf( ref );
		if ( ! copy ) {
			return false;
		}
		var label = document.createElement( 'b' );
		label.textContent = ref.textContent.trim();
		box.appendChild( label );
		while ( copy.firstChild ) {
			box.appendChild( copy.firstChild );
		}
		return true;
	}

	/* The margin --------------------------------------------------------- */
	function clearSides() {
		sides.forEach( function ( pair ) {
			pair.side.remove();
		} );
		sides = [];
	}

	function layout() {
		clearSides();
		var content = document.querySelector( '.wp-block-post-content' );
		if ( ! content ) {
			return;
		}
		var column = ( content.querySelector( ':scope > p' ) || content ).getBoundingClientRect();
		var space = document.documentElement.clientWidth - column.right;
		if ( space < 230 ) {
			return;
		}
		// Wide pictures and tables reach into the margin; notes step past them.
		var wide = Array.prototype.map.call( content.querySelectorAll( ':scope > .alignwide, :scope > .alignfull' ), function ( el ) {
			return el.getBoundingClientRect();
		} );
		var floor = 0;
		content.querySelectorAll( REFS ).forEach( function ( ref ) {
			if ( ref.closest( '.tbe-box' ) || ! ref.getClientRects().length ) {
				return;
			}
			var side = document.createElement( 'div' );
			side.className = 'tbe-side';
			// A second copy of the note list, so it is left out of the accessibility tree and the tab order.
			side.setAttribute( 'aria-hidden', 'true' );
			if ( ! fill( side, ref ) ) {
				return;
			}
			side.querySelectorAll( 'a' ).forEach( function ( a ) {
				a.tabIndex = -1;
			} );
			side.style.left = Math.round( column.right + window.pageXOffset + 28 ) + 'px';
			side.style.width = Math.round( Math.min( 270, space - 44 ) ) + 'px';
			document.body.appendChild( side );
			var top = Math.max( floor, ref.getBoundingClientRect().top + window.pageYOffset - 6 );
			wide.forEach( function ( r ) {
				var from = r.top + window.pageYOffset;
				var to = r.bottom + window.pageYOffset;
				if ( r.right > column.right + 20 && top < to && top + side.offsetHeight > from ) {
					top = to + 8;
				}
			} );
			side.style.top = Math.round( top ) + 'px';
			floor = top + side.offsetHeight + 14;
			sides.push( { ref: ref, side: side } );
		} );
	}

	function later() {
		window.clearTimeout( timer );
		timer = window.setTimeout( layout, 150 );
	}

	function sideFor( ref ) {
		var found = sides.filter( function ( pair ) {
			return pair.ref === ref;
		} )[ 0 ];
		return found ? found.side : null;
	}

	/* The card ------------------------------------------------------------ */
	function hideCard() {
		if ( card ) {
			card.ref.removeAttribute( 'aria-describedby' );
			card.box.remove();
			card = null;
		}
	}

	function showCard( ref ) {
		hideCard();
		var box = document.createElement( 'div' );
		box.className = 'tbe-fncard';
		box.id = 'tbe-fncard';
		box.setAttribute( 'role', 'tooltip' );
		if ( ! fill( box, ref ) ) {
			return;
		}
		document.body.appendChild( box );
		var rect = ref.getBoundingClientRect();
		var width = box.offsetWidth;
		var height = box.offsetHeight;
		var left = rect.left + rect.width / 2 - width / 2;
		left = Math.max( 8, Math.min( left, document.documentElement.clientWidth - width - 8 ) );
		var top = rect.top < height + 16 ? rect.bottom + 8 : rect.top - height - 8;
		box.style.left = Math.round( left + window.pageXOffset ) + 'px';
		box.style.top = Math.round( top + window.pageYOffset ) + 'px';
		ref.setAttribute( 'aria-describedby', 'tbe-fncard' );
		card = { ref: ref, box: box };
		// WCAG 1.4.13: the pointer can rest on the card.
		box.addEventListener( 'mouseleave', hideCard );
	}

	/* The slip ------------------------------------------------------------ */
	function closeSlip( back ) {
		if ( ! slip ) {
			return;
		}
		slip.remove();
		slip = null;
		opener.classList.remove( 'is-on' );
		if ( back ) {
			opener.focus( { preventScroll: true } );
		}
	}

	function openSlip( ref ) {
		closeSlip( false );
		var box = document.createElement( 'div' );
		box.className = 'tbe-slip';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-label', words.note.replace( '%s', ref.textContent.trim() ) );
		var body = document.createElement( 'div' );
		body.className = 'tbe-slip__body';
		if ( ! fill( body, ref ) ) {
			return false;
		}
		var foot = document.createElement( 'div' );
		foot.className = 'tbe-slip__foot';
		var list = document.createElement( 'a' );
		list.href = ref.getAttribute( 'href' );
		list.textContent = words.list;
		list.addEventListener( 'click', function () {
			closeSlip( false );
		} );
		var close = document.createElement( 'button' );
		close.type = 'button';
		close.textContent = words.close;
		close.addEventListener( 'click', function () {
			closeSlip( true );
		} );
		foot.appendChild( list );
		foot.appendChild( close );
		box.appendChild( body );
		box.appendChild( foot );
		document.body.appendChild( box );
		slip = box;
		opener = ref;
		ref.classList.add( 'is-on' );
		// Keep the number in view above the slip, so the reader does not lose the place.
		var hidden = ref.getBoundingClientRect().bottom + 24 - box.getBoundingClientRect().top;
		if ( hidden > 0 ) {
			window.scrollBy( 0, hidden );
		}
		close.focus( { preventScroll: true } );
		return true;
	}

	/* Events --------------------------------------------------------------- */
	function touch() {
		return window.matchMedia && window.matchMedia( '(hover: none), (max-width: 781px)' ).matches;
	}

	function refOf( target ) {
		return target && target.closest ? target.closest( REFS ) : null;
	}

	function enter( ref ) {
		var side = sideFor( ref );
		if ( side ) {
			side.classList.add( 'is-on' );
			ref.classList.add( 'is-on' );
		} else if ( ! touch() ) {
			showCard( ref );
		}
	}

	function leave( ref, to ) {
		var side = sideFor( ref );
		if ( side ) {
			side.classList.remove( 'is-on' );
			ref.classList.remove( 'is-on' );
		} else if ( card && card.ref === ref && ! card.box.contains( to ) ) {
			window.setTimeout( function () {
				if ( card && card.ref === ref && ! card.box.matches( ':hover' ) && document.activeElement !== ref ) {
					hideCard();
				}
			}, 250 );
		}
	}

	/* Text fixes ------------------------------------------------------------ */
	function markLinks() {
		document.querySelectorAll( '.wp-block-post-content a[href], .tbe-box__body a[href], .tbe-notes a[href], .wp-block-footnotes a[href]' ).forEach( function ( a ) {
			if ( /^https?:$/.test( a.protocol ) && a.hostname !== window.location.hostname && ! a.className && ! a.querySelector( 'img' ) ) {
				a.classList.add( 'tbe-ext' );
				a.title = a.title || a.hostname;
			}
		} );
	}

	/** In a quotation: LORD in small capitals (the letters stay LORD when copied), and a dash in a verse range. */
	function setQuotes() {
		document.querySelectorAll( '.wp-block-quote' ).forEach( function ( quote ) {
			var walker = document.createTreeWalker( quote, NodeFilter.SHOW_TEXT );
			var nodes = [];
			while ( walker.nextNode() ) {
				nodes.push( walker.currentNode );
			}
			nodes.forEach( function ( node ) {
				if ( node.parentNode.closest( 'cite' ) ) {
					node.nodeValue = node.nodeValue.replace( /(\d)-(?=\d)/g, '$1\u2013' );
					return;
				}
				var parts = node.nodeValue.split( /\bL(ORD)\b/ );
				if ( parts.length < 2 ) {
					return;
				}
				var made = document.createDocumentFragment();
				parts.forEach( function ( part, i ) {
					if ( i % 2 ) {
						made.appendChild( document.createTextNode( 'L' ) );
						var small = document.createElement( 'span' );
						small.className = 'tbe-lord';
						small.textContent = part;
						made.appendChild( small );
					} else {
						made.appendChild( document.createTextNode( part ) );
					}
				} );
				node.parentNode.replaceChild( made, node );
			} );
		} );
	}

	/** A WordPress footnote's way back quotes the words before its number, as the theme's own notes do. */
	function wordBacklinks() {
		document.querySelectorAll( 'sup.fn a, sup[data-fn] a' ).forEach( function ( ref ) {
			var item = document.getElementById( ( ref.getAttribute( 'href' ) || '' ).replace( /^.*#/, '' ) );
			var back = item && ref.id && item.querySelector( 'a[href="#' + ref.id + '"]' );
			var block = ref.closest( 'p, li, td, blockquote, h2, h3, h4' );
			if ( ! back || ! block ) {
				return;
			}
			var range = document.createRange();
			range.setStart( block, 0 );
			range.setEndBefore( ref.parentNode );
			var before = range.cloneContents();
			before.querySelectorAll( 'sup' ).forEach( function ( sup ) {
				sup.remove();
			} );
			var last = before.textContent.trim().split( /\s+/ ).slice( -3 ).join( ' ' ).replace( /^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/gu, '' );
			if ( last ) {
				back.textContent = '\u2191\uFE0E \u201C' + last + '\u201D';
				back.setAttribute( 'aria-label', ( back.getAttribute( 'aria-label' ) || '' ) + ': ' + last );
			}
		} );
	}

	function init() {
		markLinks();
		setQuotes();
		wordBacklinks();
		layout();

		document.addEventListener( 'mouseover', function ( e ) {
			var ref = refOf( e.target );
			if ( ref && ( ! card || card.ref !== ref ) ) {
				enter( ref );
			}
		} );
		document.addEventListener( 'mouseout', function ( e ) {
			var ref = refOf( e.target );
			if ( ref && ! ref.contains( e.relatedTarget ) ) {
				leave( ref, e.relatedTarget );
			}
		} );
		document.addEventListener( 'focusin', function ( e ) {
			var ref = refOf( e.target );
			if ( ref ) {
				enter( ref );
			}
		} );
		document.addEventListener( 'focusout', function ( e ) {
			var ref = refOf( e.target );
			if ( ref ) {
				leave( ref, e.relatedTarget );
				hideCard();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			var ref = refOf( e.target );
			if ( ref && touch() && ! sideFor( ref ) ) {
				if ( openSlip( ref ) ) {
					e.preventDefault();
				}
			} else if ( slip && ! slip.contains( e.target ) ) {
				closeSlip( false );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				hideCard();
				closeSlip( true );
			}
		} );
		window.addEventListener( 'resize', later );
		window.addEventListener( 'load', later );
		document.addEventListener( 'toggle', later, true );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( later );
		}
		var content = document.querySelector( '.wp-block-post-content' );
		if ( content && window.ResizeObserver ) {
			new window.ResizeObserver( later ).observe( content );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
