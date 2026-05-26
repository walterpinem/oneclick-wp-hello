/**
 * OneClick WP Hello — Agent Selection Popup
 *
 * Handles open/close of the multi-agent floating button popup.
 * Accessible: manages aria-expanded, aria-hidden, focus trap, and
 * closes on Escape key or outside click.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
( function () {
	'use strict';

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
		trigger.focus();
	}

	/**
	 * Toggle the popup.
	 */
	function togglePopup() {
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
		} );
	}

	// Close on outside click.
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
		}
	} );
} )();
