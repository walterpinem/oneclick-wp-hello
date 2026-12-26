/**
 * Settings tab bar: one row that scrolls sideways when the tabs do not fit.
 *
 * Centres the active tab on load, shows the two arrows (and the fades under
 * them) only where there is more to scroll to, and scrolls by about 70% of the
 * visible width on a click. Without this script the strip still scrolls
 * natively. Right-to-left: scroll positions are negative there, so only their
 * size is used, and "prev" is always the side the reading starts from.
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function () {
	'use strict';

	const wrap = document.querySelector( '.owh-tabs-wrap' );
	const nav = wrap && wrap.querySelector( '.owh-tabs' );
	if ( ! nav ) {
		return;
	}
	const prev = wrap.querySelector( '.owh-tabs__scroll--prev' );
	const next = wrap.querySelector( '.owh-tabs__scroll--next' );
	const rtl = window.getComputedStyle( nav ).direction === 'rtl';

	// The fades blend into the page colour the screen really has.
	const page = window.getComputedStyle( document.body ).backgroundColor;
	if ( page && page !== 'transparent' && page !== 'rgba(0, 0, 0, 0)' ) {
		wrap.style.setProperty( '--owh-tabs-bg', page );
	}

	function update() {
		const max = nav.scrollWidth - nav.clientWidth;
		const pos = Math.abs( nav.scrollLeft );
		const more = [];
		if ( pos > 1 ) {
			more.push( 'start' );
		}
		if ( max - pos > 1 ) {
			more.push( 'end' );
		}
		prev.hidden = more.indexOf( 'start' ) < 0;
		next.hidden = more.indexOf( 'end' ) < 0;
		wrap.setAttribute( 'data-owh-more', more.join( ' ' ) );
	}

	function go( forward ) {
		const step =
			nav.clientWidth * 0.7 * ( forward ? 1 : -1 ) * ( rtl ? -1 : 1 );
		const calm =
			window.matchMedia &&
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		nav.scrollBy( { left: step, behavior: calm ? 'auto' : 'smooth' } );
	}

	prev.addEventListener( 'click', function () {
		go( false );
	} );
	next.addEventListener( 'click', function () {
		go( true );
	} );
	// A mouse click must not leave focus on a button that screen readers do not see.
	[ prev, next ].forEach( function ( b ) {
		b.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
	} );
	// A tab that takes focus is brought clear of the two 64px edge zones (arrow and fade).
	nav.addEventListener( 'focusin', function ( e ) {
		const tab = e.target.closest
			? e.target.closest( '.owh-tabs__tab' )
			: null;
		if ( ! tab ) {
			return;
		}
		const t = tab.getBoundingClientRect();
		const n = nav.getBoundingClientRect();
		const past = t.right - ( n.right - 64 );
		const before = n.left + 64 - t.left;
		if ( past > 0 ) {
			nav.scrollLeft += past;
		} else if ( before > 0 ) {
			nav.scrollLeft -= before;
		}
	} );
	nav.addEventListener( 'scroll', update, { passive: true } );
	window.addEventListener( 'resize', update );
	// The strip also changes width without a window resize (the admin menu's "Collapse menu").
	if ( window.ResizeObserver ) {
		new ResizeObserver( update ).observe( nav );
	}

	const active = nav.querySelector( '.owh-tabs__tab--active' );
	if ( active ) {
		const a = active.getBoundingClientRect();
		const n = nav.getBoundingClientRect();
		nav.scrollLeft += a.left + a.width / 2 - ( n.left + n.width / 2 );
	}
	update();
} )();
