<?php
/**
 * Websoftrix Operations Console. All private data and mutations are behind
 * manage_options plus a WordPress nonce.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_operations_url( $tab = 'services', $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'websoftrix-operations', 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
}

function websoftrix_operations_menu() {
	add_menu_page( __( 'Websoftrix Operations', 'websoftrix-core' ), __( 'Websoftrix', 'websoftrix-core' ), 'manage_options', 'websoftrix-operations', 'websoftrix_operations_page', 'dashicons-admin-generic', 26 );
}
add_action( 'admin_menu', 'websoftrix_operations_menu' );

function websoftrix_operations_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'websoftrix-operations' ) ) {
		return;
	}
	wp_enqueue_style( 'websoftrix-core-admin', WEBSOFTTRIX_CORE_URL . 'assets/css/admin.css', array(), WEBSOFTTRIX_CORE_VERSION );
}
add_action( 'admin_enqueue_scripts', 'websoftrix_operations_assets' );

function websoftrix_operations_request( $values ) {
	$request = new WP_REST_Request( 'POST', '/websoftrix/v1/admin/operations' );
	foreach ( $values as $key => $value ) {
		$request->set_param( $key, $value );
	}
	return $request;
}

function websoftrix_operations_handle() {
	if ( ! isset( $_POST['websoftrix_operations_nonce'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage Websoftrix operations.', 'websoftrix-core' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'websoftrix_operations', 'websoftrix_operations_nonce' );
	$action = isset( $_POST['websoftrix_action'] ) ? sanitize_key( wp_unslash( $_POST['websoftrix_action'] ) ) : '';
	$post_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$redirect = websoftrix_operations_url( isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'services' );
	$error = false;

	switch ( $action ) {
		case 'save_agent':
			$prompts = isset( $_POST['quickPrompts'] ) ? preg_split( '/\r?\n/', wp_unslash( $_POST['quickPrompts'] ) ) : array();
			$input = array(
				'agentName' => isset( $_POST['agentName'] ) ? wp_unslash( $_POST['agentName'] ) : '',
				'roleTitle' => isset( $_POST['roleTitle'] ) ? wp_unslash( $_POST['roleTitle'] ) : '',
				'greeting' => isset( $_POST['greeting'] ) ? wp_unslash( $_POST['greeting'] ) : '',
				'systemPrompt' => isset( $_POST['systemPrompt'] ) ? wp_unslash( $_POST['systemPrompt'] ) : '',
				'voiceEnabled' => ! empty( $_POST['voiceEnabled'] ),
				'autoSpeak' => ! empty( $_POST['autoSpeak'] ),
				'speechRate' => isset( $_POST['speechRate'] ) ? wp_unslash( $_POST['speechRate'] ) : '1.0',
				'speechPitch' => isset( $_POST['speechPitch'] ) ? wp_unslash( $_POST['speechPitch'] ) : '1.0',
				'quickPrompts' => $prompts,
			);
			websoftrix_update_agent_settings( $input );
			break;
		case 'create_service':
			$request = websoftrix_operations_request(
				array(
					'categorySlug' => isset( $_POST['categorySlug'] ) ? wp_unslash( $_POST['categorySlug'] ) : '',
					'title' => isset( $_POST['title'] ) ? wp_unslash( $_POST['title'] ) : '',
					'tagline' => isset( $_POST['tagline'] ) ? wp_unslash( $_POST['tagline'] ) : '',
					'description' => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '',
					'deliverablesSummary' => isset( $_POST['deliverablesSummary'] ) ? wp_unslash( $_POST['deliverablesSummary'] ) : '',
					'status' => isset( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : 'proposed',
				)
			);
			$result = websoftrix_rest_save_service( $request );
			$error = is_wp_error( $result );
			break;
		case 'toggle_service':
			$status = isset( $_POST['status'] ) && 'confirmed' === wp_unslash( $_POST['status'] ) ? 'confirmed' : 'proposed';
			if ( $post_id && 'websoftrix_service' === get_post_type( $post_id ) ) {
				wp_update_post( array( 'ID' => $post_id, 'post_status' => 'confirmed' === $status ? 'publish' : 'draft' ) );
				update_post_meta( $post_id, '_websoftrix_custom_status', $status );
			}
			break;
		case 'delete_service':
			if ( $post_id && 'websoftrix_service' === get_post_type( $post_id ) && get_post_meta( $post_id, '_websoftrix_custom_service', true ) ) {
				wp_delete_post( $post_id, true );
			}
			break;
		case 'create_post':
			$request = websoftrix_operations_request(
				array(
					'title' => isset( $_POST['title'] ) ? wp_unslash( $_POST['title'] ) : '',
					'excerpt' => isset( $_POST['excerpt'] ) ? wp_unslash( $_POST['excerpt'] ) : '',
					'body' => isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : '',
					'category' => isset( $_POST['category'] ) ? wp_unslash( $_POST['category'] ) : 'Web Engineering',
					'author' => isset( $_POST['author'] ) ? wp_unslash( $_POST['author'] ) : 'Websoftrix Editorial Team',
					'metaTitle' => isset( $_POST['metaTitle'] ) ? wp_unslash( $_POST['metaTitle'] ) : '',
					'metaDescription' => isset( $_POST['metaDescription'] ) ? wp_unslash( $_POST['metaDescription'] ) : '',
					'published' => true,
				)
			);
			$result = websoftrix_rest_save_post( $request );
			$error = is_wp_error( $result );
			break;
		case 'toggle_post':
			if ( $post_id && 'post' === get_post_type( $post_id ) ) {
				wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' === get_post_status( $post_id ) ? 'draft' : 'publish' ) );
			}
			break;
		case 'delete_post':
			if ( $post_id && 'post' === get_post_type( $post_id ) ) {
				wp_delete_post( $post_id, true );
			}
			break;
		case 'create_testimonial':
			$request = websoftrix_operations_request(
				array(
					'quote' => isset( $_POST['quote'] ) ? wp_unslash( $_POST['quote'] ) : '',
					'name' => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '',
					'role' => isset( $_POST['role'] ) ? wp_unslash( $_POST['role'] ) : '',
					'serviceTag' => isset( $_POST['serviceTag'] ) ? wp_unslash( $_POST['serviceTag'] ) : '',
					'featured' => ! empty( $_POST['featured'] ),
				)
			);
			$result = websoftrix_rest_save_testimonial( $request );
			$error = is_wp_error( $result );
			break;
		case 'toggle_testimonial':
			if ( $post_id && 'ws_testimonial' === get_post_type( $post_id ) ) {
				$featured = ! (bool) get_post_meta( $post_id, '_websoftrix_featured', true );
				update_post_meta( $post_id, '_websoftrix_featured', $featured ? '1' : '0' );
				$data = websoftrix_get_testimonial_data( $post_id );
				$data['featured'] = $featured;
				update_post_meta( $post_id, '_websoftrix_testimonial_data', wp_slash( wp_json_encode( $data ) ) );
			}
			break;
		case 'delete_testimonial':
			if ( $post_id && 'ws_testimonial' === get_post_type( $post_id ) ) {
				wp_delete_post( $post_id, true );
			}
			break;
		case 'update_inquiry':
			if ( 'websoftrix_inquiry' !== get_post_type( $post_id ) ) {
				$error = true;
				break;
			}
			$result = websoftrix_update_inquiry_status( $post_id, isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'new' );
			$error = is_wp_error( $result );
			break;
		case 'delete_conversation':
			$session_id = isset( $_POST['sessionId'] ) ? sanitize_text_field( wp_unslash( $_POST['sessionId'] ) ) : '';
			$conversation_id = websoftrix_chat_find_conversation( $session_id );
			if ( $conversation_id ) {
				$messages = get_posts( array( 'post_type' => 'ws_chat_message', 'post_status' => 'private', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_websoftrix_session_id', 'value' => $session_id ) ) ) );
				foreach ( $messages as $message_id ) {
					wp_delete_post( $message_id, true );
				}
				wp_delete_post( $conversation_id, true );
			}
			break;
		case 'save_architect':
			$modules = json_decode( isset( $_POST['modulesJson'] ) ? wp_unslash( $_POST['modulesJson'] ) : '', true );
			if ( is_array( $modules ) && ! empty( $modules ) ) {
				$clean = array();
				foreach ( array_slice( $modules, 0, 30 ) as $module ) {
					if ( is_array( $module ) && ! empty( $module['id'] ) && ! empty( $module['name'] ) ) {
						$clean[] = array(
							'id' => sanitize_key( $module['id'] ),
							'layer' => isset( $module['layer'] ) ? sanitize_text_field( $module['layer'] ) : 'Platform Core',
							'name' => sanitize_text_field( $module['name'] ),
							'stack' => isset( $module['stack'] ) ? sanitize_text_field( $module['stack'] ) : '',
							'weeks' => isset( $module['weeks'] ) ? max( 1, absint( $module['weeks'] ) ) : 1,
							'serviceHref' => isset( $module['serviceHref'] ) ? esc_url_raw( $module['serviceHref'] ) : '',
						);
					}
				}
				if ( ! empty( $clean ) ) {
					update_option( 'websoftrix_architect_modules', $clean, false );
				} else {
					$error = true;
				}
			} else {
				$error = true;
			}
			break;
		default:
			$error = true;
	}
	$redirect = add_query_arg( $error ? 'ops_error' : 'ops_updated', '1', $redirect );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_init', 'websoftrix_operations_handle' );

function websoftrix_operations_nonce() {
	wp_nonce_field( 'websoftrix_operations', 'websoftrix_operations_nonce' );
}

function websoftrix_operations_hidden( $action, $tab, $id = 0 ) {
	echo '<input type="hidden" name="websoftrix_action" value="' . esc_attr( $action ) . '" />';
	echo '<input type="hidden" name="tab" value="' . esc_attr( $tab ) . '" />';
	if ( $id ) {
		echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '" />';
	}
	websoftrix_operations_nonce();
}

function websoftrix_operations_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Administrator access is required.', 'websoftrix-core' ), '', array( 'response' => 403 ) );
	}
	$tabs = array( 'services', 'agent', 'transcripts', 'posts', 'testimonials', 'inquiries', 'scans', 'architect' );
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'services';
	if ( ! in_array( $tab, $tabs, true ) ) {
		$tab = 'services';
	}
	?>
	<div class="wrap ws-operations">
		<h1><?php esc_html_e( 'Websoftrix Operations Console', 'websoftrix-core' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Manage content, private enquiries, diagnostic scans, chat transcripts and agent configuration. All changes require an administrator session.', 'websoftrix-core' ); ?></p>
		<?php if ( isset( $_GET['ops_updated'] ) ) : ?><div class="notice notice-success"><p><?php esc_html_e( 'The operation completed successfully.', 'websoftrix-core' ); ?></p></div><?php endif; ?>
		<?php if ( isset( $_GET['ops_error'] ) ) : ?><div class="notice notice-error"><p><?php esc_html_e( 'The operation could not be completed. Check the required fields and try again.', 'websoftrix-core' ); ?></p></div><?php endif; ?>
		<nav class="ws-tabs" aria-label="Operations sections">
			<?php foreach ( $tabs as $item ) : ?><a class="<?php echo $tab === $item ? 'is-active' : ''; ?>" href="<?php echo esc_url( websoftrix_operations_url( $item ) ); ?>"><?php echo esc_html( ucfirst( $item ) ); ?></a><?php endforeach; ?>
		</nav>
		<?php
		switch ( $tab ) {
			case 'agent':
				websoftrix_operations_agent_tab();
				break;
			case 'transcripts':
				websoftrix_operations_transcripts_tab();
				break;
			case 'posts':
				websoftrix_operations_posts_tab();
				break;
			case 'testimonials':
				websoftrix_operations_testimonials_tab();
				break;
			case 'inquiries':
				websoftrix_operations_inquiries_tab();
				break;
			case 'scans':
				websoftrix_operations_scans_tab();
				break;
			case 'architect':
				websoftrix_operations_architect_tab();
				break;
			default:
				websoftrix_operations_services_tab();
		}
		?>
	</div>
	<?php
}

function websoftrix_operations_services_tab() {
	$categories = get_terms( array( 'taxonomy' => 'service_category', 'hide_empty' => false ) );
	$services = get_posts( array( 'post_type' => 'websoftrix_service', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100, 'meta_query' => array( array( 'key' => '_websoftrix_custom_service', 'value' => '1' ) ) ) );
	?>
	<div class="ws-panel-grid">
		<section class="ws-panel"><h2><?php esc_html_e( 'Add a dynamic service', 'websoftrix-core' ); ?></h2><p><?php esc_html_e( 'Proposed services remain drafts until confirmed.', 'websoftrix-core' ); ?></p>
			<form method="post"><?php websoftrix_operations_hidden( 'create_service', 'services' ); ?>
				<label><?php esc_html_e( 'Category slug', 'websoftrix-core' ); ?><select name="categorySlug" required><?php foreach ( $categories as $category ) : ?><option value="<?php echo esc_attr( $category->slug ); ?>"><?php echo esc_html( $category->name ); ?></option><?php endforeach; ?></select></label>
				<label><?php esc_html_e( 'Title', 'websoftrix-core' ); ?><input name="title" required maxlength="140" /></label>
				<label><?php esc_html_e( 'Tagline', 'websoftrix-core' ); ?><input name="tagline" required maxlength="220" /></label>
				<label><?php esc_html_e( 'Description', 'websoftrix-core' ); ?><textarea name="description" rows="4" required></textarea></label>
				<label><?php esc_html_e( 'Deliverables summary', 'websoftrix-core' ); ?><input name="deliverablesSummary" /></label>
				<label><?php esc_html_e( 'Status', 'websoftrix-core' ); ?><select name="status"><option value="proposed">Proposed</option><option value="confirmed">Confirmed</option></select></label>
				<button class="button button-primary" type="submit"><?php esc_html_e( 'Save service', 'websoftrix-core' ); ?></button>
			</form>
		</section>
		<section class="ws-panel"><h2><?php esc_html_e( 'Dynamic services', 'websoftrix-core' ); ?> (<?php echo esc_html( count( $services ) ); ?>)</h2>
			<?php if ( empty( $services ) ) : ?><p><?php esc_html_e( 'No dynamic services have been added.', 'websoftrix-core' ); ?></p><?php endif; ?>
			<?php foreach ( $services as $service ) : $data = websoftrix_get_service_data( $service->ID ); $status = get_post_meta( $service->ID, '_websoftrix_custom_status', true ) ? get_post_meta( $service->ID, '_websoftrix_custom_status', true ) : 'confirmed'; ?>
				<article class="ws-row"><div><strong><?php echo esc_html( $service->post_title ); ?></strong><p><?php echo esc_html( isset( $data['tagline'] ) ? $data['tagline'] : '' ); ?></p><small><?php echo esc_html( $status ); ?> · <?php echo esc_html( $service->post_status ); ?></small></div>
					<form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'toggle_service', 'services', $service->ID ); ?><input type="hidden" name="status" value="<?php echo 'confirmed' === $status ? 'proposed' : 'confirmed'; ?>" /><button class="button" type="submit"><?php echo 'confirmed' === $status ? esc_html__( 'Make proposed', 'websoftrix-core' ) : esc_html__( 'Confirm', 'websoftrix-core' ); ?></button></form>
					<form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'delete_service', 'services', $service->ID ); ?><button class="button button-link-delete" type="submit"><?php esc_html_e( 'Delete', 'websoftrix-core' ); ?></button></form>
				</article>
			<?php endforeach; ?>
		</section>
	</div>
	<?php
}

function websoftrix_operations_agent_tab() {
	$settings = websoftrix_get_agent_settings();
	?>
	<section class="ws-panel"><h2><?php esc_html_e( 'Arun agent settings', 'websoftrix-core' ); ?></h2><p><?php esc_html_e( 'The default provider is rules-based. Configure WEBSOFTTRIX_AGENT_API_URL and WEBSOFTTRIX_AGENT_API_KEY in wp-config.php for an external provider; keys never appear in public JavaScript.', 'websoftrix-core' ); ?></p>
		<form method="post"><?php websoftrix_operations_hidden( 'save_agent', 'agent' ); ?>
			<div class="ws-form-grid"><label><?php esc_html_e( 'Agent name', 'websoftrix-core' ); ?><input name="agentName" value="<?php echo esc_attr( $settings['agentName'] ); ?>" required /></label><label><?php esc_html_e( 'Role title', 'websoftrix-core' ); ?><input name="roleTitle" value="<?php echo esc_attr( $settings['roleTitle'] ); ?>" required /></label></div>
			<label><?php esc_html_e( 'Greeting', 'websoftrix-core' ); ?><textarea name="greeting" rows="3" required><?php echo esc_textarea( $settings['greeting'] ); ?></textarea></label>
			<label><?php esc_html_e( 'System instructions', 'websoftrix-core' ); ?><textarea name="systemPrompt" rows="6" required><?php echo esc_textarea( $settings['systemPrompt'] ); ?></textarea></label>
			<label><?php esc_html_e( 'Quick prompts (one per line)', 'websoftrix-core' ); ?><textarea name="quickPrompts" rows="6"><?php echo esc_textarea( implode( "\n", $settings['quickPrompts'] ) ); ?></textarea></label>
			<div class="ws-form-grid"><label><?php esc_html_e( 'Speech rate', 'websoftrix-core' ); ?><input name="speechRate" value="<?php echo esc_attr( $settings['speechRate'] ); ?>" /></label><label><?php esc_html_e( 'Speech pitch', 'websoftrix-core' ); ?><input name="speechPitch" value="<?php echo esc_attr( $settings['speechPitch'] ); ?>" /></label></div>
			<label class="ws-check"><input type="checkbox" name="voiceEnabled" value="1" <?php checked( $settings['voiceEnabled'] ); ?> /> <?php esc_html_e( 'Enable browser voice interactions', 'websoftrix-core' ); ?></label>
			<label class="ws-check"><input type="checkbox" name="autoSpeak" value="1" <?php checked( $settings['autoSpeak'] ); ?> /> <?php esc_html_e( 'Auto-speak replies by default', 'websoftrix-core' ); ?></label>
			<button class="button button-primary" type="submit"><?php esc_html_e( 'Save agent settings', 'websoftrix-core' ); ?></button>
		</form>
	</section>
	<?php
}

function websoftrix_operations_transcripts_tab() {
	$items = get_posts( array( 'post_type' => 'ws_chat_conversation', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	$active = isset( $_GET['session'] ) ? sanitize_text_field( wp_unslash( $_GET['session'] ) ) : '';
	$active_id = $active ? websoftrix_chat_find_conversation( $active ) : 0;
	?>
	<div class="ws-panel-grid"><section class="ws-panel"><h2><?php esc_html_e( 'Conversations', 'websoftrix-core' ); ?></h2>
		<?php if ( empty( $items ) ) : ?><p><?php esc_html_e( 'No conversations stored yet.', 'websoftrix-core' ); ?></p><?php endif; ?>
		<?php foreach ( $items as $item ) : $session = get_post_meta( $item->ID, '_websoftrix_session_id', true ); $meta = websoftrix_decode_data( get_post_meta( $item->ID, '_websoftrix_chat_meta', true ) ); ?>
			<article class="ws-row"><div><a href="<?php echo esc_url( websoftrix_operations_url( 'transcripts', array( 'session' => $session ) ) ); ?>"><strong><?php echo esc_html( ! empty( $meta['userName'] ) ? $meta['userName'] : $session ); ?></strong></a><p><?php echo esc_html( ! empty( $meta['userEmail'] ) ? $meta['userEmail'] : '' ); ?></p><small><?php echo esc_html( isset( $meta['messageCount'] ) ? $meta['messageCount'] : 0 ); ?> messages</small></div>
				<form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'delete_conversation', 'transcripts' ); ?><input type="hidden" name="sessionId" value="<?php echo esc_attr( $session ); ?>" /><button class="button button-link-delete" type="submit"><?php esc_html_e( 'Delete', 'websoftrix-core' ); ?></button></form></article>
		<?php endforeach; ?></section>
		<section class="ws-panel"><h2><?php esc_html_e( 'Transcript', 'websoftrix-core' ); ?></h2>
		<?php if ( ! $active_id ) : ?><p><?php esc_html_e( 'Select a conversation to read its private transcript.', 'websoftrix-core' ); ?></p><?php else : foreach ( websoftrix_chat_history( $active_id ) as $message ) : ?><div class="ws-message"><strong><?php echo esc_html( $message['sender'] ); ?></strong><p><?php echo esc_html( $message['text'] ); ?></p><small><?php echo esc_html( $message['createdAt'] ); ?></small></div><?php endforeach; endif; ?>
		</section></div>
	<?php
}

function websoftrix_operations_posts_tab() {
	$items = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) );
	?>
	<div class="ws-panel-grid"><section class="ws-panel"><h2><?php esc_html_e( 'Publish an insight', 'websoftrix-core' ); ?></h2><form method="post"><?php websoftrix_operations_hidden( 'create_post', 'posts' ); ?>
		<label><?php esc_html_e( 'Title', 'websoftrix-core' ); ?><input name="title" required /></label><label><?php esc_html_e( 'Excerpt', 'websoftrix-core' ); ?><textarea name="excerpt" rows="2" required></textarea></label><label><?php esc_html_e( 'Body', 'websoftrix-core' ); ?><textarea name="body" rows="7" required></textarea></label><label><?php esc_html_e( 'Category', 'websoftrix-core' ); ?><input name="category" value="Web Engineering" required /></label><label><?php esc_html_e( 'Author', 'websoftrix-core' ); ?><input name="author" value="Websoftrix Editorial Team" /></label><label><?php esc_html_e( 'Meta title', 'websoftrix-core' ); ?><input name="metaTitle" /></label><label><?php esc_html_e( 'Meta description', 'websoftrix-core' ); ?><input name="metaDescription" /></label><button class="button button-primary" type="submit"><?php esc_html_e( 'Publish article', 'websoftrix-core' ); ?></button></form></section>
		<section class="ws-panel"><h2><?php esc_html_e( 'Insights', 'websoftrix-core' ); ?></h2><?php foreach ( $items as $item ) : ?><article class="ws-row"><div><a href="<?php echo esc_url( get_edit_post_link( $item->ID ) ); ?>"><strong><?php echo esc_html( $item->post_title ); ?></strong></a><p><?php echo esc_html( $item->post_excerpt ); ?></p><small><?php echo esc_html( $item->post_status ); ?></small></div><form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'toggle_post', 'posts', $item->ID ); ?><button class="button" type="submit"><?php echo 'publish' === $item->post_status ? esc_html__( 'Unpublish', 'websoftrix-core' ) : esc_html__( 'Publish', 'websoftrix-core' ); ?></button></form><form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'delete_post', 'posts', $item->ID ); ?><button class="button button-link-delete" type="submit"><?php esc_html_e( 'Delete', 'websoftrix-core' ); ?></button></form></article><?php endforeach; ?></section></div>
	<?php
}

function websoftrix_operations_testimonials_tab() {
	$items = get_posts( array( 'post_type' => 'ws_testimonial', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 100 ) );
	?>
	<div class="ws-panel-grid"><section class="ws-panel"><h2><?php esc_html_e( 'Add a testimonial', 'websoftrix-core' ); ?></h2><p><?php esc_html_e( 'Only add testimony you have verified and permission to publish.', 'websoftrix-core' ); ?></p><form method="post"><?php websoftrix_operations_hidden( 'create_testimonial', 'testimonials' ); ?><label><?php esc_html_e( 'Quote', 'websoftrix-core' ); ?><textarea name="quote" rows="4" required></textarea></label><label><?php esc_html_e( 'Name', 'websoftrix-core' ); ?><input name="name" required /></label><label><?php esc_html_e( 'Role', 'websoftrix-core' ); ?><input name="role" required /></label><label><?php esc_html_e( 'Service tag', 'websoftrix-core' ); ?><input name="serviceTag" /></label><label class="ws-check"><input type="checkbox" name="featured" value="1" /> <?php esc_html_e( 'Featured', 'websoftrix-core' ); ?></label><button class="button button-primary" type="submit"><?php esc_html_e( 'Save testimonial', 'websoftrix-core' ); ?></button></form></section>
		<section class="ws-panel"><h2><?php esc_html_e( 'Testimonials', 'websoftrix-core' ); ?></h2><?php foreach ( $items as $item ) : $data = websoftrix_get_testimonial_data( $item->ID ); ?><article class="ws-row"><div><strong><?php echo esc_html( $item->post_title ); ?></strong><p><?php echo esc_html( isset( $data['quote'] ) ? $data['quote'] : $item->post_content ); ?></p><small><?php echo ! empty( $data['featured'] ) || get_post_meta( $item->ID, '_websoftrix_featured', true ) ? esc_html__( 'Featured', 'websoftrix-core' ) : esc_html__( 'Standard', 'websoftrix-core' ); ?></small></div><form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'toggle_testimonial', 'testimonials', $item->ID ); ?><button class="button" type="submit"><?php esc_html_e( 'Toggle featured', 'websoftrix-core' ); ?></button></form><form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'delete_testimonial', 'testimonials', $item->ID ); ?><button class="button button-link-delete" type="submit"><?php esc_html_e( 'Delete', 'websoftrix-core' ); ?></button></form></article><?php endforeach; ?></section></div>
	<?php
}

function websoftrix_operations_inquiries_tab() {
	$items = websoftrix_get_inquiries();
	?>
	<section class="ws-panel"><h2><?php esc_html_e( 'Private enquiries', 'websoftrix-core' ); ?> (<?php echo esc_html( count( $items ) ); ?>)</h2><p><?php esc_html_e( 'These records are not public and are not exposed through the WordPress REST content API.', 'websoftrix-core' ); ?></p>
		<?php if ( empty( $items ) ) : ?><p><?php esc_html_e( 'No enquiries have been received.', 'websoftrix-core' ); ?></p><?php endif; ?>
		<?php foreach ( $items as $item ) : ?><article class="ws-inquiry"><div class="ws-row"><div><strong><?php echo esc_html( $item['name'] ); ?></strong><p><a href="mailto:<?php echo esc_attr( $item['email'] ); ?>"><?php echo esc_html( $item['email'] ); ?></a> · <?php echo esc_html( $item['service'] ); ?></p><small><?php echo esc_html( $item['createdAt'] ); ?></small></div><form method="post" class="ws-inline"><?php websoftrix_operations_hidden( 'update_inquiry', 'inquiries', $item['id'] ); ?><select name="status"><?php foreach ( array( 'new', 'in_review', 'quoted', 'archived' ) as $status ) : ?><option value="<?php echo esc_attr( $status ); ?>" <?php selected( $item['status'], $status ); ?>><?php echo esc_html( $status ); ?></option><?php endforeach; ?></select><button class="button" type="submit"><?php esc_html_e( 'Update', 'websoftrix-core' ); ?></button></form></div><p><?php echo esc_html( $item['message'] ); ?></p><?php if ( ! empty( $item['blueprint'] ) ) : ?><details><summary><?php esc_html_e( 'Solution blueprint', 'websoftrix-core' ); ?></summary><p><?php echo esc_html( $item['blueprint'] ); ?></p></details><?php endif; ?></article><?php endforeach; ?>
	</section>
	<?php
}

function websoftrix_operations_scans_tab() {
	$items = websoftrix_diagnostic_history();
	?>
	<section class="ws-panel"><h2><?php esc_html_e( 'Diagnostic scans', 'websoftrix-core' ); ?> (<?php echo esc_html( count( $items ) ); ?>)</h2><p><?php esc_html_e( 'Only real completed HTTP inspections are stored. Latency is a proxy, not a CWV field score.', 'websoftrix-core' ); ?></p>
		<?php if ( empty( $items ) ) : ?><p><?php esc_html_e( 'No completed scans yet.', 'websoftrix-core' ); ?></p><?php endif; ?>
		<?php foreach ( $items as $item ) : ?><article class="ws-row"><div><strong><?php echo esc_html( $item['targetUrl'] ); ?></strong><p><?php echo esc_html( $item['detectedStack'] ); ?> · <?php echo esc_html( $item['mode'] ); ?></p><small>Document health <?php echo esc_html( isset( $item['documentHealth'] ) ? $item['documentHealth'] : '—' ); ?> · Response proxy <?php echo esc_html( isset( $item['heuristicIndices']['responseProxy'] ) ? $item['heuristicIndices']['responseProxy'] : '—' ); ?> · Metadata <?php echo esc_html( isset( $item['heuristicIndices']['metadataCoverage'] ) ? $item['heuristicIndices']['metadataCoverage'] : '—' ); ?> · <?php echo esc_html( $item['createdAt'] ); ?></small></div></article><?php endforeach; ?>
	</section>
	<?php
}

function websoftrix_operations_architect_tab() {
	?>
	<section class="ws-panel"><h2><?php esc_html_e( 'Solution Architect modules', 'websoftrix-core' ); ?></h2><p><?php esc_html_e( 'Edit the JSON array below. Each module needs id and name; layer, stack, weeks and serviceHref are optional. The frontend reads this option immediately.', 'websoftrix-core' ); ?></p><form method="post"><?php websoftrix_operations_hidden( 'save_architect', 'architect' ); ?><label><?php esc_html_e( 'Modules JSON', 'websoftrix-core' ); ?><textarea class="code" name="modulesJson" rows="24"><?php echo esc_textarea( wp_json_encode( websoftrix_architect_modules(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea></label><button class="button button-primary" type="submit"><?php esc_html_e( 'Save modules', 'websoftrix-core' ); ?></button></form></section>
	<?php
}
