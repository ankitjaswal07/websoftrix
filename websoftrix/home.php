<?php
get_header();
?>
<section class="ws-page-hero"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Insights / Engineering-led guides', 'websoftrix' ); ?></p><h1><?php esc_html_e( 'Practical notes for better digital systems.', 'websoftrix' ); ?></h1><p class="ws-page-lead"><?php echo esc_html( get_the_excerpt() ); ?></p></div></section>
<section class="ws-section"><div class="ws-container"><div class="ws-post-list"><?php if ( have_posts() ) : while ( have_posts() ) : the_post(); get_template_part( 'template-parts/post-row', null, array( 'post' => get_post() ) ); endwhile; else : ?><p><?php esc_html_e( 'No insights have been published yet.', 'websoftrix' ); ?></p><?php endif; ?></div><?php the_posts_pagination(); ?></div></section><?php get_footer(); ?>
