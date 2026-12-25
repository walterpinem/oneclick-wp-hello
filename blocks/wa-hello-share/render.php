<?php
/**
 * Server-side render for the WhatsApp Share Button block.
 *
 * Uses the function of the [wa-hello-share] shortcode.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Straight to the shortcode's function: text with quotes or brackets can't travel inside a shortcode.
// Empty fields are left out, so that the settings apply.
echo call_user_func( $GLOBALS['shortcode_tags']['wa-hello-share'], array_filter( array_filter( $attributes, 'is_string' ), 'strlen' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
