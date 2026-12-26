/**
 * Floating tab: the pill's own text field, and the button that forgets a closed teaser.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	const labelRow = document.getElementById( 'ocwahello-btn-label-row' );
	document
		.querySelectorAll( 'input[name="ocwahello_floating_button_style"]' )
		.forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				labelRow.style.display = 'pill' === input.value ? '' : 'none';
			} );
		} );

	const cleared = document.getElementById( 'ocwahello-cookie-cleared' );
	document
		.getElementById( 'ocwahello-clear-teaser-cookie' )
		.addEventListener( 'click', function () {
			const forget =
				'ocwahello_teaser_dismissed=; max-age=0; path=/; SameSite=Lax';
			document.cookie = forget;
			document.cookie = forget + '; domain=' + window.location.hostname;
			document.cookie = forget + '; domain=.' + window.location.hostname;
			cleared.textContent = cleared.getAttribute( 'data-text' );
		} );
} )();
