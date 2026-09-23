<?php
/**
 * Plugin Name: MLON Missing Image ALT Text
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Admin tool for missing ALT text, Rank Math / Generate SEO keyword-aware Groq AI image metadata, original upload relationships, and oversized-image auditing.
 * Version: 2.8.0
 * Author: Mountain Lodges of Nepal
 * Author URI: https://mountainlodgesofnepal.com/
 * License: GPL-2.0-or-later
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MLON_MISSING_ALT_VERSION', '2.8.0' );
define( 'MLON_MISSING_ALT_FILE', __FILE__ );
define( 'MLON_MISSING_ALT_PATH', plugin_dir_path( __FILE__ ) );
define( 'MLON_MISSING_ALT_URL', plugin_dir_url( __FILE__ ) );

require_once MLON_MISSING_ALT_PATH . 'includes/image-helpers.php';
require_once MLON_MISSING_ALT_PATH . 'includes/image-queries.php';
require_once MLON_MISSING_ALT_PATH . 'includes/large-image-queries.php';
require_once MLON_MISSING_ALT_PATH . 'includes/ai.php';
require_once MLON_MISSING_ALT_PATH . 'includes/ajax.php';
require_once MLON_MISSING_ALT_PATH . 'includes/assets.php';
require_once MLON_MISSING_ALT_PATH . 'includes/admin-menu.php';
