<?php
/**
 * The full reader: [globalquran], the "Global Quran Reader" block and the old {GlobalQuran} tag.
 * It is the Global Quran embed in a sandboxed iframe, so a theme's CSS cannot break it.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Reader {

	public static function init() {
		add_shortcode( 'globalquran', array( __CLASS__, 'shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'legacy_tag' ), 20 );
	}

	public static function legacy_tag( $text ) {
		if ( stripos( $text, '{GlobalQuran}' ) === false ) {
			return $text;
		}
		$html = self::render( array() );
		$text = preg_replace( '#<p>\s*\{GlobalQuran\}\s*</p>#i', $html, $text );
		return preg_replace( '/\{GlobalQuran\}/i', $html, $text );
	}

	public static function shortcode( $atts ) {
		return self::render( is_array( $atts ) ? $atts : array() );
	}

	/** $atts holds only what this one reader overrides; everything else comes from the settings. */
	public static function render( array $atts ) {
		$gate = Global_Quran_Plugin::gate();
		if ( $gate !== null ) {
			return $gate;
		}
		$s = Global_Quran_Settings::all();
		if ( $s['audience'] === 'logged_in' && ! is_user_logged_in() ) {
			return '';
		}

		$surah = isset( $atts['surah'] ) && $atts['surah'] !== '' ? (int) $atts['surah'] : (int) $s['surah'];
		$ayah  = isset( $atts['ayah'] ) && $atts['ayah'] !== '' ? (int) $atts['ayah'] : (int) $s['ayah'];
		$theme = Global_Quran_Settings::pick( $atts['theme'] ?? $s['theme'], array( 'day', 'night', 'auto' ), 'day' );
		$font  = Global_Quran_Settings::pick( $atts['font'] ?? $s['font'], array( 'mushaf', 'amiri', 'me' ), 'mushaf' );
		$acc   = Global_Quran_Settings::hex( $atts['accent'] ?? $s['accent'], 'd5b75b' );
		$side  = array_key_exists( 'sidebar', $atts ) ? Global_Quran_Settings::bool( $atts['sidebar'] ) : (bool) $s['sidebar'];
		$play  = array_key_exists( 'player', $atts ) ? Global_Quran_Settings::bool( $atts['player'] ) : (bool) $s['player'];
		$login = array_key_exists( 'login', $atts ) ? Global_Quran_Settings::bool( $atts['login'] ) : (bool) $s['login'];
		$apps  = array_key_exists( 'apps', $atts ) ? Global_Quran_Settings::bool( $atts['apps'] ) : (bool) ( $s['apps'] ?? 0 );
		// a verse card's "Read in full" link opens the reader at that verse: ?globalquran_ref=2:255
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, digits only
		$ref = isset( $_GET['globalquran_ref'] ) && is_string( $_GET['globalquran_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['globalquran_ref'] ) ) : '';
		if ( $ref !== '' && preg_match( '/^(\d{1,3}):(\d{1,3})$/', $ref, $m ) && $m[1] >= 1 && $m[1] <= 114 ) {
			$surah = (int) $m[1];
			$ayah  = (int) $m[2];
		}
		$h     = isset( $atts['height'] ) ? (int) $atts['height'] : (int) $s['height'];
		$h     = max( 200, min( 3000, $h ?: 720 ) );

		if ( isset( $atts['translation'] ) ) {
			$trs = Global_Quran_Settings::bool( $atts['translation'] ) ? Global_Quran_Settings::clean_ids( $atts['translation'] ) : array();
		} else {
			$trs = (array) $s['translations'];
		}

		$q = array(
			'embed' => '1',
			'from'  => wp_parse_url( home_url(), PHP_URL_HOST ),
			'theme' => $theme,
			'font'  => $font,
			'tr'    => implode( ',', $trs ),
			'key'   => Global_Quran_Settings::clean_key( $s['api_key'] ),
		);
		if ( $surah >= 1 && $surah <= 114 ) {
			$q['surah'] = $surah;
			$q['ayah']  = max( 1, $ayah );
		}
		if ( $acc !== 'd5b75b' ) {
			$q['accent'] = $acc;
		}
		if ( $side ) {
			$q['sidebar'] = '1';
		}
		if ( ! $play ) {
			$q['player'] = '0';
		}
		if ( ! $login ) {
			$q['login'] = '0';
		}
		if ( $apps ) { // off unless the site owner turns it on
			$q['apps'] = '1';
		}
		if ( trim( (string) $s['api_url'] ) !== '' ) {
			$q['api'] = Global_Quran_Settings::api_base();
		}

		$src = Global_Quran_Settings::reader_base() . '/?' . http_build_query( $q, '', '&', PHP_QUERY_RFC3986 );

		return sprintf(
			'<div class="gq-reader"><iframe src="%s" title="%s" loading="lazy" allow="autoplay" allowtransparency="true" style="display:block;width:100%%;max-width:100%%;border:0;background:transparent;height:%dpx"></iframe></div>',
			esc_url( $src ),
			esc_attr__( 'Quran reader, GlobalQuran.com', 'globalquran' ),
			$h
		);
	}
}
