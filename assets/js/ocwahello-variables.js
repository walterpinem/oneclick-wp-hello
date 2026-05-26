/**
 * OneClick WP Hello — Dynamic Variable Substitution
 *
 * Resolves variable tokens in WhatsApp message templates at click time,
 * then updates the href before the browser follows the link.
 *
 * Supported variables:
 *   {page_title}    — current post/page title
 *   {page_url}      — current page canonical URL
 *   {site_name}     — WordPress site name
 *   {site_url}      — site home URL
 *   {site_tagline}  — site tagline/description
 *   {current_date}  — current date in WP date format
 *   {current_time}  — current time in WP time format
 *   {post_author}   — post author display name (singular pages only)
 *   {post_date}     — post published date (singular pages only)
 *   {post_excerpt}  — post excerpt, up to 20 words (singular pages only)
 *   {post_category} — primary category name (singular pages only)
 *
 * Works on any anchor that has both:
 *   data-ocwahello-template  — raw message template with {tokens}
 *   data-ocwahello-phone     — digits-only WhatsApp phone number
 *
 * Variables are resolved client-side at click time so paginated content,
 * filtered archives, and JS-rendered pages always get the correct URL.
 * Post-context values (author, date, excerpt, category) are supplied by
 * PHP via wp_localize_script (ocwahelloVars) and are empty on non-singular
 * pages — they are not suitable for cached sites with logged-in-user data.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
/* global ocwahelloVars */
( function () {
	'use strict';

	// -----------------------------------------------------------------------
	// Value resolvers — each returns a plain string
	// -----------------------------------------------------------------------

	function getPageTitle() {
		if ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.pageTitle ) {
			return ocwahelloVars.pageTitle;
		}
		return document.title.replace( /\s[-|]\s[^-|]+$/, '' ).trim();
	}

	function getPageUrl() {
		var canonical = document.querySelector( 'link[rel="canonical"]' );
		if ( canonical && canonical.href ) { return canonical.href; }
		var ogUrl = document.querySelector( 'meta[property="og:url"]' );
		if ( ogUrl && ogUrl.content ) { return ogUrl.content; }
		return window.location.href;
	}

	function getSiteName() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.siteName )
			? ocwahelloVars.siteName : '';
	}

	function getSiteUrl() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.siteUrl )
			? ocwahelloVars.siteUrl : '';
	}

	function getSiteTagline() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.siteTagline )
			? ocwahelloVars.siteTagline : '';
	}

	function getCurrentDate() {
		if ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.currentDate ) {
			return ocwahelloVars.currentDate;
		}
		return new Date().toISOString().slice( 0, 10 );
	}

	function getCurrentTime() {
		if ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.currentTime ) {
			return ocwahelloVars.currentTime;
		}
		var d = new Date();
		return String( d.getHours() ).padStart( 2, '0' ) + ':' +
		       String( d.getMinutes() ).padStart( 2, '0' );
	}

	function getPostAuthor() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.postAuthor )
			? ocwahelloVars.postAuthor : '';
	}

	function getPostDate() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.postDate )
			? ocwahelloVars.postDate : '';
	}

	function getPostExcerpt() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.postExcerpt )
			? ocwahelloVars.postExcerpt : '';
	}

	function getPostCategory() {
		return ( typeof ocwahelloVars !== 'undefined' && ocwahelloVars.postCategory )
			? ocwahelloVars.postCategory : '';
	}

	// -----------------------------------------------------------------------
	// Token replacement
	// -----------------------------------------------------------------------

	/**
	 * Replace all supported {tokens} in a template string.
	 *
	 * @param {string} template
	 * @returns {string}
	 */
	function resolveVariables( template ) {
		return template
			.replace( /\{page_title\}/g,    getPageTitle() )
			.replace( /\{page_url\}/g,      getPageUrl() )
			.replace( /\{site_name\}/g,     getSiteName() )
			.replace( /\{site_url\}/g,      getSiteUrl() )
			.replace( /\{site_tagline\}/g,  getSiteTagline() )
			.replace( /\{current_date\}/g,  getCurrentDate() )
			.replace( /\{current_time\}/g,  getCurrentTime() )
			.replace( /\{post_author\}/g,   getPostAuthor() )
			.replace( /\{post_date\}/g,     getPostDate() )
			.replace( /\{post_excerpt\}/g,  getPostExcerpt() )
			.replace( /\{post_category\}/g, getPostCategory() );
	}

	// -----------------------------------------------------------------------
	// URL builder
	// -----------------------------------------------------------------------

	function buildWaUrl( phone, message ) {
		var base = 'https://wa.me/' + phone;
		if ( message && message.trim() !== '' ) {
			base += '?text=' + encodeURIComponent( message );
		}
		return base;
	}

	// -----------------------------------------------------------------------
	// Click handler
	// -----------------------------------------------------------------------

	/**
	 * Attach a variable-resolution click handler to an anchor element.
	 *
	 * @param {HTMLAnchorElement} anchor
	 */
	function attachHandler( anchor ) {
		anchor.addEventListener( 'click', function ( e ) {
			var template = anchor.getAttribute( 'data-ocwahello-template' );
			var phone    = anchor.getAttribute( 'data-ocwahello-phone' );

			if ( ! template || ! phone ) {
				return; // No template — let the static href through.
			}

			// GDPR guard: if a disabled button is nested inside this anchor
			// (GDPR consent not yet given), don't intercept the click.
			var disabledBtn = anchor.querySelector( 'button[disabled]' );
			if ( disabledBtn ) {
				e.preventDefault(); // Block navigation until consent is given.
				return;
			}

			e.preventDefault();

			var resolved = resolveVariables( template );
			var newUrl   = buildWaUrl( phone, resolved );

			// Update the href so right-click → "Copy link" also gets the resolved URL.
			anchor.href = newUrl;

			if ( anchor.target === '_blank' ) {
				window.open( newUrl, '_blank', 'noopener,noreferrer' );
			} else {
				window.location.href = newUrl;
			}
		} );
	}

	// -----------------------------------------------------------------------
	// Init
	// -----------------------------------------------------------------------

	function init() {
		// Target every anchor that carries both template and phone data attrs.
		// This covers: share button, shortcode button, floating button, agent links.
		document.querySelectorAll( 'a[data-ocwahello-template][data-ocwahello-phone]' )
			.forEach( attachHandler );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
