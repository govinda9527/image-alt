MLON Missing Image ALT Text
===========================

Version 2.5.0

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
- AI-generated ALT, caption, and description suggestions using Groq vision.
- Individual or sequential selected-image AI generation.
- AI output is review-first and is never auto-saved.

Groq AI Setup
-------------
Create a Groq API key and add it to wp-config.php before the "stop editing" comment:

define( 'MLON_GROQ_API_KEY', 'your-groq-api-key-here' );

The plugin also supports a GROQ_API_KEY constant or GROQ_API_KEY environment variable.
The API key is not rendered back into the WordPress admin page.

Open Settings > Missing Alt Config > AI Settings to choose:
- Groq Qwen 3.8 27B vision model.
- ALT maximum length.
- Output language.
- Whether to use the original Uploaded To title/type as supporting context.

AI requests use the WordPress "large" image URL when available, then fall back to the original attachment URL.
Generated metadata is inserted into the editable fields and must be reviewed and saved by an administrator.
