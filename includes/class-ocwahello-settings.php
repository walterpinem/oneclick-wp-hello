<?php
/**
 * Settings manager for OneClick WP Hello.
 *
 * Stores all plugin settings as a single serialised array under the
 * option key `ocwahello_settings`, replacing the 15 individual options
 * used in v0.1.0.  A one-time migration routine runs on activation /
 * first load and copies any existing legacy values into the new key so
 * that existing users lose nothing.
 *
 * Usage:
 *   $settings = OCWAHELLO_Settings::get_instance();
 *   $phone    = $settings->get( 'whatsapp_number' );
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Settings
 *
 * Singleton wrapper around the `ocwahello_settings` WP option array.
 */
class OCWAHELLO_Settings {

	/**
	 * WordPress option key for the consolidated settings array.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'ocwahello_settings';

	/**
	 * Migration flag option key.
	 * Set to '1' once the legacy-to-new migration has run.
	 * Set to '2' once the Batch 3-5 standalone migration has run.
	 *
	 * @var string
	 */
	const MIGRATED_KEY  = 'ocwahello_migrated_v1';
	const MIGRATED_KEY2 = 'ocwahello_migrated_v2';

	/**
	 * Map of legacy individual option keys → new array field names.
	 * Used during migration and as a reference for all known settings.
	 *
	 * @var array<string,string>
	 */
	const LEGACY_MAP = array(
		'wa_hello_whatsapp_number'          => 'whatsapp_number',
		'wa_hello_hide_button'              => 'hide_button',
		'wa_hello_shortcode_message'        => 'shortcode_message',
		'wa_hello_shortcode_text_button'    => 'shortcode_text_button',
		'wa_hello_shortcode_target'         => 'shortcode_target',
		'wa_hello_gdpr_status_enable'       => 'gdpr_status_enable',
		'wa_hello_gdpr_message'             => 'gdpr_message',
		'wa_hello_gdpr_privacy_page'        => 'gdpr_privacy_page',
		'wa_hello_floating_button'          => 'floating_button',
		'wa_hello_floating_button_position' => 'floating_button_position',
		'wa_hello_floating_message'         => 'floating_message',
		'wa_hello_floating_target'          => 'floating_target',
		'wa_hello_floating_tooltip_enable'  => 'floating_tooltip_enable',
		'wa_hello_floating_tooltip'         => 'floating_tooltip',
		'wa_hello_floating_hide_mobile'     => 'floating_hide_mobile',
	);

	/**
	 * Map of standalone wp_options keys (Batch 3–5) → settings array field names.
	 *
	 * These settings are saved by options.php into their own wp_options rows
	 * (because register_setting() was called with individual option names).
	 * load() reads them here so get() always returns the live saved value.
	 *
	 * @var array<string,string>
	 */
	const STANDALONE_MAP = array(
		// Share button (Batch 3).
		'ocwahello_share_button_enable'        => 'share_button_enable',
		'ocwahello_share_button_text'          => 'share_button_text',
		'ocwahello_share_message_template'     => 'share_message_template',
		'ocwahello_share_placement'            => 'share_placement',
		'ocwahello_share_post_types'           => 'share_post_types',
		'ocwahello_share_device_visibility'    => 'share_device_visibility',
		'ocwahello_share_target'               => 'share_target',
		'ocwahello_variables_enable'           => 'variables_enable',
		// Display rules (Batch 4).
		'ocwahello_display_mode'               => 'display_mode',
		'ocwahello_display_post_types'         => 'display_post_types',
		'ocwahello_display_specific_ids'       => 'display_specific_ids',
		'ocwahello_display_on_homepage'        => 'display_on_homepage',
		'ocwahello_display_on_archives'        => 'display_on_archives',
		// Appearance (Batch 5).
		'ocwahello_btn_bg_color'               => 'btn_bg_color',
		'ocwahello_btn_text_color'             => 'btn_text_color',
		'ocwahello_btn_hover_color'            => 'btn_hover_color',
		'ocwahello_btn_size'                   => 'btn_size',
		'ocwahello_btn_border_radius'          => 'btn_border_radius',
		'ocwahello_btn_pulse'                  => 'btn_pulse',
		'ocwahello_btn_pulse_seconds'          => 'btn_pulse_seconds',
		'ocwahello_btn_shadow'                 => 'btn_shadow',
		// Chat Teaser (Batch 5).
		'ocwahello_teaser_enable'              => 'teaser_enable',
		'ocwahello_teaser_message'             => 'teaser_message',
		'ocwahello_teaser_trigger'             => 'teaser_trigger',
		'ocwahello_teaser_delay'               => 'teaser_delay',
		'ocwahello_teaser_cookie_days'         => 'teaser_cookie_days',
		'ocwahello_teaser_mobile'              => 'teaser_mobile',
		'ocwahello_teaser_typing'              => 'teaser_typing',
		// Analytics (Batch 5).
		'ocwahello_analytics_enable'           => 'analytics_enable',
		'ocwahello_analytics_dashboard_widget' => 'analytics_dashboard_widget',
		'ocwahello_analytics_ga4_enable'       => 'analytics_ga4_enable',
		'ocwahello_analytics_ga4_event'        => 'analytics_ga4_event',
		'ocwahello_analytics_pixel_enable'     => 'analytics_pixel_enable',
		'ocwahello_analytics_pixel_event'      => 'analytics_pixel_event',
	);

