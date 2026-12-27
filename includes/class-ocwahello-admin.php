<?php
/**
 * Admin class for OneClick WP Hello.
 *
 * Registers the admin menu, saves the settings, and renders all admin page tabs.
 * All data is read/written through OCWAHELLO_Settings.
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019-2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Admin
 */
class OCWAHELLO_Admin {

	/**
	 * The settings each form saves.
	 *
	 * Since 1.1.0 'chat_teaser' and 'style_templates' are part of the Floating form,
	 * 'share_button' of the Buttons form, and 'availability' of the form with the agents.
	 */
	const FORM_FIELDS = array(
		'button_config'   => array( 'whatsapp_number', 'hide_button', 'shortcode_message', 'shortcode_text_button', 'shortcode_target', 'shortcode_align', 'gdpr_status_enable', 'gdpr_message', 'gdpr_privacy_page' ),
		'floating_button' => array( 'floating_button', 'floating_button_position', 'btn_bottom', 'floating_message', 'floating_target', 'floating_tooltip_enable', 'floating_tooltip', 'floating_hide_mobile' ),
		'chat_teaser'     => array( 'teaser_enable', 'teaser_message', 'teaser_trigger', 'teaser_delay', 'teaser_cookie_days', 'teaser_mobile', 'teaser_typing' ),
		'style_templates' => array( 'floating_button_style', 'floating_button_label', 'popup_style' ),
		'share_button'    => array( 'share_button_enable', 'share_button_text', 'share_message_template', 'share_placement', 'share_post_types', 'share_device_visibility', 'share_target', 'share_align', 'variables_enable' ),
		'availability'    => array( 'availability_enable', 'availability_timezone', 'availability_hours_enable', 'availability_days', 'availability_open', 'availability_close', 'availability_offline_behavior', 'availability_offline_message', 'availability_status_dot' ),
		'display_rules'   => array( 'display_mode', 'display_post_types', 'display_specific_ids', 'display_on_homepage', 'display_on_archives' ),
		'appearance'      => array(
			'sc_bg_color',
			'sc_text_color',
			'sc_hover_color',
			'sc_size',
			'sc_border_radius',
			'sc_shadow',
			'sc_icon',
			'sc_icon_image',
			'sc_icon_position',
			'sc_icon_size',
			'btn_bg_color',
			'btn_text_color',
			'btn_hover_color',
			'btn_size',
			'btn_shadow',
			'btn_pulse',
			'btn_pulse_seconds',
			'tooltip_bg_color',
			'tooltip_text_color',
			'share_bg_color',
			'share_text_color',
			'share_hover_color',
			'share_size',
			'share_border_radius',
			'share_shadow',
			'share_icon',
			'share_icon_image',
			'share_icon_position',
			'share_icon_size',
		),
		'analytics'       => array(
			'analytics_enable',
			'analytics_dashboard_widget',
			'analytics_ga4_enable',
			'analytics_ga4_event_shortcode',
			'analytics_ga4_event_floating',
			'analytics_ga4_event_agent',
			'analytics_ga4_event_share',
			'analytics_pixel_enable',
			'analytics_pixel_event_shortcode',
			'analytics_pixel_event_floating',
			'analytics_pixel_event_agent',
			'analytics_pixel_event_share',
		),
		'advanced'        => array( 'delete_on_uninstall' ),
	);

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * The saved button on the screen, whose parts the rows show then instead of settings.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $button = null;

