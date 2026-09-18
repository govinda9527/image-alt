<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="mlon-large-images">

	<h2>
		Large Image Audit
	</h2>

	<p>
		Find images with unusually large file sizes
		or dimensions.
	</p>


	<form
		method="get"
		class="mlon-filter-form"
	>

		<input
			type="hidden"
			name="page"
			value="mlon-missing-alt"
		>

		<input
			type="hidden"
			name="tab"
			value="large-images"
		>


		<label>
			Minimum size (KB)

			<input
				type="number"
				name="min_size"
				value="<?php
					echo esc_attr(
						isset( $_GET['min_size'] )
							? absint( $_GET['min_size'] )
							: 500
					);
				?>"
			>
		</label>


		<label>
			Minimum width

			<input
				type="number"
				name="min_width"
				value="<?php
					echo esc_attr(
						isset( $_GET['min_width'] )
							? absint( $_GET['min_width'] )
							: 2000
					);
				?>"
			>
		</label>


		<label>
			Minimum height

			<input
				type="number"
				name="min_height"
				value="<?php
					echo esc_attr(
						isset( $_GET['min_height'] )
							? absint( $_GET['min_height'] )
							: 1200
					);
				?>"
			>
		</label>


		<button
			type="submit"
			class="button button-primary"
		>
			Filter Images
		</button>

	</form>

</div>