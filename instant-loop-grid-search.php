<?php
/**
 * Plugin Name: Filter Loop Grid for Elementor
 * Description: Free live search, sorting, taxonomy and WooCommerce price filtering, result counting, filter reset, and nested filter popups for Elementor Pro Loop Grid.
 * Version:     1.25.5
 * Author:      Ilya BORSHIDZE
 * Author URI:  https://t.me/borshidzee
 * Text Domain: instant-loop-grid-search
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ILGS_VERSION', '1.25.5' );
define( 'ILGS_FILE', __FILE__ );
define( 'ILGS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ILGS_URL', plugin_dir_url( __FILE__ ) );

require_once ILGS_PATH . 'includes/class-plugin.php';

/**
 * Queue the welcome page after the first manual activation.
 */
function ilgs_activate_plugin() {
	if ( ! get_option( 'ilgs_onboarding_complete', false ) ) {
		set_transient( 'ilgs_activation_redirect', '1', MINUTE_IN_SECONDS );
	}
}

/**
 * Load the bundled catalog only when WordPress has not already loaded a
 * language pack from WordPress.org.
 */
function ilgs_load_bundled_textdomain() {
	if ( is_textdomain_loaded( 'instant-loop-grid-search' ) ) {
		return;
	}

	$locale = determine_locale();
	$mofile = ILGS_PATH . 'languages/instant-loop-grid-search-' . $locale . '.mo';
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'instant-loop-grid-search', $mofile );
	}
}

add_action( 'init', 'ilgs_load_bundled_textdomain', 1 );
add_action( 'plugins_loaded', array( '\ILGS\Plugin', 'instance' ) );
register_activation_hook( __FILE__, 'ilgs_activate_plugin' );

