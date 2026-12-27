<?php
/**
 * Availability / Business Hours for OneClick WP Hello.
 *
 * Opening hours are for the whole site; agents can have hours of their own
 * (see OCWAHELLO_Agents).
 * This class is responsible for:
 *
 *  - Providing the unified JS config (timezone, offline behaviour,
 *    status dot, and per-agent shift data) that the frontend JS uses
 *    to filter the agent popup at runtime without an AJAX call.
 *  - Cleanup on uninstall (deletes the legacy schedule option if present).
 *
 * Global settings (stored in ocwahello_settings array):
 *   availability_enable           'yes' | ''    Follow opening hours and agents' hours
 *   availability_timezone         string        Name or offset; empty is the site's own
 *   availability_hours_enable     'yes' | ''    Opening hours for the whole site
 *   availability_days             array         e.g. ['mon','tue']
 *   availability_open, _close     string        HH:MM
 *   availability_offline_behavior string        'normal'|'badge'|'message'|'hide'
 *   availability_offline_message  string        Text shown when offline
 *   availability_status_dot       'yes' | ''    Show green/grey dot on button
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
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

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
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
	// Frontend config for JS
	// -----------------------------------------------------------------------

	/**
	 * Return the full availability config for JSON-encoding into wp_head.
	 *
	 * The visitor's browser decides who is there now, so a cached page is right too.
	 * An agent without hours of their own follows the opening hours.
	 *
	 * @return array
	 */
	public function get_schedule_for_js() {
		$zone    = $this->settings->get( 'availability_timezone' );
		$message = $this->settings->get( 'availability_offline_message' );
		return array(
			'enable'          => 'yes' === $this->settings->get( 'availability_enable' ),
			'timezone'        => $zone ? $zone : wp_timezone_string(),
			'hours'           => array(
				'enable' => 'yes' === $this->settings->get( 'availability_hours_enable' ),
				'days'   => $this->settings->get( 'availability_days' ),
				'open'   => $this->settings->get( 'availability_open' ),
				'close'  => $this->settings->get( 'availability_close' ),
			),
			'offlineBehavior' => $this->settings->get( 'availability_offline_behavior', 'normal' ),
			'offlineMessage'  => $message ? $message : __( 'Away right now.', 'oneclick-whatsapp-hello' ),
			'offlineLabel'    => __( 'offline', 'oneclick-whatsapp-hello' ),
			'away'            => __( 'Away right now.', 'oneclick-whatsapp-hello' ),
			/* translators: %s: weekday and time, such as Monday 9:00 AM */
			'back'            => __( 'Away right now. Back on %s.', 'oneclick-whatsapp-hello' ),
			'statusDot'       => 'yes' === $this->settings->get( 'availability_status_dot' ),
			'agents'          => OCWAHELLO_Agents::get_agents_for_js(),
		);
	}
}
