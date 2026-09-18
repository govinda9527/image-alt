<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


$active_tab =
	isset( $_GET['tab'] )
		? sanitize_key(
			wp_unslash(
				$_GET['tab']
			)
		)
		: 'missing-alt';


$allowed_tabs = array(
	'missing-alt',
	'large-images',
);


if (
	! in_array(
		$active_tab,
		$allowed_tabs,
		true
	)
) {

	$active_tab =
		'missing-alt';
}


$base_url =
	admin_url(
		'options-general.php?page=mlon-missing-alt'
	);

?>

<div class="wrap">

	<h1>
		MLON — Missing Alt Config
	</h1>


	<nav class="nav-tab-wrapper">

		<a
			href="<?php echo esc_url( $base_url ); ?>"
			class="nav-tab <?php
				echo 'missing-alt' === $active_tab
					? 'nav-tab-active'
					: '';
			?>"
		>
			Missing ALT
		</a>


		<a
			href="<?php
				echo esc_url(
					add_query_arg(
						'tab',
						'large-images',
						$base_url
					)
				);
			?>"
			class="nav-tab <?php
				echo 'large-images' === $active_tab
					? 'nav-tab-active'
					: '';
			?>"
		>
			Large Images
		</a>

	</nav>


	<div class="mlon-tab-content">

		<?php

		if (
			'large-images' ===
			$active_tab
		) {

			require MLON_MISSING_ALT_PATH .
				'admin/views/large-images.php';

		} else {

			require MLON_MISSING_ALT_PATH .
				'admin/views/missing-alt.php';
		}

		?>

	</div>

</div>