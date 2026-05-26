<?php
/**
 * Shared sanitization helper functions for OneClick WP Hello.
 *
 * These are standalone functions (not methods) so they can be passed
 * directly as sanitize_callback strings to register_setting().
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
 * Sanitize a WhatsApp phone number — digits only.
 *
 * @param  mixed $value Raw input.
 * @return string       Digits-only string.
 */
function ocwahello_sanitize_phone_number( $value ) {
	return preg_replace( '/[^0-9]/', '', (string) $value );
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