	/**
	 * Constructor: wire up all admin hooks.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_agents_save' ) ); // First: the form with the agents also holds the hours.
		add_action( 'admin_init', array( $this, 'handle_tab_save' ) );
		add_action( 'admin_init', array( $this, 'handle_button_save' ) );
		add_action( 'admin_init', array( $this, 'handle_button_list' ) );
		add_action( 'admin_init', array( $this, 'handle_stats_reset' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_text' ) );
		add_action( 'admin_notices', array( $this, 'notice_missing_number' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Enqueue admin-only scripts per tab.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_admin_scripts( $hook_suffix ) {
		// On every admin screen: WordPress dims an image in the menu to 60% and sets one of 20 pixels too low.
		wp_add_inline_style( 'admin-menu', '#adminmenu #toplevel_page_whatsapp-hello .wp-menu-image img { opacity: 1; padding-top: 7px; }' );

		if ( false === strpos( $hook_suffix, 'whatsapp-hello' ) ) {
			return;
		}

		$tab     = $this->current_tab();
		$enqueue = static function ( $handle, $file, $deps = array() ) {
			wp_enqueue_script( $handle, OCWAHELLO_PLUGIN_URL . 'assets/js/' . $file, $deps, OCWAHELLO_VERSION, true );
		};

		$enqueue( 'ocwahello-admin-tabs', 'owh-tabs.js' );
		$enqueue( 'ocwahello-admin-unsaved', 'admin-unsaved.js' );
		// The screen of a saved button has no other sections: there the links load a page.
		if ( isset( self::sections()[ $tab ] ) && ! $this->open_button() ) {
			$enqueue( 'ocwahello-admin-sections', 'admin-sections.js' );
		}

		if ( 'button_config' === $tab ) {
			$enqueue( 'ocwahello-admin-sc-builder', 'admin-shortcode-builder.js' );
			wp_localize_script(
				'ocwahello-admin-sc-builder',
				'ocwahelloSCBuilder',
				array(
					'look'     => OCWAHELLO_Buttons::blank(),
					'iconSize' => $this->settings->get( 'sc_icon_size' ),
					'align'    => $this->settings->get( 'shortcode_align' ),
					'sizes'    => OCWAHELLO_Appearance::SIZE_MAP,
					'corners'  => OCWAHELLO_Appearance::RADIUS_MAP,
					'shadow'   => OCWAHELLO_Appearance::SHADOW,
				)
			);
			// The previews are the real button and list, in the styles of the site.
			wp_enqueue_style( 'ocwahello-main', OCWAHELLO_PLUGIN_URL . 'assets/css/main-style.css', array(), OCWAHELLO_VERSION );
			wp_enqueue_style( 'ocwahello-agents', OCWAHELLO_PLUGIN_URL . 'assets/css/ocwahello-agents.css', array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		}

		if ( 'floating_button' === $tab ) {
			$enqueue( 'ocwahello-admin-floating-btn', 'admin-floating-button.js' );
		}

		if ( 'agents' === $tab ) {
			$enqueue( 'ocwahello-admin-availability', 'admin-availability.js' );
			wp_enqueue_media();
			$enqueue( 'ocwahello-admin-agents', 'admin-agents.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-touch-punch', 'wp-a11y' ) );
			wp_localize_script(
				'ocwahello-admin-agents',
				'ocwahelloAgents',
				array(
					'selectAvatarTitle' => __( 'Select Agent Photo', 'oneclick-whatsapp-hello' ),
					'useImageText'      => __( 'Use this image', 'oneclick-whatsapp-hello' ),
					/* translators: said by a screen reader after moving an agent. 1: new place in the list, 2: number of agents */
					'moved'             => __( 'Moved to place %1$s of %2$s.', 'oneclick-whatsapp-hello' ),
				)
			);
		}

		if ( 'appearance' === $tab ) {
			$enqueue( 'ocwahello-admin-appearance', 'admin-appearance.js' );
		}

		if ( 'appearance' === $tab || $this->open_button() ) {
			wp_enqueue_media();
			$enqueue( 'ocwahello-admin-icon', 'admin-icon.js' );
			wp_localize_script(
				'ocwahello-admin-icon',
				'ocwahelloIcon',
				array(
					'title' => __( 'Choose an image', 'oneclick-whatsapp-hello' ),
					'use'   => __( 'Use this image', 'oneclick-whatsapp-hello' ),
				)
			);
		}

		if ( 'analytics' === $tab ) {
			$enqueue( 'ocwahello-admin-report', 'admin-report.js' );
		}

		if ( in_array( $tab, array( 'button_config', 'agents' ), true ) ) {
			if ( 'button_config' === $tab ) {
				$enqueue( 'ocwahello-qrcode', 'vendor/qrcode-generator/qrcode.js' );
			}
			$enqueue( 'ocwahello-admin-number', 'admin-number.js' );
			wp_localize_script(
				'ocwahello-admin-number',
				'ocwahelloNumber',
				array(
					'letters'   => __( 'Type only the number, no letters or links.', 'oneclick-whatsapp-hello' ),
					'zero'      => __( 'Start with the country code instead of 0. For Indonesia, 0812... becomes 62812...', 'oneclick-whatsapp-hello' ),
					'tooShort'  => __( 'Too short. Does it have the country code in front?', 'oneclick-whatsapp-hello' ),
					'tooLong'   => __( 'Too long. A number has at most 15 digits, country code included.', 'oneclick-whatsapp-hello' ),
					'test'      => _x( 'Test', 'button: open a chat to try out the number', 'oneclick-whatsapp-hello' ),
					'qrTitle'   => __( 'QR code of the link', 'oneclick-whatsapp-hello' ),
					'qrCaption' => __( 'Scan it to test the number with your phone.', 'oneclick-whatsapp-hello' ),
				)
			);
		}

		// Variable buttons: any tab with a message field.
		if ( in_array( $tab, array( 'button_config', 'floating_button', 'agents' ), true ) ) {
			$enqueue( 'ocwahello-admin-variables', 'admin-variables.js' );
		}
	}

	// -----------------------------------------------------------------------
	// Variable picker helpers
	// -----------------------------------------------------------------------

	/**
	 * Return the canonical list of all supported dynamic variables.
	 *
	 * @return array<int, array{token:string, desc:string, context:string}>
	 */
	private static function get_variable_definitions() {
		return array(
			array(
				'token'   => '{page_title}',
				'context' => 'any',
				'desc'    => __( 'Title of the page', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{page_url}',
				'context' => 'any',
				'desc'    => __( 'Address of the page', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{site_name}',
				'context' => 'any',
				'desc'    => __( 'Site title from the General settings', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{site_url}',
				'context' => 'any',
				'desc'    => __( 'Address of the homepage', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{site_tagline}',
				'context' => 'any',
				'desc'    => __( 'Tagline from the General settings', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{current_date}',
				'context' => 'any',
				'desc'    => __( "Today's date, in the site's date format", 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{current_time}',
				'context' => 'any',
				'desc'    => __( "The time of the click, in the site's time format", 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{post_author}',
				'context' => 'post',
				'desc'    => __( 'Name of the author (single posts and pages only)', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{post_date}',
				'context' => 'post',
				'desc'    => __( 'Date of publication (single posts and pages only)', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{post_excerpt}',
				'context' => 'post',
				'desc'    => __( 'Excerpt, or the first words of the text (single posts and pages only)', 'oneclick-whatsapp-hello' ),
			),
			array(
				'token'   => '{post_category}',
				'context' => 'post',
				'desc'    => __( 'First category (single posts only)', 'oneclick-whatsapp-hello' ),
			),
		);
	}

	/**
	 * Render the variable buttons above a message textarea/input.
	 *
	 * @param string $target_id  HTML id of the textarea or input to insert into.
	 */
	private function render_variable_picker( $target_id ) {
		?>
		<div class="ocwahello-var-picker" data-target="<?php echo esc_attr( $target_id ); ?>">
			<span class="ocwahello-var-picker__label"><?php esc_html_e( 'Insert:', 'oneclick-whatsapp-hello' ); ?></span>
			<?php foreach ( self::get_variable_definitions() as $var ) : ?>
			<button type="button" class="ocwahello-var-chip<?php echo 'post' === $var['context'] ? ' ocwahello-var-chip--post' : ''; ?>"
					data-token="<?php echo esc_attr( $var['token'] ); ?>"
					title="<?php echo esc_attr( $var['desc'] ); ?>"><?php echo esc_html( $var['token'] ); ?></button>
			<?php endforeach; ?>
			<span class="ocwahello-var-picker__note"><?php esc_html_e( 'Yellow ones work on single posts and pages only.', 'oneclick-whatsapp-hello' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Render a collapsible variable reference table.
	 *
	 * @param bool $open Whether it starts open.
	 */
	private function render_variable_reference( $open = false ) {
		?>
		<details class="ocwahello-var-reference"<?php echo $open ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'What each variable stands for', 'oneclick-whatsapp-hello' ); ?></summary>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Variable', 'oneclick-whatsapp-hello' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Description', 'oneclick-whatsapp-hello' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( self::get_variable_definitions() as $var ) : ?>
					<tr>
						<td><code><?php echo esc_html( $var['token'] ); ?></code></td>
						<td><?php echo esc_html( $var['desc'] ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</details>
		<?php
	}

	// -----------------------------------------------------------------------
	// Menu
	// -----------------------------------------------------------------------

	/** Register the top-level admin menu page. */
	public function register_menu() {
		add_menu_page(
			esc_html__( 'WP Hello Options', 'oneclick-whatsapp-hello' ),
			esc_html__( 'WP Hello', 'oneclick-whatsapp-hello' ),
			'manage_options',
			'whatsapp-hello',
			array( $this, 'render_page' ),
			OCWAHELLO_PLUGIN_URL . 'assets/images/owh-icon.svg' // The app icon in full color, like the other Online Store Kit plugins. The generic icon: 'dashicons-format-chat'.
		);
	}

	// -----------------------------------------------------------------------
	// Saving
	// -----------------------------------------------------------------------

	/**
	 * Back to a tab, with a message.
	 *
	 * @param string $tab     Tab to open.
	 * @param string $message Key of the message shown there (see render_page()).
	 * @param int    $button  Number of the saved button to open.
	 */
	private function redirect( $tab, $message = 'true', $button = 0 ) {
		$section = self::current_section( $tab );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => 'whatsapp-hello',
					'tab'              => $tab,
					'section'          => '' !== $section ? $section : false,
					'button'           => $button > 0 ? $button : false,
					'settings-updated' => $message,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Name of the form field of a setting, or on the screen of a saved button, of a part of that button.
	 * The first 15 settings keep their name from 0.1.0.
	 *
	 * @param  string $key Setting key.
	 * @return string
	 */
	private static function field( $key ) {
		if ( self::$button ) {
			return 'ocwahello_button[' . $key . ']';
		}
		$old = 'shortcode_align' === $key || in_array( $key, OCWAHELLO_Settings::LEGACY_MAP, true );
		return ( $old ? 'wa_hello_' : 'ocwahello_' ) . $key;
	}

	/**
	 * What that field holds.
	 *
	 * @param  string $key Setting key.
	 * @return mixed
	 */
	private function value( $key ) {
		return self::$button ? self::$button[ $key ] : $this->settings->get( $key );
	}

	/**
	 * Handle POST saves for all tabs except Agents.
	 *
	 * Each form posts a hidden field `ocwahello_tab` that says which group of settings to save.
	 */
	public function handle_tab_save() {
		if ( ! isset( $_POST['ocwahello_tab_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'ocwahello_tab_save', 'ocwahello_tab_nonce' );
		ocwahello_check_access();

		$tab = isset( $_POST['ocwahello_tab'] ) ? sanitize_key( $_POST['ocwahello_tab'] ) : '';
		if ( ! isset( self::FORM_FIELDS[ $tab ] ) ) {
			return;
		}
		$keys = self::FORM_FIELDS[ $tab ];
		// A page opened before the update to 1.1.0 posts the teaser, the style and the share button in forms of their own.
		if ( 'floating_button' === $tab && isset( $_POST[ self::field( 'teaser_trigger' ) ] ) ) {
			$keys = array_merge( $keys, self::FORM_FIELDS['chat_teaser'], self::FORM_FIELDS['style_templates'] );
		}
		if ( 'button_config' === $tab && isset( $_POST[ self::field( 'share_button_text' ) ] ) ) {
			$keys = array_merge( $keys, self::FORM_FIELDS['share_button'] );
		}

		// Load current saved settings so only the keys of this form are overwritten.
		$current = get_option( OCWAHELLO_Settings::OPTION_KEY, array() );
		$current = wp_parse_args( is_array( $current ) ? $current : array(), OCWAHELLO_Settings::DEFAULTS );
		foreach ( $keys as $key ) {
			$name            = self::field( $key );
			$current[ $key ] = ocwahello_sanitize_setting( $key, isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by key.
		}

		update_option( OCWAHELLO_Settings::OPTION_KEY, $current );

		// The options from 0.1.0 win over the array, so the saved ones have to go.
		OCWAHELLO_Settings::delete_legacy( $keys );

		$moved = array(
			'chat_teaser'     => 'floating_button',
			'style_templates' => 'floating_button',
			'share_button'    => 'button_config',
			'availability'    => 'agents',
		);
		$this->redirect( $moved[ $tab ] ?? $tab );
	}

	/** Save the agents. The hours in the same form are left to handle_tab_save(). */
	public function handle_agents_save() {
		if ( ! isset( $_POST['ocwahello_agents_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'ocwahello_save_agents', 'ocwahello_agents_nonce' );
		ocwahello_check_access();

		$raw_agents = isset( $_POST['ocwahello_agents'] ) ? wp_unslash( $_POST['ocwahello_agents'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		$clean      = array();
		foreach ( is_array( $raw_agents ) ? $raw_agents : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$agent = OCWAHELLO_Agents::sanitize_agent( $raw );
			// Skip completely empty rows.
			if ( $agent['name'] . $agent['phone'] . $agent['role'] . $agent['message'] || $agent['avatar'] ) {
				$clean[] = $agent;
			}
		}
		$now = OCWAHELLO_Agents::get_all();
		// Keep who was added in another window after this one was opened.
		if ( isset( $_POST['ocwahello_agents_known'] ) ) {
			$known = array_merge( wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['ocwahello_agents_known'] ) ) ), array_column( $clean, 'id' ) );
			foreach ( $now as $agent ) {
				if ( ! in_array( $agent['id'], $known, true ) ) {
					$clean[] = $agent;
				}
			}
		}
		OCWAHELLO_Agents::save_all( $clean, max( array( 0, ...array_column( $now, 'id' ) ) ) );
		// A page opened before the update to 1.1.0 posts the agents in a form of their own.
		if ( ! isset( $_POST['ocwahello_tab_nonce'] ) ) {
			$this->redirect( 'agents' );
		}
	}

	/** Handle the POST save of a saved button. */
	public function handle_button_save() {
		if ( ! isset( $_POST['ocwahello_button_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'ocwahello_save_button', 'ocwahello_button_nonce' );
		ocwahello_check_access();
		$raw    = isset( $_POST['ocwahello_button'] ) ? wp_unslash( $_POST['ocwahello_button'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		$button = OCWAHELLO_Buttons::sanitize( is_array( $raw ) ? $raw : array() );
		if ( ! OCWAHELLO_Buttons::get( $button['id'] ) ) {
			$button['id'] = 0; // New, or deleted in another window meanwhile.
		}
		$this->redirect( 'button_config', 'true', OCWAHELLO_Buttons::save( $button ) );
	}

	/** Handle Duplicate and Delete in the list of saved buttons. */
	public function handle_button_list() {
		if ( ! isset( $_POST['ocwahello_button_list_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'ocwahello_button_list', 'ocwahello_button_list_nonce' );
		ocwahello_check_access();
		if ( isset( $_POST['ocwahello_delete'] ) ) {
			OCWAHELLO_Buttons::delete( absint( $_POST['ocwahello_delete'] ) );
			$this->redirect( 'button_config', 'button_deleted' );
		}
		$button = OCWAHELLO_Buttons::get( absint( $_POST['ocwahello_duplicate'] ?? 0 ) );
		if ( $button ) {
			/* translators: %s: name of the button */
			$name = sprintf( __( '%s (copy)', 'oneclick-whatsapp-hello' ), OCWAHELLO_Buttons::label( $button ) );
			$this->redirect(
				'button_config',
				'button_copied',
				OCWAHELLO_Buttons::save(
					array(
						'id'   => 0,
						'name' => $name,
					) + $button
				)
			);
		}
	}

	/** Handle the "Reset click counts" button. */
	public function handle_stats_reset() {
		if ( ! isset( $_POST['ocwahello_reset_stats_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'ocwahello_reset_stats', 'ocwahello_reset_stats_nonce' );
		ocwahello_check_access();
		OCWAHELLO_Analytics::reset_stats();
		$this->redirect( 'analytics', 'stats_reset' );
	}

	// -----------------------------------------------------------------------
	// Page renderer + tab router
	// -----------------------------------------------------------------------

	/**
	 * All tabs: key => dashicon and label.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function tabs() {
		return array(
			'welcome'          => array( 'admin-home', __( 'Welcome', 'oneclick-whatsapp-hello' ) ),
			'button_config'    => array( 'shortcode', __( 'Buttons', 'oneclick-whatsapp-hello' ) ),
			'floating_button'  => array( 'format-chat', _x( 'Floating', 'short name of the tab of the floating button', 'oneclick-whatsapp-hello' ) ),
			'agents'           => array( 'groups', __( 'Agents', 'oneclick-whatsapp-hello' ) ),
			'display_rules'    => array( 'visibility', _x( 'Rules', 'short name of the tab Display Rules', 'oneclick-whatsapp-hello' ) ),
			'appearance'       => array( 'admin-appearance', __( 'Appearance', 'oneclick-whatsapp-hello' ) ),
			'analytics'        => array( 'chart-bar', __( 'Analytics', 'oneclick-whatsapp-hello' ) ),
			'advanced'         => array( 'admin-tools', __( 'Advanced', 'oneclick-whatsapp-hello' ) ),
			'tutorial_support' => array( 'sos', __( 'Support', 'oneclick-whatsapp-hello' ) ),
			'more_plugins'     => array( 'megaphone', __( 'More Plugins', 'oneclick-whatsapp-hello' ) ),
		);
	}

	/**
	 * Sections of the long tabs: tab => section key => label. The first section opens by default.
	 *
	 * All sections of a tab are printed, and one is shown. They stay in one form, so the
	 * Save button saves the whole tab, whichever section is open.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function sections() {
		return array(
			'button_config'   => array(
				'button'    => __( 'Button', 'oneclick-whatsapp-hello' ),
				'privacy'   => __( 'Privacy notice', 'oneclick-whatsapp-hello' ),
				'share'     => __( 'Share Button', 'oneclick-whatsapp-hello' ),
				'variables' => __( 'Variables', 'oneclick-whatsapp-hello' ),
				'builder'   => __( 'Shortcode Builder', 'oneclick-whatsapp-hello' ),
			),
			'floating_button' => array(
				'button' => __( 'Button', 'oneclick-whatsapp-hello' ),
				'teaser' => __( 'Chat Teaser', 'oneclick-whatsapp-hello' ),
				'style'  => __( 'Style', 'oneclick-whatsapp-hello' ),
			),
			'agents'          => array(
				'agents'       => __( 'Agents', 'oneclick-whatsapp-hello' ),
				'availability' => __( 'Availability', 'oneclick-whatsapp-hello' ),
			),
			'appearance'      => array(
				'shortcode' => __( 'Shortcode Button', 'oneclick-whatsapp-hello' ),
				'floating'  => __( 'Floating Button', 'oneclick-whatsapp-hello' ),
				'share'     => __( 'Share Button', 'oneclick-whatsapp-hello' ),
			),
			'analytics'       => array(
				'report'   => __( 'Report', 'oneclick-whatsapp-hello' ),
				'settings' => __( 'Settings', 'oneclick-whatsapp-hello' ),
				'ga4'      => __( 'Google Analytics 4', 'oneclick-whatsapp-hello' ),
				'pixel'    => __( 'Facebook Pixel', 'oneclick-whatsapp-hello' ),
			),
		);
	}

	/**
	 * Key of the open section of a tab.
	 *
	 * @param  string $tab Tab key.
	 * @return string Empty for a tab without sections.
	 */
	private static function current_section( $tab ) {
		$sections = self::sections()[ $tab ] ?? array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks what to show.
		$section = isset( $_GET['section'] ) ? sanitize_key( $_GET['section'] ) : '';
		$opened  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( 'share_button' === $opened ) {
			$section = 'share'; // A tab of its own until 1.0.0.
		}
		if ( 'availability' === $opened ) {
			$section = 'availability'; // The same.
		}
		return isset( $sections[ $section ] ) ? $section : (string) key( $sections );
	}

	/**
	 * Key of the open tab.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'share_button' === $tab ) {
			return 'button_config';
		}
		if ( 'availability' === $tab ) {
			return 'agents';
		}
		return isset( self::tabs()[ $tab ] ) ? $tab : 'welcome';
	}

	/**
	 * Address of a tab.
	 *
	 * @param  string $tab     Tab key.
	 * @param  string $section Optional section of the tab.
	 * @return string Escaped URL.
	 */
	public function tab_url( $tab, $section = '' ) {
		return esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=' . $tab . ( $section ? '&section=' . $section : '' ) ) );
	}

	/** Render the full admin page. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'oneclick-whatsapp-hello' ) );
		}

		$active_tab = $this->current_tab();
		?>
		<div class="wrap owh-settings-wrap">
			<div class="owh-settings-header"><div class="owh-settings-header-content">
				<div class="owh-settings-header-left">
					<img class="owh-settings-icon" src="<?php echo esc_url( OCWAHELLO_PLUGIN_URL . 'assets/images/owh-icon.svg' ); ?>" width="60" height="60" alt="">
					<div>
						<h1><?php echo esc_html( OCWAHELLO_PLUGIN_NAME ); ?></h1>
						<p class="owh-settings-subtitle"><?php esc_html_e( 'Let visitors start a WhatsApp chat with one click.', 'oneclick-whatsapp-hello' ); ?></p>
					</div>
				</div>
				<span class="owh-version-badge">v<?php echo esc_html( OCWAHELLO_VERSION ); ?></span>
			</div></div>
			<hr class="wp-header-end">
			<?php $this->render_message(); ?>
			<div class="owh-tabs-wrap">
				<button type="button" class="owh-tabs__scroll owh-tabs__scroll--prev" tabindex="-1" aria-hidden="true" hidden><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></button>
				<nav class="owh-tabs" aria-label="<?php esc_attr_e( 'OneClick WP Hello settings', 'oneclick-whatsapp-hello' ); ?>">
					<?php foreach ( self::tabs() as $key => $tab ) : ?>
					<a href="<?php echo $this->tab_url( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" class="owh-tabs__tab<?php echo $active_tab === $key ? ' owh-tabs__tab--active" aria-current="page' : ''; ?>"><span class="dashicons dashicons-<?php echo esc_attr( $tab[0] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[1] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<button type="button" class="owh-tabs__scroll owh-tabs__scroll--next" tabindex="-1" aria-hidden="true" hidden><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>
			</div>
			<div class="owh-settings-content">
			<?php
			$this->render_subtabs( $active_tab );
			switch ( $active_tab ) {
				case 'button_config':
					$this->render_tab_button_config();
					break;
				case 'floating_button':
					$this->render_tab_floating_button();
					break;
				case 'agents':
					$this->render_tab_agents();
					break;
				case 'display_rules':
					$this->render_tab_display_rules();
					break;
				case 'appearance':
					$this->render_tab_appearance();
					break;
				case 'analytics':
					$this->render_tab_analytics();
					break;
				case 'advanced':
					$this->render_tab_advanced();
					break;
				case 'tutorial_support':
					$this->render_tab_support();
					break;
				case 'more_plugins':
					$this->render_tab_more_plugins();
					break;
				default:
					$this->render_tab_welcome();
					break;
			}
			?>
			</div>
		</div>
		<?php
	}

	/**
	 * Print the links to the sections of a tab. Each is a real address; admin-sections.js opens it without loading the page.
	 *
	 * @param string $tab Tab key.
	 */
	private function render_subtabs( $tab ) {
		if ( ! isset( self::sections()[ $tab ] ) ) {
			return;
		}
		echo '<nav class="owh-subtabs" aria-label="' . esc_attr( self::tabs()[ $tab ][1] ) . '">';
		foreach ( self::sections()[ $tab ] as $key => $label ) {
			echo '<a class="owh-subtabs__item" data-owh-open="' . esc_attr( $key ) . '" href="' . $this->tab_url( $tab, $key ) . '"' . ( self::current_section( $tab ) === $key ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</nav>';
	}

	/** Say what the last action did, once, on every tab. */
	private function render_message() {
		$result = isset( $_GET['settings-updated'] ) ? sanitize_key( $_GET['settings-updated'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'import_error' === $result ) {
			settings_errors( 'ocwahello_import' );
			return;
		}
		$messages = array(
			'true'           => __( 'Settings saved.', 'oneclick-whatsapp-hello' ),
			'imported'       => __( 'Settings, agents and saved buttons imported.', 'oneclick-whatsapp-hello' ),
			'reset'          => __( 'All settings are back to their defaults. All agents and saved buttons are removed.', 'oneclick-whatsapp-hello' ),
			'stats_reset'    => __( 'Click counts reset.', 'oneclick-whatsapp-hello' ),
			'button_deleted' => __( 'Button deleted.', 'oneclick-whatsapp-hello' ),
			'button_copied'  => __( 'This is the copy. Give it a name of its own.', 'oneclick-whatsapp-hello' ),
		);
		if ( isset( $messages[ $result ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $result ] ) . '</p></div>';
		}
	}

	// -----------------------------------------------------------------------
	// Building blocks: cards, forms and rows
	// -----------------------------------------------------------------------

	/**
	 * Open a card.
	 *
	 * @param string $icon        Dashicon name without "dashicons-".
	 * @param string $title       Heading.
	 * @param string $description Optional first line. May hold links and code.
	 * @param string $action      Optional escaped button at the end of the head.
	 */
	public function card_open( $icon, $title, $description = '', $action = '' ) {
		echo '<div class="owh-settings-card"><div class="owh-card-header"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><h2>' . esc_html( $title ) . '</h2>' . $action . '</div><div class="owh-card-body">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( '' !== $description ) {
			echo '<p class="owh-card-description">' . $this->kses( $description ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/** Close a card. */
	public function card_close() {
		echo '</div></div>';
	}

	/**
	 * Attributes that show an element only in some sections of the open tab.
	 *
	 * @param  string $keys Section keys, separated by spaces.
	 * @return string Escaped attributes.
	 */
	private function in_section( $keys ) {
		return ' data-owh-section="' . esc_attr( $keys ) . '"' . ( in_array( self::current_section( $this->current_tab() ), explode( ' ', $keys ), true ) ? '' : ' hidden' );
	}

	/**
	 * Open a section of a tab.
	 *
	 * @param string $key Section key.
	 */
	private function section_open( $key ) {
		echo '<div' . $this->in_section( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** Close a section. */
	private function section_close() {
		echo '</div>';
	}

	/**
	 * Print the Save bar.
	 *
	 * @param string $sections Optional section keys, when not every section has something to save.
	 */
	private function save_bar( $sections = '' ) {
		echo '<div class="owh-settings-footer"' . ( $sections ? $this->in_section( $sections ) : '' ) . '><button type="submit" class="owh-button-primary">' . esc_html__( 'Save Changes', 'oneclick-whatsapp-hello' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print an information box.
	 *
	 * @param string $text Text. May hold links and code.
	 */
	public function info( $text ) {
		echo '<div class="owh-notice-info"><span class="dashicons dashicons-info" aria-hidden="true"></span><p>' . $this->kses( $text ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Clean a text that may hold links, bold text and code.
	 *
	 * @param  string $text Text.
	 * @return string
	 */
	private function kses( $text ) {
		return wp_kses(
			$text,
			array(
				'strong' => array(),
				'code'   => array(),
				'a'      => array( 'href' => array() ),
			)
		);
	}

	/**
	 * Open a settings form.
	 *
	 * @param string $tab Key in FORM_FIELDS.
	 */
	private function form_open( $tab ) {
		echo '<form method="post" action="">';
		wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' );
		echo '<input type="hidden" name="ocwahello_tab" value="' . esc_attr( $tab ) . '">';
	}

	/** Open the table that holds the rows of a card. */
	private function rows_open() {
		echo '<table class="form-table" role="presentation"><tbody>';
	}

	/** Close the table. */
	private function rows_close() {
		echo '</tbody></table>';
	}

	/**
	 * Open a row.
	 *
	 * @param string $label Label in the first column.
	 * @param string $field Id of the field, when the label belongs to one field.
	 * @param string $id    Optional id of the row.
	 * @param bool   $shown False hides the row until a script shows it.
	 */
	private function row_open( $label, $field = '', $id = '', $shown = true ) {
		echo '<tr' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ( $shown ? '' : ' style="display:none"' ) . '><th scope="row">';
		echo $field ? '<label for="' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label );
		echo '</th><td>';
	}

	/**
	 * Close a row.
	 *
	 * @param string $help Optional help text under the field. May hold links and code.
	 * @param string $key  Setting key of the field that uses described().
	 */
	private function row_close( $help = '', $key = '' ) {
		if ( '' !== $help ) {
			echo '<p class="description"' . ( $key ? ' id="' . esc_attr( self::field( $key ) ) . '-help"' : '' ) . '>' . $this->kses( $help ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cleaned there.
		}
		echo '</td></tr>';
	}

	/**
	 * The attribute that ties the help text of a row to its field, for screen readers.
	 *
	 * @param  string $key  Setting key. Give it to row_close() too.
	 * @param  string $help Help text.
	 * @return string Escaped, with a space in front.
	 */
	private static function described( $key, $help ) {
		return '' === $help ? '' : ' aria-describedby="' . esc_attr( self::field( $key ) ) . '-help"';
	}

	/**
	 * An on/off switch.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Row label.
	 * @param string $text  Text next to the switch.
	 * @param string $help  Optional help text.
	 * @param string $value Saved value when on.
	 */
	private function switch_row( $key, $label, $text, $help = '', $value = 'yes' ) {
		$this->row_open( $label, self::field( $key ) );
		$this->render_switch( $key, $text, $value, $help );
		$this->row_close( $help, $key );
	}

	/**
	 * The switch itself, for places outside a table.
	 *
	 * @param string $key   Setting key.
	 * @param string $text  Text beside the switch.
	 * @param string $value Value when on.
	 * @param string $help  Help text of its row.
	 */
	private function render_switch( $key, $text, $value = 'yes', $help = '' ) {
		printf(
			'<div class="owh-switch-row"><input type="checkbox" class="owh-switch" id="%1$s" name="%1$s" value="%2$s"%3$s%5$s> <label for="%1$s">%4$s</label></div>',
			esc_attr( self::field( $key ) ),
			esc_attr( $value ),
			checked( $this->value( $key ), $value, false ),
			esc_html( $text ),
			self::described( $key, $help ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
	}

	/**
	 * A text field.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Row label.
	 * @param string $placeholder Example.
	 * @param string $help        Optional help text.
	 */
	private function text_row( $key, $label, $placeholder = '', $help = '' ) {
		$this->row_open( $label, self::field( $key ) );
		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s"%4$s>',
			esc_attr( self::field( $key ) ),
			esc_attr( $this->value( $key ) ),
			esc_attr( $placeholder ),
			self::described( $key, $help ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		$this->row_close( $help, $key );
	}

	/**
	 * A message field, with the variable buttons when it can hold variables.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Row label.
	 * @param string $placeholder Example.
	 * @param string $help        Optional help text.
	 * @param bool   $variables   Print the variable buttons.
	 */
	private function message_row( $key, $label, $placeholder, $help = '', $variables = true ) {
		$this->row_open( $label, self::field( $key ) );
		if ( $variables ) {
			$this->render_variable_picker( self::field( $key ) );
		}
		printf(
			'<textarea id="%1$s" name="%1$s" rows="4" placeholder="%2$s"%4$s>%3$s</textarea>',
			esc_attr( self::field( $key ) ),
			esc_attr( $placeholder ),
			esc_textarea( $this->value( $key ) ),
			self::described( $key, $help ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		$this->row_close( $help, $key );
	}

	/**
	 * A number field.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Row label.
	 * @param string $help  Help text.
	 * @param int    $max   Optional highest value.
	 */
	private function number_row( $key, $label, $help, $max = 0 ) {
		$this->row_open( $label, self::field( $key ) );
		printf(
			'<input type="number" id="%1$s" name="%1$s" min="1"%2$s value="%3$s"%4$s>',
			esc_attr( self::field( $key ) ),
			$max ? ' max="' . (int) $max . '"' : '',
			esc_attr( $this->settings->get( $key ) ),
			self::described( $key, $help ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		$this->row_close( $help, $key );
	}

	/**
	 * A choice between a few options.
	 *
	 * @param string               $key     Setting key.
	 * @param string               $label   Row label.
	 * @param array<string,string> $options Value => text.
	 * @param bool                 $inline  All on one line.
	 * @param string               $help    Optional help text.
	 * @param string               $id      Optional id of the row.
	 * @param bool                 $shown   False hides the row until a script shows it.
	 */
	private function radio_row( $key, $label, array $options, $inline = false, $help = '', $id = '', $shown = true ) {
		$this->row_open( $label, '', $id, $shown );
		$this->radios( $key, $label, $options, $inline );
		$this->row_close( $help );
	}

	/**
	 * The icon of a button: which one, an image of one's own, its place and its size. admin-icon.js shows the rows that count.
	 *
	 * @param string $key Setting key of the icon. Those of the other rows start with it.
	 */
	private function icon_rows( $key ) {
		$names = array(
			'no'      => __( 'None', 'oneclick-whatsapp-hello' ),
			'yes'     => 'WhatsApp',
			'chat'    => __( 'Chat', 'oneclick-whatsapp-hello' ),
			'phone'   => __( 'Phone', 'oneclick-whatsapp-hello' ),
			'share'   => __( 'Share', 'oneclick-whatsapp-hello' ),
			'send'    => __( 'Send', 'oneclick-whatsapp-hello' ),
			'support' => __( 'Support', 'oneclick-whatsapp-hello' ),
			'image'   => __( 'Your image', 'oneclick-whatsapp-hello' ),
		);
		$icons = array_intersect_key( $names, array_flip( OCWAHELLO_Appearance::ICONS[ $key ] ?? OCWAHELLO_Appearance::ICONS['sc_icon'] ) );
		$icon  = $this->value( $key );
		$url   = wp_get_attachment_image_url( $this->value( $key . '_image' ), 'medium' );
		$bare  = self::$button && '' === self::$button['text']; // Then there is always an icon, and nothing to put it before or after.

		$this->row_open( __( 'Icon', 'oneclick-whatsapp-hello' ) );
		echo '<fieldset class="owh-icons" data-owh-icon="owh-' . esc_attr( $key ) . '"><legend class="screen-reader-text">' . esc_html__( 'Icon', 'oneclick-whatsapp-hello' ) . '</legend>';
		foreach ( $icons as $value => $name ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s"%3$s>%4$s<span>%5$s</span></label>',
				esc_attr( self::field( $key ) ),
				esc_attr( $value ),
				checked( $icon, $value, false ),
				ocwahello_svg( $value ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
				esc_html( $name )
			);
		}
		echo '</fieldset>';
		$this->row_close( __( 'It takes the color of the text. Visitors know the WhatsApp icon best.', 'oneclick-whatsapp-hello' ) );

		$this->row_open( $names['image'], '', "owh-$key-image", 'image' === $icon );
		?>
		<div class="owh-image">
			<span class="owh-image__view"><img alt="" <?php echo $url ? 'src="' . esc_url( $url ) . '"' : 'style="display:none"'; ?>><?php echo ocwahello_svg( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></span>
			<input type="hidden" name="<?php echo esc_attr( self::field( $key . '_image' ) ); ?>" value="<?php echo (int) $this->value( $key . '_image' ); ?>">
			<button type="button" class="owh-button-secondary owh-image__choose"><?php esc_html_e( 'Choose image', 'oneclick-whatsapp-hello' ); ?></button>
			<button type="button" class="owh-button-secondary owh-button--danger owh-image__remove"<?php echo $url ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'oneclick-whatsapp-hello' ); ?></button>
		</div>
		<?php
		$this->row_close( __( 'It keeps its own colors. A square PNG with a transparent background looks best.', 'oneclick-whatsapp-hello' ) );

		$this->radio_row(
			$key . '_position',
			__( 'Icon position', 'oneclick-whatsapp-hello' ),
			array(
				'before' => __( 'Before the text', 'oneclick-whatsapp-hello' ),
				'after'  => __( 'After the text', 'oneclick-whatsapp-hello' ),
			),
			true,
			'',
			"owh-$key-position",
			'no' !== $icon && ! $bare
		);

		$size   = self::field( $key . '_size' );
		$pixels = (int) $this->value( $key . '_size' );
		$this->row_open( __( 'Icon size', 'oneclick-whatsapp-hello' ), $size, "owh-$key-size", 'no' !== $icon || $bare );
		printf(
			'<input type="number" id="%1$s" name="%1$s" min="10" max="64" value="%2$s" placeholder="%3$s">',
			esc_attr( $size ),
			esc_attr( $pixels > 0 ? $pixels : '' ),
			esc_attr__( 'Automatic', 'oneclick-whatsapp-hello' )
		);
		$this->row_close( __( 'In pixels, from 10 to 64. Leave empty and the icon follows the size of the button.', 'oneclick-whatsapp-hello' ) );
	}

	/**
	 * The choice itself, for places outside a table.
	 *
	 * @param string               $key     Setting key.
	 * @param string               $label   What is chosen, for screen readers.
	 * @param array<string,string> $options Value => text.
	 * @param bool                 $inline  Side by side.
	 */
	private function radios( $key, $label, array $options, $inline = false ) {
		echo '<fieldset class="owh-choices' . ( $inline ? ' owh-choices--inline' : '' ) . '"><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
		foreach ( $options as $value => $text ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s"%3$s> <span>%4$s</span></label>',
				esc_attr( self::field( $key ) ),
				esc_attr( $value ),
				checked( $this->value( $key ), $value, false ),
				esc_html( $text )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Alignment of a button.
	 *
	 * @param string $key  Setting key.
	 * @param string $help Help text.
	 */
	private function align_row( $key, $help ) {
		$this->radio_row(
			$key,
			__( 'Alignment', 'oneclick-whatsapp-hello' ),
			array(
				''       => __( "The theme's own", 'oneclick-whatsapp-hello' ),
				'left'   => __( 'Left', 'oneclick-whatsapp-hello' ),
				'center' => __( 'Center', 'oneclick-whatsapp-hello' ),
				'right'  => __( 'Right', 'oneclick-whatsapp-hello' ),
			),
			true,
			$help
		);
	}

	/**
	 * Tick boxes for all public post types.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Row label.
	 * @param string $help  Help text.
	 */
	private function post_types_row( $key, $label, $help ) {
		$saved = (array) $this->settings->get( $key );
		$this->row_open( $label );
		echo '<fieldset class="owh-checks"><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			printf(
				'<label><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s <code>%2$s</code></label>',
				esc_attr( self::field( $key ) ),
				esc_attr( $type->name ),
				checked( in_array( $type->name, $saved, true ), true, false ),
				esc_html( $type->label )
			);
		}
		echo '</fieldset>';
		$this->row_close( $help );
	}

	/**
	 * A colour field with a Reset button.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Row label.
	 * @param string $help  Optional help text.
	 */
	private function color_row( $key, $label, $help = '' ) {
		$id      = self::field( $key );
		$default = OCWAHELLO_Settings::DEFAULTS[ $key ];
		$this->row_open( $label, $id );
		printf(
			'<input type="color" id="%1$s" name="%1$s" value="%2$s"> <button type="button" class="owh-button-secondary owh-button--small ocwahello-color-reset" data-target="%1$s" data-default="%3$s">%4$s%5$s</button>',
			esc_attr( $id ),
			esc_attr( $this->settings->get( $key ) ),
			esc_attr( $default ),
			esc_html__( 'Reset', 'oneclick-whatsapp-hello' ),
			self::about( $label ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		$this->row_close( $help );
	}

	/**
	 * Weekday tick boxes and two time fields.
	 *
	 * @param string[] $names Field names of days, open and close.
	 * @param string[] $days  Ticked days.
	 * @param string   $open  HH:MM.
	 * @param string   $close HH:MM.
	 */
	private function render_hours( array $names, array $days, $open, $close ) {
		global $wp_locale;
		echo '<div class="ocwahello-shift-day-grid" role="group" aria-label="' . esc_attr__( 'Days', 'oneclick-whatsapp-hello' ) . '">';
		foreach ( OCWAHELLO_Agents::VALID_DAYS as $i => $day ) {
			$full = $wp_locale->get_weekday( ( $i + 1 ) % 7 );
			printf(
				'<label class="ocwahello-shift-day-label" title="%1$s"><input type="checkbox" name="%2$s[]" value="%3$s"%4$s> %5$s</label>',
				esc_attr( $full ),
				esc_attr( $names[0] ),
				esc_attr( $day ),
				checked( in_array( $day, $days, true ), true, false ),
				esc_html( $wp_locale->get_weekday_abbrev( $full ) )
			);
		}
		echo '</div><div class="ocwahello-shift-time-row">';
		printf(
			'<label>%1$s <input type="time" name="%2$s" value="%3$s"></label><label>%4$s <input type="time" name="%5$s" value="%6$s"></label>',
			esc_html__( 'Opens at', 'oneclick-whatsapp-hello' ),
			esc_attr( $names[1] ),
			esc_attr( $open ),
			esc_html__( 'Closes at', 'oneclick-whatsapp-hello' ),
			esc_attr( $names[2] ),
			esc_attr( $close )
		);
		echo '</div><p class="description">' . esc_html__( 'A closing time earlier than the opening time means the next day, such as 22:00 to 06:00. With no day ticked, it stays closed.', 'oneclick-whatsapp-hello' ) . '</p>';
	}

	// -----------------------------------------------------------------------
	// Tab: Welcome
	// -----------------------------------------------------------------------

	/** Render the Welcome tab. */
	private function render_tab_welcome() {
		$this->card_open(
			'format-chat',
			__( 'Turn every visitor into a WhatsApp conversation', 'oneclick-whatsapp-hello' ),
			__( 'Thank you for using OneClick WP Hello. These four steps get you going:', 'oneclick-whatsapp-hello' )
		);
		$steps = array(
			array( 'button_config', __( 'Set your number', 'oneclick-whatsapp-hello' ), __( 'Fill in your WhatsApp number, or add your whole team under Agents.', 'oneclick-whatsapp-hello' ) ),
			array( 'floating_button', __( 'Switch on the floating button', 'oneclick-whatsapp-hello' ), __( 'Choose its place, its style, and a greeting that invites visitors to chat.', 'oneclick-whatsapp-hello' ) ),
			array( 'button_config', __( 'Put buttons in your pages', 'oneclick-whatsapp-hello' ), __( 'Build a shortcode without writing code, or add the WP Hello blocks in the editor.', 'oneclick-whatsapp-hello' ), 'builder' ),
			array( 'analytics', __( 'See what gets clicked', 'oneclick-whatsapp-hello' ), __( 'Count clicks per button and per agent, or send them to Google Analytics 4 and Facebook Pixel.', 'oneclick-whatsapp-hello' ) ),
		);
		echo '<ol class="owh-steps">';
		foreach ( $steps as $step ) {
			echo '<li><a href="' . $this->tab_url( $step[0], $step[3] ?? '' ) . '">' . esc_html( $step[1] ) . '</a><span>' . esc_html( $step[2] ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ol>';
		$this->card_close();

		$features = array(
			array( 'button', __( 'Simple chat button', 'oneclick-whatsapp-hello' ), __( 'A WhatsApp button anywhere, with your own text and a message that is already filled in.', 'oneclick-whatsapp-hello' ), 'button_config' ),
			array( 'format-chat', __( 'Floating button', 'oneclick-whatsapp-hello' ), __( 'A button in the corner of every page, with a tooltip, a greeting and three styles.', 'oneclick-whatsapp-hello' ), 'floating_button' ),
			array( 'groups', __( 'Team popup', 'oneclick-whatsapp-hello' ), __( 'Each person has a name, a role, a photo, a number and working hours of their own.', 'oneclick-whatsapp-hello' ), 'agents' ),
			array( 'clock', __( 'Opening hours', 'oneclick-whatsapp-hello' ), __( 'Show a badge or a message outside your hours, or hide the button.', 'oneclick-whatsapp-hello' ), 'agents', 'availability' ),
			array( 'share', __( 'Share button', 'oneclick-whatsapp-hello' ), __( 'Readers send your page to the people they choose.', 'oneclick-whatsapp-hello' ), 'button_config', 'share' ),
			array( 'visibility', __( 'Display rules', 'oneclick-whatsapp-hello' ), __( 'Show the floating button everywhere, only on some pages, or everywhere except those.', 'oneclick-whatsapp-hello' ), 'display_rules' ),
			array( 'privacy', __( 'Privacy notice', 'oneclick-whatsapp-hello' ), __( 'Ask for consent with a tick box and a link to your privacy policy before a chat opens.', 'oneclick-whatsapp-hello' ), 'button_config', 'privacy' ),
			array( 'chart-bar', __( 'Click report', 'oneclick-whatsapp-hello' ), __( 'Which buttons, agents, pages and hours bring you chats, counted on your own site.', 'oneclick-whatsapp-hello' ), 'analytics' ),
		);
		$this->card_open( 'star-filled', __( 'What you can do with it', 'oneclick-whatsapp-hello' ) );
		echo '<div class="owh-features">';
		foreach ( $features as $feature ) {
			$this->render_tile( $feature[0], '<a href="' . $this->tab_url( $feature[3], $feature[4] ?? '' ) . '">' . esc_html( $feature[1] ) . '</a>', $feature[2] );
		}
		echo '</div>';
		$this->card_close();

		$this->render_donate_card();
	}

	/**
	 * A tile with an icon, a link and a line of text, on Welcome and Support.
	 *
	 * @param string $icon Dashicon, without its prefix.
	 * @param string $link Link as HTML, escaped.
	 * @param string $text Text under the link.
	 */
	private function render_tile( $icon, $link, $text ) {
		echo '<div class="owh-feature"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><h3>' . $link . '</h3><p>' . esc_html( $text ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the link is escaped by the caller.
	}

	/**
	 * A link that opens in a new tab and says so to screen readers.
	 *
	 * @param  string $url  Address.
	 * @param  string $text Text of the link.
	 * @return string Escaped.
	 */
	private static function new_tab_link( $url, $text ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $text ) . ocwahello_new_tab_note() . '</a>';
	}

	/** The donate box and credit line, on Welcome and Support. */
	private function render_donate_card() {
		$this->card_open( 'heart', __( 'Support this plugin', 'oneclick-whatsapp-hello' ) );
		echo ocwahello_donate_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->card_close();
		ocwahello_render_credit_line();
	}

	// -----------------------------------------------------------------------
	// Tab: Buttons
	// -----------------------------------------------------------------------

	/** Render the Buttons settings tab. */
	private function render_tab_button_config() {
		$button = $this->open_button();
		if ( $button ) {
			$this->render_button_form( $button );
			return;
		}
		$this->form_open( 'button_config' );

		$this->section_open( 'button' );
		$this->card_open( 'whatsapp', __( 'Button', 'oneclick-whatsapp-hello' ), __( 'These are the defaults of the <code>[wa-hello]</code> shortcode and the WhatsApp Contact block. Each button can have its own text, message and number.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->row_open( __( 'WhatsApp number', 'oneclick-whatsapp-hello' ), 'wa_hello_whatsapp_number' );
		?>
		<input type="text" id="wa_hello_whatsapp_number" name="wa_hello_whatsapp_number" dir="ltr" inputmode="tel" data-owh-number="qr" aria-describedby="wa_hello_whatsapp_number-help"
				value="<?php echo esc_attr( $this->settings->get( 'whatsapp_number' ) ); ?>" placeholder="6281234567890">
		<?php
		$this->row_close( __( 'With the country code, without + or 0 in front. The floating button uses it too when no agent is active.', 'oneclick-whatsapp-hello' ), 'whatsapp_number' );
		$this->text_row( 'shortcode_text_button', __( 'Button text', 'oneclick-whatsapp-hello' ), __( 'e.g. Chat on WhatsApp', 'oneclick-whatsapp-hello' ), __( 'Leave empty for a button with only the icon.', 'oneclick-whatsapp-hello' ) );
		$this->message_row( 'shortcode_message', __( 'Message', 'oneclick-whatsapp-hello' ), __( 'e.g. Hello, I have a question about {page_title}', 'oneclick-whatsapp-hello' ), __( 'Already typed when WhatsApp opens. The visitor can still change it.', 'oneclick-whatsapp-hello' ) );
		$this->align_row( 'shortcode_align', __( 'One button can differ: <code>[wa-hello align="center"]</code>.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'shortcode_target', __( 'Open in a new tab', 'oneclick-whatsapp-hello' ), __( 'Open WhatsApp in a new tab', 'oneclick-whatsapp-hello' ), '', '_blank' );
		$this->switch_row( 'hide_button', __( 'Phones only', 'oneclick-whatsapp-hello' ), __( 'Hide the button on computers', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->render_variable_reference();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'privacy' );
		$this->card_open( 'privacy', __( 'Privacy notice', 'oneclick-whatsapp-hello' ), __( 'Puts a tick box under the button. The button works once the visitor has ticked it. The floating button, and buttons with an agent or a number of their own, do not ask. A button from the Shortcode Builder has its own switch for this.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'gdpr_status_enable', __( 'Ask for consent', 'oneclick-whatsapp-hello' ), __( 'Show the tick box', 'oneclick-whatsapp-hello' ) );
		$this->message_row( 'gdpr_message', __( 'Text next to the box', 'oneclick-whatsapp-hello' ), __( 'e.g. I have read the [ocwahello-gdpr]', 'oneclick-whatsapp-hello' ), __( '<code>[ocwahello-gdpr]</code> prints a link to the page below. <code>[gdpr]</code> still works. Leave the text empty for "I have read the privacy policy", with that link.', 'oneclick-whatsapp-hello' ), false );
		$this->row_open( __( 'Privacy policy page', 'oneclick-whatsapp-hello' ), 'wa_hello_gdpr_privacy_page' );
		$this->render_pages_dropdown( 'wa_hello_gdpr_privacy_page', $this->settings->get( 'gdpr_privacy_page' ) );
		$this->row_close();
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->render_share_sections();

		$this->save_bar( 'button privacy share variables' );
		echo '</form>';

		$this->render_button_list();
	}

	/**
	 * Address of the screen of one saved button.
	 *
	 * @param  int|string $id Number of the button, or "new".
	 * @return string Escaped URL.
	 */
	private function button_url( $id ) {
		return $this->tab_url( 'button_config', 'builder' ) . '&#038;button=' . $id;
	}

	/**
	 * The saved button whose screen is open.
	 *
	 * @return array<string,mixed>|null Null: the list.
	 */
	private function open_button() {
		$id = isset( $_GET['button'] ) && 'button_config' === $this->current_tab() ? sanitize_key( $_GET['button'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 'new' === $id ? OCWAHELLO_Buttons::blank() : OCWAHELLO_Buttons::get( absint( $id ) );
	}

	/** Render the Shortcode Builder: the list of saved buttons. */
	private function render_button_list() {
		$this->section_open( 'builder' );
		$list = OCWAHELLO_Buttons::get_all();
		$text = __( 'Make as many buttons as you like, each with its own text, look and people. Change one here and it changes on every page.', 'oneclick-whatsapp-hello' );
		$link = 'href="' . $this->button_url( 'new' ) . '"';
		$new  = esc_html__( 'New button', 'oneclick-whatsapp-hello' );
		if ( ! $list ) {
			$this->card_open( 'shortcode', __( 'Your buttons', 'oneclick-whatsapp-hello' ) );
			echo '<div class="owh-report__none"><span class="dashicons dashicons-shortcode" aria-hidden="true"></span><strong>' . esc_html__( 'No buttons yet', 'oneclick-whatsapp-hello' ) . '</strong><span>' . esc_html( $text ) . '</span><a class="owh-button-primary" ' . $link . '>' . $new . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$this->card_close();
			$this->section_close();
			return;
		}
		$this->card_open( 'shortcode', __( 'Your buttons', 'oneclick-whatsapp-hello' ), $text, '<a class="owh-button-primary owh-button--small" ' . $link . '><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . $new . '</a>' );
		$clicks = 'yes' === $this->settings->get( 'analytics_enable' ) ? OCWAHELLO_Analytics::get_stats()['buttons'] : null;
		?>
		<form method="post" action="<?php echo $this->tab_url( 'button_config', 'builder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" class="owh-buttons">
			<?php wp_nonce_field( 'ocwahello_button_list', 'ocwahello_button_list_nonce' ); ?>
			<ul>
				<?php
				foreach ( $list as $id => $button ) :
					$name = OCWAHELLO_Buttons::label( $button );
					$of   = self::about( $name );
					$info = array( $this->who_answers( $button ) );
					if ( null !== $clicks ) {
						/* translators: %s: number of clicks */
						$text   = sprintf( _n( '%s click', '%s clicks', $clicks[ $id ] ?? 0, 'oneclick-whatsapp-hello' ), number_format_i18n( $clicks[ $id ] ?? 0 ) );
						$info[] = str_replace( ' ', "\u{a0}", $text ); // On one line.
					}
					/* translators: %s: name of the button */
					$ask = sprintf( __( 'Delete "%s"? Pages that use it will show nothing in its place.', 'oneclick-whatsapp-hello' ), $name );
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $of and button_url() are escaped.
					?>
				<li class="owh-buttons__row">
					<div class="owh-buttons__look" aria-hidden="true"><?php $this->render_button_preview( $button ); ?></div>
					<div class="owh-buttons__name"><h3><?php echo esc_html( $name ); ?></h3><p><?php echo esc_html( implode( ' · ', $info ) ); ?></p></div>
					<?php $this->render_copy( $id, $of ); ?>
					<div class="owh-buttons__actions">
						<a class="owh-button-secondary owh-button--small" href="<?php echo $this->button_url( $id ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span><?php echo esc_html__( 'Edit', 'oneclick-whatsapp-hello' ) . $of; ?></a>
						<button type="submit" class="owh-button-secondary owh-button--small owh-buttons__icon" name="ocwahello_duplicate" value="<?php echo (int) $id; ?>" title="<?php esc_attr_e( 'Duplicate', 'oneclick-whatsapp-hello' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><span><?php echo esc_html__( 'Duplicate', 'oneclick-whatsapp-hello' ) . $of; ?></span></button>
						<button type="submit" class="owh-button-secondary owh-button--small owh-button--danger owh-buttons__icon" name="ocwahello_delete" value="<?php echo (int) $id; ?>" title="<?php esc_attr_e( 'Delete', 'oneclick-whatsapp-hello' ); ?>" <?php echo self::ask_first( $ask ); ?>><span class="dashicons dashicons-trash" aria-hidden="true"></span><span><?php echo esc_html__( 'Delete', 'oneclick-whatsapp-hello' ) . $of; ?></span></button>
					</div>
				</li>
					<?php
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
				endforeach;
				?>
			</ul>
		</form>
		<?php
		$this->card_close();
		$this->section_close();
	}

	/**
	 * What a button is for, read out after its text by screen readers.
	 *
	 * @param  string $name Name of that thing.
	 * @return string Safe HTML.
	 */
	private static function about( $name ) {
		/* translators: comes right after the text of a button, as in "Edit: Sales". %s: name of what the button is for */
		return '<span class="screen-reader-text">' . esc_html( sprintf( __( ': %s', 'oneclick-whatsapp-hello' ), $name ) ) . '</span>';
	}

	/**
	 * The attribute that asks before a button does its work.
	 *
	 * No & or quote is left in the question: a browser would read an &quot; in a name as the end of it, and run the rest.
	 *
	 * @param  string $question Question.
	 * @return string Safe HTML.
	 */
	private static function ask_first( $question ) {
		return 'onclick="return confirm(' . esc_attr( wp_json_encode( $question, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS ) ) . ')"';
	}

	/**
	 * Say in a few words who answers a saved button.
	 *
	 * @param  array<string,mixed> $button Button.
	 * @return string
	 */
	private function who_answers( array $button ) {
		$people = OCWAHELLO_Buttons::people( $button );
		if ( count( $people ) > 1 ) {
			/* translators: %s: number of agents, two or more */
			return sprintf( _n( 'Visitor picks from %s agent', 'Visitor picks from %s agents', count( $people ), 'oneclick-whatsapp-hello' ), number_format_i18n( count( $people ) ) );
		}
		if ( $people ) {
			$agent = reset( $people );
			return implode( ', ', array_filter( array( OCWAHELLO_Agents::name( $agent ), $agent['role'] ) ) );
		}
		if ( 'number' === $button['who'] && '' !== $button['phone'] ) {
			return OCWAHELLO_Agents::name( array( 'phone' => $button['phone'] ) );
		}
		return '' === $this->settings->get( 'whatsapp_number' ) ? __( 'No number yet, so it does not show', 'oneclick-whatsapp-hello' ) : __( 'Your main number', 'oneclick-whatsapp-hello' );
	}

	/**
	 * Print the shortcode of a saved button with a Copy button.
	 *
	 * @param int    $id Number of the button.
	 * @param string $of Escaped text behind "Copy" for screen readers.
	 */
	private function render_copy( $id, $of = '' ) {
		echo '<div class="owh-copy"><code dir="ltr">[wa-hello button="' . (int) $id . '"]</code><button type="button" class="owh-button-secondary owh-button--small" data-owh-copy="' . esc_attr__( 'Copied', 'oneclick-whatsapp-hello' ) . '"><span>' . esc_html__( 'Copy', 'oneclick-whatsapp-hello' ) . '</span>' . $of . '</button><span class="screen-reader-text" role="status"></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print a saved button as visitors see it, without its link. The styles are those of the site.
	 *
	 * @param array<string,mixed> $button Button.
	 */
	private function render_button_preview( array $button ) {
		$bare = '' === $button['text'];
		$icon = str_replace( '<span ', '<span ' . ( 'no' === $button['icon'] && ! $bare ? 'hidden ' : '' ), OCWAHELLO_Buttons::icon( $button ) );
		$text = '<span class="owh-preview__text"' . ( $bare ? ' hidden' : '' ) . '>' . esc_html( $button['text'] ) . '</span>';
		printf(
			'<div class="ocwahello-shortcode-wrap owh-preview" style="%1$s"><span class="owh-preview__button %2$s">%3$s</span></div>',
			esc_attr( OCWAHELLO_Appearance::custom_properties( 'own' === $button['look'] ? $button : OCWAHELLO_Buttons::blank() ) ),
			$bare ? 'shortcode_wa_button_nt' : 'gdpr_wa_button_input',
			'after' === $button['icon_position'] ? $text . $icon : $icon . $text // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}

	/**
	 * Render the screen of one saved button. The rows are those of the settings tabs, filled from the button.
	 *
	 * @param array<string,mixed> $button Button.
	 */
	private function render_button_form( array $button ) {
		self::$button = $button;
		$agents       = array_filter(
			OCWAHELLO_Agents::get_all(),
			static function ( $agent ) use ( $button ) {
				return 'yes' === ( $agent['active'] ?? '' ) || in_array( $agent['id'], $button['agents'], true );
			}
		);
		$own          = 'own' === $button['look'];
		$notice       = 'yes' === $this->settings->get( 'gdpr_status_enable' );
		?>
		<p class="owh-back"><a href="<?php echo $this->tab_url( 'button_config', 'builder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span><?php esc_html_e( 'All buttons', 'oneclick-whatsapp-hello' ); ?></a></p>
		<form method="post" action="" id="owh-builder" class="owh-builder"><div class="owh-builder__grid">
		<div class="owh-builder__fields">
			<?php
			wp_nonce_field( 'ocwahello_save_button', 'ocwahello_button_nonce' );
			echo '<input type="hidden" name="' . esc_attr( self::field( 'id' ) ) . '" value="' . (int) $button['id'] . '">';

			$this->card_open( 'format-chat', __( 'Button and message', 'oneclick-whatsapp-hello' ) );
			$this->rows_open();
			$this->text_row( 'name', __( 'Name', 'oneclick-whatsapp-hello' ), __( 'e.g. Sales', 'oneclick-whatsapp-hello' ), __( 'Only you see this. It is also the name in the click report.', 'oneclick-whatsapp-hello' ) );
			$this->text_row( 'text', __( 'Button text', 'oneclick-whatsapp-hello' ), __( 'e.g. Chat on WhatsApp', 'oneclick-whatsapp-hello' ), __( 'Leave empty for a button with only the icon.', 'oneclick-whatsapp-hello' ) );
			$this->message_row( 'message', __( 'Message', 'oneclick-whatsapp-hello' ), __( 'e.g. Hello, I have a question about {page_title}', 'oneclick-whatsapp-hello' ), __( "Leave empty to use the agent's own message, or else the message of the default button.", 'oneclick-whatsapp-hello' ) );
			$this->rows_close();
			$this->render_variable_reference();
			$this->card_close();

			$this->card_open( 'groups', __( 'Who answers', 'oneclick-whatsapp-hello' ) );
			$this->radios(
				'who',
				__( 'Who answers', 'oneclick-whatsapp-hello' ),
				array(
					'main'   => __( 'Main number', 'oneclick-whatsapp-hello' ),
					'number' => __( 'Another number', 'oneclick-whatsapp-hello' ),
					'agents' => __( 'Agents', 'oneclick-whatsapp-hello' ),
				),
				true
			);
			?>
			<div class="owh-who" data-owh-who="number"<?php echo 'number' === $button['who'] ? '' : ' hidden'; ?>>
				<label for="<?php echo esc_attr( self::field( 'phone' ) ); ?>"><?php esc_html_e( 'WhatsApp number', 'oneclick-whatsapp-hello' ); ?></label>
				<input type="text" id="<?php echo esc_attr( self::field( 'phone' ) ); ?>" name="<?php echo esc_attr( self::field( 'phone' ) ); ?>" dir="ltr" inputmode="tel" data-owh-number value="<?php echo esc_attr( $button['phone'] ); ?>" placeholder="6281234567890">
				<p class="description"><?php esc_html_e( 'With the country code, without + or 0 in front. Leave empty to use your main number.', 'oneclick-whatsapp-hello' ); ?></p>
			</div>
			<div class="owh-who" data-owh-who="agents"<?php echo 'agents' === $button['who'] ? '' : ' hidden'; ?>>
				<?php if ( $agents ) : ?>
				<fieldset class="owh-people"><legend class="screen-reader-text"><?php esc_html_e( 'Agents', 'oneclick-whatsapp-hello' ); ?></legend>
					<?php foreach ( $agents as $agent ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( self::field( 'agents' ) ); ?>[]" value="<?php echo (int) $agent['id']; ?>"<?php checked( in_array( $agent['id'], $button['agents'], true ) ); ?>><span><b><?php echo esc_html( OCWAHELLO_Agents::name( $agent ) ); ?></b><small><?php echo esc_html( 'yes' === ( $agent['active'] ?? '' ) ? $agent['role'] : __( 'Switched off', 'oneclick-whatsapp-hello' ) ); ?></small></span></label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Tick one and the button opens that chat. Tick more and the visitor picks from a list. With nobody ticked, your main number answers.', 'oneclick-whatsapp-hello' ); ?></p>
				<?php else : ?>
				<p class="description"><?php echo esc_html__( 'You have no agents yet, so your main number answers.', 'oneclick-whatsapp-hello' ) . ' <a href="' . $this->tab_url( 'agents' ) . '">' . esc_html__( 'Add agents', 'oneclick-whatsapp-hello' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
			<?php
			$this->card_close();

			$this->card_open( 'art', _x( 'Look', 'heading: how the button looks', 'oneclick-whatsapp-hello' ) );
			$this->rows_open();
			$this->radio_row(
				'look',
				__( 'Style', 'oneclick-whatsapp-hello' ),
				array(
					''    => __( 'Same as Appearance', 'oneclick-whatsapp-hello' ),
					'own' => __( 'Its own', 'oneclick-whatsapp-hello' ),
				),
				true
			);
			$this->row_open( __( 'Colors', 'oneclick-whatsapp-hello' ), '', 'owh-own-colors', $own );
			echo '<div class="owh-colors">';
			foreach ( array(
				'bg_color'    => __( 'Background', 'oneclick-whatsapp-hello' ),
				'text_color'  => __( 'Text and icon', 'oneclick-whatsapp-hello' ),
				'hover_color' => __( 'Under the mouse', 'oneclick-whatsapp-hello' ),
			) as $key => $label ) {
				printf( '<label>%1$s <input type="color" name="%2$s" value="%3$s"></label>', esc_html( $label ), esc_attr( self::field( $key ) ), esc_attr( $button[ $key ] ) );
			}
			echo '</div>';
			$this->row_close();
			$this->radio_row(
				'size',
				__( 'Size', 'oneclick-whatsapp-hello' ),
				array(
					'small'  => __( 'Small', 'oneclick-whatsapp-hello' ),
					'medium' => __( 'Medium', 'oneclick-whatsapp-hello' ),
					'large'  => __( 'Large', 'oneclick-whatsapp-hello' ),
				),
				true,
				'',
				'owh-own-size',
				$own
			);
			$this->radio_row(
				'border_radius',
				__( 'Corners', 'oneclick-whatsapp-hello' ),
				array(
					'pill'    => __( 'Fully round', 'oneclick-whatsapp-hello' ),
					'rounded' => __( 'Rounded', 'oneclick-whatsapp-hello' ),
					'square'  => __( 'Square', 'oneclick-whatsapp-hello' ),
				),
				true,
				'',
				'owh-own-corners',
				$own
			);
			$this->row_open( __( 'Shadow', 'oneclick-whatsapp-hello' ), self::field( 'shadow' ), 'owh-own-shadow', $own );
			$this->render_switch( 'shadow', __( 'Show a shadow', 'oneclick-whatsapp-hello' ) );
			$this->row_close();
			$this->row_open( __( 'Alignment', 'oneclick-whatsapp-hello' ), self::field( 'align' ) );
			echo '<select name="' . esc_attr( self::field( 'align' ) ) . '" id="' . esc_attr( self::field( 'align' ) ) . '">';
			foreach ( array(
				''       => __( 'Same as the default button', 'oneclick-whatsapp-hello' ),
				'left'   => __( 'Left', 'oneclick-whatsapp-hello' ),
				'center' => __( 'Center', 'oneclick-whatsapp-hello' ),
				'right'  => __( 'Right', 'oneclick-whatsapp-hello' ),
				'full'   => __( 'Full width', 'oneclick-whatsapp-hello' ),
			) as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '"' . selected( $button['align'], $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
			$this->row_close();
			$this->rows_close();
			$this->card_close();

			$this->card_open( 'smiley', __( 'Icon', 'oneclick-whatsapp-hello' ) );
			$this->rows_open();
			$this->icon_rows( 'icon' );
			$this->rows_close();
			$this->card_close();

			$this->card_open( 'admin-generic', __( 'Behavior', 'oneclick-whatsapp-hello' ) );
			$this->rows_open();
			$this->switch_row( 'target', __( 'Open in a new tab', 'oneclick-whatsapp-hello' ), __( 'Open WhatsApp in a new tab', 'oneclick-whatsapp-hello' ), '', '_blank' );
			$this->switch_row(
				'consent',
				__( 'Privacy notice', 'oneclick-whatsapp-hello' ),
				__( 'Ask for consent before the chat opens', 'oneclick-whatsapp-hello' ),
				$notice ? '' : sprintf(
				/* translators: %s: link to the Privacy notice section */
					__( 'The notice is switched off for the whole site. Switch it on in %s.', 'oneclick-whatsapp-hello' ),
					'<a href="' . $this->tab_url( 'button_config', 'privacy' ) . '">' . esc_html__( 'Privacy notice', 'oneclick-whatsapp-hello' ) . '</a>'
				)
			);
			$this->radio_row(
				'offline',
				__( 'Outside working hours', 'oneclick-whatsapp-hello' ),
				array(
					'show'    => __( 'Show it as always', 'oneclick-whatsapp-hello' ),
					'message' => __( 'Say when you are back', 'oneclick-whatsapp-hello' ),
					'hide'    => __( 'Hide it', 'oneclick-whatsapp-hello' ),
				),
				false,
				'yes' === $this->settings->get( 'availability_enable' ) ? __( 'For when nobody is there. While someone is, only the agents who are away leave the list.', 'oneclick-whatsapp-hello' ) : sprintf(
				/* translators: %s: link to the Availability section */
					__( 'Hours are switched off for the whole site. Switch them on in %s.', 'oneclick-whatsapp-hello' ),
					'<a href="' . $this->tab_url( 'agents', 'availability' ) . '">' . esc_html__( 'Availability', 'oneclick-whatsapp-hello' ) . '</a>'
				)
			);
			$this->rows_close();
			$this->card_close();
			?>
		</div>
		<div class="owh-builder__side">
			<?php
			$this->card_open( 'visibility', __( 'Preview', 'oneclick-whatsapp-hello' ) );
			$this->render_button_preview( $button );
			$style = $this->settings->get( 'popup_style' );
			?>
			<div class="ocwahello-shortcode-wrap owh-preview__list" hidden>
				<div class="ocwahello-agents-popup ocwahello-agents-popup--inline is-open<?php echo 'classic' === $style ? '' : ' ocwahello-popup--style-' . esc_attr( $style ); ?>">
					<div class="ocwahello-popup-header"><span><?php esc_html_e( 'Chat with us', 'oneclick-whatsapp-hello' ); ?></span><span class="ocwahello-popup-close" aria-hidden="true">&times;</span></div>
					<ul class="ocwahello-agents-list">
						<?php
						foreach ( $agents as $agent ) :
							if ( 'yes' === ( $agent['active'] ?? '' ) ) :
								$photo = wp_get_attachment_image( absint( $agent['avatar'] ?? 0 ), array( 48, 48 ), false, array( 'alt' => '' ) );
								?>
						<li class="ocwahello-agent-item" data-owh-agent="<?php echo (int) $agent['id']; ?>"><span class="ocwahello-agent-link"><span class="ocwahello-agent-avatar" aria-hidden="true"><?php echo $photo ? $photo : ocwahello_svg_whatsapp( 'ocwahello-agent-avatar-icon', '22px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="ocwahello-agent-info"><span class="ocwahello-agent-name"><?php echo esc_html( OCWAHELLO_Agents::name( $agent ) ); ?></span><?php echo empty( $agent['role'] ) ? '' : '<span class="ocwahello-agent-role">' . esc_html( $agent['role'] ) . '</span>'; ?></span><span class="ocwahello-agent-arrow" aria-hidden="true">&#8250;</span></span></li>
								<?php
							endif;
						endforeach;
						?>
					</ul>
				</div>
			</div>
			<?php if ( $notice ) : ?>
			<div class="wa-hello-gdprchk owh-preview__consent" hidden inert><label><input type="checkbox" disabled><span><?php echo OCWAHELLO_Frontend::consent_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></span></label></div>
			<?php endif; ?>
			<?php
			$this->card_close();

			$this->card_open( 'shortcode', __( 'Use this button', 'oneclick-whatsapp-hello' ) );
			if ( $button['id'] ) {
				$this->render_copy( $button['id'] );
				/* translators: %s: name of the button */
				$help = sprintf( __( 'Or add the WhatsApp Contact Button block and choose "%s".', 'oneclick-whatsapp-hello' ), OCWAHELLO_Buttons::label( $button ) );
			} else {
				$help = __( 'Save the button to get its shortcode.', 'oneclick-whatsapp-hello' );
			}
			echo '<p class="description">' . esc_html( $help ) . '</p>';
			$this->card_close();
			?>
		</div>
		</div>
		<?php $this->save_bar(); ?>
		</form>
		<?php
		self::$button = null;
	}

	// -----------------------------------------------------------------------
	// Tab: Floating
	// -----------------------------------------------------------------------

	/** Render the Floating settings tab: button, teaser and style in one form. */
	private function render_tab_floating_button() {
		$this->form_open( 'floating_button' );

		$this->section_open( 'button' );
		$this->card_open( 'format-chat', __( 'Floating Button', 'oneclick-whatsapp-hello' ) );
		$count = count( OCWAHELLO_Agents::get_active() );
		if ( $count ) {
			$text = sprintf(
				/* translators: %s: number of active agents */
				_n( '%s agent is active, so the button opens a chat with that agent. The message below is used if the agent has no message.', '%s agents are active, so the button uses their numbers and messages. The message below is used for an agent without a message.', $count, 'oneclick-whatsapp-hello' ),
				number_format_i18n( $count )
			);
			$link = __( 'Manage agents', 'oneclick-whatsapp-hello' );
		} else {
			$text = __( 'The button uses the number from the Buttons tab. Do you answer as a team? Give each person a number and a message.', 'oneclick-whatsapp-hello' );
			$link = __( 'Add agents', 'oneclick-whatsapp-hello' );
		}
		$this->info( esc_html( $text ) . ' <a href="' . $this->tab_url( 'agents' ) . '">' . esc_html( $link ) . '</a>' );

		$this->rows_open();
		$this->switch_row( 'floating_button', __( 'Show the floating button', 'oneclick-whatsapp-hello' ), __( 'Show it on the site', 'oneclick-whatsapp-hello' ) );
		$this->radio_row(
			'floating_button_position',
			__( 'Position', 'oneclick-whatsapp-hello' ),
			array(
				'left'  => __( 'Left', 'oneclick-whatsapp-hello' ),
				'right' => __( 'Right', 'oneclick-whatsapp-hello' ),
			),
			true
		);
		$help   = __( 'In pixels. Raise the button when a cookie bar, a menu or another button covers it. Leave empty for the usual 20, or 10 on phones.', 'oneclick-whatsapp-hello' );
		$bottom = (int) $this->settings->get( 'btn_bottom' );
		$this->row_open( __( 'Space below the button', 'oneclick-whatsapp-hello' ), self::field( 'btn_bottom' ) );
		printf(
			'<input type="number" id="%1$s" name="%1$s" min="0" max="500" value="%2$s" placeholder="%3$s"%4$s>',
			esc_attr( self::field( 'btn_bottom' ) ),
			esc_attr( $bottom > 0 ? $bottom : '' ),
			esc_attr__( 'Automatic', 'oneclick-whatsapp-hello' ),
			self::described( 'btn_bottom', $help ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		$this->row_close( $help, 'btn_bottom' );
		$this->message_row( 'floating_message', __( 'Message', 'oneclick-whatsapp-hello' ), __( 'e.g. Hello, I have a question about {page_title}', 'oneclick-whatsapp-hello' ), __( 'Used when no agents are set up, or for an agent without a message.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'floating_tooltip_enable', __( 'Show a tooltip', 'oneclick-whatsapp-hello' ), __( 'Show a short text next to the button', 'oneclick-whatsapp-hello' ) );
		$this->text_row( 'floating_tooltip', __( 'Tooltip text', 'oneclick-whatsapp-hello' ), __( "e.g. Let's chat", 'oneclick-whatsapp-hello' ), __( 'Keep it short. The Pill style shows its own text instead.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'floating_hide_mobile', __( 'Hide on mobile', 'oneclick-whatsapp-hello' ), __( 'Hide the button on phones', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'floating_target', __( 'Open in a new tab', 'oneclick-whatsapp-hello' ), __( 'Open WhatsApp in a new tab', 'oneclick-whatsapp-hello' ), '', '_blank' );
		$this->rows_close();
		$this->render_variable_reference();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'teaser' );
		$this->card_open( 'testimonial', __( 'Chat Teaser', 'oneclick-whatsapp-hello' ), __( 'A greeting above the floating button that invites visitors to chat. A click on it opens the chat.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'teaser_enable', __( 'Show the teaser', 'oneclick-whatsapp-hello' ), __( 'Show a greeting above the button', 'oneclick-whatsapp-hello' ) );
		$this->text_row( 'teaser_message', __( 'Greeting', 'oneclick-whatsapp-hello' ), __( 'e.g. Hi! Got a question? Chat with us 👋', 'oneclick-whatsapp-hello' ), __( 'Without a greeting, nothing is shown.', 'oneclick-whatsapp-hello' ) );
		$this->radio_row(
			'teaser_trigger',
			__( 'When to show it', 'oneclick-whatsapp-hello' ),
			array(
				'immediate' => __( 'Right away', 'oneclick-whatsapp-hello' ),
				'time'      => __( 'After some seconds', 'oneclick-whatsapp-hello' ),
				'scroll'    => __( 'After scrolling down', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->number_row( 'teaser_delay', __( 'Seconds or percent', 'oneclick-whatsapp-hello' ), __( 'Seconds to wait, or how far down the page (1 to 100%).', 'oneclick-whatsapp-hello' ) );
		$this->number_row( 'teaser_cookie_days', __( 'Show again after (days)', 'oneclick-whatsapp-hello' ), __( 'Counted from when a visitor closes it.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'teaser_mobile', __( 'Show on mobile', 'oneclick-whatsapp-hello' ), __( 'Show the teaser on phones', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'teaser_typing', __( 'Typing dots', 'oneclick-whatsapp-hello' ), __( 'Show typing dots before the greeting', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->card_close();

		$this->card_open( 'search', __( 'Preview and Testing', 'oneclick-whatsapp-hello' ), __( 'Teaser not showing? This browser may remember that it was closed.', 'oneclick-whatsapp-hello' ) );
		?>
		<button type="button" class="owh-button-secondary" id="ocwahello-clear-teaser-cookie"><?php esc_html_e( 'Show the teaser to me again', 'oneclick-whatsapp-hello' ); ?></button>
		<span id="ocwahello-cookie-cleared" class="owh-done" role="status" data-text="<?php esc_attr_e( 'Done. Reload your site to see it.', 'oneclick-whatsapp-hello' ); ?>"></span>
		<?php
		$this->card_close();
		$this->section_close();

		$this->section_open( 'style' );
		$is_pill = 'pill' === $this->settings->get( 'floating_button_style' );
		$this->card_open(
			'art',
			__( 'Style', 'oneclick-whatsapp-hello' ),
			sprintf(
			/* translators: %s: link to the Appearance tab */
				__( 'The shape of the button and the look of the agent list. Colors and sizes are in %s.', 'oneclick-whatsapp-hello' ),
				'<a href="' . $this->tab_url( 'appearance', 'floating' ) . '">' . esc_html__( 'Appearance', 'oneclick-whatsapp-hello' ) . '</a>'
			)
		);
		$this->render_style_picker(
			'floating_button_style',
			__( 'Floating button', 'oneclick-whatsapp-hello' ),
			'btn',
			array(
				'circle' => __( 'Circle', 'oneclick-whatsapp-hello' ),
				'pill'   => __( 'Pill', 'oneclick-whatsapp-hello' ),
				'square' => __( 'Square', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->rows_open();
		$this->row_open( __( 'Text in the pill', 'oneclick-whatsapp-hello' ), 'ocwahello_floating_button_label', 'ocwahello-btn-label-row', $is_pill );
		echo '<input type="text" id="ocwahello_floating_button_label" name="ocwahello_floating_button_label" value="' . esc_attr( ocwahello_pill_text() ) . '" placeholder="' . esc_attr__( 'e.g. Chat with us', 'oneclick-whatsapp-hello' ) . '">';
		$this->row_close( __( 'The pill shows this text, so it has no tooltip.', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->render_style_picker(
			'popup_style',
			__( 'Agent list (two or more agents)', 'oneclick-whatsapp-hello' ),
			'popup',
			array(
				'classic' => __( 'Classic', 'oneclick-whatsapp-hello' ),
				'minimal' => __( 'Minimal', 'oneclick-whatsapp-hello' ),
				'dark'    => __( 'Dark', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->card_close();
		$this->section_close();

		$this->save_bar();
		echo '</form>';
	}

	/**
	 * Cards with a small picture to choose a style from.
	 *
	 * @param string               $key     Setting key.
	 * @param string               $title   Heading.
	 * @param string               $art     'btn' or 'popup'.
	 * @param array<string,string> $options Value => text.
	 */
	private function render_style_picker( $key, $title, $art, array $options ) {
		echo '<fieldset><legend><h3>' . esc_html( $title ) . '</h3></legend><div class="ocwahello-style-picker">';
		foreach ( $options as $value => $text ) {
			echo '<label class="ocwahello-style-card"><span class="ocwahello-preview-' . esc_attr( $art . ' ocwahello-preview-' . $art . '--' . $value ) . '" aria-hidden="true">';
			if ( 'btn' === $art ) {
				echo '<span class="ocwahello-preview-btn__icon"></span>' . ( 'pill' === $value ? '<span class="ocwahello-preview-btn__text"></span>' : '' );
			} else {
				echo '<span class="ocwahello-preview-popup__header"></span><span class="ocwahello-preview-popup__body"><span class="ocwahello-preview-popup__row"></span><span class="ocwahello-preview-popup__row"></span></span>';
			}
			printf(
				'</span><span class="ocwahello-style-label"><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</span></label>',
				esc_attr( self::field( $key ) ),
				esc_attr( $value ),
				checked( $this->settings->get( $key ), $value, false ),
				esc_html( $text )
			);
		}
		echo '</div></fieldset>';
	}

	// -----------------------------------------------------------------------
	// Tab: Support
	// -----------------------------------------------------------------------

	/** Render the Support tab. */
	private function render_tab_support() {
		$theme = wp_get_theme();
		// The two extra values pick the product and fill in the theme in the store's support form.
		$form  = add_query_arg(
			array(
				'wpf1567_4' => 'oneclick-wp-hello',
				'wpf1567_5' => rawurlencode( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
			),
			'https://www.onlinestorekit.com/support/'
		);
		$forum = 'https://wordpress.org/support/plugin/oneclick-whatsapp-hello/';
		$tiles = array(
			array( 'book', __( 'Documentation', 'oneclick-whatsapp-hello' ), __( 'Every setting explained, step by step.', 'oneclick-whatsapp-hello' ), ocwahello_url( 'https://www.onlinestorekit.com/docs/ocwh/' ) ),
			array( 'video-alt3', __( 'Overview video', 'oneclick-whatsapp-hello' ), __( 'See what the plugin does, in about two minutes.', 'oneclick-whatsapp-hello' ), 'https://www.youtube.com/watch?v=Hwcjt6v_X4g' ),
			array( 'email-alt', __( 'Questions and feature requests', 'oneclick-whatsapp-hello' ), __( 'Ask a question, report a problem, or suggest a feature.', 'oneclick-whatsapp-hello' ), ocwahello_url( $form ) ),
			array( 'groups', __( 'Support forum', 'oneclick-whatsapp-hello' ), __( 'Ask on WordPress.org, or read what others have asked.', 'oneclick-whatsapp-hello' ), $forum ),
			array( 'welcome-widgets-menus', __( 'Product page', 'oneclick-whatsapp-hello' ), __( 'Features, examples, and answers to common questions.', 'oneclick-whatsapp-hello' ), ocwahello_url( 'https://www.onlinestorekit.com/oneclick-wp-hello/' ) ),
			array( 'update', __( 'What is new', 'oneclick-whatsapp-hello' ), __( 'The changes in each version.', 'oneclick-whatsapp-hello' ), ocwahello_url( 'https://www.onlinestorekit.com/changelog/oneclick-wp-hello/' ) ),
			array( 'star-filled', __( 'Leave a review', 'oneclick-whatsapp-hello' ), __( 'A review on WordPress.org helps other people find the plugin.', 'oneclick-whatsapp-hello' ), 'https://wordpress.org/support/plugin/oneclick-whatsapp-hello/reviews/?rate=5#new-post' ),
			array( 'store', 'Online Store Kit', __( 'My other plugins for WordPress and WooCommerce.', 'oneclick-whatsapp-hello' ), ocwahello_url( 'https://www.onlinestorekit.com/' ) ),
		);
		$this->card_open( 'sos', __( 'Help and links', 'oneclick-whatsapp-hello' ) );
		echo '<p class="owh-card-description">';
		printf(
			/* translators: 1: link with the text "support forum on WordPress.org", 2: link with the text "support form of Online Store Kit", 3: email address */
			esc_html__( 'Start with the documentation. If you need more help with the plugin, post in the %1$s, use the %2$s, or send an email to %3$s.', 'oneclick-whatsapp-hello' ),
			self::new_tab_link( $forum, __( 'support forum on WordPress.org', 'oneclick-whatsapp-hello' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			self::new_tab_link( ocwahello_url( $form ), __( 'support form of Online Store Kit', 'oneclick-whatsapp-hello' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			'<a href="mailto:support@onlinestorekit.com">support@onlinestorekit.com</a>'
		);
		echo '</p>';
		echo '<div class="owh-features">';
		foreach ( $tiles as $tile ) {
			$this->render_tile( $tile[0], self::new_tab_link( $tile[3], $tile[1] ), $tile[2] );
		}
		echo '</div>';
		$this->card_close();

		$this->card_open( 'admin-users', __( 'Author', 'oneclick-whatsapp-hello' ) );
		echo '<p class="owh-card-description">';
		printf(
			/* translators: 1: link to walterpinem.com, 2: link with the text "free online tools" */
			esc_html__( 'I am Walter Pinem, and I make OneClick WP Hello and the other plugins of Online Store Kit. You can read about my work on %1$s or try my %2$s.', 'oneclick-whatsapp-hello' ),
			self::new_tab_link( ocwahello_url( 'https://walterpinem.com/' ), 'walterpinem.com' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			self::new_tab_link( ocwahello_url( 'https://walterpinem.me/projects/tools/' ), __( 'free online tools', 'oneclick-whatsapp-hello' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		);
		echo '</p>';
		$this->card_close();
		$this->render_donate_card();
	}

	// -----------------------------------------------------------------------
	// Tab: More Plugins
	// -----------------------------------------------------------------------

	/**
	 * The other plugins of Online Store Kit, as on PixMapr's More Plugins tab.
	 *
	 * @return array<int,array<string,mixed>> Name, text, icon file, folder names (paid edition first), listing on WordPress.org, page, and product page when it is sold.
	 */
	private static function more_plugins() {
		$store = 'https://www.onlinestorekit.com/';
		$wporg = 'https://wordpress.org/plugins/';
		return array(
			array(
				'name'    => 'OneClick Chat to Order',
				'text'    => __( 'Transform your WooCommerce store with seamless WhatsApp integration. Enable customers to order products instantly via WhatsApp with enhanced features.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'oneclick-chat-to-order',
				'folders' => array( 'oneclick-whatsapp-order' ),
				'get'     => $wporg . 'oneclick-whatsapp-order/',
				'page'    => $store . 'oneclick-chat-to-order/',
			),
			array(
				'name'    => 'PixMapr',
				'text'    => __( 'Create interactive images with clickable hotspots. Draw polygon, circle, and rectangle hotspots over any image and link them to content, URLs, or lightboxes.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'pixmapr',
				'folders' => array( 'pixmapr', 'pixmapr-lite' ),
				'get'     => $wporg . 'pixmapr-lite/',
				'page'    => $store . 'pixmapr/',
			),
			array(
				'name'    => 'Indonesian Banks for WooCommerce',
				'text'    => __( 'Manual bank transfer payment methods for Indonesian banks and e-wallets. Zero transaction fees, money straight into your own account, live in five minutes, no gateway registration required.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'indonesian-banks',
				'folders' => array( 'indonesian-banks-for-woocommerce-free-version' ),
				'get'     => $wporg . 'indonesian-banks-for-woocommerce-free-version/',
				'page'    => $store . 'indonesian-banks-for-woocommerce/',
			),
			array(
				'name'    => 'External Marketplace Buttons',
				'text'    => __( 'Display customizable external marketplace buttons on WooCommerce product pages. Add URLs to Amazon, eBay, Shopee, Tokopedia, and 15+ other marketplaces.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'external-marketplace-buttons',
				'folders' => array( 'external-marketplace-buttons' ),
				'get'     => $store . 'kit/external-marketplace-buttons/',
				'page'    => $store . 'external-marketplace-buttons/',
			),
			array(
				'name'    => 'WP MyLinks',
				'text'    => __( 'Easily build your own micro landing page showing all the links you want to share to engage your audience. Use your own brand, link it anywhere.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'wp-mylinks',
				'folders' => array( 'wp-mylinks' ),
				'get'     => $wporg . 'wp-mylinks/',
				'page'    => $store . 'wp-mylinks/',
			),
			array(
				'name'    => 'PixSwipr',
				'text'    => __( 'Transform the way you showcase visual progress with stunning before-after image comparison sliders.', 'oneclick-whatsapp-hello' ),
				'icon'    => 'pixswipr',
				'folders' => array( 'pixswipr', 'pixswipr-lite' ),
				'get'     => $wporg . 'pixswipr-lite/',
				'page'    => $store . 'pixswipr/',
			),
		);
	}

	/** Render the More Plugins tab. A plugin that is on this site already can be activated from here, or says that it runs. */
	private function render_tab_more_plugins() {
		$this->card_open( 'megaphone', __( 'More from Online Store Kit', 'oneclick-whatsapp-hello' ), __( 'Other plugins built by the same author, for stores and sites that need a little more.', 'oneclick-whatsapp-hello' ) );
		$this->card_close();

		// By folder, not by main file, so a plugin that renames its main file is still found.
		$installed = array();
		foreach ( array_keys( get_plugins() ) as $file ) {
			$installed += array( dirname( $file ) => $file );
		}

		echo '<div class="owh-plugins">';
		foreach ( self::more_plugins() as $plugin ) {
			$files  = array_values( array_intersect_key( $installed, array_flip( $plugin['folders'] ) ) );
			$active = (bool) array_filter( $files, 'is_plugin_active' );
			// The link to the store carries the tracking parameters of ocwahello_url(), the one to WordPress.org does not.
			$of  = self::about( $plugin['name'] );
			$get = 0 === strpos( $plugin['get'], 'https://wordpress.org/' ) ? $plugin['get'] : ocwahello_url( $plugin['get'] );
			?>
			<div class="owh-plugin">
				<div class="owh-plugin__head">
					<img src="<?php echo esc_url( OCWAHELLO_PLUGIN_URL . 'assets/images/more-plugins/' . $plugin['icon'] . '.svg' ); ?>" width="56" height="56" alt="">
					<h3><?php echo esc_html( $plugin['name'] ); ?></h3>
					<?php if ( $active ) : ?>
					<span class="owh-pill owh-pill--on"><?php esc_html_e( 'Active', 'oneclick-whatsapp-hello' ); ?></span>
					<?php elseif ( $files ) : ?>
					<span class="owh-pill"><?php esc_html_e( 'Installed', 'oneclick-whatsapp-hello' ); ?></span>
					<?php endif; ?>
				</div>
				<p><?php echo esc_html( $plugin['text'] ); ?></p>
				<div class="owh-plugin__actions">
					<?php if ( $active ) : ?>
					<span class="owh-plugin__running"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Running on this site', 'oneclick-whatsapp-hello' ); ?></span>
					<?php elseif ( $files && current_user_can( 'activate_plugin', $files[0] ) ) : ?>
					<a class="owh-button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $files[0] ) ), 'activate-plugin_' . $files[0] ) ); ?>"><?php echo esc_html__( 'Activate', 'oneclick-whatsapp-hello' ) . $of; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></a>
					<?php elseif ( ! $files ) : ?>
					<a class="owh-button-primary" href="<?php echo esc_url( $get ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Get plugin', 'oneclick-whatsapp-hello' ) . $of . ocwahello_new_tab_note(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?><span class="dashicons dashicons-external" aria-hidden="true"></span></a>
					<?php endif; ?>
					<a class="owh-button-secondary" href="<?php echo esc_url( ocwahello_url( $plugin['page'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Learn more', 'oneclick-whatsapp-hello' ) . $of . ocwahello_new_tab_note(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></a>
				</div>
			</div>
			<?php
		}
		echo '</div>';
	}

	// -----------------------------------------------------------------------
	// Helpers
	// -----------------------------------------------------------------------

	/**
	 * Render a <select> dropdown of all published pages.
	 *
	 * @param string $name     The name/id attribute.
	 * @param string $selected Currently selected page slug.
	 */
	private function render_pages_dropdown( $name, $selected ) {
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
			)
		);
		if ( '' !== $selected && ! in_array( $selected, wp_list_pluck( $pages, 'post_name' ), true ) ) {
			// Not in the list right now, such as a draft or a page in another language. Without it, saving the tab would lose the choice.
			$page    = get_page_by_path( $selected );
			$pages[] = (object) array(
				'post_name'  => $selected,
				'post_title' => $page ? $page->post_title : urldecode( $selected ),
			);
		}
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		echo '<option value="">' . esc_html__( 'Select a page', 'oneclick-whatsapp-hello' ) . '</option>';
		foreach ( $pages as $page ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $page->post_name ),
				selected( $selected, $page->post_name, false ),
				esc_html( $page->post_title )
			);
		}
		echo '</select>';
	}

	// -----------------------------------------------------------------------
	// Buttons: Share Button and Variables
	// -----------------------------------------------------------------------

	/** Render the Share Button and Variables sections of the Buttons tab. */
	private function render_share_sections() {
		$this->section_open( 'share' );
		$this->card_open( 'share', __( 'Share Button', 'oneclick-whatsapp-hello' ), __( 'Readers send the page to someone they pick in WhatsApp. It is added to your posts automatically, or put it anywhere with the shortcode or the WhatsApp Share block.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'share_button_enable', __( 'Add it automatically', 'oneclick-whatsapp-hello' ), __( 'Add the share button to the content', 'oneclick-whatsapp-hello' ), __( 'The shortcode and the block work without this.', 'oneclick-whatsapp-hello' ) );
		$this->text_row( 'share_button_text', __( 'Button text', 'oneclick-whatsapp-hello' ), __( 'e.g. Share on WhatsApp', 'oneclick-whatsapp-hello' ) );
		$this->message_row( 'share_message_template', __( 'Message', 'oneclick-whatsapp-hello' ), '{page_title} - {page_url}' );
		$this->radio_row(
			'share_placement',
			__( 'Where', 'oneclick-whatsapp-hello' ),
			array(
				'above'  => __( 'Above the content', 'oneclick-whatsapp-hello' ),
				'below'  => __( 'Below the content', 'oneclick-whatsapp-hello' ),
				'both'   => __( 'Above and below the content', 'oneclick-whatsapp-hello' ),
				'manual' => __( 'Only where I put the shortcode or the block', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->post_types_row( 'share_post_types', __( 'On these types of content', 'oneclick-whatsapp-hello' ), __( 'For the button that is added automatically.', 'oneclick-whatsapp-hello' ) );
		$this->radio_row(
			'share_device_visibility',
			__( 'Devices', 'oneclick-whatsapp-hello' ),
			array(
				'all'          => __( 'All devices', 'oneclick-whatsapp-hello' ),
				'mobile_only'  => __( 'Phones only', 'oneclick-whatsapp-hello' ),
				'desktop_only' => __( 'Computers only', 'oneclick-whatsapp-hello' ),
			),
			true
		);
		$this->align_row( 'share_align', __( 'One button can differ: <code>[wa-hello-share align="center"]</code>.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'share_target', __( 'Open in a new tab', 'oneclick-whatsapp-hello' ), __( 'Open WhatsApp in a new tab, so the reader keeps your page', 'oneclick-whatsapp-hello' ), '', '_blank' );
		$this->row_open( __( 'Shortcode', 'oneclick-whatsapp-hello' ), 'ocwahello-share-shortcode' );
		echo '<input type="text" id="ocwahello-share-shortcode" class="owh-code" dir="ltr" readonly value="[wa-hello-share]" onclick="this.select();">';
		$this->row_close();
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'variables' );
		$this->card_open( 'editor-code', __( 'Variables', 'oneclick-whatsapp-hello' ), __( 'Variables such as <code>{page_title}</code> are replaced with the real text on every page. The share button always fills them in.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'variables_enable', __( 'Use variables', 'oneclick-whatsapp-hello' ), __( 'Fill in variables in the messages of the button, the floating button and agents', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->render_variable_reference( true );
		$this->card_close();
		$this->section_close();
	}

	// -----------------------------------------------------------------------
	// Tab: Agents
	// -----------------------------------------------------------------------

	/** Render the Agents settings tab. */
	private function render_tab_agents() {
		$agents = OCWAHELLO_Agents::get_all();
		$blank  = array(
			'active'     => 'yes',
			'shift_days' => array( 'mon', 'tue', 'wed', 'thu', 'fri' ),
		);
		$this->form_open( 'availability' );
		wp_nonce_field( 'ocwahello_save_agents', 'ocwahello_agents_nonce', false );
		echo '<input type="hidden" name="ocwahello_agents_known" value="' . esc_attr( implode( ',', array_column( $agents, 'id' ) ) ) . '">';

		$this->section_open( 'agents' );
		$this->card_open( 'groups', __( 'Agents', 'oneclick-whatsapp-hello' ), __( 'With two or more active agents, the floating button opens a list to choose from. With one, it opens that chat directly. Drag to change the order, or use the arrow keys. A shortcode for one agent: <code>[wa-hello agent="1"]</code>, with the number in front of the name. It stays the same when you change the order.', 'oneclick-whatsapp-hello' ) );
		?>
			<div id="ocwahello-agents-list">
				<?php
				foreach ( $agents ? $agents : array( $blank ) as $i => $agent ) {
					$this->render_agent_card( $i, $agent, ! $agents );
				}
				?>
			</div>
			<button type="button" class="owh-button-secondary" id="ocwahello-add-agent"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add Agent', 'oneclick-whatsapp-hello' ); ?></button>
		<?php
		$this->render_variable_reference();
		$this->card_close();
		$this->section_close();

		$this->render_availability_section();

		$this->save_bar();
		echo '</form>';
		?>
		<template id="ocwahello-agent-card-tpl"><?php $this->render_agent_card( 'INDEX', $blank, true ); ?></template>
		<?php
	}

	/**
	 * Render the box of one agent.
	 *
	 * @param int|string          $i     Position in the list, or INDEX in the template for new agents.
	 * @param array<string,mixed> $agent Agent. Missing fields count as empty.
	 * @param bool                $open  Show the details.
	 */
	private function render_agent_card( $i, array $agent, $open ) {
		$agent      = $agent + array(
			'id'           => '',
			'name'         => '',
			'role'         => '',
			'phone'        => '',
			'message'      => '',
			'avatar'       => 0,
			'active'       => '',
			'shift_enable' => '',
			'shift_days'   => array(),
			'shift_open'   => '09:00',
			'shift_close'  => '17:00',
		);
		$name       = 'ocwahello_agents[' . $i . ']';
		$id         = 'ocwahello-agent-' . $i . '-';
		$avatar_id  = absint( $agent['avatar'] );
		$avatar_url = $avatar_id ? (string) wp_get_attachment_image_url( $avatar_id, array( 48, 48 ) ) : '';
		$has_shift  = 'yes' === $agent['shift_enable'];
		?>
		<div class="ocwahello-agent-card<?php echo $open ? ' is-open' : ''; ?>" role="group" aria-label="<?php echo esc_attr( '' !== $agent['name'] ? $agent['name'] : __( 'New agent', 'oneclick-whatsapp-hello' ) ); ?>">
			<div class="ocwahello-agent-card-header">
				<button type="button" class="ocwahello-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'oneclick-whatsapp-hello' ); ?>" aria-label="<?php esc_attr_e( 'Move agent: drag, or press the up or down arrow key', 'oneclick-whatsapp-hello' ); ?>"><span class="dashicons dashicons-move" aria-hidden="true"></span></button>
				<span class="ocwahello-agent-num"><?php echo esc_html( $agent['id'] ); ?></span>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $agent['id'] ); ?>">
				<span class="ocwahello-agent-avatar-wrap">
					<img class="ocwahello-agent-avatar-preview" alt="" width="44" height="44" <?php echo $avatar_url ? 'src="' . esc_url( $avatar_url ) . '"' : 'style="display:none"'; ?>>
					<span class="ocwahello-no-avatar dashicons dashicons-admin-users" aria-hidden="true"<?php echo $avatar_url ? ' style="display:none"' : ''; ?>></span>
					<input type="hidden" name="<?php echo esc_attr( $name ); ?>[avatar]" value="<?php echo esc_attr( $avatar_id ); ?>" class="ocwahello-agent-avatar-id">
				</span>
				<div class="ocwahello-agent-header-info">
					<input type="text" name="<?php echo esc_attr( $name ); ?>[name]" value="<?php echo esc_attr( $agent['name'] ); ?>" class="ocwahello-agent-name-input"
							placeholder="<?php esc_attr_e( 'Name', 'oneclick-whatsapp-hello' ); ?>" aria-label="<?php esc_attr_e( 'Name', 'oneclick-whatsapp-hello' ); ?>">
					<input type="text" name="<?php echo esc_attr( $name ); ?>[role]" value="<?php echo esc_attr( $agent['role'] ); ?>" class="ocwahello-agent-role-input"
							placeholder="<?php esc_attr_e( 'Role (optional)', 'oneclick-whatsapp-hello' ); ?>" aria-label="<?php esc_attr_e( 'Role', 'oneclick-whatsapp-hello' ); ?>">
				</div>
				<div class="ocwahello-agent-header-controls">
					<label class="ocwahello-active-label"><input type="checkbox" class="owh-switch" name="<?php echo esc_attr( $name ); ?>[active]" value="yes" <?php checked( $agent['active'], 'yes' ); ?>><?php esc_html_e( 'Active', 'oneclick-whatsapp-hello' ); ?></label>
					<button type="button" class="owh-icon-button ocwahello-card-toggle" aria-controls="<?php echo esc_attr( $id . 'body' ); ?>" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Details', 'oneclick-whatsapp-hello' ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
					<button type="button" class="owh-icon-button owh-icon-button--danger ocwahello-remove-agent" aria-label="<?php esc_attr_e( 'Remove agent', 'oneclick-whatsapp-hello' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>
				</div>
			</div>

			<div class="ocwahello-agent-card-body" id="<?php echo esc_attr( $id . 'body' ); ?>"<?php echo $open ? '' : ' style="display:none"'; ?>>
				<div class="ocwahello-field-group">
					<span class="ocwahello-field-label"><?php esc_html_e( 'Photo', 'oneclick-whatsapp-hello' ); ?></span>
					<div class="ocwahello-avatar-controls">
						<button type="button" class="owh-button-secondary owh-button--small ocwahello-choose-avatar"><?php esc_html_e( 'Choose image', 'oneclick-whatsapp-hello' ); ?></button>
						<button type="button" class="owh-button-secondary owh-button--small ocwahello-remove-avatar"<?php echo $avatar_url ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'oneclick-whatsapp-hello' ); ?></button>
					</div>
				</div>
				<div class="ocwahello-field-group">
					<label class="ocwahello-field-label" for="<?php echo esc_attr( $id . 'phone' ); ?>"><?php esc_html_e( 'WhatsApp number', 'oneclick-whatsapp-hello' ); ?></label>
					<div>
						<input type="text" id="<?php echo esc_attr( $id . 'phone' ); ?>" name="<?php echo esc_attr( $name ); ?>[phone]" value="<?php echo esc_attr( $agent['phone'] ); ?>" dir="ltr" inputmode="tel" data-owh-number placeholder="6281234567890">
						<p class="description"><?php esc_html_e( 'With the country code, without + or 0 in front. Leave empty to use the number from the Buttons tab.', 'oneclick-whatsapp-hello' ); ?></p>
					</div>
				</div>
				<div class="ocwahello-field-group">
					<label class="ocwahello-field-label" for="<?php echo esc_attr( $id . 'message' ); ?>"><?php esc_html_e( 'Message', 'oneclick-whatsapp-hello' ); ?></label>
					<div>
						<?php $this->render_variable_picker( $id . 'message' ); ?>
						<input type="text" id="<?php echo esc_attr( $id . 'message' ); ?>" name="<?php echo esc_attr( $name ); ?>[message]" value="<?php echo esc_attr( $agent['message'] ); ?>">
						<p class="description"><?php esc_html_e( "Leave empty to use the floating button's message.", 'oneclick-whatsapp-hello' ); ?></p>
					</div>
				</div>
				<div class="ocwahello-field-group">
					<span class="ocwahello-field-label"><?php esc_html_e( 'Working hours', 'oneclick-whatsapp-hello' ); ?></span>
					<div>
						<label class="owh-switch-row"><input type="checkbox" class="owh-switch ocwahello-shift-toggle" name="<?php echo esc_attr( $name ); ?>[shift_enable]" value="yes" <?php checked( $has_shift ); ?>><?php esc_html_e( 'This agent has hours of their own', 'oneclick-whatsapp-hello' ); ?></label>
						<div class="ocwahello-shift-fields"<?php echo $has_shift ? '' : ' style="display:none"'; ?>>
							<?php
							$this->render_hours( array( $name . '[shift_days]', $name . '[shift_open]', $name . '[shift_close]' ), (array) $agent['shift_days'], $agent['shift_open'], $agent['shift_close'] );
							if ( 'yes' !== $this->settings->get( 'availability_enable' ) ) {
								echo '<p class="description">' . $this->kses( sprintf( /* translators: %s: link to the Availability section */ __( 'Hours are switched off for the whole site. Switch them on in %s.', 'oneclick-whatsapp-hello' ), '<a href="' . $this->tab_url( 'agents', 'availability' ) . '">' . esc_html__( 'Availability', 'oneclick-whatsapp-hello' ) . '</a>' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/** Print the Availability section. */
	private function render_availability_section() {
		$this->section_open( 'availability' );

		$this->card_open(
			'clock',
			__( 'Availability', 'oneclick-whatsapp-hello' ),
			sprintf(
			/* translators: %s: link to the Agents section */
				__( 'Tell visitors when you answer. Set hours for the whole site here, and hours per person in %s.', 'oneclick-whatsapp-hello' ),
				'<a href="' . $this->tab_url( 'agents', 'agents' ) . '">' . esc_html__( 'Agents', 'oneclick-whatsapp-hello' ) . '</a>'
			)
		);
		$this->rows_open();
		$this->switch_row( 'availability_enable', __( 'Use hours', 'oneclick-whatsapp-hello' ), __( 'Look at the hours before showing who can answer', 'oneclick-whatsapp-hello' ), __( 'When off, the floating button and all active agents are always shown.', 'oneclick-whatsapp-hello' ) );
		$this->row_open( __( 'Time zone', 'oneclick-whatsapp-hello' ), 'ocwahello_availability_timezone' );
		// WordPress lists offsets as UTC+7; they are saved as +07:00.
		$zone = (string) $this->settings->get( 'availability_timezone' );
		if ( preg_match( '/^([+-])(\d\d):(\d\d)$/', $zone, $m ) ) {
			$hours = (int) $m[2] + (int) $m[3] / 60;
			$zone  = 'UTC' . ( $hours ? $m[1] . $hours : '+0' );
		}
		echo '<select name="ocwahello_availability_timezone" id="ocwahello_availability_timezone"><option value=""' . selected( $zone, '', false ) . '>' . esc_html( sprintf( /* translators: %s: name of the time zone */ __( 'Same as the site (%s)', 'oneclick-whatsapp-hello' ), wp_timezone_string() ) ) . '</option>';
		// Without WordPress's own empty choice, "Select a city".
		echo preg_replace( '#<option[^>]* value="">.*?</option>#', '', wp_timezone_choice( $zone, get_user_locale() ) ) . '</select>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by WordPress.
		$this->row_close();
		$this->rows_close();
		$this->card_close();

		$this->card_open( 'calendar-alt', __( 'Opening hours of the site', 'oneclick-whatsapp-hello' ), __( 'For the main number, and for every agent without hours of their own.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'availability_hours_enable', __( 'Opening hours', 'oneclick-whatsapp-hello' ), __( 'Open at set hours only', 'oneclick-whatsapp-hello' ), __( 'When off, the main number and those agents count as always open.', 'oneclick-whatsapp-hello' ) );
		$this->row_open( __( 'Days and times', 'oneclick-whatsapp-hello' ), '', 'ocwahello-site-hours-row', 'yes' === $this->settings->get( 'availability_hours_enable' ) );
		$this->render_hours( array( 'ocwahello_availability_days', 'ocwahello_availability_open', 'ocwahello_availability_close' ), (array) $this->settings->get( 'availability_days' ), $this->settings->get( 'availability_open' ), $this->settings->get( 'availability_close' ) );
		$this->row_close();
		$this->rows_close();
		$this->card_close();

		$this->card_open( 'hidden', __( 'When nobody can answer', 'oneclick-whatsapp-hello' ), __( 'For the floating button. Each button from the Shortcode Builder has its own choice.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->radio_row(
			'availability_offline_behavior',
			__( 'Floating button', 'oneclick-whatsapp-hello' ),
			array(
				'normal'  => __( 'Show it as usual, visitors can leave a message', 'oneclick-whatsapp-hello' ),
				'badge'   => __( 'Show it with an "offline" badge', 'oneclick-whatsapp-hello' ),
				'message' => __( 'Show it with a message of my own', 'oneclick-whatsapp-hello' ),
				'hide'    => __( 'Hide it', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->row_open( __( 'Message', 'oneclick-whatsapp-hello' ), 'ocwahello_availability_offline_message', 'ocwahello-offline-message-row', 'message' === $this->settings->get( 'availability_offline_behavior' ) );
		echo '<input type="text" name="ocwahello_availability_offline_message" id="ocwahello_availability_offline_message" value="' . esc_attr( $this->settings->get( 'availability_offline_message' ) ) . '" placeholder="' . esc_attr__( "e.g. We're offline right now. Leave a message!", 'oneclick-whatsapp-hello' ) . '">';
		$this->row_close();
		$this->switch_row( 'availability_status_dot', __( 'Status dot', 'oneclick-whatsapp-hello' ), __( 'Show a dot on the button: green when someone can answer, gray when nobody can', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->card_close();
		$this->section_close();
	}

	// -----------------------------------------------------------------------
	// Tab: Rules
	// -----------------------------------------------------------------------

	/** Render the Rules settings tab. */
	private function render_tab_display_rules() {
		$this->form_open( 'display_rules' );

		$this->card_open( 'visibility', __( 'Display Rules', 'oneclick-whatsapp-hello' ), __( 'Where the floating button appears. Shortcodes and blocks are not affected.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->radio_row(
			'display_mode',
			__( 'Posts and pages', 'oneclick-whatsapp-hello' ),
			array(
				'everywhere' => __( 'Show it on all of them', 'oneclick-whatsapp-hello' ),
				'include'    => __( 'Show it only on those chosen below', 'oneclick-whatsapp-hello' ),
				'exclude'    => __( 'Show it on all except those chosen below', 'oneclick-whatsapp-hello' ),
			)
		);
		$this->post_types_row( 'display_post_types', __( 'Types of content', 'oneclick-whatsapp-hello' ), __( 'To choose single pages only, untick all types and fill in the IDs. With no type and no ID, all posts and pages count as chosen.', 'oneclick-whatsapp-hello' ) );
		$this->text_row( 'display_specific_ids', __( 'IDs of posts or pages', 'oneclick-whatsapp-hello' ), __( 'e.g. 12, 45, 78', 'oneclick-whatsapp-hello' ), __( 'Separated by commas, in addition to the types above. The ID is in the address of the edit screen: post=12.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'display_on_homepage', __( 'Homepage', 'oneclick-whatsapp-hello' ), __( 'Show it on the homepage and the blog page', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'display_on_archives', __( 'Lists of posts', 'oneclick-whatsapp-hello' ), __( 'Show it on category, tag, date and search result pages', 'oneclick-whatsapp-hello' ), __( 'These two switches count with every choice above.', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->card_close();

		$this->card_open( 'admin-page', __( 'Single posts and pages', 'oneclick-whatsapp-hello' ), __( 'The box "OneClick WP Hello" in the editor sidebar can always show or always hide the button on that one page. It wins over the rules above.', 'oneclick-whatsapp-hello' ) );
		$this->card_close();

		$this->save_bar();
		echo '</form>';
	}

	// -----------------------------------------------------------------------
	// Tab: Appearance
	// -----------------------------------------------------------------------

	/** Render the Appearance settings tab. */
	private function render_tab_appearance() {
		$sizes  = array(
			'small'  => __( 'Small', 'oneclick-whatsapp-hello' ),
			'medium' => __( 'Medium', 'oneclick-whatsapp-hello' ),
			'large'  => __( 'Large', 'oneclick-whatsapp-hello' ),
		);
		$radii  = array(
			'pill'    => __( 'Fully round', 'oneclick-whatsapp-hello' ),
			'rounded' => __( 'Rounded', 'oneclick-whatsapp-hello' ),
			'square'  => __( 'Square', 'oneclick-whatsapp-hello' ),
		);
		$colors = function ( $prefix, $help = '' ) {
			$this->color_row( $prefix . '_bg_color', __( 'Background', 'oneclick-whatsapp-hello' ), $help );
			$this->color_row( $prefix . '_text_color', __( 'Text and icon', 'oneclick-whatsapp-hello' ) );
			$this->color_row( $prefix . '_hover_color', __( 'Background under the mouse', 'oneclick-whatsapp-hello' ) );
		};
		$size   = __( 'Size', 'oneclick-whatsapp-hello' );
		$corner = __( 'Corners', 'oneclick-whatsapp-hello' );
		$shadow = __( 'Shadow', 'oneclick-whatsapp-hello' );
		$show   = __( 'Show a shadow', 'oneclick-whatsapp-hello' );

		$this->form_open( 'appearance' );

		$this->section_open( 'shortcode' );
		$this->card_open( 'shortcode', __( 'Shortcode Button', 'oneclick-whatsapp-hello' ), __( 'Buttons made with <code>[wa-hello]</code> or the WhatsApp Contact block.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$colors( 'sc' );
		$this->radio_row( 'sc_size', $size, $sizes, true );
		$this->radio_row( 'sc_border_radius', $corner, $radii, true );
		$this->switch_row( 'sc_shadow', $shadow, $show );
		$this->icon_rows( 'sc_icon' );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'floating' );
		$this->card_open(
			'format-chat',
			__( 'Floating Button', 'oneclick-whatsapp-hello' ),
			sprintf(
			/* translators: %s: link to a tab and its section: Floating › Style */
				__( 'Its shape is chosen in %s.', 'oneclick-whatsapp-hello' ),
				'<a href="' . $this->tab_url( 'floating_button', 'style' ) . '">' . esc_html( self::tabs()['floating_button'][1] . ' › ' . self::sections()['floating_button']['style'] ) . '</a>'
			)
		);
		$this->rows_open();
		$colors( 'btn', __( 'Also for the head of the agent list in the Classic style.', 'oneclick-whatsapp-hello' ) );
		$this->color_row( 'tooltip_bg_color', __( 'Tooltip background', 'oneclick-whatsapp-hello' ) );
		$this->color_row( 'tooltip_text_color', __( 'Tooltip text', 'oneclick-whatsapp-hello' ) );
		$this->radio_row( 'btn_size', $size, $sizes, true );
		$this->switch_row( 'btn_shadow', $shadow, $show );
		$this->radio_row(
			'btn_pulse',
			__( 'Pulse', 'oneclick-whatsapp-hello' ),
			array(
				''       => __( 'Off', 'oneclick-whatsapp-hello' ),
				'always' => __( 'Always', 'oneclick-whatsapp-hello' ),
				'timed'  => __( 'For some seconds', 'oneclick-whatsapp-hello' ),
			),
			true
		);
		$this->number_row( 'btn_pulse_seconds', __( 'Seconds to pulse', 'oneclick-whatsapp-hello' ), __( 'For the choice "For some seconds".', 'oneclick-whatsapp-hello' ), 60 );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'share' );
		$this->card_open( 'share', __( 'Share Button', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$colors( 'share' );
		$this->radio_row( 'share_size', $size, $sizes, true );
		$this->radio_row( 'share_border_radius', $corner, $radii, true );
		$this->switch_row( 'share_shadow', $shadow, $show );
		$this->icon_rows( 'share_icon' );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->save_bar();
		echo '</form>';
	}

	// -----------------------------------------------------------------------
	// Tab: Analytics
	// -----------------------------------------------------------------------

	/** Render the Analytics settings tab. */
	private function render_tab_analytics() {
		$types  = array(
			'shortcode' => __( 'Shortcode button', 'oneclick-whatsapp-hello' ),
			'floating'  => __( 'Floating button', 'oneclick-whatsapp-hello' ),
			'agent'     => __( 'Agent list', 'oneclick-whatsapp-hello' ),
			'share'     => __( 'Share button', 'oneclick-whatsapp-hello' ),
		);
		$events = function ( $service ) use ( $types ) {
			foreach ( $types as $type => $label ) {
				/* translators: %s: kind of button */
				$this->text_row( 'analytics_' . $service . '_event_' . $type, sprintf( __( 'Event: %s', 'oneclick-whatsapp-hello' ), $label ) );
			}
		};
		$help   = __( 'Each event also carries button_type and, for agents, agent_name.', 'oneclick-whatsapp-hello' );

		$this->section_open( 'report' );
		( new OCWAHELLO_Report( $this ) )->render( $types );
		$this->section_close();

		$this->form_open( 'analytics' );

		$this->section_open( 'settings' );
		$this->card_open( 'chart-bar', __( 'Click tracking', 'oneclick-whatsapp-hello' ), __( 'Counts clicks per hour, button, agent and page, on your own site. Nothing about the visitor is saved with them. A scrambled form of the IP address is kept for up to a day, so that one visitor cannot inflate the counts.', 'oneclick-whatsapp-hello' ) );
		$this->rows_open();
		$this->switch_row( 'analytics_enable', __( 'Count clicks', 'oneclick-whatsapp-hello' ), __( 'Count clicks on the buttons', 'oneclick-whatsapp-hello' ), __( 'Also needed for Google Analytics and Facebook Pixel.', 'oneclick-whatsapp-hello' ) );
		$this->switch_row( 'analytics_dashboard_widget', __( 'Dashboard', 'oneclick-whatsapp-hello' ), __( 'Show the totals on the WordPress dashboard', 'oneclick-whatsapp-hello' ) );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'ga4' );
		$this->card_open( 'chart-line', __( 'Google Analytics 4', 'oneclick-whatsapp-hello' ), __( 'Works when Google Analytics is already on your site. This plugin does not load it.', 'oneclick-whatsapp-hello' ) . ' ' . $help );
		$this->rows_open();
		$this->switch_row( 'analytics_ga4_enable', __( 'Send events', 'oneclick-whatsapp-hello' ), __( 'Send an event for every click', 'oneclick-whatsapp-hello' ) );
		$events( 'ga4' );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->section_open( 'pixel' );
		$this->card_open( 'facebook-alt', __( 'Facebook Pixel', 'oneclick-whatsapp-hello' ), __( 'Works when the Facebook Pixel is already on your site. This plugin does not load it.', 'oneclick-whatsapp-hello' ) . ' ' . $help );
		$this->rows_open();
		$this->switch_row( 'analytics_pixel_enable', __( 'Send events', 'oneclick-whatsapp-hello' ), __( 'Send an event for every click', 'oneclick-whatsapp-hello' ) );
		$events( 'pixel' );
		$this->rows_close();
		$this->card_close();
		$this->section_close();

		$this->save_bar( 'settings ga4 pixel' );
		echo '</form>';

		$this->section_open( 'settings' );
		$this->card_open( 'undo', __( 'Reset', 'oneclick-whatsapp-hello' ), __( 'Sets the report and all totals back to zero.', 'oneclick-whatsapp-hello' ) );
		$this->action_form( 'ocwahello_reset_stats', 'ocwahello_reset_stats_nonce', __( 'Reset click counts', 'oneclick-whatsapp-hello' ), __( 'Set all click counts back to zero? This cannot be undone.', 'oneclick-whatsapp-hello' ) );
		$this->card_close();
		$this->section_close();
	}

	/**
	 * A form with one button that asks before it acts.
	 *
	 * @param string $action  Nonce action.
	 * @param string $nonce   Name of the nonce field.
	 * @param string $label   Button text.
	 * @param string $confirm Question asked first.
	 */
	private function action_form( $action, $nonce, $label, $confirm ) {
		echo '<form method="post" action="">';
		wp_nonce_field( $action, $nonce );
		echo '<button type="submit" class="owh-button-secondary owh-button--danger" ' . self::ask_first( $confirm ) . '>' . esc_html( $label ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}

	// -----------------------------------------------------------------------
	// Tab: Advanced (Import / Export / Reset)
	// -----------------------------------------------------------------------

	/** Render the Advanced settings tab. Four separate actions, so each card has its own button. */
	private function render_tab_advanced() {
		$this->card_open( 'download', __( 'Export', 'oneclick-whatsapp-hello' ), __( 'Download all settings, agents and saved buttons as one file, as a backup or for another site.', 'oneclick-whatsapp-hello' ) );
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_export', 'ocwahello_export_nonce' ); ?>
			<button type="submit" class="owh-button-primary"><?php esc_html_e( 'Download settings', 'oneclick-whatsapp-hello' ); ?></button>
		</form>
		<?php
		$this->card_close();

		$this->card_open( 'upload', __( 'Import', 'oneclick-whatsapp-hello' ), __( 'Choose a file made with Export. It replaces all settings, agents and saved buttons on this site. Photos of agents are not in the file.', 'oneclick-whatsapp-hello' ) );
		?>
		<form method="post" action="" enctype="multipart/form-data" class="owh-inline-form">
			<?php wp_nonce_field( 'ocwahello_import', 'ocwahello_import_nonce' ); ?>
			<input type="file" name="ocwahello_import_file" accept=".json" required aria-label="<?php esc_attr_e( 'Settings file', 'oneclick-whatsapp-hello' ); ?>">
			<button type="submit" class="owh-button-secondary" <?php echo self::ask_first( __( 'Replace all settings, agents and saved buttons on this site with those in the file?', 'oneclick-whatsapp-hello' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>><?php esc_html_e( 'Import settings', 'oneclick-whatsapp-hello' ); ?></button>
		</form>
		<?php
		$this->card_close();

		$this->card_open( 'undo', __( 'Reset', 'oneclick-whatsapp-hello' ), __( 'Sets every setting back to its default and removes all agents and saved buttons. Click counts stay. This cannot be undone, so export first.', 'oneclick-whatsapp-hello' ) );
		$this->action_form( 'ocwahello_reset', 'ocwahello_reset_nonce', __( 'Reset all settings', 'oneclick-whatsapp-hello' ), __( 'Set all settings back to their defaults and remove all agents and saved buttons? This cannot be undone.', 'oneclick-whatsapp-hello' ) );
		$this->card_close();

		$this->card_open( 'trash', __( 'Uninstall', 'oneclick-whatsapp-hello' ), __( 'When you delete the plugin, its data stays, so you can come back to it later. Switch this on to delete all settings, agents, saved buttons, click counts and the choices made on single posts together with the plugin.', 'oneclick-whatsapp-hello' ) );
		$this->form_open( 'advanced' );
		$this->render_switch( 'delete_on_uninstall', __( 'Delete all data when the plugin is deleted', 'oneclick-whatsapp-hello' ) );
		echo '<button type="submit" class="owh-button-secondary">' . esc_html__( 'Save this choice', 'oneclick-whatsapp-hello' ) . '</button></form>';
		$this->card_close();
	}

	/**
	 * Suggest a text for the privacy policy, in the guide under Settings, Privacy.
	 */
	public function add_privacy_text() {
		wp_add_privacy_policy_content(
			OCWAHELLO_PLUGIN_NAME,
			wp_kses_post(
				'<p>' . __( 'The WhatsApp buttons on this site are plain links. Nothing is sent to WhatsApp until you click one. Then WhatsApp opens with a message ready to send, and the privacy policy of WhatsApp applies.', 'oneclick-whatsapp-hello' ) . '</p>'
				. '<p>' . __( 'If clicks are counted: this site counts how often each button is clicked, per page and hour, without your name or IP address. To stop abuse, a scrambled form of your IP address is kept for up to a day. If Google Analytics or Facebook Pixel is switched on for these buttons, the click is also sent there.', 'oneclick-whatsapp-hello' ) . '</p>'
				. '<p>' . __( 'If the chat teaser is on: when you close it, a cookie named ocwahello_teaser_dismissed remembers that, so that it stays closed for the number of days in the settings.', 'oneclick-whatsapp-hello' ) . '</p>'
			)
		);
	}

	/**
	 * Show an admin notice when no WhatsApp number is configured.
	 * Only shown on this plugin's own admin pages.
	 */
	public function notice_missing_number() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'whatsapp-hello' ) ) {
			return;
		}
		// Active agents only count when they have a number.
		if ( '' !== ocwahello_sanitize_phone_number( $this->settings->get( 'whatsapp_number' ) ) || OCWAHELLO_Agents::get_active() ) {
			return;
		}
		$text = sprintf(
			/* translators: 1: address of the Buttons tab, 2: address of the Agents tab */
			__( 'No WhatsApp number yet, so no button is shown. <a href="%1$s">Set your number</a> or <a href="%2$s">add an agent</a>.', 'oneclick-whatsapp-hello' ),
			$this->tab_url( 'button_config' ),
			$this->tab_url( 'agents' )
		);
		echo '<div class="notice notice-warning"><p>' . $this->kses( $text ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
