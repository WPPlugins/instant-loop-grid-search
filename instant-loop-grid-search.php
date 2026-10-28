<?php
/**
 * Plugin Name: Loop Grid Filter Suite for Elementor
 * Description: Free live search, taxonomy filtering, and result counting for Elementor Pro Loop Grid, supporting posts, custom post types, and WooCommerce products.
 * Version:     1.18.2
 * Author:      Ilya BORSHIDZE
 * Author URI:  https://t.me/borshidzee
 * Text Domain: instant-loop-grid-search
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ILGS_VERSION', '1.18.2' );
define( 'ILGS_FILE', __FILE__ );
define( 'ILGS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ILGS_URL', plugin_dir_url( __FILE__ ) );

require_once ILGS_PATH . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( '\ILGS\Plugin', 'instance' ) );

