<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve one page of image attachments with missing ALT text.
 */
function mlon_get_missing_alt_images( $page = 1, $per_page = 25 ) {
	global $wpdb;

	$page     = max( 1, absint( $page ) );
	$per_page = min( 100, max( 1, absint( $per_page ) ) );
	$offset   = ( $page - 1 ) * $per_page;

	$sql = $wpdb->prepare(
		"
		SELECT
			p.ID,
			p.post_date,
			p.post_title,
			p.post_parent,
			pm.meta_value AS alt_text
		FROM {$wpdb->posts} AS p
		LEFT JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
			AND pm.meta_key = '_wp_attachment_image_alt'
		WHERE
			p.post_type = 'attachment'
			AND p.post_status = 'inherit'
			AND p.post_mime_type LIKE 'image/%%'
			AND (
				pm.meta_id IS NULL
				OR pm.meta_value = ''
				OR pm.meta_value IS NULL
			)
		ORDER BY p.ID DESC
		LIMIT %d OFFSET %d
		",
		$per_page,
		$offset
	);

	$results = $wpdb->get_results( $sql );

	return is_array( $results ) ? $results : array();
}

/**
 * Count image attachments with missing ALT text.
 */
function mlon_get_missing_alt_count() {
	global $wpdb;

	$sql = "
		SELECT COUNT(DISTINCT p.ID)
		FROM {$wpdb->posts} AS p
		LEFT JOIN {$wpdb->postmeta} AS pm
			ON p.ID = pm.post_id
			AND pm.meta_key = '_wp_attachment_image_alt'
		WHERE
			p.post_type = 'attachment'
			AND p.post_status = 'inherit'
			AND p.post_mime_type LIKE 'image/%'
			AND (
				pm.meta_id IS NULL
				OR pm.meta_value = ''
				OR pm.meta_value IS NULL
			)
	";

	return (int) $wpdb->get_var( $sql );
}
