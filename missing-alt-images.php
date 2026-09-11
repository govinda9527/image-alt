<?php
/**
 * Plugin Name: MLON Missing Image Alt Text
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Lists images in the WordPress Media Library that have missing or empty ALT text.
 * Version: 1.0.0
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
 * Register the hidden admin page.
 *
 * The page is accessible directly through:
 * /wp-admin/admin.php?page=mlon-missing-alt
 *
 * It does not create a visible dashboard menu item.
 */
add_action( 'admin_menu', 'mlon_register_missing_alt_page' );

function mlon_register_missing_alt_page() {

	add_submenu_page(
		null,
		'Missing Image ALT Text',
		'Missing Image ALT Text',
		'manage_options',
		'mlon-missing-alt',
		'mlon_render_missing_alt_page'
	);
}


/**
 * Render the Missing ALT Text page.
 */
function mlon_render_missing_alt_page() {

	// Only administrators/users with manage_options can access.
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die(
			esc_html__( 'You do not have permission to access this page.', 'mlon-missing-alt' ),
			403
		);
	}

	$per_page = 50;

	$current_page = isset( $_GET['paged'] )
		? max( 1, absint( $_GET['paged'] ) )
		: 1;

	/*
	 * Query all image attachments.
	 *
	 * We intentionally do not use a meta_query here because we need to
	 * detect both:
	 *
	 * 1. ALT meta that does not exist
	 * 2. ALT meta that exists but is empty
	 *
	 * We then check the ALT value safely in PHP.
	 */

	$all_images_query = new WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$missing_alt_ids = array();

	if ( ! empty( $all_images_query->posts ) ) {

		foreach ( $all_images_query->posts as $attachment_id ) {

			$alt = get_post_meta(
				$attachment_id,
				'_wp_attachment_image_alt',
				true
			);

			// Missing OR empty ALT.
			if ( '' === trim( (string) $alt ) ) {
				$missing_alt_ids[] = $attachment_id;
			}
		}
	}

	$total_missing = count( $missing_alt_ids );

	$total_pages = $total_missing > 0
		? (int) ceil( $total_missing / $per_page )
		: 1;

	if ( $current_page > $total_pages ) {
		$current_page = $total_pages;
	}

	$offset = ( $current_page - 1 ) * $per_page;

	$page_ids = array_slice(
		$missing_alt_ids,
		$offset,
		$per_page
	);

	?>

	<div class="wrap">

		<h1 class="wp-heading-inline">
			Missing Image ALT Text
		</h1>

		<hr class="wp-header-end">

		<div class="mlon-alt-summary">

			<div class="mlon-alt-count">
				<strong>
					<?php echo esc_html( number_format_i18n( $total_missing ) ); ?>
				</strong>

				<span>
					<?php
					echo esc_html(
						_n(
							'image missing ALT text',
							'images missing ALT text',
							$total_missing,
							'mlon-missing-alt'
						)
					);
					?>
				</span>
			</div>

			<div class="mlon-alt-page">
				Page
				<strong>
					<?php echo esc_html( $current_page ); ?>
				</strong>
				of
				<strong>
					<?php echo esc_html( $total_pages ); ?>
				</strong>
			</div>

		</div>

		<?php if ( empty( $page_ids ) ) : ?>

			<div class="notice notice-success inline">
				<p>
					<strong>Great!</strong>
					All image attachments currently have ALT text.
				</p>
			</div>

		<?php else : ?>

			<table class="wp-list-table widefat fixed striped mlon-alt-table">

				<thead>
					<tr>
						<th class="mlon-image-column">
							Image
						</th>

						<th>
							Filename
						</th>

						<th>
							ALT Text
						</th>

						<th>
							Uploaded
						</th>

						<th class="mlon-action-column">
							Action
						</th>
					</tr>
				</thead>

				<tbody>

					<?php foreach ( $page_ids as $attachment_id ) : ?>

						<?php
						$thumbnail = wp_get_attachment_image(
							$attachment_id,
							array( 100, 100 ),
							false,
							array(
								'class' => 'mlon-thumbnail',
								'alt'   => '',
							)
						);

						$filename = basename(
							get_attached_file( $attachment_id )
						);

						$attachment_date = get_the_date(
							get_option( 'date_format' ),
							$attachment_id
						);

						$edit_url = get_edit_post_link(
							$attachment_id,
							'',
						);

						$alt = get_post_meta(
							$attachment_id,
							'_wp_attachment_image_alt',
							true
						);

						?>

						<tr>

							<td class="mlon-image-column">

								<?php if ( $thumbnail ) : ?>

									<a
										href="<?php echo esc_url( $edit_url ); ?>"
										title="Edit image"
									>
										<?php echo wp_kses_post( $thumbnail ); ?>
									</a>

								<?php else : ?>

									<span class="mlon-no-image">
										No preview
									</span>

								<?php endif; ?>

							</td>

							<td>

								<strong>
									<?php echo esc_html( $filename ); ?>
								</strong>

								<div class="mlon-attachment-id">
									ID:
									<?php echo esc_html( $attachment_id ); ?>
								</div>

							</td>

							<td>

								<?php if ( '' === trim( (string) $alt ) ) : ?>

									<span class="mlon-missing">
										Missing
									</span>

								<?php else : ?>

									<?php echo esc_html( $alt ); ?>

								<?php endif; ?>

							</td>

							<td>
								<?php echo esc_html( $attachment_date ); ?>
							</td>

							<td class="mlon-action-column">

								<?php if ( $edit_url ) : ?>

									<a
										class="button button-primary"
										href="<?php echo esc_url( $edit_url ); ?>"
									>
										Edit Image
									</a>

								<?php endif; ?>

							</td>

						</tr>

					<?php endforeach; ?>

				</tbody>

			</table>

			<?php

			/*
			 * Pagination
			 */

			if ( $total_pages > 1 ) {

				$pagination_base = add_query_arg(
					array(
						'page'  => 'mlon-missing-alt',
						'paged' => '%#%',
					),
					admin_url( 'admin.php' )
				);

				?>

				<div class="tablenav bottom">

					<div class="tablenav-pages">

						<?php

						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => $pagination_base,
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

				<?php
			}
			?>

		<?php endif; ?>

	</div>

	<style>

		.mlon-alt-summary {
			display: flex;
			align-items: center;
			gap: 20px;
			margin: 20px 0;
		}

		.mlon-alt-count {
			display: flex;
			align-items: center;
			gap: 8px;
			padding: 12px 16px;
			background: #fff;
			border: 1px solid #dcdcde;
			border-radius: 4px;
		}

		.mlon-alt-count strong {
			font-size: 20px;
		}

		.mlon-alt-page {
			color: #50575e;
		}

		.mlon-alt-table th {
			font-weight: 600;
		}

		.mlon-image-column {
			width: 120px;
		}

		.mlon-action-column {
			width: 120px;
		}

		.mlon-thumbnail {
			width: 90px;
			height: 70px;
			object-fit: cover;
			border-radius: 3px;
			border: 1px solid #dcdcde;
			background: #f6f7f7;
		}

		.mlon-no-image {
			display: inline-block;
			padding: 20px 5px;
			color: #777;
			font-size: 12px;
		}

		.mlon-missing {
			display: inline-block;
			padding: 4px 8px;
			background: #fbeaea;
			color: #b32d2e;
			border-radius: 3px;
			font-weight: 600;
		}

		.mlon-attachment-id {
			margin-top: 5px;
			color: #646970;
			font-size: 12px;
		}

		.mlon-alt-table td {
			vertical-align: middle;
		}

		.mlon-alt-table .button-primary {
			white-space: nowrap;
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