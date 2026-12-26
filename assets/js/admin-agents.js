/**
 * Agents section: add, remove, reorder, open and close the boxes, choose photos.
 *
 * Clicks are caught on the list, so boxes added later need no setup of their own.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	const list = document.getElementById( 'ocwahello-agents-list' );
	const addBtn = document.getElementById( 'ocwahello-add-agent' );
	const tpl = document.getElementById( 'ocwahello-agent-card-tpl' );
	if ( ! list || ! addBtn || ! tpl ) {
		return;
	}

	let added = 1000; // Ids of new boxes stay clear of the saved ones, also after removing some.

	/** Tell admin-unsaved.js about a change that no field reports. */
	function changed() {
		list.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	/* ---- Field names follow the order on the screen ---- */
	function reindex() {
		list.querySelectorAll( '.ocwahello-agent-card' ).forEach(
			function ( card, i ) {
				card.querySelectorAll( '[name]' ).forEach( function ( el ) {
					el.name = el.name.replace(
						/\[(\d+|INDEX)\]/,
						'[' + i + ']'
					);
				} );
			}
		);
		changed();
	}

	function setAvatar( card, id, url ) {
		const preview = card.querySelector( '.ocwahello-agent-avatar-preview' );
		card.querySelector( '.ocwahello-agent-avatar-id' ).value = id;
		preview.src = url;
		preview.style.display = url ? '' : 'none';
		card.querySelector( '.ocwahello-no-avatar' ).style.display = url
			? 'none'
			: '';
		card.querySelector( '.ocwahello-remove-avatar' ).style.display = url
			? ''
			: 'none';
		changed();
	}

	/* ---- WordPress Media Library ---- */
	let mediaFrame = null;
	let mediaCard = null;

	function chooseAvatar( card ) {
		mediaCard = card;
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		if ( ! mediaFrame ) {
			mediaFrame = wp.media( {
				title: ocwahelloAgents.selectAvatarTitle,
				button: { text: ocwahelloAgents.useImageText },
				multiple: false,
				library: { type: 'image' },
			} );
			mediaFrame.on( 'select', function () {
				const image = mediaFrame
					.state()
					.get( 'selection' )
					.first()
					.toJSON();
				setAvatar(
					mediaCard,
					image.id,
					image.sizes && image.sizes.thumbnail
						? image.sizes.thumbnail.url
						: image.url
				);
			} );
		}
		mediaFrame.open();
	}

	list.addEventListener( 'click', function ( e ) {
		const btn = e.target.closest( 'button' );
		const card = btn && btn.closest( '.ocwahello-agent-card' );
		if ( ! card ) {
			return;
		}

		if ( btn.classList.contains( 'ocwahello-card-toggle' ) ) {
			const open = 'true' !== btn.getAttribute( 'aria-expanded' );
			card.querySelector( '.ocwahello-agent-card-body' ).style.display =
				open ? '' : 'none';
			btn.setAttribute( 'aria-expanded', String( open ) );
			card.classList.toggle( 'is-open', open );
		} else if ( btn.classList.contains( 'ocwahello-remove-agent' ) ) {
			const near = card.nextElementSibling || card.previousElementSibling;
			card.remove();
			reindex();
			( near
				? near.querySelector( '.ocwahello-agent-name-input' )
				: addBtn
			).focus();
		} else if ( btn.classList.contains( 'ocwahello-choose-avatar' ) ) {
			chooseAvatar( card );
		} else if ( btn.classList.contains( 'ocwahello-remove-avatar' ) ) {
			setAvatar( card, 0, '' );
			card.querySelector( '.ocwahello-choose-avatar' ).focus();
		}
	} );

	list.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'ocwahello-shift-toggle' ) ) {
			e.target
				.closest( '.ocwahello-field-group' )
				.querySelector( '.ocwahello-shift-fields' ).style.display = e
				.target.checked
				? ''
				: 'none';
		}
	} );

	addBtn.addEventListener( 'click', function () {
		const card = document
			.importNode( tpl.content, true )
			.querySelector( '.ocwahello-agent-card' );
		added++;
		[ 'id', 'for', 'data-target', 'aria-controls' ].forEach(
			function ( attr ) {
				card.querySelectorAll( '[' + attr + '*="INDEX"]' ).forEach(
					function ( el ) {
						el.setAttribute(
							attr,
							el.getAttribute( attr ).replace( 'INDEX', added )
						);
					}
				);
			}
		);
		list.appendChild( card );
		reindex();
		card.querySelector( '.ocwahello-agent-name-input' ).focus();
	} );

	/* ---- Without a mouse ---- */
	list.addEventListener( 'keydown', function ( e ) {
		const up = 'ArrowUp' === e.key;
		const handle = e.target.closest( '.ocwahello-drag-handle' );
		if ( ! handle || ( ! up && 'ArrowDown' !== e.key ) ) {
			return;
		}
		e.preventDefault(); // The page stays where it is.
		const card = handle.closest( '.ocwahello-agent-card' );
		const next = up ? card.previousElementSibling : card.nextElementSibling;
		if ( ! next ) {
			return;
		}
		next.insertAdjacentElement( up ? 'beforebegin' : 'afterend', card );
		reindex();
		handle.focus();
		const cards = Array.prototype.slice.call(
			list.querySelectorAll( '.ocwahello-agent-card' )
		);
		wp.a11y.speak(
			ocwahelloAgents.moved
				.replace( '%1$s', cards.indexOf( card ) + 1 )
				.replace( '%2$s', cards.length )
		);
	} );

	jQuery( list ).sortable( {
		handle: '.ocwahello-drag-handle',
		cancel: 'input,textarea,select', // Without buttons: the handle is one.
		axis: 'y',
		items: '.ocwahello-agent-card',
		opacity: 0.75,
		placeholder: 'ocwahello-drag-placeholder',
		forcePlaceholderSize: true,
		stop: reindex,
	} );
} )();
