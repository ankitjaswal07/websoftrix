<?php
get_header();
?>
<section class="ws-section"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Websoftrix', 'websoftrix' ); ?></p><h1><?php echo esc_html( is_search() ? sprintf( __( 'Search results for “%s”', 'websoftrix' ), get_search_query() ) : __( 'Websoftrix insights', 'websoftrix' ) ); ?></h1><?php if ( is_search() ) : get_search_form(); endif; ?><div class="ws-post-list"><?php if ( have_posts() ) : while ( have_posts() ) : the_post(); get_template_part( 'template-parts/post-row', null, array( 'post' => get_post() ) ); endwhile; else : ?><p><?php esc_html_e( 'No content was found. Try a different search.', 'websoftrix' ); ?></p><?php endif; ?></div><?php the_posts_pagination(); ?></div></section>
<?php get_footer(); ?>
