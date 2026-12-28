<?php
/**
 * Idempotent demo import and conservative removal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_demo_import_load_data() {
	$file = WEBSOFTTRIX_DEMO_IMPORT_PATH . 'demo-content.json';
	$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
	if ( ! is_array( $data ) || empty( $data['counts'] ) ) {
		return array( 'counts' => array(), 'pages' => array(), 'categories' => array(), 'services' => array(), 'projects' => array(), 'posts' => array(), 'testimonials' => array(), 'settings' => array() );
	}
	return $data;
}

function websoftrix_demo_track( &$result, $item ) {
	if ( is_wp_error( $item ) ) {
		$result['errors'][] = $item->get_error_message();
		return;
	}
	$action = isset( $item['action'] ) ? $item['action'] : 'skipped';
	$result[ $action ] = isset( $result[ $action ] ) ? $result[ $action ] + 1 : 1;
}

function websoftrix_demo_post_collision( $slug, $type ) {
	if ( 'page' === $type ) {
		$post = get_page_by_path( $slug, OBJECT, 'page' );
		return $post ? $post->ID : 0;
	}
	$items = get_posts(
		array(
			'post_type' => $type,
			'name' => $slug,
			'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
			'posts_per_page' => 1,
			'fields' => 'ids',
		)
	);
	return empty( $items ) ? 0 : (int) $items[0];
}

function websoftrix_demo_post_fingerprint( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$fields = array(
		'post_type' => $post->post_type,
		'post_status' => $post->post_status,
		'post_name' => $post->post_name,
		'post_title' => $post->post_title,
		'post_content' => $post->post_content,
		'post_excerpt' => $post->post_excerpt,
		'post_date' => $post->post_date,
		'post_modified' => $post->post_modified,
	);
	$meta = get_post_meta( $post_id );
	foreach ( array( '_websoftrix_demo_key', '_websoftrix_demo_fingerprint', '_edit_last', '_edit_lock' ) as $key ) {
		unset( $meta[ $key ] );
	}
	ksort( $meta );
	$terms = wp_get_object_terms( $post_id, get_object_taxonomies( $post->post_type ), array( 'fields' => 'ids' ) );
	if ( is_wp_error( $terms ) ) {
		$terms = array();
	}
	sort( $terms );
	$fields['meta'] = $meta;
	$fields['terms'] = array_values( $terms );
	return hash( 'sha256', wp_json_encode( $fields ) );
}

function websoftrix_demo_stamp_post( $post_id ) {
	$fingerprint = websoftrix_demo_post_fingerprint( $post_id );
	if ( $fingerprint ) {
		update_post_meta( $post_id, '_websoftrix_demo_fingerprint', $fingerprint );
	}
}

function websoftrix_demo_post_is_unmodified( $post_id ) {
	$stored = get_post_meta( $post_id, '_websoftrix_demo_fingerprint', true );
	$current = websoftrix_demo_post_fingerprint( $post_id );
	return $stored && $current && hash_equals( $stored, $current );
}

function websoftrix_demo_term_fingerprint( $term_id, $taxonomy ) {
	$term = get_term( $term_id, $taxonomy );
	if ( is_wp_error( $term ) || ! $term ) {
		return '';
	}
	$meta = get_term_meta( $term_id );
	foreach ( array( '_websoftrix_demo_key', '_websoftrix_demo_fingerprint' ) as $key ) {
		unset( $meta[ $key ] );
	}
	ksort( $meta );
	$fields = array(
		'term_id' => (int) $term->term_id,
		'taxonomy' => $taxonomy,
		'name' => $term->name,
		'slug' => $term->slug,
		'description' => $term->description,
		'parent' => (int) $term->parent,
		'meta' => $meta,
	);
	return hash( 'sha256', wp_json_encode( $fields ) );
}

function websoftrix_demo_stamp_term( $term_id, $taxonomy ) {
	$fingerprint = websoftrix_demo_term_fingerprint( $term_id, $taxonomy );
	if ( $fingerprint ) {
		update_term_meta( $term_id, '_websoftrix_demo_fingerprint', $fingerprint );
	}
}

function websoftrix_demo_term_is_unmodified( $term_id, $taxonomy ) {
	$stored = get_term_meta( $term_id, '_websoftrix_demo_fingerprint', true );
	$current = websoftrix_demo_term_fingerprint( $term_id, $taxonomy );
	return $stored && $current && hash_equals( $stored, $current );
}

function websoftrix_demo_insert_post( $key, $type, $slug, $title, $content = '', $meta = array(), $terms = array(), $thumbnail = 0, $extra = array() ) {
	$existing = websoftrix_find_demo_post( $key, $type );
	if ( $existing ) {
		return array( 'id' => $existing, 'action' => 'skipped' );
	}
	$collision = websoftrix_demo_post_collision( $slug, $type );
	if ( $collision ) {
		return new WP_Error( 'websoftrix_demo_collision', sprintf( __( 'The slug “%1$s” already belongs to an unrelated %2$s record (ID %3$d). It was not overwritten.', 'websoftrix-demo-import' ), $slug, $type, $collision ), array( 'status' => 409 ) );
	}
	$args = array(
		'post_type' => $type,
		'post_name' => $slug,
		'post_title' => $title,
		'post_content' => $content,
		'post_status' => isset( $extra['status'] ) ? $extra['status'] : 'publish',
	);
	if ( ! empty( $extra['excerpt'] ) ) {
		$args['post_excerpt'] = $extra['excerpt'];
	}
	if ( ! empty( $extra['date'] ) ) {
		$args['post_date'] = $extra['date'];
		$args['post_date_gmt'] = get_gmt_from_date( $extra['date'] );
	}
	$post_id = wp_insert_post( $args, true );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, '_websoftrix_demo_key', $key );
	foreach ( $meta as $meta_key => $value ) {
		// Preserve JSON escapes when the meta API unslashes its input.
		update_post_meta( $post_id, $meta_key, wp_slash( $value ) );
	}
	if ( ! empty( $terms ) ) {
		wp_set_post_terms( $post_id, $terms, $extra['taxonomy'] );
	}
	if ( $thumbnail ) {
		set_post_thumbnail( $post_id, $thumbnail );
	}
	if ( ! empty( $extra['template'] ) && file_exists( get_template_directory() . '/' . $extra['template'] ) ) {
		update_post_meta( $post_id, '_wp_page_template', $extra['template'] );
	}
	websoftrix_demo_stamp_post( $post_id );
	return array( 'id' => (int) $post_id, 'action' => 'created' );
}

function websoftrix_demo_import_media( $relative, $key ) {
	$existing = websoftrix_find_demo_post( $key, 'attachment' );
	if ( $existing ) {
		return array( 'id' => $existing, 'action' => 'skipped' );
	}
	$relative = ltrim( (string) $relative, '/' );
	if ( false !== strpos( $relative, '..' ) ) {
		return new WP_Error( 'websoftrix_demo_media_path', __( 'Invalid demo media path.', 'websoftrix-demo-import' ) );
	}
	$source = realpath( WEBSOFTTRIX_DEMO_IMPORT_PATH . $relative );
	$assets_root = realpath( WEBSOFTTRIX_DEMO_IMPORT_PATH . 'assets' );
	if ( ! $source || ! $assets_root || 0 !== strpos( $source, $assets_root . DIRECTORY_SEPARATOR ) || ! is_readable( $source ) ) {
		return new WP_Error( 'websoftrix_demo_media_missing', sprintf( __( 'Demo media file is missing: %s', 'websoftrix-demo-import' ), $relative ) );
	}
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return new WP_Error( 'websoftrix_demo_upload', $upload['error'] );
	}
	$directory = trailingslashit( $upload['basedir'] ) . 'websoftrix';
	if ( ! wp_mkdir_p( $directory ) ) {
		return new WP_Error( 'websoftrix_demo_upload', __( 'The uploads directory could not be created.', 'websoftrix-demo-import' ) );
	}
	$filename = wp_unique_filename( $directory, sanitize_file_name( basename( $source ) ) );
	$target = trailingslashit( $directory ) . $filename;
	if ( false === file_put_contents( $target, file_get_contents( $source ) ) ) {
		return new WP_Error( 'websoftrix_demo_upload', sprintf( __( 'Could not copy demo media: %s', 'websoftrix-demo-import' ), $filename ) );
	}
	$filetype = wp_check_filetype( $filename );
	$attachment = array(
		'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'application/octet-stream',
		'post_title' => pathinfo( $filename, PATHINFO_FILENAME ),
		'post_content' => '',
		'post_status' => 'inherit',
	);
	$attachment_id = wp_insert_attachment( $attachment, $target, 0, true );
	if ( is_wp_error( $attachment_id ) ) {
		return $attachment_id;
	}
	update_post_meta( $attachment_id, '_websoftrix_demo_key', $key );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$metadata = wp_generate_attachment_metadata( $attachment_id, $target );
	wp_update_attachment_metadata( $attachment_id, $metadata );
	websoftrix_demo_stamp_post( $attachment_id );
	return array( 'id' => (int) $attachment_id, 'action' => 'created' );
}

function websoftrix_demo_category( $category, $media ) {
	$key = 'category:' . $category['slug'];
	$term = get_term_by( 'slug', $category['slug'], 'service_category' );
	$created = false;
	if ( ! $term ) {
		$inserted = wp_insert_term( $category['title'], 'service_category', array( 'slug' => $category['slug'], 'description' => $category['description'] ) );
		if ( is_wp_error( $inserted ) ) {
			return $inserted;
		}
		$term = get_term( $inserted['term_id'], 'service_category' );
		$created = true;
	}
	if ( is_wp_error( $term ) || ! $term ) {
		return new WP_Error( 'websoftrix_demo_category', __( 'The service category could not be loaded.', 'websoftrix-demo-import' ) );
	}
	$owned = $created || get_term_meta( $term->term_id, '_websoftrix_demo_key', true ) === $key;
	if ( $created ) {
		update_term_meta( $term->term_id, '_websoftrix_demo_key', $key );
	}
	if ( $owned && $created ) {
		update_term_meta( $term->term_id, '_websoftrix_category_data', wp_slash( wp_json_encode( $category ) ) );
	}
	if ( $owned && ! empty( $media[ $category['slug'] ] ) && ! get_term_meta( $term->term_id, '_websoftrix_category_image', true ) ) {
		update_term_meta( $term->term_id, '_websoftrix_category_image', (int) $media[ $category['slug'] ] );
	}
	if ( $created ) {
		websoftrix_demo_stamp_term( $term->term_id, 'service_category' );
	}
	return array( 'id' => (int) $term->term_id, 'action' => $created ? 'created' : 'skipped' );
}

function websoftrix_demo_markdown( $markdown ) {
	$blocks = preg_split( '/\n\s*\n/', trim( (string) $markdown ) );
	$html = array();
	foreach ( $blocks as $block ) {
		$lines = preg_split( '/\r?\n/', trim( $block ) );
		if ( 1 === count( $lines ) && 0 === strpos( $lines[0], '## ' ) ) {
			$html[] = '<h2>' . esc_html( substr( $lines[0], 3 ) ) . '</h2>';
			continue;
		}
		$is_list = true;
		foreach ( $lines as $line ) {
			if ( 0 !== strpos( $line, '- ' ) ) {
				$is_list = false;
				break;
			}
		}
		if ( $is_list && ! empty( $lines ) ) {
			$html[] = '<ul>';
			foreach ( $lines as $line ) {
				$html[] = '<li>' . esc_html( substr( $line, 2 ) ) . '</li>';
			}
			$html[] = '</ul>';
			continue;
		}
		$text = esc_html( implode( ' ', $lines ) );
		$text = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text );
		$text = preg_replace( '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" rel="noopener noreferrer">$1</a>', $text );
		$html[] = '<p>' . $text . '</p>';
	}
	return wp_kses_post( implode( "\n", $html ) );
}

function websoftrix_demo_snapshot() {
	$existing = get_option( 'websoftrix_demo_import_snapshot', array() );
	if ( is_array( $existing ) && ! empty( $existing ) ) {
		return $existing;
	}
	$data = websoftrix_demo_import_load_data();
	$theme_keys = array_keys( $data['settings'] );
	$theme_keys = array_merge( $theme_keys, array( 'hero_image', 'chat_enabled', 'diagnostic_enabled', 'show_unverified_demo', 'nav_menu_locations' ) );
	$theme_mods = array();
	foreach ( array_unique( $theme_keys ) as $key ) {
		$theme_mods[ $key ] = get_theme_mod( $key, '__websoftrix_missing__' );
	}
	$options = array();
	foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts', 'blogname', 'blogdescription', 'permalink_structure' ) as $key ) {
		$options[ $key ] = get_option( $key, '__websoftrix_missing__' );
	}
	$snapshot = array( 'theme_mods' => $theme_mods, 'options' => $options, 'imported_theme_mods' => array(), 'imported_options' => array() );
	update_option( 'websoftrix_demo_import_snapshot', $snapshot, false );
	return $snapshot;
}

function websoftrix_demo_apply_settings( $data, $page_ids, $menu_id, $hero_id ) {
	$snapshot = websoftrix_demo_snapshot();
	if ( get_option( 'websoftrix_demo_import_completed' ) ) {
		return;
	}
	$theme_mods = $data['settings'];
	$theme_mods['hero_image'] = $hero_id ? wp_get_attachment_url( $hero_id ) : '';
	$theme_mods['chat_enabled'] = true;
	$theme_mods['diagnostic_enabled'] = true;
	$theme_mods['show_unverified_demo'] = true;
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! is_array( $locations ) ) {
		$locations = array();
	}
	$locations['primary'] = $menu_id;
	$theme_mods['nav_menu_locations'] = $locations;
	foreach ( $theme_mods as $key => $value ) {
		set_theme_mod( $key, $value );
		$snapshot['imported_theme_mods'][ $key ] = $value;
	}
	$options = array(
		'show_on_front' => 'page',
		'page_on_front' => isset( $page_ids['home'] ) ? $page_ids['home'] : 0,
		'page_for_posts' => isset( $page_ids['insights'] ) ? $page_ids['insights'] : 0,
		'blogname' => 'Websoftrix',
		'blogdescription' => isset( $data['settings']['hero_description'] ) ? $data['settings']['hero_description'] : '',
		// Keep an existing permalink configuration. A fresh WordPress install uses
		// plain permalinks, which cannot serve the source's path-based URLs.
		'permalink_structure' => get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : '/%postname%/',
	);
	foreach ( $options as $key => $value ) {
		update_option( $key, $value, false );
		$snapshot['imported_options'][ $key ] = $value;
	}
	update_option( 'websoftrix_demo_import_snapshot', $snapshot, false );
	flush_rewrite_rules();
}

function websoftrix_demo_build_menu( $page_ids ) {
	$menu_name = 'Websoftrix Primary';
	$menu = wp_get_nav_menu_object( $menu_name );
	$created = false;
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( $menu_name );
		if ( is_wp_error( $menu_id ) ) {
			return $menu_id;
		}
		$menu = wp_get_nav_menu_object( $menu_id );
		$created = true;
	}
	$menu_id = (int) $menu->term_id;
	if ( $created ) {
		update_term_meta( $menu_id, '_websoftrix_demo_key', 'menu:primary' );
		websoftrix_demo_stamp_term( $menu_id, 'nav_menu' );
	}
	$items = array(
		array( 'Home', home_url( '/' ), 'home' ),
		array( 'Services', home_url( '/services/' ), 'services' ),
		array( 'Work', home_url( '/work/' ), 'work' ),
		array( 'Insights', home_url( '/insights/' ), 'insights' ),
		array( 'About', home_url( '/about/' ), 'about' ),
		array( 'Diagnostic Lab', home_url( '/lab/' ), 'lab' ),
		array( 'Solution Architect', home_url( '/architect/' ), 'architect' ),
		array( 'Contact', home_url( '/contact/' ), 'contact' ),
	);
	$position = 1;
	foreach ( $items as $item ) {
		$key = 'menu-item:' . $item[2];
		if ( websoftrix_find_demo_post( $key, 'nav_menu_item' ) ) {
			continue;
		}
		$item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title' => $item[0],
				'menu-item-url' => $item[1],
				'menu-item-type' => 'custom',
				'menu-item-status' => 'publish',
				'menu-item-position' => $position,
			)
		);
		if ( is_wp_error( $item_id ) ) {
			return $item_id;
		}
		update_post_meta( $item_id, '_websoftrix_demo_key', $key );
		websoftrix_demo_stamp_post( $item_id );
		$position++;
	}
	return array( 'id' => $menu_id, 'action' => $created ? 'created' : 'skipped' );
}

function websoftrix_demo_import_run() {
	$data = websoftrix_demo_import_load_data();
	$result = array( 'action' => 'import', 'created' => 0, 'skipped' => 0, 'errors' => array() );
	if ( empty( $data['counts'] ) ) {
		$result['errors'][] = __( 'demo-content.json is missing or invalid.', 'websoftrix-demo-import' );
		return $result;
	}
	websoftrix_demo_snapshot();
	$media = array();
	foreach ( $data['categories'] as $category ) {
		$item = websoftrix_demo_import_media( $category['image'], 'media:category:' . $category['slug'] );
		websoftrix_demo_track( $result, $item );
		if ( ! is_wp_error( $item ) ) {
			$media[ $category['slug'] ] = $item['id'];
		}
	}
	foreach ( $data['projects'] as $project ) {
		$item = websoftrix_demo_import_media( $project['image'], 'media:project:' . $project['id'] );
		websoftrix_demo_track( $result, $item );
		if ( ! is_wp_error( $item ) ) {
			$media[ 'project:' . $project['id'] ] = $item['id'];
		}
	}
	$hero = websoftrix_demo_import_media( 'assets/images/hero-team.jpg', 'media:hero' );
	websoftrix_demo_track( $result, $hero );
	$hero_id = is_wp_error( $hero ) ? 0 : $hero['id'];

	$category_ids = array();
	foreach ( $data['categories'] as $category ) {
		$item = websoftrix_demo_category( $category, $media );
		websoftrix_demo_track( $result, $item );
		if ( ! is_wp_error( $item ) ) {
			$category_ids[ $category['slug'] ] = $item['id'];
		}
	}

	$page_ids = array();
	foreach ( $data['pages'] as $page ) {
		$template = in_array( $page['slug'], array( 'home', 'insights' ), true ) ? '' : $page['template'];
		$item = websoftrix_demo_insert_post( 'page:' . $page['slug'], 'page', $page['slug'], $page['title'], $page['content'], array(), array(), 0, array( 'template' => $template ) );
		websoftrix_demo_track( $result, $item );
		if ( ! is_wp_error( $item ) ) {
			$page_ids[ $page['slug'] ] = $item['id'];
		}
	}

	foreach ( $data['services'] as $service ) {
		$category_id = isset( $category_ids[ $service['category'] ] ) ? array( $category_ids[ $service['category'] ] ) : array();
		$item = websoftrix_demo_insert_post(
			$service['demo_key'],
			'websoftrix_service',
			$service['slug'],
			$service['title'],
			$service['heroDescription'],
			array(
				'_websoftrix_service_data' => wp_json_encode( $service ),
				'_websoftrix_category_slug' => $service['category'],
				'_websoftrix_custom_service' => '0',
				'_websoftrix_custom_status' => 'confirmed',
				'_websoftrix_verification' => $service['verification'],
			),
			$category_id,
			isset( $media[ $service['category'] ] ) ? $media[ $service['category'] ] : 0,
			array( 'taxonomy' => 'service_category', 'excerpt' => $service['tagline'] )
		);
		websoftrix_demo_track( $result, $item );
	}

	foreach ( $data['projects'] as $project ) {
		$category_slug = sanitize_title( $project['categoryLabel'] );
		$project_term = get_term_by( 'slug', $category_slug, 'project_category' );
		$project_terms = array();
		if ( ! $project_term ) {
			$inserted = wp_insert_term( $project['categoryLabel'], 'project_category', array( 'slug' => $category_slug ) );
			if ( ! is_wp_error( $inserted ) ) {
				$project_terms[] = (int) $inserted['term_id'];
				update_term_meta( (int) $inserted['term_id'], '_websoftrix_demo_key', 'project-category:' . $category_slug );
				websoftrix_demo_stamp_term( (int) $inserted['term_id'], 'project_category' );
				websoftrix_demo_track( $result, array( 'action' => 'created' ) );
			}
		} else {
			$project_terms[] = (int) $project_term->term_id;
		}
		$content = $project['tagline'] . "\n\nSource demo case study — unverified. Replace claims and imagery after verification.";
		$item = websoftrix_demo_insert_post(
			$project['demo_key'],
			'websoftrix_project',
			$project['id'],
			$project['title'],
			$content,
			array( '_websoftrix_project_data' => wp_json_encode( $project ), '_websoftrix_verification' => $project['verification'] ),
			$project_terms,
			isset( $media[ 'project:' . $project['id'] ] ) ? $media[ 'project:' . $project['id'] ] : 0,
			array( 'taxonomy' => 'project_category', 'excerpt' => $project['tagline'] )
		);
		websoftrix_demo_track( $result, $item );
	}

	foreach ( $data['posts'] as $post ) {
		$category = get_term_by( 'name', $post['category'], 'category' );
		$category_id = $category ? (int) $category->term_id : 0;
		if ( ! $category_id ) {
			$inserted = wp_insert_term( $post['category'], 'category' );
			if ( ! is_wp_error( $inserted ) ) {
				$category_id = (int) $inserted['term_id'];
			}
		}
		$item = websoftrix_demo_insert_post(
			$post['demo_key'],
			'post',
			$post['slug'],
			$post['title'],
			websoftrix_demo_markdown( $post['body'] ),
			array(
				'_websoftrix_read_minutes' => (string) $post['readMinutes'],
				'_websoftrix_meta_title' => $post['metaTitle'],
				'_websoftrix_meta_description' => $post['metaDescription'],
				'_websoftrix_author' => $post['author'],
				'_websoftrix_verification' => $post['verification'],
			),
			$category_id ? array( $category_id ) : array(),
			0,
			array( 'taxonomy' => 'category', 'excerpt' => $post['excerpt'], 'date' => $post['publishedAt'] . ' 12:00:00' )
		);
		websoftrix_demo_track( $result, $item );
	}

	foreach ( $data['testimonials'] as $testimonial ) {
		$item = websoftrix_demo_insert_post(
			$testimonial['demo_key'],
			'ws_testimonial',
			sanitize_title( $testimonial['name'] ),
			$testimonial['name'],
			$testimonial['quote'],
			array( '_websoftrix_testimonial_data' => wp_json_encode( $testimonial ), '_websoftrix_verification' => $testimonial['verification'], '_websoftrix_featured' => ! empty( $testimonial['featured'] ) ? '1' : '0' ),
			array(),
			0,
			array()
		);
		websoftrix_demo_track( $result, $item );
	}

	$menu = websoftrix_demo_build_menu( $page_ids );
	websoftrix_demo_track( $result, $menu );
	$menu_id = is_wp_error( $menu ) ? 0 : $menu['id'];
	websoftrix_demo_apply_settings( $data, $page_ids, $menu_id, $hero_id );
	if ( empty( $result['errors'] ) ) {
		update_option( 'websoftrix_demo_import_completed', '1', false );
	}
	$result['completed'] = empty( $result['errors'] );
	return $result;
}

function websoftrix_demo_restore_settings() {
	$snapshot = get_option( 'websoftrix_demo_import_snapshot', array() );
	if ( ! is_array( $snapshot ) || empty( $snapshot ) ) {
		return;
	}
	$missing = '__websoftrix_missing__';
	if ( ! empty( $snapshot['imported_theme_mods'] ) ) {
		foreach ( $snapshot['imported_theme_mods'] as $key => $imported ) {
			if ( get_theme_mod( $key, $missing ) !== $imported ) {
				continue; // The administrator changed this setting after import; leave it alone.
			}
			$original = isset( $snapshot['theme_mods'][ $key ] ) ? $snapshot['theme_mods'][ $key ] : $missing;
			if ( $missing === $original ) {
				remove_theme_mod( $key );
			} else {
				set_theme_mod( $key, $original );
			}
		}
	}
	if ( ! empty( $snapshot['imported_options'] ) ) {
		foreach ( $snapshot['imported_options'] as $key => $imported ) {
			if ( get_option( $key, $missing ) !== $imported ) {
				continue;
			}
			$original = isset( $snapshot['options'][ $key ] ) ? $snapshot['options'][ $key ] : $missing;
			if ( $missing === $original ) {
				delete_option( $key );
			} else {
				update_option( $key, $original, false );
			}
		}
	}
}

function websoftrix_demo_import_remove() {
	websoftrix_demo_restore_settings();
	$result = array( 'action' => 'remove', 'created' => 0, 'skipped' => 0, 'deleted' => 0, 'retained' => 0, 'errors' => array() );
	$types = array( 'post', 'page', 'websoftrix_service', 'websoftrix_project', 'ws_testimonial', 'nav_menu_item' );
	$statuses = array( 'publish', 'draft', 'private', 'pending', 'future', 'trash', 'inherit' );
	foreach ( $types as $type ) {
		$items = get_posts(
			array(
				'post_type' => $type,
				'post_status' => $statuses,
				'posts_per_page' => -1,
				'meta_key' => '_websoftrix_demo_key',
				'fields' => 'ids',
			)
		);
		foreach ( $items as $post_id ) {
			if ( ! websoftrix_demo_post_is_unmodified( $post_id ) ) {
				$result['retained']++;
				continue;
			}
			$deleted = wp_delete_post( $post_id, true );
			if ( $deleted ) {
				$result['deleted']++;
			} else {
				$result['retained']++;
			}
		}
	}
	foreach ( array( 'service_category', 'project_category', 'nav_menu' ) as $taxonomy ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'meta_key' => '_websoftrix_demo_key' ) );
		if ( is_wp_error( $terms ) ) {
			$result['errors'][] = $terms->get_error_message();
			continue;
		}
		foreach ( $terms as $term ) {
			if ( ! websoftrix_demo_term_is_unmodified( $term->term_id, $taxonomy ) ) {
				$result['retained']++;
				continue;
			}
			$objects = get_objects_in_term( $term->term_id, $taxonomy );
			if ( is_wp_error( $objects ) || ! empty( $objects ) ) {
				$result['retained']++;
				continue;
			}
			$deleted = wp_delete_term( $term->term_id, $taxonomy );
			if ( is_wp_error( $deleted ) ) {
				$result['errors'][] = $deleted->get_error_message();
			} elseif ( $deleted ) {
				$result['deleted']++;
			} else {
				$result['retained']++;
			}
		}
	}
	// Remove media after terms so retained term references are known.
	$attachments = get_posts(
		array(
			'post_type' => 'attachment',
			'post_status' => $statuses,
			'posts_per_page' => -1,
			'meta_key' => '_websoftrix_demo_key',
			'fields' => 'ids',
		)
	);
	foreach ( $attachments as $post_id ) {
		$used = get_posts( array( 'post_type' => 'any', 'post_status' => $statuses, 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_thumbnail_id', 'meta_value' => $post_id ) );
		if ( empty( $used ) ) {
			$references = get_terms(
				array(
					'taxonomy' => array( 'service_category', 'project_category', 'nav_menu' ),
					'hide_empty' => false,
					'meta_key' => '_websoftrix_category_image',
					'meta_value' => $post_id,
					'fields' => 'ids',
					'number' => 1,
				)
			);
			if ( ! is_wp_error( $references ) && ! empty( $references ) ) {
				$used = $references;
			}
		}
		if ( empty( $used ) ) {
			$url = wp_get_attachment_url( $post_id );
			if ( $url ) {
				foreach ( (array) get_theme_mods() as $value ) {
					if ( is_string( $value ) && false !== strpos( $value, $url ) ) {
						$used = array( $url );
						break;
					}
				}
			}
		}
		if ( ! empty( $used ) ) {
			$result['retained']++;
			continue;
		}
		$deleted = wp_delete_post( $post_id, true );
		if ( $deleted ) {
			$result['deleted']++;
		} else {
			$result['retained']++;
		}
	}
	delete_option( 'websoftrix_demo_import_completed' );
	delete_option( 'websoftrix_demo_import_snapshot' );
	flush_rewrite_rules();
	$result['completed'] = empty( $result['errors'] );
	return $result;
}
