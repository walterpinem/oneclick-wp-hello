/**
 * Tooltip of the click report: follows the pointer, and the arrow keys once the chart has the focus.
 * Its texts come from the table under "Show the numbers".
 *
 * @package OneClick_WP_Hello
 * @since   1.1.0
 */
( function () {
	'use strict';

	const plot = document.querySelector( '.owh-chart__plot' );
	if ( ! plot ) {
		return;
	}

	const rows = Array.from(
		document.querySelectorAll( '.owh-report__numbers tbody tr' )
	);
	let at = rows.length - 1;
	const hair = document.createElement( 'i' );
	const tip = document.createElement( 'div' );
	hair.className = 'owh-chart__hair';
	tip.className = 'owh-chart__tip';
	hair.hidden = tip.hidden = true;
	plot.append( hair, tip );
	// A screen reader sends the arrow keys to a slider, and reads out its value.
	plot.tabIndex = 0;
	plot.setAttribute( 'role', 'slider' );
	plot.setAttribute( 'aria-valuemin', 1 );
	plot.setAttribute( 'aria-valuemax', rows.length );

	/**
	 * Go to a day or week and write its texts.
	 *
	 * @param {number} i Row.
	 */
	function go( i ) {
		at = Math.max( 0, Math.min( rows.length - 1, i ) );
		const row = rows[ at ];
		const texts = [
			row.dataset.clicks,
			row.cells[ 0 ].textContent,
			row.dataset.before,
		].filter( Boolean );
		tip.replaceChildren.apply(
			tip,
			texts.map( function ( text, n ) {
				const el = document.createElement( n ? 'span' : 'b' );
				el.textContent = text;
				return el;
			} )
		);
		plot.setAttribute( 'aria-valuenow', at + 1 );
		plot.setAttribute( 'aria-valuetext', texts.join( ', ' ) );
	}
	go( at );

	function show( i ) {
		go( i );
		const x = Number( rows[ at ].dataset.x );
		hair.hidden = tip.hidden = false;
		hair.style.left = x + '%';
		// Beside the line, on the side with more room, and never past the edge of the chart.
		const line = ( plot.offsetWidth * x ) / 100;
		tip.style.left =
			Math.max(
				0,
				Math.min(
					plot.offsetWidth - tip.offsetWidth,
					x > 50 ? line - tip.offsetWidth - 12 : line + 12
				)
			) + 'px';
	}
	function hide() {
		hair.hidden = tip.hidden = true;
	}

	function point( e ) {
		const box = plot.getBoundingClientRect(),
			x = ( ( e.clientX - box.left ) / box.width ) * 100;
		show(
			rows.reduce( function ( best, row, i ) {
				return Math.abs( row.dataset.x - x ) <
					Math.abs( rows[ best ].dataset.x - x )
					? i
					: best;
			}, 0 )
		);
	}
	plot.addEventListener( 'pointerdown', point );
	plot.addEventListener( 'pointermove', point );
	// After a tap it stays until a tap somewhere else.
	plot.addEventListener( 'pointerleave', function ( e ) {
		if ( 'touch' !== e.pointerType ) {
			hide();
		}
	} );
	document.addEventListener( 'pointerdown', function ( e ) {
		if ( ! plot.contains( e.target ) ) {
			hide();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			hide();
		}
	} );
	plot.addEventListener( 'focus', function () {
		show( at );
	} );
	plot.addEventListener( 'blur', hide );
	plot.addEventListener( 'keydown', function ( e ) {
		const to = {
			ArrowLeft: at - 1,
			ArrowRight: at + 1,
			Home: 0,
			End: rows.length - 1,
		}[ e.key ];
		if ( undefined !== to ) {
			e.preventDefault();
			show( to );
		}
	} );
} )();
