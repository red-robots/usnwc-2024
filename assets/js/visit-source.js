/**
 * Remembers how a visitor got to the site, so inc/visit-source.php can save it with a form entry.
 *
 * The cookie holds source, medium, campaign and the landing page: no visitor ID, no click ID.
 * The last real source wins. A direct visit never replaces one, which matches Google Analytics.
 */
( function () {
	var NAME = 'ww_source';
	var DAYS = 30;

	// Our own pages, and places a visitor passes through mid-checkout.
	var IGNORE = /(^|\.)(whitewater\.org|accessoticketing\.com|stripe\.com|paypal\.com)$/;
	var SITES = [
		[ /(^|\.)(facebook\.com|fb\.com|fb\.me)$/, 'facebook' ],
		[ /(^|\.)instagram\.com$/, 'instagram' ],
		[ /(^|\.)threads\.(net|com)$/, 'threads' ],
		[ /(^|\.)tiktok\.com$/, 'tiktok' ],
		[ /(^|\.)(linkedin\.com|lnkd\.in)$/, 'linkedin' ],
		[ /(^|\.)(twitter\.com|x\.com|t\.co)$/, 'x' ],
		[ /(^|\.)(youtube\.com|youtu\.be)$/, 'youtube' ],
		[ /(^|\.)pinterest\.[a-z.]+$/, 'pinterest' ],
		[ /(^|\.)snapchat\.com$/, 'snapchat' ],
		[ /(^|\.)reddit\.com$/, 'reddit' ],
		[ /(^|\.)lnk\.bio$/, 'lnk.bio' ]
	];
	var SEARCH = /(^|\.)(google|bing|yahoo|duckduckgo|ecosia)\.[a-z.]+$/;

	function visit( search, referrer, ownHost ) {
		var q = new URLSearchParams( search );
		var campaign = q.get( 'utm_campaign' ) || '';
		var host = '';
		try {
			host = new URL( referrer ).hostname.replace( /^www\./, '' );
		} catch ( e ) {}
		if ( host === ownHost.replace( /^www\./, '' ) || IGNORE.test( host ) ) {
			host = '';
		}

		if ( q.get( 'utm_source' ) ) {
			return [ q.get( 'utm_source' ), q.get( 'utm_medium' ) || '(not set)', campaign ];
		}
		if ( q.get( 'gclid' ) || q.get( 'gbraid' ) || q.get( 'wbraid' ) ) {
			return [ 'google', 'cpc', campaign ];
		}
		for ( var i = 0; i < SITES.length; i++ ) {
			if ( SITES[ i ][ 0 ].test( host ) ) {
				return [ SITES[ i ][ 1 ], 'social', campaign ];
			}
		}
		// Meta adds fbclid to posts and ads alike, and its apps often hide the referrer.
		if ( q.get( 'fbclid' ) ) {
			return [ 'facebook', 'social', campaign ];
		}
		if ( SEARCH.test( host ) ) {
			return [ host.match( SEARCH )[ 2 ], 'organic', campaign ];
		}
		return host ? [ host, 'referral', campaign ] : null;
	}

	var found = visit( window.location.search, document.referrer, window.location.hostname );
	var has = document.cookie.split( '; ' ).some( function ( c ) {
		return c.indexOf( NAME + '=' ) === 0;
	} );
	if ( ! found && has ) {
		return;
	}
	found = ( found || [ '(direct)', '(none)', '' ] ).concat( window.location.pathname );

	document.cookie = NAME + '=' +
		encodeURIComponent( JSON.stringify( found.map( function ( v ) { return v.slice( 0, 100 ); } ) ) ) +
		'; path=/; max-age=' + DAYS * 86400 + '; samesite=lax' +
		( window.location.protocol === 'https:' ? '; secure' : '' );
}() );
