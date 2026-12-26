/**
 * OneClick WP Hello: variables in WhatsApp messages.
 *
 * Fills in {page_title}, {current_time} and the others, and puts the finished
 * address in the link. The browser does the rest, so middle click, Ctrl+click
 * and "copy link" work as on any link.
 *
 * Works on links with both of these:
 *   data-ocwahello-template  the message, with {variables}
 *   data-ocwahello-phone     digits only; empty lets the visitor pick a contact
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
( function () {
	'use strict';

	const vars = window.ocwahelloVars || {};
	const LINKS = 'a[href][data-ocwahello-template]';

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	/**
	 * The time now in a time zone, as a Date whose getUTC...() methods give the clock there.
	 *
	 * Offsets are calculated, because older browsers only know names.
	 *
	 * @param {string} zone 'Asia/Jakarta' or '+07:00'.
	 * @return {Date} Its UTC time is the time there.
	 */
	function now( zone ) {
		const date = new Date();
		const offset = /^([+-])(\d\d):(\d\d)$/.exec( zone );
		let minutes = -date.getTimezoneOffset();
		const part = {};

		if ( offset ) {
			minutes =
				( '-' === offset[ 1 ] ? -1 : 1 ) *
				( 60 * offset[ 2 ] + Number( offset[ 3 ] ) );
		} else {
			try {
				new Intl.DateTimeFormat( 'en-US', {
					timeZone: zone,
					hour12: false,
					year: 'numeric',
					month: 'numeric',
					day: 'numeric',
					hour: 'numeric',
					minute: 'numeric',
					second: 'numeric',
				} )
					.formatToParts( date )
					.forEach( function ( p ) {
						part[ p.type ] = Number( p.value );
					} );
				return new Date(
					Date.UTC(
						part.year,
						part.month - 1,
						part.day,
						part.hour % 24,
						part.minute,
						part.second
					)
				);
			} catch ( e ) {} // Unknown zone: the visitor's own clock.
		}
		return new Date( date.getTime() + minutes * 60000 );
	}

	/**
	 * Write a date the way PHP's date() does.
	 *
	 * shortcut: a zone (T, e, P) or week number (W) in the site's date format is left out; add it here when someone asks.
	 *
	 * @param {string} pattern Site's date or time format, e.g. 'F j, Y'.
	 * @param {Date}   d       From now().
	 * @return {string} Date.
	 */
	function format( pattern, d ) {
		function name( options ) {
			options.timeZone = 'UTC';
			return new Intl.DateTimeFormat(
				vars.locale || 'en-US',
				options
			).format( d );
		}
		// Next to a day, some languages write the month in another form: "25 декабря", not "декабрь".
		let full = name( { month: 'long' } );
		if ( /[dj]/.test( pattern ) ) {
			new Intl.DateTimeFormat( vars.locale || 'en-US', {
				day: 'numeric',
				month: 'long',
				timeZone: 'UTC',
			} )
				.formatToParts( d )
				.forEach( function ( p ) {
					if ( 'month' === p.type && ! /\d/.test( p.value ) ) {
						full = p.value;
					}
				} );
		}
		const meridiem = vars.meridiem || {
			am: 'am',
			pm: 'pm',
			AM: 'AM',
			PM: 'PM',
		};
		const hour = d.getUTCHours(),
			day = d.getUTCDate(),
			month = d.getUTCMonth() + 1,
			year = d.getUTCFullYear();
		const out = {
			d: pad( day ),
			j: day,
			m: pad( month ),
			n: month,
			Y: year,
			y: pad( year % 100 ),
			D: name( { weekday: 'short' } ),
			l: name( { weekday: 'long' } ),
			M: name( { month: 'short' } ),
			F: full,
			S:
				day > 10 && day < 14
					? 'th'
					: [ 'th', 'st', 'nd', 'rd' ][ day % 10 ] || 'th',
			G: hour,
			H: pad( hour ),
			g: hour % 12 || 12,
			h: pad( hour % 12 || 12 ),
			a: meridiem[ hour < 12 ? 'am' : 'pm' ],
			A: meridiem[ hour < 12 ? 'AM' : 'PM' ],
			i: pad( d.getUTCMinutes() ),
			s: pad( d.getUTCSeconds() ),
		};
		return pattern
			.replace( /\\(.)|[a-zA-Z]/g, function ( token, escaped ) {
				return escaped || ( token in out ? out[ token ] : '' );
			} )
			.trim();
	}

	function pageUrl() {
		const canonical = document.querySelector( 'link[rel="canonical"]' );
		const og = document.querySelector( 'meta[property="og:url"]' );
		return (
			( canonical && canonical.href ) ||
			( og && og.content ) ||
			window.location.href
		);
	}

	/**
	 * Replace the {variables} in a message. Unknown ones stay as typed.
	 *
	 * @param {string} template Message.
	 * @return {string} Finished message.
	 */
	function fill( template ) {
		const date = now( vars.timezone );
		const values = {
			page_title: vars.pageTitle || document.title,
			page_url: pageUrl(),
			site_name: vars.siteName,
			site_url: vars.siteUrl,
			site_tagline: vars.siteTagline,
			current_date: format( vars.dateFormat || 'Y-m-d', date ),
			current_time: format( vars.timeFormat || 'H:i', date ),
			post_author: vars.postAuthor,
			post_date: vars.postDate,
			post_excerpt: vars.postExcerpt,
			post_category: vars.postCategory,
		};
		return template.replace( /\{(\w+)\}/g, function ( token, name ) {
			return values.hasOwnProperty( name ) ? values[ name ] || '' : token;
		} );
	}

	function update( link ) {
		const message = fill( link.getAttribute( 'data-ocwahello-template' ) );
		link.href =
			'https://wa.me/' +
			( link.getAttribute( 'data-ocwahello-phone' ) || '' ) +
			( message.trim() ? '?text=' + encodeURIComponent( message ) : '' );
	}

	function updateAll() {
		document.querySelectorAll( LINKS ).forEach( update );
	}

	// Again right before use: the clock moves on, and links can be added later.
	[ 'pointerdown', 'click' ].forEach( function ( type ) {
		document.addEventListener(
			type,
			function ( e ) {
				const link = e.target.closest && e.target.closest( LINKS );
				if ( link ) {
					update( link );
				}
			},
			true
		);
	} );

	// This script is always there with the floating button: Escape takes away the text beside it.
	document.addEventListener( 'keydown', function ( e ) {
		const label =
			'Escape' === e.key &&
			document.querySelector(
				'.ocwahello-floating-wrap .label-container'
			);
		if (
			label &&
			'visible' === window.getComputedStyle( label ).visibility
		) {
			label.hidden = true;
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', updateAll );
	} else {
		updateAll();
	}

	// For ocwahello-availability.js.
	window.ocwahelloNow = now;
} )();
