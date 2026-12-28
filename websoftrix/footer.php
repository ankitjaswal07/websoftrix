<?php
/**
 * Site footer.
 */
$ws_footer_columns = (int) websoftrix_mod( 'footer_columns' );
?>
</main>
<footer class="ws-site-footer">
	<div class="ws-container">
		<div class="ws-footer-grid ws-footer-columns-<?php echo esc_attr( $ws_footer_columns ); ?>">
			<div class="ws-footer-brand">
				<a class="ws-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="ws-brand-mark" aria-hidden="true">W</span><span class="ws-brand-name">Websoftrix</span></a>
				<p><?php esc_html_e( 'Full-stack digital agency delivering custom web engineering, e-commerce platforms, technical SEO, AI search optimization, paid media, automation and security.', 'websoftrix' ); ?></p>
				<?php if ( websoftrix_mod( 'contact_email' ) ) : ?><a class="ws-footer-contact" href="mailto:<?php echo esc_attr( websoftrix_mod( 'contact_email' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'contact_email' ) ); ?></a><?php endif; ?>
				<?php if ( websoftrix_mod( 'contact_address' ) ) : ?><p class="ws-footer-muted"><?php echo esc_html( websoftrix_mod( 'contact_address' ) ); ?></p><?php endif; ?>
			</div>
			<nav aria-label="<?php esc_attr_e( 'Service portfolio', 'websoftrix' ); ?>">
				<h2><?php esc_html_e( 'Service portfolio', 'websoftrix' ); ?></h2>
				<ul>
					<?php foreach ( array_slice( websoftrix_get_categories(), 0, 6 ) as $ws_term ) : ?><li><a href="<?php echo esc_url( home_url( '/services/' . $ws_term->slug ) ); ?>"><?php echo esc_html( $ws_term->name ); ?></a></li><?php endforeach; ?>
					<li><a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'View all services', 'websoftrix' ); ?></a></li>
				</ul>
			</nav>
			<nav aria-label="<?php esc_attr_e( 'Tools and company', 'websoftrix' ); ?>">
				<h2><?php esc_html_e( 'Tools & company', 'websoftrix' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/lab/' ) ); ?>"><?php esc_html_e( 'Diagnostic Lab', 'websoftrix' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/architect/' ) ); ?>"><?php esc_html_e( 'Solution Architect', 'websoftrix' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'Work & case studies', 'websoftrix' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/insights/' ) ); ?>"><?php esc_html_e( 'Insights', 'websoftrix' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About', 'websoftrix' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact', 'websoftrix' ); ?></a></li>
				</ul>
			</nav>
			<div class="ws-footer-cta">
				<h2><?php esc_html_e( 'Start a project', 'websoftrix' ); ?></h2>
				<p><?php esc_html_e( 'Run a technical inspection or configure a custom digital roadmap.', 'websoftrix' ); ?></p>
				<a class="ws-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Start a project', 'websoftrix' ); ?></a>
				<a class="ws-text-link" href="<?php echo esc_url( home_url( '/lab/' ) ); ?>"><?php esc_html_e( 'Run Diagnostic Lab →', 'websoftrix' ); ?></a>
			</div>
		</div>
		<div class="ws-footer-bottom">
			<p><?php echo esc_html( websoftrix_mod( 'footer_copyright' ) ); ?></p>
			<div class="ws-social-links">
				<?php
				foreach ( array( 'social_linkedin' => 'LinkedIn', 'social_twitter' => 'Twitter / X', 'social_instagram' => 'Instagram', 'social_facebook' => 'Facebook' ) as $ws_key => $ws_label ) {
					if ( websoftrix_mod( $ws_key ) ) {
						?><a href="<?php echo esc_url( websoftrix_mod( $ws_key ) ); ?>" rel="noopener noreferrer"><?php echo esc_html( $ws_label ); ?></a><?php
					}
				}
				?>
			</div>
		</div>
	</div>
</footer>
<?php get_template_part( 'template-parts/back-to-top' ); ?>
<?php get_template_part( 'template-parts/command-palette' ); ?>
<?php if ( websoftrix_mod( 'chat_enabled' ) && websoftrix_is_core_active() ) : get_template_part( 'template-parts/chat' ); endif; ?>
<?php wp_footer(); ?>
</body>
</html>
