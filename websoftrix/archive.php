<?php
get_header();
?>
<section class="ws-page-hero"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Archive', 'websoftrix' ); ?></p><h1><?php the_archive_title(); ?></h1><p class="ws-page-lead"><?php the_archive_description(); ?></p></div></section><section class="ws-section"><div class="ws-container"><div class="ws-post-list"><?php if ( have_posts() ) : while ( have_posts() ) : the_post(); get_template_part( 'template-parts/post-row', null, array( 'post' => get_post() ) ); endwhile; endif; ?></div><?php the_posts_pagination(); ?></div></section><?php get_footer(); ?>
