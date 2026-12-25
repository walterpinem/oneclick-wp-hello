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

if ( ! shortcode_exists( 'wa-hello-share' ) ) {
	return; // Switched off by the site.
}

// Straight to the shortcode's function: text with quotes or brackets can't travel inside a shortcode.
// Empty fields are left out, so that the settings apply.
$ocwahello_button = call_user_func( $GLOBALS['shortcode_tags']['wa-hello-share'], array_filter( array_filter( $attributes, 'is_string' ), 'strlen' ) );
if ( $ocwahello_button ) {
	echo '<div ' . get_block_wrapper_attributes() . '>' . $ocwahello_button . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
}
