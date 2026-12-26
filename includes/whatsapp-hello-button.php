<?php
/**
 * Compatibility shim — OneClick WP Hello frontend button.
 *
 * The frontend logic has been moved to includes/class-ocwahello-frontend.php.
 * This file is kept so any external code that require()s it directly
 * continues to work without errors.
 *
 * The ocwahello_build_wa_url() global helper is preserved here for any
 * third-party code that may call it directly.
 *
 * @package   OneClick_WP_Hello
 * @since     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OCWAHELLO_Frontend' ) ) {
	require_once __DIR__ . '/class-ocwahello-frontend.php';
}

if ( ! function_exists( 'ocwahello_build_wa_url' ) ) {
	/**
	 * Global helper: build a wa.me URL.
	 * Delegates to OCWAHELLO_Frontend::build_wa_url() for a single source of truth.
	 *
	 * @param  string $phone   Digits-only phone number with country code.
	 * @param  string $message Plain-text pre-filled message.
	 * @return string          Full wa.me URL.
	 */
	function ocwahello_build_wa_url( $phone, $message ) {
		return OCWAHELLO_Frontend::build_wa_url( $phone, $message );
	}
}
