<?php
/**
 * SEO output with opt-out when a dedicated SEO plugin is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function websoftrix_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'RankMath' );
}

function websoftrix_current_description() {
	if ( is_singular( 'websoftrix_service' ) && function_exists( 'websoftrix_get_service_data' ) ) {
		$data = websoftrix_get_service_data( get_queried_object_id() );
		if ( ! empty( $data['metaDescription'] ) ) {
			return $data['metaDescription'];
		}
		if ( ! empty( $data['heroDescription'] ) ) {
			return $data['heroDescription'];
		}
	}
	if ( is_singular( 'post' ) ) {
		$description = get_post_meta( get_queried_object_id(), '_websoftrix_meta_description', true );
		return $description ? $description : get_the_excerpt();
	}
	if ( is_category() || is_tax() ) {
		return get_the_archive_description();
	}
	if ( is_front_page() ) {
		return websoftrix_mod( 'hero_description' );
	}
	return get_bloginfo( 'description' );
}

function websoftrix_document_title( $title ) {
	if ( websoftrix_seo_plugin_active() ) {
		return $title;
	}
	if ( is_front_page() ) {
		return 'Websoftrix | Web Design, Development, SEO & AI Search Agency';
	}
	if ( is_singular( 'websoftrix_service' ) && function_exists( 'websoftrix_get_service_data' ) ) {
		$data = websoftrix_get_service_data( get_queried_object_id() );
		if ( ! empty( $data['metaTitle'] ) ) {
			return $data['metaTitle'];
		}
	}
	if ( is_singular( 'post' ) ) {
		$title_override = get_post_meta( get_queried_object_id(), '_websoftrix_meta_title', true );
		if ( $title_override ) {
			return $title_override;
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'websoftrix_document_title' );

function websoftrix_canonical_url( $url ) {
	if ( get_query_var( 'service_category' ) && ! is_singular( 'websoftrix_service' ) ) {
		return home_url( '/services/' . get_query_var( 'service_category' ) );
	}
	if ( is_singular( 'websoftrix_service' ) && function_exists( 'websoftrix_service_url' ) ) {
		return websoftrix_service_url( get_queried_object_id() );
	}
	if ( is_singular( 'websoftrix_project' ) && function_exists( 'websoftrix_project_url' ) ) {
		return websoftrix_project_url( get_queried_object_id() );
	}
	if ( is_singular( 'post' ) && function_exists( 'websoftrix_post_url' ) ) {
		return websoftrix_post_url( get_queried_object_id() );
	}
	return $url;
}
add_filter( 'wp_get_canonical_url', 'websoftrix_canonical_url' );

function websoftrix_seo_head() {
	if ( websoftrix_seo_plugin_active() ) {
		return;
	}
	$description = websoftrix_current_description();
	$title = wp_get_document_title();
	$url = function_exists( 'wp_get_canonical_url' ) ? wp_get_canonical_url() : get_permalink();
	$image = websoftrix_asset_url( 'assets/images/hero-team.jpg' );
	if ( is_singular() && has_post_thumbnail() ) {
		$image = get_the_post_thumbnail_url( get_queried_object_id(), 'websoftrix-wide' );
	}
	?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>" />
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>" />
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>" />
	<meta property="og:url" content="<?php echo esc_url( $url ); ?>" />
	<meta property="og:type" content="<?php echo is_singular( 'post' ) ? 'article' : 'website'; ?>" />
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>" />
	<meta name="twitter:card" content="summary_large_image" />
	<?php
}
add_action( 'wp_head', 'websoftrix_seo_head', 2 );

function websoftrix_schema_output() {
	if ( websoftrix_seo_plugin_active() ) {
		return;
	}
	$home = home_url( '/' );
	$graph = array(
		array( '@type' => 'Organization', '@id' => $home . '#organization', 'name' => 'Websoftrix', 'url' => $home, 'email' => websoftrix_mod( 'contact_email' ), 'description' => websoftrix_mod( 'hero_description' ) ),
		array( '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => 'Websoftrix', 'publisher' => array( '@id' => $home . '#organization' ) ),
	);
	if ( is_singular( 'websoftrix_service' ) && function_exists( 'websoftrix_get_service_data' ) ) {
		$post_id = get_queried_object_id();
		$data = websoftrix_get_service_data( $post_id );
		$url = websoftrix_service_url( $post_id );
		$graph[] = array( '@type' => 'Service', 'name' => get_the_title( $post_id ), 'description' => isset( $data['heroDescription'] ) ? $data['heroDescription'] : get_the_excerpt( $post_id ), 'url' => $url, 'provider' => array( '@id' => $home . '#organization' ), 'areaServed' => 'Worldwide' );
		if ( ! empty( $data['faqs'] ) && is_array( $data['faqs'] ) ) {
			$questions = array();
			foreach ( array_slice( $data['faqs'], 0, 10 ) as $faq ) {
				if ( ! empty( $faq['q'] ) && ! empty( $faq['a'] ) ) {
					$questions[] = array( '@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq['a'] ) );
				}
			}
			if ( $questions ) {
				$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $questions );
			}
		}
	}
	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$graph[] = array( '@type' => 'BlogPosting', 'headline' => get_the_title( $post_id ), 'description' => websoftrix_current_description(), 'datePublished' => get_post_time( 'c', true, $post_id ), 'dateModified' => get_post_modified_time( 'c', true, $post_id ), 'author' => array( '@type' => 'Organization', 'name' => get_post_meta( $post_id, '_websoftrix_author', true ) ?: 'Websoftrix' ), 'publisher' => array( '@id' => $home . '#organization' ), 'mainEntityOfPage' => websoftrix_post_url( $post_id ) );
	}
	if ( get_query_var( 'service_category' ) && ! is_singular( 'websoftrix_service' ) && function_exists( 'websoftrix_get_category_data' ) ) {
		$term = get_term_by( 'slug', get_query_var( 'service_category' ), 'service_category' );
		if ( $term && ! is_wp_error( $term ) ) {
			$data = websoftrix_get_category_data( $term->term_id );
			$graph[] = array( '@type' => 'Service', 'name' => $term->name, 'description' => isset( $data['description'] ) ? $data['description'] : '', 'url' => home_url( '/services/' . $term->slug ), 'provider' => array( '@id' => $home . '#organization' ) );
		}
	}
	websoftrix_schema_script( array( '@context' => 'https://schema.org', '@graph' => $graph ) );
}
add_action( 'wp_head', 'websoftrix_schema_output', 20 );
