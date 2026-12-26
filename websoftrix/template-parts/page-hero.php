<?php
$ws_title = isset( $args['title'] ) ? $args['title'] : get_the_title();
$ws_description = isset( $args['description'] ) ? $args['description'] : get_the_excerpt();
$ws_eyebrow = isset( $args['eyebrow'] ) ? $args['eyebrow'] : 'Websoftrix / Digital engineering';
?>
<section class="ws-page-hero">
	<div class="ws-container">
		<p class="ws-eyebrow"><?php echo esc_html( $ws_eyebrow ); ?></p>
		<h1><?php echo esc_html( $ws_title ); ?></h1>
		<?php if ( $ws_description ) : ?><p class="ws-page-lead"><?php echo esc_html( $ws_description ); ?></p><?php endif; ?>
	</div>
</section>
