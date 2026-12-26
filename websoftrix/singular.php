<?php
get_header();
while ( have_posts() ) : the_post();
?>
<section class="ws-section"><div class="ws-container ws-narrow"><article class="ws-entry-content"><p class="ws-eyebrow"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></p><h1><?php the_title(); ?></h1><div><?php the_content(); ?></div></article></div></section>
<?php endwhile; get_footer(); ?>
