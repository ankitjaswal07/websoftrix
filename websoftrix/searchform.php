<form role="search" method="get" class="ws-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="ws-screen-reader" for="ws-search-field"><?php esc_html_e( 'Search', 'websoftrix' ); ?></label>
	<input id="ws-search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'websoftrix' ); ?>" />
	<button class="ws-button" type="submit"><?php esc_html_e( 'Search', 'websoftrix' ); ?></button>
</form>
