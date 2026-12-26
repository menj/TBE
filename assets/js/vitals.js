/*
 * The Bible Exposed: send this page view's Web Vitals to this site (0.11.0, inc/vitals.php). Loaded only when an
 * administrator has turned measuring on, and never for someone signed in. No cookie or identifier is made.
 */
( function () {
	'use strict';

	var settings = window.tbeVitals;
	var library = window.webVitals;
	if ( ! settings || ! library || ! navigator.sendBeacon ) {
		return;
	}
	var queue = {};

	function add( metric ) {
		var a = metric.attribution || {};
		queue[ metric.name ] = {
			name: metric.name,
			value: metric.value,
			element: a.target || a.largestShiftTarget || a.interactionTarget || ''
		};
	}

	function send() {
		var metrics = Object.keys( queue ).map( function ( key ) {
			return queue[ key ];
		} );
		if ( ! metrics.length ) {
			return;
		}
		queue = {};
		navigator.sendBeacon(
			settings.url,
			JSON.stringify( {
				page: settings.page,
				device: window.matchMedia( '(max-width: 48rem)' ).matches ? 'phone' : 'desktop',
				metrics: metrics
			} )
		);
	}

	library.onLCP( add );
	library.onINP( add );
	library.onCLS( add );
	library.onFCP( add );
	library.onTTFB( add );
	document.addEventListener( 'visibilitychange', function () {
		if ( 'hidden' === document.visibilityState ) {
			send();
		}
	} );
	window.addEventListener( 'pagehide', send );
}() );
