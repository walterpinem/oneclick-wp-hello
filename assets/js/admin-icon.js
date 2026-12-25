/**
 * The icon of a button: which rows count, and an image from the Media Library.
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function() {
	'use strict';

	document.querySelectorAll( '[data-owh-icon]' ).forEach( function( tiles ) {
		var id     = tiles.getAttribute( 'data-owh-icon' );
		var form   = tiles.closest( 'form' );
		var text   = form.elements[ 'ocwahello_button[text]' ]; // Only on the screen of a saved button.
		var row    = document.getElementById( id + '-image' );
		var field  = row.querySelector( 'input' );
		var img    = row.querySelector( 'img' );
		var choose = row.querySelector( '.owh-image__choose' );
		var remove = row.querySelector( '.owh-image__remove' );
		var frame;

		function show( el, yes ) { el.style.display = yes ? '' : 'none'; }

		function update() {
			var icon = tiles.querySelector( ':checked' ).value;
			var bare = text && ! text.value.trim(); // Then there is always an icon, and nothing to put it before or after.
			show( row, 'image' === icon );
			show( document.getElementById( id + '-position' ), 'no' !== icon && ! bare );
			show( document.getElementById( id + '-size' ), 'no' !== icon || bare );
		}

		function set( image, url ) {
			field.value = image;
			img.src     = url;
			show( img, url );
			show( remove, url );
			field.dispatchEvent( new Event( 'change', { bubbles: true } ) ); // For the preview and admin-unsaved.js.
		}

		choose.addEventListener( 'click', function() {
			if ( ! frame ) {
				frame = wp.media( {
					title:    ocwahelloIcon.title,
					button:   { text: ocwahelloIcon.use },
					multiple: false,
					library:  { type: 'image' }
				} );
				frame.on( 'select', function() {
					var image = frame.state().get( 'selection' ).first().toJSON();
					set( image.id, image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url );
				} );
			}
			frame.open();
		} );
		remove.addEventListener( 'click', function() {
			set( 0, '' );
			choose.focus();
		} );
		form.addEventListener( 'input', update );
		update();
	} );
} )();
