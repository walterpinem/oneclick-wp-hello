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
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

// WordPress uninstall guard — exit if not called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Load the classes that know what the plugin stores.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-agents.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-buttons.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-analytics.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-availability.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ocwahello-visibility.php';

// On a network every site decides for itself.
$ocwahello_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( 0 );

foreach ( $ocwahello_sites as $ocwahello_site ) {
	if ( $ocwahello_site ) {
		switch_to_blog( $ocwahello_site );
	}

	$ocwahello_saved = get_option( OCWAHELLO_Settings::OPTION_KEY, array() );
	if ( is_array( $ocwahello_saved ) && 'yes' === ( $ocwahello_saved['delete_on_uninstall'] ?? '' ) ) {
		OCWAHELLO_Settings::delete_all();
		delete_option( 'ocwahello_version' );
		delete_post_meta_by_key( OCWAHELLO_Visibility::META_KEY );
	}

	if ( $ocwahello_site ) {
		restore_current_blog();
	}
}
