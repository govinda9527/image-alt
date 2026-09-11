<?php
/**
 * Plugin Name: MLON Missing Image ALT Text
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Lists images missing ALT text and provides cleaned filename-based suggestions for ALT text, captions, and descriptions.
 * Version: 2.0.0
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
 * ---------------------------------------------------------
 * ADMIN PAGE
 * ---------------------------------------------------------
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
 * ---------------------------------------------------------
 * AJAX: SAVE ALT / CAPTION / DESCRIPTION
 * ---------------------------------------------------------
 */

add_action( 'wp_ajax_mlon_update_image_metadata', 'mlon_update_image_metadata' );

function mlon_update_image_metadata() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => 'You do not have permission to perform this action.',
			),
			403
		);
	}

	check_ajax_referer( 'mlon_update_image_metadata', 'nonce' );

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

	$alt = isset( $_POST['alt'] )
		? sanitize_text_field( wp_unslash( $_POST['alt'] ) )
		: '';

	$caption = isset( $_POST['caption'] )
		? sanitize_textarea_field( wp_unslash( $_POST['caption'] ) )
		: '';

	$description = isset( $_POST['description'] )
		? wp_kses_post( wp_unslash( $_POST['description'] ) )
		: '';

	/*
	 * Update ALT text.
	 */
	update_post_meta(
		$attachment_id,
		'_wp_attachment_image_alt',
		$alt
	);

	/*
	 * Update caption.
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
			'message' => 'Image metadata updated successfully.',
		)
	);
}


/**
 * ---------------------------------------------------------
 * AJAX: BULK UPDATE
 * ---------------------------------------------------------
 */

add_action( 'wp_ajax_mlon_bulk_update_metadata', 'mlon_bulk_update_metadata' );

function mlon_bulk_update_metadata() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'message' => 'You do not have permission to perform this action.',
			),
			403
		);
	}

	check_ajax_referer( 'mlon_update_image_metadata', 'nonce' );

	$attachment_ids = isset( $_POST['attachment_ids'] )
		? array_map( 'absint', (array) $_POST['attachment_ids'] )
		: array();

	if ( empty( $attachment_ids ) ) {
		wp_send_json_error(
			array(
				'message' => 'No images selected.',
			)
		);
	}

	$updated = 0;

	foreach ( $attachment_ids as $attachment_id ) {

		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			continue;
		}

		$filename = basename(
			get_attached_file( $attachment_id )
		);

		$suggested = mlon_generate_clean_image_name( $filename );

		if ( '' === $suggested ) {
			continue;
		}

		update_post_meta(
			$attachment_id,
			'_wp_attachment_image_alt',
			$suggested
		);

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
				'%d image(s) updated successfully.',
				$updated
			),
		)
	);
}


/**
 * ---------------------------------------------------------
 * GENERATE CLEAN IMAGE NAME
 * ---------------------------------------------------------
 *
 * Examples:
 *
 * manang-lodge-2024-001.jpg
 * =>
 * Manang Lodge
 *
 * IMG_2024_08_15_manang-lodge_01.jpg
 * =>
 * Manang Lodge
 *
 * hotel-room-02-final.jpg
 * =>
 * Hotel Room Final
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
	 * Replace common separators with spaces.
	 */
	$name = str_replace(
		array(
			'-',
			'_',
			'+',
			'.',
			'@',
			'#',
		),
		' ',
		$name
	);

	/*
	 * Remove common camera/system prefixes.
	 */
	$remove_prefixes = array(
		'IMG',
		'DSC',
		'DSCN',
		'PXL',
		'DJI',
		'GOPR',
		'Screenshot',
		'Screen Shot',
		'WhatsApp Image',
		'WP',
	);

	foreach ( $remove_prefixes as $prefix ) {

		$name = preg_replace(
			'/\b' . preg_quote( $prefix, '/' ) . '\b/i',
			' ',
			$name
		);
	}

	/*
	 * Remove dates such as:
	 *
	 * 2024
	 * 2024-08-15
	 * 20240815
	 */
	$name = preg_replace(
		'/\b(19|20)\d{2}[-\s_]?(0[1-9]|1[0-2])?[-\s_]?(0[1-9]|[12]\d|3[01])?\b/',
		' ',
		$name
	);

	/*
	 * Remove standalone numbers.
	 *
	 * This removes:
	 * 01
	 * 001
	 * 123
	 *
	 * but keeps numbers attached to words.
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
		'/[^a-zA-Z0-9\s]/',
		' ',
		$name
	);

	/*
	 * Normalize whitespace.
	 */
	$name = preg_replace(
		'/\s+/',
		' ',
		$name
	);

	$name = trim( $name );

	/*
	 * Convert to title case.
	 */
	$name = ucwords(
		strtolower( $name )
	);

	return $name;
}


/**
 * ---------------------------------------------------------
 * FIND MISSING ALT IMAGES
 * ---------------------------------------------------------
 */

function mlon_get_missing_alt_image_ids() {

	$query = new WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);

	$missing_alt_ids = array();

	if ( ! empty( $query->posts ) ) {

		foreach ( $query->posts as $attachment_id ) {

			$alt = get_post_meta(
				$attachment_id,
				'_wp_attachment_image_alt',
				true
			);

			if ( '' === trim( (string) $alt ) ) {

				$missing_alt_ids[] = $attachment_id;
			}
		}
	}

	return $missing_alt_ids;
}


