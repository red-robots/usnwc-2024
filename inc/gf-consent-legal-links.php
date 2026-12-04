<?php
/**
 * Gravity Forms: show "Privacy Policy | Terms of Service" under the Submit button
 * on any form that has a Consent field (the SMS texting / marketing opt-ins).
 *
 * Carriers expect the privacy policy and terms to be linked wherever someone
 * opts in to texts. These links used to sit inside each consent checkbox's
 * text; they now sit once, under Submit, so the checkbox text can stay short.
 * Any new form with a Consent field gets the links automatically.
 *
 * @package bellaworks
 */

/**
 * Does the form contain a Consent field?
 *
 * @param array $form Gravity Forms form.
 * @return bool
 */
function bellaworks_gf_form_has_consent_field( $form ) {
	if ( empty( $form['fields'] ) || ! is_array( $form['fields'] ) ) {
		return false;
	}
	foreach ( $form['fields'] as $field ) {
		if ( is_object( $field ) && 'consent' === $field->type ) {
			return true;
		}
	}
	return false;
}

/**
 * The links line, or '' when neither page exists.
 *
 * @return string
 */
function bellaworks_gf_consent_legal_links_html() {
	$links = array();

	$privacy_url = get_privacy_policy_url();
	if ( $privacy_url ) {
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $privacy_url ), esc_html__( 'Privacy Policy', 'bellaworks' ) );
	}

	$terms = get_page_by_path( 'terms-of-service' );
	if ( $terms && 'publish' === $terms->post_status ) {
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( get_permalink( $terms ) ), esc_html__( 'Terms of Service', 'bellaworks' ) );
	}

	if ( ! $links ) {
		return '';
	}

	return '<p class="bw-form-legal-links">' . implode( ' <span class="bw-form-legal-links__sep" aria-hidden="true">|</span> ', $links ) . '</p>';
}

/**
 * Append the links after the Submit button.
 *
 * @param string $button Submit button markup.
 * @param array  $form   Gravity Forms form.
 * @return string
 */
function bellaworks_gf_consent_legal_links( $button, $form ) {
	if ( ! bellaworks_gf_form_has_consent_field( $form ) ) {
		return $button;
	}
	return $button . bellaworks_gf_consent_legal_links_html();
}
add_filter( 'gform_submit_button', 'bellaworks_gf_consent_legal_links', 20, 2 );
