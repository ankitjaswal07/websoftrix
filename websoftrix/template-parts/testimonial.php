<?php
$ws_testimonial = $args['testimonial'];
$ws_data = websoftrix_theme_testimonial_data( $ws_testimonial->ID );
$ws_unverified = websoftrix_theme_unverified( $ws_testimonial->ID );
$ws_quote = isset( $ws_data['quote'] ) ? $ws_data['quote'] : $ws_testimonial->post_content;
$ws_name = isset( $ws_data['name'] ) ? $ws_data['name'] : $ws_testimonial->post_title;
$ws_role = isset( $ws_data['role'] ) ? $ws_data['role'] : '';
?>
<figure class="ws-testimonial<?php echo $ws_unverified ? ' is-unverified' : ''; ?>">
	<?php if ( $ws_unverified ) : ?><span class="ws-demo-badge"><?php esc_html_e( 'Source demo · unverified attribution', 'websoftrix' ); ?></span><?php endif; ?>
	<blockquote>“<?php echo esc_html( $ws_quote ); ?>”</blockquote>
	<figcaption><strong><?php echo esc_html( $ws_name ); ?></strong><span><?php echo esc_html( $ws_role ); ?></span></figcaption>
</figure>
