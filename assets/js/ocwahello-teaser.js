/**
 * OneClick WP Hello — Chat Teaser Bubble
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	var teaser = document.getElementById( 'ocwahello-teaser' );
	if ( ! teaser ) { return; }

	var cfg        = window.ocwahelloTeaser || {};
	var trigger    = cfg.trigger    || 'immediate';
	var delay      = parseInt( cfg.delay, 10 ) || 0;
	var cookieDays = parseInt( cfg.cookieDays, 10 ) || 1;
	var showMobile = ( cfg.showMobile !== false && cfg.showMobile !== 'false' );
	var hasTyping  = ( cfg.hasTyping === true || cfg.hasTyping === 'true' );
	var isLoggedIn = ( cfg.isLoggedIn === true || cfg.isLoggedIn === 'true' );
	var COOKIE     = 'ocwahello_teaser_dismissed';

	function hasCookie() {
		return document.cookie.indexOf( COOKIE + '=' ) !== -1;
	}

	function setCookie() {
		var exp = new Date();
		exp.setTime( exp.getTime() + cookieDays * 864e5 );
		document.cookie = COOKIE + '=1; expires=' + exp.toUTCString() + '; path=/; SameSite=Lax';
	}

	function reveal() {
		// Skip cookie check for logged-in users so admins can always preview.
		if ( ! isLoggedIn && hasCookie() ) { return; }
		if ( ! showMobile && window.innerWidth <= 480 ) { return; }

		teaser.removeAttribute( 'hidden' );

		var typingEl  = document.getElementById( 'ocwahello-teaser-typing' );
		var messageEl = document.getElementById( 'ocwahello-teaser-message' );

		if ( hasTyping && typingEl && messageEl ) {
			typingEl.style.display  = 'flex';
			messageEl.style.display = 'none';
			setTimeout( function () {
				typingEl.style.display  = 'none';
				messageEl.style.display = 'block';
			}, 1800 );
		} else if ( messageEl ) {
			messageEl.style.display = 'block';
		}
	}

	function dismiss() {
		teaser.setAttribute( 'hidden', '' );
		setCookie();
	}

	// Wire dismiss button.
	var closeBtn = teaser.querySelector( '.ocwahello-teaser-close' );
	if ( closeBtn ) { closeBtn.addEventListener( 'click', dismiss ); }

	// Fire trigger.
	function run() {
		if ( trigger === 'immediate' ) {
			reveal();
		} else if ( trigger === 'time' ) {
			setTimeout( reveal, delay * 1000 );
		} else if ( trigger === 'scroll' ) {
			var pct = Math.min( Math.max( delay, 1 ), 100 );
			var done = false;
			window.addEventListener( 'scroll', function () {
				if ( done ) { return; }
				var dh = document.body.scrollHeight - window.innerHeight;
				if ( dh > 0 && ( window.scrollY / dh ) * 100 >= pct ) {
					done = true;
					reveal();
				}
			}, { passive: true } );
		}

		// Pulse animation.
		var ap  = window.ocwahelloAppearance || {};
		var btn = document.querySelector( '.floating_button' );
		if ( btn && ap.pulse === 'always' ) {
			btn.classList.add( 'ocwahello-pulse-active' );
		} else if ( btn && ap.pulse === 'timed' ) {
			btn.classList.add( 'ocwahello-pulse-active' );
			setTimeout( function () { btn.classList.remove( 'ocwahello-pulse-active' ); },
				( parseInt( ap.pulseSeconds, 10 ) || 5 ) * 1000 );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}

} )();
