<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build an inventory of image attachments with file size and dimensions.
 */
function mlon_get_large_image_inventory() {
	global $wpdb;

	$sql = "
		SELECT
			p.ID,
			p.post_date,
			p.post_title,
			p.post_parent,
			file_meta.meta_value AS attached_file,
			image_meta.meta_value AS attachment_metadata
		FROM {$wpdb->posts} AS p
		LEFT JOIN {$wpdb->postmeta} AS file_meta
			ON p.ID = file_meta.post_id
			AND file_meta.meta_key = '_wp_attached_file'
		LEFT JOIN {$wpdb->postmeta} AS image_meta
			ON p.ID = image_meta.post_id
			AND image_meta.meta_key = '_wp_attachment_metadata'
		WHERE
			p.post_type = 'attachment'
			AND p.post_status = 'inherit'
			AND p.post_mime_type LIKE 'image/%'
	";

	$rows = $wpdb->get_results( $sql );

	if ( ! is_array( $rows ) ) {
		return array();
	}

	$upload_dir = wp_get_upload_dir();
	$base_dir   = isset( $upload_dir['basedir'] )
		? trailingslashit( $upload_dir['basedir'] )
		: '';

	$inventory = array();

	foreach ( $rows as $row ) {
		$metadata = maybe_unserialize( $row->attachment_metadata );

		if ( ! is_array( $metadata ) ) {
			$metadata = array();
		}

		$width = isset( $metadata['width'] )
			? absint( $metadata['width'] )
			: 0;

		$height = isset( $metadata['height'] )
			? absint( $metadata['height'] )
			: 0;

		$file_size = isset( $metadata['filesize'] )
			? absint( $metadata['filesize'] )
			: 0;

		$relative_file = is_string( $row->attached_file )
			? ltrim( $row->attached_file, '/\\' )
			: '';

		if ( 0 === $file_size && '' !== $base_dir && '' !== $relative_file ) {
			$full_path = $base_dir . $relative_file;

			if ( is_file( $full_path ) ) {
				$disk_size = filesize( $full_path );

				if ( false !== $disk_size ) {
					$file_size = (int) $disk_size;
				}
			}
		}

		$inventory[] = array(
			'id'        => (int) $row->ID,
			'title'     => (string) $row->post_title,
			'date'      => (string) $row->post_date,
			'parent_id' => (int) $row->post_parent,
			'file'      => $relative_file,
			'filename'  => '' !== $relative_file ? basename( $relative_file ) : (string) $row->post_title,
			'file_size' => $file_size,
			'width'     => $width,
			'height'    => $height,
			'pixels'    => $width * $height,
		);
	}

	return $inventory;
}

/**
 * Test an image against enabled large-image thresholds.
 */
function mlon_large_image_matches_filters( $image, $min_bytes, $min_width, $min_height, $match_mode ) {
	$checks = array();

	if ( $min_bytes > 0 ) {
		$checks[] = $image['file_size'] >= $min_bytes;
	}

	if ( $min_width > 0 ) {
		$checks[] = $image['width'] >= $min_width;
	}

	if ( $min_height > 0 ) {
		$checks[] = $image['height'] >= $min_height;
	}

	if ( empty( $checks ) ) {
		return true;
	}

	if ( 'all' === $match_mode ) {
		return ! in_array( false, $checks, true );
	}

	return in_array( true, $checks, true );
}
