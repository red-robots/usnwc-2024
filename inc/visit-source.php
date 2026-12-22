<?php
/**
 * Saves how a visitor got to the site with each Gravity Forms entry.
 *
 * assets/js/visit-source.js keeps the last real source in the ww_source cookie for up to 30 days
 * (Safari shortens that to 7 days or less). When a form is submitted, it's copied to four entry
 * fields, which staff can add as columns in the entries list and which come out in exports.
 *
 * It's saved once, when the visitor submits. Staff editing an entry never changes it.
 *
 * @package bellaworks
 */

/**
 * Entry meta key => label, in the order the cookie lists them.
 *
 * @return array
 */
function bellaworks_visit_source_fields() {
	return array(
		'ww_source'       => 'Visit source',
		'ww_medium'       => 'Visit medium',
		'ww_campaign'     => 'Visit campaign',
		'ww_landing_page' => 'Landing page',
	);
}

/**
 * Site-wide, in the head, so a quick click to another page can't lose the source.
 */
function bellaworks_visit_source_script() {
	$file = '/assets/js/visit-source.js';
	wp_enqueue_script(
		'bellaworks-visit-source',
		get_template_directory_uri() . $file,
		array(),
		(string) filemtime( get_template_directory() . $file ),
		false
	);
}
add_action( 'wp_enqueue_scripts', 'bellaworks_visit_source_script' );

/**
 * Let Gravity Forms show, filter and export the fields.
 *
 * @param array $meta Entry meta.
 * @return array
 */
function bellaworks_visit_source_entry_meta( $meta ) {
	foreach ( bellaworks_visit_source_fields() as $key => $label ) {
		$meta[ $key ] = array(
			'label'             => $label,
			'is_numeric'        => false,
			'is_default_column' => false,
			'filter'            => array( 'operators' => array( 'is', 'isnot', 'contains' ) ),
		);
	}
	return $meta;
}
add_filter( 'gform_entry_meta', 'bellaworks_visit_source_entry_meta' );

/**
 * The visitor's source from the cookie. Visitors can edit cookies, so nothing in it is trusted.
 *
 * @return array Entry meta key => value. Empty when there's no usable cookie.
 */
function bellaworks_visit_source_from_cookie() {
	if ( empty( $_COOKIE['ww_source'] ) || ! is_string( $_COOKIE['ww_source'] ) ) {
		return array();
	}
	$values = json_decode( wp_unslash( $_COOKIE['ww_source'] ), true );
	$keys   = array_keys( bellaworks_visit_source_fields() );
	if ( ! is_array( $values ) || count( $values ) !== count( $keys ) ) {
		return array();
	}

	$source = array();
	foreach ( $keys as $i => $key ) {
		$value = isset( $values[ $i ] ) && is_string( $values[ $i ] ) ? sanitize_text_field( $values[ $i ] ) : '';
		// Badly tagged email links can carry the person's address.
		if ( false !== strpos( $value, '@' ) ) {
			$value = '';
		}
		// A leading = + or - would run as a formula when an export is opened in Excel.
		$value          = ltrim( $value, "=+-\t " );
		$source[ $key ] = strtolower( substr( $value, 0, 100 ) );
	}
	return $source['ww_source'] ? $source : array();
}

/**
 * Save the source with a new entry.
 *
 * @param array $entry The entry.
 * @param array $form  The form.
 */
function bellaworks_visit_source_save( $entry, $form ) {
	foreach ( bellaworks_visit_source_from_cookie() as $key => $value ) {
		if ( '' !== $value ) {
			gform_update_meta( $entry['id'], $key, $value, $form['id'] );
		}
	}
}
add_action( 'gform_entry_created', 'bellaworks_visit_source_save', 10, 2 );
