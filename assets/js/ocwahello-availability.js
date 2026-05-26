/**
 * OneClick WP Hello — Availability / Shift Scheduling
 *
 * Reads window.ocwahelloAvailability (output by PHP in wp_head) and
 * determines which agents are currently on shift using the configured
 * timezone.  Filters the agent popup to show only on-shift agents.
 * When no agents are on shift, applies the configured offline behaviour.
 *
 * Works for both the multi-agent popup and the single-agent direct-link
 * floating button.  No AJAX — all logic runs client-side.
 *
 * @package OneClick_WP_Hello
 */
( function () {
	'use strict';

	var cfg = window.ocwahelloAvailability || {};
	if ( ! cfg.enable ) { return; }

	var timezone        = cfg.timezone        || 'UTC';
	var offlineBehavior = cfg.offlineBehavior || 'normal';
	var offlineMessage  = cfg.offlineMessage  || '';
	var showStatusDot   = !! cfg.statusDot;
	var agentsCfg       = Array.isArray( cfg.agents ) ? cfg.agents : [];

	/** Map JS weekday index (Sun = 0) → short key. */
	var dayKeys = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ];

	// -----------------------------------------------------------------------
	// Timezone-aware current time
	// -----------------------------------------------------------------------

	/**
	 * Return the current { day:'mon', time:'HH:MM' } in the configured timezone.
	 * Falls back to local time when Intl.DateTimeFormat is unavailable.
	 *
	 * @return {{ day: string, time: string }}
	 */
	function getNowInTz() {
		try {
			var parts = {};
			new Intl.DateTimeFormat( 'en-US', {
				timeZone: timezone,
				weekday:  'short',
				hour:     '2-digit',
				minute:   '2-digit',
				hour12:   false,
			} ).formatToParts( new Date() ).forEach( function ( p ) {
				parts[ p.type ] = p.value;
			} );
			var dayMap = {
				Sun: 'sun', Mon: 'mon', Tue: 'tue', Wed: 'wed',
				Thu: 'thu', Fri: 'fri', Sat: 'sat',
			};
			var hour   = parts.hour   || '00';
			var minute = parts.minute || '00';
			if ( '24' === hour ) { hour = '00'; } // Some envs return '24' for midnight.
			return { day: dayMap[ parts.weekday ] || '', time: hour + ':' + minute };
		} catch ( e ) {
			var d = new Date();
			return {
				day:  dayKeys[ d.getDay() ],
				time: String( d.getHours() ).padStart( 2, '0' ) + ':' +
				      String( d.getMinutes() ).padStart( 2, '0' ),
			};
		}
	}

	// -----------------------------------------------------------------------
	// Per-agent shift check
	// -----------------------------------------------------------------------

	/**
	 * Return true if the given agent is currently on shift.
	 * An agent with shiftEnable = false is always considered on shift.
	 *
	 * @param  {{ shiftEnable:boolean, shiftDays:string[], shiftOpen:string, shiftClose:string }} agent
	 * @param  {{ day:string, time:string }} now
	 * @return {boolean}
	 */
	function isAgentOnShift( agent, now ) {
		if ( ! agent.shiftEnable ) { return true; } // Always available.
		if ( agent.shiftDays.indexOf( now.day ) === -1 ) { return false; }
		return now.time >= agent.shiftOpen && now.time < agent.shiftClose;
	}

	// -----------------------------------------------------------------------
	// Status dot
	// -----------------------------------------------------------------------

	/**
	 * Add a coloured status dot to the floating trigger button.
	 *
	 * @param {boolean} online
	 */
	function applyStatusDot( online ) {
		if ( ! showStatusDot ) { return; }
		var btn = document.querySelector( '.floating_button' );
		if ( ! btn || btn.querySelector( '.ocwahello-status-dot' ) ) { return; }
		var dot = document.createElement( 'span' );
		dot.className = 'ocwahello-status-dot ' +
			( online ? 'ocwahello-status-dot--online' : 'ocwahello-status-dot--offline' );
		btn.appendChild( dot );
	}

	// -----------------------------------------------------------------------
	// Teaser suppression
	// -----------------------------------------------------------------------

	/**
	 * Hide the chat teaser bubble when all agents are offline.
	 * Showing an invitation to chat when no one is available is misleading,
	 * and it would overlap the offline message bubble.
	 */
	function suppressTeaser() {
		var teaser = document.getElementById( 'ocwahello-teaser' );
		if ( ! teaser ) { return; }
		// Set hidden attribute AND inline display:none.
		// The teaser's own reveal() only calls removeAttribute('hidden') — it never
		// clears inline styles — so the element stays invisible even if reveal() fires
		// after us (timing race between the two DOMContentLoaded handlers).
		teaser.setAttribute( 'hidden', '' );
		teaser.style.display = 'none';
	}

	// -----------------------------------------------------------------------
	// Offline behaviour
	// -----------------------------------------------------------------------

	/**
	 * Apply the configured offline behaviour to the floating button wrapper.
	 */
	function applyOfflineBehavior() {
		var wrap = document.getElementById( 'ocwahello-agents-wrap' ) ||
		           document.querySelector( '.ocwahello-floating-wrap' );
		if ( ! wrap ) { return; }

		switch ( offlineBehavior ) {

			case 'hide':
				wrap.style.display = 'none';
				break;

			case 'badge':
				var btn = wrap.querySelector( '.floating_button' );
				if ( btn && ! btn.querySelector( '.ocwahello-offline-badge' ) ) {
					var badge = document.createElement( 'span' );
					badge.className   = 'ocwahello-offline-badge';
					badge.textContent = 'offline';
					btn.appendChild( badge );
				}
				break;

			case 'message':
				if ( offlineMessage && ! wrap.querySelector( '.ocwahello-offline-message' ) ) {
					var floatBtn = wrap.querySelector( '.floating_button' );
					if ( ! floatBtn ) { break; }

					var rect   = floatBtn.getBoundingClientRect();
					// Detect left-positioned button from its inline style.
					var isLeft = !! ( floatBtn.style.left && '' !== floatBtn.style.left && 'auto' !== floatBtn.style.left );

					var msg = document.createElement( 'div' );
					msg.className   = 'ocwahello-offline-message';
					msg.textContent = offlineMessage;

					// The floating button is position:fixed so the wrap has no usable
					// height. Compute the message position directly from the button's
					// viewport rect so it appears above the button regardless of
					// parent positioning.
					msg.style.position = 'fixed';
					msg.style.bottom   = ( window.innerHeight - rect.top + 10 ) + 'px';
					if ( isLeft ) {
						msg.style.left  = rect.left + 'px';
						msg.style.right = 'auto';
						msg.classList.add( 'ocwahello-offline-message--left' );
					} else {
						msg.style.right = ( window.innerWidth - rect.right ) + 'px';
						msg.style.left  = 'auto';
					}

					wrap.appendChild( msg );
				}
				break;

			// 'normal': button stays as-is — no action.
		}
	}

	// -----------------------------------------------------------------------
	// Main
	// -----------------------------------------------------------------------

	function run() {
		var now = getNowInTz();

		// ---- Multi-agent popup mode ----------------------------------------
		// PHP renders ALL active agents; we hide the ones that are off-shift.
		var agentItems = document.querySelectorAll( '.ocwahello-agent-item[data-agent-index]' );

		if ( agentItems.length > 0 ) {
			var onlineCount = 0;
			var lastOnlineItem = null;

			agentItems.forEach( function ( li ) {
				var idx      = parseInt( li.getAttribute( 'data-agent-index' ), 10 );
				var agentCfg = agentsCfg[ idx ] !== undefined ? agentsCfg[ idx ] : null;
				var online   = agentCfg ? isAgentOnShift( agentCfg, now ) : true;

				if ( online ) {
					onlineCount++;
					lastOnlineItem = li;
				} else {
					li.style.display = 'none';
				}
			} );

			applyStatusDot( onlineCount > 0 );

			if ( onlineCount === 0 ) {
				suppressTeaser();
				applyOfflineBehavior();

				// Disable the popup — no agents are available to show.
				// Hide the popup element so it can never be opened.
				var offlinePopup = document.getElementById( 'ocwahello-agents-popup' );
				if ( offlinePopup ) { offlinePopup.style.display = 'none'; }

				// Strip the trigger's popup event listeners by replacing it with
				// a clone (same technique used for the single-agent case below).
				var offlineTrigger = document.querySelector( '.ocwahello-agents-trigger' );
				if ( offlineTrigger && offlineTrigger.parentNode ) {
					var offlineClone = offlineTrigger.cloneNode( true );
					offlineClone.setAttribute( 'aria-expanded', 'false' );
					offlineClone.removeAttribute( 'aria-controls' );
					offlineTrigger.parentNode.replaceChild( offlineClone, offlineTrigger );
				}

				return;
			}

			// When exactly one agent is on shift, convert the popup trigger
			// into a direct WhatsApp link — skip the selection step.
			if ( onlineCount === 1 && lastOnlineItem ) {
				var directUrl = lastOnlineItem.getAttribute( 'data-agent-url' );
				var trigger   = document.querySelector( '.ocwahello-agents-trigger' );
				if ( trigger && directUrl ) {
					// Remove existing click listener (replace element clone trick).
					var clone = trigger.cloneNode( true );
					trigger.parentNode.replaceChild( clone, trigger );
					clone.addEventListener( 'click', function ( e ) {
						e.stopPropagation();
						window.open( directUrl, '_blank', 'noopener,noreferrer' );
					} );
					// Hide the popup so it cannot be opened via keyboard.
					var popup = document.getElementById( 'ocwahello-agents-popup' );
					if ( popup ) { popup.style.display = 'none'; }
				}
			}

			return;
		}

		// ---- Single-agent direct-link mode ---------------------------------
		// The <a class="floating_button"> has data-agent-index="0".
		var directBtn = document.querySelector( '.floating_button[data-agent-index]' );

		if ( directBtn ) {
			var idx      = parseInt( directBtn.getAttribute( 'data-agent-index' ), 10 );
			var agentCfg = agentsCfg[ idx ] !== undefined ? agentsCfg[ idx ] : null;
			var online   = agentCfg ? isAgentOnShift( agentCfg, now ) : true;
			applyStatusDot( online );
			if ( ! online ) {
				suppressTeaser();
				applyOfflineBehavior();
			}
			return;
		}

		// ---- Default number mode (no agents configured) --------------------
		// No shift data — always treat as online; still render status dot if wanted.
		applyStatusDot( true );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}

} )();
