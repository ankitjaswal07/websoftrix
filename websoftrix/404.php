<?php
get_header();
?>
<section class="ws-section ws-error-page"><div class="ws-container ws-narrow"><p class="ws-eyebrow"><?php esc_html_e( '404 / Page not found', 'websoftrix' ); ?></p><h1><?php esc_html_e( 'This route does not exist.', 'websoftrix' ); ?></h1><p><?php esc_html_e( 'The page may have moved, or the URL may be incomplete. Try the service portfolio or return home.', 'websoftrix' ); ?></p><div class="ws-hero-actions"><a class="ws-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Return home', 'websoftrix' ); ?></a><a class="ws-button ws-button-ghost" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'Explore services', 'websoftrix' ); ?></a></div></div></section>
<?php get_footer(); ?>
