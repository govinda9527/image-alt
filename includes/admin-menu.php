<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'mlon_register_missing_alt_page' );

/**
 * Register Settings > Missing Alt Config.
 */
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
 * Render the plugin admin page shell.
 */
function mlon_render_missing_alt_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die(
			esc_html__( 'You do not have permission to access this page.', 'mlon-missing-alt' ),
			'',
			array( 'response' => 403 )
		);
	}

	require MLON_MISSING_ALT_PATH . 'admin/page.php';
}
