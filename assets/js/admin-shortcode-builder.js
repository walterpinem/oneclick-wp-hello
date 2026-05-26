( function() {
	'use strict';

	var sbAgent   = document.getElementById( 'sb-agent' );
	var sbPhone   = document.getElementById( 'sb-phone' );
	var sbText    = document.getElementById( 'sb-text' );
	var sbMessage = document.getElementById( 'sb-message' );
	var sbIcon    = document.getElementById( 'sb-icon' );
	var sbNewtab  = document.getElementById( 'sb-newtab' );
	var sbOut     = document.getElementById( 'sb-shortcode' );
	var sbCopy    = document.getElementById( 'sb-copy-btn' );
	var sbNotice  = document.getElementById( 'sb-copy-notice' );
	var sbPreview = document.getElementById( 'sb-preview-area' );
	var sbPhoneRow = document.getElementById( 'sb-phone-row' );

	var defaultText = ( typeof ocwahelloSCBuilder !== 'undefined' && ocwahelloSCBuilder.defaultText ) ? ocwahelloSCBuilder.defaultText : '';

	/* ----------------------------------------------------------------
	   Build the shortcode string from current field values
	---------------------------------------------------------------- */
	function buildShortcode() {
		var sc = '[wa-hello';
		var agentVal = sbAgent ? sbAgent.value : '';
		var phoneVal = sbPhone ? sbPhone.value.replace( /[^0-9]/g, '' ) : '';
		var textVal  = sbText  ? sbText.value.trim()  : '';
		var msgVal   = sbMessage ? sbMessage.value.trim() : '';

		if ( agentVal !== '' ) {
			sc += ' agent="' + agentVal + '"';
		} else if ( phoneVal !== '' ) {
			sc += ' phone="' + phoneVal + '"';
		}

		if ( textVal !== '' ) {
			sc += ' text="' + textVal.replace( /"/g, '&quot;' ) + '"';
		}

		if ( msgVal !== '' ) {
			sc += ' message="' + msgVal.replace( /"/g, '&quot;' ) + '"';
		}

		if ( sbIcon && ! sbIcon.checked ) {
			sc += ' icon="no"';
		}

		if ( sbNewtab && sbNewtab.checked ) {
			sc += ' target="_blank"';
		}

		sc += ']';
		return sc;
	}

	/* ----------------------------------------------------------------
	   Render the visual button preview
	---------------------------------------------------------------- */
	var WA_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="20" height="20" style="flex-shrink:0"><path fill="#fff" d="M4.868,43.303l2.694-9.835C5.9,30.59,5.026,27.324,5.027,23.979C5.032,13.514,13.548,5,24.014,5c5.079,0.002,9.845,1.979,13.43,5.566c3.584,3.588,5.558,8.356,5.556,13.428c-0.004,10.465-8.522,18.98-18.986,18.98c-0.001,0,0,0,0,0h-0.008c-3.177-0.001-6.3-0.798-9.073-2.311L4.868,43.303z"/><path fill="#25d366" d="M4.868,43.803c-0.132,0-0.26-0.052-0.355-0.148c-0.125-0.127-0.174-0.312-0.127-0.483l2.639-9.636c-1.636-2.906-2.499-6.206-2.498-9.556C4.532,13.238,13.273,4.5,24.014,4.5c5.21,0.002,10.105,2.031,13.784,5.713c3.679,3.683,5.704,8.577,5.702,13.781c-0.004,10.741-8.746,19.48-19.486,19.48c-3.189-0.001-6.344-0.788-9.144-2.277l-9.875,2.589C4.953,43.798,4.911,43.803,4.868,43.803z"/><path fill="#cfd8dc" d="M24.014,5c5.079,0.002,9.845,1.979,13.43,5.566c3.584,3.588,5.558,8.356,5.556,13.428c-0.004,10.465-8.522,18.98-18.986,18.98h-0.008c-3.177-0.001-6.3-0.798-9.073-2.311L4.868,43.303l2.694-9.835C5.9,30.59,5.026,27.324,5.027,23.979C5.032,13.514,13.548,5,24.014,5 M24.014,42.974C24.014,42.974,24.014,42.974,24.014,42.974C24.014,42.974,24.014,42.974,24.014,42.974"/><path fill="#fff" d="M35.176,12.832c-2.98-2.982-6.941-4.625-11.157-4.626c-8.704,0-15.783,7.076-15.787,15.774c-0.001,2.981,0.833,5.883,2.413,8.396l0.376,0.597l-1.595,5.821l5.973-1.566l0.577,0.342c2.422,1.438,5.2,2.198,8.032,2.199h0.006c8.698,0,15.777-7.077,15.78-15.776C39.795,19.778,38.156,15.814,35.176,12.832z"/><path fill="#25d366" d="M19.268,16.045c-0.355-0.79-0.729-0.806-1.068-0.82c-0.277-0.012-0.593-0.011-0.909-0.011c-0.316,0-0.83,0.119-1.265,0.594c-0.435,0.475-1.661,1.622-1.661,3.956c0,2.334,1.7,4.59,1.937,4.906c0.237,0.316,3.282,5.259,8.104,7.161c4.007,1.58,4.823,1.266,5.693,1.187c0.87-0.079,2.807-1.147,3.202-2.255c0.395-1.108,0.395-2.057,0.277-2.255c-0.119-0.198-0.435-0.316-0.909-0.554s-2.807-1.385-3.242-1.543c-0.435-0.158-0.751-0.237-1.068,0.238c-0.316,0.474-1.225,1.543-1.502,1.859c-0.277,0.317-0.554,0.357-1.028,0.119c-0.474-0.238-2.002-0.738-3.815-2.354c-1.41-1.257-2.362-2.81-2.639-3.285c-0.277-0.474-0.03-0.731,0.208-0.968c0.213-0.213,0.474-0.554,0.712-0.831c0.237-0.277,0.316-0.475,0.474-0.791c0.158-0.317,0.079-0.594-0.04-0.831C20.612,19.329,19.69,16.983,19.268,16.045z"/></svg>';

	function renderPreview() {
		var textVal  = sbText  ? sbText.value.trim()  : '';
		var showIcon = sbIcon  ? sbIcon.checked : true;
		var hasText  = textVal !== '';

		var btnStyle = 'display:inline-flex;align-items:center;gap:8px;background:#25d366;color:#fff;border:none;border-radius:24px;padding:' + ( hasText ? '10px 18px 10px 14px' : '12px' ) + ';font-size:14px;font-weight:600;cursor:pointer;font-family:inherit;';

		var inner = '';
		if ( showIcon ) {
			inner += WA_SVG;
		}
		if ( hasText ) {
			inner += '<span>' + escHtml( textVal ) + '</span>';
		}
		if ( ! showIcon && ! hasText ) {
			inner = WA_SVG; // always show icon when nothing else
		}

		sbPreview.innerHTML = '<button type="button" style="' + btnStyle + '">' + inner + '</button>';
	}

	function escHtml( str ) {
		return str.replace( /&/g,'&amp;' ).replace( /</g,'&lt;' ).replace( />/g,'&gt;' ).replace( /"/g,'&quot;' );
	}

	/* ----------------------------------------------------------------
	   Wire up all fields → rebuild on change
	---------------------------------------------------------------- */
	function update() {
		if ( sbOut ) {
			sbOut.value = buildShortcode();
		}
		renderPreview();
		// Hide phone row when agent is selected.
		if ( sbPhoneRow && sbAgent ) {
			sbPhoneRow.style.display = sbAgent.value !== '' ? 'none' : '';
		}
	}

	[ sbAgent, sbPhone, sbText, sbIcon, sbNewtab ].forEach( function( el ) {
		if ( el ) { el.addEventListener( 'change', update ); }
	} );
	[ sbText, sbPhone, sbMessage ].forEach( function( el ) {
		if ( el ) { el.addEventListener( 'input', update ); }
	} );
	if ( sbMessage ) { sbMessage.addEventListener( 'change', update ); }

	/* ----------------------------------------------------------------
	   Copy to clipboard
	---------------------------------------------------------------- */
	if ( sbCopy ) {
		sbCopy.addEventListener( 'click', function() {
			var val = sbOut ? sbOut.value : '';
			if ( ! val ) { return; }
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( val ).then( flashCopied ).catch( fallbackCopy );
			} else {
				fallbackCopy();
			}
		} );
	}

	function fallbackCopy() {
		if ( sbOut ) {
			sbOut.select();
			document.execCommand( 'copy' );
			flashCopied();
		}
	}

	function flashCopied() {
		if ( ! sbNotice ) { return; }
		sbNotice.style.display = '';
		clearTimeout( sbCopy._t );
		sbCopy._t = setTimeout( function() { sbNotice.style.display = 'none'; }, 2500 );
	}

	/* ----------------------------------------------------------------
	   Quick presets
	---------------------------------------------------------------- */
	document.querySelectorAll( '.ocwahello-preset-btn' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var preset = btn.getAttribute( 'data-preset' );
			if ( sbAgent ) { sbAgent.value = ''; }
			if ( sbPhone ) { sbPhone.value = ''; }
			if ( preset === 'icon-only' ) {
				if ( sbText )    { sbText.value = ''; }
				if ( sbMessage ) { sbMessage.value = ''; }
				if ( sbIcon )    { sbIcon.checked = true; }
				if ( sbNewtab )  { sbNewtab.checked = false; }
			} else if ( preset === 'text-icon' ) {
				if ( sbText ) { sbText.value = defaultText || 'Chat on WhatsApp'; }
				if ( sbIcon ) { sbIcon.checked = true; }
			} else if ( preset === 'text-only' ) {
				if ( sbText ) { sbText.value = defaultText || 'Chat on WhatsApp'; }
				if ( sbIcon ) { sbIcon.checked = false; }
			}
			update();
		} );
	} );

	// Initial render.
	update();
} )();
