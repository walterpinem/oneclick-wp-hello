<?php
/**
 * Plugin Name:       OneClick WP Hello
 * Plugin URI:        https://walterpinem.me/projects/oneclick-wp-hello/
 * Description:       Let visitors start a WhatsApp chat with one click: contact buttons, a floating button, several agents, opening hours and a share button.
 * Version:           1.1.0
 * Author:            Walter Pinem
 * Author URI:        https://walterpinem.me/
 * Text Domain:       oneclick-whatsapp-hello
 * Domain Path:       /languages
 * License:           GPL-3.0
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 *
 * Requires at least: 6.2
 * Requires PHP:      7.4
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

define( 'OCWAHELLO_VERSION', '1.1.0' );
define( 'OCWAHELLO_PLUGIN_NAME', 'OneClick WP Hello' );
define( 'OCWAHELLO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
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
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-buttons.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-availability.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-visibility.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-appearance.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-teaser.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-analytics.php';
require_once OCWAHELLO_PLUGIN_PATH . 'includes/class-ocwahello-report.php';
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
	$settings   = OCWAHELLO_Settings::get_instance();
	$visibility = new OCWAHELLO_Visibility( $settings );

	// Polylang knows the visitor's language only now, and translates the texts as they are read.
	add_action( 'wp', array( $settings, 'reload' ), 0 );

	new OCWAHELLO_Frontend( $settings, $visibility );
	new OCWAHELLO_Share( $settings );
	new OCWAHELLO_Appearance( $settings );
	new OCWAHELLO_Teaser( $settings, $visibility );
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
	foreach ( array( 'wa-hello-contact', 'wa-hello-share' ) as $name ) {
		register_block_type( OCWAHELLO_PLUGIN_PATH . 'blocks/' . $name );
		wp_set_script_translations( generate_block_asset_handle( 'oneclick-wp-hello/' . $name, 'editorScript' ), 'oneclick-whatsapp-hello', OCWAHELLO_PLUGIN_PATH . 'languages' );
	}
}
add_action( 'init', 'ocwahello_register_blocks' );

/**
 * The buttons look the same in the editor as on the site (colours: OCWAHELLO_Appearance).
 */
