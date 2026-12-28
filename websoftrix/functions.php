<?php
/**
 * Websoftrix theme bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBSOFTTRIX_THEME_VERSION', '1.0.0' );
define( 'WEBSOFTTRIX_THEME_PATH', get_template_directory() );
define( 'WEBSOFTTRIX_THEME_URL', get_template_directory_uri() );

require_once WEBSOFTTRIX_THEME_PATH . '/inc/setup.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/template-functions.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/theme-options.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/enqueues.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/seo.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/security.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/integrations.php';
require_once WEBSOFTTRIX_THEME_PATH . '/inc/demo-import.php';
