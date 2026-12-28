<?php
/**
 * Arun chat: private WordPress storage, capability-checked sessions and an
 * optional server-side provider interface. No API key is sent to the browser.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_default_agent_settings() {
	return array(
		'agentName' => 'Arun',
		'roleTitle' => 'Lead AI Solutions Director',
		'greeting' => 'Hi there! I am Arun, Lead Solutions Director at Websoftrix. I can help you explore web design, commerce, SEO, AI search readiness, performance and integrations. What project or challenge are you working on?',
		'systemPrompt' => 'You are Arun, the Lead AI Solutions Director at Websoftrix. Speak warmly and clearly. Use only published service information and verified business facts. Never invent pricing, timelines, client results, awards or guarantees. Invite the visitor to share a work email if they would like a tailored scope.',
		'voiceEnabled' => true,
		'autoSpeak' => false,
		'speechRate' => '1.0',
		'speechPitch' => '1.0',
		'quickPrompts' => array(
			'What services does Websoftrix provide?',
			'How does AI Search (AEO/GEO) work?',
			'How can I scope a custom website?',
			'Can you inspect my website?',
			'How do we plan an e-commerce launch?',
		),
	);
}

function websoftrix_get_agent_settings() {
	$settings = get_option( 'websoftrix_agent_settings', array() );
	if ( ! is_array( $settings ) ) {
		$settings = array();
	}
	$settings = wp_parse_args( $settings, websoftrix_default_agent_settings() );
	if ( ! is_array( $settings['quickPrompts'] ) ) {
		$settings['quickPrompts'] = websoftrix_default_agent_settings()['quickPrompts'];
	}
	return $settings;
}

function websoftrix_safe_agent_settings() {
	$settings = websoftrix_get_agent_settings();
	unset( $settings['systemPrompt'] );
	$settings['provider'] = ( defined( 'WEBSOFTTRIX_AGENT_API_URL' ) && defined( 'WEBSOFTTRIX_AGENT_API_KEY' ) ) ? 'external' : 'rules-based';
	return $settings;
}

function websoftrix_update_agent_settings( $input ) {
	$current = websoftrix_get_agent_settings();
	$text_fields = array( 'agentName' => 60, 'roleTitle' => 100, 'greeting' => 1000, 'systemPrompt' => 4000, 'speechRate' => 10, 'speechPitch' => 10 );
	foreach ( $text_fields as $key => $limit ) {
		if ( isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ) {
			$current[ $key ] = websoftrix_substr( trim( (string) $input[ $key ] ), 0, $limit );
		}
	}
	foreach ( array( 'voiceEnabled', 'autoSpeak' ) as $key ) {
		if ( isset( $input[ $key ] ) ) {
			$current[ $key ] = (bool) $input[ $key ];
		}
	}
	if ( isset( $input['quickPrompts'] ) && is_array( $input['quickPrompts'] ) ) {
		$prompts = array();
		foreach ( array_slice( $input['quickPrompts'], 0, 8 ) as $prompt ) {
			if ( is_scalar( $prompt ) && '' !== trim( (string) $prompt ) ) {
				$prompts[] = websoftrix_substr( trim( (string) $prompt ), 0, 180 );
			}
		}
		$current['quickPrompts'] = $prompts;
	}
	update_option( 'websoftrix_agent_settings', $current, false );
	return $current;
}

function websoftrix_chat_find_conversation( $session_id ) {
	$items = get_posts(
		array(
			'post_type' => 'ws_chat_conversation',
			'post_status' => 'private',
			'posts_per_page' => 1,
			'fields' => 'ids',
			'meta_query' => array(
				array( 'key' => '_websoftrix_session_id', 'value' => $session_id, 'compare' => '=' ),
			),
		)
	);
	return empty( $items ) ? 0 : (int) $items[0];
}

function websoftrix_chat_verify_secret( $conversation_id, $secret ) {
	$hash = get_post_meta( $conversation_id, '_websoftrix_chat_secret_hash', true );
	return $hash && hash_equals( $hash, hash( 'sha256', $secret ) );
}

function websoftrix_chat_save_message( $conversation_id, $session_id, $sender, $text ) {
	$message_id = wp_insert_post(
		array(
			'post_type' => 'ws_chat_message',
			'post_status' => 'private',
			'post_title' => 'Chat message',
			'post_content' => $text,
			'post_parent' => $conversation_id,
		),
		true
	);
	if ( is_wp_error( $message_id ) ) {
		return $message_id;
	}
	update_post_meta( $message_id, '_websoftrix_session_id', $session_id );
	update_post_meta( $message_id, '_websoftrix_sender', $sender );
	update_post_meta( $message_id, '_websoftrix_text', $text );
	return $message_id;
}

function websoftrix_chat_history( $conversation_id ) {
	$session_id = get_post_meta( $conversation_id, '_websoftrix_session_id', true );
	$items = get_posts(
		array(
			'post_type' => 'ws_chat_message',
			'post_status' => 'private',
			'posts_per_page' => 100,
			'orderby' => 'date',
			'order' => 'ASC',
			'meta_query' => array(
				array( 'key' => '_websoftrix_session_id', 'value' => $session_id, 'compare' => '=' ),
			),
		)
	);
	$messages = array();
	foreach ( $items as $item ) {
		$messages[] = array(
			'id' => $item->ID,
			'sender' => get_post_meta( $item->ID, '_websoftrix_sender', true ),
			'text' => get_post_meta( $item->ID, '_websoftrix_text', true ),
			'createdAt' => $item->post_date_gmt ? $item->post_date_gmt . 'Z' : $item->post_date . 'Z',
		);
	}
	return $messages;
}

function websoftrix_extract_lead( $message ) {
	$lead = array();
	if ( preg_match( '/([a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $message, $match ) ) {
		$lead['email'] = sanitize_email( $match[1] );
	}
	if ( preg_match( '/(?:my name is|i am|i\'m|this is)\s+([A-Za-z]+)/i', $message, $match ) ) {
		$candidate = ucfirst( strtolower( $match[1] ) );
		if ( ! in_array( strtolower( $candidate ), array( 'a', 'the', 'an', 'here', 'just', 'calling', 'writing', 'looking' ), true ) ) {
			$lead['name'] = sanitize_text_field( $candidate );
		}
	}
	if ( preg_match( '/(?:\+?\d[\d\s().-]{7,}\d)/', $message, $match ) ) {
		$phone = preg_replace( '/[^+\d]/', '', $match[0] );
		if ( strlen( $phone ) >= 8 ) {
			$lead['phone'] = sanitize_text_field( $phone );
		}
	}
	$lower = strtolower( $message );
	$services = array(
		'seo' => 'SEO & Search Strategy',
		'ai search' => 'AI Search (AEO/GEO)',
		'aeo' => 'AI Search (AEO/GEO)',
		'ecommerce' => 'E-Commerce Solutions',
		'woocommerce' => 'E-Commerce Solutions',
		'shopify' => 'E-Commerce Solutions',
		'wordpress' => 'Website Design & Development',
		'web design' => 'Website Design & Development',
		'speed' => 'Speed & Performance',
		'security' => 'WordPress Security & Cleanup',
		'malware' => 'WordPress Security & Cleanup',
	);
	foreach ( $services as $needle => $service ) {
		if ( false !== strpos( $lower, $needle ) ) {
			$lead['service'] = $service;
			break;
		}
	}
	return array_filter( $lead );
}

function websoftrix_local_agent_reply( $message, $settings ) {
	$lower = strtolower( $message );
	$name = $settings['agentName'];
	if ( false !== strpos( $lower, '@' ) ) {
		return 'Thank you — I have noted the contact detail in this demo conversation. Our team can use the enquiry form for a tailored scope. What platform, goal or deadline should we include?';
	}
	if ( false !== strpos( $lower, 'who are you' ) || false !== strpos( $lower, 'your name' ) || false !== strpos( $lower, 'your role' ) ) {
		return 'I am ' . $name . ', ' . $settings['roleTitle'] . ' at Websoftrix. I help teams evaluate digital architecture, plan websites and search strategies, and scope integrations.';
	}
	if ( false !== strpos( $lower, 'cost' ) || false !== strpos( $lower, 'price' ) || false !== strpos( $lower, 'pricing' ) || false !== strpos( $lower, 'budget' ) ) {
		return 'Pricing depends on page volume, integrations, catalogue complexity and ongoing support. Share your target scope and budget range in the enquiry form and we can prepare a fixed, transparent quote.';
	}
	if ( false !== strpos( $lower, 'aeo' ) || false !== strpos( $lower, 'geo' ) || false !== strpos( $lower, 'ai search' ) || false !== strpos( $lower, 'chatgpt' ) ) {
		return 'Answer Engine Optimization and Generative Engine Optimization complement traditional SEO. We focus on accurate entity information, structured data and direct-answer content. No agency can guarantee that an AI system will cite a brand.';
	}
	if ( false !== strpos( $lower, 'seo' ) || false !== strpos( $lower, 'rank' ) || false !== strpos( $lower, 'organic' ) ) {
		return 'Our SEO approach starts with crawlability, indexation, search intent and useful content. A technical audit can identify the foundation before on-page, local or e-commerce work is scoped.';
	}
	if ( false !== strpos( $lower, 'speed' ) || false !== strpos( $lower, 'vitals' ) || false !== strpos( $lower, 'slow' ) || false !== strpos( $lower, 'performance' ) ) {
		return 'Use the Diagnostic Lab for a bounded HTTP inspection, then validate LCP, INP and CLS with real-browser and field data. We can scope performance work from those verified findings.';
	}
	if ( false !== strpos( $lower, 'ecommerce' ) || false !== strpos( $lower, 'shopify' ) || false !== strpos( $lower, 'woocommerce' ) || false !== strpos( $lower, 'online store' ) ) {
		return 'We can scope Shopify or WooCommerce storefronts, checkout and catalogue integrations. Tell us about your products, platforms and launch date so the architecture and timeline can be assessed properly.';
	}
	if ( false !== strpos( $lower, 'security' ) || false !== strpos( $lower, 'malware' ) || false !== strpos( $lower, 'hack' ) ) {
		return 'Security work should include investigation, verified cleanup, hardening and monitoring — not just removing a visible script. Tell us what happened and we can scope a technical assessment.';
	}
	if ( false !== strpos( $lower, 'service' ) || false !== strpos( $lower, 'what do you do' ) || false !== strpos( $lower, 'portfolio' ) ) {
		return 'Websoftrix covers web design and development, e-commerce, technical SEO, AI search readiness, paid media, content, branding, social media, performance, security and custom integrations. Which area matches your goal?';
	}
	if ( false !== strpos( $lower, 'timeline' ) || false !== strpos( $lower, 'how long' ) || false !== strpos( $lower, 'launch' ) ) {
		return 'Timelines depend on scope and dependencies. Share your launch target and required modules in the Solution Architect or enquiry form so we can assess a realistic delivery plan.';
	}
	if ( false !== strpos( $lower, 'contact' ) || false !== strpos( $lower, 'email' ) || false !== strpos( $lower, 'quote' ) || false !== strpos( $lower, 'meeting' ) ) {
		return 'You can use the contact page to send your brief, or share a work email here. Please avoid sending passwords, API keys or other secrets in chat.';
	}
	return 'That is a useful starting point. Tell me a little more about your current website, business goal and target timeline. You can also use the Solution Architect to map the modules you need.';
}

function websoftrix_external_agent_reply( $message, $history ) {
	if ( ! defined( 'WEBSOFTTRIX_AGENT_API_URL' ) || ! defined( 'WEBSOFTTRIX_AGENT_API_KEY' ) || ! WEBSOFTTRIX_AGENT_API_URL || ! WEBSOFTTRIX_AGENT_API_KEY ) {
		return null;
	}
	$settings = websoftrix_get_agent_settings();
	$response = wp_remote_post(
		WEBSOFTTRIX_AGENT_API_URL,
		array(
			'timeout' => 20,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Authorization' => 'Bearer ' . WEBSOFTTRIX_AGENT_API_KEY,
			),
			'body' => wp_json_encode(
				array(
					'message' => $message,
					'history' => array_slice( $history, -12 ),
					'system_prompt' => $settings['systemPrompt'],
				)
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'websoftrix_agent_provider', __( 'The configured Arun provider could not be reached. No reply was generated.', 'websoftrix-core' ), array( 'status' => 502 ) );
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$reply = '';
	if ( is_array( $data ) && ! empty( $data['reply'] ) ) {
		$reply = $data['reply'];
	} elseif ( is_array( $data ) && ! empty( $data['choices'][0]['message']['content'] ) ) {
		$reply = $data['choices'][0]['message']['content'];
	}
	if ( ! is_string( $reply ) || '' === trim( $reply ) ) {
		return new WP_Error( 'websoftrix_agent_provider', __( 'The configured Arun provider returned an invalid response.', 'websoftrix-core' ), array( 'status' => 502 ) );
	}
	return array( 'reply' => websoftrix_substr( trim( $reply ), 0, 4000 ), 'detectedLead' => websoftrix_extract_lead( $message ), 'provider' => 'external' );
}

function websoftrix_generate_agent_reply( $message, $history ) {
	$provider = apply_filters( 'websoftrix_agent_provider', null, $message, $history );
	if ( is_array( $provider ) && ! empty( $provider['reply'] ) ) {
		return $provider;
	}
	if ( is_wp_error( $provider ) ) {
		return $provider;
	}
	$external = websoftrix_external_agent_reply( $message, $history );
	if ( null !== $external ) {
		return $external;
	}
	return array(
		'reply' => websoftrix_local_agent_reply( $message, websoftrix_get_agent_settings() ),
		'detectedLead' => websoftrix_extract_lead( $message ),
		'provider' => 'rules-based',
	);
}

function websoftrix_agent_chat_post( $request ) {
	if ( ! websoftrix_core_feature_enabled( 'chat' ) ) {
		return new WP_Error( 'websoftrix_feature_disabled', __( 'Chat is currently disabled.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	if ( ! websoftrix_rate_limit( 'agent_chat', 10, 60 ) ) {
		return new WP_Error( 'websoftrix_rate_limited', __( 'Please wait a moment before sending another message.', 'websoftrix-core' ), array( 'status' => 429 ) );
	}
	$session_id = trim( (string) $request->get_param( 'sessionId' ) );
	$secret = trim( (string) $request->get_param( 'sessionSecret' ) );
	$message = trim( (string) $request->get_param( 'message' ) );
	if ( ! preg_match( '/^[A-Za-z0-9_-]{8,128}$/', $session_id ) || ! preg_match( '/^[A-Za-z0-9_-]{16,256}$/', $secret ) ) {
		return new WP_Error( 'websoftrix_invalid_session', __( 'The chat session is invalid. Please refresh and try again.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	if ( '' === $message || websoftrix_strlen( $message ) > 2000 ) {
		return new WP_Error( 'websoftrix_invalid_message', __( 'Message must be between 1 and 2,000 characters.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$conversation_id = websoftrix_chat_find_conversation( $session_id );
	if ( $conversation_id && ! websoftrix_chat_verify_secret( $conversation_id, $secret ) ) {
		return new WP_Error( 'websoftrix_invalid_session', __( 'This chat session could not be verified.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	if ( ! $conversation_id ) {
		$conversation_id = wp_insert_post(
			array(
				'post_type' => 'ws_chat_conversation',
				'post_status' => 'private',
				'post_title' => 'Chat session ' . substr( $session_id, 0, 12 ),
				'post_content' => '',
			),
			true
		);
		if ( is_wp_error( $conversation_id ) ) {
			return $conversation_id;
		}
		update_post_meta( $conversation_id, '_websoftrix_session_id', $session_id );
		update_post_meta( $conversation_id, '_websoftrix_chat_secret_hash', hash( 'sha256', $secret ) );
		update_post_meta( $conversation_id, '_websoftrix_chat_meta', wp_slash( wp_json_encode( array() ) ) );
	}
	$saved = websoftrix_chat_save_message( $conversation_id, $session_id, 'user', $message );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$history = websoftrix_chat_history( $conversation_id );
	$result = websoftrix_generate_agent_reply( $message, $history );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$reply = $result['reply'];
	$reply_id = websoftrix_chat_save_message( $conversation_id, $session_id, 'arun', $reply );
	if ( is_wp_error( $reply_id ) ) {
		return $reply_id;
	}
	$lead = ! empty( $result['detectedLead'] ) && is_array( $result['detectedLead'] ) ? $result['detectedLead'] : array();
	if ( $lead ) {
		$meta = websoftrix_decode_data( get_post_meta( $conversation_id, '_websoftrix_chat_meta', true ) );
		$meta = array_merge( $meta, $lead );
		$meta['lastMessage'] = websoftrix_substr( $reply, 0, 300 );
		$meta['messageCount'] = count( $history ) + 1;
		update_post_meta( $conversation_id, '_websoftrix_chat_meta', wp_slash( wp_json_encode( $meta ) ) );
	}
	return rest_ensure_response(
		array(
			'reply' => $reply,
			'sessionId' => $session_id,
			'audioText' => websoftrix_substr( str_replace( array( '•', '*' ), '', $reply ), 0, 320 ),
			'provider' => isset( $result['provider'] ) ? $result['provider'] : 'rules-based',
		)
	);
}

function websoftrix_agent_history_post( $request ) {
	$session_id = trim( (string) $request->get_param( 'sessionId' ) );
	$secret = trim( (string) $request->get_param( 'sessionSecret' ) );
	if ( ! preg_match( '/^[A-Za-z0-9_-]{8,128}$/', $session_id ) || ! preg_match( '/^[A-Za-z0-9_-]{16,256}$/', $secret ) ) {
		return new WP_Error( 'websoftrix_invalid_session', __( 'The chat session is invalid.', 'websoftrix-core' ), array( 'status' => 400 ) );
	}
	$conversation_id = websoftrix_chat_find_conversation( $session_id );
	if ( ! $conversation_id ) {
		return rest_ensure_response( array( 'messages' => array() ) );
	}
	if ( ! websoftrix_chat_verify_secret( $conversation_id, $secret ) ) {
		return new WP_Error( 'websoftrix_invalid_session', __( 'This chat session could not be verified.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	return rest_ensure_response( array( 'messages' => websoftrix_chat_history( $conversation_id ) ) );
}

function websoftrix_agent_conversations_get() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$items = get_posts( array( 'post_type' => 'ws_chat_conversation', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	$rows = array();
	foreach ( $items as $item ) {
		$meta = websoftrix_decode_data( get_post_meta( $item->ID, '_websoftrix_chat_meta', true ) );
		$meta['id'] = $item->ID;
		$meta['sessionId'] = get_post_meta( $item->ID, '_websoftrix_session_id', true );
		$meta['updatedAt'] = $item->post_modified_gmt ? $item->post_modified_gmt . 'Z' : $item->post_modified . 'Z';
		$rows[] = $meta;
	}
	return rest_ensure_response( array( 'conversations' => $rows ) );
}

function websoftrix_agent_conversation_delete( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'websoftrix_forbidden', __( 'Administrator access is required.', 'websoftrix-core' ), array( 'status' => 403 ) );
	}
	$session_id = sanitize_text_field( $request->get_param( 'sessionId' ) );
	$conversation_id = websoftrix_chat_find_conversation( $session_id );
	if ( ! $conversation_id ) {
		return new WP_Error( 'websoftrix_not_found', __( 'Conversation not found.', 'websoftrix-core' ), array( 'status' => 404 ) );
	}
	$messages = get_posts( array( 'post_type' => 'ws_chat_message', 'post_status' => 'private', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_websoftrix_session_id', 'value' => $session_id ) ) ) );
	foreach ( $messages as $message_id ) {
		wp_delete_post( $message_id, true );
	}
	wp_delete_post( $conversation_id, true );
	return rest_ensure_response( array( 'ok' => true ) );
}
