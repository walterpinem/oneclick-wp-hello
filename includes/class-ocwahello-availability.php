<?php
/**
 * Availability / Business Hours for OneClick WP Hello.
 *
 * Shift schedules are configured per agent (see OCWAHELLO_Agents).
 * This class is responsible for:
 *
 *  - Providing the unified JS config (timezone, offline behaviour,
 *    status dot, and per-agent shift data) that the frontend JS uses
 *    to filter the agent popup at runtime without an AJAX call.
 *  - A server-side is_online() helper for contexts that need a PHP
 *    answer (e.g. admin notices, REST endpoints).
 *  - Cleanup on uninstall (deletes the legacy schedule option if present).
 *
 * Global settings (stored in ocwahello_settings array):
 *   availability_enable           'yes' | ''    Enable shift scheduling
 *   availability_timezone         string        IANA timezone string
 *   availability_offline_behavior string        'normal'|'badge'|'message'|'hide'
 *   availability_offline_message  string        Text shown when offline
 *   availability_status_dot       'yes' | ''    Show green/grey dot on button
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.me
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Availability
 */
class OCWAHELLO_Availability {

	/** @var OCWAHELLO_Settings */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;
	}

	// -----------------------------------------------------------------------
	// Cleanup
	// -----------------------------------------------------------------------

	/**
	 * Delete availability-related options. Called on uninstall.
	 * Also removes the legacy per-day schedule option if present.
	 */
	public static function delete_all() {
		delete_option( 'ocwahello_availability_schedule' ); // Legacy — safe no-op if absent.
	}

	// -----------------------------------------------------------------------
	// Online status check (PHP-side)
	// -----------------------------------------------------------------------

	/**
	 * Determine whether we are currently "online" based on agent shift schedules.
	 *
	 * Returns true (online) when:
	 *  - Shift scheduling is disabled globally, OR
	 *  - At least one active agent has no shift (always available), OR
	 *  - At least one active agent's shift covers the current day and time.
	 *
	 * @return bool
	 */
	public function is_online() {
		if ( 'yes' !== $this->settings->get( 'availability_enable' ) ) {
			return true;
		}

		$tz_string = $this->settings->get( 'availability_timezone', wp_timezone_string() );
		try {
			$tz  = new DateTimeZone( $tz_string );
			$now = new DateTime( 'now', $tz );
		} catch ( Exception $e ) {
			return true; // Invalid timezone — fail open.
		}

		$day_map = array(
			'Monday'    => 'mon',
			'Tuesday'   => 'tue',
			'Wednesday' => 'wed',
			'Thursday'  => 'thu',
			'Friday'    => 'fri',
			'Saturday'  => 'sat',
			'Sunday'    => 'sun',
		);
		$today   = isset( $day_map[ $now->format( 'l' ) ] ) ? $day_map[ $now->format( 'l' ) ] : '';
		$current = $now->format( 'H:i' );

		foreach ( OCWAHELLO_Agents::get_active() as $agent ) {
			// Agent with no shift → always online.
			if ( 'yes' !== ( $agent['shift_enable'] ?? '' ) ) {
				return true;
			}
			// Agent with shift → check day and time.
			$days = $agent['shift_days'] ?? array();
			if ( in_array( $today, $days, true ) ) {
				$open  = $agent['shift_open']  ?? '09:00';
				$close = $agent['shift_close'] ?? '17:00';
				if ( $current >= $open && $current < $close ) {
					return true;
				}
			}
		}

		return false;
	}

	// -----------------------------------------------------------------------
	// Frontend config for JS
	// -----------------------------------------------------------------------

	/**
	 * Return the full availability config for JSON-encoding into wp_head.
	 *
	 * The JS reads this to:
	 *  1. Determine which agents are currently on shift (client-side, correct timezone).
	 *  2. Filter the popup to show only on-shift agents.
	 *  3. Apply offline behaviour when no agents are on shift.
	 *  4. Render the status dot.
	 *
	 * @return array
	 */
	public function get_schedule_for_js() {
		return array(
			'enable'          => 'yes' === $this->settings->get( 'availability_enable' ),
			'timezone'        => $this->settings->get( 'availability_timezone', wp_timezone_string() ),
			'offlineBehavior' => $this->settings->get( 'availability_offline_behavior', 'normal' ),
			'offlineMessage'  => $this->settings->get( 'availability_offline_message', '' ),
			'statusDot'       => 'yes' === $this->settings->get( 'availability_status_dot' ),
			'agents'          => OCWAHELLO_Agents::get_agents_for_js(),
		);
	}
}
