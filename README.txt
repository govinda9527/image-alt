MLON Missing Image ALT Text
===========================

Version 2.4.0

Admin utility for Mountain Lodges of Nepal.

Features
--------
- Find image attachments with missing ALT text.
- Filename-based ALT/caption/description suggestions.
- Individual metadata save.
- Bulk filename suggestion updates.
- Save selected current fields in bulk.
- Display original Uploaded To Post/Page/CPT relationship.
- Audit large images by file size and dimensions.
- AI-generated ALT, caption, and description suggestions using the OpenAI Responses API.
- Individual or sequential selected-image AI generation.
- AI output is review-first and is never auto-saved.

AI Setup
--------
Add an OpenAI API key to wp-config.php before the "stop editing" comment:

define( 'MLON_OPENAI_API_KEY', 'your-api-key-here' );

The plugin also supports an OPENAI_API_KEY constant or OPENAI_API_KEY environment variable.
The API key is not rendered back into the WordPress admin page.

Open Settings > Missing Alt Config > AI Settings to choose:
- GPT-5.6 Luna, Terra, or Sol.
- ALT maximum length.
- Output language.
- Image detail level.
- Whether to use the original Uploaded To title/type as supporting context.

AI requests use the WordPress "large" image URL when available, then fall back to the original attachment URL.
