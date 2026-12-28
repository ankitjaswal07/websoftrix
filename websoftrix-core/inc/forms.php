<?php
/**
 * Native WordPress enquiry flow and Solution Architect data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_create_inquiry( $data ) {
	$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
	$email = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
	$service = isset( $data['service'] ) ? sanitize_text_field( $data['service'] ) : '';
	$message = isset( $data['message'] ) ? sanitize_textarea_field( $data['message'] ) : '';
	if ( '' === $name || '' === $service || websoftrix_strlen( $message ) < 10 || ! is_email( $email ) ) {
		return new WP_Error( 'websoftrix_invalid_inquiry', __( 'Name, a valid email, service and a message of at least 10 characters are required.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$inquiry = array(
		'name' => websoftrix_substr( $name, 0, 200 ),
		'email' => websoftrix_substr( $email, 0, 320 ),
		'company' => isset( $data['company'] ) ? websoftrix_substr( sanitize_text_field( $data['company'] ), 0, 200 ) : '',
		'phone' => isset( $data['phone'] ) ? websoftrix_substr( sanitize_text_field( $data['phone'] ), 0, 40 ) : '',
		'service' => websoftrix_substr( $service, 0, 200 ),
		'budget' => isset( $data['budget'] ) ? websoftrix_substr( sanitize_text_field( $data['budget'] ), 0, 100 ) : '',
		'message' => websoftrix_substr( $message, 0, 5000 ),
		'blueprint' => isset( $data['blueprint'] ) ? websoftrix_substr( sanitize_textarea_field( $data['blueprint'] ), 0, 4000 ) : '',
		'status' => 'new',
		'createdAt' => gmdate( 'c' ),
	);
	$post_id = wp_insert_post(
		array(
			'post_type' => 'websoftrix_inquiry',
			'post_status' => 'private',
			'post_title' => $inquiry['name'] . ' — ' . $inquiry['service'],
			'post_content' => $inquiry['message'],
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, '_websoftrix_inquiry_data', wp_slash( wp_json_encode( $inquiry ) ) );
	update_post_meta( $post_id, '_websoftrix_inquiry_status', 'new' );
	return (int) $post_id;
}

function websoftrix_inquiry_redirect( $args = array() ) {
	$url = isset( $_SERVER['HTTP_REFERER'] ) ? wp_get_referer() : home_url( '/contact/' );
	if ( ! $url ) {
		$url = home_url( '/contact/' );
	}
	$url = remove_query_arg( array( 'inquiry', 'mail' ), $url );
	$url = add_query_arg( $args, $url );
	wp_safe_redirect( $url );
	exit;
}

function websoftrix_handle_inquiry() {
	if ( ! websoftrix_core_feature_enabled( 'inquiries' ) ) {
		wp_die( esc_html__( 'Enquiries are currently disabled.', 'websoftrix-core' ), '', array( 'response' => 403 ) );
	}
	if ( ! isset( $_POST['websoftrix_inquiry_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['websoftrix_inquiry_nonce'] ) ), 'websoftrix_inquiry' ) ) {
		wp_die( esc_html__( 'Your session expired. Please go back to the form and submit it again.', 'websoftrix-core' ), '', array( 'response' => 403 ) );
	}
	if ( ! websoftrix_rate_limit( 'inquiry', 5, 300 ) ) {
		websoftrix_inquiry_redirect( array( 'inquiry' => 'error' ) );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot: return a generic response without storing bot submissions.
		websoftrix_inquiry_redirect( array( 'inquiry' => 'received' ) );
	}
	if ( empty( $_POST['consent'] ) ) {
		websoftrix_inquiry_redirect( array( 'inquiry' => 'error' ) );
	}
	$data = array();
	foreach ( array( 'name', 'email', 'company', 'phone', 'service', 'budget' ) as $field ) {
		$data[ $field ] = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
	}
	foreach ( array( 'message', 'blueprint' ) as $field ) {
		$data[ $field ] = isset( $_POST[ $field ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) : '';
	}
	$post_id = websoftrix_create_inquiry( $data );
	if ( is_wp_error( $post_id ) ) {
		websoftrix_inquiry_redirect( array( 'inquiry' => 'error' ) );
	}
	$recipient = get_theme_mod( 'websoftrix_form_recipient', '' );
	if ( ! is_email( $recipient ) ) {
		$recipient = get_theme_mod( 'websoftrix_contact_email', get_option( 'admin_email' ) );
	}
	$mail_sent = false;
	if ( is_email( $recipient ) ) {
		$mail_sent = wp_mail(
			$recipient,
			'New Websoftrix enquiry #' . $post_id,
			"Name: {$data['name']}\nEmail: {$data['email']}\nPhone: {$data['phone']}\nCompany: {$data['company']}\nService: {$data['service']}\nBudget: {$data['budget']}\n\n{$data['message']}\n\nBlueprint: {$data['blueprint']}\n\nInquiry ID: {$post_id}"
		);
	}
	websoftrix_inquiry_redirect( array( 'inquiry' => 'received', 'mail' => $mail_sent ? 'sent' : 'unsent' ) );
}
add_action( 'admin_post_websoftrix_inquiry', 'websoftrix_handle_inquiry' );
add_action( 'admin_post_nopriv_websoftrix_inquiry', 'websoftrix_handle_inquiry' );

function websoftrix_inquiry_rest_post( $request ) {
	if ( ! websoftrix_core_feature_enabled( 'inquiries' ) ) {
		return new WP_Error( 'websoftrix_feature_disabled', __( 'Enquiries are currently disabled.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	if ( $request->get_param( 'website' ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 201 );
	}
	$nonce = $request->get_header( 'x_wp_nonce' );
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'websoftrix_rest_nonce', __( 'A valid form session is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	if ( ! websoftrix_rate_limit( 'inquiry', 5, 300 ) ) {
		return new WP_Error( 'websoftrix_rate_limited', __( 'Please wait a few minutes before sending another enquiry.', 'websoftrix-core' ), array( 'status' => 429 ) );
	}
	$post_id = websoftrix_create_inquiry( $request->get_params() );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	return new WP_REST_Response( array( 'ok' => true, 'id' => $post_id ), 201 );
}

function websoftrix_get_inquiries() {
	$items = get_posts( array( 'post_type' => 'websoftrix_inquiry', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	$rows = array();
	foreach ( $items as $item ) {
		$data = websoftrix_get_inquiry_data( $item->ID );
		$data['id'] = $item->ID;
		$data['status'] = get_post_meta( $item->ID, '_websoftrix_inquiry_status', true ) ? get_post_meta( $item->ID, '_websoftrix_inquiry_status', true ) : 'new';
		$rows[] = $data;
	}
	return $rows;
}

function websoftrix_update_inquiry_status( $post_id, $status ) {
	$allowed = array( 'new', 'in_review', 'quoted', 'archived' );
	if ( ! in_array( $status, $allowed, true ) ) {
		return new WP_Error( 'websoftrix_invalid_status', __( 'Invalid inquiry status.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	update_post_meta( $post_id, '_websoftrix_inquiry_status', $status );
	$data = websoftrix_get_inquiry_data( $post_id );
	$data['status'] = $status;
	update_post_meta( $post_id, '_websoftrix_inquiry_data', wp_slash( wp_json_encode( $data ) ) );
	return true;
}

function websoftrix_inquiry_rest_update( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = absint( $request->get_param( 'id' ) );
	if ( 'websoftrix_inquiry' !== get_post_type( $post_id ) ) {
		return new WP_Error( 'websoftrix_not_found', __( 'Enquiry not found.', 'websoftrix-core' ), array( 'status' => 404 ) );
	}
	$result = websoftrix_update_inquiry_status( $post_id, sanitize_text_field( $request->get_param( 'status' ) ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( array( 'ok' => true, 'id' => $post_id ) );
}

function websoftrix_default_architect_modules() {
	return array(
		array( 'id' => 'nextjs', 'layer' => 'Platform Core', 'name' => 'Next.js / Custom Web App', 'stack' => 'Next.js + Edge CDN', 'weeks' => 4, 'serviceHref' => '/services/web-design-development/custom-website-design' ),
		array( 'id' => 'wordpress', 'layer' => 'Platform Core', 'name' => 'Custom WordPress / Headless', 'stack' => 'Custom Theme + Gutenberg', 'weeks' => 3, 'serviceHref' => '/services/web-design-development/wordpress-development' ),
		array( 'id' => 'shopify', 'layer' => 'Platform Core', 'name' => 'Shopify / WooCommerce Engine', 'stack' => 'Checkout + Inventory', 'weeks' => 4, 'serviceHref' => '/services/ecommerce-solutions/shopify-development' ),
		array( 'id' => 'seo', 'layer' => 'Growth & AI Search', 'name' => 'Technical & Local SEO', 'stack' => 'Crawl, Schema & Intent Map', 'weeks' => 2, 'serviceHref' => '/services/seo-services/comprehensive-seo' ),
		array( 'id' => 'aeo', 'layer' => 'Growth & AI Search', 'name' => 'AI Search (AEO & GEO)', 'stack' => 'Entity Graph + FAQ Schema', 'weeks' => 2, 'serviceHref' => '/services/ai-search-optimization/aeo-geo' ),
		array( 'id' => 'ppc', 'layer' => 'Growth & AI Search', 'name' => 'Google & Meta Paid Funnel', 'stack' => 'Conversion Landing + Tracking', 'weeks' => 2, 'serviceHref' => '/services/digital-marketing/ppc-lead-generation' ),
		array( 'id' => 'crm', 'layer' => 'Ops & Automation', 'name' => 'CRM & API Workflow Sync', 'stack' => 'REST Webhooks + Lead Routing', 'weeks' => 2, 'serviceHref' => '/services/custom-development/crm-automation' ),
		array( 'id' => 'security', 'layer' => 'Ops & Automation', 'name' => 'Hardening, Speed & Support', 'stack' => 'Backups & Performance Guard', 'weeks' => 1, 'serviceHref' => '/services/website-maintenance-support/wordpress-security' ),
	);
}

function websoftrix_architect_modules() {
	$modules = get_option( 'websoftrix_architect_modules', array() );
	if ( ! is_array( $modules ) || empty( $modules ) ) {
		$modules = websoftrix_default_architect_modules();
	}
	return apply_filters( 'websoftrix_architect_modules', $modules );
}

function websoftrix_architect_goals() {
	return apply_filters(
		'websoftrix_architect_goals',
		array(
			array( 'id' => 'launch', 'label' => 'Launch Flagship Website', 'preset' => array( 'nextjs', 'seo', 'aeo', 'security' ) ),
			array( 'id' => 'commerce', 'label' => 'Scale E-commerce Revenue', 'preset' => array( 'shopify', 'seo', 'ppc', 'crm' ) ),
			array( 'id' => 'ai-growth', 'label' => 'Grow Search & AI Answers', 'preset' => array( 'wordpress', 'seo', 'aeo', 'security' ) ),
			array( 'id' => 'automate', 'label' => 'Automate Leads & Ops', 'preset' => array( 'nextjs', 'ppc', 'crm', 'security' ) ),
		)
	);
}
