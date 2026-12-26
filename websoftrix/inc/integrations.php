<?php
/**
 * Optional administrator-supplied verification and analytics tags.
 * Values are sanitized on save; secrets must never be placed in these fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_integration_head() {
	$allowed = array(
		'script' => array( 'src' => true, 'type' => true, 'async' => true, 'defer' => true, 'crossorigin' => true, 'integrity' => true, 'referrerpolicy' => true ),
		'meta' => array( 'name' => true, 'content' => true, 'property' => true ),
		'link' => array( 'rel' => true, 'href' => true ),
	);
	foreach ( array( 'analytics_code', 'verification_code' ) as $key ) {
		$code = websoftrix_mod( $key );
		if ( $code ) {
			echo wp_kses( $code, $allowed ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized with an explicit tag allowlist.
		}
	}
}
add_action( 'wp_head', 'websoftrix_integration_head', 30 );
