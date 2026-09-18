<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Save individual image metadata.
 */
add_action(
	'wp_ajax_mlon_update_image_metadata',
	'mlon_update_image_metadata'
);

function mlon_update_image_metadata() {

	if ( ! current_user_can( 'manage_options' ) ) {

		wp_send_json_error(
			array(
				'message' => 'Permission denied.',
			),
			403
		);
	}


	check_ajax_referer(
		'mlon_update_image_metadata',
		'nonce'
	);


	$attachment_id =
		isset( $_POST['attachment_id'] )
			? absint(
				$_POST['attachment_id']
			)
			: 0;


	if ( ! $attachment_id ) {

		wp_send_json_error(
			array(
				'message' =>
					'Invalid attachment ID.',
			)
		);
	}


	if (
		'attachment' !==
		get_post_type( $attachment_id )
	) {

		wp_send_json_error(
			array(
				'message' =>
					'Invalid attachment.',
			)
		);
	}


	if (
		! wp_attachment_is_image(
			$attachment_id
		)
	) {

		wp_send_json_error(
			array(
				'message' =>
					'The selected attachment is not an image.',
			)
		);
	}


	$alt =
		isset( $_POST['alt'] )
			? sanitize_text_field(
				wp_unslash(
					$_POST['alt']
				)
			)
			: '';


	$caption =
		isset( $_POST['caption'] )
			? sanitize_textarea_field(
				wp_unslash(
					$_POST['caption']
				)
			)
			: '';


	$description =
		isset( $_POST['description'] )
			? sanitize_textarea_field(
				wp_unslash(
					$_POST['description']
				)
			)
			: '';


	update_post_meta(
		$attachment_id,
		'_wp_attachment_image_alt',
		$alt
	);


	$result = wp_update_post(
		array(
			'ID'           => $attachment_id,
			'post_excerpt' => $caption,
			'post_content' => $description,
		),
		true
	);


	if ( is_wp_error( $result ) ) {

		wp_send_json_error(
			array(
				'message' =>
					$result->get_error_message(),
			)
		);
	}


	wp_send_json_success(
		array(
			'message' =>
				'Image metadata saved.',
		)
	);
}


/**
 * Bulk update selected images.
 */
add_action(
	'wp_ajax_mlon_bulk_update_metadata',
	'mlon_bulk_update_metadata'
);

function mlon_bulk_update_metadata() {

	if ( ! current_user_can( 'manage_options' ) ) {

		wp_send_json_error(
			array(
				'message' =>
					'Permission denied.',
			),
			403
		);
	}


	check_ajax_referer(
		'mlon_update_image_metadata',
		'nonce'
	);


	$attachment_ids =
		isset( $_POST['attachment_ids'] )
			? array_map(
				'absint',
				(array)
				$_POST['attachment_ids']
			)
			: array();


	$attachment_ids =
		array_slice(
			array_unique(
				$attachment_ids
			),
			0,
			50
		);


	if ( empty( $attachment_ids ) ) {

		wp_send_json_error(
			array(
				'message' =>
					'No images selected.',
			)
		);
	}


	$updated = 0;


	foreach (
		$attachment_ids
		as $attachment_id
	) {

		if (
			'attachment' !==
			get_post_type(
				$attachment_id
			)
		) {
			continue;
		}


		if (
			! wp_attachment_is_image(
				$attachment_id
			)
		) {
			continue;
		}


		$file =
			get_attached_file(
				$attachment_id
			);


		if ( ! $file ) {
			continue;
		}


		$filename =
			basename( $file );


		$suggested =
			mlon_generate_clean_image_name(
				$filename
			);


		if ( '' === $suggested ) {
			continue;
		}


		$current_alt =
			get_post_meta(
				$attachment_id,
				'_wp_attachment_image_alt',
				true
			);


		if (
			'' === trim(
				(string)
				$current_alt
			)
		) {

			update_post_meta(
				$attachment_id,
				'_wp_attachment_image_alt',
				$suggested
			);
		}


		$result =
			wp_update_post(
				array(
					'ID' =>
						$attachment_id,

					'post_excerpt' =>
						$suggested,

					'post_content' =>
						$suggested,
				),
				true
			);


		if (
			! is_wp_error(
				$result
			)
		) {
			$updated++;
		}
	}


	wp_send_json_success(
		array(
			'updated' =>
				$updated,

			'message' =>
				sprintf(
					'%d image(s) updated.',
					$updated
				),
		)
	);
}