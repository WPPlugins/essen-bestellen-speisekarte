( function ( wp ) {
	var el = wp.element.createElement;
	var SSR = wp.serverSideRender;
	var be = wp.blockEditor;
	var c = wp.components;
	var t = window.ebskBlocks || {};

	function block( name, controls ) {
		wp.blocks.registerBlockType( name, {
			edit: function ( props ) {
				var a = props.attributes;
				var fields = controls.map( function ( f ) {
					var common = { key: f.key, label: t[ f.label ] || f.label, __nextHasNoMarginBottom: true };
					if ( f.type === 'toggle' ) {
						return el( c.ToggleControl, Object.assign( common, { checked: !! a[ f.key ], onChange: function ( v ) { var n = {}; n[ f.key ] = v; props.setAttributes( n ); } } ) );
					}
					if ( f.type === 'number' ) {
						return el( c.RangeControl, Object.assign( common, { min: 1, max: 10, value: a[ f.key ], onChange: function ( v ) { var n = {}; n[ f.key ] = v || 5; props.setAttributes( n ); } } ) );
					}
					return el( c.TextControl, Object.assign( common, { __next40pxDefaultSize: true, value: a[ f.key ] || '', onChange: function ( v ) { var n = {}; n[ f.key ] = v; props.setAttributes( n ); } } ) );
				} );
				return el(
					'div',
					be.useBlockProps(),
					el( be.InspectorControls, null, el( c.PanelBody, { title: t.display || 'Display' }, fields ) ),
					// Links and buttons inside the preview must not navigate away from the editor.
					el( c.Disabled, null, el( SSR, { block: name, attributes: a } ) )
				);
			},
			save: function () {
				return null;
			},
		} );
	}

	block( 'essen-bestellen/speisekarte', [
		{ key: 'kategorie', label: 'category', type: 'text' },
		{ key: 'bilder', label: 'images', type: 'toggle' },
		{ key: 'filter', label: 'filter', type: 'toggle' },
		{ key: 'navigation', label: 'navigation', type: 'toggle' },
		{ key: 'allergene', label: 'allergens', type: 'toggle' },
		{ key: 'bestellknopf', label: 'button', type: 'toggle' },
	] );
	block( 'essen-bestellen/oeffnungszeiten', [ { key: 'status', label: 'status', type: 'toggle' } ] );
	block( 'essen-bestellen/bestellknopf', [ { key: 'text', label: 'text', type: 'text' } ] );
	block( 'essen-bestellen/bewertungen', [ { key: 'anzahl', label: 'count', type: 'number' } ] );
} )( window.wp );
