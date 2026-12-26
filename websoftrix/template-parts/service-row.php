<?php
$ws_service = $args['service'];
$ws_data = websoftrix_theme_service_data( $ws_service->ID );
$ws_category = function_exists( 'websoftrix_service_category_slug' ) ? websoftrix_service_category_slug( $ws_service->ID ) : get_post_meta( $ws_service->ID, '_websoftrix_category_slug', true );
$ws_url = websoftrix_theme_service_url( $ws_service->ID );
?>
<article class="ws-service-row">
	<a href="<?php echo esc_url( $ws_url ); ?>">
		<span class="ws-service-index" aria-hidden="true"><?php echo esc_html( isset( $ws_data['number'] ) ? $ws_data['number'] : '↗' ); ?></span>
		<span class="ws-service-copy"><span class="ws-eyebrow"><?php echo esc_html( $ws_category ); ?></span><h3><?php echo esc_html( $ws_service->post_title ); ?></h3><p><?php echo esc_html( isset( $ws_data['tagline'] ) ? $ws_data['tagline'] : $ws_service->post_excerpt ); ?></p></span>
		<span class="ws-row-arrow" aria-hidden="true">→</span>
	</a>
</article>
