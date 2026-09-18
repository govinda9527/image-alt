<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


add_action(
	'admin_enqueue_scripts',
	'mlon_enqueue_admin_assets'
);

function mlon_enqueue_admin_assets(
	$hook_suffix
) {

	if (
		'settings_page_mlon-missing-alt'
		!== $hook_suffix
	) {
		return;
	}


	wp_enqueue_style(
		'mlon-missing-alt-admin',
		MLON_MISSING_ALT_URL .
		'assets/css/admin.css',
		array(),
		MLON_MISSING_ALT_VERSION
	);


	wp_enqueue_script(
		'mlon-missing-alt-admin',
		MLON_MISSING_ALT_URL .
		'assets/js/admin.js',
		array(),
		MLON_MISSING_ALT_VERSION,
		true
	);


	wp_localize_script(
		'mlon-missing-alt-admin',
		'MLONMissingAlt',
		array(

			'ajaxUrl' =>
				admin_url(
					'admin-ajax.php'
				),

			'nonce' =>
				wp_create_nonce(
					'mlon_update_image_metadata'
				),

			'strings' => array(

				'selectImage' =>
					'Please select at least one image.',

				'confirmBulk' =>
					'Apply filename-based suggestions to %d selected image(s)?',

				'saving' =>
					'Saving...',

				'saved' =>
					'Saved',

				'updating' =>
					'Updating...',

				'error' =>
					'Unexpected server error.',
			),
		)
	);
}