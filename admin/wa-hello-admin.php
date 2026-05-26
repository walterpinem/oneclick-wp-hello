<?php
/**
 * Compatibility shim — OneClick WP Hello admin.
 *
 * The admin logic has been moved to includes/class-ocwahello-admin.php.
 * This file is kept so any external code that require()s it directly
 * continues to work without errors.
 *
 * @package   OneClick_WP_Hello
 * @since     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The class is already loaded by whatsapp-hello.php before this shim
// could ever be required directly, but guard against double-inclusion.
if ( ! class_exists( 'OCWAHELLO_Admin' ) ) {
	require_once dirname( __DIR__ ) . '/includes/class-ocwahello-admin.php';
}
