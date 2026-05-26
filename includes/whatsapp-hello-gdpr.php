<?php
/**
 * Compatibility shim — OneClick WP Hello GDPR shortcode.
 *
 * The [gdpr] shortcode is now registered by OCWAHELLO_Frontend.
 * This file is kept so any external code that require()s it directly
 * continues to work without errors.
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
