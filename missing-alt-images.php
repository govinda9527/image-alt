<?php
/**
 * Plugin Name: MLON Image Manager
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Find missing image ALT text, audit large images, and manage image metadata.
 * Version: 2.3.0
 * Author: Mountain Lodges of Nepal
 * Author URI: https://mountainlodgesofnepal.com/
 * License: GPL-2.0-or-later
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Plugin constants.
 */
define( 'MLON_MISSING_ALT_VERSION', '2.3.0' );

define(
	'MLON_MISSING_ALT_FILE',
	__FILE__
);

define(
	'MLON_MISSING_ALT_PATH',
	plugin_dir_path( __FILE__ )
);

define(
	'MLON_MISSING_ALT_URL',
	plugin_dir_url( __FILE__ )
);


/**
 * Load plugin files.
 */
require_once MLON_MISSING_ALT_PATH . 'includes/image-helpers.php';
require_once MLON_MISSING_ALT_PATH . 'includes/image-queries.php';
require_once MLON_MISSING_ALT_PATH . 'includes/ajax.php';
require_once MLON_MISSING_ALT_PATH . 'includes/assets.php';
require_once MLON_MISSING_ALT_PATH . 'includes/admin-menu.php';