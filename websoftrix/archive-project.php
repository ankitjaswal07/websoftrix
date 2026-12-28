<?php
get_header();
?>
<section class="ws-page-hero"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Work / Source case studies', 'websoftrix' ); ?></p><h1><?php esc_html_e( 'Selected digital projects.', 'websoftrix' ); ?></h1><p class="ws-page-lead"><?php esc_html_e( 'These records were supplied in the original source ZIP. Their claims and attributions are unverified demo material until reviewed.', 'websoftrix' ); ?></p></div></section>
<section class="ws-section"><div class="ws-container"><?php if ( websoftrix_mod( 'show_unverified_demo' ) ) : websoftrix_unverified_notice(); endif; ?><div class="ws-project-list"><?php foreach ( websoftrix_get_projects( 100 ) as $ws_project ) : get_template_part( 'template-parts/project-feature', null, array( 'project' => $ws_project ) ); endforeach; ?></div></div></section><?php get_footer(); ?>
