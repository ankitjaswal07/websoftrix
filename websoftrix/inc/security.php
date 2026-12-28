<?php
/**
 * Lightweight security headers. A restrictive CSP is intentionally left to the
 * host so preview embeds and optional analytics are not broken.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_security_headers() {
	if ( ! headers_sent() ) {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(self), geolocation=()' );
	}
}
add_action( 'send_headers', 'websoftrix_security_headers' );
