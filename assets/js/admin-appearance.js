( function () {
	'use strict';

	document
		.querySelectorAll( '.ocwahello-color-reset' )
		.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				const target = document.getElementById(
					btn.getAttribute( 'data-target' )
				);
				if ( target ) {
					target.value = btn.getAttribute( 'data-default' );
					target.dispatchEvent(
						new Event( 'change', { bubbles: true } )
					);
				}
			} );
		} );
} )();
