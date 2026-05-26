<?php
/**
 * Server-side render for the WhatsApp Contact Button block.
 *
 * This file is called by WordPress when the block is rendered on the
 * frontend.  It delegates to the existing [wa-hello] shortcode so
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

$agent_attr = ! empty( $attributes['agent'] ) ? ' agent="' . absint( $attributes['agent'] ) . '"' : '';

// Delegate entirely to the shortcode — single rendering path.
echo do_shortcode( '[wa-hello' . $agent_attr . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
