( function () {
	'use strict';
	const form = document.querySelector( '.tbe-publishing-settings' );
	if ( ! form ) return;
	const preview = form.querySelector( '.tbe-publishing-preview' );
	const field = key => form.querySelector( '#tbe-pub-' + key );
	const picker = form.querySelector( '[data-tbe-media]' );
	if ( picker && window.wp && wp.media ) {
		picker.addEventListener( 'click', () => {
			const media = wp.media( { library: { type: 'image' }, multiple: false } );
			media.on( 'select', () => {
				field( 'image_url' ).value = media.state().get( 'selection' ).first().toJSON().url;
				update();
			} );
			media.open();
		} );
	}
	// Only a web address (http or https) is shown; anything else, such as javascript: or data:, gives nothing.
	function safeUrl( value ) {
		try {
			const url = new URL( value, window.location.href );
			return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : '';
		} catch ( e ) {
			return '';
		}
	}
	function update() {
		preview.replaceChildren();
		if ( field( 'symbol' ) ) {
			const image = field( 'type' ).value === 'image';
			preview.append( preview.dataset.sample + ' ' );
			const src = image ? safeUrl( field( 'image_url' ).value ) : '';
			if ( src ) {
				const img = document.createElement( 'img' );
				img.width = img.height = Math.max( 12, Math.min( 32, Number( field( 'image_size_px' ).value ) ) );
				img.alt = '';
				img.src = src;
				preview.append( img );
			} else {
				preview.append( field( 'symbol' ).value.slice( 0, 12 ) || '∎' );
			}
			field( 'placement_selector' ).closest( '.tbe-field' ).hidden = field( 'placement_mode' ).value !== 'selector';
			return;
		}
		const style = field( 'box_style' ).value;
		const title = document.createElement( 'strong' );
		title.textContent = preview.dataset.title;
		preview.append( title, preview.dataset.sample );
		preview.style.borderRadius = form.querySelector( '[name="tbe_citations[sharp_corners]"]' ).checked ? '0' : '';
		preview.style.borderInlineStart = style === 'academic' ? '4px solid #6e1f2e' : '';
		preview.style.background = style === 'minimal' ? 'transparent' : '';
	}
	form.addEventListener( 'input', update );
	update();
}() );
