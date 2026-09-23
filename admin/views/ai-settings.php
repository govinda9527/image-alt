<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$model          = mlon_ai_get_model();
$alt_max        = mlon_ai_sanitize_alt_length( get_option( 'mlon_ai_alt_max_length', 125 ) );
$image_detail   = mlon_ai_sanitize_image_detail( get_option( 'mlon_ai_image_detail', 'auto' ) );
$language       = mlon_ai_sanitize_language( get_option( 'mlon_ai_language', 'English' ) );
$use_parent     = (bool) get_option( 'mlon_ai_use_parent_context', 1 );
$api_configured = mlon_ai_is_configured();
$key_source     = mlon_ai_get_api_key_source();
?>

<div class="mlon-ai-settings">
	<h2>AI Image Metadata</h2>

	<p>
		Generate ALT text, captions, and descriptions from the actual image. AI suggestions are placed into the editable fields and are not saved until you click Save or Save Selected Current Fields.
	</p>

	<div class="mlon-ai-status <?php echo $api_configured ? 'is-ready' : 'is-missing'; ?>">
		<strong>OpenAI API:</strong>
		<?php if ( $api_configured ) : ?>
			Configured<?php echo $key_source ? ' via ' . esc_html( $key_source ) : ''; ?>.
		<?php else : ?>
			Not configured.
		<?php endif; ?>
	</div>

	<?php if ( ! $api_configured ) : ?>
		<div class="notice notice-warning inline mlon-ai-config-notice">
			<p>
				Add the following line to <code>wp-config.php</code> before the “stop editing” comment:
			</p>
			<pre><code>define( 'MLON_OPENAI_API_KEY', 'your-api-key-here' );</code></pre>
			<p>The plugin never renders the API key back into this admin page.</p>
		</div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'mlon_ai_settings' ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mlon-ai-model">Model</label></th>
				<td>
					<select id="mlon-ai-model" name="mlon_ai_model">
						<option value="gpt-5.6-luna" <?php selected( $model, 'gpt-5.6-luna' ); ?>>GPT-5.6 Luna — lowest cost</option>
						<option value="gpt-5.6-terra" <?php selected( $model, 'gpt-5.6-terra' ); ?>>GPT-5.6 Terra — balanced</option>
						<option value="gpt-5.6-sol" <?php selected( $model, 'gpt-5.6-sol' ); ?>>GPT-5.6 Sol — highest capability</option>
					</select>
					<p class="description">Luna is the default for high-volume image metadata generation.</p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="mlon-ai-alt-length">ALT maximum length</label></th>
				<td>
					<input
						type="number"
						id="mlon-ai-alt-length"
						name="mlon_ai_alt_max_length"
						value="<?php echo esc_attr( $alt_max ); ?>"
						min="60"
						max="250"
						step="1"
					>
					<span>characters</span>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="mlon-ai-language">Output language</label></th>
				<td>
					<input
						type="text"
						id="mlon-ai-language"
						name="mlon_ai_language"
						value="<?php echo esc_attr( $language ); ?>"
						class="regular-text"
						maxlength="40"
					>
					<p class="description">Example: English.</p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="mlon-ai-image-detail">Image detail</label></th>
				<td>
					<select id="mlon-ai-image-detail" name="mlon_ai_image_detail">
						<option value="auto" <?php selected( $image_detail, 'auto' ); ?>>Auto</option>
						<option value="low" <?php selected( $image_detail, 'low' ); ?>>Low — cheaper/faster</option>
						<option value="high" <?php selected( $image_detail, 'high' ); ?>>High — more visual detail</option>
					</select>
				</td>
			</tr>

			<tr>
				<th scope="row">Context</th>
				<td>
					<input type="hidden" name="mlon_ai_use_parent_context" value="0">
					<label>
						<input
							type="checkbox"
							name="mlon_ai_use_parent_context"
							value="1"
							<?php checked( $use_parent, true ); ?>
						>
						Use the original Uploaded To Post/Page/CPT title and type as supporting context.
					</label>
					<p class="description">The prompt explicitly tells the model not to treat this context as proof of what is visible.</p>
				</td>
			</tr>
		</table>

		<?php submit_button( 'Save AI Settings' ); ?>
	</form>

	<div class="mlon-ai-help">
		<h3>How AI generation works</h3>
		<p>
			The plugin sends the WordPress <code>large</code> image URL (falling back to the original URL) plus filename and optional Uploaded To context. It requests structured ALT, caption, and description fields. Generated text remains unsaved until an administrator explicitly saves it.
		</p>
	</div>
</div>
