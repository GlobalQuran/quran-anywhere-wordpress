<?php
/**
 * The settings screen: Start (API key) then Reader, Verse card, Appearance, Visitors, Advanced, How to use.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Admin {

	const SLUG = 'globalquran';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'key_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GLOBAL_QURAN_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'wp_ajax_globalquran_save_key', array( __CLASS__, 'ajax_save_key' ) );
		add_action( 'wp_ajax_globalquran_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'admin_post_globalquran_clear_cache', array( __CLASS__, 'post_clear_cache' ) );
		add_action( 'admin_post_globalquran_reset', array( __CLASS__, 'post_reset' ) );
		add_action( 'admin_post_globalquran_create_page', array( __CLASS__, 'post_create_page' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Global Quran', 'globalquran' ),
			__( 'Global Quran', 'globalquran' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'page' ),
			GLOBAL_QURAN_URL . 'assets/img/menu.png',
			58
		);
	}

	public static function register() {
		register_setting(
			'globalquran',
			Global_Quran_Settings::OPTION,
			array( 'type' => 'array', 'sanitize_callback' => array( 'Global_Quran_Settings', 'sanitize' ), 'default' => Global_Quran_Settings::defaults() )
		);
		// after activation, open the settings (the key is the first thing to do)
		if ( get_transient( 'globalquran_activated' ) && ! isset( $_GET['activate-multi'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_transient( 'globalquran_activated' );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
			exit;
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'globalquran' ) . '</a>' );
		return $links;
	}

	public static function key_notice() {
		if ( Global_Quran_Settings::has_key() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || $screen->id === 'toplevel_page_' . self::SLUG || ! in_array( $screen->base, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Global Quran</strong>: ' . sprintf(
			/* translators: %s: link */
			esc_html__( 'add your free API key to start showing the Quran on your site. %s', 'globalquran' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Add it now', 'globalquran' ) . '</a>'
		) . '</p></div>';
	}

	/* ------------------------------------------------------------ assets */

	public static function assets( $hook ) {
		if ( $hook !== 'toplevel_page_' . self::SLUG ) {
			return;
		}
		wp_enqueue_style( 'globalquran-admin', GLOBAL_QURAN_URL . 'assets/css/admin.css', array(), GLOBAL_QURAN_VERSION );
		wp_enqueue_style( 'globalquran-mushaf' );
		wp_enqueue_script( 'globalquran-card' );
		wp_enqueue_script( 'globalquran-admin', GLOBAL_QURAN_URL . 'assets/js/admin.js', array(), GLOBAL_QURAN_VERSION, true );

		$s       = Global_Quran_Settings::all();
		$surahs  = array();
		$trs     = array();
		if ( Global_Quran_Settings::has_key() ) {
			foreach ( Global_Quran_API::surahs() as $n => $x ) {
				$surahs[] = array( 'n' => $n, 'name' => $x['name'], 'ayahs' => $x['ayahs'] );
			}
			foreach ( Global_Quran_API::translations() as $id => $t ) {
				$trs[] = array( 'id' => $id, 'name' => $t['name'], 'lang' => $t['lang'], 'langName' => self::lang_name( $t['lang'] ) );
			}
		}
		wp_localize_script(
			'globalquran-admin',
			'globalquranAdmin',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'globalquran_admin' ),
				'hasKey'    => Global_Quran_Settings::has_key(),
				'readerBase' => Global_Quran_Settings::reader_base(),
				'apiBase'   => trim( (string) $s['api_url'] ) !== '' ? Global_Quran_Settings::api_base() : '',
				'key'       => Global_Quran_Settings::clean_key( $s['api_key'] ),
				'host'      => wp_parse_url( home_url(), PHP_URL_HOST ),
				'surahs'    => $surahs,
				'translations' => $trs,
				'saved'     => $s,
				'i18n'      => array(
					'checking' => __( 'Checking the key with Global Quran…', 'globalquran' ),
					'ok'       => __( 'Key verified. Opening your settings…', 'globalquran' ),
					'empty'    => __( 'Paste your key first.', 'globalquran' ),
					'copied'   => __( 'Copied', 'globalquran' ),
					'copy'     => __( 'Copy shortcode', 'globalquran' ),
					'add'      => __( '+ Add translation', 'globalquran' ),
					'none'     => __( 'None (Arabic only)', 'globalquran' ),
					'wait'     => __( 'Loading preview…', 'globalquran' ),
					'whole'    => __( 'whole surah', 'globalquran' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------ page */

	private static function tabs() {
		return array(
			'start'    => __( 'Start', 'globalquran' ),
			'reader'   => __( 'Reader', 'globalquran' ),
			'verse'    => __( 'Verse card', 'globalquran' ),
			'look'     => __( 'Appearance', 'globalquran' ),
			'visitors' => __( 'Visitors', 'globalquran' ),
			'advanced' => __( 'Advanced', 'globalquran' ),
			'help'     => __( 'How to use', 'globalquran' ),
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$has  = Global_Quran_Settings::has_key();
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = $has ? 'verse' : 'start';
		}
		if ( ! $has ) {
			$tab = 'start';
		}
		$s = Global_Quran_Settings::all();
		?>
		<div class="wrap gq-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Global Quran', 'globalquran' ); ?></h1>
			<div class="gq-hero<?php echo $has ? '' : ' gq-nokey'; ?>">
				<img src="<?php echo esc_url( GLOBAL_QURAN_URL . 'assets/img/icon-192.png' ); ?>" alt="" width="62" height="62">
				<div>
					<div class="gq-h1"><?php esc_html_e( 'Global Quran', 'globalquran' ); ?></div>
					<p><?php esc_html_e( 'Read, translate and listen to the Quran on your own site.', 'globalquran' ); ?></p>
				</div>
				<div class="gq-st"><i></i><span><?php echo $has ? esc_html__( 'Connected', 'globalquran' ) : esc_html__( 'API key needed', 'globalquran' ); ?></span></div>
				<div class="gq-hero-ar" aria-hidden="true">القرآن</div>
			</div>

			<nav class="gq-tabs" aria-label="<?php esc_attr_e( 'Global Quran settings', 'globalquran' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) :
					$locked = ! $has && $slug !== 'start';
					if ( $has && $slug === 'start' ) {
						$label = __( 'Start', 'globalquran' );
					}
					if ( $locked ) : ?>
						<span class="gq-lock" title="<?php esc_attr_e( 'Add your API key first', 'globalquran' ); ?>"><?php echo esc_html( $label ); ?> <span aria-hidden="true">🔒</span></span>
					<?php else : ?>
						<a class="<?php echo $tab === $slug ? 'on' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endif;
				endforeach; ?>
			</nav>

			<?php self::flash(); ?>
			<?php
			switch ( $tab ) {
				case 'reader':
					self::tab_reader( $s );
					break;
				case 'verse':
					self::tab_verse( $s );
					break;
				case 'look':
					self::tab_look( $s );
					break;
				case 'visitors':
					self::tab_visitors( $s );
					break;
				case 'advanced':
					self::tab_advanced( $s );
					break;
				case 'help':
					self::tab_help( $s );
					break;
				default:
					self::tab_start( $s );
			}
			?>
		</div>
		<?php
	}

	private static function flash() {
		// phpcs:ignore WordPress.Security.NonceVerification
		$m = isset( $_GET['globalquran_msg'] ) ? sanitize_key( wp_unslash( $_GET['globalquran_msg'] ) ) : '';
		$texts = array(
			'cache'  => __( 'Verse cache cleared.', 'globalquran' ),
			'reset'  => __( 'Settings restored to their defaults. Your API key was kept.', 'globalquran' ),
			'page'   => __( 'Your Quran page is ready.', 'globalquran' ),
		);
		if ( isset( $texts[ $m ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $m ] ) . '</p></div>';
		}
		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'globalquran' ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------ helpers for the forms */

	private static function f( $name ) {
		return Global_Quran_Settings::OPTION . '[' . $name . ']';
	}

	private static function form_open( $tab_flag ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '" class="gq-form">';
		settings_fields( 'globalquran' );
		echo '<input type="hidden" name="' . esc_attr( self::f( $tab_flag ) ) . '" value="1">';
	}

	private static function form_close() {
		echo '<p class="gq-save">';
		submit_button( __( 'Save changes', 'globalquran' ), 'primary gq-btn', 'submit', false );
		echo '</p></form>';
	}

	private static function seg( $name, $value, array $options, $class = '' ) {
		echo '<span class="gq-seg ' . esc_attr( $class ) . '" role="radiogroup">';
		foreach ( $options as $v => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( self::f( $name ) ) . '" value="' . esc_attr( $v ) . '"' . checked( (string) $value, (string) $v, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</span>';
	}

	private static function toggle( $name, $on, $attr = '' ) {
		echo '<label class="gq-sw"><input type="checkbox" name="' . esc_attr( self::f( $name ) ) . '" value="1"' . checked( (bool) $on, true, false ) . ' ' . $attr . '><span class="gq-track"></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $attr is plain markup written in this file
	}

	private static function surah_select( $name, $value, $with_any = false, $id = '' ) {
		echo '<select name="' . esc_attr( $name ) . '"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>';
		if ( $with_any ) {
			echo '<option value="0"' . selected( (int) $value, 0, false ) . '>' . esc_html__( 'Where the visitor stopped last time', 'globalquran' ) . '</option>';
		}
		foreach ( Global_Quran_API::surahs() as $n => $x ) {
			echo '<option value="' . (int) $n . '"' . selected( (int) $value, $n, false ) . '>' . (int) $n . '. ' . esc_html( $x['name'] ) . '</option>';
		}
		echo '</select>';
	}

	private static function tr_picker( $name, array $selected ) {
		$all = Global_Quran_API::translations();
		echo '<div class="gq-trpicker" data-name="' . esc_attr( self::f( $name ) ) . '">';
		echo '<div class="gq-chips">';
		foreach ( $selected as $id ) {
			$label = isset( $all[ $id ] ) ? self::lang_name( $all[ $id ]['lang'] ) . ' · ' . $all[ $id ]['name'] : $id;
			echo '<span class="gq-chip" data-id="' . esc_attr( $id ) . '">' . esc_html( $label )
				. '<button type="button" class="gq-x" aria-label="' . esc_attr__( 'Remove', 'globalquran' ) . '">×</button>'
				. '<input type="hidden" name="' . esc_attr( self::f( $name ) ) . '[]" value="' . esc_attr( $id ) . '"></span>';
		}
		echo '</div><div class="gq-addtr"><select class="gq-trsel"><option value="">' . esc_html__( '+ Add a translation…', 'globalquran' ) . '</option>';
		$by = array();
		foreach ( $all as $id => $t ) {
			$by[ self::lang_name( $t['lang'] ) ][ $id ] = $t['name'];
		}
		ksort( $by );
		foreach ( $by as $lang => $items ) {
			echo '<optgroup label="' . esc_attr( $lang ) . '">';
			foreach ( $items as $id => $nm ) {
				echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $nm ) . '</option>';
			}
			echo '</optgroup>';
		}
		echo '</select></div></div>';
	}

	public static function lang_name( $code ) {
		static $map = array(
			'ar' => 'Arabic', 'az' => 'Azerbaijani', 'bg' => 'Bulgarian', 'bn' => 'Bengali', 'bs' => 'Bosnian', 'cs' => 'Czech', 'de' => 'German', 'dv' => 'Divehi',
			'en' => 'English', 'es' => 'Spanish', 'fa' => 'Persian', 'fi' => 'Finnish', 'fr' => 'French', 'ha' => 'Hausa', 'he' => 'Hebrew', 'hi' => 'Hindi', 'id' => 'Indonesian',
			'it' => 'Italian', 'ja' => 'Japanese', 'ko' => 'Korean', 'ku' => 'Kurdish', 'ml' => 'Malayalam', 'ms' => 'Malay', 'nl' => 'Dutch', 'no' => 'Norwegian', 'pl' => 'Polish',
			'ps' => 'Pashto', 'pt' => 'Portuguese', 'ro' => 'Romanian', 'ru' => 'Russian', 'sd' => 'Sindhi', 'si' => 'Sinhala', 'so' => 'Somali', 'sq' => 'Albanian', 'sv' => 'Swedish',
			'sw' => 'Swahili', 'ta' => 'Tamil', 'tg' => 'Tajik', 'th' => 'Thai', 'tr' => 'Turkish', 'tt' => 'Tatar', 'ug' => 'Uyghur', 'uk' => 'Ukrainian', 'ur' => 'Urdu', 'uz' => 'Uzbek',
			'vi' => 'Vietnamese', 'zh' => 'Chinese', 'am' => 'Amharic', 'ber' => 'Berber', 'ca' => 'Catalan', 'da' => 'Danish', 'el' => 'Greek', 'ky' => 'Kyrgyz', 'kk' => 'Kazakh', 'lt' => 'Lithuanian', 'mk' => 'Macedonian', 'ne' => 'Nepali', 'ti' => 'Tigrinya', 'yo' => 'Yoruba',
		);
		return $map[ $code ] ?? strtoupper( $code );
	}

	/** No frame inside wp-admin: a link that opens the reader in a new tab (admin.js adds the settings on screen to it). */
	private static function preview_box() {
		?>
		<div class="gq-card-box gq-sticky">
			<h3><?php esc_html_e( 'Preview', 'globalquran' ); ?></h3>
			<div class="gq-in">
				<p><a class="button button-primary" id="gq-reader-open" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( Global_Quran_Settings::reader_base() ); ?>"><?php esc_html_e( 'Preview the reader in a new tab', 'globalquran' ); ?> <span aria-hidden="true">↗</span></a></p>
				<p class="description"><?php esc_html_e( 'Opens the reader on GlobalQuran.com with the settings on this screen, before you save them.', 'globalquran' ); ?></p>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ tabs */

	private static function tab_start( $s ) {
		$has = Global_Quran_Settings::has_key();
		?>
		<div class="gq-two gq-gate">
			<div class="gq-card-box gq-big">
				<?php if ( $has ) : ?>
					<h2><?php esc_html_e( 'You are connected.', 'globalquran' ); ?></h2>
					<p><?php esc_html_e( 'Your key is saved. Here is where to go next:', 'globalquran' ); ?></p>
					<ol class="gq-next">
						<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=globalquran&tab=reader' ) ); ?>"><?php esc_html_e( 'Reader', 'globalquran' ); ?></a>: <?php esc_html_e( 'the whole Quran on one page.', 'globalquran' ); ?></li>
						<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=globalquran&tab=verse' ) ); ?>"><?php esc_html_e( 'Verse card', 'globalquran' ); ?></a>: <?php esc_html_e( 'one ayah or a range, for posts and sidebars.', 'globalquran' ); ?></li>
						<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=globalquran&tab=help' ) ); ?>"><?php esc_html_e( 'How to use', 'globalquran' ); ?></a>: <?php esc_html_e( 'shortcodes, blocks and the widget.', 'globalquran' ); ?></li>
					</ol>
				<?php else : ?>
					<h2><?php esc_html_e( 'Welcome. One step before you start.', 'globalquran' ); ?></h2>
					<p class="gq-muted"><?php esc_html_e( 'Global Quran needs a free API key. It is how the Quran text, translations and audio reach your site, and it shows you your own usage.', 'globalquran' ); ?></p>
					<div class="gq-step"><span class="gq-n">1</span><div><strong><?php esc_html_e( 'Get your free key', 'globalquran' ); ?></strong><br>
						<a href="https://docs.globalquran.com" target="_blank" rel="noopener"><?php esc_html_e( 'Open docs.globalquran.com', 'globalquran' ); ?></a>
						<?php
						printf(
							/* translators: %s: the site's domain */
							' · ' . esc_html__( 'sign in, create a key and restrict it to %s so nobody else can use it.', 'globalquran' ),
							'<code>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</code>'
						); ?></div></div>
					<div class="gq-step"><span class="gq-n">2</span><div class="gq-grow"><strong><?php esc_html_e( 'Paste it here', 'globalquran' ); ?></strong>
						<?php self::key_form( 'gate' ); ?></div></div>
					<div class="gq-step"><span class="gq-n">3</span><div><strong><?php esc_html_e( 'Start', 'globalquran' ); ?></strong><br><?php esc_html_e( 'Every other tab unlocks, with a ready “Full reader” and verse cards.', 'globalquran' ); ?></div></div>
				<?php endif; ?>
			</div>
			<div class="gq-side">
				<?php if ( ! $has ) : ?>
				<div class="gq-card-box"><h3><?php esc_html_e( 'Until a key is added', 'globalquran' ); ?></h3><div class="gq-in">
					<p class="gq-lockrow"><span>🔒</span><span><?php esc_html_e( 'All settings tabs are locked.', 'globalquran' ); ?></span></p>
					<p class="gq-lockrow"><span>👁</span><span><?php esc_html_e( 'Pages with the reader or a verse card show a short note to site admins only. Visitors see nothing broken.', 'globalquran' ); ?></span></p>
					<p class="gq-lockrow"><span>🔔</span><span><?php esc_html_e( 'A reminder shows on the Plugins and Dashboard screens.', 'globalquran' ); ?></span></p>
				</div></div>
				<?php endif; ?>
				<div class="gq-card-box"><h3><?php esc_html_e( 'Updating from the old plugin?', 'globalquran' ); ?></h3><div class="gq-in">
					<p><?php esc_html_e( 'Your existing {GlobalQuran} tags keep working once a key is added. The old CSS address settings are gone; there is nothing else to do.', 'globalquran' ); ?></p>
				</div></div>
			</div>
		</div>
		<?php
	}

	/** The key field with its Verify button (used on Start and in Advanced). */
	private static function key_form( $where ) {
		?>
		<div class="gq-keyrow">
			<input type="text" class="gq-keyin" id="gq-keyin-<?php echo esc_attr( $where ); ?>" placeholder="<?php esc_attr_e( 'Paste your key', 'globalquran' ); ?>" autocomplete="off" spellcheck="false">
			<button type="button" class="button button-primary gq-btn gq-verify"><?php echo $where === 'gate' ? esc_html__( 'Verify & continue', 'globalquran' ) : esc_html__( 'Verify & save', 'globalquran' ); ?></button>
		</div>
		<div class="gq-keymsg" aria-live="polite"></div>
		<?php
	}

	private static function tab_reader( $s ) {
		?>
		<div class="gq-two">
			<?php self::form_open( '_tab_reader' ); ?>
			<div class="gq-card-box"><div class="gq-in">
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Opens at', 'globalquran' ); ?></label><div>
					<?php self::surah_select( self::f( 'surah' ), $s['surah'], true ); ?>
					<span class="gq-ayahwrap"><?php esc_html_e( 'ayah', 'globalquran' ); ?> <input type="number" min="1" max="286" name="<?php echo esc_attr( self::f( 'ayah' ) ); ?>" value="<?php echo (int) $s['ayah']; ?>" class="small-text"></span>
					<p class="description"><?php esc_html_e( 'Leave on “where the visitor stopped” and the reader remembers each person’s place.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Translations', 'globalquran' ); ?></label><div>
					<?php self::tr_picker( 'translations', (array) $s['translations'] ); ?>
					<p class="description"><?php esc_html_e( 'Shown in this order. Remove all of them for Arabic only.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Arabic text', 'globalquran' ); ?></label><div>
					<?php self::seg( 'font', $s['font'], array( 'mushaf' => __( 'Mushaf pages', 'globalquran' ), 'amiri' => 'Amiri Quran', 'me' => 'Me Quran' ) ); ?>
					<p class="description"><?php esc_html_e( 'Mushaf pages looks like the printed Madinah mushaf, with tajweed colours.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Surah list', 'globalquran' ); ?></label><div><?php self::toggle( 'sidebar', $s['sidebar'] ); ?> <span class="description"><?php esc_html_e( 'Show the list of surahs on the left. Needs at least 1100px of width.', 'globalquran' ); ?></span></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Audio player', 'globalquran' ); ?></label><div><?php self::toggle( 'player', $s['player'] ); ?></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Height', 'globalquran' ); ?></label><div><input type="number" min="200" max="3000" step="10" name="<?php echo esc_attr( self::f( 'height' ) ); ?>" value="<?php echo (int) $s['height']; ?>" class="small-text"> px
					<p class="description"><?php esc_html_e( 'The reader scrolls inside this frame.', 'globalquran' ); ?></p></div></div>
			</div></div>
			<?php self::form_close(); ?>
			<div class="gq-side">
				<?php self::preview_box(); ?>
				<div class="gq-card-box"><h3><?php esc_html_e( 'Add the reader', 'globalquran' ); ?></h3><div class="gq-in">
					<pre class="gq-code">[globalquran]</pre>
					<p class="description"><?php esc_html_e( 'or the “Global Quran Reader” block. Each one can override these settings, for example', 'globalquran' ); ?> <code>[globalquran surah="36" theme="night"]</code>.</p>
				</div></div>
			</div>
		</div>
		<?php
	}

	private static function tab_look( $s ) {
		?>
		<div class="gq-two">
			<?php self::form_open( '_tab_look' ); ?>
			<div class="gq-card-box"><div class="gq-in">
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Reader theme', 'globalquran' ); ?></label><div>
					<?php self::seg( 'theme', $s['theme'], array( 'day' => __( 'Day', 'globalquran' ), 'night' => __( 'Night', 'globalquran' ), 'auto' => __( 'Follow the visitor’s device', 'globalquran' ) ) ); ?></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Reader accent colour', 'globalquran' ); ?></label><div>
					<div class="gq-swatches" data-input="accent">
						<?php foreach ( array( 'd5b75b', '2f8f6b', '2f5d8a', 'a8453a', '6b4c9a' ) as $c ) : ?>
							<button type="button" class="gq-sw-c<?php echo $s['accent'] === $c ? ' on' : ''; ?>" style="background:#<?php echo esc_attr( $c ); ?>" data-c="<?php echo esc_attr( $c ); ?>" aria-label="#<?php echo esc_attr( $c ); ?>"></button>
						<?php endforeach; ?>
						<input type="text" class="gq-hex" name="<?php echo esc_attr( self::f( 'accent' ) ); ?>" value="#<?php echo esc_attr( $s['accent'] ); ?>" maxlength="9">
					</div></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Default verse card look', 'globalquran' ); ?></label><div>
					<?php self::seg( 'v_style', $s['v_style'], array( 'day' => __( 'Day', 'globalquran' ), 'night' => __( 'Night', 'globalquran' ), 'match' => __( 'Match my theme', 'globalquran' ) ) ); ?>
					<p class="description"><?php esc_html_e( 'Day and Night use the Global Quran golden frame. Used when a card does not say otherwise.', 'globalquran' ); ?></p></div></div>
			</div></div>
			<?php self::form_close(); ?>
			<div class="gq-side"><?php self::preview_box(); ?></div>
		</div>
		<?php
	}

	private static function tab_verse( $s ) {
		$reciters = Global_Quran_API::reciters();
		?>
		<div class="gq-two">
			<?php self::form_open( '_tab_verse' ); ?>
			<div class="gq-card-box"><div class="gq-in">
				<div class="gq-row gq-builder"><label class="gq-t"><?php esc_html_e( 'Verse', 'globalquran' ); ?></label><div>
					<?php self::surah_select( 'globalquran_b_surah', 112, false, 'gq-b-surah' ); ?>
					<span class="gq-ayahwrap"><?php esc_html_e( 'ayah', 'globalquran' ); ?> <select id="gq-b-from"></select> <?php esc_html_e( 'to', 'globalquran' ); ?> <select id="gq-b-to"></select></span>
					<p class="description"><?php esc_html_e( 'Only for the preview and the shortcode below. It is not saved: each card says which verse it shows.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Translation', 'globalquran' ); ?></label><div>
					<?php self::tr_picker( 'v_translations', (array) $s['v_translations'] ); ?>
					<p class="description"><?php esc_html_e( 'None selected means Arabic only.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Arabic font', 'globalquran' ); ?></label><div>
					<?php self::seg( 'v_font', $s['v_font'], array( 'mushaf' => __( 'Mushaf (same as the reader)', 'globalquran' ), 'amiri' => 'Amiri Quran', 'kfc' => 'KFC Naskh', 'me' => 'Me Quran' ), 'gq-fontseg' ); ?>
					<p class="description"><?php esc_html_e( 'Mushaf is the printed Madinah mushaf look used by the Global Quran reader, with its tajweed colours. The simple fonts are plain text that works everywhere.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Tajweed colours', 'globalquran' ); ?></label><div>
					<?php self::toggle( 'v_tajweed', $s['v_tajweed'], 'id="gq-v-tajweed"' ); ?> <span class="description"><?php esc_html_e( 'Colour the tajweed rules in the Arabic. Not available with Me Quran.', 'globalquran' ); ?></span></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Look', 'globalquran' ); ?></label><div>
					<?php self::seg( 'v_style', $s['v_style'], array( 'day' => __( 'Day', 'globalquran' ), 'night' => __( 'Night', 'globalquran' ), 'match' => __( 'Match my theme', 'globalquran' ) ) ); ?>
					<p class="description"><?php esc_html_e( 'Day and Night are the Global Quran looks with the golden frame. “Match my theme” takes your theme’s text colour and font, with no frame.', 'globalquran' ); ?></p></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Arabic size', 'globalquran' ); ?></label><div><?php self::seg( 'v_size', $s['v_size'], array( 's' => __( 'Small', 'globalquran' ), 'm' => __( 'Medium', 'globalquran' ), 'l' => __( 'Large', 'globalquran' ) ) ); ?></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Alignment', 'globalquran' ); ?></label><div><?php self::seg( 'v_align', $s['v_align'], array( 'center' => __( 'Centre', 'globalquran' ), 'start' => __( 'Start', 'globalquran' ) ) ); ?></div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Show', 'globalquran' ); ?></label><div class="gq-shows">
					<label><?php self::toggle( 'v_arabic', $s['v_arabic'] ); ?> <?php esc_html_e( 'Arabic', 'globalquran' ); ?></label>
					<label><?php self::toggle( 'v_translation', $s['v_translation'] ); ?> <?php esc_html_e( 'Translation', 'globalquran' ); ?></label>
					<label><?php self::toggle( 'v_reference', $s['v_reference'] ); ?> <?php esc_html_e( 'Reference (2:255)', 'globalquran' ); ?></label>
					<label><?php self::toggle( 'v_listen', $s['v_listen'] ); ?> <?php esc_html_e( 'Listen button', 'globalquran' ); ?></label>
					<label><?php self::toggle( 'v_read', $s['v_read'] ); ?> <?php esc_html_e( '“Read in full” link', 'globalquran' ); ?></label>
				</div></div>
				<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Reciter', 'globalquran' ); ?></label><div>
					<select name="<?php echo esc_attr( self::f( 'v_reciter' ) ); ?>">
						<?php foreach ( $reciters as $id => $r ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"<?php selected( $s['v_reciter'], $id ); ?>><?php echo esc_html( self::lang_name( $r['lang'] ) . ' · ' . $r['name'] ); ?></option>
						<?php endforeach; ?>
					</select></div></div>
			</div></div>
			<?php self::form_close(); ?>
			<div class="gq-side gq-sticky">
				<div class="gq-card-box"><h3><?php esc_html_e( 'Preview', 'globalquran' ); ?></h3><div class="gq-in">
					<div class="gq-bgs"><?php esc_html_e( 'Your theme:', 'globalquran' ); ?>
						<button type="button" class="on" data-bg="l" style="background:#fff" aria-label="light"></button>
						<button type="button" data-bg="d" style="background:#14262b" aria-label="dark"></button>
						<button type="button" data-bg="t" style="background:#f7f3ea" aria-label="cream"></button></div>
					<div class="gq-sample l" id="gq-sample"><div id="gq-vmount"><?php esc_html_e( 'Loading preview…', 'globalquran' ); ?></div></div>
				</div></div>
				<div class="gq-card-box"><h3><?php esc_html_e( 'Use it anywhere', 'globalquran' ); ?></h3><div class="gq-in">
					<pre class="gq-code" id="gq-vcode"></pre>
					<p><button type="button" class="button gq-btn-ghost" id="gq-vcopy"><?php esc_html_e( 'Copy shortcode', 'globalquran' ); ?></button></p>
					<p class="description"><?php esc_html_e( 'Also: the “Global Quran Verse” block in the editor, and the “Global Quran Verse card” widget for sidebars and footers. Each can override these defaults.', 'globalquran' ); ?></p>
				</div></div>
			</div>
		</div>
		<?php
	}

	private static function tab_visitors( $s ) {
		?>
		<?php self::form_open( '_tab_visitors' ); ?>
		<div class="gq-card-box"><div class="gq-in">
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Sign-in prompt', 'globalquran' ); ?></label><div><?php self::toggle( 'login', $s['login'] ); ?>
				<p class="description"><?php esc_html_e( 'Reader only. Offers visitors to keep their saved verses on every device. Off: saved verses stay on the visitor’s device.', 'globalquran' ); ?></p></div></div>
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Get the app links', 'globalquran' ); ?></label><div><?php self::toggle( 'apps', $s['apps'] ?? 0 ); ?>
				<p class="description"><?php esc_html_e( 'Reader only. Off by default. On: a “Get the app” row in the reader’s surah menu and, on Android phones, a small card that links to the free Global Quran apps.', 'globalquran' ); ?></p></div></div>
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Who sees the reader', 'globalquran' ); ?></label><div>
				<select name="<?php echo esc_attr( self::f( 'audience' ) ); ?>">
					<option value="everyone"<?php selected( $s['audience'], 'everyone' ); ?>><?php esc_html_e( 'Everyone', 'globalquran' ); ?></option>
					<option value="logged_in"<?php selected( $s['audience'], 'logged_in' ); ?>><?php esc_html_e( 'Only logged-in WordPress users', 'globalquran' ); ?></option>
				</select></div></div>
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Quran page', 'globalquran' ); ?></label><div>
				<?php
				echo wp_kses(
					wp_dropdown_pages(
						array(
							'name'              => self::f( 'quran_page' ),
							'selected'          => (int) $s['quran_page'],
							'show_option_none'  => __( '— none (link to globalquran.com) —', 'globalquran' ),
							'option_none_value' => '0',
							'echo'              => 0,
						)
					),
					array( 'select' => array( 'name' => true, 'id' => true, 'class' => true ), 'option' => array( 'value' => true, 'selected' => true, 'class' => true ) )
				);
				?>
				<a class="button gq-btn-ghost" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=globalquran_create_page' ), 'globalquran_create_page' ) ); ?>"><?php esc_html_e( 'Create a Quran page', 'globalquran' ); ?></a>
				<p class="description"><?php esc_html_e( 'The “Read in full” link on verse cards goes here, opening the reader at that verse.', 'globalquran' ); ?></p></div></div>
		</div></div>
		<?php self::form_close(); ?>
		<?php
	}

	private static function tab_advanced( $s ) {
		$key  = Global_Quran_Settings::clean_key( $s['api_key'] );
		$mask = $key !== '' ? substr( $key, 0, 3 ) . str_repeat( '•', 8 ) . substr( $key, -4 ) : '';
		?>
		<div class="gq-card-box"><div class="gq-in">
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'API key', 'globalquran' ); ?></label><div>
				<code class="gq-mask"><?php echo esc_html( $mask ); ?></code>
				<?php if ( $s['key_checked'] ) : ?><span class="gq-tag"><?php esc_html_e( 'Verified', 'globalquran' ); ?></span><?php endif; ?>
				<p class="description"><?php esc_html_e( 'To change it, paste the new one and press Verify. Verse cards are built on your server, so the key never appears in the page. The full reader needs it in its address: restrict the key to your domain at docs.globalquran.com.', 'globalquran' ); ?></p>
				<?php self::key_form( 'adv' ); ?></div></div>
		</div></div>
		<?php self::form_open( '_tab_adv' ); ?>
		<div class="gq-card-box"><div class="gq-in">
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'API address', 'globalquran' ); ?></label><div><input type="url" class="regular-text" name="<?php echo esc_attr( self::f( 'api_url' ) ); ?>" value="<?php echo esc_attr( $s['api_url'] ); ?>" placeholder="<?php echo esc_attr( Global_Quran_Settings::DEFAULT_API ); ?>"></div></div>
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Reader address', 'globalquran' ); ?></label><div><input type="url" class="regular-text" name="<?php echo esc_attr( self::f( 'reader_url' ) ); ?>" value="<?php echo esc_attr( $s['reader_url'] ); ?>" placeholder="<?php echo esc_attr( Global_Quran_Settings::DEFAULT_READER ); ?>">
				<p class="description"><?php esc_html_e( 'Host the reader yourself? Point to it here. Leave both empty otherwise.', 'globalquran' ); ?></p></div></div>
		</div></div>
		<?php self::form_close(); ?>
		<div class="gq-card-box"><div class="gq-in">
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Verse cache', 'globalquran' ); ?></label><div><?php esc_html_e( 'Verse text is kept for 30 days so cards load fast.', 'globalquran' ); ?>
				<a class="button gq-btn-ghost" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=globalquran_clear_cache' ), 'globalquran_clear_cache' ) ); ?>"><?php esc_html_e( 'Clear cache', 'globalquran' ); ?></a></div></div>
			<div class="gq-row"><label class="gq-t"><?php esc_html_e( 'Reset', 'globalquran' ); ?></label><div>
				<a class="button gq-btn-ghost" data-confirm="<?php esc_attr_e( 'Restore all settings to their defaults? Your API key is kept.', 'globalquran' ); ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=globalquran_reset' ), 'globalquran_reset' ) ); ?>"><?php esc_html_e( 'Restore defaults', 'globalquran' ); ?></a></div></div>
		</div></div>
		<?php
	}

	private static function tab_help( $s ) {
		?>
		<div class="gq-card-box"><div class="gq-in gq-help">
			<h3><?php esc_html_e( 'The reader (the whole Quran)', 'globalquran' ); ?></h3>
			<pre class="gq-code">[globalquran]
[globalquran surah="36" translation="en.sahih,ur.jalandhry" theme="night" height="600"]</pre>
			<p class="description"><?php esc_html_e( 'Options: surah, ayah, translation (ids, or none), theme (day, night, auto), accent (hex colour), font (mushaf, amiri, me), sidebar, player, login, apps (yes or no), height (px). Anything you leave out comes from your settings. The old {GlobalQuran} tag still shows the reader.', 'globalquran' ); ?></p>

			<h3><?php esc_html_e( 'Verse cards (one ayah or a range)', 'globalquran' ); ?></h3>
			<pre class="gq-code">[globalquran_verse ref="2:255"]
[globalquran_verse ref="112:1-4" style="night" tajweed="yes"]
[globalquran_verse surah="36" from="1" to="5" translation="en.sahih,fr.hamidullah" listen="no"]</pre>
			<p class="description"><?php esc_html_e( 'Options: ref (2:255, 112:1-4, or a surah number) or surah / ayah / from / to, translation (ids, or none), style (day, night, match), font (mushaf, amiri, kfc, me), tajweed, size (s, m, l), align (center, start), arabic, reference, listen, link (yes or no), reciter.', 'globalquran' ); ?></p>

			<h3><?php esc_html_e( 'Blocks and widget', 'globalquran' ); ?></h3>
			<p><?php esc_html_e( 'In the editor, add “Global Quran Reader” or “Global Quran Verse”. In Appearance → Widgets (or the site editor), add “Global Quran Verse card” to a sidebar or footer.', 'globalquran' ); ?></p>

			<h3><?php esc_html_e( 'Translation ids', 'globalquran' ); ?></h3>
			<p><?php esc_html_e( 'Pick translations on the Reader or Verse card tab. The ids (en.sahih, ur.jalandhry…) are listed at docs.globalquran.com.', 'globalquran' ); ?></p>
		</div></div>
		<?php
	}

	/* ------------------------------------------------------------ actions */

	private static function check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'globalquran' ) ), 403 );
		}
		check_ajax_referer( 'globalquran_admin', 'nonce' );
	}

	public static function ajax_save_key() {
		self::check();
		// the nonce and the capability are checked in self::check() just above
		$key = isset( $_POST['key'] ) ? Global_Quran_Settings::clean_key( sanitize_text_field( wp_unslash( $_POST['key'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$res = Global_Quran_API::check_key( $key );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		Global_Quran_Settings::update( array( 'api_key' => $key, 'key_checked' => 1 ) );
		Global_Quran_API::clear_cache();
		wp_send_json_success( array( 'next' => admin_url( 'admin.php?page=' . self::SLUG . '&tab=verse' ) ) );
	}

	/** Renders a real card with the values on the screen (not yet saved). */
	public static function ajax_preview() {
		self::check();
		$g = function ( $k, $d = '' ) {
			return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : $d; // phpcs:ignore WordPress.Security.NonceVerification -- checked in self::check()
		};
		$atts = array(
			'ref'         => $g( 'ref', '112:1-4' ),
			'style'       => $g( 'style' ),
			'font'        => $g( 'font' ),
			'size'        => $g( 'size' ),
			'align'       => $g( 'align' ),
			'tajweed'     => $g( 'tajweed', 'no' ),
			'arabic'      => $g( 'arabic', 'yes' ),
			'reference'   => $g( 'reference', 'yes' ),
			'listen'      => $g( 'listen', 'yes' ),
			'link'        => $g( 'link', 'yes' ),
			'reciter'     => $g( 'reciter' ),
			'translation' => $g( 'translation', 'none' ),
		);
		$atts = array_filter( $atts, function ( $v ) { return $v !== ''; } );
		$html = Global_Quran_Verse::render( $atts );
		wp_send_json_success( array( 'html' => $html !== '' ? $html : '' ) );
	}

	private static function back( $msg, $tab = 'advanced' ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab . '&globalquran_msg=' . $msg ) );
		exit;
	}

	public static function post_clear_cache() {
		check_admin_referer( 'globalquran_clear_cache' );
		if ( current_user_can( 'manage_options' ) ) {
			Global_Quran_API::clear_cache();
		}
		self::back( 'cache' );
	}

	public static function post_reset() {
		check_admin_referer( 'globalquran_reset' );
		if ( current_user_can( 'manage_options' ) ) {
			$keep = array_intersect_key( Global_Quran_Settings::all(), array_flip( array( 'api_key', 'key_checked' ) ) );
			Global_Quran_Settings::write( array_merge( Global_Quran_Settings::defaults(), $keep ) );
		}
		self::back( 'reset' );
	}

	public static function post_create_page() {
		check_admin_referer( 'globalquran_create_page' );
		if ( ! current_user_can( 'publish_pages' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'globalquran' ) );
		}
		$id = wp_insert_post(
			array(
				'post_title'   => __( 'Quran', 'globalquran' ),
				'post_name'    => 'quran',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => "<!-- wp:shortcode -->\n[globalquran]\n<!-- /wp:shortcode -->",
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			Global_Quran_Settings::update( array( 'quran_page' => (int) $id ) );
		}
		self::back( 'page', 'visitors' );
	}
}
