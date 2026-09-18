<?php
/**
 * Plugin Name: MLON Missing Image Config
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Admin tool for finding images with missing Config and auditing oversized images by file size and dimensions.
 * Version: 2.2.0
 * Author: Mountain Lodges of Nepal
 * Author URI: https://mountainlodgesofnepal.com/
 * License: GPL-2.0-or-later
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * =========================================================
 * CONSTANTS
 * =========================================================
 */

define( 'MLON_MISSING_ALT_VERSION', '2.2.0' );


/**
 * =========================================================
 * ADMIN PAGE
 * =========================================================
 */

add_action( 'admin_menu', 'mlon_register_missing_alt_page' );

function mlon_register_missing_alt_page() {

	add_submenu_page(
		'Missing Image Config',
		'Missing Image Config',
		'manage_options',
		'mlon-missing-alt',
		'mlon_render_missing_alt_page'
	);
}


/**
 * =========================================================
 * FIND MISSING ALT IMAGES
 *
 * IMPORTANT:
 *
 * This function only retrieves the requested page.
 *
 * It does NOT load every attachment into PHP.
 * =========================================================
 */

function mlon_get_missing_alt_images( $page = 1, $per_page = 25 ) {

	global $wpdb;

	$page     = max( 1, absint( $page ) );
	$per_page = min( 100, max( 1, absint( $per_page ) ) );

	$offset = ( $page - 1 ) * $per_page;

	/*
	 * We want:
	 *
	 * 1. Image attachments
	 * 2. ALT meta does not exist
	 * OR
	 * 3. ALT meta exists but is empty
	 *
	 * LEFT JOIN allows us to identify both cases.
	 */

	$sql = $wpdb->prepare(
		"
		SELECT
			p.ID,
			p.post_date,
			p.post_title,
			pm.meta_value AS alt_text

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

		ORDER BY
			p.ID DESC

		LIMIT %d OFFSET %d
		",
		$per_page,
		$offset
	);

	$results = $wpdb->get_results( $sql );

	return is_array( $results ) ? $results : array();
}


/**
 * =========================================================
 * COUNT MISSING ALT IMAGES
 *
 * This performs a database COUNT only.
 * =========================================================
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


/**
 * =========================================================
 * CLEAN IMAGE FILENAME
 * =========================================================
 */

