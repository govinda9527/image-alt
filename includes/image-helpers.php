<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generate readable metadata text from an image filename.
 */
function mlon_generate_clean_image_name( $filename ) {
	$name = pathinfo( $filename, PATHINFO_FILENAME );

	$name = str_replace(
		array( '-', '_', '+', '.', '@', '#', '%', '&' ),
		' ',
		$name
	);

	$prefixes = array(
		'IMG',
		'DSC',
		'DSCN',
		'PXL',
		'DJI',
		'GOPR',
		'WP',
		'Screenshot',
		'Screen Shot',
		'WhatsApp Image',
	);

	foreach ( $prefixes as $prefix ) {
		$name = preg_replace(
			'/\b' . preg_quote( $prefix, '/' ) . '\b/i',
			' ',
			$name
		);
	}

	$name = preg_replace(
		'/\b(?:19|20)\d{2}(?:[-_\s]?(?:0[1-9]|1[0-2]))?(?:[-_\s]?(?:0[1-9]|[12]\d|3[01]))?\b/',
		' ',
		$name
	);

	$name = preg_replace( '/\b\d+\b/', ' ', $name );
	$name = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $name );
	$name = preg_replace( '/\s+/u', ' ', $name );
	$name = trim( $name );

	if ( function_exists( 'mb_convert_case' ) && function_exists( 'mb_strtolower' ) ) {
		$name = mb_convert_case(
			mb_strtolower( $name, 'UTF-8' ),
			MB_CASE_TITLE,
			'UTF-8'
		);
	} else {
		$name = ucwords( strtolower( $name ) );
	}

	return $name;
}
