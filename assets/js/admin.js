document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	const config = window.MLONMissingAlt || {};
	const strings = config.strings || {};
	const ajaxUrl = config.ajaxUrl || '';
	const nonce = config.nonce || '';

	const selectAll = document.getElementById('mlon-select-all');

	if (selectAll) {
		selectAll.addEventListener('change', function () {
			document.querySelectorAll('.mlon-select').forEach(function (checkbox) {
				checkbox.checked = selectAll.checked;
			});
		});
	}

	function showMessage(message, type) {
		const box = document.getElementById('mlon-message');

		if (!box) {
			return;
		}

		box.className = 'notice inline ' + (
			type === 'success'
				? 'notice-success mlon-message-success'
				: 'notice-error mlon-message-error'
		);

		const paragraph = document.createElement('p');
		paragraph.textContent = message;
		box.replaceChildren(paragraph);
		box.style.display = 'block';
	}

	function parseJsonResponse(response) {
		return response.text().then(function (text) {
			let result;

			try {
				result = JSON.parse(text);
			} catch (error) {
				throw new Error('Invalid JSON response from the server.');
			}

			return result;
		});
	}

	function saveImage(row, button) {
		if (!row || !ajaxUrl || !nonce) {
			showMessage(strings.serverError || 'Unexpected server error.', 'error');
			return;
		}

		const altField = row.querySelector('.mlon-alt');
		const captionField = row.querySelector('.mlon-caption');
		const descriptionField = row.querySelector('.mlon-description');

		if (!altField || !captionField || !descriptionField) {
			showMessage(strings.serverError || 'Unexpected server error.', 'error');
			return;
		}

		button.disabled = true;
		button.textContent = strings.saving || 'Saving...';

		const data = new FormData();
		data.append('action', 'mlon_update_image_metadata');
		data.append('nonce', nonce);
		data.append('attachment_id', row.dataset.id || '');
		data.append('alt', altField.value);
		data.append('caption', captionField.value);
		data.append('description', descriptionField.value);

		fetch(ajaxUrl, {
			method: 'POST',
			body: data,
			credentials: 'same-origin'
		})
			.then(parseJsonResponse)
			.then(function (result) {
				if (result.success) {
					button.textContent = strings.saved || 'Saved';
					row.classList.add('mlon-success-row');
					showMessage(
						result.data && result.data.message ? result.data.message : 'Image metadata saved.',
						'success'
					);
					return;
				}

				button.disabled = false;
				button.textContent = strings.save || 'Save';
				showMessage(
					result.data && result.data.message
						? result.data.message
						: (strings.saveError || 'Unable to save image.'),
					'error'
				);
			})
			.catch(function (error) {
				button.disabled = false;
				button.textContent = strings.save || 'Save';
				showMessage(error.message || strings.serverError || 'Unexpected server error.', 'error');
			});
	}

	document.querySelectorAll('.mlon-save').forEach(function (button) {
		button.addEventListener('click', function () {
			saveImage(button.closest('tr'), button);
		});
	});

	const bulkButton = document.getElementById('mlon-bulk-update');

	if (!bulkButton) {
		return;
	}

	bulkButton.addEventListener('click', function () {
		const selected = Array.from(document.querySelectorAll('.mlon-select:checked'))
			.map(function (checkbox) {
				return checkbox.value;
			});

		if (selected.length === 0) {
			window.alert(strings.selectImage || 'Please select at least one image.');
			return;
		}

		const confirmTemplate = strings.confirmBulk || 'Apply filename-based suggestions to %d selected image(s)?';
		const confirmMessage = confirmTemplate.replace('%d', selected.length);

		if (!window.confirm(confirmMessage)) {
			return;
		}

		bulkButton.disabled = true;
		bulkButton.textContent = strings.updating || 'Updating...';

		const data = new FormData();
		data.append('action', 'mlon_bulk_update_metadata');
		data.append('nonce', nonce);

		selected.forEach(function (id) {
			data.append('attachment_ids[]', id);
		});

		fetch(ajaxUrl, {
			method: 'POST',
			body: data,
			credentials: 'same-origin'
		})
			.then(parseJsonResponse)
			.then(function (result) {
				if (result.success) {
					showMessage(
						result.data && result.data.message ? result.data.message : 'Images updated.',
						'success'
					);

					window.setTimeout(function () {
						window.location.reload();
					}, 800);
					return;
				}

				bulkButton.disabled = false;
				bulkButton.textContent = strings.bulkButton || 'Apply Selected Suggestions';
				showMessage(
					result.data && result.data.message
						? result.data.message
						: (strings.bulkError || 'Unable to update images.'),
					'error'
				);
			})
			.catch(function (error) {
				bulkButton.disabled = false;
				bulkButton.textContent = strings.bulkButton || 'Apply Selected Suggestions';
				showMessage(error.message || strings.serverError || 'Unexpected server error.', 'error');
			});
	});
});
