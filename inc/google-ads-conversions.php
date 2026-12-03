<?php
/**
 * Google Ads conversions for the Whitewater account managed by Bellaworks
 * (Google Ads 101-282-7723, tag AW-18328166999).
 *
 * The base tag (gtag config for AW-18328166999) is printed site-wide by the Insert Headers
 * and Footers plugin. This file only fires the conversion event, and only when a form shows
 * its confirmation, so a conversion means a real submission.
 *
 * - Leads: the forms listed in bellaworks_google_ads_lead_forms().
 * - Paid race registrations: any form submitted on the page a published Race post's
 *   "Registration Link" points to. That's the link the race page's Register button uses, so a
 *   new year's form is tracked as soon as the race page links to it. No form IDs to update.
 *   Other paid forms on Form Pages (Pond Hockey, Little Learners, sound baths, vendors) aren't
 *   linked from a Race post, so they don't count.
 *
 * These forms use "message" confirmations, so the event is appended to that message. A redirect
 * confirmation would skip it, so keep them on message confirmations or move the event to the
 * redirect target.
 *
 * @package bellaworks
 */

/**
 * Paid Race Registration conversion (Purchase, value = amount paid). Created 2026-12-03.
 * It replaced "Race Registration" (AW-18328166999/sbplCI3OgaUdENfExqNE), which only covered a
 * hand-kept list of form IDs.
 */
const BELLAWORKS_GOOGLE_ADS_RACE_REGISTRATION = 'AW-18328166999/v73dCI-d08QdENfExqNE';

/**
 * Lead forms: Gravity Forms form ID => conversion send_to.
 *
 * @return array
 */
function bellaworks_google_ads_lead_forms() {
	return array(
		23  => 'AW-18328166999/GikUCPP0-6QdENfExqNE', // Events Inquiry - Whitewater Center (/contact/events-inquiry/).
		763 => 'AW-18328166999/x0w9CPb0-6QdENfExqNE', // Groups & Private Events Open House Interest Form.
	);
}

/**
 * A URL reduced to host (without www) + path, for comparing pages regardless of query string,
 * #anchor, trailing slash or case.
 *
 * @param string $url URL.
 * @return string Empty when the URL has no host.
 */
function bellaworks_google_ads_page_key( $url ) {
	$parts = wp_parse_url( (string) $url );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	$host = preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );
	return $host . '/' . trim( strtolower( isset( $parts['path'] ) ? $parts['path'] : '' ), '/' );
}

/**
 * Pages that published Race posts send people to for registration, as page keys.
 *
 * @return array
 */
function bellaworks_google_ads_race_registration_pages() {
	static $pages = null;

	if ( null === $pages ) {
		$pages    = array();
		$race_ids = get_posts(
			array(
				'post_type'      => 'race',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $race_ids as $race_id ) {
			$key = bellaworks_google_ads_page_key( get_post_meta( $race_id, 'registrationLink', true ) );
			if ( $key ) {
				$pages[ $key ] = true;
			}
		}
	}

	return $pages;
}

/**
 * Whether this entry was submitted on a race's registration page.
 *
 * @param array $entry The entry.
 * @return bool
 */
function bellaworks_google_ads_is_race_registration( $entry ) {
	$key = bellaworks_google_ads_page_key( rgar( $entry, 'source_url' ) );
	return $key && isset( bellaworks_google_ads_race_registration_pages()[ $key ] );
}

/**
 * Append the conversion event to the form's confirmation message.
 *
 * The entry ID goes in as transaction_id, so Google Ads counts a resubmitted page once.
 * Race registrations only count when the payment is Paid and above $0: free (100% coupon)
 * entries and the "payment is taking longer than expected" confirmation never record one.
 *
 * @param string|array $confirmation Confirmation message, or redirect array.
 * @param array        $form         The form.
 * @param array        $entry        The entry.
 * @return string|array
 */
function bellaworks_google_ads_conversion_confirmation( $confirmation, $form, $entry ) {
	if ( ! is_string( $confirmation ) ) {
		return $confirmation;
	}

	$form_id = isset( $form['id'] ) ? (int) $form['id'] : 0;
	$leads   = bellaworks_google_ads_lead_forms();

	if ( isset( $leads[ $form_id ] ) ) {
		$params = array( 'send_to' => $leads[ $form_id ] );
	} elseif ( bellaworks_google_ads_is_race_registration( $entry ) ) {
		$value = (float) rgar( $entry, 'payment_amount' );
		if ( 'Paid' !== rgar( $entry, 'payment_status' ) || $value <= 0 ) {
			return $confirmation;
		}
		$params = array(
			'send_to'  => BELLAWORKS_GOOGLE_ADS_RACE_REGISTRATION,
			'value'    => round( $value, 2 ),
			'currency' => 'USD',
		);
	} else {
		return $confirmation;
	}

	$params['transaction_id'] = 'gf' . $form_id . '-' . rgar( $entry, 'id' );

	$script = sprintf(
		'<script>if (typeof gtag === "function") { gtag("event", "conversion", %s); }</script>',
		wp_json_encode( $params, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG )
	);

	return $confirmation . $script;
}
add_filter( 'gform_confirmation', 'bellaworks_google_ads_conversion_confirmation', 10, 3 );
