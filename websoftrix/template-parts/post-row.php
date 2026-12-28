<?php
$ws_post = $args['post'];
?>
<article class="ws-post-row">
	<div class="ws-post-meta"><span><?php echo esc_html( websoftrix_post_category_name( $ws_post->ID ) ); ?></span><span><?php echo esc_html( websoftrix_reading_time( $ws_post->ID ) ); ?> min read</span></div>
	<h3><a href="<?php echo esc_url( websoftrix_theme_post_url( $ws_post->ID ) ); ?>"><?php echo esc_html( $ws_post->post_title ); ?></a></h3>
	<p><?php echo esc_html( $ws_post->post_excerpt ); ?></p>
	<a class="ws-text-link" href="<?php echo esc_url( websoftrix_theme_post_url( $ws_post->ID ) ); ?>"><?php esc_html_e( 'Read insight', 'websoftrix' ); ?> →</a>
</article>
