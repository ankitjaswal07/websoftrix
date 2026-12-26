<?php
get_header();
while ( have_posts() ) : the_post();
get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'description' => get_the_excerpt() ) );
?>
<section class="ws-section"><div class="ws-container ws-narrow"><article class="ws-entry-content"><?php the_content(); ?></article></div></section>
<?php endwhile; get_footer(); ?>
