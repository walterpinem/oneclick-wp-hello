<?php
/**
 * Plugin Name:       OneClick WP Hello
 * Plugin URI:        https://walterpinem.me/projects/oneclick-wp-hello/
 * Description:       OneClick WP Hello will make it easier for your readers to contact you directly through WhatsApp with a single click using a custom shortcode or a floating button. Get connected with your audience is easier than ever!
 * Version:           1.0.0
 * Author:            Walter Pinem
 * Author URI:        https://walterpinem.me/
 * Text Domain:       oneclick-whatsapp-hello
 * Domain Path:       /languages
 * License:           GPL-3.0
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 *
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Tested up to:      7.0
 *
 * Copyright: © 2019–2026 Walter Pinem.
 * License: GNU General Public License v3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------

define( 'OCWAHELLO_VERSION',     '1.0.0' );
define( 'OCWAHELLO_PLUGIN_NAME', 'OneClick WP Hello' );
define( 'OCWAHELLO_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'OCWAHELLO_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'OCWAHELLO_PLUGIN_FILE', __FILE__ );

// ---------------------------------------------------------------------------
// Autoload class files
// ---------------------------------------------------------------------------

require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-settings.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-frontend.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-admin.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-share.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-agents.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-availability.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-visibility.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-appearance.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-teaser.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-analytics.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-importexport.php';

// Sanitization helpers used by both the class and options.php callbacks.
require_once OCWAHELLO_PLUGIN_PATH . 'includes/functions-sanitize.php';

// SVG icon helpers — replaces FontAwesome dependency.
require_once OCWAHELLO_PLUGIN_PATH . 'includes/functions-svg.php';

// Utility helpers: tracked URLs, admin footer, donate button.
require_once OCWAHELLO_PLUGIN_PATH . 'includes/functions-utility.php';

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

/**
 * Initialise the plugin after all plugins are loaded.
 * Using plugins_loaded ensures translations are available.
 */
function ocwahello_init() {
	$settings = OCWAHELLO_Settings::get_instance();

	new OCWAHELLO_Frontend( $settings );
	new OCWAHELLO_Share( $settings );
	new OCWAHELLO_Appearance( $settings );
	new OCWAHELLO_Teaser( $settings );
	new OCWAHELLO_Analytics( $settings );
	new OCWAHELLO_ImportExport( $settings );
	new OCWAHELLO_Availability( $settings );

	if ( is_admin() ) {
		new OCWAHELLO_Admin( $settings );
	}
}
add_action( 'plugins_loaded', 'ocwahello_init' );

// ---------------------------------------------------------------------------
// Gutenberg blocks
// ---------------------------------------------------------------------------

/**
 * Register both server-side rendered blocks.
 * Block editor scripts are registered automatically via block.json.
 */
function ocwahello_register_blocks() {
	// Contact button block.
	register_block_type( OCWAHELLO_PLUGIN_PATH . 'blocks/wa-hello-contact' );
	// Share button block.
	register_block_type( OCWAHELLO_PLUGIN_PATH . 'blocks/wa-hello-share' );
}
add_action( 'init', 'ocwahello_register_blocks' );

/**
 * Enqueue shared editor stylesheet for both blocks.
 */
function ocwahello_enqueue_block_editor_assets() {
	wp_enqueue_style(
		'ocwahello-block-editor',
		OCWAHELLO_PLUGIN_URL . 'blocks/editor.css',
		array( 'wp-edit-blocks' ),
		OCWAHELLO_VERSION
	);
}
add_action( 'enqueue_block_editor_assets', 'ocwahello_enqueue_block_editor_assets' );

// ---------------------------------------------------------------------------
// Translations
// ---------------------------------------------------------------------------

