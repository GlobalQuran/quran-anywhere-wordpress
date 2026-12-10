<?php
/**
 * Settings: one option array, with defaults and sanitising.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Settings {

	const OPTION     = 'globalquran_settings';
	const DB_VERSION = 2;

	const DEFAULT_API    = 'https://api.globalquran.com';
	const DEFAULT_READER = 'https://globalquran.com';

	public static function defaults() {
		return array(
			// Connection
			'api_key'       => '',
			'key_checked'   => 0,
			'api_url'       => '',
			'reader_url'    => '',
			// Reader
			'surah'         => 0, // 0 = where the visitor stopped last time
			'ayah'          => 1,
			'translations'  => array( 'en.sahih' ),
			'font'          => 'mushaf',
			'sidebar'       => 0,
			'player'        => 1,
			'height'        => 720,
			'theme'         => 'day',
			'accent'        => 'd5b75b',
			'login'         => 1,
			'apps'          => 0,
			'audience'      => 'everyone',
			'quran_page'    => 0,
			// Verse card
			'v_translations' => array( 'en.sahih' ),
			'v_font'        => 'mushaf',
			'v_tajweed'     => 1,
			'v_style'       => 'day',
			'v_size'        => 'm',
			'v_align'       => 'center',
			'v_arabic'      => 1,
			'v_translation' => 1,
			'v_reference'   => 1,
			'v_listen'      => 1,
			'v_read'        => 1,
			'v_reciter'     => 'ar.alafasy',
			'db'            => self::DB_VERSION,
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function update( array $changes ) {
		self::write( array_merge( self::all(), $changes ) );
	}

	/**
	 * Save the whole array as it is. The sanitiser exists for what the settings screen posts (it only takes
	 * the tab that was posted), so code that saves on its own (key check, reset, upgrade) goes around it.
	 */
	public static function write( array $all ) {
		$tag = 'sanitize_option_' . self::OPTION;
		$had = has_filter( $tag, array( __CLASS__, 'sanitize' ) );
		if ( $had !== false ) {
			remove_filter( $tag, array( __CLASS__, 'sanitize' ) );
		}
		update_option( self::OPTION, $all, false );
		if ( $had !== false ) {
			add_filter( $tag, array( __CLASS__, 'sanitize' ), $had );
		}
	}

	/** The key is mandatory: nothing renders and no settings open until one is saved. */
	public static function has_key() {
		return self::clean_key( self::get( 'api_key' ) ) !== '';
	}

	public static function api_base() {
		$u = trim( (string) self::get( 'api_url' ) );
		return $u !== '' ? untrailingslashit( esc_url_raw( $u ) ) : self::DEFAULT_API;
	}

	public static function reader_base() {
		$u = trim( (string) self::get( 'reader_url' ) );
		return $u !== '' ? untrailingslashit( esc_url_raw( $u ) ) : self::DEFAULT_READER;
	}

	/** A key is letters, digits, underscore and dash; anything else is dropped. */
	public static function clean_key( $key ) {
		$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
		return strlen( $key ) >= 8 ? $key : '';
	}

	public static function clean_ids( $v ) {
		if ( is_string( $v ) ) {
			$v = preg_split( '/[,|\s]+/', $v );
		}
		$out = array();
		foreach ( (array) $v as $id ) {
			$id = strtolower( trim( (string) $id ) );
			if ( preg_match( '/^[a-z]{2,3}\.[a-z0-9_\-]{2,40}$/', $id ) ) {
				$out[] = $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public static function bool( $v ) {
		if ( is_string( $v ) ) {
			return ! in_array( strtolower( trim( $v ) ), array( '', '0', 'no', 'off', 'false', 'none' ), true );
		}
		return ! empty( $v );
	}

	public static function pick( $v, array $allowed, $fallback ) {
		$v = is_string( $v ) ? strtolower( trim( $v ) ) : $v;
		return in_array( $v, $allowed, true ) ? $v : $fallback;
	}

	public static function hex( $v, $fallback ) {
		$v = ltrim( trim( (string) $v ), '#' );
		return preg_match( '/^[0-9a-fA-F]{3,8}$/', $v ) ? strtolower( $v ) : $fallback;
	}

	/** Used by register_setting(): whatever the settings screen posts for the tab being saved. */
	public static function sanitize( $in ) {
		$old = self::all();
		$in  = is_array( $in ) ? $in : array();
		$out = $old;

		// the key itself is only saved by the Verify button (Global_Quran_Admin::ajax_save_key), never by a plain form post
		if ( array_key_exists( 'api_url', $in ) ) {
			$out['api_url'] = trim( (string) $in['api_url'] ) === '' ? '' : esc_url_raw( trim( (string) $in['api_url'] ) );
		}
		if ( array_key_exists( 'reader_url', $in ) ) {
			$out['reader_url'] = trim( (string) $in['reader_url'] ) === '' ? '' : esc_url_raw( trim( (string) $in['reader_url'] ) );
		}

		// Reader tab
		if ( isset( $in['_tab_reader'] ) ) {
			$out['surah']        = max( 0, min( 114, (int) ( $in['surah'] ?? 0 ) ) );
			$out['ayah']         = max( 1, min( 286, (int) ( $in['ayah'] ?? 1 ) ) );
			$out['translations'] = self::clean_ids( $in['translations'] ?? array() );
			$out['font']         = self::pick( $in['font'] ?? '', array( 'mushaf', 'amiri', 'me' ), 'mushaf' );
			$out['sidebar']      = empty( $in['sidebar'] ) ? 0 : 1;
			$out['player']       = empty( $in['player'] ) ? 0 : 1;
			$out['height']       = max( 200, min( 3000, (int) ( $in['height'] ?? 720 ) ) );
		}
		// Appearance tab
		if ( isset( $in['_tab_look'] ) ) {
			$out['theme']   = self::pick( $in['theme'] ?? '', array( 'day', 'night', 'auto' ), 'day' );
			$out['accent']  = self::hex( $in['accent'] ?? '', 'd5b75b' );
			$out['v_style'] = self::pick( $in['v_style'] ?? '', array( 'day', 'night', 'match' ), 'day' );
		}
		// Visitors tab
		if ( isset( $in['_tab_visitors'] ) ) {
			$out['login']      = empty( $in['login'] ) ? 0 : 1;
			$out['apps']       = empty( $in['apps'] ) ? 0 : 1;
			$out['audience']   = self::pick( $in['audience'] ?? '', array( 'everyone', 'logged_in' ), 'everyone' );
			$out['quran_page'] = max( 0, (int) ( $in['quran_page'] ?? 0 ) );
		}
		// Verse card tab
		if ( isset( $in['_tab_verse'] ) ) {
			$out['v_translations'] = self::clean_ids( $in['v_translations'] ?? array() );
			$out['v_font']         = self::pick( $in['v_font'] ?? '', array( 'mushaf', 'amiri', 'kfc', 'me' ), 'mushaf' );
			$out['v_tajweed']      = empty( $in['v_tajweed'] ) || $out['v_font'] === 'me' ? 0 : 1;
			$out['v_style']        = self::pick( $in['v_style'] ?? '', array( 'day', 'night', 'match' ), 'day' );
			$out['v_size']         = self::pick( $in['v_size'] ?? '', array( 's', 'm', 'l' ), 'm' );
			$out['v_align']        = self::pick( $in['v_align'] ?? '', array( 'center', 'start' ), 'center' );
			foreach ( array( 'v_arabic', 'v_translation', 'v_reference', 'v_listen', 'v_read' ) as $f ) {
				$out[ $f ] = empty( $in[ $f ] ) ? 0 : 1;
			}
			$out['v_reciter'] = preg_match( '/^[a-z]{2,3}\.[a-z0-9_\-]{2,40}$/', (string) ( $in['v_reciter'] ?? '' ) ) ? $in['v_reciter'] : 'ar.alafasy';
		}

		$out['db'] = self::DB_VERSION;
		return $out;
	}
}
