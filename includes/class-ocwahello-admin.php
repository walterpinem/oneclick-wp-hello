<?php
/**
 * Admin class for OneClick WP Hello.
 *
 * Registers the admin menu, settings, and renders all admin page tabs.
 * All data is read/written through OCWAHELLO_Settings.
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
 * Class OCWAHELLO_Admin
 */
class OCWAHELLO_Admin {

	/** @var OCWAHELLO_Settings */
	private $settings;

	/**
	 * Constructor — wire up all admin hooks.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'admin_menu',            array( $this, 'register_menu' ) );
		add_action( 'admin_init',            array( $this, 'handle_tab_save' ) );
		add_action( 'admin_notices',         array( $this, 'notice_missing_number' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Enqueue admin-only scripts per tab.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_admin_scripts( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'whatsapp-hello' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';

		// Shortcode builder — default tab (button_config or empty).
		if ( '' === $tab || 'button_config' === $tab ) {
			wp_enqueue_script(
				'ocwahello-admin-sc-builder',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-shortcode-builder.js',
				array(),
				OCWAHELLO_VERSION,
				true
			);
			wp_localize_script( 'ocwahello-admin-sc-builder', 'ocwahelloSCBuilder', array(
				'defaultText' => $this->settings->get( 'shortcode_text_button' ),
			) );
		}

		// Style picker + teaser cookie clear — floating_button tab.
		if ( 'floating_button' === $tab ) {
			wp_enqueue_script(
				'ocwahello-admin-floating-btn',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-floating-button.js',
				array(),
				OCWAHELLO_VERSION,
				true
			);
		}

		// Agents management — agents tab.
		if ( 'agents' === $tab ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_media();
			wp_enqueue_script(
				'ocwahello-admin-agents',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-agents.js',
				array( 'jquery', 'jquery-ui-sortable' ),
				OCWAHELLO_VERSION,
				true
			);
			wp_localize_script( 'ocwahello-admin-agents', 'ocwahelloAgents', array(
				'selectAvatarTitle' => __( 'Select Agent Avatar', 'oneclick-whatsapp-hello' ),
				'useImageText'      => __( 'Use this image', 'oneclick-whatsapp-hello' ),
			) );
		}

		// Availability offline behavior toggle — availability tab.
		if ( 'availability' === $tab ) {
			wp_enqueue_script(
				'ocwahello-admin-availability',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-availability.js',
				array(),
				OCWAHELLO_VERSION,
				true
			);
		}

		// Color reset buttons — appearance tab.
		if ( 'appearance' === $tab ) {
			wp_enqueue_script(
				'ocwahello-admin-appearance',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-appearance.js',
				array(),
				OCWAHELLO_VERSION,
				true
			);
		}

		// Variable picker chips — any tab that has a message template textarea.
		if ( in_array( $tab, array( '', 'button_config', 'floating_button', 'agents', 'share_button' ), true ) ) {
			wp_enqueue_script(
				'ocwahello-admin-variables',
				OCWAHELLO_PLUGIN_URL . 'assets/js/admin-variables.js',
				array(),
				OCWAHELLO_VERSION,
				true
			);
		}
	}

	// -----------------------------------------------------------------------
	// Variable picker helpers
	// -----------------------------------------------------------------------

	/**
	 * Return the canonical list of all supported dynamic variables.
	 *
	 * @return array<int, array{token:string, label:string, desc:string, context:string}>
	 */
	private static function get_variable_definitions() {
		return array(
			array(
				'token'   => '{page_title}',
				'label'   => __( 'Page Title', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Current page or post title', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{page_url}',
				'label'   => __( 'Page URL', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Current page canonical URL', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{site_name}',
				'label'   => __( 'Site Name', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'WordPress site name from General Settings', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{site_url}',
				'label'   => __( 'Site URL', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Site home URL', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{site_tagline}',
				'label'   => __( 'Site Tagline', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Site tagline/description from General Settings', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{current_date}',
				'label'   => __( 'Current Date', 'oneclick-whatsapp-hello' ),
				'desc'    => __( "Today's date in WordPress date format", 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{current_time}',
				'label'   => __( 'Current Time', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Current time in WordPress time format', 'oneclick-whatsapp-hello' ),
				'context' => 'any',
			),
			array(
				'token'   => '{post_author}',
				'label'   => __( 'Post Author', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Author display name — singular posts/pages only', 'oneclick-whatsapp-hello' ),
				'context' => 'post',
			),
			array(
				'token'   => '{post_date}',
				'label'   => __( 'Post Date', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Published date — singular posts/pages only', 'oneclick-whatsapp-hello' ),
				'context' => 'post',
			),
			array(
				'token'   => '{post_excerpt}',
				'label'   => __( 'Post Excerpt', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Post excerpt (auto-generated if not set) — singular posts/pages only', 'oneclick-whatsapp-hello' ),
				'context' => 'post',
			),
			array(
				'token'   => '{post_category}',
				'label'   => __( 'Post Category', 'oneclick-whatsapp-hello' ),
				'desc'    => __( 'Primary category name — singular posts/pages only', 'oneclick-whatsapp-hello' ),
				'context' => 'post',
			),
		);
	}

	/**
	 * Render the variable token chip picker above a message textarea/input.
	 *
	 * @param string $target_id  HTML id of the textarea or input to insert into.
	 */
	private function render_variable_picker( $target_id ) {
		$vars = self::get_variable_definitions();
		?>
		<div class="ocwahello-var-picker" data-target="<?php echo esc_attr( $target_id ); ?>">
			<span class="ocwahello-var-picker__label"><?php esc_html_e( 'Insert variable:', 'oneclick-whatsapp-hello' ); ?></span>
			<?php foreach ( $vars as $var ) :
				$is_post = ( 'post' === $var['context'] );
			?>
			<span class="ocwahello-var-chip<?php echo $is_post ? ' ocwahello-var-chip--post' : ''; ?>"
			      data-token="<?php echo esc_attr( $var['token'] ); ?>"
			      title="<?php echo esc_attr( $var['desc'] ); ?>"
			      role="button"
			      tabindex="0"><?php echo esc_html( $var['token'] ); ?></span>
			<?php endforeach; ?>
			<span class="ocwahello-var-picker__note"><?php esc_html_e( '* only available on single posts &amp; pages', 'oneclick-whatsapp-hello' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Render a collapsible variable reference table.
	 */
	private function render_variable_reference() {
		$vars = self::get_variable_definitions();
		?>
		<details class="ocwahello-var-reference">
			<summary><?php esc_html_e( 'Variable Reference', 'oneclick-whatsapp-hello' ); ?></summary>
			<table class="widefat striped" style="margin-top:8px;max-width:580px">
				<thead>
					<tr>
						<th style="width:170px"><?php esc_html_e( 'Variable', 'oneclick-whatsapp-hello' ); ?></th>
						<th><?php esc_html_e( 'Description', 'oneclick-whatsapp-hello' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $vars as $var ) : ?>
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
			OCWAHELLO_PLUGIN_URL . 'assets/images/whatsapp-menu.svg'
		);
	}

	// -----------------------------------------------------------------------
	// Unified tab save handler (all tabs)
	// -----------------------------------------------------------------------

	/**
	 * Handle POST saves for all admin tabs.
	 *
	 * All tabs post to the current page with a hidden `ocwahello_tab` field
	 * and save directly into the single ocwahello_settings array option so
	 * that OCWAHELLO_Settings::get() always returns the correct live value.
	 *
	 * Each tab posts a hidden field `ocwahello_tab` identifying which
	 * group of settings to save.
	 */
	public function handle_tab_save() {
		if ( ! isset( $_POST['ocwahello_tab_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['ocwahello_tab_nonce'] ), 'ocwahello_tab_save' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'oneclick-whatsapp-hello' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'oneclick-whatsapp-hello' ) );
		}

		$tab = isset( $_POST['ocwahello_tab'] ) ? sanitize_key( $_POST['ocwahello_tab'] ) : '';

		// Load current saved settings so we only overwrite the relevant keys.
		$current = get_option( OCWAHELLO_Settings::OPTION_KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		$current = wp_parse_args( $current, OCWAHELLO_Settings::DEFAULTS );

		switch ( $tab ) {
			case 'button_config':
				$current['whatsapp_number']       = preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['wa_hello_whatsapp_number'] ?? '' ) );
				$current['hide_button']           = isset( $_POST['wa_hello_hide_button'] ) ? 'yes' : '';
				$current['shortcode_message']     = sanitize_textarea_field( wp_unslash( $_POST['wa_hello_shortcode_message'] ?? '' ) );
				$current['shortcode_text_button'] = sanitize_text_field( wp_unslash( $_POST['wa_hello_shortcode_text_button'] ?? '' ) );
				$current['shortcode_target']      = ocwahello_sanitize_target( wp_unslash( $_POST['wa_hello_shortcode_target'] ?? '' ) );
				$_align_raw                       = sanitize_key( wp_unslash( $_POST['wa_hello_shortcode_align'] ?? '' ) );
				$current['shortcode_align']       = in_array( $_align_raw, array( 'left', 'center', 'right' ), true ) ? $_align_raw : '';
				$current['gdpr_status_enable']    = isset( $_POST['wa_hello_gdpr_status_enable'] ) ? 'yes' : '';
				$current['gdpr_message']          = wp_kses_post( wp_unslash( $_POST['wa_hello_gdpr_message'] ?? '' ) );
				$current['gdpr_privacy_page']     = sanitize_text_field( wp_unslash( $_POST['wa_hello_gdpr_privacy_page'] ?? '' ) );
				// Delete the legacy individual options so load() overlay does not override the unified array.
				foreach ( array( 'wa_hello_whatsapp_number', 'wa_hello_hide_button', 'wa_hello_shortcode_message',
					'wa_hello_shortcode_text_button', 'wa_hello_shortcode_target',
					'wa_hello_gdpr_status_enable', 'wa_hello_gdpr_message', 'wa_hello_gdpr_privacy_page' ) as $_legacy_key ) {
					delete_option( $_legacy_key );
				}
				break;

			case 'floating_button':
				$current['floating_button']          = isset( $_POST['wa_hello_floating_button'] ) ? 'yes' : '';
				$current['floating_button_position'] = ocwahello_sanitize_position( wp_unslash( $_POST['wa_hello_floating_button_position'] ?? 'right' ) );
				$current['floating_message']         = sanitize_textarea_field( wp_unslash( $_POST['wa_hello_floating_message'] ?? '' ) );
				$current['floating_target']          = ocwahello_sanitize_target( wp_unslash( $_POST['wa_hello_floating_target'] ?? '' ) );
				$current['floating_tooltip_enable']  = isset( $_POST['wa_hello_floating_tooltip_enable'] ) ? 'yes' : '';
				$current['floating_tooltip']         = sanitize_text_field( wp_unslash( $_POST['wa_hello_floating_tooltip'] ?? '' ) );
				$current['floating_hide_mobile']     = isset( $_POST['wa_hello_floating_hide_mobile'] ) ? 'yes' : '';
				// Delete the legacy individual options so load() overlay does not override the unified array.
				foreach ( array( 'wa_hello_floating_button', 'wa_hello_floating_button_position', 'wa_hello_floating_message',
					'wa_hello_floating_target', 'wa_hello_floating_tooltip_enable',
					'wa_hello_floating_tooltip', 'wa_hello_floating_hide_mobile' ) as $_legacy_key ) {
					delete_option( $_legacy_key );
				}
				break;

			case 'share_button':
				$current['share_button_enable']    = isset( $_POST['ocwahello_share_button_enable'] ) ? 'yes' : '';
				$current['share_button_text']      = sanitize_text_field( wp_unslash( $_POST['ocwahello_share_button_text'] ?? '' ) );
				$current['share_message_template'] = sanitize_textarea_field( wp_unslash( $_POST['ocwahello_share_message_template'] ?? '' ) );
				$current['share_placement']        = ocwahello_sanitize_placement( wp_unslash( $_POST['ocwahello_share_placement'] ?? 'below' ) );
				$current['share_post_types']       = ocwahello_sanitize_post_types( $_POST['ocwahello_share_post_types'] ?? array() );
				$current['share_device_visibility']= ocwahello_sanitize_device_visibility( wp_unslash( $_POST['ocwahello_share_device_visibility'] ?? 'all' ) );
				$current['share_target']           = ocwahello_sanitize_target( wp_unslash( $_POST['ocwahello_share_target'] ?? '' ) );
				$_share_align_raw                  = sanitize_key( wp_unslash( $_POST['ocwahello_share_align'] ?? '' ) );
				$current['share_align']            = in_array( $_share_align_raw, array( 'left', 'center', 'right' ), true ) ? $_share_align_raw : '';
				$current['variables_enable']       = isset( $_POST['ocwahello_variables_enable'] ) ? 'yes' : '';
				break;

			case 'display_rules':
				$current['display_mode']         = ocwahello_sanitize_display_mode( wp_unslash( $_POST['ocwahello_display_mode'] ?? 'everywhere' ) );
				$current['display_post_types']   = ocwahello_sanitize_post_types( $_POST['ocwahello_display_post_types'] ?? array() );
				$current['display_specific_ids'] = sanitize_text_field( wp_unslash( $_POST['ocwahello_display_specific_ids'] ?? '' ) );
				$current['display_on_homepage']  = isset( $_POST['ocwahello_display_on_homepage'] ) ? 'yes' : '';
				$current['display_on_archives']  = isset( $_POST['ocwahello_display_on_archives'] ) ? 'yes' : '';
				break;

			case 'appearance':
				// -- Shortcode button --
				$current['sc_bg_color']      = sanitize_hex_color( wp_unslash( $_POST['ocwahello_sc_bg_color']      ?? '#25d366' ) ) ?: '#25d366';
				$current['sc_text_color']    = sanitize_hex_color( wp_unslash( $_POST['ocwahello_sc_text_color']    ?? '#ffffff' ) ) ?: '#ffffff';
				$current['sc_hover_color']   = sanitize_hex_color( wp_unslash( $_POST['ocwahello_sc_hover_color']   ?? '#21bd5b' ) ) ?: '#21bd5b';
				$current['sc_size']          = ocwahello_sanitize_btn_size( wp_unslash( $_POST['ocwahello_sc_size']          ?? 'medium' ) );
				$current['sc_border_radius'] = ocwahello_sanitize_border_radius( wp_unslash( $_POST['ocwahello_sc_border_radius'] ?? 'pill' ) );
				$current['sc_shadow']        = isset( $_POST['ocwahello_sc_shadow'] ) ? 'yes' : '';
				// -- Floating button --
				$current['btn_bg_color']       = sanitize_hex_color( wp_unslash( $_POST['ocwahello_btn_bg_color']       ?? '#25d366' ) ) ?: '#25d366';
				$current['btn_text_color']     = sanitize_hex_color( wp_unslash( $_POST['ocwahello_btn_text_color']     ?? '#ffffff' ) ) ?: '#ffffff';
				$current['btn_hover_color']    = sanitize_hex_color( wp_unslash( $_POST['ocwahello_btn_hover_color']    ?? '#21bd5b' ) ) ?: '#21bd5b';
				$current['btn_size']           = ocwahello_sanitize_btn_size( wp_unslash( $_POST['ocwahello_btn_size']           ?? 'medium' ) );
				$current['btn_shadow']         = isset( $_POST['ocwahello_btn_shadow'] ) ? 'yes' : '';
				$current['btn_pulse']          = ocwahello_sanitize_pulse( wp_unslash( $_POST['ocwahello_btn_pulse']          ?? '' ) );
				$current['btn_pulse_seconds']  = ocwahello_sanitize_positive_int( $_POST['ocwahello_btn_pulse_seconds'] ?? 5 );
				$current['tooltip_bg_color']   = sanitize_hex_color( wp_unslash( $_POST['ocwahello_tooltip_bg_color']   ?? '#1a1a1a' ) ) ?: '#1a1a1a';
				$current['tooltip_text_color'] = sanitize_hex_color( wp_unslash( $_POST['ocwahello_tooltip_text_color'] ?? '#ffffff' ) ) ?: '#ffffff';
				// -- Share button --
				$current['share_bg_color']      = sanitize_hex_color( wp_unslash( $_POST['ocwahello_share_bg_color']      ?? '#25d366' ) ) ?: '#25d366';
				$current['share_text_color']    = sanitize_hex_color( wp_unslash( $_POST['ocwahello_share_text_color']    ?? '#ffffff' ) ) ?: '#ffffff';
				$current['share_hover_color']   = sanitize_hex_color( wp_unslash( $_POST['ocwahello_share_hover_color']   ?? '#21bd5b' ) ) ?: '#21bd5b';
				$current['share_size']          = ocwahello_sanitize_btn_size( wp_unslash( $_POST['ocwahello_share_size']          ?? 'medium' ) );
				$current['share_border_radius'] = ocwahello_sanitize_border_radius( wp_unslash( $_POST['ocwahello_share_border_radius'] ?? 'pill' ) );
				$current['share_shadow']        = isset( $_POST['ocwahello_share_shadow'] ) ? 'yes' : '';
				break;

			case 'chat_teaser':
				$current['teaser_enable']      = isset( $_POST['ocwahello_teaser_enable'] ) ? 'yes' : '';
				$current['teaser_message']     = sanitize_text_field( wp_unslash( $_POST['ocwahello_teaser_message'] ?? '' ) );
				$current['teaser_trigger']     = ocwahello_sanitize_teaser_trigger( wp_unslash( $_POST['ocwahello_teaser_trigger'] ?? 'time' ) );
				$current['teaser_delay']       = ocwahello_sanitize_positive_int( $_POST['ocwahello_teaser_delay'] ?? 5 );
				$current['teaser_cookie_days'] = ocwahello_sanitize_positive_int( $_POST['ocwahello_teaser_cookie_days'] ?? 1 );
				$current['teaser_mobile']      = isset( $_POST['ocwahello_teaser_mobile'] ) ? 'yes' : '';
				$current['teaser_typing']      = isset( $_POST['ocwahello_teaser_typing'] ) ? 'yes' : '';
				break;

			case 'analytics':
				$current['analytics_enable']                = isset( $_POST['ocwahello_analytics_enable'] ) ? 'yes' : '';
				$current['analytics_dashboard_widget']      = isset( $_POST['ocwahello_analytics_dashboard_widget'] ) ? 'yes' : '';
				$current['analytics_ga4_enable']            = isset( $_POST['ocwahello_analytics_ga4_enable'] ) ? 'yes' : '';
				$current['analytics_ga4_event_shortcode']   = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_ga4_event_shortcode']   ?? 'whatsapp_shortcode_click' ) );
				$current['analytics_ga4_event_floating']    = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_ga4_event_floating']    ?? 'whatsapp_floating_click' ) );
				$current['analytics_ga4_event_agent']       = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_ga4_event_agent']       ?? 'whatsapp_agent_click' ) );
				$current['analytics_ga4_event_share']       = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_ga4_event_share']       ?? 'whatsapp_share_click' ) );
				$current['analytics_pixel_enable']          = isset( $_POST['ocwahello_analytics_pixel_enable'] ) ? 'yes' : '';
				$current['analytics_pixel_event_shortcode'] = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_pixel_event_shortcode'] ?? 'WhatsAppShortcodeClick' ) );
				$current['analytics_pixel_event_floating']  = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_pixel_event_floating']  ?? 'WhatsAppFloatingClick' ) );
				$current['analytics_pixel_event_agent']     = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_pixel_event_agent']     ?? 'WhatsAppAgentClick' ) );
				$current['analytics_pixel_event_share']     = sanitize_text_field( wp_unslash( $_POST['ocwahello_analytics_pixel_event_share']     ?? 'WhatsAppShareClick' ) );
				break;

			case 'availability':
				$current['availability_enable']           = isset( $_POST['ocwahello_availability_enable'] ) ? 'yes' : '';
				$_tz_raw = sanitize_text_field( wp_unslash( $_POST['ocwahello_availability_timezone'] ?? '' ) );
				$current['availability_timezone'] = in_array( $_tz_raw, timezone_identifiers_list(), true )
					? $_tz_raw
					: wp_timezone_string();
				$current['availability_offline_behavior'] = ocwahello_sanitize_availability_behavior( wp_unslash( $_POST['ocwahello_availability_offline_behavior'] ?? 'normal' ) );
				$current['availability_offline_message']  = sanitize_text_field( wp_unslash( $_POST['ocwahello_availability_offline_message'] ?? '' ) );
				$current['availability_status_dot']       = isset( $_POST['ocwahello_availability_status_dot'] ) ? 'yes' : '';
				break;

			case 'style_templates':
				$current['floating_button_style'] = ocwahello_sanitize_floating_btn_style( wp_unslash( $_POST['ocwahello_floating_button_style'] ?? 'circle' ) );
				$current['floating_button_label'] = sanitize_text_field( wp_unslash( $_POST['ocwahello_floating_button_label'] ?? '' ) );
				$current['popup_style']           = ocwahello_sanitize_popup_style( wp_unslash( $_POST['ocwahello_popup_style'] ?? 'classic' ) );
				break;

			case 'advanced':
				$current['delete_on_uninstall'] = isset( $_POST['ocwahello_delete_on_uninstall'] ) ? 'yes' : '';
				break;

			default:
				return; // Unknown tab — do nothing.
		}

		update_option( OCWAHELLO_Settings::OPTION_KEY, $current );

		// Reload the singleton's in-memory data so subsequent get() calls
		// in the same request return the freshly saved values.
		OCWAHELLO_Settings::get_instance()->reload();

		// Chat Teaser and Style Templates are sections inside the Floating Button tab — redirect there.
		$redirect_tab = in_array( $tab, array( 'chat_teaser', 'style_templates' ), true ) ? 'floating_button' : $tab;

		wp_safe_redirect(
			add_query_arg(
				array( 'page' => 'whatsapp-hello', 'tab' => $redirect_tab, 'settings-updated' => 'true' ),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	// -----------------------------------------------------------------------
	// Page renderer + tab router
	// -----------------------------------------------------------------------

	/** Render the full admin page. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'oneclick-whatsapp-hello' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'welcome';
		$valid_tabs = array( 'welcome', 'button_config', 'floating_button', 'share_button', 'agents', 'availability', 'display_rules', 'appearance', 'analytics', 'advanced', 'tutorial_support' );
		if ( ! in_array( $active_tab, $valid_tabs, true ) ) {
			$active_tab = 'welcome';
		}

		$tabs = array(
			'welcome'          => esc_html__( 'Welcome', 'oneclick-whatsapp-hello' ),
			'button_config'    => esc_html__( 'Button & Shortcode', 'oneclick-whatsapp-hello' ),
			'floating_button'  => esc_html__( 'Floating Button', 'oneclick-whatsapp-hello' ),
			'share_button'     => esc_html__( 'Share Button', 'oneclick-whatsapp-hello' ),
			'agents'           => esc_html__( 'Agents', 'oneclick-whatsapp-hello' ),
			'availability'     => esc_html__( 'Availability', 'oneclick-whatsapp-hello' ),
			'display_rules'    => esc_html__( 'Display Rules', 'oneclick-whatsapp-hello' ),
			'appearance'       => esc_html__( 'Appearance', 'oneclick-whatsapp-hello' ),
			'analytics'        => esc_html__( 'Analytics', 'oneclick-whatsapp-hello' ),
			'advanced'         => esc_html__( 'Advanced', 'oneclick-whatsapp-hello' ),
			'tutorial_support' => esc_html__( 'Support', 'oneclick-whatsapp-hello' ),
		);
		?>
		<div class="wrap ocwahello-wrap">
			<h1><?php esc_html_e( 'OneClick WP Hello', 'oneclick-whatsapp-hello' ); ?></h1>
			<hr>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=' . $key ) ); ?>"
					   class="nav-tab <?php echo ( $active_tab === $key ) ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</h2>
			<?php
			switch ( $active_tab ) {
				case 'button_config':    $this->render_tab_button_config();    break;
				case 'floating_button':  $this->render_tab_floating_button();  break;
				case 'share_button':     $this->render_tab_share_button();     break;
				case 'agents':           $this->render_tab_agents();           break;
				case 'availability':     $this->render_tab_availability();     break;
				case 'display_rules':    $this->render_tab_display_rules();    break;
				case 'appearance':       $this->render_tab_appearance();       break;
				case 'analytics':        $this->render_tab_analytics();        break;
				case 'advanced':         $this->render_tab_advanced();         break;
				case 'tutorial_support': $this->render_tab_support();          break;
				default:                 $this->render_tab_welcome();          break;
			}
			?>
		</div>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Welcome
	// -----------------------------------------------------------------------

	/** Render the Welcome tab. */
	private function render_tab_welcome() {
		?>
		<div class="ocwahello-about-wrap">
			<div class="ocwahello-title-text">
				<h2><?php esc_html_e( 'Thank you for using OneClick WP Hello', 'oneclick-whatsapp-hello' ); ?></h2>
				<img src="<?php echo esc_url( OCWAHELLO_PLUGIN_URL . 'assets/images/oneclick-whatsapp-hello.png' ); ?>"
				     alt="<?php esc_attr_e( 'WP Hello', 'oneclick-whatsapp-hello' ); ?>">
			</div>
			<div class="ocwahello-about-description">
				<h3><?php esc_html_e( 'Turn Every Visitor into a WhatsApp Conversation', 'oneclick-whatsapp-hello' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: %s: plugin name */
						esc_html__( '%s gives you every tool you need to connect with visitors over WhatsApp — from a simple shortcode button to a multi-agent popup with shift scheduling, click analytics, and full appearance control.', 'oneclick-whatsapp-hello' ),
						'<strong>WP Hello</strong>'
					);
					?>
				</p>
			</div>
			<div class="ocwahello-get-started">
				<h3><?php esc_html_e( "Quick Setup Guide", 'oneclick-whatsapp-hello' ); ?></h3>
				<ul>
					<li><strong><?php esc_html_e( 'Step 1:', 'oneclick-whatsapp-hello' ); ?></strong>
						<?php printf( /* translators: 1: open a, 2: close a */
							esc_html__( 'Set your default WhatsApp number — or add your team as %1$sAgents%2$s with individual numbers, roles, and shift schedules.', 'oneclick-whatsapp-hello' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=agents' ) ) . '"><strong>', '</strong></a>'
						); ?>
					</li>
					<li><strong><?php esc_html_e( 'Step 2:', 'oneclick-whatsapp-hello' ); ?></strong>
						<?php printf( /* translators: 1: open a, 2: close a */
							esc_html__( 'Enable the %1$sFloating Button%2$s and customise its style, chat teaser message, tooltip, and offline behaviour.', 'oneclick-whatsapp-hello' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=floating_button' ) ) . '"><strong>', '</strong></a>'
						); ?>
					</li>
					<li><strong><?php esc_html_e( 'Step 3:', 'oneclick-whatsapp-hello' ); ?></strong>
						<?php printf( /* translators: 1: open a, 2: close a */
							esc_html__( 'Use the %1$sShortcode Builder%2$s to place a WhatsApp button anywhere — inside posts, pages, or widgets — without writing any code.', 'oneclick-whatsapp-hello' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=button_config' ) ) . '"><strong>', '</strong></a>'
						); ?>
					</li>
					<li><strong><?php esc_html_e( 'Step 4:', 'oneclick-whatsapp-hello' ); ?></strong>
						<?php printf( /* translators: 1: open a, 2: close a */
							esc_html__( 'Turn on %1$sClick Analytics%2$s to track which buttons your visitors tap — with built-in stats, Google Analytics 4, and Facebook Pixel support.', 'oneclick-whatsapp-hello' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=analytics' ) ) . '"><strong>', '</strong></a>'
						); ?>
					</li>
				</ul>
			</div>
			<hr>
			<div class="ocwahello-feature-grid">
				<?php
				$features = array(
					array(
						'simple-whatsapp-button.png',
						__( 'Simple Chat Button', 'oneclick-whatsapp-hello' ),
						__( "Place a WhatsApp button anywhere with a shortcode and a custom pre-filled message. Works with or without a GDPR consent notice — your call.", 'oneclick-whatsapp-hello' ),
					),
					array(
						'fancy-floating-button.png',
						__( 'Floating Button', 'oneclick-whatsapp-hello' ),
						__( 'A persistent WhatsApp button that floats in the corner of every page. Choose left or right, pick a style template, add a tooltip or chat teaser, and fine-tune every colour.', 'oneclick-whatsapp-hello' ),
					),
					array(
						'multi-agents.png',
						__( 'Multi-Agent Popup', 'oneclick-whatsapp-hello' ),
						__( 'Add your whole team as agents — each with their own name, role, avatar, and WhatsApp number. Set shift hours so the popup only shows who is actually available right now.', 'oneclick-whatsapp-hello' ),
					),
					array(
						'shortcode.png',
						__( 'Shortcode Builder', 'oneclick-whatsapp-hello' ),
						__( 'Build the perfect shortcode visually without touching any code. Override the button text, message, phone number, and link target per instance, then copy and paste it anywhere.', 'oneclick-whatsapp-hello' ),
					),
					array(
						'analytics.png',
						__( 'Analytics & Click Tracking', 'oneclick-whatsapp-hello' ),
						__( 'See exactly which buttons your visitors tap. Built-in click stats break down every button type — shortcode, floating, agent, and share — with GA4 and Facebook Pixel support.', 'oneclick-whatsapp-hello' ),
					),
					array(
						'display-this-or-hide-that.png',
						__( 'Flexible Display Rules', 'oneclick-whatsapp-hello' ),
						__( 'Show buttons everywhere or only on specific post types, pages, or hand-picked IDs. Override any rule on individual posts directly from the editor sidebar.', 'oneclick-whatsapp-hello' ),
					),
					array(
						'gdpr-ready.png',
						__( 'GDPR-Ready', 'oneclick-whatsapp-hello' ),
						__( "Compliance made simple. Add a consent checkbox with a custom message and Privacy Policy link — the button stays disabled until the visitor agrees.", 'oneclick-whatsapp-hello' ),
					),
					array(
						'documentation.png',
						__( 'Documentation & Support', 'oneclick-whatsapp-hello' ),
						__( "Detailed documentation covers every setting and use case. If you get stuck, support is just a message away — we won't leave you hanging.", 'oneclick-whatsapp-hello' ),
					),
				);
				foreach ( $features as $f ) :
					?>
					<div class="ocwahello-feature-col">
						<img src="<?php echo esc_url( OCWAHELLO_PLUGIN_URL . 'assets/images/' . $f[0] ); ?>"
						     alt="<?php echo esc_attr( $f[1] ); ?>">
						<h3><?php echo esc_html( $f[1] ); ?></h3>
						<p><?php echo esc_html( $f[2] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php $this->render_donate_footer(); ?>
		<?php ocwahello_render_credit_line(); ?>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Button & Shortcode
	// -----------------------------------------------------------------------

	/** Render the Button & Shortcode settings tab. */
	private function render_tab_button_config() {
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="button_config">
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Default WhatsApp Number', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'This is the fallback number used by the [wa-hello] shortcode and the floating button when no Agents are configured. If you are using the Agents feature, set phone numbers there instead.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="wa_hello_whatsapp_number"><strong><?php esc_html_e( 'Default WhatsApp Number', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="wa_hello_whatsapp_number" name="wa_hello_whatsapp_number"
						       class="ocwahello-input" inputmode="numeric"
						       value="<?php echo esc_attr( $this->settings->get( 'whatsapp_number' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. 6281234567890', 'oneclick-whatsapp-hello' ); ?>">
						<p class="description"><?php printf( /* translators: %s: example */ esc_html__( 'Include country code, e.g. %s', 'oneclick-whatsapp-hello' ), '<code><strong>62</strong>81234567890</code>' ); ?></p>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Shortcode Defaults', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'These are the default values used by the [wa-hello] shortcode. The Shortcode Builder below lets you override any of these per-instance.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="wa_hello_shortcode_text_button"><strong><?php esc_html_e( 'Text on Button', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="text" id="wa_hello_shortcode_text_button" name="wa_hello_shortcode_text_button" class="ocwahello-input"
					           value="<?php echo esc_attr( $this->settings->get( 'shortcode_text_button' ) ); ?>"
					           placeholder="<?php esc_attr_e( 'e.g. Chat on WhatsApp', 'oneclick-whatsapp-hello' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_shortcode_message"><strong><?php esc_html_e( 'Custom Message', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<?php $this->render_variable_picker( 'wa_hello_shortcode_message' ); ?>
						<textarea id="wa_hello_shortcode_message" name="wa_hello_shortcode_message" class="ocwahello-textarea" rows="4"
						          placeholder="<?php esc_attr_e( 'e.g. Hello, I need to know more about', 'oneclick-whatsapp-hello' ); ?>"><?php echo esc_textarea( $this->settings->get( 'shortcode_message' ) ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_gdpr_status_enable"><?php esc_html_e( 'Enable GDPR Notice', 'oneclick-whatsapp-hello' ); ?></label></th>
					<td>
						<input type="checkbox" id="wa_hello_gdpr_status_enable" name="wa_hello_gdpr_status_enable" value="yes"
						       <?php checked( $this->settings->get( 'gdpr_status_enable' ), 'yes' ); ?>>
						<label for="wa_hello_gdpr_status_enable"><?php esc_html_e( 'Check to enable GDPR Notice.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_gdpr_message"><?php esc_html_e( 'GDPR Message', 'oneclick-whatsapp-hello' ); ?></label></th>
					<td>
						<textarea id="wa_hello_gdpr_message" name="wa_hello_gdpr_message" class="ocwahello-textarea" rows="4"
						          placeholder="<?php esc_attr_e( 'e.g. I have read the [gdpr]', 'oneclick-whatsapp-hello' ); ?>"><?php echo esc_textarea( $this->settings->get( 'gdpr_message' ) ); ?></textarea>
						<p class="description"><?php printf( /* translators: %s: shortcode */ esc_html__( 'Use %s to display the Privacy Policy page link.', 'oneclick-whatsapp-hello' ), '<code>[gdpr]</code>' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_gdpr_privacy_page"><?php esc_html_e( 'Privacy Policy Page', 'oneclick-whatsapp-hello' ); ?></label></th>
					<td><?php $this->render_pages_dropdown( 'wa_hello_gdpr_privacy_page', $this->settings->get( 'gdpr_privacy_page' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_shortcode_target"><strong><?php esc_html_e( 'Open in New Tab?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_shortcode_target" name="wa_hello_shortcode_target" value="_blank"
						       <?php checked( $this->settings->get( 'shortcode_target' ), '_blank' ); ?>>
						<label for="wa_hello_shortcode_target"><?php esc_html_e( 'Yes, open in new tab', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Button Alignment', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$saved_align = $this->settings->get( 'shortcode_align', '' );
						$align_options = array(
							''       => __( 'Default (inherit)', 'oneclick-whatsapp-hello' ),
							'left'   => __( 'Left', 'oneclick-whatsapp-hello' ),
							'center' => __( 'Center', 'oneclick-whatsapp-hello' ),
							'right'  => __( 'Right', 'oneclick-whatsapp-hello' ),
						);
						foreach ( $align_options as $val => $label ) :
							?>
							<label style="margin-right:16px">
								<input type="radio" name="wa_hello_shortcode_align" value="<?php echo esc_attr( $val ); ?>"
								       <?php checked( $saved_align, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Global default alignment for all shortcode buttons. Override per-instance with [wa-hello align="center"].', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_hide_button"><strong><?php esc_html_e( 'Show Only on Mobile?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_hide_button" name="wa_hello_hide_button" value="yes"
						       <?php checked( $this->settings->get( 'hide_button' ), 'yes' ); ?>>
						<label for="wa_hello_hide_button"><?php esc_html_e( 'This will hide the WhatsApp button on desktop.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<?php submit_button(); ?>
		</form>

		<?php
		// -----------------------------------------------------------------------
		// Shortcode Builder (client-side only — not inside the settings form)
		// -----------------------------------------------------------------------
		$sc_agents      = OCWAHELLO_Agents::get_active();
		$sc_saved_text  = esc_attr( $this->settings->get( 'shortcode_text_button' ) );
		$sc_saved_msg   = esc_textarea( $this->settings->get( 'shortcode_message' ) );
		$sc_saved_tgt   = $this->settings->get( 'shortcode_target' );
		?>
		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Shortcode Builder', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Build a customised shortcode for any spot on your site. Each attribute overrides the global default for that instance only. Copy the generated shortcode and paste it into any post, page, or widget.', 'oneclick-whatsapp-hello' ); ?></p>

		<div class="ocwahello-sc-builder">

			<!-- Left column: configuration fields -->
			<div class="ocwahello-sc-config">

				<?php if ( ! empty( $sc_agents ) ) : ?>
				<div class="ocwahello-sc-field">
					<label class="ocwahello-sc-label" for="sb-agent"><?php esc_html_e( 'Agent', 'oneclick-whatsapp-hello' ); ?></label>
					<select id="sb-agent" class="ocwahello-select" style="width:100%!important">
						<option value=""><?php esc_html_e( '— Use global default —', 'oneclick-whatsapp-hello' ); ?></option>
						<?php foreach ( $sc_agents as $i => $ag ) : ?>
							<option value="<?php echo esc_attr( $i + 1 ); ?>"><?php echo esc_html( ( $ag['name'] ?: __( 'Agent', 'oneclick-whatsapp-hello' ) ) . ( $ag['role'] ? ' — ' . $ag['role'] : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Select an agent to link directly to their WhatsApp. Phone and GDPR are ignored when an agent is chosen.', 'oneclick-whatsapp-hello' ); ?></p>
				</div>
				<?php endif; ?>

				<div class="ocwahello-sc-field" id="sb-phone-row">
					<label class="ocwahello-sc-label" for="sb-phone"><?php esc_html_e( 'Phone Override', 'oneclick-whatsapp-hello' ); ?></label>
					<input type="text" id="sb-phone" class="ocwahello-input" style="width:100%!important" inputmode="numeric"
					       placeholder="<?php esc_attr_e( 'e.g. 6281234567890 — leave blank to use default', 'oneclick-whatsapp-hello' ); ?>">
					<p class="description"><?php esc_html_e( 'Overrides the global default number for this shortcode only. Include country code.', 'oneclick-whatsapp-hello' ); ?></p>
				</div>

				<div class="ocwahello-sc-field">
					<label class="ocwahello-sc-label" for="sb-text"><?php esc_html_e( 'Button Text', 'oneclick-whatsapp-hello' ); ?></label>
					<input type="text" id="sb-text" class="ocwahello-input" style="width:100%!important"
					       value="<?php echo $sc_saved_text; ?>"
					       placeholder="<?php esc_attr_e( 'e.g. Chat on WhatsApp', 'oneclick-whatsapp-hello' ); ?>">
				</div>

				<div class="ocwahello-sc-field">
					<label class="ocwahello-sc-label" for="sb-message"><?php esc_html_e( 'Pre-filled Message', 'oneclick-whatsapp-hello' ); ?></label>
					<textarea id="sb-message" class="ocwahello-textarea" style="width:100%!important" rows="3"
					          placeholder="<?php esc_attr_e( 'e.g. Hello, I need help with…', 'oneclick-whatsapp-hello' ); ?>"><?php echo $sc_saved_msg; ?></textarea>
				</div>

				<div class="ocwahello-sc-field">
					<label class="ocwahello-sc-label"><?php esc_html_e( 'Options', 'oneclick-whatsapp-hello' ); ?></label>
					<div style="display:flex;flex-direction:column;gap:6px;padding-top:4px">
						<label style="display:flex;align-items:center;gap:6px;font-size:13px">
							<input type="checkbox" id="sb-icon" checked>
							<?php esc_html_e( 'Show WhatsApp icon', 'oneclick-whatsapp-hello' ); ?>
						</label>
						<label style="display:flex;align-items:center;gap:6px;font-size:13px">
							<input type="checkbox" id="sb-newtab" <?php checked( '_blank', $sc_saved_tgt ); ?>>
							<?php esc_html_e( 'Open in new tab', 'oneclick-whatsapp-hello' ); ?>
						</label>
					</div>
				</div>

				<!-- Generated shortcode output -->
				<div class="ocwahello-sc-output-wrap">
					<label class="ocwahello-sc-label" for="sb-shortcode"><?php esc_html_e( 'Generated Shortcode', 'oneclick-whatsapp-hello' ); ?></label>
					<div class="ocwahello-sc-code-wrap">
						<input type="text" id="sb-shortcode" class="ocwahello-sc-code" readonly>
						<button type="button" id="sb-copy-btn" class="button button-secondary"><?php esc_html_e( 'Copy', 'oneclick-whatsapp-hello' ); ?></button>
					</div>
					<p class="description" id="sb-copy-notice" style="display:none;color:#46b450"><?php esc_html_e( 'Copied!', 'oneclick-whatsapp-hello' ); ?></p>
				</div>

			</div><!-- /.ocwahello-sc-config -->

			<!-- Right column: visual preview -->
			<div class="ocwahello-sc-preview">
				<p class="ocwahello-sc-preview-label"><?php esc_html_e( 'Button Preview', 'oneclick-whatsapp-hello' ); ?></p>
				<div class="ocwahello-sc-preview-area" id="sb-preview-area">
					<!-- Rendered by JS -->
				</div>
				<hr style="margin:16px 0">
				<p class="ocwahello-sc-presets-label"><?php esc_html_e( 'Quick Presets', 'oneclick-whatsapp-hello' ); ?></p>
				<div class="ocwahello-sc-presets">
					<button type="button" class="button ocwahello-preset-btn" data-preset="icon-only"><?php esc_html_e( 'Icon only', 'oneclick-whatsapp-hello' ); ?></button>
					<button type="button" class="button ocwahello-preset-btn" data-preset="text-icon"><?php esc_html_e( 'Icon + Text', 'oneclick-whatsapp-hello' ); ?></button>
					<button type="button" class="button ocwahello-preset-btn" data-preset="text-only"><?php esc_html_e( 'Text only', 'oneclick-whatsapp-hello' ); ?></button>
				</div>
			</div><!-- /.ocwahello-sc-preview -->

		</div><!-- /.ocwahello-sc-builder -->

		<?php $this->render_variable_reference(); ?>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Floating Button
	// -----------------------------------------------------------------------

	/** Render the Floating Button settings tab (includes Chat Teaser section). */
	private function render_tab_floating_button() {
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="floating_button">
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Floating Button', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Enable or disable a floating WhatsApp button on all your pages.', 'oneclick-whatsapp-hello' ); ?></p>

			<?php
			$active_agents = OCWAHELLO_Agents::get_active();
			$agent_count   = count( $active_agents );
			if ( $agent_count > 0 ) :
				$agents_url = admin_url( 'admin.php?page=whatsapp-hello&tab=agents' );
				?>
				<div class="notice notice-info inline" style="margin:0 0 16px">
					<p>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: 1: number of active agents, 2: opening <a> tag to Agents tab, 3: closing </a> tag */
								_n(
									'<strong>Agents override notice:</strong> You have %1$s active agent configured under the %2$sAgents tab%3$s. The floating button will use that agent\'s individual WhatsApp number and message — the WhatsApp number from the Button &amp; Shortcode tab and the Custom Message below are ignored.',
									'<strong>Agents override notice:</strong> You have %1$s active agents configured under the %2$sAgents tab%3$s. The floating button will use each agent\'s individual WhatsApp number and message — the WhatsApp number from the Button &amp; Shortcode tab and the Custom Message below act only as a fallback for agents without a custom message set.',
									$agent_count,
									'oneclick-whatsapp-hello'
								),
								'<strong>' . $agent_count . '</strong>',
								'<a href="' . esc_url( $agents_url ) . '">',
								'</a>'
							),
							array( 'strong' => array(), 'a' => array( 'href' => array() ) )
						);
						?>
					</p>
				</div>
			<?php else : ?>
				<div class="notice notice-warning inline" style="margin:0 0 16px">
					<p>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: 1: opening <a> tag to Agents tab, 2: closing </a> tag */
								__( 'The floating button uses the <strong>Default WhatsApp Number</strong> from the Button &amp; Shortcode tab. To route conversations to specific team members, %1$sadd agents%2$s — each agent can have their own number and message.', 'oneclick-whatsapp-hello' ),
								'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=agents' ) ) . '">',
								'</a>'
							),
							array( 'strong' => array(), 'a' => array( 'href' => array() ) )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="wa_hello_floating_button"><strong><?php esc_html_e( 'Display Floating Button?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_floating_button" name="wa_hello_floating_button" value="yes"
						       <?php checked( $this->settings->get( 'floating_button' ), 'yes' ); ?>>
						<label for="wa_hello_floating_button"><?php esc_html_e( 'This will show the floating WhatsApp button.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Floating Button Position', 'oneclick-whatsapp-hello' ); ?></th>
					<td>
						<label><input type="radio" name="wa_hello_floating_button_position" value="left"
						              <?php checked( $this->settings->get( 'floating_button_position', 'right' ), 'left' ); ?>>
							<?php esc_html_e( 'Left', 'oneclick-whatsapp-hello' ); ?>
						</label>&nbsp;&nbsp;
						<label><input type="radio" name="wa_hello_floating_button_position" value="right"
						              <?php checked( $this->settings->get( 'floating_button_position', 'right' ), 'right' ); ?>>
							<?php esc_html_e( 'Right', 'oneclick-whatsapp-hello' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_floating_message"><strong><?php esc_html_e( 'Custom Message', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<?php $this->render_variable_picker( 'wa_hello_floating_message' ); ?>
						<textarea id="wa_hello_floating_message" name="wa_hello_floating_message" class="ocwahello-textarea" rows="4"
						          placeholder="<?php esc_attr_e( 'e.g. Hello, I need to know more about', 'oneclick-whatsapp-hello' ); ?>"><?php echo esc_textarea( $this->settings->get( 'floating_message' ) ); ?></textarea>
						<p class="description ocwahello-floating-button-description">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: 1: opening <a> tag to Agents tab, 2: closing </a> tag */
									__( 'Used when no agents are configured. When agents are active, each agent\'s own message takes priority — this acts as a <strong>fallback</strong> for agents that have not set a custom message. <br> <strong>%1$sManage agents &rarr;%2$s</strong>', 'oneclick-whatsapp-hello' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=agents' ) ) . '">',
									'</a>'
								),
								array( 'strong' => array(), 'br' => array(), 'a' => array( 'href' => array() ) )
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_floating_tooltip_enable"><strong><?php esc_html_e( 'Display Tooltip?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_floating_tooltip_enable" name="wa_hello_floating_tooltip_enable" value="yes"
						       <?php checked( $this->settings->get( 'floating_tooltip_enable' ), 'yes' ); ?>>
						<label for="wa_hello_floating_tooltip_enable"><?php esc_html_e( 'Show a custom tooltip next to the button.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_floating_tooltip"><strong><?php esc_html_e( 'Button Tooltip', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="wa_hello_floating_tooltip" name="wa_hello_floating_tooltip" class="ocwahello-input"
						       value="<?php echo esc_attr( $this->settings->get( 'floating_tooltip' ) ); ?>"
						       placeholder="<?php esc_attr_e( "e.g. Let's Chat", 'oneclick-whatsapp-hello' ); ?>">
						<p class="description"><?php esc_html_e( 'Keep it short and sweet.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_floating_hide_mobile"><strong><?php esc_html_e( 'Hide Floating Button on Mobile?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_floating_hide_mobile" name="wa_hello_floating_hide_mobile" value="yes"
						       <?php checked( $this->settings->get( 'floating_hide_mobile' ), 'yes' ); ?>>
						<label for="wa_hello_floating_hide_mobile"><?php esc_html_e( 'This will hide the floating button on mobile devices.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wa_hello_floating_target"><strong><?php esc_html_e( 'Open in New Tab?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="wa_hello_floating_target" name="wa_hello_floating_target" value="_blank"
						       <?php checked( $this->settings->get( 'floating_target' ), '_blank' ); ?>>
						<label for="wa_hello_floating_target"><?php esc_html_e( 'Yes, open in new tab', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<?php submit_button(); ?>
		</form>

		<?php /* ---- Chat Teaser section — only meaningful when floating button is enabled ---- */ ?>
		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Chat Teaser Bubble', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Show a speech bubble above the floating button to attract attention and invite visitors to chat.', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="chat_teaser">
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_enable"><strong><?php esc_html_e( 'Enable Chat Teaser', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_teaser_enable" name="ocwahello_teaser_enable" value="yes" <?php checked( $this->settings->get( 'teaser_enable' ), 'yes' ); ?>>
						<label for="ocwahello_teaser_enable"><?php esc_html_e( 'Show the chat teaser bubble above the floating button.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_message"><strong><?php esc_html_e( 'Teaser Message', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="ocwahello_teaser_message" name="ocwahello_teaser_message" class="ocwahello-input"
						       value="<?php echo esc_attr( $this->settings->get( 'teaser_message' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. Hi! Got a question? Chat with us 👋', 'oneclick-whatsapp-hello' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Trigger', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php foreach ( array(
							'immediate' => __( 'Immediately on page load', 'oneclick-whatsapp-hello' ),
							'time'      => __( 'After a time delay (seconds)', 'oneclick-whatsapp-hello' ),
							'scroll'    => __( 'After scroll depth (%)', 'oneclick-whatsapp-hello' ),
						) as $v => $l ) : ?>
							<label style="display:block;margin-bottom:4px">
								<input type="radio" name="ocwahello_teaser_trigger" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'teaser_trigger' ), $v ); ?>>
								<?php echo esc_html( $l ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_delay"><strong><?php esc_html_e( 'Delay Value', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="number" id="ocwahello_teaser_delay" name="ocwahello_teaser_delay" min="1" class="small-text"
						       value="<?php echo esc_attr( $this->settings->get( 'teaser_delay' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Seconds (for time trigger) or scroll percentage 1–100 (for scroll trigger).', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_cookie_days"><strong><?php esc_html_e( 'Re-show After (days)', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="number" id="ocwahello_teaser_cookie_days" name="ocwahello_teaser_cookie_days" min="1" class="small-text"
						       value="<?php echo esc_attr( $this->settings->get( 'teaser_cookie_days' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Days before the teaser re-appears after a visitor dismisses it.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_mobile"><strong><?php esc_html_e( 'Show on Mobile?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_teaser_mobile" name="ocwahello_teaser_mobile" value="yes" <?php checked( $this->settings->get( 'teaser_mobile', 'yes' ), 'yes' ); ?>>
						<label for="ocwahello_teaser_mobile"><?php esc_html_e( 'Show the teaser bubble on mobile devices.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_teaser_typing"><strong><?php esc_html_e( 'Typing Animation', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_teaser_typing" name="ocwahello_teaser_typing" value="yes" <?php checked( $this->settings->get( 'teaser_typing' ), 'yes' ); ?>>
						<label for="ocwahello_teaser_typing"><?php esc_html_e( 'Show animated typing dots for 1.8 seconds before the message appears.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<?php submit_button( esc_html__( 'Save Chat Teaser Settings', 'oneclick-whatsapp-hello' ) ); ?>
		</form>

		<hr>
		<?php /* ---- Style Templates section ---- */ ?>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Style Templates', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Choose a visual style for the floating button and the agent popup (multi-agent mode).', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="style_templates">

			<h3><?php esc_html_e( 'Floating Button Style', 'oneclick-whatsapp-hello' ); ?></h3>
			<?php $current_btn_style = $this->settings->get( 'floating_button_style', 'circle' ); ?>
			<div class="ocwahello-style-picker">

				<label class="ocwahello-style-card<?php echo ( 'circle' === $current_btn_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_floating_button_style" value="circle" <?php checked( $current_btn_style, 'circle' ); ?>>
					<div class="ocwahello-preview-btn ocwahello-preview-btn--circle">
						<div class="ocwahello-preview-btn__icon"></div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Circle', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

				<label class="ocwahello-style-card<?php echo ( 'pill' === $current_btn_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_floating_button_style" value="pill" <?php checked( $current_btn_style, 'pill' ); ?>>
					<div class="ocwahello-preview-btn ocwahello-preview-btn--pill">
						<div class="ocwahello-preview-btn__icon"></div>
						<div class="ocwahello-preview-btn__text"></div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Pill', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

				<label class="ocwahello-style-card<?php echo ( 'square' === $current_btn_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_floating_button_style" value="square" <?php checked( $current_btn_style, 'square' ); ?>>
					<div class="ocwahello-preview-btn ocwahello-preview-btn--square">
						<div class="ocwahello-preview-btn__icon"></div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Square', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

			</div>
			<p class="description" id="ocwahello-pill-tooltip-note" style="<?php echo ( 'pill' !== $current_btn_style ) ? 'display:none' : ''; ?>">
				<?php esc_html_e( 'Note: Button Tooltip is automatically disabled in Pill style — the label text already serves that purpose.', 'oneclick-whatsapp-hello' ); ?>
			</p>

			<table class="form-table" role="presentation"><tbody>
				<tr id="ocwahello-btn-label-row" style="<?php echo ( 'pill' !== $current_btn_style ) ? 'display:none' : ''; ?>">
					<th scope="row"><label for="ocwahello_floating_button_label"><strong><?php esc_html_e( 'Button Label Text', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="ocwahello_floating_button_label" name="ocwahello_floating_button_label"
						       class="ocwahello-input"
						       value="<?php echo esc_attr( $this->settings->get( 'floating_button_label', 'Chat with us' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. Chat with us', 'oneclick-whatsapp-hello' ); ?>">
						<p class="description"><?php esc_html_e( 'Shown next to the icon in Pill style.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
			</tbody></table>

			<h3><?php esc_html_e( 'Agent Popup Style', 'oneclick-whatsapp-hello' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Applies when the multi-agent popup is used.', 'oneclick-whatsapp-hello' ); ?></p>
			<?php $current_popup_style = $this->settings->get( 'popup_style', 'classic' ); ?>
			<div class="ocwahello-style-picker" style="margin-top:12px">

				<label class="ocwahello-style-card<?php echo ( 'classic' === $current_popup_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_popup_style" value="classic" <?php checked( $current_popup_style, 'classic' ); ?>>
					<div class="ocwahello-preview-popup ocwahello-preview-popup--classic">
						<div class="ocwahello-preview-popup__header"></div>
						<div class="ocwahello-preview-popup__body">
							<div class="ocwahello-preview-popup__row"></div>
							<div class="ocwahello-preview-popup__row"></div>
						</div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Classic', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

				<label class="ocwahello-style-card<?php echo ( 'minimal' === $current_popup_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_popup_style" value="minimal" <?php checked( $current_popup_style, 'minimal' ); ?>>
					<div class="ocwahello-preview-popup ocwahello-preview-popup--minimal">
						<div class="ocwahello-preview-popup__header"></div>
						<div class="ocwahello-preview-popup__body">
							<div class="ocwahello-preview-popup__row"></div>
							<div class="ocwahello-preview-popup__row"></div>
						</div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Minimal', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

				<label class="ocwahello-style-card<?php echo ( 'dark' === $current_popup_style ) ? ' is-selected' : ''; ?>">
					<input type="radio" name="ocwahello_popup_style" value="dark" <?php checked( $current_popup_style, 'dark' ); ?>>
					<div class="ocwahello-preview-popup ocwahello-preview-popup--dark">
						<div class="ocwahello-preview-popup__header"></div>
						<div class="ocwahello-preview-popup__body">
							<div class="ocwahello-preview-popup__row"></div>
							<div class="ocwahello-preview-popup__row"></div>
						</div>
					</div>
					<span class="ocwahello-style-label"><?php esc_html_e( 'Dark', 'oneclick-whatsapp-hello' ); ?></span>
				</label>

			</div>

			<hr>
			<?php submit_button( esc_html__( 'Save Style Settings', 'oneclick-whatsapp-hello' ) ); ?>
		</form>

		<hr>
		<h3><?php esc_html_e( 'Preview & Testing', 'oneclick-whatsapp-hello' ); ?></h3>
		<p><?php esc_html_e( 'If the teaser is not showing, your browser may have a dismissal cookie stored. Click the button below to clear it and see the teaser again.', 'oneclick-whatsapp-hello' ); ?></p>
		<button type="button" class="button" id="ocwahello-clear-teaser-cookie">
			<?php esc_html_e( 'Clear Teaser Cookie (Reset Preview)', 'oneclick-whatsapp-hello' ); ?>
		</button>
		<span id="ocwahello-cookie-cleared" style="display:none;margin-left:10px;color:#25d366;font-weight:600">
			<?php esc_html_e( '✓ Cookie cleared — reload the frontend to see the teaser.', 'oneclick-whatsapp-hello' ); ?>
		</span>

		<?php $this->render_variable_reference(); ?>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Support
	// -----------------------------------------------------------------------

	/** Render the Support tab. */
	private function render_tab_support() {
		?>
		<div class="ocwahello-about-wrap">
			<div class="ocwahello-about-description">
				<h4><?php printf( /* translators: %s: plugin name */ esc_html__( '%s is Waiting for Your Feedback', 'oneclick-whatsapp-hello' ), '<strong>OneClick WP Hello</strong>' ); ?></h4>
				<p><?php printf(
					/* translators: 1: plugin name, 2: open a, 3: close a */
					esc_html__( '%1$s is open source. Show some love by %2$sleaving a review%3$s.', 'oneclick-whatsapp-hello' ),
					'<strong>OneClick WP Hello</strong>',
					'<a href="' . esc_url( 'https://wordpress.org/support/plugin/oneclick-whatsapp-hello/reviews/?rate=5#new-post' ) . '" target="_blank" rel="noopener noreferrer"><strong>',
					'</strong></a>'
				); ?></p>
			</div>
			<table class="ocwahello-support-table">
				<tr><th><?php esc_html_e( 'Author:', 'oneclick-whatsapp-hello' ); ?></th><td>Walter Pinem</td></tr>
				<tr><th><?php esc_html_e( 'Website:', 'oneclick-whatsapp-hello' ); ?></th>
				    <td>
				    	<a href="<?php echo esc_url( ocwahello_url( 'https://walterpinem.me/' ) ); ?>" target="_blank" rel="noopener noreferrer">walterpinem.me</a><br>
				        <a href="<?php echo esc_url( ocwahello_url( 'https://walterpinem.com/' ) ); ?>" target="_blank" rel="noopener noreferrer">walterpinem.com</a><br>
						<a href="<?php echo esc_url( ocwahello_url( 'https://www.onlinestorekit.com/' ) ); ?>" target="_blank" rel="noopener noreferrer">Online Store Kit</a><br>
						<a href="<?php echo esc_url( ocwahello_url( 'https://walterpinem.me/projects/tools/' ) ); ?>" target="_blank" rel="noopener noreferrer">100+ Free Online Tools</a>
				    </td>			
				</tr>
				<tr><th><?php esc_html_e( 'Email:', 'oneclick-whatsapp-hello' ); ?></th>
				    <td><a href="mailto:hello@walterpinem.me">hello@walterpinem.me</a></td></tr>
				<tr><th><?php esc_html_e( 'More:', 'oneclick-whatsapp-hello' ); ?></th>
				    <td>
				    	<a href="<?php echo esc_url( ocwahello_url( 'https://walterpinem.me/projects/contact/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support & Feature Request', 'oneclick-whatsapp-hello' ); ?></a><br>
				        <a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/oneclick-whatsapp-hello/reviews/?rate=5#new-post' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a Review', 'oneclick-whatsapp-hello' ); ?></a>
				    </td>
				</tr>
			</table>
			<hr>
			<?php echo ocwahello_donate_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php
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
		$pages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title' ) );
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" class="ocwahello-select regular-text">';
		echo '<option value="">' . esc_html__( '— Select a page —', 'oneclick-whatsapp-hello' ) . '</option>';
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

	/**
	 * Render the donate button footer section.
	 * Called at the bottom of every settings tab.
	 */
	private function render_donate_footer() {
		echo '<hr>';
		echo ocwahello_donate_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** Render the Share Button settings tab. */
	private function render_tab_share_button() {
		// Get all registered public post types for the checkboxes.
		$post_types    = get_post_types( array( 'public' => true ), 'objects' );
		$saved_types   = $this->settings->get( 'share_post_types' );
		if ( ! is_array( $saved_types ) ) {
			$saved_types = array( 'post' );
		}
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="share_button">
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'WhatsApp Share Button', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Let your readers share your content directly to WhatsApp. Use the shortcode [wa-hello-share] for manual placement, or enable auto-injection below.', 'oneclick-whatsapp-hello' ); ?></p>

			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_share_button_enable"><strong><?php esc_html_e( 'Enable Share Button', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_share_button_enable" name="ocwahello_share_button_enable" value="yes"
						       <?php checked( $this->settings->get( 'share_button_enable' ), 'yes' ); ?>>
						<label for="ocwahello_share_button_enable"><?php esc_html_e( 'Enable the WhatsApp Share Button.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_button_text"><strong><?php esc_html_e( 'Button Label', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="ocwahello_share_button_text" name="ocwahello_share_button_text" class="ocwahello-input"
						       value="<?php echo esc_attr( $this->settings->get( 'share_button_text' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. Share on WhatsApp', 'oneclick-whatsapp-hello' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_message_template"><strong><?php esc_html_e( 'Share Message Template', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<?php $this->render_variable_picker( 'ocwahello_share_message_template' ); ?>
						<textarea id="ocwahello_share_message_template" name="ocwahello_share_message_template" class="ocwahello-textarea" rows="3"
						          placeholder="<?php esc_attr_e( '{page_title} - {page_url}', 'oneclick-whatsapp-hello' ); ?>"><?php echo esc_textarea( $this->settings->get( 'share_message_template' ) ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Auto-Inject Placement', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$placement_options = array(
							'manual' => esc_html__( 'Manual only (use shortcode [wa-hello-share])', 'oneclick-whatsapp-hello' ),
							'above'  => esc_html__( 'Above post content', 'oneclick-whatsapp-hello' ),
							'below'  => esc_html__( 'Below post content', 'oneclick-whatsapp-hello' ),
							'both'   => esc_html__( 'Above and below post content', 'oneclick-whatsapp-hello' ),
						);
						$saved_placement = $this->settings->get( 'share_placement' );
						foreach ( $placement_options as $val => $label ) :
							?>
							<label style="display:block;margin-bottom:4px;">
								<input type="radio" name="ocwahello_share_placement" value="<?php echo esc_attr( $val ); ?>"
								       <?php checked( $saved_placement, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Show On Post Types', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php foreach ( $post_types as $pt ) : ?>
							<label style="display:block;margin-bottom:4px;">
								<input type="checkbox" name="ocwahello_share_post_types[]"
								       value="<?php echo esc_attr( $pt->name ); ?>"
								       <?php checked( in_array( $pt->name, $saved_types, true ) ); ?>>
								<?php echo esc_html( $pt->label ); ?>
								<code style="font-size:11px;opacity:.7;"><?php echo esc_html( $pt->name ); ?></code>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Select which post types the share button should appear on when auto-injected.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Device Visibility', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$device_options = array(
							'all'          => esc_html__( 'All devices', 'oneclick-whatsapp-hello' ),
							'mobile_only'  => esc_html__( 'Mobile only', 'oneclick-whatsapp-hello' ),
							'desktop_only' => esc_html__( 'Desktop only', 'oneclick-whatsapp-hello' ),
						);
						$saved_device = $this->settings->get( 'share_device_visibility' );
						foreach ( $device_options as $val => $label ) :
							?>
							<label style="display:inline-block;margin-right:16px;">
								<input type="radio" name="ocwahello_share_device_visibility" value="<?php echo esc_attr( $val ); ?>"
								       <?php checked( $saved_device, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_target"><strong><?php esc_html_e( 'Open in New Tab?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_share_target" name="ocwahello_share_target" value="_blank"
						       <?php checked( $this->settings->get( 'share_target' ), '_blank' ); ?>>
						<label for="ocwahello_share_target"><?php esc_html_e( 'Yes, open in new tab (recommended)', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Button Alignment', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$saved_share_align = $this->settings->get( 'share_align', '' );
						$share_align_options = array(
							''       => __( 'Default (inherit)', 'oneclick-whatsapp-hello' ),
							'left'   => __( 'Left', 'oneclick-whatsapp-hello' ),
							'center' => __( 'Center', 'oneclick-whatsapp-hello' ),
							'right'  => __( 'Right', 'oneclick-whatsapp-hello' ),
						);
						foreach ( $share_align_options as $val => $label ) :
							?>
							<label style="margin-right:16px">
								<input type="radio" name="ocwahello_share_align" value="<?php echo esc_attr( $val ); ?>"
								       <?php checked( $saved_share_align, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Controls the horizontal alignment of the share button. Override per-instance with [wa-hello-share align="center"].', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label><strong><?php esc_html_e( 'Copy Shortcode', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="text" class="ocwahello-shortcode-copy" readonly value="[wa-hello-share]" onclick="this.select();"></td>
				</tr>
			</tbody></table>

			<hr>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Dynamic Message Variables', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'When enabled, variables like {page_title} and {page_url} in any message field are automatically replaced with the actual page values when a visitor clicks the button.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_variables_enable"><strong><?php esc_html_e( 'Enable Dynamic Variables', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_variables_enable" name="ocwahello_variables_enable" value="yes"
						       <?php checked( $this->settings->get( 'variables_enable' ), 'yes' ); ?>>
						<label for="ocwahello_variables_enable"><?php esc_html_e( 'Enable variable substitution in message fields.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<?php submit_button(); ?>
		</form>

		<?php $this->render_variable_reference(); ?>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Agents
	// -----------------------------------------------------------------------

	/** Render the Agents settings tab. */
	private function render_tab_agents() {
		// Handle save via custom POST action (agents are an array, not individual options).
		if ( isset( $_POST['ocwahello_agents_nonce'] ) &&
		     wp_verify_nonce( sanitize_key( $_POST['ocwahello_agents_nonce'] ), 'ocwahello_save_agents' ) &&
		     current_user_can( 'manage_options' ) ) {

			$raw_agents = isset( $_POST['ocwahello_agents'] ) && is_array( $_POST['ocwahello_agents'] )
				? $_POST['ocwahello_agents'] // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				: array();

			$clean = array();
			foreach ( $raw_agents as $raw ) {
				if ( is_array( $raw ) ) {
					$agent = OCWAHELLO_Agents::sanitize_agent( $raw );
					// Skip completely empty rows.
					if ( '' !== $agent['name'] || '' !== $agent['phone'] ) {
						$clean[] = $agent;
					}
				}
			}
			OCWAHELLO_Agents::save_all( $clean );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Agents saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}

		$agents = OCWAHELLO_Agents::get_all();
		// Always show at least one empty row.
		if ( empty( $agents ) ) {
			$agents = array( array( 'name' => '', 'role' => '', 'phone' => '', 'message' => '', 'avatar' => 0, 'active' => 'yes' ) );
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_save_agents', 'ocwahello_agents_nonce' ); ?>

			<h2 class="ocwahello-section-title"><?php esc_html_e( 'WhatsApp Agents / Contacts', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Add multiple WhatsApp contacts. When more than one agent is active, clicking the floating button opens a selection popup. With a single active agent, the button links directly to that agent.', 'oneclick-whatsapp-hello' ); ?></p>
			<p><?php printf( /* translators: %s: shortcode example */ esc_html__( 'Use %s to target a specific agent in a shortcode. Drag &#9776; to reorder.', 'oneclick-whatsapp-hello' ), '<code>[wa-hello agent="1"]</code>' ); ?></p>

			<?php
			$day_labels = array(
				'mon' => array( 'Mon', 'M' ), 'tue' => array( 'Tue', 'T' ),
				'wed' => array( 'Wed', 'W' ), 'thu' => array( 'Thu', 'T' ),
				'fri' => array( 'Fri', 'F' ), 'sat' => array( 'Sat', 'S' ),
				'sun' => array( 'Sun', 'S' ),
			);
			?>

			<div id="ocwahello-agents-list">
			<?php foreach ( $agents as $i => $agent ) :
				$avatar_id   = absint( $agent['avatar'] ?? 0 );
				$avatar_url  = $avatar_id ? wp_get_attachment_image_url( $avatar_id, array( 48, 48 ) ) : '';
				$has_avatar  = ! empty( $avatar_url );
				$shift_en    = ( 'yes' === ( $agent['shift_enable'] ?? '' ) );
				$shift_days  = is_array( $agent['shift_days'] ?? null ) ? $agent['shift_days'] : array();
				$shift_open  = $agent['shift_open']  ?? '09:00';
				$shift_close = $agent['shift_close'] ?? '17:00';
				$is_new      = ( '' === trim( $agent['name'] ) && '' === trim( $agent['phone'] ?? '' ) );
			?>
			<div class="ocwahello-agent-card<?php echo $is_new ? ' is-open' : ''; ?>">
				<div class="ocwahello-agent-card-header">
					<span class="ocwahello-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'oneclick-whatsapp-hello' ); ?>">&#9776;</span>
					<span class="ocwahello-agent-num"><?php echo esc_html( $i + 1 ); ?></span>

					<div class="ocwahello-agent-avatar-wrap">
						<?php if ( $has_avatar ) : ?>
							<img class="ocwahello-agent-avatar-preview" src="<?php echo esc_url( $avatar_url ); ?>" alt="" width="40" height="40">
							<span class="ocwahello-no-avatar" style="display:none">?</span>
						<?php else : ?>
							<img class="ocwahello-agent-avatar-preview" src="" alt="" width="40" height="40" style="display:none">
							<span class="ocwahello-no-avatar">?</span>
						<?php endif; ?>
						<input type="hidden" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][avatar]"
						       value="<?php echo esc_attr( $avatar_id ); ?>" class="ocwahello-agent-avatar-id">
					</div>

					<div class="ocwahello-agent-header-info">
						<input type="text" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][name]"
						       value="<?php echo esc_attr( $agent['name'] ); ?>"
						       placeholder="<?php esc_attr_e( 'Name / Display name', 'oneclick-whatsapp-hello' ); ?>"
						       class="ocwahello-agent-name-input">
						<input type="text" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][role]"
						       value="<?php echo esc_attr( $agent['role'] ); ?>"
						       placeholder="<?php esc_attr_e( 'Role / Title (optional)', 'oneclick-whatsapp-hello' ); ?>"
						       class="ocwahello-agent-role-input">
					</div>

					<div class="ocwahello-agent-header-controls">
						<label class="ocwahello-active-label">
							<input type="checkbox" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][active]"
							       value="yes" <?php checked( $agent['active'] ?? '', 'yes' ); ?>>
							<?php esc_html_e( 'Active', 'oneclick-whatsapp-hello' ); ?>
						</label>
						<button type="button" class="ocwahello-card-toggle"
						        aria-expanded="<?php echo $is_new ? 'true' : 'false'; ?>"
						        aria-label="<?php esc_attr_e( 'Toggle details', 'oneclick-whatsapp-hello' ); ?>">
							<?php echo $is_new ? '&#9650;' : '&#9660;'; ?>
						</button>
						<button type="button" class="button ocwahello-remove-agent"
						        aria-label="<?php esc_attr_e( 'Remove agent', 'oneclick-whatsapp-hello' ); ?>">&times;</button>
					</div>
				</div><!-- .ocwahello-agent-card-header -->

				<div class="ocwahello-agent-card-body" style="<?php echo $is_new ? '' : 'display:none'; ?>">
					<div class="ocwahello-field-group">
						<span class="ocwahello-field-label"><?php esc_html_e( 'Avatar', 'oneclick-whatsapp-hello' ); ?></span>
						<div class="ocwahello-avatar-controls">
							<button type="button" class="button button-small ocwahello-choose-avatar">
								<?php esc_html_e( 'Choose image', 'oneclick-whatsapp-hello' ); ?>
							</button>
							<a href="#" class="ocwahello-remove-avatar" onclick="return false;"
							   style="color:#b32d2e;font-size:12px;<?php echo $has_avatar ? '' : 'display:none;'; ?>">
								<?php esc_html_e( 'Remove', 'oneclick-whatsapp-hello' ); ?>
							</a>
						</div>
					</div>

					<div class="ocwahello-field-group">
						<label class="ocwahello-field-label"><?php esc_html_e( 'Phone', 'oneclick-whatsapp-hello' ); ?></label>
						<input type="text" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][phone]"
						       value="<?php echo esc_attr( $agent['phone'] ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. 6281234567890 (with country code)', 'oneclick-whatsapp-hello' ); ?>"
						       inputmode="numeric">
					</div>

					<div class="ocwahello-field-group">
						<label class="ocwahello-field-label"><?php esc_html_e( 'Custom Message', 'oneclick-whatsapp-hello' ); ?></label>
						<div>
							<?php
							$agent_msg_id = 'ocwahello-agent-msg-' . $i;
							$this->render_variable_picker( $agent_msg_id );
							?>
							<input type="text" id="<?php echo esc_attr( $agent_msg_id ); ?>"
							       name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][message]"
							       value="<?php echo esc_attr( $agent['message'] ); ?>"
							       style="width:100%;box-sizing:border-box"
							       placeholder="<?php esc_attr_e( 'Optional — overrides the global floating button message', 'oneclick-whatsapp-hello' ); ?>">
						</div>
					</div>

					<div class="ocwahello-field-group">
						<span class="ocwahello-field-label"><?php esc_html_e( 'Shift Hours', 'oneclick-whatsapp-hello' ); ?></span>
						<div>
							<label style="font-size:13px">
								<input type="checkbox" class="ocwahello-shift-toggle"
								       name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][shift_enable]"
								       value="yes" <?php checked( $shift_en ); ?>>
								<?php esc_html_e( 'Restrict this agent to specific hours', 'oneclick-whatsapp-hello' ); ?>
							</label>
							<div class="ocwahello-shift-fields" style="<?php echo $shift_en ? '' : 'display:none'; ?>">
								<div class="ocwahello-shift-day-grid">
									<?php foreach ( $day_labels as $dk => list( $full, $abbr ) ) : ?>
									<label class="ocwahello-shift-day-label" title="<?php echo esc_attr( $full ); ?>">
										<span><?php echo esc_html( $abbr ); ?></span>
										<input type="checkbox"
										       name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][shift_days][]"
										       value="<?php echo esc_attr( $dk ); ?>"
										       <?php checked( in_array( $dk, $shift_days, true ) ); ?>>
									</label>
									<?php endforeach; ?>
								</div>
								<div class="ocwahello-shift-time-row">
									<input type="time" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][shift_open]"
									       value="<?php echo esc_attr( $shift_open ); ?>">
									<span>&#8211;</span>
									<input type="time" name="ocwahello_agents[<?php echo esc_attr( $i ); ?>][shift_close]"
									       value="<?php echo esc_attr( $shift_close ); ?>">
								</div>
							</div>
						</div>
					</div>
				</div><!-- .ocwahello-agent-card-body -->
			</div><!-- .ocwahello-agent-card -->
			<?php endforeach; ?>
			</div><!-- #ocwahello-agents-list -->

			<p style="margin-top:8px">
				<button type="button" class="button" id="ocwahello-add-agent">
					+ <?php esc_html_e( 'Add Agent', 'oneclick-whatsapp-hello' ); ?>
				</button>
			</p>
			<hr>
			<?php submit_button( esc_html__( 'Save Agents', 'oneclick-whatsapp-hello' ) ); ?>
		</form>

		<?php /* Card template used by "Add Agent" JS — INDEX is replaced with real index */ ?>
		<template id="ocwahello-agent-card-tpl">
			<div class="ocwahello-agent-card is-open">
				<div class="ocwahello-agent-card-header">
					<span class="ocwahello-drag-handle">&#9776;</span>
					<span class="ocwahello-agent-num">?</span>
					<div class="ocwahello-agent-avatar-wrap">
						<img class="ocwahello-agent-avatar-preview" src="" alt="" width="40" height="40" style="display:none">
						<span class="ocwahello-no-avatar">?</span>
						<input type="hidden" name="ocwahello_agents[INDEX][avatar]" value="0" class="ocwahello-agent-avatar-id">
					</div>
					<div class="ocwahello-agent-header-info">
						<input type="text" name="ocwahello_agents[INDEX][name]"
						       placeholder="<?php esc_attr_e( 'Name / Display name', 'oneclick-whatsapp-hello' ); ?>"
						       class="ocwahello-agent-name-input">
						<input type="text" name="ocwahello_agents[INDEX][role]"
						       placeholder="<?php esc_attr_e( 'Role / Title (optional)', 'oneclick-whatsapp-hello' ); ?>"
						       class="ocwahello-agent-role-input">
					</div>
					<div class="ocwahello-agent-header-controls">
						<label class="ocwahello-active-label">
							<input type="checkbox" name="ocwahello_agents[INDEX][active]" value="yes" checked>
							<?php esc_html_e( 'Active', 'oneclick-whatsapp-hello' ); ?>
						</label>
						<button type="button" class="ocwahello-card-toggle" aria-expanded="true"
						        aria-label="<?php esc_attr_e( 'Toggle details', 'oneclick-whatsapp-hello' ); ?>">&#9650;</button>
						<button type="button" class="button ocwahello-remove-agent"
						        aria-label="<?php esc_attr_e( 'Remove agent', 'oneclick-whatsapp-hello' ); ?>">&times;</button>
					</div>
				</div>
				<div class="ocwahello-agent-card-body">
					<div class="ocwahello-field-group">
						<span class="ocwahello-field-label"><?php esc_html_e( 'Avatar', 'oneclick-whatsapp-hello' ); ?></span>
						<div class="ocwahello-avatar-controls">
							<button type="button" class="button button-small ocwahello-choose-avatar">
								<?php esc_html_e( 'Choose image', 'oneclick-whatsapp-hello' ); ?>
							</button>
							<a href="#" class="ocwahello-remove-avatar" onclick="return false;"
							   style="color:#b32d2e;font-size:12px;display:none">
								<?php esc_html_e( 'Remove', 'oneclick-whatsapp-hello' ); ?>
							</a>
						</div>
					</div>
					<div class="ocwahello-field-group">
						<label class="ocwahello-field-label"><?php esc_html_e( 'Phone', 'oneclick-whatsapp-hello' ); ?></label>
						<input type="text" name="ocwahello_agents[INDEX][phone]"
						       placeholder="<?php esc_attr_e( 'e.g. 6281234567890 (with country code)', 'oneclick-whatsapp-hello' ); ?>"
						       inputmode="numeric">
					</div>
					<div class="ocwahello-field-group">
						<label class="ocwahello-field-label"><?php esc_html_e( 'Custom Message', 'oneclick-whatsapp-hello' ); ?></label>
						<input type="text" name="ocwahello_agents[INDEX][message]"
						       placeholder="<?php esc_attr_e( 'Optional — overrides the global floating button message', 'oneclick-whatsapp-hello' ); ?>">
					</div>
					<div class="ocwahello-field-group">
						<span class="ocwahello-field-label"><?php esc_html_e( 'Shift Hours', 'oneclick-whatsapp-hello' ); ?></span>
						<div>
							<label style="font-size:13px">
								<input type="checkbox" class="ocwahello-shift-toggle"
								       name="ocwahello_agents[INDEX][shift_enable]" value="yes">
								<?php esc_html_e( 'Restrict this agent to specific hours', 'oneclick-whatsapp-hello' ); ?>
							</label>
							<div class="ocwahello-shift-fields" style="display:none">
								<div class="ocwahello-shift-day-grid">
									<label class="ocwahello-shift-day-label" title="Mon"><span>M</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="mon"></label>
									<label class="ocwahello-shift-day-label" title="Tue"><span>T</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="tue"></label>
									<label class="ocwahello-shift-day-label" title="Wed"><span>W</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="wed"></label>
									<label class="ocwahello-shift-day-label" title="Thu"><span>T</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="thu"></label>
									<label class="ocwahello-shift-day-label" title="Fri"><span>F</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="fri"></label>
									<label class="ocwahello-shift-day-label" title="Sat"><span>S</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="sat"></label>
									<label class="ocwahello-shift-day-label" title="Sun"><span>S</span><input type="checkbox" name="ocwahello_agents[INDEX][shift_days][]" value="sun"></label>
								</div>
								<div class="ocwahello-shift-time-row">
									<input type="time" name="ocwahello_agents[INDEX][shift_open]" value="09:00">
									<span>&#8211;</span>
									<input type="time" name="ocwahello_agents[INDEX][shift_close]" value="17:00">
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</template>

		<?php $this->render_variable_reference(); ?>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Availability / Business Hours
	// -----------------------------------------------------------------------

	/** Render the Availability settings tab. */
	private function render_tab_availability() {
		$saved_tz = $this->settings->get( 'availability_timezone', wp_timezone_string() );

		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="availability">

			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Availability / Shift Scheduling', 'oneclick-whatsapp-hello' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: link to Agents tab */
					esc_html__( 'Shift hours are configured per agent in the %s tab. Enable scheduling here to activate them, then set what visitors see when no agents are currently on shift.', 'oneclick-whatsapp-hello' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=agents' ) ) . '"><strong>' . esc_html__( 'Agents', 'oneclick-whatsapp-hello' ) . '</strong></a>'
				);
				?>
			</p>

			<table class="form-table" role="presentation"><tbody>

				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Enable Shift Scheduling', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<label>
							<input type="checkbox" name="ocwahello_availability_enable" value="yes"
							       <?php checked( $this->settings->get( 'availability_enable' ), 'yes' ); ?>>
							<?php esc_html_e( 'Filter agents by their configured shift hours', 'oneclick-whatsapp-hello' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'When disabled, all active agents are always shown regardless of shift hours.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Timezone', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<select name="ocwahello_availability_timezone" id="ocwahello_availability_timezone" class="ocwahello-select regular-text">
							<?php echo wp_timezone_choice( $saved_tz, get_user_locale() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</select>
						<p class="description"><?php esc_html_e( 'Used to evaluate shift start and end times for all agents.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>

			</tbody></table>

			<h3 style="margin-top:24px"><?php esc_html_e( 'When No Agents Are On Shift', 'oneclick-whatsapp-hello' ); ?></h3>
			<p><?php esc_html_e( 'Choose what happens to the floating button when all agents are outside their shift hours.', 'oneclick-whatsapp-hello' ); ?></p>

			<table class="form-table" role="presentation"><tbody>

				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Offline Behaviour', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$behavior_options = array(
							'normal'  => __( 'Show button normally — visitors can still click', 'oneclick-whatsapp-hello' ),
							'badge'   => __( 'Show an "offline" badge on the button', 'oneclick-whatsapp-hello' ),
							'message' => __( 'Show a custom offline message near the button', 'oneclick-whatsapp-hello' ),
							'hide'    => __( 'Hide the floating button completely', 'oneclick-whatsapp-hello' ),
						);
						$saved_behavior = $this->settings->get( 'availability_offline_behavior', 'normal' );
						foreach ( $behavior_options as $val => $label ) : ?>
						<label style="display:block;margin-bottom:6px">
							<input type="radio" name="ocwahello_availability_offline_behavior"
							       value="<?php echo esc_attr( $val ); ?>"
							       <?php checked( $saved_behavior, $val ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
						<?php endforeach; ?>
					</td>
				</tr>

				<tr id="ocwahello-offline-message-row"<?php echo ( 'message' !== $this->settings->get( 'availability_offline_behavior', 'normal' ) ) ? ' style="display:none"' : ''; ?>>
					<th scope="row"><strong><?php esc_html_e( 'Offline Message', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<input type="text" name="ocwahello_availability_offline_message"
						       id="ocwahello_availability_offline_message"
						       value="<?php echo esc_attr( $this->settings->get( 'availability_offline_message', '' ) ); ?>"
						       class="large-text ocwahello-input"
						       placeholder="<?php esc_attr_e( "We're offline right now. Leave a message!", 'oneclick-whatsapp-hello' ); ?>">
						<p class="description"><?php esc_html_e( 'Displayed near the floating button when all agents are off shift.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Status Dot', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<label>
							<input type="checkbox" name="ocwahello_availability_status_dot" value="yes"
							       <?php checked( $this->settings->get( 'availability_status_dot' ), 'yes' ); ?>>
							<?php esc_html_e( 'Show a green / grey dot on the floating button', 'oneclick-whatsapp-hello' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Green when at least one agent is on shift, grey when none are.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>

			</tbody></table>

			<hr>
			<?php submit_button( esc_html__( 'Save Availability Settings', 'oneclick-whatsapp-hello' ) ); ?>
		</form>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Display Rules
	// -----------------------------------------------------------------------

	/** Render the Display Rules settings tab. */
	private function render_tab_display_rules() {
		$post_types   = get_post_types( array( 'public' => true ), 'objects' );
		$saved_types  = $this->settings->get( 'display_post_types' );
		if ( ! is_array( $saved_types ) ) {
			$saved_types = array( 'post', 'page' );
		}
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="display_rules">
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Floating Button Display Rules', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Control exactly where the floating button appears. You can also override these rules per post/page using the meta box in the post editor sidebar.', 'oneclick-whatsapp-hello' ); ?></p>

			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Display Mode', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php
						$mode_options = array(
							'everywhere' => esc_html__( 'Show everywhere (default)', 'oneclick-whatsapp-hello' ),
							'include'    => esc_html__( 'Show only on pages matching the rules below', 'oneclick-whatsapp-hello' ),
							'exclude'    => esc_html__( 'Show everywhere except pages matching the rules below', 'oneclick-whatsapp-hello' ),
						);
						$saved_mode = $this->settings->get( 'display_mode' );
						foreach ( $mode_options as $val => $label ) :
							?>
							<label style="display:block;margin-bottom:6px;">
								<input type="radio" name="ocwahello_display_mode" value="<?php echo esc_attr( $val ); ?>"
								       <?php checked( $saved_mode, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Post Types', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<?php foreach ( $post_types as $pt ) : ?>
							<label style="display:block;margin-bottom:4px;">
								<input type="checkbox" name="ocwahello_display_post_types[]"
								       value="<?php echo esc_attr( $pt->name ); ?>"
								       <?php checked( in_array( $pt->name, $saved_types, true ) ); ?>>
								<?php echo esc_html( $pt->label ); ?>
								<code style="font-size:11px;opacity:.7;"><?php echo esc_html( $pt->name ); ?></code>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_display_specific_ids"><strong><?php esc_html_e( 'Specific Post / Page IDs', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="text" id="ocwahello_display_specific_ids" name="ocwahello_display_specific_ids"
						       class="ocwahello-input"
						       value="<?php echo esc_attr( $this->settings->get( 'display_specific_ids' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'e.g. 12, 45, 78', 'oneclick-whatsapp-hello' ); ?>">
						<p class="description"><?php esc_html_e( 'Comma-separated post/page IDs. In Include mode these are always shown; in Exclude mode these are always hidden.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_display_on_homepage"><strong><?php esc_html_e( 'Show on Homepage?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_display_on_homepage" name="ocwahello_display_on_homepage" value="yes"
						       <?php checked( $this->settings->get( 'display_on_homepage' ), 'yes' ); ?>>
						<label for="ocwahello_display_on_homepage"><?php esc_html_e( 'Show the floating button on the site homepage.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_display_on_archives"><strong><?php esc_html_e( 'Show on Archive Pages?', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_display_on_archives" name="ocwahello_display_on_archives" value="yes"
						       <?php checked( $this->settings->get( 'display_on_archives' ), 'yes' ); ?>>
						<label for="ocwahello_display_on_archives"><?php esc_html_e( 'Show on category, tag, date, and search result pages.', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>

			<hr>
			<h3><?php esc_html_e( 'Per-Post Override', 'oneclick-whatsapp-hello' ); ?></h3>
			<p><?php esc_html_e( 'You can override these rules on any individual post or page using the "OneClick WP Hello" meta box in the post editor sidebar. Options: Use global setting / Always show / Always hide.', 'oneclick-whatsapp-hello' ); ?></p>
			<hr>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Appearance
	// -----------------------------------------------------------------------

	/** Render the Appearance settings tab. */
	private function render_tab_appearance() {
		if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}

		// Reusable option arrays.
		$sizes = array(
			'small'  => __( 'Small', 'oneclick-whatsapp-hello' ),
			'medium' => __( 'Medium (default)', 'oneclick-whatsapp-hello' ),
			'large'  => __( 'Large', 'oneclick-whatsapp-hello' ),
		);
		$radii = array(
			'pill'    => __( 'Pill (fully rounded)', 'oneclick-whatsapp-hello' ),
			'rounded' => __( 'Rounded', 'oneclick-whatsapp-hello' ),
			'square'  => __( 'Square', 'oneclick-whatsapp-hello' ),
		);
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="appearance">

			<?php /* ── Shortcode Button ─────────────────────────────────── */ ?>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Shortcode Button [wa-hello]', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Applies to inline buttons added with the [wa-hello] shortcode.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_sc_bg_color"><strong><?php esc_html_e( 'Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_sc_bg_color" name="ocwahello_sc_bg_color" value="<?php echo esc_attr( $this->settings->get( 'sc_bg_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_sc_bg_color" data-default="#25d366"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #25d366 (WhatsApp green)', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_sc_text_color"><strong><?php esc_html_e( 'Icon / Text Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_sc_text_color" name="ocwahello_sc_text_color" value="<?php echo esc_attr( $this->settings->get( 'sc_text_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_sc_text_color" data-default="#ffffff"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #ffffff', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_sc_hover_color"><strong><?php esc_html_e( 'Hover Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_sc_hover_color" name="ocwahello_sc_hover_color" value="<?php echo esc_attr( $this->settings->get( 'sc_hover_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_sc_hover_color" data-default="#21bd5b"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #21bd5b', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Button Size', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( $sizes as $v => $l ) : ?>
						<label style="margin-right:16px"><input type="radio" name="ocwahello_sc_size" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'sc_size' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Border Radius', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( $radii as $v => $l ) : ?>
						<label style="margin-right:16px"><input type="radio" name="ocwahello_sc_border_radius" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'sc_border_radius' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_sc_shadow"><strong><?php esc_html_e( 'Drop Shadow', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_sc_shadow" name="ocwahello_sc_shadow" value="yes" <?php checked( $this->settings->get( 'sc_shadow' ), 'yes' ); ?>>
						<label for="ocwahello_sc_shadow"><?php esc_html_e( 'Show drop shadow', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>

			<?php /* ── Floating Button ──────────────────────────────────── */ ?>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Floating Button', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php printf(
				/* translators: %s: link to Floating Button tab */
				esc_html__( 'Applies to the fixed floating WhatsApp button. Button shape (circle / pill / square) is set in the %s.', 'oneclick-whatsapp-hello' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=floating_button' ) ) . '">' . esc_html__( 'Floating Button → Style Templates', 'oneclick-whatsapp-hello' ) . '</a>'
			); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_btn_bg_color"><strong><?php esc_html_e( 'Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_btn_bg_color" name="ocwahello_btn_bg_color" value="<?php echo esc_attr( $this->settings->get( 'btn_bg_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_btn_bg_color" data-default="#25d366"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Also used for the popup header and agent avatar. Default: #25d366', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_btn_text_color"><strong><?php esc_html_e( 'Icon / Text Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_btn_text_color" name="ocwahello_btn_text_color" value="<?php echo esc_attr( $this->settings->get( 'btn_text_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_btn_text_color" data-default="#ffffff"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #ffffff', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_btn_hover_color"><strong><?php esc_html_e( 'Hover Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_btn_hover_color" name="ocwahello_btn_hover_color" value="<?php echo esc_attr( $this->settings->get( 'btn_hover_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_btn_hover_color" data-default="#21bd5b"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #21bd5b', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_tooltip_bg_color"><strong><?php esc_html_e( 'Tooltip Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_tooltip_bg_color" name="ocwahello_tooltip_bg_color" value="<?php echo esc_attr( $this->settings->get( 'tooltip_bg_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_tooltip_bg_color" data-default="#1a1a1a"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Color of the floating button tooltip bubble. Default: #1a1a1a (dark)', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_tooltip_text_color"><strong><?php esc_html_e( 'Tooltip Text Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_tooltip_text_color" name="ocwahello_tooltip_text_color" value="<?php echo esc_attr( $this->settings->get( 'tooltip_text_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_tooltip_text_color" data-default="#ffffff"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #ffffff', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Button Size', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( $sizes as $v => $l ) : ?>
						<label style="margin-right:16px"><input type="radio" name="ocwahello_btn_size" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'btn_size' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_btn_shadow"><strong><?php esc_html_e( 'Drop Shadow', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_btn_shadow" name="ocwahello_btn_shadow" value="yes" <?php checked( $this->settings->get( 'btn_shadow' ), 'yes' ); ?>>
						<label for="ocwahello_btn_shadow"><?php esc_html_e( 'Show drop shadow', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Pulse Animation', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( array( '' => __( 'Off', 'oneclick-whatsapp-hello' ), 'always' => __( 'Always on', 'oneclick-whatsapp-hello' ), 'timed' => __( 'Stop after N seconds', 'oneclick-whatsapp-hello' ) ) as $v => $l ) : ?>
						<label style="display:block;margin-bottom:4px"><input type="radio" name="ocwahello_btn_pulse" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'btn_pulse' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_btn_pulse_seconds"><strong><?php esc_html_e( 'Stop Pulse After (seconds)', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="number" id="ocwahello_btn_pulse_seconds" name="ocwahello_btn_pulse_seconds" min="1" max="60" class="small-text"
						       value="<?php echo esc_attr( $this->settings->get( 'btn_pulse_seconds' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Only applies when Pulse is set to "Stop after N seconds".', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
			</tbody></table>
			<hr>

			<?php /* ── Share Button ──────────────────────────────────────── */ ?>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Share Button', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Applies to the WhatsApp share button added automatically to posts and pages.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_share_bg_color"><strong><?php esc_html_e( 'Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_share_bg_color" name="ocwahello_share_bg_color" value="<?php echo esc_attr( $this->settings->get( 'share_bg_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_share_bg_color" data-default="#25d366"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #25d366 (WhatsApp green)', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_text_color"><strong><?php esc_html_e( 'Icon / Text Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_share_text_color" name="ocwahello_share_text_color" value="<?php echo esc_attr( $this->settings->get( 'share_text_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_share_text_color" data-default="#ffffff"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #ffffff', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_hover_color"><strong><?php esc_html_e( 'Hover Background Color', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="color" id="ocwahello_share_hover_color" name="ocwahello_share_hover_color" value="<?php echo esc_attr( $this->settings->get( 'share_hover_color' ) ); ?>">
						<button type="button" class="button-link ocwahello-color-reset" data-target="ocwahello_share_hover_color" data-default="#21bd5b"><?php esc_html_e( '↺ Reset', 'oneclick-whatsapp-hello' ); ?></button>
						<p class="description"><?php esc_html_e( 'Default: #21bd5b', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Button Size', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( $sizes as $v => $l ) : ?>
						<label style="margin-right:16px"><input type="radio" name="ocwahello_share_size" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'share_size' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Border Radius', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td><?php foreach ( $radii as $v => $l ) : ?>
						<label style="margin-right:16px"><input type="radio" name="ocwahello_share_border_radius" value="<?php echo esc_attr( $v ); ?>" <?php checked( $this->settings->get( 'share_border_radius' ), $v ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_share_shadow"><strong><?php esc_html_e( 'Drop Shadow', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td>
						<input type="checkbox" id="ocwahello_share_shadow" name="ocwahello_share_shadow" value="yes" <?php checked( $this->settings->get( 'share_shadow' ), 'yes' ); ?>>
						<label for="ocwahello_share_shadow"><?php esc_html_e( 'Show drop shadow', 'oneclick-whatsapp-hello' ); ?></label>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	// Chat Teaser settings are rendered as a section inside render_tab_floating_button().

	/** Render the Analytics settings tab. */
	private function render_tab_analytics() {
		// Handle stats reset.
		if ( isset( $_POST['ocwahello_reset_stats_nonce'] ) &&
		     wp_verify_nonce( sanitize_key( $_POST['ocwahello_reset_stats_nonce'] ), 'ocwahello_reset_stats' ) &&
		     current_user_can( 'manage_options' ) ) {
			OCWAHELLO_Analytics::reset_stats();
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Statistics reset.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		}

		$stats = OCWAHELLO_Analytics::get_stats();
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="analytics">
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Click Tracking', 'oneclick-whatsapp-hello' ); ?></h2>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_analytics_enable"><strong><?php esc_html_e( 'Enable Click Tracking', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="checkbox" id="ocwahello_analytics_enable" name="ocwahello_analytics_enable" value="yes" <?php checked( $this->settings->get( 'analytics_enable' ), 'yes' ); ?>>
					<label for="ocwahello_analytics_enable"><?php esc_html_e( 'Count button clicks and store totals.', 'oneclick-whatsapp-hello' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="ocwahello_analytics_dashboard_widget"><strong><?php esc_html_e( 'Dashboard Widget', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="checkbox" id="ocwahello_analytics_dashboard_widget" name="ocwahello_analytics_dashboard_widget" value="yes" <?php checked( $this->settings->get( 'analytics_dashboard_widget' ), 'yes' ); ?>>
					<label for="ocwahello_analytics_dashboard_widget"><?php esc_html_e( 'Show click stats on the WordPress Dashboard.', 'oneclick-whatsapp-hello' ); ?></label></td>
				</tr>
			</tbody></table>
			<hr>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Google Analytics 4', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Requires GA4 to already be loaded on your site. The plugin does not load its own GA4 script. Each button type fires its own event so you can track conversions separately.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_analytics_ga4_enable"><strong><?php esc_html_e( 'Enable GA4 Events', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="checkbox" id="ocwahello_analytics_ga4_enable" name="ocwahello_analytics_ga4_enable" value="yes" <?php checked( $this->settings->get( 'analytics_ga4_enable' ), 'yes' ); ?>>
					<label for="ocwahello_analytics_ga4_enable"><?php esc_html_e( 'Fire GA4 events on button clicks.', 'oneclick-whatsapp-hello' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Event Names', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<table style="border-collapse:collapse">
							<?php
							$ga4_fields = array(
								'shortcode' => __( 'Shortcode button', 'oneclick-whatsapp-hello' ),
								'floating'  => __( 'Floating button',  'oneclick-whatsapp-hello' ),
								'agent'     => __( 'Agent popup',      'oneclick-whatsapp-hello' ),
								'share'     => __( 'Share button',     'oneclick-whatsapp-hello' ),
							);
							foreach ( $ga4_fields as $key => $label ) :
								$field_id   = 'ocwahello_analytics_ga4_event_' . $key;
								$option_key = 'analytics_ga4_event_' . $key;
							?>
							<tr>
								<td style="padding:4px 12px 4px 0;white-space:nowrap">
									<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
								</td>
								<td style="padding:4px 0">
									<input type="text" id="<?php echo esc_attr( $field_id ); ?>"
									       name="<?php echo esc_attr( $field_id ); ?>"
									       class="regular-text"
									       value="<?php echo esc_attr( $this->settings->get( $option_key ) ); ?>">
								</td>
							</tr>
							<?php endforeach; ?>
						</table>
						<p class="description"><?php esc_html_e( 'Each event also includes button_type and (where available) agent_name as parameters.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
			</tbody></table>
			<hr>
			<h2 class="ocwahello-section-title"><?php esc_html_e( 'Facebook Pixel', 'oneclick-whatsapp-hello' ); ?></h2>
			<p><?php esc_html_e( 'Requires the Facebook Pixel base code to already be loaded on your site. Each button type fires its own custom event.', 'oneclick-whatsapp-hello' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><label for="ocwahello_analytics_pixel_enable"><strong><?php esc_html_e( 'Enable Pixel Events', 'oneclick-whatsapp-hello' ); ?></strong></label></th>
					<td><input type="checkbox" id="ocwahello_analytics_pixel_enable" name="ocwahello_analytics_pixel_enable" value="yes" <?php checked( $this->settings->get( 'analytics_pixel_enable' ), 'yes' ); ?>>
					<label for="ocwahello_analytics_pixel_enable"><?php esc_html_e( 'Fire Facebook Pixel custom events on button clicks.', 'oneclick-whatsapp-hello' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><strong><?php esc_html_e( 'Event Names', 'oneclick-whatsapp-hello' ); ?></strong></th>
					<td>
						<table style="border-collapse:collapse">
							<?php
							$pixel_fields = array(
								'shortcode' => __( 'Shortcode button', 'oneclick-whatsapp-hello' ),
								'floating'  => __( 'Floating button',  'oneclick-whatsapp-hello' ),
								'agent'     => __( 'Agent popup',      'oneclick-whatsapp-hello' ),
								'share'     => __( 'Share button',     'oneclick-whatsapp-hello' ),
							);
							foreach ( $pixel_fields as $key => $label ) :
								$field_id   = 'ocwahello_analytics_pixel_event_' . $key;
								$option_key = 'analytics_pixel_event_' . $key;
							?>
							<tr>
								<td style="padding:4px 12px 4px 0;white-space:nowrap">
									<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
								</td>
								<td style="padding:4px 0">
									<input type="text" id="<?php echo esc_attr( $field_id ); ?>"
									       name="<?php echo esc_attr( $field_id ); ?>"
									       class="regular-text"
									       value="<?php echo esc_attr( $this->settings->get( $option_key ) ); ?>">
								</td>
							</tr>
							<?php endforeach; ?>
						</table>
						<p class="description"><?php esc_html_e( 'Each event also includes button_type and (where available) agent_name as parameters.', 'oneclick-whatsapp-hello' ); ?></p>
					</td>
				</tr>
			</tbody></table>
			<hr><?php submit_button(); ?>
		</form>

		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Click Statistics', 'oneclick-whatsapp-hello' ); ?></h2>
		<table class="widefat striped" style="max-width:440px">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Button Type', 'oneclick-whatsapp-hello' ); ?></th>
					<th style="text-align:right"><?php esc_html_e( 'Clicks', 'oneclick-whatsapp-hello' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><?php esc_html_e( 'Shortcode button', 'oneclick-whatsapp-hello' ); ?></td>
					<td style="text-align:right;font-weight:700;font-size:18px;color:#25d366"><?php echo esc_html( number_format_i18n( $stats['shortcode'] ) ); ?></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Floating button', 'oneclick-whatsapp-hello' ); ?></td>
					<td style="text-align:right;font-weight:700;font-size:18px;color:#25d366"><?php echo esc_html( number_format_i18n( $stats['floating'] ) ); ?></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Agent popup', 'oneclick-whatsapp-hello' ); ?></td>
					<td style="text-align:right;font-weight:700;font-size:18px;color:#25d366"><?php echo esc_html( number_format_i18n( $stats['agent'] ) ); ?></td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Share button', 'oneclick-whatsapp-hello' ); ?></td>
					<td style="text-align:right;font-weight:700;font-size:18px;color:#25d366"><?php echo esc_html( number_format_i18n( $stats['share'] ) ); ?></td>
				</tr>
				<?php if ( $stats['contact'] > 0 ) : ?>
				<tr>
					<td style="color:#888"><?php esc_html_e( 'Legacy clicks (pre-upgrade)', 'oneclick-whatsapp-hello' ); ?></td>
					<td style="text-align:right;color:#888"><?php echo esc_html( number_format_i18n( $stats['contact'] ) ); ?></td>
				</tr>
				<?php endif; ?>
				<?php if ( ! empty( $stats['agents'] ) ) : ?>
				<tr><th colspan="2" style="padding-top:12px"><strong><?php esc_html_e( 'Per-agent clicks', 'oneclick-whatsapp-hello' ); ?></strong></th></tr>
				<?php foreach ( $stats['agents'] as $name => $count ) : ?>
				<tr>
					<td style="padding-left:16px"><?php echo esc_html( $name ); ?></td>
					<td style="text-align:right;font-weight:600"><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
				</tr>
				<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<form method="post" style="margin-top:16px;padding-bottom:1.5em;">
			<?php wp_nonce_field( 'ocwahello_reset_stats', 'ocwahello_reset_stats_nonce' ); ?>
			<button type="submit" class="button button-secondary"
			        onclick="return confirm('<?php echo esc_js( __( 'Reset all click statistics? This cannot be undone.', 'oneclick-whatsapp-hello' ) ); ?>')">
				<?php esc_html_e( 'Reset Statistics', 'oneclick-whatsapp-hello' ); ?>
			</button>
		</form>
		<?php
	}

	// -----------------------------------------------------------------------
	// Tab: Advanced (Import / Export / Reset)
	// -----------------------------------------------------------------------

	/** Render the Advanced settings tab. */
	private function render_tab_advanced() {
		// Show import result notices.
		$updated = isset( $_GET['settings-updated'] ) ? sanitize_key( $_GET['settings-updated'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'imported' === $updated ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings imported successfully.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		} elseif ( 'reset' === $updated ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings reset to defaults.', 'oneclick-whatsapp-hello' ) . '</p></div>';
		} elseif ( 'import_error' === $updated ) {
			settings_errors( 'ocwahello_import' );
		}
		?>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Export Settings', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Download all plugin settings and agent profiles as a JSON file. Use this to back up your configuration or copy it to another site.', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'ocwahello_export', 'ocwahello_export_nonce' ); ?>
			<button type="submit" class="button button-primary">
				<?php esc_html_e( 'Download Settings JSON', 'oneclick-whatsapp-hello' ); ?>
			</button>
		</form>

		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Import Settings', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Upload a JSON file previously exported from OneClick WP Hello to restore your configuration.', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'ocwahello_import', 'ocwahello_import_nonce' ); ?>
			<input type="file" name="ocwahello_import_file" accept=".json" style="margin-right:8px">
			<button type="submit" class="button button-secondary">
				<?php esc_html_e( 'Import Settings', 'oneclick-whatsapp-hello' ); ?>
			</button>
		</form>

		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Reset to Defaults', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'Reset all plugin settings to their default values and remove all agent profiles. This cannot be undone.', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'ocwahello_reset', 'ocwahello_reset_nonce' ); ?>
			<button type="submit" class="button button-secondary"
			        style="color:#b32d2e;border-color:#b32d2e"
			        onclick="return confirm( <?php echo wp_json_encode( __( 'Reset all settings to defaults? This cannot be undone.', 'oneclick-whatsapp-hello' ) ); ?> )">
				<?php esc_html_e( 'Reset All Settings', 'oneclick-whatsapp-hello' ); ?>
			</button>
		</form>

		<hr>
		<h2 class="ocwahello-section-title"><?php esc_html_e( 'Uninstall', 'oneclick-whatsapp-hello' ); ?></h2>
		<p><?php esc_html_e( 'By default, all plugin data is kept when you delete the plugin so you can reinstall without losing your configuration. Enable this option to permanently delete all settings, agents, and analytics data when the plugin is deleted.', 'oneclick-whatsapp-hello' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'ocwahello_tab_save', 'ocwahello_tab_nonce' ); ?>
			<input type="hidden" name="ocwahello_tab" value="advanced">
			<label>
				<input type="checkbox" name="ocwahello_delete_on_uninstall" value="yes"
				       <?php checked( 'yes', $this->settings->get( 'delete_on_uninstall' ) ); ?>>
				<?php esc_html_e( 'Delete all data on uninstall', 'oneclick-whatsapp-hello' ); ?>
			</label>
			<p class="description" style="margin-top:6px;color:#b32d2e">
				<?php esc_html_e( 'Warning: this cannot be undone. All settings, agents, and analytics data will be permanently removed when the plugin is deleted.', 'oneclick-whatsapp-hello' ); ?>
			</p>
			<p><button type="submit" class="button button-secondary" style="margin-top:8px">
				<?php esc_html_e( 'Save Uninstall Setting', 'oneclick-whatsapp-hello' ); ?>
			</button></p>
		</form>
		<?php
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
		// No notice needed if a default number is set OR if active agents are configured.
		if ( '' !== $this->settings->get( 'whatsapp_number' ) ) {
			return;
		}
		if ( ! empty( OCWAHELLO_Agents::get_active() ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			wp_kses(
				sprintf(
					/* translators: 1: plugin name, 2: open a tag for button config, 3: close a, 4: open a tag for agents, 5: close a */
					__( '%1$s needs a WhatsApp number to work. %2$sSet a default number%3$s or %4$sconfigure an Agent%5$s.', 'oneclick-whatsapp-hello' ),
					'<strong>OneClick WP Hello</strong>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=button_config' ) ) . '"><strong>',
					'</strong></a>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=agents' ) ) . '"><strong>',
					'</strong></a>'
				),
				array( 'strong' => array(), 'a' => array( 'href' => array() ) )
			)
		);
	}
}