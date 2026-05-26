( function () {
	'use strict';

	var radios = document.querySelectorAll( '[name="ocwahello_availability_offline_behavior"]' );
	var msgRow = document.getElementById( 'ocwahello-offline-message-row' );
	function toggle() {
		var checked = document.querySelector( '[name="ocwahello_availability_offline_behavior"]:checked' );
		if ( msgRow ) {
			msgRow.style.display = ( checked && 'message' === checked.value ) ? '' : 'none';
		}
	}
	radios.forEach( function ( r ) { r.addEventListener( 'change', toggle ); } );
} )();
