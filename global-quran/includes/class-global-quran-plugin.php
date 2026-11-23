<?php
/**
 * Boot, activation, upgrade from the 1.x plugin, blocks and widget.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Plugin {

	public static function boot() {
		self::maybe_upgrade();
		Global_Quran_Reader::init();
		Global_Quran_Verse::init();
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
		add_action( 'widgets_init', function () {
			register_widget( 'Global_Quran_Widget' );
		} );
		add_action( 'enqueue_block_editor_assets', function () {
			wp_enqueue_style( 'gq-card' );
		} );
		if ( is_admin() ) {
			Global_Quran_Admin::init();
		}
	}

	public static function activate() {
		if ( get_option( Global_Quran_Settings::OPTION ) === false ) {
			add_option( Global_Quran_Settings::OPTION, Global_Quran_Settings::defaults(), '', false );
		}
		self::maybe_upgrade();
		set_transient( 'gq_activated', 1, 60 );
	}

	/**
	 * 1.x kept three options (a key that was never released, and two CSS addresses for the old site's markup).
	 * They are retired; a key has to be added again, because from 2.0 it is required.
	 */
	public static function maybe_upgrade() {
		$have = get_option( Global_Quran_Settings::OPTION );
		if ( is_array( $have ) && (int) ( $have['db'] ?? 0 ) >= Global_Quran_Settings::DB_VERSION ) {
			return;
		}
		foreach ( array( 'gq_key', 'gq_css_url', 'gq_css_print_url' ) as $old ) {
			delete_option( $old );
		}
		Global_Quran_Settings::write( array_merge( Global_Quran_Settings::defaults(), is_array( $have ) ? $have : array(), array( 'db' => Global_Quran_Settings::DB_VERSION ) ) );
	}

	/** Null when the key is there; otherwise what to print instead (a note for admins, nothing for visitors). */
	public static function gate() {
		if ( Global_Quran_Settings::has_key() ) {
			return null;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return '<p class="gq-problem">' . sprintf(
				/* translators: %s: link to the settings page */
				esc_html__( 'Global Quran needs an API key before it can show anything. %s (only site administrators see this note).', 'global-quran' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=globalquran' ) ) . '">' . esc_html__( 'Add your free key', 'global-quran' ) . '</a>'
			) . '</p>';
		}
		return '';
	}

	public static function register_blocks() {
		wp_register_script(
			'gq-blocks',
			GLOBAL_QURAN_URL . 'blocks/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			GLOBAL_QURAN_VERSION,
			true
		);
		// the lists are only fetched when the block editor opens, never on a visitor's page view
		add_action( 'enqueue_block_editor_assets', function () {
			wp_localize_script(
				'gq-blocks',
				'GQ_BLOCKS',
				array(
					'hasKey'       => Global_Quran_Settings::has_key(),
					'settings'     => admin_url( 'admin.php?page=globalquran' ),
					'surahs'       => Global_Quran_Settings::has_key() ? self::surah_options() : array(),
					'translations' => Global_Quran_Settings::has_key() ? self::translation_options() : array(),
				)
			);
		}, 5 );

		register_block_type( GLOBAL_QURAN_DIR . 'blocks/reader', array( 'render_callback' => array( __CLASS__, 'render_reader_block' ) ) );
		register_block_type( GLOBAL_QURAN_DIR . 'blocks/verse', array( 'render_callback' => array( __CLASS__, 'render_verse_block' ) ) );
	}

	public static function render_reader_block( $attrs ) {
		return Global_Quran_Reader::render( self::only_set( $attrs ) );
	}

	public static function render_verse_block( $attrs ) {
		$atts = self::only_set( $attrs );
		if ( isset( $atts['look'] ) ) { // the block calls it "look" because "style" is reserved by WordPress for blocks
			$atts['style'] = $atts['look'];
			unset( $atts['look'] );
		}
		return Global_Quran_Verse::render( $atts );
	}

	/** Block attributes the editor left unset mean "use the settings". */
	private static function only_set( $attrs ) {
		$out = array();
		foreach ( (array) $attrs as $k => $v ) {
			if ( $v === null || $v === '' ) {
				continue;
			}
			$out[ $k ] = is_bool( $v ) ? ( $v ? 'yes' : 'no' ) : $v;
		}
		return $out;
	}

	private static function surah_options() {
		$out = array();
		foreach ( Global_Quran_API::surahs() as $n => $s ) {
			$out[] = array( 'n' => $n, 'name' => $s['name'], 'ayahs' => $s['ayahs'] );
		}
		return $out;
	}

	private static function translation_options() {
		$out = array();
		foreach ( Global_Quran_API::translations() as $id => $t ) {
			$out[] = array( 'id' => $id, 'label' => strtoupper( $t['lang'] ) . ' · ' . $t['name'] );
		}
		return $out;
	}
}
