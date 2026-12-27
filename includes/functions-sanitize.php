<?php
/**
 * Shared sanitization helper functions for OneClick WP Hello.
 *
 * These are standalone functions (not methods) so they can be passed
 * directly as sanitize_callback strings to register_setting().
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
 * Sanitize a WhatsApp phone number — digits only. Arabic and Persian digits become 0 to 9.
 *
 * @param  mixed $value Raw input.
 * @return string       Digits-only string.
 */
function ocwahello_sanitize_phone_number( $value ) {
	$value = str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), range( 0, 9 ), (string) $value );
	$value = str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ), $value );
	return preg_replace( '/[^0-9]/', '', $value );
}

/**
 * Sanitize a checkbox value — returns 'yes' or empty string.
 *
 * @param  mixed $value Raw input.
 * @return string       'yes' or ''.
 */
function ocwahello_sanitize_checkbox( $value ) {
	return ( 'yes' === $value ) ? 'yes' : '';
}

/**
 * Sanitize a link target — returns '_blank' or '_self'.
 *
 * @param  mixed $value Raw input.
 * @return string       '_blank' or '_self'.
 */
function ocwahello_sanitize_target( $value ) {
	return ( '_blank' === $value ) ? '_blank' : '_self';
}

/**
 * Sanitize floating button position — returns 'left' or 'right'.
 *
 * @param  mixed $value Raw input.
 * @return string       'left' or 'right'.
 */
function ocwahello_sanitize_position( $value ) {
	return ( 'left' === $value ) ? 'left' : 'right';
}

/**
 * Sanitize share button placement — returns one of the allowed values.
 *
 * @param  mixed $value Raw input.
 * @return string       'above', 'below', 'both', or 'manual'.
 */
function ocwahello_sanitize_placement( $value ) {
	$allowed = array( 'above', 'below', 'both', 'manual' );
	return in_array( $value, $allowed, true ) ? $value : 'below';
}

/**
 * Sanitize device visibility — returns one of the allowed values.
 *
 * @param  mixed $value Raw input.
 * @return string       'all', 'mobile_only', or 'desktop_only'.
 */
function ocwahello_sanitize_device_visibility( $value ) {
	$allowed = array( 'all', 'mobile_only', 'desktop_only' );
	return in_array( $value, $allowed, true ) ? $value : 'all';
}

/**
 * Sanitize an array of post type slugs.
 * Accepts a comma-separated string or an array; returns a clean array.
 *
 * @param  mixed $value Raw input (array or comma-separated string).
 * @return array        Array of sanitized post-type slug strings.
 */
function ocwahello_sanitize_post_types( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	if ( ! is_array( $value ) ) {
		return array( 'post' );
	}
	return array_values( array_filter( array_map( 'sanitize_key', $value ) ) );
}

/**
 * Sanitize display mode — returns one of the allowed values.
 *
 * @param  mixed $value Raw input.
 * @return string       'everywhere', 'include', or 'exclude'.
 */
function ocwahello_sanitize_display_mode( $value ) {
	$allowed = array( 'everywhere', 'include', 'exclude' );
	return in_array( $value, $allowed, true ) ? $value : 'everywhere';
}

/**
 * Sanitize button size — 'small', 'medium', or 'large'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_btn_size( $value ) {
	return in_array( $value, array( 'small', 'medium', 'large' ), true ) ? $value : 'medium';
}

/**
 * Sanitize border radius — 'pill', 'rounded', or 'square'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_border_radius( $value ) {
	return in_array( $value, array( 'pill', 'rounded', 'square' ), true ) ? $value : 'pill';
}

/**
 * Sanitize pulse mode — '', 'always', or 'timed'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_pulse( $value ) {
	return in_array( $value, array( '', 'always', 'timed' ), true ) ? $value : '';
}

/**
 * Sanitize teaser trigger — 'time', 'scroll', or 'immediate'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_teaser_trigger( $value ) {
	return in_array( $value, array( 'time', 'scroll', 'immediate' ), true ) ? $value : 'time';
}

/**
 * Sanitize a positive integer (e.g. delay seconds, cookie days).
 *
 * @param  mixed $value Raw input.
 * @return int
 */
function ocwahello_sanitize_positive_int( $value ) {
	$int = absint( $value );
	return $int > 0 ? $int : 1;
}

/**
 * Sanitize availability offline behaviour.
 * Returns one of: 'normal', 'badge', 'message', 'hide'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_availability_behavior( $value ) {
	return in_array( $value, array( 'normal', 'badge', 'message', 'hide' ), true ) ? $value : 'normal';
}

/**
 * Sanitize floating button style — 'circle', 'pill', or 'square'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_floating_btn_style( $value ) {
	return in_array( $value, array( 'circle', 'pill', 'square' ), true ) ? $value : 'circle';
}

/**
 * Sanitize agent popup style — 'classic', 'minimal', or 'dark'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_popup_style( $value ) {
	return in_array( $value, array( 'classic', 'minimal', 'dark' ), true ) ? $value : 'classic';
}

/**
 * Sanitize a time zone: '' (the site's own), a name such as 'Asia/Jakarta', or an offset such as '+07:00'.
 *
 * WordPress's list of time zones posts offsets as 'UTC+7' or 'UTC-9.5'.
 *
 * @param  mixed $value Raw input.
 * @return string
 */
