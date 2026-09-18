<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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

$allowed_sorts = array( 'file_size', 'pixels', 'width', 'height', 'date' );
$sort          = isset( $_GET['sort'] )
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
		function( $image ) use ( $min_bytes, $min_width, $min_height, $match_mode ) {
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
			$a_value = isset( $a[ $sort ] ) ? (int) $a[ $sort ] : 0;
			$b_value = isset( $b[ $sort ] ) ? (int) $b[ $sort ] : 0;
		}

		if ( $a_value === $b_value ) {
			return $b['id'] <=> $a['id'];
		}

		$result = $a_value <=> $b_value;

		return 'asc' === $order ? $result : -$result;
	}
);

$total_images = count( $images );
$total_pages  = max( 1, (int) ceil( $total_images / $per_page ) );

if ( $current_page > $total_pages ) {
	$current_page = $total_pages;
}

$offset      = ( $current_page - 1 ) * $per_page;
$page_images = array_slice( $images, $offset, $per_page );
?>

<div class="mlon-large-summary">
	<div class="mlon-stat">
		<strong><?php echo esc_html( number_format_i18n( $total_images ) ); ?></strong>
		<span>matching large images</span>
	</div>
	<div class="mlon-stat">
		Scanned <strong><?php echo esc_html( number_format_i18n( count( $inventory ) ) ); ?></strong>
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
				<th class="mlon-uploaded-to-col">Uploaded To</th>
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
			$thumbnail     = wp_get_attachment_image(
				$attachment_id,
				array( 100, 80 ),
				false,
				array(
					'class' => 'mlon-thumb',
					'alt'   => '',
				)
			);
			$edit_url   = get_edit_post_link( $attachment_id );
			$file_url   = wp_get_attachment_url( $attachment_id );
			$megapixels = $image['pixels'] > 0 ? $image['pixels'] / 1000000 : 0;

			/* Original post/page/CPT this image was uploaded to. */
			$parent_id = isset( $image['parent_id'] )
				? absint( $image['parent_id'] )
				: 0;

			$parent_post = $parent_id ? get_post( $parent_id ) : null;
			$parent_title = '';
			$parent_type_label = '';
			$parent_edit_url = '';

			if ( $parent_post && 'trash' !== $parent_post->post_status ) {
				$parent_title = get_the_title( $parent_id );

				if ( '' === trim( $parent_title ) ) {
					$parent_title = sprintf( 'Untitled #%d', $parent_id );
				}

				$parent_type = get_post_type( $parent_id );
				$post_type_object = get_post_type_object( $parent_type );

				if ( $post_type_object && isset( $post_type_object->labels->singular_name ) ) {
					$parent_type_label = $post_type_object->labels->singular_name;
				} else {
					$parent_type_label = $parent_type ? ucfirst( $parent_type ) : 'Content';
				}

				$parent_edit_url = get_edit_post_link( $parent_id );
			}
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

				<td class="mlon-uploaded-to">
					<?php if ( $parent_post && 'trash' !== $parent_post->post_status ) : ?>
						<?php if ( $parent_edit_url ) : ?>
							<a href="<?php echo esc_url( $parent_edit_url ); ?>">
								<strong><?php echo esc_html( $parent_title ); ?></strong>
							</a>
						<?php else : ?>
							<strong><?php echo esc_html( $parent_title ); ?></strong>
						<?php endif; ?>

						<div class="mlon-parent-meta">
							<?php echo esc_html( $parent_type_label ); ?>
							&middot; ID: <?php echo esc_html( $parent_id ); ?>
						</div>
					<?php else : ?>
						<span class="mlon-unattached">Unattached</span>
					<?php endif; ?>
				</td>

				<td>
					<strong><?php echo esc_html( size_format( $image['file_size'], 2 ) ); ?></strong>
					<div class="mlon-id"><?php echo esc_html( number_format_i18n( $image['file_size'] ) ); ?> bytes</div>
				</td>
				<td>
					<strong><?php echo esc_html( number_format_i18n( $image['width'] ) ); ?> × <?php echo esc_html( number_format_i18n( $image['height'] ) ); ?></strong>
					<div class="mlon-id">pixels</div>
				</td>
				<td><?php echo esc_html( number_format_i18n( $megapixels, 2 ) ); ?> MP</td>
				<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $image['date'] ) ); ?></td>
				<td>
					<?php if ( $edit_url ) : ?>
						<a class="button" href="<?php echo esc_url( $edit_url ); ?>">Edit Media</a>
					<?php endif; ?>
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
								array(
									'page'       => 'mlon-missing-alt',
									'view'       => 'large-images',
									'min_kb'     => $min_kb,
									'min_width'  => $min_width,
									'min_height' => $min_height,
									'match'      => $match_mode,
									'sort'       => $sort,
									'order'      => $order,
									'paged'      => '%#%',
								),
								admin_url( 'options-general.php' )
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
