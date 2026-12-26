/**
 * OneClick WP Hello: opening hours and agents' hours.
 *
 * Reads window.ocwahelloAvailability (printed by PHP in wp_head) and decides in the
 * visitor's browser, so that a cached page is right too. Agents who are away leave the
 * list. When nobody is there, the list keeps everyone and the chosen offline behaviour applies:
 * one for the floating button, and one for each saved button.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	const cfg = window.ocwahelloAvailability || {};
	if ( ! cfg.enable ) {
		return;
	}

	const DAYS = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ];

	/**
	 * Is it open now? Hours past midnight belong to the day they began on.
	 *
	 * @param {string[]} days  e.g. [ 'mon', 'tue' ]
	 * @param {string}   open  HH:MM
	 * @param {string}   close HH:MM
	 * @return {boolean} Open.
	 */
	function isOpen( days, open, close ) {
		const now = window.ocwahelloNow( cfg.timezone );
		const time = now.toISOString().slice( 11, 16 );
		const today = days.indexOf( DAYS[ now.getUTCDay() ] ) !== -1;
		const yesterday =
			days.indexOf( DAYS[ ( now.getUTCDay() + 6 ) % 7 ] ) !== -1;

		if ( open < close ) {
			return today && time >= open && time < close;
		}
		return ( today && time >= open ) || ( yesterday && time < close );
	}

	/**
	 * Hours of an agent, or of the main number (no agent). Null: always there.
	 *
	 * @param {Object} [agent] From cfg.agents.
	 */
	function hoursOf( agent ) {
		if ( agent && agent.shiftEnable ) {
			return {
				days: agent.shiftDays,
				open: agent.shiftOpen,
				close: agent.shiftClose,
			};
		}
		// No cfg.hours: a page that a cache kept from version 1.0.0.
		return cfg.hours && cfg.hours.enable ? cfg.hours : null;
	}

	/**
	 * Is an agent, or the main number (no agent), there now?
	 *
	 * @param {Object} [agent] From cfg.agents.
	 */
	function isOnline( agent ) {
		const hours = hoursOf( agent );
		return ! hours || isOpen( hours.days, hours.open, hours.close );
	}

	/**
	 * How long until someone who is away is back? In milliseconds, Infinity without a working day.
	 *
	 * shortcut: an hour off when the clocks change in between, count in the zone itself if that ever matters.
	 *
	 * @param {Object} [agent] From cfg.agents.
	 */
	function wait( agent ) {
		const now = window.ocwahelloNow( cfg.timezone );
		const hours = hoursOf( agent );
		for ( let i = 0; i < 8; i++ ) {
			const start = new Date(
				new Date( now.getTime() + i * 864e5 )
					.toISOString()
					.slice( 0, 11 ) +
					hours.open +
					':00.000Z'
			);
			if (
				start > now &&
				hours.days.indexOf( DAYS[ start.getUTCDay() ] ) !== -1
			) {
				return start - now;
			}
		}
		return Infinity;
	}

	/**
	 * Say when the first of these agents is back, in the language of the page and the time zone of the visitor.
	 *
	 * @param {Object[]} agents From cfg.agents.
	 */
	function backText( agents ) {
		const ms = Math.min.apply( null, agents.map( wait ) );
		return ms === Infinity
			? cfg.away
			: cfg.back.replace(
					'%s',
					new Date( Date.now() + ms ).toLocaleString(
						document.documentElement.lang || [],
						{ weekday: 'long', hour: 'numeric', minute: '2-digit' }
					)
			  );
	}

	function add( parent, className, text ) {
		const el = document.createElement( 'span' );
		el.className = className;
		el.textContent = text || '';
		parent.appendChild( el );
		return el;
	}

	/**
	 * The agent that a list item or a link stands for.
	 *
	 * @param {HTMLElement} el Item or link.
	 */
	function agentOf( el ) {
		return cfg.agents[ el.getAttribute( 'data-agent-index' ) ];
	}

	/**
	 * Take the agents who are away off the list of a button. Returns whether anyone is there.
	 *
	 * @param {HTMLElement} wrap     Around the button and its list.
	 * @param {HTMLElement} button   Button.
	 * @param {Object}      [single] Who answers when there is no list.
	 */
	function check( wrap, button, single ) {
		const items = Array.prototype.slice.call(
			wrap.querySelectorAll( '.ocwahello-agent-item' )
		);
		const here = items.filter( function ( li ) {
			return isOnline( agentOf( li ) );
		} );
		const online = items.length ? here.length > 0 : isOnline( single );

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
		return online;
	}

	/**
	 * A saved button.
	 *
	 * @param {HTMLElement} wrap Around the button and its list.
	 */
	function runSaved( wrap ) {
		const button = wrap.querySelector( '.ocwahello-agents-trigger, a' );
		const behavior = wrap.getAttribute( 'data-ocwahello-offline' );
		if ( check( wrap, button, agentOf( button ) ) || 'show' === behavior ) {
			return;
		}

		if ( 'hide' === behavior ) {
			wrap.style.display = 'none';
		} else {
			const items = Array.prototype.slice.call(
				wrap.querySelectorAll( '.ocwahello-agent-item' )
			);
			add(
				wrap,
				'ocwahello-offline-note',
				backText( ( items.length ? items : [ button ] ).map( agentOf ) )
			);
		}
	}

	function run() {
		Array.prototype.forEach.call(
			document.querySelectorAll( '[data-ocwahello-offline]' ),
			runSaved
		);

		const wrap = document.querySelector( '.ocwahello-floating-wrap' );
		const button = wrap && wrap.querySelector( '.floating_button' );
		if ( ! button ) {
			return;
		}

		const online = check( wrap, button, cfg.agents[ 0 ] );
		if ( cfg.statusDot ) {
			add(
				button,
				'ocwahello-status-dot ocwahello-status-dot--' +
					( online ? 'online' : 'offline' )
			);
		}
		if ( online ) {
			return;
		}

		// An invitation to chat would mislead now.
		const teaser = document.getElementById( 'ocwahello-teaser' );
		if ( teaser ) {
			teaser.remove();
		}

		// Its label hides the dot and the badge from screen readers.
		if ( cfg.statusDot || 'badge' === cfg.offlineBehavior ) {
			button.setAttribute(
				'aria-label',
				button.getAttribute( 'aria-label' ) + ', ' + cfg.offlineLabel
			);
		}

		if ( 'hide' === cfg.offlineBehavior ) {
			wrap.style.display = 'none';
		} else if ( 'badge' === cfg.offlineBehavior ) {
			add( button, 'ocwahello-offline-badge', cfg.offlineLabel );
		} else if ( 'message' === cfg.offlineBehavior && cfg.offlineMessage ) {
			add(
				wrap,
				'ocwahello-offline-message' +
					( button.style.left
						? ' ocwahello-offline-message--left'
						: '' ),
				cfg.offlineMessage
			);
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();
