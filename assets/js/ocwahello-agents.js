/**
 * OneClick WP Hello — Agent Selection Popup
 *
 * Handles open/close of the lists of agents: that of the floating button, and
 * those of saved buttons in the page.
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

	Array.prototype.forEach.call( document.querySelectorAll( '.ocwahello-agents-trigger' ), setup );

	/**
	 * Make one button open and close the list that stands beside it.
	 *
	 * @param {HTMLElement} trigger
	 */
	function setup( trigger ) {
		var popup    = trigger.parentNode.querySelector( '.ocwahello-agents-popup' );
		if ( ! popup ) {
			return;
		}
		var closeBtn = popup.querySelector( '.ocwahello-popup-close' );
		var inPage   = popup.classList.contains( 'ocwahello-agents-popup--inline' );

		/**
		 * Line the list in the page up with its button, and keep it inside the screen.
		 */
		function place() {
			var box    = trigger.parentNode.getBoundingClientRect();
			var style  = window.getComputedStyle( trigger.parentNode.parentNode );
			var rtl    = 'rtl' === style.direction;
			var room   = box.width - popup.offsetWidth;
			var page   = document.documentElement.clientWidth;
			var left   = 'center' === style.textAlign ? room / 2 : ( 'right' === style.textAlign || ( rtl ? 'start' : 'end' ) === style.textAlign ? room : 0 );

			left = Math.max( 10, Math.min( box.left + left, page - popup.offsetWidth - 10 ) ) - box.left;
			popup.style.left = left + 'px';
		}

		/**
		 * Open the popup.
		 */
		function openPopup() {
			var teaser = document.getElementById( 'ocwahello-teaser' );
			if ( inPage ) {
				place();
			} else if ( teaser ) {
				teaser.hidden = true; // It has the same place.
			}
			popup.setAttribute( 'aria-hidden', 'false' );
			popup.classList.add( 'is-open' );
			trigger.setAttribute( 'aria-expanded', 'true' );
			// Move focus to the close button for keyboard users.
			if ( closeBtn ) {
				closeBtn.focus();
			}
			if ( inPage ) {
				popup.scrollIntoView( { block: 'nearest' } );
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

		// Trigger button click. Not while it waits for the visitor's consent.
		trigger.addEventListener( 'click', function () {
			if ( ! trigger.hasAttribute( 'aria-disabled' ) ) {
				togglePopup();
			}
		} );

		// Close button click.
		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', function () {
				closePopup();
				trigger.focus();
			} );
		}

		// Close on outside click. The focus stays where the visitor clicked.
		document.addEventListener( 'click', function ( e ) {
			if ( popup.classList.contains( 'is-open' ) &&
			     ! popup.contains( e.target ) &&
			     ! trigger.contains( e.target ) ) {
				closePopup();
			}
		} );

		// Close when the keyboard moves on: the list would cover what comes next.
		trigger.parentNode.addEventListener( 'focusout', function ( e ) {
			if ( e.relatedTarget && ! trigger.parentNode.contains( e.relatedTarget ) && popup.classList.contains( 'is-open' ) ) {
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
	}
} )();
