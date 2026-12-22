<?php
/**
 * Daily totals of paid form entries, for Bandito's Race signups report.
 *
 *   POST /wp-json/bellaworks/v1/signups   { "from": "2026-12-01", "to": "2026-12-22" }
 *   Header X-Signups-Key: the BELLAWORKS_SIGNUPS_KEY constant from wp-config.php.
 *
 * Totals only: form, day, where the visit came from, how many and how much. No entry, name,
 * email or answer leaves the site. Without the constant the feed is off.
 *
 * It's a POST because the server caches GET pages for a day whatever the headers say, and a
 * cached copy would be handed to anyone, key or not.
 *
 * @package bellaworks
 */

/**
 * Register the route.
 */
function bellaworks_signup_feed_route() {
	$day = array(
		'type'              => 'string',
		'required'          => true,
		'validate_callback' => function ( $value ) {
			$date = is_string( $value ) ? DateTime::createFromFormat( '!Y-m-d', $value ) : false;
			return $date && $date->format( 'Y-m-d' ) === $value;
		},
	);
	register_rest_route(
		'bellaworks/v1',
		'/signups',
		array(
			'methods'             => 'POST',
			'callback'            => 'bellaworks_signup_feed',
			'permission_callback' => 'bellaworks_signup_feed_allowed',
			'args'                => array(
				'from' => $day,
				'to'   => $day,
			),
		)
	);
}
add_action( 'rest_api_init', 'bellaworks_signup_feed_route' );

/**
 * Whether the request carries the key.
 *
 * @param WP_REST_Request $request The request.
 * @return bool
 */
function bellaworks_signup_feed_allowed( $request ) {
	$key = defined( 'BELLAWORKS_SIGNUPS_KEY' ) ? (string) BELLAWORKS_SIGNUPS_KEY : '';
	return strlen( $key ) >= 32 && hash_equals( $key, (string) $request->get_header( 'x_signups_key' ) );
}

/**
 * Paid entries added up by form, day (site time) and source.
 *
 * `orders` counts entries. `signups` counts people: on a form where one person signs up several
 * (Nested Forms), it's how many they added.
 *
 * @param WP_REST_Request $request The request.
 * @return WP_REST_Response
 */
function bellaworks_signup_feed( $request ) {
	global $wpdb;
	$from = $request['from'];
	$to   = $request['to'];

	// Entry dates are stored in UTC.
	$start = get_gmt_from_date( $from . ' 00:00:00' );
	$end   = get_gmt_from_date( gmdate( 'Y-m-d', strtotime( $to . ' +1 day' ) ) . ' 00:00:00' );

	$entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT e.id, e.form_id, f.title, e.date_created, e.payment_amount
			FROM {$wpdb->prefix}gf_entry e
			JOIN {$wpdb->prefix}gf_form f ON f.id = e.form_id
			WHERE e.status = 'active' AND e.payment_status = 'Paid' AND e.payment_amount > 0
				AND e.date_created >= %s AND e.date_created < %s",
			$start,
			$end
		)
	);
	if ( $wpdb->last_error ) {
		return new WP_REST_Response( array( 'message' => 'The entries could not be read.' ), 500 );
	}

	$sources = array();
	$people  = array();
	foreach ( array_chunk( wp_list_pluck( $entries, 'id' ), 1000 ) as $ids ) {
		$in = implode( ',', array_map( 'absint', $ids ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- whole numbers only.
		foreach ( $wpdb->get_results( "SELECT entry_id, meta_key, meta_value FROM {$wpdb->prefix}gf_entry_meta WHERE entry_id IN ($in) AND meta_key IN ('ww_source','ww_medium','ww_campaign')" ) as $m ) {
			$sources[ $m->entry_id ][ $m->meta_key ] = $m->meta_value;
		}
		foreach ( $wpdb->get_results( "SELECT m.meta_value AS parent, COUNT(DISTINCT m.entry_id) AS n FROM {$wpdb->prefix}gf_entry_meta m JOIN {$wpdb->prefix}gf_entry c ON c.id = m.entry_id AND c.status = 'active' WHERE m.meta_key = 'gpnf_entry_parent' AND m.meta_value IN ('" . str_replace( ',', "','", $in ) . "') GROUP BY 1" ) as $c ) {
			$people[ $c->parent ] = (int) $c->n;
		}
		// phpcs:enable
	}

	$rows = array();
	foreach ( $entries as $e ) {
		$source = isset( $sources[ $e->id ] ) ? $sources[ $e->id ] : array();
		$row    = array(
			'form_id'  => (int) $e->form_id,
			'form'     => $e->title,
			'day'      => get_date_from_gmt( $e->date_created, 'Y-m-d' ),
			'source'   => isset( $source['ww_source'] ) ? $source['ww_source'] : '',
			'medium'   => isset( $source['ww_medium'] ) ? $source['ww_medium'] : '',
			'campaign' => isset( $source['ww_campaign'] ) ? $source['ww_campaign'] : '',
		);
		$key    = wp_json_encode( $row );
		if ( ! isset( $rows[ $key ] ) ) {
			$rows[ $key ] = $row + array(
				'orders'  => 0,
				'signups' => 0,
				'cents'   => 0,
			);
		}
		$rows[ $key ]['orders']++;
		$rows[ $key ]['signups'] += isset( $people[ $e->id ] ) ? $people[ $e->id ] : 1;
		$rows[ $key ]['cents']   += (int) round( 100 * (float) $e->payment_amount );
	}

	return new WP_REST_Response(
		array(
			'from' => $from,
			'to'   => $to,
			'rows' => array_values( $rows ),
		)
	);
}
