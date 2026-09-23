<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_mlon_update_image_metadata', 'mlon_update_image_metadata' );
add_action( 'wp_ajax_mlon_bulk_update_metadata', 'mlon_bulk_update_metadata' );

/**
 * Save metadata for one image attachment.
 */
function mlon_update_image_metadata() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	check_ajax_referer( 'mlon_update_image_metadata', 'nonce' );

	$attachment_id = isset( $_POST['attachment_id'] )
		? absint( $_POST['attachment_id'] )
		: 0;

	if ( ! $attachment_id ) {
		wp_send_json_error( array( 'message' => 'Invalid attachment ID.' ) );
	}

	if ( 'attachment' !== get_post_type( $attachment_id ) ) {
		wp_send_json_error( array( 'message' => 'Invalid attachment.' ) );
	}

	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		wp_send_json_error( array( 'message' => 'The selected attachment is not an image.' ) );
	}

	$alt = isset( $_POST['alt'] )
		? sanitize_text_field( wp_unslash( $_POST['alt'] ) )
		: '';

	$caption = isset( $_POST['caption'] )
		? sanitize_textarea_field( wp_unslash( $_POST['caption'] ) )
		: '';

	$description = isset( $_POST['description'] )
		? sanitize_textarea_field( wp_unslash( $_POST['description'] ) )
		: '';

	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );

	$result = wp_update_post(
		array(
			'ID'           => $attachment_id,
			'post_excerpt' => $caption,
			'post_content' => $description,
		),
		true
	);

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => 'Image metadata saved.' ) );
}

/**
 * Bulk-apply filename-based suggestions to selected image attachments.
 */
function mlon_bulk_update_metadata() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	check_ajax_referer( 'mlon_update_image_metadata', 'nonce' );

	$attachment_ids = isset( $_POST['attachment_ids'] )
		? array_map( 'absint', (array) $_POST['attachment_ids'] )
		: array();

	$attachment_ids = array_slice( array_unique( $attachment_ids ), 0, 50 );

	if ( empty( $attachment_ids ) ) {
		wp_send_json_error( array( 'message' => 'No images selected.' ) );
	}

	$updated = 0;

	foreach ( $attachment_ids as $attachment_id ) {
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			continue;
		}

		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			continue;
		}

		$file = get_attached_file( $attachment_id );

		if ( ! $file ) {
			continue;
		}

		$suggested = mlon_generate_clean_image_name( basename( $file ) );

		if ( '' === $suggested ) {
			continue;
		}

		$current_alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		if ( '' === trim( (string) $current_alt ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $suggested );
		}

		$result = wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_excerpt' => $suggested,
				'post_content' => $suggested,
			),
			true
		);

		if ( ! is_wp_error( $result ) ) {
			$updated++;
		}
	}

	wp_send_json_success(
		array(
			'updated' => $updated,
			'message' => sprintf( '%d image(s) updated.', $updated ),
		)
	);
}

/**
 * Generate reviewable metadata suggestions for one image using AI.
 */
add_action( 'wp_ajax_mlon_generate_ai_metadata', 'mlon_generate_ai_metadata_ajax' );

function mlon_generate_ai_metadata_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	check_ajax_referer( 'mlon_generate_ai_metadata', 'nonce' );

	$attachment_id = isset( $_POST['attachment_id'] )
		? absint( $_POST['attachment_id'] )
		: 0;

	if ( ! $attachment_id ) {
		wp_send_json_error( array( 'message' => 'Invalid attachment ID.' ) );
	}

	$result = mlon_ai_generate_image_metadata( $attachment_id );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success(
		array(
			'alt'         => $result['alt'],
			'caption'     => $result['caption'],
			'description' => $result['description'],
			'model'       => $result['model'],
			'message'     => 'AI suggestions generated. Review them before saving.',
		)
	);
}

/**
 * Save the current editable fields for selected rows.
 * This is intentionally different from the filename-based bulk suggestion action.
 */
add_action( 'wp_ajax_mlon_bulk_save_metadata', 'mlon_bulk_save_metadata' );

function mlon_bulk_save_metadata() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
	}

	check_ajax_referer( 'mlon_update_image_metadata', 'nonce' );

	$items_json = isset( $_POST['items'] )
		? wp_unslash( $_POST['items'] )
		: '';

	$items = json_decode( $items_json, true );

	if ( ! is_array( $items ) || empty( $items ) ) {
		wp_send_json_error( array( 'message' => 'No image metadata was submitted.' ) );
	}

	$items = array_slice( $items, 0, 50 );
	$saved = 0;
	$failed = 0;

	foreach ( $items as $item ) {
		$attachment_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;

		if (
			! $attachment_id ||
			'attachment' !== get_post_type( $attachment_id ) ||
			! wp_attachment_is_image( $attachment_id )
		) {
			$failed++;
			continue;
		}

		$alt = isset( $item['alt'] )
			? sanitize_text_field( $item['alt'] )
			: '';

		$caption = isset( $item['caption'] )
			? sanitize_textarea_field( $item['caption'] )
			: '';

		$description = isset( $item['description'] )
			? sanitize_textarea_field( $item['description'] )
			: '';

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );

		$result = wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_excerpt' => $caption,
				'post_content' => $description,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			$failed++;
			continue;
		}

		$saved++;
	}

	wp_send_json_success(
		array(
			'saved'   => $saved,
			'failed'  => $failed,
			'message' => $failed
				? sprintf( '%d image(s) saved; %d failed.', $saved, $failed )
				: sprintf( '%d image(s) saved.', $saved ),
		)
	);
}
