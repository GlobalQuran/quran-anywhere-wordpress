<?php
/**
 * Plugin Name:       Global Quran
 * Plugin URI:        https://docs.globalquran.com/embed
 * Description:       Put the Quran on your site: the full reader (read, translate, listen) and verse cards for one ayah or a range, as a shortcode, a block or a widget. Needs a free Global Quran API key.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Basit
 * Author URI:        https://globalquran.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       global-quran
 */

defined( 'ABSPATH' ) || exit;

define( 'GLOBAL_QURAN_VERSION', '2.0.0' );
define( 'GLOBAL_QURAN_FILE', __FILE__ );
define( 'GLOBAL_QURAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GLOBAL_QURAN_URL', plugin_dir_url( __FILE__ ) );

require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-settings.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-api.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-reader.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-verse.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-widget.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-admin.php';
require_once GLOBAL_QURAN_DIR . 'includes/class-global-quran-plugin.php';

register_activation_hook( __FILE__, array( 'Global_Quran_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'Global_Quran_Plugin', 'boot' ) );