	/**
	 * Default values for every setting.
	 *
	 * @var array<string,string|array>
	 */
	const DEFAULTS = array(
		// --- Contact button (legacy + v1.0.0) ---
		'whatsapp_number'                 => '',
		'hide_button'                     => '',
		'shortcode_message'               => '',
		'shortcode_text_button'           => '',
		'shortcode_target'                => '',
		'shortcode_align'                 => '',
		'gdpr_status_enable'              => '',
		'gdpr_message'                    => '',
		'gdpr_privacy_page'               => '',
		// --- Floating button ---
		'floating_button'                 => '',
		'floating_button_position'        => 'right',
		'floating_message'                => '',
		'floating_target'                 => '',
		'floating_tooltip_enable'         => '',
		'floating_tooltip'                => '',
		'floating_hide_mobile'            => '',
		// --- Share button (Batch 3) ---
		'share_button_enable'             => '',
		'share_button_text'               => '',
		'share_message_template'          => '{page_title} - {page_url}',
		'share_placement'                 => 'below',
		'share_post_types'                => array( 'post' ),
		'share_device_visibility'         => 'all',
		'share_target'                    => '_blank',
		'share_align'                     => '',
		// --- Dynamic variables (Batch 3) ---
		'variables_enable'                => 'yes',
		// --- Display rules (Batch 4) ---
		'display_mode'                    => 'everywhere',
		'display_post_types'              => array( 'post', 'page' ),
		'display_specific_ids'            => '',
		'display_on_homepage'             => 'yes',
		'display_on_archives'             => 'yes',
		// --- Appearance (Batch 5) ---
		'btn_bg_color'                    => '#25d366',
		'btn_text_color'                  => '#ffffff',
		'btn_hover_color'                 => '#21bd5b',
		'btn_size'                        => 'medium',
		'btn_border_radius'               => 'pill',
		'btn_pulse'                       => '',
		'btn_pulse_seconds'               => 5,
		'btn_bottom'                      => 0, // The usual place.
		'btn_shadow'                      => 'yes',
		'tooltip_bg_color'                => '#1a1a1a',
		'tooltip_text_color'              => '#ffffff',
		// --- Chat Teaser (Batch 5) ---
		'teaser_enable'                   => '',
		'teaser_message'                  => '',
		'teaser_trigger'                  => 'time',
		'teaser_delay'                    => 5,
		'teaser_cookie_days'              => 1,
		'teaser_mobile'                   => 'yes',
		'teaser_typing'                   => '',
		// --- Analytics ---
		'analytics_enable'                => '',
		'analytics_dashboard_widget'      => 'yes',
		'analytics_ga4_enable'            => '',
		'analytics_ga4_event_shortcode'   => 'whatsapp_shortcode_click',
		'analytics_ga4_event_floating'    => 'whatsapp_floating_click',
		'analytics_ga4_event_agent'       => 'whatsapp_agent_click',
		'analytics_ga4_event_share'       => 'whatsapp_share_click',
		'analytics_pixel_enable'          => '',
		'analytics_pixel_event_shortcode' => 'WhatsAppShortcodeClick',
		'analytics_pixel_event_floating'  => 'WhatsAppFloatingClick',
		'analytics_pixel_event_agent'     => 'WhatsAppAgentClick',
		'analytics_pixel_event_share'     => 'WhatsAppShareClick',
		// --- Availability / Business Hours ---
		'availability_enable'             => '',
		'availability_timezone'           => '',
		'availability_offline_behavior'   => 'normal',
		'availability_offline_message'    => '',
		'availability_status_dot'         => '',
		'availability_hours_enable'       => '',
		'availability_days'               => array( 'mon', 'tue', 'wed', 'thu', 'fri' ),
		'availability_open'               => '09:00',
		'availability_close'              => '17:00',
		// --- Style templates ---
		'floating_button_style'           => 'circle',
		'floating_button_label'           => 'Chat with us',
		'popup_style'                     => 'classic',
		// --- Shortcode button appearance (sc_*) ---
		'sc_bg_color'                     => '#25d366',
		'sc_text_color'                   => '#ffffff',
		'sc_hover_color'                  => '#21bd5b',
		'sc_size'                         => 'medium',
		'sc_icon'                         => 'yes', // WhatsApp's, see OCWAHELLO_Appearance::ICONS.
		'sc_icon_image'                   => 0,
		'sc_icon_position'                => 'before',
		'sc_icon_size'                    => 0, // Goes with the size of the button.
		'sc_border_radius'                => 'pill',
		'sc_shadow'                       => 'yes',
		// --- Share button appearance (share_bg_color etc. — distinct from share feature keys) ---
		'share_bg_color'                  => '#25d366',
		'share_text_color'                => '#ffffff',
		'share_hover_color'               => '#21bd5b',
		'share_size'                      => 'medium',
		'share_icon'                      => 'yes',
		'share_icon_image'                => 0,
		'share_icon_position'             => 'before',
		'share_icon_size'                 => 0,
		'share_border_radius'             => 'pill',
		'share_shadow'                    => 'yes',
		// --- Advanced ---
		'delete_on_uninstall'             => '',
	);

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * In-memory cache of the settings array.
	 *
	 * @var array<string,string>
	 */
	private $data = array();

