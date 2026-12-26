/**
 * Sections of a settings tab: opens one without loading the page, so nothing typed gets lost.
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function () {
	'use strict';

	const nav = document.querySelector( '.owh-subtabs' );
	if ( ! nav ) {
		return;
	}

	function open( link ) {
		const key = link.getAttribute( 'data-owh-open' );
		nav.querySelector( '[aria-current]' ).removeAttribute( 'aria-current' );
		link.setAttribute( 'aria-current', 'page' );
		document
			.querySelectorAll( '[data-owh-section]' )
			.forEach( function ( part ) {
				part.hidden =
					part
						.getAttribute( 'data-owh-section' )
						.split( ' ' )
						.indexOf( key ) < 0;
			} );
		// The forms post to the address of the page, so Save comes back to this section.
		window.history.replaceState( null, '', link.href );
	}

	// Also for a link in one section to another one of this tab.
	document.addEventListener( 'click', function ( e ) {
		const from = e.target.closest( 'a' );
		const link =
			from &&
			[].find.call( nav.children, function ( item ) {
				return item.href === from.href;
			} );
		// With a key held, the browser opens a new tab or window.
		if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ) {
			return;
		}
		e.preventDefault();
		open( link );
		link.focus();
	} );

	// The browser refuses to save a wrong value, but can't show its message in a closed section: open the first one.
	let busy = false;
	document.addEventListener(
		'invalid',
		function ( e ) {
			const part = e.target.closest( '[data-owh-section]' );
			if ( ! busy && part && part.hidden ) {
				open(
					nav.querySelector(
						'[data-owh-open="' +
							part.getAttribute( 'data-owh-section' ) +
							'"]'
					)
				);
			}
			busy = true;
			setTimeout( function () {
				busy = false;
			} );
		},
		true
	);
} )();
