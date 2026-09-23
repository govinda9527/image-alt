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
			'default'           => 'qwen/qwen3.8-27b',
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

	register_setting(
		'mlon_ai_settings',
		'mlon_ai_use_focus_keywords',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'mlon_ai_sanitize_checkbox',
			'default'           => 1,
		)
	);
}

/**
 * Keep the model limited to the Groq vision model used by this plugin.
 *
 * Keeping this as a setting means a future plugin update can add another
 * Groq vision model without changing the rest of the AI workflow.
 */
function mlon_ai_sanitize_model( $value ) {
	$allowed = array(
		'qwen/qwen3.8-27b',
	);

	$value = sanitize_text_field( $value );

	return in_array( $value, $allowed, true ) ? $value : 'qwen/qwen3.8-27b';
}

/**
 * Clamp ALT length to a practical range.
 */
function mlon_ai_sanitize_alt_length( $value ) {
	$value = absint( $value );

	return min( 250, max( 60, $value ) );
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
 * Return the configured Groq API key without exposing it in admin markup.
 *
 * Supported sources, in priority order:
 * 1. MLON_GROQ_API_KEY constant.
 * 2. GROQ_API_KEY constant.
 * 3. GROQ_API_KEY environment variable.
 * 4. mlon_groq_api_key filter for advanced integrations.
 */
function mlon_ai_get_api_key() {
	$key = '';

	if ( defined( 'MLON_GROQ_API_KEY' ) && MLON_GROQ_API_KEY ) {
		$key = (string) MLON_GROQ_API_KEY;
	} elseif ( defined( 'GROQ_API_KEY' ) && GROQ_API_KEY ) {
		$key = (string) GROQ_API_KEY;
	} else {
		$environment_key = getenv( 'GROQ_API_KEY' );

		if ( false !== $environment_key ) {
			$key = (string) $environment_key;
		}
	}

	$key = trim( $key );

	/**
	 * Allow advanced sites to provide the key through a custom integration.
	 */
	$key = apply_filters( 'mlon_groq_api_key', $key );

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
	if ( defined( 'MLON_GROQ_API_KEY' ) && MLON_GROQ_API_KEY ) {
		return 'MLON_GROQ_API_KEY in wp-config.php';
	}

	if ( defined( 'GROQ_API_KEY' ) && GROQ_API_KEY ) {
		return 'GROQ_API_KEY constant';
	}

	$environment_key = getenv( 'GROQ_API_KEY' );

	if ( false !== $environment_key && '' !== trim( (string) $environment_key ) ) {
		return 'GROQ_API_KEY environment variable';
	}

	if ( mlon_ai_is_configured() ) {
		return 'WordPress filter';
	}

	return '';
}

/**
 * Return the configured Groq model.
 */
function mlon_ai_get_model() {
	return mlon_ai_sanitize_model(
		get_option( 'mlon_ai_model', 'qwen/qwen3.8-27b' )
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
 * Get Rank Math focus keywords for a post/page/CPT.
 *
 * Rank Math stores focus keywords in the rank_math_focus_keyword post meta.
 * The first keyword is treated as the primary keyword and the remaining
 * values are treated as secondary supporting keywords.
 */
function mlon_ai_get_focus_keywords( $post_id ) {
	$post_id = absint( $post_id );

	$empty = array(
		'primary'   => '',
		'secondary' => array(),
		'all'       => array(),
	);

	if ( ! $post_id ) {
		return $empty;
	}

	$raw = get_post_meta( $post_id, 'rank_math_focus_keyword', true );

	if ( is_array( $raw ) ) {
		$items = $raw;
	} else {
		$raw = trim( (string) $raw );

		if ( '' === $raw ) {
			return $empty;
		}

		/* Support the normal comma-separated Rank Math value. */
		$items = preg_split( '/\s*,\s*/u', $raw );
	}

	$keywords = array();
	$seen     = array();

	foreach ( (array) $items as $item ) {
		$keyword = sanitize_text_field( wp_unslash( (string) $item ) );
		$keyword = trim( $keyword );

		if ( '' === $keyword ) {
			continue;
		}

		$key = function_exists( 'mb_strtolower' )
			? mb_strtolower( $keyword, 'UTF-8' )
			: strtolower( $keyword );

		if ( isset( $seen[ $key ] ) ) {
			continue;
		}

		$seen[ $key ] = true;
		$keywords[]   = $keyword;

		/* Avoid sending an unexpectedly huge keyword list to the AI. */
		if ( count( $keywords ) >= 10 ) {
			break;
		}
	}

	if ( empty( $keywords ) ) {
		return $empty;
	}

	return array(
		'primary'   => $keywords[0],
		'secondary' => array_slice( $keywords, 1 ),
		'all'       => $keywords,
	);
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
		'filename'                 => $filename,
		'parent_id'                => $parent_id,
		'parent_title'             => '',
		'parent_type'              => '',
		'primary_focus_keyword'    => '',
		'secondary_focus_keywords' => array(),
	);

	if ( ! $parent_id ) {
		return $context;
	}

	$parent_post = get_post( $parent_id );

	if ( ! $parent_post || 'trash' === $parent_post->post_status ) {
		return $context;
	}

	/*
	 * Rank Math keyword context is independent of the parent title/type
	 * setting, so an administrator can use SEO context without also sending
	 * the page title to the AI.
	 */
	if ( get_option( 'mlon_ai_use_focus_keywords', 1 ) ) {
		$focus_keywords = mlon_ai_get_focus_keywords( $parent_id );

		$context['primary_focus_keyword']    = $focus_keywords['primary'];
		$context['secondary_focus_keywords'] = $focus_keywords['secondary'];
	}

	if ( ! get_option( 'mlon_ai_use_parent_context', 1 ) ) {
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
 * Extract the assistant content from a Groq Chat Completions response.
 */
function mlon_ai_extract_output_text( $response_data ) {
	if ( ! is_array( $response_data ) ) {
		return new WP_Error( 'mlon_ai_invalid_response', 'Groq returned an invalid response.' );
	}

	if ( ! empty( $response_data['error']['message'] ) ) {
		return new WP_Error(
			'mlon_ai_api_error',
			sanitize_text_field( $response_data['error']['message'] )
		);
	}

	if (
		empty( $response_data['choices'][0]['message']['content'] ) ||
		! is_string( $response_data['choices'][0]['message']['content'] )
	) {
		return new WP_Error( 'mlon_ai_empty_response', 'Groq returned no generated metadata.' );
	}

	return trim( $response_data['choices'][0]['message']['content'] );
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
			'Groq API key is not configured. Open AI Settings for setup instructions.'
		);
	}

	/**
	 * Use WordPress's generated large size when available so the AI request
	 * does not unnecessarily send a very large original image URL.
	 */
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

	if ( '' !== $context['primary_focus_keyword'] ) {
		$context_lines[] = 'Primary SEO focus keyword: ' . $context['primary_focus_keyword'];
	}

	if ( ! empty( $context['secondary_focus_keywords'] ) ) {
		$context_lines[] = 'Secondary SEO focus keywords: ' . implode( ', ', $context['secondary_focus_keywords'] );
	}

	$context_text = empty( $context_lines )
		? 'No additional context is available.'
		: implode( "\n", $context_lines );

	$prompt = sprintf(
		"Analyze this website image and generate accessible, SEO-aware WordPress image metadata in %s.\n\n" .
		"Return only the structured fields requested by the JSON schema.\n\n" .
		"SEO focus keyword rules:\n" .
		"- A primary Rank Math focus keyword may be supplied in Context. Treat it as optimization guidance, not as proof of what the image depicts.\n" .
		"- If the primary focus keyword accurately matches the visible image and supplied page context, include it naturally, preferably once.\n" .
		"- Never force the focus keyword into text when it would make the description inaccurate, awkward, repetitive, or misleading.\n" .
		"- Secondary focus keywords are supporting context only. Use at most one when it is genuinely useful and natural; do not try to include all of them.\n" .
		"- Never append a keyword list or create keyword-stuffed text.\n\n" .
		"ALT text rules:\n" .
		"- Accessibility and factual accuracy come before SEO.\n" .
		"- Describe the image's important visible content and purpose concisely.\n" .
		"- Maximum %d characters.\n" .
		"- When accurate and natural, use the exact primary focus keyword once.\n" .
		"- Do not repeat keywords.\n" .
		"- Do not start with 'image of', 'photo of', or 'picture of'.\n" .
		"- If the image is genuinely decorative, the ALT value may be empty.\n\n" .
		"Caption rules:\n" .
		"- Write one concise, natural sentence suitable for a website visitor.\n" .
		"- Include the primary focus keyword naturally when it accurately fits the image and context; otherwise omit it.\n\n" .
		"Description rules:\n" .
		"- Write one or two useful sentences with more visual detail than the ALT text.\n" .
		"- Include the primary focus keyword naturally when relevant, without repeating it unnecessarily.\n" .
		"- Mention visible setting, objects, architecture, landscape, activity, or atmosphere when relevant.\n\n" .
		"Accuracy rules:\n" .
		"- Never invent names of people.\n" .
		"- Never identify a specific location, mountain, lodge, landmark, room, or destination from appearance alone.\n" .
		"- Filename, parent content, and focus keywords are supporting context, not proof; only use them when consistent with what is visible.\n" .
		"- Do not include HTML or markdown.\n\n" .
		"Context:\n%s",
		$language,
		$alt_max_length,
		$context_text
	);

	$request_body = array(
		'model' => mlon_ai_get_model(),
		'messages' => array(
			array(
				'role'    => 'user',
				'content' => array(
					array(
						'type' => 'text',
						'text' => $prompt,
					),
					array(
						'type'      => 'image_url',
						'image_url' => array(
							'url' => $image_url,
						),
					),
				),
			),
		),
		'reasoning_effort' => 'none',
		'response_format'  => array(
			'type'        => 'json_schema',
			'json_schema' => array(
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
		'max_completion_tokens' => 500,
		'stream'                => false,
	);

	$response = wp_remote_post(
		'https://api.groq.com/openai/v1/chat/completions',
		array(
			'timeout' => 60,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
			),
			'body' => wp_json_encode( $request_body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'mlon_ai_http_error', $response->get_error_message() );
	}

	$status_code   = wp_remote_retrieve_response_code( $response );
	$response_body = wp_remote_retrieve_body( $response );
	$response_data = json_decode( $response_body, true );

	if ( $status_code < 200 || $status_code >= 300 ) {
		$message = 'Groq API request failed.';

		if ( is_array( $response_data ) && ! empty( $response_data['error']['message'] ) ) {
			$message = sanitize_text_field( $response_data['error']['message'] );
		}

		if ( 429 === $status_code ) {
			$message = 'Groq rate limit reached. Please wait for your Groq quota window to reset and try again. ' . $message;
		}

		return new WP_Error( 'mlon_ai_api_error', $message );
	}

	$output_text = mlon_ai_extract_output_text( $response_data );

	if ( is_wp_error( $output_text ) ) {
		return $output_text;
	}

	$metadata = json_decode( $output_text, true );

	if ( ! is_array( $metadata ) ) {
		return new WP_Error( 'mlon_ai_invalid_json', 'Unable to parse the structured Groq response.' );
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
