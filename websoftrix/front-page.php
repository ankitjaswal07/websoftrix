<?php
get_header();
$ws_hero_image = websoftrix_mod( 'hero_image' ) ? websoftrix_mod( 'hero_image' ) : websoftrix_asset_url( 'assets/images/hero-team.jpg' );
$ws_categories = websoftrix_get_categories();
$ws_projects = websoftrix_mod( 'show_projects' ) ? websoftrix_get_projects( websoftrix_mod( 'project_count' ) ) : array();
$ws_testimonials = websoftrix_mod( 'show_testimonials' ) ? websoftrix_get_testimonials( 3 ) : array();
$ws_posts = websoftrix_mod( 'show_insights' ) ? websoftrix_get_latest_posts( websoftrix_mod( 'latest_count' ) ) : array();
?>
<section class="ws-hero ws-hero-overlay-<?php echo esc_attr( websoftrix_mod( 'hero_overlay' ) ); ?> ws-hero-align-<?php echo esc_attr( websoftrix_mod( 'hero_alignment' ) ); ?>">
	<div class="ws-hero-media">
		<?php if ( websoftrix_mod( 'hero_video' ) ) : ?><video src="<?php echo esc_url( websoftrix_mod( 'hero_video' ) ); ?>" poster="<?php echo esc_url( $ws_hero_image ); ?>" muted playsinline preload="metadata" aria-label="<?php esc_attr_e( 'Websoftrix studio film', 'websoftrix' ); ?>"></video><?php else : ?><img src="<?php echo esc_url( $ws_hero_image ); ?>" alt="<?php esc_attr_e( 'Websoftrix digital team collaborating on a custom platform', 'websoftrix' ); ?>" fetchpriority="high" /><?php endif; ?>
	</div>
	<div class="ws-container ws-hero-inner">
		<div class="ws-hero-copy">
			<p class="ws-eyebrow"><?php esc_html_e( 'Independent digital agency · Strategy / Design / Engineering', 'websoftrix' ); ?></p>
			<h1><?php echo esc_html( websoftrix_mod( 'hero_heading' ) ); ?></h1>
			<p class="ws-hero-lead"><?php echo esc_html( websoftrix_mod( 'hero_description' ) ); ?></p>
			<div class="ws-hero-actions"><a class="ws-button" href="<?php echo esc_url( websoftrix_mod( 'hero_primary_url' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'hero_primary_text' ) ); ?></a><a class="ws-button ws-button-ghost" href="<?php echo esc_url( websoftrix_mod( 'hero_secondary_url' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'hero_secondary_text' ) ); ?></a></div>
			<ul class="ws-hero-proof"><li><?php esc_html_e( 'Custom platforms', 'websoftrix' ); ?></li><li><?php esc_html_e( 'Technical SEO + AEO/GEO', 'websoftrix' ); ?></li><li><?php esc_html_e( 'Conversion engineering', 'websoftrix' ); ?></li></ul>
		</div>
		<div class="ws-hero-aside"><span class="ws-mono"><?php esc_html_e( 'ONE ACCOUNTABLE TEAM', 'websoftrix' ); ?></span><p><?php esc_html_e( 'From the first wireframe to the final integration, every layer is considered together.', 'websoftrix' ); ?></p><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'How we work', 'websoftrix' ); ?> →</a></div>
	</div>
</section>

<?php if ( websoftrix_mod( 'show_unverified_demo' ) && ( $ws_projects || $ws_testimonials ) ) : websoftrix_unverified_notice(); endif; ?>

