/**
 * Live editing (0.10.61), for signed-in editors only (inc/live-notes.php).
 *
 * On a chapter: select a block of verses, then highlight it in one of four colours, keep a private note on it, or
 * start a commentary entry for it in the front-end drawer; private notes show in place, with edit, delete and "make public"; each commentary box gets a pencil.
 * On the home page: a form for a new article. Shortcuts for both; "?" lists them. Text is always set with
 * textContent, never as HTML.
 */
( function () {
	'use strict';
	var cfg = window.tbeLive;
	if ( ! cfg || ! window.wp || ! wp.apiFetch ) {
		return;
	}
	var t = cfg.i18n;

	function make( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text !== undefined ) {
			node.textContent = text;
		}
		return node;
	}

	function button( label, cls, onClick ) {
		var b = make( 'button', 'tbe-live__btn' + ( cls ? ' ' + cls : '' ), label );
		b.type = 'button';
		b.addEventListener( 'click', onClick );
		return b;
	}

	function openDrawer( detail ) {
		document.dispatchEvent( new CustomEvent( 'tbe-edit:open', { detail: detail } ) );
	}

	function typing( e ) {
		var el = e.target;
		return el && ( el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test( el.tagName ) || el.closest( '.tbe-edit__drawer, .tbe-live__dialog' ) );
	}

	/* ------------------------------------------------------------------ chapter */

	var verses = cfg.chapter ? document.querySelectorAll( '.tbe-verse[data-v]' ) : [];
	var last = verses.length ? parseInt( verses[ verses.length - 1 ].getAttribute( 'data-v' ), 10 ) : 0;
	var toolbar = null;
	var picked = null;
	var store = {};
	var COLORS = [ 'gold', 'rose', 'sage', 'sky' ];
	var lastColor = 'gold';

	/* Colour the verses of every highlighted note; a later note wins where two overlap. */
	function paint() {
		verses.forEach( function ( v ) {
			COLORS.forEach( function ( c ) { v.classList.remove( 'tbe-hl--' + c ); } );
			v.classList.remove( 'tbe-hl' );
		} );
		Object.keys( store ).map( Number ).sort( function ( a, b ) { return a - b; } ).forEach( function ( id ) {
			var note = store[ id ];
			if ( ! note.color ) {
				return;
			}
			for ( var v = note.vs; v <= note.ve; v++ ) {
				var el = document.getElementById( 'v' + v );
				if ( el ) {
					COLORS.forEach( function ( c ) { el.classList.remove( 'tbe-hl--' + c ); } );
					el.classList.add( 'tbe-hl', 'tbe-hl--' + note.color );
				}
			}
		} );
	}

	function overlaps( note, range ) {
		return note.vs <= range.ve && note.ve >= range.vs;
	}

	/* Highlight a block of verses, or clear it (color ''). Bare highlights under it are replaced; a note with
	   text under it keeps its text and loses its colour when the block is cleared. */
	function highlight( range, color ) {
		hideToolbar();
		var jobs = [];
		Object.keys( store ).forEach( function ( id ) {
			var note = store[ id ];
			if ( ! overlaps( note, range ) ) {
				return;
			}
			if ( ! note.text.trim() ) {
				/* The parts of a bare highlight outside the block keep their colour. */
				var keep = [];
				if ( note.vs < range.vs ) {
					keep.push( [ note.vs, range.vs - 1 ] );
				}
				if ( note.ve > range.ve ) {
					keep.push( [ range.ve + 1, note.ve ] );
				}
				jobs.push( wp.apiFetch( { path: '/tbe/v1/notes/' + note.id, method: 'DELETE' } ).then( function () {
					delete store[ note.id ];
					return Promise.all( keep.map( function ( part ) {
						return wp.apiFetch( { path: '/tbe/v1/notes', method: 'POST', data: { book: cfg.chapter.book, chapter: cfg.chapter.chapter, vs: part[ 0 ], ve: part[ 1 ], text: '', color: note.color } } ).then( function ( saved ) { store[ saved.id ] = saved; } );
					} ) );
				} ) );
			} else if ( ! color && note.color ) {
				jobs.push( wp.apiFetch( { path: '/tbe/v1/notes/' + note.id, method: 'POST', data: { text: note.text, color: '' } } ).then( function ( saved ) { drawNote( saved, document.getElementById( 'ann-' + saved.id ) ); } ) );
			}
		} );
		Promise.all( jobs ).then( function () {
			if ( ! color ) {
				paint();
				return null;
			}
			lastColor = color;
			return wp.apiFetch( { path: '/tbe/v1/notes', method: 'POST', data: { book: cfg.chapter.book, chapter: cfg.chapter.chapter, vs: range.vs, ve: range.ve, text: '', color: color } } ).then( function ( saved ) {
				drawNote( saved );
			} );
		} ).then( function () {
			var sel = window.getSelection();
			if ( sel ) {
				sel.removeAllRanges();
			}
		} ).catch( function () { flash( t.failed ); } );
	}

	function swatches( current, onPick, withClear ) {
		var row = make( 'span', 'tbe-live__swatches' );
		row.setAttribute( 'role', 'group' );
		row.setAttribute( 'aria-label', t.highlight );
		COLORS.forEach( function ( c ) {
			var b = button( '', 'tbe-live__swatch tbe-live__swatch--' + c + ( current === c ? ' is-on' : '' ), function () { onPick( c, b ); } );
			b.setAttribute( 'aria-label', t.highlight + ': ' + t.colors[ c ] );
			b.title = t.colors[ c ];
			b.setAttribute( 'data-color', c );
			row.appendChild( b );
		} );
		var none = button( '', 'tbe-live__swatch tbe-live__swatch--none' + ( withClear || current ? '' : ' is-on' ), function () { onPick( '', none ); } );
		none.setAttribute( 'aria-label', withClear ? t.clear : t.noColor );
		none.title = withClear ? t.clear : t.noColor;
		none.setAttribute( 'data-color', '' );
		row.appendChild( none );
		return row;
	}

	function verseOf( node ) {
		var el = node && ( node.nodeType === 1 ? node : node.parentElement );
		el = el && el.closest( '.tbe-verse[data-v]' );
		return el ? parseInt( el.getAttribute( 'data-v' ), 10 ) : 0;
	}

	function selection() {
		var sel = window.getSelection();
		if ( ! sel || sel.isCollapsed || ! sel.rangeCount ) {
			return null;
		}
		var a = verseOf( sel.anchorNode ), b = verseOf( sel.focusNode );
		if ( ! a && ! b ) {
			return null;
		}
		a = a || b;
		b = b || a;
		return { vs: Math.min( a, b ), ve: Math.max( a, b ), rect: sel.getRangeAt( 0 ).getBoundingClientRect() };
	}

	function label( vs, ve ) {
		return cfg.label + ':' + vs + ( ve > vs ? '–' + ve : '' );
	}

	function hideToolbar() {
		if ( toolbar ) {
			toolbar.hidden = true;
		}
	}

	function showToolbar( range ) {
		if ( ! toolbar ) {
			toolbar = make( 'div', 'tbe-live__toolbar' );
			toolbar.setAttribute( 'role', 'toolbar' );
			toolbar.setAttribute( 'aria-label', t.noteOn );
			toolbar.appendChild( make( 'span', 'tbe-live__range' ) );
			toolbar.appendChild( swatches( '', function ( c ) { highlight( picked, c ); }, true ) );
			toolbar.appendChild( button( t.private, 'tbe-live__btn--primary', function () { noteForm( picked ); } ) );
			if ( cfg.commentary ) {
				toolbar.appendChild( button( t.commentary, '', function () { commentaryFor( picked ); } ) );
			}
			document.body.appendChild( toolbar );
		}
		picked = range;
		toolbar.firstChild.textContent = label( range.vs, range.ve );
		toolbar.hidden = false;
		var top = window.scrollY + range.rect.top - toolbar.offsetHeight - 8;
		var left = window.scrollX + range.rect.left + range.rect.width / 2 - toolbar.offsetWidth / 2;
		toolbar.style.top = Math.max( window.scrollY + 8, top ) + 'px';
		toolbar.style.left = Math.max( 8, Math.min( left, document.documentElement.clientWidth - toolbar.offsetWidth - 8 ) ) + 'px';
	}

	function commentaryFor( range ) {
		hideToolbar();
		openDrawer( { passage: label( range.vs, range.ve ) } );
	}

	function mark( vs, ve, on ) {
		for ( var v = vs; v <= ve; v++ ) {
			var el = document.getElementById( 'v' + v );
			if ( el ) {
				el.classList.toggle( 'is-target', on );
			}
		}
	}

	/* A private note, drawn just before its first verse. */
	function drawNote( note, replace ) {
		store[ note.id ] = note;
		paint();
		if ( ! note.text.trim() ) {
			if ( replace ) {
				replace.remove();
			}
			return null;
		}
		var box = make( 'aside', 'tbe-ann' + ( note.color ? ' tbe-ann--' + note.color : '' ) );
		box.id = 'ann-' + note.id;
		box.tabIndex = -1;
		box.setAttribute( 'data-vs', note.vs );
		box.setAttribute( 'data-ve', note.ve );
		var head = make( 'p', 'tbe-ann__head' );
		head.appendChild( make( 'span', 'tbe-ann__ref', note.label ) );
		head.appendChild( make( 'span', 'tbe-ann__who', t.onlyYou ) );
		box.appendChild( head );
		var body = make( 'div', 'tbe-ann__body' );
		note.text.split( /\n\s*\n/ ).forEach( function ( para ) {
			body.appendChild( make( 'p', '', para ) );
		} );
		box.appendChild( body );
		var actions = make( 'p', 'tbe-ann__actions' );
		actions.appendChild( button( t.edit, '', function () { noteForm( note, box ); } ) );
		actions.appendChild( button( t.delete, '', function () { removeNote( note, box ); } ) );
		if ( cfg.commentary ) {
			actions.appendChild( note.promoted
				? make( 'span', 'tbe-ann__done', t.promoted )
				: button( t.promote, '', function () { promote( note, box ); } ) );
		}
		box.appendChild( actions );
		box.addEventListener( 'mouseenter', function () { mark( note.vs, note.ve, true ); } );
		box.addEventListener( 'mouseleave', function () { mark( note.vs, note.ve, false ); } );
		if ( replace ) {
			replace.replaceWith( box );
		} else {
			var verse = document.getElementById( 'v' + note.vs );
			if ( verse ) {
				verse.parentNode.insertBefore( box, verse );
			}
		}
		return box;
	}

	/* The form, for a new note (range) or an existing one (note, box). */
	function noteForm( note, box ) {
		if ( ! note ) {
			return;
		}
		hideToolbar();
		var form = make( 'form', 'tbe-ann tbe-ann--form' );
		form.setAttribute( 'aria-label', t.private );
		var head = make( 'p', 'tbe-ann__head' );
		head.appendChild( make( 'span', 'tbe-ann__ref', t.private ) );
		head.appendChild( make( 'span', 'tbe-ann__who', t.onlyYou ) );
		form.appendChild( head );
		var range = make( 'p', 'tbe-ann__range' );
		var from = make( 'input' ), to = make( 'input' );
		[ from, to ].forEach( function ( input, i ) {
			input.type = 'number';
			input.min = 1;
			input.max = last || 200;
			input.value = i ? note.ve : note.vs;
			input.setAttribute( 'aria-label', i ? t.to : t.verses );
		} );
		range.appendChild( make( 'span', '', t.verses + ' ' ) );
		range.appendChild( from );
		range.appendChild( make( 'span', '', ' ' + t.to + ' ' ) );
		range.appendChild( to );
		form.appendChild( range );
		var color = note.color || '';
		var colorRow = make( 'p', 'tbe-ann__range' );
		colorRow.appendChild( make( 'span', '', t.highlight + ' ' ) );
		colorRow.appendChild( swatches( color, function ( c, b ) {
			color = c;
			colorRow.querySelectorAll( '.tbe-live__swatch' ).forEach( function ( s ) { s.classList.toggle( 'is-on', s === b ); } );
		}, false ) );
		form.appendChild( colorRow );
		var text = make( 'textarea' );
		text.rows = 4;
		text.placeholder = t.placeholder;
		text.value = note.text || '';
		text.setAttribute( 'aria-label', t.private );
		form.appendChild( text );
		var status = make( 'span', 'tbe-live__status' );
		status.setAttribute( 'aria-live', 'polite' );
		var actions = make( 'p', 'tbe-ann__actions' );
		var save = make( 'button', 'tbe-live__btn tbe-live__btn--primary', t.save );
		save.type = 'submit';
		actions.appendChild( save );
		actions.appendChild( button( t.cancel, '', cancel ) );
		actions.appendChild( status );
		form.appendChild( actions );

		function cancel() {
			if ( box ) {
				form.replaceWith( box );
			} else {
				form.remove();
			}
		}
		form.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				cancel();
			} else if ( e.key === 'Enter' && ( e.metaKey || e.ctrlKey ) ) {
				e.preventDefault();
				form.requestSubmit();
			}
		} );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! text.value.trim() && ! color ) {
				status.textContent = t.empty;
				return;
			}
			save.disabled = true;
			status.textContent = t.saving;
			var data = { text: text.value, color: color, vs: parseInt( from.value, 10 ), ve: parseInt( to.value, 10 ) };
			var req = note.id
				? { path: '/tbe/v1/notes/' + note.id, method: 'POST', data: data }
				: { path: '/tbe/v1/notes', method: 'POST', data: Object.assign( { book: cfg.chapter.book, chapter: cfg.chapter.chapter }, data ) };
			wp.apiFetch( req ).then( function ( saved ) {
				form.remove();
				if ( box ) {
					box.remove();
				}
				var drawn = drawNote( saved );
				if ( drawn ) {
					drawn.focus();
				}
			} ).catch( function ( err ) {
				save.disabled = false;
				status.textContent = ( err && err.message ) || t.failed;
			} );
		} );

		if ( box ) {
			box.replaceWith( form );
		} else {
			var verse = document.getElementById( 'v' + note.vs );
			if ( ! verse ) {
				return;
			}
			verse.parentNode.insertBefore( form, verse );
		}
		text.focus();
	}

	function removeNote( note, box ) {
		if ( ! window.confirm( t.confirmDel ) ) {
			return;
		}
		wp.apiFetch( { path: '/tbe/v1/notes/' + note.id, method: 'DELETE' } ).then( function () {
			mark( note.vs, note.ve, false );
			delete store[ note.id ];
			paint();
			box.remove();
		} ).catch( function () { window.alert( t.failed ); } );
	}

	function promote( note, box ) {
		wp.apiFetch( { path: '/tbe/v1/notes/' + note.id + '/promote', method: 'POST' } ).then( function ( res ) {
			note.promoted = res.commentary;
			drawNote( note, box );
			openDrawer( { id: res.commentary } );
		} ).catch( function () { window.alert( t.failed ); } );
	}

	/* A pencil on each commentary box, which opens the note in the drawer. */
	function pencils() {
		if ( ! cfg.editOthers || ! cfg.commentary ) {
			return;
		}
		document.querySelectorAll( '.tbe-box[id^="note-"]' ).forEach( function ( box ) {
			var id = parseInt( box.id.slice( 5 ), 10 );
			var summary = box.querySelector( 'summary' );
			if ( ! id || ! summary ) {
				return;
			}
			var pen = button( '', 'tbe-live__pen', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				openDrawer( { id: id } );
			} );
			pen.setAttribute( 'aria-label', t.editNote );
			pen.title = t.editNote;
			summary.appendChild( pen );
		} );
	}

	/* The note to act on: the one in focus, else the open one, else the first one in view. */
	var notes = function () {
		return Array.prototype.slice.call( document.querySelectorAll( '.tbe-box, .tbe-ann:not(.tbe-ann--form)' ) );
	};
	var current = null;

	function step( dir ) {
		var all = notes();
		if ( ! all.length ) {
			return;
		}
		var i = all.indexOf( current );
		if ( i < 0 ) {
			i = dir > 0 ? -1 : all.length;
			for ( var k = 0; k < all.length; k++ ) {
				if ( all[ k ].getBoundingClientRect().top > 80 ) {
					i = dir > 0 ? k - 1 : k;
					break;
				}
			}
		}
		current = all[ Math.max( 0, Math.min( all.length - 1, i + dir ) ) ];
		if ( current.tagName === 'DETAILS' ) {
			current.open = true;
			var summary = current.querySelector( 'summary' );
			if ( summary ) {
				summary.focus();
			}
		} else {
			current.focus();
		}
		current.scrollIntoView( { block: 'center', behavior: 'smooth' } );
	}

	function editCurrent() {
		var box = current && document.body.contains( current ) ? current : document.querySelector( '.tbe-box.is-active, .tbe-ann:focus-within' );
		if ( ! box ) {
			return;
		}
		if ( box.classList.contains( 'tbe-ann' ) ) {
			var edit = box.querySelector( '.tbe-ann__actions .tbe-live__btn' );
			if ( edit ) {
				edit.click();
			}
		} else if ( cfg.editOthers && /^note-\d+$/.test( box.id ) ) {
			openDrawer( { id: parseInt( box.id.slice( 5 ), 10 ) } );
		}
	}

	function fromSelection( then ) {
		var range = selection();
		if ( range ) {
			then( range );
		} else {
			flash( t.select );
		}
	}

	if ( cfg.chapter && verses.length ) {
		document.addEventListener( 'mouseup', function ( e ) {
			if ( toolbar && toolbar.contains( e.target ) ) {
				return;
			}
			window.setTimeout( function () {
				var range = selection();
				if ( range ) {
					showToolbar( range );
				} else {
					hideToolbar();
				}
			}, 0 );
		} );
		document.addEventListener( 'selectionchange', function () {
			if ( toolbar && ! toolbar.hidden && ! selection() ) {
				window.setTimeout( function () {
					if ( ! selection() ) {
						hideToolbar();
					}
				}, 200 );
			}
		} );
		/* Touch: a selection made with the handles ends without a mouseup. */
		document.addEventListener( 'touchend', function () {
			window.setTimeout( function () {
				var range = selection();
				if ( range ) {
					showToolbar( range );
				}
			}, 350 );
		} );
		wp.apiFetch( { path: '/tbe/v1/notes?book=' + encodeURIComponent( cfg.chapter.book ) + '&chapter=' + cfg.chapter.chapter } ).then( function ( list ) {
			list.forEach( function ( note ) { drawNote( note ); } );
		} ).catch( function () {} );
		pencils();
	}

	/* ------------------------------------------------------------------ article */

	var article = null;

	function articleForm() {
		if ( article ) {
			article.hidden = false;
			article.querySelector( 'input' ).focus();
			return;
		}
		article = make( 'form', 'tbe-live__dialog tbe-article' );
		article.setAttribute( 'role', 'dialog' );
		article.setAttribute( 'aria-label', t.newArticle );
		var bar = make( 'div', 'tbe-article__bar' );
		bar.appendChild( make( 'strong', 'tbe-article__heading', t.newArticle ) );
		bar.appendChild( button( t.close, '', close ) );
		article.appendChild( bar );

		function field( name, input, hint ) {
			var wrap = make( 'label', 'tbe-article__field' );
			wrap.appendChild( make( 'span', 'tbe-article__label', name ) );
			wrap.appendChild( input );
			if ( hint ) {
				wrap.appendChild( make( 'span', 'tbe-article__hint', hint ) );
			}
			article.appendChild( wrap );
			return input;
		}
		var title = field( t.title, make( 'input' ) );
		title.type = 'text';
		var text = field( t.text, make( 'textarea' ), t.textHint );
		text.rows = 10;
		var tags = field( t.tags, make( 'input' ), t.tagsHint );
		tags.type = 'text';
		tags.setAttribute( 'list', 'tbe-article-tags' );
		tags.autocomplete = 'off';
		var list = make( 'datalist' );
		list.id = 'tbe-article-tags';
		article.appendChild( list );
		var status = make( 'p', 'tbe-live__status' );
		status.setAttribute( 'aria-live', 'polite' );
		var actions = make( 'p', 'tbe-article__actions' );
		var draft = button( t.draft, '', function () { send( 'draft' ); } );
		actions.appendChild( draft );
		var pub = cfg.publish ? button( t.publishBtn, 'tbe-live__btn--primary', function () { send( 'publish' ); } ) : null;
		if ( pub ) {
			actions.appendChild( pub );
		}
		article.appendChild( actions );
		article.appendChild( status );

		/* Tag suggestions from the site's own tags, for the word being typed. */
		var timer = 0;
		tags.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			var word = tags.value.split( ',' ).pop().trim().toLowerCase();
			if ( word.length < 2 ) {
				return;
			}
			timer = window.setTimeout( function () {
				wp.apiFetch( { path: '/wp/v2/tags?per_page=8&_fields=name&search=' + encodeURIComponent( word ) } ).then( function ( found ) {
					var head = tags.value.split( ',' ).slice( 0, -1 ).map( function ( s ) { return s.trim(); } ).filter( Boolean );
					list.textContent = '';
					found.forEach( function ( tag ) {
						var opt = make( 'option' );
						opt.value = head.concat( tag.name.toLowerCase() ).join( ', ' );
						list.appendChild( opt );
					} );
				} ).catch( function () {} );
			}, 250 );
		} );

		function clean() {
			var out = [];
			tags.value.split( ',' ).forEach( function ( tag ) {
				tag = tag.trim().toLowerCase();
				if ( tag && out.indexOf( tag ) < 0 ) {
					out.push( tag );
				}
			} );
			return out.slice( 0, 6 );
		}

		function send( state ) {
			if ( ! title.value.trim() || ! text.value.trim() ) {
				status.textContent = t.needTitle;
				return;
			}
			draft.disabled = true;
			if ( pub ) {
				pub.disabled = true;
			}
			status.textContent = t.saving;
			wp.apiFetch( { path: '/tbe/v1/article', method: 'POST', data: { title: title.value, text: text.value, tags: clean(), status: state } } ).then( function ( res ) {
				status.textContent = ( res.status === 'publish' ? t.isLive : t.isDraft ) + ' ';
				var view = make( 'a', '', t.view );
				view.href = res.link;
				status.appendChild( view );
				if ( res.edit ) {
					status.appendChild( document.createTextNode( ' · ' ) );
					var edit = make( 'a', '', t.fullEditor );
					edit.href = res.edit;
					status.appendChild( edit );
				}
				title.value = '';
				text.value = '';
				tags.value = '';
				draft.disabled = false;
				if ( pub ) {
					pub.disabled = false;
				}
			} ).catch( function ( err ) {
				status.textContent = ( err && err.message ) || t.failed;
				draft.disabled = false;
				if ( pub ) {
					pub.disabled = false;
				}
			} );
		}

		function close() {
			article.hidden = true;
		}
		article.addEventListener( 'submit', function ( e ) { e.preventDefault(); } );
		article.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				close();
			} else if ( e.key === 'Enter' && ( e.metaKey || e.ctrlKey ) ) {
				e.preventDefault();
				send( 'draft' );
			}
		} );
		document.body.appendChild( article );
		title.focus();
	}

	if ( cfg.article ) {
		var open = button( t.newArticle, 'tbe-live__open', articleForm );
		document.body.appendChild( open );
	}

	/* ------------------------------------------------------------------ shortcuts */

	var help = null;
	var hint = null;

	function flash( message ) {
		if ( ! hint ) {
			hint = make( 'p', 'tbe-live__flash' );
			hint.setAttribute( 'role', 'status' );
			document.body.appendChild( hint );
		}
		hint.textContent = message;
		hint.hidden = false;
		window.clearTimeout( hint.timer );
		hint.timer = window.setTimeout( function () { hint.hidden = true; }, 2500 );
	}

	function showHelp() {
		if ( help ) {
			help.hidden = ! help.hidden;
			return;
		}
		help = make( 'div', 'tbe-live__dialog tbe-keys' );
		help.setAttribute( 'role', 'dialog' );
		help.setAttribute( 'aria-label', t.keys );
		help.appendChild( make( 'strong', 'tbe-article__heading', t.keys ) );
		var rows = cfg.chapter
			? [ [ 'h', t.kHigh ], [ 'n', t.kNote ], [ 'c', t.kComm ], [ 'e', t.kEdit ], [ 'j', t.kNext ], [ 'k', t.kPrev ] ]
			: [ [ 'a', t.kArticle ] ];
		rows.push( [ 'Esc', t.kEsc ], [ '?', t.kHelp ] );
		var dl = make( 'dl' );
		rows.forEach( function ( row ) {
			var dt = make( 'dt' );
			dt.appendChild( make( 'kbd', '', row[ 0 ] ) );
			dl.appendChild( dt );
			dl.appendChild( make( 'dd', '', row[ 1 ] ) );
		} );
		help.appendChild( dl );
		help.appendChild( button( t.close, '', function () { help.hidden = true; } ) );
		document.body.appendChild( help );
	}

	if ( cfg.shortcuts ) {
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.defaultPrevented || e.metaKey || e.ctrlKey || e.altKey || typing( e ) ) {
				if ( e.key === 'Escape' && help && ! help.hidden ) {
					help.hidden = true;
				}
				return;
			}
			var key = e.key;
			var done = true;
			if ( key === '?' ) {
				showHelp();
			} else if ( key === 'Escape' ) {
				hideToolbar();
				if ( help ) {
					help.hidden = true;
				}
				done = false;
			} else if ( cfg.chapter && key === 'h' ) {
				fromSelection( function ( range ) { highlight( range, lastColor ); } );
			} else if ( cfg.chapter && key === 'n' ) {
				fromSelection( noteForm );
			} else if ( cfg.chapter && key === 'c' && cfg.commentary ) {
				fromSelection( commentaryFor );
			} else if ( cfg.chapter && key === 'e' ) {
				editCurrent();
			} else if ( cfg.chapter && key === 'j' ) {
				step( 1 );
			} else if ( cfg.chapter && key === 'k' ) {
				step( -1 );
			} else if ( cfg.article && key === 'a' ) {
				articleForm();
			} else {
				done = false;
			}
			if ( done ) {
				e.preventDefault();
			}
		} );
		document.addEventListener( 'focusin', function ( e ) {
			var box = e.target.closest && e.target.closest( '.tbe-box, .tbe-ann' );
			if ( box ) {
				current = box;
			}
		} );
	}
}() );