function mlon_generate_clean_image_name( $filename ) {

	/*
	 * Remove extension.
	 */
	$name = pathinfo(
		$filename,
		PATHINFO_FILENAME
	);

	/*
	 * Replace separators.
	 */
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

	/*
	 * Remove common camera/system prefixes.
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
			'/\b' . preg_quote( $prefix, '/' ) . '\b/i',
			' ',
			$name
		);
	}

	/*
	 * Remove dates:
	 *
	 * 2024
	 * 2024-08-15
	 * 20240815
	 */
	$name = preg_replace(
		'/\b(?:19|20)\d{2}(?:[-_\s]?(?:0[1-9]|1[0-2]))?(?:[-_\s]?(?:0[1-9]|[12]\d|3[01]))?\b/',
		' ',
		$name
	);

	/*
	 * Remove standalone numeric sequences.
	 *
	 * Examples:
	 * 01
	 * 001
	 * 123
	 */
	$name = preg_replace(
		'/\b\d+\b/',
		' ',
		$name
	);

	/*
	 * Remove remaining special characters.
	 */
	$name = preg_replace(
		'/[^\p{L}\p{N}\s]/u',
		' ',
		$name
	);

	/*
	 * Normalize whitespace.
	 */
	$name = preg_replace(
		'/\s+/u',
		' ',
		$name
	);

	$name = trim( $name );

	/*
	 * Convert to readable title case.
	 */
	if ( function_exists( 'mb_convert_case' ) ) {

		$name = mb_convert_case(
			mb_strtolower( $name ),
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


/**
 * =========================================================
 * AJAX: SAVE ONE IMAGE
 * =========================================================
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

	$attachment_id = isset( $_POST['attachment_id'] )
		? absint( $_POST['attachment_id'] )
		: 0;

	if ( ! $attachment_id ) {

		wp_send_json_error(
			array(
				'message' => 'Invalid attachment ID.',
			)
		);
	}

	if ( 'attachment' !== get_post_type( $attachment_id ) ) {

		wp_send_json_error(
			array(
				'message' => 'Invalid attachment.',
			)
		);
	}

	if ( ! wp_attachment_is_image( $attachment_id ) ) {

		wp_send_json_error(
			array(
				'message' => 'The selected attachment is not an image.',
			)
		);
	}

	$alt = isset( $_POST['alt'] )
		? sanitize_text_field(
			wp_unslash( $_POST['alt'] )
		)
		: '';

	$caption = isset( $_POST['caption'] )
		? sanitize_textarea_field(
			wp_unslash( $_POST['caption'] )
		)
		: '';

	$description = isset( $_POST['description'] )
		? sanitize_textarea_field(
			wp_unslash( $_POST['description'] )
		)
		: '';

	/*
	 * ALT
	 */
	update_post_meta(
		$attachment_id,
		'_wp_attachment_image_alt',
		$alt
	);

	/*
	 * Caption + Description
	 */
	wp_update_post(
		array(
			'ID'           => $attachment_id,
			'post_excerpt' => $caption,
			'post_content' => $description,
		)
	);

	wp_send_json_success(
		array(
			'message' => 'Image metadata saved.',
		)
	);
}


/**
 * =========================================================
 * AJAX: BULK UPDATE SELECTED IMAGES
 * =========================================================
 */

add_action(
	'wp_ajax_mlon_bulk_update_metadata',
	'mlon_bulk_update_metadata'
);

function mlon_bulk_update_metadata() {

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

	$attachment_ids = isset( $_POST['attachment_ids'] )
		? array_map(
			'absint',
			(array) $_POST['attachment_ids']
		)
		: array();

	/*
	 * Safety limit.
	 *
	 * Do not allow one AJAX request to update hundreds/thousands
	 * of records.
	 */
	$attachment_ids = array_slice(
		array_unique( $attachment_ids ),
		0,
		50
	);

	if ( empty( $attachment_ids ) ) {

		wp_send_json_error(
			array(
				'message' => 'No images selected.',
			)
		);
	}

	$updated = 0;

	foreach ( $attachment_ids as $attachment_id ) {

		if (
			'attachment' !==
			get_post_type( $attachment_id )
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

		$file = get_attached_file(
			$attachment_id
		);

		if ( ! $file ) {
			continue;
		}

		$filename = basename( $file );

		$suggested =
			mlon_generate_clean_image_name(
				$filename
			);

		if ( '' === $suggested ) {
			continue;
		}

		/*
		 * Only update ALT if it is currently empty.
		 */
		$current_alt = get_post_meta(
			$attachment_id,
			'_wp_attachment_image_alt',
			true
		);

		if ( '' === trim( (string) $current_alt ) ) {

			update_post_meta(
				$attachment_id,
				'_wp_attachment_image_alt',
				$suggested
			);
		}

		/*
		 * Caption and description are also populated
		 * from the cleaned filename.
		 */
		wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_excerpt' => $suggested,
				'post_content' => $suggested,
			)
		);

		$updated++;
	}

	wp_send_json_success(
		array(
			'updated' => $updated,
			'message' => sprintf(
				'%d image(s) updated.',
				$updated
			),
		)
	);
}


/**
 * =========================================================
 * LARGE IMAGE AUDIT
 * =========================================================
 */

function mlon_get_large_image_inventory() {

	global $wpdb;

	/*
	 * Retrieve the image records in one database query. Width/height and,
	 * on newer WordPress versions, file size are already stored inside
	 * _wp_attachment_metadata. We only call filesize() as a fallback.
	 */
	$sql = "
		SELECT
			p.ID,
			p.post_date,
			p.post_title,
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

		$metadata = maybe_unserialize(
			$row->attachment_metadata
		);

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

		if (
			0 === $file_size &&
			'' !== $base_dir &&
			'' !== $relative_file
		) {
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
			'file'      => $relative_file,
			'filename'  => '' !== $relative_file
				? basename( $relative_file )
				: (string) $row->post_title,
			'file_size' => $file_size,
			'width'     => $width,
			'height'    => $height,
			'pixels'    => $width * $height,
		);
	}

	return $inventory;
}


