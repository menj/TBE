/* Dynamic blocks for the WordPress editor and the TBE commentary drawer. */
( function ( config ) {
	'use strict';
	if ( ! config || ! window.wp || ! wp.blocks || ! wp.blockEditor ) return;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;
	const { __ } = wp.i18n;
	const formats = Object.entries( config.formats ).map( ( [ value, label ] ) => ( { value, label } ) );

	function Citation( { attributes, setAttributes } ) {
		const field = ( component, key, label, options ) => el( component, {
			key, label, options,
			[ component === ToggleControl ? 'checked' : 'value' ]: attributes[ key ],
			onChange: value => setAttributes( { [ key ]: value } ),
		} );
		const box = attributes.mode === 'box';
		const inline = attributes.mode === 'inline';
		const controls = el( InspectorControls, {},
			el( PanelBody, { title: __( 'Citation', 'tbe-child' ) },
				field( SelectControl, 'mode', __( 'Display', 'tbe-child' ), [
					{ value: 'box', label: __( 'Citation box', 'tbe-child' ) },
					{ value: 'inline', label: __( 'Inline reference', 'tbe-child' ) },
					{ value: 'bibliography', label: __( 'Bibliography entry', 'tbe-child' ) },
				] ),
				field( SelectControl, 'citationStyle', __( 'Citation style', 'tbe-child' ), formats ),
				field( TextControl, 'customAuthor', __( 'Author override', 'tbe-child' ) ),
				inline && field( TextControl, 'page', __( 'Page number', 'tbe-child' ) ),
				inline && field( ToggleControl, 'showLink', __( 'Link reference', 'tbe-child' ) ),
				box && field( ToggleControl, 'showCopy', __( 'Copy button', 'tbe-child' ) ),
				box && field( ToggleControl, 'showExport', __( 'Downloads', 'tbe-child' ) ),
				box && field( ToggleControl, 'showToggle', __( 'Collapsible box', 'tbe-child' ) ),
				field( TextControl, 'formats', __( 'Include styles (apa, mla, ieee)', 'tbe-child' ) ),
				field( TextControl, 'excludeFormats', __( 'Exclude styles (comma separated)', 'tbe-child' ) )
			)
		);
		const preview = wp.serverSideRender?.ServerSideRender || wp.serverSideRender;
		const label = __( 'Cite this article', 'tbe-child' ) + ' · ' + config.formats[ attributes.citationStyle ];
		return el( Fragment, {}, controls, el( 'div', useBlockProps(),
			preview && ! window.tbeEdit ? el( preview, { block: config.blocks.citations.name, attributes, EmptyResponsePlaceholder: () => label } ) : label
		) );
	}

	function Mark() {
		return el( 'div', useBlockProps(), config.mark + ' ' + __( 'Closing mark', 'tbe-child' ) );
	}

	Object.entries( config.blocks ).forEach( ( [ key, block ] ) => {
		const cite = key === 'citations';
		[ block.name, block.previous ].filter( Boolean ).forEach( name => {
			if ( wp.blocks.getBlockType( name ) ) return;
			wp.blocks.registerBlockType( name, {
				apiVersion: 3,
				title: cite ? __( 'Citation', 'tbe-child' ) : __( 'Closing mark', 'tbe-child' ),
				category: 'text', icon: cite ? 'editor-quote' : 'editor-paragraph',
				attributes: block.attributes,
				supports: { html: false, inserter: name === block.name },
				edit: cite ? Citation : Mark,
				save: () => null,
			} );
		} );
	} );
}( window.tbePublishing ) );
