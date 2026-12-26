<?php
/**
 * Theme setup and native WordPress supports.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_setup() {
	load_theme_textdomain( 'websoftrix', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus(
		array(
			'primary' => __( 'Primary navigation', 'websoftrix' ),
			'footer' => __( 'Footer navigation', 'websoftrix' ),
		)
	);
	add_image_size( 'websoftrix-wide', 1600, 900, true );
	add_image_size( 'websoftrix-editorial', 900, 1100, true );
	$GLOBALS['content_width'] = 1280;
}
add_action( 'after_setup_theme', 'websoftrix_setup' );

function websoftrix_after_switch_theme() {
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'websoftrix_after_switch_theme' );

function websoftrix_body_classes( $classes ) {
	$classes[] = 'ws-header-' . ( websoftrix_mod( 'header_sticky' ) ? 'sticky' : 'static' );
	$classes[] = websoftrix_mod( 'header_transparent' ) ? 'ws-header-transparent' : 'ws-header-solid';
	$classes[] = 'ws-button-' . websoftrix_mod( 'button_style' );
	$classes[] = 'ws-breakpoint-' . websoftrix_mod( 'breakpoint' );
	if ( ! websoftrix_mod( 'animations' ) ) {
		$classes[] = 'ws-reduced-motion';
	}
	return $classes;
}
add_filter( 'body_class', 'websoftrix_body_classes' );
