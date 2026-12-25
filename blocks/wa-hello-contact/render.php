<?php
/**
 * Server-side render for the WhatsApp Contact Button block.
 *
 * This file is called by WordPress when the block is rendered on the
 * frontend.  It uses the function of the [wa-hello] shortcode so
 * there is a single rendering path for both shortcode and block.
 *
 * Available variables (set by WordPress before including this file):
 *   $attributes  array  Block attributes from block.json
 *   $content     string Inner block content (unused — no inner blocks)
 *   $block       WP_Block  Block instance
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Straight to the shortcode's function: text with quotes or brackets can't travel inside a shortcode.
// Empty fields are left out, so that the settings apply.
echo call_user_func( $GLOBALS['shortcode_tags']['wa-hello'], array_filter( array_filter( $attributes, 'is_string' ), 'strlen' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
