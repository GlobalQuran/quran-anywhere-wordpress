<?php
/**
 * Verse cards: [globalquran_verse], the "Global Quran Verse" block and the widget.
 * Real HTML in the page (not an iframe), with the Quran Anywhere day and night looks, its golden frame,
 * simple Arabic fonts and optional tajweed colours.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Verse {

	const MAX_AYAHS = 50;

	public static function init() {
		add_shortcode( 'globalquran_verse', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'gq-card', GLOBAL_QURAN_URL . 'assets/css/card.css', array(), GLOBAL_QURAN_VERSION );
		wp_register_script( 'gq-card', GLOBAL_QURAN_URL . 'assets/js/card.js', array(), GLOBAL_QURAN_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	public static function shortcode( $atts ) {
		return self::render( is_array( $atts ) ? $atts : array() );
	}

	/** "2:255", "2:255-257", "112" => array( surah, from, to ) or null. */
	public static function parse_ref( $ref ) {
		if ( preg_match( '/^\s*(\d{1,3})\s*(?:[:.]\s*(\d{1,3})\s*(?:[-–—]\s*(\d{1,3}))?)?\s*$/u', (string) $ref, $m ) ) {
			$surah = (int) $m[1];
			$from  = isset( $m[2] ) && $m[2] !== '' ? (int) $m[2] : 0;
			$to    = isset( $m[3] ) && $m[3] !== '' ? (int) $m[3] : $from;
			return array( $surah, $from, $to );
		}
		return null;
	}

	public static function render( array $atts ) {
		$gate = Global_Quran_Plugin::gate();
		if ( $gate !== null ) {
			return $gate;
		}
		$s = Global_Quran_Settings::all();

		// which verse(s)
		$surah = isset( $atts['surah'] ) ? (int) $atts['surah'] : 0;
		$from  = 0;
		$to    = 0;
		if ( ! empty( $atts['ref'] ) && ( $p = self::parse_ref( $atts['ref'] ) ) ) {
			list( $surah, $from, $to ) = $p;
		}
		if ( isset( $atts['ayah'] ) && $atts['ayah'] !== '' ) {
			$from = $to = (int) $atts['ayah'];
		}
		if ( isset( $atts['from'] ) && $atts['from'] !== '' ) {
			$from = (int) $atts['from'];
		}
		if ( isset( $atts['to'] ) && $atts['to'] !== '' ) {
			$to = (int) $atts['to'];
		}
		if ( $surah < 1 || $surah > 114 ) {
			return self::problem( __( 'Global Quran verse card: choose a surah (1 to 114).', 'global-quran' ) );
		}
		$surahs = Global_Quran_API::surahs();
		$count  = isset( $surahs[ $surah ] ) ? (int) $surahs[ $surah ]['ayahs'] : 286;
		$from   = $from > 0 ? min( $from, $count ) : 1;
		$to     = $to > 0 ? min( max( $to, $from ), $count ) : ( $from > 1 || isset( $atts['ayah'] ) ? $from : $count );
		if ( $to - $from + 1 > self::MAX_AYAHS ) {
			$to = $from + self::MAX_AYAHS - 1;
		}

		// how it looks
		$style    = Global_Quran_Settings::pick( $atts['style'] ?? $s['v_style'], array( 'day', 'night', 'match' ), 'day' );
		$font     = Global_Quran_Settings::pick( $atts['font'] ?? $s['v_font'], array( 'mushaf', 'amiri', 'kfc', 'me' ), 'mushaf' );
		$size     = Global_Quran_Settings::pick( $atts['size'] ?? $s['v_size'], array( 's', 'm', 'l' ), 'm' );
		$align    = Global_Quran_Settings::pick( $atts['align'] ?? $s['v_align'], array( 'center', 'start' ), 'center' );
		$tajweed  = array_key_exists( 'tajweed', $atts ) ? Global_Quran_Settings::bool( $atts['tajweed'] ) : (bool) $s['v_tajweed'];
		$tajweed  = $tajweed && $font !== 'me'; // the colours are drawn through text; Me Quran cannot
		$show_ar  = array_key_exists( 'arabic', $atts ) ? Global_Quran_Settings::bool( $atts['arabic'] ) : (bool) $s['v_arabic'];
		$show_ref = array_key_exists( 'reference', $atts ) ? Global_Quran_Settings::bool( $atts['reference'] ) : (bool) $s['v_reference'];
		$listen   = array_key_exists( 'listen', $atts ) ? Global_Quran_Settings::bool( $atts['listen'] ) : (bool) $s['v_listen'];
		$read     = array_key_exists( 'link', $atts ) ? Global_Quran_Settings::bool( $atts['link'] ) : (bool) $s['v_read'];
		$reciter  = isset( $atts['reciter'] ) && $atts['reciter'] !== '' ? (string) $atts['reciter'] : (string) $s['v_reciter'];
		if ( isset( $atts['translation'] ) ) {
			$trs = Global_Quran_Settings::bool( $atts['translation'] ) ? Global_Quran_Settings::clean_ids( $atts['translation'] ) : array();
		} else {
			$trs = $s['v_translation'] ? (array) $s['v_translations'] : array();
		}
		if ( ! $show_ar && ! $trs ) {
			$show_ar = true; // never an empty card
		}

		// the mushaf font draws one glyph per word from the page fonts (tajweed colours live inside them); if that data cannot be had, the card shows plain text
		$qcf = array();
		if ( $font === 'mushaf' && $show_ar ) {
			$qcf = Global_Quran_API::qcf_range( $surah, $from, $to );
			if ( ! $qcf ) {
				$font = 'amiri';
			}
		}
		$data = Global_Quran_API::surah_text( $surah, $trs, $tajweed && $font !== 'mushaf' ? 'quran-tajweed' : 'quran-uthmani' );
		if ( is_wp_error( $data ) ) {
			return self::problem( $data->get_error_message() );
		}

		wp_enqueue_style( 'gq-card' );

		// Arabic
		$ar_html = '';
		$audio   = array();
		$pages   = array();
		for ( $n = $from; $n <= $to; $n++ ) {
			if ( ! isset( $data['ar'][ $n ] ) ) {
				continue;
			}
			$raw = $data['ar'][ $n ];
			if ( $font === 'mushaf' && ! empty( $qcf[ $n ] ) ) {
				$ar_html .= ( $ar_html !== '' ? ' ' : '' ) . self::mushaf_ayah( $qcf[ $n ], $pages );
			} else {
				$ar_html .= ( $ar_html !== '' ? ' ' : '' ) . ( $tajweed && $font !== 'mushaf' ? self::tajweed_html( $raw ) : esc_html( $raw ) )
					. ' <span class="gq-n">&#xFD3F;' . esc_html( self::arabic_digits( $n ) ) . '&#xFD3E;</span>';
			}
			if ( $listen && ! empty( $data['g'][ $n ] ) ) {
				$u = Global_Quran_API::audio_url( $reciter, $data['g'][ $n ] ) ?: Global_Quran_API::audio_url( 'ar.alafasy', $data['g'][ $n ] );
				if ( $u ) {
					$audio[] = $u;
				}
			}
		}
		if ( $ar_html === '' ) {
			return self::problem( __( 'Those ayahs were not found in this surah.', 'global-quran' ) );
		}

		// Translations
		$names = Global_Quran_API::translations();
		$tr_html = '';
		foreach ( $trs as $id ) {
			if ( empty( $data['tr'][ $id ] ) ) {
				continue;
			}
			$parts = array();
			for ( $n = $from; $n <= $to; $n++ ) {
				if ( isset( $data['tr'][ $id ][ $n ] ) ) {
					$parts[] = $data['tr'][ $id ][ $n ];
				}
			}
			$lang = $names[ $id ]['lang'] ?? '';
			$rtl  = in_array( $lang, array( 'ar', 'ur', 'fa', 'he', 'ps', 'sd', 'ug', 'dv', 'ku' ), true );
			$tr_html .= '<p class="gq-tr"' . ( $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . ( $rtl ? ' dir="rtl"' : '' ) . '>'
				. esc_html( implode( ' ', $parts ) )
				. ( ! empty( $names[ $id ] ) ? '<cite>' . esc_html( $names[ $id ]['name'] ) . '</cite>' : '' ) . '</p>';
		}

		// Reference line, listen button, link
		$name  = isset( $surahs[ $surah ] ) ? $surahs[ $surah ]['name'] : '';
		$range = $from === $to ? (string) $from : $from . '–' . $to;
		$meta  = '';
		if ( $show_ref ) {
			$meta .= '<span class="gq-ref">' . esc_html( trim( $name . ' · ' . $surah . ':' . $range, ' ·' ) ) . '</span>';
		}
		if ( $audio ) {
			$meta .= '<button type="button" class="gq-play" aria-label="' . esc_attr__( 'Listen', 'global-quran' ) . '" aria-pressed="false"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path class="gq-i-play" d="M8 5v14l11-7z"/><path class="gq-i-pause" d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg></button>';
			wp_enqueue_script( 'gq-card' );
		}
		if ( $read ) {
			$meta .= '<a class="gq-more" href="' . esc_url( self::read_url( $surah, $from ) ) . '">' . esc_html__( 'Read in full', 'global-quran' ) . '</a>';
		}

		$classes = array( 'gq-card', 'gq-' . $style, 'gq-font-' . $font, 'gq-sz-' . $size, 'gq-al-' . $align );
		if ( $tajweed ) {
			$classes[] = 'gq-tj';
		}
		$frame = $style === 'match' ? '' : '<span class="gq-frame" aria-hidden="true"><i class="gq-t"></i><i class="gq-b"></i><i class="gq-l"></i><i class="gq-r"></i><i class="gq-tl"></i><i class="gq-tr"></i><i class="gq-bl"></i><i class="gq-br"></i></span>';

		$out  = $font === 'mushaf' ? self::page_fonts_css( $pages ) : '';
		$out .= '<figure class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( $audio ? ' data-gq-audio="' . esc_attr( wp_json_encode( $audio ) ) . '"' : '' ) . '>';
		$out .= $frame . '<div class="gq-in">';
		if ( $show_ar ) {
			$out .= '<blockquote class="gq-ar" dir="rtl" lang="ar"><p>' . $ar_html . '</p></blockquote>';
		}
		if ( $show_ar && $tr_html ) {
			$out .= '<hr class="gq-rule">';
		}
		$out .= $tr_html;
		if ( $meta ) {
			$out .= '<figcaption class="gq-meta">' . $meta . '</figcaption>';
		}
		$out .= '</div></figure>';
		return $out;
	}

	/** Pages whose fonts have already been declared on this page view. */
	private static $declared = array();

	/** One ayah in mushaf glyphs: each word is its page-font glyph over the real Arabic (hidden, for copy and screen readers); the last "word" is the ayah-end mark with its number. */
	private static function mushaf_ayah( array $words, array &$pages ) {
		$out = array();
		foreach ( $words as $w ) {
			list( $glyph, $arabic, $page, $end ) = $w;
			$pages[ $page ] = true;
			$g = '<span class="gq-g p' . (int) $page . '" aria-hidden="true">' . esc_html( $glyph ) . '</span>';
			$out[] = $end ? '<span class="gq-qe">' . $g . '</span>' : '<span class="gq-w">' . $g . '<span class="gq-sr">' . esc_html( $arabic ) . '</span></span>';
		}
		return implode( ' ', $out );
	}

	/** @font-face rules for the page fonts a card uses (the coloured tajweed font first, the plain one as its fallback), once per page view. */
	private static function page_fonts_css( array $pages ) {
		$css = '';
		foreach ( array_keys( $pages ) as $p ) {
			$p = (int) $p;
			if ( isset( self::$declared[ $p ] ) ) {
				continue;
			}
			self::$declared[ $p ] = true;
			$base = Global_Quran_API::ASSETS_HOST . '/fonts/qcf/';
			$css .= '@font-face{font-family:QCF2P' . $p . ';src:url(' . $base . 'v2-p' . $p . '.woff2) format("woff2");font-display:block}'
				. '@font-face{font-family:QCF4P' . $p . ';src:url(' . $base . 'v4-p' . $p . '.woff2) format("woff2");font-display:block}'
				. '.gq-g.p' . $p . '{font-family:QCF2P' . $p . '}.gq-tj .gq-g.p' . $p . '{font-family:QCF4P' . $p . ',QCF2P' . $p . '}';
		}
		return $css === '' ? '' : '<style>' . $css . '</style>';
	}

	private static function read_url( $surah, $ayah ) {
		$page = (int) Global_Quran_Settings::get( 'quran_page' );
		if ( $page && get_post_status( $page ) === 'publish' ) {
			return add_query_arg( 'gq', $surah . ':' . $ayah, get_permalink( $page ) );
		}
		return Global_Quran_Settings::reader_base() . '/' . $surah . ':' . $ayah;
	}

	private static function problem( $msg ) {
		return current_user_can( 'edit_posts' ) ? '<p class="gq-problem">' . esc_html( $msg ) . '</p>' : '';
	}

	private static function arabic_digits( $n ) {
		return strtr( (string) $n, array( '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩' ) );
	}

	/**
	 * The API marks tajweed as "[h:8078[ٱ]" (kind, optional id, text). Same steps as the Global Quran reader:
	 * turn it into runs "{hٱ}", then into <span class="tj-h">; stray brackets are dropped.
	 */
	public static function tajweed_html( $raw ) {
		$t = preg_replace( '/\[([a-z])(?::\d+)?\[/', '{$1', (string) $raw );
		$t = str_replace( ']', '}', $t );
		$t = str_replace( '[', '', $t );
		$out   = '';
		$depth = 0;
		$len   = mb_strlen( $t, 'UTF-8' );
		for ( $i = 0; $i < $len; $i++ ) {
			$ch = mb_substr( $t, $i, 1, 'UTF-8' );
			if ( $ch === '{' && $i + 1 < $len ) {
				$out .= '<span class="tj-' . esc_attr( mb_substr( $t, $i + 1, 1, 'UTF-8' ) ) . '">';
				$i++;
				$depth++;
			} elseif ( $ch === '}' ) {
				if ( $depth ) {
					$out .= '</span>';
					$depth--;
				}
			} else {
				$out .= esc_html( $ch );
			}
		}
		return $out . str_repeat( '</span>', $depth );
	}
}
