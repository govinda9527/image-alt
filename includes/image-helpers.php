<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Generate readable image text from filename.
 */
function mlon_generate_clean_image_name( $filename ) {

	$name = pathinfo(
		$filename,
		PATHINFO_FILENAME
	);

	$name = str_replace(
		array(
			'-',
			'_',
			'+',
			'.',
			'@',
			'#',
			'%',
			'&',
		),
		' ',
		$name
	);


	/**
	 * Common camera/system prefixes.
	 */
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
			'/\b' .
			preg_quote( $prefix, '/' ) .
			'\b/i',
			' ',
			$name
		);
	}


	/**
	 * Remove dates.
	 */
	$name = preg_replace(
		'/\b(?:19|20)\d{2}(?:[-_\s]?(?:0[1-9]|1[0-2]))?(?:[-_\s]?(?:0[1-9]|[12]\d|3[01]))?\b/',
		' ',
		$name
	);


	/**
	 * Remove standalone numbers.
	 */
	$name = preg_replace(
		'/\b\d+\b/',
		' ',
		$name
	);


	/**
	 * Remove special characters.
	 */
	$name = preg_replace(
		'/[^\p{L}\p{N}\s]/u',
		' ',
		$name
	);


	/**
	 * Normalize spaces.
	 */
	$name = preg_replace(
		'/\s+/u',
		' ',
		$name
	);

	$name = trim( $name );


	/**
	 * Convert to title case.
	 */
	if ( function_exists( 'mb_convert_case' ) ) {

		$name = mb_convert_case(
			mb_strtolower(
				$name,
				'UTF-8'
			),
			MB_CASE_TITLE,
			'UTF-8'
		);

	} else {

		$name = ucwords(
			strtolower( $name )
		);
	}

	return $name;
}