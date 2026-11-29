/* Global Quran blocks: "Global Quran Reader" and "Global Quran Verse". Plain JS, no build step. */
( function ( wp, cfg ) {
	'use strict';
	var h = wp.element.createElement;
	var __ = wp.i18n.__;
	var el = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	cfg = cfg || { surahs: [], translations: [], hasKey: false };

	var surahOpts = ( cfg.surahs || [] ).map( function ( s ) { return { value: s.n, label: s.n + '. ' + s.name }; } );
	var trById = {}, trByLabel = {};
	( cfg.translations || [] ).forEach( function ( t ) { trById[ t.id ] = t.label; trByLabel[ t.label ] = t.id; } );
	var trLabels = Object.keys( trByLabel );

	function ayahCount( n ) {
		for ( var i = 0; i < ( cfg.surahs || [] ).length; i++ ) { if ( cfg.surahs[ i ].n === n ) { return cfg.surahs[ i ].ayahs; } }
		return 286;
	}
	var DEFAULT = { value: '', label: __( 'Default (from settings)', 'global-quran' ) };
	var YES_NO = [ DEFAULT, { value: 'yes', label: __( 'Yes', 'global-quran' ) }, { value: 'no', label: __( 'No', 'global-quran' ) } ];

	function noKey() {
		return h( 'div', { className: 'components-placeholder' },
			h( 'p', null, __( 'Global Quran needs an API key before it can show anything.', 'global-quran' ) ),
			h( 'a', { href: cfg.settings, className: 'components-button is-primary' }, __( 'Add your free key', 'global-quran' ) ) );
	}

	function translationField( props ) {
		var ids = props.attributes.translation ? props.attributes.translation.split( ',' ).filter( Boolean ) : [];
		var none = props.attributes.translation === 'none';
		return h( 'div', null,
			h( el.FormTokenField, {
				label: __( 'Translations', 'global-quran' ),
				value: none ? [] : ids.map( function ( i ) { return trById[ i ] || i; } ),
				suggestions: trLabels,
				onChange: function ( tokens ) {
					var out = tokens.map( function ( t ) { return trByLabel[ t ] || null; } ).filter( Boolean );
					props.setAttributes( { translation: out.length ? out.join( ',' ) : undefined } );
				},
				__experimentalShowHowTo: false
			} ),
			h( el.ToggleControl, {
				label: __( 'Arabic only (no translation)', 'global-quran' ),
				checked: none,
				onChange: function ( v ) { props.setAttributes( { translation: v ? 'none' : undefined } ); }
			} ),
			h( 'p', { className: 'components-base-control__help' }, __( 'Empty: uses the translations in your Global Quran settings.', 'global-quran' ) )
		);
	}

	function preview( name, props ) {
		if ( ! cfg.hasKey ) { return noKey(); }
		return h( ServerSideRender, { block: name, attributes: props.attributes, EmptyResponsePlaceholder: function () { return h( 'p', null, __( 'Nothing to show for these settings.', 'global-quran' ) ); } } );
	}

	/* No frame inside wp-admin: the editor shows a note, and the reader itself appears on the page (use the editor's Preview). */
	function readerPlaceholder() {
		if ( ! cfg.hasKey ) { return noKey(); }
		return h( el.Placeholder, {
			icon: 'book-alt',
			label: __( 'Global Quran Reader', 'global-quran' ),
			instructions: __( 'The reader appears here on your published page. Use Preview to see it with these settings.', 'global-quran' )
		} );
	}

	/* ---------- Reader ---------- */
	wp.blocks.registerBlockType( 'globalquran/reader', {
		edit: function ( props ) {
			var a = props.attributes, set = props.setAttributes;
			return h( 'div', useBlockProps(),
				h( InspectorControls, null,
					h( el.PanelBody, { title: __( 'Reader', 'global-quran' ), initialOpen: true },
						h( el.SelectControl, { label: __( 'Opens at', 'global-quran' ), value: a.surah || 0, options: [ { value: 0, label: __( 'Default (from settings)', 'global-quran' ) } ].concat( surahOpts ), onChange: function ( v ) { set( { surah: parseInt( v, 10 ) || undefined } ); } } ),
						a.surah ? h( el.TextControl, { type: 'number', label: __( 'Ayah', 'global-quran' ), value: a.ayah || 1, min: 1, onChange: function ( v ) { set( { ayah: parseInt( v, 10 ) || 1 } ); } } ) : null,
						translationField( props ),
						h( el.SelectControl, { label: __( 'Arabic text', 'global-quran' ), value: a.font || '', options: [ DEFAULT, { value: 'mushaf', label: __( 'Mushaf pages', 'global-quran' ) }, { value: 'amiri', label: 'Amiri Quran' }, { value: 'me', label: 'Me Quran' } ], onChange: function ( v ) { set( { font: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Theme', 'global-quran' ), value: a.theme || '', options: [ DEFAULT, { value: 'day', label: __( 'Day', 'global-quran' ) }, { value: 'night', label: __( 'Night', 'global-quran' ) }, { value: 'auto', label: __( 'Follow the visitor’s device', 'global-quran' ) } ], onChange: function ( v ) { set( { theme: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Surah list', 'global-quran' ), value: a.sidebar || '', options: YES_NO, onChange: function ( v ) { set( { sidebar: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Audio player', 'global-quran' ), value: a.player || '', options: YES_NO, onChange: function ( v ) { set( { player: v || undefined } ); } } ),
						h( el.TextControl, { type: 'number', label: __( 'Height (px)', 'global-quran' ), value: a.height || '', min: 200, onChange: function ( v ) { set( { height: parseInt( v, 10 ) || undefined } ); } } )
					) ),
				readerPlaceholder() );
		},
		save: function () { return null; }
	} );

	/* ---------- Verse ---------- */
	wp.blocks.registerBlockType( 'globalquran/verse', {
		edit: function ( props ) {
			var a = props.attributes, set = props.setAttributes;
			var n = ayahCount( a.surah || 112 );
			return h( 'div', useBlockProps(),
				h( InspectorControls, null,
					h( el.PanelBody, { title: __( 'Verse', 'global-quran' ), initialOpen: true },
						h( el.SelectControl, { label: __( 'Surah', 'global-quran' ), value: a.surah || 112, options: surahOpts.length ? surahOpts : [ { value: 112, label: '112' } ], onChange: function ( v ) { var s = parseInt( v, 10 ); set( { surah: s, from: 1, to: Math.min( ayahCount( s ), 7 ) } ); } } ),
						h( 'div', { style: { display: 'flex', gap: '12px' } },
							h( el.TextControl, { type: 'number', label: __( 'Ayah from', 'global-quran' ), value: a.from || 1, min: 1, max: n, onChange: function ( v ) { var f = Math.max( 1, Math.min( n, parseInt( v, 10 ) || 1 ) ); set( { from: f, to: Math.max( f, a.to || f ) } ); } } ),
							h( el.TextControl, { type: 'number', label: __( 'to', 'global-quran' ), value: a.to || a.from || 1, min: 1, max: n, onChange: function ( v ) { var t = Math.max( 1, Math.min( n, parseInt( v, 10 ) || 1 ) ); set( { to: t, from: Math.min( t, a.from || 1 ) } ); } } ) ),
						translationField( props )
					),
					h( el.PanelBody, { title: __( 'Look', 'global-quran' ), initialOpen: true },
						h( el.SelectControl, { label: __( 'Style', 'global-quran' ), value: a.look || '', options: [ DEFAULT, { value: 'day', label: __( 'Day', 'global-quran' ) }, { value: 'night', label: __( 'Night', 'global-quran' ) }, { value: 'match', label: __( 'Match my theme', 'global-quran' ) } ], onChange: function ( v ) { set( { look: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Arabic font', 'global-quran' ), value: a.font || '', options: [ DEFAULT, { value: 'mushaf', label: __( 'Mushaf (same as the reader)', 'global-quran' ) }, { value: 'amiri', label: 'Amiri Quran' }, { value: 'kfc', label: 'KFC Naskh' }, { value: 'me', label: 'Me Quran' } ], onChange: function ( v ) { set( { font: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Tajweed colours', 'global-quran' ), value: a.tajweed || '', options: YES_NO, onChange: function ( v ) { set( { tajweed: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Arabic size', 'global-quran' ), value: a.size || '', options: [ DEFAULT, { value: 's', label: __( 'Small', 'global-quran' ) }, { value: 'm', label: __( 'Medium', 'global-quran' ) }, { value: 'l', label: __( 'Large', 'global-quran' ) } ], onChange: function ( v ) { set( { size: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Alignment', 'global-quran' ), value: a.align || '', options: [ DEFAULT, { value: 'center', label: __( 'Centre', 'global-quran' ) }, { value: 'start', label: __( 'Start', 'global-quran' ) } ], onChange: function ( v ) { set( { align: v || undefined } ); } } )
					),
					h( el.PanelBody, { title: __( 'Show', 'global-quran' ), initialOpen: false },
						h( el.SelectControl, { label: __( 'Arabic', 'global-quran' ), value: a.arabic || '', options: YES_NO, onChange: function ( v ) { set( { arabic: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Reference', 'global-quran' ), value: a.reference || '', options: YES_NO, onChange: function ( v ) { set( { reference: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( 'Listen button', 'global-quran' ), value: a.listen || '', options: YES_NO, onChange: function ( v ) { set( { listen: v || undefined } ); } } ),
						h( el.SelectControl, { label: __( '“Read in full” link', 'global-quran' ), value: a.link || '', options: YES_NO, onChange: function ( v ) { set( { link: v || undefined } ); } } )
					) ),
				preview( 'globalquran/verse', props ) );
		},
		save: function () { return null; }
	} );
} )( window.wp, window.globalquranBlocks );
