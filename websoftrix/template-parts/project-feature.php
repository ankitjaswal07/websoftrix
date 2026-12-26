<?php
$ws_project = $args['project'];
$ws_data = websoftrix_theme_project_data( $ws_project->ID );
$ws_unverified = websoftrix_theme_unverified( $ws_project->ID );
$ws_url = websoftrix_theme_project_url( $ws_project->ID );
?>
<article class="ws-project-feature<?php echo $ws_unverified ? ' is-unverified' : ''; ?>">
	<a class="ws-project-image" href="<?php echo esc_url( $ws_url ); ?>"><img src="<?php echo esc_url( websoftrix_project_image_url( $ws_project->ID ) ); ?>" alt="<?php echo esc_attr( isset( $ws_data['alt'] ) ? $ws_data['alt'] : $ws_project->post_title ); ?>" loading="lazy" /></a>
	<div class="ws-project-copy">
		<div class="ws-project-meta"><span><?php echo esc_html( isset( $ws_data['categoryLabel'] ) ? $ws_data['categoryLabel'] : 'Digital project' ); ?></span><?php if ( $ws_unverified ) : ?><span class="ws-demo-badge"><?php esc_html_e( 'Source demo · unverified', 'websoftrix' ); ?></span><?php endif; ?></div>
		<h3><a href="<?php echo esc_url( $ws_url ); ?>"><?php echo esc_html( $ws_project->post_title ); ?></a></h3>
		<p><?php echo esc_html( $ws_project->post_excerpt ); ?></p>
		<?php if ( $ws_unverified && websoftrix_mod( 'show_unverified_demo' ) && ! empty( $ws_data['metric'] ) ) : ?><p class="ws-demo-claim"><strong><?php echo esc_html( $ws_data['metric'] ); ?></strong> <?php echo esc_html( isset( $ws_data['metricDetail'] ) ? $ws_data['metricDetail'] : '' ); ?></p><?php endif; ?>
		<a class="ws-text-link" href="<?php echo esc_url( $ws_url ); ?>"><?php esc_html_e( 'View case study', 'websoftrix' ); ?> →</a>
	</div>
</article>
