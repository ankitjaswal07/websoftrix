<?php
/**
 * Preserve the source URL shapes while keeping WordPress's normal template hierarchy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_register_rewrites() {
	add_rewrite_tag( '%service_category%', '([^/]+)', 'service_category=' );
	add_rewrite_tag( '%websoftrix_service_slug%', '([^/]+)', 'websoftrix_service_slug=' );

	add_rewrite_rule( '^services/?$', 'index.php?post_type=websoftrix_service', 'top' );
	add_rewrite_rule( '^services/([^/]+)/([^/]+)/?$', 'index.php?post_type=websoftrix_service&websoftrix_service=$matches[2]&service_category=$matches[1]', 'top' );
	add_rewrite_rule( '^services/([^/]+)/?$', 'index.php?service_category=$matches[1]', 'top' );

	add_rewrite_rule( '^work/?$', 'index.php?post_type=websoftrix_project', 'top' );
	add_rewrite_rule( '^work/([^/]+)/?$', 'index.php?post_type=websoftrix_project&websoftrix_project=$matches[1]', 'top' );

	// The demo assigns the Insights page as the posts page; this rule keeps the
	// source's /insights/{slug} URLs even with a custom permalink structure.
	add_rewrite_rule( '^insights/([^/]+)/?$', 'index.php?post_type=post&name=$matches[1]', 'top' );
}
add_action( 'init', 'websoftrix_register_rewrites', 20 );

function websoftrix_query_vars( $vars ) {
	$vars[] = 'service_category';
	$vars[] = 'websoftrix_service_slug';
	$vars[] = 'websoftrix_project';
	return $vars;
}
add_filter( 'query_vars', 'websoftrix_query_vars' );

function websoftrix_template_include( $template ) {
	if ( is_admin() ) {
		return $template;
	}
	$category = get_query_var( 'service_category' );
	if ( $category && ! is_singular( 'websoftrix_service' ) ) {
		$custom = locate_template( 'archive-service-category.php' );
		return $custom ? $custom : $template;
	}
	if ( get_query_var( 'websoftrix_service' ) || is_singular( 'websoftrix_service' ) ) {
		$custom = locate_template( 'single-service.php' );
		return $custom ? $custom : $template;
	}
	if ( get_query_var( 'websoftrix_project' ) || is_singular( 'websoftrix_project' ) ) {
		$custom = locate_template( 'single-websoftrix_project.php' );
		return $custom ? $custom : $template;
	}
	if ( is_post_type_archive( 'websoftrix_service' ) ) {
		$custom = locate_template( 'archive-service.php' );
		return $custom ? $custom : $template;
	}
	if ( is_post_type_archive( 'websoftrix_project' ) ) {
		$custom = locate_template( 'archive-project.php' );
		return $custom ? $custom : $template;
	}
	return $template;
}
add_filter( 'template_include', 'websoftrix_template_include', 20 );
