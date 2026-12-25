/**
 * Asks before leaving a tab with changes that are not saved: every tab is a page of its own.
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function() {
	'use strict';

	var changed = false;

	function mark( e ) {
		// The Shortcode Builder is outside the forms: nothing there is saved.
		if ( e.target.closest( 'form' ) ) { changed = true; }
	}

	document.addEventListener( 'input', mark );
	document.addEventListener( 'change', mark );
	document.addEventListener( 'submit', function() { changed = false; } );
	window.addEventListener( 'beforeunload', function( e ) {
		if ( changed ) { e.preventDefault(); }
	} );
} )();
