<?php
/**
 * Customizer settings. Every control maps to a frontend template or asset token.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_sanitize_checkbox( $value ) {
	return ! empty( $value ) && 'false' !== $value && '0' !== $value;
}
function websoftrix_sanitize_number( $value ) {
	return absint( $value );
}
function websoftrix_sanitize_font( $value ) {
	return in_array( $value, array( 'jakarta', 'inter', 'system' ), true ) ? $value : 'jakarta';
}
function websoftrix_sanitize_color( $value ) {
	$color = sanitize_hex_color( $value );
	return $color ? $color : '#4338ca';
}
function websoftrix_sanitize_shadow( $value ) {
	$value = sanitize_text_field( $value );
	return preg_match( '/^[0-9a-zA-Z\s.,()%\-]+$/', $value ) ? $value : '0 18px 45px -24px rgba(15,23,42,.22)';
}
function websoftrix_sanitize_code( $value ) {
	$value = (string) $value;
	// External scripts are allowed, but inline JavaScript is deliberately not.
	// This prevents credentials or other secrets from being embedded in public HTML.
	$value = preg_replace_callback(
		'/<script\b([^>]*)>.*?<\/script>/is',
		function ( $matches ) {
			if ( ! preg_match( '/\bsrc\s*=\s*(["\'])https?:\/\/[^"\']+\1/i', $matches[1] ) ) {
				return '';
			}
			return '<script' . $matches[1] . '></script>';
		},
		$value
	);
	return wp_kses(
		$value,
		array(
			'script' => array( 'src' => true, 'type' => true, 'async' => true, 'defer' => true, 'crossorigin' => true, 'integrity' => true, 'referrerpolicy' => true ),
			'meta' => array( 'name' => true, 'content' => true, 'property' => true ),
			'link' => array( 'rel' => true, 'href' => true ),
		)
	);
}

function websoftrix_customizer_control( $manager, $id, $label, $section, $type = 'text', $choices = array(), $description = '' ) {
	$defaults = websoftrix_mod_defaults();
	$default = array_key_exists( $id, $defaults ) ? $defaults[ $id ] : '';
	$sanitize = 'sanitize_text_field';
	if ( in_array( $type, array( 'checkbox' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_checkbox';
	} elseif ( in_array( $type, array( 'number', 'range' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_number';
	} elseif ( in_array( $type, array( 'color' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_color';
	} elseif ( in_array( $id, array( 'heading_font', 'body_font' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_font';
	} elseif ( in_array( $id, array( 'shadow' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_shadow';
	} elseif ( in_array( $id, array( 'analytics_code', 'verification_code' ), true ) ) {
		$sanitize = 'websoftrix_sanitize_code';
	} elseif ( in_array( $type, array( 'textarea' ), true ) ) {
		$sanitize = 'sanitize_textarea_field';
	} elseif ( in_array( $type, array( 'url' ), true ) || in_array( $id, array( 'header_cta_url', 'hero_primary_url', 'hero_secondary_url', 'hero_video', 'hero_image', 'alternate_logo' ), true ) ) {
		$sanitize = 'esc_url_raw';
	}
	$manager->add_setting( $id, array( 'default' => $default, 'sanitize_callback' => $sanitize, 'transport' => 'refresh' ) );
	$control = array( 'label' => $label, 'section' => $section, 'description' => $description, 'type' => $type, 'choices' => $choices );
	if ( in_array( $type, array( 'number', 'range' ), true ) ) {
		$control['input_attrs'] = array( 'min' => 0, 'max' => 3000 );
	}
	if ( 'image' === $type ) {
		$manager->add_control( new WP_Customize_Image_Control( $manager, $id, array( 'label' => $label, 'section' => $section, 'description' => $description ) ) );
	} elseif ( 'color' === $type ) {
		$manager->add_control( new WP_Customize_Color_Control( $manager, $id, array( 'label' => $label, 'section' => $section, 'description' => $description ) ) );
	} else {
		$manager->add_control( $id, $control );
	}
}

function websoftrix_customizer_register( $manager ) {
	$manager->add_section( 'websoftrix_branding', array( 'title' => __( 'Websoftrix Branding', 'websoftrix' ), 'description' => __( 'Upload the main logo through Site Identity. Use a square site icon for the favicon; alternate logo is available for dark headers and email assets.', 'websoftrix' ) ) );
	$manager->add_section( 'websoftrix_header', array( 'title' => __( 'Header & Navigation', 'websoftrix' ) ) );
	$manager->add_section( 'websoftrix_home', array( 'title' => __( 'Homepage & Sections', 'websoftrix' ) ) );
	$manager->add_section( 'websoftrix_layout', array( 'title' => __( 'Global Layout & Design Tokens', 'websoftrix' ) ) );
	$manager->add_section( 'websoftrix_functionality', array( 'title' => __( 'Contact, Tools & Integrations', 'websoftrix' ) ) );

	websoftrix_customizer_control( $manager, 'alternate_logo', __( 'Alternate logo', 'websoftrix' ), 'websoftrix_branding', 'image' );
	foreach ( array( 'primary_color' => 'Primary color', 'secondary_color' => 'Secondary color', 'canvas_color' => 'Background color', 'surface_color' => 'Surface color', 'ink_color' => 'Text color' ) as $id => $label ) {
		websoftrix_customizer_control( $manager, $id, __( $label, 'websoftrix' ), 'websoftrix_branding', 'color' );
	}
	websoftrix_customizer_control( $manager, 'heading_font', __( 'Heading font', 'websoftrix' ), 'websoftrix_branding', 'select', array( 'jakarta' => 'Plus Jakarta Sans', 'inter' => 'Inter', 'system' => 'System sans' ) );
	websoftrix_customizer_control( $manager, 'body_font', __( 'Body font', 'websoftrix' ), 'websoftrix_branding', 'select', array( 'inter' => 'Inter', 'jakarta' => 'Plus Jakarta Sans', 'system' => 'System sans' ) );
	foreach ( array( 'social_linkedin' => 'LinkedIn', 'social_twitter' => 'Twitter / X', 'social_instagram' => 'Instagram', 'social_facebook' => 'Facebook' ) as $id => $label ) {
		websoftrix_customizer_control( $manager, $id, __( $label . ' profile URL', 'websoftrix' ), 'websoftrix_branding', 'url' );
	}

	websoftrix_customizer_control( $manager, 'header_layout', __( 'Header layout', 'websoftrix' ), 'websoftrix_header', 'select', array( 'standard' => 'Standard', 'compact' => 'Compact' ) );
	websoftrix_customizer_control( $manager, 'header_sticky', __( 'Sticky header', 'websoftrix' ), 'websoftrix_header', 'checkbox' );
	websoftrix_customizer_control( $manager, 'header_transparent', __( 'Transparent header over hero', 'websoftrix' ), 'websoftrix_header', 'checkbox' );
	websoftrix_customizer_control( $manager, 'header_cta_text', __( 'Header CTA text', 'websoftrix' ), 'websoftrix_header' );
	websoftrix_customizer_control( $manager, 'header_cta_url', __( 'Header CTA destination', 'websoftrix' ), 'websoftrix_header', 'url' );

	websoftrix_customizer_control( $manager, 'hero_heading', __( 'Hero heading', 'websoftrix' ), 'websoftrix_home', 'textarea' );
	websoftrix_customizer_control( $manager, 'hero_description', __( 'Hero description', 'websoftrix' ), 'websoftrix_home', 'textarea' );
	websoftrix_customizer_control( $manager, 'hero_image', __( 'Hero image (local fallback included)', 'websoftrix' ), 'websoftrix_home', 'image' );
	websoftrix_customizer_control( $manager, 'hero_video', __( 'Optional hero video URL (mp4/webm)', 'websoftrix' ), 'websoftrix_home', 'url', array(), 'Leave empty to use the local image. The source video was third-party hosted and is not bundled.' );
	websoftrix_customizer_control( $manager, 'hero_overlay', __( 'Hero overlay', 'websoftrix' ), 'websoftrix_home', 'select', array( 'dark' => 'Dark', 'medium' => 'Medium', 'light' => 'Light' ) );
	websoftrix_customizer_control( $manager, 'hero_alignment', __( 'Hero text alignment', 'websoftrix' ), 'websoftrix_home', 'select', array( 'left' => 'Left', 'center' => 'Center' ) );
	websoftrix_customizer_control( $manager, 'hero_primary_text', __( 'Primary button text', 'websoftrix' ), 'websoftrix_home' );
	websoftrix_customizer_control( $manager, 'hero_primary_url', __( 'Primary button destination', 'websoftrix' ), 'websoftrix_home', 'url' );
	websoftrix_customizer_control( $manager, 'hero_secondary_text', __( 'Secondary button text', 'websoftrix' ), 'websoftrix_home' );
	websoftrix_customizer_control( $manager, 'hero_secondary_url', __( 'Secondary button destination', 'websoftrix' ), 'websoftrix_home', 'url' );
	foreach ( array( 'show_projects' => 'Recent projects', 'show_services' => 'Service explorer', 'show_diagnostic' => 'Diagnostic Lab', 'show_standards' => 'Engineering standards', 'show_architect' => 'Solution Architect', 'show_process' => 'Process', 'show_testimonials' => 'Testimonials', 'show_insights' => 'Latest insights', 'show_final_cta' => 'Final CTA' ) as $id => $label ) {
		websoftrix_customizer_control( $manager, $id, __( 'Show ' . $label, 'websoftrix' ), 'websoftrix_home', 'checkbox' );
	}
	websoftrix_customizer_control( $manager, 'project_count', __( 'Project showcase limit', 'websoftrix' ), 'websoftrix_home', 'number' );
	websoftrix_customizer_control( $manager, 'latest_count', __( 'Latest articles limit', 'websoftrix' ), 'websoftrix_home', 'number' );
	websoftrix_customizer_control( $manager, 'final_cta_heading', __( 'Final CTA heading', 'websoftrix' ), 'websoftrix_home' );
	websoftrix_customizer_control( $manager, 'final_cta_description', __( 'Final CTA description', 'websoftrix' ), 'websoftrix_home', 'textarea' );

	websoftrix_customizer_control( $manager, 'content_width', __( 'Content width (px)', 'websoftrix' ), 'websoftrix_layout', 'number' );
	websoftrix_customizer_control( $manager, 'section_spacing', __( 'Global section spacing (px)', 'websoftrix' ), 'websoftrix_layout', 'number' );
	websoftrix_customizer_control( $manager, 'sidebar', __( 'Default sidebar behavior', 'websoftrix' ), 'websoftrix_layout', 'select', array( 'right' => 'Right sidebar', 'left' => 'Left sidebar', 'none' => 'No sidebar' ) );
	websoftrix_customizer_control( $manager, 'footer_columns', __( 'Footer columns', 'websoftrix' ), 'websoftrix_layout', 'select', array( '2' => '2', '3' => '3', '4' => '4' ) );
	websoftrix_customizer_control( $manager, 'footer_copyright', __( 'Footer copyright', 'websoftrix' ), 'websoftrix_layout', 'textarea' );
	websoftrix_customizer_control( $manager, 'button_style', __( 'Button appearance', 'websoftrix' ), 'websoftrix_layout', 'select', array( 'solid' => 'Solid', 'outline' => 'Outline' ) );
	websoftrix_customizer_control( $manager, 'border_radius', __( 'Border radius (px)', 'websoftrix' ), 'websoftrix_layout', 'number' );
	websoftrix_customizer_control( $manager, 'shadow', __( 'Shadow token', 'websoftrix' ), 'websoftrix_layout' );
	websoftrix_customizer_control( $manager, 'breakpoint', __( 'Layout breakpoint preset', 'websoftrix' ), 'websoftrix_layout', 'select', array( 'default' => 'Default', 'compact' => 'Compact desktop', 'wide' => 'Wide desktop' ) );
	websoftrix_customizer_control( $manager, 'animations', __( 'Optional motion and reveal effects', 'websoftrix' ), 'websoftrix_layout', 'checkbox' );

	websoftrix_customizer_control( $manager, 'contact_email', __( 'Contact email', 'websoftrix' ), 'websoftrix_functionality' );
	websoftrix_customizer_control( $manager, 'contact_phone', __( 'Contact phone', 'websoftrix' ), 'websoftrix_functionality' );
	websoftrix_customizer_control( $manager, 'contact_address', __( 'Contact location / delivery note', 'websoftrix' ), 'websoftrix_functionality' );
	websoftrix_customizer_control( $manager, 'form_recipient', __( 'Enquiry notification email (blank uses contact email)', 'websoftrix' ), 'websoftrix_functionality' );
	websoftrix_customizer_control( $manager, 'chat_enabled', __( 'Enable Arun chat launcher', 'websoftrix' ), 'websoftrix_functionality', 'checkbox' );
	websoftrix_customizer_control( $manager, 'diagnostic_enabled', __( 'Enable Diagnostic Lab', 'websoftrix' ), 'websoftrix_functionality', 'checkbox' );
	websoftrix_customizer_control( $manager, 'show_unverified_demo', __( 'Display source-supplied unverified demo case studies/testimonials', 'websoftrix' ), 'websoftrix_functionality', 'checkbox', array(), 'Disable this before launch unless every claim and attribution has been verified. Imported records remain editable and can be removed.' );
	websoftrix_customizer_control( $manager, 'analytics_code', __( 'Analytics / verification code (script or meta tags)', 'websoftrix' ), 'websoftrix_functionality', 'textarea', array(), 'Only script and meta/link tags are retained. Never place API secrets here.' );
	websoftrix_customizer_control( $manager, 'verification_code', __( 'Additional verification meta code', 'websoftrix' ), 'websoftrix_functionality', 'textarea' );
}
add_action( 'customize_register', 'websoftrix_customizer_register' );
