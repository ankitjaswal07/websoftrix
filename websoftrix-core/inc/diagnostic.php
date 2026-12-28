<?php
/**
 * Diagnostic Lab: bounded, server-side HTTP inspection with SSRF protection.
 * A request latency score is explicitly a proxy, never a fabricated CWV report.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_rate_limit( $action, $max = 10, $window = 60 ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'ws_' . md5( $action . '|' . $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

function websoftrix_ip_is_public( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return false;
	}
	return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

function websoftrix_host_is_public( $host ) {
	$host = strtolower( rtrim( trim( $host ), '.' ) );
	if ( ! $host || in_array( $host, array( 'localhost', '0.0.0.0', '::1', '[::1]' ), true ) ) {
		return false;
	}
	if ( preg_match( '/\.(local|internal|localhost)$/', $host ) ) {
		return false;
	}
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return websoftrix_ip_is_public( $host );
	}
	if ( false === strpos( $host, '.' ) ) {
		return false;
	}
	$addresses = array();
	if ( function_exists( 'dns_get_record' ) ) {
		$records = @dns_get_record( $host, DNS_A + DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( is_array( $records ) ) {
			foreach ( $records as $record ) {
				if ( ! empty( $record['ip'] ) ) {
					$addresses[] = $record['ip'];
				}
				if ( ! empty( $record['ipv6'] ) ) {
					$addresses[] = $record['ipv6'];
				}
			}
		}
	}
	$ipv4 = gethostbynamel( $host );
	if ( is_array( $ipv4 ) ) {
		$addresses = array_merge( $addresses, $ipv4 );
	}
	if ( empty( $addresses ) ) {
		return false;
	}
	foreach ( array_unique( $addresses ) as $address ) {
		if ( ! websoftrix_ip_is_public( $address ) ) {
			return false;
		}
	}
	return true;
}

function websoftrix_normalize_diagnostic_url( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw || strlen( $raw ) > 250 ) {
		return new WP_Error( 'websoftrix_invalid_url', __( 'Please enter a valid domain or URL (250 characters maximum).', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	if ( ! preg_match( '#^https?://#i', $raw ) ) {
		$raw = 'https://' . $raw;
	}
	$parts = wp_parse_url( $raw );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
		return new WP_Error( 'websoftrix_invalid_url', __( 'Invalid URL format.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$scheme = strtolower( $parts['scheme'] );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
		return new WP_Error( 'websoftrix_invalid_url', __( 'Only public HTTP and HTTPS URLs without credentials are allowed.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$host = strtolower( $parts['host'] );
	if ( ! websoftrix_host_is_public( $host ) ) {
		return new WP_Error( 'websoftrix_unsafe_url', __( 'Private, local or unresolved addresses cannot be scanned.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$port = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
	if ( ! in_array( $port, array( 80, 443 ), true ) ) {
		return new WP_Error( 'websoftrix_invalid_url', __( 'Only standard HTTP and HTTPS ports are allowed.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$path = isset( $parts['path'] ) ? $parts['path'] : '';
	$target = $scheme . '://' . $host . ( ( 'https' === $scheme && 443 === $port ) || ( 'http' === $scheme && 80 === $port ) ? '' : ':' . $port ) . $path;
	return $target;
}

function websoftrix_diagnostic_recommendation( $category, $slug, $title, $reason ) {
	$post_id = websoftrix_find_service( $category, $slug );
	if ( ! $post_id ) {
		return null;
	}
	return array(
		'title' => $title,
		'href' => websoftrix_service_url( $post_id ),
		'reason' => $reason,
	);
}

function websoftrix_inspect_website( $raw_url ) {
	$target = websoftrix_normalize_diagnostic_url( $raw_url );
	if ( is_wp_error( $target ) ) {
		return $target;
	}
	$started = microtime( true );
	$response = wp_safe_remote_get(
		$target,
		array(
			'timeout' => 8,
			'redirection' => 3,
			'limit_response_size' => 65536,
			'headers' => array(
				'User-Agent' => 'Websoftrix-Diagnostic-Probe/1.0 (+https://websoftrix.com)',
				'Accept' => 'text/html,application/xhtml+xml',
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'websoftrix_probe_failed', __( 'The live inspection could not reach this public URL. No audit result was generated.', 'websoftrix-core' ), array( 'status' => 502 ) );
	}
	$status = (int) wp_remote_retrieve_response_code( $response );
	if ( $status < 200 || $status >= 400 ) {
		return new WP_Error( 'websoftrix_probe_failed', sprintf( __( 'The URL returned HTTP %d. No audit result was generated.', 'websoftrix-core' ), $status ), array( 'status' => 502 ) );
	}
	$latency = max( 1, (int) round( ( microtime( true ) - $started ) * 1000 ) );
	$body = substr( (string) wp_remote_retrieve_body( $response ), 0, 65536 );
	$header = function ( $name ) use ( $response ) {
		return (string) wp_remote_retrieve_header( $response, $name );
	};
	$has_title = (bool) preg_match( '/<title[^>]*>[\s\S]*?<\/title>/i', $body );
	$has_description = (bool) preg_match( '/<meta[^>]+name=["\']description["\'][^>]*>/i', $body );
	$has_canonical = (bool) preg_match( '/<link[^>]+rel=["\']canonical["\'][^>]*>/i', $body );
	$has_jsonld = (bool) preg_match( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>/i', $body );
	$has_viewport = (bool) preg_match( '/<meta[^>]+name=["\']viewport["\'][^>]*>/i', $body );
	$has_h1 = (bool) preg_match( '/<h1[^>]*>[\s\S]*?<\/h1>/i', $body );
	$is_https = 0 === strpos( $target, 'https://' );
	$has_hsts = '' !== $header( 'strict-transport-security' );
	$has_csp = '' !== $header( 'content-security-policy' );
	$has_xframe = '' !== $header( 'x-frame-options' );
	$server = $header( 'server' );
	$powered_by = $header( 'x-powered-by' );
	$stack = 'Custom Web Stack';
	if ( preg_match( '/wp-content|wp-includes|wordpress/i', $body ) ) {
		$stack = 'WordPress';
	} elseif ( preg_match( '/cdn\.shopify\.com|shopify/i', $body ) ) {
		$stack = 'Shopify';
	} elseif ( preg_match( '/__next|next\.js/i', $body ) || preg_match( '/next/i', $powered_by ) ) {
		$stack = 'Next.js / React';
	} elseif ( preg_match( '/cloudflare/i', $server ) ) {
		$stack = 'Cloudflare Edge Stack';
	} elseif ( $server ) {
		$stack = $server;
	}

	// These are transparent HTTP/document heuristics, not Lighthouse or CrUX scores.
	$cwv = max( 42, min( 98, ( $latency < 350 ? 94 : ( $latency < 800 ? 82 : 66 ) ) + ( $has_viewport ? 4 : -12 ) ) );
	$seo = max( 35, ( $has_title ? 25 : 0 ) + ( $has_description ? 25 : 0 ) + ( $has_canonical ? 20 : 0 ) + ( $has_h1 ? 15 : 0 ) + ( $has_viewport ? 15 : 0 ) );
	$aeo = max( 30, ( $has_jsonld ? 48 : 18 ) + ( $has_description ? 18 : 0 ) + ( $has_h1 ? 16 : 0 ) + ( preg_match( '/faq|question|schema\.org/i', $body ) ? 14 : 0 ) );
	$security = max( 30, ( $is_https ? 35 : 0 ) + ( $has_hsts ? 25 : 0 ) + ( $has_csp ? 25 : 0 ) + ( $has_xframe ? 15 : 0 ) );
	$findings = array(
		array(
			'layer' => 'Performance',
			'status' => $latency < 500 ? 'pass' : 'warn',
			'title' => 'Document response: ' . $latency . 'ms (HTTP ' . $status . ')',
			'detail' => 'This is one server response measurement, not a Core Web Vitals field assessment. Use CrUX and a real-browser audit for LCP, INP and CLS.',
		),
		array(
			'layer' => 'SEO',
			'status' => $has_title && $has_description && $has_canonical ? 'pass' : 'action',
			'title' => $has_title && $has_description ? 'Core HTML metadata detected' : 'Missing title, meta description or canonical tag',
			'detail' => 'Title: ' . ( $has_title ? 'Found' : 'Missing' ) . ' · Meta description: ' . ( $has_description ? 'Found' : 'Missing' ) . ' · Canonical: ' . ( $has_canonical ? 'Found' : 'Missing' ) . ' · H1: ' . ( $has_h1 ? 'Found' : 'Missing' ),
		),
		array(
			'layer' => 'AI Search (AEO/GEO)',
			'status' => $has_jsonld ? 'pass' : 'action',
			'title' => $has_jsonld ? 'JSON-LD structured data detected' : 'No JSON-LD entity schema found',
			'detail' => $has_jsonld ? 'Structured data is present. Review its Organization, Service and FAQ entities for accuracy and completeness.' : 'Adding accurate Schema.org entities and direct-answer content can complement traditional SEO; it does not guarantee AI citations.',
		),
		array(
			'layer' => 'Security',
			'status' => $is_https && $has_hsts && $has_csp ? 'pass' : 'warn',
			'title' => 'HTTPS: ' . ( $is_https ? 'Enabled' : 'Missing' ) . ' · HSTS: ' . ( $has_hsts ? 'Set' : 'Missing' ) . ' · CSP: ' . ( $has_csp ? 'Set' : 'Missing' ),
			'detail' => 'X-Frame-Options: ' . ( $has_xframe ? 'Set' : 'Missing' ) . '. Review header coverage with your security and hosting teams.',
		),
	);
	$recommendations = array();
	if ( $cwv < 85 ) {
		$recommendations[] = websoftrix_diagnostic_recommendation( 'website-maintenance-support', 'speed-optimization', 'Website Speed Optimization', 'Investigate response latency, asset delivery and real-browser Core Web Vitals.' );
	}
	if ( $seo < 88 ) {
		$recommendations[] = websoftrix_diagnostic_recommendation( 'seo-services', 'technical-seo-audit', 'Technical SEO Audits', 'Review crawlability, indexation, metadata and canonical architecture.' );
	}
	if ( $aeo < 85 ) {
		$recommendations[] = websoftrix_diagnostic_recommendation( 'ai-search-optimization', 'aeo-geo', 'AI Search Optimization — AEO & GEO', 'Review entity schema, structured data and conversational content.' );
	}
	if ( $security < 88 ) {
		$recommendations[] = websoftrix_diagnostic_recommendation( 'website-maintenance-support', 'wordpress-security', 'WordPress Security & Maintenance', 'Review transport security, headers, backups and monitoring.' );
	}
	$recommendations = array_values( array_filter( $recommendations ) );
	if ( count( $recommendations ) < 3 ) {
		$fallback = websoftrix_diagnostic_recommendation( 'web-design-development', 'custom-website-design', 'Custom Website Design', 'Discuss a bespoke frontend architecture tailored to your buyers.' );
		if ( $fallback ) {
			$recommendations[] = $fallback;
		}
	}
	$scan = array(
		'targetUrl' => $target,
		'mode' => 'live-http-inspection',
		'documentHealth' => (int) round( ( $cwv + $seo + $aeo + $security ) / 4 ),
		'heuristicIndices' => array(
			'responseProxy' => $cwv,
			'metadataCoverage' => $seo,
			'structuredDataCoverage' => $aeo,
			'securityHeaders' => $security,
		),
		'detectedStack' => $stack,
		'findings' => $findings,
		'recommendedServices' => array_slice( $recommendations, 0, 4 ),
		'latencyMs' => $latency,
		'httpStatus' => $status,
		'methodology' => 'Single bounded HTTP document inspection. The named indices are transparent document heuristics: response latency is a proxy, not a Lighthouse, CrUX or Core Web Vitals measurement.',
		'createdAt' => gmdate( 'c' ),
	);
	$post_id = wp_insert_post(
		array(
			'post_type' => 'websoftrix_scan',
			'post_status' => 'private',
			'post_title' => $target,
			'post_content' => '',
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, '_websoftrix_scan_data', wp_slash( wp_json_encode( $scan ) ) );
	$scan['id'] = $post_id;
	return $scan;
}

function websoftrix_diagnostic_history() {
	$items = get_posts(
		array(
			'post_type' => 'websoftrix_scan',
			'post_status' => 'private',
			'posts_per_page' => 12,
			'orderby' => 'date',
			'order' => 'DESC',
		)
	);
	$rows = array();
	foreach ( $items as $item ) {
		$data = websoftrix_get_scan_data( $item->ID );
		$data['id'] = $item->ID;
		$rows[] = $data;
	}
	return $rows;
}
