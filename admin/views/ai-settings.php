<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$model          = mlon_ai_get_model();
$alt_max        = mlon_ai_sanitize_alt_length( get_option( 'mlon_ai_alt_max_length', 125 ) );
$language       = mlon_ai_sanitize_language( get_option( 'mlon_ai_language', 'English' ) );
$use_parent     = (bool) get_option( 'mlon_ai_use_parent_context', 1 );
$use_rank_math  = mlon_ai_keyword_source_enabled( 'mlon_ai_use_rank_math_keywords' );
$use_generate_seo = mlon_ai_keyword_source_enabled( 'mlon_ai_use_generate_seo_keywords' );
$focus_meta_key = mlon_ai_sanitize_meta_key( get_option( 'mlon_ai_focus_keyword_meta_key', '' ) );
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

					<input type="hidden" name="mlon_ai_use_rank_math_keywords" value="0">
					<label>
						<input
							type="checkbox"
							name="mlon_ai_use_rank_math_keywords"
							value="1"
							<?php checked( $use_rank_math, true ); ?>
						>
						Use Rank Math focus keywords from the original Uploaded To Post/Page/CPT as SEO context.
					</label>
					<p class="description">Reads <code>rank_math_focus_keyword</code>. The first keyword is primary; additional keywords are supporting context only.</p>

					<br>

					<input type="hidden" name="mlon_ai_use_generate_seo_keywords" value="0">
					<label>
						<input
							type="checkbox"
							name="mlon_ai_use_generate_seo_keywords"
							value="1"
							<?php checked( $use_generate_seo, true ); ?>
						>
						Use Generate SEO focus keywords from the original Uploaded To Post/Page/CPT as SEO context.
					</label>
					<p class="description">Rank Math and Generate SEO are independent. You can enable either source or both.</p>

					<p>
						<label for="mlon-ai-focus-meta-key"><strong>Generate SEO focus-keyword meta key</strong></label><br>
						<input
							type="text"
							id="mlon-ai-focus-meta-key"
							name="mlon_ai_focus_keyword_meta_key"
							value="<?php echo esc_attr( $focus_meta_key ); ?>"
							class="regular-text code"
							placeholder="Leave blank for auto-detection"
						>
					</p>
					<p class="description">
						This field applies only to Generate SEO. Leave blank to auto-detect a Generate SEO-looking field from the parent content, or enter the exact Generate SEO post-meta key for deterministic matching.
					</p>
				</td>
			</tr>
		</table>

		<?php submit_button( 'Save AI Settings' ); ?>
	</form>

	<div class="mlon-ai-help">
		<h3>How Groq generation works</h3>
		<p>
			The plugin sends the WordPress <code>large</code> image URL (falling back to the original URL), filename, optional Uploaded To context, and the SEO keyword sources you enable (Rank Math, Generate SEO, or both) to Groq. It requests strict structured JSON containing ALT, caption, and description. Generated text remains unsaved until an administrator explicitly saves it.
		</p>
		<p>
			Bulk AI generation runs one image at a time to reduce simultaneous API requests. Groq account rate limits and quotas still apply.
		</p>
	</div>
</div>
