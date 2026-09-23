<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$per_page = 25;

$current_page = isset( $_GET['paged'] )
	? max( 1, absint( $_GET['paged'] ) )
	: 1;

$total_missing = mlon_get_missing_alt_count();
$total_pages   = max( 1, (int) ceil( $total_missing / $per_page ) );
$ai_configured = mlon_ai_is_configured();

if ( $current_page > $total_pages ) {
	$current_page = $total_pages;
}

$images = mlon_get_missing_alt_images( $current_page, $per_page );
$ai_settings_url = add_query_arg(
	array(
		'page' => 'mlon-missing-alt',
		'view' => 'ai-settings',
	),
	admin_url( 'options-general.php' )
);
?>

<div class="mlon-toolbar">
	<div class="mlon-stat">
		<strong><?php echo esc_html( number_format_i18n( $total_missing ) ); ?></strong>
		<span>images missing ALT</span>
	</div>

	<div class="mlon-stat">
		Page <strong><?php echo esc_html( $current_page ); ?></strong>
		of <strong><?php echo esc_html( $total_pages ); ?></strong>
	</div>

	<?php if ( ! empty( $images ) ) : ?>
		<button
			type="button"
			class="button mlon-ai-bulk-generate"
			id="mlon-ai-bulk-generate"
			<?php disabled( ! $ai_configured ); ?>
		>
			Generate AI for Selected
		</button>

		<button type="button" class="button button-primary" id="mlon-bulk-save-current">
			Save Selected Current Fields
		</button>

		<button type="button" class="button" id="mlon-bulk-update">
			Apply Selected Filename Suggestions
		</button>
	<?php endif; ?>
</div>

<?php if ( ! $ai_configured && ! empty( $images ) ) : ?>
	<div class="notice notice-warning inline mlon-ai-inline-notice">
		<p>
			<strong>AI generation is not configured.</strong>
			<a href="<?php echo esc_url( $ai_settings_url ); ?>">Open AI Settings</a>
			to add the API key setup and choose the model.
		</p>
	</div>
<?php endif; ?>

<div id="mlon-message" class="notice inline" style="display:none;"></div>

<?php if ( empty( $images ) ) : ?>
	<div class="notice notice-success inline">
		<p><strong>Great!</strong> No images with missing ALT text were found.</p>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped mlon-missing-table">
		<thead>
			<tr>
				<th class="mlon-check"><input type="checkbox" id="mlon-select-all"></th>
				<th class="mlon-image">Image</th>
				<th>Filename</th>
				<th class="mlon-uploaded-to-col">Uploaded To</th>
				<th>Suggested ALT</th>
				<th>Suggested Caption</th>
				<th>Suggested Description</th>
				<th>Uploaded</th>
				<th class="mlon-action-col">Action</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $images as $image ) : ?>
			<?php
			$attachment_id = (int) $image->ID;
			$file          = get_attached_file( $attachment_id );
			$filename      = $file ? basename( $file ) : $image->post_title;
			$suggested     = mlon_generate_clean_image_name( $filename );
			$thumbnail     = wp_get_attachment_image(
				$attachment_id,
				array( 100, 80 ),
				false,
				array(
					'class' => 'mlon-thumb',
					'alt'   => '',
				)
			);
			$edit_url = get_edit_post_link( $attachment_id );

			/* Original WordPress "Uploaded to" relationship. */
			$parent_id         = ! empty( $image->post_parent ) ? absint( $image->post_parent ) : 0;
			$parent_post       = $parent_id ? get_post( $parent_id ) : null;
			$parent_title      = '';
			$parent_type_label = '';
			$parent_edit_url   = '';

			$seo_keyword_sources = $parent_id
				? mlon_ai_get_enabled_focus_keyword_sources( $parent_id )
				: array();

			if ( $parent_post && 'trash' !== $parent_post->post_status ) {
				$parent_title = get_the_title( $parent_id );

				if ( '' === trim( (string) $parent_title ) ) {
					$parent_title = sprintf( 'Untitled #%d', $parent_id );
				}

				$parent_type       = get_post_type( $parent_id );
				$post_type_object  = $parent_type ? get_post_type_object( $parent_type ) : null;
				$parent_type_label = ( $post_type_object && isset( $post_type_object->labels->singular_name ) )
					? $post_type_object->labels->singular_name
					: ( $parent_type ? ucfirst( $parent_type ) : 'Content' );
				$parent_edit_url = get_edit_post_link( $parent_id );
			} else {
				$parent_post = null;
			}
			?>
			<tr data-id="<?php echo esc_attr( $attachment_id ); ?>">
				<td>
					<input type="checkbox" class="mlon-select" value="<?php echo esc_attr( $attachment_id ); ?>">
				</td>
				<td class="mlon-image">
					<?php if ( $edit_url ) : ?>
						<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo wp_kses_post( $thumbnail ); ?></a>
					<?php else : ?>
						<?php echo wp_kses_post( $thumbnail ); ?>
					<?php endif; ?>
				</td>
				<td>
					<strong><?php echo esc_html( $filename ); ?></strong>
					<div class="mlon-id">ID: <?php echo esc_html( $attachment_id ); ?></div>
				</td>
				<td class="mlon-uploaded-to">
					<?php if ( $parent_post ) : ?>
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

						<?php foreach ( $seo_keyword_sources as $seo_source ) : ?>
							<div class="mlon-focus-keyword">
								<span><?php echo esc_html( $seo_source['label'] ); ?> Focus:</span>
								<strong><?php echo esc_html( $seo_source['primary'] ); ?></strong>
							</div>

							<?php if ( ! empty( $seo_source['secondary'] ) ) : ?>
								<div class="mlon-secondary-keywords">
									Secondary: <?php echo esc_html( implode( ', ', $seo_source['secondary'] ) ); ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $seo_source['source_key'] ) ) : ?>
								<div class="mlon-focus-source" title="SEO keyword post-meta key">
									Source: <code><?php echo esc_html( $seo_source['source_key'] ); ?></code>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					<?php else : ?>
						<span class="mlon-unattached">Unattached</span>
					<?php endif; ?>
				</td>
				<td>
					<input type="text" class="mlon-input mlon-alt" value="<?php echo esc_attr( $suggested ); ?>">
				</td>
				<td>
					<input type="text" class="mlon-input mlon-caption" value="<?php echo esc_attr( $suggested ); ?>">
				</td>
				<td>
					<textarea class="mlon-input mlon-description" rows="3"><?php echo esc_textarea( $suggested ); ?></textarea>
				</td>
				<td>
					<?php echo esc_html( mysql2date( get_option( 'date_format' ), $image->post_date ) ); ?>
				</td>
				<td class="mlon-actions">
					<button
						type="button"
						class="button mlon-ai-generate"
						<?php disabled( ! $ai_configured ); ?>
					>
						Generate with AI
					</button>
					<button type="button" class="button button-primary mlon-save">Save</button>
					<span class="mlon-ai-row-status" aria-live="polite"></span>
					<?php if ( $edit_url ) : ?>
						<p><a href="<?php echo esc_url( $edit_url ); ?>">Edit Media</a></p>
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
									'page'  => 'mlon-missing-alt',
									'view'  => 'missing-alt',
									'paged' => '%#%',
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
