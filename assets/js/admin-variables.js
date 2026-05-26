/**
 * OneClick WP Hello — Admin Variable Picker
 *
 * Handles click-to-insert for variable token chips displayed above
 * message template textareas and inputs.
 *
 * Each chip carries:
 *   data-token   — the raw {token} string to insert
 *
 * The parent .ocwahello-var-picker carries:
 *   data-target  — ID of the textarea/input to insert into
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	/**
	 * Insert text at the current cursor position in a textarea or input.
	 *
	 * @param {HTMLTextAreaElement|HTMLInputElement} field
	 * @param {string} text
	 */
	function insertAtCursor( field, text ) {
		var start = ( field.selectionStart != null ) ? field.selectionStart : field.value.length;
		var end   = ( field.selectionEnd   != null ) ? field.selectionEnd   : field.value.length;
		var val   = field.value;

		field.value = val.substring( 0, start ) + text + val.substring( end );
		field.selectionStart = field.selectionEnd = start + text.length;
		field.focus();

		// Notify any bound listeners (e.g. shortcode builder preview).
		field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	// Use event delegation — works for chips rendered anywhere on the page,
	// including inside dynamically added agent cards.
	document.addEventListener( 'click', function ( e ) {
		var chip = e.target.closest( '.ocwahello-var-chip' );
		if ( ! chip ) { return; }

		var token    = chip.getAttribute( 'data-token' );
		var picker   = chip.closest( '.ocwahello-var-picker' );
		var targetId = picker ? picker.getAttribute( 'data-target' ) : '';
		var field    = targetId ? document.getElementById( targetId ) : null;

		if ( ! field || ! token ) { return; }

		insertAtCursor( field, token );
	} );

	// Also support keyboard activation (Enter / Space) for accessibility.
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Enter' && e.key !== ' ' ) { return; }
		var chip = e.target.closest( '.ocwahello-var-chip' );
		if ( ! chip ) { return; }
		e.preventDefault();
		chip.click();
	} );

} )();
