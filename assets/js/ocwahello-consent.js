/**
 * OneClick WP Hello: consent box of the shortcode button.
 *
 * The button has no link until the visitor ticks the box beside it, and one with a list of agents stays closed.
 *
 * @package OneClick_WP_Hello
 */
document.addEventListener( 'change', function ( e ) {
	'use strict';

	if ( ! e.target.classList.contains( 'ocwahello-gdpr-checkbox' ) ) {
		return;
	}
	const link = e.target
		.closest( '.ocwahello-shortcode-wrap' )
		.querySelector( '.ocwahello-agents-trigger, a' );
	if ( e.target.checked ) {
		if ( link.hasAttribute( 'data-ocwahello-href' ) ) {
			link.href = link.getAttribute( 'data-ocwahello-href' );
		}
		link.removeAttribute( 'aria-disabled' );
	} else {
		link.removeAttribute( 'href' );
		link.setAttribute( 'aria-disabled', 'true' );
	}
} );
