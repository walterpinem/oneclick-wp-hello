<?php
/**
 * What index.js needs. WordPress reads this file when it registers the block.
 *
 * @package OneClick_WP_Hello
 */

return array(
	'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => '1.1.0',
);
