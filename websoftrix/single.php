<?php
get_header();
while ( have_posts() ) : the_post();
?>
<section class="ws-page-hero ws-post-hero"><div class="ws-container ws-narrow"><?php websoftrix_breadcrumbs( array( array( 'label' => 'Insights', 'url' => home_url( '/insights/' ) ), array( 'label' => get_the_title() ) ) ); ?><p class="ws-eyebrow"><?php echo esc_html( websoftrix_post_category_name( get_the_ID() ) ); ?> · <?php echo esc_html( websoftrix_reading_time( get_the_ID() ) ); ?> min read</p><h1><?php the_title(); ?></h1><p class="ws-page-lead"><?php echo esc_html( get_the_excerpt() ); ?></p></div></section>
<section class="ws-section"><div class="ws-container ws-narrow"><article class="ws-entry-content"><?php the_content(); ?></article><footer class="ws-post-footer"><p><?php esc_html_e( 'Written by', 'websoftrix' ); ?> <?php echo esc_html( get_post_meta( get_the_ID(), '_websoftrix_author', true ) ? get_post_meta( get_the_ID(), '_websoftrix_author', true ) : 'Websoftrix Editorial Team' ); ?></p><a class="ws-text-link" href="<?php echo esc_url( home_url( '/insights/' ) ); ?>">← <?php esc_html_e( 'All insights', 'websoftrix' ); ?></a></footer></div></section>
<?php endwhile; get_footer(); ?>
