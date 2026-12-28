<?php
/**
 * Plugin Name: Websoftrix Demo Import
 * Plugin URI: https://websoftrix.com
 * Description: One-click, idempotent demo content and media import for the Websoftrix WordPress theme. Requires Websoftrix Core.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Websoftrix
 * License: GPL-2.0-or-later
 * Text Domain: websoftrix-demo-import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEBSOFTTRIX_DEMO_IMPORT_VERSION', '1.0.0' );
define( 'WEBSOFTTRIX_DEMO_IMPORT_PATH', plugin_dir_path( __FILE__ ) );
define( 'WEBSOFTTRIX_DEMO_IMPORT_URL', plugin_dir_url( __FILE__ ) );

require_once WEBSOFTTRIX_DEMO_IMPORT_PATH . 'inc/importer.php';

function websoftrix_demo_import_activate() {
	if ( ! defined( 'WEBSOFTTRIX_CORE_VERSION' ) ) {
		return;
	}
	websoftrix_register_post_types();
	websoftrix_register_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'websoftrix_demo_import_activate' );

function websoftrix_demo_import_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'websoftrix_demo_import_deactivate' );

function websoftrix_demo_import_menu() {
	add_menu_page( __( 'Websoftrix Demo Import', 'websoftrix-demo-import' ), __( 'Demo Import', 'websoftrix-demo-import' ), 'manage_options', 'websoftrix-demo-import', 'websoftrix_demo_import_page', 'dashicons-download', 27 );
}
add_action( 'admin_menu', 'websoftrix_demo_import_menu' );

function websoftrix_demo_import_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'websoftrix-demo-import' ) ) {
		return;
	}
	wp_enqueue_style( 'websoftrix-demo-import-admin', WEBSOFTTRIX_DEMO_IMPORT_URL . 'assets/css/admin.css', array(), WEBSOFTTRIX_DEMO_IMPORT_VERSION );
	wp_enqueue_script( 'websoftrix-demo-import-admin', WEBSOFTTRIX_DEMO_IMPORT_URL . 'assets/js/admin.js', array(), WEBSOFTTRIX_DEMO_IMPORT_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'websoftrix_demo_import_assets' );

function websoftrix_demo_import_notice() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) || defined( 'WEBSOFTTRIX_CORE_VERSION' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'plugins', 'themes', 'dashboard' ), true ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Websoftrix Demo Import requires Websoftrix Core. Activate Core before running the demo importer.', 'websoftrix-demo-import' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'websoftrix_demo_import_notice' );

function websoftrix_demo_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Administrator access is required.', 'websoftrix-demo-import' ), '', array( 'response' => 403 ) );
	}
	$data = websoftrix_demo_import_load_data();
	$result = get_option( 'websoftrix_demo_import_last_result', array() );
	$core = defined( 'WEBSOFTTRIX_CORE_VERSION' );
	?>
	<div class="wrap ws-demo-import">
		<h1><?php esc_html_e( 'Websoftrix Demo Import', 'websoftrix-demo-import' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Import the source-audited pages, services, projects, insights, testimonials, local media, menu and homepage assignments into WordPress.', 'websoftrix-demo-import' ); ?></p>
		<?php if ( ! $core ) : ?><div class="notice notice-error"><p><?php esc_html_e( 'Websoftrix Core must be active before importing. No content has been changed.', 'websoftrix-demo-import' ); ?></p></div><?php endif; ?>
		<?php if ( ! empty( $result ) ) : ?><div class="notice <?php echo empty( $result['errors'] ) ? 'notice-success' : 'notice-warning'; ?>"><p><strong><?php esc_html_e( 'Last import/removal result', 'websoftrix-demo-import' ); ?>:</strong> <?php echo esc_html( wp_json_encode( $result ) ); ?></p></div><?php endif; ?>
		<div class="ws-demo-grid">
			<section class="ws-demo-panel">
				<h2><?php esc_html_e( 'One-click demo import', 'websoftrix-demo-import' ); ?></h2>
				<p><?php esc_html_e( 'Existing demo records are skipped on reruns. Existing unrelated records are never overwritten. Source case studies and testimonials remain explicitly marked as unverified demo material.', 'websoftrix-demo-import' ); ?></p>
				<ul><li><?php echo esc_html( $data['counts']['pages'] ); ?> <?php esc_html_e( 'pages', 'websoftrix-demo-import' ); ?></li><li><?php echo esc_html( $data['counts']['categories'] ); ?> <?php esc_html_e( 'service categories', 'websoftrix-demo-import' ); ?></li><li><?php echo esc_html( $data['counts']['services'] ); ?> <?php esc_html_e( 'services', 'websoftrix-demo-import' ); ?></li><li><?php echo esc_html( $data['counts']['projects'] ); ?> <?php esc_html_e( 'projects', 'websoftrix-demo-import' ); ?></li><li><?php echo esc_html( $data['counts']['posts'] ); ?> <?php esc_html_e( 'insights', 'websoftrix-demo-import' ); ?></li><li><?php echo esc_html( $data['counts']['testimonials'] ); ?> <?php esc_html_e( 'testimonials', 'websoftrix-demo-import' ); ?></li></ul>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-demo-import-form>
					<input type="hidden" name="action" value="websoftrix_demo_import" />
					<?php wp_nonce_field( 'websoftrix_demo_import', 'websoftrix_demo_import_nonce' ); ?>
					<button class="button button-primary button-hero" type="submit" <?php disabled( ! $core ); ?>><?php esc_html_e( 'Import demo content', 'websoftrix-demo-import' ); ?></button>
				</form>
			</section>
			<section class="ws-demo-panel ws-demo-danger">
				<h2><?php esc_html_e( 'Remove demo content', 'websoftrix-demo-import' ); ?></h2>
				<p><?php esc_html_e( 'Deletes only records carrying a Websoftrix demo key. Customized or reused records are retained and reported. This does not remove enquiries, scans, chat transcripts or unrelated WordPress content.', 'websoftrix-demo-import' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-demo-remove-form>
					<input type="hidden" name="action" value="websoftrix_demo_remove" />
					<?php wp_nonce_field( 'websoftrix_demo_remove', 'websoftrix_demo_remove_nonce' ); ?>
					<button class="button button-hero" type="submit"><?php esc_html_e( 'Remove demo content', 'websoftrix-demo-import' ); ?></button>
				</form>
			</section>
		</div>
		<h2><?php esc_html_e( 'Verification and dependencies', 'websoftrix-demo-import' ); ?></h2>
		<p><?php esc_html_e( 'Project artwork is original concept material. Source-supplied client names, awards, metrics and testimonials are not independently verified. Review them in the Operations Console and disable “show unverified demo” in the Customizer before launch.', 'websoftrix-demo-import' ); ?></p>
		<p><?php esc_html_e( 'Email delivery uses WordPress wp_mail and requires a working host mail configuration. Arun uses rules-based replies unless server-side provider constants are configured. Diagnostic Lab performs real public HTTP inspections only; it does not fabricate Lighthouse or Core Web Vitals reports.', 'websoftrix-demo-import' ); ?></p>
	</div>
	<?php
}

function websoftrix_demo_import_handle() {
	$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
	if ( ! in_array( $action, array( 'websoftrix_demo_import', 'websoftrix_demo_remove' ), true ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage demo content.', 'websoftrix-demo-import' ), '', array( 'response' => 403 ) );
	}
	$nonce_name = 'websoftrix_demo_import' === $action ? 'websoftrix_demo_import_nonce' : 'websoftrix_demo_remove_nonce';
	check_admin_referer( $action, $nonce_name );
	if ( ! defined( 'WEBSOFTTRIX_CORE_VERSION' ) ) {
		wp_die( esc_html__( 'Websoftrix Core must be active.', 'websoftrix-demo-import' ), '', array( 'response' => 409 ) );
	}
	$result = 'websoftrix_demo_import' === $action ? websoftrix_demo_import_run() : websoftrix_demo_import_remove();
	update_option( 'websoftrix_demo_import_last_result', $result, false );
	$redirect = add_query_arg( array( 'page' => 'websoftrix-demo-import', 'demo_result' => empty( $result['errors'] ) ? 'success' : 'warning' ), admin_url( 'admin.php' ) );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_websoftrix_demo_import', 'websoftrix_demo_import_handle' );
add_action( 'admin_post_websoftrix_demo_remove', 'websoftrix_demo_import_handle' );
