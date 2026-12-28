<?php
/* Template Name: Operations Console */
if ( ! is_user_logged_in() ) {
	wp_safe_redirect( wp_login_url( admin_url( 'admin.php?page=websoftrix-operations' ) ) );
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Administrator access is required to open the Operations Console.', 'websoftrix' ), '', array( 'response' => 403 ) );
}
if ( ! websoftrix_is_core_active() ) {
	wp_die( esc_html__( 'The Operations Console requires Websoftrix Core. Activate the companion plugin to manage operations.', 'websoftrix' ), '', array( 'response' => 503 ) );
}
wp_safe_redirect( admin_url( 'admin.php?page=websoftrix-operations' ) );
exit;
