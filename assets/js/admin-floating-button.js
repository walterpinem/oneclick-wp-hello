( function() {
	'use strict';

	// Highlight selected card immediately on click.
	document.querySelectorAll( '.ocwahello-style-picker .ocwahello-style-card' ).forEach( function( card ) {
		card.addEventListener( 'click', function() {
			var group = this.closest( '.ocwahello-style-picker' );
			group.querySelectorAll( '.ocwahello-style-card' ).forEach( function( c ) { c.classList.remove( 'is-selected' ); } );
			this.classList.add( 'is-selected' );
		} );
	} );

	// Show / hide pill-specific UI based on selected button style.
	var btnStyleInputs  = document.querySelectorAll( 'input[name="ocwahello_floating_button_style"]' );
	var labelRow        = document.getElementById( 'ocwahello-btn-label-row' );
	var pillTooltipNote = document.getElementById( 'ocwahello-pill-tooltip-note' );
	function togglePillUI() {
		var selected = document.querySelector( 'input[name="ocwahello_floating_button_style"]:checked' );
		var isPill   = selected && 'pill' === selected.value;
		if ( labelRow )        { labelRow.style.display        = isPill ? '' : 'none'; }
		if ( pillTooltipNote ) { pillTooltipNote.style.display = isPill ? '' : 'none'; }
	}
	btnStyleInputs.forEach( function( input ) { input.addEventListener( 'change', togglePillUI ); } );
} )();

( function() {
	'use strict';

	var clearBtn = document.getElementById( 'ocwahello-clear-teaser-cookie' );
	var cleared  = document.getElementById( 'ocwahello-cookie-cleared' );
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', function() {
			var name = 'ocwahello_teaser_dismissed';
			document.cookie = name + '=; max-age=0; path=/; SameSite=Lax';
			document.cookie = name + '=; max-age=0; path=/; domain=' + window.location.hostname + '; SameSite=Lax';
			document.cookie = name + '=; max-age=0; path=/; domain=.' + window.location.hostname + '; SameSite=Lax';
			if ( cleared ) { cleared.style.display = 'inline'; }
		} );
	}
} )();