function mlon_large_image_matches_filters(
	$image,
	$min_bytes,
	$min_width,
	$min_height,
	$match_mode
) {

	$checks = array();

	if ( $min_bytes > 0 ) {
		$checks[] =
			$image['file_size'] >= $min_bytes;
	}

	if ( $min_width > 0 ) {
		$checks[] =
			$image['width'] >= $min_width;
	}

	if ( $min_height > 0 ) {
		$checks[] =
			$image['height'] >= $min_height;
	}

	if ( empty( $checks ) ) {
		return true;
	}

	if ( 'all' === $match_mode ) {
		return ! in_array(
			false,
			$checks,
			true
		);
	}

	return in_array(
		true,
		$checks,
		true
	);
}


function mlon_render_admin_tabs( $active_view ) {

	$missing_url = add_query_arg(
		array(
			'page' => 'mlon-missing-alt',
			'view' => 'missing-alt',
		),
		admin_url( 'admin.php' )
	);

	$large_url = add_query_arg(
		array(
			'page' => 'mlon-missing-alt',
			'view' => 'large-images',
		),
		admin_url( 'admin.php' )
	);

	?>
	<nav class="nav-tab-wrapper mlon-tabs">
		<a
			href="<?php echo esc_url( $missing_url ); ?>"
			class="nav-tab <?php echo 'missing-alt' === $active_view ? 'nav-tab-active' : ''; ?>"
		>
			Missing ALT
		</a>
		<a
			href="<?php echo esc_url( $large_url ); ?>"
			class="nav-tab <?php echo 'large-images' === $active_view ? 'nav-tab-active' : ''; ?>"
		>
			Large Images
		</a>
	</nav>
	<?php
}


