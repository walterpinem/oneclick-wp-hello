/**
 * OneClick WP Hello — Agent Selection Popup
 *
 * Handles open/close of the multi-agent floating button popup.
 * Accessible: manages aria-expanded and aria-hidden, and closes on
 * Escape key or outside click.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
( function init() {
	'use strict';

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
		return;
	}

	var trigger = document.getElementById( 'ocwahello-agents-wrap' )
		? document.querySelector( '.ocwahello-agents-trigger' )
		: null;
	var popup   = document.getElementById( 'ocwahello-agents-popup' );
	var closeBtn = popup ? popup.querySelector( '.ocwahello-popup-close' ) : null;

	if ( ! trigger || ! popup ) {
		return;
	}

	/**
	 * Open the popup.
	 */
	function openPopup() {
		var teaser = document.getElementById( 'ocwahello-teaser' );
		if ( teaser ) { teaser.hidden = true; } // It has the same place.
		popup.setAttribute( 'aria-hidden', 'false' );
		popup.classList.add( 'is-open' );
		trigger.setAttribute( 'aria-expanded', 'true' );
		// Move focus to the close button for keyboard users.
		if ( closeBtn ) {
			closeBtn.focus();
		}
	}

	/**
	 * Close the popup.
	 */
	function closePopup() {
		popup.setAttribute( 'aria-hidden', 'true' );
		popup.classList.remove( 'is-open' );
		trigger.setAttribute( 'aria-expanded', 'false' );
	}

	/**
	 * Toggle the popup. With one agent there now, open that agent's link instead.
	 */
	function togglePopup() {
		var links = popup.querySelectorAll( '.ocwahello-agent-item:not([hidden]) a' );
		if ( 1 === links.length ) {
			links[ 0 ].click();
			return;
		}
		if ( popup.classList.contains( 'is-open' ) ) {
			closePopup();
		} else {
			openPopup();
		}
	}

	// Trigger button click.
	trigger.addEventListener( 'click', function ( e ) {
		e.stopPropagation();
		togglePopup();
	} );

	// Close button click.
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			closePopup();
			trigger.focus();
		} );
	}

	// Close on outside click. The focus stays where the visitor clicked.
	document.addEventListener( 'click', function ( e ) {
		if ( popup.classList.contains( 'is-open' ) &&
		     ! popup.contains( e.target ) &&
		     e.target !== trigger ) {
			closePopup();
		}
	} );

	// Close on Escape key.
	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.key === 'Escape' || e.key === 'Esc' ) && popup.classList.contains( 'is-open' ) ) {
			closePopup();
			trigger.focus();
		}
	} );
} )();
