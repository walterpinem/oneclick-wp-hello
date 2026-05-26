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
 * @link       https://walterpinem.me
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
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings   = $settings;
		$this->visibility = new OCWAHELLO_Visibility( $settings );

		add_shortcode( 'wa-hello', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_button' ) );
		add_action( 'wp_head',   array( $this, 'output_visibility_css' ) );
		add_action( 'init',      array( $this, 'register_gdpr_shortcode' ) );
	}

	// -----------------------------------------------------------------------
	// Helpers
	// -----------------------------------------------------------------------

	/**
	 * Build a wa.me URL with a properly encoded phone number and message.
	 *
	 * @param  string $phone   Digits-only phone number with country code.
	 * @param  string $message Plain-text pre-filled message.
	 * @return string          Full wa.me URL.
	 */
	public static function build_wa_url( $phone, $message ) {
		$phone = preg_replace( '/[^0-9]/', '', (string) $phone );
		$url   = 'https://wa.me/' . $phone;
		if ( '' !== trim( $message ) ) {
			$url .= '?text=' . rawurlencode( $message );
		}
		return $url;
	}

	/**
	 * Return the HTML target attribute string for a given target value.
	 *
	 * @param  string $target '_blank' or anything else.
	 * @return string         ' target="_blank" rel="noopener noreferrer"' or ''.
	 */
	private function target_attr( $target ) {
		return ocwahello_target_attr( $target );
	}

	/**
	 * Build data-ocwahello-template / data-ocwahello-phone attribute string
	 * for variable substitution.  Returns '' when variables are disabled,
	 * or when phone or message is missing.
	 *
	 * @param  string $phone   Phone number (sanitized to digits internally).
	 * @param  string $message Raw message template (may contain {tokens}).
	 * @return string          HTML attribute string, already escaped.
	 */
	private function build_var_attrs( $phone, $message ) {
		if ( 'yes' !== $this->settings->get( 'variables_enable' ) ) {
			return '';
		}
		$phone = preg_replace( '/[^0-9]/', '', (string) $phone );
		if ( '' === $phone || '' === trim( $message ) ) {
			return '';
		}
		return ' data-ocwahello-template="' . esc_attr( $message ) . '"'
		     . ' data-ocwahello-phone="' . esc_attr( $phone ) . '"';
	}

	// -----------------------------------------------------------------------
	// [wa-hello] Shortcode
	// -----------------------------------------------------------------------

	/**
	 * Render the [wa-hello] shortcode.
	 *
	 * Supports optional agent="N" attribute (1-based) to target a specific agent.
	 *
	 * @param  array       $atts    Shortcode attributes.
	 * @param  string|null $content Inner content (unused).
	 * @return string               HTML output.
	 */
	public function render_shortcode( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'agent'   => '',
				'phone'   => '',
				'text'    => null,   // null = not specified; '' = explicitly empty (icon-only)
				'message' => '',
				'icon'    => '',
				'target'  => '',
				'align'   => '',     // 'left' | 'center' | 'right' | '' (inherit global default)
			),
			$atts,
			'wa-hello'
		);

		$show_icon = ( 'no' !== $atts['icon'] );

		// Resolve alignment: per-instance attribute overrides the global default.
		$align_raw = '' !== $atts['align'] ? $atts['align'] : $this->settings->get( 'shortcode_align', '' );
		$align     = in_array( $align_raw, array( 'left', 'center', 'right' ), true ) ? $align_raw : '';

		// Agent-specific override (bypasses GDPR).
		// When text is not explicitly set (null), default to icon-only so the builder
		// preview always matches the frontend output.
		if ( '' !== $atts['agent'] ) {
			$agent = OCWAHELLO_Agents::get_by_index( absint( $atts['agent'] ) );
			if ( $agent ) {
				$phone       = $agent['phone'];
				$message     = '' !== $atts['message'] ? $atts['message'] : ( ! empty( $agent['message'] ) ? $agent['message'] : $this->settings->get( 'shortcode_message' ) );
				$button_text = ( null !== $atts['text'] ) ? $atts['text'] : '';
				$target      = '' !== $atts['target'] ? $atts['target'] : $this->settings->get( 'shortcode_target' );
				$target_attr = $this->target_attr( $target );
				$wa_url      = self::build_wa_url( $phone, $message );
				$var_attrs   = $this->build_var_attrs( $phone, $message );
				ob_start();
				if ( '' !== $button_text ) {
					$this->render_shortcode_label_only( $wa_url, $target_attr, $button_text, $show_icon, $var_attrs, $align );
				} else {
					$this->render_shortcode_icon_only( $wa_url, $target_attr, $var_attrs, $align );
				}
				return ob_get_clean();
			}
		}

		// Direct phone attribute (bypasses GDPR).
		if ( '' !== $atts['phone'] ) {
			$phone       = preg_replace( '/[^0-9]/', '', $atts['phone'] );
			$message     = '' !== $atts['message'] ? $atts['message'] : $this->settings->get( 'shortcode_message' );
			$button_text = ( null !== $atts['text'] ) ? $atts['text'] : $this->settings->get( 'shortcode_text_button' );
			$target      = '' !== $atts['target'] ? $atts['target'] : $this->settings->get( 'shortcode_target' );
			$target_attr = $this->target_attr( $target );
			$wa_url      = self::build_wa_url( $phone, $message );
			$var_attrs   = $this->build_var_attrs( $phone, $message );
			ob_start();
			if ( '' !== $button_text ) {
				$this->render_shortcode_label_only( $wa_url, $target_attr, $button_text, $show_icon, $var_attrs, $align );
			} else {
				$this->render_shortcode_icon_only( $wa_url, $target_attr, $var_attrs, $align );
			}
			return ob_get_clean();
		}

		// Global settings path.
		$phone        = $this->settings->get( 'whatsapp_number' );
		$target       = '' !== $atts['target'] ? $atts['target'] : $this->settings->get( 'shortcode_target' );
		$message      = '' !== $atts['message'] ? $atts['message'] : $this->settings->get( 'shortcode_message' );
		$button_text  = ( null !== $atts['text'] ) ? $atts['text'] : $this->settings->get( 'shortcode_text_button' );
		$gdpr_enabled = $this->settings->get( 'gdpr_status_enable' );
		$gdpr_message = $this->settings->get( 'gdpr_message' );

		$target_attr            = $this->target_attr( $target );
		$wa_url                 = self::build_wa_url( $phone, $message );
		$var_attrs              = $this->build_var_attrs( $phone, $message );
		$gdpr_message_processed = do_shortcode( stripslashes( $gdpr_message ) );

		$has_gdpr  = ( 'yes' === $gdpr_enabled );
		$has_label = ( '' !== $button_text );

		ob_start();

		if ( $has_gdpr && $has_label ) {
			$this->render_shortcode_gdpr_with_label( $wa_url, $target_attr, $button_text, $gdpr_message_processed, $show_icon, $var_attrs, $align );
		} elseif ( $has_gdpr ) {
			$this->render_shortcode_gdpr_icon_only( $wa_url, $target_attr, $gdpr_message_processed, $var_attrs, $align );
		} elseif ( $has_label ) {
			$this->render_shortcode_label_only( $wa_url, $target_attr, $button_text, $show_icon, $var_attrs, $align );
		} else {
			$this->render_shortcode_icon_only( $wa_url, $target_attr, $var_attrs, $align );
		}

		return ob_get_clean();
	}

	/**
	 * Shortcode variant: GDPR checkbox + custom label.
	 *
	 * @param string $wa_url       WhatsApp URL.
	 * @param string $target_attr  HTML target attribute string.
	 * @param string $button_text  Button label text.
	 * @param string $gdpr_message Processed GDPR message HTML.
	 */
	private function render_shortcode_gdpr_with_label( $wa_url, $target_attr, $button_text, $gdpr_message, $show_icon = true, $var_attrs = '', $align = '' ) {
		$wrap_style = '' !== $align ? ' style="text-align:' . esc_attr( $align ) . '"' : '';
		?>
		<div class="ocwahello-shortcode-wrap"<?php echo $wrap_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() above ?>>
			<a href="<?php echo esc_url( $wa_url ); ?>"<?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="button"<?php echo $var_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() in build_var_attrs() ?>>
				<button type="button" id="ocwahello-sendbtn" class="gdpr_wa_button_input" disabled="disabled">
					<?php if ( $show_icon ) : ?>
						<?php echo ocwahello_svg_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php echo esc_html( $button_text ); ?>
				</button>
			</a>
			<div class="wa-hello-gdprchk">
				<label>
					<input type="checkbox" name="ocwahello_gdpr_agree" class="ocwahello-gdpr-checkbox" id="ocwahello-gdpr-chk">
					<p><?php echo wp_kses_post( $gdpr_message ); ?></p>
				</label>
			</div>
			<?php $this->render_gdpr_script(); ?>
		</div>
		<?php
	}

	/**
	 * Shortcode variant: GDPR checkbox, icon-only button (no label).
	 *
	 * @param string $wa_url       WhatsApp URL.
	 * @param string $target_attr  HTML target attribute string.
	 * @param string $gdpr_message Processed GDPR message HTML.
	 */
	private function render_shortcode_gdpr_icon_only( $wa_url, $target_attr, $gdpr_message, $var_attrs = '', $align = '' ) {
		$wrap_style = '' !== $align ? ' style="text-align:' . esc_attr( $align ) . '"' : '';
		?>
		<div class="ocwahello-shortcode-wrap"<?php echo $wrap_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() above ?>>
			<a href="<?php echo esc_url( $wa_url ); ?>"<?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="button"<?php echo $var_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() in build_var_attrs() ?>>
				<button type="button" id="ocwahello-sendbtn" class="shortcode_gdpr_nt" disabled="disabled">
					<?php echo ocwahello_svg_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</a>
			<div class="wa-hello-gdprchk">
				<label>
					<input type="checkbox" name="ocwahello_gdpr_agree" class="ocwahello-gdpr-checkbox" id="ocwahello-gdpr-chk">
					<p><?php echo wp_kses_post( $gdpr_message ); ?></p>
				</label>
			</div>
			<?php $this->render_gdpr_script(); ?>
		</div>
		<?php
	}

	/**
	 * Shortcode variant: custom label, no GDPR.
	 *
	 * @param string $wa_url      WhatsApp URL.
	 * @param string $target_attr HTML target attribute string.
	 * @param string $button_text Button label text.
	 */
	private function render_shortcode_label_only( $wa_url, $target_attr, $button_text, $show_icon = true, $var_attrs = '', $align = '' ) {
		$wrap_style = '' !== $align ? ' style="text-align:' . esc_attr( $align ) . '"' : '';
		?>
		<div class="ocwahello-shortcode-wrap"<?php echo $wrap_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() above ?>>
			<a href="<?php echo esc_url( $wa_url ); ?>"<?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="button"<?php echo $var_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() in build_var_attrs() ?>>
				<button type="button" class="gdpr_wa_button_input">
					<?php if ( $show_icon ) : ?>
						<?php echo ocwahello_svg_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php echo esc_html( $button_text ); ?>
				</button>
			</a>
		</div>
		<?php
	}

	/**
	 * Shortcode variant: icon-only link, no GDPR, no label.
	 *
	 * @param string $wa_url      WhatsApp URL.
	 * @param string $target_attr HTML target attribute string.
	 */
	private function render_shortcode_icon_only( $wa_url, $target_attr, $var_attrs = '', $align = '' ) {
		$wrap_style = '' !== $align ? ' style="text-align:' . esc_attr( $align ) . '"' : '';
		?>
		<div class="ocwahello-shortcode-wrap"<?php echo $wrap_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() above ?>>
			<a class="shortcode_wa_button_nt"
			   href="<?php echo esc_url( $wa_url ); ?>"
			   <?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			   <?php echo $var_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() in build_var_attrs() ?>
			   aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ); ?>">
				<?php echo ocwahello_svg_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Output the inline JS that toggles the GDPR button disabled state.
	 * Extracted to avoid duplication across the two GDPR variants.
	 */
	private function render_gdpr_script() {
		?>
		<script>
		( function() {
			var chk = document.getElementById( 'ocwahello-gdpr-chk' );
			var btn = document.getElementById( 'ocwahello-sendbtn' );
			if ( chk && btn ) {
				chk.addEventListener( 'change', function() {
					btn.disabled = ! this.checked;
				} );
			}
		} )();
		</script>
		<?php
	}

	// -----------------------------------------------------------------------
	// Floating Button
	// -----------------------------------------------------------------------

	/**
	 * Render the floating WhatsApp button (and optional tooltip) in wp_footer.
	 * Respects display rules and delegates to multi-agent popup when needed.
	 */
	public function render_floating_button() {
		$floating = $this->settings->get( 'floating_button' );
		$phone    = $this->settings->get( 'whatsapp_number' );

		if ( 'yes' !== $floating || '' === $phone ) {
			return;
		}

		// Visibility rules check.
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
		if ( 1 === count( $active_agents ) ) {
			$agent   = $active_agents[0];
			$phone   = ! empty( $agent['phone'] ) ? $agent['phone'] : $phone;
			$message = ! empty( $agent['message'] ) ? $agent['message'] : $this->settings->get( 'floating_message' );
		} else {
			$message = $this->settings->get( 'floating_message' );
		}

		$wa_url          = self::build_wa_url( $phone, $message );
		$var_attrs       = $this->build_var_attrs( $phone, $message );
		$target_attr     = $this->target_attr( $target );
		$position_css    = ( 'left' === $position ) ? 'left:20px;' : 'right:20px;';
		$tooltip_side    = ( 'left' === $position ) ? 'left:85px;' : 'right:85px;';

		// Tag with agent index so ocwahello-availability.js can check the shift.
		$agent_index_attr = ( 1 === count( $active_agents ) ) ? ' data-agent-index="0"' : '';
		// Tag with agent name so ocwahello-analytics.js can record per-agent clicks.
		$agent_name_attr  = ( 1 === count( $active_agents ) && ! empty( $active_agents[0]['name'] ) )
			? ' data-ocwahello-agent="' . esc_attr( $active_agents[0]['name'] ) . '"'
			: '';

		// Style template.
		$btn_style       = ocwahello_sanitize_floating_btn_style( $this->settings->get( 'floating_button_style', 'circle' ) );
		$btn_label       = $this->settings->get( 'floating_button_label', '' );
		$btn_extra_class = ( 'circle' !== $btn_style ) ? ' floating_button--' . $btn_style : '';

		// Tooltip — disabled for pill style (label text serves the same purpose).
		$tooltip_enabled = $this->settings->get( 'floating_tooltip_enable' );
		$tooltip_text    = $this->settings->get( 'floating_tooltip' );
		$show_tooltip    = ( 'yes' === $tooltip_enabled && '' !== $tooltip_text && 'pill' !== $btn_style );
		?>
		<div class="ocwahello-floating-wrap">
			<a class="floating_button<?php echo esc_attr( $btn_extra_class ); ?>"
			   href="<?php echo esc_url( $wa_url ); ?>"
			   role="button"
			   aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ); ?>"
			   style="<?php echo esc_attr( $position_css ); ?>"
			   <?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			   <?php echo $agent_index_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			   <?php echo $agent_name_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — escaped via esc_attr() above ?>
			   <?php echo $var_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() in build_var_attrs() ?>
			>
				<?php echo ocwahello_svg_whatsapp_float(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( 'pill' === $btn_style && '' !== $btn_label ) : ?>
					<span class="ocwahello-float-label"><?php echo esc_html( $btn_label ); ?></span>
				<?php endif; ?>
			</a>
			<?php if ( $show_tooltip ) : ?>
			<div class="label-container" style="<?php echo esc_attr( $tooltip_side ); ?>">
				<?php if ( 'left' === $position ) : ?>
					<span class="label-arrow-left"></span>
					<div class="label-text"><?php echo esc_html( $tooltip_text ); ?></div>
				<?php else : ?>
					<div class="label-text"><?php echo esc_html( $tooltip_text ); ?></div>
					<span class="label-arrow-right"></span>
				<?php endif; ?>
			</div>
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
		$hide_shortcode = $this->settings->get( 'hide_button' );
		$hide_floating  = $this->settings->get( 'floating_hide_mobile' );

		$css = '';

		if ( 'yes' === $hide_shortcode ) {
			$css .= '
.gdpr_wa_button_input,.gdpr_wa_button_input_nt,
.shortcode_wa_button_nt,a.shortcode_wa_button_nt,
.wa-hello-gdprchk p,.wa-hello-gdprchk input[type=checkbox]{display:none!important}
@media only screen and (max-width:768px){
.gdpr_wa_button_input,.gdpr_wa_button_input_nt,
.shortcode_wa_button_nt,a.shortcode_wa_button_nt{display:inline-flex!important}
.wa-hello-gdprchk p,.wa-hello-gdprchk input[type=checkbox]{display:inline-block!important}}';
		}

		if ( 'yes' === $hide_floating ) {
			$css .= '
@media only screen and (max-width:768px){
.ocwahello-floating-wrap{display:none!important}}';
		}

		if ( '' !== $css ) {
			echo '<style id="ocwahello-visibility-css">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	// -----------------------------------------------------------------------
	// GDPR shortcode
	// -----------------------------------------------------------------------

	/**
	 * Register the [gdpr] shortcode when GDPR notice is enabled.
	 */
	public function register_gdpr_shortcode() {
		if ( 'yes' !== $this->settings->get( 'gdpr_status_enable' ) ) {
			return;
		}
		add_shortcode( 'gdpr', array( $this, 'render_gdpr_link' ) );
	}

	/**
	 * Render the [gdpr] shortcode — a link to the Privacy Policy page.
	 *
	 * @return string HTML anchor or empty string.
	 */
	public function render_gdpr_link() {
		$page_slug = $this->settings->get( 'gdpr_privacy_page' );
		if ( '' === $page_slug ) {
			return '';
		}

		$page = get_page_by_path( $page_slug );
		if ( ! $page ) {
			return '';
		}

		return sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer"><strong>%s</strong></a>',
			esc_url( get_permalink( $page ) ),
			esc_html( get_the_title( $page ) )
		);
	}
}
