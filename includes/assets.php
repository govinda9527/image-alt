<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_enqueue_scripts', 'mlon_enqueue_admin_assets' );

/**
 * Load plugin assets only on Settings > Missing Alt Config.
 */
function mlon_enqueue_admin_assets( $hook_suffix ) {
	if ( 'settings_page_mlon-missing-alt' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'mlon-missing-alt-admin',
		MLON_MISSING_ALT_URL . 'assets/css/admin.css',
		array(),
		MLON_MISSING_ALT_VERSION
	);

	wp_enqueue_script(
		'mlon-missing-alt-admin',
		MLON_MISSING_ALT_URL . 'assets/js/admin.js',
		array(),
		MLON_MISSING_ALT_VERSION,
		true
	);

	wp_localize_script(
		'mlon-missing-alt-admin',
		'MLONMissingAlt',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'mlon_update_image_metadata' ),
			'aiNonce'      => wp_create_nonce( 'mlon_generate_ai_metadata' ),
			'aiConfigured' => mlon_ai_is_configured(),
			'strings'      => array(
				'selectImage'       => 'Please select at least one image.',
				'confirmBulk'       => 'Apply filename-based suggestions to %d selected image(s)?',
				'confirmBulkSave'   => 'Save the current ALT, caption, and description fields for %d selected image(s)?',
				'confirmAIBulk'     => 'Generate AI suggestions for %d selected image(s)? This uses OpenAI API credits and does not save the results automatically.',
				'saving'            => 'Saving...',
				'saved'             => 'Saved',
				'save'              => 'Save',
				'updating'          => 'Updating...',
				'bulkButton'        => 'Apply Selected Filename Suggestions',
				'bulkSaveButton'    => 'Save Selected Current Fields',
				'aiButton'          => 'Generate with AI',
				'aiBulkButton'      => 'Generate AI for Selected',
				'aiGenerating'      => 'Generating...',
				'aiNotConfigured'   => 'OpenAI API key is not configured. Open the AI Settings tab first.',
				'aiError'           => 'Unable to generate AI metadata.',
				'saveError'         => 'Unable to save image.',
				'bulkError'         => 'Unable to update images.',
				'bulkSaveError'     => 'Unable to save selected images.',
				'serverError'       => 'Unexpected server error.',
			),
		)
	);
}
