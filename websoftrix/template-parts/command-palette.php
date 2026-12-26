<div class="ws-command-dialog" data-command-dialog hidden>
	<div class="ws-command-backdrop" data-command-close></div>
	<section class="ws-command-panel" role="dialog" aria-modal="true" aria-labelledby="ws-command-title">
		<h2 id="ws-command-title" class="ws-screen-reader"><?php esc_html_e( 'Search Websoftrix', 'websoftrix' ); ?></h2>
		<label class="ws-screen-reader" for="ws-command-input"><?php esc_html_e( 'Search services, work and insights', 'websoftrix' ); ?></label>
		<input id="ws-command-input" type="search" data-command-input autocomplete="off" placeholder="<?php esc_attr_e( 'Search services, work and insights…', 'websoftrix' ); ?>" />
		<div class="ws-command-results" data-command-results aria-live="polite"></div>
	</section>
</div>
