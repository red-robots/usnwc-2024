<?php
/**
 * bellaworks functions and definitions.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package bellaworks
 */

/* date_default_timezone_set('America/New_York'); */

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/theme-setup.php';

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/scripts.php';

/**
 * Custom Post Types.
 */
require get_template_directory() . '/inc/post-types.php';

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Custom functions that act independently of the theme templates.
 */
require get_template_directory() . '/inc/extras.php';

require get_template_directory() . '/inc/anti-email-spam.php';

require get_template_directory() . '/inc/category-description.php';

/**
 * Post Pagination
 */
require get_template_directory() . '/inc/pagination.php';


/**
 * Theme Specific additions.
 */
require get_template_directory() . '/inc/theme.php';

/**
 * Block & Disable All New User Registrations & Comments Completely.
 * Description:  This simple plugin blocks all users from being able to register no matter what, 
 *				 this also blocks comments from being able to be inserted into the database.
 */
// require get_template_directory() . '/inc/block-all-registration-and-comments.php';

/**
 * Customizer additions.
 */
// require get_template_directory() . '/inc/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
require get_template_directory() . '/inc/jetpack.php';

require get_template_directory() . '/inc/visual-biography-editor/visual-editor-biography.php';


require get_template_directory() . '/inc/func-activity-passes.php';

/**
 * Gravity Forms: hide Stripe card + billing fields at a $0 total (replaces Total-based conditional logic, which loops in GF 3.x).
 */
require get_template_directory() . '/inc/gf-zero-total.php';

/**
 * Gravity Forms 3.2+: keep Image Choices product-image fields intact (otherwise the form total stays at $0).
 */
require get_template_directory() . '/inc/gf-image-choices-compat.php';

/**
 * Gravity Forms: "Privacy Policy | Terms of Service" under Submit on forms with SMS consent checkboxes.
 */
require get_template_directory() . '/inc/gf-consent-legal-links.php';

/**
 * Accessibility (WCAG 2.1 AA) fixes that change nothing visually: main landmark, background-image names, iframe titles, form autocomplete.
 */
require get_template_directory() . '/inc/accessibility.php';

/**
 * Race registration experience: full-screen, one-question-at-a-time skin for race Gravity Forms (per-form configs in inc/race-registration/).
 */
require get_template_directory() . '/inc/race-registration.php';

/**
 * Responsive + lazy-loaded image helper for templates (bellaworks_image()).
 */
require get_template_directory() . '/inc/images.php';

/**
 * Block oversized image uploads (PDFs and other documents are not limited).
 */
require get_template_directory() . '/inc/upload-limits.php';

/**
 * Purge the page cache just after midnight so date-driven calendar content stays current.
 */
require get_template_directory() . '/inc/nightly-cache-purge.php';

/**
 * Google Ads lead conversions: fire the conversion when an inquiry form shows its confirmation.
 */
require get_template_directory() . '/inc/google-ads-conversions.php';

/**
 * Save how a visitor got to the site (source, medium, campaign, landing page) with each form entry.
 */
require get_template_directory() . '/inc/visit-source.php';

/**
 * Daily totals of paid form entries for Bandito's Race signups report (no personal details).
 */
require get_template_directory() . '/inc/signup-feed.php';

/**
 * Flexible content: close the gap ACF leaves when a row is disabled, so rows don't repeat or go missing.
 */
require get_template_directory() . '/inc/acf-disabled-layouts.php';
