<?php
/**
 * WordPress-native content model.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_register_post_types() {
	register_post_type(
		'websoftrix_service',
		array(
			'labels' => array(
				'name' => __( 'Services', 'websoftrix-core' ),
				'singular_name' => __( 'Service', 'websoftrix-core' ),
				'add_new_item' => __( 'Add Service', 'websoftrix-core' ),
				'edit_item' => __( 'Edit Service', 'websoftrix-core' ),
			),
			'public' => true,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'rest_base' => 'services',
			'has_archive' => 'services',
			'rewrite' => false,
			'query_var' => 'websoftrix_service',
			'menu_icon' => 'dashicons-screenoptions',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
		)
	);

	register_post_type(
		'websoftrix_project',
		array(
			'labels' => array(
				'name' => __( 'Projects', 'websoftrix-core' ),
				'singular_name' => __( 'Project', 'websoftrix-core' ),
				'add_new_item' => __( 'Add Project', 'websoftrix-core' ),
				'edit_item' => __( 'Edit Project', 'websoftrix-core' ),
			),
			'public' => true,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'rest_base' => 'projects',
			'has_archive' => 'work',
			'rewrite' => false,
			'query_var' => 'websoftrix_project',
			'menu_icon' => 'dashicons-portfolio',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
		)
	);

	register_post_type(
		'ws_testimonial',
		array(
			'labels' => array(
				'name' => __( 'Testimonials', 'websoftrix-core' ),
				'singular_name' => __( 'Testimonial', 'websoftrix-core' ),
			),
			'public' => true,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'rest_base' => 'testimonials',
			'rewrite' => false,
			'query_var' => false,
			'exclude_from_search' => true,
			'menu_icon' => 'dashicons-format-quote',
			'supports' => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		)
	);

	$private_types = array( 'websoftrix_inquiry', 'websoftrix_scan', 'ws_chat_conversation', 'ws_chat_message' );
	foreach ( $private_types as $post_type ) {
		register_post_type(
			$post_type,
			array(
				'labels' => array( 'name' => $post_type, 'singular_name' => $post_type ),
				'public' => false,
				'publicly_queryable' => false,
				'show_ui' => false,
				'show_in_menu' => false,
				'show_in_rest' => false,
				'rewrite' => false,
				'query_var' => false,
				'supports' => array( 'title', 'editor', 'custom-fields' ),
			)
		);
	}

	register_taxonomy(
		'service_category',
		array( 'websoftrix_service' ),
		array(
			'labels' => array(
				'name' => __( 'Service Categories', 'websoftrix-core' ),
				'singular_name' => __( 'Service Category', 'websoftrix-core' ),
			),
			'hierarchical' => true,
			'public' => true,
			'show_ui' => true,
			'show_in_rest' => true,
			'rewrite' => false,
			'query_var' => 'service_category',
		)
	);

	register_taxonomy(
		'project_category',
		array( 'websoftrix_project' ),
		array(
			'labels' => array(
				'name' => __( 'Project Categories', 'websoftrix-core' ),
				'singular_name' => __( 'Project Category', 'websoftrix-core' ),
			),
			'hierarchical' => false,
			'public' => true,
			'show_ui' => true,
			'show_in_rest' => true,
			'rewrite' => false,
			'query_var' => 'project_category',
		)
	);

	$post_meta = array(
		'websoftrix_service' => array( '_websoftrix_service_data', '_websoftrix_category_slug', '_websoftrix_custom_service', '_websoftrix_custom_status', '_websoftrix_verification', '_websoftrix_demo_key', '_websoftrix_demo_fingerprint' ),
		'websoftrix_project' => array( '_websoftrix_project_data', '_websoftrix_verification', '_websoftrix_demo_key', '_websoftrix_demo_fingerprint' ),
		'ws_testimonial' => array( '_websoftrix_testimonial_data', '_websoftrix_verification', '_websoftrix_featured', '_websoftrix_demo_key', '_websoftrix_demo_fingerprint' ),
		'websoftrix_inquiry' => array( '_websoftrix_inquiry_data', '_websoftrix_inquiry_status', '_websoftrix_demo_key', '_websoftrix_demo_fingerprint' ),
		'websoftrix_scan' => array( '_websoftrix_scan_data' ),
		'ws_chat_conversation' => array( '_websoftrix_session_id', '_websoftrix_chat_secret_hash', '_websoftrix_chat_meta' ),
		'ws_chat_message' => array( '_websoftrix_session_id', '_websoftrix_sender', '_websoftrix_text' ),
		'nav_menu_item' => array( '_websoftrix_demo_key' ),
		'post' => array( '_websoftrix_read_minutes', '_websoftrix_meta_title', '_websoftrix_meta_description', '_websoftrix_author', '_websoftrix_demo_key' ),
		'page' => array( '_websoftrix_demo_key' ),
		'attachment' => array( '_websoftrix_demo_key' ),
	);
	foreach ( $post_meta as $type => $keys ) {
		foreach ( $keys as $key ) {
			$is_json = ( false !== strpos( $key, '_data' ) || '_websoftrix_chat_meta' === $key );
			register_post_meta(
				$type,
				$key,
				array(
					'type' => 'string',
					'single' => true,
					'show_in_rest' => false,
					'sanitize_callback' => $is_json ? 'websoftrix_sanitize_json_meta' : ( in_array( $key, array( '_websoftrix_text', '_websoftrix_inquiry_data' ), true ) ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				)
			);
		}
	}
	register_term_meta( 'service_category', '_websoftrix_category_data', array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => 'websoftrix_sanitize_json_meta' ) );
	register_term_meta( 'service_category', '_websoftrix_category_image', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => false ) );
	register_term_meta( 'service_category', '_websoftrix_demo_key', array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => 'sanitize_text_field' ) );
	register_term_meta( 'nav_menu', '_websoftrix_demo_key', array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => 'sanitize_text_field' ) );
}
add_action( 'init', 'websoftrix_register_post_types', 0 );
