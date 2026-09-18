<?php
/**
 * Plugin Name: MLON Missing Image ALT Text
 * Plugin URI: https://mountainlodgesofnepal.com/
 * Description: Production-safe admin tool for finding images with missing ALT text and generating cleaned filename-based ALT, caption, and description suggestions.
 * Version: 2.1.1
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

define( 'MLON_MISSING_ALT_VERSION', '2.1.1' );


/**
 * =========================================================
 * ADMIN PAGE
 * =========================================================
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
			MLON — Missing Image ALT Text
		</h1>

		<hr class="wp-header-end">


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
					No images with missing ALT text were found.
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