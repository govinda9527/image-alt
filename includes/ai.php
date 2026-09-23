<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'mlon_register_ai_settings' );

/**
 * Register AI-related settings.
 */
function mlon_register_ai_settings() {
	register_setting(
		'mlon_ai_settings',
		'mlon_ai_model',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mlon_ai_sanitize_model',
			'default'           => 'gpt-5.6-luna',
		)
	);

	register_setting(
		'mlon_ai_settings',
		'mlon_ai_alt_max_length',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'mlon_ai_sanitize_alt_length',
			'default'           => 125,
		)
	);

	register_setting(
		'mlon_ai_settings',
		'mlon_ai_image_detail',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mlon_ai_sanitize_image_detail',
			'default'           => 'auto',
		)
	);

	register_setting(
		'mlon_ai_settings',
		'mlon_ai_language',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mlon_ai_sanitize_language',
			'default'           => 'English',
		)
	);

	register_setting(
		'mlon_ai_settings',
		'mlon_ai_use_parent_context',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'mlon_ai_sanitize_checkbox',
			'default'           => 1,
		)
	);
}

/**
 * Keep the model limited to known image-capable GPT-5.6 variants.
 */
function mlon_ai_sanitize_model( $value ) {
	$allowed = array(
		'gpt-5.6-luna',
		'gpt-5.6-terra',
		'gpt-5.6-sol',
	);

	$value = sanitize_text_field( $value );

	return in_array( $value, $allowed, true ) ? $value : 'gpt-5.6-luna';
}

/**
 * Clamp ALT length to a practical range.
 */
function mlon_ai_sanitize_alt_length( $value ) {
	$value = absint( $value );

	return min( 250, max( 60, $value ) );
}

/**
 * Sanitize image detail level accepted by the Responses API.
 */
function mlon_ai_sanitize_image_detail( $value ) {
	$allowed = array( 'auto', 'low', 'high' );
	$value   = sanitize_key( $value );

	return in_array( $value, $allowed, true ) ? $value : 'auto';
}

/**
 * Sanitize requested output language.
 */
function mlon_ai_sanitize_language( $value ) {
	$value = sanitize_text_field( $value );
	$value = trim( $value );

	if ( '' === $value ) {
		return 'English';
	}

	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $value, 0, 40, 'UTF-8' );
	}

	return substr( $value, 0, 40 );
}

/**
 * Checkbox sanitization.
 */
function mlon_ai_sanitize_checkbox( $value ) {
	return empty( $value ) ? 0 : 1;
}

/**
 * Return the configured OpenAI API key without exposing it in admin markup.
 *
 * Supported sources, in priority order:
 * 1. MLON_OPENAI_API_KEY constant.
 * 2. OPENAI_API_KEY constant.
 * 3. OPENAI_API_KEY environment variable.
 * 4. mlon_openai_api_key filter for advanced integrations.
 */
function mlon_ai_get_api_key() {
	$key = '';

	if ( defined( 'MLON_OPENAI_API_KEY' ) && MLON_OPENAI_API_KEY ) {
		$key = (string) MLON_OPENAI_API_KEY;
	} elseif ( defined( 'OPENAI_API_KEY' ) && OPENAI_API_KEY ) {
		$key = (string) OPENAI_API_KEY;
	} else {
		$environment_key = getenv( 'OPENAI_API_KEY' );

		if ( false !== $environment_key ) {
			$key = (string) $environment_key;
		}
	}

	$key = trim( $key );

	/**
	 * Allow advanced sites to provide the key through a custom integration.
	 */
	$key = apply_filters( 'mlon_openai_api_key', $key );

	return is_string( $key ) ? trim( $key ) : '';
}

/**
 * Whether AI generation is ready to use.
 */
function mlon_ai_is_configured() {
	return '' !== mlon_ai_get_api_key();
}

/**
 * Describe where the API key is coming from without returning the key itself.
 */
function mlon_ai_get_api_key_source() {
	if ( defined( 'MLON_OPENAI_API_KEY' ) && MLON_OPENAI_API_KEY ) {
		return 'MLON_OPENAI_API_KEY in wp-config.php';
	}

	if ( defined( 'OPENAI_API_KEY' ) && OPENAI_API_KEY ) {
		return 'OPENAI_API_KEY constant';
	}

	$environment_key = getenv( 'OPENAI_API_KEY' );

	if ( false !== $environment_key && '' !== trim( (string) $environment_key ) ) {
		return 'OPENAI_API_KEY environment variable';
	}

	if ( mlon_ai_is_configured() ) {
		return 'WordPress filter';
	}

	return '';
}

