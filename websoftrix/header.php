<?php
/**
 * Site header.
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ws-skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'websoftrix' ); ?></a>
<div class="ws-scroll-progress" aria-hidden="true"><span></span></div>
<header class="ws-site-header">
	<div class="ws-container ws-header-inner">
		<a class="ws-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Websoftrix home', 'websoftrix' ); ?>">
			<?php if ( has_custom_logo() ) : the_custom_logo(); else : ?><span class="ws-brand-mark" aria-hidden="true">W</span><span class="ws-brand-name">Websoftrix</span><?php endif; ?>
		</a>
		<button class="ws-menu-toggle" type="button" aria-expanded="false" aria-controls="ws-primary-nav"><span class="ws-menu-lines" aria-hidden="true"></span><span class="ws-screen-reader"><?php esc_html_e( 'Menu', 'websoftrix' ); ?></span></button>
		<nav id="ws-primary-nav" class="ws-primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'websoftrix' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container' => false,
					'menu_class' => 'ws-menu',
					'depth' => 2,
					'fallback_cb' => 'websoftrix_primary_menu_fallback',
				)
			);
			?>
		</nav>
		<div class="ws-header-actions">
			<button class="ws-command-trigger" type="button" aria-label="<?php esc_attr_e( 'Open quick search', 'websoftrix' ); ?>"><span aria-hidden="true">⌕</span><span><?php esc_html_e( 'Search', 'websoftrix' ); ?></span><kbd>⌘K</kbd></button>
			<a class="ws-button ws-button-small" href="<?php echo esc_url( websoftrix_mod( 'header_cta_url' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'header_cta_text' ) ); ?></a>
		</div>
	</div>
</header>
<main id="main" class="ws-main">
