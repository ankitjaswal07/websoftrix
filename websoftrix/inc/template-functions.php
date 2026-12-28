<?php
/**
 * Shared presentation helpers and centralized Customizer defaults.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_mod_defaults() {
	return array(
		'primary_color' => '#4338ca',
		'secondary_color' => '#0066d6',
		'canvas_color' => '#f7f9fd',
		'surface_color' => '#ffffff',
		'ink_color' => '#0f172a',
		'heading_font' => 'jakarta',
		'body_font' => 'inter',
		'alternate_logo' => '',
		'header_layout' => 'standard',
		'header_sticky' => true,
		'header_transparent' => false,
		'header_cta_text' => 'Start a project',
		'header_cta_url' => '/contact/',
		'hero_heading' => 'Custom websites, commerce and search — engineered as one system.',
		'hero_description' => 'From bespoke WordPress and headless platforms to Shopify, WooCommerce, technical SEO and AEO/GEO — one accountable team for your entire digital footprint.',
		'hero_image' => '',
		'hero_video' => '',
		'hero_overlay' => 'dark',
		'hero_alignment' => 'left',
		'hero_primary_text' => 'Start your project',
		'hero_primary_url' => '/contact/',
		'hero_secondary_text' => 'Explore services',
		'hero_secondary_url' => '/services/',
		'show_projects' => true,
		'project_count' => 4,
		'show_services' => true,
		'show_diagnostic' => true,
		'show_standards' => true,
		'show_architect' => true,
		'show_process' => true,
		'show_testimonials' => true,
		'show_insights' => true,
		'show_final_cta' => true,
		'latest_count' => 3,
		'content_width' => 1280,
		'section_spacing' => 96,
		'sidebar' => 'right',
		'footer_columns' => 4,
		'footer_copyright' => '© Websoftrix. All rights reserved.',
		'button_style' => 'solid',
		'border_radius' => 8,
		'shadow' => '0 18px 45px -24px rgba(15,23,42,.22)',
		'breakpoint' => 'default',
		'animations' => true,
		'contact_email' => 'hello@websoftrix.com',
		'contact_phone' => '',
		'contact_address' => 'Remote-first · Global Delivery',
		'social_linkedin' => '',
		'social_twitter' => '',
		'social_instagram' => '',
		'social_facebook' => '',
		'form_recipient' => '',
		'chat_enabled' => true,
		'diagnostic_enabled' => true,
		'analytics_code' => '',
		'verification_code' => '',
		'show_unverified_demo' => true,
		'final_cta_heading' => 'Ready to build a faster, higher-converting digital presence?',
		'final_cta_description' => 'Tell us about your objectives and we will scope the exact solution with transparent milestones and a fixed quote.',
	);
}

function websoftrix_mod( $key ) {
	$defaults = websoftrix_mod_defaults();
	$default = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : '';
	return get_theme_mod( $key, $default );
}

function websoftrix_asset_url( $path ) {
	return get_template_directory_uri() . '/' . ltrim( $path, '/' );
}

function websoftrix_primary_menu_fallback() {
	$items = array(
		array( 'Services', home_url( '/services/' ) ),
		array( 'Work', home_url( '/work/' ) ),
		array( 'Insights', home_url( '/insights/' ) ),
		array( 'About', home_url( '/about/' ) ),
		array( 'Diagnostic Lab', home_url( '/lab/' ) ),
		array( 'Solution Architect', home_url( '/architect/' ) ),
		array( 'Contact', home_url( '/contact/' ) ),
	);
	echo '<ul class="ws-menu">';
	foreach ( $items as $item ) {
		echo '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
	}
	echo '</ul>';
}

function websoftrix_local_image_url( $path, $fallback = 'assets/images/hero-team.jpg' ) {
	$path = ltrim( $path, '/' );
	if ( $path && file_exists( get_template_directory() . '/' . $path ) ) {
		return websoftrix_asset_url( $path );
	}
	return websoftrix_asset_url( $fallback );
}

function websoftrix_is_core_active() {
	return defined( 'WEBSOFTTRIX_CORE_VERSION' );
}

function websoftrix_theme_is_unverified( $post_id ) {
	return in_array( get_post_meta( $post_id, '_websoftrix_verification', true ), array( 'source_demo_unverified', 'source_demo_unverified_case_study' ), true );
}

function websoftrix_get_categories() {
	$terms = get_terms( array( 'taxonomy' => 'service_category', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	return $terms;
}

function websoftrix_category_image_url( $term ) {
	$attachment = (int) get_term_meta( $term->term_id, '_websoftrix_category_image', true );
	if ( $attachment ) {
		$url = wp_get_attachment_image_url( $attachment, 'websoftrix-wide' );
		if ( $url ) {
			return $url;
		}
	}
	return websoftrix_local_image_url( 'assets/images/categories/' . $term->slug . '.svg' );
}

function websoftrix_project_image_url( $post_id ) {
	if ( has_post_thumbnail( $post_id ) ) {
		$url = get_the_post_thumbnail_url( $post_id, 'websoftrix-wide' );
		if ( $url ) {
			return $url;
		}
	}
	$post = get_post( $post_id );
	return websoftrix_local_image_url( 'assets/images/projects/' . $post->post_name . '.svg' );
}

function websoftrix_get_services( $args = array() ) {
	$query = array(
		'post_type' => 'websoftrix_service',
		'post_status' => 'publish',
		'posts_per_page' => isset( $args['limit'] ) ? absint( $args['limit'] ) : -1,
		'orderby' => 'menu_order title',
		'order' => 'ASC',
	);
	if ( ! empty( $args['category'] ) ) {
		$query['tax_query'] = array(
			array(
				'taxonomy' => 'service_category',
				'field' => 'slug',
				'terms' => sanitize_title( $args['category'] ),
			),
		);
	}
	return get_posts( $query );
}

function websoftrix_get_projects( $limit = 6 ) {
	$items = get_posts( array( 'post_type' => 'websoftrix_project', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( ! websoftrix_mod( 'show_unverified_demo' ) ) {
		$items = array_values( array_filter( $items, function ( $item ) { return ! websoftrix_theme_is_unverified( $item->ID ); } ) );
	}
	return array_slice( $items, 0, max( 1, absint( $limit ) ) );
}

function websoftrix_get_testimonials( $limit = 8 ) {
	$items = get_posts( array( 'post_type' => 'ws_testimonial', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( ! websoftrix_mod( 'show_unverified_demo' ) ) {
		$items = array_values( array_filter( $items, function ( $item ) { return ! websoftrix_theme_is_unverified( $item->ID ); } ) );
	}
	return array_slice( $items, 0, max( 1, absint( $limit ) ) );
}

function websoftrix_get_latest_posts( $limit = 3, $category = '' ) {
	$query = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => max( 1, absint( $limit ) ), 'orderby' => 'date', 'order' => 'DESC' );
	if ( $category ) {
		$query['cat'] = get_cat_ID( $category );
	}
	return get_posts( $query );
}

function websoftrix_reading_time( $post_id ) {
	$minutes = (int) get_post_meta( $post_id, '_websoftrix_read_minutes', true );
	if ( $minutes ) {
		return $minutes;
	}
	return max( 1, (int) round( str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) ) / 220 ) );
}

function websoftrix_post_category_name( $post_id ) {
	$categories = get_the_category( $post_id );
	return ! empty( $categories ) ? $categories[0]->name : __( 'Insights', 'websoftrix' );
}

function websoftrix_contact_url( $service = '', $blueprint = '', $project = '' ) {
	$args = array();
	if ( $service ) {
		$args['service'] = $service;
	}
	if ( $blueprint ) {
		$args['blueprint'] = $blueprint;
	}
	if ( $project ) {
		$args['project'] = $project;
	}
	return add_query_arg( $args, home_url( '/contact/' ) );
}

function websoftrix_breadcrumbs( $trail ) {
	if ( empty( $trail ) ) {
		return;
	}
	?>
	<nav class="ws-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'websoftrix' ); ?>">
		<ol>
			<?php foreach ( $trail as $index => $item ) : ?>
				<li>
					<?php if ( $index > 0 ) : ?><span aria-hidden="true">/</span><?php endif; ?>
					<?php if ( ! empty( $item['url'] ) ) : ?><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html( $item['label'] ); ?></span><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

function websoftrix_schema_script( $data ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
}

function websoftrix_inquiry_form( $default_service = '', $default_blueprint = '', $context = 'contact' ) {
	get_template_part(
		'template-parts/enquiry-form',
		null,
		array( 'default_service' => $default_service, 'default_blueprint' => $default_blueprint, 'context' => $context )
	);
}

function websoftrix_theme_service_data( $post_id ) {
	if ( function_exists( 'websoftrix_get_service_data' ) ) {
		return websoftrix_get_service_data( $post_id );
	}
	return websoftrix_decode_theme_meta( get_post_meta( $post_id, '_websoftrix_service_data', true ) );
}

function websoftrix_theme_category_data( $term_id ) {
	if ( function_exists( 'websoftrix_get_category_data' ) ) {
		return websoftrix_get_category_data( $term_id );
	}
	return websoftrix_decode_theme_meta( get_term_meta( $term_id, '_websoftrix_category_data', true ) );
}

function websoftrix_theme_project_data( $post_id ) {
	if ( function_exists( 'websoftrix_get_project_data' ) ) {
		return websoftrix_get_project_data( $post_id );
	}
	return websoftrix_decode_theme_meta( get_post_meta( $post_id, '_websoftrix_project_data', true ) );
}

function websoftrix_theme_testimonial_data( $post_id ) {
	if ( function_exists( 'websoftrix_get_testimonial_data' ) ) {
		return websoftrix_get_testimonial_data( $post_id );
	}
	return websoftrix_decode_theme_meta( get_post_meta( $post_id, '_websoftrix_testimonial_data', true ) );
}

function websoftrix_decode_theme_meta( $value ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	$decoded = json_decode( (string) $value, true );
	return is_array( $decoded ) ? $decoded : array();
}

function websoftrix_theme_service_url( $post_id ) {
	if ( function_exists( 'websoftrix_service_url' ) ) {
		return websoftrix_service_url( $post_id );
	}
	$terms = get_the_terms( $post_id, 'service_category' );
	$category = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->slug : get_post_meta( $post_id, '_websoftrix_category_slug', true );
	return home_url( '/services/' . $category . '/' . get_post_field( 'post_name', $post_id ) );
}

function websoftrix_theme_project_url( $post_id ) {
	if ( function_exists( 'websoftrix_project_url' ) ) {
		return websoftrix_project_url( $post_id );
	}
	return home_url( '/work/' . get_post_field( 'post_name', $post_id ) );
}

function websoftrix_theme_post_url( $post_id ) {
	if ( function_exists( 'websoftrix_post_url' ) ) {
		return websoftrix_post_url( $post_id );
	}
	return home_url( '/insights/' . get_post_field( 'post_name', $post_id ) );
}

function websoftrix_theme_unverified( $post_id ) {
	return in_array( get_post_meta( $post_id, '_websoftrix_verification', true ), array( 'source_demo_unverified', 'source_demo_unverified_case_study' ), true );
}

function websoftrix_unverified_notice() {
	get_template_part( 'template-parts/unverified-notice' );
}

function websoftrix_search_index() {
	$entries = array(
		array( 'id' => 'lab', 'label' => 'Live Diagnostic Lab', 'sublabel' => 'Inspect a public website', 'group' => 'Tools & Labs', 'href' => home_url( '/lab/' ) ),
		array( 'id' => 'architect', 'label' => 'Solution Architect', 'sublabel' => 'Configure your digital stack', 'group' => 'Tools & Labs', 'href' => home_url( '/architect/' ) ),
		array( 'id' => 'work', 'label' => 'Work & Case Studies', 'sublabel' => 'Project archive', 'group' => 'Tools & Labs', 'href' => home_url( '/work/' ) ),
		array( 'id' => 'contact', 'label' => 'Start a Project', 'sublabel' => 'Project enquiry', 'group' => 'Tools & Labs', 'href' => home_url( '/contact/' ) ),
	);
	foreach ( websoftrix_get_categories() as $term ) {
		$data = function_exists( 'websoftrix_get_category_data' ) ? websoftrix_get_category_data( $term->term_id ) : array();
		$entries[] = array( 'id' => 'cat-' . $term->slug, 'label' => $term->name, 'sublabel' => isset( $data['tagline'] ) ? $data['tagline'] : '', 'group' => 'Categories', 'href' => home_url( '/services/' . $term->slug ) );
		foreach ( isset( $data['capabilities'] ) && is_array( $data['capabilities'] ) ? $data['capabilities'] : array() as $index => $capability ) {
			$entries[] = array( 'id' => 'cap-' . $term->slug . '-' . $index, 'label' => $capability, 'sublabel' => 'Capability under ' . $term->name, 'group' => 'Capabilities', 'href' => home_url( '/services/' . $term->slug ) );
		}
	}
	foreach ( websoftrix_get_services() as $service ) {
		$data = function_exists( 'websoftrix_get_service_data' ) ? websoftrix_get_service_data( $service->ID ) : array();
		$entries[] = array( 'id' => 'service-' . $service->ID, 'label' => $service->post_title, 'sublabel' => isset( $data['tagline'] ) ? $data['tagline'] : $service->post_excerpt, 'group' => 'Flagship Services', 'href' => function_exists( 'websoftrix_service_url' ) ? websoftrix_service_url( $service->ID ) : get_permalink( $service ) );
	}
	foreach ( websoftrix_get_projects( 100 ) as $project ) {
		$entries[] = array( 'id' => 'project-' . $project->ID, 'label' => $project->post_title, 'sublabel' => $project->post_excerpt, 'group' => 'Projects', 'href' => function_exists( 'websoftrix_project_url' ) ? websoftrix_project_url( $project->ID ) : get_permalink( $project ) );
	}
	return array_slice( $entries, 0, 300 );
}

function websoftrix_fallback_architect_modules() {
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

function websoftrix_theme_architect_modules() {
	if ( function_exists( 'websoftrix_architect_modules' ) ) {
		return websoftrix_architect_modules();
	}
	return websoftrix_fallback_architect_modules();
}

function websoftrix_theme_architect_goals() {
	if ( function_exists( 'websoftrix_architect_goals' ) ) {
		return websoftrix_architect_goals();
	}
	return array(
		array( 'id' => 'launch', 'label' => 'Launch Flagship Website', 'preset' => array( 'nextjs', 'seo', 'aeo', 'security' ) ),
		array( 'id' => 'commerce', 'label' => 'Scale E-commerce Revenue', 'preset' => array( 'shopify', 'seo', 'ppc', 'crm' ) ),
		array( 'id' => 'ai-growth', 'label' => 'Grow Search & AI Answers', 'preset' => array( 'wordpress', 'seo', 'aeo', 'security' ) ),
		array( 'id' => 'automate', 'label' => 'Automate Leads & Ops', 'preset' => array( 'nextjs', 'ppc', 'crm', 'security' ) ),
	);
}
