/**
 * OneClick WP Hello: chat teaser bubble.
 *
 * Reads window.ocwahelloTeaser, printed by PHP in wp_head.
 *
 * @package OneClick_WP_Hello
 */
( function init() {
	'use strict';

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
		return;
	}

	const teaser = document.getElementById( 'ocwahello-teaser' );
	if ( ! teaser ) {
		return;
	}

	const cfg = window.ocwahelloTeaser || {};
	const COOKIE = 'ocwahello_teaser_dismissed';
	const typing = document.getElementById( 'ocwahello-teaser-typing' );
	const message = document.getElementById( 'ocwahello-teaser-message' );

	function reveal() {
		if ( document.cookie.indexOf( COOKIE + '=' ) !== -1 ) {
			return;
		}
		if ( document.querySelector( '.ocwahello-agents-popup.is-open' ) ) {
			return;
		} // It has the same place.
		if (
			! cfg.showMobile &&
			window.matchMedia( '(max-width: 768px)' ).matches
		) {
			return;
		}

		teaser.hidden = false;
		if ( typing ) {
			typing.style.display = 'flex';
			setTimeout( function () {
				typing.style.display = 'none';
				message.style.display = 'block';
			}, 1800 );
		} else {
			message.style.display = 'block';
		}
	}

	function dismiss() {
		const button = document.querySelector(
			'.ocwahello-floating-wrap .floating_button'
		);
		if ( button && teaser.contains( teaser.ownerDocument.activeElement ) ) {
			button.focus();
		}
		teaser.hidden = true;
		document.cookie =
			COOKIE +
			'=1; max-age=' +
			( cfg.cookieDays || 1 ) * 86400 +
			'; path=/; SameSite=Lax';
	}

	teaser
		.querySelector( '.ocwahello-teaser-close' )
		.addEventListener( 'click', dismiss );

	// The bubble invites to chat, so clicking it does what the button does.
	message.addEventListener( 'click', function ( e ) {
		const button = document.querySelector(
			'.ocwahello-floating-wrap .floating_button'
		);
		e.stopPropagation(); // Else the agent list takes this for a click outside and closes again.
		dismiss();
		if ( button ) {
			button.click();
		}
	} );

	if ( 'scroll' === cfg.trigger ) {
		window.addEventListener(
			'scroll',
			function onScroll() {
				const height =
					document.documentElement.scrollHeight - window.innerHeight;
				if (
					height > 0 &&
					( window.scrollY / height ) * 100 >=
						Math.min( Math.max( cfg.delay, 1 ), 99 )
				) {
					window.removeEventListener( 'scroll', onScroll );
					reveal();
				}
			},
			{ passive: true }
		);
	} else {
		setTimeout( reveal, 'time' === cfg.trigger ? cfg.delay * 1000 : 0 );
	}
} )();