/**
 * Return the configured model.
 */
function mlon_ai_get_model() {
	return mlon_ai_sanitize_model(
		get_option( 'mlon_ai_model', 'gpt-5.6-luna' )
	);
}

/**
 * Safely truncate text by characters.
 */
function mlon_ai_limit_chars( $text, $max_length ) {
	$text       = trim( (string) $text );
	$max_length = max( 1, absint( $max_length ) );

	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $text, 0, $max_length, 'UTF-8' );
	}

	return substr( $text, 0, $max_length );
}

/**
 * Get filename and original Uploaded To relationship for prompting context.
 */
function mlon_ai_get_image_context( $attachment_id ) {
	$attachment = get_post( $attachment_id );
	$file       = get_attached_file( $attachment_id );
	$filename   = $file ? basename( $file ) : '';
	$parent_id  = $attachment ? absint( $attachment->post_parent ) : 0;

	$context = array(
		'filename'     => $filename,
		'parent_id'    => $parent_id,
		'parent_title' => '',
		'parent_type'  => '',
	);

	if ( ! $parent_id || ! get_option( 'mlon_ai_use_parent_context', 1 ) ) {
		return $context;
	}

	$parent_post = get_post( $parent_id );

	if ( ! $parent_post || 'trash' === $parent_post->post_status ) {
		return $context;
	}

	$parent_title = get_the_title( $parent_id );
	$parent_type  = get_post_type( $parent_id );
	$type_object  = $parent_type ? get_post_type_object( $parent_type ) : null;

	$context['parent_title'] = trim( (string) $parent_title );
	$context['parent_type']  = ( $type_object && isset( $type_object->labels->singular_name ) )
		? (string) $type_object->labels->singular_name
		: (string) $parent_type;

	return $context;
}

/**
 * Extract output text from a raw Responses API response.
 */
function mlon_ai_extract_output_text( $response_data ) {
	if ( ! is_array( $response_data ) ) {
		return new WP_Error( 'mlon_ai_invalid_response', 'OpenAI returned an invalid response.' );
	}

	if ( ! empty( $response_data['error']['message'] ) ) {
		return new WP_Error(
			'mlon_ai_api_error',
			sanitize_text_field( $response_data['error']['message'] )
		);
	}

	if ( ! empty( $response_data['output_text'] ) && is_string( $response_data['output_text'] ) ) {
		return trim( $response_data['output_text'] );
	}

	if ( empty( $response_data['output'] ) || ! is_array( $response_data['output'] ) ) {
		return new WP_Error( 'mlon_ai_empty_response', 'OpenAI returned no generated metadata.' );
	}

	foreach ( $response_data['output'] as $output_item ) {
		if ( empty( $output_item['content'] ) || ! is_array( $output_item['content'] ) ) {
			continue;
		}

		foreach ( $output_item['content'] as $content ) {
			if ( isset( $content['type'], $content['text'] ) && 'output_text' === $content['type'] ) {
				return trim( (string) $content['text'] );
			}

			if ( isset( $content['type'], $content['refusal'] ) && 'refusal' === $content['type'] ) {
				return new WP_Error(
					'mlon_ai_refusal',
					sanitize_text_field( (string) $content['refusal'] )
				);
			}
		}
	}

	return new WP_Error( 'mlon_ai_empty_response', 'OpenAI returned no generated metadata.' );
}

/**
 * Generate reviewable ALT, caption, and description suggestions for one image.
 */
