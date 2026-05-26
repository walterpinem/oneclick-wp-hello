<?php
/**
 * Server-side render for the WhatsApp Share Button block.
 *
 * Delegates to the [wa-hello-share] shortcode.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$text_attr     = ! empty( $attributes['text'] )     ? ' text="' . esc_attr( $attributes['text'] ) . '"' : '';
$template_attr = ! empty( $attributes['template'] ) ? ' template="' . esc_attr( $attributes['template'] ) . '"' : '';

echo do_shortcode( '[wa-hello-share' . $text_attr . $template_attr . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
