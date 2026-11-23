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
 * Text Domain:       globalquran
 *
 * This is the second major version of the original "globalquran" plugin (same folder and file name, so existing
 * installs are offered it as an update). The old {GlobalQuran} tag still works.
 */

defined( 'ABSPATH' ) || exit;

define( 'GQ_VERSION', '2.0.0' );
define( 'GQ_FILE', __FILE__ );
define( 'GQ_DIR', plugin_dir_path( __FILE__ ) );
define( 'GQ_URL', plugin_dir_url( __FILE__ ) );

require_once GQ_DIR . 'includes/class-gq-settings.php';
require_once GQ_DIR . 'includes/class-gq-api.php';
require_once GQ_DIR . 'includes/class-gq-reader.php';
require_once GQ_DIR . 'includes/class-gq-verse.php';
require_once GQ_DIR . 'includes/class-gq-widget.php';
require_once GQ_DIR . 'includes/class-gq-admin.php';
require_once GQ_DIR . 'includes/class-gq-plugin.php';

register_activation_hook( __FILE__, array( 'GQ_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'GQ_Plugin', 'boot' ) );