function ocwahello_load_textdomain() {
	load_plugin_textdomain(
		'oneclick-whatsapp-hello',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'ocwahello_load_textdomain' );

// ---------------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------------

function ocwahello_enqueue_frontend_styles() {
	// FA CSS removed — icons are now inline SVG.
	wp_enqueue_style( 'ocwahello-main', OCWAHELLO_PLUGIN_URL . 'assets/css/main-style.css', array(), OCWAHELLO_VERSION );

	// Agents popup CSS — only when multiple active agents are configured.
	if ( count( OCWAHELLO_Agents::get_active() ) > 1 ) {
		wp_enqueue_style( 'ocwahello-agents', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-agents.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'ocwahello_enqueue_frontend_styles' );

/**
 * Enqueue the dynamic-variables JS and pass server-side data to it.
 * Only loaded when variables are enabled in settings.
 */
function ocwahello_enqueue_frontend_scripts() {
	$settings = OCWAHELLO_Settings::get_instance();

	// Agents popup JS — only when multiple active agents are configured.
	if ( count( OCWAHELLO_Agents::get_active() ) > 1 ) {
		wp_enqueue_script(
			'ocwahello-agents',
			OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-agents.js',
			array(),
			OCWAHELLO_VERSION,
			true
		);
	}

	// Availability JS + CSS — only when floating button and availability are both enabled.
	if ( 'yes' === $settings->get( 'floating_button' ) && 'yes' === $settings->get( 'availability_enable' ) ) {
		wp_enqueue_style( 'ocwahello-availability', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-availability.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		wp_enqueue_script( 'ocwahello-availability', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-availability.js', array(), OCWAHELLO_VERSION, true );
	}

	// Chat teaser CSS + JS — enqueue whenever floating button is enabled.
	if ( 'yes' === $settings->get( 'floating_button' ) ) {
		wp_enqueue_style( 'ocwahello-teaser', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-teaser.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		wp_enqueue_script( 'ocwahello-teaser', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-teaser.js', array(), OCWAHELLO_VERSION, true );
		wp_localize_script( 'ocwahello-teaser', 'ocwahelloAppearance', array(
			'pulse'        => $settings->get( 'btn_pulse', '' ),
			'pulseSeconds' => (int) $settings->get( 'btn_pulse_seconds', 5 ),
		) );
	}

	// Analytics JS.
	if ( 'yes' === $settings->get( 'analytics_enable' ) ) {
		wp_enqueue_script( 'ocwahello-analytics', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-analytics.js', array(), OCWAHELLO_VERSION, true );
		wp_localize_script( 'ocwahello-analytics', 'ocwahelloAnalytics', array(
			'restUrl'     => esc_url_raw( rest_url( 'ocwahello/v1/track' ) ),
			'ga4Enable'   => 'yes' === $settings->get( 'analytics_ga4_enable' ),
			'ga4Events'   => array(
				'shortcode' => sanitize_text_field( $settings->get( 'analytics_ga4_event_shortcode', 'whatsapp_shortcode_click' ) ),
				'floating'  => sanitize_text_field( $settings->get( 'analytics_ga4_event_floating',  'whatsapp_floating_click' ) ),
				'agent'     => sanitize_text_field( $settings->get( 'analytics_ga4_event_agent',     'whatsapp_agent_click' ) ),
				'share'     => sanitize_text_field( $settings->get( 'analytics_ga4_event_share',     'whatsapp_share_click' ) ),
			),
			'pixelEnable' => 'yes' === $settings->get( 'analytics_pixel_enable' ),
			'pixelEvents' => array(
				'shortcode' => sanitize_text_field( $settings->get( 'analytics_pixel_event_shortcode', 'WhatsAppShortcodeClick' ) ),
				'floating'  => sanitize_text_field( $settings->get( 'analytics_pixel_event_floating',  'WhatsAppFloatingClick' ) ),
				'agent'     => sanitize_text_field( $settings->get( 'analytics_pixel_event_agent',     'WhatsAppAgentClick' ) ),
				'share'     => sanitize_text_field( $settings->get( 'analytics_pixel_event_share',     'WhatsAppShareClick' ) ),
			),
		) );
	}

	// Load variables JS when:
	//   - variables are enabled for the shortcode button, OR
	//   - the share button is active (always uses variable substitution), OR
	//   - the floating button is active (message and agent messages may use variables).
	$needs_variables = ( 'yes' === $settings->get( 'variables_enable' ) )
		|| ( 'yes' === $settings->get( 'share_button_enable' ) )
		|| ( 'yes' === $settings->get( 'floating_button' ) );

	if ( ! $needs_variables ) {
		return;
	}

	wp_enqueue_script(
		'ocwahello-variables',
		OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-variables.js',
		array(),
		OCWAHELLO_VERSION,
		true // Load in footer.
	);

	// Resolve post-context values server-side and pass them to JS.
	// Post-specific fields are empty strings on non-singular pages.
	$is_singular  = is_singular();
	$post_id      = $is_singular ? get_the_ID() : 0;
	$post_author  = '';
	$post_excerpt = '';
	$post_category = '';
	if ( $is_singular && $post_id ) {
		$author_id    = (int) get_post_field( 'post_author', $post_id );
		$post_author  = get_the_author_meta( 'display_name', $author_id );
		$post_excerpt = wp_trim_words( get_the_excerpt( $post_id ), 20, '...' );
		$cats         = get_the_category( $post_id );
		$post_category = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
	}

	wp_localize_script(
		'ocwahello-variables',
		'ocwahelloVars',
		array(
			'pageTitle'    => $is_singular ? get_the_title( $post_id ) : get_bloginfo( 'name' ),
			'pageUrl'      => $is_singular ? get_permalink( $post_id ) : home_url( add_query_arg( array() ) ),
			'siteName'     => get_bloginfo( 'name' ),
			'siteUrl'      => home_url(),
			'siteTagline'  => get_bloginfo( 'description' ),
			'currentDate'  => date_i18n( get_option( 'date_format' ) ),
			'currentTime'  => date_i18n( get_option( 'time_format' ) ),
			'postAuthor'   => $post_author,
			'postDate'     => $is_singular ? get_the_date( '', $post_id ) : '',
			'postExcerpt'  => $post_excerpt,
			'postCategory' => $post_category,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ocwahello_enqueue_frontend_scripts' );

function ocwahello_enqueue_admin_styles( $hook_suffix ) {
	if ( false === strpos( $hook_suffix, 'whatsapp-hello' ) ) {
		return;
	}
	wp_enqueue_style( 'ocwahello-admin-tokens', OCWAHELLO_PLUGIN_URL . 'assets/css/owh-tokens.css', array(), OCWAHELLO_VERSION );
	wp_enqueue_style( 'ocwahello-admin', OCWAHELLO_PLUGIN_URL . 'assets/css/owh-admin.css', array( 'ocwahello-admin-tokens', 'dashicons' ), OCWAHELLO_VERSION );
}
add_action( 'admin_enqueue_scripts', 'ocwahello_enqueue_admin_styles' );

/**
 * Output the teaser config in wp_head (priority 1) so it is always
 * defined before the footer JS IIFE runs.
 */
function ocwahello_output_teaser_config() {
	$settings = OCWAHELLO_Settings::get_instance();
	if ( 'yes' !== $settings->get( 'floating_button' ) || 'yes' !== $settings->get( 'teaser_enable' ) ) {
		return;
	}
	echo '<script id="ocwahello-teaser-cfg">window.ocwahelloTeaser={trigger:' .
		wp_json_encode( $settings->get( 'teaser_trigger', 'time' ) ) . ',delay:' .
		(int) $settings->get( 'teaser_delay', 5 ) . ',cookieDays:' .
		(int) $settings->get( 'teaser_cookie_days', 1 ) . ',showMobile:' .
		( 'yes' === $settings->get( 'teaser_mobile', 'yes' ) ? 'true' : 'false' ) . ',hasTyping:' .
		( 'yes' === $settings->get( 'teaser_typing', '' ) ? 'true' : 'false' ) . ',isLoggedIn:' .
		( is_user_logged_in() ? 'true' : 'false' ) .
		'};</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'ocwahello_output_teaser_config', 1 );

/**
 * Output the availability config in wp_head (priority 1) so it is defined
 * before the footer JS IIFE runs.
 */
function ocwahello_output_availability_config() {
	$settings = OCWAHELLO_Settings::get_instance();
	if ( 'yes' !== $settings->get( 'floating_button' ) || 'yes' !== $settings->get( 'availability_enable' ) ) {
		return;
	}
	$availability = new OCWAHELLO_Availability( $settings );
	$config       = $availability->get_schedule_for_js();
	echo '<script id="ocwahello-availability-cfg">window.ocwahelloAvailability=' .
		wp_json_encode( $config ) . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'ocwahello_output_availability_config', 1 );

// ---------------------------------------------------------------------------
// Plugin action links
// ---------------------------------------------------------------------------

function ocwahello_plugin_action_links( $links, $plugin_file ) {
	if ( false !== strpos( $plugin_file, basename( __FILE__ ) ) ) {
		array_unshift( $links, sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=whatsapp-hello' ) ),
			esc_html__( 'Settings', 'oneclick-whatsapp-hello' )
		) );
	}
	return $links;
}
add_filter( 'plugin_action_links', 'ocwahello_plugin_action_links', 10, 2 );

// ---------------------------------------------------------------------------
// Lifecycle hooks  (must live in the main plugin file)
// ---------------------------------------------------------------------------

function ocwahello_on_deactivation() {
	// Intentionally keep options on deactivation so settings survive
	// a deactivate → reactivate cycle. Options are only removed on uninstall.
}
register_deactivation_hook( __FILE__, 'ocwahello_on_deactivation' );

function ocwahello_on_activation() {
	// Store the installed version for future upgrade routines.
	update_option( 'ocwahello_version', OCWAHELLO_VERSION );
}
register_activation_hook( __FILE__, 'ocwahello_on_activation' );
