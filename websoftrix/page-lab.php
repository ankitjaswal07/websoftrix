<?php
/* Template Name: Diagnostic Lab */
get_header();
while ( have_posts() ) : the_post();
get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'description' => get_the_excerpt(), 'eyebrow' => 'Tools / Diagnostic Lab' ) );
?>
<section class="ws-section"><div class="ws-container ws-tool-page-layout"><div><h2><?php esc_html_e( 'Inspect a public website', 'websoftrix' ); ?></h2><p><?php esc_html_e( 'The lab makes a bounded server-side HTTP request and reports only observable document and header details. Private, local and unresolved addresses are blocked.', 'websoftrix' ); ?></p><div class="ws-method-note"><strong><?php esc_html_e( 'Methodology', 'websoftrix' ); ?></strong><p><?php esc_html_e( 'Response latency is a proxy, not LCP, INP or CLS. This is not Lighthouse, CrUX, a penetration test or a full SEO audit.', 'websoftrix' ); ?></p></div><a class="ws-text-link" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Discuss remediation', 'websoftrix' ); ?> →</a></div><div><?php get_template_part( 'template-parts/diagnostic-form' ); ?></div></div></section>
<?php endwhile; get_footer(); ?>
