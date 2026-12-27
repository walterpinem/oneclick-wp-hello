<?php
/**
 * Plugin Name:       OneClick WP Hello
 * Plugin URI:        https://www.onlinestorekit.com/oneclick-wp-hello/
 * Description:       Let visitors start a WhatsApp chat with one click: contact buttons, a floating button, several agents, opening hours and a share button.
 * Version:           1.1.0
 * Author:            Walter Pinem
 * Author URI:        https://walterpinem.com/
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
 *
 * @package OneClick_WP_Hello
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
 * Start the plugin after all plugins are loaded. No texts yet: the translations come at init.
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
			),
			JSON_HEX_TAG
		) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'ocwahello_enqueue_block_editor_assets' );

// ---------------------------------------------------------------------------
// Translations
// ---------------------------------------------------------------------------

/**
 * Load the translations that come with the plugin. At init, as WordPress asks since 6.7, and before the blocks.
 */
function ocwahello_load_textdomain() {
	load_plugin_textdomain(
		'oneclick-whatsapp-hello',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'init', 'ocwahello_load_textdomain', 0 );

// ---------------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------------

/**
 * Enqueue the styles for visitors.
 */
function ocwahello_enqueue_frontend_styles() {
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

	wp_localize_script(
		'ocwahello-variables',
		'ocwahelloVars',
		ocwahello_variables() + array(
			// The browser makes the date and time itself, so a cached page has the right ones.
			'dateFormat' => get_option( 'date_format' ),
			'timeFormat' => get_option( 'time_format' ),
			'timezone'   => wp_timezone_string(),
			'locale'     => get_bloginfo( 'language' ),
			'meridiem'   => array(
				'am' => $GLOBALS['wp_locale']->get_meridiem( 'am' ),
				'pm' => $GLOBALS['wp_locale']->get_meridiem( 'pm' ),
				'AM' => $GLOBALS['wp_locale']->get_meridiem( 'AM' ),
				'PM' => $GLOBALS['wp_locale']->get_meridiem( 'PM' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ocwahello_enqueue_frontend_scripts' );

/**
 * What the {variables} of a message stand for on this page. In a feed and in the REST API, that is the post in the loop.
 *
 * @return array<string,string> Those of a post are empty elsewhere.
 */
function ocwahello_variables() {
	$post = null;
	if ( is_singular() ) {
		$post = get_queried_object();
	} elseif ( is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		$post = get_post();
	}

	$values = array(
		'pageTitle'    => '',
		'pageUrl'      => home_url( user_trailingslashit( $GLOBALS['wp']->request ?? '' ) ),
		'siteName'     => get_bloginfo( 'name' ),
		'siteUrl'      => home_url(),
		'siteTagline'  => get_bloginfo( 'description' ),
		'postAuthor'   => '',
		'postDate'     => '',
		'postExcerpt'  => '',
		'postCategory' => '',
	);
	if ( $post instanceof WP_Post ) {
		$cats = get_the_category( $post->ID );
		$text = '' !== $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content );

		$values['pageTitle']  = wp_strip_all_tags( get_the_title( $post ) );
		$values['pageUrl']    = get_permalink( $post );
		$values['postAuthor'] = get_the_author_meta( 'display_name', (int) $post->post_author );
		$values['postDate']   = get_the_date( '', $post );
		// Not get_the_excerpt(): it runs every plugin's content filters while the head is still being made.
		$values['postExcerpt']  = post_password_required( $post ) ? '' : wp_trim_words( $text, 20, '...' );
		$values['postCategory'] = $cats ? $cats[0]->name : '';
	} else {
		$values['pageTitle'] = trim( wp_strip_all_tags( wp_title( '', false ) ) );
		if ( '' === $values['pageTitle'] ) {
			$values['pageTitle'] = $values['siteName'];
		}
	}
	return $values;
}

/**
 * Fill in the {variables} of a message. ocwahello-variables.js does it again in the browser, at the moment of the click;
 * this is for where no script runs, such as a feed reader.
 *
 * @param  string $message Message.
 * @return string
 */
function ocwahello_fill_variables( $message ) {
	if ( false === strpos( $message, '{' ) ) {
		return $message;
	}
	// Titles and names hold codes such as &#8217;. For the script, wp_localize_script() turns them into characters.
	$values = array_map(
		static function ( $value ) {
			return html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		},
		ocwahello_variables()
	);
	return strtr(
		$message,
		array(
			'{page_title}'    => $values['pageTitle'],
			'{page_url}'      => $values['pageUrl'],
			'{site_name}'     => $values['siteName'],
			'{site_url}'      => $values['siteUrl'],
			'{site_tagline}'  => $values['siteTagline'],
			'{current_date}'  => wp_date( get_option( 'date_format' ) ),
			'{current_time}'  => wp_date( get_option( 'time_format' ) ),
			'{post_author}'   => $values['postAuthor'],
			'{post_date}'     => $values['postDate'],
			'{post_excerpt}'  => $values['postExcerpt'],
			'{post_category}' => $values['postCategory'],
		)
	);
}

/**
 * Enqueue the styles of the settings screens.
 *
 * @param string $hook_suffix Admin page.
 */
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
	$config = array(
		'trigger'    => $settings->get( 'teaser_trigger' ),
		'delay'      => (int) $settings->get( 'teaser_delay' ),
		'cookieDays' => (int) $settings->get( 'teaser_cookie_days' ),
		'showMobile' => 'yes' === $settings->get( 'teaser_mobile' ),
	);
	wp_print_inline_script_tag( 'window.ocwahelloTeaser=' . wp_json_encode( $config, JSON_HEX_TAG ) . ';', array( 'id' => 'ocwahello-teaser-cfg' ) );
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
	wp_print_inline_script_tag( 'window.ocwahelloAvailability=' . wp_json_encode( $availability->get_schedule_for_js(), JSON_HEX_TAG ) . ';', array( 'id' => 'ocwahello-availability-cfg' ) );
}
add_action( 'wp_head', 'ocwahello_output_availability_config', 1 );

// ---------------------------------------------------------------------------
// Plugin action links
// ---------------------------------------------------------------------------

/**
 * Add a link to the settings on the Plugins screen.
 *
 * @param  string[] $links Links of this plugin.
 * @return string[]
 */
function ocwahello_plugin_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=whatsapp-hello' ) ),
			esc_html__( 'Settings', 'oneclick-whatsapp-hello' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'ocwahello_plugin_action_links' );

// ---------------------------------------------------------------------------
// Lifecycle hooks  (must live in the main plugin file)
// ---------------------------------------------------------------------------

/**
 * Do nothing: the settings are still there when the plugin is activated again. Only uninstall.php removes them.
 */
function ocwahello_on_deactivation() {
}
register_deactivation_hook( __FILE__, 'ocwahello_on_deactivation' );

/**
 * Store the installed version for future upgrade routines.
 */
function ocwahello_on_activation() {
	update_option( 'ocwahello_version', OCWAHELLO_VERSION );
}
register_activation_hook( __FILE__, 'ocwahello_on_activation' );
// An update doesn't run the activation hook. Writing the same value again costs nothing.
add_action( 'admin_init', 'ocwahello_on_activation' );
