/**
 * Shortcode Builder: the Copy buttons, and the live preview of a saved button.
 *
 * @package OneClick_WP_Hello
 */
( function() {
	'use strict';

	document.addEventListener( 'click', function( e ) {
		var btn = e.target.closest( '[data-owh-copy]' );
		if ( ! btn ) { return; }
		var code = btn.parentNode.querySelector( 'code' ), label = btn.querySelector( 'span' ), text = label.textContent, copied = btn.getAttribute( 'data-owh-copy' );

		function done() {
			if ( text === copied ) { return; } // A second click right away.
			label.textContent = btn.nextElementSibling.textContent = copied;
			setTimeout( function() {
				label.textContent = text;
				btn.nextElementSibling.textContent = '';
			}, 2000 );
		}
		function select() {
			window.getSelection().selectAllChildren( code );
			if ( document.execCommand( 'copy' ) ) { done(); }
		}
		// The clipboard API is missing on sites without HTTPS.
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( code.textContent ).then( done, select );
		} else {
			select();
		}
	} );

	var form = document.getElementById( 'owh-builder' );
	if ( ! form ) { return; }

	var set     = window.ocwahelloSCBuilder;
	var wrap    = form.querySelector( '.owh-builder__side .owh-preview' );
	var button  = wrap.querySelector( '.owh-preview__button' );
	var icon    = button.querySelector( '.ocwahello-btn-icon' );
	var label   = button.querySelector( '.owh-preview__text' );
	var tiles   = form.querySelector( '.owh-icons' );
	var image   = form.querySelector( '.owh-image img' );
	var list    = form.querySelector( '.owh-preview__list' );
	var consent = form.querySelector( '.owh-preview__consent' ); // Only there when the privacy notice is on.

	function field( name ) { return form.elements[ 'ocwahello_button[' + name + ']' ]; }

	function update() {
		var own   = 'own' === field( 'look' ).value;
		var text  = field( 'text' ).value.trim();
		var who   = field( 'who' ).value;
		var align = field( 'align' ).value || set.align;
		var look  = own ? {} : set.look;
		var name  = field( 'icon' ).value;
		var count = 0;
		var px;

		if ( own ) {
			[ 'bg_color', 'text_color', 'hover_color', 'size', 'border_radius' ].forEach( function( key ) { look[ key ] = field( key ).value; } );
			look.shadow = field( 'shadow' ).checked;
		}
		[ wrap, list ].forEach( function( el ) {
			var css = {
				bg: look.bg_color,
				color: look.text_color,
				hover: look.hover_color,
				radius: set.corners[ look.border_radius ],
				shadow: look.shadow ? set.shadow : 'none',
				pad: set.sizes[ look.size ].pad,
				'icon-pad': set.sizes[ look.size ].icon_pad,
			};
			Object.keys( css ).forEach( function( name ) { el.style.setProperty( '--ocwahello-' + name, css[ name ] ); } );
		} );

		button.className   = 'owh-preview__button ' + ( text ? 'gdpr_wa_button_input' : 'shortcode_wa_button_nt' );
		label.textContent  = text;
		label.hidden       = ! text;
		icon.hidden        = text && 'no' === name;
		// The picture is that of the chosen tile. Without one it is WhatsApp's, as on the site.
		icon.replaceChildren( ( 'image' === name && image.getAttribute( 'src' ) ? image : tiles.querySelector( '[value="' + ( 'no' === name || 'image' === name ? 'yes' : name ) + '"] + svg' ) ).cloneNode( true ) );
		button.insertBefore( icon, 'after' === field( 'icon_position' ).value ? null : label );
		px                 = parseInt( field( 'icon_size' ).value || ( own ? 0 : set.iconSize ), 10 );
		icon.style.width   = icon.style.height = ( px ? Math.max( 10, Math.min( 64, px ) ) : set.sizes[ look.size ].sc_icon ) + 'px';
		[ wrap, list ].forEach( function( el ) {
			el.style.textAlign = 'full' === align ? '' : align;
			el.classList.toggle( 'owh-preview--full', 'full' === align );
		} );

		form.querySelectorAll( '[data-owh-who]' ).forEach( function( part ) { part.hidden = part.getAttribute( 'data-owh-who' ) !== who; } );
		[ 'colors', 'size', 'corners', 'shadow' ].forEach( function( row ) { document.getElementById( 'owh-own-' + row ).style.display = own ? '' : 'none'; } );

		list.querySelectorAll( '[data-owh-agent]' ).forEach( function( item ) {
			var tick = form.querySelector( '.owh-people input[value="' + item.getAttribute( 'data-owh-agent' ) + '"]' );
			item.hidden = ! tick.checked;
			count      += tick.checked ? 1 : 0;
		} );
		list.hidden = 'agents' !== who || count < 2; // One agent: the button opens that chat.
		if ( consent ) { consent.hidden = ! field( 'consent' ).checked; }
	}

	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
	update();
} )();
