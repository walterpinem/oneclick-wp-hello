/**
 * Number fields: says what is wrong with a number, shows the link it makes, and
 * draws a QR code to test it with a phone (fields with data-owh-number="qr").
 *
 * All of it happens in the browser. Nothing is sent anywhere until Test is clicked.
 * The QR code comes from the bundled qrcode-generator (Kazuhiko Arase, MIT).
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function () {
	'use strict';

	const text = window.ocwahelloNumber;

	/**
	 * What is wrong with the number, or an empty string. Buttons use its digits only.
	 *
	 * @param {string} value  As typed.
	 * @param {string} digits Its digits.
	 */
	function problem( value, digits ) {
		if ( /[a-z]/i.test( value ) ) {
			return text.letters;
		}
		if ( '0' === digits.charAt( 0 ) ) {
			return text.zero;
		}
		// The longest number in the world has 15 digits with its country code.
		if ( digits.length < 8 ) {
			return text.tooShort;
		}
		return digits.length > 15 ? text.tooLong : '';
	}

	function drawQr( box, link ) {
		const qr = window.qrcode( 0, 'M' );
		qr.addData( link );
		qr.make();
		box.innerHTML = qr.createSvgTag( {
			cellSize: 4,
			margin: 4,
			scalable: true,
			title: { text: text.qrTitle, id: 'owh-qr-title' },
		} ); // Made of digits only.
		box.insertAdjacentElement(
			'beforeend',
			document.createElement( 'span' )
		).textContent = text.qrCaption;
	}

	function check( field ) {
		let box = field.nextElementSibling;
		if ( ! box || ! box.classList.contains( 'owh-number' ) ) {
			box = document.createElement( 'div' );
			box.className = 'owh-number';
			// Only what is wrong is read out, not the link and the QR code.
			const said = document.createElement( 'span' );
			said.id = field.id + '-wrong';
			said.setAttribute( 'role', 'status' );
			box.appendChild( said );
			field.insertAdjacentElement( 'afterend', box );
			field.setAttribute(
				'aria-describedby',
				(
					( field.getAttribute( 'aria-describedby' ) || '' ) +
					' ' +
					said.id
				).trim()
			);
		}
		const value = field.value
			.trim()
			.replace( /[٠-٩۰-۹]/g, function ( digit ) {
				return digit.charCodeAt( 0 ) % 16; // Arabic and Persian digits end in 0 to 9 there.
			} );
		const digits = value.replace( /[^0-9]/g, '' );
		const wrong = value ? problem( value, digits ) : '';

		box.firstChild.textContent = wrong;
		while ( box.lastChild !== box.firstChild ) {
			box.lastChild.remove();
		}
		field.setAttribute( 'aria-invalid', String( !! wrong ) );
		box.classList.toggle( 'owh-number--wrong', !! wrong );
		if ( ! value || wrong ) {
			return;
		}

		const link = document.createElement( 'a' );
		link.href = 'https://wa.me/' + digits;
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		link.className = 'owh-button-secondary owh-button--small';
		link.textContent = text.test;
		const address = document.createElement( 'code' );
		address.dir = 'ltr';
		address.textContent = 'wa.me/' + digits;
		box.append( address, link );

		if (
			'qr' === field.getAttribute( 'data-owh-number' ) &&
			window.qrcode
		) {
			const qr = document.createElement( 'div' );
			qr.className = 'owh-number__qr';
			box.appendChild( qr );
			drawQr( qr, link.href );
		}
	}

	document.querySelectorAll( '[data-owh-number]' ).forEach( check );
	// On the document, so that agents added later are covered too.
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( '[data-owh-number]' ) ) {
			check( e.target );
		}
	} );
} )();
