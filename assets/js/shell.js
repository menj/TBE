/*
 * The Bible Exposed: the page's shell (0.11.0). The header that returns on the way up, back to top, the fuller
 * phone menu, tables that say they scroll, the folded reading tools, the chapter map, the marking of words that
 * differ between translations, quick jump ("/") and the list of links for print. Everything here adds to a page
 * that already works without it.
 */
( function () {
	'use strict';

	var t = window.tbeShell || {};
	var doc = document;

	function el( tag, attrs, text ) {
		var node = doc.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	/* Header and back to top. */
	( function () {
		var header = doc.querySelector( 'header.wp-block-template-part' );
		var top = el( 'button', { type: 'button', 'class': 'tbe-totop', 'aria-label': t.top || 'Back to top', hidden: '' }, '↑' );
		var last = window.scrollY;
		var waiting = false;
		top.addEventListener( 'click', function () {
			window.scrollTo( { top: 0 } );
			var main = doc.querySelector( 'main' );
			if ( main ) {
				main.setAttribute( 'tabindex', '-1' );
				main.focus( { preventScroll: true } );
			}
		} );
		doc.body.appendChild( top );
		window.addEventListener(
			'scroll',
			function () {
				if ( waiting ) {
					return;
				}
				waiting = true;
				window.requestAnimationFrame( function () {
					var y = window.scrollY;
					var menu = doc.querySelector( '.wp-block-navigation__responsive-container.is-menu-open' );
					if ( header && ! menu && Math.abs( y - last ) > 6 ) {
						header.classList.toggle( 'is-away', y > last && y > 160 );
						last = y;
					}
					top.hidden = y < window.innerHeight * 1.5;
					waiting = false;
				} );
			},
			{ passive: true }
		);
	}() );

	/* The phone menu gets the search and every part of the site, taken from the footer. */
	( function () {
		var box = doc.querySelector( '.tbe-header .wp-block-navigation__responsive-container-content' );
		var cols = doc.querySelectorAll( '.tbe-footer__col' );
		if ( ! box || ! cols.length ) {
			return;
		}
		var extra = el( 'div', { 'class': 'tbe-menu-extra' } );
		var search = el( 'form', { 'class': 'tbe-search', role: 'search', action: t.home || '/', method: 'get' } );
		search.appendChild( el( 'input', { type: 'search', name: 'tbe_ref', 'aria-label': t.search || 'Search', placeholder: t.search || 'Search' } ) );
		search.appendChild( el( 'button', { type: 'submit', 'class': 'tbe-btn tbe-btn--solid' }, t.go || 'Go' ) );
		extra.appendChild( search );
		Array.prototype.forEach.call( cols, function ( col ) {
			var head = col.querySelector( 'h2' );
			var list = col.querySelector( 'ul' );
			if ( head && list ) {
				extra.appendChild( el( 'h2', {}, head.textContent ) );
				extra.appendChild( list.cloneNode( true ) );
			}
		} );
		box.appendChild( extra );
	}() );

	/* Tables wider or longer than the screen. */
	( function () {
		var wraps = Array.prototype.slice.call( doc.querySelectorAll( '.tbe-tablewrap, .tbe-scroll' ) );
		if ( ! wraps.length ) {
			return;
		}
		function end( wrap ) {
			wrap.classList.toggle( 'is-end', wrap.scrollLeft + wrap.clientWidth >= wrap.scrollWidth - 2 );
		}
		function measure() {
			wraps.forEach( function ( wrap ) {
				var wide = wrap.scrollWidth > wrap.clientWidth + 2;
				var table = wrap.querySelector( 'table' );
				wrap.classList.toggle( 'is-scrollable', wide );
				wrap.classList.toggle( 'is-tall', Boolean( table && table.tHead && table.offsetHeight > window.innerHeight * 1.2 ) );
				var hint = wrap.previousElementSibling;
				var has = hint && hint.classList.contains( 'tbe-swipe' );
				if ( wide && ! has ) {
					wrap.parentNode.insertBefore( el( 'p', { 'class': 'tbe-swipe', 'aria-hidden': 'true' }, t.swipe || 'Scroll sideways for more →' ), wrap );
				} else if ( ! wide && has ) {
					hint.remove();
				}
				end( wrap );
			} );
		}
		wraps.forEach( function ( wrap ) {
			wrap.addEventListener( 'scroll', function () {
				end( wrap );
			}, { passive: true } );
		} );
		measure();
		window.addEventListener( 'resize', measure );
	}() );

	/* The reading tools stay as the reader left them. */
	( function () {
		var tools = doc.querySelector( 'details.tbe-tools' );
		if ( ! tools ) {
			return;
		}
		try {
			tools.open = '1' === window.localStorage.getItem( 'tbe-tools' );
			tools.addEventListener( 'toggle', function () {
				window.localStorage.setItem( 'tbe-tools', tools.open ? '1' : '0' );
			} );
		} catch {
			// Storage is turned off: the tools simply start closed.
		}
	}() );

	/* Chapter map: only for a chapter long enough to need one. */
	( function () {
		var text = doc.querySelector( '.tbe-chapter .tbe-text' );
		if ( ! text ) {
			return;
		}
		var verses = text.querySelectorAll( '.tbe-verse[id]' );
		if ( verses.length < 12 ) {
			return;
		}
		var map = el( 'nav', { 'class': 'tbe-map', 'aria-label': t.map || 'Notes and differences in this chapter' } );
		var marks = [];
		Array.prototype.forEach.call( verses, function ( verse, i ) {
			var note = verse.querySelector( '.tbe-mark' );
			if ( note || verse.querySelector( '.tbe-sp__mark' ) ) {
				marks.push( {
					id: verse.id,
					note: Boolean( note ),
					at: ( i + 0.5 ) / verses.length,
					label: ( note ? t.noteAt || 'Note at verse %s' : t.differsAt || 'Difference at verse %s' ).replace( '%s', verse.getAttribute( 'data-v' ) )
				} );
			}
		} );
		if ( ! marks.length ) {
			return;
		}
		text.parentNode.insertBefore( map, text );
		// Marks nearer than a fingertip share one target, which goes to the first and names them all.
		function draw() {
			var gap = 24 / Math.max( 1, map.clientWidth - 24 );
			var last = null;
			map.textContent = '';
			marks.forEach( function ( mark ) {
				if ( last && mark.at - last.at < gap ) {
					last.link.setAttribute( 'aria-label', last.link.getAttribute( 'aria-label' ) + '; ' + mark.label );
					last.link.title = last.link.getAttribute( 'aria-label' );
					if ( mark.note ) {
						last.link.setAttribute( 'data-kind', 'note' );
					}
					return;
				}
				var link = el( 'a', {
					href: '#' + mark.id,
					'data-kind': mark.note ? 'note' : 'differs',
					style: 'left:calc(0.75rem + (100% - 1.5rem) * ' + mark.at + ')',
					'aria-label': mark.label,
					title: mark.label
				} );
				map.appendChild( link );
				last = { at: mark.at, link: link };
			} );
		}
		draw();
		window.addEventListener( 'resize', draw );
	}() );

	/* Mark the words of each translation that the first does not have, in order. */
	( function () {
		var rows = doc.querySelectorAll( '.tbe-passage__rows:not(.tbe-passage__rows--1) .tbe-passage__row' );
		var box = doc.querySelector( '.tbe-passage__rows:not(.tbe-passage__rows--1)' );
		if ( ! rows.length || ! box ) {
			return;
		}
		function key( word ) {
			return word.toLowerCase().replace( /[^\p{L}\p{N}]+/gu, '' );
		}
		// The words of b that are not in the longest common run of words with a.
		function extra( a, b ) {
			var n = a.length;
			var m = b.length;
			var grid = [];
			var out = [];
			var i;
			var j;
			for ( i = n; i >= 0; i-- ) {
				grid[ i ] = new Array( m + 1 ).fill( 0 );
				for ( j = m - 1; i < n && j >= 0; j-- ) {
					grid[ i ][ j ] = a[ i ] === b[ j ] ? grid[ i + 1 ][ j + 1 ] + 1 : Math.max( grid[ i + 1 ][ j ], grid[ i ][ j + 1 ] );
				}
			}
			i = 0;
			for ( j = 0; j < m; ) {
				if ( i < n && a[ i ] === b[ j ] ) {
					i++;
					j++;
				} else if ( i < n && grid[ i + 1 ][ j ] >= grid[ i ][ j + 1 ] ) {
					i++;
				} else {
					out[ j ] = true;
					j++;
				}
			}
			return out;
		}
		function set( on ) {
			Array.prototype.forEach.call( rows, function ( row ) {
				var cells = row.querySelectorAll( 'p.tbe-scripture' );
				var base = null;
				Array.prototype.forEach.call( cells, function ( cell ) {
					if ( ! cell.hasAttribute( 'data-plain' ) ) {
						cell.setAttribute( 'data-plain', cell.textContent );
					}
					var plain = cell.getAttribute( 'data-plain' );
					cell.textContent = plain;
					var words = plain.split( /\s+/ ).filter( Boolean );
					var keys = words.map( key );
					if ( ! base ) {
						base = keys;
						return;
					}
					if ( ! on ) {
						return;
					}
					var marks = extra( base, keys );
					cell.textContent = '';
					words.forEach( function ( word, i ) {
						cell.appendChild( marks[ i ] && keys[ i ] ? el( 'mark', { 'class': 'tbe-diff' }, word ) : doc.createTextNode( word ) );
						cell.appendChild( doc.createTextNode( ' ' ) );
					} );
				} );
			} );
		}
		var bar = el( 'p', { 'class': 'tbe-diffbar' } );
		var button = el( 'button', { type: 'button', 'class': 'tbe-btn', 'aria-pressed': 'false' }, t.diff || 'Mark differences' );
		button.addEventListener( 'click', function () {
			var on = 'true' !== button.getAttribute( 'aria-pressed' );
			button.setAttribute( 'aria-pressed', String( on ) );
			set( on );
		} );
		bar.appendChild( button );
		bar.appendChild( el( 'span', { 'class': 'tbe-muted' }, t.diffNote || 'Words are compared with the first translation shown.' ) );
		box.parentNode.insertBefore( bar, box );
	}() );

	/* Quick jump: "/" opens a box for a passage, a person or a study. */
	( function () {
		var dialog;
		var input;
		var list;
		var status;
		var active = -1;
		var timer;
		var sections = [];
		if ( ! window.HTMLDialogElement ) {
			return;
		}
		function select( at ) {
			var options = list.querySelectorAll( '[role="option"]' );
			active = options.length ? ( at + options.length + 1 ) % ( options.length + 1 ) : -1;
			if ( active === options.length ) {
				active = -1;
			}
			Array.prototype.forEach.call( options, function ( option, i ) {
				option.setAttribute( 'aria-selected', String( i === active ) );
			} );
			if ( -1 === active ) {
				input.removeAttribute( 'aria-activedescendant' );
			} else {
				input.setAttribute( 'aria-activedescendant', options[ active ].id );
				options[ active ].scrollIntoView( { block: 'nearest' } );
			}
		}
		function render( items ) {
			list.textContent = '';
			items.slice( 0, 12 ).forEach( function ( item, i ) {
				var li = el( 'li', { role: 'presentation' } );
				var a = el( 'a', { role: 'option', id: 'tbe-jump-' + i, 'aria-selected': 'false', href: item.url, tabindex: '-1' }, item.title );
				a.appendChild( el( 'small', {}, item.about || '' ) );
				li.appendChild( a );
				list.appendChild( li );
			} );
			select( -1 );
			input.setAttribute( 'aria-expanded', String( list.children.length > 0 ) );
			status.textContent = ( t.results || '%d suggestions' ).replace( '%d', list.children.length );
		}
		function suggest() {
			var q = input.value.trim();
			var low = q.toLowerCase();
			var here = q ? sections.filter( function ( s ) {
				return -1 !== s.title.toLowerCase().indexOf( low );
			} ) : sections;
			render( here );
			window.clearTimeout( timer );
			if ( q.length < 2 || ! t.api ) {
				return;
			}
			timer = window.setTimeout( function () {
				window.fetch( t.api + ( -1 === t.api.indexOf( '?' ) ? '?' : '&' ) + 'q=' + encodeURIComponent( q ) )
					.then( function ( r ) {
						return r.ok ? r.json() : null;
					} )
					.then( function ( json ) {
						if ( json && json.data && input.value.trim() === q ) {
							render( here.slice( 0, 4 ).concat( json.data.found ) );
						}
					} )
					.catch( function () {} );
			}, 200 );
		}
		function build() {
			Array.prototype.forEach.call( doc.querySelectorAll( '.tbe-footer__col a' ), function ( a ) {
				sections.push( { title: a.textContent, url: a.href, about: '' } );
			} );
			dialog = el( 'dialog', { 'class': 'tbe-jump', 'aria-label': t.jump || 'Go to a passage, a person or a study' } );
			var form = el( 'form', { action: t.home || '/', method: 'get' } );
			form.appendChild( el( 'label', { 'for': 'tbe-jump-q' }, t.jump || 'Go to a passage, a person or a study' ) );
			input = el( 'input', { id: 'tbe-jump-q', type: 'search', name: 'tbe_ref', autocomplete: 'off', role: 'combobox', 'aria-autocomplete': 'list', 'aria-controls': 'tbe-jump-list', 'aria-expanded': 'false' } );
			form.appendChild( input );
			list = el( 'ul', { id: 'tbe-jump-list', role: 'listbox', 'aria-label': t.jump || 'Suggestions' } );
			form.appendChild( list );
			status = el( 'p', { 'class': 'screen-reader-text', role: 'status' } );
			form.appendChild( status );
			dialog.appendChild( form );
			doc.body.appendChild( dialog );
			input.addEventListener( 'input', suggest );
			dialog.addEventListener( 'click', function ( e ) {
				if ( e.target === dialog ) {
					dialog.close();
				}
			} );
			input.addEventListener( 'keydown', function ( e ) {
				if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
					e.preventDefault();
					select( 'ArrowDown' === e.key ? active + 1 : ( -1 === active ? list.children.length - 1 : active - 1 ) );
				} else if ( 'Enter' === e.key && -1 !== active ) {
					e.preventDefault();
					window.location.assign( list.querySelectorAll( 'a' )[ active ].href );
				}
			} );
		}
		doc.addEventListener( 'keydown', function ( e ) {
			var on = doc.activeElement;
			if ( '/' !== e.key || e.ctrlKey || e.metaKey || e.altKey || ( on && ( /^(INPUT|TEXTAREA|SELECT)$/.test( on.tagName ) || on.isContentEditable ) ) ) {
				return;
			}
			e.preventDefault();
			if ( ! dialog ) {
				build();
			}
			input.value = '';
			suggest();
			dialog.showModal();
			input.focus();
		} );
	}() );

	/* Print: outside links are numbered and listed once at the end. */
	( function () {
		var list;
		var marks = [];
		window.addEventListener( 'beforeprint', function () {
			var main = doc.querySelector( 'main' );
			if ( ! main || list ) {
				return;
			}
			var urls = [];
			Array.prototype.forEach.call( main.querySelectorAll( 'a[href^="http"]' ), function ( a ) {
				if ( a.host === window.location.host ) {
					return;
				}
				var n = urls.indexOf( a.href );
				if ( -1 === n ) {
					n = urls.push( a.href ) - 1;
				}
				var mark = el( 'sup', { 'class': 'tbe-printref' }, '[' + ( n + 1 ) + ']' );
				a.parentNode.insertBefore( mark, a.nextSibling );
				marks.push( mark );
			} );
			if ( ! urls.length ) {
				return;
			}
			list = el( 'div', { 'class': 'tbe-printlinks' } );
			list.appendChild( el( 'h2', {}, t.links || 'Links' ) );
			var ol = el( 'ol', {} );
			urls.forEach( function ( url ) {
				ol.appendChild( el( 'li', {}, url ) );
			} );
			list.appendChild( ol );
			main.appendChild( list );
		} );
		window.addEventListener( 'afterprint', function () {
			marks.forEach( function ( mark ) {
				mark.remove();
			} );
			marks = [];
			if ( list ) {
				list.remove();
				list = null;
			}
		} );
	}() );
}() );
