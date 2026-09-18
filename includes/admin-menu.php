<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Register plugin admin page.
 */
add_action(
	'admin_menu',
	'mlon_register_missing_alt_page'
);

function mlon_register_missing_alt_page() {

	add_options_page(
		'Missing Alt Config',
		'Missing Alt Config',
		'manage_options',
		'mlon-missing-alt',
		'mlon_render_missing_alt_page'
	);
}


/**
 * Load main admin page.
 */
function mlon_render_missing_alt_page() {

	if ( ! current_user_can( 'manage_options' ) ) {

		wp_die(
			esc_html__(
				'You do not have permission to access this page.',
				'mlon-missing-alt'
			)
		);
	}

	require MLON_MISSING_ALT_PATH . 'admin/page.php';
}