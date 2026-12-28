<?php
$ws_enabled = websoftrix_is_core_active() && websoftrix_core_feature_enabled( 'architect', 'enabled' );
$ws_modules = websoftrix_theme_architect_modules();
$ws_goals = websoftrix_theme_architect_goals();
?>
<?php if ( $ws_enabled ) : ?>
<form class="ws-form ws-architect-form" data-architect-form>
	<input type="hidden" name="websoftrix_nonce" value="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" />
	<div class="ws-field"><label for="ws-architect-name"><?php esc_html_e( 'Name', 'websoftrix' ); ?> *</label><input id="ws-architect-name" name="name" required maxlength="200" autocomplete="name" /></div>
	<div class="ws-field"><label for="ws-architect-email"><?php esc_html_e( 'Email', 'websoftrix' ); ?> *</label><input id="ws-architect-email" name="email" type="email" required maxlength="320" autocomplete="email" /></div>
	<div class="ws-field"><label for="ws-architect-company"><?php esc_html_e( 'Company', 'websoftrix' ); ?></label><input id="ws-architect-company" name="company" maxlength="200" autocomplete="organization" /></div>
	<div class="ws-field"><label for="ws-architect-service"><?php esc_html_e( 'Primary service', 'websoftrix' ); ?></label><select id="ws-architect-service" name="service"><option value=""><?php esc_html_e( 'Select a service', 'websoftrix' ); ?></option><?php foreach ( websoftrix_get_categories() as $ws_term ) : ?><option value="<?php echo esc_attr( $ws_term->name ); ?>"><?php echo esc_html( $ws_term->name ); ?></option><?php endforeach; ?></select></div>
	<fieldset class="ws-field ws-field-full"><legend><?php esc_html_e( 'Choose modules', 'websoftrix' ); ?></legend><div class="ws-architect-modules"><?php foreach ( $ws_modules as $ws_module ) : ?><label class="ws-module-option"><input type="checkbox" name="modules[]" value="<?php echo esc_attr( $ws_module['id'] ); ?>" <?php checked( in_array( $ws_module['id'], array( 'nextjs', 'seo', 'aeo', 'security' ), true ) ); ?> /><span><strong><?php echo esc_html( $ws_module['name'] ); ?></strong><small><?php echo esc_html( $ws_module['layer'] ); ?> · <?php echo esc_html( $ws_module['stack'] ); ?></small></span></label><?php endforeach; ?></div></fieldset>
	<fieldset class="ws-field ws-field-full"><legend><?php esc_html_e( 'Project goal', 'websoftrix' ); ?></legend><div class="ws-goal-list"><?php foreach ( $ws_goals as $ws_index => $ws_goal ) : ?><button type="button" data-architect-goal="<?php echo esc_attr( $ws_goal['id'] ); ?>" <?php echo 0 === $ws_index ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>><?php echo esc_html( $ws_goal['label'] ); ?></button><?php endforeach; ?></div><input type="hidden" name="goal" value="<?php echo esc_attr( $ws_goals[0]['id'] ); ?>" /></fieldset>
	<div class="ws-field ws-field-full"><label for="ws-architect-goal"><?php esc_html_e( 'Describe your goals and constraints', 'websoftrix' ); ?> *</label><textarea id="ws-architect-goal" name="goals" required rows="6" minlength="10" maxlength="5000" placeholder="<?php esc_attr_e( 'Current platform, business objective, integrations and target timeline.', 'websoftrix' ); ?>"></textarea></div>
	<div class="ws-form-actions ws-field-full"><button class="ws-button" type="submit"><?php esc_html_e( 'Generate architecture plan', 'websoftrix' ); ?></button><span class="ws-form-status" data-form-status role="status" aria-live="polite"></span></div>
	<p class="ws-form-note ws-field-full"><?php esc_html_e( 'The generated blueprint is a scoping aid. It is not a quote, a verified estimate or a guarantee of outcomes.', 'websoftrix' ); ?></p>
</form>
<noscript><p class="ws-integration-warning"><?php esc_html_e( 'JavaScript is required to generate the interactive blueprint. You can still use the standard contact form.', 'websoftrix' ); ?></p></noscript>
<div class="ws-architect-results" data-architect-results hidden></div>
<?php else : ?>
<div class="ws-integration-warning"><strong><?php esc_html_e( 'Solution Architect is not configured.', 'websoftrix' ); ?></strong><p><?php esc_html_e( 'Activate Websoftrix Core to generate a plan. No generated plan is presented as a verified quote.', 'websoftrix' ); ?></p></div>
<?php endif; ?>
