<?php
/* Template Name: Contact & Enquiries */
get_header();
while ( have_posts() ) : the_post();
get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'description' => get_the_excerpt(), 'eyebrow' => 'Contact / Start a project' ) );
?>
<section class="ws-section"><div class="ws-container ws-contact-layout"><div><p class="ws-eyebrow"><?php esc_html_e( 'Project enquiry', 'websoftrix' ); ?></p><h2><?php esc_html_e( 'Tell us what you are trying to solve.', 'websoftrix' ); ?></h2><p><?php esc_html_e( 'Share your goals, scope and target timeline. You can also attach a Solution Architect blueprint or reference a project.', 'websoftrix' ); ?></p><div class="ws-contact-details"><a href="mailto:<?php echo esc_attr( websoftrix_mod( 'contact_email' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'contact_email' ) ); ?></a><?php if ( websoftrix_mod( 'contact_phone' ) ) : ?><a href="tel:<?php echo esc_attr( websoftrix_mod( 'contact_phone' ) ); ?>"><?php echo esc_html( websoftrix_mod( 'contact_phone' ) ); ?></a><?php endif; ?><p><?php echo esc_html( websoftrix_mod( 'contact_address' ) ); ?></p></div></div><div><?php websoftrix_inquiry_form( '', '', 'contact' ); ?></div></div></section>
<?php endwhile; get_footer(); ?>