function mlon_render_large_images_page() {

	$per_page = 25;

	$current_page = isset( $_GET['paged'] )
		? max( 1, absint( $_GET['paged'] ) )
		: 1;

	$min_kb = isset( $_GET['min_kb'] )
		? max( 0, absint( $_GET['min_kb'] ) )
		: 500;

	$min_width = isset( $_GET['min_width'] )
		? max( 0, absint( $_GET['min_width'] ) )
		: 2000;

	$min_height = isset( $_GET['min_height'] )
		? max( 0, absint( $_GET['min_height'] ) )
		: 1200;

	$match_mode = isset( $_GET['match'] ) && 'all' === sanitize_key( wp_unslash( $_GET['match'] ) )
		? 'all'
		: 'any';

	$allowed_sorts = array(
		'file_size',
		'pixels',
		'width',
		'height',
		'date',
	);

	$sort = isset( $_GET['sort'] )
		? sanitize_key( wp_unslash( $_GET['sort'] ) )
		: 'file_size';

	if ( ! in_array( $sort, $allowed_sorts, true ) ) {
		$sort = 'file_size';
	}

	$order = isset( $_GET['order'] ) && 'asc' === sanitize_key( wp_unslash( $_GET['order'] ) )
		? 'asc'
		: 'desc';

	$min_bytes = $min_kb * 1024;
	$inventory = mlon_get_large_image_inventory();

	$images = array_values(
		array_filter(
			$inventory,
			function( $image ) use (
				$min_bytes,
				$min_width,
				$min_height,
				$match_mode
			) {
				return mlon_large_image_matches_filters(
					$image,
					$min_bytes,
					$min_width,
					$min_height,
					$match_mode
				);
			}
		)
	);

	usort(
		$images,
		function( $a, $b ) use ( $sort, $order ) {

			if ( 'date' === $sort ) {
				$a_value = strtotime( $a['date'] );
				$b_value = strtotime( $b['date'] );
			} else {
				$a_value = isset( $a[ $sort ] )
					? (int) $a[ $sort ]
					: 0;

				$b_value = isset( $b[ $sort ] )
					? (int) $b[ $sort ]
					: 0;
			}

			if ( $a_value === $b_value ) {
				return $b['id'] <=> $a['id'];
			}

			$result = $a_value <=> $b_value;

			return 'asc' === $order
				? $result
				: -$result;
		}
	);

	$total_images = count( $images );
	$total_pages  = max(
		1,
		(int) ceil( $total_images / $per_page )
	);

	if ( $current_page > $total_pages ) {
		$current_page = $total_pages;
	}

	$offset = ( $current_page - 1 ) * $per_page;
	$page_images = array_slice(
		$images,
		$offset,
		$per_page
	);

	$pagination_args = array(
		'page'       => 'mlon-missing-alt',
		'view'       => 'large-images',
		'min_kb'     => $min_kb,
		'min_width'  => $min_width,
		'min_height' => $min_height,
		'match'      => $match_mode,
		'sort'       => $sort,
		'order'      => $order,
		'paged'      => '%#%',
	);

	?>
	<div class="wrap">

		<h1 class="wp-heading-inline">
			MLON — Image Audit
		</h1>

		<hr class="wp-header-end">

		<?php mlon_render_admin_tabs( 'large-images' ); ?>

		<div class="mlon-large-summary">
			<div class="mlon-stat">
				<strong><?php echo esc_html( number_format_i18n( $total_images ) ); ?></strong>
				<span>matching large images</span>
			</div>
			<div class="mlon-stat">
				Scanned
				<strong><?php echo esc_html( number_format_i18n( count( $inventory ) ) ); ?></strong>
				<span>image attachments</span>
			</div>
		</div>

		<form method="get" class="mlon-large-filters">
			<input type="hidden" name="page" value="mlon-missing-alt">
			<input type="hidden" name="view" value="large-images">

			<label>
				<span>Min file size (KB)</span>
				<input type="number" min="0" step="50" name="min_kb" value="<?php echo esc_attr( $min_kb ); ?>">
			</label>

			<label>
				<span>Min width (px)</span>
				<input type="number" min="0" step="100" name="min_width" value="<?php echo esc_attr( $min_width ); ?>">
			</label>

			<label>
				<span>Min height (px)</span>
				<input type="number" min="0" step="100" name="min_height" value="<?php echo esc_attr( $min_height ); ?>">
			</label>

			<label>
				<span>Threshold match</span>
				<select name="match">
					<option value="any" <?php selected( $match_mode, 'any' ); ?>>Any threshold</option>
					<option value="all" <?php selected( $match_mode, 'all' ); ?>>All thresholds</option>
				</select>
			</label>

			<label>
				<span>Sort by</span>
				<select name="sort">
					<option value="file_size" <?php selected( $sort, 'file_size' ); ?>>File size</option>
					<option value="pixels" <?php selected( $sort, 'pixels' ); ?>>Pixel area</option>
					<option value="width" <?php selected( $sort, 'width' ); ?>>Width</option>
					<option value="height" <?php selected( $sort, 'height' ); ?>>Height</option>
					<option value="date" <?php selected( $sort, 'date' ); ?>>Upload date</option>
				</select>
			</label>

			<label>
				<span>Order</span>
				<select name="order">
					<option value="desc" <?php selected( $order, 'desc' ); ?>>Largest first</option>
					<option value="asc" <?php selected( $order, 'asc' ); ?>>Smallest first</option>
				</select>
			</label>

			<div class="mlon-filter-action">
				<button type="submit" class="button button-primary">Apply Filters</button>
			</div>
		</form>

		<p class="description mlon-large-note">
			Set any threshold to 0 to disable that test. “Any threshold” shows an image when at least one enabled limit is reached; “All thresholds” requires every enabled limit to be reached.
		</p>

		<?php if ( empty( $page_images ) ) : ?>
			<div class="notice notice-success inline">
				<p>No images match the current size and dimension thresholds.</p>
			</div>
		<?php else : ?>

			<table class="wp-list-table widefat fixed striped mlon-large-table">
				<thead>
					<tr>
						<th class="mlon-image">Image</th>
						<th>Filename</th>
						<th class="mlon-size-col">File Size</th>
						<th class="mlon-dim-col">Dimensions</th>
						<th class="mlon-pixels-col">Megapixels</th>
						<th>Uploaded</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $page_images as $image ) : ?>
					<?php
					$attachment_id = (int) $image['id'];
					$thumbnail = wp_get_attachment_image(
						$attachment_id,
						array( 100, 80 ),
						false,
						array(
							'class' => 'mlon-thumb',
							'alt'   => '',
						)
					);

					$edit_url = get_edit_post_link( $attachment_id );
					$file_url = wp_get_attachment_url( $attachment_id );
					$megapixels = $image['pixels'] > 0
						? $image['pixels'] / 1000000
						: 0;
					?>
					<tr>
						<td class="mlon-image">
							<?php if ( $file_url ) : ?>
								<a href="<?php echo esc_url( $file_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo wp_kses_post( $thumbnail ); ?>
								</a>
							<?php else : ?>
								<?php echo wp_kses_post( $thumbnail ); ?>
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( $image['filename'] ); ?></strong>
							<div class="mlon-id">ID: <?php echo esc_html( $attachment_id ); ?></div>
						</td>
						<td>
							<strong><?php echo esc_html( size_format( $image['file_size'], 2 ) ); ?></strong>
							<div class="mlon-id"><?php echo esc_html( number_format_i18n( $image['file_size'] ) ); ?> bytes</div>
						</td>
						<td>
							<strong><?php echo esc_html( number_format_i18n( $image['width'] ) ); ?> × <?php echo esc_html( number_format_i18n( $image['height'] ) ); ?></strong>
							<div class="mlon-id">pixels</div>
						</td>
						<td>
							<?php echo esc_html( number_format_i18n( $megapixels, 2 ) ); ?> MP
						</td>
						<td>
							<?php
							echo esc_html(
								mysql2date(
									get_option( 'date_format' ),
									$image['date']
								)
							);
							?>
						</td>
						<td>
							<a class="button" href="<?php echo esc_url( $edit_url ); ?>">Edit Media</a>
							<?php if ( $file_url ) : ?>
								<p><a href="<?php echo esc_url( $file_url ); ?>" target="_blank" rel="noopener noreferrer">View Original</a></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( $total_pages > 1 ) : ?>
				<div class="tablenav bottom">
					<div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg(
										$pagination_args,
										admin_url( 'admin.php' )
									),
									'format'    => '',
									'current'   => $current_page,
									'total'     => $total_pages,
									'prev_text' => '&laquo; Previous',
									'next_text' => 'Next &raquo;',
									'type'      => 'plain',
								)
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>

		<?php endif; ?>
	</div>

	<style>
		.mlon-tabs {
			margin: 18px 0 20px;
		}
		.mlon-large-summary {
			display: flex;
			gap: 15px;
			margin: 20px 0;
			flex-wrap: wrap;
		}
		.mlon-stat {
			background: #fff;
			border: 1px solid #dcdcde;
			border-radius: 4px;
			padding: 10px 15px;
		}
		.mlon-stat strong {
			font-size: 20px;
			margin-right: 5px;
		}
		.mlon-large-filters {
			display: flex;
			align-items: flex-end;
			gap: 12px;
			padding: 15px;
			background: #fff;
			border: 1px solid #dcdcde;
			flex-wrap: wrap;
		}
		.mlon-large-filters label {
			display: flex;
			flex-direction: column;
			gap: 5px;
		}
		.mlon-large-filters label > span {
			font-weight: 600;
		}
		.mlon-large-filters input[type="number"] {
			width: 130px;
		}
		.mlon-filter-action {
			padding-bottom: 1px;
		}
		.mlon-large-note {
			margin: 10px 0 16px;
		}
		.mlon-image {
			width: 105px;
		}
		.mlon-size-col,
		.mlon-dim-col,
		.mlon-pixels-col {
			width: 130px;
		}
		.mlon-thumb {
			width: 90px;
			height: 70px;
			object-fit: cover;
			border: 1px solid #dcdcde;
			border-radius: 3px;
		}
		.mlon-id {
			font-size: 11px;
			color: #646970;
			margin-top: 4px;
		}
		.tablenav-pages {
			margin-top: 15px;
		}
		.tablenav-pages .page-numbers {
			display: inline-block;
			padding: 5px 10px;
			margin-right: 3px;
			border: 1px solid #dcdcde;
			background: #fff;
			text-decoration: none;
			border-radius: 3px;
		}
		.tablenav-pages .current {
			background: #2271b1;
			border-color: #2271b1;
			color: #fff;
		}
	</style>
	<?php
}


