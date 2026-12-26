/**
 * OneClick WP Hello — Click Analytics
 *
 * Intercepts clicks on all WhatsApp button types, sends a tracking request
 * to the REST API, and optionally fires GA4 / Facebook Pixel custom events.
 *
 * Button types tracked:
 *   shortcode — [wa-hello] shortcode button (all variants, also a saved button with a list of agents)
 *   floating  — floating button in single-agent or no-agent mode
 *   agent     — agent link in the list of the floating button
 *   share     — share button
 *
 * Reads config from window.ocwahelloAnalytics (set by PHP via wp_localize_script):
 *   restUrl      — REST endpoint URL
 *   post         — ID of the post or page, 0 on other pages
 *   ga4Enable    — boolean
 *   ga4Event     — string event name
 *   pixelEnable  — boolean
 *   pixelEvent   — string event name
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
/* global gtag, fbq */
( function () {
	'use strict';

	const cfg = window.ocwahelloAnalytics;
	if ( ! cfg ) {
		return;
	}

	// -----------------------------------------------------------------------
	// REST tracking
	// -----------------------------------------------------------------------

	function track( type, agentName, button ) {
		if ( ! cfg.restUrl ) {
			return;
		}

		let body = { type, post: cfg.post };
		if ( button ) {
			body.button = button;
		}
		if ( agentName ) {
			body.agent = agentName;
		}

		// Both go on when the click leads to another page in the same tab.
		body = JSON.stringify( body );
		if (
			navigator.sendBeacon &&
			navigator.sendBeacon(
				cfg.restUrl,
				new Blob( [ body ], { type: 'application/json' } )
			)
		) {
			return;
		}
		fetch( cfg.restUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body,
			keepalive: true,
		} ).catch( function () {
			// Silently ignore network errors — analytics should never break UX.
		} );
	}

	// -----------------------------------------------------------------------
	// GA4 event
	// -----------------------------------------------------------------------

	function fireGA4( type, pageUrl, agentName ) {
		if ( ! cfg.ga4Enable ) {
			return;
		}
		if ( typeof gtag !== 'function' ) {
			return;
		}

		const eventName =
			cfg.ga4Events && cfg.ga4Events[ type ]
				? cfg.ga4Events[ type ]
				: 'whatsapp_button_click';
		const params = { button_type: type, page_url: pageUrl };
		if ( agentName ) {
			params.agent_name = agentName;
		}
		gtag( 'event', eventName, params );
	}

	// -----------------------------------------------------------------------
	// Facebook Pixel event
	// -----------------------------------------------------------------------

	function firePixel( type, agentName ) {
		if ( ! cfg.pixelEnable ) {
			return;
		}
		if ( typeof fbq !== 'function' ) {
			return;
		}

		const eventName =
			cfg.pixelEvents && cfg.pixelEvents[ type ]
				? cfg.pixelEvents[ type ]
				: 'WhatsAppButtonClick';
		const data = { button_type: type };
		if ( agentName ) {
			data.agent_name = agentName;
		}
		fbq( 'trackCustom', eventName, data );
	}

	// -----------------------------------------------------------------------
	// Clicks, on links that are on the page now or are added later
	// -----------------------------------------------------------------------

	const types = {
		share: '.ocwahello-share-btn',
		agent: '.ocwahello-agent-link',
		floating: '.ocwahello-floating-wrap .floating_button',
		shortcode: '.ocwahello-shortcode-wrap a',
	};

	function handleClick( e ) {
		// A button that waits for consent has no address yet.
		const link =
			e.target.closest && e.target.closest( 'a[href*="wa.me/"]' );
		if ( ! link || ( 'auxclick' === e.type && 1 !== e.button ) ) {
			return;
		}

		const saved = link.closest( '[data-ocwahello-button]' );
		const type = saved
			? 'shortcode'
			: Object.keys( types ).filter( function ( key ) {
					return link.matches( types[ key ] );
			  } )[ 0 ];
		if ( ! type ) {
			return;
		} // Not one of this plugin's buttons.

		const agent = link.getAttribute( 'data-ocwahello-agent' ) || '';
		track(
			type,
			agent,
			saved && saved.getAttribute( 'data-ocwahello-button' )
		);
		fireGA4( type, window.location.href, agent );
		firePixel( type, agent );
	}

	document.addEventListener( 'click', handleClick, true );
	document.addEventListener( 'auxclick', handleClick, true ); // Middle button.
} )();
