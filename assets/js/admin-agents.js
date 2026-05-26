( function() {
	'use strict';

	var list   = document.getElementById( 'ocwahello-agents-list' );
	var addBtn = document.getElementById( 'ocwahello-add-agent' );
	var tpl    = document.getElementById( 'ocwahello-agent-card-tpl' );
	if ( ! list || ! addBtn ) { return; }

	/* ---- Reindex card numbers and field names ---- */
	function reindex() {
		list.querySelectorAll( '.ocwahello-agent-card' ).forEach( function( card, i ) {
			card.querySelectorAll( '[name]' ).forEach( function( el ) {
				el.name = el.name.replace( /\[\d+\]/, '[' + i + ']' );
			} );
			var num = card.querySelector( '.ocwahello-agent-num' );
			if ( num ) { num.textContent = i + 1; }
		} );
	}

	/* ---- Card expand / collapse toggle ---- */
	function attachToggle( btn ) {
		if ( ! btn ) { return; }
		btn.addEventListener( 'click', function() {
			var card = btn.closest( '.ocwahello-agent-card' );
			var body = card ? card.querySelector( '.ocwahello-agent-card-body' ) : null;
			if ( ! body ) { return; }
			var open = 'true' === btn.getAttribute( 'aria-expanded' );
			if ( open ) {
				body.style.display = 'none';
				btn.setAttribute( 'aria-expanded', 'false' );
				btn.innerHTML = '&#9660;';
				card.classList.remove( 'is-open' );
			} else {
				body.style.display = '';
				btn.setAttribute( 'aria-expanded', 'true' );
				btn.innerHTML = '&#9650;';
				card.classList.add( 'is-open' );
			}
		} );
	}
	list.querySelectorAll( '.ocwahello-card-toggle' ).forEach( attachToggle );

	/* ---- Remove button ---- */
	function attachRemove( btn ) {
		if ( ! btn ) { return; }
		btn.addEventListener( 'click', function() {
			btn.closest( '.ocwahello-agent-card' ).remove();
			reindex();
		} );
	}
	list.querySelectorAll( '.ocwahello-remove-agent' ).forEach( attachRemove );

	/* ---- Shift toggle ---- */
	function attachShiftToggle( checkbox ) {
		if ( ! checkbox ) { return; }
		checkbox.addEventListener( 'change', function() {
			var fields = checkbox.closest( '.ocwahello-field-group' ).querySelector( '.ocwahello-shift-fields' );
			if ( fields ) { fields.style.display = checkbox.checked ? '' : 'none'; }
		} );
	}
	list.querySelectorAll( '.ocwahello-shift-toggle' ).forEach( attachShiftToggle );

	/* ---- Add Agent button ---- */
	addBtn.addEventListener( 'click', function() {
		if ( ! tpl ) { return; }
		var idx   = list.querySelectorAll( '.ocwahello-agent-card' ).length;
		var clone = document.importNode( tpl.content, true );
		clone.querySelectorAll( '[name*="INDEX"]' ).forEach( function( el ) {
			el.name = el.name.replace( /INDEX/g, String( idx ) );
		} );
		list.appendChild( clone );
		reindex();
		var card = list.querySelectorAll( '.ocwahello-agent-card' )[ idx ];
		attachToggle( card.querySelector( '.ocwahello-card-toggle' ) );
		attachRemove( card.querySelector( '.ocwahello-remove-agent' ) );
		attachShiftToggle( card.querySelector( '.ocwahello-shift-toggle' ) );
		attachAvatarPicker( card.querySelector( '.ocwahello-choose-avatar' ) );
		attachAvatarRemove( card.querySelector( '.ocwahello-remove-avatar' ) );
		card.querySelector( '.ocwahello-agent-name-input' ).focus();
	} );

	/* ---- jQuery UI Sortable — deferred to document.ready so footer scripts load first ---- */
	jQuery( document ).ready( function() {
		if ( jQuery.fn.sortable ) {
			jQuery( '#ocwahello-agents-list' ).sortable( {
				handle:               '.ocwahello-drag-handle',
				axis:                 'y',
				items:                '.ocwahello-agent-card',
				opacity:              0.75,
				placeholder:          'ocwahello-drag-placeholder',
				forcePlaceholderSize: true,
				stop:                 function() { reindex(); }
			} );
		}
	} );

	/* ---- WordPress Media Library avatar uploader ---- */
	var mediaFrame      = null;
	var activeAvatarBtn = null;

	function openMediaUploader( btn ) {
		activeAvatarBtn = btn;
		if ( typeof wp === 'undefined' || ! wp.media ) { return; }
		if ( ! mediaFrame ) {
			mediaFrame = wp.media( {
				title:    ( typeof ocwahelloAgents !== 'undefined' ? ocwahelloAgents.selectAvatarTitle : 'Select Agent Avatar' ),
				button:   { text: ( typeof ocwahelloAgents !== 'undefined' ? ocwahelloAgents.useImageText : 'Use this image' ) },
				multiple: false,
				library:  { type: 'image' }
			} );
			mediaFrame.on( 'select', function() {
				var attachment = mediaFrame.state().get( 'selection' ).first().toJSON();
				var url = ( attachment.sizes && attachment.sizes.thumbnail )
					? attachment.sizes.thumbnail.url
					: attachment.url;
				var card       = activeAvatarBtn.closest( '.ocwahello-agent-card' );
				var preview    = card.querySelector( '.ocwahello-agent-avatar-preview' );
				var idInput    = card.querySelector( '.ocwahello-agent-avatar-id' );
				var removeLink = card.querySelector( '.ocwahello-remove-avatar' );
				var noAvatar   = card.querySelector( '.ocwahello-no-avatar' );
				preview.src           = url;
				preview.style.display = 'block';
				idInput.value         = attachment.id;
				if ( removeLink ) { removeLink.style.display = 'inline'; }
				if ( noAvatar )   { noAvatar.style.display   = 'none';   }
			} );
		}
		mediaFrame.open();
	}

	function removeAvatar( link ) {
		var card       = link.closest( '.ocwahello-agent-card' );
		var preview    = card.querySelector( '.ocwahello-agent-avatar-preview' );
		var idInput    = card.querySelector( '.ocwahello-agent-avatar-id' );
		var noAvatar   = card.querySelector( '.ocwahello-no-avatar' );
		preview.src           = '';
		preview.style.display = 'none';
		idInput.value         = '0';
		link.style.display    = 'none';
		if ( noAvatar ) { noAvatar.style.display = 'block'; }
	}

	function attachAvatarPicker( btn ) {
		if ( btn ) { btn.addEventListener( 'click', function() { openMediaUploader( btn ); } ); }
	}
	function attachAvatarRemove( link ) {
		if ( link ) { link.addEventListener( 'click', function( e ) { e.preventDefault(); removeAvatar( link ); } ); }
	}

	list.querySelectorAll( '.ocwahello-choose-avatar' ).forEach( attachAvatarPicker );
	list.querySelectorAll( '.ocwahello-remove-avatar' ).forEach( attachAvatarRemove );
} )();