function ocwahello_enqueue_block_styles() {
	if ( is_admin() ) {
		wp_enqueue_style( 'ocwahello-main', OCWAHELLO_PLUGIN_URL . 'assets/css/main-style.css', array(), OCWAHELLO_VERSION );
		if ( OCWAHELLO_Buttons::have_list() ) {
			wp_enqueue_style( 'ocwahello-agents', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-agents.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		}
		wp_enqueue_style( 'ocwahello-block-editor', OCWAHELLO_PLUGIN_URL . 'blocks/editor.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
	}
}
add_action( 'enqueue_block_assets', 'ocwahello_enqueue_block_styles' );

/**
 * The saved buttons and the agents to choose from in the contact block.
 */
function ocwahello_enqueue_block_editor_assets() {
	wp_add_inline_script(
		generate_block_asset_handle( 'oneclick-wp-hello/wa-hello-contact', 'editorScript' ),
		'window.ocwahelloBlocks = ' . wp_json_encode(
			array(
				'buttons'   => OCWAHELLO_Buttons::get_choices(),
				'agents'    => OCWAHELLO_Agents::get_choices(),
				'variables' => 'yes' === OCWAHELLO_Settings::get_instance()->get( 'variables_enable' ),
			)
		) . ';',
		'before'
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

	// Agent list CSS: when the floating button or a saved button has one. In the head, or a list would show open at first.
	if ( ( 'yes' === OCWAHELLO_Settings::get_instance()->get( 'floating_button' ) && count( OCWAHELLO_Agents::get_active() ) > 1 ) || OCWAHELLO_Buttons::have_list() ) {
		wp_enqueue_style( 'ocwahello-agents', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-agents.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'ocwahello_enqueue_frontend_styles' );

/**
 * Print the styles after those of OneClick Chat to Order, which has rules for the same class names.
 */
function ocwahello_styles_after_chat_to_order() {
	if ( wp_style_is( 'wa_order_style' ) ) {
		wp_styles()->registered['ocwahello-main']->deps[] = 'wa_order_style';
	}
}
add_action( 'wp_enqueue_scripts', 'ocwahello_styles_after_chat_to_order', 20 );

/** Add the script of the agent list. */
function ocwahello_enqueue_agents_list() {
	wp_enqueue_script( 'ocwahello-agents', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-agents.js', array(), OCWAHELLO_VERSION, true );
}

/** Add the script of the opening hours. */
function ocwahello_enqueue_availability_script() {
	wp_enqueue_script( 'ocwahello-availability', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-availability.js', array( 'ocwahello-variables' ), OCWAHELLO_VERSION, true );
}

/**
 * Enqueue the visitor scripts, each only when its feature is on. A saved button adds those it needs itself.
 */
function ocwahello_enqueue_frontend_scripts() {
	$settings = OCWAHELLO_Settings::get_instance();

	// Agents popup JS — only when multiple active agents are configured.
	if ( 'yes' === $settings->get( 'floating_button' ) && count( OCWAHELLO_Agents::get_active() ) > 1 ) {
		ocwahello_enqueue_agents_list();
	}

	// Availability JS + CSS — only when floating button and availability are both enabled.
	if ( 'yes' === $settings->get( 'floating_button' ) && 'yes' === $settings->get( 'availability_enable' ) ) {
		wp_enqueue_style( 'ocwahello-availability', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-availability.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		ocwahello_enqueue_availability_script();
	}

	// Chat teaser CSS + JS.
	if ( 'yes' === $settings->get( 'floating_button' ) && 'yes' === $settings->get( 'teaser_enable' ) ) {
		wp_enqueue_style( 'ocwahello-teaser', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-teaser.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		wp_enqueue_script( 'ocwahello-teaser', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-teaser.js', array(), OCWAHELLO_VERSION, true );
	}

	// Analytics JS.
	if ( 'yes' === $settings->get( 'analytics_enable' ) ) {
		wp_enqueue_script( 'ocwahello-analytics', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-analytics.js', array(), OCWAHELLO_VERSION, true );
		wp_localize_script(
			'ocwahello-analytics',
			'ocwahelloAnalytics',
			array(
				'restUrl'     => esc_url_raw( rest_url( 'ocwahello/v1/track' ) ),
				'post'        => OCWAHELLO_Visibility::current_post_id(),
				'ga4Enable'   => 'yes' === $settings->get( 'analytics_ga4_enable' ),
				'ga4Events'   => array(
					'shortcode' => sanitize_text_field( $settings->get( 'analytics_ga4_event_shortcode', 'whatsapp_shortcode_click' ) ),
					'floating'  => sanitize_text_field( $settings->get( 'analytics_ga4_event_floating', 'whatsapp_floating_click' ) ),
					'agent'     => sanitize_text_field( $settings->get( 'analytics_ga4_event_agent', 'whatsapp_agent_click' ) ),
					'share'     => sanitize_text_field( $settings->get( 'analytics_ga4_event_share', 'whatsapp_share_click' ) ),
				),
				'pixelEnable' => 'yes' === $settings->get( 'analytics_pixel_enable' ),
				'pixelEvents' => array(
					'shortcode' => sanitize_text_field( $settings->get( 'analytics_pixel_event_shortcode', 'WhatsAppShortcodeClick' ) ),
					'floating'  => sanitize_text_field( $settings->get( 'analytics_pixel_event_floating', 'WhatsAppFloatingClick' ) ),
					'agent'     => sanitize_text_field( $settings->get( 'analytics_pixel_event_agent', 'WhatsAppAgentClick' ) ),
					'share'     => sanitize_text_field( $settings->get( 'analytics_pixel_event_share', 'WhatsAppShareClick' ) ),
				),
			)
		);
	}

	wp_register_script(
		'ocwahello-variables',
		OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-variables.js',
		array(),
		OCWAHELLO_VERSION,
		true // Load in footer.
	);

	// The share button always uses variables, and adds this script itself wherever it shows.
	if ( 'yes' === $settings->get( 'variables_enable' ) || 'yes' === $settings->get( 'floating_button' ) ) {
		wp_enqueue_script( 'ocwahello-variables' );
	}

	// Resolve post-context values server-side and pass them to JS.
	// Post-specific fields are empty strings on non-singular pages.
	$is_singular   = is_singular();
	$post_id       = $is_singular ? get_queried_object_id() : 0;
	$post_author   = '';
	$post_excerpt  = '';
	$post_category = '';
	if ( $is_singular && $post_id ) {
		$author_id   = (int) get_post_field( 'post_author', $post_id );
		$post_author = get_the_author_meta( 'display_name', $author_id );
		// Not get_the_excerpt(): it runs every plugin's content filters while the head is still being made.
		$post          = get_post( $post_id );
		$post_excerpt  = post_password_required( $post ) ? '' : wp_trim_words( $post->post_excerpt ?: strip_shortcodes( $post->post_content ), 20, '...' );
		$cats          = get_the_category( $post_id );
		$post_category = ( ! empty( $cats ) && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
	}

	wp_localize_script(
		'ocwahello-variables',
		'ocwahelloVars',
		array(
			'pageTitle'    => $is_singular ? wp_strip_all_tags( get_the_title( $post_id ) ) : ( trim( wp_strip_all_tags( wp_title( '', false ) ) ) ?: get_bloginfo( 'name' ) ),
			'pageUrl'      => $is_singular ? get_permalink( $post_id ) : home_url( add_query_arg( array() ) ),
			'siteName'     => get_bloginfo( 'name' ),
			'siteUrl'      => home_url(),
			'siteTagline'  => get_bloginfo( 'description' ),
			// The browser makes the date and time itself, so a cached page has the right ones.
			'dateFormat'   => get_option( 'date_format' ),
			'timeFormat'   => get_option( 'time_format' ),
			'timezone'     => wp_timezone_string(),
			'locale'       => get_bloginfo( 'language' ),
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
		( 'yes' === $settings->get( 'teaser_typing', '' ) ? 'true' : 'false' ) .
		'};</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'ocwahello_output_teaser_config', 1 );

/**
 * Output the availability config in wp_head (priority 1) so it is defined
 * before the footer JS IIFE runs.
 */
function ocwahello_output_availability_config() {
	$settings = OCWAHELLO_Settings::get_instance();
	if ( 'yes' !== $settings->get( 'availability_enable' ) || ( 'yes' !== $settings->get( 'floating_button' ) && ! OCWAHELLO_Buttons::get_all() ) ) {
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
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=whatsapp-hello' ) ),
				esc_html__( 'Settings', 'oneclick-whatsapp-hello' )
			)
		);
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
// An update doesn't run the activation hook. Writing the same value again costs nothing.
add_action( 'admin_init', 'ocwahello_on_activation' );
