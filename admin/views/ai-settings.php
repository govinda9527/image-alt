<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$model          = mlon_ai_get_model();
$alt_max        = mlon_ai_sanitize_alt_length( get_option( 'mlon_ai_alt_max_length', 125 ) );
$language       = mlon_ai_sanitize_language( get_option( 'mlon_ai_language', 'English' ) );
$use_parent     = (bool) get_option( 'mlon_ai_use_parent_context', 1 );
$use_keywords   = (bool) get_option( 'mlon_ai_use_focus_keywords', 1 );
$api_configured = mlon_ai_is_configured();
$key_source     = mlon_ai_get_api_key_source();
?>

<div class="mlon-ai-settings">
	<h2>Groq AI Image Metadata</h2>

	<p>
		Generate ALT text, captions, and descriptions from the actual image using Groq. AI suggestions are placed into the editable fields and are not saved until you click Save or Save Selected Current Fields.
	</p>

	<div class="mlon-ai-status <?php echo $api_configured ? 'is-ready' : 'is-missing'; ?>">
		<strong>Groq API:</strong>
		<?php if ( $api_configured ) : ?>
			Configured<?php echo $key_source ? ' via ' . esc_html( $key_source ) : ''; ?>.
		<?php else : ?>
			Not configured.
		<?php endif; ?>
	</div>

	<?php if ( ! $api_configured ) : ?>
		<div class="notice notice-warning inline mlon-ai-config-notice">
			<p>
				Create a Groq API key, then add the following line to <code>wp-config.php</code> before the “stop editing” comment:
			</p>
			<pre><code>define( 'MLON_GROQ_API_KEY', 'your-groq-api-key-here' );</code></pre>
			<p>The plugin never renders the API key back into this admin page.</p>
		</div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'mlon_ai_settings' ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mlon-ai-model">Groq vision model</label></th>
				<td>
					<select id="mlon-ai-model" name="mlon_ai_model">
						<option value="qwen/qwen3.8-27b" <?php selected( $model, 'qwen/qwen3.8-27b' ); ?>>Qwen 3.8 27B — vision + structured JSON</option>
					</select>
					<p class="description">
						The plugin currently uses Groq's Qwen 3.8 27B vision model. Groq lists this model as Preview, so future model changes may require a plugin update.
					</p>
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
					<p class="description">The prompt tells the model not to treat filename or parent content as proof of what is visible.</p>

					<br>

					<input type="hidden" name="mlon_ai_use_focus_keywords" value="0">
					<label>
						<input
							type="checkbox"
							name="mlon_ai_use_focus_keywords"
							value="1"
							<?php checked( $use_keywords, true ); ?>
						>
						Use Rank Math focus keywords from the original Uploaded To Post/Page/CPT as SEO context.
					</label>
					<p class="description">The first Rank Math keyword is treated as primary. Additional keywords are context-only and are not forced into generated metadata.</p>
				</td>
			</tr>
		</table>

		<?php submit_button( 'Save AI Settings' ); ?>
	</form>

	<div class="mlon-ai-help">
		<h3>How Groq generation works</h3>
		<p>
			The plugin sends the WordPress <code>large</code> image URL (falling back to the original URL), filename, optional Uploaded To context, and optional Rank Math focus-keyword context to Groq. It requests strict structured JSON containing ALT, caption, and description. Generated text remains unsaved until an administrator explicitly saves it.
		</p>
		<p>
			Bulk AI generation runs one image at a time to reduce simultaneous API requests. Groq account rate limits and quotas still apply.
		</p>
	</div>
</div>
