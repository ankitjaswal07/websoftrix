<?php
/**
 * REST API compatibility layer. Public write endpoints require a REST nonce;
 * management endpoints always require manage_options.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_rest_public_permission() {
	$nonce = isset( $_SERVER['HTTP_X_WP_NONCE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) ) : '';
	return (bool) ( $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) );
}

function websoftrix_rest_admin_permission() {
	return current_user_can( 'manage_options' );
}

function websoftrix_rest_post_type_error( $post_id, $expected_type ) {
	$post = get_post( $post_id );
	if ( ! $post || $expected_type !== $post->post_type ) {
		return new WP_Error( 'websoftrix_not_found', __( 'The requested content record was not found.', 'websoftrix-core' ), array( 'status' => 404 ) );
	}
	return null;
}

function websoftrix_diagnostic_rest_post( $request ) {
	if ( ! websoftrix_core_feature_enabled( 'diagnostics' ) ) {
		return new WP_Error( 'websoftrix_feature_disabled', __( 'Diagnostics are currently disabled.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	if ( ! websoftrix_rate_limit( 'diagnostic', 5, 300 ) ) {
		return new WP_Error( 'websoftrix_rate_limited', __( 'Please wait a few minutes before running another diagnostic.', 'websoftrix-core' ), array( 'status' => 429 ) );
	}
	$scan = websoftrix_inspect_website( $request->get_param( 'url' ) );
	if ( is_wp_error( $scan ) ) {
		return $scan;
	}
	return rest_ensure_response( array( 'scan' => $scan ) );
}

function websoftrix_diagnostic_rest_history() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	return rest_ensure_response( array( 'scans' => websoftrix_diagnostic_history() ) );
}

function websoftrix_agent_settings_rest_get() {
	return rest_ensure_response( array( 'settings' => websoftrix_safe_agent_settings() ) );
}

function websoftrix_agent_settings_rest_patch( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$input = $request->get_params();
	if ( isset( $input['quickPromptsJson'] ) && ! isset( $input['quickPrompts'] ) ) {
		$prompts = json_decode( (string) $input['quickPromptsJson'], true );
		$input['quickPrompts'] = is_array( $prompts ) ? $prompts : array();
	}
	websoftrix_update_agent_settings( $input );
	return rest_ensure_response( array( 'settings' => websoftrix_safe_agent_settings() ) );
}

function websoftrix_health_rest() {
	return rest_ensure_response( array( 'ok' => true, 'core' => WEBSOFTTRIX_CORE_VERSION ) );
}

function websoftrix_rest_service_response( $post_id ) {
	$post = get_post( $post_id );
	$data = websoftrix_get_service_data( $post_id );
	return array(
		'id' => $post_id,
		'categorySlug' => websoftrix_service_category_slug( $post_id ),
		'slug' => $post->post_name,
		'title' => $post->post_title,
		'tagline' => isset( $data['tagline'] ) ? $data['tagline'] : '',
		'description' => isset( $data['heroDescription'] ) ? $data['heroDescription'] : $post->post_content,
		'status' => get_post_meta( $post_id, '_websoftrix_custom_status', true ) ? get_post_meta( $post_id, '_websoftrix_custom_status', true ) : 'confirmed',
		'deliverablesSummary' => isset( $data['deliverablesSummary'] ) ? $data['deliverablesSummary'] : '',
	);
}

function websoftrix_rest_save_service( $request, $post_id = 0 ) {
	if ( $post_id ) {
		$type_error = websoftrix_rest_post_type_error( $post_id, 'websoftrix_service' );
		if ( is_wp_error( $type_error ) ) {
			return $type_error;
		}
	}
	$input = $request->get_params();
	$title = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';
	$tagline = isset( $input['tagline'] ) ? sanitize_text_field( $input['tagline'] ) : '';
	$description = isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '';
	$category_slug = isset( $input['categorySlug'] ) ? sanitize_title( $input['categorySlug'] ) : '';
	if ( '' === $title || '' === $tagline || '' === $description || '' === $category_slug ) {
		return new WP_Error( 'websoftrix_invalid_service', __( 'Category, title, tagline and description are required.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$status = isset( $input['status'] ) && 'proposed' === $input['status'] ? 'proposed' : 'confirmed';
	$term = get_term_by( 'slug', $category_slug, 'service_category' );
	if ( ! $term ) {
		$term = wp_insert_term( $category_slug, 'service_category' );
		if ( is_wp_error( $term ) ) {
			return $term;
		}
	}
	$args = array(
		'post_type' => 'websoftrix_service',
		'post_title' => $title,
		'post_content' => $description,
		'post_excerpt' => $tagline,
		'post_name' => sanitize_title( isset( $input['slug'] ) && $input['slug'] ? $input['slug'] : $title ),
		'post_status' => 'confirmed' === $status ? 'publish' : 'draft',
	);
	if ( $post_id ) {
		$args['ID'] = $post_id;
		$result = wp_update_post( $args, true );
	} else {
		$result = wp_insert_post( $args, true );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$post_id = (int) $result;
	$term_id = is_object( $term ) ? (int) $term->term_id : (int) $term['term_id'];
	wp_set_post_terms( $post_id, array( $term_id ), 'service_category' );
	$existing_data = $post_id ? websoftrix_get_service_data( $post_id ) : array();
	$data = array_merge(
		array(
			'audience' => '',
			'problems' => array(),
			'deliverables' => array(),
			'process' => array(),
			'caseStudy' => array( 'title' => '', 'description' => '', 'result' => '', 'metric' => '' ),
			'testimonial' => array( 'quote' => '', 'name' => '', 'role' => '' ),
			'faqs' => array(),
			'related' => array(),
			'keywords' => array(),
		),
		$existing_data
	);
	$data['slug'] = get_post_field( 'post_name', $post_id );
	$data['category'] = $category_slug;
	$data['title'] = $title;
	$data['shortTitle'] = $title;
	$data['tagline'] = $tagline;
	$data['heroDescription'] = $description;
	$data['metaTitle'] = isset( $input['metaTitle'] ) ? sanitize_text_field( $input['metaTitle'] ) : ( isset( $existing_data['metaTitle'] ) ? $existing_data['metaTitle'] : $title );
	$data['metaDescription'] = isset( $input['metaDescription'] ) ? sanitize_text_field( $input['metaDescription'] ) : ( isset( $existing_data['metaDescription'] ) ? $existing_data['metaDescription'] : $tagline );
	$data['deliverablesSummary'] = isset( $input['deliverablesSummary'] ) ? sanitize_text_field( $input['deliverablesSummary'] ) : ( isset( $existing_data['deliverablesSummary'] ) ? $existing_data['deliverablesSummary'] : '' );
	update_post_meta( $post_id, '_websoftrix_service_data', wp_slash( wp_json_encode( $data ) ) );
	update_post_meta( $post_id, '_websoftrix_category_slug', $category_slug );
	update_post_meta( $post_id, '_websoftrix_custom_service', '1' );
	update_post_meta( $post_id, '_websoftrix_custom_status', $status );
	update_post_meta( $post_id, '_websoftrix_verification', 'custom' );
	return $post_id;
}

function websoftrix_rest_services_get() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$items = get_posts( array( 'post_type' => 'websoftrix_service', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) );
	$rows = array();
	foreach ( $items as $item ) {
		$rows[] = websoftrix_rest_service_response( $item->ID );
	}
	return rest_ensure_response( array( 'services' => $rows ) );
}

function websoftrix_rest_services_post( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = websoftrix_rest_save_service( $request );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	return new WP_REST_Response( array( 'service' => websoftrix_rest_service_response( $post_id ) ), 201 );
}

function websoftrix_rest_service_item( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = absint( $request->get_param( 'id' ) );
	$type_error = websoftrix_rest_post_type_error( $post_id, 'websoftrix_service' );
	if ( is_wp_error( $type_error ) ) {
		return $type_error;
	}
	if ( 'DELETE' === $request->get_method() ) {
		wp_delete_post( $post_id, true );
		return rest_ensure_response( array( 'ok' => true ) );
	}
	$existing = websoftrix_rest_service_response( $post_id );
	$input = array_merge( $existing, $request->get_params() );
	foreach ( $input as $key => $value ) {
		$request->set_param( $key, $value );
	}
	$result = websoftrix_rest_save_service( $request, $post_id );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( array( 'service' => websoftrix_rest_service_response( $result ) ) );
}

function websoftrix_rest_post_response( $post_id ) {
	$post = get_post( $post_id );
	$categories = get_the_category( $post_id );
	return array(
		'id' => $post_id,
		'slug' => $post->post_name,
		'title' => $post->post_title,
		'excerpt' => $post->post_excerpt,
		'body' => $post->post_content,
		'category' => ! empty( $categories ) ? $categories[0]->name : 'Web Engineering',
		'author' => get_post_meta( $post_id, '_websoftrix_author', true ),
		'readMinutes' => (int) get_post_meta( $post_id, '_websoftrix_read_minutes', true ),
		'published' => 'publish' === $post->post_status,
		'publishedAt' => $post->post_date_gmt ? $post->post_date_gmt . 'Z' : $post->post_date . 'Z',
		'metaTitle' => get_post_meta( $post_id, '_websoftrix_meta_title', true ),
		'metaDescription' => get_post_meta( $post_id, '_websoftrix_meta_description', true ),
	);
}

function websoftrix_rest_save_post( $request, $post_id = 0 ) {
	if ( $post_id ) {
		$type_error = websoftrix_rest_post_type_error( $post_id, 'post' );
		if ( is_wp_error( $type_error ) ) {
			return $type_error;
		}
	}
	$input = $request->get_params();
	$title = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';
	$excerpt = isset( $input['excerpt'] ) ? sanitize_text_field( $input['excerpt'] ) : '';
	$body = isset( $input['body'] ) ? wp_kses_post( $input['body'] ) : '';
	if ( '' === $title || '' === $excerpt || '' === $body ) {
		return new WP_Error( 'websoftrix_invalid_post', __( 'Title, excerpt and article body are required.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$published = ! isset( $input['published'] ) ? true : ! in_array( $input['published'], array( false, 0, '0', 'false', 'off' ), true );
	$args = array(
		'post_type' => 'post',
		'post_title' => $title,
		'post_excerpt' => $excerpt,
		'post_content' => $body,
		'post_name' => sanitize_title( isset( $input['slug'] ) && $input['slug'] ? $input['slug'] : $title ),
		'post_status' => $published ? 'publish' : 'draft',
	);
	if ( $post_id ) {
		$args['ID'] = $post_id;
		$result = wp_update_post( $args, true );
	} else {
		$result = wp_insert_post( $args, true );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$post_id = (int) $result;
	$category = isset( $input['category'] ) ? sanitize_text_field( $input['category'] ) : 'Web Engineering';
	$term = term_exists( $category, 'category' );
	if ( ! $term ) {
		$term = wp_insert_term( $category, 'category' );
	}
	if ( is_array( $term ) && ! is_wp_error( $term ) ) {
		wp_set_post_terms( $post_id, array( (int) $term['term_id'] ), 'category' );
	} elseif ( is_int( $term ) && $term > 0 ) {
		wp_set_post_terms( $post_id, array( $term ), 'category' );
	}
	$author = isset( $input['author'] ) ? sanitize_text_field( $input['author'] ) : 'Websoftrix Editorial Team';
	update_post_meta( $post_id, '_websoftrix_author', $author );
	update_post_meta( $post_id, '_websoftrix_read_minutes', max( 1, min( 30, (int) ( str_word_count( wp_strip_all_tags( $body ) ) / 220 ) ?: 4 ) ) );
	update_post_meta( $post_id, '_websoftrix_meta_title', isset( $input['metaTitle'] ) ? sanitize_text_field( $input['metaTitle'] ) : $title );
	update_post_meta( $post_id, '_websoftrix_meta_description', isset( $input['metaDescription'] ) ? sanitize_text_field( $input['metaDescription'] ) : $excerpt );
	return $post_id;
}

function websoftrix_rest_posts_get() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$items = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) );
	$rows = array();
	foreach ( $items as $item ) {
		$rows[] = websoftrix_rest_post_response( $item->ID );
	}
	return rest_ensure_response( array( 'posts' => $rows ) );
}

function websoftrix_rest_posts_post( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = websoftrix_rest_save_post( $request );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	return new WP_REST_Response( array( 'post' => websoftrix_rest_post_response( $post_id ) ), 201 );
}

function websoftrix_rest_post_item( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = absint( $request->get_param( 'id' ) );
	$type_error = websoftrix_rest_post_type_error( $post_id, 'post' );
	if ( is_wp_error( $type_error ) ) {
		return $type_error;
	}
	if ( 'DELETE' === $request->get_method() ) {
		wp_delete_post( $post_id, true );
		return rest_ensure_response( array( 'ok' => true ) );
	}
	$existing = websoftrix_rest_post_response( $post_id );
	$input = array_merge( $existing, $request->get_params() );
	foreach ( $input as $key => $value ) {
		$request->set_param( $key, $value );
	}
	$result = websoftrix_rest_save_post( $request, $post_id );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( array( 'post' => websoftrix_rest_post_response( $result ) ) );
}

function websoftrix_rest_testimonial_response( $post_id ) {
	$post = get_post( $post_id );
	$data = websoftrix_get_testimonial_data( $post_id );
	return array(
		'id' => $post_id,
		'quote' => isset( $data['quote'] ) ? $data['quote'] : $post->post_content,
		'name' => isset( $data['name'] ) ? $data['name'] : $post->post_title,
		'role' => isset( $data['role'] ) ? $data['role'] : '',
		'serviceTag' => isset( $data['serviceTag'] ) ? $data['serviceTag'] : '',
		'featured' => (bool) get_post_meta( $post_id, '_websoftrix_featured', true ),
	);
}

function websoftrix_rest_save_testimonial( $request, $post_id = 0 ) {
	if ( $post_id ) {
		$type_error = websoftrix_rest_post_type_error( $post_id, 'ws_testimonial' );
		if ( is_wp_error( $type_error ) ) {
			return $type_error;
		}
	}
	$input = $request->get_params();
	$quote = isset( $input['quote'] ) ? sanitize_textarea_field( $input['quote'] ) : '';
	$name = isset( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
	$role = isset( $input['role'] ) ? sanitize_text_field( $input['role'] ) : '';
	if ( '' === $quote || '' === $name || '' === $role ) {
		return new WP_Error( 'websoftrix_invalid_testimonial', __( 'Quote, client name and role are required.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$data = array( 'quote' => $quote, 'name' => $name, 'role' => $role, 'serviceTag' => isset( $input['serviceTag'] ) ? sanitize_text_field( $input['serviceTag'] ) : '', 'featured' => ! empty( $input['featured'] ) && 'false' !== $input['featured'] );
	$args = array( 'post_type' => 'ws_testimonial', 'post_title' => $name, 'post_content' => $quote, 'post_status' => 'publish' );
	if ( $post_id ) {
		$args['ID'] = $post_id;
		$result = wp_update_post( $args, true );
	} else {
		$result = wp_insert_post( $args, true );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	update_post_meta( $result, '_websoftrix_testimonial_data', wp_slash( wp_json_encode( $data ) ) );
	update_post_meta( $result, '_websoftrix_featured', $data['featured'] ? '1' : '0' );
	update_post_meta( $result, '_websoftrix_verification', 'custom' );
	return (int) $result;
}

function websoftrix_rest_testimonials_get() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$items = get_posts( array( 'post_type' => 'ws_testimonial', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) );
	$rows = array();
	foreach ( $items as $item ) {
		$rows[] = websoftrix_rest_testimonial_response( $item->ID );
	}
	return rest_ensure_response( array( 'testimonials' => $rows ) );
}

function websoftrix_rest_testimonials_post( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = websoftrix_rest_save_testimonial( $request );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	return new WP_REST_Response( array( 'testimonial' => websoftrix_rest_testimonial_response( $post_id ) ), 201 );
}

function websoftrix_rest_testimonial_item( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$post_id = absint( $request->get_param( 'id' ) );
	$type_error = websoftrix_rest_post_type_error( $post_id, 'ws_testimonial' );
	if ( is_wp_error( $type_error ) ) {
		return $type_error;
	}
	if ( 'DELETE' === $request->get_method() ) {
		wp_delete_post( $post_id, true );
		return rest_ensure_response( array( 'ok' => true ) );
	}
	$existing = websoftrix_rest_testimonial_response( $post_id );
	$input = array_merge( $existing, $request->get_params() );
	foreach ( $input as $key => $value ) {
		$request->set_param( $key, $value );
	}
	$result = websoftrix_rest_save_testimonial( $request, $post_id );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( array( 'testimonial' => websoftrix_rest_testimonial_response( $post_id ) ) );
}

function websoftrix_register_rest_routes() {
	register_rest_route(
		'websoftrix/v1',
		'/diagnostic',
		array( 'methods' => 'POST', 'callback' => 'websoftrix_diagnostic_rest_post', 'permission_callback' => 'websoftrix_rest_public_permission' )
	);
	register_rest_route( 'websoftrix/v1', '/diagnostic/history', array( 'methods' => 'GET', 'callback' => 'websoftrix_diagnostic_rest_history', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/inquiries', array( 'methods' => 'POST', 'callback' => 'websoftrix_inquiry_rest_post', 'permission_callback' => 'websoftrix_rest_public_permission' ) );
	register_rest_route( 'websoftrix/v1', '/inquiries/(?P<id>\d+)', array( 'methods' => 'PATCH', 'callback' => 'websoftrix_inquiry_rest_update', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/inquiries', array( 'methods' => 'GET', 'callback' => function () { return current_user_can( 'manage_options' ) ? rest_ensure_response( array( 'inquiries' => websoftrix_get_inquiries() ) ) : new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) ); }, 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/chat', array( 'methods' => 'POST', 'callback' => 'websoftrix_agent_chat_post', 'permission_callback' => 'websoftrix_rest_public_permission' ) );
	register_rest_route( 'websoftrix/v1', '/chat/history', array( 'methods' => 'POST', 'callback' => 'websoftrix_agent_history_post', 'permission_callback' => 'websoftrix_rest_public_permission' ) );
	register_rest_route( 'websoftrix/v1', '/chat/conversations', array( 'methods' => 'GET', 'callback' => 'websoftrix_agent_conversations_get', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/chat/conversations/(?P<sessionId>[A-Za-z0-9_-]+)', array( 'methods' => 'DELETE', 'callback' => 'websoftrix_agent_conversation_delete', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/agent/settings', array( 'methods' => 'GET', 'callback' => 'websoftrix_agent_settings_rest_get', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'websoftrix/v1', '/agent/settings', array( 'methods' => 'PATCH', 'callback' => 'websoftrix_agent_settings_rest_patch', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/health', array( 'methods' => 'GET', 'callback' => 'websoftrix_health_rest', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'websoftrix/v1', '/admin/services', array( 'methods' => array( 'GET', 'POST' ), 'callback' => function ( $request ) { return 'POST' === $request->get_method() ? websoftrix_rest_services_post( $request ) : websoftrix_rest_services_get(); }, 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/services/(?P<id>\d+)', array( 'methods' => array( 'PATCH', 'DELETE' ), 'callback' => 'websoftrix_rest_service_item', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/posts', array( 'methods' => array( 'GET', 'POST' ), 'callback' => function ( $request ) { return 'POST' === $request->get_method() ? websoftrix_rest_posts_post( $request ) : websoftrix_rest_posts_get(); }, 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/posts/(?P<id>\d+)', array( 'methods' => array( 'PATCH', 'DELETE' ), 'callback' => 'websoftrix_rest_post_item', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/testimonials', array( 'methods' => array( 'GET', 'POST' ), 'callback' => function ( $request ) { return 'POST' === $request->get_method() ? websoftrix_rest_testimonials_post( $request ) : websoftrix_rest_testimonials_get(); }, 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/testimonials/(?P<id>\d+)', array( 'methods' => array( 'PATCH', 'DELETE' ), 'callback' => 'websoftrix_rest_testimonial_item', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
	register_rest_route( 'websoftrix/v1', '/admin/scans', array( 'methods' => 'GET', 'callback' => 'websoftrix_diagnostic_rest_history', 'permission_callback' => 'websoftrix_rest_admin_permission' ) );
}
add_action( 'rest_api_init', 'websoftrix_register_rest_routes' );