<?php if ( websoftrix_mod( 'show_services' ) && $ws_categories ) : ?>
<section class="ws-section ws-services-overview" aria-labelledby="ws-services-heading">
	<div class="ws-container">
		<div class="ws-section-heading"><div><p class="ws-eyebrow"><?php esc_html_e( 'Capabilities / 10 connected pillars', 'websoftrix' ); ?></p><h2 id="ws-services-heading"><?php esc_html_e( 'One digital ecosystem, built around your next move.', 'websoftrix' ); ?></h2></div><a class="ws-text-link" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'Explore all services', 'websoftrix' ); ?> →</a></div>
		<div class="ws-category-index">
			<?php foreach ( array_slice( $ws_categories, 0, 6 ) as $ws_term ) : $ws_data = websoftrix_theme_category_data( $ws_term->term_id ); ?>
			<a class="ws-category-index-item" href="<?php echo esc_url( home_url( '/services/' . $ws_term->slug ) ); ?>"><span class="ws-category-number"><?php echo esc_html( isset( $ws_data['number'] ) ? $ws_data['number'] : '' ); ?></span><span><strong><?php echo esc_html( $ws_term->name ); ?></strong><small><?php echo esc_html( isset( $ws_data['tagline'] ) ? $ws_data['tagline'] : '' ); ?></small></span><span aria-hidden="true">↗</span></a>
			<?php endforeach; ?>
		</div>
		<div class="ws-service-list"><?php foreach ( array_slice( websoftrix_get_services(), 0, 8 ) as $ws_service ) : get_template_part( 'template-parts/service-row', null, array( 'service' => $ws_service ) ); endforeach; ?></div>
	</div>
</section>
<?php endif; ?>

<?php if ( $ws_projects ) : ?>
<section class="ws-section ws-work-overview" aria-labelledby="ws-work-heading">
	<div class="ws-container"><div class="ws-section-heading"><div><p class="ws-eyebrow"><?php esc_html_e( 'Selected source case studies', 'websoftrix' ); ?></p><h2 id="ws-work-heading"><?php esc_html_e( 'Work that connects design, technology and growth.', 'websoftrix' ); ?></h2></div><a class="ws-text-link" href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'View all work', 'websoftrix' ); ?> →</a></div>
		<div class="ws-project-list"><?php foreach ( $ws_projects as $ws_project ) : get_template_part( 'template-parts/project-feature', null, array( 'project' => $ws_project ) ); endforeach; ?></div>
	</div>
</section>
<?php endif; ?>

<?php if ( websoftrix_mod( 'show_diagnostic' ) ) : ?>
<section class="ws-section ws-tool-band" aria-labelledby="ws-lab-heading"><div class="ws-container ws-tool-band-grid"><div><p class="ws-eyebrow"><?php esc_html_e( 'Diagnostic Lab / Live HTTP inspection', 'websoftrix' ); ?></p><h2 id="ws-lab-heading"><?php esc_html_e( 'Start with evidence, not assumptions.', 'websoftrix' ); ?></h2><p><?php esc_html_e( 'Inspect a public website’s metadata, structured data and security headers. Results are limited to what the live response actually contains.', 'websoftrix' ); ?></p><a class="ws-text-link" href="<?php echo esc_url( home_url( '/lab/' ) ); ?>"><?php esc_html_e( 'Open Diagnostic Lab', 'websoftrix' ); ?> →</a></div><div><?php get_template_part( 'template-parts/diagnostic-form' ); ?></div></div></section>
<?php endif; ?>

<?php if ( websoftrix_mod( 'show_standards' ) ) : ?>
<section class="ws-section ws-standards" aria-labelledby="ws-standards-heading"><div class="ws-container"><div class="ws-section-heading"><div><p class="ws-eyebrow"><?php esc_html_e( 'Engineering standards', 'websoftrix' ); ?></p><h2 id="ws-standards-heading"><?php esc_html_e( 'Built to be inspected, maintained and improved.', 'websoftrix' ); ?></h2></div></div><div class="ws-standards-grid"><article><span>01</span><h3>Accessible by default</h3><p>Semantic structure, keyboard paths, visible focus and reduced-motion support are part of the build—not a final checklist.</p></article><article><span>02</span><h3>Search-ready architecture</h3><p>Canonical URLs, useful metadata, structured data and direct-answer content support both people and search systems.</p></article><article><span>03</span><h3>Observable performance</h3><p>We measure real response and browser data. A single HTTP request is never presented as a Core Web Vitals report.</p></article></div></div></section>
<?php endif; ?>

