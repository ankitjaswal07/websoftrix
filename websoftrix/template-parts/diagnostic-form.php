<?php
$ws_enabled = websoftrix_is_core_active() && websoftrix_core_feature_enabled( 'diagnostics', 'enabled' );
?>
<div class="ws-tool-panel" data-diagnostic-root>
	<?php if ( $ws_enabled ) : ?>
	<form class="ws-form ws-diagnostic-form" data-diagnostic-form>
		<input type="hidden" name="websoftrix_nonce" value="<?php echo esc_attr( wp_create_nonce( 'websoftrix_diagnostic' ) ); ?>" />
		<div class="ws-field ws-field-full"><label for="ws-diagnostic-url"><?php esc_html_e( 'Website to inspect', 'websoftrix' ); ?></label><input id="ws-diagnostic-url" type="url" name="url" required pattern="https?://.+" maxlength="2048" placeholder="https://yourwebsite.com" /><p class="ws-field-help"><?php esc_html_e( 'Only public HTTP/HTTPS websites can be inspected. Private and local addresses are blocked.', 'websoftrix' ); ?></p></div>
		<div class="ws-field ws-field-full"><label for="ws-diagnostic-depth"><select id="ws-diagnostic-depth" name="depth"><option value="standard">Standard scan</option><option value="extended">Extended scan</option></select></label></div>
		<div class="ws-form-actions ws-field-full"><button class="ws-button" type="submit"><?php esc_html_e( 'Inspect website', 'websoftrix' ); ?></button><span class="ws-form-status" data-form-status role="status" aria-live="polite"></span></div>
	</form>
	<div class="ws-diagnostic-results" data-diagnostic-results hidden></div>
	<?php else : ?>
	<div class="ws-integration-warning"><strong><?php esc_html_e( 'Diagnostic Lab is unavailable.', 'websoftrix' ); ?></strong><p><?php esc_html_e( 'Activate Websoftrix Core and enable diagnostics in its settings. No scan results have been fabricated.', 'websoftrix' ); ?></p></div>
	<?php endif; ?>
</div>
