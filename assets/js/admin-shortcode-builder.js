/**
 * Shortcode Builder on the Button & Shortcode tab.
 *
 * @package OneClick_WP_Hello
 */
( function() {
	'use strict';

	function el( name ) { return document.getElementById( 'sb-' + name ); }

	var agent   = el( 'agent' ); // Only there when an agent is active.
	var phone   = el( 'phone' );
	var text    = el( 'text' );
	var message = el( 'message' );
	var align   = el( 'align' );
	var icon    = el( 'icon' );
	var newtab  = el( 'newtab' );
	var out     = el( 'shortcode' );
	var copy    = el( 'copy-btn' );
	var notice  = el( 'copy-notice' );
	var preview = el( 'preview-area' );
	if ( ! out ) { return; }

	// A shortcode ends at ] and a value at ", and WordPress strips < and line breaks: write those as entities.
	function attr( name, value ) {
		return ' ' + name + '="' + value.replace( /[&"<>\[\]\n]/g, function( c ) {
			return '&#' + c.charCodeAt( 0 ) + ';';
		} ) + '"';
	}

	function update() {
		var hasAgent  = agent && agent.value;
		var number    = phone.value.replace( /\D/g, '' );
		var label     = text.value.trim();
		var shortcode = '[wa-hello';

		if ( hasAgent ) {
			shortcode += attr( 'agent', agent.value );
		} else if ( number ) {
			shortcode += attr( 'phone', number );
		}
		shortcode += attr( 'text', label );
		if ( message.value.trim() ) { shortcode += attr( 'message', message.value.trim() ); }
		if ( align.value ) { shortcode += attr( 'align', align.value ); }
		if ( ! icon.checked ) { shortcode += attr( 'icon', 'no' ); }
		shortcode += attr( 'target', newtab.checked ? '_blank' : '_self' );
		out.value = shortcode + ']';

		el( 'phone-row' ).style.display = hasAgent ? 'none' : '';
		preview.style.textAlign = align.value;
		preview.querySelector( 'svg' ).style.display = icon.checked || ! label ? '' : 'none';
		preview.querySelector( 'span > span' ).textContent = label;
		notice.textContent = '';
	}

	[ agent, phone, text, message, align, icon, newtab ].forEach( function( field ) {
		if ( field ) { field.addEventListener( 'input', update ); }
	} );

	copy.addEventListener( 'click', function() {
		function done() { notice.textContent = notice.getAttribute( 'data-text' ); }
		function select() {
			out.select();
			if ( document.execCommand( 'copy' ) ) { done(); }
		}
		// The clipboard API is missing on sites without HTTPS.
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( out.value ).then( done, select );
		} else {
			select();
		}
	} );

	var typed = ocwahelloSCBuilder.defaultText;
	document.querySelectorAll( '.ocwahello-preset-btn' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var preset = btn.getAttribute( 'data-preset' );
			typed        = text.value.trim() || typed;
			text.value   = 'icon-only' === preset ? '' : typed;
			icon.checked = 'text-only' !== preset;
			update();
		} );
	} );

	update();
} )();
