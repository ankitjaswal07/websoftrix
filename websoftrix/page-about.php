<?php
/* Template Name: About Websoftrix */
get_header();
while ( have_posts() ) : the_post();
get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'description' => get_the_excerpt(), 'eyebrow' => 'About / Websoftrix' ) );
?>
<section class="ws-section"><div class="ws-container ws-editorial-layout"><article class="ws-entry-content"><?php the_content(); ?></article><aside class="ws-fact-panel"><p class="ws-eyebrow"><?php esc_html_e( 'Source-audited scope', 'websoftrix' ); ?></p><strong><?php echo esc_html( count( websoftrix_get_categories() ) ); ?></strong><span><?php esc_html_e( 'service pillars', 'websoftrix' ); ?></span><strong><?php echo esc_html( count( websoftrix_get_services() ) ); ?></strong><span><?php esc_html_e( 'dedicated service pages', 'websoftrix' ); ?></span><p><?php esc_html_e( 'The original ZIP was audited before migration. Routes, relationships and working interactions are mapped in the delivery documentation.', 'websoftrix' ); ?></p></aside></div></section>
<section class="ws-section ws-about-principles"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Our operating principles', 'websoftrix' ); ?></p><div class="ws-standards-grid"><article><h2>Clarity over theatre</h2><p>We explain scope, dependencies and trade-offs plainly. No invented outcomes or unsupported performance claims.</p></article><article><h2>Systems over pages</h2><p>Design, content, search and engineering are treated as one connected product.</p></article><article><h2>Evidence over promises</h2><p>Diagnostic results describe the response we actually received. Field performance needs real-user measurement.</p></article></div></div></section>
<?php get_template_part( 'template-parts/cta' ); endwhile; get_footer(); ?>
