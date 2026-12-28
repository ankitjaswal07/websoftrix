<?php
/**
 * Native WordPress enquiry form. It works without JavaScript and uses the
 * capability/nonce-protected admin-post endpoint supplied by Websoftrix Core.
 */
$ws_form_context = isset( $args['context'] ) ? sanitize_key( $args['context'] ) : 'contact';
$ws_form_button = isset( $args['button'] ) ? $args['button'] : __( 'Send enquiry', 'websoftrix' );
$ws_core = websoftrix_is_core_active();
$ws_enabled = $ws_core && websoftrix_core_feature_enabled( 'inquiries', 'enabled' );
$ws_query_service = isset( $_GET['service'] ) ? sanitize_text_field( wp_unslash( $_GET['service'] ) ) : '';
$ws_query_blueprint = isset( $_GET['blueprint'] ) ? sanitize_textarea_field( wp_unslash( $_GET['blueprint'] ) ) : '';
$ws_query_project = isset( $_GET['project'] ) ? sanitize_text_field( wp_unslash( $_GET['project'] ) ) : '';
$ws_default_service = ! empty( $args['default_service'] ) ? $args['default_service'] : $ws_query_service;
$ws_default_blueprint = ! empty( $args['default_blueprint'] ) ? $args['default_blueprint'] : $ws_query_blueprint;
if ( $ws_query_project ) {
	if ( ! $ws_default_service ) {
		$ws_default_service = 'Custom Build like ' . $ws_query_project;
	}
	if ( ! $ws_default_blueprint ) {
		$ws_default_blueprint = 'Client Reference: Inspired by Websoftrix ' . $ws_query_project . ' flagship design standard.';
	}
}
if ( $ws_query_project && false === strpos( $ws_default_blueprint, 'Project reference:' ) ) {
	$ws_default_blueprint .= "\nProject reference: " . $ws_query_project;
}
$ws_default_name = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
$ws_default_email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';
$ws_default_company = isset( $_GET['company'] ) ? sanitize_text_field( wp_unslash( $_GET['company'] ) ) : '';
?>
<?php if ( $ws_enabled ) : ?>
<?php if ( isset( $_GET['inquiry'] ) ) : ?>
<div class="ws-form-notice <?php echo 'received' === $_GET['inquiry'] ? 'is-success' : 'is-error'; ?>" role="status">
	<?php if ( 'received' === $_GET['inquiry'] ) : ?>
		<strong><?php esc_html_e( 'Your enquiry has been received.', 'websoftrix' ); ?></strong>
		<p><?php echo isset( $_GET['mail'] ) && 'sent' === $_GET['mail'] ? esc_html__( 'An email notification was also sent.', 'websoftrix' ) : esc_html__( 'The enquiry is stored in the Operations Console. Email delivery depends on your host’s mail configuration.', 'websoftrix' ); ?></p>
	<?php else : ?>
		<strong><?php esc_html_e( 'The enquiry could not be saved.', 'websoftrix' ); ?></strong><p><?php esc_html_e( 'Check the required fields and try again.', 'websoftrix' ); ?></p>
	<?php endif; ?>
