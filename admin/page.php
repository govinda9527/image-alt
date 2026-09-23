<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$active_view = isset( $_GET['view'] )
	? sanitize_key( wp_unslash( $_GET['view'] ) )
	: 'missing-alt';

$allowed_views = array( 'missing-alt', 'large-images', 'ai-settings' );

if ( ! in_array( $active_view, $allowed_views, true ) ) {
	$active_view = 'missing-alt';
}

$base_url = admin_url( 'options-general.php?page=mlon-missing-alt' );

$missing_url = add_query_arg( 'view', 'missing-alt', $base_url );
$large_url   = add_query_arg( 'view', 'large-images', $base_url );
$ai_url      = add_query_arg( 'view', 'ai-settings', $base_url );
?>

<div class="wrap mlon-wrap">
	<h1 class="wp-heading-inline">MLON — Missing Alt Config</h1>
	<hr class="wp-header-end">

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
		<a
			href="<?php echo esc_url( $ai_url ); ?>"
			class="nav-tab <?php echo 'ai-settings' === $active_view ? 'nav-tab-active' : ''; ?>"
		>
			AI Settings
		</a>
	</nav>

	<div class="mlon-tab-content">
		<?php
		if ( 'large-images' === $active_view ) {
			require MLON_MISSING_ALT_PATH . 'admin/views/large-images.php';
		} elseif ( 'ai-settings' === $active_view ) {
			require MLON_MISSING_ALT_PATH . 'admin/views/ai-settings.php';
		} else {
			require MLON_MISSING_ALT_PATH . 'admin/views/missing-alt.php';
		}
		?>
	</div>
</div>
