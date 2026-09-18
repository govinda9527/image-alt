MLON Missing Image ALT Text
Version 2.3.2

Admin location:
Settings > Missing Alt Config

Features:
- Find image attachments with missing ALT text.
- Generate filename-based ALT, caption, and description suggestions.
- Save one image or bulk-apply selected suggestions.
- Audit large images by file size, width, height, and pixel area.
- Filter, sort, and paginate the large-image audit.

Refactored structure:
- mlon-missing-alt.php: plugin bootstrap.
- includes/: menu registration, helpers, queries, AJAX handlers, asset loading.
- admin/: page shell and separate views.
- assets/: standalone admin CSS and JavaScript.

Changelog 2.3.2:
- Moved admin page to Settings > Missing Alt Config.
- Split the monolithic plugin into focused files.
- Moved inline JavaScript and CSS to dedicated asset files.
- Preserved Missing ALT and Large Images functionality from 2.2.0.
- Added safer AJAX response handling and kept the previous JavaScript syntax fix.
