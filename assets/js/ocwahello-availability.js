/**
 * OneClick WP Hello: opening hours and agents' hours.
 *
 * Reads window.ocwahelloAvailability (printed by PHP in wp_head) and decides in the
 * visitor's browser, so that a cached page is right too. Agents who are away leave the
 * list. When nobody is there, the list keeps everyone and the chosen offline behaviour applies.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	var cfg = window.ocwahelloAvailability || {};
	if ( ! cfg.enable ) { return; }

	var DAYS = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ];

	/**
	 * Is it open now? Hours past midnight belong to the day they began on.
	 *
	 * @param {string[]} days  e.g. [ 'mon', 'tue' ]
	 * @param {string}   open  HH:MM
	 * @param {string}   close HH:MM
	 * @return {boolean}
	 */
	function isOpen( days, open, close ) {
		var now       = window.ocwahelloNow( cfg.timezone );
		var time      = now.toISOString().slice( 11, 16 );
		var today     = days.indexOf( DAYS[ now.getUTCDay() ] ) !== -1;
		var yesterday = days.indexOf( DAYS[ ( now.getUTCDay() + 6 ) % 7 ] ) !== -1;

		if ( open < close ) {
			return today && time >= open && time < close;
		}
		return ( today && time >= open ) || ( yesterday && time < close );
	}

	/** Is an agent, or the main number (no agent), there now? */
	function isOnline( agent ) {
		if ( agent && agent.shiftEnable ) {
			return isOpen( agent.shiftDays, agent.shiftOpen, agent.shiftClose );
		}
		return ! cfg.hours.enable || isOpen( cfg.hours.days, cfg.hours.open, cfg.hours.close );
	}

	function add( parent, className, text ) {
		var el = document.createElement( 'span' );
		el.className   = className;
		el.textContent = text || '';
		parent.appendChild( el );
		return el;
	}

	/** Show the offline message above the button, wherever the button is. */
	function showMessage( wrap, button ) {
		if ( ! cfg.offlineMessage ) { return; }
		var rect = button.getBoundingClientRect();
		var left = !! button.style.left;
		var msg  = add( wrap, 'ocwahello-offline-message' + ( left ? ' ocwahello-offline-message--left' : '' ), cfg.offlineMessage );
		msg.style.bottom = ( window.innerHeight - rect.top + 10 ) + 'px';
		if ( left ) {
			msg.style.left = rect.left + 'px';
		} else {
			msg.style.right = ( document.documentElement.clientWidth - rect.right ) + 'px';
		}
	}

	function run() {
		var wrap   = document.querySelector( '.ocwahello-floating-wrap' );
		var button = wrap && wrap.querySelector( '.floating_button' );
		if ( ! button ) { return; }

		var items = Array.prototype.slice.call( wrap.querySelectorAll( '.ocwahello-agent-item' ) );
		var here  = items.filter( function ( li ) {
			return isOnline( cfg.agents[ li.getAttribute( 'data-agent-index' ) ] );
		} );
		var online = items.length ? here.length > 0 : isOnline( cfg.agents[ 0 ] );

		if ( online ) {
			items.forEach( function ( li ) {
				li.hidden = here.indexOf( li ) === -1;
			} );
		}
		if ( 1 === here.length ) {
			// ocwahello-agents.js opens this agent's link straight away: there is no list to announce.
			button.removeAttribute( 'aria-expanded' );
			button.removeAttribute( 'aria-controls' );
		}

		if ( cfg.statusDot ) {
			add( button, 'ocwahello-status-dot ocwahello-status-dot--' + ( online ? 'online' : 'offline' ) );
		}
		if ( online ) { return; }

		// An invitation to chat would mislead now.
		var teaser = document.getElementById( 'ocwahello-teaser' );
		if ( teaser ) { teaser.remove(); }

		if ( 'hide' === cfg.offlineBehavior ) {
			wrap.style.display = 'none';
		} else if ( 'badge' === cfg.offlineBehavior ) {
			add( button, 'ocwahello-offline-badge', cfg.offlineLabel );
		} else if ( 'message' === cfg.offlineBehavior ) {
			showMessage( wrap, button );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();
