/**
 * The icon of a button: which rows count, and an image from the Media Library.
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-owh-icon]' ).forEach( function ( tiles ) {
		const id = tiles.getAttribute( 'data-owh-icon' );
		const form = tiles.closest( 'form' );
		const text = form.elements[ 'ocwahello_button[text]' ]; // Only on the screen of a saved button.
		const row = document.getElementById( id + '-image' );
		const field = row.querySelector( 'input' );
		const img = row.querySelector( 'img' );
		const choose = row.querySelector( '.owh-image__choose' );
		const remove = row.querySelector( '.owh-image__remove' );
		let frame;

		function show( el, yes ) {
			el.style.display = yes ? '' : 'none';
		}

		function update() {
			const icon = tiles.querySelector( ':checked' ).value;
			const bare = text && ! text.value.trim(); // Then there is always an icon, and nothing to put it before or after.
			show( row, 'image' === icon );
			show(
				document.getElementById( id + '-position' ),
				'no' !== icon && ! bare
			);
			show(
				document.getElementById( id + '-size' ),
				'no' !== icon || bare
			);
		}

		function set( image, url ) {
			field.value = image;
			img.src = url;
			show( img, url );
			show( remove, url );
			field.dispatchEvent( new Event( 'change', { bubbles: true } ) ); // For the preview and admin-unsaved.js.
		}

		choose.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( {
					title: ocwahelloIcon.title,
					button: { text: ocwahelloIcon.use },
					multiple: false,
					library: { type: 'image' },
				} );
				frame.on( 'select', function () {
					const image = frame
						.state()
						.get( 'selection' )
						.first()
						.toJSON();
					set(
						image.id,
						image.sizes && image.sizes.medium
							? image.sizes.medium.url
							: image.url
					);
				} );
			}
			frame.open();
		} );
		remove.addEventListener( 'click', function () {
			set( 0, '' );
			choose.focus();
		} );
		form.addEventListener( 'input', update );
		update();
	} );
} )();
