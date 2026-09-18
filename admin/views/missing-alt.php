<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


$per_page = 25;


$current_page =
	isset( $_GET['paged'] )
		? max(
			1,
			absint(
				$_GET['paged']
			)
		)
		: 1;


$total_missing =
	mlon_get_missing_alt_count();


$total_pages = max(
	1,
	(int) ceil(
		$total_missing /
		$per_page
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

?>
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
></div>
<?php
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

	?>

	<tr
		data-id="<?php
			echo esc_attr(
				$attachment_id
			);
		?>"
	>

		<!-- existing table cells -->

	</tr>

<?php endforeach; ?>