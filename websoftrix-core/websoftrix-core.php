<?php
/**
 * Plugin Name: Websoftrix Core
 * Plugin URI: https://websoftrix.com
 * Description: WordPress content types, secure enquiry forms, Diagnostic Lab, Solution Architect data, Arun chat and the Websoftrix Operations Console.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Websoftrix
 * License: GPL-2.0-or-later
 * Text Domain: websoftrix-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBSOFTTRIX_CORE_VERSION', '1.0.0' );
define( 'WEBSOFTTRIX_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WEBSOFTTRIX_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once WEBSOFTTRIX_CORE_PATH . 'inc/data.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/post-types.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/rewrites.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/diagnostic.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/agent.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/forms.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/rest.php';
require_once WEBSOFTTRIX_CORE_PATH . 'inc/admin.php';

/**
 * Register rewrite rules before flushing on activation.
 */
function websoftrix_core_activate() {
	websoftrix_register_post_types();
	websoftrix_register_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'websoftrix_core_activate' );

function websoftrix_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'websoftrix_core_deactivate' );

/**
 * Load translations when the host installation provides them.
 */
function websoftrix_core_load_textdomain() {
	load_plugin_textdomain( 'websoftrix-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'websoftrix_core_load_textdomain' );