function mlon_ai_generate_image_metadata( $attachment_id ) {
	$attachment_id = absint( $attachment_id );

	if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
		return new WP_Error( 'mlon_invalid_image', 'Invalid image attachment.' );
	}

	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new WP_Error( 'mlon_not_image', 'The selected attachment is not an image.' );
	}

	$api_key = mlon_ai_get_api_key();

	if ( '' === $api_key ) {
		return new WP_Error(
			'mlon_missing_api_key',
			'OpenAI API key is not configured. Open AI Settings for setup instructions.'
		);
	}

	$image_url = wp_get_attachment_image_url( $attachment_id, 'large' );

	if ( ! $image_url ) {
		$image_url = wp_get_attachment_url( $attachment_id );
	}

	if ( ! $image_url ) {
		return new WP_Error( 'mlon_missing_image_url', 'Unable to determine the image URL.' );
	}

	$image_url      = esc_url_raw( $image_url );
	$context        = mlon_ai_get_image_context( $attachment_id );
	$alt_max_length = mlon_ai_sanitize_alt_length( get_option( 'mlon_ai_alt_max_length', 125 ) );
	$image_detail   = mlon_ai_sanitize_image_detail( get_option( 'mlon_ai_image_detail', 'auto' ) );
	$language       = mlon_ai_sanitize_language( get_option( 'mlon_ai_language', 'English' ) );

	$context_lines = array();

	if ( '' !== $context['filename'] ) {
		$context_lines[] = 'Filename: ' . $context['filename'];
	}

	if ( '' !== $context['parent_title'] ) {
		$context_lines[] = 'Originally uploaded to: ' . $context['parent_title'];
	}

	if ( '' !== $context['parent_type'] ) {
		$context_lines[] = 'Parent content type: ' . $context['parent_type'];
	}

	$context_text = empty( $context_lines )
		? 'No additional context is available.'
		: implode( "\n", $context_lines );

	$prompt = sprintf(
		"Analyze this website image and generate accessible WordPress image metadata in %s.\n\n" .
		"ALT text rules:\n" .
		"- Describe the image's important visible content and purpose concisely.\n" .
		"- Maximum %d characters.\n" .
		"- Do not start with 'image of', 'photo of', or 'picture of'.\n" .
		"- Do not keyword-stuff.\n" .
		"- If the image is genuinely decorative, the ALT value may be empty.\n\n" .
		"Caption rules:\n" .
		"- Write one concise, natural sentence suitable for a website visitor.\n\n" .
		"Description rules:\n" .
		"- Write one or two useful sentences with more visual detail than the ALT text.\n" .
		"- Mention visible setting, objects, architecture, landscape, activity, or atmosphere when relevant.\n\n" .
		"Accuracy rules:\n" .
		"- Never invent names of people.\n" .
		"- Never identify a specific location, mountain, lodge, landmark, room, or destination from appearance alone.\n" .
		"- Filename and parent content are supporting context, not proof; only use them when consistent with what is visible.\n" .
		"- Do not include HTML or markdown.\n\n" .
		"Context:\n%s",
		$language,
		$alt_max_length,
		$context_text
	);

	$request_body = array(
		'model' => mlon_ai_get_model(),
		'store' => false,
		'input' => array(
			array(
				'role'    => 'user',
				'content' => array(
					array(
						'type' => 'input_text',
						'text' => $prompt,
					),
					array(
						'type'      => 'input_image',
						'image_url' => $image_url,
						'detail'    => $image_detail,
					),
				),
			),
		),
		'text'  => array(
			'format' => array(
				'type'   => 'json_schema',
				'name'   => 'mlon_image_metadata',
				'strict' => true,
				'schema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'alt'         => array( 'type' => 'string' ),
						'caption'     => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
					),
					'required'             => array( 'alt', 'caption', 'description' ),
					'additionalProperties' => false,
				),
			),
		),
		'max_output_tokens' => 500,
	);

	$response = wp_remote_post(
		'https://api.openai.com/v1/responses',
		array(
			'timeout' => 60,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $request_body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'mlon_ai_http_error', $response->get_error_message() );
	}

	$status_code   = wp_remote_retrieve_response_code( $response );
	$response_body = wp_remote_retrieve_body( $response );
	$response_data = json_decode( $response_body, true );

	if ( $status_code < 200 || $status_code >= 300 ) {
		$message = 'OpenAI API request failed.';

		if ( is_array( $response_data ) && ! empty( $response_data['error']['message'] ) ) {
			$message = sanitize_text_field( $response_data['error']['message'] );
		}

		return new WP_Error( 'mlon_ai_api_error', $message );
	}

	$output_text = mlon_ai_extract_output_text( $response_data );

	if ( is_wp_error( $output_text ) ) {
		return $output_text;
	}

	$metadata = json_decode( $output_text, true );

	if ( ! is_array( $metadata ) ) {
		return new WP_Error( 'mlon_ai_invalid_json', 'Unable to parse the structured AI response.' );
	}

	$alt = isset( $metadata['alt'] )
		? sanitize_text_field( $metadata['alt'] )
		: '';

	$caption = isset( $metadata['caption'] )
		? sanitize_text_field( $metadata['caption'] )
		: '';

	$description = isset( $metadata['description'] )
		? sanitize_textarea_field( $metadata['description'] )
		: '';

	return array(
		'alt'         => mlon_ai_limit_chars( $alt, $alt_max_length ),
		'caption'     => $caption,
		'description' => $description,
		'model'       => mlon_ai_get_model(),
	);
}
