<?php
/**
 * Appearance / style customization for OneClick WP Hello.
 *
 * Outputs a single <style> block in the head with CSS custom properties
 * derived from the user's appearance settings.  All button elements
 * reference these variables, so one block controls everything.
 *
 * Settings managed here:
 *   btn_bg_color       — button background (#25d366 default)
 *   btn_text_color     — button icon/text color (#ffffff default)
 *   btn_hover_color    — hover background (#21bd5b default)
 *   btn_size           — 'small' | 'medium' | 'large'
 *   sc_icon            — one of ICONS
 *   sc_icon_image      — attachment ID, for the icon "image"
 *   sc_icon_position   — 'before' | 'after' the text
 *   sc_icon_size       — px, or 0: goes with the size
 *   btn_border_radius  — 'pill' | 'rounded' | 'square'
 *   btn_pulse          — '' | 'always' | 'timed'
 *   btn_pulse_seconds  — seconds before pulse stops (when mode = 'timed')
 *   btn_shadow         — 'yes' | ''
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Appearance
 */
class OCWAHELLO_Appearance {

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * Size map: setting value → pixel dimensions.
	 *
	 * - btn      — floating button width/height
	 * - icon     — floating button SVG icon width/height
	 * - pad      — shortcode text-button padding (asymmetric — pill/rectangular shape)
	 * - icon_pad — shortcode icon-only button padding (equal on all sides → square → circle)
	 */
	const SIZE_MAP = array(
		'small'  => array(
			'btn'      => '48px',
			'icon'     => '24px',
			'pad'      => '4px 18px',
			'icon_pad' => '8px',
			'sc_icon'  => 16,
		),
		'medium' => array(
			'btn'      => '60px',
			'icon'     => '30px',
			'pad'      => '5px 25px',
			'icon_pad' => '10px',
			'sc_icon'  => 18,
		),
		'large'  => array(
			'btn'      => '72px',
			'icon'     => '36px',
			'pad'      => '7px 32px',
			'icon_pad' => '10px',
			'sc_icon'  => 22,
		),
	);

	/** Border-radius map. */
	const RADIUS_MAP = array(
		'pill'    => '50px',
		'rounded' => '8px',
		'square'  => '3px',
	);

	/**
	 * The icons to choose from, for the contact and the share button. "yes" is WhatsApp's and "no" is none,
	 * as in [wa-hello icon="no"]. The first one is the default.
	 */
	const ICONS = array(
		'sc_icon'    => array( 'yes', 'no', 'chat', 'phone', 'send', 'support', 'image' ),
		'share_icon' => array( 'yes', 'no', 'share', 'send', 'image' ),
	);

