/* Article citations. The first format is readable before the controls initialise. */
( function () {
	'use strict';

	function download( type, record ) {
		const { title, authors, site, issued, url, language, id } = record;
		const year = issued.slice( 0, 4 );
		const key = 'TBE' + year + '-' + id;
		const xml = value => value.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
		const tex = value => value.replace( /[\\{}%&#_$]/g, c => c === '\\' ? '\\textbackslash{}' : '\\' + c );
		const today = new Date();
		const quote = JSON.stringify;
		let text, extension, mime = 'text/plain';
		switch ( type ) {
			case 'bibtex':
				text = '@misc{' + key + ',\n  title = {' + tex( title ) + '},\n  author = {' + authors.map( tex ).join( ' and ' ) + '},\n  howpublished = {' + tex( site ) + '},\n  year = {' + year + '},\n  url = {' + tex( url ) + '}\n}\n';
				extension = 'bib';
				break;
			case 'ris':
				text = [ 'TY  - ELEC', 'TI  - ' + title, ...authors.map( a => 'AU  - ' + a ), 'T2  - ' + site, 'PY  - ' + year, 'UR  - ' + url, 'ER  - ', '' ].join( '\r\n' );
				extension = 'ris';
				break;
			case 'endnote':
				text = [ '%0 Web Page', '%T ' + title, ...authors.map( a => '%A ' + a ), '%B ' + site, '%D ' + year, '%U ' + url, '' ].join( '\n' );
				extension = 'enw';
				break;
			case 'csl-json':
				text = JSON.stringify( [ {
					id: key, type: 'webpage', title, author: authors.map( literal => ( { literal } ) ),
					'container-title': site, URL: url, language,
					issued: { 'date-parts': [ issued.split( '-' ).map( Number ) ] },
					accessed: { 'date-parts': [ [ today.getFullYear(), today.getMonth() + 1, today.getDate() ] ] },
				} ], null, 2 );
				extension = 'json';
				mime = 'application/json';
				break;
			case 'cff':
				text = [ 'cff-version: 1.2.0', 'message: "Please cite this article as follows."', 'title: ' + quote( title ), 'authors:', ...authors.map( a => '  - name: ' + quote( a ) ), 'date-released: ' + issued, 'url: ' + quote( url ), 'preferred-citation:', '  type: website', '  title: ' + quote( title ), '  authors:', ...authors.map( a => '    - name: ' + quote( a ) ), '  url: ' + quote( url ), '  year: ' + year, '' ].join( '\n' );
				extension = 'cff';
				break;
			case 'dublin-core':
				text = [ '<?xml version="1.0" encoding="UTF-8"?>', '<metadata xmlns:dc="http://purl.org/dc/elements/1.1/">',
					'<dc:title>' + xml( title ) + '</dc:title>', ...authors.map( a => '<dc:creator>' + xml( a ) + '</dc:creator>' ),
					'<dc:publisher>' + xml( site ) + '</dc:publisher>', '<dc:date>' + issued + '</dc:date>',
					'<dc:identifier>' + xml( url ) + '</dc:identifier>', '<dc:language>' + xml( language ) + '</dc:language>',
					'<dc:type>Text</dc:type>', '<dc:format>text/html</dc:format>', '</metadata>' ].join( '\n' );
				extension = 'xml';
				mime = 'application/xml';
				break;
			default: return;
		}
		const link = document.createElement( 'a' );
		link.href = URL.createObjectURL( new Blob( [ text ], { type: mime + ';charset=utf-8' } ) );
		link.download = 'citation-' + id + '.' + extension;
		document.body.append( link );
		link.click();
		link.remove();
		setTimeout( () => URL.revokeObjectURL( link.href ), 30000 );
	}

	async function copyText( node ) {
		try {
			await navigator.clipboard.writeText( node.textContent );
			return true;
		} catch {
			const selection = window.getSelection();
			const range = document.createRange();
			range.selectNodeContents( node );
			selection.removeAllRanges();
			selection.addRange( range );
			try {
				if ( document.execCommand( 'copy' ) ) {
					selection.removeAllRanges();
					return true;
				}
			} catch { /* Leave the citation selected for a manual copy. */ }
			return false;
		}
	}

	function init( box ) {
		const data = JSON.parse( box.dataset.record );
		const controls = Array.from( box.querySelectorAll( '[data-format]' ) );
		const version = box.querySelector( '[data-style]' );
		const status = box.querySelector( '[role="status"]' );
		const count = ( event, format ) => {
			const config = window.tbeCitationCounts;
			if ( ! config || navigator.globalPrivacyControl || navigator.doNotTrack === '1' ) return;
			const body = new URLSearchParams( { action: 'tbe_citation_count', nonce: config.nonce, event, format, post_id: data.id } );
			fetch( config.endpoint, { method: 'POST', credentials: 'same-origin', body, keepalive: true } ).catch( () => {} );
		};
		function pick( format ) {
			box.dataset.selected = format;
			status.textContent = '';
			const template = window.tbeCitationTemplates[ format ];
			if ( ! template ) return;
			version.dataset.style = format;
			version.replaceChildren();
			// Only template tags are markup. Post fields always become text nodes.
			let target = version;
			for ( const part of template.split( /(<\/?em>|\{[a-z_]+\})/g ) ) {
				if ( part === '<em>' ) {
					target = document.createElement( 'em' );
					version.append( target );
				} else if ( part === '</em>' ) {
					target = version;
				} else if ( part === '{permalink}' ) {
					const link = document.createElement( 'a' );
					link.href = data.url;
					link.textContent = data.url;
					target.append( link );
				} else if ( Object.prototype.hasOwnProperty.call( data.tokens, part ) ) {
					const text = data.tokens[ part ];
					target.append( format === 'wikipedia' ? text.replace( /\|/g, '{{!}}' ) : text );
				} else {
					target.append( part.replace( /&lt;/g, '<' ).replace( /&gt;/g, '>' ) );
				}
			}
			controls.forEach( button => {
				const active = button.dataset.format === format;
				const tab = button.getAttribute( 'role' ) === 'tab';
				button.setAttribute( tab ? 'aria-selected' : 'aria-pressed', String( active ) );
				if ( tab ) button.tabIndex = active ? 0 : -1;
			} );
			count( 'view', format );
		}
		controls.forEach( ( button, index ) => {
			button.addEventListener( 'click', () => pick( button.dataset.format ) );
			if ( button.getAttribute( 'role' ) !== 'tab' ) return;
			button.addEventListener( 'keydown', e => {
				const n = controls.length;
				const next = { ArrowRight: ( index + 1 ) % n, ArrowLeft: ( index + n - 1 ) % n, Home: 0, End: n - 1 }[ e.key ];
				if ( ! Number.isInteger( next ) ) return;
				e.preventDefault();
				controls[ next ].focus();
				controls[ next ].click();
			} );
		} );
		box.querySelector( '[data-picker]' )?.addEventListener( 'change', e => pick( e.target.value ) );
		box.querySelector( '[data-copy]' )?.addEventListener( 'click', async () => {
			const format = version.dataset.style;
			const ok = await copyText( version );
			status.textContent = ok ? status.dataset.copied : status.dataset.failed;
			if ( ok ) count( 'copy', format );
		} );
		box.querySelector( '[data-export]' )?.addEventListener( 'change', e => {
			const format = e.target.value;
			if ( ! format ) return;
			download( format, data );
			count( 'export', format );
			e.target.value = '';
		} );
		box.querySelectorAll( '[data-picker], .tbe-citation__formats, .tbe-citation__actions' ).forEach( el => { el.hidden = false; } );
		if ( box.matches( 'details' ) ) {
			box.addEventListener( 'toggle', () => { if ( box.open ) count( 'view', box.dataset.selected ); } );
		} else {
			count( 'view', box.dataset.selected );
		}
	}
	document.querySelectorAll( '.tbe-citation[data-record]' ).forEach( init );
}() );
