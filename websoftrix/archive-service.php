<?php
get_header();
?>
<section class="ws-page-hero"><div class="ws-container"><p class="ws-eyebrow"><?php esc_html_e( 'Services / Full portfolio', 'websoftrix' ); ?></p><h1><?php esc_html_e( 'Digital services, connected as one system.', 'websoftrix' ); ?></h1><p class="ws-page-lead"><?php esc_html_e( 'Explore every migrated service and its source category. Each detail page preserves the original scope, process, FAQs and related services.', 'websoftrix' ); ?></p></div></section>
<section class="ws-section"><div class="ws-container">
<?php if ( ! websoftrix_is_core_active() ) : ?><div class="ws-integration-warning"><strong><?php esc_html_e( 'Activate Websoftrix Core to display the service portfolio.', 'websoftrix' ); ?></strong></div><?php else : ?>
	<?php foreach ( websoftrix_get_categories() as $ws_term ) : $ws_services = websoftrix_get_services( array( 'category' => $ws_term->slug ) ); if ( empty( $ws_services ) ) { continue; } $ws_data = websoftrix_theme_category_data( $ws_term->term_id ); ?>
	<section class="ws-service-group" aria-labelledby="ws-group-<?php echo esc_attr( $ws_term->slug ); ?>"><div class="ws-service-group-heading"><span><?php echo esc_html( isset( $ws_data['number'] ) ? $ws_data['number'] : '' ); ?></span><div><h2 id="ws-group-<?php echo esc_attr( $ws_term->slug ); ?>"><a href="<?php echo esc_url( home_url( '/services/' . $ws_term->slug ) ); ?>"><?php echo esc_html( $ws_term->name ); ?></a></h2><p><?php echo esc_html( isset( $ws_data['tagline'] ) ? $ws_data['tagline'] : '' ); ?></p></div></div><div class="ws-service-list"><?php foreach ( $ws_services as $ws_service ) : get_template_part( 'template-parts/service-row', null, array( 'service' => $ws_service ) ); endforeach; ?></div></section>
	<?php endforeach; ?>
<?php endif; ?>
</div></section><?php get_footer(); ?>
