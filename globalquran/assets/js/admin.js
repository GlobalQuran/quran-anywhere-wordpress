/* Global Quran settings screen: key check, translation picker, previews. */
( function () {
	'use strict';
	var C = window.globalquranAdmin || {};
	var OPT = 'globalquran_settings';
	var I = C.i18n || {};

	function $( sel, root ) { return ( root || document ).querySelector( sel ); }
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }
	function field( name ) { return $( '[name="' + OPT + '[' + name + ']"]' ); }
	function val( name, fallback ) {
		var els = $$( '[name="' + OPT + '[' + name + ']"]' );
		if ( ! els.length ) { return fallback; }
		var first = els[ 0 ];
		if ( first.type === 'radio' ) {
			var on = els.filter( function ( e ) { return e.checked; } )[ 0 ];
			return on ? on.value : fallback;
		}
		if ( first.type === 'checkbox' ) { return first.checked ? 1 : 0; }
		return first.value;
	}
	function trIds( name, fallback ) {
		var box = $( '.gq-trpicker[data-name="' + OPT + '[' + name + ']"]' );
		if ( ! box ) { return fallback; }
		return $$( '.gq-chip', box ).map( function ( c ) { return c.getAttribute( 'data-id' ); } );
	}
	function debounce( fn, ms ) {
		var t;
		return function () { clearTimeout( t ); t = setTimeout( fn, ms ); };
	}

	/* ---------- API key ---------- */
	$$( '.gq-verify' ).forEach( function ( btn ) {
		var wrap = btn.closest( '.gq-keyrow' ).parentNode;
		var input = $( '.gq-keyin', wrap );
		var msg = $( '.gq-keymsg', wrap );
		function say( cls, text ) { msg.innerHTML = '<div class="gq-msg ' + cls + '"></div>'; msg.firstChild.textContent = text; }
		function go() {
			var key = input.value.replace( /\s+/g, '' );
			if ( ! key ) { say( 'err', I.empty ); return; }
			say( 'chk', I.checking );
			btn.disabled = true;
			var body = new URLSearchParams( { action: 'globalquran_save_key', nonce: C.nonce, key: key } );
			fetch( C.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( j ) {
					btn.disabled = false;
					if ( j && j.success ) {
						say( 'ok', I.ok );
						var st = btn.closest( '.gq-step' );
						if ( st ) { st.classList.add( 'done' ); }
						setTimeout( function () { window.location.href = j.data.next; }, 700 );
					} else {
						say( 'err', ( j && j.data && j.data.message ) || 'Error' );
					}
				} )
				.catch( function () { btn.disabled = false; say( 'err', 'Could not reach your site. Try again.' ); } );
		}
		btn.addEventListener( 'click', go );
		input.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); go(); } } );
	} );

	/* ---------- ask before resetting ---------- */
	$$( '[data-confirm]' ).forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) { if ( ! window.confirm( a.getAttribute( 'data-confirm' ) ) ) { e.preventDefault(); } } );
	} );

	/* ---------- translations picker ---------- */
	$$( '.gq-trpicker' ).forEach( function ( box ) {
		var name = box.getAttribute( 'data-name' );
		var chips = $( '.gq-chips', box );
		var sel = $( '.gq-trsel', box );
		var all = {};
		( C.translations || [] ).forEach( function ( t ) { all[ t.id ] = t; } );

		chips.addEventListener( 'click', function ( e ) {
			var x = e.target.closest( '.gq-x' );
			if ( x ) { x.closest( '.gq-chip' ).remove(); changed(); }
		} );
		sel.addEventListener( 'change', function () {
			var id = sel.value;
			if ( ! id ) { return; }
			sel.value = '';
			if ( $( '.gq-chip[data-id="' + id + '"]', chips ) ) { return; }
			var t = all[ id ] || { name: id, langName: '' };
			var chip = document.createElement( 'span' );
			chip.className = 'gq-chip';
			chip.setAttribute( 'data-id', id );
			chip.appendChild( document.createTextNode( ( t.langName ? t.langName + ' · ' : '' ) + t.name ) );
			var b = document.createElement( 'button' );
			b.type = 'button'; b.className = 'gq-x'; b.setAttribute( 'aria-label', 'Remove' ); b.textContent = '×';
			var h = document.createElement( 'input' );
			h.type = 'hidden'; h.name = name + '[]'; h.value = id;
			chip.appendChild( b ); chip.appendChild( h );
			chips.appendChild( chip );
			changed();
		} );
		function changed() { document.dispatchEvent( new CustomEvent( 'gq:change' ) ); }
	} );

	/* ---------- accent swatches ---------- */
	$$( '.gq-swatches' ).forEach( function ( box ) {
		var hex = $( '.gq-hex', box );
		box.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.gq-sw-c' );
			if ( ! b ) { return; }
			$$( '.gq-sw-c', box ).forEach( function ( x ) { x.classList.toggle( 'on', x === b ); } );
			hex.value = '#' + b.getAttribute( 'data-c' );
			document.dispatchEvent( new CustomEvent( 'gq:change' ) );
		} );
		hex.addEventListener( 'input', function () {
			$$( '.gq-sw-c', box ).forEach( function ( x ) { x.classList.toggle( 'on', '#' + x.getAttribute( 'data-c' ) === hex.value.toLowerCase() ); } );
		} );
	} );

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.closest && e.target.closest( '.gq-form' ) ) { document.dispatchEvent( new CustomEvent( 'gq:change' ) ); }
	} );
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'gq-hex' ) ) { document.dispatchEvent( new CustomEvent( 'gq:change' ) ); }
	} );

	/* ---------- reader preview link (opens in a new tab, with the values on screen) ---------- */
	var rp = $( '#gq-reader-open' );
	if ( rp ) {
		var S = C.saved || {};
		var drawReader = debounce( function () {
			var q = new URLSearchParams();
			q.set( 'embed', '1' );
			q.set( 'from', C.host || '' );
			q.set( 'theme', val( 'theme', S.theme || 'day' ) );
			q.set( 'font', val( 'font', S.font || 'mushaf' ) );
			q.set( 'tr', trIds( 'translations', S.translations || [] ).join( ',' ) );
			var surah = parseInt( val( 'surah', S.surah || 0 ), 10 ) || 0;
			if ( surah > 0 ) { q.set( 'surah', surah ); q.set( 'ayah', parseInt( val( 'ayah', S.ayah || 1 ), 10 ) || 1 ); }
			var acc = String( val( 'accent', S.accent || 'd5b75b' ) ).replace( '#', '' ).toLowerCase();
			if ( /^[0-9a-f]{3,8}$/.test( acc ) && acc !== 'd5b75b' ) { q.set( 'accent', acc ); }
			if ( val( 'sidebar', S.sidebar ) ) { q.set( 'sidebar', '1' ); }
			if ( ! val( 'player', S.player ) ) { q.set( 'player', '0' ); }
			q.set( 'login', '0' );
			q.set( 'key', C.key || '' );
			if ( C.apiBase ) { q.set( 'api', C.apiBase ); }
			var src = ( C.readerBase || 'https://globalquran.com' ) + '/?' + q.toString();
			rp.setAttribute( 'href', src );
		}, 100 );
		document.addEventListener( 'gq:change', drawReader );
		drawReader();
	}

	/* ---------- verse card builder ---------- */
	var mount = $( '#gq-vmount' );
	if ( mount ) {
		var sSel = $( '#gq-b-surah' ), fSel = $( '#gq-b-from' ), tSel = $( '#gq-b-to' );
		var counts = {};
		( C.surahs || [] ).forEach( function ( s ) { counts[ s.n ] = s.ayahs; } );
		function fill( keepFrom, keepTo ) {
			var n = counts[ sSel.value ] || 1;
			[ fSel, tSel ].forEach( function ( sel ) {
				sel.innerHTML = '';
				for ( var i = 1; i <= n; i++ ) { sel.appendChild( new Option( i, i ) ); }
			} );
			fSel.value = Math.min( keepFrom || 1, n );
			tSel.value = Math.min( keepTo || n, n );
		}
		sSel.value = '112';
		fill( 1, 4 );

		var fontSeg = $$( '[name="' + OPT + '[v_font]"]' );
		var tj = $( '#gq-v-tajweed' );
		function syncTajweed() {
			var me = val( 'v_font', 'mushaf' ) === 'me';
			if ( tj ) { tj.disabled = me; if ( me ) { tj.checked = false; } }
		}
		fontSeg.forEach( function ( r ) { r.addEventListener( 'change', syncTajweed ); } );
		syncTajweed();

		function ref() {
			var s = parseInt( sSel.value, 10 ), a = parseInt( fSel.value, 10 ), b = parseInt( tSel.value, 10 );
			if ( b < a ) { b = a; }
			var n = counts[ s ] || 0;
			if ( a === 1 && b === n ) { return String( s ); }
			return a === b ? s + ':' + a : s + ':' + a + '-' + b;
		}
		function opts() {
			var trs = trIds( 'v_translations', [] );
			var o = {
				style: val( 'v_style', 'day' ), font: val( 'v_font', 'mushaf' ), size: val( 'v_size', 'm' ), align: val( 'v_align', 'center' ),
				tajweed: val( 'v_tajweed', 0 ) ? 'yes' : 'no', arabic: val( 'v_arabic', 1 ) ? 'yes' : 'no',
				reference: val( 'v_reference', 1 ) ? 'yes' : 'no', listen: val( 'v_listen', 1 ) ? 'yes' : 'no', link: val( 'v_read', 1 ) ? 'yes' : 'no',
				reciter: val( 'v_reciter', 'ar.alafasy' ),
				translation: val( 'v_translation', 1 ) && trs.length ? trs.join( ',' ) : 'none'
			};
			return o;
		}
		function shortcode() {
			var S = C.saved || {}, o = opts(), parts = [ 'ref="' + ref() + '"' ];
			var saved = {
				style: S.v_style, font: S.v_font, size: S.v_size, align: S.v_align,
				tajweed: S.v_tajweed ? 'yes' : 'no', arabic: S.v_arabic ? 'yes' : 'no', reference: S.v_reference ? 'yes' : 'no',
				listen: S.v_listen ? 'yes' : 'no', link: S.v_read ? 'yes' : 'no', reciter: S.v_reciter,
				translation: S.v_translation && ( S.v_translations || [] ).length ? ( S.v_translations || [] ).join( ',' ) : 'none'
			};
			Object.keys( o ).forEach( function ( k ) { if ( String( o[ k ] ) !== String( saved[ k ] ) ) { parts.push( k + '="' + o[ k ] + '"' ); } } );
			return '[globalquran_verse ' + parts.join( ' ' ) + ']';
		}
		var sample = $( '#gq-sample' );
		var seq = 0;
		var draw = debounce( function () {
			var mine = ++seq;
			$( '#gq-vcode' ).textContent = shortcode();
			var o = opts();
			o.action = 'globalquran_preview'; o.nonce = C.nonce; o.ref = ref();
			sample.classList.add( 'loading' );
			fetch( C.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( o ) } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( j ) {
					if ( mine !== seq ) { return; }
					sample.classList.remove( 'loading' );
					mount.innerHTML = j && j.success && j.data.html ? j.data.html : '';
				} )
				.catch( function () { sample.classList.remove( 'loading' ); } );
		}, 350 );
		[ sSel, fSel, tSel ].forEach( function ( el ) {
			el.addEventListener( 'change', function () {
				if ( el === sSel ) { fill( 1 ); }
				if ( parseInt( tSel.value, 10 ) < parseInt( fSel.value, 10 ) ) { tSel.value = fSel.value; }
				draw();
			} );
		} );
		document.addEventListener( 'gq:change', draw );
		draw();

		$$( '.gq-bgs button' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				$$( '.gq-bgs button' ).forEach( function ( x ) { x.classList.toggle( 'on', x === b ); } );
				sample.className = 'gq-sample ' + b.getAttribute( 'data-bg' );
			} );
		} );

		var copy = $( '#gq-vcopy' );
		copy.addEventListener( 'click', function () {
			var text = shortcode();
			var done = function () { copy.textContent = I.copied; setTimeout( function () { copy.textContent = I.copy; }, 1400 ); };
			if ( navigator.clipboard && navigator.clipboard.writeText ) { navigator.clipboard.writeText( text ).then( done ); } else {
				var ta = document.createElement( 'textarea' ); ta.value = text; document.body.appendChild( ta ); ta.select(); document.execCommand( 'copy' ); ta.remove(); done();
			}
		} );
	}
} )();
