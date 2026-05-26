<?php
/**
 * WhatsApp Share Button for OneClick WP Hello.
 *
 * Provides the [wa-hello-share] shortcode and optional auto-injection
 * above/below post content.  The share link pre-fills a configurable
 * message template that supports dynamic variables resolved client-side
 * via ocwahello-variables.js.
 *
 * Supported variables (resolved in JS at click time):
 *   {page_title}   — current post/page title
 *   {page_url}     — current post/page permalink
 *   {site_name}    — site name from WP General Settings
 *   {current_date} — current date in WP date format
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
 * Class OCWAHELLO_Share
 */
class OCWAHELLO_Share {

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * Constructor — wire up hooks.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;

		add_shortcode( 'wa-hello-share', array( $this, 'render_shortcode' ) );
		add_filter( 'the_content', array( $this, 'auto_inject' ) );
	}

	// -----------------------------------------------------------------------
	// [wa-hello-share] Shortcode
	// -----------------------------------------------------------------------

	/**
	 * Render the [wa-hello-share] shortcode.
	 *
	 * Accepts optional inline overrides:
	 *   text     — button label text
	 *   template — share message template (supports {page_title}, {page_url})
	 *   class    — extra CSS class(es) on the wrapper
	 *
	 * @param  array  $atts    Shortcode attributes.
	 * @param  string $content Unused inner content.
	 * @return string          HTML output.
	 */
	public function render_shortcode( $atts, $content = null ) {
		$atts = shortcode_atts(
			array(
				'text'     => '',
				'template' => '',
				'class'    => '',
				'align'    => '', // 'left' | 'center' | 'right' | '' (inherit global default)
			),
			$atts,
			'wa-hello-share'
		);

		// Sanitize inline overrides.
		$override_text     = sanitize_text_field( $atts['text'] );
		$override_template = sanitize_textarea_field( $atts['template'] );
		$extra_class       = sanitize_html_class( $atts['class'] );

		// Resolve alignment: per-instance attribute overrides the global default.
		$align_raw = '' !== $atts['align'] ? $atts['align'] : $this->settings->get( 'share_align', '' );
		$align     = in_array( $align_raw, array( 'left', 'center', 'right' ), true ) ? $align_raw : '';

		return $this->render_button( $override_text, $override_template, $extra_class, $align );
	}

	// -----------------------------------------------------------------------
	// Auto-injection into post content
	// -----------------------------------------------------------------------

	/**
	 * Auto-inject the share button above and/or below post content.
	 *
	 * Respects the placement setting and post-type whitelist.
	 * Does not inject on admin, feeds, or when the share button is disabled.
	 *
	 * @param  string $content Post content HTML.
	 * @return string          Modified post content.
	 */
	public function auto_inject( $content ) {
		if ( ! $this->should_auto_inject() ) {
			return $content;
		}

		$align_raw = $this->settings->get( 'share_align', '' );
		$align     = in_array( $align_raw, array( 'left', 'center', 'right' ), true ) ? $align_raw : '';
		$button    = $this->render_button( '', '', '', $align );
		$placement = $this->settings->get( 'share_placement' );

		switch ( $placement ) {
			case 'above':
				return $button . $content;
			case 'below':
				return $content . $button;
			case 'both':
				return $button . $content . $button;
			default:
				return $content;
		}
	}

	/**
	 * Determine whether auto-injection should run for the current request.
	 *
	 * @return bool
	 */
	private function should_auto_inject() {
		// Must be enabled.
		if ( 'yes' !== $this->settings->get( 'share_button_enable' ) ) {
			return false;
		}

		// Placement must not be 'manual'.
		$placement = $this->settings->get( 'share_placement' );
		if ( '' === $placement || 'manual' === $placement ) {
			return false;
		}

		// Only on singular posts/pages (not archives, feeds, admin).
		if ( ! is_singular() ) {
			return false;
		}

		// Check post-type whitelist.
		$allowed_types = $this->settings->get( 'share_post_types' );
		if ( ! is_array( $allowed_types ) || empty( $allowed_types ) ) {
			return false;
		}

		$current_type = get_post_type();
		if ( ! in_array( $current_type, $allowed_types, true ) ) {
			return false;
		}

		// Device visibility.
		$device = $this->settings->get( 'share_device_visibility' );
		if ( 'mobile_only' === $device && ! wp_is_mobile() ) {
			return false;
		}
		if ( 'desktop_only' === $device && wp_is_mobile() ) {
			return false;
		}

		return true;
	}

	// -----------------------------------------------------------------------
	// Button renderer
	// -----------------------------------------------------------------------

	/**
	 * Build and return the share button HTML.
	 *
	 * The wa.me URL is built with a placeholder message that contains the
	 * raw template string.  The JS in ocwahello-variables.js replaces
	 * {page_title}, {page_url}, {site_name}, {current_date} at click time,
	 * then updates the href before following the link.
	 *
	 * @param  string $override_text     Optional button label override.
	 * @param  string $override_template Optional message template override.
	 * @param  string $extra_class       Optional extra CSS class.
	 * @return string                    HTML output.
	 */
	private function render_button( $override_text, $override_template, $extra_class, $align = '' ) {
		$phone    = $this->settings->get( 'whatsapp_number' );
		$phone    = preg_replace( '/[^0-9]/', '', $phone );

		// Use inline override if provided, otherwise fall back to global setting.
		$button_text = '' !== $override_text
			? $override_text
			: $this->settings->get( 'share_button_text' );

		$template = '' !== $override_template
			? $override_template
			: $this->settings->get( 'share_message_template' );

		// Default template if nothing is configured.
		if ( '' === $template ) {
			/* translators: default WhatsApp share message template — {page_title} and {page_url} are replaced by JS */
			$template = esc_html__( '{page_title} - {page_url}', 'oneclick-whatsapp-hello' );
		}

		if ( '' === $button_text ) {
			$button_text = esc_html__( 'Share on WhatsApp', 'oneclick-whatsapp-hello' );
		}

		// Build the base wa.me URL.  The template is URL-encoded as-is here;
		// the JS will decode it, substitute variables, then re-encode before
		// navigating.  We store the raw template in a data attribute so JS
		// can access it without having to decode the href.
		$wa_url = 'https://wa.me/' . $phone . '?text=' . rawurlencode( $template );

		$target      = $this->settings->get( 'share_target' );
		$target_attr = ocwahello_target_attr( $target );

		$wrapper_class = 'ocwahello-share-wrap';
		if ( '' !== $extra_class ) {
			$wrapper_class .= ' ' . $extra_class;
		}
		$wrap_style = '' !== $align ? ' style="text-align:' . esc_attr( $align ) . '"' : '';

		ob_start();
		?>
		<div class="<?php echo esc_attr( $wrapper_class ); ?>"<?php echo $wrap_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — built via esc_attr() above ?>>
			<a class="ocwahello-share-btn"
			   href="<?php echo esc_url( $wa_url ); ?>"
			   data-ocwahello-template="<?php echo esc_attr( $template ); ?>"
			   data-ocwahello-phone="<?php echo esc_attr( $phone ); ?>"
			   role="button"
			   aria-label="<?php esc_attr_e( 'Share on WhatsApp', 'oneclick-whatsapp-hello' ); ?>"
			   <?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			>
				<button type="button" class="ocwahello-share-button">
					<?php echo ocwahello_svg_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo esc_html( $button_text ); ?>
				</button>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}
}
