<?php
/**
 * Shared data helpers. Structured source fields live in post/term meta as JSON;
 * WordPress remains the source of truth and editors can use native fields too.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_sanitize_json_meta( $value ) {
	if ( is_array( $value ) ) {
		return wp_json_encode( $value );
	}
	$value = (string) $value;
	$decoded = json_decode( $value, true );
	return is_array( $decoded ) ? wp_json_encode( $decoded ) : '';
}

function websoftrix_decode_data( $value ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	$decoded = json_decode( (string) $value, true );
	return is_array( $decoded ) ? $decoded : array();
}

function websoftrix_substr( $value, $start, $length = null ) {
	$value = (string) $value;
	return function_exists( 'mb_substr' ) ? mb_substr( $value, $start, null === $length ? mb_strlen( $value ) : $length ) : ( null === $length ? substr( $value, $start ) : substr( $value, $start, $length ) );
}

function websoftrix_strlen( $value ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $value ) : strlen( (string) $value );
}

function websoftrix_core_feature_enabled( $feature, $key = 'enabled' ) {
	$defaults = array( 'inquiries' => true, 'diagnostics' => true, 'architect' => true, 'chat' => true );
	$features = get_option( 'websoftrix_features', $defaults );
	$enabled = is_array( $features ) && array_key_exists( $feature, $features ) ? (bool) $features[ $feature ] : ! empty( $defaults[ $feature ] );
	return 'enabled' === $key ? $enabled : (bool) get_option( 'websoftrix_feature_' . $feature . '_' . $key, true );
}

function websoftrix_find_demo_post( $demo_key, $post_type = '' ) {
	$args = array(
		'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash', 'inherit' ),
		'posts_per_page' => 1,
		'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_websoftrix_demo_key', 'value' => (string) $demo_key ) ),
	);
	if ( $post_type ) {
		$args['post_type'] = $post_type;
	} else {
		$args['post_type'] = 'any';
	}
	$items = get_posts( $args );
	return empty( $items ) ? 0 : (int) $items[0];
}

function websoftrix_get_service_data( $post_id ) {
	return websoftrix_decode_data( get_post_meta( $post_id, '_websoftrix_service_data', true ) );
}

function websoftrix_get_category_data( $term_id ) {
	return websoftrix_decode_data( get_term_meta( $term_id, '_websoftrix_category_data', true ) );
}

function websoftrix_get_project_data( $post_id ) {
	return websoftrix_decode_data( get_post_meta( $post_id, '_websoftrix_project_data', true ) );
}

function websoftrix_get_testimonial_data( $post_id ) {
	return websoftrix_decode_data( get_post_meta( $post_id, '_websoftrix_testimonial_data', true ) );
}

function websoftrix_get_inquiry_data( $post_id ) {
	return websoftrix_decode_data( get_post_meta( $post_id, '_websoftrix_inquiry_data', true ) );
}

function websoftrix_get_scan_data( $post_id ) {
	return websoftrix_decode_data( get_post_meta( $post_id, '_websoftrix_scan_data', true ) );
}

function websoftrix_service_category_slug( $post_id ) {
	$terms = get_the_terms( $post_id, 'service_category' );
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		return $terms[0]->slug;
	}
	$slug = get_post_meta( $post_id, '_websoftrix_category_slug', true );
	return $slug ? sanitize_title( $slug ) : 'web-design-development';
}

function websoftrix_service_url( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return home_url( '/services/' );
	}
	return home_url( '/services/' . websoftrix_service_category_slug( $post_id ) . '/' . $post->post_name );
}

function websoftrix_find_service( $category_slug, $service_slug ) {
	$items = get_posts(
		array(
			'post_type' => 'websoftrix_service',
			'name' => sanitize_title( $service_slug ),
			'post_status' => 'publish',
			'posts_per_page' => 1,
			'fields' => 'ids',
		)
	);
	if ( empty( $items ) ) {
		return 0;
	}
	$item_id = $items[0];
	return websoftrix_service_category_slug( $item_id ) === $category_slug ? $item_id : 0;
}

function websoftrix_category_url( $term ) {
	if ( is_object( $term ) && isset( $term->slug ) ) {
		return home_url( '/services/' . $term->slug );
	}
	return home_url( '/services/' );
}

function websoftrix_project_url( $post_id ) {
	$post = get_post( $post_id );
	return $post ? home_url( '/work/' . $post->post_name ) : home_url( '/work/' );
}

function websoftrix_post_url( $post_id ) {
	$post = get_post( $post_id );
	return $post ? home_url( '/insights/' . $post->post_name ) : home_url( '/insights/' );
}

function websoftrix_filter_service_permalink( $permalink, $post ) {
	if ( 'websoftrix_service' === $post->post_type ) {
		return websoftrix_service_url( $post->ID );
	}
	return $permalink;
}
add_filter( 'post_type_link', 'websoftrix_filter_service_permalink', 10, 2 );

function websoftrix_filter_project_permalink( $permalink, $post ) {
	if ( 'websoftrix_project' === $post->post_type ) {
		return websoftrix_project_url( $post->ID );
	}
	return $permalink;
}
add_filter( 'post_type_link', 'websoftrix_filter_project_permalink', 10, 2 );

function websoftrix_filter_post_permalink( $permalink, $post ) {
	$posts_page = (int) get_option( 'page_for_posts' );
	if ( 'post' === $post->post_type && $posts_page && 'insights' === get_post_field( 'post_name', $posts_page ) ) {
		return websoftrix_post_url( $post->ID );
	}
	return $permalink;
}
add_filter( 'post_link', 'websoftrix_filter_post_permalink', 10, 2 );

function websoftrix_show_unverified_demo() {
	return (bool) get_theme_mod( 'websoftrix_show_unverified_demo', true );
}

function websoftrix_is_unverified( $post_id ) {
	$verification = get_post_meta( $post_id, '_websoftrix_verification', true );
	return in_array( $verification, array( 'source_demo_unverified', 'source_demo_unverified_case_study' ), true );
}
