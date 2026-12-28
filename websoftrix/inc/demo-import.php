<?php
/**
 * Theme-side demo import status. The actual importer lives in the separate
 * Websoftrix Demo Import plugin so content survives a theme switch.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_demo_import_status() {
	return array(
		'core' => websoftrix_is_core_active(),
		'demo' => defined( 'WEBSOFTTRIX_DEMO_IMPORT_VERSION' ),
		'url' => admin_url( 'admin.php?page=websoftrix-demo-import' ),
	);
}

function websoftrix_demo_import_admin_notice() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) || defined( 'WEBSOFTTRIX_DEMO_IMPORT_VERSION' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'themes', 'plugins' ), true ) ) {
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Websoftrix Demo Import is a separate companion plugin. Install Websoftrix Core and Websoftrix Demo Import to populate this site.', 'websoftrix' ) . ' <a href="' . esc_url( admin_url( 'plugin-install.php' ) ) . '">' . esc_html__( 'Open Plugins', 'websoftrix' ) . '</a></p></div>';
	}
}
add_action( 'admin_notices', 'websoftrix_demo_import_admin_notice' );
