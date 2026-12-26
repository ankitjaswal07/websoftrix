<?php
$ws_agent = websoftrix_safe_agent_settings();
?>
<div class="ws-chat" data-chat-root>
	<button class="ws-chat-launcher" type="button" aria-expanded="false" aria-controls="ws-chat-dialog"><span class="ws-chat-avatar" aria-hidden="true">A</span><span><strong><?php echo esc_html( $ws_agent['agentName'] ); ?></strong><small><?php esc_html_e( 'AI Agency Director', 'websoftrix' ); ?></small></span></button>
	<section class="ws-chat-dialog" id="ws-chat-dialog" role="dialog" aria-modal="false" aria-label="<?php echo esc_attr( sprintf( __( 'Chat with %s', 'websoftrix' ), $ws_agent['agentName'] ) ); ?>" hidden>
		<header><div><strong><?php echo esc_html( $ws_agent['agentName'] ); ?></strong><span><?php echo esc_html( $ws_agent['roleTitle'] ); ?></span></div><div class="ws-chat-header-actions"><button type="button" data-chat-speak aria-label="<?php esc_attr_e( 'Speak latest reply', 'websoftrix' ); ?>">Speak</button><button type="button" data-chat-reset aria-label="<?php esc_attr_e( 'Refresh conversation', 'websoftrix' ); ?>" title="<?php esc_attr_e( 'Refresh conversation', 'websoftrix' ); ?>">↻</button><button type="button" data-chat-close aria-label="<?php esc_attr_e( 'Close chat', 'websoftrix' ); ?>">×</button></div></header>
		<div class="ws-chat-provider"><?php echo 'external' === $ws_agent['provider'] ? esc_html__( 'Connected assistant provider', 'websoftrix' ) : esc_html__( 'Rules-based demo assistant — connect a provider for live AI', 'websoftrix' ); ?></div>
		<div class="ws-chat-messages" data-chat-messages aria-live="polite"></div>
		<div class="ws-chat-prompts" data-chat-prompts></div>
		<form data-chat-form><label class="ws-screen-reader" for="ws-chat-input"><?php esc_html_e( 'Message Arun', 'websoftrix' ); ?></label><button class="ws-chat-voice" type="button" data-chat-voice aria-label="<?php esc_attr_e( 'Start voice input', 'websoftrix' ); ?>" title="<?php esc_attr_e( 'Start voice input', 'websoftrix' ); ?>">Mic</button><input id="ws-chat-input" name="message" type="text" maxlength="2000" autocomplete="off" placeholder="<?php esc_attr_e( 'Ask about your project…', 'websoftrix' ); ?>" /><button type="submit" aria-label="<?php esc_attr_e( 'Send message', 'websoftrix' ); ?>">→</button></form>
	</section>
</div>