<?php if ( websoftrix_mod( 'show_architect' ) ) : ?>
<section class="ws-section ws-architect-teaser" aria-labelledby="ws-architect-heading"><div class="ws-container ws-architect-teaser-grid"><div><p class="ws-eyebrow"><?php esc_html_e( 'Solution Architect', 'websoftrix' ); ?></p><h2 id="ws-architect-heading"><?php esc_html_e( 'Configure the system before you scope the spend.', 'websoftrix' ); ?></h2><p><?php esc_html_e( 'Combine platform, commerce, search, paid media, CRM and security modules into a shareable project blueprint.', 'websoftrix' ); ?></p><a class="ws-button" href="<?php echo esc_url( home_url( '/architect/' ) ); ?>"><?php esc_html_e( 'Build a blueprint', 'websoftrix' ); ?></a></div><ul class="ws-module-list"><?php foreach ( array_slice( websoftrix_theme_architect_modules(), 0, 6 ) as $ws_module ) : ?><li><span><?php echo esc_html( $ws_module['layer'] ); ?></span><strong><?php echo esc_html( $ws_module['name'] ); ?></strong></li><?php endforeach; ?></ul></div></section>
<?php endif; ?>

<?php if ( websoftrix_mod( 'show_process' ) ) : ?>
<section class="ws-section ws-process" aria-labelledby="ws-process-heading"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'How we work', 'websoftrix' ); ?></p><h2 id="ws-process-heading"><?php esc_html_e( 'Clarity at every handoff.', 'websoftrix' ); ?></h2><ol class="ws-process-list"><li><span>01</span><div><h3>Discover</h3><p>Goals, audience, constraints and success measures are agreed before design begins.</p></div></li><li><span>02</span><div><h3>Design & engineer</h3><p>UX, visual system and technical architecture evolve together in reviewable increments.</p></div></li><li><span>03</span><div><h3>Validate & launch</h3><p>Accessibility, content, integrations and analytics are checked before release.</p></div></li><li><span>04</span><div><h3>Improve</h3><p>Real usage and field data guide the next iteration, not vanity scores.</p></div></li></ol></div></section>
<?php endif; ?>

<?php if ( $ws_testimonials ) : ?><section class="ws-section ws-testimonials" aria-labelledby="ws-testimonials-heading"><div class="ws-container"><div class="ws-section-heading"><div><p class="ws-eyebrow"><?php esc_html_e( 'Source-supplied voices', 'websoftrix' ); ?></p><h2 id="ws-testimonials-heading"><?php esc_html_e( 'Feedback requires verification.', 'websoftrix' ); ?></h2></div></div><div class="ws-testimonial-list"><?php foreach ( $ws_testimonials as $ws_testimonial ) : get_template_part( 'template-parts/testimonial', null, array( 'testimonial' => $ws_testimonial ) ); endforeach; ?></div></div></section><?php endif; ?>

<?php if ( $ws_posts ) : ?><section class="ws-section ws-insights-overview" aria-labelledby="ws-insights-heading"><div class="ws-container"><div class="ws-section-heading"><div><p class="ws-eyebrow"><?php esc_html_e( 'Insights / Practical guides', 'websoftrix' ); ?></p><h2 id="ws-insights-heading"><?php esc_html_e( 'Ideas for a stronger digital foundation.', 'websoftrix' ); ?></h2></div><a class="ws-text-link" href="<?php echo esc_url( home_url( '/insights/' ) ); ?>"><?php esc_html_e( 'All insights', 'websoftrix' ); ?> →</a></div><div class="ws-post-list"><?php foreach ( $ws_posts as $ws_post ) : get_template_part( 'template-parts/post-row', null, array( 'post' => $ws_post ) ); endforeach; ?></div></div></section><?php endif; ?>

<?php if ( websoftrix_mod( 'show_final_cta' ) ) : get_template_part( 'template-parts/cta' ); endif; ?>
<?php get_footer(); ?>