	/**
	 * Private constructor — use get_instance().
	 */
	private function __construct() {
		$this->maybe_migrate();
		$this->maybe_migrate_v2();
		$this->load();
		add_action( 'switch_blog', array( $this, 'forget' ) );
	}

	/**
	 * On a network, another site has other settings. They are read when someone asks for one.
	 */
	public function forget() {
		$this->data = array();
	}

	/**
	 * Return the singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Force a reload of settings from the database.
	 * Called after a save so the same-request get() calls return fresh values.
	 */
	public function reload() {
		$this->load();
	}

	/**
	 * Load settings from the database into the in-memory cache.
	 *
	 * Reads the consolidated array first, then overlays legacy individual
	 * wp_options rows (the original 15 wa_hello_* keys) so that existing
	 * users' settings are always current.
	 *
	 * Batch 3-5 settings are now saved directly into the array by
	 * handle_tab_save(), so STANDALONE_MAP is no longer read here —
	 * reading it would overwrite freshly saved array values with stale
	 * standalone option rows.
	 */
	private function load() {
		// Start with the consolidated array (all settings).
		$saved      = get_option( self::OPTION_KEY, array() );
		$this->data = wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			self::DEFAULTS
		);

		// Overlay legacy individual options (wa_hello_* keys) so that
		// the original 15 settings are always current regardless of
		// whether the migration has run. One query for all, since WordPress 6.4.
		if ( function_exists( 'wp_prime_option_caches' ) ) {
			wp_prime_option_caches( array_keys( self::LEGACY_MAP ) );
		}
		foreach ( self::LEGACY_MAP as $legacy_key => $data_key ) {
			$value = get_option( $legacy_key, null );
			if ( null !== $value ) {
				$this->data[ $data_key ] = $value;
			}
		}
	}

	/**
	 * Get a single setting value.
	 *
	 * @param  string $key      Setting key (new-style, e.g. 'whatsapp_number').
	 * @param  mixed  $fallback Optional override default (falls back to DEFAULTS).
	 * @return mixed
	 */
	public function get( $key, $fallback = null ) {
		if ( ! $this->data ) {
			$this->load();
		}
		if ( array_key_exists( $key, $this->data ) ) {
			return $this->data[ $key ];
		}
		if ( null !== $fallback ) {
			return $fallback;
		}
		return isset( self::DEFAULTS[ $key ] ) ? self::DEFAULTS[ $key ] : '';
	}

	/**
	 * Update a single setting and persist to the database.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value New value.
	 */
	public function set( $key, $value ) {
		if ( ! $this->data ) {
			$this->load();
		}
		$this->data[ $key ] = $value;
		update_option( self::OPTION_KEY, $this->data );
	}

	/**
	 * Save a full array of settings at once (used by the admin form handler).
	 *
	 * @param array<string,mixed> $new_data Associative array of new-style keys → values.
	 */
	public function save( array $new_data ) {
		$this->data = wp_parse_args( $new_data, self::DEFAULTS );
		update_option( self::OPTION_KEY, $this->data );
	}

	/**
	 * Delete the options from 0.1.0, which load() puts on top of the settings array.
	 *
	 * @param string[]|null $keys Only those of these settings. Null deletes all.
	 */
	public static function delete_legacy( $keys = null ) {
		foreach ( self::LEGACY_MAP as $legacy_key => $key ) {
			if ( null === $keys || in_array( $key, $keys, true ) ) {
				delete_option( $legacy_key );
			}
		}
		self::get_instance()->reload();
	}

	/**
	 * Delete all plugin data from the database.
	 * Called on uninstall.
	 */
	public static function delete_all() {
		delete_option( self::OPTION_KEY );
		delete_option( self::MIGRATED_KEY );
		delete_option( self::MIGRATED_KEY2 );
		OCWAHELLO_Agents::delete_all();
		OCWAHELLO_Buttons::delete_all();
		OCWAHELLO_Analytics::delete_all();
		OCWAHELLO_Availability::delete_all();
		foreach ( array_keys( self::LEGACY_MAP ) as $legacy_key ) {
			delete_option( $legacy_key );
		}
		foreach ( array_keys( self::STANDALONE_MAP ) as $option_key ) {
			delete_option( $option_key );
		}
		// Remove rate-limit transients (analytics endpoint, keyed by IP hash).
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WordPress has no function for this.
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_ocwahello_rl_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_ocwahello_rl_' ) . '%'
			)
		);
	}

	// -----------------------------------------------------------------------
	// Migration
	// -----------------------------------------------------------------------

	/**
	 * One-time migration v1: copy legacy wa_hello_* options AND any previously
	 * saved standalone Batch 3-5 options into the consolidated array.
	 */
	private function maybe_migrate() {
		if ( get_option( self::MIGRATED_KEY ) ) {
			return;
		}

		$existing = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$migrated = array();

		// Migrate legacy wa_hello_* options.
		foreach ( self::LEGACY_MAP as $legacy_key => $new_key ) {
			$value = get_option( $legacy_key, null );
			if ( null !== $value ) {
				$migrated[ $new_key ] = $value;
			}
		}

		// Migrate any previously saved standalone Batch 3-5 options.
		foreach ( self::STANDALONE_MAP as $option_key => $data_key ) {
			$value = get_option( $option_key, null );
			if ( null !== $value ) {
				$migrated[ $data_key ] = $value;
			}
		}

		if ( ! empty( $migrated ) ) {
			$merged = array_merge( self::DEFAULTS, $existing, $migrated );
			update_option( self::OPTION_KEY, $merged );
		}

		update_option( self::MIGRATED_KEY, '1' );
	}

	/**
	 * One-time migration v2: pull any standalone Batch 3-5 options that were
	 * saved via the old options.php path into the consolidated array.
	 *
	 * This runs once on sites that already had v1 migration done but still
	 * have standalone option rows from the old save path.
	 */
	private function maybe_migrate_v2() {
		if ( get_option( self::MIGRATED_KEY2 ) ) {
			return;
		}

		$existing = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$migrated = array();
		foreach ( self::STANDALONE_MAP as $option_key => $data_key ) {
			$value = get_option( $option_key, null );
			if ( null !== $value ) {
				$migrated[ $data_key ] = $value;
			}
		}

		if ( ! empty( $migrated ) ) {
			// Standalone values win — they were explicitly saved by the user.
			$merged = array_merge( self::DEFAULTS, $existing, $migrated );
			update_option( self::OPTION_KEY, $merged );
		}

		update_option( self::MIGRATED_KEY2, '1' );
	}
}
