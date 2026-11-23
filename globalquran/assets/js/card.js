/* Global Quran verse card: the Listen button plays the ayahs of the card one after another. */
( function () {
	var cur = null;

	function stop() {
		if ( cur ) {
			cur.audio.pause();
			cur.btn.setAttribute( 'aria-pressed', 'false' );
			cur = null;
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.gq-play' );
		if ( ! btn ) {
			return;
		}
		var card = btn.closest( '.gq-card' );
		if ( ! card ) {
			return;
		}
		e.preventDefault();
		if ( cur && cur.btn === btn ) {
			stop();
			return;
		}
		stop();

		var list = [];
		try {
			list = JSON.parse( card.getAttribute( 'data-gq-audio' ) || '[]' );
		} catch ( x ) {}
		if ( ! list.length ) {
			return;
		}

		var audio = new Audio();
		var i = 0;
		var me = { audio: audio, btn: btn };
		cur = me;
		btn.setAttribute( 'aria-pressed', 'true' );

		function next() {
			if ( cur !== me ) {
				return;
			}
			if ( i >= list.length ) {
				stop();
				return;
			}
			audio.src = list[ i++ ];
			var p = audio.play();
			if ( p && p.catch ) {
				// a file that cannot load is skipped by the "error" event; here only a refusal to play at all stops it
				p.catch( function ( err ) {
					if ( cur === me && err && err.name === 'NotAllowedError' ) {
						stop();
					}
				} );
			}
		}
		audio.addEventListener( 'ended', next );
		audio.addEventListener( 'error', next );
		next();
	} );
} )();
