<?php
get_header();
?>
<section class="ws-section"><div class="ws-container ws-narrow"><p class="ws-eyebrow"><?php esc_html_e( 'Search', 'websoftrix' ); ?></p><h1><?php echo esc_html( sprintf( __( 'Results for “%s”', 'websoftrix' ), get_search_query() ) ); ?></h1><?php get_search_form(); ?><div class="ws-post-list"><?php if ( have_posts() ) : while ( have_posts() ) : the_post(); get_template_part( 'template-parts/post-row', null, array( 'post' => get_post() ) ); endwhile; else : ?><p><?php esc_html_e( 'No results found. Try the quick search or browse the service portfolio.', 'websoftrix' ); ?></p><?php endif; ?></div></div></section>
<?php get_footer(); ?>
