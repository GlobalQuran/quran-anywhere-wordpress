<?php
/**
 * Talks to the Global Quran API from the server (the key never reaches visitors for verse cards).
 * Docs: https://docs.globalquran.com
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_API {

	const AUDIO_HOST  = 'https://audio.globalquran.com/';
	const ASSETS_HOST = 'https://cdn.globalquran.com';

	/**
	 * One GET to the API with the key. The site's own address goes along as Origin and Referer, because keys can be
	 * limited to a website and a server-side call has no browser to supply it.
	 */
	private static function request( $path, $key, $timeout = 15 ) {
		$site = untrailingslashit( home_url() );
		return wp_remote_get(
			Global_Quran_Settings::api_base() . $path,
			array(
				'timeout'    => $timeout,
				'headers'    => array(
					'X-API-Key' => $key,
					'Accept'    => 'application/json',
					'Origin'    => $site,
					'Referer'   => $site . '/',
				),
				'user-agent' => 'GlobalQuran-WordPress/' . GLOBAL_QURAN_VERSION,
			)
		);
	}

	/** GET a path on the API. Returns the decoded JSON array or WP_Error. */
	public static function get( $path, $timeout = 15 ) {
		$key = Global_Quran_Settings::clean_key( Global_Quran_Settings::get( 'api_key' ) );
		if ( $key === '' ) {
			return new WP_Error( 'globalquran_no_key', __( 'No API key.', 'global-quran' ) );
		}
		$res = self::request( $path, $key, $timeout );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code === 401 || $code === 403 ) {
			return new WP_Error( 'globalquran_bad_key', __( 'The Global Quran API did not accept this key.', 'global-quran' ), array( 'status' => $code ) );
		}
		if ( $code === 429 ) {
			return new WP_Error( 'globalquran_rate', __( 'The Global Quran API says too many requests. Try again in a minute.', 'global-quran' ) );
		}
		if ( $code < 200 || $code >= 300 ) {
			/* translators: %d: HTTP status */
			return new WP_Error( 'globalquran_http', sprintf( __( 'The Global Quran API answered with an error (%d).', 'global-quran' ), $code ) );
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $json ) ) {
			return new WP_Error( 'globalquran_json', __( 'The Global Quran API sent something unexpected.', 'global-quran' ) );
		}
		return $json;
	}

	/**
	 * Check a key before it is saved. The API has a call just for this (GET /v1/key/check): it answers 200 for a real,
	 * enabled key that may be used from this website, 401 for an unknown key, 403 for a disabled key or a website the key
	 * is not allowed on. An API that does not have the call yet (404) is asked for one small thing instead, which only
	 * catches a network failure or a rejected key, not a made-up one.
	 */
	public static function check_key( $key ) {
		$key = Global_Quran_Settings::clean_key( $key );
		if ( $key === '' ) {
			return new WP_Error( 'globalquran_format', __( 'That does not look like an API key. Keys are letters, numbers, dashes and underscores.', 'global-quran' ) );
		}
		$res = self::request( '/v1/key/check', $key );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'globalquran_net', __( 'Could not reach the Global Quran API from your server. Check that your host allows outgoing connections.', 'global-quran' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code === 404 ) {
			return self::check_key_by_reading( $key );
		}
		if ( $code === 200 ) {
			$json = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $json ) && ! empty( $json['valid'] ) ) {
				return true;
			}
			return new WP_Error( 'globalquran_http', __( 'The Global Quran API did not answer as expected. Try again in a moment.', 'global-quran' ) );
		}
		if ( $code === 401 || $code === 400 ) {
			return new WP_Error( 'globalquran_bad_key', __( 'That key was not recognised. Check it for extra spaces, or create a new one at docs.globalquran.com.', 'global-quran' ) );
		}
		if ( $code === 403 ) {
			return new WP_Error(
				'globalquran_denied',
				sprintf(
					/* translators: %s: this website's address */
					__( 'The key is real, but it is switched off or is not allowed on %s. Check its settings at docs.globalquran.com, or add this website to the key.', 'global-quran' ),
					wp_parse_url( home_url(), PHP_URL_HOST )
				)
			);
		}
		if ( $code === 429 ) {
			return new WP_Error( 'globalquran_rate', __( 'The Global Quran API says too many requests. Try again in a minute.', 'global-quran' ) );
		}
		return new WP_Error( 'globalquran_http', __( 'The Global Quran API did not answer as expected. Try again in a moment.', 'global-quran' ) );
	}

	/** Older API without /v1/key/check: ask for Al-Fatiha with the key. */
	private static function check_key_by_reading( $key ) {
		$res = self::request( '/v1/surah/1/en.sahih', $key );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'globalquran_net', __( 'Could not reach the Global Quran API from your server. Check that your host allows outgoing connections.', 'global-quran' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code === 401 || $code === 403 ) {
			return new WP_Error( 'globalquran_bad_key', __( 'That key was not recognised. Check it for extra spaces, or create a new one at docs.globalquran.com.', 'global-quran' ) );
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code !== 200 || empty( $json['quran'] ) ) {
			return new WP_Error( 'globalquran_http', __( 'The Global Quran API did not answer as expected. Try again in a moment.', 'global-quran' ) );
		}
		return true;
	}

	/* ---------- lists (cached) ---------- */

	private static function cached( $name, $ttl, $loader ) {
		$k   = 'globalquran_' . $name . '_' . md5( Global_Quran_Settings::api_base() . GLOBAL_QURAN_VERSION );
		$hit = get_transient( $k );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$val = call_user_func( $loader );
		if ( is_array( $val ) && $val ) {
			set_transient( $k, $val, $ttl );
			return $val;
		}
		return array();
	}

	/** Surahs: number => array( name, arabic, ayahs, start ). Falls back to the bundled skeleton if the API is down. */
	public static function surahs() {
		$list = self::cached(
			'surahs',
			WEEK_IN_SECONDS,
			function () {
				$j = self::get( '/v1/surah' );
				if ( is_wp_error( $j ) || empty( $j['surahList'] ) ) {
					return array();
				}
				$out = array();
				foreach ( $j['surahList'] as $n => $s ) {
					$out[ (int) $n ] = array(
						'name'  => (string) $s['name_english'],
						'arabic' => (string) $s['name_arabic'],
						'ayahs' => (int) $s['ayahs'],
						'start' => (int) $s['start_ayah'],
					);
				}
				ksort( $out );
				return count( $out ) === 114 ? $out : array();
			}
		);
		if ( $list ) {
			return $list;
		}
		$raw = json_decode( (string) file_get_contents( GLOBAL_QURAN_DIR . 'assets/data/surahs.json' ), true );
		$out = array();
		foreach ( ( $raw['surahs'] ?? array() ) as $s ) {
			$out[ (int) $s['n'] ] = array( 'name' => (string) $s['en'], 'arabic' => (string) $s['ar'], 'ayahs' => (int) $s['c'], 'start' => (int) $s['g'] );
		}
		return $out;
	}

	/** Translations: id => array( label, english_name, lang ). */
	public static function translations() {
		return self::cached(
			'translations',
			DAY_IN_SECONDS,
			function () {
				$j = self::get( '/v2/list/translation' );
				if ( is_wp_error( $j ) || empty( $j['list'] ) ) {
					return array();
				}
				$out = array();
				foreach ( $j['list'] as $id => $t ) {
					if ( ( $t['format'] ?? '' ) !== 'text' ) {
						continue;
					}
					$out[ $id ] = array(
						'label' => (string) ( $t['name'] ?? $id ),
						'name'  => (string) ( $t['english_name'] ?? $t['name'] ?? $id ),
						'lang'  => (string) ( $t['language_code'] ?? '' ),
					);
				}
				uasort( $out, function ( $a, $b ) { return strcmp( $a['lang'] . $a['name'], $b['lang'] . $b['name'] ); } );
				return $out;
			}
		);
	}

	/** Reciters with ayah-by-ayah audio: id => array( name, lang, path, ext ). */
	public static function reciters() {
		return self::cached(
			'reciters',
			DAY_IN_SECONDS,
			function () {
				$j = self::get( '/v2/list/recitor' );
				if ( is_wp_error( $j ) || empty( $j['list'] ) ) {
					return array();
				}
				$out = array();
				foreach ( $j['list'] as $id => $r ) {
					$best = null;
					foreach ( ( $r['media'] ?? array() ) as $m ) {
						if ( ( $m['status'] ?? '' ) !== 'active' || ( $m['mode'] ?? '' ) !== 'versebyverse' || ( $m['type'] ?? '' ) !== 'mp3' ) {
							continue;
						}
						// the best quality up to 128 kbps (small files), else the smallest there is
						$kbs = (int) ( $m['kbs'] ?? 0 );
						$rank = $kbs <= 128 ? 1000 + $kbs : 1000 - $kbs;
						if ( ! $best || $rank > $best['rank'] ) {
							$best = array( 'rank' => $rank, 'path' => (string) $m['path'], 'ext' => 'mp3' );
						}
					}
					if ( $best ) {
						$out[ $id ] = array(
							'name' => (string) ( $r['english_name'] ?? $r['name'] ?? $id ),
							'lang' => (string) ( $r['language_code'] ?? '' ),
							'path' => $best['path'],
							'ext'  => $best['ext'],
						);
					}
				}
				uasort( $out, function ( $a, $b ) {
					$al = $a['lang'] === 'ar' ? 0 : 1;
					$bl = $b['lang'] === 'ar' ? 0 : 1;
					return $al <=> $bl ?: strcmp( $a['lang'] . $a['name'], $b['lang'] . $b['name'] );
				} );
				return $out;
			}
		);
	}

	public static function audio_url( $reciter_id, $global_ayah ) {
		$r = self::reciters();
		if ( empty( $r[ $reciter_id ] ) ) {
			return '';
		}
		return self::AUDIO_HOST . ltrim( $r[ $reciter_id ]['path'], '/' ) . (int) $global_ayah . '.' . $r[ $reciter_id ]['ext'];
	}

	/**
	 * The text of one surah in the editions asked for, cached for 30 days.
	 * Returns array( 'ar' => array( ayah => text ), 'tr' => array( id => array( ayah => text ) ), 'g' => array( ayah => global ) )
	 * or WP_Error. $arabic is "quran-uthmani" or "quran-tajweed".
	 */
	public static function surah_text( $surah, array $translation_ids, $arabic ) {
		$surah = (int) $surah;
		$ids   = array_merge( array( $arabic ), $translation_ids );
		$k     = 'globalquran_txt_' . $surah . '_' . md5( implode( '|', $ids ) . Global_Quran_Settings::api_base() );
		$hit   = get_transient( $k );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$j = self::get( '/v1/surah/' . $surah . '/' . implode( '%7C', array_map( 'rawurlencode', $ids ) ), 25 );
		if ( is_wp_error( $j ) ) {
			return $j;
		}
		$q = $j['quran'] ?? array();
		if ( empty( $q[ $arabic ] ) ) {
			return new WP_Error( 'globalquran_empty', __( 'The Quran text did not come back. Try again in a moment.', 'global-quran' ) );
		}
		$out = array( 'ar' => array(), 'tr' => array(), 'g' => array() );
		foreach ( $q[ $arabic ] as $global => $row ) {
			$n               = (int) $row['ayah'];
			$out['ar'][ $n ] = trim( (string) $row['verse'] );
			$out['g'][ $n ]  = (int) $global;
		}
		foreach ( $translation_ids as $id ) {
			if ( empty( $q[ $id ] ) ) {
				continue;
			}
			foreach ( $q[ $id ] as $row ) {
				$out['tr'][ $id ][ (int) $row['ayah'] ] = trim( (string) $row['verse'] );
			}
		}
		ksort( $out['ar'] );
		set_transient( $k, $out, 30 * DAY_IN_SECONDS );
		return $out;
	}

	/**
	 * The mushaf glyph words of ayahs $from..$to of a surah (the same data the reader draws from, one glyph per word from that
	 * word's page font). Returns array( ayah => array( array( glyph, arabic, page, is_end ), ... ) ), or array() when it cannot be had
	 * (the card then falls back to plain text). Cached for 30 days per range.
	 */
	public static function qcf_range( $surah, $from, $to ) {
		$surah = (int) $surah;
		$k     = 'globalquran_qcf_' . $surah . '_' . (int) $from . '_' . (int) $to;
		$hit   = get_transient( $k );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$res = wp_remote_get( self::ASSETS_HOST . '/quran_data/qcf/' . $surah . '.json', array( 'timeout' => 20, 'user-agent' => 'GlobalQuran-WordPress/' . GLOBAL_QURAN_VERSION ) );
		if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) !== 200 ) {
			return array();
		}
		$j = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $j ) ) {
			return array();
		}
		$out = array();
		for ( $n = (int) $from; $n <= (int) $to; $n++ ) {
			if ( empty( $j[ $n - 1 ] ) || ! is_array( $j[ $n - 1 ] ) ) {
				continue;
			}
			foreach ( $j[ $n - 1 ] as $w ) {
				if ( is_array( $w ) && isset( $w[0], $w[1], $w[4] ) ) {
					$out[ $n ][] = array( (string) $w[0], (string) $w[1], (int) $w[4], ! empty( $w[5] ) );
				}
			}
		}
		if ( $out ) {
			set_transient( $k, $out, 30 * DAY_IN_SECONDS );
		}
		return $out;
	}

	public static function clear_cache() {
		global $wpdb;
		$like = $wpdb->esc_like( '_transient_globalquran_' ) . '%';
		$like2 = $wpdb->esc_like( '_transient_timeout_globalquran_' ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $like2 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