/**
 * ---------------------------------------------------------
 * ADMIN PAGE
 * ---------------------------------------------------------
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

	$per_page = 25;

	$current_page = isset( $_GET['paged'] )
		? max( 1, absint( $_GET['paged'] ) )
		: 1;

	$missing_alt_ids = mlon_get_missing_alt_image_ids();

	$total_missing = count( $missing_alt_ids );

	$total_pages = max(
		1,
		(int) ceil(
			$total_missing / $per_page
		)
	);

	if ( $current_page > $total_pages ) {
		$current_page = $total_pages;
	}

	$offset = ( $current_page - 1 ) * $per_page;

	$page_ids = array_slice(
		$missing_alt_ids,
		$offset,
		$per_page
	);

	$nonce = wp_create_nonce(
		'mlon_update_image_metadata'
	);

	?>

	<div class="wrap">

		<h1 class="wp-heading-inline">
			MLON — Missing Image ALT Text
		</h1>

		<hr class="wp-header-end">

		<div class="mlon-toolbar">

			<div class="mlon-stat">

				<strong>
					<?php echo esc_html( number_format_i18n( $total_missing ) ); ?>
				</strong>

				<span>
					Images missing ALT text
				</span>

			</div>

			<div class="mlon-stat">

				<strong>
					<?php echo esc_html( $current_page ); ?>
				</strong>

				<span>
					of <?php echo esc_html( $total_pages ); ?> pages
				</span>

			</div>

			<?php if ( ! empty( $page_ids ) ) : ?>

				<button
					type="button"
					class="button button-primary"
					id="mlon-bulk-update"
				>
					Apply Suggestions to This Page
				</button>

			<?php endif; ?>

		</div>


		<?php if ( empty( $page_ids ) ) : ?>

			<div class="notice notice-success inline">

				<p>
					<strong>Great!</strong>
					All image attachments currently have ALT text.
				</p>

			</div>

		<?php else : ?>

			<div
				id="mlon-message"
				class="notice inline"
				style="display:none;"
			>
			</div>


			<table class="wp-list-table widefat fixed striped mlon-table">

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

					<?php foreach ( $page_ids as $attachment_id ) : ?>

						<?php

						$file_path = get_attached_file(
							$attachment_id
						);

						$filename = $file_path
							? basename( $file_path )
							: get_the_title( $attachment_id );

						$suggested = mlon_generate_clean_image_name(
							$filename
						);

						$thumbnail = wp_get_attachment_image(
							$attachment_id,
							array( 100, 80 ),
							false,
							array(
								'class' => 'mlon-thumb',
								'alt'   => '',
							)
						);

						$edit_url = get_edit_post_link(
							$attachment_id
						);

						$attachment_date = get_the_date(
							get_option( 'date_format' ),
							$attachment_id
						);

						?>

						<tr
							data-id="<?php echo esc_attr( $attachment_id ); ?>"
						>

							<td>

								<input
									type="checkbox"
									class="mlon-select"
									value="<?php echo esc_attr( $attachment_id ); ?>"
								>

							</td>


							<td class="mlon-image">

								<a
									href="<?php echo esc_url( $edit_url ); ?>"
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
									value="<?php echo esc_attr( $suggested ); ?>"
								>

							</td>


							<td>

								<input
									type="text"
									class="mlon-input mlon-caption"
									value="<?php echo esc_attr( $suggested ); ?>"
								>

							</td>


							<td>

								<textarea
									class="mlon-input mlon-description"
									rows="3"
								><?php echo esc_textarea( $suggested ); ?></textarea>

							</td>


							<td>

								<?php
								echo esc_html(
									$attachment_date
								);
								?>

							</td>


							<td>

								<button
									type="button"
									class="button mlon-save"
									data-id="<?php echo esc_attr( $attachment_id ); ?>"
								>
									Save
								</button>

								<p>

									<a
										href="<?php echo esc_url( $edit_url ); ?>"
									>
										Edit Media
									</a>

								</p>

							</td>

						</tr>

					<?php endforeach; ?>

				</tbody>

			</table>


			<?php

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
			margin-right: 6px;
		}

		.mlon-table th {
			font-weight: 600;
		}

		.mlon-table td {
			vertical-align: middle;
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
			background: #f6f7f7;
		}

		.mlon-id {
			color: #646970;
			font-size: 11px;
			margin-top: 4px;
		}

		.mlon-input {
			width: 100%;
			box-sizing: border-box;
		}

		.mlon-description {
			resize: vertical;
		}

		.mlon-save {
			min-width: 70px;
		}

		.mlon-saving {
			opacity: 0.6;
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

				const nonce = '<?php echo esc_js( $nonce ); ?>';

				const ajaxUrl =
					'<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';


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
				 * Show message.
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
				 * Save one image.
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


					button.classList.add(
						'mlon-saving'
					);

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

								/*
								 * Remove from the list because
								 * it now has ALT text.
								 */
								setTimeout(
									function() {

										row.style.opacity =
											'0.4';

									},
									500
								);

							} else {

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

							button.textContent =
								'Save';

							showMessage(
								'An unexpected error occurred.',
								'error'
							);

						}
					)
					.finally(
						function() {

							button.classList.remove(
								'mlon-saving'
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
				 * Bulk update current page.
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
									'Apply the filename-based suggestions to ' +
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
											1000
										);

									} else {

										showMessage(
											result.data.message ||
											'Unable to update images.',
											'error'
										);

										bulkButton.disabled =
											false;

										bulkButton.textContent =
											'Apply Suggestions to This Page';

									}

								}
							)
							.catch(
								function() {

									showMessage(
										'An unexpected error occurred.',
										'error'
									);

									bulkButton.disabled =
										false;

									bulkButton.textContent =
										'Apply Suggestions to This Page';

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