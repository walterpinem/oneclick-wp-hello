/**
 * OneClick WP Hello — Click Analytics
 *
 * Intercepts clicks on all WhatsApp button types, sends a tracking request
 * to the REST API, and optionally fires GA4 / Facebook Pixel custom events.
 *
 * Button types tracked:
 *   shortcode — [wa-hello] shortcode button (all variants)
 *   floating  — floating button in single-agent or no-agent mode
 *   agent     — agent link inside the multi-agent popup
 *   share     — share button
 *
 * Reads config from window.ocwahelloAnalytics (set by PHP via wp_localize_script):
 *   restUrl      — REST endpoint URL
 *   ga4Enable    — boolean
 *   ga4Event     — string event name
 *   pixelEnable  — boolean
 *   pixelEvent   — string event name
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
/* global ocwahelloAnalytics, gtag, fbq */
( function () {
	'use strict';

	var cfg = window.ocwahelloAnalytics;
	if ( ! cfg ) return;

	// -----------------------------------------------------------------------
	// REST tracking
	// -----------------------------------------------------------------------

	function track( type, agentName ) {
		if ( ! cfg.restUrl ) return;

		var body = { type: type };
		if ( agentName ) {
			body.agent = agentName;
		}

		fetch( cfg.restUrl, {
			method:  'POST',
			headers: { 'Content-Type': 'application/json' },
			body:    JSON.stringify( body ),
		} ).catch( function () {
			// Silently ignore network errors — analytics should never break UX.
		} );
	}

	// -----------------------------------------------------------------------
	// GA4 event
	// -----------------------------------------------------------------------

	function fireGA4( type, pageUrl, agentName ) {
		if ( ! cfg.ga4Enable ) return;
		if ( typeof gtag !== 'function' ) return;

		var eventName = ( cfg.ga4Events && cfg.ga4Events[ type ] ) ? cfg.ga4Events[ type ] : 'whatsapp_button_click';
		var params    = { button_type: type, page_url: pageUrl };
		if ( agentName ) { params.agent_name = agentName; }
		gtag( 'event', eventName, params );
	}

	// -----------------------------------------------------------------------
	// Facebook Pixel event
	// -----------------------------------------------------------------------

	function firePixel( type, agentName ) {
		if ( ! cfg.pixelEnable ) return;
		if ( typeof fbq !== 'function' ) return;

		var eventName = ( cfg.pixelEvents && cfg.pixelEvents[ type ] ) ? cfg.pixelEvents[ type ] : 'WhatsAppButtonClick';
		var data      = { button_type: type };
		if ( agentName ) { data.agent_name = agentName; }
		fbq( 'trackCustom', eventName, data );
	}

	// -----------------------------------------------------------------------
	// Click handler — determines button type from element class
	// -----------------------------------------------------------------------

	function handleClick( e ) {
		var el    = e.currentTarget;
		var type, agent;

		if ( el.classList.contains( 'ocwahello-share-btn' ) ) {
			// Share button.
			type  = 'share';
			agent = '';
		} else if ( el.classList.contains( 'ocwahello-agent-link' ) ) {
			// Agent selection inside the multi-agent popup.
			type  = 'agent';
			agent = el.getAttribute( 'data-ocwahello-agent' ) || '';
		} else if ( el.classList.contains( 'floating_button' ) ) {
			// Floating button (single-agent or no-agent direct link).
			type  = 'floating';
			agent = el.getAttribute( 'data-ocwahello-agent' ) || '';
		} else {
			// [wa-hello] shortcode button (all variants: label, icon-only, GDPR).
			type  = 'shortcode';
			agent = el.getAttribute( 'data-ocwahello-agent' ) || '';
		}

		var url = window.location.href;
		track( type, agent );
		fireGA4( type, url, agent );
		firePixel( type, agent );
	}

	// -----------------------------------------------------------------------
	// Init — attach to all button types
	// -----------------------------------------------------------------------

	function init() {
		var selectors = [
			// Shortcode button — all variants wrapped in .ocwahello-shortcode-wrap.
			'.ocwahello-shortcode-wrap a[href*="wa.me"]',
			// Floating button in single-agent / no-agent mode.
			'.floating_button[href*="wa.me"]',
			// Agent links inside the multi-agent popup.
			'.ocwahello-agent-link[href*="wa.me"]',
			// Share button.
			'.ocwahello-share-btn[href*="wa.me"]',
		];

		selectors.forEach( function ( sel ) {
			document.querySelectorAll( sel ).forEach( function ( el ) {
				el.addEventListener( 'click', handleClick );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
