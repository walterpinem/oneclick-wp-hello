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
 * @link       https://walterpinem.me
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
define( 'OCWAHELLO_SVG_PATHS',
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
 * Return the WhatsApp SVG icon markup for inline/shortcode buttons.
 *
 * @param  string $class  Extra CSS class(es) on the wrapper span.
 * @param  string $size   Inline width/height style value, e.g. '22px'.
 * @return string         Safe HTML — already escaped.
 */
function ocwahello_svg_whatsapp( $class = 'ocwahello-btn-icon', $size = '22px' ) {
	$style = $size ? ' style="width:' . esc_attr( $size ) . ';height:' . esc_attr( $size ) . ';display:inline-flex;align-items:center;flex-shrink:0"' : '';
	return '<span class="' . esc_attr( $class ) . '"' . $style . ' aria-hidden="true">'
		. '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" role="img" focusable="false">'
		. OCWAHELLO_SVG_PATHS
		. '</svg>'
		. '</span>';
}

/**
 * Return the WhatsApp SVG icon for the floating button (CSS-sized via stylesheet).
 *
 * @return string Safe HTML — already escaped.
 */
function ocwahello_svg_whatsapp_float() {
	return '<span class="ocwahello-float-icon" aria-hidden="true">'
		. '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" role="img" focusable="false">'
		. OCWAHELLO_SVG_PATHS
		. '</svg>'
		. '</span>';
}