	/** The shadow under a button. */
	const SHADOW = '0 8px 25px -5px rgba(45,62,79,.3)';

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;
		add_action( 'wp_enqueue_scripts', array( $this, 'output_styles' ), 100 );
		add_action( 'enqueue_block_assets', array( $this, 'add_editor_styles' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_builder_styles' ), 20 );
	}

	/** The same rules for the blocks in the editor. */
	public function add_editor_styles() {
		if ( is_admin() ) {
			wp_add_inline_style( 'ocwahello-main', $this->get_css() );
		}
	}

	/**
	 * And for the previews in the Shortcode Builder.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function add_builder_styles( $hook_suffix ) {
		if ( false !== strpos( $hook_suffix, 'whatsapp-hello' ) ) {
			wp_add_inline_style( 'ocwahello-main', $this->get_css() );
		}
	}

	/**
	 * The icon of a shortcode or share button.
	 *
	 * @param  string $size  'small' | 'medium' | 'large'.
	 * @param  int    $own   Its own size in px, or 0 to go with the size of the button.
	 * @param  string $icon  One of ICONS. For "no", and for an image that is gone, WhatsApp's: a button without text needs one.
	 * @param  int    $image Attachment ID, for the icon "image".
	 * @return string
	 */
	public static function button_icon( $size, $own, $icon, $image ) {
		$px  = (int) $own > 0 ? (int) $own : ( self::SIZE_MAP[ $size ] ?? self::SIZE_MAP['medium'] )['sc_icon'];
		$url = 'image' === $icon ? wp_get_attachment_image_url( $image, 'medium' ) : ''; // Not "thumbnail", which is cropped.
		return ocwahello_icon_box(
			$url ? '<img src="' . esc_url( $url ) . '" alt="" width="' . $px . '" height="' . $px . '">' : ocwahello_svg( in_array( $icon, array( 'no', 'image' ), true ) ? 'yes' : $icon ),
			'ocwahello-btn-icon',
			$px . 'px'
		);
	}

	/**
	 * The look of one saved button, as custom properties for its wrapper. The rules in get_css() use them.
	 *
	 * @param  array<string,string> $button See OCWAHELLO_Buttons::blank().
	 * @return string
	 */
	public static function custom_properties( array $button ) {
		$size = self::SIZE_MAP[ $button['size'] ] ?? self::SIZE_MAP['medium'];
		$list = array(
			'bg'       => $button['bg_color'],
			'color'    => $button['text_color'],
			'hover'    => $button['hover_color'],
			'radius'   => self::RADIUS_MAP[ $button['border_radius'] ] ?? self::RADIUS_MAP['pill'],
			'shadow'   => 'yes' === $button['shadow'] ? self::SHADOW : 'none',
			'pad'      => $size['pad'],
			'icon-pad' => $size['icon_pad'],
		);
		$css  = '';
		foreach ( $list as $name => $value ) {
			$css .= '--ocwahello-' . $name . ':' . $value . ';';
		}
		return $css;
	}

	/**
	 * Add the rules on a handle without a file, and late, so that they come after the stylesheets.
	 */
	public function output_styles() {
		wp_register_style( 'ocwahello-appearance', false, array( 'ocwahello-main' ), OCWAHELLO_VERSION );
		wp_add_inline_style( 'ocwahello-appearance', $this->get_css() );
		wp_enqueue_style( 'ocwahello-appearance' );
	}

	/**
	 * The rules for the chosen colours, sizes, corners, shadows and pulse.
	 *
	 * @return string
	 */
	private function get_css() {
		// ── Shortcode button ─────────────────────────────────────────────────
		$sc_bg     = $this->sanitize_color( $this->settings->get( 'sc_bg_color', '#25d366' ) );
		$sc_text   = $this->sanitize_color( $this->settings->get( 'sc_text_color', '#ffffff' ) );
		$sc_hover  = $this->sanitize_color( $this->settings->get( 'sc_hover_color', '#21bd5b' ) );
		$sc_size   = $this->settings->get( 'sc_size', 'medium' );
		$sc_radius = $this->settings->get( 'sc_border_radius', 'pill' );
		$sc_shadow = $this->settings->get( 'sc_shadow', 'yes' );

		$sc_sv  = self::SIZE_MAP[ $sc_size ] ?? self::SIZE_MAP['medium'];
		$sc_rv  = self::RADIUS_MAP[ $sc_radius ] ?? self::RADIUS_MAP['pill'];
		$sc_shv = ( 'yes' === $sc_shadow ) ? self::SHADOW : 'none';

		// ── Floating button ──────────────────────────────────────────────────
		$fl_bg     = $this->sanitize_color( $this->settings->get( 'btn_bg_color', '#25d366' ) );
		$fl_text   = $this->sanitize_color( $this->settings->get( 'btn_text_color', '#ffffff' ) );
		$fl_hover  = $this->sanitize_color( $this->settings->get( 'btn_hover_color', '#21bd5b' ) );
		$fl_size   = $this->settings->get( 'btn_size', 'medium' );
		$fl_shadow = $this->settings->get( 'btn_shadow', 'yes' );
		$pulse     = $this->settings->get( 'btn_pulse', '' );
		$tt_bg     = $this->sanitize_color( $this->settings->get( 'tooltip_bg_color', '#1a1a1a' ) );
		$tt_text   = $this->sanitize_color( $this->settings->get( 'tooltip_text_color', '#ffffff' ) );

		$fl_sv  = self::SIZE_MAP[ $fl_size ] ?? self::SIZE_MAP['medium'];
		$fl_shv = ( 'yes' === $fl_shadow ) ? self::SHADOW : 'none';
		$bottom = (int) $this->settings->get( 'btn_bottom' );
		$fl_up  = $bottom > 0 ? " --ocwahello-bottom: {$bottom}px;" : '';

		// ── Share button ─────────────────────────────────────────────────────
		$sh_bg     = $this->sanitize_color( $this->settings->get( 'share_bg_color', '#25d366' ) );
		$sh_text   = $this->sanitize_color( $this->settings->get( 'share_text_color', '#ffffff' ) );
		$sh_hover  = $this->sanitize_color( $this->settings->get( 'share_hover_color', '#21bd5b' ) );
		$sh_size   = $this->settings->get( 'share_size', 'medium' );
		$sh_radius = $this->settings->get( 'share_border_radius', 'pill' );
		$sh_shadow = $this->settings->get( 'share_shadow', 'yes' );

		$sh_sv  = self::SIZE_MAP[ $sh_size ] ?? self::SIZE_MAP['medium'];
		$sh_rv  = self::RADIUS_MAP[ $sh_radius ] ?? self::RADIUS_MAP['pill'];
		$sh_shv = ( 'yes' === $sh_shadow ) ? self::SHADOW : 'none';

		// OneClick Chat to Order styles the same class names, partly in the page footer, so next to it these rules need more weight.
		$beside = wp_style_is( 'wa_order_style' );
		$sc     = ':where(.ocwahello-shortcode-wrap)';
		$fl     = $beside ? '.ocwahello-floating-wrap' : ':where(.ocwahello-floating-wrap)';

		$css = "
:root { --ocwahello-size: {$fl_sv['btn']};{$fl_up} }

/* Shortcode button. A saved button can have a look of its own, see custom_properties(). */
{$sc} .gdpr_wa_button_input,{$sc} .shortcode_gdpr_nt,{$sc} .shortcode_wa_button_nt {
	background: var(--ocwahello-bg, {$sc_bg}) !important;
	color: var(--ocwahello-color, {$sc_text}) !important;
	border-radius: var(--ocwahello-radius, {$sc_rv}) !important;
	box-shadow: var(--ocwahello-shadow, {$sc_shv}) !important;
	padding: var(--ocwahello-pad, {$sc_sv['pad']}) !important;
}
/* Icon only: equal padding makes it a circle */
{$sc} .shortcode_gdpr_nt,{$sc} .shortcode_wa_button_nt {
	padding: var(--ocwahello-icon-pad, {$sc_sv['icon_pad']}) !important;
}
{$sc} > a:hover:where(:not([aria-disabled])),{$sc} .ocwahello-agents-trigger:hover:where(:not([aria-disabled])) {
	background: var(--ocwahello-hover, {$sc_hover}) !important;
}

/* Floating button */
{$fl} .floating_button {
	background-color: {$fl_bg} !important;
	color: {$fl_text} !important;
	width: {$fl_sv['btn']} !important;
	height: {$fl_sv['btn']} !important;
	border-radius: 50px !important;
	box-shadow: {$fl_shv} !important;
}
{$fl} .floating_button:hover {
	background-color: {$fl_hover} !important;
}
{$fl} .ocwahello-float-icon {
	width: {$fl_sv['icon']} !important;
	height: {$fl_sv['icon']} !important;
}
/* Pill: as wide as its text. Two classes, to win over the size above. */
{$fl} .floating_button.floating_button--pill {
	width: auto !important;
	min-width: {$fl_sv['btn']} !important;
	max-width: calc(100vw - 40px) !important;
	padding: 0 20px 0 14px !important;
	gap: 10px !important;
}
{$fl} .floating_button.floating_button--square {
	border-radius: 16px !important;
}

/* Share button */
.ocwahello-share-button {
	background: {$sh_bg} !important;
	color: {$sh_text} !important;
	border-radius: {$sh_rv} !important;
	box-shadow: {$sh_shv} !important;
	padding: {$sh_sv['pad']} !important;
}
.ocwahello-share-button:hover {
	background: {$sh_hover} !important;
}

/* Text beside the floating button */
{$fl} .label-text  { background: {$tt_bg} !important; color: {$tt_text} !important; }
{$fl} .label-arrow-left,{$fl} .label-arrow-right { color: {$tt_bg}; }

/* Agent list. The Minimal and Dark styles have colours of their own. */
.ocwahello-popup-header,.ocwahello-agent-avatar { background: {$fl_bg}; color: {$fl_text}; }
.ocwahello-agent-arrow { color: {$fl_bg}; }
{$sc} .ocwahello-popup-header,{$sc} .ocwahello-agent-avatar { background: var(--ocwahello-bg, {$sc_bg}); color: var(--ocwahello-color, {$sc_text}); }
{$sc} .ocwahello-agent-arrow { color: var(--ocwahello-bg, {$sc_bg}); }
";

		// On a layer of its own, because the shadow of the button itself is fixed.
		if ( 'always' === $pulse || 'timed' === $pulse ) {
			$times = 'always' === $pulse ? 'infinite' : max( 1, round( (int) $this->settings->get( 'btn_pulse_seconds' ) / 1.8 ) );
			$css  .= "
@keyframes ocwahello-pulse {
	from    { box-shadow: 0 0 0 0 {$fl_bg}; opacity: .5; }
	70%, to { box-shadow: 0 0 0 14px {$fl_bg}; opacity: 0; }
}
{$fl} .floating_button::after {
	content: '';
	position: absolute;
	inset: 0;
	border-radius: inherit;
	pointer-events: none;
	animation: ocwahello-pulse 1.8s ease-out {$times};
}
";
		}

		if ( $beside ) {
			$left = 'left' === $this->settings->get( 'floating_button_position' );
			$side = $left ? 'left' : 'right';
			$off  = $left ? 'right' : 'left';
			$css .= "
{$fl} .floating_button::before,.ocwahello-shortcode-wrap a::before,.ocwahello-shortcode-wrap button::before { content: none !important; }
{$fl} .floating_button { {$off}: auto !important; {$side}: 20px !important; bottom: var(--ocwahello-bottom, 20px) !important; margin: 0 !important; padding: 0 !important; }
{$fl} .label-container { {$off}: auto !important; bottom: var(--ocwahello-bottom, 20px) !important; display: flex !important; }
{$fl} .label-text { display: block !important; padding: 7px 12px !important; border-radius: 6px !important; font-size: 13px !important; }
@media (max-width: 768px) { {$fl} .floating_button,{$fl} .label-container { bottom: var(--ocwahello-bottom, 10px) !important; } }
.ocwahello-shortcode-wrap a,.ocwahello-shortcode-wrap .ocwahello-agents-trigger { min-height: 0 !important; letter-spacing: normal !important; }
.ocwahello-shortcode-wrap .shortcode_wa_button_nt { margin: 0 !important; }
";
		}

		return $css;
	}

	/**
	 * Sanitize a hex color value.
	 *
	 * @param  string $color Raw color string.
	 * @return string        Sanitized hex color or the default green.
	 */
	private function sanitize_color( $color ) {
		$color = sanitize_hex_color( $color );
		return $color ? $color : '#25d366';
	}
}
