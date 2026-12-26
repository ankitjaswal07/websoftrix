<?php
/* Template Name: Solution Architect */
get_header();
while ( have_posts() ) : the_post();
get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'description' => get_the_excerpt(), 'eyebrow' => 'Tools / Solution Architect' ) );
?>
<section class="ws-section"><div class="ws-container ws-architect-page"><div class="ws-architect-intro"><p class="ws-eyebrow"><?php esc_html_e( 'Interactive configuration', 'websoftrix' ); ?></p><h2><?php esc_html_e( 'Build a connected digital roadmap.', 'websoftrix' ); ?></h2><p><?php esc_html_e( 'Select modules and a goal to generate an editable blueprint. The plan is a scoping aid, not a quote or a guarantee of delivery.', 'websoftrix' ); ?></p></div><?php get_template_part( 'template-parts/architect-form' ); ?></div></section>
<?php endwhile; get_footer(); ?>
