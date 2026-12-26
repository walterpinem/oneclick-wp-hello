<?php
/**
 * Import / Export settings for OneClick WP Hello.
 *
 * Provides:
 *  - Export: download all plugin settings + agents as a JSON file
 *  - Import: upload a JSON file to restore settings
 *  - Reset:  restore all settings to plugin defaults (with confirmation)
 *
 * All actions are nonce-protected and capability-checked.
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
 * Class OCWAHELLO_ImportExport
 */
class OCWAHELLO_ImportExport {

	/** @var OCWAHELLO_Settings */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;
		add_action( 'admin_init', array( $this, 'handle_export' ) );
		add_action( 'admin_init', array( $this, 'handle_import' ) );
		add_action( 'admin_init', array( $this, 'handle_reset' ) );
	}

	// -----------------------------------------------------------------------
	// Export
	// -----------------------------------------------------------------------

	/**
	 * Handle the export download request.
	 * Triggered by a form POST with action=ocwahello_export.
	 */
	public function handle_export() {
		if ( ! isset( $_POST['ocwahello_export_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['ocwahello_export_nonce'] ), 'ocwahello_export' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$keys   = array_keys( OCWAHELLO_Settings::DEFAULTS );
		$export = array(
			'plugin'   => 'oneclick-wp-hello',
			'version'  => OCWAHELLO_VERSION,
			'exported' => gmdate( 'Y-m-d H:i:s' ),
			'site'     => home_url(),
			'settings' => array_combine( $keys, array_map( array( $this->settings, 'get' ), $keys ) ),
			'agents'   => OCWAHELLO_Agents::get_all(),
			'buttons'  => array_values( OCWAHELLO_Buttons::get_all() ),
		);

		$filename = 'ocwahello-settings-' . gmdate( 'Y-m-d' ) . '.json';

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	// -----------------------------------------------------------------------
	// Import
	// -----------------------------------------------------------------------

	/**
	 * Handle the import upload request.
	 * Triggered by a form POST with action=ocwahello_import.
	 */
	public function handle_import() {
		if ( ! isset( $_POST['ocwahello_import_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['ocwahello_import_nonce'] ), 'ocwahello_import' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'oneclick-whatsapp-hello' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'oneclick-whatsapp-hello' ) );
		}

		if ( empty( $_FILES['ocwahello_import_file']['tmp_name'] ) ) {
			add_settings_error( 'ocwahello_import', 'no_file', esc_html__( 'No file selected.', 'oneclick-whatsapp-hello' ), 'error' );
			set_transient( 'settings_errors', get_settings_errors(), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=import_error' ) );
			exit;
		}

		// WordPress's own list of file types has no json, so look at the name.
		$name = sanitize_file_name( wp_unslash( $_FILES['ocwahello_import_file']['name'] ?? '' ) );
		if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			add_settings_error( 'ocwahello_import', 'bad_type', esc_html__( 'Invalid file type. Please upload a .json file.', 'oneclick-whatsapp-hello' ), 'error' );
			set_transient( 'settings_errors', get_settings_errors(), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=import_error' ) );
			exit;
		}

		// Read and decode — validate JSON is well-formed.
		$raw  = file_get_contents( $_FILES['ocwahello_import_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( $raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			add_settings_error( 'ocwahello_import', 'bad_json', esc_html__( 'The file could not be parsed. Please upload a valid JSON file exported from OneClick WP Hello.', 'oneclick-whatsapp-hello' ), 'error' );
			set_transient( 'settings_errors', get_settings_errors(), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=import_error' ) );
			exit;
		}

		if ( empty( $data['plugin'] ) || 'oneclick-wp-hello' !== $data['plugin'] ) {
			add_settings_error( 'ocwahello_import', 'bad_data', esc_html__( 'Invalid settings file. Please use a file exported from OneClick WP Hello.', 'oneclick-whatsapp-hello' ), 'error' );
			set_transient( 'settings_errors', get_settings_errors(), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=import_error' ) );
			exit;
		}

		$same_site = home_url() === ( $data['site'] ?? home_url() ); // Elsewhere the number of an image means another picture.

		// Import settings: only known keys, cleaned as when a tab is saved. Missing ones get their default.
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$clean = OCWAHELLO_Settings::DEFAULTS;
			foreach ( array_intersect_key( $data['settings'], $clean ) as $key => $value ) {
				$clean[ $key ] = ocwahello_sanitize_setting( $key, $value );
			}
			$this->settings->save(
				array_merge(
					$clean,
					$same_site ? array() : array(
						'sc_icon_image'    => 0,
						'share_icon_image' => 0,
					)
				)
			);
			OCWAHELLO_Settings::delete_legacy();
		}

		// Import agents.
		if ( isset( $data['agents'] ) && is_array( $data['agents'] ) ) {
			$clean_agents = array();
			foreach ( $data['agents'] as $raw_agent ) {
				if ( is_array( $raw_agent ) ) {
					$clean_agents[] = array_merge( OCWAHELLO_Agents::sanitize_agent( $raw_agent ), $same_site ? array() : array( 'avatar' => 0 ) );
				}
			}
			OCWAHELLO_Agents::save_all( $clean_agents );
		}

		// Import saved buttons. They keep their number, which stands in the shortcodes.
		if ( isset( $data['buttons'] ) && is_array( $data['buttons'] ) ) {
			OCWAHELLO_Buttons::replace(
				array_map(
					static function ( $button ) use ( $same_site ) {
						return array_merge( OCWAHELLO_Buttons::sanitize( $button ), $same_site ? array() : array( 'icon_image' => 0 ) );
					},
					array_filter( $data['buttons'], 'is_array' )
				)
			);
		}

		wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=imported' ) );
		exit;
	}

	// -----------------------------------------------------------------------
	// Reset
	// -----------------------------------------------------------------------

	/**
	 * Handle the reset-to-defaults request.
	 */
	public function handle_reset() {
		if ( ! isset( $_POST['ocwahello_reset_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['ocwahello_reset_nonce'] ), 'ocwahello_reset' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'oneclick-whatsapp-hello' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'oneclick-whatsapp-hello' ) );
		}

		$this->settings->save( OCWAHELLO_Settings::DEFAULTS );
		OCWAHELLO_Settings::delete_legacy();
		OCWAHELLO_Agents::save_all( array() );
		OCWAHELLO_Buttons::replace( array() );

		wp_safe_redirect( admin_url( 'admin.php?page=whatsapp-hello&tab=advanced&settings-updated=reset' ) );
		exit;
	}
}
