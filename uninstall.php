<?php
/**
 * Uninstall routine for OneClick WP Hello.
 *
 * Runs when the plugin is deleted from the WordPress admin (Plugins → Delete).
 * Data is only removed when the user has opted in via the Advanced tab
 * "Delete all data on uninstall" setting.  This protects against accidental
 * data loss when the plugin is temporarily removed and reinstalled.
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.me
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

// WordPress uninstall guard — exit if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check the opt-in setting before touching any data.
$settings = get_option( 'ocwahello_settings', array() );
if ( ! is_array( $settings ) || empty( $settings['delete_on_uninstall'] ) || 'yes' !== $settings['delete_on_uninstall'] ) {
	return; // User has not opted in — leave all data intact.
}

// Load the settings and agents classes so we can call their delete helpers.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-agents.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-analytics.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-availability.php';

OCWAHELLO_Settings::delete_all();
delete_option( 'ocwahello_version' );