function ocwahello_sanitize_timezone( $value ) {
	$value = (string) $value;
	if ( preg_match( '/^UTC([+-])(\d{1,2})(\.\d+)?$/', $value, $m ) ) {
		return sprintf( '%s%02d:%02d', $m[1], $m[2], 60 * (float) ( $m[3] ?? 0 ) );
	}
	$known = in_array( $value, timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true ) || preg_match( '/^[+-]\d\d:\d\d$/', $value );
	return $known ? $value : '';
}

/**
 * Sanitize a message. Alone, sanitize_textarea_field() cuts codes such as %20 out of a link and so breaks it.
 *
 * @param  mixed $value Raw input, without slashes.
 * @return string
 */
function ocwahello_sanitize_message( $value ) {
	return str_replace( '&#37;', '%', sanitize_textarea_field( str_replace( '%', '&#37;', $value ) ) );
}

/**
 * Sanitize the value of any setting by its key. Used when saving a tab and when importing a file.
 *
 * @param  string $key   Key in OCWAHELLO_Settings::DEFAULTS.
 * @param  mixed  $value Raw input, without slashes.
 * @return mixed
 */
function ocwahello_sanitize_setting( $key, $value ) {
	$default = OCWAHELLO_Settings::DEFAULTS[ $key ];

	if ( is_array( $default ) ) {
		return 'availability_days' === $key ? OCWAHELLO_Agents::sanitize_shift_days( $value ) : ocwahello_sanitize_post_types( $value );
	}
	if ( ! is_scalar( $value ) ) {
		return $default;
	}
	if ( 'sc_icon_size' === $key || 'share_icon_size' === $key ) {
		return absint( $value ) ? max( 10, min( 64, absint( $value ) ) ) : 0;
	}
	if ( 'sc_icon_image' === $key || 'share_icon_image' === $key ) {
		return absint( $value );
	}
	if ( 'btn_bottom' === $key ) {
		return min( 500, absint( $value ) );
	}
	if ( is_int( $default ) ) {
		return ocwahello_sanitize_positive_int( $value );
	}
	if ( '#' === substr( $default, 0, 1 ) ) {
		$color = sanitize_hex_color( $value );
		return $color ? $color : $default;
	}

	switch ( $key ) {
		case 'whatsapp_number':
			return ocwahello_sanitize_phone_number( $value );
		case 'gdpr_message':
			return wp_kses_post( $value );
		case 'gdpr_privacy_page':
			return sanitize_title_with_dashes( $value ); // sanitize_text_field() would empty an address in Arabic or Russian letters.
		case 'floating_button_label':
			$value = sanitize_text_field( $value );
			return __( 'Chat with us', 'oneclick-whatsapp-hello' ) === $value ? $default : $value; // The field shows the default translated.
		case 'shortcode_message':
		case 'floating_message':
		case 'share_message_template':
			return ocwahello_sanitize_message( $value );
		case 'shortcode_target':
		case 'floating_target':
		case 'share_target':
			return ocwahello_sanitize_target( $value );
		case 'shortcode_align':
		case 'share_align':
			return in_array( $value, array( 'left', 'center', 'right' ), true ) ? $value : '';
		case 'floating_button_position':
			return ocwahello_sanitize_position( $value );
		case 'share_placement':
			return ocwahello_sanitize_placement( $value );
		case 'share_device_visibility':
			return ocwahello_sanitize_device_visibility( $value );
		case 'display_mode':
			return ocwahello_sanitize_display_mode( $value );
		case 'btn_size':
		case 'sc_size':
		case 'share_size':
			return ocwahello_sanitize_btn_size( $value );
		case 'btn_border_radius':
		case 'sc_border_radius':
		case 'share_border_radius':
			return ocwahello_sanitize_border_radius( $value );
		case 'sc_icon':
		case 'share_icon':
			return in_array( $value, OCWAHELLO_Appearance::ICONS[ $key ], true ) ? $value : $default;
		case 'sc_icon_position':
		case 'share_icon_position':
			return 'after' === $value ? 'after' : 'before';
		case 'btn_pulse':
			return ocwahello_sanitize_pulse( $value );
		case 'teaser_trigger':
			return ocwahello_sanitize_teaser_trigger( $value );
		case 'availability_timezone':
			return ocwahello_sanitize_timezone( $value );
		case 'availability_offline_behavior':
			return ocwahello_sanitize_availability_behavior( $value );
		case 'availability_open':
		case 'availability_close':
			return OCWAHELLO_Agents::sanitize_time( $value, $default );
		case 'floating_button_style':
			return ocwahello_sanitize_floating_btn_style( $value );
		case 'popup_style':
			return ocwahello_sanitize_popup_style( $value );
		case 'hide_button':
		case 'gdpr_status_enable':
		case 'floating_button':
		case 'floating_tooltip_enable':
		case 'floating_hide_mobile':
		case 'share_button_enable':
		case 'variables_enable':
		case 'display_on_homepage':
		case 'display_on_archives':
		case 'btn_shadow':
		case 'sc_shadow':
		case 'share_shadow':
		case 'teaser_enable':
		case 'teaser_mobile':
		case 'teaser_typing':
		case 'analytics_enable':
		case 'analytics_dashboard_widget':
		case 'analytics_ga4_enable':
		case 'analytics_pixel_enable':
		case 'availability_enable':
		case 'availability_hours_enable':
		case 'availability_status_dot':
		case 'delete_on_uninstall':
			return ocwahello_sanitize_checkbox( $value );
		default:
			return sanitize_text_field( $value );
	}
}
