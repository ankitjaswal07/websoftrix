<?php
/**
 * Frontend assets and safe, localized configuration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_font_stack( $key ) {
	$font = websoftrix_mod( $key );
	if ( 'system' === $font ) {
		return 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
	}
	if ( 'inter' === $font ) {
		return 'Inter, ui-sans-serif, system-ui, sans-serif';
	}
	return '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, sans-serif';
}

function websoftrix_customizer_css() {
	$color = function ( $key, $fallback ) {
		$value = sanitize_hex_color( websoftrix_mod( $key ) );
		return $value ? $value : $fallback;
	};
	$width = min( 1920, max( 960, (int) websoftrix_mod( 'content_width' ) ) );
	$spacing = min( 180, max( 32, (int) websoftrix_mod( 'section_spacing' ) ) );
	$radius = min( 40, max( 0, (int) websoftrix_mod( 'border_radius' ) ) );
	$shadow = websoftrix_mod( 'shadow' );
	if ( ! $shadow ) {
		$shadow = 'none';
	}
	return sprintf(
		':root{--ws-primary:%1$s;--ws-secondary:%2$s;--ws-canvas:%3$s;--ws-surface:%4$s;--ws-ink:%5$s;--ws-container:%6$dpx;--ws-section:%7$dpx;--ws-radius:%8$dpx;--ws-shadow:%9$s;--ws-heading-font:%10$s;--ws-body-font:%11$s;}',
		$color( 'primary_color', '#4338ca' ),
		$color( 'secondary_color', '#0066d6' ),
		$color( 'canvas_color', '#f7f9fd' ),
		$color( 'surface_color', '#ffffff' ),
		$color( 'ink_color', '#0f172a' ),
		$width,
		$spacing,
		$radius,
		$shadow,
		websoftrix_font_stack( 'heading_font' ),
		websoftrix_font_stack( 'body_font' )
	);
}

function websoftrix_frontend_assets() {
	wp_enqueue_style( 'websoftrix-style', get_stylesheet_uri(), array(), WEBSOFTTRIX_THEME_VERSION );
	wp_add_inline_style( 'websoftrix-style', websoftrix_customizer_css() );
	wp_enqueue_script( 'websoftrix-app', websoftrix_asset_url( 'assets/js/app.js' ), array(), WEBSOFTTRIX_THEME_VERSION, true );

	$categories = array();
	$services = array();
	foreach ( websoftrix_get_categories() as $term ) {
		$data = function_exists( 'websoftrix_get_category_data' ) ? websoftrix_get_category_data( $term->term_id ) : array();
		$categories[] = array(
			'id' => $term->slug,
			'number' => isset( $data['number'] ) ? $data['number'] : '',
			'title' => $term->name,
			'short' => isset( $data['short'] ) ? $data['short'] : $term->name,
			'tagline' => isset( $data['tagline'] ) ? $data['tagline'] : '',
			'description' => isset( $data['description'] ) ? $data['description'] : '',
			'capabilities' => isset( $data['capabilities'] ) && is_array( $data['capabilities'] ) ? array_values( $data['capabilities'] ) : array(),
			'url' => home_url( '/services/' . $term->slug ),
			'image' => websoftrix_category_image_url( $term ),
		);
	}
	foreach ( websoftrix_get_services() as $service ) {
		$data = function_exists( 'websoftrix_get_service_data' ) ? websoftrix_get_service_data( $service->ID ) : array();
		$services[] = array(
			'id' => $service->ID,
			'category' => function_exists( 'websoftrix_service_category_slug' ) ? websoftrix_service_category_slug( $service->ID ) : '',
			'title' => $service->post_title,
			'shortTitle' => isset( $data['shortTitle'] ) ? $data['shortTitle'] : $service->post_title,
			'tagline' => isset( $data['tagline'] ) ? $data['tagline'] : $service->post_excerpt,
			'url' => function_exists( 'websoftrix_service_url' ) ? websoftrix_service_url( $service->ID ) : get_permalink( $service ),
			'result' => isset( $data['caseStudy']['result'] ) ? $data['caseStudy']['result'] : '',
		);
	}
	$agent = function_exists( 'websoftrix_safe_agent_settings' ) ? websoftrix_safe_agent_settings() : array(
		'agentName' => 'Arun',
		'roleTitle' => 'Lead AI Solutions Director',
		'greeting' => 'Hi there! I am Arun. How can I help with your digital project?',
		'voiceEnabled' => true,
		'autoSpeak' => false,
		'speechRate' => '1.0',
		'speechPitch' => '1.0',
		'quickPrompts' => array( 'What services does Websoftrix provide?', 'How can I scope a website?' ),
		'provider' => 'rules-based',
	);
	$config = array(
		'restUrl' => rest_url( 'websoftrix/v1/' ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'adminUrl' => admin_url(),
		'homeUrl' => home_url(),
		'coreActive' => websoftrix_is_core_active(),
		'searchIndex' => websoftrix_search_index(),
		'categories' => $categories,
		'services' => $services,
		'architect' => array( 'modules' => websoftrix_theme_architect_modules(), 'goals' => websoftrix_theme_architect_goals() ),
		'chat' => array( 'enabled' => (bool) websoftrix_mod( 'chat_enabled' ) && websoftrix_is_core_active(), 'settings' => $agent ),
		'diagnostic' => array( 'enabled' => (bool) websoftrix_mod( 'diagnostic_enabled' ) && websoftrix_is_core_active() ),
		'showUnverified' => (bool) websoftrix_mod( 'show_unverified_demo' ),
		'urls' => array(
			'contact' => home_url( '/contact/' ),
			'lab' => home_url( '/lab/' ),
			'architect' => home_url( '/architect/' ),
			'services' => home_url( '/services/' ),
			'work' => home_url( '/work/' ),
			'insights' => home_url( '/insights/' ),
		),
		'strings' => array(
			'loading' => __( 'Working…', 'websoftrix' ),
			'error' => __( 'Something went wrong. Please try again.', 'websoftrix' ),
			'diagnosticUnavailable' => __( 'The Diagnostic Lab requires Websoftrix Core and a completed live inspection.', 'websoftrix' ),
			'chatUnavailable' => __( 'Arun is unavailable right now. Please use the contact form.', 'websoftrix' ),
			'noResults' => __( 'No matching results.', 'websoftrix' ),
		),
	);
	wp_localize_script( 'websoftrix-app', 'websoftrix', $config );
	if ( $config['chat']['enabled'] ) {
		wp_enqueue_script( 'websoftrix-chat', websoftrix_asset_url( 'assets/js/chat.js' ), array( 'websoftrix-app' ), WEBSOFTTRIX_THEME_VERSION, true );
	}
}
add_action( 'wp_enqueue_scripts', 'websoftrix_frontend_assets' );
