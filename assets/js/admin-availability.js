/**
 * Availability section: show a row only when the choice above it needs it.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	const msgRow = document.getElementById( 'ocwahello-offline-message-row' );
	document
		.querySelectorAll( '[name="ocwahello_availability_offline_behavior"]' )
		.forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				msgRow.style.display = 'message' === radio.value ? '' : 'none';
			} );
		} );

	document
		.getElementById( 'ocwahello_availability_hours_enable' )
		.addEventListener( 'change', function () {
			document.getElementById(
				'ocwahello-site-hours-row'
			).style.display = this.checked ? '' : 'none';
		} );
} )();
