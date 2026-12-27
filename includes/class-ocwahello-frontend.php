<?php
/**
 * Frontend output class for OneClick WP Hello.
 *
 * Registers the [wa-hello] shortcode, renders the floating button,
 * and outputs dynamic visibility CSS.  All data is read through
 * OCWAHELLO_Settings so there is a single source of truth.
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
 * Class OCWAHELLO_Frontend
 */
class OCWAHELLO_Frontend {

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * Visibility engine instance.
	 *
	 * @var OCWAHELLO_Visibility
	 */
	private $visibility;

	/**
	 * Constructor — wire up all hooks.
	 *
	 * @param OCWAHELLO_Settings   $settings   Settings instance.
	 * @param OCWAHELLO_Visibility $visibility Display rules.
	 */
	public function __construct( OCWAHELLO_Settings $settings, OCWAHELLO_Visibility $visibility ) {
		$this->settings   = $settings;
		$this->visibility = $visibility;

		add_shortcode( 'wa-hello', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'output_visibility_css' ), 20 );
		// Late, so that a [gdpr] of another plugin is there first.
		add_action( 'init', array( $this, 'register_gdpr_shortcode' ), 99 );
	}

	// -----------------------------------------------------------------------
	// Helpers
	// -----------------------------------------------------------------------

	/**
	 * Build a wa.me URL with a properly encoded phone number and message.
	 *
	 * Print it with esc_attr(): esc_url() drops the line breaks of a message.
	 *
	 * @param  string $phone   Phone number with country code. Empty lets the visitor pick a contact.
	 * @param  string $message Plain-text pre-filled message.
	 * @return string          Full wa.me URL.
	 */
	public static function build_wa_url( $phone, $message ) {
		$url = 'https://wa.me/' . ocwahello_sanitize_phone_number( $phone );
		// Shortcodes and saved texts can hold entities such as &quot; and &lt;.
		$message = html_entity_decode( str_replace( "\r", '', (string) $message ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( '' !== trim( $message ) ) {
			$url .= '?text=' . rawurlencode( $message );
		}
		return $url;
	}

	/**
	 * Build the attributes for the address of a button. With {variables} in the message, they have what
	 * ocwahello-variables.js needs to fill them in, and the address already works where no script runs.
	 *
	 * @param  string $phone     Phone number. Empty lets the visitor pick a contact.
	 * @param  string $message   Message, may contain {variables}.
	 * @param  bool   $variables Whether to fill those in.
	 * @param  string $name      Attribute for the address.
	 * @return string            HTML attributes, already escaped.
	 */
	public static function link_attrs( $phone, $message, $variables, $name = 'href' ) {
		if ( ! $variables || false === strpos( $message, '{' ) ) {
			return $name . '="' . esc_attr( self::build_wa_url( $phone, $message ) ) . '"';
		}
		return $name . '="' . esc_attr( self::build_wa_url( $phone, ocwahello_fill_variables( $message ) ) ) . '"'
			. ' data-ocwahello-template="' . str_replace( array( "\r", "\n" ), array( '', '&#10;' ), esc_attr( $message ) ) . '"'
			. ' data-ocwahello-phone="' . esc_attr( ocwahello_sanitize_phone_number( $phone ) ) . '"';
	}

	/**
	 * Put the HTML of a button on one line. WordPress turns line breaks into <br> in the templates of block themes,
	 * and in feeds it makes pictures of the emoji in a tag that goes over more lines.
	 *
	 * @param  string $html HTML.
	 * @return string
	 */
	public static function one_line( $html ) {
		return trim( preg_replace( '/[\r\n]\t*/', ' ', $html ) );
	}

	// -----------------------------------------------------------------------
	// [wa-hello] Shortcode
	// -----------------------------------------------------------------------

	/**
	 * Render the [wa-hello] shortcode. The contact block uses it too.
	 *
	 * With button="3" the saved button with that number fills in what the shortcode itself leaves out.
	 *
	 * @param  array $atts Shortcode attributes.
	 * @return string      HTML output.
	 */
	public function render_shortcode( $atts ) {
		$atts   = (array) $atts;
		$saved  = null;
		$people = array();
		if ( ! empty( $atts['button'] ) ) {
			$saved = OCWAHELLO_Buttons::get( absint( $atts['button'] ) );
			if ( ! $saved ) {
				return $this->admin_note( __( 'This saved button was deleted, so nothing shows here. Only administrators see this note.', 'oneclick-whatsapp-hello' ), 'builder', __( 'Open the Shortcode Builder', 'oneclick-whatsapp-hello' ) );
			}
			if ( ! empty( $atts['agent'] ) ) {
				$people = OCWAHELLO_Buttons::people(
					array(
						'who'    => 'agents',
						'agents' => array( absint( $atts['agent'] ) ),
					)
				);
			} elseif ( empty( $atts['phone'] ) ) {
				$people = OCWAHELLO_Buttons::people( $saved );
			}
			$atts += OCWAHELLO_Buttons::atts( $saved );
		}
		$atts = shortcode_atts(
			array(
				'agent'   => '',     // Agent number, counting from 1.
				'phone'   => '',
				'text'    => null,   // Null: not specified. Empty: only the icon.
				'message' => '',
				'icon'    => '',
				'target'  => '',
				'align'   => '',     // Left, center, right or full. Empty: as in the settings.
			),
			$atts,
			'wa-hello'
		);

		$agent = '' !== $atts['agent'] ? OCWAHELLO_Agents::get_by_id( absint( $atts['agent'] ) ) : null;
		$list  = count( $people ) > 1;
		if ( $people ) {
			$agent = reset( $people );
		}
		$phone = $this->settings->get( 'whatsapp_number' );
		if ( $agent ) {
			$phone = $agent['phone'];
		} elseif ( '' !== $atts['phone'] ) {
			$phone = $atts['phone'];
		}
		if ( '' === ocwahello_sanitize_phone_number( $phone ) ) {
			return $this->admin_note( __( 'The WhatsApp button needs a number before it can show here. Only administrators see this note.', 'oneclick-whatsapp-hello' ), '', __( 'Add the number', 'oneclick-whatsapp-hello' ) );
		}

		$message = $atts['message'];
		if ( '' === $message && $agent ) {
			$message = (string) ( $agent['message'] ?? '' );
		}
		if ( '' === $message ) {
			$message = $this->settings->get( 'shortcode_message' );
		}

		// An agent's button without a text of its own shows the icon only, as in the Shortcode Builder.
		$label = $atts['text'];
		if ( null === $label ) {
			$label = $agent ? '' : $this->settings->get( 'shortcode_text_button' );
		}

		// A saved button says itself whether it asks. Of the others, one with a number of its own shows no consent notice.
		$consent = 'yes' === $this->settings->get( 'gdpr_status_enable' ) && ( $saved ? 'yes' === $saved['consent'] : ! $agent && '' === $atts['phone'] );
		if ( ( $consent || $list ) && is_feed() ) {
			return ''; // Nothing there to agree with, and no script that opens the list.
		}
		$align = in_array( $atts['align'], array( 'left', 'center', 'right', 'full' ), true ) ? $atts['align'] : $this->settings->get( 'shortcode_align', '' );
		$style = $saved && 'own' === $saved['look'] ? OCWAHELLO_Appearance::custom_properties( $saved ) : '';
		if ( $align && 'full' !== $align ) {
			$style .= 'text-align:' . $align;
		}
		$target = '' !== $atts['target'] ? $atts['target'] : $this->settings->get( 'shortcode_target' );
		$class  = $consent ? 'shortcode_gdpr_nt' : 'shortcode_wa_button_nt';
		if ( '' !== $label ) {
			$class = 'gdpr_wa_button_input';
		}
		if ( $consent ) {
			wp_enqueue_script( 'ocwahello-consent', OCWAHELLO_PLUGIN_URL . 'assets/js/ocwahello-consent.js', array(), OCWAHELLO_VERSION, true );
		}
		$hours = $saved && 'yes' === $this->settings->get( 'availability_enable' );
		if ( $hours ) {
			ocwahello_enqueue_availability_script();
		}
		if ( $list ) {
			ocwahello_enqueue_agents_list();
			$list_id = wp_unique_id( 'ocwahello-agents-' );
			foreach ( $people as $i => $person ) {
				if ( '' !== $atts['message'] ) {
					$people[ $i ]['message'] = $atts['message'];
				} elseif ( empty( $person['message'] ) ) {
					$people[ $i ]['message'] = $this->settings->get( 'shortcode_message' );
				}
			}
		}

		$made = $saved ? $saved : OCWAHELLO_Buttons::blank();
		$icon = $atts['icon'] ? $atts['icon'] : $made['icon'];
		$icon = '' === $label || 'no' !== $icon ? OCWAHELLO_Buttons::icon( array( 'icon' => $icon ) + $made ) : '';
		if ( is_feed() ) {
			// Without the styles, the icon would be as wide as the page.
			$icon  = '';
			$label = '' !== $label ? $label : __( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' );
		}

		ob_start();
		?>
		<div class="ocwahello-shortcode-wrap<?php echo 'full' === $align ? ' ocwahello-shortcode-wrap--full' : ''; ?>"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?>
			<?php if ( $saved ) : ?>
			data-ocwahello-button="<?php echo esc_attr( $saved['id'] ); ?>"
			<?php endif; ?>
			<?php if ( $hours ) : ?>
			data-ocwahello-offline="<?php echo esc_attr( $saved['offline'] ); ?>"
			<?php endif; ?>
		>
			<?php if ( $list ) : ?>
			<div class="ocwahello-pick">
			<button type="button" class="<?php echo esc_attr( $class ); ?> ocwahello-agents-trigger" aria-expanded="false" aria-controls="<?php echo esc_attr( $list_id ); ?>"
				<?php if ( $consent ) : ?>
				aria-disabled="true"
				<?php endif; ?>
			<?php else : ?>
			<a class="<?php echo esc_attr( $class ); ?>"
				<?php if ( $consent ) : ?>
				role="link" tabindex="0" aria-disabled="true"
				<?php endif; ?>
				<?php echo self::link_attrs( $phone, $message, 'yes' === $this->settings->get( 'variables_enable' ), $consent ? 'data-ocwahello-href' : 'href' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
				<?php echo ocwahello_target_attr( $target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>
				<?php if ( $agent ) : ?>
				data-ocwahello-agent="<?php echo esc_attr( $agent['name'] ); ?>"
				<?php endif; ?>
				<?php if ( $people ) : ?>
				data-agent-index="<?php echo esc_attr( key( $people ) ); ?>"
				<?php endif; ?>
			<?php endif; ?>
				<?php if ( '' === $label ) : ?>
				aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ); ?>"
				<?php endif; ?>
			>
			<?php
			echo 'after' === $made['icon_position'] ? esc_html( $label ) . $icon : $icon . esc_html( $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button_icon().
			echo $list ? '</button>' : '</a>';
			?>

			<?php if ( $list ) : ?>
				<?php OCWAHELLO_Agents::render_list( $people, $list_id, 'ocwahello-agents-popup--inline', $target ); ?>
			</div>
			<?php endif; ?>
			<?php if ( $consent ) : ?>
			<div class="wa-hello-gdprchk">
				<label>
					<input type="checkbox" name="ocwahello_gdpr_agree" class="ocwahello-gdpr-checkbox" autocomplete="off">
					<span><?php echo self::consent_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cleaned there. ?></span>
				</label>
			</div>
			<?php endif; ?>
		</div>
		<?php
		return self::one_line( ob_get_clean() );
	}

	/**
	 * The text next to the consent box, with the link to the privacy policy page.
	 *
	 * @return string Safe HTML.
	 */
	public static function consent_text() {
		$text = OCWAHELLO_Settings::get_instance()->get( 'gdpr_message' );
		if ( '' === trim( $text ) ) {
			/* translators: [ocwahello-gdpr] prints a link to the privacy policy page; leave it as it is */
			$text = __( 'I have read the [ocwahello-gdpr].', 'oneclick-whatsapp-hello' );
		}
		return wp_kses_post( do_shortcode( str_replace( '[gdpr]', '[ocwahello-gdpr]', stripslashes( $text ) ) ) );
	}

	/**
	 * What stands in place of a button that can't show: a note for administrators, nothing for visitors.
	 *
	 * @param  string $text    What is wrong.
	 * @param  string $section Section of the Buttons tab to link to.
	 * @param  string $link    Text of the link.
	 * @return string
	 */
	private function admin_note( $text, $section, $link ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		return sprintf(
			'<p class="ocwahello-admin-note">%s <a href="%s">%s</a></p>',
			esc_html( $text ),
			esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=button_config' . ( $section ? '&section=' . $section : '' ) ) ),
			esc_html( $link )
		);
	}

	// -----------------------------------------------------------------------
	// Floating Button
	// -----------------------------------------------------------------------

	/**
	 * Render the floating WhatsApp button (and optional tooltip) in wp_footer.
	 * Respects display rules and delegates to multi-agent popup when needed.
	 */
	public function render_floating_button() {
		if ( ! $this->visibility->should_show_floating() ) {
			return;
		}

		$position = $this->settings->get( 'floating_button_position' );
		$target   = $this->settings->get( 'floating_target' );

		// Multi-agent mode: delegate to OCWAHELLO_Agents popup renderer.
		$active_agents = OCWAHELLO_Agents::get_active();
		if ( count( $active_agents ) > 1 ) {
			OCWAHELLO_Agents::render_floating_popup( $this->settings, $position, $target );
			return;
		}

		// Single-agent mode: if one agent is configured, use its phone/message.
		$agent   = $active_agents ? $active_agents[0] : null;
		$phone   = $agent ? $agent['phone'] : $this->settings->get( 'whatsapp_number' );
		$message = ! empty( $agent['message'] ) ? $agent['message'] : $this->settings->get( 'floating_message' );

		// Style template.
		$btn_style       = ocwahello_sanitize_floating_btn_style( $this->settings->get( 'floating_button_style', 'circle' ) );
		$btn_label       = ocwahello_pill_text();
		$btn_extra_class = ( 'circle' !== $btn_style ) ? ' floating_button--' . $btn_style : '';

		// Tooltip — disabled for pill style (label text serves the same purpose).
		$tooltip_enabled = $this->settings->get( 'floating_tooltip_enable' );
		$tooltip_text    = $this->settings->get( 'floating_tooltip' );
		$show_tooltip    = ( 'yes' === $tooltip_enabled && '' !== $tooltip_text && 'pill' !== $btn_style );
		?>
		<div class="ocwahello-floating-wrap">
			<a class="floating_button<?php echo esc_attr( $btn_extra_class ); ?>"
				<?php echo self::link_attrs( $phone, $message, 'yes' === $this->settings->get( 'variables_enable' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
				aria-label="<?php echo esc_attr( 'pill' === $btn_style && '' !== $btn_label ? $btn_label : __( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ) ); ?>"
				style="<?php echo esc_attr( 'left' === $position ? 'left:20px;' : 'right:20px;' ); ?>"
				<?php echo ocwahello_target_attr( $target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>
				<?php if ( $agent ) : ?>
				data-agent-index="0"
				data-ocwahello-agent="<?php echo esc_attr( $agent['name'] ); ?>"
				<?php endif; ?>
			>
				<?php echo ocwahello_svg_whatsapp_float(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
				<?php if ( 'pill' === $btn_style && '' !== $btn_label ) : ?>
					<span class="ocwahello-float-label"><?php echo esc_html( $btn_label ); ?></span>
				<?php endif; ?>
			</a>
			<?php if ( $show_tooltip ) : ?>
				<?php self::render_tooltip( $tooltip_text, $position ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the text beside the floating button.
	 *
	 * @param string $text     Text.
	 * @param string $position Side of the screen the button is on: 'left' or 'right'.
	 */
	public static function render_tooltip( $text, $position ) {
		$size = OCWAHELLO_Settings::get_instance()->get( 'btn_size' );
		$gap  = 25 + (int) ( OCWAHELLO_Appearance::SIZE_MAP[ $size ] ?? OCWAHELLO_Appearance::SIZE_MAP['medium'] )['btn'];
		?>
		<div class="label-container" style="<?php echo esc_attr( ( 'left' === $position ? 'left:' : 'right:' ) . $gap . 'px;' ); ?>">
			<?php if ( 'left' === $position ) : ?>
				<span class="label-arrow-left"></span>
				<div class="label-text"><?php echo esc_html( $text ); ?></div>
			<?php else : ?>
				<div class="label-text"><?php echo esc_html( $text ); ?></div>
				<span class="label-arrow-right"></span>
			<?php endif; ?>
		</div>
		<?php
	}

	// -----------------------------------------------------------------------
	// Visibility CSS
	// -----------------------------------------------------------------------

	/**
	 * Output inline CSS for mobile/desktop visibility toggles.
	 */
	public function output_visibility_css() {
		$css = '';
		if ( 'yes' === $this->settings->get( 'hide_button' ) ) {
			$css .= '@media (min-width:769px){.ocwahello-shortcode-wrap{display:none!important}}';
		}
		if ( 'yes' === $this->settings->get( 'floating_hide_mobile' ) ) {
			$css .= '@media (max-width:768px){.ocwahello-floating-wrap,.ocwahello-teaser-wrap{display:none!important}}';
		}
		if ( '' !== $css ) {
			wp_add_inline_style( 'ocwahello-main', $css );
		}
	}

	// -----------------------------------------------------------------------
	// GDPR shortcode
	// -----------------------------------------------------------------------

	/**
	 * Register [ocwahello-gdpr] when the GDPR notice is enabled, and [gdpr] if no other plugin has it.
	 */
	public function register_gdpr_shortcode() {
		if ( 'yes' !== $this->settings->get( 'gdpr_status_enable' ) ) {
			return;
		}
		add_shortcode( 'ocwahello-gdpr', array( $this, 'render_gdpr_link' ) );
		if ( ! shortcode_exists( 'gdpr' ) ) {
			add_shortcode( 'gdpr', array( $this, 'render_gdpr_link' ) );
		}
	}

	/**
	 * Render the [gdpr] shortcode — a link to the chosen page, or else to the privacy policy page of WordPress itself.
	 *
	 * @return string HTML anchor. Without any page, only the words.
	 */
	public function render_gdpr_link() {
		$page_slug = $this->settings->get( 'gdpr_privacy_page' );
		$page      = '' !== $page_slug ? get_page_by_path( $page_slug ) : null;
		// The setting has no parent page in it. shortcut: of two pages with the same slug the top one wins; save the ID when someone has that.
		if ( '' !== $page_slug && ( ! $page || 'publish' !== $page->post_status ) ) {
			$pages = get_posts(
				array(
					'post_type'   => 'page',
					'name'        => $page_slug,
					'numberposts' => 1,
				)
			);
			$page  = $pages ? $pages[0] : null;
		}
		if ( ! $page ) {
			$page = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
			if ( ! $page || 'publish' !== $page->post_status ) {
				return esc_html__( 'privacy policy', 'oneclick-whatsapp-hello' );
			}
		}
		// Its translation, with WPML or Polylang.
		$page = apply_filters( 'wpml_object_id', $page->ID, 'page', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the hook is WPML's.

		return sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer"><strong>%s</strong></a>',
			esc_url( get_permalink( $page ) ),
			esc_html( get_the_title( $page ) )
		);
	}
}
