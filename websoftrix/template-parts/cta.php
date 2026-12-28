<?php
$ws_cta_title = isset( $args['title'] ) ? $args['title'] : websoftrix_mod( 'final_cta_heading' );
$ws_cta_description = isset( $args['description'] ) ? $args['description'] : websoftrix_mod( 'final_cta_description' );
?>
<section class="ws-cta ws-container" aria-labelledby="ws-cta-heading">
	<div>
		<p class="ws-eyebrow"><?php esc_html_e( 'Work with Websoftrix', 'websoftrix' ); ?></p>
		<h2 id="ws-cta-heading"><?php echo esc_html( $ws_cta_title ); ?></h2>
		<p><?php echo esc_html( $ws_cta_description ); ?></p>
	</div>
	<div class="ws-cta-actions">
		<a class="ws-button ws-button-light" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Start a project', 'websoftrix' ); ?></a>
		<a class="ws-button ws-button-ghost" href="<?php echo esc_url( home_url( '/lab/' ) ); ?>"><?php esc_html_e( 'Run Diagnostic Lab', 'websoftrix' ); ?></a>
	</div>
</section>
