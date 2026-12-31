/**
 * The reader's notebook (0.12.0, inc/notebook.php): bookmarks, notes, collections and the ticks of the reading
 * plans, kept in this browser under one key of the local storage. Nothing is sent anywhere.
 *
 * Whatever comes from the storage, a file or a shared link goes through clean() or cleanItem() and is shown with
 * textContent. Only addresses on this site are kept.
 */
( function () {
	'use strict';

	var cfg = window.tbeNotebook;
	if ( ! cfg ) {
		return;
	}
	var t = cfg.t;
	var doc = document;
	var KEY = 'tbe-notebook';
	var LIMIT = { label: 160, note: 4000, name: 80, items: 2000, lists: 200, shared: 200, link: 8000, bytes: 400000 };

	function el( tag, attrs, text ) {
		var node = doc.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		if ( undefined !== text ) {
			node.textContent = text;
		}
		return node;
	}

	function button( label, onClick, cls ) {
		var node = el( 'button', { type: 'button', 'class': 'tbe-btn' + ( cls ? ' ' + cls : '' ) }, label );
		node.addEventListener( 'click', onClick );
		return node;
	}

	function fill( text ) {
		var values = Array.prototype.slice.call( arguments, 1 );
		return text.replace( /%(?:(\d)\$)?[sd]/g, function ( all, at ) {
			return String( at ? values[ at - 1 ] : values.shift() );
		} );
	}

	/* ---------------------------------------------------------------- the data */

	function words( value, max ) {
		return 'string' === typeof value ? value.slice( 0, max ) : '';
	}

	/** An address on this site, as a path; '' for anything else. The comparison keeps its choices, no other page does. */
	function cleanPath( value ) {
		if ( 'string' !== typeof value || value.length > 600 || ! /^\/(?![/\\])[^\s\\]*$/.test( value ) ) {
			return '';
		}
		var url;
		try {
			url = new URL( value, window.location.origin );
			if ( url.origin !== window.location.origin || /\/(?:wp-|xmlrpc)/i.test( decodeURIComponent( url.pathname ) ) ) {
				return '';
			}
		} catch {
			return ''; // An address that cannot be read.
		}
		var hash = /^#v\d+(?:-\d+)?$/.test( url.hash ) ? url.hash : '';
		return url.pathname + ( /\/compare\/$/.test( url.pathname ) ? url.search : '' ) + hash;
	}

	function cleanItem( raw ) {
		var path = raw && cleanPath( raw.p );
		if ( ! path ) {
			return null;
		}
		return {
			p: path,
			l: words( raw.l, LIMIT.label ).trim() || path,
			n: words( raw.n, LIMIT.note ),
			c: Array.isArray( raw.c ) ? raw.c.filter( function ( id ) { return 'string' === typeof id; } ).slice( 0, LIMIT.lists ) : [],
			t: Number( raw.t ) > 0 ? Number( raw.t ) : 0
		};
	}

	function clean( raw ) {
		var out = { v: 1, items: [], lists: [], plans: {} };
		var seen = {};
		raw = raw && 'object' === typeof raw ? raw : {};
		( Array.isArray( raw.lists ) ? raw.lists : [] ).slice( 0, LIMIT.lists ).forEach( function ( list ) {
			var name = list && words( list.n, LIMIT.name ).trim();
			if ( name && /^[a-z0-9]{1,24}$/.test( list.id ) ) {
				out.lists.push( { id: list.id, n: name } );
			}
		} );
		( Array.isArray( raw.items ) ? raw.items : [] ).slice( 0, LIMIT.items ).forEach( function ( one ) {
			var item = cleanItem( one );
			if ( item && ! seen[ 'p' + item.p ] ) {
				seen[ 'p' + item.p ] = true;
				item.c = item.c.filter( function ( id ) { return listOf( out, id ); } );
				out.items.push( item );
			}
		} );
		Object.keys( raw.plans && 'object' === typeof raw.plans ? raw.plans : {} ).slice( 0, 100 ).forEach( function ( id ) {
			var done = raw.plans[ id ];
			if ( /^[a-z][a-z-]{1,60}$/.test( id ) && 'constructor' !== id && Array.isArray( done ) ) {
				out.plans[ id ] = done.filter( function ( n, i ) { return Number.isInteger( n ) && n > 0 && n < 400 && i === done.indexOf( n ); } );
			}
		} );
		return out;
	}

	function load() {
		try {
			return clean( JSON.parse( window.localStorage.getItem( KEY ) || '{}' ) );
		} catch {
			return clean( {} );
		}
	}

	/**
	 * Change the notebook as it stands now, so that two open pages do not undo each other. Answers false, and keeps
	 * nothing of the change, when it does not fit: load() would cut off what is over the limits without a word.
	 */
	function change( edit ) {
		var data = load();
		edit( data );
		if ( data.items.length > LIMIT.items || data.lists.length > LIMIT.lists || data.items.some( function ( item ) { return item.n.length > LIMIT.note; } ) ) {
			return false;
		}
		try {
			window.localStorage.setItem( KEY, JSON.stringify( data ) );
			return true;
		} catch {
			return false;
		}
	}

	function itemAt( data, path ) {
		return data.items.find( function ( item ) { return item.p === path; } );
	}

	function listOf( data, id ) {
		return data.lists.find( function ( list ) { return list.id === id; } );
	}

	/** The collection of that name, made if there is none. */
	function listNamed( data, name ) {
		name = name.trim().slice( 0, LIMIT.name );
		var list = data.lists.find( function ( one ) { return one.n.toLowerCase() === name.toLowerCase(); } );
		if ( ! list ) {
			list = { id: Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 6 ), n: name };
			data.lists.push( list );
		}
		return list;
	}

	/** Put another notebook into this one: its pages, notes, collections and ticks. Answers how many pages were new. */
	function merge( data, other ) {
		var ids = {};
		var added = 0;
		other.lists.forEach( function ( list ) {
			ids[ list.id ] = listNamed( data, list.n ).id;
		} );
		other.items.forEach( function ( item ) {
			var lists = item.c.map( function ( id ) { return ids[ id ]; } );
			var mine = itemAt( data, item.p );
			if ( ! mine ) {
				data.items.push( { p: item.p, l: item.l, n: item.n, c: lists, t: item.t } );
				added++;
				return;
			}
			lists.forEach( function ( id ) {
				if ( -1 === mine.c.indexOf( id ) ) {
					mine.c.push( id );
				}
			} );
			if ( item.n && -1 === mine.n.indexOf( item.n ) ) {
				mine.n = ( mine.n ? mine.n + '\n\n' : '' ) + item.n;
			}
		} );
		Object.keys( other.plans ).forEach( function ( id ) {
			data.plans[ id ] = ( data.plans[ id ] || [] ).concat( other.plans[ id ] ).filter( function ( n, i, all ) { return i === all.indexOf( n ); } );
		} );
		return added;
	}

	/* ------------------------------------------------- the note and collections of one page */

	/** Fields for the note and the collections of a saved page. They save as they change. */
	function fields( path, id, onChange ) {
		var box = el( 'div', { 'class': 'tbe-notebook__fields' } );
		var data = load();
		var item = itemAt( data, path );
		var note = el( 'textarea', { id: id + '-note', rows: '3', maxlength: String( LIMIT.note ) } );
		var status = el( 'p', { role: 'status', 'class': 'tbe-notebook__status' } );
		var timer;

		function keep( edit ) {
			var ok = change( function ( now ) {
				var mine = itemAt( now, path );
				if ( mine ) {
					edit( mine, now );
				}
			} );
			status.textContent = ok ? '' : t.full;
			onChange();
		}
		function keepNote() {
			window.clearTimeout( timer );
			keep( function ( mine ) { mine.n = note.value; } );
		}

		note.value = item.n;
		note.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( keepNote, 400 );
		} );
		note.addEventListener( 'change', keepNote );
		box.appendChild( el( 'label', { 'for': id + '-note' }, t.note ) );
		box.appendChild( note );

		var set = el( 'fieldset', {} );
		var choices = el( 'div', { 'class': 'tbe-notebook__choices' } );
		function choice( list, on ) {
			var label = el( 'label', {} );
			var input = el( 'input', { type: 'checkbox' } );
			input.checked = on;
			input.addEventListener( 'change', function () {
				keep( function ( mine ) {
					mine.c = mine.c.filter( function ( one ) { return one !== list.id; } );
					if ( input.checked ) {
						mine.c.push( list.id );
					}
				} );
			} );
			label.appendChild( input );
			label.appendChild( doc.createTextNode( ' ' + list.n ) );
			choices.appendChild( label );
		}
		function drawChoices() {
			var now = load();
			var mine = itemAt( now, path );
			choices.textContent = '';
			now.lists.forEach( function ( list ) {
				choice( list, Boolean( mine ) && -1 !== mine.c.indexOf( list.id ) );
			} );
		}
		set.appendChild( el( 'legend', {}, t.collections ) );
		set.appendChild( choices );
		drawChoices();

		var form = el( 'form', { 'class': 'tbe-notebook__new' } );
		var name = el( 'input', { type: 'text', id: id + '-new', maxlength: String( LIMIT.name ), autocomplete: 'off' } );
		form.appendChild( el( 'label', { 'for': id + '-new' }, t.newList ) );
		form.appendChild( name );
		form.appendChild( el( 'button', { type: 'submit', 'class': 'tbe-btn' }, t.add ) );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! name.value.trim() ) {
				name.focus();
				return;
			}
			keep( function ( mine, now ) {
				var list = listNamed( now, name.value );
				if ( -1 === mine.c.indexOf( list.id ) ) {
					mine.c.push( list.id );
				}
			} );
			name.value = '';
			drawChoices();
		} );
		set.appendChild( form );
		box.appendChild( set );
		box.appendChild( status );
		return box;
	}

	/* --------------------------------------------------------- the Save button */

	function saveButton() {
		var title = doc.querySelector( '.tbe-reader .tbe-title' ) || doc.querySelector( 'main h1.wp-block-post-title, main h1' );
		if ( 'save' !== cfg.page || ! title ) {
			return;
		}
		var after = title;
		while ( after.nextElementSibling && after.nextElementSibling.classList.contains( 'tbe-title-sub' ) ) {
			after = after.nextElementSibling;
		}
		var wrap = el( 'div', { 'class': 'tbe-save' } );
		var panel = el( 'div', { 'class': 'tbe-save__panel', id: 'tbe-save-panel', hidden: '' } );
		var status = el( 'span', { role: 'status', 'class': 'tbe-save__status' } );
		var press = button( t.save, toggle, 'tbe-save__button' );
		press.setAttribute( 'aria-controls', 'tbe-save-panel' );
		press.setAttribute( 'aria-expanded', 'false' );

		function here() {
			var label = cfg.label || title.textContent.trim();
			var verse = /^#v(\d+)(?:-(\d+))?$/.exec( window.location.hash );
			if ( cfg.chapter && verse ) {
				label += ':' + verse[ 1 ] + ( verse[ 2 ] ? '–' + verse[ 2 ] : '' );
			}
			return {
				p: cleanPath( window.location.pathname + window.location.search + ( cfg.chapter && verse ? window.location.hash : '' ) ),
				l: label.slice( 0, LIMIT.label ),
				verse: Boolean( cfg.chapter && verse )
			};
		}
		function close() {
			panel.hidden = true;
			panel.textContent = '';
			press.setAttribute( 'aria-expanded', 'false' );
		}
		function draw() {
			var page = here();
			var saved = Boolean( itemAt( load(), page.p ) );
			var name = saved ? t.saved : t.save;
			press.textContent = page.verse && ! saved ? fill( t.saveVerse, page.l ) : name;
			press.classList.toggle( 'is-saved', saved );
			if ( page.verse && saved ) {
				press.textContent = t.saved + ': ' + page.l;
			}
		}
		function toggle() {
			var page = here();
			var fresh = false;
			if ( ! panel.hidden ) {
				close();
				return;
			}
			if ( ! itemAt( load(), page.p ) ) {
				fresh = true;
				if ( ! change( function ( data ) { data.items.push( { p: page.p, l: page.l, n: '', c: [], t: Date.now() } ); } ) ) {
					status.textContent = t.full;
					return;
				}
			}
			panel.textContent = '';
			panel.appendChild( fields( page.p, 'tbe-save', function () {} ) );
			var foot = el( 'div', { 'class': 'tbe-notebook__row' } );
			foot.appendChild( button( t.done, function () {
				close();
				press.focus();
			}, 'tbe-btn--solid' ) );
			foot.appendChild( button( t.remove, function () {
				change( function ( data ) { data.items = data.items.filter( function ( item ) { return item.p !== page.p; } ); } );
				close();
				draw();
				status.textContent = fill( t.removed, page.l );
				press.focus();
			} ) );
			foot.appendChild( el( 'a', { href: cfg.home }, t.open ) );
			panel.appendChild( foot );
			panel.hidden = false;
			press.setAttribute( 'aria-expanded', 'true' );
			status.textContent = fresh ? t.savedStatus : '';
			draw();
		}

		wrap.appendChild( press );
		wrap.appendChild( status );
		wrap.appendChild( panel );
		wrap.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! panel.hidden ) {
				close();
				press.focus();
			}
		} );
		after.parentNode.insertBefore( wrap, after.nextSibling );
		window.addEventListener( 'hashchange', function () {
			close();
			status.textContent = '';
			draw();
		} );
		window.addEventListener( 'storage', draw );
		draw();
	}

	/* --------------------------------------------------------- the reading plans */

	function plans() {
		var kept = load().plans;
		Array.prototype.forEach.call( doc.querySelectorAll( '[data-tbe-plan-count]' ), function ( node ) {
			var done = ( kept[ node.getAttribute( 'data-tbe-plan-count' ) ] || [] ).length;
			node.textContent = done ? ' · ' + fill( t.progress, done, node.getAttribute( 'data-of' ) ) : '';
		} );

		var page = doc.querySelector( '[data-tbe-plan]' );
		if ( ! page ) {
			return;
		}
		var id = page.getAttribute( 'data-tbe-plan' );
		var boxes = Array.prototype.slice.call( page.querySelectorAll( '[data-tbe-done]' ) );
		var bar = page.querySelector( '[data-tbe-plan-progress]' );
		var line = bar.querySelector( 'p' );
		var again = button( t.startAgain, function () {
			change( function ( data ) { delete data.plans[ id ]; } );
			draw();
			boxes[ 0 ].focus();
		} );
		bar.appendChild( again );

		function draw() {
			var done = load().plans[ id ] || [];
			var next = null;
			boxes.forEach( function ( box ) {
				box.checked = -1 !== done.indexOf( Number( box.getAttribute( 'data-tbe-done' ) ) );
				box.closest( 'li' ).classList.toggle( 'is-done', box.checked );
				next = next || ( box.checked ? null : box.closest( 'li' ) );
			} );
			var count = boxes.filter( function ( box ) { return box.checked; } ).length;
			bar.querySelector( 'progress' ).value = count;
			line.textContent = next ? fill( t.progress, count, boxes.length ) + '. ' + t.next + ' ' : t.finished;
			if ( next ) {
				line.appendChild( el( 'a', { href: '#' + next.id }, next.querySelector( 'h3' ).textContent ) );
			}
			again.hidden = ! count;
			bar.hidden = false;
		}

		boxes.forEach( function ( box ) {
			box.parentNode.hidden = false;
			box.addEventListener( 'change', function () {
				var n = Number( box.getAttribute( 'data-tbe-done' ) );
				var ok = change( function ( data ) {
					data.plans[ id ] = ( data.plans[ id ] || [] ).filter( function ( one ) { return one !== n; } );
					if ( box.checked ) {
						data.plans[ id ].push( n );
					}
					if ( ! data.plans[ id ].length ) {
						delete data.plans[ id ];
					}
				} );
				draw();
				if ( ! ok ) {
					line.textContent = t.full;
				}
			} );
		} );
		window.addEventListener( 'storage', draw );
		draw();
	}

	/* ------------------------------------------------------------------- sharing */

	function toBase64( bytes ) {
		var text = '';
		bytes.forEach( function ( byte ) { text += String.fromCharCode( byte ); } );
		return window.btoa( text ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
	}

	function fromBase64( text ) {
		return Uint8Array.from( window.atob( text.replace( /-/g, '+' ).replace( /_/g, '/' ) ), function ( c ) { return c.charCodeAt( 0 ); } );
	}

	/** Everything a stream gives, up to a size: a small link must not unpack into something huge. */
	function readAll( stream ) {
		var reader = stream.getReader();
		var parts = [];
		var size = 0;
		function step( got ) {
			if ( got.done ) {
				var out = new Uint8Array( size );
				var at = 0;
				parts.forEach( function ( part ) {
					out.set( part, at );
					at += part.length;
				} );
				return out;
			}
			size += got.value.length;
			if ( size > LIMIT.bytes ) {
				reader.cancel();
				throw new Error( 'too large' );
			}
			parts.push( got.value );
			return reader.read().then( step );
		}
		return reader.read().then( step );
	}

	/** A list as the end of a link: "1" and packed text, or "0" and plain text in a browser that cannot pack. */
	function pack( list ) {
		var bytes = new TextEncoder().encode( JSON.stringify( list ) );
		if ( ! window.CompressionStream ) {
			return Promise.resolve( '0' + toBase64( bytes ) );
		}
		return readAll( new Blob( [ bytes ] ).stream().pipeThrough( new window.CompressionStream( 'deflate-raw' ) ) ).then( function ( packed ) {
			return '1' + toBase64( packed );
		} );
	}

	function unpack( text ) {
		return Promise.resolve().then( function () {
			if ( ! /^[01][\w-]+$/.test( text ) || text.length > LIMIT.link * 2 ) {
				throw new Error( 'not a list' );
			}
			var bytes = fromBase64( text.slice( 1 ) );
			return '0' === text.charAt( 0 ) ? bytes : readAll( new Blob( [ bytes ] ).stream().pipeThrough( new window.DecompressionStream( 'deflate-raw' ) ) );
		} ).then( function ( bytes ) {
			var raw = JSON.parse( new TextDecoder().decode( bytes ) );
			var items = ( Array.isArray( raw.i ) ? raw.i : [] ).slice( 0, LIMIT.shared ).map( function ( one ) {
				return Array.isArray( one ) ? cleanItem( { p: one[ 0 ], l: one[ 1 ], n: one[ 2 ] } ) : null;
			} ).filter( Boolean );
			if ( ! items.length ) {
				throw new Error( 'an empty list' );
			}
			return { n: words( raw.n, LIMIT.name ).trim() || t.untitled, items: items };
		} );
	}

	function shareDialog( list ) {
		var dialog = el( 'dialog', { 'class': 'tbe-notebook__dialog', 'aria-labelledby': 'tbe-share-title' } );
		var items = load().items.filter( function ( item ) { return -1 !== item.c.indexOf( list.id ); } );
		var notes = el( 'input', { type: 'checkbox' } );
		var label = el( 'label', { 'class': 'tbe-notebook__check' } );
		var link = el( 'input', { type: 'text', id: 'tbe-share-link', readonly: '' } );
		var status = el( 'p', { role: 'status', 'class': 'tbe-notebook__status' } );
		var copy = button( t.copy, function () {
			var failed = function () {
				link.select();
				status.textContent = t.copyFailed;
			};
			if ( ! navigator.clipboard ) {
				failed();
				return;
			}
			navigator.clipboard.writeText( link.value ).then( function () { status.textContent = t.copied; }, failed );
		}, 'tbe-btn--solid' );

		function make() {
			pack( { n: list.n, i: items.map( function ( item ) { return notes.checked && item.n ? [ item.p, item.l, item.n ] : [ item.p, item.l ]; } ) } ).then( function ( text ) {
				var long = text.length > LIMIT.link || items.length > LIMIT.shared;
				link.value = long ? '' : cfg.shared + '#' + text;
				copy.disabled = long;
				status.textContent = long ? t.tooLong : '';
			} );
		}

		dialog.appendChild( el( 'h2', { id: 'tbe-share-title' }, fill( t.shareTitle, list.n ) ) );
		dialog.appendChild( el( 'p', {}, t.shareAbout ) );
		if ( items.some( function ( item ) { return item.n; } ) ) {
			label.appendChild( notes );
			label.appendChild( doc.createTextNode( ' ' + t.withNotes ) );
			dialog.appendChild( label );
			notes.addEventListener( 'change', make );
		}
		dialog.appendChild( el( 'label', { 'for': 'tbe-share-link' }, t.link ) );
		dialog.appendChild( link );
		dialog.appendChild( status );
		var row = el( 'div', { 'class': 'tbe-notebook__row' } );
		row.appendChild( copy );
		row.appendChild( button( t.close, function () { dialog.close(); } ) );
		dialog.appendChild( row );
		show( dialog );
		make();
	}

	/** Open a dialog, and take it away when it closes. */
	function show( dialog ) {
		var from = doc.activeElement;
		dialog.addEventListener( 'close', function () {
			dialog.remove();
			if ( from && from.isConnected ) {
				from.focus();
			}
		} );
		doc.body.appendChild( dialog );
		dialog.showModal();
	}

	/** A question with a yes that is named and a cancel. */
	function ask( question, yes, then ) {
		var dialog = el( 'dialog', { 'class': 'tbe-notebook__dialog', 'aria-labelledby': 'tbe-ask' } );
		var row = el( 'div', { 'class': 'tbe-notebook__row' } );
		dialog.appendChild( el( 'p', { id: 'tbe-ask' }, question ) );
		row.appendChild( button( t.cancel, function () { dialog.close(); } ) );
		row.appendChild( button( yes, function () {
			dialog.close();
			then();
		}, 'tbe-btn--solid' ) );
		dialog.appendChild( row );
		show( dialog );
	}

	/* -------------------------------------------------------------- the notebook */

	/** One saved or shared page: its link, and its note. */
	function entry( item ) {
		var node = el( 'li', { 'class': 'tbe-notebook__item' } );
		var head = el( 'h2', {} );
		head.appendChild( el( 'a', { href: item.p }, item.l ) );
		node.appendChild( head );
		return node;
	}

	function notebook() {
		var root = doc.querySelector( '[data-tbe-notebook]' );
		if ( ! root ) {
			return;
		}
		var picked = '';
		var opened = '';
		var status = el( 'p', { role: 'status', 'class': 'tbe-notebook__status' } );

		/* What was found, and which collection. */
		var bar = el( 'form', { 'class': 'tbe-notebook__bar', role: 'search', 'aria-label': t.find } );
		var find = el( 'input', { type: 'search', id: 'tbe-nb-find', autocomplete: 'off' } );
		var pick = el( 'select', { id: 'tbe-nb-pick' } );
		var tools = el( 'div', { 'class': 'tbe-notebook__row' } );
		var count = el( 'p', { 'class': 'tbe-muted', role: 'status' } );
		var list = el( 'ul', { 'class': 'tbe-notebook__items' } );
		[ [ find, t.find ], [ pick, t.show ] ].forEach( function ( pair ) {
			var field = el( 'p', {} );
			field.appendChild( el( 'label', { 'for': pair[ 0 ].id }, pair[ 1 ] ) );
			field.appendChild( pair[ 0 ] );
			bar.appendChild( field );
		} );
		bar.addEventListener( 'submit', function ( e ) { e.preventDefault(); } );
		find.addEventListener( 'input', draw );
		pick.addEventListener( 'change', function () {
			picked = pick.value;
			status.textContent = '';
			draw();
		} );

		/** Say what was removed, with a way back. */
		function removed( name, before ) {
			status.textContent = fill( t.removed, name ) + ' ';
			status.appendChild( button( t.undo, function () {
				change( function ( data ) { merge( data, before ); } );
				status.textContent = '';
				draw();
				find.focus();
			} ) );
		}

		function drawTools( data ) {
			var chosen = listOf( data, picked );
			tools.textContent = '';
			if ( ! chosen ) {
				return;
			}
			tools.appendChild( button( t.share, function () {
				if ( load().items.some( function ( item ) { return -1 !== item.c.indexOf( chosen.id ); } ) ) {
					shareDialog( chosen );
				} else {
					status.textContent = t.nothingHere;
				}
			}, 'tbe-btn--solid' ) );
			tools.appendChild( button( t.rename, function () {
				var form = el( 'form', { 'class': 'tbe-notebook__new' } );
				var name = el( 'input', { type: 'text', id: 'tbe-nb-name', maxlength: String( LIMIT.name ) } );
				name.value = chosen.n;
				form.appendChild( el( 'label', { 'for': 'tbe-nb-name' }, t.name ) );
				form.appendChild( name );
				form.appendChild( el( 'button', { type: 'submit', 'class': 'tbe-btn tbe-btn--solid' }, t.done ) );
				form.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					change( function ( now ) {
						var mine = listOf( now, chosen.id );
						if ( mine && name.value.trim() ) {
							mine.n = name.value.trim().slice( 0, LIMIT.name );
						}
					} );
					draw();
					pick.focus();
				} );
				tools.textContent = '';
				tools.appendChild( form );
				name.focus();
			} ) );
			tools.appendChild( button( t.deleteList, function () {
				var before = load();
				change( function ( now ) {
					now.lists = now.lists.filter( function ( one ) { return one.id !== chosen.id; } );
				} );
				picked = '';
				draw();
				removed( chosen.n, before );
				status.querySelector( 'button' ).focus();
			} ) );
		}

		function drawItem( item, data ) {
			var node = entry( item );
			var id = 'tbe-nb-' + data.items.indexOf( item );
			var note = el( 'p', { 'class': 'tbe-notebook__note' }, item.n );
			var chips = el( 'p', { 'class': 'tbe-notebook__in' } );
			var row = el( 'div', { 'class': 'tbe-notebook__row' } );
			var isOpen = opened === item.p;
			if ( item.n && ! isOpen ) {
				node.appendChild( note );
			}
			if ( item.c.length ) {
				chips.textContent = item.c.map( function ( one ) { return listOf( data, one ).n; } ).join( ' · ' );
				node.appendChild( chips );
			}
			if ( isOpen ) {
				var box = fields( item.p, id, function () {} );
				box.id = id;
				node.appendChild( box );
			}
			var edit = button( isOpen ? t.done : t.edit, function () {
				opened = isOpen ? '' : item.p;
				draw();
				var again = list.querySelector( '[data-p="' + window.CSS.escape( item.p ) + '"]' );
				if ( again ) {
					again.focus();
				} else {
					find.focus();
				}
			} );
			edit.setAttribute( 'data-p', item.p );
			edit.setAttribute( 'aria-expanded', String( isOpen ) );
			if ( isOpen ) {
				edit.setAttribute( 'aria-controls', id );
			}
			edit.setAttribute( 'aria-label', ( isOpen ? t.done : t.edit ) + ': ' + item.l );
			row.appendChild( edit );
			var remove = button( t.remove, function () {
				var before = load();
				change( function ( now ) { now.items = now.items.filter( function ( one ) { return one.p !== item.p; } ); } );
				draw();
				removed( item.l, before );
				status.querySelector( 'button' ).focus();
			} );
			remove.setAttribute( 'aria-label', t.remove + ': ' + item.l );
			row.appendChild( remove );
			node.appendChild( row );
			return node;
		}

		function draw() {
			var data = load();
			var asked = find.value.trim().toLowerCase();
			if ( 'none' !== picked && ! listOf( data, picked ) ) {
				picked = '';
			}
			pick.textContent = '';
			[ { id: '', n: t.all } ].concat( data.lists, data.lists.length ? [ { id: 'none', n: t.noList } ] : [] ).forEach( function ( one ) {
				pick.appendChild( el( 'option', { value: one.id }, one.n ) );
			} );
			pick.value = picked;
			drawTools( data );

			var found = data.items.filter( function ( item ) {
				var here = ! picked || ( 'none' === picked ? ! item.c.length : -1 !== item.c.indexOf( picked ) );
				return here && ( ! asked || -1 !== ( item.l + ' ' + item.n ).toLowerCase().indexOf( asked ) );
			} ).sort( function ( a, b ) { return b.t - a.t; } );
			list.textContent = '';
			found.forEach( function ( item ) { list.appendChild( drawItem( item, data ) ); } );
			bar.hidden = ! data.items.length && ! data.lists.length;
			var none = data.items.length ? t.noMatch : t.empty;
			count.textContent = found.length ? fill( t.count, found.length ) : none;
			drawPlans( data );
		}

		/* Places in the reading plans. */
		var course = el( 'section', { 'class': 'tbe-notebook__plans', 'aria-labelledby': 'tbe-nb-plans' } );
		function drawPlans( data ) {
			var begun = Object.keys( data.plans ).filter( function ( id ) { return cfg.plans[ id ] && data.plans[ id ].length; } );
			course.textContent = '';
			course.hidden = ! begun.length;
			course.appendChild( el( 'h2', { 'class': 'tbe-ornament', id: 'tbe-nb-plans' }, t.plans ) );
			var ul = el( 'ul', { 'class': 'tbe-hub__list' } );
			begun.forEach( function ( id ) {
				var li = el( 'li', {} );
				li.appendChild( el( 'a', { href: cfg.plans[ id ].url }, cfg.plans[ id ].title ) );
				li.appendChild( doc.createTextNode( ' ' ) );
				li.appendChild( el( 'span', { 'class': 'tbe-muted' }, fill( t.progress, Math.min( data.plans[ id ].length, cfg.plans[ id ].of ), cfg.plans[ id ].of ) ) );
				ul.appendChild( li );
			} );
			course.appendChild( ul );
		}

		/* A copy as a file, and the way back. */
		var keep = el( 'section', { 'class': 'tbe-notebook__keep', 'aria-labelledby': 'tbe-nb-keep' } );
		var file = el( 'input', { type: 'file', accept: '.json,application/json', hidden: '', 'aria-label': t.openCopy } );
		var said = el( 'p', { role: 'status', 'class': 'tbe-notebook__status' } );
		var row = el( 'div', { 'class': 'tbe-notebook__row' } );
		file.addEventListener( 'change', function () {
			if ( ! file.files.length ) {
				return;
			}
			file.files[ 0 ].text().then( function ( text ) {
				var raw = JSON.parse( text );
				if ( ! raw || 1 !== raw.v || ! Array.isArray( raw.items ) ) {
					throw new Error( 'not a notebook' );
				}
				var added = 0;
				var ok = change( function ( data ) { added = merge( data, clean( raw ) ); } );
				draw();
				said.textContent = ok ? fill( t.opened, added ) : t.full;
			} ).catch( function () { said.textContent = t.badFile; } );
			file.value = '';
		} );
		row.appendChild( button( t.saveCopy, function () {
			var url = URL.createObjectURL( new Blob( [ JSON.stringify( load(), null, '\t' ) ], { type: 'application/json' } ) );
			el( 'a', { href: url, download: 'notebook-' + new Date().toISOString().slice( 0, 10 ) + '.json' } ).click();
			window.setTimeout( function () { URL.revokeObjectURL( url ); }, 1000 );
		} ) );
		row.appendChild( button( t.openCopy, function () { file.click(); } ) );
		row.appendChild( button( t.print, function () { window.print(); } ) );
		row.appendChild( button( t.deleteAll, function () {
			ask( t.deleteSure, t.deleteAll, function () {
				window.localStorage.removeItem( KEY );
				picked = '';
				status.textContent = '';
				draw();
				said.textContent = t.deleted;
			} );
		} ) );
		keep.appendChild( el( 'h2', { 'class': 'tbe-ornament', id: 'tbe-nb-keep' }, t.keep ) );
		keep.appendChild( el( 'p', {}, t.keepAbout ) );
		keep.appendChild( row );
		keep.appendChild( file );
		keep.appendChild( said );

		[ bar, tools, status, count, list, course, keep ].forEach( function ( part ) { root.appendChild( part ); } );
		window.addEventListener( 'storage', function () {
			if ( ! opened ) {
				draw();
			}
		} );
		draw();
	}

	/* ------------------------------------------------------------- a shared list */

	function shared() {
		var root = doc.querySelector( '[data-tbe-shared]' );
		var title = doc.querySelector( '[data-tbe-shared-title]' );
		if ( ! root || ! title ) {
			return;
		}
		function draw() {
			root.textContent = '';
			unpack( window.location.hash.slice( 1 ) ).then( function ( got ) {
				var list = el( 'ul', { 'class': 'tbe-notebook__items' } );
				var status = el( 'p', { role: 'status', 'class': 'tbe-notebook__status' } );
				var row = el( 'div', { 'class': 'tbe-notebook__row' } );
				title.textContent = got.n;
				got.items.forEach( function ( item ) {
					var node = entry( item );
					if ( item.n ) {
						node.appendChild( el( 'p', { 'class': 'tbe-notebook__from' }, t.sharedNote ) );
						node.appendChild( el( 'p', { 'class': 'tbe-notebook__note' }, item.n ) );
					}
					list.appendChild( node );
				} );
				row.appendChild( button( t.takeCopy, function () {
					var ok = change( function ( data ) {
						merge( data, {
							lists: [ { id: 'x', n: got.n } ],
							items: got.items.map( function ( item, i ) { return { p: item.p, l: item.l, n: item.n, c: [ 'x' ], t: Date.now() - i }; } ),
							plans: {}
						} );
					} );
					status.textContent = ok ? t.taken + ' ' : t.full;
					if ( ok ) {
						status.appendChild( el( 'a', { href: cfg.home }, t.open ) );
					}
				}, 'tbe-btn--solid' ) );
				[ el( 'p', { 'class': 'tbe-muted' }, fill( t.sharedCount, got.items.length ) ), list, row, status ].forEach( function ( part ) { root.appendChild( part ); } );
			} ).catch( function () {
				title.textContent = t.untitled;
				root.appendChild( el( 'p', { 'class': 'tbe-notice' }, t.sharedEmpty ) );
			} );
		}
		window.addEventListener( 'hashchange', draw );
		draw();
	}

	saveButton();
	plans();
	notebook();
	shared();
}() );
