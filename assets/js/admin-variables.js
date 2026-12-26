/**
 * Variable buttons above a message field
 *
 * Handles click-to-insert for the variable buttons above message fields.
 *
 * Each button carries:
 *   data-token   the raw {token} string to insert
 *
 * The parent .ocwahello-var-picker carries:
 *   data-target  ID of the textarea/input to insert into
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	/**
	 * Insert text at the current cursor position in a textarea or input.
	 *
	 * @param {HTMLTextAreaElement|HTMLInputElement} field
	 * @param {string}                               text
	 */
	function insertAtCursor( field, text ) {
		const start =
			null !== field.selectionStart
				? field.selectionStart
				: field.value.length;
		const end =
			null !== field.selectionEnd
				? field.selectionEnd
				: field.value.length;
		const val = field.value;

		field.value = val.substring( 0, start ) + text + val.substring( end );
		field.selectionStart = field.selectionEnd = start + text.length;
		field.focus();

		// Notify any bound listeners (e.g. shortcode builder preview).
		field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	// Use event delegation: works for chips rendered anywhere on the page,
	// inside new agent boxes too.
	document.addEventListener( 'click', function ( e ) {
		const chip = e.target.closest( '.ocwahello-var-chip' );
		if ( ! chip ) {
			return;
		}

		const token = chip.getAttribute( 'data-token' );
		const picker = chip.closest( '.ocwahello-var-picker' );
		const targetId = picker ? picker.getAttribute( 'data-target' ) : '';
		const field = targetId ? document.getElementById( targetId ) : null;

		if ( ! field || ! token ) {
			return;
		}

		insertAtCursor( field, token );
	} );
} )();