</div>
<?php endif; ?>
<form class="ws-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-enquiry-form>
	<input type="hidden" name="action" value="websoftrix_inquiry" />
	<input type="hidden" name="websoftrix_inquiry_nonce" value="<?php echo esc_attr( wp_create_nonce( 'websoftrix_inquiry' ) ); ?>" />
	<div class="ws-honeypot" aria-hidden="true"><label for="ws-website-<?php echo esc_attr( $ws_form_context ); ?>">Website</label><input id="ws-website-<?php echo esc_attr( $ws_form_context ); ?>" type="text" name="website" tabindex="-1" autocomplete="off" /></div>
	<div class="ws-field"><label for="ws-name-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Full name', 'websoftrix' ); ?> <span aria-hidden="true">*</span></label><input id="ws-name-<?php echo esc_attr( $ws_form_context ); ?>" name="name" type="text" required maxlength="200" autocomplete="name" value="<?php echo esc_attr( $ws_default_name ); ?>" placeholder="<?php esc_attr_e( 'Your name', 'websoftrix' ); ?>" /></div>
	<div class="ws-field"><label for="ws-email-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Work email', 'websoftrix' ); ?> <span aria-hidden="true">*</span></label><input id="ws-email-<?php echo esc_attr( $ws_form_context ); ?>" name="email" type="email" required maxlength="320" autocomplete="email" value="<?php echo esc_attr( $ws_default_email ); ?>" placeholder="<?php esc_attr_e( 'you@company.com', 'websoftrix' ); ?>" /></div>
	<div class="ws-field"><label for="ws-phone-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Phone', 'websoftrix' ); ?></label><input id="ws-phone-<?php echo esc_attr( $ws_form_context ); ?>" name="phone" type="tel" maxlength="40" autocomplete="tel" placeholder="<?php esc_attr_e( 'Include your country code', 'websoftrix' ); ?>" /></div>
	<div class="ws-field"><label for="ws-company-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Company', 'websoftrix' ); ?></label><input id="ws-company-<?php echo esc_attr( $ws_form_context ); ?>" name="company" type="text" maxlength="200" autocomplete="organization" value="<?php echo esc_attr( $ws_default_company ); ?>" /></div>
	<div class="ws-field ws-field-full"><label for="ws-service-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Service of interest', 'websoftrix' ); ?> <span aria-hidden="true">*</span></label><input id="ws-service-<?php echo esc_attr( $ws_form_context ); ?>" name="service" type="text" list="ws-service-options-<?php echo esc_attr( $ws_form_context ); ?>" required maxlength="200" value="<?php echo esc_attr( $ws_default_service ); ?>" placeholder="<?php esc_attr_e( 'Choose or describe a service', 'websoftrix' ); ?>" /><datalist id="ws-service-options-<?php echo esc_attr( $ws_form_context ); ?>"><?php foreach ( websoftrix_get_categories() as $ws_term ) : ?><option value="<?php echo esc_attr( $ws_term->name ); ?>"></option><?php endforeach; ?><?php foreach ( websoftrix_get_services() as $ws_service ) : ?><option value="<?php echo esc_attr( $ws_service->post_title ); ?>"></option><?php endforeach; ?></datalist></div>
	<div class="ws-field"><label for="ws-budget-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Estimated budget', 'websoftrix' ); ?></label><select id="ws-budget-<?php echo esc_attr( $ws_form_context ); ?>" name="budget"><option value=""><?php esc_html_e( 'Select a range', 'websoftrix' ); ?></option><option value="under-5000"><?php esc_html_e( 'Under $5,000', 'websoftrix' ); ?></option><option value="5000-10000">$5,000–$10,000</option><option value="10000-25000">$10,000–$25,000</option><option value="25000-50000">$25,000–$50,000</option><option value="50000-plus">$50,000+</option><option value="not-sure"><?php esc_html_e( 'Not sure yet', 'websoftrix' ); ?></option></select></div>
	<div class="ws-field ws-field-full"><label for="ws-message-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Tell us about your project', 'websoftrix' ); ?> <span aria-hidden="true">*</span></label><textarea id="ws-message-<?php echo esc_attr( $ws_form_context ); ?>" name="message" required rows="5" minlength="10" maxlength="5000" placeholder="<?php esc_attr_e( 'Goals, scope, timeline, and anything else that helps us understand the work.', 'websoftrix' ); ?>"></textarea></div>
	<?php if ( $ws_default_blueprint ) : ?><div class="ws-field ws-field-full"><label for="ws-blueprint-<?php echo esc_attr( $ws_form_context ); ?>"><?php esc_html_e( 'Attached architecture blueprint', 'websoftrix' ); ?></label><textarea id="ws-blueprint-<?php echo esc_attr( $ws_form_context ); ?>" name="blueprint" rows="5" maxlength="4000"><?php echo esc_textarea( $ws_default_blueprint ); ?></textarea></div><?php endif; ?>
	<div class="ws-field ws-field-full ws-form-consent"><label><input type="checkbox" name="consent" value="1" required /> <?php esc_html_e( 'I agree to be contacted about this enquiry.', 'websoftrix' ); ?></label></div>
	<div class="ws-form-actions ws-field-full"><button class="ws-button" type="submit"><?php echo esc_html( $ws_form_button ); ?></button><span class="ws-form-status" data-form-status role="status" aria-live="polite"></span></div>
	<p class="ws-form-note ws-field-full"><?php esc_html_e( 'This form stores your enquiry securely. Submitting does not guarantee a quote or project engagement.', 'websoftrix' ); ?></p>
</form>
<?php else : ?>
<div class="ws-integration-warning"><strong><?php esc_html_e( 'Enquiries are not yet configured.', 'websoftrix' ); ?></strong><p><?php esc_html_e( 'Install and activate Websoftrix Core. Until then, this form cannot store submissions.', 'websoftrix' ); ?></p><?php if ( current_user_can( 'manage_options' ) ) : ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=websoftrix-operations' ) ); ?>"><?php esc_html_e( 'Open Operations Console', 'websoftrix' ); ?></a><?php endif; ?></div>
<?php endif; ?>
