<?php
/**
 * SVG icon helpers for OneClick WP Hello.
 *
 * Provides inline SVG markup for the WhatsApp icon so no external
 * font library (FontAwesome) is needed.  All icons are self-contained,
 * accessible, and render reliably across all browsers and themes.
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
 * WhatsApp SVG path data — shared between all icon helpers.
 *
 * @internal
 */
define(
	'OCWAHELLO_SVG_PATHS',
	'<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15'
	. '-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475'
	. '-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52'
	. '.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207'
	. '-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372'
	. '-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2'
	. ' 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719'
	. ' 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"'
	. ' /><path d="M12 0C5.373 0 0 5.373 0 12c0 2.123.554 4.118 1.528 5.845L.057 23.492'
	. 'a.75.75 0 0 0 .921.921l5.684-1.484A11.945 11.945 0 0 0 12 24c6.627 0 12-5.373 12-12'
	. 'S18.627 0 12 0zm0 21.818a9.818 9.818 0 0 1-5.006-1.373l-.36-.214-3.724.973.993-3.63'
	. '-.234-.374A9.818 9.818 0 1 1 12 21.818z"'
	. ' />'
);

/**
 * The other icons to choose from, and "no" and "image" for the tiles in the settings.
 *
 * From Bootstrap Icons 1.11.3, https://icons.getbootstrap.com
 * Copyright (c) 2019-2024 The Bootstrap Authors, MIT License: https://github.com/twbs/icons/blob/main/LICENSE
 *
 * @internal
 */
const OCWAHELLO_SVG_ICONS = array(
	'chat'    => '<path d="M16 8c0 3.866-3.582 7-8 7a9 9 0 0 1-2.347-.306c-.584.296-1.925.864-4.181 1.234-.2.032-.352-.176-.273-.362.354-.836.674-1.95.77-2.966C.744 11.37 0 9.76 0 8c0-3.866 3.582-7 8-7s8 3.134 8 7M5 8a1 1 0 1 0-2 0 1 1 0 0 0 2 0m4 0a1 1 0 1 0-2 0 1 1 0 0 0 2 0m3 1a1 1 0 1 0 0-2 1 1 0 0 0 0 2"/>',
	'phone'   => '<path fill-rule="evenodd" d="M1.885.511a1.745 1.745 0 0 1 2.61.163L6.29 2.98c.329.423.445.974.315 1.494l-.547 2.19a.68.68 0 0 0 .178.643l2.457 2.457a.68.68 0 0 0 .644.178l2.189-.547a1.75 1.75 0 0 1 1.494.315l2.306 1.794c.829.645.905 1.87.163 2.611l-1.034 1.034c-.74.74-1.846 1.065-2.877.702a18.6 18.6 0 0 1-7.01-4.42 18.6 18.6 0 0 1-4.42-7.009c-.362-1.03-.037-2.137.703-2.877z"/>',
	'send'    => '<path d="M15.964.686a.5.5 0 0 0-.65-.65L.767 5.855H.766l-.452.18a.5.5 0 0 0-.082.887l.41.26.001.002 4.995 3.178 3.178 4.995.002.002.26.41a.5.5 0 0 0 .886-.083zm-1.833 1.89L6.637 10.07l-.215-.338a.5.5 0 0 0-.154-.154l-.338-.215 7.494-7.494 1.178-.471z"/>',
	'support' => '<path d="M8 1a5 5 0 0 0-5 5v1h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a6 6 0 1 1 12 0v6a2.5 2.5 0 0 1-2.5 2.5H9.366a1 1 0 0 1-.866.5h-1a1 1 0 1 1 0-2h1a1 1 0 0 1 .866.5H11.5A1.5 1.5 0 0 0 13 12h-1a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1h1V6a5 5 0 0 0-5-5"/>',
	'share'   => '<path d="M11 2.5a2.5 2.5 0 1 1 .603 1.628l-6.718 3.12a2.5 2.5 0 0 1 0 1.504l6.718 3.12a2.5 2.5 0 1 1-.488.876l-6.718-3.12a2.5 2.5 0 1 1 0-3.256l6.718-3.12A2.5 2.5 0 0 1 11 2.5"/>',
	'no'      => '<path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M11.354 4.646a.5.5 0 0 0-.708 0l-6 6a.5.5 0 0 0 .708.708l6-6a.5.5 0 0 0 0-.708"/>',
	'image'   => '<path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/><path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/>',
);

/**
 * One icon, in the color of the text around it.
 *
 * @param  string $name Key of OCWAHELLO_SVG_ICONS. Any other gives the WhatsApp icon.
 * @return string       Safe HTML.
 */
function ocwahello_svg( $name ) {
	$other = OCWAHELLO_SVG_ICONS[ $name ] ?? '';
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . ( $other ? '16 16' : '24 24' ) . '" fill="currentColor" aria-hidden="true" focusable="false">' . ( $other ? $other : OCWAHELLO_SVG_PATHS ) . '</svg>';
}

/**
 * Put an icon in the box that gives it its size.
 *
 * @param  string $icon      Safe HTML: the svg or img.
 * @param  string $css_class CSS class of the box.
 * @param  string $size      Width and height, e.g. '22px'.
 * @return string            Safe HTML.
 */
function ocwahello_icon_box( $icon, $css_class, $size ) {
	return '<span class="' . esc_attr( $css_class ) . '" style="width:' . esc_attr( $size ) . ';height:' . esc_attr( $size ) . ';display:inline-flex;align-items:center;flex-shrink:0" aria-hidden="true">' . $icon . '</span>';
}

/**
 * Return the WhatsApp SVG icon markup for inline/shortcode buttons.
 *
 * @param  string $css_class CSS class on the wrapper span.
 * @param  string $size      Width and height, e.g. '22px'.
 * @return string            Safe HTML — already escaped.
 */
function ocwahello_svg_whatsapp( $css_class = 'ocwahello-btn-icon', $size = '22px' ) {
	return ocwahello_icon_box( ocwahello_svg( 'yes' ), $css_class, $size );
}

/**
 * Return the WhatsApp SVG icon for the floating button (CSS-sized via stylesheet).
 *
 * @return string Safe HTML — already escaped.
 */
function ocwahello_svg_whatsapp_float() {
	return '<span class="ocwahello-float-icon" aria-hidden="true">'
		. '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">'
		. OCWAHELLO_SVG_PATHS
		. '</svg>'
		. '</span>';
}