/**
 * =========================================================
 * ADMIN PAGE
 * =========================================================
 */

function mlon_render_missing_alt_page() {

	if ( ! current_user_can( 'manage_options' ) ) {

		wp_die(
			esc_html__(
				'You do not have permission to access this page.',
				'mlon-missing-alt'
			),
			403
		);
	}

	$view = isset( $_GET['view'] )
		? sanitize_key( wp_unslash( $_GET['view'] ) )
		: 'missing-alt';

	if ( 'large-images' === $view ) {
		mlon_render_large_images_page();
		return;
	}

	$per_page = 25;

	$current_page = isset( $_GET['paged'] )
		? max(
			1,
			absint( $_GET['paged'] )
		)
		: 1;

	$total_missing =
		mlon_get_missing_alt_count();

	$total_pages = max(
		1,
		(int) ceil(
			$total_missing / $per_page
		)
	);

	if (
		$current_page >
		$total_pages
	) {
		$current_page =
			$total_pages;
	}

	$images =
		mlon_get_missing_alt_images(
			$current_page,
			$per_page
		);

	$nonce =
		wp_create_nonce(
			'mlon_update_image_metadata'
		);

	?>

	<div class="wrap">

		<h1 class="wp-heading-inline">
			MLON — Missing Image Config
		</h1>

		<hr class="wp-header-end">

		<?php mlon_render_admin_tabs( 'missing-alt' ); ?>

		<div class="mlon-toolbar">

			<div class="mlon-stat">

				<strong>
					<?php
					echo esc_html(
						number_format_i18n(
							$total_missing
						)
					);
					?>
				</strong>

				<span>
					images missing ALT
				</span>

			</div>


			<div class="mlon-stat">

				Page
				<strong>
					<?php
					echo esc_html(
						$current_page
					);
					?>
				</strong>

				of

				<strong>
					<?php
					echo esc_html(
						$total_pages
					);
					?>
				</strong>

			</div>


			<?php if ( ! empty( $images ) ) : ?>

				<button
					type="button"
					class="button button-primary"
					id="mlon-bulk-update"
				>
					Apply Selected Suggestions
				</button>

			<?php endif; ?>

		</div>


		<div
			id="mlon-message"
			class="notice inline"
			style="display:none;"
		>
		</div>


		<?php if ( empty( $images ) ) : ?>

			<div class="notice notice-success inline">

				<p>
					<strong>Great!</strong>
					No images with missing Config were found.
				</p>

			</div>

		<?php else : ?>


			<table class="wp-list-table widefat fixed striped">

				<thead>

					<tr>

						<th class="mlon-check">

							<input
								type="checkbox"
								id="mlon-select-all"
							>

						</th>

						<th class="mlon-image">
							Image
						</th>

						<th>
							Filename
						</th>

						<th>
							Suggested ALT
						</th>

						<th>
							Suggested Caption
						</th>

						<th>
							Suggested Description
						</th>

						<th>
							Uploaded
						</th>

						<th>
							Action
						</th>

					</tr>

				</thead>


				<tbody>

				<?php foreach ( $images as $image ) : ?>

					<?php

					$attachment_id =
						(int) $image->ID;

					$file =
						get_attached_file(
							$attachment_id
						);

					$filename =
						$file
							? basename( $file )
							: $image->post_title;

					$suggested =
						mlon_generate_clean_image_name(
							$filename
						);

					$thumbnail =
						wp_get_attachment_image(
							$attachment_id,
							array(
								100,
								80,
							),
							false,
							array(
								'class' =>
									'mlon-thumb',
								'alt' => '',
							)
						);

					$edit_url =
						get_edit_post_link(
							$attachment_id
						);

					?>

					<tr
						data-id="<?php
							echo esc_attr(
								$attachment_id
							);
						?>"
					>

						<td>

							<input
								type="checkbox"
								class="mlon-select"
								value="<?php
									echo esc_attr(
										$attachment_id
									);
								?>"
							>

						</td>


						<td class="mlon-image">

							<a
								href="<?php
									echo esc_url(
										$edit_url
									);
								?>"
							>

								<?php
								echo wp_kses_post(
									$thumbnail
								);
								?>

							</a>

						</td>


						<td>

							<strong>
								<?php
								echo esc_html(
									$filename
								);
								?>
							</strong>

							<div class="mlon-id">

								ID:
								<?php
								echo esc_html(
									$attachment_id
								);
								?>

							</div>

						</td>


						<td>

							<input
								type="text"
								class="mlon-input mlon-alt"
								value="<?php
									echo esc_attr(
										$suggested
									);
								?>"
							>

						</td>


						<td>

							<input
								type="text"
								class="mlon-input mlon-caption"
								value="<?php
									echo esc_attr(
										$suggested
									);
								?>"
							>

						</td>


						<td>

							<textarea
								class="mlon-input mlon-description"
								rows="3"
							><?php
								echo esc_textarea(
									$suggested
								);
							?></textarea>

						</td>


						<td>

							<?php
							echo esc_html(
								mysql2date(
									get_option(
										'date_format'
									),
									$image->post_date
								)
							);
							?>

						</td>


						<td>

							<button
								type="button"
								class="button mlon-save"
							>
								Save
							</button>

							<p>

								<a
									href="<?php
										echo esc_url(
											$edit_url
										);
									?>"
								>
									Edit Media
								</a>

							</p>

						</td>

					</tr>

				<?php endforeach; ?>

				</tbody>

			</table>


			<?php if ( $total_pages > 1 ) : ?>

				<div class="tablenav bottom">

					<div class="tablenav-pages">

						<?php

						echo wp_kses_post(
							paginate_links(
								array(
									'base' =>
										add_query_arg(
											array(
												'page' =>
													'mlon-missing-alt',
												'paged' =>
													'%#%',
											),
											admin_url(
												'admin.php'
											)
										),

									'format' =>
										'',

									'current' =>
										$current_page,

									'total' =>
										$total_pages,

									'prev_text' =>
										'&laquo; Previous',

									'next_text' =>
										'Next &raquo;',

									'type' =>
										'plain',
								)
							)
						);

						?>

					</div>

				</div>

			<?php endif; ?>


		<?php endif; ?>

	</div>


	<style>

		.mlon-tabs {
			margin: 18px 0 20px;
		}

		.mlon-toolbar {
			display: flex;
			align-items: center;
			gap: 15px;
			margin: 20px 0;
			flex-wrap: wrap;
		}

		.mlon-stat {
			background: #fff;
			border: 1px solid #dcdcde;
			border-radius: 4px;
			padding: 10px 15px;
		}

		.mlon-stat strong {
			font-size: 20px;
			margin-right: 5px;
		}

		.mlon-check {
			width: 35px;
		}

		.mlon-image {
			width: 105px;
		}

		.mlon-thumb {
			width: 90px;
			height: 70px;
			object-fit: cover;
			border: 1px solid #dcdcde;
			border-radius: 3px;
		}

		.mlon-id {
			font-size: 11px;
			color: #646970;
			margin-top: 4px;
		}

		.mlon-input {
			width: 100%;
			box-sizing: border-box;
		}

		.mlon-description {
			resize: vertical;
		}

		.mlon-saving {
			opacity: .5;
			pointer-events: none;
		}

		.mlon-success-row {
			background: #edfaef !important;
		}

		.mlon-message-success {
			border-left-color: #00a32a !important;
		}

		.mlon-message-error {
			border-left-color: #d63638 !important;
		}

		.tablenav-pages {
			margin-top: 15px;
		}

		.tablenav-pages .page-numbers {
			display: inline-block;
			padding: 5px 10px;
			margin-right: 3px;
			border: 1px solid #dcdcde;
			background: #fff;
			text-decoration: none;
			border-radius: 3px;
		}

		.tablenav-pages .current {
			background: #2271b1;
			border-color: #2271b1;
			color: #fff;
		}

	</style>


	<script>

	document.addEventListener(
		'DOMContentLoaded',
		function() {

			const ajaxUrl =
				'<?php echo esc_js(
					admin_url(
						'admin-ajax.php'
					)
				); ?>';

			const nonce =
				'<?php echo esc_js(
					$nonce
				); ?>';


			/*
			 * Select all.
			 */
			const selectAll =
				document.getElementById(
					'mlon-select-all'
				);

			if ( selectAll ) {

				selectAll.addEventListener(
					'change',
					function() {

						document
							.querySelectorAll(
								'.mlon-select'
							)
							.forEach(
								function(checkbox) {

									checkbox.checked =
										selectAll.checked;

								}
							);

					}
				);

			}


			/*
			 * Display message.
			 */
			function showMessage(
				message,
				type
			) {

				const box =
					document.getElementById(
						'mlon-message'
					);

				if ( ! box ) {
					return;
				}

				box.className =
					'notice inline ' +
					(
						type === 'success'
							? 'notice-success mlon-message-success'
							: 'notice-error mlon-message-error'
					);

				box.innerHTML =
					'<p>' +
					message +
					'</p>';

				box.style.display =
					'block';

			}


			/*
			 * Save individual image.
			 */
			function saveImage(
				row,
				button
			) {

				const id =
					row.dataset.id;

				const alt =
					row.querySelector(
						'.mlon-alt'
					).value;

				const caption =
					row.querySelector(
						'.mlon-caption'
					).value;

				const description =
					row.querySelector(
						'.mlon-description'
					).value;


				button.disabled =
					true;

				button.textContent =
					'Saving...';


				const data =
					new FormData();

				data.append(
					'action',
					'mlon_update_image_metadata'
				);

				data.append(
					'nonce',
					nonce
				);

				data.append(
					'attachment_id',
					id
				);

				data.append(
					'alt',
					alt
				);

				data.append(
					'caption',
					caption
				);

				data.append(
					'description',
					description
				);


				fetch(
					ajaxUrl,
					{
						method: 'POST',
						body: data
					}
				)
				.then(
					response =>
						response.json()
				)
				.then(
					result => {

						if (
							result.success
						) {

							button.textContent =
								'Saved';

							row.classList.add(
								'mlon-success-row'
							);

							showMessage(
								result.data.message,
								'success'
							);

						} else {

							button.disabled =
								false;

							button.textContent =
								'Save';

							showMessage(
								result.data.message ||
								'Unable to save image.',
								'error'
							);

						}

					}
				)
				.catch(
					function() {

						button.disabled =
							false;

						button.textContent =
							'Save';

						showMessage(
							'Unexpected server error.',
							'error'
						);

					}
				);

			}


			/*
			 * Individual Save buttons.
			 */
			document
				.querySelectorAll(
					'.mlon-save'
				)
				.forEach(
					function(button) {

						button.addEventListener(
							'click',
							function() {

								const row =
									button.closest(
										'tr'
									);

								saveImage(
									row,
									button
								);

							}
						);

					}
				);


			/*
			 * Bulk update.
			 */
			const bulkButton =
				document.getElementById(
					'mlon-bulk-update'
				);

			if ( bulkButton ) {

				bulkButton.addEventListener(
					'click',
					function() {

						const selected = [];

						document
							.querySelectorAll(
								'.mlon-select:checked'
							)
							.forEach(
								function(checkbox) {

									selected.push(
										checkbox.value
									);

								}
							);


						if (
							selected.length === 0
						) {

							alert(
								'Please select at least one image.'
							);

							return;

						}


						if (
							! confirm(
								'Apply filename-based suggestions to ' +
								selected.length +
								' selected image(s)?'
							)
						) {

							return;

						}


						bulkButton.disabled =
							true;

						bulkButton.textContent =
							'Updating...';


						const data =
							new FormData();

						data.append(
							'action',
							'mlon_bulk_update_metadata'
						);

						data.append(
							'nonce',
							nonce
						);


						selected.forEach(
							function(id) {

								data.append(
									'attachment_ids[]',
									id
								);

							}
						);


						fetch(
							ajaxUrl,
							{
								method: 'POST',
								body: data
							}
						)
						.then(
							response =>
								response.json()
						)
						.then(
							result => {

								if (
									result.success
								) {

									showMessage(
										result.data.message,
										'success'
									);

									setTimeout(
										function() {

											window.location.reload();

										},
										800
									);

								} else {

									bulkButton.disabled =
										false;

									bulkButton.textContent =
										'Apply Selected Suggestions';

									showMessage(
										result.data.message ||
										'Unable to update images.',
										'error'
									);

								}

							}
						)
						.catch(
							function() {

								bulkButton.disabled =
									false;

								bulkButton.textContent =
									'Apply Selected Suggestions';

								showMessage(
									'Unexpected server error.',
									'error'
								);

							}
						);

					}
				);

			}

		}
	);

	</script>

	<?php
}